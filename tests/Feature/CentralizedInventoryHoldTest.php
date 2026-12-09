<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Administration\Models\AuditLog;
use App\Domains\Booking\Actions\CreateBookingHoldAction;
use App\Domains\Booking\Enums\BookingStatus;
use App\Domains\Booking\Models\Booking;
use App\Domains\Company\Models\Company;
use App\Domains\Developer\Actions\ConvertReservationToContractAction;
use App\Domains\Developer\Actions\ReserveProjectUnitAction;
use App\Domains\Developer\Enums\ProjectStatus;
use App\Domains\Developer\Enums\UnitInventoryStatus;
use App\Domains\Developer\Models\BuildingFloor;
use App\Domains\Developer\Models\DeveloperPaymentPlan;
use App\Domains\Developer\Models\DeveloperProfile;
use App\Domains\Developer\Models\DevelopmentProject;
use App\Domains\Developer\Models\PaymentPlanInstallment;
use App\Domains\Developer\Models\ProjectBuilding;
use App\Domains\Developer\Models\ProjectUnit;
use App\Domains\Financial\Models\LedgerEntry;
use App\Domains\Host\Models\Host;
use App\Domains\Inventory\Actions\ExpireInventoryHoldsAction;
use App\Domains\Inventory\Enums\InventoryHoldStatus;
use App\Domains\Inventory\Enums\InventoryTransactionType;
use App\Domains\Inventory\Exceptions\InventoryConflictException;
use App\Domains\Inventory\Models\InventoryHold;
use App\Domains\Inventory\Services\InventoryHoldService;
use App\Domains\Lease\Actions\CreateLeaseContractAction;
use App\Domains\Lease\Actions\SignLeaseContractAction;
use App\Domains\Lease\Enums\LeaseStatus;
use App\Domains\Lease\Models\Lease;
use App\Domains\Listing\Models\Listing;
use App\Domains\Location\Models\Location;
use App\Domains\Offer\Actions\RecordNegotiationTurnAction;
use App\Domains\Offer\Models\PropertyOffer;
use App\Domains\Payment\Actions\InitiatePaymentAction;
use App\Domains\Payment\Actions\ProcessWebhookEventAction;
use App\Domains\Payment\Enums\PaymentMethod;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Enums\PaymentType;
use App\Domains\Payment\Enums\PurchaseAllocationStatus;
use App\Domains\Payment\Models\Payment;
use App\Domains\Property\Enums\PropertyStatus;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\Stay\Models\AccommodationUnit;
use App\Domains\Stay\Models\AccommodationUnitType;
use App\Domains\Stay\Models\StayListingProfile;
use App\Domains\Tenant\Actions\SubmitRentalApplicationAction;
use App\Domains\User\Models\User;
use Carbon\Carbon;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class CentralizedInventoryHoldTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;

    private User $buyerA;

    private User $buyerB;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(DatabaseSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);

        Config::set('services.telebirr.app_key', 'ere_inv_test_key_2026');
        Config::set('services.telebirr.webhook_secret', 'ere_inv_test_key_2026');
        Config::set('services.telebirr.enabled', false);
        Config::set('inventory.hold_duration_minutes', 15);

        $this->seller = $this->makeVerifiedUser('Seller Primary', '+251911700001');
        $this->buyerA = $this->makeVerifiedUser('Buyer Alpha SecretName', '+251911700002', 'buyer_a_private@example.test');
        $this->buyerB = $this->makeVerifiedUser('Buyer Beta', '+251911700003');
        $this->admin = $this->makeVerifiedUser('Platform Admin', '+251911700004');
        $this->admin->assignRole('super_admin');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_property_buying_checkout_hold_blocks_competitor_and_commits_sold_on_full_payment(): void
    {
        [$property, $listing] = $this->createPropertyAndListing('RES', 'FOR_SALE', 'BUY', 2_000_000.00);

        $offerA = $this->createAcceptedOffer($listing, $property, $this->buyerA, 2_000_000.00);
        $offerB = $this->createAcceptedOffer($listing, $property, $this->buyerB, 1_950_000.00);

        $initiate = app(InitiatePaymentAction::class);

        // Buyer A initiates checkout for partial payment (1,000,000 ETB of 2,000,000) -> 15 min temporary hold
        $payA1 = $initiate->execute($this->buyerA, [
            'payable' => $offerA,
            'payment_method' => PaymentMethod::Telebirr,
            'custom_amount_etb' => 1_000_000.00,
        ])['payment'];

        $hold = InventoryHold::query()->where('payment_id', $payA1->id)->firstOrFail();
        $this->assertSame(InventoryTransactionType::PropertyBuying, $hold->transaction_type);
        $this->assertSame(InventoryHoldStatus::PaymentPending, $hold->hold_status);
        $this->assertTrue($hold->is_blocking);
        $this->assertTrue($hold->is_exclusive_asset_lock);
        $this->assertNotNull($hold->hold_expires_at);
        $this->assertEqualsWithDelta(15 * 60, (int) now()->diffInSeconds($hold->hold_expires_at, false), 5);

        // While Buyer A holds property, Buyer B is blocked from initiating payment
        try {
            $initiate->execute($this->buyerB, [
                'payable' => $offerB,
                'payment_method' => PaymentMethod::Telebirr,
                'custom_amount_etb' => 1_950_000.00,
            ]);
            $this->fail('Expected Buyer B to be blocked while Buyer A checkout hold is active.');
        } catch (InventoryConflictException $e) {
            $this->assertStringContainsString('held', strtolower($e->getMessage()));
        }

        // Confirm partial payment -> Hold transitions to Reserved, Property transitions to Reserved
        $webhookResult = $this->deliverTelebirrWebhook($payA1, 'COMPLETED');
        $this->assertSame('success', $webhookResult['status']);

        $hold->refresh();
        $property->refresh();
        $this->assertSame(InventoryHoldStatus::Reserved, $hold->hold_status);
        $this->assertNull($hold->hold_expires_at);
        $this->assertSame(PropertyStatus::Reserved, $property->status);

        // Privacy safety: Buyer B detail page reveals availability lock WITHOUT exposing Buyer A PII
        $detailResponse = $this->actingAs($this->buyerB)->get(route('listings.show', $listing->slug));
        $detailResponse->assertOk();
        $detailResponse->assertSee('Reserved Under Contract');
        $detailResponse->assertDontSee('Buyer Alpha SecretName');
        $detailResponse->assertDontSee('buyer_a_private@example.test');
        $detailResponse->assertDontSee('+251911700002');

        // Same Buyer A pays remaining 1,000,000 ETB -> Hold becomes Sold and Property becomes Sold
        $payA2 = $initiate->execute($this->buyerA, [
            'payable' => $offerA->fresh(),
            'payment_method' => PaymentMethod::Telebirr,
            'custom_amount_etb' => 1_000_000.00,
        ])['payment'];

        $this->deliverTelebirrWebhook($payA2, 'COMPLETED');
        // Replay duplicate webhook callback -> must remain idempotent with zero double posting
        $replay = $this->deliverTelebirrWebhook($payA2, 'COMPLETED', reuseSameKey: true);
        $this->assertSame('duplicate_acknowledged', $replay['status']);

        $hold->refresh();
        $property->refresh();
        $this->assertSame(InventoryHoldStatus::Sold, $hold->hold_status);
        $this->assertSame(PropertyStatus::Sold, $property->status);
        $this->assertSame(1, $payA2->journalPostingGroups()->count());

        // Sold listing no longer shows in search catalog & blocks seller accepting a competing submitted offer
        $searchHtml = $this->actingAs($this->buyerB)->get(route('marketplace.search', ['transaction_mode' => 'BUY']))->getContent();
        $this->assertStringNotContainsString($property->property_code, $searchHtml);

        $pendingOfferC = PropertyOffer::query()->create([
            'uuid' => (string) Str::uuid(),
            'offer_code' => 'OFR-'.Str::upper(Str::random(7)),
            'property_id' => $property->id,
            'listing_id' => $listing->id,
            'buyer_user_id' => $this->buyerB->id,
            'seller_user_id' => $this->seller->id,
            'status' => 'submitted',
            'awaiting_response_from' => 'seller',
            'listed_asking_price_etb' => 2_000_000.00,
            'initial_offer_amount_etb' => 2_000_000.00,
            'latest_amount_etb' => 2_000_000.00,
            'currency' => 'ETB',
            'expires_at' => now()->addDays(7),
        ]);

        $this->expectException(InventoryConflictException::class);
        app(RecordNegotiationTurnAction::class)->executeDatabaseTurn($this->seller, $pendingOfferC, 'accept');
    }

    public function test_land_acquisition_releases_hold_on_payment_failure_and_customer_cancellation(): void
    {
        [$land, $listing] = $this->createPropertyAndListing('LND', 'FOR_SALE', 'BUY', 1_500_000.00);
        $offerA = $this->createAcceptedOffer($listing, $land, $this->buyerA, 1_500_000.00);
        $offerB = $this->createAcceptedOffer($listing, $land, $this->buyerB, 1_500_000.00);

        $initiate = app(InitiatePaymentAction::class);
        $payA = $initiate->execute($this->buyerA, [
            'payable' => $offerA,
            'payment_method' => PaymentMethod::Telebirr,
            'custom_amount_etb' => 1_500_000.00,
        ])['payment'];

        $holdA = InventoryHold::query()->where('payment_id', $payA->id)->firstOrFail();
        $this->assertSame(InventoryTransactionType::LandAcquisition, $holdA->transaction_type);

        // Provider reports failure -> Hold must automatically release back to available
        $failRes = $this->deliverTelebirrWebhook($payA, 'FAILED');
        $this->assertSame('failed_recorded', $failRes['status']);

        $holdA->refresh();
        $this->assertSame(InventoryHoldStatus::Released, $holdA->hold_status);
        $this->assertFalse($holdA->is_blocking);

        // Buyer B opens checkout -> acquires hold cleanly, then cancels via checkout cancellation action
        $this->actingAs($this->buyerB)
            ->get(route('payments.checkout', ['payable_type' => PropertyOffer::class, 'payable_id' => $offerB->id]))
            ->assertOk()
            ->assertSee('Cancel Checkout');

        $holdB = InventoryHold::query()->where('subject_id', $offerB->id)->where('is_blocking', true)->firstOrFail();
        $this->assertSame(InventoryHoldStatus::Held, $holdB->hold_status);

        $this->actingAs($this->buyerB)
            ->post(route('payments.checkout.cancel'), [
                'payable_type' => PropertyOffer::class,
                'payable_id' => $offerB->id,
                'reason' => 'Changed financing plan',
            ])
            ->assertRedirect(route('dashboard'));

        $holdB->refresh();
        $this->assertSame(InventoryHoldStatus::Cancelled, $holdB->hold_status);
        $this->assertFalse($holdB->is_blocking);

        // Buyer A can now re-acquire and complete payment seamlessly
        $payA2 = $initiate->execute($this->buyerA, [
            'payable' => $offerA,
            'payment_method' => PaymentMethod::Telebirr,
            'custom_amount_etb' => 1_500_000.00,
        ])['payment'];
        $this->deliverTelebirrWebhook($payA2, 'COMPLETED');

        $this->assertSame(PropertyStatus::Sold, $land->fresh()->status);
    }

    public function test_short_stay_hold_blocks_overlap_expires_lazily_and_allows_non_overlapping_dates(): void
    {
        [$stayProperty, $listing, $unit] = $this->createShortStayAsset();
        $holdAction = app(CreateBookingHoldAction::class);

        $checkIn1 = now()->addDays(10)->toDateString();
        $checkOut1 = now()->addDays(13)->toDateString();
        $nonOverlapIn = now()->addDays(13)->toDateString();
        $nonOverlapOut = now()->addDays(16)->toDateString();

        // Guest A creates 15-minute hold for [Day 10, Day 13)
        $bookingA = $holdAction->execute($this->buyerA, [
            'listing_id' => $listing->id,
            'accommodation_unit_id' => $unit->id,
            'check_in_date' => $checkIn1,
            'check_out_date' => $checkOut1,
            'adults_count' => 2,
            'idempotency_key' => 'stay-a-'.Str::random(8),
        ]);

        // Non-overlapping checkout-date range [Day 13, Day 16) for Guest B MUST succeed
        $bookingNonOverlap = $holdAction->execute($this->buyerB, [
            'listing_id' => $listing->id,
            'accommodation_unit_id' => $unit->id,
            'check_in_date' => $nonOverlapIn,
            'check_out_date' => $nonOverlapOut,
            'adults_count' => 2,
            'idempotency_key' => 'stay-b-adj-'.Str::random(8),
        ]);
        $this->assertSame(BookingStatus::AwaitingPayment, $bookingNonOverlap->status);

        // Overlapping date [Day 11, Day 14) for Guest B MUST be rejected while Guest A hold is active
        try {
            $holdAction->execute($this->buyerB, [
                'listing_id' => $listing->id,
                'accommodation_unit_id' => $unit->id,
                'check_in_date' => now()->addDays(11)->toDateString(),
                'check_out_date' => now()->addDays(14)->toDateString(),
                'adults_count' => 2,
                'idempotency_key' => 'stay-b-ov-'.Str::random(8),
            ]);
            $this->fail('Expected overlapping stay hold to be rejected.');
        } catch (ValidationException|\InvalidArgumentException $e) {
            $this->assertStringContainsString('unavailable', strtolower($e instanceof ValidationException ? json_encode($e->errors()) : $e->getMessage()));
        }

        // Advance time 16 minutes -> Guest A's unpaid hold expires and lazy cleanup frees [Day 10, Day 13)
        Carbon::setTestNow(now()->addMinutes(16));

        $bookingBReacquired = $holdAction->execute($this->buyerB, [
            'listing_id' => $listing->id,
            'accommodation_unit_id' => $unit->id,
            'check_in_date' => $checkIn1,
            'check_out_date' => $checkOut1,
            'adults_count' => 2,
            'idempotency_key' => 'stay-b-reacq-'.Str::random(8),
        ]);

        $this->assertSame(BookingStatus::Expired, $bookingA->fresh()->status);

        // Confirm Guest B payment -> transitions hold to Occupied and booking to Confirmed
        $payB = app(InitiatePaymentAction::class)->execute($this->buyerB, [
            'payable' => $bookingBReacquired,
            'payment_method' => PaymentMethod::Telebirr,
        ])['payment'];
        $this->deliverTelebirrWebhook($payB, 'COMPLETED');

        $this->assertSame(BookingStatus::Confirmed, $bookingBReacquired->fresh()->status);
        $holdB = InventoryHold::query()->where('subject_type', Booking::class)->where('subject_id', $bookingBReacquired->id)->firstOrFail();
        $this->assertSame(InventoryHoldStatus::Occupied, $holdB->hold_status);
        $this->assertNull($holdB->hold_expires_at);
    }

    public function test_lease_and_rental_occupy_property_until_end_date_and_release_on_expiry_or_termination(): void
    {
        [$rentalProp, $listing] = $this->createPropertyAndListing('RES', 'FOR_RENT', 'RENT', 45_000.00);
        $start = now()->toDateString();
        $end = now()->addMonths(3)->toDateString();

        // Create and mutually sign Lease -> status becomes Active and central hold Occupied until end_date
        $lease = app(CreateLeaseContractAction::class)->execute($this->seller, [
            'property_id' => $rentalProp->id,
            'tenant_id' => $this->buyerA->id,
            'landlord_id' => $this->seller->id,
            'start_date' => $start,
            'end_date' => $end,
            'monthly_rent_etb' => 45_000.00,
            'security_deposit_etb' => 45_000.00,
            'status' => LeaseStatus::PendingSignatures,
        ]);

        $sign = app(SignLeaseContractAction::class);
        $sign->execute($this->buyerA, $lease);
        $lease = $sign->execute($this->seller, $lease->fresh());

        $this->assertSame(LeaseStatus::Active, $lease->status);
        $this->assertSame(PropertyStatus::Rented, $rentalProp->fresh()->status);

        $leaseHold = InventoryHold::query()->where('subject_type', Lease::class)->where('subject_id', $lease->id)->firstOrFail();
        $this->assertSame(InventoryHoldStatus::Occupied, $leaseHold->hold_status);
        $this->assertSame($end, $leaseHold->end_date->toDateString());

        // Competitor Tenant B cannot submit overlapping rental application before end_date
        $submitApp = app(SubmitRentalApplicationAction::class);
        try {
            $submitApp->execute($this->buyerB, [
                'property_id' => $rentalProp->id,
                'listing_id' => $listing->id,
                'desired_move_in_date' => now()->addDays(15)->toDateString(),
                'lease_duration_months' => 6,
                'proposed_monthly_rent_etb' => 46_000.00,
            ]);
            $this->fail('Expected overlapping rental application to be rejected.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('desired_move_in_date', $e->errors());
        }

        // Tenant B applying for non-overlapping future dates starting AFTER end_date succeeds cleanly
        $futureApp = $submitApp->execute($this->buyerB, [
            'property_id' => $rentalProp->id,
            'listing_id' => $listing->id,
            'desired_move_in_date' => now()->addMonths(3)->addDays(2)->toDateString(),
            'lease_duration_months' => 6,
            'proposed_monthly_rent_etb' => 46_000.00,
        ]);
        $this->assertNotNull($futureApp->id);

        // Tenant A paying RentSchedule #1 continues smoothly without conflicting against own Lease hold
        $schedule1 = $lease->rentSchedules()->firstOrFail();
        $rentPay = app(InitiatePaymentAction::class)->execute($this->buyerA, [
            'payable' => $schedule1,
            'payment_method' => PaymentMethod::Telebirr,
        ])['payment'];
        $this->deliverTelebirrWebhook($rentPay, 'COMPLETED');
        $this->assertSame(PaymentStatus::Successful, $rentPay->fresh()->status);

        // Travel past end_date -> running automated sweep completes lease & frees property to Available
        Carbon::setTestNow(now()->addMonths(3)->addDay());
        $sweep = app(ExpireInventoryHoldsAction::class)->execute();
        $this->assertGreaterThanOrEqual(1, $sweep['completed_leases']);
        $this->assertSame(LeaseStatus::Completed, $lease->fresh()->status);
        $this->assertSame(PropertyStatus::Available, $rentalProp->fresh()->status);
        $this->assertFalse($leaseHold->fresh()->is_blocking);

        // Re-verify early termination flow on a fresh lease
        Carbon::setTestNow();
        $lease2 = app(CreateLeaseContractAction::class)->execute($this->seller, [
            'property_id' => $rentalProp->id,
            'tenant_id' => $this->buyerB->id,
            'landlord_id' => $this->seller->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addMonths(6)->toDateString(),
            'monthly_rent_etb' => 48_000.00,
            'security_deposit_etb' => 48_000.00,
            'status' => LeaseStatus::Active,
        ]);
        $this->assertSame(PropertyStatus::Rented, $rentalProp->fresh()->status);

        $this->actingAs($this->seller)
            ->post(route('leases.terminate', $lease2->uuid), ['termination_reason' => 'Mutual tenant early exit'])
            ->assertRedirect(route('leases.show', $lease2->uuid));

        $this->assertSame(LeaseStatus::Terminated, $lease2->fresh()->status);
        $this->assertSame(PropertyStatus::Available, $rentalProp->fresh()->status);
    }

    public function test_project_units_isolate_locks_per_unit_and_mark_sold_when_fully_settled(): void
    {
        [$project, $unitA, $unitB] = $this->createProjectWithTwoUnits();

        $reserveAction = app(ReserveProjectUnitAction::class);
        $resA = $reserveAction->execute($unitA->id, $this->buyerA->id, 'res-a-'.Str::random(6), depositPercentage: 50.0);

        $this->assertSame(UnitInventoryStatus::Reserved, $unitA->fresh()->status);
        $this->assertSame(UnitInventoryStatus::Available, $unitB->fresh()->status);

        // Buyer B cannot reserve Unit A, but CAN reserve Unit B in the same building concurrently
        try {
            $reserveAction->execute($unitA->id, $this->buyerB->id, 'res-b-fail-'.Str::random(6));
            $this->fail('Expected Unit A reservation conflict.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('not available', $e->getMessage());
        }

        $resB = $reserveAction->execute($unitB->id, $this->buyerB->id, 'res-b-ok-'.Str::random(6), depositPercentage: 10.0);
        $this->assertSame(UnitInventoryStatus::Reserved, $unitB->fresh()->status);

        // Convert Unit A reservation -> Sales Contract and pay remaining balance in full
        $contractA = app(ConvertReservationToContractAction::class)->execute($resA->id, true, '127.0.0.1');
        $this->assertSame(UnitInventoryStatus::Contracted, $unitA->fresh()->status);

        $contractHold = InventoryHold::query()
            ->where('inventory_type', 'project_unit')
            ->where('inventory_id', $unitA->id)
            ->where('is_blocking', true)
            ->firstOrFail();
        $this->assertSame(InventoryHoldStatus::Reserved, $contractHold->hold_status);

        $remaining = (float) $contractA->calculateRemainingBalanceEtb();
        $payFull = app(InitiatePaymentAction::class)->execute($this->buyerA, [
            'payable' => $contractA,
            'payment_method' => PaymentMethod::Telebirr,
            'custom_amount_etb' => $remaining,
        ])['payment'];
        $this->deliverTelebirrWebhook($payFull, 'COMPLETED');

        $this->assertSame(UnitInventoryStatus::Sold, $unitA->fresh()->status);
        $this->assertSame(InventoryHoldStatus::Sold, $contractHold->fresh()->hold_status);

        // Unit B stays independent and can be cancelled back to Available without touching Unit A
        $this->actingAs($this->buyerB)
            ->postJson("/api/v1/reservations/{$resB->id}/cancel", ['reason' => 'Buyer switched floor'])
            ->assertOk();

        $this->assertSame(UnitInventoryStatus::Available, $unitB->fresh()->status);
        $this->assertSame(UnitInventoryStatus::Sold, $unitA->fresh()->status);
    }

    public function test_late_webhook_after_expiry_with_competing_buyer_routes_to_account_2040_reconciliation(): void
    {
        [$property, $listing] = $this->createPropertyAndListing('LND', 'FOR_SALE', 'BUY', 1_000_000.00);
        $offerA = $this->createAcceptedOffer($listing, $property, $this->buyerA, 1_000_000.00);
        $offerB = $this->createAcceptedOffer($listing, $property, $this->buyerB, 1_000_000.00);

        $initiate = app(InitiatePaymentAction::class);
        $latePayA = $initiate->execute($this->buyerA, [
            'payable' => $offerA,
            'payment_method' => PaymentMethod::Telebirr,
            'custom_amount_etb' => 1_000_000.00,
        ])['payment'];

        // Hold expires after 15 mins -> automated sweep releases inventory
        Carbon::setTestNow(now()->addMinutes(16));
        Artisan::call('inventory:expire-holds');

        // Buyer B acquires & completes purchase cleanly
        $payB = $initiate->execute($this->buyerB, [
            'payable' => $offerB,
            'payment_method' => PaymentMethod::Telebirr,
            'custom_amount_etb' => 1_000_000.00,
        ])['payment'];
        $this->deliverTelebirrWebhook($payB, 'COMPLETED');
        $this->assertSame(PropertyStatus::Sold, $property->fresh()->status);

        // Late webhook arrives for Buyer A's expired checkout -> must NOT double-sell; preserves in Account 2040
        $lateRes = $this->deliverTelebirrWebhook($latePayA, 'COMPLETED');
        $this->assertSame('unapplied_reconciliation_required', $lateRes['status']);

        $latePayA->refresh();
        $this->assertSame(PaymentStatus::Successful, $latePayA->status);
        $this->assertSame(PurchaseAllocationStatus::ReconciliationRequired, $latePayA->allocation_status);
        $this->assertSame('1000000.00', (string) $latePayA->unapplied_amount_etb);

        $hasLiability2040 = LedgerEntry::query()
            ->whereHas('postingGroup', fn ($q) => $q->where('source_id', $latePayA->id))
            ->whereHas('account', fn ($q) => $q->where('code', '2040'))
            ->exists();
        $this->assertTrue($hasLiability2040);
    }

    public function test_admin_inventory_holds_workbench_authorization_and_audited_force_release(): void
    {
        [$property, $listing] = $this->createPropertyAndListing('RES', 'FOR_SALE', 'BUY', 1_200_000.00);
        $offerA = $this->createAcceptedOffer($listing, $property, $this->buyerA, 1_200_000.00);

        $hold = app(InventoryHoldService::class)->acquireCheckoutHold($this->buyerA, $offerA);

        // Non-admin buyer forbidden from Admin Inventory Holds workbench
        $this->actingAs($this->buyerB)->get(route('admin.inventory-holds.index'))->assertForbidden();
        $this->actingAs($this->buyerB)->post(route('admin.inventory-holds.force-release', $hold->id), ['reason' => 'Attempt hijack'])->assertForbidden();

        // Admin views workbench and force-releases active hold with audit reason
        $this->actingAs($this->admin)->get(route('admin.inventory-holds.index'))
            ->assertOk()
            ->assertSee($hold->hold_code);

        $this->actingAs($this->admin)
            ->post(route('admin.inventory-holds.force-release', $hold->id), ['reason' => 'Manual escrow cancellation verified by compliance'])
            ->assertRedirect(route('admin.inventory-holds.index'));

        $hold->refresh();
        $this->assertSame(InventoryHoldStatus::Released, $hold->hold_status);
        $this->assertFalse($hold->is_blocking);
        $this->assertSame($this->admin->id, (int) $hold->released_by_user_id);

        $this->assertTrue(AuditLog::query()
            ->where('action', 'inventory_hold.force_released')
            ->where('auditable_id', (string) $hold->id)
            ->exists());
    }

    public function test_bought_and_accepted_buy_and_land_listings_are_hidden_from_discovery_and_block_new_offers(): void
    {
        [$availProp, $availListing] = $this->createPropertyAndListing('RES', 'FOR_SALE', 'BUY', 3_000_000.00);
        [$underOfferProp, $underOfferListing] = $this->createPropertyAndListing('RES', 'FOR_SALE', 'BUY', 4_500_000.00);
        [$soldLandProp, $soldLandListing] = $this->createPropertyAndListing('LND', 'FOR_SALE', 'BUY', 6_000_000.00);

        // 1. Accept offer on RES BUY property (UnderOffer, awaiting payment)
        $acceptedOffer = $this->createAcceptedOffer($underOfferListing, $underOfferProp, $this->buyerA, 4_500_000.00);
        $underOfferProp->status = PropertyStatus::UnderOffer;
        $underOfferProp->save();

        // 2. Simulate legacy paid Land BUY offer even before PropertyStatus was synced to Sold
        $paidLandOffer = $this->createAcceptedOffer($soldLandListing, $soldLandProp, $this->buyerA, 6_000_000.00);
        Payment::query()->create([
            'uuid' => (string) Str::uuid(),
            'reference_code' => 'PAY-LEG-'.Str::upper(Str::random(6)),
            'idempotency_key' => 'idem-leg-'.Str::lower(Str::random(10)),
            'customer_user_id' => $this->buyerA->id,
            'property_id' => $soldLandProp->id,
            'payable_type' => PropertyOffer::class,
            'payable_id' => $paidLandOffer->id,
            'payment_method' => PaymentMethod::Telebirr->value,
            'payment_type' => PaymentType::PropertyPurchase->value,
            'principal_amount_etb' => 6_000_000.00,
            'fee_amount_etb' => 0.00,
            'tax_amount_etb' => 0.00,
            'total_amount_etb' => 6_000_000.00,
            'allocated_amount_etb' => 6_000_000.00,
            'allocation_status' => PurchaseAllocationStatus::Allocated->value,
            'status' => PaymentStatus::Successful->value,
            'confirmed_at' => now(),
        ]);

        // Public discovery (Homepage, Search, Listings, Similar Cards, Recommendations) must hide accepted & bought Buy/Land listings
        $homeHtml = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString($availProp->property_code, $homeHtml);
        $this->assertStringNotContainsString($underOfferProp->property_code, $homeHtml);
        $this->assertStringNotContainsString($soldLandProp->property_code, $homeHtml);

        $searchHtml = $this->get(route('marketplace.search', ['mode' => 'BUY']))->assertOk()->getContent();
        $this->assertStringContainsString($availProp->property_code, $searchHtml);
        $this->assertStringNotContainsString($underOfferProp->property_code, $searchHtml);
        $this->assertStringNotContainsString($soldLandProp->property_code, $searchHtml);

        $listingsHtml = $this->get(route('listings.index', ['mode' => 'BUY']))->assertOk()->getContent();
        $this->assertStringContainsString($availProp->property_code, $listingsHtml);
        $this->assertStringNotContainsString($underOfferProp->property_code, $listingsHtml);
        $this->assertStringNotContainsString($soldLandProp->property_code, $listingsHtml);

        $detailAvailHtml = $this->get(route('listings.show', $availListing->slug))->assertOk()->getContent();
        $this->assertStringNotContainsString($underOfferProp->property_code, $detailAvailHtml);
        $this->assertStringNotContainsString($soldLandProp->property_code, $detailAvailHtml);

        // Competing buyer opening direct link cannot submit an offer or see formal offer button
        $underOfferDetail = $this->actingAs($this->buyerB)->get(route('listings.show', $underOfferListing->slug));
        $underOfferDetail->assertOk();
        $underOfferDetail->assertSee('Offer Accepted / Under Contract');
        $underOfferDetail->assertDontSee('Submit Formal Offer');

        $soldLandDetail = $this->actingAs($this->buyerB)->get(route('listings.show', $soldLandListing->slug));
        $soldLandDetail->assertOk();
        $soldLandDetail->assertSee('Sold');
        $soldLandDetail->assertDontSee('Submit Formal Offer');

        // Winning buyer opening paid Land detail sees Sold to You
        $winnerLandDetail = $this->actingAs($this->buyerA)->get(route('listings.show', $soldLandListing->slug));
        $winnerLandDetail->assertOk();
        $winnerLandDetail->assertSee('Sold to You');

        // Direct offer submission endpoints must reject competing KYC-verified buyer offers cleanly
        $this->buyerB->forceFill([
            'national_id_number' => 'FAN-TEST-BUYER-B',
            'verification_level' => 2,
        ])->save();

        $offerAttempt = $this->actingAs($this->buyerB)
            ->from(route('listings.show', $underOfferListing->slug))
            ->post(route('listings.offers.store', $underOfferListing), [
                'offered_amount_etb' => 4_600_000.00,
                'message' => 'Trying to bid after offer acceptance',
            ]);
        $offerAttempt->assertRedirect(route('listings.show', $underOfferListing->slug));
        $offerAttempt->assertSessionHas('error');

        $apiLandAttempt = $this->actingAs($this->buyerB)
            ->postJson("/api/v1/listings/{$soldLandListing->id}/negotiate", [
                'offered_amount' => 6_200_000.00,
            ]);
        $apiLandAttempt->assertStatus(422);

        $this->assertSame(0, PropertyOffer::query()
            ->where('buyer_user_id', $this->buyerB->id)
            ->whereIn('property_id', [$underOfferProp->id, $soldLandProp->id])
            ->count());
    }

    private function makeVerifiedUser(string $name, string $phone, ?string $email = null): User
    {
        return User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => $name,
            'phone' => $phone,
            'email' => $email,
            'phone_verified_at' => now(),
            'status' => 'active',
        ]);
    }

    /**
     * @return array{0: Property, 1: Listing}
     */
    private function createPropertyAndListing(string $catCode, string $ltCode, string $txMode, float $price): array
    {
        $cat = PropertyCategory::query()->where('code', $catCode)->firstOrFail();
        $type = PropertyType::query()->where('category_id', $cat->id)->firstOrFail();
        $ltId = (int) DB::table('listing_types')->where('code', $ltCode)->value('id');

        $property = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'PROP-'.$catCode.'-'.Str::upper(Str::random(6)),
            'title_en' => "{$catCode} Test Property ".Str::random(4),
            'category_id' => $cat->id,
            'property_type_id' => $type->id,
            'owner_id' => $this->seller->id,
            'status' => PropertyStatus::Available,
            'ownership_status' => 'verified',
            'ownership_verified_at' => now(),
            'verification_level' => 2,
        ]);

        $listing = Listing::query()->create([
            'uuid' => (string) Str::uuid(),
            'listing_code' => 'LST-'.Str::upper(Str::random(6)),
            'slug' => 'listing-'.Str::lower(Str::random(8)),
            'property_id' => $property->id,
            'published_by_user_id' => $this->seller->id,
            'listing_type_id' => $ltId,
            'transaction_mode' => $txMode,
            'price_etb' => $price,
            'status' => 'published',
            'published_at' => now(),
        ]);

        return [$property, $listing];
    }

    private function createAcceptedOffer(Listing $listing, Property $property, User $buyer, float $price): PropertyOffer
    {
        $offer = PropertyOffer::query()->create([
            'uuid' => (string) Str::uuid(),
            'offer_code' => 'OFR-'.Str::upper(Str::random(7)),
            'property_id' => $property->id,
            'listing_id' => $listing->id,
            'buyer_user_id' => $buyer->id,
            'seller_user_id' => $this->seller->id,
            'status' => 'accepted',
            'listed_asking_price_etb' => $price,
            'initial_offer_amount_etb' => $price,
            'latest_amount_etb' => $price,
            'currency' => 'ETB',
            'expires_at' => now()->addDays(7),
            'accepted_at' => now(),
        ]);

        $offer->formalizePurchaseAgreement();

        return $offer->fresh();
    }

    /**
     * @return array{0: Property, 1: Listing, 2: AccommodationUnit}
     */
    private function createShortStayAsset(): array
    {
        [$property, $listing] = $this->createPropertyAndListing('HSP', 'SHORT_STAY', 'STAY', 4500.00);

        $host = Host::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $this->seller->id,
            'host_type' => 'individual',
            'display_name' => 'Tx3 Host',
            'status' => 'approved',
        ]);

        $profile = StayListingProfile::query()->create([
            'listing_id' => $listing->id,
            'property_id' => $property->id,
            'host_id' => $host->id,
            'stay_type' => 'entire_place',
            'max_guests' => 4,
            'base_nightly_rate_etb' => 4500.00,
            'min_stay_nights' => 1,
            'max_stay_nights' => 30,
            'hold_duration_minutes' => 15,
            'instant_book_enabled' => true,
            'status' => 'active',
        ]);

        $unitType = AccommodationUnitType::query()->create([
            'stay_listing_profile_id' => $profile->id,
            'property_id' => $property->id,
            'name_en' => 'Entire Villa',
            'max_guests' => 4,
            'base_nightly_rate_etb' => 4500.00,
            'total_rooms_count' => 1,
        ]);

        $unit = AccommodationUnit::query()->create([
            'unit_type_id' => $unitType->id,
            'property_id' => $property->id,
            'unit_number_or_code' => 'STAY-'.Str::upper(Str::random(4)),
            'status' => 'ready',
        ]);

        return [$property, $listing, $unit];
    }

    /**
     * @return array{0: DevelopmentProject, 1: ProjectUnit, 2: ProjectUnit}
     */
    private function createProjectWithTwoUnits(): array
    {
        $company = Company::query()->create([
            'uuid' => (string) Str::uuid(),
            'owner_user_id' => $this->seller->id,
            'name_en' => 'Addis Skyline Developers',
            'legal_name' => 'Addis Skyline Developers PLC',
            'company_type' => 'developer',
            'license_number' => 'DEV-LIC-'.random_int(1000, 9999),
            'status' => 'active',
        ]);

        $devProfile = DeveloperProfile::query()->create([
            'user_id' => $this->seller->id,
            'company_id' => $company->id,
            'developer_code' => 'DEV-INV-'.random_int(100, 999),
            'registration_number' => 'REG-'.random_int(10000, 99999),
            'tin_number' => '1234567890',
            'verification_status' => 'verified',
        ]);

        $city = Location::query()->firstOrCreate(
            ['slug' => 'addis-ababa-inv'],
            ['name_en' => 'Addis Ababa', 'level' => 'city', 'code' => 'AA', 'is_active' => true]
        );

        $project = DevelopmentProject::query()->create([
            'uuid' => (string) Str::uuid(),
            'developer_id' => $devProfile->id,
            'company_id' => $company->id,
            'project_code' => 'PRJ-INV-'.random_int(100, 999),
            'slug' => 'prj-inv-'.Str::lower(Str::random(6)),
            'title_en' => 'Bole Luxury Residences',
            'city_id' => $city->id,
            'project_type' => 'residential_complex',
            'status' => ProjectStatus::UnderConstruction,
            'sales_status' => 'selling',
        ]);

        $plan = DeveloperPaymentPlan::query()->create([
            'project_id' => $project->id,
            'name_en' => 'Two-Milestone Plan (50/50)',
            'is_default' => true,
            'is_active' => true,
            'version' => 1,
        ]);

        PaymentPlanInstallment::query()->create([
            'payment_plan_id' => $plan->id,
            'sequence_number' => 1,
            'milestone_label_en' => 'Reservation Deposit',
            'percentage' => 50.0,
            'trigger_milestone_code' => 'CONTRACT_SIGNING',
            'due_days_after_trigger' => 0,
        ]);
        PaymentPlanInstallment::query()->create([
            'payment_plan_id' => $plan->id,
            'sequence_number' => 2,
            'milestone_label_en' => 'Final Completion Settlement',
            'percentage' => 50.0,
            'trigger_milestone_code' => 'HANDOVER',
            'due_days_after_trigger' => 30,
        ]);

        $building = ProjectBuilding::query()->create([
            'project_id' => $project->id,
            'name_en' => 'Tower A',
            'building_code' => 'TWR-A',
            'total_floors' => 5,
        ]);

        $floor = BuildingFloor::query()->create([
            'project_id' => $project->id,
            'building_id' => $building->id,
            'floor_number' => 1,
            'floor_label' => '1st Floor',
        ]);

        $unitA = ProjectUnit::query()->create([
            'project_id' => $project->id,
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'unit_number' => 'A-101',
            'floor_number' => 1,
            'unit_type' => '2br',
            'area_sqm' => 110.00,
            'bedrooms' => 2,
            'bathrooms' => 2,
            'price_etb' => 6_000_000.00,
            'status' => UnitInventoryStatus::Available,
        ]);

        $unitB = ProjectUnit::query()->create([
            'project_id' => $project->id,
            'building_id' => $building->id,
            'floor_id' => $floor->id,
            'unit_number' => 'A-102',
            'floor_number' => 1,
            'unit_type' => '3br',
            'area_sqm' => 145.00,
            'bedrooms' => 3,
            'bathrooms' => 2,
            'price_etb' => 8_000_000.00,
            'status' => UnitInventoryStatus::Available,
        ]);

        return [$project, $unitA, $unitB];
    }

    /**
     * @return array<string, mixed>
     */
    private function deliverTelebirrWebhook(Payment $payment, string $status, bool $reuseSameKey = false): array
    {
        $appKey = (string) config('services.telebirr.app_key');
        static $lastKey = null;
        $eventKey = $reuseSameKey && $lastKey ? $lastKey : 'EVT-'.Str::random(12);
        $lastKey = $eventKey;

        $payload = [
            'msisdn' => $eventKey,
            'tradeStatus' => $status,
            'outTradeNo' => $payment->reference_code,
            'tradeNo' => 'TB-'.Str::random(8),
            'totalAmount' => (float) $payment->total_amount_etb,
            'tradeTime' => now()->toIso8601String(),
        ];

        $raw = (string) json_encode($payload);
        $sig = hash_hmac('sha256', $raw, $appKey);

        return app(ProcessWebhookEventAction::class)->execute(
            provider: 'telebirr',
            headers: ['x-signature' => $sig],
            rawBody: $raw,
            rawPayload: $payload,
            signature: $sig,
        );
    }
}
