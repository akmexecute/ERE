<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Services;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Booking\Enums\BookingStatus;
use App\Domains\Booking\Models\Booking;
use App\Domains\Calendar\Models\AvailabilityCalendar;
use App\Domains\Developer\Enums\ReservationStatus;
use App\Domains\Developer\Enums\UnitInventoryStatus;
use App\Domains\Developer\Models\ContractInstallment;
use App\Domains\Developer\Models\DeveloperSalesContract;
use App\Domains\Developer\Models\ProjectUnit;
use App\Domains\Developer\Models\UnitReservation;
use App\Domains\Inventory\Enums\InventoryHoldStatus;
use App\Domains\Inventory\Enums\InventoryTransactionType;
use App\Domains\Inventory\Exceptions\InventoryConflictException;
use App\Domains\Inventory\Models\InventoryHold;
use App\Domains\Lease\Enums\LeaseStatus;
use App\Domains\Lease\Models\Lease;
use App\Domains\Notification\Services\MultiChannelNotificationService;
use App\Domains\Offer\Models\PropertyOffer;
use App\Domains\Payment\Models\Payment;
use App\Domains\Property\Enums\PropertyStatus;
use App\Domains\Property\Models\Property;
use App\Domains\RentalFinancial\Models\RentSchedule;
use App\Domains\Stay\Models\AccommodationUnit;
use App\Domains\User\Models\User;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Centralized inventory availability, temporary hold, occupancy, and concurrency protection coordinator
 * across all six ERE transaction types.
 */
final class InventoryHoldService
{
    public function __construct(
        private readonly AuditService $auditService,
        private readonly ?MultiChannelNotificationService $notificationService = null,
    ) {}

    public function defaultHoldMinutes(): int
    {
        return max(1, (int) config('inventory.hold_duration_minutes', 15));
    }

    public function cleanupBatchSize(): int
    {
        return max(10, (int) config('inventory.cleanup_batch_size', 100));
    }

    public function supportsHoldTracking(Model $payable): bool
    {
        return $payable instanceof PropertyOffer
            || $payable instanceof Booking
            || $payable instanceof UnitReservation
            || $payable instanceof DeveloperSalesContract
            || $payable instanceof ContractInstallment
            || $payable instanceof Lease
            || $payable instanceof RentSchedule;
    }

    /**
     * Resolve canonical inventory coordinates & lock rules for any payable/transactional subject.
     *
     * @return array{
     *   inventory_type: string,
     *   inventory_id: int,
     *   property_id: ?int,
     *   listing_id: ?int,
     *   project_unit_id: ?int,
     *   accommodation_unit_id: ?int,
     *   transaction_type: InventoryTransactionType,
     *   customer_user_id: int,
     *   subject_type: string,
     *   subject_id: int,
     *   start_date: ?string,
     *   end_date: ?string,
     *   is_exclusive_asset_lock: bool,
     *   subject_expires_at: ?CarbonInterface,
     *   subject: Model
     * }
     */
    public function resolvePayableContext(Model $payable): array
    {
        if ($payable instanceof PropertyOffer) {
            $payable->loadMissing(['listing.listingType', 'property.category']);
            $listingCode = (string) ($payable->listing?->listingType?->code ?? 'FOR_SALE');
            $categoryCode = (string) ($payable->property?->category?->code ?? '');

            $txType = match (true) {
                $listingCode === 'FOR_LEASE' => InventoryTransactionType::PropertyLeasing,
                $categoryCode === 'LND' => InventoryTransactionType::LandAcquisition,
                default => InventoryTransactionType::PropertyBuying,
            };

            return [
                'inventory_type' => 'property',
                'inventory_id' => (int) $payable->property_id,
                'property_id' => (int) $payable->property_id,
                'listing_id' => $payable->listing_id ? (int) $payable->listing_id : null,
                'project_unit_id' => null,
                'accommodation_unit_id' => null,
                'transaction_type' => $txType,
                'customer_user_id' => (int) $payable->buyer_user_id,
                'subject_type' => PropertyOffer::class,
                'subject_id' => (int) $payable->id,
                'start_date' => null,
                'end_date' => null,
                'is_exclusive_asset_lock' => true,
                'subject_expires_at' => null,
                'subject' => $payable,
            ];
        }

        if ($payable instanceof Booking) {
            $invType = $payable->accommodation_unit_id ? 'accommodation_unit' : 'property';
            $invId = (int) ($payable->accommodation_unit_id ?: $payable->property_id);

            return [
                'inventory_type' => $invType,
                'inventory_id' => $invId,
                'property_id' => (int) $payable->property_id,
                'listing_id' => $payable->listing_id ? (int) $payable->listing_id : null,
                'project_unit_id' => null,
                'accommodation_unit_id' => $payable->accommodation_unit_id ? (int) $payable->accommodation_unit_id : null,
                'transaction_type' => InventoryTransactionType::ShortStay,
                'customer_user_id' => (int) $payable->guest_user_id,
                'subject_type' => Booking::class,
                'subject_id' => (int) $payable->id,
                'start_date' => $payable->check_in_date?->toDateString(),
                'end_date' => $payable->check_out_date?->toDateString(),
                'is_exclusive_asset_lock' => false,
                'subject_expires_at' => $payable->hold_expires_at,
                'subject' => $payable,
            ];
        }

        if ($payable instanceof UnitReservation) {
            return [
                'inventory_type' => 'project_unit',
                'inventory_id' => (int) $payable->project_unit_id,
                'property_id' => null,
                'listing_id' => null,
                'project_unit_id' => (int) $payable->project_unit_id,
                'accommodation_unit_id' => null,
                'transaction_type' => InventoryTransactionType::ProjectUnitPurchase,
                'customer_user_id' => (int) $payable->buyer_user_id,
                'subject_type' => UnitReservation::class,
                'subject_id' => (int) $payable->id,
                'start_date' => null,
                'end_date' => null,
                'is_exclusive_asset_lock' => true,
                'subject_expires_at' => $payable->hold_expires_at,
                'subject' => $payable,
            ];
        }

        if ($payable instanceof ContractInstallment || $payable instanceof DeveloperSalesContract) {
            /** @var DeveloperSalesContract $contract */
            $contract = $payable instanceof ContractInstallment
                ? ($payable->contract ?? DeveloperSalesContract::query()->findOrFail($payable->contract_id))
                : $payable;

            return [
                'inventory_type' => 'project_unit',
                'inventory_id' => (int) $contract->project_unit_id,
                'property_id' => null,
                'listing_id' => null,
                'project_unit_id' => (int) $contract->project_unit_id,
                'accommodation_unit_id' => null,
                'transaction_type' => InventoryTransactionType::ProjectUnitPurchase,
                'customer_user_id' => (int) $contract->buyer_user_id,
                'subject_type' => DeveloperSalesContract::class,
                'subject_id' => (int) $contract->id,
                'start_date' => null,
                'end_date' => null,
                'is_exclusive_asset_lock' => true,
                'subject_expires_at' => null,
                'subject' => $contract,
            ];
        }

        if ($payable instanceof RentSchedule || $payable instanceof Lease) {
            /** @var Lease $lease */
            $lease = $payable instanceof RentSchedule
                ? ($payable->lease ?? Lease::query()->findOrFail($payable->lease_id))
                : $payable;
            $lease->loadMissing(['originatingApplication.listing.listingType', 'property.listings.listingType']);

            $listing = $lease->originatingApplication?->listing ?? $lease->property?->listings?->first();
            $listingCode = (string) ($listing?->listingType?->code ?? 'FOR_RENT');
            $txType = ($listingCode === 'FOR_LEASE')
                ? InventoryTransactionType::PropertyLeasing
                : InventoryTransactionType::PropertyRenting;

            $invType = $lease->project_unit_id ? 'project_unit' : 'property';
            $invId = (int) ($lease->project_unit_id ?: $lease->property_id);

            return [
                'inventory_type' => $invType,
                'inventory_id' => $invId,
                'property_id' => $lease->property_id ? (int) $lease->property_id : null,
                'listing_id' => $listing?->id ? (int) $listing->id : null,
                'project_unit_id' => $lease->project_unit_id ? (int) $lease->project_unit_id : null,
                'accommodation_unit_id' => null,
                'transaction_type' => $txType,
                'customer_user_id' => (int) $lease->tenant_id,
                'subject_type' => Lease::class,
                'subject_id' => (int) $lease->id,
                'start_date' => $lease->start_date?->toDateString(),
                'end_date' => $lease->end_date?->toDateString(),
                'is_exclusive_asset_lock' => false,
                'subject_expires_at' => null,
                'subject' => $lease,
            ];
        }

        throw new InventoryConflictException('Unsupported inventory payable subject for hold tracking: '.$payable::class);
    }

