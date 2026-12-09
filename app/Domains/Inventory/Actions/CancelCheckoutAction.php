<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Actions;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Booking\Enums\BookingStatus;
use App\Domains\Booking\Models\Booking;
use App\Domains\Developer\Enums\ReservationStatus;
use App\Domains\Developer\Enums\UnitInventoryStatus;
use App\Domains\Developer\Models\UnitReservation;
use App\Domains\Inventory\Enums\InventoryHoldStatus;
use App\Domains\Inventory\Models\InventoryHold;
use App\Domains\Inventory\Services\InventoryHoldService;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\Payment;
use App\Domains\Stay\Models\AvailabilityCalendar;
use App\Domains\User\Models\User;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Cancels an active customer checkout session or pending payment and releases
 * any temporary uncommitted inventory hold immediately back to available stock.
 */
final readonly class CancelCheckoutAction
{
    public function __construct(
        private InventoryHoldService $inventoryHoldService,
        private AuditService $auditService,
    ) {}

    public function cancelPayment(User $actor, Payment $payment, string $reason = 'Customer cancelled checkout'): ?InventoryHold
    {
        $isAdmin = method_exists($actor, 'isStaff') && $actor->isStaff();
        if ((int) $payment->customer_user_id !== (int) $actor->id && ! $isAdmin) {
            throw new DomainException('You are not authorized to cancel this payment checkout.');
        }

        return DB::transaction(function () use ($actor, $payment, $reason): ?InventoryHold {
            /** @var Payment $lockedPayment */
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($lockedPayment->status === PaymentStatus::Succeeded) {
                throw new DomainException('Confirmed payments cannot be cancelled through checkout release.');
            }

            if (in_array($lockedPayment->status, [
                PaymentStatus::Pending,
                PaymentStatus::Processing,
                PaymentStatus::Failed,
            ], true)) {
                $lockedPayment->update([
                    'status' => PaymentStatus::Cancelled,
                    'failure_reason' => $reason,
                ]);
            }

            $released = $this->inventoryHoldService->releaseHoldOnFailureOrCancel(
                payment: $lockedPayment,
                reason: $reason,
                isCustomerCancel: true,
                actorUserId: $actor->id,
            );

            $this->auditService->log(
                action: 'checkout.cancelled_by_customer',
                auditable: $lockedPayment,
                oldValues: null,
                newValues: ['status' => PaymentStatus::Cancelled->value, 'hold_id' => $released?->id],
                reason: $reason,
                userId: $actor->id,
            );

            return $released;
        });
    }

    public function cancelSubjectCheckout(User $actor, Model $payable, string $reason = 'Customer cancelled checkout'): ?InventoryHold
    {
        $ctx = $this->inventoryHoldService->resolvePayableContext($payable);
        $isAdmin = method_exists($actor, 'isStaff') && $actor->isStaff();

        if ($ctx['customer_user_id'] !== (int) $actor->id && ! $isAdmin) {
            throw new DomainException('You are not authorized to cancel this checkout hold.');
        }

        return DB::transaction(function () use ($actor, $payable, $ctx, $reason): ?InventoryHold {
            // Cancel any pending/initiated unpaid payments created by this buyer on this payable
            $pendingPayments = Payment::query()
                ->where('payable_type', $payable::class)
                ->where('payable_id', $payable->getKey())
                ->where('customer_user_id', $ctx['customer_user_id'])
                ->whereIn('status', [
                    PaymentStatus::Pending->value,
                    PaymentStatus::Processing->value,
                ])
                ->lockForUpdate()
                ->get();

            foreach ($pendingPayments as $pendingPayment) {
                $pendingPayment->update([
                    'status' => PaymentStatus::Cancelled,
                    'failure_reason' => $reason,
                ]);
            }

            /** @var InventoryHold|null $hold */
            $hold = InventoryHold::query()
                ->where('subject_type', $ctx['subject_type'])
                ->where('subject_id', $ctx['subject_id'])
                ->where('customer_user_id', $ctx['customer_user_id'])
                ->where('is_blocking', true)
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            if (! $hold) {
                return null;
            }

            // Never cancel committed holds (Reserved/Occupied/Sold); only cancel temporary checkout holds
            if (! $hold->hold_status->isTemporary()) {
                return $hold;
            }

            if ($pendingPayments->isNotEmpty()) {
                return $this->inventoryHoldService->releaseHoldOnFailureOrCancel(
                    payment: $pendingPayments->first(),
                    reason: $reason,
                    isCustomerCancel: true,
                    actorUserId: $actor->id,
                );
            }

            $oldStatus = $hold->hold_status->value;
            $hold->update([
                'hold_status' => InventoryHoldStatus::Cancelled,
                'is_blocking' => false,
                'released_at' => now(),
                'release_reason' => $reason,
                'released_by_user_id' => $actor->id,
            ]);

            if ($payable instanceof Booking && $payable->status === BookingStatus::AwaitingPayment) {
                $payable->update([
                    'status' => BookingStatus::Cancelled,
                    'cancelled_at' => now(),
                    'cancellation_reason' => $reason,
                ]);
                AvailabilityCalendar::query()
                    ->where('booking_id', $payable->id)
                    ->update(['status' => 'available', 'booking_id' => null]);
            } elseif ($payable instanceof UnitReservation && $payable->status->isActive()) {
                $payable->update([
                    'status' => ReservationStatus::Cancelled,
                    'cancelled_at' => now(),
                    'cancellation_reason' => $reason,
                ]);
                if ($payable->projectUnit && $payable->projectUnit->status === UnitInventoryStatus::Reserved) {
                    $payable->projectUnit->update(['status' => UnitInventoryStatus::Available]);
                }
            }

            $this->auditService->log(
                action: 'inventory_hold.cancelled',
                auditable: $hold,
                oldValues: ['hold_status' => $oldStatus],
                newValues: ['hold_status' => InventoryHoldStatus::Cancelled->value],
                reason: $reason,
                userId: $actor->id,
            );

            return $hold->fresh();
        });
    }
}
