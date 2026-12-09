<?php

declare(strict_types=1);

namespace App\Domains\Financial\Actions;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Financial\Enums\LedgerAccountCode;
use App\Domains\Financial\Enums\PayoutApprovalPolicy;
use App\Domains\Financial\Enums\PayoutStatus;
use App\Domains\Financial\Models\HostPayout;
use App\Domains\Financial\Services\DoubleEntryPostingService;
use App\Domains\User\Models\User;
use DomainException;
use Exception;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;

final class ProcessHostPayoutAction
{
    public function __construct(
        private readonly DoubleEntryPostingService $postingService,
        private readonly AuditService $auditService
    ) {}

    /**
     * Settle an approved host payout, disburse funds, and post financial double-entry ledger entries.
     */
    public function execute(
        HostPayout $payout,
        User $officer,
        ?string $providerReference = null
    ): HostPayout {
        // Enforce Separation of Duties first under Two-Person Approval policy
        $policy = $payout->getEffectiveApprovalPolicy();
        if (
            $policy === PayoutApprovalPolicy::TwoPersonApproval &&
            $payout->initiated_by_user_id !== null &&
            (int) $payout->initiated_by_user_id === (int) $officer->id
        ) {
            $this->auditService->log(
                action: 'host_payout_self_processing_rejected',
                auditable: $payout,
                oldValues: [
                    'initiated_by_user_id' => $payout->initiated_by_user_id,
                    'approval_policy' => $policy->value,
                ],
                newValues: ['attempted_processor_id' => $officer->id],
                reason: 'Separation of duties violation: Initiating user cannot process their own payout disbursement under Two-Person Approval policy.',
                userId: $officer->id
            );

            throw new DomainException('Separation of duties violation: Payout initiator cannot process disbursement.');
        }

        $this->authorizeProcessing($officer, $payout);

        return DB::transaction(function () use ($payout, $officer, $providerReference) {
            $lockedPayout = HostPayout::query()->where('id', $payout->id)->lockForUpdate()->firstOrFail();

            if ($lockedPayout->status === PayoutStatus::Paid) {
                // Idempotent return: already settled, do not duplicate payout
                return $lockedPayout;
            }

            if ($lockedPayout->status === PayoutStatus::OnHold) {
                throw new DomainException("Cannot process payout [{$lockedPayout->payout_reference}]: Payout is on hold ({$lockedPayout->hold_reason}).");
            }

            if ($lockedPayout->status === PayoutStatus::Cancelled) {
                throw new DomainException("Cannot process payout [{$lockedPayout->payout_reference}]: Payout has been cancelled.");
            }

            if ($lockedPayout->status === PayoutStatus::Rejected) {
                throw new DomainException("Cannot process payout [{$lockedPayout->payout_reference}]: Payout was rejected ({$lockedPayout->rejection_reason}).");
            }

            // Under Two-Person Approval policy: The user who initiated the payout CANNOT process the disbursement
            $policy = $lockedPayout->getEffectiveApprovalPolicy();
            if (
                $policy === PayoutApprovalPolicy::TwoPersonApproval &&
                $lockedPayout->initiated_by_user_id !== null &&
                (int) $lockedPayout->initiated_by_user_id === (int) $officer->id
            ) {
                $this->auditService->log(
                    action: 'host_payout_self_processing_rejected',
                    auditable: $lockedPayout,
                    oldValues: [
                        'initiated_by_user_id' => $lockedPayout->initiated_by_user_id,
                        'approval_policy' => $policy->value,
                    ],
                    newValues: ['attempted_processor_id' => $officer->id],
                    reason: 'Separation of duties violation: Initiating user cannot process their own payout disbursement under Two-Person Approval policy.',
                    userId: $officer->id
                );

                throw new DomainException('Separation of duties violation: Payout initiator cannot process disbursement.');
            }

            // Approval status check
            if ($lockedPayout->status !== PayoutStatus::Approved) {
                // If the payout has a recorded initiator, it strictly requires prior manager approval
                if ($lockedPayout->initiated_by_user_id !== null) {
                    throw new DomainException("Cannot process payout [{$lockedPayout->payout_reference}]: Payout must be approved by an authorized manager before processing. Current status is [{$lockedPayout->status->value}].");
                }

                // For uninitiated / system-scheduled payouts processed by authorized staff, auto-record approval
                if ($lockedPayout->status === PayoutStatus::Eligible || $lockedPayout->status === PayoutStatus::Scheduled) {
                    $lockedPayout->approved_by_user_id = $officer->id;
                    $lockedPayout->approved_at = now();
                } else {
                    throw new DomainException("Cannot process payout [{$lockedPayout->payout_reference}]: Payout is in status [{$lockedPayout->status->value}].");
                }
            }

            // Verify payout destination (attaching verified host primary destination if added after schedule creation)
            $destination = $lockedPayout->resolveAndAttachVerifiedDestination();
            if (! $destination || ! $destination->is_verified) {
                throw new DomainException("Cannot process payout [{$lockedPayout->payout_reference}]: No verified payout destination account.");
            }

            // Verify booking cancellation state
            if ($lockedPayout->booking && $lockedPayout->booking->status === 'cancelled') {
                $lockedPayout->status = PayoutStatus::Cancelled;
                $lockedPayout->hold_reason = 'Booking was cancelled before payout execution.';
                $lockedPayout->save();
                throw new DomainException("Payout cancelled: Related booking [{$lockedPayout->booking->booking_code}] is cancelled.");
            }

            $reference = $providerReference ?? 'PO-TXN-'.date('Ymd').'-'.bin2hex(random_bytes(6));

            $oldStatus = $lockedPayout->status?->value;
            $lockedPayout->status = PayoutStatus::Paid;
            if ($lockedPayout->approved_by_user_id === null) {
                $lockedPayout->approved_by_user_id = $officer->id;
                $lockedPayout->approved_at = now();
            }
            $lockedPayout->paid_at = now();
            $lockedPayout->provider_channel = $destination->channel;
            $lockedPayout->provider_reference = $reference;
            $lockedPayout->save();

            // Double-entry accounting entry:
            // Dr: 2010 Host Payable (settle the liability)
            // Cr: 1010 Cash & Clearing (cash leaves clearing account)
            $amount = number_format((float) $lockedPayout->net_payable_etb, 2, '.', '');

            $entries = [
                [
                    'account_code' => LedgerAccountCode::HostPayable,
                    'entry_type' => 'debit',
                    'amount_etb' => $amount,
                    'description' => "Settled host payout [{$lockedPayout->payout_reference}] for host #{$lockedPayout->host_id}",
                    'source_reference' => $lockedPayout->payout_reference,
                ],
                [
                    'account_code' => LedgerAccountCode::CashAndClearing,
                    'entry_type' => 'credit',
                    'amount_etb' => $amount,
                    'description' => "Funds disbursed via {$destination->channel} [{$reference}]",
                    'source_reference' => $reference,
                ],
            ];

            try {
                $this->postingService->post(
                    $lockedPayout,
                    'host_payout_settled',
                    "Host payout disbursement of ETB {$amount} to [{$destination->account_holder_name}]",
                    $entries,
                    $officer
                );

                $this->auditService->log(
                    action: 'host_payout_completed',
                    auditable: $lockedPayout,
                    oldValues: ['status' => $oldStatus],
                    newValues: [
                        'status' => $lockedPayout->status->value,
                        'provider_reference' => $reference,
                        'provider_channel' => $destination->channel,
                        'paid_at' => (string) $lockedPayout->paid_at,
                        'amount_etb' => $amount,
                    ],
                    reason: "Host payout disbursed successfully via {$destination->channel}.",
                    userId: $officer->id
                );
            } catch (Exception $e) {
                $this->auditService->log(
                    action: 'host_payout_processing_failed',
                    auditable: $lockedPayout,
                    oldValues: ['status' => $oldStatus],
                    newValues: ['error' => $e->getMessage()],
                    reason: "Failed posting ledger entries during host payout processing: {$e->getMessage()}",
                    userId: $officer->id
                );

                throw $e;
            }

            return $lockedPayout;
        });
    }

    private function authorizeProcessing(User $user, HostPayout $payout): void
    {
        $authorized = $user->hasPermission('payouts.process')
            || $user->hasRole('finance_manager')
            || $user->hasRole('platform_admin')
            || $user->hasRole('super_admin');

        if (! $authorized) {
            $this->auditService->log(
                action: 'host_payout_processing_denied',
                auditable: $payout,
                oldValues: ['status' => $payout->status?->value],
                newValues: ['attempted_processor_id' => $user->id],
                reason: 'Unauthorized user attempted to process host payout.',
                userId: $user->id
            );

            throw new AuthorizationException('Unauthorized to process host payouts.');
        }
    }
}