    /**
     * Privacy-safe availability summary for a physical Property / Land / Stay / Rental / Lease asset.
     *
     * @return array{
     *   status: string,
     *   is_available_for_viewer: bool,
     *   is_viewer_hold_owner: bool,
     *   blocking_hold: ?InventoryHold,
     *   blocked_until: ?string,
     *   public_badge: string,
     *   public_message: string
     * }
     */
    public function getPropertyAvailability(
        Property $property,
        ?int $viewerUserId = null,
        ?string $startDate = null,
        ?string $endDate = null,
        ?int $accommodationUnitId = null,
        bool $isExclusiveIntent = true,
    ): array {
        if ($property->status === PropertyStatus::Sold) {
            $soldOwnerId = InventoryHold::query()
                ->where('property_id', $property->id)
                ->where('inventory_type', 'property')
                ->where('hold_status', InventoryHoldStatus::Sold->value)
                ->value('customer_user_id');

            if ($soldOwnerId === null) {
                $soldOwnerId = PropertyOffer::query()
                    ->where('property_id', $property->id)
                    ->where('status', 'accepted')
                    ->latest('id')
                    ->value('buyer_user_id');
            }

            $isBuyerOwner = $viewerUserId !== null && $soldOwnerId !== null && (int) $soldOwnerId === $viewerUserId;

            return [
                'status' => 'sold',
                'is_available_for_viewer' => false,
                'is_viewer_hold_owner' => $isBuyerOwner,
                'blocking_hold' => null,
                'blocked_until' => null,
                'public_badge' => $isBuyerOwner ? 'Sold to You' : 'Sold',
                'public_message' => $isBuyerOwner
                    ? 'You have completed payment and acquired this property.'
                    : 'This property has been sold and acquisition is completed.',
            ];
        }

        $activeHolds = InventoryHold::query()
            ->where('property_id', $property->id)
            ->activeUnexpired()
            ->orderByDesc('is_exclusive_asset_lock')
            ->orderByDesc('id')
            ->get();

        // 1. Exclusive whole-property holds (Buy / Land checkout hold, partial reservation, sold)
        foreach ($activeHolds as $hold) {
            if ($hold->inventory_type !== 'property' || ! $hold->is_exclusive_asset_lock) {
                continue;
            }

            if ($viewerUserId !== null && (int) $hold->customer_user_id === $viewerUserId) {
                if ($hold->hold_status === InventoryHoldStatus::Sold) {
                    return [
                        'status' => 'sold',
                        'is_available_for_viewer' => false,
                        'is_viewer_hold_owner' => true,
                        'blocking_hold' => $hold,
                        'blocked_until' => null,
                        'public_badge' => 'Sold to You',
                        'public_message' => 'You have completed payment and acquired this property.',
                    ];
                }

                return [
                    'status' => $hold->hold_status->value,
                    'is_available_for_viewer' => true,
                    'is_viewer_hold_owner' => true,
                    'blocking_hold' => $hold,
                    'blocked_until' => $hold->hold_expires_at?->toIso8601String(),
                    'public_badge' => $hold->hold_status === InventoryHoldStatus::Reserved
                        ? 'Your Active Reservation'
                        : 'Held in Your Checkout',
                    'public_message' => $hold->hold_status === InventoryHoldStatus::Reserved
                        ? 'This property is reserved under your confirmed contract/partial payment.'
                        : 'You hold an active temporary checkout reservation on this property.',
                ];
            }

            $isReserved = $hold->hold_status === InventoryHoldStatus::Reserved;

            return [
                'status' => $hold->hold_status->value,
                'is_available_for_viewer' => false,
                'is_viewer_hold_owner' => false,
                'blocking_hold' => $hold,
                'blocked_until' => $hold->hold_expires_at?->toIso8601String(),
                'public_badge' => $isReserved ? 'Reserved Under Contract' : 'Temporarily Held in Checkout',
                'public_message' => $isReserved
                    ? 'This property is currently reserved under an active confirmed agreement.'
                    : 'Another customer currently has an active checkout hold on this property. Please check back shortly.',
            ];
        }

        // 2. Period holds (Leasing / Renting / Short-Stay)
        $hasDates = ($startDate !== null && $endDate !== null);

        foreach ($activeHolds as $hold) {
            if ($hold->inventory_type === 'project_unit') {
                continue;
            }

            if (! $this->holdConflictsWithTarget($hold, $property->id, $accommodationUnitId, $startDate, $endDate, $isExclusiveIntent)) {
                continue;
            }

            // If checking general browsing availability (no specific future dates supplied), only treat
            // leases/rentals whose term overlaps today or hasn't ended yet, or active temp checkout holds, as occupied badge.
            if (! $hasDates && ! $isExclusiveIntent && $hold->hold_status === InventoryHoldStatus::Occupied) {
                $today = now()->toDateString();
                if ($hold->start_date && $hold->end_date && ($hold->end_date->toDateString() <= $today || $hold->start_date->toDateString() > $today)) {
                    continue;
                }
            }

            $isOwner = $viewerUserId !== null && (int) $hold->customer_user_id === $viewerUserId;
            if ($isOwner) {
                return [
                    'status' => $hold->hold_status->value,
                    'is_available_for_viewer' => true,
                    'is_viewer_hold_owner' => true,
                    'blocking_hold' => $hold,
                    'blocked_until' => $hold->end_date?->toDateString() ?? $hold->hold_expires_at?->toIso8601String(),
                    'public_badge' => $hold->hold_status === InventoryHoldStatus::Occupied
                        ? 'Your Active Occupancy'
                        : 'Your Active Hold',
                    'public_message' => 'This period is held/occupied under your account.',
                ];
            }

            $untilLabel = $hold->end_date?->format('M d, Y');

            return [
                'status' => $hold->hold_status->value,
                'is_available_for_viewer' => false,
                'is_viewer_hold_owner' => false,
                'blocking_hold' => $hold,
                'blocked_until' => $hold->end_date?->toDateString() ?? $hold->hold_expires_at?->toIso8601String(),
                'public_badge' => $hold->hold_status === InventoryHoldStatus::Occupied
                    ? ($untilLabel ? "Occupied Until {$untilLabel}" : 'Occupied / Leased')
                    : 'Dates Temporarily Held',
                'public_message' => $untilLabel
                    ? "Unavailable for overlapping dates through {$untilLabel}. You may select non-overlapping dates."
                    : 'These dates are temporarily held in another checkout.',
            ];
        }

        // 3. Fallback check against legacy PropertyStatus::Reserved / accepted Buy/Land offers / active Lease without InventoryHold row
        if ($property->status === PropertyStatus::Reserved) {
            return [
                'status' => 'reserved',
                'is_available_for_viewer' => false,
                'is_viewer_hold_owner' => false,
                'blocking_hold' => null,
                'blocked_until' => null,
                'public_badge' => 'Reserved Under Contract',
                'public_message' => 'This property is currently reserved under an active transaction.',
            ];
        }

        /** @var PropertyOffer|null $acceptedBuyOffer */
        $acceptedBuyOffer = PropertyOffer::query()
            ->join('listings', 'listings.id', '=', 'property_offers.listing_id')
            ->where('property_offers.property_id', $property->id)
            ->where('property_offers.status', 'accepted')
            ->whereIn('listings.transaction_mode', ['BUY', 'SALE', 'FOR_SALE', 'INVESTMENT'])
            ->where(function (Builder $q): void {
                $q->whereNull('property_offers.expires_at')
                    ->orWhere('property_offers.expires_at', '>', now());
            })
            ->select('property_offers.*')
            ->latest('property_offers.id')
            ->first();

        if ($acceptedBuyOffer) {
            $isBuyerOwner = $viewerUserId !== null && (int) $acceptedBuyOffer->buyer_user_id === $viewerUserId;

            if ($acceptedBuyOffer->isFullyPaid()) {
                return [
                    'status' => 'sold',
                    'is_available_for_viewer' => false,
                    'is_viewer_hold_owner' => $isBuyerOwner,
                    'blocking_hold' => null,
                    'blocked_until' => null,
                    'public_badge' => $isBuyerOwner ? 'Sold to You' : 'Sold',
                    'public_message' => $isBuyerOwner
                        ? 'You have completed payment and acquired this property.'
                        : 'This property has already been bought and is no longer available.',
                ];
            }

            if ($isBuyerOwner) {
                return [
                    'status' => 'under_offer',
                    'is_available_for_viewer' => true,
                    'is_viewer_hold_owner' => true,
                    'blocking_hold' => null,
                    'blocked_until' => null,
                    'public_badge' => 'Offer Accepted — Awaiting Payment',
                    'public_message' => 'Your purchase offer has been accepted. Complete contract signing and payment to finalize.',
                ];
            }

            return [
                'status' => 'reserved',
                'is_available_for_viewer' => false,
                'is_viewer_hold_owner' => false,
                'blocking_hold' => null,
                'blocked_until' => null,
                'public_badge' => 'Offer Accepted / Under Contract',
                'public_message' => 'Another formal purchase offer has already been accepted for this property.',
            ];
        }

        if ($isExclusiveIntent && $property->status === PropertyStatus::UnderOffer) {
            return [
                'status' => 'reserved',
                'is_available_for_viewer' => false,
                'is_viewer_hold_owner' => false,
                'blocking_hold' => null,
                'blocked_until' => null,
                'public_badge' => 'Offer Accepted / Under Contract',
                'public_message' => 'Another formal purchase offer has already been accepted for this property.',
            ];
        }

        $today = now()->toDateString();
        $activeLease = Lease::query()
            ->where('property_id', $property->id)
            ->whereNull('project_unit_id')
            ->whereIn('status', [LeaseStatus::Active->value, LeaseStatus::MoveOutPending->value])
            ->whereDate('end_date', '>', $today)
            ->when($hasDates, function (Builder $q) use ($startDate, $endDate): void {
                $q->whereDate('start_date', '<', $endDate)
                    ->whereDate('end_date', '>', $startDate);
            })
            ->when(! $hasDates, function (Builder $q) use ($today): void {
                $q->whereDate('start_date', '<=', $today);
            })
            ->first();

        if ($activeLease && (! $viewerUserId || (int) $activeLease->tenant_id !== $viewerUserId)) {
            $untilLabel = $activeLease->end_date?->format('M d, Y');

            return [
                'status' => 'occupied',
                'is_available_for_viewer' => false,
                'is_viewer_hold_owner' => false,
                'blocking_hold' => null,
                'blocked_until' => $activeLease->end_date?->toDateString(),
                'public_badge' => $untilLabel ? "Occupied Until {$untilLabel}" : 'Leased / Rented',
                'public_message' => $untilLabel
                    ? "Currently occupied under an active agreement until {$untilLabel}."
                    : 'Currently occupied under an active lease or rental agreement.',
            ];
        }

        return [
            'status' => 'available',
            'is_available_for_viewer' => true,
            'is_viewer_hold_owner' => false,
            'blocking_hold' => null,
            'blocked_until' => null,
            'public_badge' => 'Available',
            'public_message' => 'Available for transaction.',
        ];
    }

