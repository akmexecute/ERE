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

final class HoldOrReleasePayoutAction
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    /**
     * Place an unsettled payout on hold (e.g. pending damage dispute or guest complaint).
     */
    public function hold(HostPayout $payout, string $reason, User $officer): HostPayout
    {
        if (trim($reason) === '') {
            throw new DomainException('A non-empty reason is required to place a host payout on hold.');
        }

        $this->authorizeHold($officer, $payout);

        return DB::transaction(function () use ($payout, $reason, $officer) {
            $locked = HostPayout::query()->where('id', $payout->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === PayoutStatus::Paid) {
                throw new DomainException('Cannot place an already paid payout on hold.');
            }

            $oldStatus = $locked->status?->value;
            $locked->status = PayoutStatus::OnHold;
            $locked->hold_reason = $reason;
            $locked->held_by_user_id = $officer->id;
            $locked->save();

            $this->auditService->log(
                action: 'host_payout_held',
                auditable: $locked,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => $locked->status->value,
                    'hold_reason' => $reason,
                    'held_by_user_id' => $officer->id,
                ],
                reason: $reason,
                userId: $officer->id
            );

            return $locked;
        });
    }

    /**
     * Release a payout from hold back to eligible status with separation of duties enforcement.
     */
    public function release(HostPayout $payout, User $officer, ?string $releaseReason = null): HostPayout
    {
        // Separation of duties under Two-Person Approval: The person who placed the hold cannot release it
        $policy = $payout->getEffectiveApprovalPolicy();
        if (
            $policy === PayoutApprovalPolicy::TwoPersonApproval &&
            $payout->held_by_user_id !== null &&
            (int) $payout->held_by_user_id === (int) $officer->id
        ) {
            $this->auditService->log(
                action: 'host_payout_hold_release_denied',
                auditable: $payout,
                oldValues: [
                    'held_by_user_id' => $payout->held_by_user_id,
                    'approval_policy' => $policy->value,
                ],
                newValues: ['attempted_releaser_id' => $officer->id],
                reason: 'Separation of duties violation: User who held payout cannot release it under Two-Person Approval policy.',
                userId: $officer->id
            );

            throw new DomainException('Separation of duties violation: The user who placed the payout on hold cannot release it without independent managerial review under Two-Person Approval policy.');
        }

        $this->authorizeRelease($officer, $payout);

        return DB::transaction(function () use ($payout, $officer, $releaseReason) {
            $locked = HostPayout::query()->where('id', $payout->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== PayoutStatus::OnHold) {
                throw new DomainException('Payout is not currently on hold.');
            }

            // Separation of duties under Two-Person Approval: The person who placed the hold cannot release it
            $lockedPolicy = $locked->getEffectiveApprovalPolicy();
            if (
                $lockedPolicy === PayoutApprovalPolicy::TwoPersonApproval &&
                $locked->held_by_user_id !== null &&
                (int) $locked->held_by_user_id === (int) $officer->id
            ) {
                $this->auditService->log(
                    action: 'host_payout_hold_release_denied',
                    auditable: $locked,
                    oldValues: [
                        'held_by_user_id' => $locked->held_by_user_id,
                        'approval_policy' => $lockedPolicy->value,
                    ],
                    newValues: ['attempted_releaser_id' => $officer->id],
                    reason: 'Separation of duties violation: User who held payout cannot release it under Two-Person Approval policy.',
                    userId: $officer->id
                );

                throw new DomainException('Separation of duties violation: The user who placed the payout on hold cannot release it without independent managerial review under Two-Person Approval policy.');
            }

            $oldStatus = $locked->status?->value;
            $locked->status = PayoutStatus::Eligible;
            $locked->release_reason = $releaseReason ?? 'Hold cleared by authorized manager.';
            $locked->released_by_user_id = $officer->id;
            $locked->released_at = now();
            $locked->hold_reason = null;
            $locked->held_by_user_id = null;
            $locked->save();

            $this->auditService->log(
                action: 'host_payout_hold_release_approved',
                auditable: $locked,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => $locked->status->value,
                    'released_by_user_id' => $officer->id,
                    'release_reason' => $locked->release_reason,
                ],
                reason: $locked->release_reason,
                userId: $officer->id
            );

            return $locked;
        });
    }

    private function authorizeHold(User $user, HostPayout $payout): void
    {
        $authorized = $user->hasPermission('payouts.hold')
            || $user->hasRole('finance_officer')
            || $user->hasRole('finance_manager')
            || $user->hasRole('platform_admin')
            || $user->hasRole('super_admin');

        if (! $authorized) {
            $this->auditService->log(
                action: 'host_payout_hold_denied',
                auditable: $payout,
                oldValues: ['status' => $payout->status?->value],
                newValues: ['attempted_officer_id' => $user->id],
                reason: 'Unauthorized user attempted to place payout on hold.',
                userId: $user->id
            );

            throw new AuthorizationException('Unauthorized to place host payouts on hold.');
        }
    }

    private function authorizeRelease(User $user, HostPayout $payout): void
    {
        $authorized = $user->hasPermission('payouts.release')
            || $user->hasRole('finance_manager')
            || $user->hasRole('platform_admin')
            || $user->hasRole('super_admin');

        if (! $authorized) {
            $this->auditService->log(
                action: 'host_payout_release_denied',
                auditable: $payout,
                oldValues: ['status' => $payout->status?->value],
                newValues: ['attempted_officer_id' => $user->id],
                reason: 'Unauthorized user attempted to release payout from hold.',
                userId: $user->id
            );

            throw new AuthorizationException('Unauthorized to release host payouts from hold. Requires finance_manager or administrative privileges.');
        }
    }
}
