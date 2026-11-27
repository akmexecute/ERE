<?php

declare(strict_types=1);

namespace App\Domains\CMA\Services;

use App\Domains\Administration\Services\AuditService;
use App\Domains\CMA\Models\CmaPage;
use App\Domains\CMA\Models\CmaPublishSubmission;
use App\Domains\CMA\Models\CmaTheme;
use App\Domains\User\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final class CmaPublishService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly CmaThemeManager $themeManager
    ) {}

    /**
     * Submit an entity (Theme or Page) for approval.
     */
    public function submitForApproval(
        string $entityType,
        int $entityId,
        User $submitter,
        string $changeSummary,
        array $snapshotData
    ): CmaPublishSubmission {
        if (trim($changeSummary) === '') {
            throw new DomainException('A change summary is required when submitting for publishing approval.');
        }

        return DB::transaction(function () use ($entityType, $entityId, $submitter, $changeSummary, $snapshotData) {
            $submission = CmaPublishSubmission::query()->create([
                'entity_type' => $entityType,
                'entity_id' => $entityId,
                'status' => 'pending_approval',
                'submitted_by_user_id' => $submitter->id,
                'change_summary' => trim($changeSummary),
                'snapshot_data' => $snapshotData,
                'submitted_at' => now(),
            ]);

            $this->auditService->log(
                action: 'cma_submission_created',
                auditable: $submission,
                oldValues: null,
                newValues: [
                    'entity_type' => $entityType,
                    'entity_id' => $entityId,
                    'status' => 'pending_approval',
                ],
                reason: $changeSummary,
                userId: $submitter->id
            );

            return $submission;
        });
    }

    /**
     * Review and approve a submission (enforcing 4-eyes separation of duties).
     */
    public function approve(CmaPublishSubmission $submission, User $reviewer): CmaPublishSubmission
    {
        // 1. Separation of duties: Submitter cannot approve their own change (super_admin override permitted for single-admin operations)
        $isSelfApproval = (int) $submission->submitted_by_user_id === (int) $reviewer->id;
        $canSelfApproveOverride = $reviewer->hasRole('super_admin');

        if ($isSelfApproval && ! $canSelfApproveOverride) {
            $this->auditService->log(
                action: 'cma_submission_self_approval_blocked',
                auditable: $submission,
                oldValues: ['status' => $submission->status],
                newValues: ['attempted_reviewer_id' => $reviewer->id],
                reason: 'Separation of duties violation: Submitter cannot approve their own submission.',
                userId: $reviewer->id
            );

            throw new DomainException('Separation of duties violation: You cannot approve your own submission.');
        }

        // 2. Authorization check
        $canApprove = $reviewer->hasPermission('cma.publish.approve') || $reviewer->hasRole('super_admin');
        if (! $canApprove) {
            throw new AuthorizationException('Unauthorized to approve CMA submissions.');
        }

        return DB::transaction(function () use ($submission, $reviewer) {
            $locked = CmaPublishSubmission::query()->where('id', $submission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'pending_approval') {
                throw new DomainException("Cannot approve submission: Current status is [{$locked->status}].");
            }

            $locked->status = 'approved';
            $locked->reviewed_by_user_id = $reviewer->id;
            $locked->reviewed_at = now();
            $locked->save();

            $this->auditService->log(
                action: 'cma_submission_approved',
                auditable: $locked,
                oldValues: ['status' => 'pending_approval'],
                newValues: ['status' => 'approved', 'reviewer_id' => $reviewer->id],
                reason: 'CMA submission approved by authorized reviewer.',
                userId: $reviewer->id
            );

            return $locked;
        });
    }

    /**
     * Reject a submission with mandatory rejection reason.
     */
    public function reject(CmaPublishSubmission $submission, User $reviewer, string $reason): CmaPublishSubmission
    {
        $trimmedReason = trim($reason);
        if ($trimmedReason === '') {
            throw new DomainException('A non-empty rejection reason is required.');
        }

        return DB::transaction(function () use ($submission, $reviewer, $trimmedReason) {
            $locked = CmaPublishSubmission::query()->where('id', $submission->id)->lockForUpdate()->firstOrFail();

            $locked->status = 'rejected';
            $locked->reviewed_by_user_id = $reviewer->id;
            $locked->reviewed_at = now();
            $locked->rejection_reason = $trimmedReason;
            $locked->save();

            $this->auditService->log(
                action: 'cma_submission_rejected',
                auditable: $locked,
                oldValues: ['status' => $submission->status],
                newValues: ['status' => 'rejected', 'rejection_reason' => $trimmedReason],
                reason: $trimmedReason,
                userId: $reviewer->id
            );

            return $locked;
        });
    }

    /**
     * Publish an approved submission live to the site.
     */
    public function executePublish(CmaPublishSubmission $submission, User $publisher): CmaPublishSubmission
    {
        $canPublish = $publisher->hasPermission('cma.publish.execute') || $publisher->hasRole('super_admin');
        if (! $canPublish) {
            throw new AuthorizationException('Unauthorized to execute CMA publishing.');
        }

        return DB::transaction(function () use ($submission, $publisher) {
            $locked = CmaPublishSubmission::query()->where('id', $submission->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== 'approved') {
                throw new DomainException("Only approved submissions can be published. Current status: [{$locked->status}].");
            }

            if ($locked->entity_type === 'theme') {
                $theme = CmaTheme::query()->findOrFail($locked->entity_id);
                $this->themeManager->publish($theme, $publisher);
            } elseif ($locked->entity_type === 'page') {
                $page = CmaPage::query()->findOrFail($locked->entity_id);
                $page->status = 'published';
                $page->published_at = now();
                $page->save();
            }

            $locked->status = 'published';
            $locked->published_at = now();
            $locked->save();

            $this->auditService->log(
                action: 'cma_submission_published',
                auditable: $locked,
                oldValues: ['status' => 'approved'],
                newValues: ['status' => 'published'],
                reason: "Submission #{$locked->id} published live.",
                userId: $publisher->id
            );

            return $locked;
        });
    }

    /**
     * Rollback a theme to a specified past version snapshot.
     */
    public function rollbackTheme(int $themeId, int $targetVersion, User $admin): CmaTheme
    {
        $targetTheme = CmaTheme::query()
            ->where('scope', 'global')
            ->where('version', $targetVersion)
            ->firstOrFail();

        $draft = $this->themeManager->createDraft(
            "Rollback to v{$targetVersion} ({$targetTheme->name})",
            $targetTheme->tokens_json,
            $admin
        );

        return $this->themeManager->publish($draft, $admin);
    }
}