    /**
     * Availability summary for an individual ProjectUnit (unit isolation guaranteed).
     *
     * @return array{
     *   status: string,
     *   is_available_for_viewer: bool,
     *   is_viewer_hold_owner: bool,
     *   blocking_hold: ?InventoryHold,
     *   blocked_until: ?string,
     *   public_badge: string,
     *   public_message: string
     * }
     */
    public function getUnitAvailability(ProjectUnit $unit, ?int $viewerUserId = null): array
    {
        if ($unit->status === UnitInventoryStatus::Sold) {
            return [
                'status' => 'sold',
                'is_available_for_viewer' => false,
                'is_viewer_hold_owner' => false,
                'blocking_hold' => null,
                'blocked_until' => null,
                'public_badge' => 'Sold',
                'public_message' => 'This unit has been sold.',
            ];
        }

        if ($unit->status === UnitInventoryStatus::Blocked) {
            return [
                'status' => 'blocked',
                'is_available_for_viewer' => false,
                'is_viewer_hold_owner' => false,
                'blocking_hold' => null,
                'blocked_until' => null,
                'public_badge' => 'Blocked by Developer',
                'public_message' => 'This unit is currently retained by the developer.',
            ];
        }

        $hold = InventoryHold::query()
            ->where('inventory_type', 'project_unit')
            ->where('inventory_id', $unit->id)
            ->activeUnexpired()
            ->orderByDesc('id')
            ->first();

        if ($hold) {
            $isOwner = $viewerUserId !== null && (int) $hold->customer_user_id === $viewerUserId;

            if ($isOwner) {
                return [
                    'status' => $hold->hold_status->value,
                    'is_available_for_viewer' => true,
                    'is_viewer_hold_owner' => true,
                    'blocking_hold' => $hold,
                    'blocked_until' => $hold->hold_expires_at?->toIso8601String(),
                    'public_badge' => $hold->hold_status === InventoryHoldStatus::Reserved
                        ? 'Reserved to You'
                        : 'Held in Your Checkout',
                    'public_message' => 'You currently hold this unit.',
                ];
            }

            return [
                'status' => $hold->hold_status->value,
                'is_available_for_viewer' => false,
                'is_viewer_hold_owner' => false,
                'blocking_hold' => $hold,
                'blocked_until' => $hold->hold_expires_at?->toIso8601String(),
                'public_badge' => $hold->hold_status->isCommitted()
                    ? 'Reserved / Contracted'
                    : 'Held in Checkout',
                'public_message' => 'This unit is currently held or reserved by another buyer.',
            ];
        }

        if ($unit->status === UnitInventoryStatus::Reserved || $unit->status === UnitInventoryStatus::Contracted) {
            return [
                'status' => $unit->status->value,
                'is_available_for_viewer' => false,
                'is_viewer_hold_owner' => false,
                'blocking_hold' => null,
                'blocked_until' => null,
                'public_badge' => $unit->status === UnitInventoryStatus::Contracted ? 'Contracted' : 'Reserved',
                'public_message' => 'This unit is currently reserved or contracted.',
            ];
        }

        return [
            'status' => 'available',
            'is_available_for_viewer' => true,
            'is_viewer_hold_owner' => false,
            'blocking_hold' => null,
            'blocked_until' => null,
            'public_badge' => 'Available',
            'public_message' => 'Unit is available for reservation.',
        ];
    }

    /**
     * Assert a property/listing is eligible for an acquisition action (offer/counter-accept/checkout).
     *
     * @throws InventoryConflictException
     */
    public function assertPropertyEligibleForAcquisition(Property $property, ?int $customerUserId = null): void
    {
        $availability = $this->getPropertyAvailability(
            property: $property,
            viewerUserId: $customerUserId,
            isExclusiveIntent: true,
        );

        if (! $availability['is_available_for_viewer']) {
            throw new InventoryConflictException($availability['public_message']);
        }
    }

    /**
     * Lazily expire stale temporary holds for a specific inventory scope inside an active DB transaction.
     */
    public function expireStaleHoldsForScope(
        string $inventoryType,
        int $inventoryId,
        ?int $propertyId = null
    ): int {
        $staleHolds = InventoryHold::query()
            ->where('is_blocking', true)
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<=', now())
            ->where(function (Builder $q) use ($inventoryType, $inventoryId, $propertyId): void {
                $q->where(function (Builder $inner) use ($inventoryType, $inventoryId): void {
                    $inner->where('inventory_type', $inventoryType)
                        ->where('inventory_id', $inventoryId);
                });

                if ($propertyId !== null && $inventoryType !== 'project_unit') {
                    $q->orWhere('property_id', $propertyId);
                }
            })
            ->lockForUpdate()
            ->get();

        $expiredCount = 0;
        foreach ($staleHolds as $hold) {
            if ($this->expireSingleHold($hold)) {
                $expiredCount++;
            }
        }

        return $expiredCount;
    }

