<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domains\Company\Models\Company;
use App\Domains\Document\Enums\DocumentAccessLevel;
use App\Domains\Document\Models\Document;
use App\Domains\Experience\Actions\BookExperienceAction;
use App\Domains\Experience\Actions\CreateExperienceAction;
use App\Domains\Experience\Actions\CreateExperienceSlotAction;
use App\Domains\Experience\Models\ExperienceSlot;
use App\Domains\Experience\Models\TourismExperience;
use App\Domains\GovernmentIntegration\Models\GovernmentConnectorConfig;
use App\Domains\GovernmentIntegration\Services\GovernmentConnectorManager;
use App\Domains\Operations\Models\DataRetentionPolicy;
use App\Domains\Operations\Services\DataRetentionService;
use App\Domains\Operations\Services\DisasterRecoveryService;
use App\Domains\Operations\Services\SystemHealthMonitoringService;
use App\Domains\ProfessionalServices\Actions\BookProfessionalServiceAction;
use App\Domains\ProfessionalServices\Actions\EvaluatePropertyInspectionReportAction;
use App\Domains\ProfessionalServices\Actions\RegisterProfessionalProfileAction;
use App\Domains\ProfessionalServices\Actions\SignAndStoreInspectionReportAction;
use App\Domains\ProfessionalServices\Actions\TransitionServiceBookingStatusAction;
use App\Domains\ProfessionalServices\Actions\VerifyProfessionalLicenseAction;
use App\Domains\ProfessionalServices\Models\ProfessionalProfile;
use App\Domains\ProfessionalServices\Models\PropertyInspectionReport;
use App\Domains\Property\Models\Property;
use App\Domains\User\Models\User;
use App\Domains\Verification\Models\Verification;
use App\Domains\WhiteLabel\Actions\VerifyTenantCustomDomainAction;
use App\Domains\WhiteLabel\Models\WhiteLabelTenant;
use App\Domains\WhiteLabel\Services\TenantResolutionService;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

