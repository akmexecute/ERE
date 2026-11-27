<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Document\Actions\GenerateDocumentSignedUrlAction;
use App\Domains\Document\Enums\DocumentAccessLevel;
use App\Domains\Document\Models\Document;
use App\Domains\Inquiry\Actions\TransitionInquiryStatusAction;
use App\Domains\Inquiry\Enums\InquiryStatus;
use App\Domains\Inquiry\Models\Inquiry;
use App\Domains\Listing\Enums\ListingStatus;
use App\Domains\Listing\Models\Listing;
use App\Domains\Listing\Models\ListingType;
use App\Domains\Moderation\Actions\ModerateListingAction;
use App\Domains\Offer\Models\PropertyOffer;
use App\Domains\Property\Actions\VerifyPropertyOwnershipAndAuthorityAction;
use App\Domains\Property\Enums\PropertyStatus;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\User\Models\Role;
use App\Domains\User\Models\User;
use App\Domains\Verification\Actions\ReviewVerificationRequestAction;
use App\Domains\Verification\Models\Verification;
use Database\Seeders\EthiopianLocationsSeeder;
use Database\Seeders\EthiopianTaxRulesSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Database\Seeders\SubscriptionFeatureSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Tests\TestCase;

final class PhantomRoleNormalizationTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $platformAdmin;

    private User $propertyAdmin;

    private User $moderator;

    private User $customerSupport;

    private User $verificationOfficer;

    private User $seller;

    private User $buyer;

    private PropertyCategory $category;

    private PropertyType $propertyType;

    private ListingType $listingType;

    private Property $property;

    private Listing $pendingListing;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
        $this->seed(SubscriptionFeatureSeeder::class);
        $this->seed(SubscriptionPlanSeeder::class);
        $this->seed(EthiopianTaxRulesSeeder::class);
        $this->seed(EthiopianLocationsSeeder::class);

        $this->superAdmin = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Super Administrator',
            'phone' => '+251911000001',
            'status' => 'active',
        ]);
        $this->superAdmin->assignRoleBySlug('super_admin');

        $this->platformAdmin = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Platform Administrator',
            'phone' => '+251911000002',
            'status' => 'active',
        ]);
        $this->platformAdmin->assignRoleBySlug('platform_admin');

        $this->propertyAdmin = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Property Administrator',
            'phone' => '+251911000003',
            'status' => 'active',
        ]);
        $this->propertyAdmin->assignRoleBySlug('property_admin');

        $this->moderator = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Compliance Moderator',
            'phone' => '+251911000004',
            'status' => 'active',
        ]);
        $this->moderator->assignRoleBySlug('moderator');

        $this->customerSupport = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Customer Support Staff',
            'phone' => '+251911000005',
            'status' => 'active',
        ]);
        $this->customerSupport->assignRoleBySlug('customer_support');

        $this->verificationOfficer = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Verification Officer',
            'phone' => '+251911000006',
            'status' => 'active',
        ]);
        $this->verificationOfficer->assignRoleBySlug('verification_officer');

        $this->seller = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Property Owner Seller',
            'phone' => '+251911000007',
            'status' => 'active',
        ]);
        $this->seller->assignRoleBySlug('property_owner');

        $this->buyer = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Prospective Buyer',
            'phone' => '+251911000008',
            'status' => 'active',
        ]);
        $this->buyer->assignRoleBySlug('buyer');

        $this->category = PropertyCategory::query()->where('code', 'RES')->firstOrFail();
        $this->propertyType = PropertyType::query()->where('code', 'APT')->firstOrFail();

        $this->listingType = ListingType::query()->firstOrCreate(
            ['code' => 'FOR_SALE_STANDARD'],
            ['slug' => 'for-sale-standard', 'name_en' => 'Standard Sale', 'transaction_mode' => 'BUY', 'is_active' => true]
        );

        $this->property = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-AA-PROP-'.rand(10000, 99999),
            'owner_id' => $this->seller->id,
            'category_id' => $this->category->id,
            'property_type_id' => $this->propertyType->id,
            'title_en' => 'Bole Penthouse Suite',
            'status' => PropertyStatus::Available->value,
            'building_area_sqm' => 220,
            'bedrooms' => 3,
            'bathrooms' => 2,
        ]);

        $this->pendingListing = Listing::query()->create([
            'uuid' => (string) Str::uuid(),
            'listing_code' => 'LST-MOD-'.rand(10000, 99999),
            'slug' => 'bole-penthouse-'.Str::random(6),
            'property_id' => $this->property->id,
            'listing_type_id' => $this->listingType->id,
            'published_by_user_id' => $this->seller->id,
            'transaction_mode' => 'BUY',
            'price_etb' => 8_500_000,
            'currency' => 'ETB',
            'status' => ListingStatus::PendingReview->value,
        ]);
    }

    /**
     * Create a user with a synthetic/phantom role that does not exist in official seeders.
     */
    private function createPhantomUser(string $phantomRoleSlug): User
    {
        $role = Role::query()->firstOrCreate(
            ['slug' => $phantomRoleSlug],
            [
                'name_en' => ucfirst(str_replace('_', ' ', $phantomRoleSlug)),
                'name_am' => 'ሙከራ ሚና',
                'description_en' => "Synthetic {$phantomRoleSlug} role for testing",
                'is_system' => false,
            ]
        );

        $phantomUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => "Synthetic {$phantomRoleSlug} User",
            'phone' => '+2519'.rand(10000000, 99999999),
            'status' => 'active',
        ]);
        $phantomUser->roles()->syncWithoutDetaching([$role->id]);

        return $phantomUser;
    }

    // =========================================================================
    // 1. Database Role Audit & Seeder Idempotency
    // =========================================================================

    public function test_phantom_roles_admin_and_system_admin_do_not_exist_in_official_roles_seeder(): void
    {
        $this->assertFalse(
            Role::query()->whereIn('slug', ['admin', 'system_admin'])->exists(),
            'Phantom roles "admin" or "system_admin" must never be seeded into the database.'
        );

        $expectedRoles = [
            'agent', 'buyer', 'customer_support', 'developer',
            'finance_manager', 'finance_officer', 'host', 'investor', 'moderator',
            'platform_admin', 'property_admin', 'property_owner',
            'super_admin', 'tenant', 'verification_officer',
        ];

        $existingRoles = Role::query()->pluck('slug')->all();
        sort($existingRoles);
        sort($expectedRoles);

        $this->assertSame($expectedRoles, $existingRoles, 'The database must contain exactly the 15 official ERE roles.');
    }

    public function test_seeder_is_idempotent_and_does_not_duplicate_records(): void
    {
        $initialRoleCount = DB::table('roles')->count();
        $initialPermCount = DB::table('permissions')->count();
        $initialMapCount = DB::table('role_permissions')->count();

        // Run seeder again
        $seeder = new RbacRolePermissionSeeder;
        $seeder->run();

        $this->assertSame($initialRoleCount, DB::table('roles')->count(), 'Roles count must remain identical after re-running seeder.');
        $this->assertSame($initialPermCount, DB::table('permissions')->count(), 'Permissions count must remain identical after re-running seeder.');
        $this->assertSame($initialMapCount, DB::table('role_permissions')->count(), 'Role-permission mappings count must remain identical after re-running seeder.');
        $this->assertFalse(DB::table('roles')->whereIn('slug', ['admin', 'system_admin'])->exists());
    }

    // =========================================================================
    // 2. Denial of Phantom Roles Across Protected Endpoints & Actions
    // =========================================================================

    public function test_phantom_admin_and_system_admin_are_denied_access_to_moderation_workbench(): void
    {
        $phantomAdmin = $this->createPhantomUser('admin');
        $phantomSystemAdmin = $this->createPhantomUser('system_admin');

        foreach ([$phantomAdmin, $phantomSystemAdmin] as $user) {
            // Queue access
            $this->actingAs($user)->get('/admin/moderation')->assertStatus(403);

            // Listing detail access
            $this->actingAs($user)->get("/admin/moderation/{$this->pendingListing->id}")->assertStatus(403);

            // Approve action
            $this->actingAs($user)->post("/admin/listings/{$this->pendingListing->id}/approve")->assertStatus(403);

            // Action check
            $action = app(ModerateListingAction::class);
            $this->assertFalse($action->canModerate($user), "Phantom role {$user->name} must return false for canModerate().");
        }
    }

    public function test_phantom_admin_is_denied_access_to_admin_dashboard(): void
    {
        $phantomAdmin = $this->createPhantomUser('admin');
        $phantomSystemAdmin = $this->createPhantomUser('system_admin');

        $this->actingAs($phantomAdmin)->get('/admin/dashboard')->assertStatus(403);
        $this->actingAs($phantomSystemAdmin)->get('/admin/dashboard')->assertStatus(403);
    }

    public function test_phantom_roles_cannot_access_buyer_contract_show(): void
    {
        $phantomAdmin = $this->createPhantomUser('admin');
        $phantomSystemAdmin = $this->createPhantomUser('system_admin');

        $offer = PropertyOffer::query()->create([
            'uuid' => (string) Str::uuid(),
            'offer_code' => 'OFR-'.strtoupper(Str::random(8)),
            'property_id' => $this->property->id,
            'listing_id' => $this->pendingListing->id,
            'seller_user_id' => $this->seller->id,
            'buyer_user_id' => $this->buyer->id,
            'listed_asking_price_etb' => 8_500_000,
            'initial_offer_amount_etb' => 7_500_000,
            'latest_amount_etb' => 7_500_000,
            'status' => 'accepted',
            'expires_at' => now()->addDays(7),
        ]);

        $this->actingAs($phantomAdmin)->get("/buyer/contracts/{$offer->offer_code}")->assertStatus(403);
        $this->actingAs($phantomSystemAdmin)->get("/buyer/contracts/{$offer->offer_code}")->assertStatus(403);
    }

    public function test_phantom_roles_are_denied_in_generate_document_signed_url_action(): void
    {
        $action = app(GenerateDocumentSignedUrlAction::class);
        $phantomAdmin = $this->createPhantomUser('admin');

        $privateDocument = Document::query()->create([
            'uuid' => (string) Str::uuid(),
            'documentable_type' => Property::class,
            'documentable_id' => $this->property->id,
            'uploaded_by' => $this->seller->id,
            'document_type_code' => 'TITLE_DEED',
            'title' => 'Private Title Deed',
            'access_level' => DocumentAccessLevel::Private,
        ]);

        $this->expectException(AuthorizationException::class);
        $action->authorizeAccess($phantomAdmin, $privateDocument);
    }

    public function test_phantom_roles_are_denied_in_transition_inquiry_status_action(): void
    {
        $action = app(TransitionInquiryStatusAction::class);
        $phantomAdmin = $this->createPhantomUser('admin');

        $inquiry = Inquiry::query()->create([
            'uuid' => (string) Str::uuid(),
            'inquiry_code' => 'INQ-'.Str::upper(Str::random(8)),
            'listing_id' => $this->pendingListing->id,
            'property_id' => $this->property->id,
            'seller_id' => $this->seller->id,
            'buyer_id' => $this->buyer->id,
            'status' => InquiryStatus::New->value,
            'initial_message' => 'Interested in buying this property',
        ]);

        $this->expectException(AccessDeniedHttpException::class);
        $action->execute($inquiry, InquiryStatus::Contacted, $phantomAdmin);
    }

    public function test_phantom_roles_are_denied_in_verify_property_ownership_action(): void
    {
        $action = app(VerifyPropertyOwnershipAndAuthorityAction::class);
        $phantomAdmin = $this->createPhantomUser('admin');

        $this->expectException(ValidationException::class);
        $action->execute(
            officer: $phantomAdmin,
            property: $this->property,
            decision: 'approved',
            evidenceType: 'title_deed_registry',
            authorityScope: 'sole_owner',
            notes: 'Attempted phantom admin verification'
        );
    }

    public function test_phantom_roles_are_denied_in_review_verification_request_action(): void
    {
        $action = app(ReviewVerificationRequestAction::class);
        $phantomAdmin = $this->createPhantomUser('admin');

        $verification = Verification::query()->create([
            'uuid' => (string) Str::uuid(),
            'verifiable_type' => User::class,
            'verifiable_id' => $this->seller->id,
            'requested_by_user_id' => $this->seller->id,
            'requested_level' => 2,
            'status' => 'pending',
        ]);

        $this->expectException(ValidationException::class);
        $action->execute(
            officer: $phantomAdmin,
            verificationId: $verification->id,
            decision: 'under_review'
        );
    }

    // =========================================================================
    // 3. Moderator Alignment & Permission-First Moderation
    // =========================================================================

    public function test_moderator_role_has_property_approve_permission_assigned_by_seeder(): void
    {
        $this->assertTrue(
            $this->moderator->hasPermission('property.approve'),
            'Moderator role must receive "property.approve" permission from the RbacRolePermissionSeeder.'
        );

        $action = app(ModerateListingAction::class);
        $this->assertTrue(
            $action->canModerate($this->moderator),
            'ModerateListingAction::canModerate() must return true for active moderator.'
        );
    }

    public function test_active_moderator_can_view_queue_and_approve_pending_listing(): void
    {
        // 1. View moderation queue
        $this->actingAs($this->moderator)->get('/admin/moderation')->assertStatus(200);

        // 2. View specific pending listing
        $this->actingAs($this->moderator)->get("/admin/moderation/{$this->pendingListing->id}")->assertStatus(200);

        // 3. Approve listing
        $response = $this->actingAs($this->moderator)->post("/admin/listings/{$this->pendingListing->id}/approve", [
            'notes' => 'Listing complies with ERE content guidelines',
        ]);

        $response->assertSessionHasNoErrors();
        $this->pendingListing->refresh();

        $this->assertSame(
            ListingStatus::Published->value,
            $this->pendingListing->status instanceof ListingStatus ? $this->pendingListing->status->value : (string) $this->pendingListing->status
        );
        $this->assertNotNull($this->pendingListing->published_at);
    }

    public function test_moderator_can_reject_suspend_and_request_corrections(): void
    {
        // Reject
        $resReject = $this->actingAs($this->moderator)->post("/admin/listings/{$this->pendingListing->id}/reject", [
            'feedback_to_seller' => 'Misleading pricing information provided.',
        ]);
        $resReject->assertSessionHasNoErrors();
        $this->pendingListing->refresh();
        $this->assertSame(ListingStatus::Rejected->value, (string) $this->pendingListing->status->value);

        // Reset to pending for correction test
        $this->pendingListing->update(['status' => ListingStatus::PendingReview->value]);

        // Request correction
        $resCorr = $this->actingAs($this->moderator)->post("/admin/listings/{$this->pendingListing->id}/request-correction", [
            'feedback_to_seller' => 'Please upload clear title deed photos.',
        ]);
        $resCorr->assertSessionHasNoErrors();
        $this->pendingListing->refresh();
        $this->assertSame(ListingStatus::Draft->value, (string) $this->pendingListing->status->value);

        // Reset to pending for suspend test
        $this->pendingListing->update(['status' => ListingStatus::PendingReview->value]);

        // Suspend
        $resSusp = $this->actingAs($this->moderator)->post("/admin/listings/{$this->pendingListing->id}/suspend", [
            'feedback_to_seller' => 'Listing suspended pending ownership investigation.',
        ]);
        $resSusp->assertSessionHasNoErrors();
        $this->pendingListing->refresh();
        $this->assertSame(ListingStatus::Suspended->value, (string) $this->pendingListing->status->value);
    }

    public function test_suspended_moderator_cannot_moderate_listings(): void
    {
        $suspendedMod = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Suspended Moderator',
            'phone' => '+251911999901',
            'status' => 'suspended',
        ]);
        $suspendedMod->assignRoleBySlug('moderator');

        $action = app(ModerateListingAction::class);
        $this->assertFalse(
            $action->canModerate($suspendedMod),
            'canModerate() must return false for a suspended moderator.'
        );

        $resJson = $this->actingAs($suspendedMod)
            ->postJson("/admin/listings/{$this->pendingListing->id}/approve");
        $resJson->assertStatus(403);
    }

    // =========================================================================
    // 4. Strict Separation of Subscription Quota Overrides
    // =========================================================================

    public function test_moderator_does_not_possess_subscription_quota_override_permission(): void
    {
        $this->assertFalse(
            $this->moderator->hasPermission('listings.moderate.override_subscription_quota'),
            'Moderator must never possess "listings.moderate.override_subscription_quota" permission.'
        );

        $this->assertFalse(
            $this->moderator->hasPermission('subscriptions.entitlements.bypass'),
            'Moderator must never possess "subscriptions.entitlements.bypass" permission.'
        );
    }

    public function test_moderator_cannot_approve_over_quota_listing_without_override(): void
    {
        $action = app(ModerateListingAction::class);

        // Consume seller quota: Free tier limit is 2 published listings
        for ($i = 1; $i <= 2; $i++) {
            $prop = Property::query()->create([
                'uuid' => (string) Str::uuid(),
                'property_code' => "ETH-AA-PROP-QUOTA-{$i}-".rand(1000, 9999),
                'owner_id' => $this->seller->id,
                'category_id' => $this->category->id,
                'property_type_id' => $this->propertyType->id,
                'title_en' => "Published Property {$i}",
                'status' => PropertyStatus::Available->value,
            ]);

            Listing::query()->create([
                'uuid' => (string) Str::uuid(),
                'listing_code' => "LST-QUOTA-{$i}-".rand(1000, 9999),
                'slug' => "published-quota-{$i}-".Str::random(6),
                'property_id' => $prop->id,
                'listing_type_id' => $this->listingType->id,
                'published_by_user_id' => $this->seller->id,
                'transaction_mode' => 'BUY',
                'price_etb' => 5_000_000,
                'currency' => 'ETB',
                'status' => ListingStatus::Published->value,
                'published_at' => now(),
            ]);
        }

        // Over-quota pending listing
        $overQuotaListing = Listing::query()->create([
            'uuid' => (string) Str::uuid(),
            'listing_code' => 'LST-OVERQUOTA-'.rand(1000, 9999),
            'slug' => 'overquota-'.Str::random(6),
            'property_id' => $this->property->id,
            'listing_type_id' => $this->listingType->id,
            'published_by_user_id' => $this->seller->id,
            'transaction_mode' => 'BUY',
            'price_etb' => 6_000_000,
            'currency' => 'ETB',
            'status' => ListingStatus::PendingReview->value,
        ]);

        // When moderator attempts to bypass quota via web endpoint, should be rejected with 403
        $response = $this->actingAs($this->moderator)->post("/admin/listings/{$overQuotaListing->id}/approve", [
            'bypass_quota' => '1',
            'override_reason' => 'Unauthorized moderator bypass attempt',
        ]);

        $response->assertStatus(403);
        $overQuotaListing->refresh();
        $this->assertSame(ListingStatus::PendingReview->value, (string) $overQuotaListing->status->value);

        // Direct action check: moderator cannot pass bypassSubscriptionQuota = true
        $this->expectException(AuthorizationException::class);
        $action->execute(
            moderator: $this->moderator,
            listing: $overQuotaListing,
            decision: 'approve',
            bypassSubscriptionQuota: true,
            overrideReason: 'Unauthorized moderator bypass attempt'
        );
    }

    public function test_super_admin_can_override_subscription_quota(): void
    {
        $action = app(ModerateListingAction::class);

        // Consume seller quota
        for ($i = 1; $i <= 2; $i++) {
            $prop = Property::query()->create([
                'uuid' => (string) Str::uuid(),
                'property_code' => "ETH-AA-PROP-SA-{$i}-".rand(1000, 9999),
                'owner_id' => $this->seller->id,
                'category_id' => $this->category->id,
                'property_type_id' => $this->propertyType->id,
                'title_en' => "Published Property SA {$i}",
                'status' => PropertyStatus::Available->value,
            ]);

            Listing::query()->create([
                'uuid' => (string) Str::uuid(),
                'listing_code' => "LST-SA-{$i}-".rand(1000, 9999),
                'slug' => "published-sa-{$i}-".Str::random(6),
                'property_id' => $prop->id,
                'listing_type_id' => $this->listingType->id,
                'published_by_user_id' => $this->seller->id,
                'transaction_mode' => 'BUY',
                'price_etb' => 5_000_000,
                'currency' => 'ETB',
                'status' => ListingStatus::Published->value,
                'published_at' => now(),
            ]);
        }

        $overQuotaListing = Listing::query()->create([
            'uuid' => (string) Str::uuid(),
            'listing_code' => 'LST-OVERQUOTA-SA-'.rand(1000, 9999),
            'slug' => 'overquota-sa-'.Str::random(6),
            'property_id' => $this->property->id,
            'listing_type_id' => $this->listingType->id,
            'published_by_user_id' => $this->seller->id,
            'transaction_mode' => 'BUY',
            'price_etb' => 6_000_000,
            'currency' => 'ETB',
            'status' => ListingStatus::PendingReview->value,
        ]);

        $approved = $action->execute(
            moderator: $this->superAdmin,
            listing: $overQuotaListing,
            decision: 'approve',
            bypassSubscriptionQuota: true,
            overrideReason: 'Super Administrator executive override'
        );

        $this->assertSame(ListingStatus::Published, $approved->status);
    }

    // =========================================================================
    // 5. Moderator Restricted From Taxonomy Management
    // =========================================================================

    public function test_moderator_cannot_manage_property_taxonomy(): void
    {
        $this->assertFalse(
            $this->moderator->hasPermission('taxonomy.manage'),
            'Moderator must never possess "taxonomy.manage" permission.'
        );

        // Attempt category creation by moderator
        $resCat = $this->actingAs($this->moderator)->post('/admin/taxonomy/categories', [
            'code' => 'MOD_DENIED',
            'name_en' => 'Denied Category',
        ]);
        $resCat->assertStatus(403);

        // Platform admin can manage taxonomy
        $uniqueCode = 'NEW_'.strtoupper(Str::random(4));
        $resPlatformAdmin = $this->actingAs($this->platformAdmin)->postJson('/admin/taxonomy/categories', [
            'code' => $uniqueCode,
            'name_en' => 'Authorized Category',
            'sort_order' => 50,
            'is_active' => true,
        ]);
        $resPlatformAdmin->assertStatus(201);
    }

    // =========================================================================
    // 6. Legitimate Roles Retain Authorized Capabilities
    // =========================================================================

    public function test_legitimate_admin_roles_retain_moderation_and_administrative_access(): void
    {
        // 1. Super Admin, Platform Admin, Property Admin can access moderation
        $this->actingAs($this->superAdmin)->get('/admin/moderation')->assertStatus(200);
        $this->actingAs($this->platformAdmin)->get('/admin/moderation')->assertStatus(200);
        $this->actingAs($this->propertyAdmin)->get('/admin/moderation')->assertStatus(200);

        // 2. Admin dashboard access
        $this->actingAs($this->superAdmin)->get('/admin/dashboard')->assertStatus(200);
        $this->actingAs($this->platformAdmin)->get('/admin/dashboard')->assertStatus(200);
        $this->actingAs($this->propertyAdmin)->get('/admin/dashboard')->assertStatus(200);
        $this->actingAs($this->moderator)->get('/admin/dashboard')->assertStatus(200);
        $this->actingAs($this->verificationOfficer)->get('/admin/dashboard')->assertStatus(200);
    }

    public function test_customer_support_and_platform_admin_can_transition_inquiries(): void
    {
        $action = app(TransitionInquiryStatusAction::class);

        $inquiry = Inquiry::query()->create([
            'uuid' => (string) Str::uuid(),
            'inquiry_code' => 'INQ-'.Str::upper(Str::random(8)),
            'listing_id' => $this->pendingListing->id,
            'property_id' => $this->property->id,
            'seller_id' => $this->seller->id,
            'buyer_id' => $this->buyer->id,
            'status' => InquiryStatus::New->value,
            'initial_message' => 'Schedule tour',
        ]);

        // Customer support transitions
        $resSupport = $action->execute($inquiry, InquiryStatus::Contacted, $this->customerSupport);
        $this->assertSame(InquiryStatus::Contacted, $resSupport->status);

        // Platform admin transitions
        $resAdmin = $action->execute($inquiry, InquiryStatus::Viewing, $this->platformAdmin);
        $this->assertSame(InquiryStatus::Viewing, $resAdmin->status);
    }

    public function test_verification_officer_can_review_verification_requests(): void
    {
        $action = app(ReviewVerificationRequestAction::class);

        $verification = Verification::query()->create([
            'uuid' => (string) Str::uuid(),
            'verifiable_type' => User::class,
            'verifiable_id' => $this->seller->id,
            'requested_by_user_id' => $this->seller->id,
            'requested_level' => 2,
            'status' => 'pending',
        ]);

        // Verification officer reviews
        $action->execute(
            officer: $this->verificationOfficer,
            verificationId: $verification->id,
            decision: 'under_review'
        );

        $this->assertSame('under_review', $verification->fresh()->status);
    }
}