    /**
     * Atomically acquire (or reuse for the same customer) a temporary checkout hold
     * for any payable transaction subject.
     *
     * @throws InventoryConflictException
     */
    public function acquireCheckoutHold(
        User $customer,
        Model $payable,
        ?string $idempotencyKey = null,
        ?int $ttlMinutes = null,
        bool $markPaymentPending = false,
        ?Payment $payment = null,
    ): InventoryHold {
        return DB::transaction(function () use ($customer, $payable, $idempotencyKey, $ttlMinutes, $markPaymentPending, $payment): InventoryHold {
            $ctx = $this->resolvePayableContext($payable);

            if ((int) $customer->id !== $ctx['customer_user_id']) {
                throw new InventoryConflictException('Hold ownership mismatch: customer does not own this transaction.');
            }

            // 1. Lock target asset row to serialize concurrent checkouts (PG + SQLite)
            $lockedAsset = $this->lockUnderlyingAsset($ctx);

            // 2. Lazily expire any stale holds on this scope before evaluating conflicts
            $this->expireStaleHoldsForScope($ctx['inventory_type'], $ctx['inventory_id'], $ctx['property_id']);

            // 3. Enforce canonical domain status constraints (e.g. already sold/expired bookings/units)
            $this->assertSubjectStillEligible($ctx['subject'], $lockedAsset);

            // 4. Reuse customer's own live blocking hold for the same subject without extending timers unexpectedly
            /** @var InventoryHold|null $existingSubjectHold */
            $existingSubjectHold = InventoryHold::query()
                ->where('subject_type', $ctx['subject_type'])
                ->where('subject_id', $ctx['subject_id'])
                ->where('is_blocking', true)
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            if ($existingSubjectHold) {
                if ((int) $existingSubjectHold->customer_user_id !== (int) $customer->id) {
                    throw new InventoryConflictException('This inventory item is currently held or reserved by another customer.');
                }

                if ($existingSubjectHold->hold_status === InventoryHoldStatus::Sold) {
                    throw new InventoryConflictException('This inventory item has already been paid in full and sold.');
                }

                // If temporary hold expired just now, expire it cleanly
                if ($existingSubjectHold->isExpired()) {
                    $this->expireSingleHold($existingSubjectHold);

                    if ($ctx['subject'] instanceof Booking || $ctx['subject'] instanceof UnitReservation) {
                        throw new InventoryConflictException('Your reservation hold has expired. Please check availability and create a new hold.');
                    }
                } else {
                    $updates = [];
                    if ($markPaymentPending && $existingSubjectHold->hold_status === InventoryHoldStatus::Held) {
                        $updates['hold_status'] = InventoryHoldStatus::PaymentPending;
                    }
                    if ($payment !== null) {
                        $updates['payment_id'] = $payment->id;
                        $updates['payment_reference'] = $payment->reference_code;
                    }
                    if ($updates !== []) {
                        $existingSubjectHold->update($updates);
                    }

                    return $existingSubjectHold->fresh();
                }
            }

            // 5. Check for conflicting active holds across all transaction types
            $conflict = $this->findConflictingBlockingHold($ctx, (int) $customer->id);
            if ($conflict) {
                throw new InventoryConflictException($this->privacySafeConflictMessage($conflict));
            }

            // Also check active Lease/Booking records that predate inventory_holds
            $this->assertNoLegacyDomainOverlap($ctx, (int) $customer->id);

            // 6. Compute authoritative expiration timestamp (honoring Booking / UnitReservation existing expiry if earlier)
            $minutes = $ttlMinutes ?? $this->defaultHoldMinutes();
            $expiresAt = CarbonImmutable::now()->addMinutes($minutes);
            if ($ctx['subject_expires_at'] !== null) {
                $subjectExp = CarbonImmutable::instance($ctx['subject_expires_at']);
                if ($subjectExp->isPast()) {
                    throw new InventoryConflictException('Your temporary reservation hold has expired. Please check availability again.');
                }
                $expiresAt = $subjectExp;
            }

            $previousPropertyStatus = ($lockedAsset instanceof Property) ? $lockedAsset->status->value : null;

            $status = $this->initialHoldStatusForSubject($ctx['subject'], $markPaymentPending);
            $effectiveExpiry = $status->isCommitted() ? null : $expiresAt;

            try {
                /** @var InventoryHold $hold */
                $hold = InventoryHold::query()->create([
                    'uuid' => (string) Str::uuid(),
                    'hold_code' => 'INV-'.date('Y').'-'.str_pad((string) random_int(1, 9999999), 7, '0', STR_PAD_LEFT),
                    'idempotency_key' => $idempotencyKey ?: ('hold:'.$ctx['subject_type'].':'.$ctx['subject_id'].':'.Str::uuid()),
                    'inventory_type' => $ctx['inventory_type'],
                    'inventory_id' => $ctx['inventory_id'],
                    'property_id' => $ctx['property_id'],
                    'listing_id' => $ctx['listing_id'],
                    'project_unit_id' => $ctx['project_unit_id'],
                    'accommodation_unit_id' => $ctx['accommodation_unit_id'],
                    'transaction_type' => $ctx['transaction_type'],
                    'customer_user_id' => $customer->id,
                    'subject_type' => $ctx['subject_type'],
                    'subject_id' => $ctx['subject_id'],
                    'payment_id' => $payment?->id,
                    'payment_reference' => $payment?->reference_code,
                    'start_date' => $ctx['start_date'],
                    'end_date' => $ctx['end_date'],
                    'hold_status' => $status,
                    'is_exclusive_asset_lock' => $ctx['is_exclusive_asset_lock'],
                    'is_blocking' => true,
                    'hold_expires_at' => $effectiveExpiry,
                    'converted_at' => $status->isCommitted() ? now() : null,
                    'metadata_json' => [
                        'previous_property_status' => $previousPropertyStatus,
                    ],
                ]);
            } catch (QueryException $e) {
                $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
                if (in_array($sqlState, ['23505', '23P01', '23000'], true)) {
                    throw new InventoryConflictException('This inventory item or selected period was just reserved by another customer.', 0, $e);
                }
                throw $e;
            }

            $this->auditService->log(
                action: 'inventory_hold.created',
                auditable: $hold,
                oldValues: null,
                newValues: [
                    'hold_code' => $hold->hold_code,
                    'transaction_type' => $ctx['transaction_type']->value,
                    'inventory_type' => $ctx['inventory_type'],
                    'inventory_id' => $ctx['inventory_id'],
                    'hold_status' => $status->value,
                    'hold_expires_at' => $effectiveExpiry?->toIso8601String(),
                ],
                reason: 'Centralized checkout/reservation hold acquired',
                userId: $customer->id,
            );

            return $hold;
        });
    }

