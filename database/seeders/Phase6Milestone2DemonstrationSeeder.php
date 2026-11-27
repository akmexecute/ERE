<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Company\Models\Company;
use App\Domains\Document\Enums\DocumentAccessLevel;
use App\Domains\Document\Models\Document;
use App\Domains\Document\Models\DocumentVersion;
use App\Domains\Experience\Models\ExperienceBooking;
use App\Domains\Experience\Models\ExperienceSlot;
use App\Domains\Experience\Models\TourismExperience;
use App\Domains\GovernmentIntegration\Models\GovernmentConnectorConfig;
use App\Domains\Operations\Models\DataRetentionPolicy;
use App\Domains\ProfessionalServices\Models\ProfessionalProfile;
use App\Domains\ProfessionalServices\Models\ProfessionalServiceBooking;
use App\Domains\ProfessionalServices\Models\PropertyInspectionReport;
use App\Domains\Property\Models\Property;
use App\Domains\User\Models\User;
use App\Domains\WhiteLabel\Models\WhiteLabelTenant;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

final class Phase6Milestone2DemonstrationSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Ensure Super Admin and Demo Host & Client exist
        $admin = User::query()->firstOrCreate(
            ['phone' => '+251911234567'],
            [
                'uuid' => (string) Str::uuid(),
                'name' => 'ERE Sovereign Administrator',
                'email' => 'admin@ere.gov.et',
                'password' => bcrypt('password'),
                'status' => 'active',
                'verification_level' => 3,
            ]
        );
        if (method_exists($admin, 'assignRole')) {
            $admin->assignRole('super_admin');
        }

        $hostUser = User::query()->firstOrCreate(
            ['phone' => '+251922334455'],
            [
                'uuid' => (string) Str::uuid(),
                'name' => 'Almaz Gebre-Mariam (Host)',
                'email' => 'host.almaz@ethioproperty.et',
                'password' => bcrypt('password'),
                'status' => 'active',
                'verification_level' => 3,
            ]
        );
        if (method_exists($hostUser, 'assignRole')) {
            $hostUser->assignRole('host');
        }

        $inspectorUser = User::query()->firstOrCreate(
            ['phone' => '+251933445566'],
            [
                'uuid' => (string) Str::uuid(),
                'name' => 'Eng. Dawit Tesfaye (PE)',
                'email' => 'inspector.dawit@ethioproperty.et',
                'password' => bcrypt('password'),
                'status' => 'active',
                'verification_level' => 3,
            ]
        );
        if (method_exists($inspectorUser, 'assignRole')) {
            $inspectorUser->assignRole('professional');
        }

        $clientUser = User::query()->firstOrCreate(
            ['phone' => '+251944556677'],
            [
                'uuid' => (string) Str::uuid(),
                'name' => 'Solomon Berhanu',
                'email' => 'solomon.buyer@ethioproperty.et',
                'password' => bcrypt('password'),
                'status' => 'active',
                'verification_level' => 2,
            ]
        );

        // 2. Ensure Company and Sample Property
        $company = Company::query()->firstOrCreate(
            ['legal_name' => 'Sunshine Investment Group PLC'],
            [
                'uuid' => (string) Str::uuid(),
                'owner_user_id' => $admin->id,
                'trade_name' => 'Sunshine Real Estate',
                'company_type' => 'developer',
                'tin_number' => '0098765432',
                'trade_registration_number' => 'REG-AA-2024-9988',
                'license_number' => 'LIC-DEV-2024-0012',
                'verification_level' => 3,
                'status' => 'active',
            ]
        );

        $property = Property::query()->firstOrCreate(
            ['property_code' => 'PROP-2026-SUNSHINE-01'],
            [
                'uuid' => (string) Str::uuid(),
                'owner_id' => $admin->id,
                'company_id' => $company->id,
                'category_id' => 1,
                'property_type_id' => 1,
                'title_en' => 'Sunshine Meri Luke Executive Villa',
                'title_am' => 'ሰንሻይን መሪ ሉቃስ ኤክስኪዩቲቭ ቪላ',
                'description_en' => 'Executive residential villa in premier gated community.',
                'land_area_sqm' => 350.00,
                'building_area_sqm' => 280.00,
                'bedrooms' => 4,
                'bathrooms' => 4,
                'condition' => 'excellent',
                'construction_status' => 'completed',
                'status' => 'available',
            ]
        );

        // 3. Tourism Experiences
        $expCoffee = TourismExperience::query()->firstOrCreate(
            ['slug' => 'authentic-three-round-coffee-ceremony-piazza'],
            [
                'uuid' => (string) Str::uuid(),
                'experience_code' => 'EXP-2026-COFFEE01',
                'host_user_id' => $hostUser->id,
                'category' => 'coffee_ceremony',
                'title_en' => 'Authentic Three-Round Ethiopian Coffee Ceremony & Roasting',
                'title_am' => 'እውነተኛ የሦስት ዙር ባህላዊ የኢትዮጵያ የቡና ስነ-ስርዓትና ቆሎ',
                'title_om' => 'Sirna Bunaa fi Aadaa Oromoo Finfinnee',
                'description_en' => 'Join us in historic Piazza for the iconic Abol, Tona, and Bereka coffee ceremony roasted over hot charcoal with sweet frankincense and traditional snacks.',
                'description_am' => 'በፒያሳ ታሪካዊ ስፍራ የሦስት ዙር የአቦል፣ ቶና እና በረካ ቡና አፈላል ስነ-ስርዓትን ከዕጣንና ቆሎ ጋር አብረውን ይካፈሉ።',
                'description_om' => 'Finfinnee keessatti sirna bunaa aadaa Itoophiyaa sadarkaa sadii (Abol, Tona, Bereka) nu waliin hirmaadhaa.',
                'city' => 'Addis Ababa',
                'subcity' => 'Arada',
                'duration_hours' => 2.0,
                'max_participants_per_slot' => 8,
                'price_per_person_etb' => 850.00,
                'languages_offered' => ['en', 'am', 'om'],
                'included_items' => ['Fresh Arabica Coffee', 'Popcorn (Fendisha)', 'Traditional Kolo', 'Incense Demo'],
                'status' => 'published',
            ]
        );

        $expTrek = TourismExperience::query()->firstOrCreate(
            ['slug' => 'entoto-mountain-forest-monastery-trek'],
            [
                'uuid' => (string) Str::uuid(),
                'experience_code' => 'EXP-2026-TREK002',
                'host_user_id' => $hostUser->id,
                'category' => 'nature_trek',
                'title_en' => 'Entoto Mountain Forest & Ancient Monastery Guided Trek',
                'title_am' => 'የእንጦጦ ተራራ ጫካ እና ጥንታዊ ገዳም የተመራ የእግር ጉዞ',
                'title_om' => 'Daawwanna Gaara Intoxxoo fi Mana Lubummaa Durii',
                'description_en' => 'Hike through fragrant eucalyptus trails to panoramic vistas over Addis Ababa, visiting the historic Menelik Palace and Maryam Monastery.',
                'description_am' => 'በእንጦጦ ጫካ ውስጥ የእግር ጉዞ በማድረግ መላዋን አዲስ አበባ ከላይ በመመልከት ታሪካዊውን የዳግማዊ ምኒልክ ቤተ-መንግሥትና ማርያም ገዳምን ይጎብኙ።',
                'description_om' => 'Bosona Intoxxoo keessa deemuun daawwanna addaa magaalaa Finfinnee fi bakkeewwan seena qabeeyyii daawwadhaa.',
                'city' => 'Addis Ababa',
                'subcity' => 'Gullele',
                'duration_hours' => 3.5,
                'max_participants_per_slot' => 12,
                'price_per_person_etb' => 1250.00,
                'languages_offered' => ['en', 'am'],
                'included_items' => ['Park Entry', 'Local Trek Guide', 'Bottled Mineral Water', 'Trail Snacks'],
                'status' => 'published',
            ]
        );

        // Experience Slots
        $slot1 = ExperienceSlot::query()
            ->where('experience_id', $expCoffee->id)
            ->where('start_time', '10:00:00')
            ->first();

        if (! $slot1) {
            $slot1 = ExperienceSlot::query()->create([
                'uuid' => (string) Str::uuid(),
                'experience_id' => $expCoffee->id,
                'slot_date' => now()->addDays(2)->toDateString(),
                'start_time' => '10:00:00',
                'end_time' => '12:00:00',
                'max_capacity' => 8,
                'reserved_capacity' => 2,
                'slot_status' => 'available',
            ]);
        }

        $slot2 = ExperienceSlot::query()
            ->where('experience_id', $expTrek->id)
            ->where('start_time', '08:30:00')
            ->first();

        if (! $slot2) {
            $slot2 = ExperienceSlot::query()->create([
                'uuid' => (string) Str::uuid(),
                'experience_id' => $expTrek->id,
                'slot_date' => now()->addDays(3)->toDateString(),
                'start_time' => '08:30:00',
                'end_time' => '12:00:00',
                'max_capacity' => 12,
                'reserved_capacity' => 0,
                'slot_status' => 'available',
            ]);
        }

        // Sample Experience Booking
        ExperienceBooking::query()->firstOrCreate(
            ['booking_code' => 'EBK-2026-DEMO001'],
            [
                'uuid' => (string) Str::uuid(),
                'idempotency_key' => 'idemp-demo-booking-001',
                'experience_id' => $expCoffee->id,
                'slot_id' => $slot1->id,
                'guest_user_id' => $clientUser->id,
                'experience_date' => $slot1->slot_date,
                'time_slot' => '10:00 - 12:00',
                'participant_count' => 2,
                'unit_price_etb' => 850.00,
                'platform_fee_etb' => 85.00,
                'tax_amount_etb' => 267.75,
                'total_amount_etb' => 2052.75,
                'currency' => 'ETB',
                'status' => 'confirmed',
                'payment_status' => 'paid',
            ]
        );

        // 4. Professional Profiles (7 Categories)
        $profCategories = [
            'licensed_valuer' => ['Lic. Real Estate Valuer', 'Ministry of Urban Development', 1500.00],
            'real_estate_lawyer' => ['Advocate & Property Legal Specialist', 'Federal Courts Bar Association', 2500.00],
            'land_surveyor' => ['Licensed Cadastral Surveyor', 'Addis Land Bureau', 1800.00],
            'structural_engineer' => ['Class 1 Structural Engineer', 'Ethiopian Engineers Association', 3500.00],
            'property_inspector' => ['Certified Building Quality Inspector', 'Ethiopian Building Authority', 2200.00],
            'architect' => ['Lead Consulting Architect', 'Association of Ethiopian Architects', 3000.00],
            'photographer' => ['Architectural & Drone Photographer', 'National Creative Guild', 1200.00],
        ];

        $inspectorProfile = null;
        $counter = 10;

        foreach ($profCategories as $cat => [$title, $authority, $fee]) {
            $counter++;
            $user = $cat === 'property_inspector' ? $inspectorUser : User::query()->firstOrCreate(
                ['email' => "prof.{$cat}@ethioproperty.et"],
                [
                    'uuid' => (string) Str::uuid(),
                    'phone' => '+2519551000'.$counter,
                    'name' => "Specialist {$title}",
                    'password' => bcrypt('password'),
                    'status' => 'active',
                    'verification_level' => 3,
                ]
            );

            $profile = ProfessionalProfile::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'uuid' => (string) Str::uuid(),
                    'professional_code' => 'PRO-2026-'.strtoupper(substr($cat, 0, 4)).rand(100, 999),
                    'company_id' => $company->id,
                    'profession_type' => $cat,
                    'license_number' => 'LIC-ET-'.strtoupper(substr($cat, 0, 4)).'-2026',
                    'licensing_authority' => $authority,
                    'license_expiry_date' => now()->addYears(2)->toDateString(),
                    'primary_city' => 'Addis Ababa',
                    'bio_en' => "Certified and government-licensed professional specialist in {$cat} with over 8 years experience across Ethiopian urban markets.",
                    'starting_fee_etb' => $fee,
                    'estimated_turnaround_days' => 3,
                    'average_rating' => 4.95,
                    'completed_jobs_count' => 42,
                    'license_verification_status' => 'verified',
                    'verified_at' => now()->subMonths(2),
                    'verified_by_user_id' => $admin->id,
                    'profile_status' => 'active',
                ]
            );

            if ($cat === 'property_inspector') {
                $inspectorProfile = $profile;
            }
        }

        // 5. Professional Booking & Verified Inspection Certificate
        if ($inspectorProfile) {
            $servBooking = ProfessionalServiceBooking::query()->firstOrCreate(
                ['booking_code' => 'SBK-2026-INSP99'],
                [
                    'uuid' => (string) Str::uuid(),
                    'professional_profile_id' => $inspectorProfile->id,
                    'client_user_id' => $clientUser->id,
                    'property_id' => $property->id,
                    'service_scope' => 'property_inspector',
                    'requested_date' => now()->subDays(2)->toDateString(),
                    'scheduled_site_visit_at' => now()->subDays(1)->setTime(10, 0),
                    'agreed_fee_etb' => 7500.00,
                    'client_instructions' => 'Pre-purchase building inspection verifying structural and MEP conformity.',
                    'status' => 'report_uploaded',
                ]
            );

            // Document in Vault
            $reportCode = 'INSP-2026-PASS88';
            $vaultPath = "vault/inspections/{$reportCode}.json";
            $vaultContent = json_encode([
                'report_code' => $reportCode,
                'property' => $property->title_en,
                'inspector' => $inspectorUser->name,
                'scores' => ['structural' => 90.0, 'electrical' => 88.0, 'plumbing' => 85.0, 'roof' => 90.0, 'overall' => 88.75],
                'verdict' => 'pass',
                'vl4_eligible' => true,
            ], JSON_PRETTY_PRINT);
            Storage::disk('local')->put($vaultPath, $vaultContent);

            $signedDoc = Document::query()->firstOrCreate(
                ['title' => "Inspection Report {$reportCode}"],
                [
                    'uuid' => (string) Str::uuid(),
                    'documentable_type' => PropertyInspectionReport::class,
                    'documentable_id' => 1,
                    'uploaded_by' => $inspectorUser->id,
                    'document_type_code' => 'PROPERTY_INSPECTION_REPORT',
                    'access_level' => DocumentAccessLevel::Private,
                    'current_version_number' => 1,
                    'verification_status' => 'verified',
                ]
            );

            DocumentVersion::query()->firstOrCreate(
                ['document_id' => $signedDoc->id],
                [
                    'version_number' => 1,
                    'storage_disk' => 'local',
                    'storage_path' => $vaultPath,
                    'original_filename' => "{$reportCode}.json",
                    'mime_type' => 'application/json',
                    'file_size_bytes' => strlen($vaultContent),
                    'sha256_checksum' => hash('sha256', $vaultContent),
                    'uploaded_by' => $inspectorUser->id,
                ]
            );

            $inspReport = PropertyInspectionReport::query()->firstOrCreate(
                ['report_code' => $reportCode],
                [
                    'uuid' => (string) Str::uuid(),
                    'professional_service_booking_id' => $servBooking->id,
                    'property_id' => $property->id,
                    'inspector_user_id' => $inspectorUser->id,
                    'structural_score' => 90.0,
                    'electrical_score' => 88.0,
                    'plumbing_score' => 85.0,
                    'roof_score' => 90.0,
                    'overall_score' => 88.75,
                    'verdict' => 'pass',
                    'verification_level_4_eligible' => true,
                    'estimated_repair_cost_etb' => 0.00,
                    'checklist_findings_json' => ['foundation' => 'verified', 'electrical' => 'passed', 'pressure' => 'verified'],
                    'professional_notes' => 'Structural elements sound and fully compliant with building proclamations.',
                    'signed_document_id' => $signedDoc->id,
                    'signature_hash' => hash('sha256', "SIGN-{$reportCode}-{$inspectorUser->id}"),
                    'signed_at' => now()->subDay(),
                    'signed_by_user_id' => $inspectorUser->id,
                    'signer_license_snapshot' => 'LIC-ET-INSP-2026',
                    'status' => 'signed',
                    'inspection_timestamp' => now()->subDay(),
                ]
            );

            $servBooking->update(['deliverable_document_id' => $signedDoc->id]);
        }

        // 6. White-Label Tenants
        $flintstoneCompany = Company::query()->firstOrCreate(
            ['legal_name' => 'Flintstone Engineering PLC'],
            [
                'uuid' => (string) Str::uuid(),
                'owner_user_id' => $admin->id,
                'trade_name' => 'Flintstones Real Estate',
                'company_type' => 'developer',
                'tin_number' => '0098765433',
                'trade_registration_number' => 'REG-AA-2024-9989',
                'license_number' => 'LIC-DEV-2024-0013',
                'verification_level' => 3,
                'status' => 'active',
            ]
        );

        WhiteLabelTenant::query()->firstOrCreate(
            ['tenant_slug' => 'sunshine'],
            [
                'uuid' => (string) Str::uuid(),
                'company_id' => $company->id,
                'brand_name_en' => 'Sunshine Real Estate',
                'brand_name_am' => 'ሰንሻይን ሪል እስቴት',
                'primary_brand_color' => '#1e3a8a',
                'accent_brand_color' => '#d97706',
                'enabled_modules' => ['BUY', 'RENT', 'NEW_PROJECTS'],
                'is_active' => true,
            ]
        );

        WhiteLabelTenant::query()->firstOrCreate(
            ['tenant_slug' => 'flintstones'],
            [
                'uuid' => (string) Str::uuid(),
                'company_id' => $flintstoneCompany->id,
                'brand_name_en' => 'Flintstones Real Estate',
                'brand_name_am' => 'ፍሊንትስቶን ሪል እስቴት',
                'primary_brand_color' => '#047857',
                'accent_brand_color' => '#f59e0b',
                'custom_domain' => 'portal.flintstoneshomes.et',
                'custom_domain_verification_token' => 'ere-verify-flintstones-998877',
                'custom_domain_verified_at' => now()->subMonth(),
                'enabled_modules' => ['BUY', 'RENT', 'STAY', 'NEW_PROJECTS'],
                'is_active' => true,
            ]
        );

        // 7. Government Gateway Connectors (Strictly Default-Disabled)
        foreach (GovernmentConnectorConfig::CONNECTORS as $connector) {
            GovernmentConnectorConfig::query()->firstOrCreate(
                ['connector_identifier' => $connector],
                [
                    'uuid' => (string) Str::uuid(),
                    'agency_name_en' => ucwords(str_replace('_', ' ', $connector)),
                    'agency_name_am' => 'የመንግስት መዝገብ',
                    'authorization_status' => 'unauthorized',
                    'is_enabled' => false,
                    'timeout_seconds' => 10,
                    'fallback_mode' => 'manual_officer_queue',
                ]
            );
        }

        // 8. Data Retention Policies
        foreach (DataRetentionPolicy::CATEGORIES as $category) {
            DataRetentionPolicy::query()->firstOrCreate(
                ['data_category' => $category],
                [
                    'uuid' => (string) Str::uuid(),
                    'retention_days' => match ($category) {
                        'audit_logs' => 365,
                        'financial_ledger' => 2555,
                        'expired_otps' => 7,
                        'raw_webhook_payloads' => 90,
                        'verification_logs' => 180,
                        default => 365,
                    },
                    'is_cold_storage_archived' => in_array($category, ['audit_logs', 'raw_webhook_payloads', 'verification_logs'], true),
                    'never_purge' => $category === 'financial_ledger',
                    'is_active' => true,
                ]
            );
        }
    }
}
