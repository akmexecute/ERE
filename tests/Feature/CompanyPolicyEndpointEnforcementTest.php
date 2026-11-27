<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Company\Models\Company;
use App\Domains\Company\Models\CompanyBranch;
use App\Domains\Company\Services\CompanyMembershipService;
use App\Domains\CRM\Models\CrmLead;
use App\Domains\Financial\Actions\ApproveOrRejectPayoutAction;
use App\Domains\Financial\Enums\PayoutApprovalPolicy;
use App\Domains\Financial\Enums\PayoutStatus;
use App\Domains\Financial\Models\HostPayout;
use App\Domains\Financial\Services\PayoutSecurityPolicyService;
use App\Domains\Host\Models\Host;
use App\Domains\Invoice\Models\Invoice;
use App\Domains\Listing\Models\Listing;
use App\Domains\Maintenance\Enums\MaintenanceCategory;
use App\Domains\Maintenance\Enums\MaintenancePriority;
use App\Domains\Maintenance\Enums\MaintenanceStatus;
use App\Domains\Maintenance\Models\MaintenanceRequest;
use App\Domains\Portfolio\Models\PropertyManagementMandate;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\Subscription\Enums\SubscriptionStatus;
use App\Domains\Subscription\Models\SubscriptionPlan;
use App\Domains\Subscription\Models\UserSubscription;
use App\Domains\Tenant\Enums\RentalApplicationStatus;
use App\Domains\Tenant\Models\RentalApplication;
use App\Domains\Tenant\Models\TenantProfile;
use App\Domains\User\Models\User;
use App\Domains\VirtualTour\Services\VirtualTourService;
use Database\Seeders\EthiopianTaxRulesSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacCompanyRoleSeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Database\Seeders\SubscriptionFeatureSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class CompanyPolicyEndpointEnforcementTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $companyOwnerA;

    private User $companyOwnerB;

    private User $companyAccountantA;

    private User $maintenanceStaffA;

    private User $companyAgentA;

    private User $branchManagerA1;

    private User $unaffiliatedCustomer;

    private User $suspendedMemberA;

    private Company $companyA;

    private Company $companyB;

    private CompanyBranch $branchA1;

    private CompanyBranch $branchA2;

    private CompanyBranch $branchB1;

    private Property $propertyA1;

    private Property $propertyB1;

    private CompanyMembershipService $membershipService;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(RbacCompanyRoleSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
        $this->seed(EthiopianTaxRulesSeeder::class);
        $this->seed(SubscriptionFeatureSeeder::class);
        $this->seed(SubscriptionPlanSeeder::class);

        $this->membershipService = app(CompanyMembershipService::class);

        // 1. Super Admin
        $this->superAdmin = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Super Administrator',
            'phone' => '+251911000001',
            'email' => 'superadmin@ere.test',
            'status' => 'active',
        ]);
        $this->superAdmin->assignRoleBySlug('super_admin');

        // 2. Company Owners
        $this->companyOwnerA = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Abyssinia Owner',
            'phone' => '+251911000010',
            'email' => 'ownera@ere.test',
            'status' => 'active',
        ]);

        $this->companyOwnerB = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Sheger Owner',
            'phone' => '+251911000020',
            'email' => 'ownerb@ere.test',
            'status' => 'active',
        ]);

        // 3. Staff Users for Company A
        $this->companyAccountantA = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Almaz Accountant',
            'phone' => '+251911000031',
            'email' => 'accountant@ere.test',
            'status' => 'active',
        ]);

        $this->maintenanceStaffA = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Mulugeta Maintenance',
            'phone' => '+251911000032',
            'email' => 'maintenance@ere.test',
            'status' => 'active',
        ]);

        $this->companyAgentA = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Aster Agent',
            'phone' => '+251911000033',
            'email' => 'agent@ere.test',
            'status' => 'active',
        ]);

        $this->branchManagerA1 = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Bekele Branch Manager',
            'phone' => '+251911000034',
            'email' => 'manager_a1@ere.test',
            'status' => 'active',
        ]);

        // 4. Unaffiliated and Suspended Users
        $this->unaffiliatedCustomer = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Customer User',
            'phone' => '+251911000050',
            'email' => 'customer@ere.test',
            'status' => 'active',
        ]);
        $this->unaffiliatedCustomer->assignRoleBySlug('buyer');

        $this->suspendedMemberA = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Suspended Staff',
            'phone' => '+251911000060',
            'email' => 'suspended@ere.test',
            'status' => 'active',
        ]);

        // Create Companies
        $this->companyA = Company::query()->create([
            'uuid' => (string) Str::uuid(),
            'owner_user_id' => $this->companyOwnerA->id,
            'legal_name' => 'Abyssinia Real Estate PLC',
            'company_type' => 'agency',
            'tin_number' => '0011223344',
            'status' => 'active',
        ]);

        $this->companyB = Company::query()->create([
            'uuid' => (string) Str::uuid(),
            'owner_user_id' => $this->companyOwnerB->id,
            'legal_name' => 'Sheger Properties Corp',
            'company_type' => 'developer',
            'tin_number' => '0099887766',
            'status' => 'active',
        ]);

        // Create Branches
        $this->branchA1 = CompanyBranch::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $this->companyA->id,
            'branch_code' => 'BR-AA-HQ',
            'name_en' => 'Addis Ababa HQ Branch',
            'is_head_office' => true,
            'is_active' => true,
        ]);

        $this->branchA2 = CompanyBranch::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $this->companyA->id,
            'branch_code' => 'BR-HARAR',
            'name_en' => 'Harar Branch',
            'is_head_office' => false,
            'is_active' => true,
        ]);

        $this->branchB1 = CompanyBranch::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $this->companyB->id,
            'branch_code' => 'BR-SHEGER-HQ',
            'name_en' => 'Sheger HQ',
            'is_head_office' => true,
            'is_active' => true,
        ]);

        // Re-run seeder to establish owner memberships
        $this->seed(RbacCompanyRoleSeeder::class);

        // Add Staff Memberships for Company A
        $this->membershipService->addMember(
            actor: $this->companyOwnerA,
            company: $this->companyA,
            targetUser: $this->companyAccountantA,
            role: 'company_accountant',
            primaryBranchId: null,
            reason: 'Company-wide accountant appointment.'
        );

        $this->membershipService->addMember(
            actor: $this->companyOwnerA,
            company: $this->companyA,
            targetUser: $this->maintenanceStaffA,
            role: 'maintenance_staff',
            primaryBranchId: null,
            reason: 'Company-wide maintenance technician.'
        );

        $this->membershipService->addMember(
            actor: $this->companyOwnerA,
            company: $this->companyA,
            targetUser: $this->companyAgentA,
            role: 'company_agent',
            primaryBranchId: $this->branchA1->id,
            reason: 'Agent assigned to Branch A1.'
        );

        $this->membershipService->addMember(
            actor: $this->companyOwnerA,
            company: $this->companyA,
            targetUser: $this->branchManagerA1,
            role: 'branch_manager',
            primaryBranchId: $this->branchA1->id,
            reason: 'Manager assigned to Branch A1.'
        );

        // Suspended membership
        $suspendedMem = $this->membershipService->addMember(
            actor: $this->companyOwnerA,
            company: $this->companyA,
            targetUser: $this->suspendedMemberA,
            role: 'company_agent',
            reason: 'Onboarded member.'
        );
        $this->membershipService->suspendMembership(
            actor: $this->companyOwnerA,
            membership: $suspendedMem,
            reason: 'Disciplinary suspension.'
        );

        // Create Properties
        $catId = PropertyCategory::query()->value('id');
        $typeId = PropertyType::query()->value('id');

        $this->propertyA1 = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-AA-ABY-001',
            'owner_id' => $this->companyOwnerA->id,
            'company_id' => $this->companyA->id,
            'branch_id' => $this->branchA1->id,
            'category_id' => $catId,
            'property_type_id' => $typeId,
            'title_en' => 'Abyssinia Luxury Apartment',
            'status' => 'available',
        ]);

        $this->propertyB1 = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-AA-SHG-001',
            'owner_id' => $this->companyOwnerB->id,
            'company_id' => $this->companyB->id,
            'branch_id' => $this->branchB1->id,
            'category_id' => $catId,
            'property_type_id' => $typeId,
            'title_en' => 'Sheger Commercial Office',
            'status' => 'available',
        ]);
    }

    // =========================================================================
    // 1. INVOICE ENDPOINT AUTHORIZATION TESTS
    // =========================================================================

    public function test_maintenance_staff_cannot_void_company_invoice_via_http(): void
    {
        $invoice = Invoice::query()->create([
            'uuid' => (string) Str::uuid(),
            'invoice_number' => 'INV-2026-TEST-001',
            'company_id' => $this->companyA->id,
            'branch_id' => $this->branchA1->id,
            'customer_user_id' => $this->unaffiliatedCustomer->id,
            'customer_name_snapshot' => $this->unaffiliatedCustomer->name,
            'customer_phone_snapshot' => $this->unaffiliatedCustomer->phone,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'currency' => 'ETB',
            'subtotal_amount_etb' => 5000.00,
            'vat_rate_pct' => 15.00,
            'vat_amount_etb' => 750.00,
            'total_amount_etb' => 5750.00,
            'outstanding_balance_etb' => 5750.00,
            'payment_status' => 'unpaid',
            'service_type' => 'maintenance',
        ]);

        // Attempt void as maintenance staff (belongs to company, but lacks invoice.void)
        $response = $this->actingAs($this->maintenanceStaffA)
            ->post(route('invoices.void', $invoice->uuid), [
                'reason' => 'Unauthorized void attempt by technician.',
            ]);

        $response->assertStatus(403);

        $invoice->refresh();
        $this->assertSame('unpaid', $invoice->payment_status);
    }

    public function test_company_accountant_can_void_authorized_invoice_via_http(): void
    {
        $invoice = Invoice::query()->create([
            'uuid' => (string) Str::uuid(),
            'invoice_number' => 'INV-2026-TEST-002',
            'company_id' => $this->companyA->id,
            'branch_id' => $this->branchA1->id,
            'customer_user_id' => $this->unaffiliatedCustomer->id,
            'customer_name_snapshot' => $this->unaffiliatedCustomer->name,
            'customer_phone_snapshot' => $this->unaffiliatedCustomer->phone,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'currency' => 'ETB',
            'subtotal_amount_etb' => 8000.00,
            'vat_rate_pct' => 15.00,
            'vat_amount_etb' => 1200.00,
            'total_amount_etb' => 9200.00,
            'outstanding_balance_etb' => 9200.00,
            'payment_status' => 'unpaid',
            'service_type' => 'commission',
        ]);

        $response = $this->actingAs($this->companyAccountantA)
            ->post(route('invoices.void', $invoice->uuid), [
                'reason' => 'Duplicate billing identified during reconciliation.',
            ]);

        $response->assertRedirect(route('invoices.show', $invoice->uuid));

        $invoice->refresh();
        $this->assertSame('voided', $invoice->payment_status);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'invoice.voided',
            'user_id' => $this->companyAccountantA->id,
        ]);
    }

    public function test_company_accountant_cannot_void_another_companys_invoice(): void
    {
        $invoiceB = Invoice::query()->create([
            'uuid' => (string) Str::uuid(),
            'invoice_number' => 'INV-2026-TEST-003',
            'company_id' => $this->companyB->id,
            'branch_id' => $this->branchB1->id,
            'customer_user_id' => $this->unaffiliatedCustomer->id,
            'customer_name_snapshot' => $this->unaffiliatedCustomer->name,
            'customer_phone_snapshot' => $this->unaffiliatedCustomer->phone,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'currency' => 'ETB',
            'subtotal_amount_etb' => 12000.00,
            'vat_rate_pct' => 15.00,
            'vat_amount_etb' => 1800.00,
            'total_amount_etb' => 13800.00,
            'outstanding_balance_etb' => 13800.00,
            'payment_status' => 'unpaid',
            'service_type' => 'rent',
        ]);

        $response = $this->actingAs($this->companyAccountantA)
            ->post(route('invoices.void', $invoiceB->uuid), [
                'reason' => 'Cross-company malicious void attempt.',
            ]);

        $response->assertStatus(403);

        $invoiceB->refresh();
        $this->assertSame('unpaid', $invoiceB->payment_status);
    }

    public function test_unauthenticated_user_cannot_perform_invoice_operations(): void
    {
        $response = $this->post(route('invoices.void', (string) Str::uuid()), [
            'reason' => 'Unauthenticated attempt.',
        ]);

        $response->assertRedirect(route('login'));
    }

    public function test_suspended_company_member_cannot_access_invoices(): void
    {
        $invoice = Invoice::query()->create([
            'uuid' => (string) Str::uuid(),
            'invoice_number' => 'INV-2026-TEST-004',
            'company_id' => $this->companyA->id,
            'branch_id' => $this->branchA1->id,
            'customer_user_id' => $this->unaffiliatedCustomer->id,
            'customer_name_snapshot' => $this->unaffiliatedCustomer->name,
            'customer_phone_snapshot' => $this->unaffiliatedCustomer->phone,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'currency' => 'ETB',
            'subtotal_amount_etb' => 2000.00,
            'vat_rate_pct' => 15.00,
            'vat_amount_etb' => 300.00,
            'total_amount_etb' => 2300.00,
            'outstanding_balance_etb' => 2300.00,
            'payment_status' => 'unpaid',
            'service_type' => 'lease',
        ]);

        $response = $this->actingAs($this->suspendedMemberA)
            ->get(route('invoices.show', $invoice->uuid));

        $response->assertStatus(403);
    }

    // =========================================================================
    // 2. MAINTENANCE ENDPOINT AUTHORIZATION TESTS
    // =========================================================================

    public function test_company_accountant_cannot_transition_maintenance_request(): void
    {
        $ticket = MaintenanceRequest::query()->create([
            'uuid' => (string) Str::uuid(),
            'ticket_code' => 'MNT-2026-TEST-001',
            'property_id' => $this->propertyA1->id,
            'company_id' => $this->companyA->id,
            'branch_id' => $this->branchA1->id,
            'reported_by_user_id' => $this->companyOwnerA->id,
            'category' => 'electricity',
            'priority' => 'normal',
            'title' => 'Electrical spark at breaker panel',
            'description' => 'Circuit breaker tripping constantly',
            'status' => 'open',
        ]);

        // Attempt transition as accountant (lacks maintenance.update_status)
        $response = $this->actingAs($this->companyAccountantA)
            ->post(route('maintenance.transition', $ticket->uuid), [
                'target_status' => 'assigned',
                'assigned_to_user_id' => $this->maintenanceStaffA->id,
                'notes' => 'Accountant attempting unauthorized transition.',
            ]);

        $response->assertStatus(403);

        $ticket->refresh();
        $this->assertSame(MaintenanceStatus::Open, $ticket->status);
    }

    public function test_authorized_maintenance_staff_can_transition_permitted_ticket(): void
    {
        $ticket = MaintenanceRequest::query()->create([
            'uuid' => (string) Str::uuid(),
            'ticket_code' => 'MNT-2026-TEST-002',
            'property_id' => $this->propertyA1->id,
            'company_id' => $this->companyA->id,
            'branch_id' => $this->branchA1->id,
            'reported_by_user_id' => $this->companyOwnerA->id,
            'assigned_to_user_id' => $this->maintenanceStaffA->id,
            'category' => 'plumbing',
            'priority' => 'high',
            'title' => 'Main waterline valve burst',
            'description' => 'Water valve leaking in basement',
            'status' => 'assigned',
        ]);

        // Advance to in_progress as maintenance staff
        $response = $this->actingAs($this->maintenanceStaffA)
            ->post(route('maintenance.transition', $ticket->uuid), [
                'target_status' => 'in_progress',
                'notes' => 'Technician arrived on site with replacement valve.',
            ]);

        $response->assertRedirect(route('maintenance.show', $ticket->uuid));

        $ticket->refresh();
        $this->assertSame(MaintenanceStatus::InProgress, $ticket->status);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'maintenance.status_transitioned',
            'user_id' => $this->maintenanceStaffA->id,
        ]);
    }

    public function test_branch_manager_cannot_transition_unassigned_branch_ticket(): void
    {
        // Ticket belongs to Harar Branch (Branch A2), while Manager is assigned only to Branch A1
        $ticketHarar = MaintenanceRequest::query()->create([
            'uuid' => (string) Str::uuid(),
            'ticket_code' => 'MNT-2026-TEST-003',
            'property_id' => $this->propertyA1->id,
            'company_id' => $this->companyA->id,
            'branch_id' => $this->branchA2->id,
            'reported_by_user_id' => $this->companyOwnerA->id,
            'category' => 'structural',
            'priority' => 'normal',
            'title' => 'Harar wall crack inspection',
            'description' => 'Plaster cracking in showroom',
            'status' => 'open',
        ]);

        $response = $this->actingAs($this->branchManagerA1)
            ->post(route('maintenance.transition', $ticketHarar->uuid), [
                'target_status' => 'assigned',
                'notes' => 'Cross-branch modification attempt.',
            ]);

        $response->assertStatus(403);

        $ticketHarar->refresh();
        $this->assertSame(MaintenanceStatus::Open, $ticketHarar->status);
    }

    // =========================================================================
    // 3. PROPERTY & LISTING ENDPOINT AUTHORIZATION TESTS
    // =========================================================================

    public function test_unauthorized_user_cannot_create_company_property_via_http(): void
    {
        $response = $this->actingAs($this->unaffiliatedCustomer)
            ->post(route('listings.store'), [
                'company_id' => $this->companyA->id,
                'title_en' => 'Unauthorized Company Property',
                'price_etb' => 4500000,
                'category_code' => 'RES',
                'property_type_code' => 'APT',
            ]);

        $response->assertStatus(403);
    }

    public function test_authorized_company_agent_can_create_property_via_http(): void
    {
        $response = $this->actingAs($this->companyAgentA)
            ->post(route('listings.store'), [
                'company_id' => $this->companyA->id,
                'branch_id' => $this->branchA1->id,
                'title_en' => 'Bole Medhanealem Modern Office',
                'price_etb' => 8500000,
                'category_code' => 'COM',
                'property_type_code' => 'OFFICE',
            ]);

        $response->assertSessionHasNoErrors();
        $response->assertRedirect();

        $this->assertDatabaseHas('properties', [
            'company_id' => $this->companyA->id,
            'branch_id' => $this->branchA1->id,
            'title_en' => 'Bole Medhanealem Modern Office',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'property.created',
            'user_id' => $this->companyAgentA->id,
        ]);
    }

    public function test_company_agent_cannot_assign_unauthorized_branch_to_property(): void
    {
        // Agent is assigned to Branch A1, attempts to create property for Harar Branch (Branch A2)
        $response = $this->actingAs($this->companyAgentA)
            ->post(route('listings.store'), [
                'company_id' => $this->companyA->id,
                'branch_id' => $this->branchA2->id,
                'title_en' => 'Harar Villa Listing',
                'price_etb' => 3500000,
                'category_code' => 'RES',
                'property_type_code' => 'VLA',
            ]);

        $response->assertStatus(403);
    }

    public function test_user_without_company_membership_cannot_update_company_property(): void
    {
        // User with global property permission but no membership in Company A
        $externalUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'External Landlord',
            'phone' => '+251911999991',
            'email' => 'external@ere.test',
            'status' => 'active',
        ]);
        $externalUser->assignRoleBySlug('property_owner');

        $response = $this->actingAs($externalUser)
            ->post(route('listings.store'), [
                'use_existing_property' => true,
                'existing_property_id' => (string) $this->propertyA1->id,
                'title_en' => 'Hijacked Company Property',
                'price_etb' => 9999999,
            ]);

        $response->assertStatus(403);
    }

    public function test_company_a_member_cannot_update_company_b_property(): void
    {
        $response = $this->actingAs($this->companyAgentA)
            ->post(route('listings.store'), [
                'use_existing_property' => true,
                'existing_property_id' => (string) $this->propertyB1->id,
                'title_en' => 'Cross Company Modification Attempt',
                'price_etb' => 7777777,
            ]);

        $response->assertStatus(403);
    }

    // =========================================================================
    // 4. COMPANY BRANCH MANAGEMENT TESTS
    // =========================================================================

    public function test_non_admin_cannot_create_company_branches(): void
    {
        $response = $this->actingAs($this->companyAgentA)
            ->post(route('company.branches.store', $this->companyA->id), [
                'branch_code' => 'BR-AGENT-NEW',
                'name_en' => 'Unauthorized Branch',
            ]);

        $response->assertStatus(403);
    }

    public function test_company_admin_can_create_company_branch(): void
    {
        $response = $this->actingAs($this->companyOwnerA)
            ->post(route('company.branches.store', $this->companyA->id), [
                'branch_code' => 'BR-HAWASSA',
                'name_en' => 'Hawassa Lakeview Branch',
                'is_active' => true,
            ]);

        $response->assertRedirect(route('company.branches.index', $this->companyA->id));

        $this->assertDatabaseHas('company_branches', [
            'company_id' => $this->companyA->id,
            'branch_code' => 'BR-HAWASSA',
            'name_en' => 'Hawassa Lakeview Branch',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'company.branch_created',
            'user_id' => $this->companyOwnerA->id,
        ]);
    }

    // =========================================================================
    // 5. CRM DASHBOARD AUTHORIZATION
    // =========================================================================

    public function test_crm_dashboard_allows_authorized_company_staff(): void
    {
        $response = $this->actingAs($this->companyAgentA)
            ->get(route('crm.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('CRM');
    }

    public function test_crm_dashboard_denies_unaffiliated_customer(): void
    {
        $response = $this->actingAs($this->unaffiliatedCustomer)
            ->get(route('crm.dashboard'));

        $response->assertStatus(403);
    }

    // =========================================================================
    // 6. FINANCIAL PAYOUT MAKER-CHECKER REGRESSION
    // =========================================================================

    public function test_maker_checker_payout_approval_remains_strictly_enforced(): void
    {
        $policyService = app(PayoutSecurityPolicyService::class);
        $policyService->setPolicy(
            newPolicy: PayoutApprovalPolicy::TwoPersonApproval,
            admin: $this->superAdmin,
            reason: 'Mandatory verification.'
        );

        $financeOfficer = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Officer Maker',
            'phone' => '+251911999111',
            'status' => 'active',
        ]);
        $financeOfficer->assignRoleBySlug('finance_officer');

        $host = Host::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $this->unaffiliatedCustomer->id,
            'display_name' => 'Host Regression User',
            'status' => 'verified',
        ]);

        $payout = HostPayout::query()->create([
            'uuid' => (string) Str::uuid(),
            'payout_reference' => 'PAY-REG-302',
            'host_id' => $host->id,
            'schedule_type' => 'weekly',
            'scheduled_for' => now(),
            'gross_revenue_etb' => 25000.00,
            'platform_deductions_etb' => 0.00,
            'adjustments_amount_etb' => 0.00,
            'net_payable_etb' => 25000.00,
            'currency' => 'ETB',
            'status' => PayoutStatus::AwaitingApproval,
            'initiated_by_user_id' => $financeOfficer->id,
            'submitted_by_user_id' => $financeOfficer->id,
            'approval_policy' => PayoutApprovalPolicy::TwoPersonApproval,
            'approval_policy_snapshot' => PayoutApprovalPolicy::TwoPersonApproval->value,
            'created_at' => now(),
        ]);

        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Separation of duties violation');

        $approveAction = app(ApproveOrRejectPayoutAction::class);
        $approveAction->approve(
            payout: $payout,
            approver: $financeOfficer,
            reason: 'Self-approval must fail.'
        );
    }

    // =========================================================================
    // Stage 3.2.2 Hardening Tests: AUDIT-02 through AUDIT-05
    // =========================================================================

    public function test_branch_deletion_is_blocked_when_active_invoices_exist(): void
    {
        Invoice::query()->create([
            'uuid' => (string) Str::uuid(),
            'invoice_number' => 'INV-TEST-001',
            'company_id' => $this->companyA->id,
            'branch_id' => $this->branchA2->id,
            'customer_user_id' => $this->unaffiliatedCustomer->id,
            'customer_name_snapshot' => $this->unaffiliatedCustomer->name,
            'customer_phone_snapshot' => $this->unaffiliatedCustomer->phone,
            'issuer_user_id' => $this->companyOwnerA->id,
            'invoice_type' => 'commission',
            'service_type' => 'commission',
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'currency' => 'ETB',
            'subtotal_amount_etb' => 5000.00,
            'tax_amount_etb' => 750.00,
            'total_amount_etb' => 5750.00,
            'paid_amount_etb' => 0.00,
            'outstanding_balance_etb' => 5750.00,
            'payment_status' => 'unpaid',
        ]);

        $response = $this->actingAs($this->companyOwnerA)
            ->delete(route('company.branches.destroy', [$this->companyA->id, $this->branchA2->id]));

        $response->assertSessionHasErrors('branch');
        $this->assertDatabaseHas('company_branches', ['id' => $this->branchA2->id]);
    }

    public function test_branch_deletion_is_blocked_when_active_maintenance_tickets_exist(): void
    {
        MaintenanceRequest::query()->create([
            'uuid' => (string) Str::uuid(),
            'ticket_code' => 'MNT-TEST-001',
            'company_id' => $this->companyA->id,
            'branch_id' => $this->branchA2->id,
            'property_id' => $this->propertyA1->id,
            'requester_user_id' => $this->unaffiliatedCustomer->id,
            'reported_by_user_id' => $this->unaffiliatedCustomer->id,
            'category' => MaintenanceCategory::Plumbing,
            'priority' => MaintenancePriority::Normal,
            'status' => MaintenanceStatus::InProgress,
            'title' => 'Burst pipe',
            'description' => 'Water leaking in kitchen',
        ]);

        $response = $this->actingAs($this->companyOwnerA)
            ->delete(route('company.branches.destroy', [$this->companyA->id, $this->branchA2->id]));

        $response->assertSessionHasErrors('branch');
        $this->assertDatabaseHas('company_branches', ['id' => $this->branchA2->id]);
    }

    public function test_branch_deletion_is_blocked_when_active_crm_leads_exist(): void
    {
        CrmLead::query()->create([
            'uuid' => (string) Str::uuid(),
            'lead_code' => 'LEAD-TEST-001',
            'company_id' => $this->companyA->id,
            'branch_id' => $this->branchA2->id,
            'agent_id' => $this->companyAgentA->id,
            'assigned_agent_id' => $this->companyAgentA->id,
            'client_name' => 'Prospective Buyer',
            'client_phone' => '+251911888123',
            'stage' => 'qualified',
        ]);

        $response = $this->actingAs($this->companyOwnerA)
            ->delete(route('company.branches.destroy', [$this->companyA->id, $this->branchA2->id]));

        $response->assertSessionHasErrors('branch');
        $this->assertDatabaseHas('company_branches', ['id' => $this->branchA2->id]);
    }

    public function test_branch_deletion_is_blocked_when_active_mandates_exist(): void
    {
        PropertyManagementMandate::query()->create([
            'uuid' => (string) Str::uuid(),
            'mandate_code' => 'MND-TEST-001',
            'company_id' => $this->companyA->id,
            'branch_id' => $this->branchA2->id,
            'property_id' => $this->propertyA1->id,
            'owner_user_id' => $this->companyOwnerA->id,
            'status' => 'active',
            'start_date' => now()->toDateString(),
            'management_fee_pct' => 10.00,
        ]);

        $response = $this->actingAs($this->companyOwnerA)
            ->delete(route('company.branches.destroy', [$this->companyA->id, $this->branchA2->id]));

        $response->assertSessionHasErrors('branch');
        $this->assertDatabaseHas('company_branches', ['id' => $this->branchA2->id]);
    }

    public function test_branch_can_be_deleted_when_no_active_records_or_memberships_exist(): void
    {
        $response = $this->actingAs($this->companyOwnerA)
            ->delete(route('company.branches.destroy', [$this->companyA->id, $this->branchA2->id]));

        $response->assertRedirect(route('company.branches.index', $this->companyA->id));
        $this->assertDatabaseMissing('company_branches', ['id' => $this->branchA2->id]);
    }

    public function test_authorized_company_member_can_create_virtual_tour_for_company_property(): void
    {
        $plan = SubscriptionPlan::query()->where('code', 'agent_pro')->firstOrFail();
        UserSubscription::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $this->companyOwnerA->id,
            'plan_id' => $plan->id,
            'status' => SubscriptionStatus::Active,
            'billing_cycle' => 'monthly',
            'price_etb' => 2000.00,
            'currency' => 'ETB',
            'starts_at' => now()->subDay(),
            'expires_at' => now()->addMonth(),
            'features_snapshot_json' => ['property.virtual_tours' => true],
        ]);

        $service = app(VirtualTourService::class);
        $tour = $service->createTour($this->companyAgentA, $this->propertyA1, [
            'title' => 'Penthouse 360 Walkthrough',
            'description' => 'Corporate property virtual tour created by agent.',
            'tour_type' => 'equirectangular_panorama',
            'is_published' => true,
        ]);

        $this->assertNotNull($tour);
        $this->assertSame($this->propertyA1->id, $tour->property_id);
        $this->assertSame($this->companyAgentA->id, $tour->created_by_user_id);
    }

    public function test_rental_application_access_and_review_granted_to_company_members(): void
    {
        $tenantProfile = TenantProfile::query()->firstOrCreate(
            ['user_id' => $this->unaffiliatedCustomer->id],
            [
                'uuid' => (string) Str::uuid(),
                'tenant_code' => 'TNT-'.Str::upper(Str::random(8)),
                'monthly_income_etb' => 75000.00,
            ]
        );

        $application = RentalApplication::query()->create([
            'uuid' => (string) Str::uuid(),
            'application_code' => 'APP-TEST-001',
            'property_id' => $this->propertyA1->id,
            'company_id' => $this->companyA->id,
            'landlord_id' => $this->companyOwnerA->id,
            'tenant_id' => $this->unaffiliatedCustomer->id,
            'tenant_profile_id' => $tenantProfile->id,
            'desired_move_in_date' => now()->addDays(14)->toDateString(),
            'proposed_monthly_rent_etb' => 45000.00,
            'monthly_income_etb' => 60000.00,
            'status' => RentalApplicationStatus::Submitted,
        ]);

        // Company Agent (member of companyA) can view application
        $viewResponse = $this->actingAs($this->companyAgentA)
            ->get(route('rental-applications.show', $application->uuid));
        $viewResponse->assertOk();

        // Unaffiliated customer (not tenant, landlord, or company member) gets 403
        $otherUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Stranger',
            'phone' => '+251911999777',
            'status' => 'active',
        ]);
        $unauthResponse = $this->actingAs($otherUser)
            ->get(route('rental-applications.show', $application->uuid));
        $unauthResponse->assertForbidden();

        // Company Agent can review and approve application
        $reviewResponse = $this->actingAs($this->companyAgentA)
            ->post(route('rental-applications.review', $application->uuid), [
                'decision' => 'approve',
                'notes' => 'Corporate agent approved credentials.',
            ]);
        $reviewResponse->assertRedirect(route('rental-applications.show', $application->uuid));
        $this->assertSame(RentalApplicationStatus::Approved, $application->fresh()->status);
    }

    public function test_unified_dashboard_aggregates_listings_for_company_staff_members(): void
    {
        $listingType = DB::table('listing_types')->where('code', 'SALE')->first()
            ?? DB::table('listing_types')->first();

        $listing = Listing::query()->create([
            'uuid' => (string) Str::uuid(),
            'listing_code' => 'LST-CORP-001',
            'slug' => 'listing-corp-001',
            'property_id' => $this->propertyA1->id,
            'company_id' => $this->companyA->id,
            'published_by_user_id' => $this->companyOwnerA->id,
            'listing_type_id' => $listingType->id,
            'transaction_mode' => 'buy',
            'price_etb' => 5000000.00,
            'status' => 'published',
        ]);

        // Acting as Company Agent (who does NOT own Company A, but has active membership)
        $response = $this->actingAs($this->companyAgentA)->get(route('dashboard', ['tab' => 'listings']));

        $response->assertOk();
        $response->assertSee($this->propertyA1->title_en);
    }
}
