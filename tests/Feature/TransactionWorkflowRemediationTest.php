<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Booking\Enums\BookingStatus;
use App\Domains\Booking\Models\Booking;
use App\Domains\Company\Models\Company;
use App\Domains\Developer\Models\DeveloperPaymentPlan;
use App\Domains\Developer\Models\DeveloperProfile;
use App\Domains\Developer\Models\DevelopmentProject;
use App\Domains\Lease\Enums\LeaseStatus;
use App\Domains\Lease\Enums\PaymentFrequency;
use App\Domains\Lease\Models\Lease;
use App\Domains\Listing\Enums\ListingStatus;
use App\Domains\Listing\Models\Listing;
use App\Domains\Listing\Models\ListingType;
use App\Domains\Location\Models\Location;
use App\Domains\Offer\Models\PropertyOffer;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\RentalFinancial\Enums\RentScheduleStatus;
use App\Domains\RentalFinancial\Models\RentSchedule;
use App\Domains\Stay\Models\AccommodationUnit;
use App\Domains\Stay\Models\HouseManual;
use App\Domains\Stay\Models\StayListingProfile;
use App\Domains\User\Models\User;
use App\Domains\Viewing\Models\PropertyViewing;
use Database\Seeders\EthiopianLocationsSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

final class TransactionWorkflowRemediationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
        $this->seed(EthiopianLocationsSeeder::class);
    }

    public function test_viewing_card_persists_viewing_and_enforces_status_transition_authorization(): void
    {
        $seller = $this->createVerifiedActor('property_owner', 'Seller Viewing');
        $buyer = $this->createVerifiedActor('buyer', 'Buyer Viewing');
        $stranger = $this->createVerifiedActor('buyer', 'Stranger Viewing');

        $listing = $this->createListingFor($seller, 'RES', 'VILLA', 'FOR_SALE', 18000000.0);

        $createRes = $this->actingAs($buyer)->postJson('/api/v1/viewings', [
            'listing_id' => $listing->id,
            'scheduled_at' => now()->addDays(2)->format('Y-m-d 10:00:00'),
            'notes' => 'Morning slot request',
        ]);

        $createRes->assertStatus(201)->assertJsonPath('status', 'requested');
        $viewingId = (int) $createRes->json('id');

        $this->assertDatabaseHas('property_viewings', [
            'id' => $viewingId,
            'listing_id' => $listing->id,
            'client_id' => $buyer->id,
            'agent_id' => $seller->id,
            'status' => 'requested',
        ]);

        // Buyer cannot confirm on behalf of seller
        $this->actingAs($buyer)->patchJson("/api/v1/viewings/{$viewingId}/status", [
            'status' => 'confirmed',
        ])->assertStatus(403);

        // Stranger cannot touch viewing
        $this->actingAs($stranger)->patchJson("/api/v1/viewings/{$viewingId}/status", [
            'status' => 'cancelled',
        ])->assertStatus(403);

        // Seller confirms via web status form
        $this->actingAs($seller)->post("/viewings/{$viewingId}/status", [
            'status' => 'confirmed',
        ])->assertRedirect();

        $this->assertSame('confirmed', PropertyViewing::query()->findOrFail($viewingId)->status);
    }

    public function test_multi_round_property_offer_negotiation_and_formal_contract_generation(): void
    {
        $seller = $this->createVerifiedActor('property_owner', 'Seller Offer');
        $buyer = $this->createVerifiedActor('buyer', 'Buyer Offer');
        $stranger = $this->createVerifiedActor('buyer', 'Unauthorized Peer');

        $listing = $this->createListingFor($seller, 'LND', 'RES_LAND', 'FOR_SALE', 25000000.0, [
            'land_area_sqm' => 500.0,
            'ownership_status' => 'authority_verified',
        ]);

        // Round 1: Buyer submits offer via web route
        $submitRes = $this->actingAs($buyer)->post("/listings/{$listing->id}/offers", [
            'offered_amount_etb' => 22000000,
            'message' => 'Initial land acquisition offer',
        ]);
        $submitRes->assertRedirect(route('dashboard', ['tab' => 'purchases']));

        $offer = PropertyOffer::query()->where('listing_id', $listing->id)->where('buyer_user_id', $buyer->id)->firstOrFail();
        $this->assertSame('submitted', $offer->status);
        $this->assertSame('seller', $offer->awaiting_response_from);

        // Stranger cannot counteroffer
        $this->actingAs($stranger)->post("/offers/{$offer->id}/respond", [
            'decision' => 'counteroffer',
            'proposed_amount_etb' => 24500000,
        ])->assertStatus(403);

        // Round 2: Seller sends counteroffer
        $this->actingAs($seller)->post("/offers/{$offer->id}/respond", [
            'decision' => 'counteroffer',
            'proposed_amount_etb' => 24000000,
            'message' => 'Counter at 24M ETB',
        ])->assertRedirect();

        $offer->refresh();
        $this->assertSame('countered', $offer->status);
        $this->assertSame('buyer', $offer->awaiting_response_from);
        $this->assertSame('24000000.00', (string) $offer->latest_amount_etb);

        // Round 3: Buyer accepts counteroffer -> formal purchase agreement + contract route
        $acceptRes = $this->actingAs($buyer)->post("/offers/{$offer->id}/respond", [
            'decision' => 'accept',
            'message' => 'Agreed to 24M ETB.',
        ]);
        $acceptRes->assertRedirect(route('buyer.contracts.show', $offer->offer_code));

        $offer->refresh();
        $this->assertSame('accepted', $offer->status);
        $this->assertNotNull($offer->seller_identity_snapshot_json);
        $this->assertArrayHasKey('formal_purchase_agreement', $offer->metadata_json ?? []);
    }

    public function test_short_stay_listing_creation_seeds_unit_and_allows_real_booking_hold_checkout(): void
    {
        $host = $this->createVerifiedActor('host', 'Stay Host');
        $guest = $this->createVerifiedActor('buyer', 'Stay Guest');

        $addis = Location::query()->where('level', 'city')->first();
        $subcity = Location::query()->where('level', 'subcity')->first();

        $res = $this->actingAs($host)->post('/listings', [
            'transaction_mode' => 'STAY',
            'category_code' => 'RES',
            'property_type_code' => 'VILLA',
            'title_en' => 'Sunset Bole Serviced Residence',
            'description_en' => 'Serviced short-stay property with generator backup and fiber internet.',
            'city_id' => $addis?->id,
            'subcity_id' => $subcity?->id,
            'bedrooms' => 3,
            'bathrooms' => 2,
            'building_area_sqm' => 180,
            'price_etb' => 7500,
            'price_period' => 'per_night',
            'submit_action' => 'moderation',
        ]);
        $res->assertRedirect(route('dashboard'));

        $listing = Listing::query()->where('published_by_user_id', $host->id)->latest('id')->firstOrFail();
        $this->assertSame('STAY', $listing->transaction_mode);

        $stayProfile = StayListingProfile::query()->where('listing_id', $listing->id)->firstOrFail();
        $unit = AccommodationUnit::query()->where('property_id', $listing->property_id)->firstOrFail();
        $manual = HouseManual::query()->where('stay_listing_profile_id', $stayProfile->id)->firstOrFail();
        $this->assertSame('ready', $unit->status);
        $this->assertNotEmpty($manual->wifi_ssid);

        $listing->update(['status' => ListingStatus::Published, 'published_at' => now()]);

        // Host cannot book own stay
        $this->actingAs($host)->postJson('/api/stays/hold', [
            'listing_id' => $listing->id,
            'accommodation_unit_id' => $unit->id,
            'check_in_date' => now()->addDays(4)->toDateString(),
            'check_out_date' => now()->addDays(7)->toDateString(),
            'adults' => 2,
        ])->assertStatus(403);

        // Verified guest creates hold with real booking_id & checkout_url
        $holdRes = $this->actingAs($guest)->postJson('/api/stays/hold', [
            'listing_id' => $listing->id,
            'accommodation_unit_id' => $unit->id,
            'check_in_date' => now()->addDays(4)->toDateString(),
            'check_out_date' => now()->addDays(7)->toDateString(),
            'adults' => 2,
            'children' => 1,
        ]);

        $holdRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonStructure(['booking_id', 'booking_uuid', 'booking_code', 'checkout_url']);

        $bookingId = (int) $holdRes->json('booking_id');
        $booking = Booking::query()->findOrFail($bookingId);
        $this->assertSame(BookingStatus::AwaitingPayment, $booking->status);

        $this->actingAs($guest)
            ->get((string) $holdRes->json('checkout_url'))
            ->assertStatus(200)
            ->assertSee($booking->booking_code);
    }

    public function test_rent_schedule_renders_sequence_and_confirmed_paid_accurately(): void
    {
        $landlord = $this->createVerifiedActor('property_owner', 'Landlord Commercial');
        $tenant = $this->createVerifiedActor('tenant', 'Tenant Commercial');

        $leaseListing = $this->createListingFor($landlord, 'COM', 'OFFICE', 'FOR_LEASE', 1200000.0, [
            'price_period' => 'per_year',
        ]);

        // Lease creation route renders commercial lease rate cleanly
        $this->actingAs($tenant)
            ->get(route('rental-applications.create', ['property_id' => $leaseListing->property_id, 'listing_id' => $leaseListing->id]))
            ->assertStatus(200)
            ->assertSee('Apply for Commercial Lease')
            ->assertSee('1,200,000.00 ETB / year');

        $lease = Lease::query()->create([
            'uuid' => (string) Str::uuid(),
            'lease_code' => 'LSE-TEST-0001',
            'property_id' => $leaseListing->property_id,
            'tenant_id' => $tenant->id,
            'landlord_id' => $landlord->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'monthly_rent_etb' => 100000.00,
            'security_deposit_etb' => 200000.00,
            'payment_frequency' => PaymentFrequency::Quarterly,
            'due_day_of_month' => 5,
            'status' => LeaseStatus::Active,
        ]);

        RentSchedule::query()->create([
            'uuid' => (string) Str::uuid(),
            'lease_id' => $lease->id,
            'period_sequence' => 7,
            'period_label' => 'Q1 Commercial Lease Period',
            'period_start_date' => now()->toDateString(),
            'period_end_date' => now()->addMonths(3)->toDateString(),
            'due_date' => now()->addDays(5)->toDateString(),
            'base_rent_etb' => 300000.00,
            'adjustments_amount_etb' => 0.00,
            'net_amount_due_etb' => 300000.00,
            'confirmed_paid_etb' => 150000.00,
            'outstanding_balance_etb' => 150000.00,
            'status' => RentScheduleStatus::PartiallyPaid,
        ]);

        $this->actingAs($tenant)
            ->get(route('rent.schedule', $lease->uuid))
            ->assertStatus(200)
            ->assertSee('#7')
            ->assertSee('150,000.00 ETB');
    }

    public function test_developer_project_creation_auto_seeds_default_payment_plan(): void
    {
        $devUser = $this->createVerifiedActor('developer', 'Developer Exec');
        $company = Company::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Addis Horizon Developers PLC',
            'slug' => 'addis-horizon-developers-'.Str::lower(Str::random(5)),
            'legal_name' => 'Addis Horizon Developers PLC',
            'trade_name' => 'Addis Horizon',
            'company_type' => 'developer',
            'owner_user_id' => $devUser->id,
            'verification_level' => 2,
            'status' => 'active',
        ]);
        DeveloperProfile::query()->create([
            'company_id' => $company->id,
            'user_id' => $devUser->id,
            'developer_code' => 'DEV-TEST-001',
            'license_number' => 'DEV/LIC/2026/9001',
            'verification_status' => 'verified',
            'verified_at' => now(),
        ]);

        $res = $this->actingAs($devUser)->post('/projects', [
            'title_en' => 'Summit Skyline Towers',
            'description_en' => 'Mixed-use off-plan apartment towers in Bole Summit.',
            'company_id' => $company->id,
            'address_line' => 'Bole Summit Corridor, Addis Ababa',
            'project_type' => 'residential_complex',
            'status' => 'under_construction',
            'overall_progress_pct' => 25,
        ]);

        $res->assertRedirect();

        $project = DevelopmentProject::query()->where('title_en', 'Summit Skyline Towers')->firstOrFail();
        $plan = DeveloperPaymentPlan::query()->where('project_id', $project->id)->where('is_default', true)->firstOrFail();

        $this->assertSame(100.0, (float) $plan->totalPercentage());
        $this->assertSame(4, $plan->installments()->count());
    }

    public function test_overlapping_stay_hold_returns_422_json_instead_of_server_error(): void
    {
        $host = $this->createVerifiedActor('host', 'Stay Host Overlap');
        $guest1 = $this->createVerifiedActor('buyer', 'Stay Guest One');
        $guest2 = $this->createVerifiedActor('buyer', 'Stay Guest Two');

        $addis = Location::query()->where('level', 'city')->first();
        $subcity = Location::query()->where('level', 'subcity')->first();

        $this->actingAs($host)->post('/listings', [
            'transaction_mode' => 'STAY',
            'category_code' => 'RES',
            'property_type_code' => 'VILLA',
            'title_en' => 'Bole Concurrency Villa',
            'description_en' => 'Serviced short-stay residence testing overlapping hold exclusion.',
            'city_id' => $addis?->id,
            'subcity_id' => $subcity?->id,
            'bedrooms' => 2,
            'bathrooms' => 2,
            'building_area_sqm' => 140,
            'price_etb' => 6000,
            'price_period' => 'per_night',
            'submit_action' => 'moderation',
        ])->assertRedirect();

        $listing = Listing::query()->where('published_by_user_id', $host->id)->latest('id')->firstOrFail();
        $listing->update(['status' => ListingStatus::Published, 'published_at' => now()]);
        $unit = AccommodationUnit::query()->where('property_id', $listing->property_id)->firstOrFail();

        $checkIn = now()->addDays(10)->toDateString();
        $checkOut = now()->addDays(13)->toDateString();

        $this->actingAs($guest1)->postJson('/api/stays/hold', [
            'listing_id' => $listing->id,
            'accommodation_unit_id' => $unit->id,
            'check_in_date' => $checkIn,
            'check_out_date' => $checkOut,
            'adults' => 2,
        ])->assertStatus(200);

        $this->actingAs($guest2)->postJson('/api/stays/hold', [
            'listing_id' => $listing->id,
            'accommodation_unit_id' => $unit->id,
            'check_in_date' => now()->addDays(11)->toDateString(),
            'check_out_date' => now()->addDays(14)->toDateString(),
            'adults' => 2,
        ])->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_payment_webhook_bypasses_session_csrf_while_enforcing_hmac_signature(): void
    {
        $user = $this->createVerifiedActor('buyer', 'Webhook Buyer');

        // Even with an active authenticated session + forced CSRF check, webhook rejects invalid HMAC (400), never CSRF (419)
        $webhookRes = $this->actingAs($user)
            ->withHeaders(['X-Enforce-CSRF' => '1'])
            ->postJson('/api/webhooks/payments/telebirr', [
                'outTradeNo' => 'PAY-NONEXISTENT-1',
                'tradeNo' => 'TB-001',
                'tradeStatus' => 'COMPLETED',
                'totalAmount' => 1000,
            ]);

        $webhookRes->assertStatus(400)
            ->assertJsonPath('received', false);

        // Non-webhook stateful API mutation with forced CSRF & missing token STILL returns 419
        $this->actingAs($user)
            ->withHeaders(['X-Enforce-CSRF' => '1'])
            ->postJson('/api/stays/quote', [
                'check_in_date' => now()->addDays(5)->toDateString(),
                'check_out_date' => now()->addDays(7)->toDateString(),
            ])
            ->assertStatus(419);
    }

    public function test_moderator_approval_with_ownership_verification_unlocks_offer_acceptance(): void
    {
        $seller = $this->createVerifiedActor('property_owner', 'Seller UnverifiedProp');
        $buyer = $this->createVerifiedActor('buyer', 'Buyer UnverifiedProp');
        $moderator = $this->createVerifiedActor('moderator', 'Moderator Verifier');

        $listing = $this->createListingFor($seller, 'RES', 'VILLA', 'FOR_SALE', 15000000.0, [
            'ownership_status' => 'unverified',
        ]);
        $listing->update(['status' => ListingStatus::PendingReview, 'published_at' => null]);

        $this->actingAs($moderator)
            ->post("/admin/listings/{$listing->id}/approve", [
                'verify_property_ownership' => '1',
                'notes' => 'Title deed reviewed on inspection.',
            ])
            ->assertRedirect();

        $listing->refresh();
        $listing->property->refresh();

        $this->assertSame(ListingStatus::Published, $listing->status);
        $this->assertSame('documents_reviewed', $listing->property->ownership_status);
        $this->assertGreaterThanOrEqual(2, (int) $listing->property->verification_level);

        // Buyer can now submit and seller can accept an offer cleanly without selling-authority failure
        $this->actingAs($buyer)->post("/listings/{$listing->id}/offers", [
            'offered_amount_etb' => 14500000,
            'message' => 'Formal offer after moderator ownership verification.',
        ])->assertRedirect(route('dashboard', ['tab' => 'purchases']));

        $offer = PropertyOffer::query()->where('listing_id', $listing->id)->latest('id')->firstOrFail();

        $this->actingAs($seller)->post("/offers/{$offer->id}/respond", [
            'decision' => 'accept',
            'message' => 'Accepted by verified seller.',
        ])->assertRedirect();

        $this->assertSame('accepted', $offer->fresh()->status);
    }

    public function test_unverified_lease_signer_redirects_to_verify_and_returns_safely_to_lease_without_405(): void
    {
        Storage::fake('s3_private');

        $landlord = $this->createVerifiedActor('property_owner', 'Lease Landlord Verified');
        $unverifiedTenant = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Unverified Lease Tenant',
            'email' => 'unverified-tenant-'.Str::lower(Str::random(5)).'@ere-test.local',
            'phone' => '+251911'.random_int(100000, 999999),
            'phone_verified_at' => now(),
            'verification_level' => 1,
            'status' => 'active',
        ]);
        $unverifiedTenant->assignRoleBySlug('tenant');

        $listing = $this->createListingFor($landlord, 'RES', 'APT', 'FOR_RENT', 40000.0);

        $lease = Lease::query()->create([
            'uuid' => (string) Str::uuid(),
            'lease_code' => 'LSE-VERIFY-0001',
            'property_id' => $listing->property_id,
            'tenant_id' => $unverifiedTenant->id,
            'landlord_id' => $landlord->id,
            'start_date' => now()->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'monthly_rent_etb' => 40000.00,
            'security_deposit_etb' => 40000.00,
            'payment_frequency' => PaymentFrequency::Monthly,
            'due_day_of_month' => 1,
            'status' => LeaseStatus::PendingSignatures,
        ]);

        // Unverified tenant clicks Sign -> redirected to /identity/verify with safe GET lease URL
        $signAttempt = $this->actingAs($unverifiedTenant)
            ->from(route('leases.show', $lease->uuid))
            ->post(route('leases.sign', $lease->uuid));

        $signAttempt->assertRedirect(route('identity.verify', [
            'action' => 'sign_lease',
            'redirect' => route('leases.show', $lease->uuid),
        ]));

        // Submitting National ID with legacy POST-only redirect_url (/leases/{uuid}/sign) still lands cleanly on GET /leases/{uuid}
        $verifyRes = $this->actingAs($unverifiedTenant)->post('/identity/verify', [
            'national_id_number' => 'FAN-LEASE-TENANT-99',
            'national_id_type' => 'fayda',
            'id_front_image' => UploadedFile::fake()->image('front.png'),
            'id_back_image' => UploadedFile::fake()->image('back.png'),
            'redirect_url' => route('leases.sign', $lease->uuid),
        ]);

        $verifyRes->assertRedirect(route('leases.show', $lease->uuid));
        $this->actingAs($unverifiedTenant)->get((string) $verifyRes->headers->get('Location'))->assertOk();

        // Tenant can now sign the lease without 405 Method Not Allowed
        $this->actingAs($unverifiedTenant)
            ->post(route('leases.sign', $lease->uuid))
            ->assertRedirect(route('leases.show', $lease->uuid));

        $this->assertNotNull($lease->fresh()->tenant_signed_at);
    }

    public function test_unverified_offer_submitter_redirects_to_verify_and_returns_safely_to_listing_without_405(): void
    {
        $owner = $this->createVerifiedActor('property_owner', 'Listing Owner Verified');
        $listing = $this->createListingFor($owner, 'RES', 'APT', 'FOR_SALE', 9500000.0);

        $unverifiedBuyer = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Unverified Buyer',
            'email' => 'unverified-buyer-'.Str::lower(Str::random(5)).'@ere-test.local',
            'phone' => '+251911'.random_int(100000, 999999),
            'phone_verified_at' => now(),
            'verification_level' => 1,
            'status' => 'active',
        ]);
        $unverifiedBuyer->assignRoleBySlug('buyer');

        $offerAttempt = $this->actingAs($unverifiedBuyer)
            ->post(route('listings.offers.store', $listing->id), [
                'offered_amount_etb' => 8500000,
            ]);

        $offerAttempt->assertRedirect(route('identity.verify', [
            'action' => 'make_offer',
            'redirect' => route('listings.show', $listing->slug),
        ]));
    }

    private function createVerifiedActor(string $roleSlug, string $name): User
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => $name,
            'email' => Str::slug($name).'-'.Str::lower(Str::random(5)).'@ere-test.local',
            'phone' => '+251911'.random_int(100000, 999999),
            'phone_verified_at' => now(),
            'national_id_number' => 'FAN-'.random_int(10000000, 99999999),
            'identity_verified_at' => now(),
            'verification_level' => 2,
            'status' => 'active',
        ]);
        $user->assignRoleBySlug($roleSlug);

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createListingFor(
        User $owner,
        string $categoryCode,
        string $propertyTypeCode,
        string $listingTypeCode,
        float $priceEtb,
        array $overrides = []
    ): Listing {
        $category = PropertyCategory::query()->where('code', $categoryCode)->firstOrFail();
        $propertyType = PropertyType::query()->where('code', $propertyTypeCode)->firstOrFail();
        $listingType = ListingType::query()->where('code', $listingTypeCode)->firstOrFail();

        $property = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-AA-TEST-'.random_int(100000, 999999),
            'owner_id' => $owner->id,
            'category_id' => $category->id,
            'property_type_id' => $propertyType->id,
            'title_en' => "{$propertyType->name_en} Test Property",
            'description_en' => 'Verified test property description for transaction workflow testing.',
            'land_area_sqm' => $overrides['land_area_sqm'] ?? 300.0,
            'building_area_sqm' => $overrides['building_area_sqm'] ?? 200.0,
            'status' => 'available',
            'ownership_status' => $overrides['ownership_status'] ?? 'authority_verified',
        ]);

        return Listing::query()->create([
            'uuid' => (string) Str::uuid(),
            'listing_code' => 'LST-TEST-'.random_int(100000, 999999),
            'slug' => 'test-listing-'.Str::lower(Str::random(8)),
            'property_id' => $property->id,
            'published_by_user_id' => $owner->id,
            'listing_type_id' => $listingType->id,
            'transaction_mode' => $listingType->transaction_mode,
            'price_etb' => $priceEtb,
            'price_period' => $overrides['price_period'] ?? $listingType->default_price_period,
            'status' => ListingStatus::Published->value,
            'published_at' => now(),
        ]);
    }
}