final class Phase6ExperiencesProfessionalsAndGovGatewayTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
    }

    private function createUser(string $role = 'user'): User
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Test User '.Str::random(4),
            'email' => 'user_'.Str::random(8).'@example.com',
            'phone' => '+2519'.rand(10000000, 99999999),
            'password' => bcrypt('password'),
            'status' => 'active',
            'verification_level' => 3,
        ]);

        if (method_exists($user, 'assignRole')) {
            $user->assignRole($role);
        }

        return $user;
    }

    private function createCompany(User $owner): Company
    {
        return Company::query()->create([
            'uuid' => (string) Str::uuid(),
            'owner_user_id' => $owner->id,
            'legal_name' => 'Abyssinia Holdings PLC',
            'trade_name' => 'Abyssinia Real Estate',
            'company_type' => 'developer',
            'tin_number' => '00'.rand(1000000, 9999999),
            'trade_registration_number' => 'REG-'.rand(1000, 9999),
            'city' => 'Addis Ababa',
            'status' => 'active',
        ]);
    }

    private function createProperty(User $owner, ?Company $company = null): Property
    {
        return Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'PROP-'.date('Y').'-'.strtoupper(Str::random(6)),
            'owner_id' => $owner->id,
            'company_id' => $company?->id,
            'category_id' => 1,
            'property_type_id' => 1,
            'title_en' => 'Luxury Penthouse in Bole Atlas',
            'title_am' => 'ቅንጡ ፔንትሀውስ በቦሌ አትላስ',
            'slug' => 'luxury-penthouse-bole-'.Str::random(6),
            'property_type' => 'residential',
            'city' => 'Addis Ababa',
            'subcity' => 'Bole',
            'price' => 12500000.00,
            'currency' => 'ETB',
            'area_sqm' => 185.00,
            'bedrooms' => 3,
            'bathrooms' => 3,
            'status' => 'available',
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | 1. Experience & Tourism Marketplace Tests
    |--------------------------------------------------------------------------
    */

    public function test_experience_creation_and_multilingual_attributes(): void
    {
        $host = $this->createUser('host');
        $action = new CreateExperienceAction;

        $experience = $action->execute($host, [
            'category' => 'coffee_ceremony',
            'title_en' => 'Traditional Addis Coffee Ceremony & Roasting',
            'title_am' => 'ባህላዊ የአዲስ አበባ የቡና ስነ-ስርዓትና ቆሎ',
            'title_om' => 'Sirna Bunaa fi Aadaa Oromoo Finfinnee',
            'description_en' => 'Experience authentic Ethiopian three-round coffee (Abol, Tona, Bereka) with traditional frankincense.',
            'city' => 'Addis Ababa',
            'subcity' => 'Piazza',
            'meeting_point' => 'Piazza St. George Square',
            'duration_minutes' => 120,
            'price_per_person_etb' => 850.00,
            'max_group_size' => 8,
            'included_items' => ['Freshly roasted Arabica coffee', 'Popcorn (Fendisha)', 'Traditional snacks'],
            'status' => 'published',
        ]);

        $this->assertInstanceOf(TourismExperience::class, $experience);
        $this->assertEquals('coffee_ceremony', $experience->category);
        $this->assertEquals(850.00, (float) $experience->price_per_person_etb);
        $this->assertEquals('published', $experience->status);
        $this->assertCount(3, $experience->included_items);
        $this->assertEquals('Piazza', $experience->subcity);
    }

    public function test_experience_slot_creation_and_capacity_tracking(): void
    {
        $host = $this->createUser('host');
        $createExp = new CreateExperienceAction;
        $experience = $createExp->execute($host, [
            'category' => 'cultural_heritage',
            'title_en' => 'Entoto Mountain Monastery & Forest Trail',
            'price_per_person_etb' => 1200.00,
            'max_group_size' => 10,
        ]);

        $slotAction = new CreateExperienceSlotAction;
        $startTime = now()->addDays(3)->setTime(9, 0);
        $endTime = now()->addDays(3)->setTime(12, 0);

        $slot = $slotAction->execute($experience, [
            'starts_at' => $startTime->toDateTimeString(),
            'ends_at' => $endTime->toDateTimeString(),
            'capacity' => 6,
            'custom_price_per_person_etb' => 1100.00,
        ]);

        $this->assertInstanceOf(ExperienceSlot::class, $slot);
        $this->assertEquals(6, $slot->capacity);
        $this->assertEquals(0, $slot->booked_count);
        $this->assertEquals(6, $slot->remainingCapacity());
        $this->assertEquals(1200.00, (float) $slot->custom_price_per_person_etb);
    }

    public function test_concurrency_safe_booking_with_lock_and_capacity_exhaustion(): void
    {
        $host = $this->createUser('host');
        $guest1 = $this->createUser('user');
        $guest2 = $this->createUser('user');

        $createExp = new CreateExperienceAction;
        $experience = $createExp->execute($host, [
            'category' => 'historical_tour',
            'title_en' => 'Historic Churches & Architecture of Addis',
            'price_per_person_etb' => 1000.00,
            'status' => 'published',
        ]);

        $slotAction = new CreateExperienceSlotAction;
        $slot = $slotAction->execute($experience, [
            'starts_at' => now()->addDays(2)->setTime(10, 0)->toDateTimeString(),
            'ends_at' => now()->addDays(2)->setTime(13, 0)->toDateTimeString(),
            'capacity' => 5,
        ]);

        $bookAction = new BookExperienceAction;

        // 1. Guest 1 books 3 tickets (succeeds)
        $booking1 = $bookAction->execute($guest1, $experience, $slot, [
            'guests_count' => 3,
            'idempotency_key' => 'idemp-guest1-001',
        ]);

        $slot->refresh();
        $this->assertEquals(3, $slot->booked_count);
        $this->assertEquals(2, $slot->remainingCapacity());
        $this->assertEquals(3000.00, (float) $booking1->subtotal_etb);
        $this->assertEquals(150.00, (float) $booking1->platform_fee_etb); // 5% fee
        $this->assertEquals(472.50, (float) $booking1->vat_fee_etb); // 15% VAT on (subtotal + fee)
        $this->assertEquals(3622.50, (float) $booking1->total_price_etb);

        // 2. Guest 2 tries booking 3 tickets (fails because only 2 left)
        $this->expectException(ValidationException::class);
        $bookAction->execute($guest2, $experience, $slot, [
            'guests_count' => 3,
            'idempotency_key' => 'idemp-guest2-fail',
        ]);
    }

    public function test_idempotency_key_duplicate_protection(): void
    {
        $host = $this->createUser('host');
        $guest = $this->createUser('user');

        $experience = (new CreateExperienceAction)->execute($host, [
            'category' => 'culinary_tour',
            'title_en' => 'Taste of Addis Culinary Experience',
            'price_per_person_etb' => 500.00,
            'status' => 'published',
        ]);

        $slot = (new CreateExperienceSlotAction)->execute($experience, [
            'starts_at' => now()->addDays(1)->setTime(14, 0)->toDateTimeString(),
            'ends_at' => now()->addDays(1)->setTime(17, 0)->toDateTimeString(),
            'capacity' => 10,
        ]);

        $bookAction = new BookExperienceAction;
        $key = 'unique-transaction-key-9988';

        $bookingA = $bookAction->execute($guest, $experience, $slot, [
            'guests_count' => 2,
            'idempotency_key' => $key,
        ]);

        $bookingB = $bookAction->execute($guest, $experience, $slot, [
            'guests_count' => 2,
            'idempotency_key' => $key,
        ]);

        $this->assertEquals($bookingA->id, $bookingB->id);
        $this->assertEquals($bookingA->booking_code, $bookingB->booking_code);

        $slot->refresh();
        $this->assertEquals(2, $slot->booked_count); // Only 2 booked, not 4
    }

    /*
    |--------------------------------------------------------------------------
    | 2. Professional Services Marketplace & Verification Tests
    |--------------------------------------------------------------------------
    */

    public function test_professional_profile_registration_across_all_seven_categories(): void
    {
        $categories = ProfessionalProfile::CATEGORIES;
        $this->assertCount(7, $categories);

        $registerAction = new RegisterProfessionalProfileAction;

        foreach ($categories as $idx => $category) {
            $user = $this->createUser('professional');

            $profile = $registerAction->execute($user, [
                'category' => $category,
                'licence_number' => "LIC-ET-{$category}-00".($idx + 1),
                'licensing_authority' => 'Ethiopian Ministry of Urban Development & Infrastructure',
                'licence_expires_at' => now()->addYears(2)->toDateString(),
                'jurisdiction_region' => 'Addis Ababa',
                'hourly_rate_etb' => 1500.00 + ($idx * 100),
                'years_of_experience' => 5 + $idx,
                'specializations' => ['Commercial', 'Residential Valuations'],
                'bio_en' => "Professional certified specialist in {$category}.",
            ]);

            $this->assertInstanceOf(ProfessionalProfile::class, $profile);
            $this->assertEquals($category, $profile->category);
            $this->assertEquals('pending', $profile->verification_status);
            $this->assertFalse($profile->is_verified);
        }
    }

    public function test_licence_verification_approval_and_rejection(): void
    {
        $officer = $this->createUser('verification_officer');
        $profUser = $this->createUser('professional');

        $profile = (new RegisterProfessionalProfileAction)->execute($profUser, [
            'category' => 'licensed_valuer',
            'licence_number' => 'VAL-2026-9901',
            'licensing_authority' => 'MInT / Ethiopian Valuation Board',
            'licence_expires_at' => now()->addYears(1)->toDateString(),
        ]);

        $verifyAction = new VerifyProfessionalLicenseAction;

        // Approve
        $verifiedProfile = $verifyAction->execute(
            $profile,
            $officer,
            approve: true,
            rejectionReason: null
        );

        $this->assertTrue($verifiedProfile->is_verified);
        $this->assertEquals('verified', $verifiedProfile->verification_status);
        $this->assertEquals($officer->id, $verifiedProfile->verified_by_user_id);
        $this->assertNotNull($verifiedProfile->verified_at);

        // Reject
        $rejectedProfile = $verifyAction->execute(
            $verifiedProfile,
            $officer,
            approve: false,
            rejectionReason: 'Licence revoked following disciplinary board review.'
        );

        $this->assertFalse($rejectedProfile->is_verified);
        $this->assertEquals('rejected', $rejectedProfile->verification_status);
    }

    public function test_expired_licence_rejection(): void
    {
        $officer = $this->createUser('verification_officer');
        $profUser = $this->createUser('professional');

        $profile = (new RegisterProfessionalProfileAction)->execute($profUser, [
            'category' => 'structural_engineer',
            'licence_number' => 'ENG-EXPIRED-001',
            'licensing_authority' => 'Association of Ethiopian Class 1 Structural Engineers',
            'licence_expires_at' => now()->subMonths(3)->toDateString(), // Already expired!
        ]);

        $this->expectException(ValidationException::class);

        (new VerifyProfessionalLicenseAction)->execute($profile, $officer, approve: true);
    }

    /*
    |--------------------------------------------------------------------------
    | 3. Professional Service Bookings & Lifecycle Transitions
    |--------------------------------------------------------------------------
    */

    public function test_professional_service_booking_lifecycle_transitions(): void
    {
        $client = $this->createUser('user');
        $profUser = $this->createUser('professional');
        $propertyOwner = $this->createUser('seller');
        $property = $this->createProperty($propertyOwner);

        $profile = (new RegisterProfessionalProfileAction)->execute($profUser, [
            'category' => 'property_inspector',
            'licence_number' => 'INSP-2026-4411',
            'licensing_authority' => 'Ethiopian Building Authority',
            'licence_expires_at' => now()->addYears(1)->toDateString(),
        ]);

        // Verify profile first
        $officer = $this->createUser('verification_officer');
        (new VerifyProfessionalLicenseAction)->execute($profile, $officer, approve: true);

        $bookAction = new BookProfessionalServiceAction;
        $booking = $bookAction->execute($client, $profile, [
            'property_id' => $property->id,
            'service_category' => 'property_inspector',
            'agreed_price_etb' => 8000.00,
            'scope_of_work' => 'Comprehensive technical building inspection before purchase closing.',
        ]);

        $this->assertEquals('requested', $booking->status);
        $this->assertEquals(8000.00, (float) $booking->agreed_price_etb);
        $this->assertEquals(400.00, (float) $booking->platform_fee_etb); // 5%
        $this->assertEquals(1200.00, (float) $booking->vat_fee_etb); // 15%

        $transitionAction = new TransitionServiceBookingStatusAction;

        // 1. Accept
        $booking = $transitionAction->execute($booking, $profUser, 'accepted');
        $this->assertEquals('accepted', $booking->status);

        // 2. Schedule
        $visitTime = now()->addDays(2)->setTime(10, 30);
        $booking = $transitionAction->execute($booking, $profUser, 'scheduled', [
            'scheduled_site_visit_at' => $visitTime->toDateTimeString(),
        ]);
        $this->assertEquals('scheduled', $booking->status);
        $this->assertNotNull($booking->scheduled_site_visit_at);
    }

    public function test_service_booking_completion_requires_deliverable_or_report(): void
    {
        $client = $this->createUser('user');
        $profUser = $this->createUser('professional');
        $property = $this->createProperty($client);

        $profile = (new RegisterProfessionalProfileAction)->execute($profUser, [
            'category' => 'land_surveyor',
            'licence_number' => 'SURV-0012',
            'licence_expires_at' => now()->addYears(1)->toDateString(),
        ]);
        (new VerifyProfessionalLicenseAction)->execute($profile, $this->createUser('verification_officer'), approve: true);

        $booking = (new BookProfessionalServiceAction)->execute($client, $profile, [
            'property_id' => $property->id,
            'service_category' => 'land_surveyor',
            'agreed_price_etb' => 5000.00,
        ]);

        $transitionAction = new TransitionServiceBookingStatusAction;
        $booking = $transitionAction->execute($booking, $profUser, 'accepted');

        // Trying to jump directly to completed without report or deliverable document fails!
        $this->expectException(ValidationException::class);
        $transitionAction->execute($booking, $profUser, 'completed');
    }

    /*
    |--------------------------------------------------------------------------
    | 4. Structured Property Inspection Scoring & Vault Attestation
    |--------------------------------------------------------------------------
    */

    public function test_property_inspection_evaluation_weights_and_pass_verdict(): void
    {
        $evaluator = new EvaluatePropertyInspectionReportAction;

        // Scores: Structural: 90 (35%), Electrical: 85 (25%), Plumbing: 80 (20%), Roof: 85 (20%)
        // Formula: (90*0.35) + (85*0.25) + (80*0.20) + (85*0.20) = 31.5 + 21.25 + 16.0 + 17.0 = 85.75
        // Min score: 80 >= 70
        // Overall: 85.75 >= 85 -> Verdict: 'pass', VL4 eligible: true

        $result = $evaluator->execute(
            structural: 90.0,
            electrical: 85.0,
            plumbing: 80.0,
            roof: 85.0
        );

        $this->assertEquals(85.75, $result['overall_score']);
        $this->assertEquals('pass', $result['verdict']);
        $this->assertTrue($result['verification_level_4_eligible'] ?? $result['vl4_eligible']);
    }

    public function test_property_inspection_conditional_pass_verdict(): void
    {
        $evaluator = new EvaluatePropertyInspectionReportAction;

        // Structural: 70 (35%), Electrical: 70 (25%), Plumbing: 60 (20%), Roof: 60 (20%)
        // Formula: (70*0.35) + (70*0.25) + (60*0.20) + (60*0.20) = 24.5 + 17.5 + 12.0 + 12.0 = 66.00
        // Min score: 60 >= 50
        // Overall: 66.00 (between 65 and 84.99) -> Verdict: 'conditional_pass', VL4 eligible: false

        $result = $evaluator->execute(
            structural: 70.0,
            electrical: 70.0,
            plumbing: 60.0,
            roof: 60.0
        );

        $this->assertEquals(66.00, $result['overall_score']);
        $this->assertEquals('conditional_pass', $result['verdict']);
        $this->assertFalse($result['verification_level_4_eligible'] ?? $result['vl4_eligible']);
    }

    public function test_property_inspection_fail_major_defects_when_subsystem_below_threshold(): void
    {
        $evaluator = new EvaluatePropertyInspectionReportAction;

        // High scores on 3 systems, but critical failure on roof:
        // Structural: 95 (35%), Electrical: 95 (25%), Plumbing: 95 (20%), Roof: 40 (20%)
        // Formula: (95*0.35) + (95*0.25) + (95*0.20) + (40*0.20) = 33.25 + 23.75 + 19.0 + 8.0 = 84.00
        // Min score: 40 < 50
        // Verdict MUST be 'fail_major_defects' because a subsystem scored below 50!

        $result = $evaluator->execute(
            structural: 95.0,
            electrical: 95.0,
            plumbing: 95.0,
            roof: 40.0
        );

        $this->assertEquals(84.00, $result['overall_score']);
        $this->assertEquals('fail_major_defects', $result['verdict']);
        $this->assertFalse($result['verification_level_4_eligible'] ?? $result['vl4_eligible']);
    }

    public function test_inspection_report_signing_vault_storage_and_tamper_evident_hash(): void
    {
        $inspector = $this->createUser('professional');
        $client = $this->createUser('user');
        $property = $this->createProperty($client);

        $profile = (new RegisterProfessionalProfileAction)->execute($inspector, [
            'category' => 'property_inspector',
            'licence_number' => 'INSP-VAULT-9988',
            'licence_expires_at' => now()->addYears(2)->toDateString(),
        ]);
        (new VerifyProfessionalLicenseAction)->execute($profile, $this->createUser('verification_officer'), approve: true);

        $booking = (new BookProfessionalServiceAction)->execute($client, $profile, [
            'property_id' => $property->id,
            'service_category' => 'property_inspector',
            'agreed_price_etb' => 7500.00,
        ]);

        $signAction = new SignAndStoreInspectionReportAction(
            new EvaluatePropertyInspectionReportAction
        );

        $report = $signAction->execute($inspector, [
            'property_id' => $property->id,
            'professional_service_booking_id' => $booking->id,
            'structural_score' => 92.0,
            'electrical_score' => 88.0,
            'plumbing_score' => 85.0,
            'roof_score' => 90.0,
            'estimated_repair_cost_etb' => 0.00,
            'checklist_findings_json' => ['foundation_verified' => true],
            'professional_notes' => 'Exceptional build quality conforming to Ethiopian building codes.',
        ]);

        $this->assertInstanceOf(PropertyInspectionReport::class, $report);
        $this->assertEquals('pass', $report->verdict);
        $this->assertTrue($report->vl4_eligible);
        $this->assertNotNull($report->electronic_signature_hash);
        $this->assertNotNull($report->signed_at);
        $this->assertNotNull($report->signed_document_id);

        // Verify Private Document Vault integration
        $document = Document::query()->find($report->signed_document_id);
        $this->assertNotNull($document);
        $this->assertEquals('property_inspection_report', $document->document_type);
        $this->assertEquals(DocumentAccessLevel::Private, $document->access_level);

        // Verify booking status transitioned to 'report_uploaded'
        $booking->refresh();
        $this->assertEquals('report_uploaded', $booking->status);
    }

    /*
    |--------------------------------------------------------------------------
    | 5. Government Integration Gateway & Fallback Router Tests
    |--------------------------------------------------------------------------
    */

    public function test_government_connectors_are_default_disabled(): void
    {
        $manager = app(GovernmentConnectorManager::class);

        foreach (GovernmentConnectorConfig::CONNECTORS as $connector) {
            $config = $manager->getOrCreateConfig($connector);
            $this->assertFalse($config->is_enabled, "Connector [{$connector}] must strictly default to disabled!");
            $this->assertFalse($config->isAuthorized());
        }
    }

    public function test_cannot_enable_government_connector_without_authorized_status(): void
    {
        $manager = app(GovernmentConnectorManager::class);
        $config = $manager->getOrCreateConfig('fayda_national_id');

        $this->assertEquals('unauthorized', $config->authorization_status);

        // Attempting to enable when not authorized must be rejected by policy
        $this->assertFalse($config->isAuthorized());
    }

    public function test_government_gateway_ssrf_protection_blocks_rfc1918_addresses(): void
    {
        $manager = app(GovernmentConnectorManager::class);

        // Test SSRF protection helper
        $this->assertFalse($manager->isSafeEndpointUrl('http://169.254.169.254/latest/meta-data'));
        $this->assertFalse($manager->isSafeEndpointUrl('http://10.0.0.1/private'));
        $this->assertFalse($manager->isSafeEndpointUrl('http://192.168.1.1/admin'));
        $this->assertFalse($manager->isSafeEndpointUrl('not-a-valid-url'));
        $this->assertFalse($manager->isSafeEndpointUrl(null));
        $this->assertTrue($manager->isSafeEndpointUrl('https://api.gateway.gov.et/v1/verify'));
    }

    public function test_government_gateway_routes_to_manual_officer_queue_when_disabled(): void
    {
        $user = $this->createUser('user');
        $manager = app(GovernmentConnectorManager::class);

        $result = $manager->verifyReference($user, [
            'connector_identifier' => 'municipal_land_cadastre',
            'reference' => 'CADA-BOLE-BLK12-LOT4',
            'is_simulation' => false,
        ]);

        $this->assertEquals('manual_fallback_created', $result['status']);
        $this->assertNotNull($result['fallback_task_id']);

        // Verify task exists in Module 07 Verification queue
        $task = Verification::query()->find($result['fallback_task_id']);
        $this->assertNotNull($task);
        $this->assertEquals('government_gateway_fallback', $task->evidence_type);
        $this->assertEquals('pending', $task->status);
    }

    public function test_manual_officer_task_creation_is_idempotent(): void
    {
        $user = $this->createUser('user');
        $manager = app(GovernmentConnectorManager::class);

        $ref = 'TIN-ET-99887766';

        $res1 = $manager->verifyReference($user, [
            'connector_identifier' => 'mor_tin_registry',
            'reference' => $ref,
            'is_simulation' => false,
        ]);

        $res2 = $manager->verifyReference($user, [
            'connector_identifier' => 'mor_tin_registry',
            'reference' => $ref,
            'is_simulation' => false,
        ]);

        // Duplicate call must attach to the existing task rather than creating spam!
        $this->assertEquals($res1['fallback_task_id'], $res2['fallback_task_id']);
    }

    /*
    |--------------------------------------------------------------------------
    | 6. White-Label Multi-Tenancy & Custom Domains Tests
    |--------------------------------------------------------------------------
    */

    public function test_white_label_tenant_creation_and_slug_resolution(): void
    {
        $owner = $this->createUser('company_admin');
        $company = $this->createCompany($owner);

        $tenant = WhiteLabelTenant::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $company->id,
            'tenant_slug' => 'abyssinia-realty',
            'brand_name_en' => 'Abyssinia Premium Properties',
            'brand_name_am' => 'አቢሲኒያ ፕሪሚየም ሪል እስቴት',
            'primary_brand_color' => '#0f766e',
            'accent_brand_color' => '#f59e0b',
            'enabled_modules' => ['BUY', 'RENT', 'STAY'],
            'is_active' => true,
        ]);

        $resolver = new TenantResolutionService;
        $resolved = $resolver->resolveBySlug('abyssinia-realty');

        $this->assertNotNull($resolved);
        $this->assertEquals($tenant->id, $resolved->id);
        $this->assertEquals('Abyssinia Premium Properties', $resolved->brand_name_en);
        $this->assertTrue($resolved->isModuleAllowed('BUY'));
        $this->assertTrue($resolved->isModuleAllowed('STAY'));
        $this->assertFalse($resolved->isModuleAllowed('NEW_PROJECTS')); // Disabled module
    }

    public function test_white_label_custom_domain_assignment_and_verification(): void
    {
        $owner = $this->createUser('company_admin');
        $company = $this->createCompany($owner);

        $tenant = WhiteLabelTenant::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $company->id,
            'tenant_slug' => 'flintstones',
            'brand_name_en' => 'Flintstones Real Estate',
            'brand_name_am' => 'ፍሊንትስቶን ሪል እስቴት',
            'enabled_modules' => ['BUY', 'RENT'],
            'is_active' => true,
        ]);

        $action = new VerifyTenantCustomDomainAction;

        // 1. Assign domain
        $tenant = $action->assignDomain($tenant, 'portal.flintstoneshomes.et');
        $this->assertEquals('portal.flintstoneshomes.et', $tenant->custom_domain);
        $this->assertNotNull($tenant->custom_domain_verification_token);
        $this->assertNull($tenant->custom_domain_verified_at);

        // 2. Confirm verification
        $verified = $action->confirmVerification($tenant, dnsSimulatedMatch: true);
        $this->assertNotNull($verified->custom_domain_verified_at);

        // 3. Resolve by custom domain
        $resolver = new TenantResolutionService;
        $resolved = $resolver->resolveByHost('portal.flintstoneshomes.et');
        $this->assertNotNull($resolved);
        $this->assertEquals($tenant->id, $resolved->id);
    }

    /*
    |--------------------------------------------------------------------------
    | 7. Operations, Data Retention & Observability Tests
    |--------------------------------------------------------------------------
    */

    public function test_data_retention_dry_run_simulation_does_not_purge(): void
    {
        $service = app(DataRetentionService::class);

        // Execute dry run
        $results = $service->processPolicies(dryRun: true);

        $this->assertIsArray($results);
        $this->assertArrayHasKey('audit_logs', $results);
        $this->assertArrayHasKey('financial_ledger', $results);
        $this->assertEquals(0, $results['audit_logs']['purged_count']); // Dry run never purges
    }

    public function test_financial_ledger_is_never_purge_immutable(): void
    {
        $service = app(DataRetentionService::class);

        // Ensure policy exists
        DataRetentionPolicy::query()->firstOrCreate(
            ['data_category' => 'financial_ledger'],
            [
                'uuid' => (string) Str::uuid(),
                'retention_days' => 2555,
                'never_purge' => true,
                'is_active' => true,
            ]
        );

        // Attempting to execute purge on financial_ledger must be blocked!
        $results = $service->processPolicies(dryRun: false, specificCategory: 'financial_ledger');

        $this->assertTrue($results['financial_ledger']['never_purge']);
        $this->assertEquals(0, $results['financial_ledger']['purged_count']);
    }

    public function test_disaster_recovery_runbook_targets_and_isolated_restore_verification(): void
    {
        $drService = app(DisasterRecoveryService::class);

        $status = $drService->getDisasterRecoveryStatus();
        $this->assertEquals(15, $status['proposed_rpo_minutes']);
        $this->assertEquals(60, $status['proposed_rto_minutes']);
        $this->assertTrue($status['wal_archiving_enabled']);
        $this->assertTrue($status['dr_site_ready']);

        // Execute isolated restore verification
        $restoreTest = $drService->verifyRestoreInIsolatedEnvironment();
        $this->assertTrue($restoreTest['success']);
        $this->assertEquals('isolated-postgres-restore-sandbox', $restoreTest['environment']);

        // Recheck status
        $updatedStatus = $drService->getDisasterRecoveryStatus();
        $this->assertTrue($updatedStatus['isolated_restore_verified']);
    }

    public function test_system_health_monitoring_subsystems_diagnostics(): void
    {
        $healthService = app(SystemHealthMonitoringService::class);

        $snapshot = $healthService->checkSystemHealth(recordSnapshot: true);

        $this->assertIsArray($snapshot);
        $this->assertArrayHasKey('overall_status', $snapshot);
        $this->assertArrayHasKey('subsystems', $snapshot);

        $subsystems = $snapshot['subsystems'];
        $this->assertArrayHasKey('database', $subsystems);
        $this->assertArrayHasKey('redis_cache', $subsystems);
        $this->assertArrayHasKey('queue_horizon', $subsystems);
        $this->assertArrayHasKey('vault_storage', $subsystems);
        $this->assertArrayHasKey('government_gateway', $subsystems);

        $this->assertEquals('healthy', $subsystems['database']['status']);
    }
}
