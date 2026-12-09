<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Booking\Enums\BookingStatus;
use App\Domains\Booking\Models\Booking;
use App\Domains\Cleaning\Enums\CleaningTaskStatus;
use App\Domains\Cleaning\Models\CleaningTask;
use App\Domains\Dispute\Models\SecurityDeposit;
use App\Domains\Financial\Enums\PayoutSchedule;
use App\Domains\Financial\Enums\PayoutStatus;
use App\Domains\Financial\Models\HostPayout;
use App\Domains\Financial\Models\HostPayoutDestination;
use App\Domains\Host\Models\Host;
use App\Domains\Listing\Enums\ListingStatus;
use App\Domains\Listing\Models\Listing;
use App\Domains\Listing\Models\ListingType;
use App\Domains\Property\Enums\PropertyStatus;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\Review\Actions\SubmitStayReviewAction;
use App\Domains\Stay\Models\AccommodationUnit;
use App\Domains\Stay\Models\AccommodationUnitType;
use App\Domains\Stay\Models\StayListingProfile;
use App\Domains\User\Models\User;
use Database\Seeders\EthiopianLocationsSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class HostDashboardRealDataTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
        $this->seed(EthiopianLocationsSeeder::class);
    }

    public function test_host_dashboard_shows_real_zero_states_with_no_simulated_fallback_data(): void
    {
        $hostUser = $this->createUser('host', '+251911400100', 'Empty Host');
        Host::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $hostUser->id,
            'host_type' => 'individual_owner',
            'display_name' => 'Clean Real Empty Host',
            'status' => 'active',
        ]);

        $response = $this->actingAs($hostUser)->get('/host/dashboard');

        $response->assertOk()
            ->assertSee('Clean Real Empty Host')
            ->assertSee('No housekeeping tasks in the database for this host yet.')
            ->assertSee('No reservations recorded for this host yet.')
            ->assertSee('No security deposit escrow entries recorded for this host yet.')
            ->assertDontSee('Villa A — Bole Medhanialem')
            ->assertDontSee('Tigist Alemu')
            ->assertDontSee('CLN-2026-000412')
            ->assertDontSee('Deposit Settlement Simulator')
            ->assertDontSee('Review &amp; Anti-Spam Moderation', false)
            ->assertDontSee('850,000');
    }

    public function test_host_dashboard_renders_real_bookings_payouts_tasks_and_enforces_double_blind_reviews(): void
    {
        [$hostUser, $host, $property, $unit, $listing, $profile] = $this->createHostWithStayUnit('+251911400201', 'Selam Stay Villa');
        $guestUser = $this->createUser('buyer', '+251911400202', 'Dawit Guest');

        $booking = Booking::query()->create([
            'uuid' => (string) Str::uuid(),
            'booking_code' => 'BK-REAL-DATA-101',
            'idempotency_key' => (string) Str::uuid(),
            'listing_id' => $listing->id,
            'property_id' => $property->id,
            'stay_listing_profile_id' => $profile->id,
            'accommodation_unit_id' => $unit->id,
            'host_id' => $host->id,
            'guest_user_id' => $guestUser->id,
            'booking_mode' => 'instant_book',
            'check_in_date' => now()->subDays(3)->toDateString(),
            'check_out_date' => now()->subHours(12)->toDateString(),
            'nights_count' => 3,
            'adults_count' => 2,
            'children_count' => 0,
            'infants_count' => 0,
            'pets_count' => 0,
            'accommodation_raw_subtotal_etb' => 24000,
            'discount_amount_etb' => 0,
            'accommodation_net_subtotal_etb' => 24000,
            'cleaning_fee_etb' => 1000,
            'platform_fee_etb' => 1200,
            'tax_amount_etb' => 0,
            'security_deposit_etb' => 4500,
            'total_amount_etb' => 29500,
            'currency' => 'ETB',
            'cancellation_policy' => 'flexible',
            'status' => BookingStatus::CheckedOut,
            'checked_out_at' => now()->subHours(12),
        ]);

        CleaningTask::query()->create([
            'uuid' => (string) Str::uuid(),
            'task_code' => 'CLN-REAL-9001',
            'booking_id' => $booking->id,
            'property_id' => $property->id,
            'accommodation_unit_id' => $unit->id,
            'host_id' => $host->id,
            'scheduled_date' => now()->toDateString(),
            'status' => CleaningTaskStatus::Pending,
        ]);

        $dest = HostPayoutDestination::query()->create([
            'uuid' => (string) Str::uuid(),
            'host_id' => $host->id,
            'user_id' => $hostUser->id,
            'channel' => 'bank_transfer',
            'institution_name' => 'Commercial Bank of Ethiopia',
            'account_holder_name' => 'Selam Host',
            'account_number_encrypted' => encrypt('1000999888777'),
            'account_number_masked' => '1000****8777',
            'is_verified' => true,
            'is_primary' => true,
            'status' => 'active',
        ]);

        HostPayout::query()->create([
            'uuid' => (string) Str::uuid(),
            'payout_reference' => 'PO-REAL-8801',
            'host_id' => $host->id,
            'booking_id' => $booking->id,
            'payout_destination_id' => $dest->id,
            'schedule_type' => PayoutSchedule::AfterCheckin,
            'scheduled_for' => now()->addDay(),
            'gross_revenue_etb' => 25000,
            'platform_deductions_etb' => 1200,
            'adjustments_amount_etb' => 0,
            'net_payable_etb' => 23800,
            'currency' => 'ETB',
            'status' => PayoutStatus::Approved,
        ]);

        SecurityDeposit::query()->create([
            'uuid' => (string) Str::uuid(),
            'booking_id' => $booking->id,
            'host_id' => $host->id,
            'guest_user_id' => $guestUser->id,
            'held_amount_etb' => 4500,
            'deducted_amount_etb' => 0,
            'released_to_guest_etb' => 0,
            'status' => SecurityDeposit::STATUS_HELD,
        ]);

        $secretGuestComment = 'Private double-blind guest comment xyz789';
        app(SubmitStayReviewAction::class)->execute(
            booking: $booking,
            reviewer: $guestUser,
            direction: 'guest_to_host',
            scores: ['cleanliness' => 5, 'accuracy' => 5, 'communication' => 5, 'location' => 5, 'value' => 5],
            publicComment: $secretGuestComment,
        );

        // Before host submits host_to_guest, dashboard shows real booking/task/payout/deposit and hides blind comment
        $response = $this->actingAs($hostUser)->get('/host/dashboard');

        $response->assertOk()
            ->assertSee('BK-REAL-DATA-101')
            ->assertSee('CLN-REAL-9001')
            ->assertSee('PO-REAL-8801')
            ->assertSee('ETB 23,800')
            ->assertSee('ETB 4,500')
            ->assertSee('Double-Blind Hold')
            ->assertDontSee($secretGuestComment);

        // Host submits host_to_guest review from dashboard review endpoint -> unlocks & displays both comments
        $this->actingAs($hostUser)
            ->post(route('stays.reviews.store', $booking->uuid), [
                'direction' => 'host_to_guest',
                'scores' => [
                    'communication' => 5,
                    'property_care' => 5,
                    'rule_compliance' => 5,
                ],
                'public_comment' => 'Respectful guest left the villa tidy.',
            ])
            ->assertRedirect();

        $this->actingAs($hostUser)->get('/host/dashboard')
            ->assertOk()
            ->assertSee($secretGuestComment)
            ->assertSee('Respectful guest left the villa tidy.');
    }

    public function test_host_can_persist_cleaning_advance_and_release_deposit_and_cross_host_is_blocked(): void
    {
        [$hostUserA, $hostA, $propertyA, $unitA] = $this->createHostWithStayUnit('+251911400301', 'Host A House');
        [$hostUserB] = $this->createHostWithStayUnit('+251911400302', 'Host B House');
        $guest = $this->createUser('buyer', '+251911400303', 'Guest A');

        $taskA = CleaningTask::query()->create([
            'uuid' => (string) Str::uuid(),
            'task_code' => 'CLN-A-100',
            'property_id' => $propertyA->id,
            'accommodation_unit_id' => $unitA->id,
            'host_id' => $hostA->id,
            'scheduled_date' => now()->toDateString(),
            'status' => CleaningTaskStatus::Pending,
        ]);

        $depositA = SecurityDeposit::query()->create([
            'uuid' => (string) Str::uuid(),
            'booking_id' => Booking::query()->create([
                'uuid' => (string) Str::uuid(),
                'booking_code' => 'BK-REL-100',
                'idempotency_key' => (string) Str::uuid(),
                'listing_id' => Listing::query()->where('property_id', $propertyA->id)->value('id'),
                'property_id' => $propertyA->id,
                'stay_listing_profile_id' => StayListingProfile::query()->where('property_id', $propertyA->id)->value('id'),
                'accommodation_unit_id' => $unitA->id,
                'host_id' => $hostA->id,
                'guest_user_id' => $guest->id,
                'booking_mode' => 'instant_book',
                'check_in_date' => now()->subDays(4)->toDateString(),
                'check_out_date' => now()->subDays(3)->toDateString(),
                'nights_count' => 1,
                'adults_count' => 1,
                'accommodation_raw_subtotal_etb' => 5000,
                'discount_amount_etb' => 0,
                'accommodation_net_subtotal_etb' => 5000,
                'cleaning_fee_etb' => 0,
                'platform_fee_etb' => 250,
                'tax_amount_etb' => 0,
                'security_deposit_etb' => 3000,
                'total_amount_etb' => 8000,
                'currency' => 'ETB',
                'cancellation_policy' => 'flexible',
                'status' => BookingStatus::CheckedOut,
                'checked_out_at' => now()->subDays(3),
            ])->id,
            'host_id' => $hostA->id,
            'guest_user_id' => $guest->id,
            'held_amount_etb' => 3000,
            'deducted_amount_etb' => 0,
            'released_to_guest_etb' => 0,
            'status' => SecurityDeposit::STATUS_HELD,
        ]);

        // Cross-host attack blocked with 403
        $this->actingAs($hostUserB)
            ->postJson(route('host.dashboard.advance_cleaning'), [
                'current_status' => 'pending',
                'task_uuid' => $taskA->uuid,
                'task_code' => $taskA->task_code,
            ])
            ->assertForbidden();

        $this->actingAs($hostUserB)
            ->post(route('host.dashboard.release_deposit', $depositA->uuid))
            ->assertForbidden();

        // Owner advances task in SQLite
        $this->actingAs($hostUserA)
            ->postJson(route('host.dashboard.advance_cleaning'), [
                'current_status' => 'pending',
                'task_uuid' => $taskA->uuid,
                'task_code' => $taskA->task_code,
            ])
            ->assertOk()
            ->assertJsonPath('new_status', 'assigned');

        $this->assertSame(CleaningTaskStatus::Assigned, $taskA->fresh()->status);

        // Owner releases deposit in SQLite
        $this->actingAs($hostUserA)
            ->post(route('host.dashboard.release_deposit', $depositA->uuid))
            ->assertRedirect();

        $depositA->refresh();
        $this->assertSame(SecurityDeposit::STATUS_RELEASED, $depositA->status);
        $this->assertSame(3000.0, (float) $depositA->released_to_guest_etb);
    }

    public function test_admin_can_inspect_specific_host_via_host_id_query_parameter(): void
    {
        $admin = $this->createUser('super_admin', '+251911400999', 'Platform Admin');
        [, $hostA] = $this->createHostWithStayUnit('+251911400901', 'Alpha Inspect Host');
        [, $hostB] = $this->createHostWithStayUnit('+251911400902', 'Beta Inspect Host');

        $this->actingAs($admin)
            ->get('/host/dashboard?host_id='.$hostB->id)
            ->assertOk()
            ->assertSee('Beta Inspect Host')
            ->assertSee('Host Account');

        $this->assertNotSame($hostA->id, $hostB->id);
    }

    private function createUser(string $roleSlug, string $phone, string $name): User
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => $name,
            'email' => Str::lower(Str::random(8)).'@ere-test.et',
            'phone' => $phone,
            'status' => 'active',
            'phone_verified_at' => now(),
            'verification_level' => 2,
        ]);

        $user->assignRoleBySlug($roleSlug);

        return $user;
    }

    /**
     * @return array{0: User, 1: Host, 2: Property, 3: AccommodationUnit, 4: Listing, 5: StayListingProfile}
     */
    private function createHostWithStayUnit(string $phone, string $title): array
    {
        $user = $this->createUser('host', $phone, $title.' Owner');
        $host = Host::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'host_type' => 'individual_owner',
            'display_name' => $title,
            'status' => 'active',
        ]);

        $category = PropertyCategory::query()->where('code', 'RES')->firstOrFail();
        $type = PropertyType::query()->where('code', 'VILLA')->firstOrFail();

        $property = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-AA-BOLE-'.Str::upper(Str::random(6)),
            'owner_id' => $user->id,
            'category_id' => $category->id,
            'property_type_id' => $type->id,
            'title_en' => $title,
            'status' => PropertyStatus::Available->value,
            'verification_level' => 3,
        ]);

        $listingType = ListingType::query()->firstOrCreate(
            ['code' => 'SHORT_STAY_ENTIRE'],
            ['slug' => 'short-stay-entire', 'name_en' => 'Short Stay (Entire Place)', 'transaction_mode' => 'STAY', 'is_active' => true]
        );

        $listing = Listing::query()->create([
            'uuid' => (string) Str::uuid(),
            'listing_code' => 'LST-'.Str::upper(Str::random(8)),
            'slug' => Str::slug($title).'-'.Str::lower(Str::random(4)),
            'property_id' => $property->id,
            'published_by_user_id' => $user->id,
            'listing_type_id' => $listingType->id,
            'transaction_mode' => 'STAY',
            'price_etb' => 8000,
            'currency' => 'ETB',
            'status' => ListingStatus::Published,
            'published_at' => now(),
        ]);

        $profile = StayListingProfile::query()->create([
            'listing_id' => $listing->id,
            'property_id' => $property->id,
            'host_id' => $host->id,
            'accommodation_model' => 'entire_place',
            'base_nightly_rate_etb' => 8000,
            'security_deposit_etb' => 4500,
        ]);

        $unitType = AccommodationUnitType::query()->create([
            'stay_listing_profile_id' => $profile->id,
            'property_id' => $property->id,
            'name_en' => 'Entire Villa',
            'max_guests' => 4,
            'base_nightly_rate_etb' => 8000,
        ]);

        $unit = AccommodationUnit::query()->create([
            'unit_type_id' => $unitType->id,
            'property_id' => $property->id,
            'unit_number_or_code' => 'UNIT-'.Str::upper(Str::random(4)),
            'status' => 'ready',
        ]);

        return [$user, $host, $property, $unit, $listing, $profile];
    }
}
