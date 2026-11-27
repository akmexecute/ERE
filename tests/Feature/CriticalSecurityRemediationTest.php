<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Booking\Enums\BookingStatus;
use App\Domains\Booking\Models\Booking;
use App\Domains\Booking\Models\BookingPriceItem;
use App\Domains\Calendar\Models\AvailabilityCalendar;
use App\Domains\Host\Models\Host;
use App\Domains\Identity\Enums\PhonePrivacyMode;
use App\Domains\Listing\Enums\ListingStatus;
use App\Domains\Listing\Models\Listing;
use App\Domains\Listing\Models\ListingType;
use App\Domains\Offer\Models\NegotiationOffer;
use App\Domains\Property\Enums\PropertyStatus;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\Stay\Models\AccommodationUnit;
use App\Domains\Stay\Models\AccommodationUnitType;
use App\Domains\Stay\Models\StayListingProfile;
use App\Domains\User\Models\Role;
use App\Domains\User\Models\User;
use App\Domains\Viewing\Models\PropertyViewing;
use Database\Seeders\EthiopianLocationsSeeder;
use Database\Seeders\EthiopianTaxRulesSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CriticalSecurityRemediationTest extends TestCase
{
    use RefreshDatabase;

    private User $hostUser;

    private User $guestUser;

    private User $strangerUser;

    private Host $host;

    private Property $property;

    private Listing $listing;

    private StayListingProfile $profile;

    private AccommodationUnit $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
        $this->seed(EthiopianTaxRulesSeeder::class);
        $this->seed(EthiopianLocationsSeeder::class);

        $this->hostUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Sara Host',
            'phone' => '+251911445566',
            'phone_privacy' => PhonePrivacyMode::ShowPhone,
            'status' => 'active',
            'phone_verified_at' => now(),
            'national_id_number' => 'FAN-HOST-001',
            'verification_level' => 1,
        ]);

        $this->guestUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Yonas Guest',
            'phone' => '+251922778899',
            'phone_privacy' => PhonePrivacyMode::ShowPhone,
            'status' => 'active',
            'phone_verified_at' => now(),
            'national_id_number' => 'FAN-GUEST-001',
            'verification_level' => 1,
        ]);

        $this->strangerUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Stranger Danger',
            'phone' => '+251933000999',
            'phone_privacy' => PhonePrivacyMode::ShowPhone,
            'status' => 'active',
            'phone_verified_at' => now(),
            'national_id_number' => 'FAN-STRANGER-001',
            'verification_level' => 1,
        ]);

        $this->host = Host::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $this->hostUser->id,
            'host_type' => 'individual_owner',
            'display_name' => 'Sara Host',
            'is_superhost' => true,
            'payout_schedule' => 'after_checkin',
        ]);

        $category = PropertyCategory::query()->where('code', 'RES')->firstOrFail();
        $type = PropertyType::query()->where('code', 'VILLA')->firstOrFail();

        $this->property = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-AA-BOLE-RES-999',
            'owner_id' => $this->hostUser->id,
            'category_id' => $category->id,
            'property_type_id' => $type->id,
            'title_en' => 'Test Villa Bole',
            'title_am' => 'ዘመናዊ ቪላ ቦሌ',
            'status' => PropertyStatus::Available->value,
            'verification_level' => 3,
            'building_area_sqm' => 350,
            'bedrooms' => 3,
            'bathrooms' => 3,
            'parking_spaces' => 2,
        ]);

        $listingType = ListingType::query()->firstOrCreate(
            ['code' => 'SHORT_STAY_ENTIRE'],
            [
                'slug' => 'short-stay-entire',
                'name_en' => 'Short Stay (Entire Place)',
                'transaction_mode' => 'STAY',
                'is_active' => true,
            ]
        );

        $this->listing = Listing::query()->create([
            'uuid' => (string) Str::uuid(),
            'listing_code' => 'LST-2026-STAY-999',
            'slug' => 'modern-garden-villa-bole',
            'property_id' => $this->property->id,
            'published_by_user_id' => $this->hostUser->id,
            'listing_type_id' => $listingType->id,
            'transaction_mode' => 'STAY',
            'price_etb' => 8500,
            'currency' => 'ETB',
            'status' => ListingStatus::Published,
            'published_at' => now(),
        ]);

        $this->profile = StayListingProfile::query()->create([
            'listing_id' => $this->listing->id,
            'property_id' => $this->property->id,
            'host_id' => $this->host->id,
            'accommodation_model' => 'entire_place',
            'base_nightly_rate_etb' => 8500,
            'weekend_nightly_rate_etb' => 9500,
            'cleaning_fee_etb' => 2000,
            'guest_service_fee_pct' => 5.6179775,
            'tourism_tax_pct' => 15.0,
            'min_stay_nights' => 2,
            'max_guests' => 6,
            'instant_book_enabled' => true,
            'cancellation_policy' => 'flexible',
            'check_in_time_start' => '15:00:00',
            'check_in_time_end' => '22:00:00',
            'check_out_time' => '11:00:00',
        ]);

        $unitType = AccommodationUnitType::query()->create([
            'stay_listing_profile_id' => $this->profile->id,
            'property_id' => $this->property->id,
            'name_en' => 'Entire Villa',
            'max_guests' => 6,
            'base_nightly_rate_etb' => 8500,
            'total_rooms_count' => 1,
        ]);

        $this->unit = AccommodationUnit::query()->create([
            'unit_type_id' => $unitType->id,
            'property_id' => $this->property->id,
            'unit_number_or_code' => 'VILLA-MAIN',
            'status' => 'ready',
        ]);
    }

    private function createConfirmedBooking(): Booking
    {
        $booking = Booking::query()->create([
            'uuid' => (string) Str::uuid(),
            'booking_code' => 'BK-CRIT-'.Str::upper(Str::random(6)),
            'idempotency_key' => 'idemp_crit_'.Str::random(12),
            'listing_id' => $this->listing->id,
            'property_id' => $this->property->id,
            'stay_listing_profile_id' => $this->profile->id,
            'accommodation_unit_id' => $this->unit->id,
            'host_id' => $this->host->id,
            'guest_user_id' => $this->guestUser->id,
            'check_in_date' => now()->addDays(5)->toDateString(),
            'check_out_date' => now()->addDays(9)->toDateString(),
            'nights_count' => 4,
            'adults_count' => 2,
            'accommodation_raw_subtotal_etb' => 34000,
            'accommodation_net_subtotal_etb' => 34000,
            'cleaning_fee_etb' => 2000,
            'platform_fee_etb' => 2022.47,
            'tax_amount_etb' => 5403.37,
            'total_amount_etb' => 43425.84,
            'status' => BookingStatus::Confirmed,
            'confirmed_at' => now()->subDay(),
        ]);

        BookingPriceItem::query()->create([
            'booking_id' => $booking->id,
            'item_type' => 'nightly_rate',
            'label_en' => '4 nights x ETB 8,500',
            'quantity' => 4,
            'unit_amount_etb' => 8500,
            'total_amount_etb' => 34000,
        ]);

        AvailabilityCalendar::query()->create([
            'accommodation_unit_id' => $this->unit->id,
            'calendar_date' => now()->addDays(5)->toDateString(),
            'status' => 'booked',
            'booking_id' => $booking->id,
        ]);

        return $booking;
    }

    // =========================================================================
    // SEC-CRIT-01: Booking Cancellation & Guest Spoofing
    // =========================================================================

    public function test_sec_crit_01_unauthenticated_cancellation_is_rejected_with_401(): void
    {
        $booking = $this->createConfirmedBooking();

        $response = $this->postJson('/api/stays/cancel', [
            'booking_code' => $booking->booking_code,
            'reason' => 'Attacking booking anonymously',
        ]);

        $response->assertStatus(401)
            ->assertJson([
                'error' => 'Unauthenticated',
            ]);

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }

    public function test_sec_crit_01_unauthorized_stranger_cannot_cancel_booking(): void
    {
        $booking = $this->createConfirmedBooking();

        $response = $this->actingAs($this->strangerUser)->postJson('/api/stays/cancel', [
            'booking_code' => $booking->booking_code,
            'reason' => 'Stranger trying to cancel',
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'error' => 'Unauthorized',
            ]);

        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
    }

    public function test_sec_crit_01_authenticated_guest_can_cancel_their_own_booking(): void
    {
        $booking = $this->createConfirmedBooking();

        $response = $this->actingAs($this->guestUser)->postJson('/api/stays/cancel', [
            'booking_code' => $booking->booking_code,
            'reason' => 'Emergency cancellation by guest',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'booking' => [
                    'status' => 'cancelled',
                ],
            ]);

        $refreshed = $booking->fresh();
        $this->assertSame(BookingStatus::Cancelled, $refreshed->status);
        $this->assertNotNull($refreshed->cancelled_at);
        $this->assertSame('Emergency cancellation by guest', $refreshed->cancellation_reason);
    }

    // =========================================================================
    // SEC-CRIT-02: Property Taxonomy Privilege Escalation
    // =========================================================================

    public function test_sec_crit_02_customer_roles_with_property_update_cannot_manage_taxonomy(): void
    {
        $customerRoles = ['agent', 'developer', 'host', 'property_owner'];
        $existingCat = PropertyCategory::query()->where('code', 'RES')->firstOrFail();

        foreach ($customerRoles as $roleSlug) {
            $user = User::query()->create([
                'uuid' => (string) Str::uuid(),
                'name' => "User {$roleSlug}",
                'phone' => '+2519'.rand(10000000, 99999999),
                'status' => 'active',
            ]);

            $role = Role::query()->where('slug', $roleSlug)->firstOrFail();
            $user->roles()->attach($role->id);

            // Verify they have property.update but lack taxonomy.manage
            $this->assertTrue($user->hasPermission('property.update'), "Role {$roleSlug} should have property.update");
            $this->assertFalse($user->hasPermission('taxonomy.manage'), "Role {$roleSlug} must not have taxonomy.manage");

            // Attempt create category
            $this->actingAs($user)->postJson('/admin/taxonomy/categories', [
                'name_en' => "Exploit Cat {$roleSlug}",
                'name_am' => 'ኤክስፕሎይት',
                'code' => Str::upper(Str::random(4)),
                'is_active' => true,
            ])->assertStatus(403);

            // Attempt update category
            $this->actingAs($user)->putJson("/admin/taxonomy/categories/{$existingCat->id}", [
                'name_en' => 'Hijacked Category',
                'code' => $existingCat->code,
            ])->assertStatus(403);

            // Attempt delete category
            $this->actingAs($user)->deleteJson("/admin/taxonomy/categories/{$existingCat->id}")
                ->assertStatus(403);

            // Attempt create property type
            $this->actingAs($user)->postJson('/admin/taxonomy/property-types', [
                'category_id' => $existingCat->id,
                'name_en' => "Exploit Type {$roleSlug}",
                'code' => Str::upper(Str::random(4)),
                'is_active' => true,
            ])->assertStatus(403);
        }
    }

    public function test_sec_crit_02_property_admin_and_super_admin_can_manage_taxonomy(): void
    {
        $propertyAdmin = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Property Admin',
            'phone' => '+251911880011',
            'status' => 'active',
        ]);
        $role = Role::query()->where('slug', 'property_admin')->firstOrFail();
        $propertyAdmin->roles()->attach($role->id);

        $this->assertTrue($propertyAdmin->hasPermission('taxonomy.manage'));

        $uniqueCode = 'TSTC';
        $res = $this->actingAs($propertyAdmin)->postJson('/admin/taxonomy/categories', [
            'name_en' => 'Test Admin Category',
            'name_am' => 'የሙከራ ምድብ',
            'code' => $uniqueCode,
            'is_active' => true,
        ]);

        $res->assertStatus(201);
        $this->assertDatabaseHas('property_categories', ['code' => $uniqueCode]);
    }

    // =========================================================================
    // SEC-CRIT-03: Negotiation Offers & Counteroffers Privacy
    // =========================================================================

    public function test_sec_crit_03_unauthenticated_caller_cannot_access_negotiation_offers(): void
    {
        $res = $this->getJson("/api/v1/listings/{$this->listing->id}/offers");

        $res->assertStatus(401)
            ->assertJson([
                'error' => 'Unauthenticated',
            ]);
    }

    public function test_sec_crit_03_unauthorized_stranger_cannot_view_listing_negotiations(): void
    {
        $res = $this->actingAs($this->strangerUser)->getJson("/api/v1/listings/{$this->listing->id}/offers");

        $res->assertStatus(403)
            ->assertJson([
                'error' => 'Unauthorized',
            ]);
    }

    public function test_sec_crit_03_buyer_only_sees_their_own_negotiation_ladder(): void
    {
        $buyer1 = $this->guestUser;
        $buyer2 = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Buyer Two',
            'phone' => '+251922000002',
            'status' => 'active',
        ]);

        // Offer for buyer 1
        $offer1 = NegotiationOffer::query()->create([
            'listing_id' => $this->listing->id,
            'buyer_id' => $buyer1->id,
            'seller_id' => $this->hostUser->id,
            'round_number' => 1,
            'offered_amount' => 8000,
            'offered_by' => 'buyer',
            'status' => 'pending',
            'notes' => 'Buyer 1 private offer',
        ]);

        // Offer for buyer 2
        $offer2 = NegotiationOffer::query()->create([
            'listing_id' => $this->listing->id,
            'buyer_id' => $buyer2->id,
            'seller_id' => $this->hostUser->id,
            'round_number' => 1,
            'offered_amount' => 8200,
            'offered_by' => 'buyer',
            'status' => 'pending',
            'notes' => 'Buyer 2 secret offer',
        ]);

        // As Buyer 1: sees offer 1, does NOT see offer 2
        $res1 = $this->actingAs($buyer1)->getJson("/api/v1/listings/{$this->listing->id}/offers");
        $res1->assertStatus(200);
        $ladder1 = collect($res1->json('ladder'));
        $this->assertTrue($ladder1->contains('id', $offer1->id));
        $this->assertFalse($ladder1->contains('id', $offer2->id));

        // As Buyer 2: sees offer 2, does NOT see offer 1
        $res2 = $this->actingAs($buyer2)->getJson("/api/v1/listings/{$this->listing->id}/offers");
        $res2->assertStatus(200);
        $ladder2 = collect($res2->json('ladder'));
        $this->assertTrue($ladder2->contains('id', $offer2->id));
        $this->assertFalse($ladder2->contains('id', $offer1->id));

        // As Seller (hostUser): sees all offers
        $resSeller = $this->actingAs($this->hostUser)->getJson("/api/v1/listings/{$this->listing->id}/offers");
        $resSeller->assertStatus(200);
        $ladderSeller = collect($resSeller->json('ladder'));
        $this->assertTrue($ladderSeller->contains('id', $offer1->id));
        $this->assertTrue($ladderSeller->contains('id', $offer2->id));
    }

    // =========================================================================
    // SEC-CRIT-04: Viewing Appointments Scoping & Privacy
    // =========================================================================

    public function test_sec_crit_04_unauthenticated_caller_cannot_list_viewing_appointments(): void
    {
        $res = $this->getJson('/api/v1/viewings');

        $res->assertStatus(401)
            ->assertJson([
                'error' => 'Unauthenticated',
            ]);
    }

    public function test_sec_crit_04_users_only_see_their_own_viewings_and_stranger_sees_empty(): void
    {
        $agentUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Agent Abebe',
            'phone' => '+251911333444',
            'status' => 'active',
        ]);

        $viewing1 = PropertyViewing::query()->create([
            'property_id' => $this->property->id,
            'listing_id' => $this->listing->id,
            'agent_id' => $agentUser->id,
            'client_id' => $this->guestUser->id,
            'scheduled_at' => now()->addDays(2),
            'status' => 'requested',
            'notes' => 'Viewing for Guest User',
        ]);

        $otherClient = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Other Client',
            'phone' => '+251911555666',
            'status' => 'active',
        ]);

        $viewing2 = PropertyViewing::query()->create([
            'property_id' => $this->property->id,
            'listing_id' => $this->listing->id,
            'agent_id' => $this->hostUser->id,
            'client_id' => $otherClient->id,
            'scheduled_at' => now()->addDays(3),
            'status' => 'requested',
            'notes' => 'Viewing for Other Client',
        ]);

        // As guestUser: sees viewing 1 only
        $resGuest = $this->actingAs($this->guestUser)->getJson('/api/v1/viewings');
        $resGuest->assertStatus(200);
        $viewingsGuest = collect($resGuest->json('viewings'));
        $this->assertTrue($viewingsGuest->contains('id', $viewing1->id));
        $this->assertFalse($viewingsGuest->contains('id', $viewing2->id));

        // As strangerUser: sees empty array
        $resStranger = $this->actingAs($this->strangerUser)->getJson('/api/v1/viewings');
        $resStranger->assertStatus(200);
        $this->assertCount(0, $resStranger->json('viewings'));

        // As Super Admin: sees both viewings
        $superAdmin = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Super Admin',
            'phone' => '+251911000000',
            'status' => 'active',
        ]);
        $saRole = Role::query()->where('slug', 'super_admin')->firstOrFail();
        $superAdmin->roles()->attach($saRole->id);

        $resAdmin = $this->actingAs($superAdmin)->getJson('/api/v1/viewings');
        $resAdmin->assertStatus(200);
        $viewingsAdmin = collect($resAdmin->json('viewings'));
        $this->assertTrue($viewingsAdmin->contains('id', $viewing1->id));
        $this->assertTrue($viewingsAdmin->contains('id', $viewing2->id));
    }

    // =========================================================================
    // SEC-HIGH-05: Viewing Appointment Status Update Authorization
    // =========================================================================

    public function test_sec_high_05_unauthenticated_and_stranger_cannot_update_viewing_status(): void
    {
        $viewing = PropertyViewing::query()->create([
            'property_id' => $this->property->id,
            'listing_id' => $this->listing->id,
            'agent_id' => $this->hostUser->id,
            'client_id' => $this->guestUser->id,
            'scheduled_at' => now()->addDays(2),
            'status' => 'requested',
        ]);

        // Unauthenticated
        $this->patchJson("/api/v1/viewings/{$viewing->id}/status", [
            'status' => 'confirmed',
        ])->assertStatus(401);

        // Stranger
        $this->actingAs($this->strangerUser)->patchJson("/api/v1/viewings/{$viewing->id}/status", [
            'status' => 'confirmed',
        ])->assertStatus(403);
    }

    public function test_sec_high_05_client_cannot_confirm_or_complete_viewing(): void
    {
        $viewing = PropertyViewing::query()->create([
            'property_id' => $this->property->id,
            'listing_id' => $this->listing->id,
            'agent_id' => $this->hostUser->id,
            'client_id' => $this->guestUser->id,
            'scheduled_at' => now()->addDays(2),
            'status' => 'requested',
        ]);

        // Client cannot confirm
        $this->actingAs($this->guestUser)->patchJson("/api/v1/viewings/{$viewing->id}/status", [
            'status' => 'confirmed',
        ])->assertStatus(403);

        // Client cannot complete
        $this->actingAs($this->guestUser)->patchJson("/api/v1/viewings/{$viewing->id}/status", [
            'status' => 'completed',
        ])->assertStatus(403);

        // Client CAN cancel
        $this->actingAs($this->guestUser)->patchJson("/api/v1/viewings/{$viewing->id}/status", [
            'status' => 'cancelled',
            'notes' => 'Client unable to attend',
        ])->assertStatus(200);

        $this->assertSame('cancelled', $viewing->fresh()->status);
    }

    public function test_sec_high_05_assigned_agent_can_confirm_viewing_and_generates_audit_log(): void
    {
        $viewing = PropertyViewing::query()->create([
            'property_id' => $this->property->id,
            'listing_id' => $this->listing->id,
            'agent_id' => $this->hostUser->id,
            'client_id' => $this->guestUser->id,
            'scheduled_at' => now()->addDays(4),
            'status' => 'requested',
        ]);

        $res = $this->actingAs($this->hostUser)->patchJson("/api/v1/viewings/{$viewing->id}/status", [
            'status' => 'confirmed',
            'notes' => 'Agent confirmed the time slot',
        ]);

        $res->assertStatus(200);
        $this->assertSame('confirmed', $viewing->fresh()->status);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'viewing_appointment_status_updated',
            'user_id' => $this->hostUser->id,
        ]);
    }
}
