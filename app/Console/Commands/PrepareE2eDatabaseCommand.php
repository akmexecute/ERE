<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Http\Controllers\ProjectController;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\EthiopianTaxRulesSeeder;
use Database\Seeders\FullPlatformE2eActorsSeeder;
use Database\Seeders\MarketplacePublicDirectorySeeder;
use Database\Seeders\Phase2ShortStayDemoSeeder;
use Database\Seeders\Phase4RentalDemoSeeder;
use Database\Seeders\Phase5E2ESeeder;
use Database\Seeders\Phase5Milestone2LiveDemonstrationSeeder;
use Database\Seeders\Phase6Milestone2DemonstrationSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class PrepareE2eDatabaseCommand extends Command
{
    protected $signature = 'ere:prepare-e2e-db {--fresh : Safely recreate the isolated E2E database}';

    protected $description = 'Initializes and seeds the dedicated isolated Playwright E2E database (storage/framework/testing/ere-e2e.sqlite)';

    public function handle(): int
    {
        $targetPath = storage_path('framework/testing/ere-e2e.sqlite');
        $devDbPath = database_path('database.sqlite');

        // STRICT SAFETY CHECK 1: Ensure target is never the development database
        if (realpath($targetPath) !== false && realpath($targetPath) === realpath($devDbPath)) {
            $this->error('CRITICAL SAFETY VIOLATION: Target E2E database resolves to the development database!');
            throw new RuntimeException('Safety violation: Cannot run E2E preparation on development database.');
        }

        // STRICT SAFETY CHECK 2: Ensure directory exists
        $dir = dirname($targetPath);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        // Fresh reset if requested
        if ($this->option('fresh') && file_exists($targetPath)) {
            $this->info("Resetting isolated E2E database file: {$targetPath}");
            unlink($targetPath);
        }

        if (! file_exists($targetPath)) {
            touch($targetPath);
            $this->info("Created isolated E2E database file: {$targetPath}");
        }

        $realTargetPath = realpath($targetPath);
        $this->info("Verified isolated E2E database target: {$realTargetPath}");

        // Point sqlite connection to isolated E2E database
        Config::set('database.connections.sqlite.database', $targetPath);
        DB::purge('sqlite');
        DB::reconnect('sqlite');

        $activeDb = DB::connection('sqlite')->getDatabaseName();
        if ($activeDb !== $targetPath && realpath((string) $activeDb) !== $realTargetPath) {
            $this->error("Failed to bind sqlite connection to E2E database. Resolved to: {$activeDb}");

            return 1;
        }

        $this->info('Running migrations on isolated E2E database...');
        $this->call('migrate', [
            '--database' => 'sqlite',
            '--force' => true,
        ]);

        $this->info('Seeding canonical baseline fixtures into isolated E2E database...');
        $seeders = [
            DatabaseSeeder::class,
            MarketplacePublicDirectorySeeder::class,
            EthiopianTaxRulesSeeder::class,
            Phase2ShortStayDemoSeeder::class,
            Phase4RentalDemoSeeder::class,
            Phase5E2ESeeder::class,
            Phase5Milestone2LiveDemonstrationSeeder::class,
            Phase6Milestone2DemonstrationSeeder::class,
            FullPlatformE2eActorsSeeder::class,
        ];

        foreach ($seeders as $seeder) {
            $this->line("  -> Seeding {$seeder}...");
            $this->call('db:seed', [
                '--class' => $seeder,
                '--database' => 'sqlite',
                '--force' => true,
            ]);
        }

        // 1. Ensure User 1 has Super Admin and all core roles
        $user1 = DB::connection('sqlite')->table('users')->where('id', 1)->first();
        if ($user1) {
            $superAdminRoleId = DB::connection('sqlite')->table('roles')->where('slug', 'super_admin')->value('id') ?? 7;
            $platformAdminRoleId = DB::connection('sqlite')->table('roles')->where('slug', 'platform_admin')->value('id') ?? 8;
            foreach ([$superAdminRoleId, $platformAdminRoleId, 1, 2, 3, 5] as $roleId) {
                DB::connection('sqlite')->table('user_roles')->updateOrInsert(
                    ['user_id' => 1, 'role_id' => $roleId],
                    ['assigned_at' => now()]
                );
            }
        }

        // 2. Ensure Primary Test User (+251911234567) has Super Admin and core roles
        $buyerUser = DB::connection('sqlite')->table('users')->where('phone', '+251911234567')->first();
        if ($buyerUser) {
            $superAdminRoleId = DB::connection('sqlite')->table('roles')->where('slug', 'super_admin')->value('id') ?? 7;
            foreach ([$superAdminRoleId, 1, 2, 3, 5] as $roleId) {
                DB::connection('sqlite')->table('user_roles')->updateOrInsert(
                    ['user_id' => $buyerUser->id, 'role_id' => $roleId],
                    ['assigned_at' => now()]
                );
            }
        }

        $buyerUserId = $buyerUser ? $buyerUser->id : 1;

        // 3. Ensure Project bole-tower-residences exists and has Tower B & Unit B-102
        $project = DB::connection('sqlite')->table('development_projects')->where('slug', 'bole-tower-residences')->first();
        if (! $project) {
            $projectController = new ProjectController;
            $projectController->seedDemoProjectIfNeeded('bole-tower-residences');
            $project = DB::connection('sqlite')->table('development_projects')->where('slug', 'bole-tower-residences')->first();
        }

        $projectId = $project ? $project->id : 1;
        $companyId = $project ? $project->company_id : 1;

        $buildingB = DB::connection('sqlite')->table('project_buildings')
            ->where('project_id', $projectId)
            ->where('building_code', 'TOWER-B')
            ->first();

        if (! $buildingB) {
            $buildingBId = DB::connection('sqlite')->table('project_buildings')->insertGetId([
                'project_id' => $projectId,
                'building_code' => 'TOWER-B',
                'name_en' => 'Tower B (Horizon East)',
                'floors_count' => 8,
                'basement_floors_count' => 2,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $buildingBId = $buildingB->id;
        }

        $floor1B = DB::connection('sqlite')->table('building_floors')
            ->where('building_id', $buildingBId)
            ->where('floor_number', 1)
            ->first();

        if (! $floor1B) {
            $floor1BId = DB::connection('sqlite')->table('building_floors')->insertGetId([
                'building_id' => $buildingBId,
                'project_id' => $projectId,
                'floor_number' => 1,
                'floor_label' => 'Floor 1',
                'units_count' => 4,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $floor1BId = $floor1B->id;
        }

        DB::connection('sqlite')->table('project_units')->updateOrInsert(
            ['building_id' => $buildingBId, 'unit_number' => 'B-102'],
            [
                'uuid' => '11111111-2222-3333-4444-777777770006',
                'project_id' => $projectId,
                'floor_id' => $floor1BId,
                'floor_number' => 1,
                'unit_type' => '2br',
                'area_sqm' => 115.00,
                'bedrooms' => 2,
                'bathrooms' => 2,
                'price_etb' => 9200000.00,
                'price_per_sqm_etb' => 80000.00,
                'orientation' => 'south_west',
                'parking_allocation' => 1,
                'status' => 'available',
                'updated_at' => now(),
            ]
        );

        // 4. Ensure Reservation RES-2026-496311 exists
        DB::connection('sqlite')->table('unit_reservations')->updateOrInsert(
            ['reservation_code' => 'RES-2026-496311'],
            [
                'uuid' => '5c2d213d-adc2-4bc2-af38-a371eb870e35',
                'idempotency_key' => 'RES-1-1793281207469-hisvgw',
                'project_unit_id' => 1,
                'project_id' => $projectId,
                'buyer_user_id' => $buyerUserId,
                'agent_user_id' => null,
                'crm_lead_id' => null,
                'payment_plan_id' => 1,
                'agreed_price_etb' => 9750000,
                'deposit_amount_etb' => 975000,
                'deposit_percentage' => 10,
                'status' => 'converted',
                'hold_expires_at' => now()->addDays(30),
                'requested_at' => now(),
                'reserved_at' => now(),
                'converted_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );

        $reservationId = DB::connection('sqlite')->table('unit_reservations')->where('reservation_code', 'RES-2026-496311')->value('id') ?? 1;

        // 5. Ensure Developer Sales Contract CNT-2026-005940 exists with full Seller Identity Snapshot
        $sellerIdentitySnapshot = [
            'snapshot_version' => 'v1.0-backfilled',
            'captured_at' => now()->toIso8601String(),
            'seller_type' => 'developer_company',
            'developer_company_id' => $companyId,
            'company_legal_name' => 'Bole Horizon Developments PLC',
            'trade_name' => 'Horizon Towers',
            'tax_identification_number' => 'TIN-001829471',
            'business_license_number' => 'BL/AA/2023/1029',
            'verification_level' => 3,
            'verification_status' => 'approved',
            'verification_reference' => 'VER-COMP-1',
            'verification_method' => 'internal_manual_review',
            'is_official_fayda_api_verified' => false,
            'statutory_basis' => 'Proclamation No. 1357/2024 Developer Sales & Real Estate Mandate',
            'authorized_representative' => [
                'agent_user_id' => null,
                'name' => 'Authorized Company Representative',
                'masked_phone' => null,
                'masked_national_id' => 'FAN-****-8842',
                'authority_relationship' => 'mandated_agent',
            ],
            'property' => [
                'project_id' => $projectId,
                'project_name' => 'Bole Horizon Luxury Residences',
                'construction_permit_number' => 'AA/CON/BP-2025-001429',
                'project_unit_id' => 1,
                'unit_code' => 'A-101',
                'unit_type' => '1br',
                'floor_number' => 1,
            ],
            'buyer' => [
                'user_id' => $buyerUserId,
                'name' => 'Abebe Bikila',
                'masked_phone' => '+251911***67',
            ],
            'transaction' => [
                'contract_code' => 'CNT-2026-005940',
                'reservation_code' => 'RES-2026-496311',
                'contract_price_etb' => 9750000,
                'deposit_paid_etb' => 975000,
            ],
        ];

        DB::connection('sqlite')->table('developer_sales_contracts')->updateOrInsert(
            ['contract_code' => 'CNT-2026-005940'],
            [
                'uuid' => '9fd99d33-0bf2-4350-a1c9-898e3d23748e',
                'reservation_id' => $reservationId,
                'project_unit_id' => 1,
                'project_id' => $projectId,
                'buyer_user_id' => $buyerUserId,
                'developer_company_id' => $companyId,
                'agent_user_id' => null,
                'contract_price_etb' => 9750000,
                'deposit_paid_etb' => 975000,
                'balance_payable_etb' => 8775000,
                'payment_plan_snapshot_json' => json_encode([
                    'plan_id' => 1,
                    'name_en' => 'Standard Milestone Construction Plan (100%)',
                    'version' => 1,
                    'installments' => [
                        ['sequence_number' => 1, 'milestone_label_en' => 'Reservation Deposit', 'percentage' => 10, 'trigger_milestone_code' => null, 'due_days_after_trigger' => 0],
                        ['sequence_number' => 2, 'milestone_label_en' => 'Foundation Stage Completion', 'percentage' => 20, 'trigger_milestone_code' => 'foundation', 'due_days_after_trigger' => 15],
                        ['sequence_number' => 3, 'milestone_label_en' => 'Structure Top-Out', 'percentage' => 20, 'trigger_milestone_code' => 'structure', 'due_days_after_trigger' => 15],
                        ['sequence_number' => 4, 'milestone_label_en' => 'Roofing & Waterproofing', 'percentage' => 20, 'trigger_milestone_code' => 'roofing', 'due_days_after_trigger' => 15],
                        ['sequence_number' => 5, 'milestone_label_en' => 'Finishing & Glazing', 'percentage' => 20, 'trigger_milestone_code' => 'finishing', 'due_days_after_trigger' => 15],
                        ['sequence_number' => 6, 'milestone_label_en' => 'Key Handover & Title Deed', 'percentage' => 10, 'trigger_milestone_code' => 'handover', 'due_days_after_trigger' => 30],
                    ],
                ]),
                'status' => 'active',
                'disclosure_version' => 'v1.0-proc1357',
                'disclosure_accepted_by_buyer' => 1,
                'disclosure_accepted_at' => now(),
                'disclosure_client_ip' => '127.0.0.1',
                'signed_at' => now(),
                'created_at' => now(),
                'updated_at' => now(),
                'seller_identity_snapshot_json' => json_encode($sellerIdentitySnapshot),
            ]
        );

        // 6. Baseline fixture normalization
        DB::connection('sqlite')->table('project_units')
            ->whereIn('id', [1, 20])
            ->update(['status' => 'available']);

        DB::connection('sqlite')->table('project_units')
            ->where('id', 2)
            ->update(['status' => 'contracted']);

        DB::connection('sqlite')->table('host_payouts')
            ->where('payout_reference', 'PO-ERE-E2E-001')
            ->update(['status' => 'scheduled', 'held_by_user_id' => null]);

        $this->info("Isolated E2E database successfully primed and verified at: {$realTargetPath}");

        return 0;
    }
}