    /**
     * Synchronize or create an authoritative hold for a Booking, UnitReservation, or Lease lifecycle change.
     */
    public function syncDomainHold(
        Model $subject,
        InventoryHoldStatus $targetStatus,
        ?CarbonInterface $expiresAt = null,
        ?string $reason = null,
        ?User $actor = null,
    ): ?InventoryHold {
        return DB::transaction(function () use ($subject, $targetStatus, $expiresAt, $reason, $actor): ?InventoryHold {
            $ctx = $this->resolvePayableContext($subject);
            $lockedAsset = $this->lockUnderlyingAsset($ctx);
            $this->expireStaleHoldsForScope($ctx['inventory_type'], $ctx['inventory_id'], $ctx['property_id']);

            /** @var InventoryHold|null $hold */
            $hold = InventoryHold::query()
                ->where('subject_type', $ctx['subject_type'])
                ->where('subject_id', $ctx['subject_id'])
                ->where('is_blocking', true)
                ->lockForUpdate()
                ->orderByDesc('id')
                ->first();

            if ($targetStatus->isTerminalReleased()) {
                if (! $hold) {
                    return null;
                }

                $oldStatus = $hold->hold_status->value;
                $hold->update([
                    'hold_status' => $targetStatus,
                    'is_blocking' => false,
                    'released_at' => now(),
                    'release_reason' => $reason ?? "Synchronized release ({$targetStatus->value})",
                    'released_by_user_id' => $actor?->id,
                ]);

                $this->auditService->log(
                    action: 'inventory_hold.'.$targetStatus->value,
                    auditable: $hold,
                    oldValues: ['hold_status' => $oldStatus],
                    newValues: ['hold_status' => $targetStatus->value],
                    reason: $reason,
                    userId: $actor?->id,
                );

                return $hold->fresh();
            }

            if ($hold) {
                $updates = [
                    'hold_status' => $targetStatus,
                    'start_date' => $ctx['start_date'],
                    'end_date' => $ctx['end_date'],
                    'hold_expires_at' => $targetStatus->isCommitted() ? null : ($expiresAt ?? $hold->hold_expires_at),
                ];

                if ($targetStatus->isCommitted() && ! $hold->converted_at) {
                    $updates['converted_at'] = now();
                }

                $hold->update($updates);

                return $hold->fresh();
            }

            $conflict = $this->findConflictingBlockingHold($ctx, $ctx['customer_user_id']);
            if ($conflict) {
                throw new InventoryConflictException($this->privacySafeConflictMessage($conflict));
            }

            $previousPropertyStatus = ($lockedAsset instanceof Property) ? $lockedAsset->status->value : null;

            try {
                $hold = InventoryHold::query()->create([
                    'uuid' => (string) Str::uuid(),
                    'hold_code' => 'INV-'.date('Y').'-'.str_pad((string) random_int(1, 9999999), 7, '0', STR_PAD_LEFT),
                    'idempotency_key' => 'sync:'.$ctx['subject_type'].':'.$ctx['subject_id'].':'.Str::uuid(),
                    'inventory_type' => $ctx['inventory_type'],
                    'inventory_id' => $ctx['inventory_id'],
                    'property_id' => $ctx['property_id'],
                    'listing_id' => $ctx['listing_id'],
                    'project_unit_id' => $ctx['project_unit_id'],
                    'accommodation_unit_id' => $ctx['accommodation_unit_id'],
                    'transaction_type' => $ctx['transaction_type'],
                    'customer_user_id' => $ctx['customer_user_id'],
                    'subject_type' => $ctx['subject_type'],
                    'subject_id' => $ctx['subject_id'],
                    'start_date' => $ctx['start_date'],
                    'end_date' => $ctx['end_date'],
                    'hold_status' => $targetStatus,
                    'is_exclusive_asset_lock' => $ctx['is_exclusive_asset_lock'],
                    'is_blocking' => true,
                    'hold_expires_at' => $targetStatus->isCommitted() ? null : $expiresAt,
                    'converted_at' => $targetStatus->isCommitted() ? now() : null,
                    'metadata_json' => [
                        'previous_property_status' => $previousPropertyStatus,
                    ],
                ]);
            } catch (QueryException $e) {
                $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
                if (in_array($sqlState, ['23505', '23P01', '23000'], true)) {
                    throw new InventoryConflictException('Inventory cannot be locked because a conflicting hold or occupancy exists.', 0, $e);
                }
                throw $e;
            }

            return $hold;
        });
    }

    /**
     * Pre-flight conflict validation executed before ledger allocation on payment confirmation.
     * Ensures cancelled holds or late webhooks where another buyer claimed inventory route cleanly
     * into reconciliation without double-selling or over-locking.
     *
     * @throws InventoryConflictException
     */
    public function assertCanConfirmPayment(Payment $payment, ?Model $lockedPayable = null): void
    {
        $payable = $lockedPayable ?? $payment->payable;
        if (! $payable || ! $this->supportsHoldTracking($payable)) {
            return;
        }

        $ctx = $this->resolvePayableContext($payable);
        $lockedAsset = $this->lockUnderlyingAsset($ctx);
        $this->expireStaleHoldsForScope($ctx['inventory_type'], $ctx['inventory_id'], $ctx['property_id']);

        /** @var InventoryHold|null $hold */
        $hold = InventoryHold::query()
            ->where(function (Builder $q) use ($payment, $ctx): void {
                $q->where('payment_id', $payment->id)
                    ->orWhere(function (Builder $sub) use ($ctx): void {
                        $sub->where('subject_type', $ctx['subject_type'])
                            ->where('subject_id', $ctx['subject_id']);
                    });
            })
            ->lockForUpdate()
            ->orderByDesc('is_blocking')
            ->orderByDesc('id')
            ->first();

        if ($hold && $hold->hold_status === InventoryHoldStatus::Cancelled) {
            throw new InventoryConflictException('Payment arrived after the checkout hold was explicitly cancelled.');
        }

        $conflict = $this->findConflictingBlockingHold($ctx, (int) $payment->customer_user_id);
        if ($conflict) {
            throw new InventoryConflictException('Inventory conflict detected upon payment confirmation: '.$this->privacySafeConflictMessage($conflict));
        }

        if ($lockedAsset instanceof Property && $lockedAsset->status === PropertyStatus::Sold) {
            if (! $hold || $hold->hold_status !== InventoryHoldStatus::Sold || (int) $hold->customer_user_id !== (int) $payment->customer_user_id) {
                throw new InventoryConflictException('Property has already been sold to another buyer.');
            }
        }

        if ($lockedAsset instanceof ProjectUnit && $lockedAsset->status === UnitInventoryStatus::Sold) {
            if (! $hold || $hold->hold_status !== InventoryHoldStatus::Sold || (int) $hold->customer_user_id !== (int) $payment->customer_user_id) {
                throw new InventoryConflictException('Project unit has already been sold to another buyer.');
            }
        }

        if ($hold && $hold->hold_status === InventoryHoldStatus::Expired) {
            $this->assertNoLegacyDomainOverlap($ctx, (int) $payment->customer_user_id);

            if ($ctx['subject'] instanceof Booking && $ctx['subject']->status === BookingStatus::Cancelled) {
                throw new InventoryConflictException('Booking was explicitly cancelled and cannot be confirmed.');
            }
            if ($ctx['subject'] instanceof UnitReservation && $ctx['subject']->status === ReservationStatus::Cancelled) {
                throw new InventoryConflictException('Unit reservation was explicitly cancelled and cannot be confirmed.');
            }
        }
    }

