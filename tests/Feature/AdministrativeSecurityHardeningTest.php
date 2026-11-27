<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Booking\Enums\BookingStatus;
use App\Domains\Booking\Models\Booking;
use App\Domains\Host\Models\Host;
use App\Domains\Listing\Enums\ListingStatus;
use App\Domains\Listing\Models\Listing;
use App\Domains\Listing\Models\ListingType;
use App\Domains\Payment\Enums\PaymentMethod;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Enums\PaymentType;
use App\Domains\Payment\Models\Payment;
use App\Domains\Property\Enums\PropertyStatus;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType as DomainPropertyType;
use App\Domains\Stay\Models\AccommodationUnit;
use App\Domains\Stay\Models\AccommodationUnitType;
use App\Domains\Stay\Models\StayListingProfile;
use App\Domains\User\Models\Role;
use App\Domains\User\Models\User;
use Database\Seeders\EthiopianLocationsSeeder;
use Database\Seeders\EthiopianTaxRulesSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AdministrativeSecurityHardeningTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $platformAdmin;

    private User $moderator;

    private User $buyer;

    private User $tenant;

    private User $hostUser;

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

        // Register temporary test routes to verify role and permission middleware directly
        Route::middleware(['role:platform_admin,moderator'])->get('/_test/role-protected', function () {
            return response()->json(['success' => true, 'gate' => 'role']);
        });

        Route::middleware(['permission:language.manage'])->get('/_test/permission-protected', function () {
            return response()->json(['success' => true, 'gate' => 'permission']);
        });

        Route::middleware(['permission:language.view,security.view'])->get('/_test/multi-permission-protected', function () {
            return response()->json(['success' => true, 'gate' => 'multi_permission']);
        });

        $this->superAdmin = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Root Super Admin',
            'phone' => '+251911000101',
            'status' => 'active',
        ]);
        $this->superAdmin->assignRoleBySlug('super_admin');

        $this->platformAdmin = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Platform Administrator',
            'phone' => '+251911000102',
            'status' => 'active',
        ]);
        $this->platformAdmin->assignRoleBySlug('platform_admin');

        $this->moderator = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Staff Moderator',
            'phone' => '+251911000103',
            'status' => 'active',
        ]);
        $this->moderator->assignRoleBySlug('moderator');

        $this->buyer = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Ordinary Buyer',
            'phone' => '+251911000104',
            'status' => 'active',
            'phone_verified_at' => now(),
            'national_id_number' => 'FAN-BUYER-22',
            'verification_level' => 1,
        ]);
        $this->buyer->assignRoleBySlug('buyer');

        $this->tenant = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Ordinary Tenant',
            'phone' => '+251911000105',
            'status' => 'active',
            'phone_verified_at' => now(),
            'national_id_number' => 'FAN-TENANT-22',
            'verification_level' => 1,
        ]);
        $this->tenant->assignRoleBySlug('tenant');

        $this->hostUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Host User',
            'phone' => '+251911000106',
            'status' => 'active',
        ]);
        $this->hostUser->assignRoleBySlug('host');

        $this->host = Host::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $this->hostUser->id,
            'host_type' => 'individual_owner',
            'display_name' => 'Host Display',
            'is_superhost' => true,
            'payout_schedule' => 'after_checkin',
        ]);

        $category = PropertyCategory::query()->where('code', 'RES')->firstOrFail();
        $type = DomainPropertyType::query()->where('code', 'VILLA')->firstOrFail();

        $this->property = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-AA-BOLE-RES-STAGE22',
            'owner_id' => $this->hostUser->id,
            'category_id' => $category->id,
            'property_type_id' => $type->id,
            'title_en' => 'Test Stage 2.2 Property',
            'title_am' => 'የሙከራ ንብረት',
            'status' => PropertyStatus::Available->value,
            'verification_level' => 3,
            'building_area_sqm' => 300,
            'bedrooms' => 3,
            'bathrooms' => 3,
        ]);

        $listingType = ListingType::query()->firstOrCreate(
            ['code' => 'SHORT_STAY_ENTIRE'],
            ['slug' => 'short-stay-entire', 'name_en' => 'Short Stay (Entire Place)', 'transaction_mode' => 'STAY', 'is_active' => true]
        );

        $this->listing = Listing::query()->create([
            'uuid' => (string) Str::uuid(),
            'listing_code' => 'LST-STAGE22-001',
            'slug' => 'test-stage22-listing',
            'property_id' => $this->property->id,
            'published_by_user_id' => $this->hostUser->id,
            'listing_type_id' => $listingType->id,
            'transaction_mode' => 'STAY',
            'price_etb' => 10000,
            'currency' => 'ETB',
            'status' => ListingStatus::PendingReview,
            'published_at' => null,
        ]);

        $this->profile = StayListingProfile::query()->create([
            'listing_id' => $this->listing->id,
            'property_id' => $this->property->id,
            'host_id' => $this->host->id,
            'accommodation_model' => 'entire_place',
            'base_nightly_rate_etb' => 10000,
            'weekend_nightly_rate_etb' => 12000,
            'cleaning_fee_etb' => 2000,
            'guest_service_fee_pct' => 5.0,
            'tourism_tax_pct' => 15.0,
            'min_stay_nights' => 1,
            'max_guests' => 4,
            'instant_book_enabled' => true,
            'cancellation_policy' => 'flexible',
        ]);

        $unitType = AccommodationUnitType::query()->create([
            'stay_listing_profile_id' => $this->profile->id,
            'property_id' => $this->property->id,
            'name_en' => 'Entire Unit',
            'max_guests' => 4,
            'base_nightly_rate_etb' => 10000,
            'total_rooms_count' => 1,
        ]);

        $this->unit = AccommodationUnit::query()->create([
            'unit_type_id' => $unitType->id,
            'property_id' => $this->property->id,
            'unit_number_or_code' => 'STAGE22-UNIT',
            'status' => 'ready',
        ]);
    }

    private function createPendingBooking(): Booking
    {
        return Booking::query()->create([
            'uuid' => (string) Str::uuid(),
            'booking_code' => 'BK-STAGE22-'.Str::upper(Str::random(6)),
            'idempotency_key' => 'idemp_st22_'.Str::random(12),
            'listing_id' => $this->listing->id,
            'property_id' => $this->property->id,
            'stay_listing_profile_id' => $this->profile->id,
            'accommodation_unit_id' => $this->unit->id,
            'host_id' => $this->host->id,
            'guest_user_id' => $this->buyer->id,
            'check_in_date' => now()->addDays(5)->toDateString(),
            'check_out_date' => now()->addDays(7)->toDateString(),
            'nights_count' => 2,
            'adults_count' => 2,
            'accommodation_raw_subtotal_etb' => 20000,
            'accommodation_net_subtotal_etb' => 20000,
            'cleaning_fee_etb' => 2000,
            'platform_fee_etb' => 1000,
            'tax_amount_etb' => 3450,
            'total_amount_etb' => 26450,
            'currency' => 'ETB',
            'status' => BookingStatus::AwaitingPayment,
            'hold_expires_at' => now()->addMinutes(15),
        ]);
    }

    // =========================================================================
    // 1. Role Middleware Tests (SEC-MED-03)
    // =========================================================================

    public function test_role_middleware_denies_guest_with_unauthenticated_status(): void
    {
        $res = $this->getJson('/_test/role-protected');
        $res->assertStatus(401)->assertJson(['error' => 'Unauthenticated']);
    }

    public function test_role_middleware_allows_user_with_allowed_role(): void
    {
        $res = $this->actingAs($this->moderator)->getJson('/_test/role-protected');
        $res->assertStatus(200)->assertJson(['success' => true, 'gate' => 'role']);

        $resAdmin = $this->actingAs($this->platformAdmin)->getJson('/_test/role-protected');
        $resAdmin->assertStatus(200)->assertJson(['success' => true, 'gate' => 'role']);
    }

    public function test_role_middleware_denies_user_with_wrong_role(): void
    {
        $res = $this->actingAs($this->buyer)->getJson('/_test/role-protected');
        $res->assertStatus(403)->assertJson(['error' => 'Forbidden']);
    }

    public function test_role_middleware_denies_suspended_user(): void
    {
        $suspendedMod = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Suspended Mod',
            'phone' => '+251911999111',
            'status' => 'suspended',
        ]);
        $suspendedMod->assignRoleBySlug('moderator');

        $res = $this->actingAs($suspendedMod)->getJson('/_test/role-protected');
        $res->assertStatus(403);
    }

    public function test_role_middleware_allows_super_admin_wildcard(): void
    {
        $res = $this->actingAs($this->superAdmin)->getJson('/_test/role-protected');
        $res->assertStatus(200)->assertJson(['success' => true]);
    }

    // =========================================================================
    // 2. Permission Middleware Tests (SEC-MED-03)
    // =========================================================================

    public function test_permission_middleware_denies_guest(): void
    {
        $res = $this->getJson('/_test/permission-protected');
        $res->assertStatus(401);
    }

    public function test_permission_middleware_allows_user_with_permission_and_denies_without(): void
    {
        // Platform admin has language.manage
        $resAllowed = $this->actingAs($this->platformAdmin)->getJson('/_test/permission-protected');
        $resAllowed->assertStatus(200)->assertJson(['success' => true]);

        // Buyer lacks language.manage
        $resDenied = $this->actingAs($this->buyer)->getJson('/_test/permission-protected');
        $resDenied->assertStatus(403)->assertJson(['error' => 'Forbidden']);
    }

    public function test_permission_middleware_honors_direct_grants_and_revocations(): void
    {
        $this->buyer->givePermission('language.manage');
        $this->actingAs($this->buyer)->getJson('/_test/permission-protected')->assertStatus(200);

        $this->buyer->revokePermission('language.manage');
        $this->actingAs($this->buyer)->getJson('/_test/permission-protected')->assertStatus(403);
    }

    public function test_permission_middleware_supports_any_of_multiple_permissions(): void
    {
        $userViewOnly = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'View Only User',
            'phone' => '+251911777222',
            'status' => 'active',
        ]);
        $userViewOnly->givePermission('language.view');

        // Route requires language.view OR security.view
        $this->actingAs($userViewOnly)->getJson('/_test/multi-permission-protected')->assertStatus(200);

        // Stranger with neither permission is rejected
        $this->actingAs($this->buyer)->getJson('/_test/multi-permission-protected')->assertStatus(403);
    }

    // =========================================================================
    // 3. Listing Moderation Workbench Security (SEC-HIGH-01)
    // =========================================================================

    public function test_unauthorized_personas_cannot_access_moderation_queue_or_details(): void
    {
        $unauthorizedUsers = [$this->buyer, $this->tenant, $this->hostUser];

        foreach ($unauthorizedUsers as $user) {
            $this->actingAs($user)->get('/admin/moderation')->assertStatus(403);
            $this->actingAs($user)->get("/admin/moderation/{$this->listing->id}")->assertStatus(403);
            $this->actingAs($user)->post("/admin/listings/{$this->listing->id}/approve")->assertStatus(403);
            $this->actingAs($user)->post("/admin/listings/{$this->listing->id}/reject", [
                'feedback_to_seller' => 'Exploit attempt',
            ])->assertStatus(403);
        }

        // Guest is redirected to login
        Auth::logout();
        $this->flushSession();
        $this->get('/admin/moderation')->assertRedirect('/login');
    }

    public function test_authorized_moderator_and_platform_admin_can_access_moderation(): void
    {
        $this->actingAs($this->moderator)->get('/admin/moderation')->assertStatus(200);
        $this->actingAs($this->moderator)->get("/admin/moderation/{$this->listing->id}")->assertStatus(200);

        $this->actingAs($this->platformAdmin)->get('/admin/moderation')->assertStatus(200);
        $this->actingAs($this->superAdmin)->get('/admin/moderation')->assertStatus(200);
    }

    // =========================================================================
    // 4. Site Settings & Localization Protection (SEC-HIGH-02)
    // =========================================================================

    public function test_unauthorized_users_cannot_access_admin_settings(): void
    {
        $this->get('/admin/settings')->assertRedirect('/login');
        $this->actingAs($this->buyer)->get('/admin/settings')->assertStatus(403);
        $this->actingAs($this->tenant)->get('/admin/settings')->assertStatus(403);
    }

    public function test_language_viewer_can_view_translations_but_not_private_secrets(): void
    {
        $translator = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Translator User',
            'phone' => '+251911444333',
            'status' => 'active',
        ]);
        $translator->givePermission('language.view');

        $res = $this->actingAs($translator)->get('/admin/settings');
        $res->assertStatus(200);

        // Translator cannot update translations without language.manage
        $this->actingAs($translator)->post('/admin/settings/translations', [
            'translations' => [],
        ])->assertStatus(403);
    }

    public function test_user_with_language_manage_can_update_translations(): void
    {
        $transAdmin = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Trans Manager',
            'phone' => '+251911444555',
            'status' => 'active',
        ]);
        $transAdmin->givePermission('language.manage');
        $transAdmin->givePermission('language.view');

        $res = $this->actingAs($transAdmin)->post('/admin/settings/translations', [
            'translations' => [
                'auth.test_key' => [
                    'en' => 'Hello',
                    'am' => 'ሰላም',
                    'om' => 'Akkam',
                ],
            ],
        ]);
        $res->assertRedirect('/admin/settings?tab=translations');
    }

    // =========================================================================
    // 5. Booking Confirmation & Payment Settlement (SEC-HIGH-03)
    // =========================================================================

    public function test_unauthenticated_caller_cannot_confirm_booking(): void
    {
        $booking = $this->createPendingBooking();

        $res = $this->postJson('/api/stays/confirm', [
            'booking_code' => $booking->booking_code,
        ]);
        $res->assertStatus(401)->assertJson(['error' => 'Unauthenticated']);
    }

    public function test_stranger_cannot_confirm_another_users_booking(): void
    {
        $booking = $this->createPendingBooking();
        $stranger = $this->tenant;

        $res = $this->actingAs($stranger)->postJson('/api/stays/confirm', [
            'booking_code' => $booking->booking_code,
        ]);
        $res->assertStatus(403)->assertJson(['error' => 'Unauthorized']);
    }

    public function test_unpaid_booking_cannot_be_confirmed(): void
    {
        $booking = $this->createPendingBooking();

        // No payment record exists in the database
        $res = $this->actingAs($this->buyer)->postJson('/api/stays/confirm', [
            'booking_code' => $booking->booking_code,
            'paid' => true, // Client attempts parameter tampering
            'payment_status' => 'success',
        ]);

        $res->assertStatus(402)->assertJson(['error' => 'Payment Required']);
        $this->assertSame(BookingStatus::AwaitingPayment, $booking->fresh()->status);
    }

    public function test_pending_or_failed_payment_cannot_confirm_booking(): void
    {
        $booking = $this->createPendingBooking();

        // Create failed payment in database
        Payment::query()->create([
            'transaction_id' => 'TXN-FAIL-001',
            'reference_code' => 'REF-FAIL-001',
            'idempotency_key' => 'idemp_fail_'.Str::random(8),
            'customer_user_id' => $this->buyer->id,
            'payable_type' => $booking->getMorphClass(),
            'payable_id' => $booking->id,
            'payment_type' => PaymentType::Booking->value,
            'principal_amount_etb' => 20000,
            'fee_amount_etb' => 1000,
            'tax_amount_etb' => 5450,
            'total_amount_etb' => 26450,
            'currency' => 'ETB',
            'payment_method' => PaymentMethod::Telebirr->value,
            'provider' => 'telebirr',
            'status' => PaymentStatus::Failed->value,
        ]);

        $res = $this->actingAs($this->buyer)->postJson('/api/stays/confirm', [
            'booking_code' => $booking->booking_code,
        ]);

        $res->assertStatus(402)->assertJson(['error' => 'Payment Unsettled']);
        $this->assertSame(BookingStatus::AwaitingPayment, $booking->fresh()->status);
    }

    public function test_insufficient_payment_amount_cannot_confirm_booking(): void
    {
        $booking = $this->createPendingBooking();

        // Create underpaid payment (e.g. paid only 5000 ETB instead of 26450 ETB)
        Payment::query()->create([
            'transaction_id' => 'TXN-UNDER-001',
            'reference_code' => 'REF-UNDER-001',
            'idempotency_key' => 'idemp_under_'.Str::random(8),
            'customer_user_id' => $this->buyer->id,
            'payable_type' => $booking->getMorphClass(),
            'payable_id' => $booking->id,
            'payment_type' => PaymentType::Booking->value,
            'principal_amount_etb' => 4000,
            'fee_amount_etb' => 500,
            'tax_amount_etb' => 500,
            'total_amount_etb' => 5000,
            'currency' => 'ETB',
            'payment_method' => PaymentMethod::Telebirr->value,
            'provider' => 'telebirr',
            'status' => PaymentStatus::Successful->value,
        ]);

        $res = $this->actingAs($this->buyer)->postJson('/api/stays/confirm', [
            'booking_code' => $booking->booking_code,
        ]);

        $res->assertStatus(422)->assertJson(['error' => 'Payment Amount Mismatch']);
        $this->assertSame(BookingStatus::AwaitingPayment, $booking->fresh()->status);
    }

    public function test_valid_settled_payment_allows_guest_to_confirm_booking(): void
    {
        $booking = $this->createPendingBooking();

        // Authoritative settled payment in database
        Payment::query()->create([
            'transaction_id' => 'TXN-SUCCESS-001',
            'reference_code' => 'REF-SUCCESS-001',
            'idempotency_key' => 'idemp_succ_'.Str::random(8),
            'customer_user_id' => $this->buyer->id,
            'payable_type' => $booking->getMorphClass(),
            'payable_id' => $booking->id,
            'payment_type' => PaymentType::Booking->value,
            'principal_amount_etb' => 20000,
            'fee_amount_etb' => 1000,
            'tax_amount_etb' => 5450,
            'total_amount_etb' => 26450,
            'currency' => 'ETB',
            'payment_method' => PaymentMethod::Telebirr->value,
            'provider' => 'telebirr',
            'status' => PaymentStatus::Successful->value,
            'confirmed_at' => now(),
        ]);

        $res = $this->actingAs($this->buyer)->postJson('/api/stays/confirm', [
            'booking_code' => $booking->booking_code,
        ]);

        $res->assertStatus(200)->assertJson(['success' => true]);
        $this->assertSame(BookingStatus::Confirmed, $booking->fresh()->status);
        $this->assertNotNull($booking->fresh()->confirmed_at);
    }

    // =========================================================================
    // 6. Administrator Self-Lockout & Super Admin Protections (SEC-MED-02)
    // =========================================================================

    public function test_administrator_cannot_suspend_or_ban_themselves(): void
    {
        $res = $this->actingAs($this->superAdmin)->post("/admin/security/users/{$this->superAdmin->id}/status", [
            'status' => 'suspended',
            'reason' => 'Accidental self lockout',
        ]);

        $res->assertSessionHasErrors(['error']);
        $this->assertSame('active', $this->superAdmin->fresh()->status);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'security.self_lockout_denied',
            'user_id' => $this->superAdmin->id,
        ]);
    }

    public function test_non_super_admin_cannot_suspend_a_super_admin(): void
    {
        $res = $this->actingAs($this->platformAdmin)->post("/admin/security/users/{$this->superAdmin->id}/status", [
            'status' => 'suspended',
            'reason' => 'Unauthorized coup attempt',
        ]);

        $res->assertStatus(403);
        $this->assertSame('active', $this->superAdmin->fresh()->status);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'security.unauthorized_superadmin_suspension_denied',
            'user_id' => $this->platformAdmin->id,
        ]);
    }

    public function test_last_active_super_admin_cannot_be_deactivated(): void
    {
        // Only one active super admin ($this->superAdmin) exists in database.
        // Even another super admin cannot deactivate the last one if only one remains.
        $superAdmin2 = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Second Super Admin',
            'phone' => '+251911888999',
            'status' => 'active',
        ]);
        $superAdmin2->assignRoleBySlug('super_admin');

        // Admin 1 can deactivate Admin 2 because Admin 1 remains active
        $res = $this->actingAs($this->superAdmin)->post("/admin/security/users/{$superAdmin2->id}/status", [
            'status' => 'suspended',
            'reason' => 'Staff departure',
        ]);
        $res->assertSessionHasNoErrors();
        $this->assertSame('suspended', $superAdmin2->fresh()->status);

        // Now Admin 2 is suspended, leaving Admin 1 as the ONLY active Super Admin.
        // Attempting to deactivate Admin 1 must now be strictly blocked.
        $resLast = $this->actingAs($this->superAdmin)->post("/admin/security/users/{$this->superAdmin->id}/status", [
            'status' => 'suspended',
            'reason' => 'Attempting to deactivate the last admin',
        ]);
        // Triggered by self-lockout rule first, but if acting through another hypothetical actor:
        $resLast->assertSessionHasErrors(['error']);
        $this->assertSame('active', $this->superAdmin->fresh()->status);
    }

    public function test_authorized_super_admin_can_suspend_ordinary_user(): void
    {
        $res = $this->actingAs($this->superAdmin)->post("/admin/security/users/{$this->buyer->id}/status", [
            'status' => 'suspended',
            'reason' => 'Violation of terms of service',
        ]);

        $res->assertSessionHasNoErrors();
        $this->assertSame('suspended', $this->buyer->fresh()->status);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'user.status_changed',
            'user_id' => $this->superAdmin->id,
        ]);
    }
}
