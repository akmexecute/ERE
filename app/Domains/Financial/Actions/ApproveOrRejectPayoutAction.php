<?php

declare(strict_types=1);

namespace App\Domains\Financial\Actions;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Financial\Enums\PayoutApprovalPolicy;
use App\Domains\Financial\Enums\PayoutStatus;
use App\Domains\Financial\Models\HostPayout;
use App\Domains\User\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final class ApproveOrRejectPayoutAction
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    /**
     * Approve an awaiting or prepared host payout, enforcing the payout's policy snapshot.
     */
    public function approve(HostPayout $payout, User $approver, ?string $reason = null): HostPayout
    {
        $policy = $payout->getEffectiveApprovalPolicy();

        // Enforce Separation of Duties only if the payout's snapshot is Two-Person Approval
        if ($policy === PayoutApprovalPolicy::TwoPersonApproval) {
            if ($payout->initiated_by_user_id !== null && (int) $payout->initiated_by_user_id === (int) $approver->id) {
                $this->auditService->log(
                    action: 'host_payout_self_approval_rejected',
                    auditable: $payout,
                    oldValues: [
                        'status' => $payout->status?->value,
                        'initiated_by_user_id' => $payout->initiated_by_user_id,
                        'approval_policy' => $policy->value,
                    ],
                    newValues: ['attempted_approver_id' => $approver->id],
                    reason: 'Separation of duties violation: Initiating user cannot approve their own payout under Two-Person Approval policy.',
                    userId: $approver->id
                );

                throw new DomainException('Separation of duties violation: Initiating user cannot approve their own payout under Two-Person Approval policy.');
            }
        }

        // Verify individual user authorization to approve payouts
        $this->authorizeApproval($approver, $payout);

        return DB::transaction(function () use ($payout, $approver, $reason) {
            $locked = HostPayout::query()->where('id', $payout->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === PayoutStatus::Paid) {
                throw new DomainException("Cannot approve payout [{$locked->payout_reference}]: Payout is already paid.");
            }

            if ($locked->status === PayoutStatus::OnHold) {
                throw new DomainException("Cannot approve payout [{$locked->payout_reference}]: Payout is currently on hold.");
            }

            if ($locked->status === PayoutStatus::Cancelled) {
                throw new DomainException("Cannot approve payout [{$locked->payout_reference}]: Payout is cancelled.");
            }

            $lockedPolicy = $locked->getEffectiveApprovalPolicy();

            // Re-verify separation of duties inside lock if Two-Person Approval is active
            if ($lockedPolicy === PayoutApprovalPolicy::TwoPersonApproval) {
                if ($locked->initiated_by_user_id !== null && (int) $locked->initiated_by_user_id === (int) $approver->id) {
                    $this->auditService->log(
                        action: 'host_payout_self_approval_rejected',
                        auditable: $locked,
                        oldValues: [
                            'status' => $locked->status?->value,
                            'initiated_by_user_id' => $locked->initiated_by_user_id,
                            'approval_policy' => $lockedPolicy->value,
                        ],
                        newValues: ['attempted_approver_id' => $approver->id],
                        reason: 'Separation of duties violation: Initiating user cannot approve their own payout under Two-Person Approval policy.',
                        userId: $approver->id
                    );

                    throw new DomainException('Separation of duties violation: Initiating user cannot approve their own payout under Two-Person Approval policy.');
                }
            }

            $oldStatus = $locked->status?->value;
            $locked->status = PayoutStatus::Approved;
            $locked->approved_by_user_id = $approver->id;
            $locked->approved_at = now();
            $locked->save();

            $this->auditService->log(
                action: 'host_payout_approved',
                auditable: $locked,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => $locked->status->value,
                    'approved_by_user_id' => $approver->id,
                    'approved_at' => (string) $locked->approved_at,
                    'approval_policy' => $lockedPolicy->value,
                    'approval_policy_version' => $locked->approval_policy_version,
                ],
                reason: $reason ?? "Payout approved under [{$lockedPolicy->value}] policy.",
                userId: $approver->id
            );

            return $locked;
        });
    }

    /**
     * Reject an awaiting or prepared host payout with mandatory reason.
     */
    public function reject(HostPayout $payout, User $rejecter, string $reason): HostPayout
    {
        if (trim($reason) === '') {
            throw new DomainException('A non-empty rejection reason is required.');
        }

        $policy = $payout->getEffectiveApprovalPolicy();

        // Under Two-Person Approval, initiator cannot reject their own submission
        if ($policy === PayoutApprovalPolicy::TwoPersonApproval) {
            if ($payout->initiated_by_user_id !== null && (int) $payout->initiated_by_user_id === (int) $rejecter->id) {
                throw new DomainException('Separation of duties violation: Payout initiator cannot reject their own payout.');
            }
        }

        $this->authorizeRejection($rejecter, $payout);

        return DB::transaction(function () use ($payout, $rejecter, $reason) {
            $locked = HostPayout::query()->where('id', $payout->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === PayoutStatus::Paid) {
                throw new DomainException("Cannot reject payout [{$locked->payout_reference}]: Payout is already paid.");
            }

            $oldStatus = $locked->status?->value;
            $locked->status = PayoutStatus::Rejected;
            $locked->rejected_by_user_id = $rejecter->id;
            $locked->rejected_at = now();
            $locked->rejection_reason = $reason;
            $locked->save();

            $this->auditService->log(
                action: 'host_payout_rejected',
                auditable: $locked,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => $locked->status->value,
                    'rejected_by_user_id' => $rejecter->id,
                    'rejection_reason' => $reason,
                    'approval_policy' => $locked->approval_policy,
                ],
                reason: $reason,
                userId: $rejecter->id
            );

            return $locked;
        });
    }

    private function authorizeApproval(User $user, HostPayout $payout): void
    {
        $authorized = $user->hasPermission('payouts.approve')
            || $user->hasRole('finance_manager')
            || $user->hasRole('platform_admin')
            || $user->hasRole('super_admin');

        if (! $authorized) {
            $this->auditService->log(
                action: 'host_payout_approval_denied',
                auditable: $payout,
                oldValues: ['status' => $payout->status?->value],
                newValues: ['attempted_approver_id' => $user->id],
                reason: 'Unauthorized user attempted to approve host payout.',
                userId: $user->id
            );

            throw new AuthorizationException('Unauthorized to approve host payouts. Payout approval permission required.');
        }
    }

    private function authorizeRejection(User $user, HostPayout $payout): void
    {
        $authorized = $user->hasPermission('payouts.reject')
            || $user->hasRole('finance_manager')
            || $user->hasRole('platform_admin')
            || $user->hasRole('super_admin');

        if (! $authorized) {
            $this->auditService->log(
                action: 'host_payout_rejection_denied',
                auditable: $payout,
                oldValues: ['status' => $payout->status?->value],
                newValues: ['attempted_rejecter_id' => $user->id],
                reason: 'Unauthorized user attempted to reject host payout.',
                userId: $user->id
            );

            throw new AuthorizationException('Unauthorized to reject host payouts.');
        }
    }
}