    /**
     * Atomically confirm a verified payment and transition the hold and underlying asset
     * into Reserved, Occupied, or Sold. Throws InventoryConflictException if the inventory was
     * reclaimed after expiry by another customer or was explicitly cancelled.
     *
     * @throws InventoryConflictException
     */
    public function confirmPaymentAndCommitHold(Payment $payment, ?Model $lockedPayable = null): ?InventoryHold
    {
        $payable = $lockedPayable ?? $payment->payable;
        if (! $payable) {
            return null;
        }

        return DB::transaction(function () use ($payment, $payable): InventoryHold {
            $ctx = $this->resolvePayableContext($payable);
            $lockedAsset = $this->lockUnderlyingAsset($ctx);
            $this->expireStaleHoldsForScope($ctx['inventory_type'], $ctx['inventory_id'], $ctx['property_id']);

            /** @var InventoryHold|null $hold */
            $hold = InventoryHold::query()
                ->where(function (Builder $q) use ($payment, $ctx): void {
                    $q->where('payment_id', $payment->id)
                        ->orWhere(function (Builder $sub) use ($ctx): void {
                            $sub->where('subject_type', $ctx['subject_type'])
                                ->where('subject_id', $ctx['subject_id']);
                        });
                })
                ->lockForUpdate()
                ->orderByDesc('is_blocking')
                ->orderByDesc('id')
                ->first();

            // Explicit customer or admin cancellation must NEVER auto-resurrect upon a late webhook
            if ($hold && $hold->hold_status === InventoryHoldStatus::Cancelled) {
                throw new InventoryConflictException('Payment arrived after the checkout hold was explicitly cancelled.');
            }

            // Check whether inventory is still free or belongs to this customer
            $conflict = $this->findConflictingBlockingHold($ctx, (int) $payment->customer_user_id);
            if ($conflict) {
                throw new InventoryConflictException('Inventory conflict detected upon late payment confirmation: '.$this->privacySafeConflictMessage($conflict));
            }

            if ($lockedAsset instanceof Property && $lockedAsset->status === PropertyStatus::Sold) {
                // Allow idempotent re-delivery ONLY if this buyer already owns the Sold hold
                if (! $hold || $hold->hold_status !== InventoryHoldStatus::Sold || (int) $hold->customer_user_id !== (int) $payment->customer_user_id) {
                    throw new InventoryConflictException('Property has already been sold to another buyer.');
                }
            }

            if ($lockedAsset instanceof ProjectUnit && $lockedAsset->status === UnitInventoryStatus::Sold) {
                if (! $hold || $hold->hold_status !== InventoryHoldStatus::Sold || (int) $hold->customer_user_id !== (int) $payment->customer_user_id) {
                    throw new InventoryConflictException('Project unit has already been sold to another buyer.');
                }
            }

            // If old temporary hold expired cleanly with zero conflicts, allow clean conflict-free re-reservation
            if ($hold && $hold->hold_status === InventoryHoldStatus::Expired) {
                $this->assertNoLegacyDomainOverlap($ctx, (int) $payment->customer_user_id);

                if ($ctx['subject'] instanceof Booking && $ctx['subject']->status === BookingStatus::Cancelled) {
                    throw new InventoryConflictException('Booking was explicitly cancelled and cannot be confirmed.');
                }
                if ($ctx['subject'] instanceof UnitReservation && $ctx['subject']->status === ReservationStatus::Cancelled) {
                    throw new InventoryConflictException('Unit reservation was explicitly cancelled and cannot be confirmed.');
                }

                // Re-activate into a new blocking hold record so partial unique & GiST constraints evaluate fresh
                $hold = null;
            }

            $committedStatus = $this->determineCommittedStatus($ctx['subject']);

            if (! $hold || ! $hold->is_blocking) {
                $previousPropertyStatus = ($lockedAsset instanceof Property) ? $lockedAsset->status->value : null;

                try {
                    $hold = InventoryHold::query()->create([
                        'uuid' => (string) Str::uuid(),
                        'hold_code' => 'INV-'.date('Y').'-'.str_pad((string) random_int(1, 9999999), 7, '0', STR_PAD_LEFT),
                        'idempotency_key' => 'confirm:'.$payment->id.':'.Str::uuid(),
                        'inventory_type' => $ctx['inventory_type'],
                        'inventory_id' => $ctx['inventory_id'],
                        'property_id' => $ctx['property_id'],
                        'listing_id' => $ctx['listing_id'],
                        'project_unit_id' => $ctx['project_unit_id'],
                        'accommodation_unit_id' => $ctx['accommodation_unit_id'],
                        'transaction_type' => $ctx['transaction_type'],
                        'customer_user_id' => (int) $payment->customer_user_id,
                        'subject_type' => $ctx['subject_type'],
                        'subject_id' => $ctx['subject_id'],
                        'payment_id' => $payment->id,
                        'payment_reference' => $payment->reference_code,
                        'start_date' => $ctx['start_date'],
                        'end_date' => $ctx['end_date'],
                        'hold_status' => $committedStatus,
                        'is_exclusive_asset_lock' => $ctx['is_exclusive_asset_lock'],
                        'is_blocking' => true,
                        'hold_expires_at' => null,
                        'converted_at' => now(),
                        'metadata_json' => [
                            'previous_property_status' => $previousPropertyStatus,
                            'confirmed_payment_reference' => $payment->reference_code,
                        ],
                    ]);
                } catch (QueryException $e) {
                    $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());
                    if (in_array($sqlState, ['23505', '23P01', '23000'], true)) {
                        throw new InventoryConflictException('Database concurrency constraint blocked confirming payment due to competing inventory reservation.', 0, $e);
                    }
                    throw $e;
                }
            } else {
                $hold->update([
                    'hold_status' => $committedStatus,
                    'is_blocking' => true,
                    'hold_expires_at' => null,
                    'converted_at' => $hold->converted_at ?? now(),
                    'payment_id' => $payment->id,
                    'payment_reference' => $payment->reference_code,
                ]);
            }

            $this->applyCommittedAssetTransitions($ctx['subject'], $lockedAsset, $committedStatus, $payment->customer_user_id);

            $this->auditService->log(
                action: 'inventory_hold.committed',
                auditable: $hold,
                oldValues: null,
                newValues: [
                    'hold_status' => $committedStatus->value,
                    'payment_reference' => $payment->reference_code,
                    'inventory_type' => $ctx['inventory_type'],
                    'inventory_id' => $ctx['inventory_id'],
                ],
                reason: 'Payment confirmed and inventory lock committed',
                userId: $payment->customer_user_id,
            );

            return $hold->fresh();
        });
    }

    /**
     * Release temporary uncommitted checkout holds when payment fails or the customer cancels checkout.
     * Already-committed holds (Reserved/Occupied/Sold) are preserved so partial/installment retries remain protected.
     */
    public function releaseHoldOnFailureOrCancel(
        Payment $payment,
        string $reason,
        bool $isCustomerCancel = false,
        ?int $actorUserId = null,
    ): ?InventoryHold {
        $payable = $payment->payable;

        return DB::transaction(function () use ($payment, $payable, $reason, $isCustomerCancel, $actorUserId): ?InventoryHold {
            /** @var InventoryHold|null $hold */
            $hold = InventoryHold::query()
                ->where('payment_id', $payment->id)
                ->where('is_blocking', true)
                ->lockForUpdate()
                ->first();

            if (! $hold && $payable) {
                $ctx = $this->resolvePayableContext($payable);
                $hold = InventoryHold::query()
                    ->where('subject_type', $ctx['subject_type'])
                    ->where('subject_id', $ctx['subject_id'])
                    ->where('customer_user_id', $payment->customer_user_id)
                    ->where('is_blocking', true)
                    ->lockForUpdate()
                    ->first();
            }

            if (! $hold) {
                return null;
            }

            // CRITICAL: Only release temporary holds (held / payment_pending). Never un-sell or break active leases.
            if (! $hold->hold_status->isTemporary()) {
                return $hold;
            }

            $newStatus = $isCustomerCancel ? InventoryHoldStatus::Cancelled : InventoryHoldStatus::Released;
            $oldStatus = $hold->hold_status->value;

            $hold->update([
                'hold_status' => $newStatus,
                'is_blocking' => false,
                'released_at' => now(),
                'release_reason' => $reason,
                'released_by_user_id' => $actorUserId ?? $payment->customer_user_id,
            ]);

            $this->restoreUncommittedSubjectAndAsset($hold, $reason, $isCustomerCancel);

            $this->auditService->log(
                action: $isCustomerCancel ? 'inventory_hold.cancelled' : 'inventory_hold.released_on_failure',
                auditable: $hold,
                oldValues: ['hold_status' => $oldStatus],
                newValues: ['hold_status' => $newStatus->value],
                reason: $reason,
                userId: $actorUserId ?? $payment->customer_user_id,
            );

            $this->notifyCustomer($hold, 'inventory.hold_released', [
                'hold_code' => $hold->hold_code,
                'reason' => $reason,
            ]);

            return $hold->fresh();
        });
    }

    /**
     * Admin-only audited force-release of a blocking non-Sold hold.
     *
     * @throws InventoryConflictException
     */
    public function forceReleaseHold(InventoryHold $hold, User $admin, string $reason): InventoryHold
    {
        if (trim($reason) === '') {
            throw new InventoryConflictException('A documented audit reason is required to force-release an inventory hold.');
        }

        return DB::transaction(function () use ($hold, $admin, $reason): InventoryHold {
            /** @var InventoryHold $lockedHold */
            $lockedHold = InventoryHold::query()->lockForUpdate()->findOrFail($hold->id);

            if ($lockedHold->hold_status === InventoryHoldStatus::Sold) {
                throw new InventoryConflictException('Completed Sold inventory holds cannot be force-released.');
            }

            if (! $lockedHold->is_blocking) {
                throw new InventoryConflictException('This inventory hold is already released or inactive.');
            }

            $oldStatus = $lockedHold->hold_status->value;

            $lockedHold->update([
                'hold_status' => InventoryHoldStatus::Released,
                'is_blocking' => false,
                'released_at' => now(),
                'release_reason' => 'Admin force-release: '.$reason,
                'released_by_user_id' => $admin->id,
            ]);

            $this->restoreUncommittedSubjectAndAsset($lockedHold, 'Admin force-release: '.$reason, false);

            // If a lease hold was force-released, terminate pending lease safely without deleting active history
            if ($lockedHold->subject_type === Lease::class && $lockedHold->subject_id) {
                $lease = Lease::query()->lockForUpdate()->find($lockedHold->subject_id);
                if ($lease && $lease->status === LeaseStatus::PendingSignatures) {
                    $lease->update([
                        'status' => LeaseStatus::Terminated,
                        'terminated_at' => now(),
                        'terminated_by' => $admin->id,
                        'termination_reason' => 'Admin hold force-release: '.$reason,
                    ]);
                }
            }

            $this->auditService->log(
                action: 'inventory_hold.force_released',
                auditable: $lockedHold,
                oldValues: ['hold_status' => $oldStatus],
                newValues: ['hold_status' => InventoryHoldStatus::Released->value],
                reason: $reason,
                userId: $admin->id,
            );

            $this->notifyCustomer($lockedHold, 'inventory.hold_force_released', [
                'hold_code' => $lockedHold->hold_code,
                'reason' => $reason,
            ]);

            return $lockedHold->fresh();
        });
    }

    /**
     * Expire a single blocking hold row cleanly and restore uncommitted underlying states.
     */
    public function expireSingleHold(InventoryHold $hold): bool
    {
        if (! $hold->is_blocking || $hold->hold_expires_at === null || ! $hold->hold_expires_at->isPast()) {
            return false;
        }

        // Committed holds with no expiry or non-temporary statuses are never expired as checkout timeouts
        if (! $hold->hold_status->isTemporary()) {
            return false;
        }

        $oldStatus = $hold->hold_status->value;

        $hold->update([
            'hold_status' => InventoryHoldStatus::Expired,
            'is_blocking' => false,
            'released_at' => now(),
            'release_reason' => 'Temporary checkout hold expired after timeout window',
        ]);

        $this->restoreUncommittedSubjectAndAsset($hold, 'Checkout hold expired', false);

        $this->auditService->log(
            action: 'inventory_hold.expired',
            auditable: $hold,
            oldValues: ['hold_status' => $oldStatus],
            newValues: ['hold_status' => InventoryHoldStatus::Expired->value],
            reason: 'Automatic expiration upon reaching hold_expires_at',
            userId: null,
        );

        $this->notifyCustomer($hold, 'inventory.hold_expired', [
            'hold_code' => $hold->hold_code,
        ]);

        return true;
    }

    /**
     * Find any active, unexpired hold owned by another customer that conflicts with the target inventory/dates.
     *
     * @param  array<string, mixed>  $ctx
     */
    private function findConflictingBlockingHold(array $ctx, int $customerUserId): ?InventoryHold
    {
        $query = InventoryHold::query()->activeUnexpired();

        if ($ctx['inventory_type'] === 'project_unit') {
            $query->where('inventory_type', 'project_unit')
                ->where('inventory_id', $ctx['inventory_id']);
        } else {
            $propertyId = $ctx['property_id'];
            $query->where('property_id', $propertyId)
                ->where('inventory_type', '!=', 'project_unit');
        }

        $candidates = $query->lockForUpdate()->get();

        foreach ($candidates as $candidate) {
            if ((int) $candidate->subject_id === (int) $ctx['subject_id']
                && $candidate->subject_type === $ctx['subject_type']) {
                continue;
            }

            if ($ctx['inventory_type'] === 'project_unit') {
                return $candidate;
            }

            $conflicts = $this->holdConflictsWithTarget(
                hold: $candidate,
                propertyId: (int) $ctx['property_id'],
                accommodationUnitId: $ctx['accommodation_unit_id'],
                startDate: $ctx['start_date'],
                endDate: $ctx['end_date'],
                isExclusiveIntent: (bool) $ctx['is_exclusive_asset_lock'],
            );

            if ($conflicts) {
                // Allow same customer ONLY if they hold the parent Lease for a RentSchedule, never two bookings/offers racing unless distinct dates
                if ((int) $candidate->customer_user_id === $customerUserId
                    && $ctx['subject_type'] === Lease::class
                    && $candidate->subject_type === Lease::class
                    && (int) $candidate->subject_id === (int) $ctx['subject_id']) {
                    continue;
                }

                return $candidate;
            }
        }

        return null;
    }

    private function holdConflictsWithTarget(
        InventoryHold $hold,
        int $propertyId,
        ?int $accommodationUnitId,
        ?string $startDate,
        ?string $endDate,
        bool $isExclusiveIntent,
    ): bool {
        if ((int) $hold->property_id !== $propertyId) {
            return false;
        }

        // Exclusive whole-property lock always conflicts with anything on that property
        if ($hold->inventory_type === 'property' && $hold->is_exclusive_asset_lock) {
            return true;
        }

        // Exclusive buyout intent conflicts with any active temporary hold OR active occupied lease on that property
        if ($isExclusiveIntent) {
            return true;
        }

        // Unit isolation for multi-unit accommodation properties: sibling rooms don't block each other,
        // unless one of the holds covers the entire property ('property').
        if ($accommodationUnitId !== null
            && $hold->inventory_type === 'accommodation_unit'
            && (int) $hold->inventory_id !== $accommodationUnitId) {
            return false;
        }

        // Period vs Period overlap using half-open [start_date, end_date)
        if ($startDate !== null && $endDate !== null && $hold->start_date !== null && $hold->end_date !== null) {
            $hStart = $hold->start_date->toDateString();
            $hEnd = $hold->end_date->toDateString();

            return ($hStart < $endDate) && ($hEnd > $startDate);
        }

        return true;
    }

    /**
     * @param  array<string, mixed>  $ctx
     */
    private function lockUnderlyingAsset(array $ctx): ?Model
    {
        if ($ctx['inventory_type'] === 'project_unit') {
            return ProjectUnit::query()->where('id', $ctx['inventory_id'])->lockForUpdate()->firstOrFail();
        }

        if ($ctx['property_id'] !== null) {
            $property = Property::query()->where('id', $ctx['property_id'])->lockForUpdate()->firstOrFail();
            if ($ctx['accommodation_unit_id'] !== null) {
                AccommodationUnit::query()->where('id', $ctx['accommodation_unit_id'])->lockForUpdate()->first();
            }

            return $property;
        }

        return null;
    }

    private function assertSubjectStillEligible(Model $subject, ?Model $lockedAsset): void
    {
        if ($lockedAsset instanceof Property && $lockedAsset->status === PropertyStatus::Sold) {
            // Allow same customer's PropertyOffer only if it's already Sold (blocked cleanly by hold check above)
            throw new InventoryConflictException('This property has already been sold.');
        }

        if ($subject instanceof Booking) {
            $freshBooking = Booking::query()->lockForUpdate()->findOrFail($subject->id);
            if ($freshBooking->status === BookingStatus::Expired) {
                throw new InventoryConflictException('This booking hold has expired. Please select dates and create a new hold.');
            }
            if ($freshBooking->status === BookingStatus::Cancelled) {
                throw new InventoryConflictException('This booking has been cancelled.');
            }
        }

        if ($subject instanceof UnitReservation) {
            $freshRes = UnitReservation::query()->lockForUpdate()->findOrFail($subject->id);
            if ($freshRes->status === ReservationStatus::Expired) {
                throw new InventoryConflictException('This unit reservation hold has expired.');
            }
            if ($freshRes->status === ReservationStatus::Cancelled) {
                throw new InventoryConflictException('This unit reservation has been cancelled.');
            }
        }

        if ($subject instanceof Lease) {
            $freshLease = Lease::query()->lockForUpdate()->findOrFail($subject->id);
            if (in_array($freshLease->status, [LeaseStatus::Completed, LeaseStatus::Terminated], true)) {
                throw new InventoryConflictException("This lease is '{$freshLease->status->value}' and can no longer hold inventory.");
            }
        }
    }

    /**
     * Guard against pre-existing Booking or Lease rows that don't have an InventoryHold row yet.
     *
     * @param  array<string, mixed>  $ctx
     */
    private function assertNoLegacyDomainOverlap(array $ctx, int $customerUserId): void
    {
        if ($ctx['inventory_type'] === 'project_unit') {
            return;
        }

        $propertyId = (int) $ctx['property_id'];
        $start = $ctx['start_date'];
        $end = $ctx['end_date'];

        // Legacy active/pending Lease check
        $leaseOverlap = Lease::query()
            ->where('property_id', $propertyId)
            ->whereNull('project_unit_id')
            ->whereIn('status', [LeaseStatus::Active->value, LeaseStatus::MoveOutPending->value])
            ->whereDate('end_date', '>', now()->toDateString())
            ->when($start && $end, function (Builder $q) use ($start, $end): void {
                $q->whereDate('start_date', '<', $end)->whereDate('end_date', '>', $start);
            })
            ->where('id', '!=', ($ctx['subject_type'] === Lease::class) ? $ctx['subject_id'] : 0)
            ->first();

        if ($leaseOverlap && (int) $leaseOverlap->tenant_id !== $customerUserId) {
            $until = $leaseOverlap->end_date?->format('M d, Y');
            throw new InventoryConflictException(
                $until
                    ? "This property is currently occupied under an active lease/rental until {$until}."
                    : 'This property is currently occupied under an active lease/rental.'
            );
        }

        // Legacy confirmed Booking overlap check (ignoring expired awaiting_payment bookings)
        $bookingOverlap = Booking::query()
            ->where('property_id', $propertyId)
            ->where(function (Builder $q): void {
                $q->whereIn('status', [
                    BookingStatus::Confirmed->value,
                    BookingStatus::CheckedIn->value,
                    BookingStatus::Active->value,
                ])->orWhere(function (Builder $awaiting): void {
                    $awaiting->where('status', BookingStatus::AwaitingPayment->value)
                        ->where('hold_expires_at', '>', now());
                });
            })
            ->when($ctx['accommodation_unit_id'], fn (Builder $q, int $unitId) => $q->where('accommodation_unit_id', $unitId))
            ->when($start && $end, function (Builder $q) use ($start, $end): void {
                $q->whereDate('check_in_date', '<', $end)->whereDate('check_out_date', '>', $start);
            })
            ->where('id', '!=', ($ctx['subject_type'] === Booking::class) ? $ctx['subject_id'] : 0)
            ->first();

        if ($bookingOverlap) {
            throw new InventoryConflictException('Selected dates conflict with an active reservation on this property.');
        }
    }

    private function initialHoldStatusForSubject(Model $subject, bool $markPaymentPending): InventoryHoldStatus
    {
        if ($subject instanceof DeveloperSalesContract) {
            return $subject->isFullyPaid() ? InventoryHoldStatus::Sold : InventoryHoldStatus::Reserved;
        }

        if ($subject instanceof Lease && $subject->status === LeaseStatus::Active) {
            return InventoryHoldStatus::Occupied;
        }

        if ($subject instanceof PropertyOffer && (float) $subject->total_paid_etb > 0) {
            return $subject->isFullyPaid() ? InventoryHoldStatus::Sold : InventoryHoldStatus::Reserved;
        }

        return $markPaymentPending ? InventoryHoldStatus::PaymentPending : InventoryHoldStatus::Held;
    }

    private function determineCommittedStatus(Model $subject): InventoryHoldStatus
    {
        if ($subject instanceof PropertyOffer) {
            $fresh = PropertyOffer::query()->find($subject->id) ?? $subject;

            return $fresh->isFullyPaid() ? InventoryHoldStatus::Sold : InventoryHoldStatus::Reserved;
        }

        if ($subject instanceof DeveloperSalesContract) {
            $fresh = DeveloperSalesContract::query()->find($subject->id) ?? $subject;

            return $fresh->isFullyPaid() ? InventoryHoldStatus::Sold : InventoryHoldStatus::Reserved;
        }

        if ($subject instanceof UnitReservation) {
            return InventoryHoldStatus::Reserved;
        }

        if ($subject instanceof Booking || $subject instanceof Lease) {
            return InventoryHoldStatus::Occupied;
        }

        return InventoryHoldStatus::PaymentConfirmed;
    }

    private function applyCommittedAssetTransitions(
        Model $subject,
        ?Model $lockedAsset,
        InventoryHoldStatus $committedStatus,
        int $actorUserId,
    ): void {
        if ($lockedAsset instanceof Property) {
            $targetPropStatus = match ($committedStatus) {
                InventoryHoldStatus::Sold => PropertyStatus::Sold,
                InventoryHoldStatus::Reserved => PropertyStatus::Reserved,
                InventoryHoldStatus::Occupied => match (true) {
                    $subject instanceof Lease => $this->resolveOccupiedPropertyStatus($lockedAsset),
                    default => $lockedAsset->status,
                },
                default => $lockedAsset->status,
            };

            if ($targetPropStatus !== $lockedAsset->status) {
                $lockedAsset->status_changed_by_user_id = $actorUserId;
                $lockedAsset->status_change_reason = "Inventory hold committed as {$committedStatus->value}";
                $lockedAsset->status = $targetPropStatus;
                $lockedAsset->save();
            }
        }

        if ($lockedAsset instanceof ProjectUnit) {
            if ($committedStatus === InventoryHoldStatus::Sold && $lockedAsset->status !== UnitInventoryStatus::Sold) {
                $lockedAsset->update(['status' => UnitInventoryStatus::Sold]);
            } elseif ($committedStatus === InventoryHoldStatus::Reserved && $lockedAsset->status === UnitInventoryStatus::Available) {
                $lockedAsset->update(['status' => UnitInventoryStatus::Reserved]);
            }
        }
    }

    private function resolveOccupiedPropertyStatus(Property $property): PropertyStatus
    {
        $property->loadMissing('listings.listingType');
        $code = (string) ($property->listings?->first()?->listingType?->code ?? '');

        return match ($code) {
            'FOR_LEASE' => PropertyStatus::Leased,
            'FOR_RENT' => PropertyStatus::Rented,
            default => PropertyStatus::Occupied,
        };
    }

    private function restoreUncommittedSubjectAndAsset(InventoryHold $hold, string $reason, bool $isCancel): void
    {
        if ($hold->subject_type === Booking::class && $hold->subject_id) {
            $booking = Booking::query()->lockForUpdate()->find($hold->subject_id);
            if ($booking && $booking->status === BookingStatus::AwaitingPayment) {
                $booking->update([
                    'status' => $isCancel ? BookingStatus::Cancelled : BookingStatus::Expired,
                    'cancelled_at' => $isCancel ? now() : $booking->cancelled_at,
                    'cancellation_reason' => $reason,
                ]);
                AvailabilityCalendar::query()
                    ->where('booking_id', $booking->id)
                    ->update(['status' => 'available', 'booking_id' => null]);
            }
        }

        if ($hold->subject_type === UnitReservation::class && $hold->subject_id) {
            $reservation = UnitReservation::query()->lockForUpdate()->find($hold->subject_id);
            if ($reservation && $reservation->status->isActive()) {
                $reservation->update([
                    'status' => $isCancel ? ReservationStatus::Cancelled : ReservationStatus::Expired,
                    'cancelled_at' => $isCancel ? now() : null,
                    'expired_at' => $isCancel ? null : now(),
                    'cancellation_reason' => $reason,
                ]);

                if ($hold->project_unit_id) {
                    $unit = ProjectUnit::query()->lockForUpdate()->find($hold->project_unit_id);
                    if ($unit && $unit->status === UnitInventoryStatus::Reserved) {
                        $unit->update(['status' => UnitInventoryStatus::Available]);
                    }
                }
            }
        }

        if ($hold->property_id && $hold->inventory_type === 'property') {
            $property = Property::query()->lockForUpdate()->find($hold->property_id);
            if ($property && $property->status !== PropertyStatus::Sold) {
                $otherBlocking = InventoryHold::query()
                    ->where('property_id', $property->id)
                    ->where('inventory_type', '!=', 'project_unit')
                    ->where('id', '!=', $hold->id)
                    ->activeUnexpired()
                    ->exists();

                if (! $otherBlocking) {
                    $prev = $hold->metadata_json['previous_property_status'] ?? null;
                    $restoreTo = ($prev && in_array($prev, [PropertyStatus::Available->value, PropertyStatus::UnderOffer->value], true))
                        ? PropertyStatus::from($prev)
                        : PropertyStatus::Available;

                    if (in_array($property->status, [PropertyStatus::Reserved, PropertyStatus::Leased, PropertyStatus::Rented, PropertyStatus::Occupied], true)) {
                        $property->status_change_reason = $reason;
                        $property->status = $restoreTo;
                        $property->save();
                    }
                }
            }
        }
    }

    private function privacySafeConflictMessage(InventoryHold $conflict): string
    {
        if ($conflict->hold_status === InventoryHoldStatus::Sold) {
            return 'This inventory item has already been sold.';
        }

        if ($conflict->hold_status === InventoryHoldStatus::Reserved) {
            return 'This inventory item is currently reserved under an active agreement.';
        }

        if ($conflict->hold_status === InventoryHoldStatus::Occupied) {
            $until = $conflict->end_date?->format('M d, Y');

            return $until
                ? "Selected dates overlap with an active occupancy/lease ending {$until}."
                : 'This property is currently occupied during the selected dates.';
        }

        return 'This inventory item or selected period is temporarily held in another active checkout.';
    }

    private function notifyCustomer(InventoryHold $hold, string $eventKey, array $data): void
    {
        try {
            $service = $this->notificationService;
            if (! $service && app()->bound(MultiChannelNotificationService::class)) {
                $service = app(MultiChannelNotificationService::class);
            }

            if ($service && $hold->customer) {
                $service->send($hold->customer, $eventKey, $data);
            }
        } catch (\Throwable) {
            // Notification dispatch must never roll back atomic inventory release
        }
    }
}
