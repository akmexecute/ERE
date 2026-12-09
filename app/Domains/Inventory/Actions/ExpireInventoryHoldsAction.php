<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Actions;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Booking\Actions\ExpireUnpaidBookingHoldsAction;
use App\Domains\Developer\Actions\ExpireStaleReservationsAction;
use App\Domains\Inventory\Enums\InventoryHoldStatus;
use App\Domains\Inventory\Models\InventoryHold;
use App\Domains\Inventory\Services\InventoryHoldService;
use App\Domains\Lease\Enums\LeaseStatus;
use App\Domains\Lease\Models\Lease;
use App\Domains\Property\Enums\PropertyStatus;
use App\Domains\Property\Models\Property;
use Illuminate\Support\Facades\DB;

/**
 * Automated sweep that releases expired temporary holds across all 6 transaction types
 * and completes expired active leases/rentals past their end_date so properties become
 * eligible for subsequent leasing/renting/stay cycles.
 */
final readonly class ExpireInventoryHoldsAction
{
    public function __construct(
        private InventoryHoldService $inventoryHoldService,
        private ExpireUnpaidBookingHoldsAction $expireUnpaidBookingHoldsAction,
        private ExpireStaleReservationsAction $expireStaleReservationsAction,
        private AuditService $auditService,
    ) {}

    /**
     * @return array{expired_holds: int, expired_bookings: int, expired_unit_reservations: int, completed_leases: int}
     */
    public function execute(): array
    {
        $batchSize = $this->inventoryHoldService->cleanupBatchSize();

        // 1. Expire centralized temporary checkout holds in chunks
        $expiredHoldCount = 0;
        do {
            $batchIds = InventoryHold::query()
                ->expiredTemporary()
                ->whereIn('hold_status', [
                    InventoryHoldStatus::Held->value,
                    InventoryHoldStatus::PaymentPending->value,
                ])
                ->orderBy('hold_expires_at')
                ->limit($batchSize)
                ->pluck('id');

            if ($batchIds->isEmpty()) {
                break;
            }

            foreach ($batchIds as $holdId) {
                $didExpire = DB::transaction(function () use ($holdId): bool {
                    $hold = InventoryHold::query()->lockForUpdate()->find($holdId);

                    return $hold ? $this->inventoryHoldService->expireSingleHold($hold) : false;
                });

                if ($didExpire) {
                    $expiredHoldCount++;
                }
            }
        } while ($batchIds->count() === $batchSize);

        // 2. Keep domain-specific hold tables synchronized too
        $expiredBookings = $this->expireUnpaidBookingHoldsAction->execute();
        $expiredUnitReservations = $this->expireStaleReservationsAction->execute();

        // 3. Complete leases/rentals whose contractual end_date has elapsed (half-open [start, end))
        $completedLeases = $this->completeExpiredLeases();

        return [
            'expired_holds' => $expiredHoldCount,
            'expired_bookings' => $expiredBookings,
            'expired_unit_reservations' => $expiredUnitReservations,
            'completed_leases' => $completedLeases,
        ];
    }

    private function completeExpiredLeases(): int
    {
        $today = now()->toDateString();
        $completed = 0;

        $expiredLeaseIds = Lease::query()
            ->whereIn('status', [LeaseStatus::Active->value, LeaseStatus::MoveOutPending->value])
            ->whereNotNull('end_date')
            ->whereDate('end_date', '<=', $today)
            ->pluck('id');

        foreach ($expiredLeaseIds as $leaseId) {
            DB::transaction(function () use ($leaseId, &$completed): void {
                /** @var Lease|null $lease */
                $lease = Lease::query()->lockForUpdate()->find($leaseId);
                if (! $lease || ! in_array($lease->status, [LeaseStatus::Active, LeaseStatus::MoveOutPending], true)) {
                    return;
                }

                $lease->update([
                    'status' => LeaseStatus::Completed,
                    'move_out_at' => $lease->move_out_at ?? now(),
                ]);

                $leaseHold = InventoryHold::query()
                    ->where('subject_type', Lease::class)
                    ->where('subject_id', $lease->id)
                    ->where('is_blocking', true)
                    ->lockForUpdate()
                    ->first();

                if ($leaseHold) {
                    $leaseHold->update([
                        'hold_status' => InventoryHoldStatus::Expired,
                        'is_blocking' => false,
                        'released_at' => now(),
                        'release_reason' => 'Lease/rental term ended on '.$lease->end_date?->toDateString(),
                    ]);
                }

                if ($lease->property_id && ! $lease->project_unit_id) {
                    $property = Property::query()->lockForUpdate()->find($lease->property_id);
                    if ($property && in_array($property->status, [PropertyStatus::Leased, PropertyStatus::Rented, PropertyStatus::Occupied], true)) {
                        $stillOccupied = InventoryHold::query()
                            ->where('property_id', $property->id)
                            ->where('inventory_type', '!=', 'project_unit')
                            ->activeUnexpired()
                            ->exists();

                        if (! $stillOccupied) {
                            $property->status_change_reason = 'Lease/rental term reached contractual end_date';
                            $property->status = PropertyStatus::Available;
                            $property->save();
                        }
                    }
                }

                $this->auditService->log(
                    action: 'lease.auto_completed_on_end_date',
                    auditable: $lease,
                    oldValues: null,
                    newValues: ['status' => LeaseStatus::Completed->value],
                    reason: 'Lease term reached contractual end_date; occupancy released',
                    userId: null,
                );

                $completed++;
            });
        }

        return $completed;
    }
}
