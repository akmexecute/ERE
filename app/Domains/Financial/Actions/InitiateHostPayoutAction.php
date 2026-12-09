<?php

declare(strict_types=1);

namespace App\Domains\Financial\Actions;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Financial\Enums\PayoutApprovalPolicy;
use App\Domains\Financial\Enums\PayoutStatus;
use App\Domains\Financial\Models\HostPayout;
use App\Domains\Financial\Services\PayoutSecurityPolicyService;
use App\Domains\User\Models\User;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final class InitiateHostPayoutAction
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly PayoutSecurityPolicyService $policyService
    ) {}

    /**
     * Prepare a host payout for review (draft / prepared state).
     */
    public function prepare(HostPayout $payout, User $officer, ?string $note = null): HostPayout
    {
        $this->authorizePreparation($officer);

        return DB::transaction(function () use ($payout, $officer, $note) {
            $locked = HostPayout::query()->where('id', $payout->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === PayoutStatus::Paid) {
                throw new DomainException("Cannot prepare payout [{$locked->payout_reference}]: Payout is already paid.");
            }

            if ($locked->status === PayoutStatus::OnHold) {
                throw new DomainException("Cannot prepare payout [{$locked->payout_reference}]: Payout is currently on hold.");
            }

            if ($locked->status === PayoutStatus::Cancelled) {
                throw new DomainException("Cannot prepare payout [{$locked->payout_reference}]: Payout has been cancelled.");
            }

            $oldStatus = $locked->status?->value;
            $locked->status = PayoutStatus::Prepared;
            $locked->initiated_by_user_id = $officer->id;
            $locked->initiated_at = now();
            $locked->submission_note = $note;
            $locked->save();

            $this->auditService->log(
                action: 'host_payout_prepared',
                auditable: $locked,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => $locked->status->value,
                    'initiated_by_user_id' => $officer->id,
                    'submission_note' => $note,
                ],
                reason: $note,
                userId: $officer->id
            );

            return $locked;
        });
    }

    /**
     * Submit a host payout for managerial approval with active policy snapshot capture.
     */
    public function submitForApproval(HostPayout $payout, User $officer, ?string $note = null): HostPayout
    {
        $this->authorizeSubmission($officer);

        return DB::transaction(function () use ($payout, $officer, $note) {
            $locked = HostPayout::query()->where('id', $payout->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === PayoutStatus::Paid) {
                throw new DomainException("Cannot submit payout [{$locked->payout_reference}]: Payout is already paid.");
            }

            if ($locked->status === PayoutStatus::OnHold) {
                throw new DomainException("Cannot submit payout [{$locked->payout_reference}]: Payout is on hold.");
            }

            if ($locked->status === PayoutStatus::Cancelled) {
                throw new DomainException("Cannot submit payout [{$locked->payout_reference}]: Payout is cancelled.");
            }

            $destination = $locked->resolveAndAttachVerifiedDestination();
            if ($destination === null || ! $destination->is_verified) {
                throw new DomainException("Cannot submit payout [{$locked->payout_reference}]: No verified payout destination.");
            }

            // Capture active security policy snapshot at submission time
            $policyDetails = $this->policyService->getActivePolicyDetails();
            $oldStatus = $locked->status?->value;

            $locked->status = PayoutStatus::AwaitingApproval;
            $locked->initiated_by_user_id = $officer->id;
            $locked->initiated_at = now();
            $locked->approval_policy = $policyDetails['policy']->value;
            $locked->approval_policy_version = $policyDetails['version'];
            $locked->approval_policy_snapshot_at = now();

            if ($note !== null) {
                $locked->submission_note = $note;
            }

            // If resubmitting a previously rejected payout, reset rejection state while keeping history
            if ($oldStatus === PayoutStatus::Rejected->value) {
                $locked->rejection_reason = null;
                $locked->rejected_by_user_id = null;
                $locked->rejected_at = null;
            }

            $locked->save();

            $origPolicy = $locked->getOriginal('approval_policy');
            $origPolicyStr = $origPolicy instanceof PayoutApprovalPolicy ? $origPolicy->value : ($origPolicy !== null ? (string) $origPolicy : null);
            $newPolicy = $locked->approval_policy;
            $newPolicyStr = $newPolicy instanceof PayoutApprovalPolicy ? $newPolicy->value : ($newPolicy !== null ? (string) $newPolicy : null);

            $this->auditService->log(
                action: 'host_payout_submitted_for_approval',
                auditable: $locked,
                oldValues: [
                    'status' => $oldStatus,
                    'approval_policy' => $origPolicyStr,
                ],
                newValues: [
                    'status' => $locked->status->value,
                    'initiated_by_user_id' => $officer->id,
                    'submission_note' => $locked->submission_note,
                    'approval_policy' => $newPolicyStr,
                    'approval_policy_version' => $locked->approval_policy_version,
                ],
                reason: $note ?? "Submitted for payout approval under [{$newPolicyStr}] policy (v{$locked->approval_policy_version}).",
                userId: $officer->id
            );

            return $locked;
        });
    }

    private function authorizePreparation(User $user): void
    {
        if (
            ! $user->hasPermission('payouts.prepare') &&
            ! $user->hasRole('finance_officer') &&
            ! $user->hasRole('finance_manager') &&
            ! $user->hasRole('platform_admin') &&
            ! $user->hasRole('super_admin')
        ) {
            throw new AuthorizationException('Unauthorized to prepare host payouts.');
        }
    }

    private function authorizeSubmission(User $user): void
    {
        if (
            ! $user->hasPermission('payouts.submit') &&
            ! $user->hasPermission('payouts.submit_for_approval') &&
            ! $user->hasRole('finance_officer') &&
            ! $user->hasRole('finance_manager') &&
            ! $user->hasRole('platform_admin') &&
            ! $user->hasRole('super_admin')
        ) {
            throw new AuthorizationException('Unauthorized to submit host payouts for approval.');
        }
    }
}
