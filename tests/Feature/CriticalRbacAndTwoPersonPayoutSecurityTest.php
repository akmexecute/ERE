<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Administration\Models\AuditLog;
use App\Domains\Cleaning\Enums\CleaningTaskStatus;
use App\Domains\Cleaning\Models\CleaningTask;
use App\Domains\CRM\Models\CrmLead;
use App\Domains\Financial\Actions\ApproveOrRejectPayoutAction;
use App\Domains\Financial\Actions\HoldOrReleasePayoutAction;
use App\Domains\Financial\Actions\InitiateHostPayoutAction;
use App\Domains\Financial\Actions\ProcessHostPayoutAction;
use App\Domains\Financial\Enums\LedgerAccountCode;
use App\Domains\Financial\Enums\PayoutSchedule;
use App\Domains\Financial\Enums\PayoutStatus;
use App\Domains\Financial\Models\HostPayout;
use App\Domains\Financial\Models\HostPayoutDestination;
use App\Domains\Financial\Models\JournalPostingGroup;
use App\Domains\Host\Models\Host;
use App\Domains\Listing\Models\Listing;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\Stay\Models\AccommodationUnit;
use App\Domains\Stay\Models\AccommodationUnitType;
use App\Domains\Stay\Models\StayListingProfile;
use App\Domains\User\Models\User;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CriticalRbacAndTwoPersonPayoutSecurityTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $platformAdmin;

    private User $financeOfficer1;

    private User $financeOfficer2;

    private User $financeManager1;

    private User $financeManager2;

    private User $buyerUser;

    private User $tenantUser;

    private User $agentUser1;

    private User $agentUser2;

    private User $hostUserA;

    private User $hostUserB;

    private Host $hostA;

    private Host $hostB;

    private HostPayoutDestination $destinationA;

    private HostPayoutDestination $destinationB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RbacRolePermissionSeeder::class,
            PropertyTaxonomySeeder::class,
            ChartOfAccountsSeeder::class,
        ]);

        $this->superAdmin = $this->createUser('Super Admin', 'super_admin@example.com', 'super_admin');
        $this->platformAdmin = $this->createUser('Platform Admin', 'platform_admin@example.com', 'platform_admin');
        $this->financeOfficer1 = $this->createUser('Finance Officer 1', 'officer1@example.com', 'finance_officer');
        $this->financeOfficer2 = $this->createUser('Finance Officer 2', 'officer2@example.com', 'finance_officer');
        $this->financeManager1 = $this->createUser('Finance Manager 1', 'manager1@example.com', 'finance_manager');
        $this->financeManager2 = $this->createUser('Finance Manager 2', 'manager2@example.com', 'finance_manager');
        $this->buyerUser = $this->createUser('Buyer Dawit', 'buyer@example.com', 'buyer');
        $this->tenantUser = $this->createUser('Tenant Sara', 'tenant@example.com', 'tenant');
        $this->agentUser1 = $this->createUser('Agent Abebe', 'agent1@example.com', 'agent');
        $this->agentUser2 = $this->createUser('Agent Kebede', 'agent2@example.com', 'agent');

        $this->hostUserA = $this->createUser('Host Almaz', 'host_a@example.com', 'host');
        $this->hostA = Host::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $this->hostUserA->id,
            'display_name' => 'Almaz Tefera Stays',
            'is_superhost' => true,
            'status' => 'verified',
        ]);
        $this->destinationA = HostPayoutDestination::query()->create([
            'uuid' => (string) Str::uuid(),
            'host_id' => $this->hostA->id,
            'user_id' => $this->hostUserA->id,
            'channel' => 'bank_transfer',
            'institution_name' => 'Commercial Bank of Ethiopia',
            'account_holder_name' => 'Almaz Tefera',
            'account_number_encrypted' => encrypt('1000123456789'),
            'account_number_masked' => '1000****6789',
            'is_verified' => true,
            'is_primary' => true,
            'status' => 'active',
        ]);

        $this->hostUserB = $this->createUser('Host Berhanu', 'host_b@example.com', 'host');
        $this->hostB = Host::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $this->hostUserB->id,
            'display_name' => 'Berhanu Wolde Guesthouse',
            'is_superhost' => false,
            'status' => 'verified',
        ]);
        $this->destinationB = HostPayoutDestination::query()->create([
            'uuid' => (string) Str::uuid(),
            'host_id' => $this->hostB->id,
            'user_id' => $this->hostUserB->id,
            'channel' => 'telebirr',
            'institution_name' => 'Telebirr',
            'account_holder_name' => 'Berhanu Wolde',
            'account_number_encrypted' => encrypt('+251911998877'),
            'account_number_masked' => '+2519****8877',
            'is_verified' => true,
            'is_primary' => true,
            'status' => 'active',
        ]);
    }

    private function createUser(string $name, string $email, string $roleSlug): User
    {
        /** @var User $user */
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => $name,
            'email' => $email,
            'phone' => '+2519'.random_int(10000000, 99999999),
            'status' => 'active',
            'verification_level' => 2,
            'phone_verified_at' => now(),
            'national_id_number' => 'NID-'.random_int(100000, 999999),
            'identity_verified_at' => now(),
        ]);
        $user->assignRole($roleSlug);

        return $user;
    }

    // =========================================================================
    // SECTION 1: CRM PRIVACY & AUTHORIZATION TESTS
    // =========================================================================

    public function test_crm_dashboard_unauthenticated_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/crm/dashboard');
        $response->assertStatus(302);
        $response->assertRedirect('/login');

        $jsonResponse = $this->getJson('/crm/dashboard');
        $jsonResponse->assertStatus(401);
    }

    public function test_crm_dashboard_denies_unauthorized_buyer_and_tenant(): void
    {
        $responseBuyer = $this->actingAs($this->buyerUser)->get('/crm/dashboard');
        $responseBuyer->assertStatus(403);

        $responseTenant = $this->actingAs($this->tenantUser)->get('/crm/dashboard');
        $responseTenant->assertStatus(403);
    }

    public function test_crm_dashboard_scopes_leads_strictly_to_assigned_agent(): void
    {
        // Lead 1: assigned to Agent 1
        $lead1 = CrmLead::query()->create([
            'lead_code' => 'LEAD-2026-000101',
            'assigned_agent_id' => $this->agentUser1->id,
            'client_name' => 'Confidential Buyer 1',
            'client_phone' => '+251911000101',
            'client_email' => 'client1@example.com',
            'stage' => 'qualified',
            'lead_source' => 'web',
            'budget_max_etb' => 15000000.0,
        ]);

        // Lead 2: assigned to Agent 2
        $lead2 = CrmLead::query()->create([
            'lead_code' => 'LEAD-2026-000102',
            'assigned_agent_id' => $this->agentUser2->id,
            'client_name' => 'Confidential Buyer 2',
            'client_phone' => '+251911000102',
            'client_email' => 'client2@example.com',
            'stage' => 'negotiating',
            'lead_source' => 'referral',
            'budget_max_etb' => 28000000.0,
        ]);

        // Agent 1 views CRM dashboard
        $response1 = $this->actingAs($this->agentUser1)->get('/crm/dashboard');
        $response1->assertStatus(200);
        $response1->assertSee('Confidential Buyer 1');
        $response1->assertSee('+251911000101');
        $response1->assertDontSee('Confidential Buyer 2');
        $response1->assertDontSee('+251911000102');

        // Agent 2 views CRM dashboard
        $response2 = $this->actingAs($this->agentUser2)->get('/crm/dashboard');
        $response2->assertStatus(200);
        $response2->assertSee('Confidential Buyer 2');
        $response2->assertSee('+251911000102');
        $response2->assertDontSee('Confidential Buyer 1');
        $response2->assertDontSee('+251911000101');

        // Super Admin views CRM dashboard and sees all leads
        $responseAdmin = $this->actingAs($this->superAdmin)->get('/crm/dashboard');
        $responseAdmin->assertStatus(200);
        $responseAdmin->assertSee('Confidential Buyer 1');
        $responseAdmin->assertSee('Confidential Buyer 2');
    }

    // =========================================================================
    // SECTION 2: HOST DASHBOARD PRIVACY & IDOR TESTS
    // =========================================================================

    public function test_host_dashboard_unauthenticated_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/host/dashboard');
        $response->assertStatus(302);
        $response->assertRedirect('/login');

        $jsonResponse = $this->getJson('/host/dashboard');
        $jsonResponse->assertStatus(401);
    }

    public function test_host_dashboard_denies_user_without_host_profile(): void
    {
        $responseBuyer = $this->actingAs($this->buyerUser)->get('/host/dashboard');
        $responseBuyer->assertStatus(403);

        $responseTenant = $this->actingAs($this->tenantUser)->get('/host/dashboard');
        $responseTenant->assertStatus(403);
    }

    public function test_host_dashboard_scopes_data_strictly_to_authenticated_host_without_fallback(): void
    {
        $category = PropertyCategory::query()->where('code', 'RES')->firstOrFail();
        $propType = PropertyType::query()->where('code', 'VILLA')->firstOrFail();

        // Host A's property & cleaning task
        $propA = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-AA-BOLE-RES-00008881',
            'title_en' => 'Host A Luxury Penthouse Bole',
            'title_am' => 'የአስተናጋጅ ሀ የቅንጦት ፔንትሃውስ ቦሌ',
            'category_id' => $category->id,
            'property_type_id' => $propType->id,
            'owner_id' => $this->hostUserA->id,
            'status' => 'available',
        ]);

        $listingType = DB::table('listing_types')->where('code', 'STAY')->first();
        $listingA = Listing::query()->create([
            'uuid' => (string) Str::uuid(),
            'listing_code' => 'LST-HOST-A-01',
            'property_id' => $propA->id,
            'published_by_user_id' => $this->hostUserA->id,
            'listing_type_id' => $listingType?->id ?? 1,
            'transaction_mode' => 'STAY',
            'title_en' => 'Host A Luxury Penthouse Bole',
            'slug' => 'host-a-stay-'.Str::random(6),
            'price_etb' => 7500.00,
            'status' => 'published',
        ]);

        $stayProfileA = StayListingProfile::query()->create([
            'listing_id' => $listingA->id,
            'property_id' => $propA->id,
            'host_id' => $this->hostA->id,
            'min_stay_nights' => 1,
            'max_stay_nights' => 30,
            'base_nightly_rate_etb' => 7500.00,
        ]);

        $unitTypeA = AccommodationUnitType::query()->create([
            'stay_listing_profile_id' => $stayProfileA->id,
            'property_id' => $propA->id,
            'name_en' => 'Penthouse Suite',
            'max_guests' => 4,
            'base_nightly_rate_etb' => 7500.0,
        ]);

        $unitA = AccommodationUnit::query()->create([
            'unit_type_id' => $unitTypeA->id,
            'property_id' => $propA->id,
            'unit_number_or_code' => 'PENT-A1',
            'status' => 'ready',
        ]);

        $taskA = CleaningTask::query()->create([
            'uuid' => (string) Str::uuid(),
            'task_code' => 'CLN-HOST-A-001',
            'host_id' => $this->hostA->id,
            'property_id' => $propA->id,
            'accommodation_unit_id' => $unitA->id,
            'scheduled_date' => now()->toDateString(),
            'status' => CleaningTaskStatus::Pending,
        ]);

        // Host B's property & cleaning task
        $propB = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-AA-BOLE-RES-00008882',
            'title_en' => 'Host B Boutique Villa Sarbet',
            'title_am' => 'የአስተናጋጅ ለ ቡቲክ ቪላ ሳርቤት',
            'category_id' => $category->id,
            'property_type_id' => $propType->id,
            'owner_id' => $this->hostUserB->id,
            'status' => 'available',
        ]);

        $listingB = Listing::query()->create([
            'uuid' => (string) Str::uuid(),
            'listing_code' => 'LST-HOST-B-02',
            'property_id' => $propB->id,
            'published_by_user_id' => $this->hostUserB->id,
            'listing_type_id' => $listingType?->id ?? 1,
            'transaction_mode' => 'STAY',
            'title_en' => 'Host B Boutique Villa Sarbet',
            'slug' => 'host-b-stay-'.Str::random(6),
            'price_etb' => 12000.00,
            'status' => 'published',
        ]);

        $stayProfileB = StayListingProfile::query()->create([
            'listing_id' => $listingB->id,
            'property_id' => $propB->id,
            'host_id' => $this->hostB->id,
            'min_stay_nights' => 1,
            'max_stay_nights' => 30,
            'base_nightly_rate_etb' => 12000.00,
        ]);

        $unitTypeB = AccommodationUnitType::query()->create([
            'stay_listing_profile_id' => $stayProfileB->id,
            'property_id' => $propB->id,
            'name_en' => 'Villa Entire',
            'max_guests' => 6,
            'base_nightly_rate_etb' => 12000.0,
        ]);

        $unitB = AccommodationUnit::query()->create([
            'unit_type_id' => $unitTypeB->id,
            'property_id' => $propB->id,
            'unit_number_or_code' => 'VILLA-B2',
            'status' => 'ready',
        ]);

        $taskB = CleaningTask::query()->create([
            'uuid' => (string) Str::uuid(),
            'task_code' => 'CLN-HOST-B-002',
            'host_id' => $this->hostB->id,
            'property_id' => $propB->id,
            'accommodation_unit_id' => $unitB->id,
            'scheduled_date' => now()->toDateString(),
            'status' => CleaningTaskStatus::Assigned,
        ]);

        // Host A visits dashboard: MUST see task A and prop A, MUST NOT see task B or prop B
        $responseA = $this->actingAs($this->hostUserA)->get('/host/dashboard');
        $responseA->assertStatus(200);
        $responseA->assertSee('CLN-HOST-A-001');
        $responseA->assertDontSee('CLN-HOST-B-002');

        // Host B visits dashboard: MUST see task B and prop B, MUST NOT see task A or prop A
        $responseB = $this->actingAs($this->hostUserB)->get('/host/dashboard');
        $responseB->assertStatus(200);
        $responseB->assertSee('CLN-HOST-B-002');
        $responseB->assertDontSee('CLN-HOST-A-001');
    }

    // =========================================================================
    // SECTION 3: PAYOUT VIEWING & CONSOLE AUTHORIZATION TESTS
    // =========================================================================

    public function test_payout_console_denies_unauthorized_non_host_users(): void
    {
        $responseGuest = $this->get('/payouts');
        $responseGuest->assertStatus(302);
        $responseGuest->assertRedirect('/login');

        $responseBuyer = $this->actingAs($this->buyerUser)->get('/payouts');
        $responseBuyer->assertStatus(403);

        $responseTenant = $this->actingAs($this->tenantUser)->get('/payouts');
        $responseTenant->assertStatus(403);
    }

    public function test_payout_console_host_sees_only_own_payouts(): void
    {
        $payoutA = HostPayout::query()->create([
            'uuid' => (string) Str::uuid(),
            'payout_reference' => 'PO-TEST-HOST-A-01',
            'host_id' => $this->hostA->id,
            'payout_destination_id' => $this->destinationA->id,
            'schedule_type' => PayoutSchedule::AfterCheckin,
            'scheduled_for' => now()->addDay(),
            'gross_revenue_etb' => 20000.0,
            'platform_deductions_etb' => 2000.0,
            'adjustments_amount_etb' => 0.0,
            'net_payable_etb' => 18000.0,
            'currency' => 'ETB',
            'status' => PayoutStatus::Scheduled,
        ]);

        $payoutB = HostPayout::query()->create([
            'uuid' => (string) Str::uuid(),
            'payout_reference' => 'PO-TEST-HOST-B-02',
            'host_id' => $this->hostB->id,
            'payout_destination_id' => $this->destinationB->id,
            'schedule_type' => PayoutSchedule::AfterCheckin,
            'scheduled_for' => now()->addDay(),
            'gross_revenue_etb' => 50000.0,
            'platform_deductions_etb' => 5000.0,
            'adjustments_amount_etb' => 0.0,
            'net_payable_etb' => 45000.0,
            'currency' => 'ETB',
            'status' => PayoutStatus::Scheduled,
        ]);

        // Host A logs in
        $responseA = $this->actingAs($this->hostUserA)->get('/payouts');
        $responseA->assertStatus(200);
        $responseA->assertSee('PO-TEST-HOST-A-01');
        $responseA->assertSee('18,000.00');
        $responseA->assertDontSee('PO-TEST-HOST-B-02');
        $responseA->assertDontSee('45,000.00');

        // Host B logs in
        $responseB = $this->actingAs($this->hostUserB)->get('/payouts');
        $responseB->assertStatus(200);
        $responseB->assertSee('PO-TEST-HOST-B-02');
        $responseB->assertSee('45,000.00');
        $responseB->assertDontSee('PO-TEST-HOST-A-01');
        $responseB->assertDontSee('18,000.00');
    }

    public function test_payout_console_accessible_by_finance_manager_and_super_admin(): void
    {
        $responseManager = $this->actingAs($this->financeManager1)->get('/payouts');
        $responseManager->assertStatus(200);

        $responseOfficer = $this->actingAs($this->financeOfficer1)->get('/payouts');
        $responseOfficer->assertStatus(200);

        $responseAdmin = $this->actingAs($this->superAdmin)->get('/payouts');
        $responseAdmin->assertStatus(200);
    }

    // =========================================================================
    // SECTION 4: STRICT TWO-PERSON APPROVAL & SEPARATION OF DUTIES
    // =========================================================================

    public function test_two_person_approval_workflow_success(): void
    {
        $payout = HostPayout::query()->create([
            'uuid' => (string) Str::uuid(),
            'payout_reference' => 'PO-2026-APPROVAL-001',
            'host_id' => $this->hostA->id,
            'payout_destination_id' => $this->destinationA->id,
            'schedule_type' => PayoutSchedule::AfterCheckin,
            'scheduled_for' => now()->subHour(),
            'gross_revenue_etb' => 30000.0,
            'platform_deductions_etb' => 3000.0,
            'adjustments_amount_etb' => 0.0,
            'net_payable_etb' => 27000.0,
            'currency' => 'ETB',
            'status' => PayoutStatus::Eligible,
        ]);

        $initiateAction = app(InitiateHostPayoutAction::class);
        $approveAction = app(ApproveOrRejectPayoutAction::class);
        $processAction = app(ProcessHostPayoutAction::class);

        // 1. Finance Officer 1 prepares and submits payout
        $submitted = $initiateAction->submitForApproval($payout, $this->financeOfficer1, 'Verified guest checkout and zero damage.');
        $this->assertEquals(PayoutStatus::AwaitingApproval, $submitted->status);
        $this->assertEquals($this->financeOfficer1->id, $submitted->initiated_by_user_id);
        $this->assertNotNull($submitted->initiated_at);
        $this->assertEquals('Verified guest checkout and zero damage.', $submitted->submission_note);

        // Audit log for submission must exist
        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'host_payout_submitted_for_approval')
                ->where('auditable_id', (string) $payout->id)
                ->where('user_id', $this->financeOfficer1->id)
                ->exists()
        );

        // 2. Finance Manager 1 (a DIFFERENT user) reviews and approves payout
        $approved = $approveAction->approve($submitted, $this->financeManager1, 'Managerial review passed: Clean stay documentation.');
        $this->assertEquals(PayoutStatus::Approved, $approved->status);
        $this->assertEquals($this->financeManager1->id, $approved->approved_by_user_id);
        $this->assertNotNull($approved->approved_at);

        // Audit log for approval must exist
        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'host_payout_approved')
                ->where('auditable_id', (string) $payout->id)
                ->where('user_id', $this->financeManager1->id)
                ->exists()
        );

        // 3. Finance Manager 2 or Finance Manager 1 processes the disbursement
        $settled = $processAction->execute($approved, $this->financeManager2, 'CBE-TXN-DISBURSE-999');
        $this->assertEquals(PayoutStatus::Paid, $settled->status);
        $this->assertNotNull($settled->paid_at);
        $this->assertEquals('CBE-TXN-DISBURSE-999', $settled->provider_reference);

        // Audit log for completion must exist
        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'host_payout_completed')
                ->where('auditable_id', (string) $payout->id)
                ->where('user_id', $this->financeManager2->id)
                ->exists()
        );

        // 4. Double-entry financial ledger journal entries must exist
        $journalGroup = JournalPostingGroup::query()
            ->where('source_type', HostPayout::class)
            ->where('source_id', $payout->id)
            ->first();

        $this->assertNotNull($journalGroup);
        $this->assertTrue($journalGroup->is_balanced);
        $this->assertNotNull($journalGroup->posted_at);

        $entries = $journalGroup->entries;
        $this->assertCount(2, $entries);

        $debitEntry = $entries->firstWhere('entry_type', 'debit');
        $creditEntry = $entries->firstWhere('entry_type', 'credit');

        $this->assertEquals(LedgerAccountCode::HostPayable->value, $debitEntry->account->code);
        $this->assertEquals('27000.00', $debitEntry->amount_etb);

        $this->assertEquals(LedgerAccountCode::CashAndClearing->value, $creditEntry->account->code);
        $this->assertEquals('27000.00', $creditEntry->amount_etb);
    }

    public function test_self_approval_is_strictly_blocked_even_for_super_admin(): void
    {
        $payout = HostPayout::query()->create([
            'uuid' => (string) Str::uuid(),
            'payout_reference' => 'PO-2026-SELF-APPROVAL-002',
            'host_id' => $this->hostA->id,
            'payout_destination_id' => $this->destinationA->id,
            'schedule_type' => PayoutSchedule::AfterCheckin,
            'scheduled_for' => now()->subHour(),
            'gross_revenue_etb' => 40000.0,
            'platform_deductions_etb' => 4000.0,
            'adjustments_amount_etb' => 0.0,
            'net_payable_etb' => 36000.0,
            'currency' => 'ETB',
            'status' => PayoutStatus::Eligible,
        ]);

        $initiateAction = app(InitiateHostPayoutAction::class);
        $approveAction = app(ApproveOrRejectPayoutAction::class);

        // Case A: Finance Officer submits, then attempts to approve their own payout
        $submittedByOfficer = $initiateAction->submitForApproval($payout, $this->financeOfficer1, 'Officer submission');

        try {
            $approveAction->approve($submittedByOfficer, $this->financeOfficer1);
            $this->fail('Expected self-approval attempt to throw DomainException.');
        } catch (\Throwable $e) {
            $this->assertInstanceOf(DomainException::class, $e);
            $this->assertStringContainsString('Separation of duties violation', $e->getMessage());
        }

        // Audit log for rejected self-approval attempt must exist
        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'host_payout_self_approval_rejected')
                ->where('auditable_id', (string) $payout->id)
                ->where('user_id', $this->financeOfficer1->id)
                ->exists()
        );

        // Case B: Super Admin initiates payout, then tries to approve their own initiated payout
        $superAdminPayout = HostPayout::query()->create([
            'uuid' => (string) Str::uuid(),
            'payout_reference' => 'PO-2026-ADMIN-SELF-003',
            'host_id' => $this->hostA->id,
            'payout_destination_id' => $this->destinationA->id,
            'schedule_type' => PayoutSchedule::AfterCheckin,
            'scheduled_for' => now()->subHour(),
            'gross_revenue_etb' => 15000.0,
            'platform_deductions_etb' => 1500.0,
            'adjustments_amount_etb' => 0.0,
            'net_payable_etb' => 13500.0,
            'currency' => 'ETB',
            'status' => PayoutStatus::Eligible,
        ]);

        $submittedByAdmin = $initiateAction->submitForApproval($superAdminPayout, $this->superAdmin, 'Admin initiated');

        try {
            $approveAction->approve($submittedByAdmin, $this->superAdmin);
            $this->fail('Expected Super Admin self-approval attempt to throw DomainException.');
        } catch (\Throwable $e) {
            $this->assertInstanceOf(DomainException::class, $e);
            $this->assertStringContainsString('Separation of duties violation', $e->getMessage());
        }

        // But a DIFFERENT authorized manager CAN approve it
        $approvedByManager = $approveAction->approve($submittedByAdmin, $this->financeManager1, 'Independent manager sign-off');
        $this->assertEquals(PayoutStatus::Approved, $approvedByManager->status);
        $this->assertEquals($this->financeManager1->id, $approvedByManager->approved_by_user_id);
    }

    public function test_initiator_cannot_process_own_payout_disbursement(): void
    {
        $payout = HostPayout::query()->create([
            'uuid' => (string) Str::uuid(),
            'payout_reference' => 'PO-2026-INITIATOR-PROC-004',
            'host_id' => $this->hostA->id,
            'payout_destination_id' => $this->destinationA->id,
            'schedule_type' => PayoutSchedule::AfterCheckin,
            'scheduled_for' => now()->subHour(),
            'gross_revenue_etb' => 20000.0,
            'platform_deductions_etb' => 2000.0,
            'adjustments_amount_etb' => 0.0,
            'net_payable_etb' => 18000.0,
            'currency' => 'ETB',
            'status' => PayoutStatus::Eligible,
        ]);

        $initiateAction = app(InitiateHostPayoutAction::class);
        $approveAction = app(ApproveOrRejectPayoutAction::class);
        $processAction = app(ProcessHostPayoutAction::class);

        // Finance Officer 1 initiates
        $submitted = $initiateAction->submitForApproval($payout, $this->financeOfficer1);

        // Finance Manager 1 approves
        $approved = $approveAction->approve($submitted, $this->financeManager1);

        // Initiator (Finance Officer 1) attempts to disburse funds
        try {
            $processAction->execute($approved, $this->financeOfficer1);
            $this->fail('Expected initiator payout processing to throw DomainException.');
        } catch (\Throwable $e) {
            $this->assertInstanceOf(DomainException::class, $e);
            $this->assertStringContainsString('Separation of duties violation', $e->getMessage());
        }

        // Independent Finance Manager 2 CAN process
        $settled = $processAction->execute($approved, $this->financeManager2);
        $this->assertEquals(PayoutStatus::Paid, $settled->status);
    }

    public function test_payout_rejection_requires_reason_and_updates_status(): void
    {
        $payout = HostPayout::query()->create([
            'uuid' => (string) Str::uuid(),
            'payout_reference' => 'PO-2026-REJECT-005',
            'host_id' => $this->hostA->id,
            'payout_destination_id' => $this->destinationA->id,
            'schedule_type' => PayoutSchedule::AfterCheckin,
            'scheduled_for' => now()->subHour(),
            'gross_revenue_etb' => 10000.0,
            'platform_deductions_etb' => 1000.0,
            'adjustments_amount_etb' => 0.0,
            'net_payable_etb' => 9000.0,
            'currency' => 'ETB',
            'status' => PayoutStatus::AwaitingApproval,
            'initiated_by_user_id' => $this->financeOfficer1->id,
            'initiated_at' => now(),
        ]);

        $approveAction = app(ApproveOrRejectPayoutAction::class);

        // Empty reason is rejected
        try {
            $approveAction->reject($payout, $this->financeManager1, '   ');
            $this->fail('Expected empty rejection reason to throw DomainException.');
        } catch (\Throwable $e) {
            $this->assertInstanceOf(DomainException::class, $e);
        }

        // Valid rejection
        $rejected = $approveAction->reject($payout, $this->financeManager1, 'Suspicious billing discrepancy on electricity meters.');
        $this->assertEquals(PayoutStatus::Rejected, $rejected->status);
        $this->assertEquals($this->financeManager1->id, $rejected->rejected_by_user_id);
        $this->assertNotNull($rejected->rejected_at);
        $this->assertEquals('Suspicious billing discrepancy on electricity meters.', $rejected->rejection_reason);

        // Audit log exists
        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'host_payout_rejected')
                ->where('auditable_id', (string) $payout->id)
                ->where('user_id', $this->financeManager1->id)
                ->exists()
        );

        // Cannot process rejected payout
        $processAction = app(ProcessHostPayoutAction::class);
        $this->expectException(DomainException::class);
        $this->expectExceptionMessage('Payout was rejected');
        $processAction->execute($rejected, $this->financeManager2);
    }

    public function test_hold_and_release_enforces_separation_of_duties_and_audit_logging(): void
    {
        $payout = HostPayout::query()->create([
            'uuid' => (string) Str::uuid(),
            'payout_reference' => 'PO-2026-HOLD-006',
            'host_id' => $this->hostA->id,
            'payout_destination_id' => $this->destinationA->id,
            'schedule_type' => PayoutSchedule::AfterCheckin,
            'scheduled_for' => now()->subHour(),
            'gross_revenue_etb' => 25000.0,
            'platform_deductions_etb' => 2500.0,
            'adjustments_amount_etb' => 0.0,
            'net_payable_etb' => 22500.0,
            'currency' => 'ETB',
            'status' => PayoutStatus::Eligible,
        ]);

        $holdAction = app(HoldOrReleasePayoutAction::class);

        // 1. Finance Officer 1 places hold
        $held = $holdAction->hold($payout, 'Guest reported severe plumbing leak under investigation.', $this->financeOfficer1);
        $this->assertEquals(PayoutStatus::OnHold, $held->status);
        $this->assertEquals($this->financeOfficer1->id, $held->held_by_user_id);
        $this->assertEquals('Guest reported severe plumbing leak under investigation.', $held->hold_reason);

        // Audit log exists
        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'host_payout_held')
                ->where('auditable_id', (string) $payout->id)
                ->where('user_id', $this->financeOfficer1->id)
                ->exists()
        );

        // 2. The officer who placed the hold CANNOT release it (separation of duties)
        try {
            $holdAction->release($held, $this->financeOfficer1);
            $this->fail('Expected holder attempting release to throw DomainException.');
        } catch (\Throwable $e) {
            $this->assertInstanceOf(DomainException::class, $e);
            $this->assertStringContainsString('Separation of duties violation', $e->getMessage());
        }

        // 3. A different Finance Manager releases the hold
        $released = $holdAction->release($held, $this->financeManager1, 'Plumber resolved issue; guest received 10% goodwill coupon.');
        $this->assertEquals(PayoutStatus::Eligible, $released->status);
        $this->assertNull($released->held_by_user_id);
        $this->assertNull($released->hold_reason);
        $this->assertEquals($this->financeManager1->id, $released->released_by_user_id);
        $this->assertNotNull($released->released_at);

        // Audit log exists
        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'host_payout_hold_release_approved')
                ->where('auditable_id', (string) $payout->id)
                ->where('user_id', $this->financeManager1->id)
                ->exists()
        );
    }

    public function test_controller_endpoints_for_prepare_submit_approve_and_reject(): void
    {
        $payout = HostPayout::query()->create([
            'uuid' => (string) Str::uuid(),
            'payout_reference' => 'PO-2026-HTTP-007',
            'host_id' => $this->hostA->id,
            'payout_destination_id' => $this->destinationA->id,
            'schedule_type' => PayoutSchedule::AfterCheckin,
            'scheduled_for' => now()->subHour(),
            'gross_revenue_etb' => 20000.0,
            'platform_deductions_etb' => 2000.0,
            'adjustments_amount_etb' => 0.0,
            'net_payable_etb' => 18000.0,
            'currency' => 'ETB',
            'status' => PayoutStatus::Scheduled,
        ]);

        // 1. Finance Officer prepares draft
        $responsePrepare = $this->actingAs($this->financeOfficer1)->postJson("/payouts/{$payout->uuid}/prepare", [
            'note' => 'Initial payout calculations drafted.',
        ]);
        $responsePrepare->assertStatus(200);
        $responsePrepare->assertJson(['success' => true, 'status' => 'prepared']);

        // 2. Finance Officer submits for approval
        $responseSubmit = $this->actingAs($this->financeOfficer1)->postJson("/payouts/{$payout->uuid}/submit", [
            'note' => 'Ready for manager review.',
        ]);
        $responseSubmit->assertStatus(200);
        $responseSubmit->assertJson(['success' => true, 'status' => 'awaiting_approval']);

        // 3. Initiator attempts self-approval -> 422 with separation of duties error
        $responseSelfApprove = $this->actingAs($this->financeOfficer1)->postJson("/payouts/{$payout->uuid}/approve");
        $responseSelfApprove->assertStatus(422);
        $responseSelfApprove->assertJsonFragment(['success' => false]);
        $responseSelfApprove->assertSee('Separation of duties violation');

        // 4. Finance Manager 1 approves
        $responseApprove = $this->actingAs($this->financeManager1)->postJson("/payouts/{$payout->uuid}/approve", [
            'reason' => 'All criteria verified.',
        ]);
        $responseApprove->assertStatus(200);
        $responseApprove->assertJson(['success' => true, 'status' => 'approved']);

        // 5. Finance Manager 2 processes
        $responseProcess = $this->actingAs($this->financeManager2)->postJson("/payouts/{$payout->uuid}/process");
        $responseProcess->assertStatus(200);
        $responseProcess->assertJson(['success' => true, 'status' => 'paid']);
    }
}
