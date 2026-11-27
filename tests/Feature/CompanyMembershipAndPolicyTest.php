<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Company\Models\Company;
use App\Domains\Company\Models\CompanyBranch;
use App\Domains\Company\Models\CompanyMembership;
use App\Domains\Company\Services\CompanyMembershipService;
use App\Domains\CRM\Models\CrmLead;
use App\Domains\Financial\Actions\ApproveOrRejectPayoutAction;
use App\Domains\Financial\Enums\PayoutApprovalPolicy;
use App\Domains\Financial\Enums\PayoutStatus;
use App\Domains\Financial\Models\HostPayout;
use App\Domains\Financial\Services\PayoutSecurityPolicyService;
use App\Domains\Host\Models\Host;
use App\Domains\Invoice\Models\Invoice;
use App\Domains\Maintenance\Models\MaintenanceRequest;
use App\Domains\Portfolio\Services\MultiTenantOrganizationGuard;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\User\Models\Role;
use App\Domains\User\Models\User;
use Database\Seeders\EthiopianTaxRulesSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacCompanyRoleSeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Tests\TestCase;

final class CompanyMembershipAndPolicyTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $platformAdmin;

    private User $companyOwnerA;

    private User $companyOwnerB;

    private User $multiCompanyUser;

    private User $branchManagerA;

    private User $unaffiliatedUser;

    private User $suspendedUser;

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

        $this->membershipService = app(CompanyMembershipService::class);

        // 1. Root Administrators
        $this->superAdmin = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Super Administrator',
            'phone' => '+251911000001',
            'email' => 'superadmin@ere.test',
            'status' => 'active',
        ]);
        $this->superAdmin->assignRoleBySlug('super_admin');

        $this->platformAdmin = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Platform Administrator',
            'phone' => '+251911000002',
            'email' => 'platformadmin@ere.test',
            'status' => 'active',
        ]);
        $this->platformAdmin->assignRoleBySlug('platform_admin');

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

        // 3. Multi-Company User
        $this->multiCompanyUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Abebe Multi-Company',
            'phone' => '+251911000030',
            'email' => 'abebe@ere.test',
            'status' => 'active',
        ]);

        // 4. Branch Manager A
        $this->branchManagerA = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Branch Manager A',
            'phone' => '+251911000040',
            'email' => 'manager_a@ere.test',
            'status' => 'active',
        ]);

        // 5. Unaffiliated and Suspended Users
        $this->unaffiliatedUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Unaffiliated Customer',
            'phone' => '+251911000050',
            'email' => 'unaffiliated@ere.test',
            'status' => 'active',
        ]);
        $this->unaffiliatedUser->assignRoleBySlug('buyer');

        $this->suspendedUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Suspended Member',
            'phone' => '+251911000060',
            'email' => 'suspended@ere.test',
            'status' => 'suspended',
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

        // Create Properties
        $catId = PropertyCategory::query()->value('id');
        $typeId = PropertyType::query()->value('id');

        $this->propertyA1 = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-AA-ABY-001',
            'owner_id' => $this->companyOwnerA->id,
            'company_id' => $this->companyA->id,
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
            'category_id' => $catId,
            'property_type_id' => $typeId,
            'title_en' => 'Sheger Commercial Office',
            'status' => 'available',
        ]);
    }

    // =========================================================================
    // 1. MULTI-COMPANY MEMBERSHIP & ROLE TESTS
    // =========================================================================

    public function test_user_can_belong_to_multiple_companies_with_different_roles(): void
    {
        // Add Abebe to Company A as company_admin
        $membershipA = $this->membershipService->addMember(
            actor: $this->companyOwnerA,
            company: $this->companyA,
            targetUser: $this->multiCompanyUser,
            role: 'company_admin',
            primaryBranchId: null,
            reason: 'Appointed as Chief Operating Officer for Company A.'
        );

        // Add Abebe to Company B as branch_manager
        $membershipB = $this->membershipService->addMember(
            actor: $this->companyOwnerB,
            company: $this->companyB,
            targetUser: $this->multiCompanyUser,
            role: 'branch_manager',
            primaryBranchId: $this->branchB1->id,
            reason: 'Assigned as Branch Manager for Sheger HQ.'
        );

        $this->assertTrue($membershipA->isActive());
        $this->assertTrue($membershipB->isActive());

        // Check roles differ per company
        $this->assertTrue($this->multiCompanyUser->hasCompanyRole($this->companyA, 'company_admin'));
        $this->assertFalse($this->multiCompanyUser->hasCompanyRole($this->companyA, 'branch_manager'));

        $this->assertTrue($this->multiCompanyUser->hasCompanyRole($this->companyB, 'branch_manager'));
        $this->assertFalse($this->multiCompanyUser->hasCompanyRole($this->companyB, 'company_admin'));

        // Crucial: Global roles are NOT polluted!
        $this->assertFalse($this->multiCompanyUser->hasRole('company_admin'));
        $this->assertFalse($this->multiCompanyUser->hasRole('super_admin'));
        $this->assertFalse($this->multiCompanyUser->hasRole('platform_admin'));

        // Both companies resolved in MultiTenantOrganizationGuard
        $companyIds = MultiTenantOrganizationGuard::resolveActorCompanyIds($this->multiCompanyUser);
        $this->assertContains($this->companyA->id, $companyIds);
        $this->assertContains($this->companyB->id, $companyIds);
    }

    public function test_duplicate_active_membership_in_same_company_is_rejected(): void
    {
        $this->membershipService->addMember(
            actor: $this->companyOwnerA,
            company: $this->companyA,
            targetUser: $this->multiCompanyUser,
            role: 'company_agent',
            reason: 'Initial agent assignment.'
        );

        $this->expectException(ValidationException::class);

        $this->membershipService->addMember(
            actor: $this->companyOwnerA,
            company: $this->companyA,
            targetUser: $this->multiCompanyUser,
            role: 'company_admin',
            reason: 'Duplicate assignment attempt.'
        );
    }

    public function test_suspended_membership_blocks_company_access_immediately(): void
    {
        $membership = $this->membershipService->addMember(
            actor: $this->companyOwnerA,
            company: $this->companyA,
            targetUser: $this->multiCompanyUser,
            role: 'company_admin',
            reason: 'Initial onboarding.'
        );

        $this->assertTrue($this->multiCompanyUser->hasCompanyPermission($this->companyA, 'property.create'));

        // Suspend membership
        $this->membershipService->suspendMembership(
            actor: $this->companyOwnerA,
            membership: $membership,
            reason: 'Under administrative compliance review.'
        );

        $membership->refresh();
        $this->assertTrue($membership->isSuspended());
        $this->assertFalse($this->multiCompanyUser->hasCompanyPermission($this->companyA, 'property.create'));
        $this->assertFalse($this->multiCompanyUser->hasCompanyRole($this->companyA, 'company_admin'));

        // MultiTenantOrganizationGuard excludes company when membership suspended
        $activeCompanyIds = MultiTenantOrganizationGuard::resolveActorCompanyIds($this->multiCompanyUser);
        $this->assertNotContains($this->companyA->id, $activeCompanyIds);
    }

    public function test_revoked_membership_permanently_blocks_access(): void
    {
        $membership = $this->membershipService->addMember(
            actor: $this->companyOwnerA,
            company: $this->companyA,
            targetUser: $this->multiCompanyUser,
            role: 'company_agent',
            reason: 'Initial agent hire.'
        );

        $this->membershipService->revokeMembership(
            actor: $this->companyOwnerA,
            membership: $membership,
            reason: 'Resigned from company employment.'
        );

        $membership->refresh();
        $this->assertTrue($membership->isRevoked());
        $this->assertFalse($this->multiCompanyUser->hasCompanyPermission($this->companyA, 'property.view'));
    }

    public function test_company_admin_cannot_assign_platform_roles(): void
    {
        $this->expectException(ValidationException::class);

        // Attempt to assign global super_admin role as company membership role
        $this->membershipService->addMember(
            actor: $this->companyOwnerA,
            company: $this->companyA,
            targetUser: $this->multiCompanyUser,
            role: 'super_admin',
            reason: 'Unauthorized elevation attempt.'
        );
    }

    public function test_member_cannot_modify_or_elevate_their_own_role(): void
    {
        $membership = $this->membershipService->addMember(
            actor: $this->companyOwnerA,
            company: $this->companyA,
            targetUser: $this->multiCompanyUser,
            role: 'company_agent',
            reason: 'Hired as agent.'
        );

        $this->expectException(AccessDeniedHttpException::class);

        // Abebe attempts to self-promote to company_admin
        $this->membershipService->updateMemberRole(
            actor: $this->multiCompanyUser,
            membership: $membership,
            role: 'company_admin',
            reason: 'Self-promotion attempt.'
        );
    }

    public function test_company_owner_cannot_be_suspended_or_revoked_from_membership(): void
    {
        $ownerMembership = CompanyMembership::query()
            ->where('company_id', $this->companyA->id)
            ->where('user_id', $this->companyOwnerA->id)
            ->firstOrFail();

        $this->expectException(ValidationException::class);

        $this->membershipService->suspendMembership(
            actor: $this->superAdmin,
            membership: $ownerMembership,
            reason: 'Attempt to suspend direct owner.'
        );
    }

    // =========================================================================
    // 2. COMPANY & BRANCH ISOLATION TESTS
    // =========================================================================

    public function test_cross_company_resource_isolation_fails_closed(): void
    {
        // Member only in Company A
        $this->membershipService->addMember(
            actor: $this->companyOwnerA,
            company: $this->companyA,
            targetUser: $this->multiCompanyUser,
            role: 'company_admin',
            reason: 'Company A administrator.'
        );

        // Can access Company A property
        $this->assertTrue(MultiTenantOrganizationGuard::canAccess($this->multiCompanyUser, $this->propertyA1));

        // CANNOT access Company B property
        $this->assertFalse(MultiTenantOrganizationGuard::canAccess($this->multiCompanyUser, $this->propertyB1));

        // Policy denies update to Company B property
        $this->assertFalse(Gate::forUser($this->multiCompanyUser)->allows('update', $this->propertyB1));
    }

    public function test_branch_manager_isolated_to_assigned_branch(): void
    {
        // Assign manager to Branch A1
        $membership = $this->membershipService->addMember(
            actor: $this->companyOwnerA,
            company: $this->companyA,
            targetUser: $this->branchManagerA,
            role: 'branch_manager',
            primaryBranchId: $this->branchA1->id,
            reason: 'HQ branch manager.'
        );

        $this->assertTrue($membership->hasBranchAccess($this->branchA1->id));
        $this->assertFalse($membership->hasBranchAccess($this->branchA2->id));

        // Branch policy check
        $this->assertTrue(Gate::forUser($this->branchManagerA)->allows('update', $this->branchA1));
        $this->assertFalse(Gate::forUser($this->branchManagerA)->allows('update', $this->branchA2));
    }

    public function test_company_a_admin_cannot_manage_company_b_members(): void
    {
        $this->membershipService->addMember(
            actor: $this->companyOwnerA,
            company: $this->companyA,
            targetUser: $this->multiCompanyUser,
            role: 'company_admin',
            reason: 'Company A admin.'
        );

        $this->expectException(AccessDeniedHttpException::class);

        // Company A admin attempts to add member to Company B
        $this->membershipService->addMember(
            actor: $this->multiCompanyUser,
            company: $this->companyB,
            targetUser: $this->unaffiliatedUser,
            role: 'company_agent',
            reason: 'Cross-company intrusion attempt.'
        );
    }

    // =========================================================================
    // 3. LARAVEL POLICIES TESTS
    // =========================================================================

    public function test_company_policy_evaluates_correctly(): void
    {
        $this->assertTrue(Gate::forUser($this->superAdmin)->allows('view', $this->companyA));
        $this->assertTrue(Gate::forUser($this->companyOwnerA)->allows('update', $this->companyA));
        $this->assertTrue(Gate::forUser($this->companyOwnerA)->allows('manageMembers', $this->companyA));

        // Unaffiliated user denied
        $this->assertFalse(Gate::forUser($this->unaffiliatedUser)->allows('update', $this->companyA));
        $this->assertFalse(Gate::forUser($this->unaffiliatedUser)->allows('manageMembers', $this->companyA));

        // Suspended user denied all
        $this->assertFalse(Gate::forUser($this->suspendedUser)->allows('view', $this->companyA));
        $this->assertFalse(Gate::forUser($this->suspendedUser)->allows('update', $this->companyA));
    }

    public function test_property_policy_protects_company_and_individual_properties(): void
    {
        $this->membershipService->addMember(
            actor: $this->companyOwnerA,
            company: $this->companyA,
            targetUser: $this->multiCompanyUser,
            role: 'company_agent',
            reason: 'Agent role grants property.update.'
        );

        // Can update Company A property
        $this->assertTrue(Gate::forUser($this->multiCompanyUser)->allows('update', $this->propertyA1));

        // Cannot update Company B property
        $this->assertFalse(Gate::forUser($this->multiCompanyUser)->allows('update', $this->propertyB1));

        // Suspended user cannot update any property
        $this->assertFalse(Gate::forUser($this->suspendedUser)->allows('update', $this->propertyA1));
    }

    public function test_crm_lead_policy_restricts_cross_company_leads(): void
    {
        $leadA = CrmLead::query()->create([
            'uuid' => (string) Str::uuid(),
            'lead_code' => 'LEAD-A-001',
            'company_id' => $this->companyA->id,
            'branch_id' => $this->branchA1->id,
            'agent_id' => $this->companyOwnerA->id,
            'assigned_agent_id' => $this->companyOwnerA->id,
            'client_name' => 'Client Alpha',
            'client_phone' => '+251911999888',
        ]);

        $this->membershipService->addMember(
            actor: $this->companyOwnerA,
            company: $this->companyA,
            targetUser: $this->multiCompanyUser,
            role: 'company_admin',
            reason: 'Company admin.'
        );

        $this->assertTrue(Gate::forUser($this->multiCompanyUser)->allows('view', $leadA));

        // Company B owner cannot view Company A lead
        $this->assertFalse(Gate::forUser($this->companyOwnerB)->allows('view', $leadA));
    }

    public function test_maintenance_request_policy_enforces_company_scope(): void
    {
        $ticketA = MaintenanceRequest::query()->create([
            'uuid' => (string) Str::uuid(),
            'ticket_code' => 'MNT-A-001',
            'property_id' => $this->propertyA1->id,
            'company_id' => $this->companyA->id,
            'branch_id' => $this->branchA1->id,
            'reported_by_user_id' => $this->companyOwnerA->id,
            'category' => 'plumbing',
            'priority' => 'normal',
            'title' => 'Pipe leak in bathroom',
            'description' => 'Fix leaking valve',
            'status' => 'open',
        ]);

        $this->membershipService->addMember(
            actor: $this->companyOwnerA,
            company: $this->companyA,
            targetUser: $this->multiCompanyUser,
            role: 'maintenance_staff',
            reason: 'Maintenance staff.'
        );

        $this->assertTrue(Gate::forUser($this->multiCompanyUser)->allows('view', $ticketA));
        $this->assertTrue(Gate::forUser($this->multiCompanyUser)->allows('update', $ticketA));

        // Company B user cannot view Company A ticket
        $this->assertFalse(Gate::forUser($this->companyOwnerB)->allows('view', $ticketA));
    }

    public function test_invoice_policy_enforces_company_accounting_permissions(): void
    {
        $invoiceA = Invoice::query()->create([
            'uuid' => (string) Str::uuid(),
            'invoice_number' => 'INV-2026-0001',
            'company_id' => $this->companyA->id,
            'branch_id' => $this->branchA1->id,
            'customer_user_id' => $this->unaffiliatedUser->id,
            'customer_name_snapshot' => $this->unaffiliatedUser->name,
            'customer_phone_snapshot' => $this->unaffiliatedUser->phone,
            'issue_date' => now()->toDateString(),
            'due_date' => now()->addDays(30)->toDateString(),
            'currency' => 'ETB',
            'subtotal_amount_etb' => 10000.00,
            'vat_rate_pct' => 15.00,
            'vat_amount_etb' => 1500.00,
            'total_amount_etb' => 11500.00,
            'outstanding_balance_etb' => 11500.00,
            'payment_status' => 'unpaid',
            'service_type' => 'commission',
        ]);

        // Customer can always view their own invoice
        $this->assertTrue(Gate::forUser($this->unaffiliatedUser)->allows('view', $invoiceA));

        // Customer CANNOT void their own invoice
        $this->assertFalse(Gate::forUser($this->unaffiliatedUser)->allows('void', $invoiceA));

        // Add accountant to Company A
        $this->membershipService->addMember(
            actor: $this->companyOwnerA,
            company: $this->companyA,
            targetUser: $this->multiCompanyUser,
            role: 'company_accountant',
            reason: 'Finance accountant.'
        );

        $this->assertTrue(Gate::forUser($this->multiCompanyUser)->allows('view', $invoiceA));
        $this->assertTrue(Gate::forUser($this->multiCompanyUser)->allows('void', $invoiceA));

        // Company B cannot view or void Company A invoice
        $this->assertFalse(Gate::forUser($this->companyOwnerB)->allows('view', $invoiceA));
        $this->assertFalse(Gate::forUser($this->companyOwnerB)->allows('void', $invoiceA));
    }

    // =========================================================================
    // 4. HTTP CONTROLLER & UI TESTS
    // =========================================================================

    public function test_company_members_index_view_renders_for_authorized_manager(): void
    {
        $response = $this->actingAs($this->companyOwnerA)
            ->get(route('company.members.index', $this->companyA->id));

        $response->assertStatus(200);
        $response->assertSee('Abyssinia Real Estate PLC');
        $response->assertSee('Add member');
    }

    public function test_unauthorized_user_cannot_access_company_members_index(): void
    {
        $response = $this->actingAs($this->unaffiliatedUser)
            ->get(route('company.members.index', $this->companyA->id));

        $response->assertStatus(403);
    }

    public function test_add_member_via_http_post_creates_membership_and_audit_log(): void
    {
        $response = $this->actingAs($this->companyOwnerA)
            ->post(route('company.members.store', $this->companyA->id), [
                'user_identifier' => $this->multiCompanyUser->phone,
                'role_slug' => 'company_agent',
                'branch_id' => $this->branchA1->id,
                'reason' => 'Appointed as senior real estate agent.',
            ]);

        $response->assertRedirect(route('company.members.index', $this->companyA->id));
        $response->assertSessionHas('status');

        $this->assertDatabaseHas('company_memberships', [
            'company_id' => $this->companyA->id,
            'user_id' => $this->multiCompanyUser->id,
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'company.member_added',
            'user_id' => $this->companyOwnerA->id,
        ]);
    }

    // =========================================================================
    // 5. FINANCIAL PAYOUT & MAKER-CHECKER SECURITY REGRESSION
    // =========================================================================

    public function test_financial_payout_maker_checker_remains_strictly_enforced(): void
    {
        $policyService = app(PayoutSecurityPolicyService::class);
        $policyService->setPolicy(
            newPolicy: PayoutApprovalPolicy::TwoPersonApproval,
            admin: $this->superAdmin,
            reason: 'Mandatory two-person maker-checker policy verification.'
        );

        $financeOfficer = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Finance Officer Maker',
            'phone' => '+251911000991',
            'status' => 'active',
        ]);
        $financeOfficer->assignRoleBySlug('finance_officer');

        $financeManager = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Finance Manager Checker',
            'phone' => '+251911000992',
            'status' => 'active',
        ]);
        $financeManager->assignRoleBySlug('finance_manager');

        $host = Host::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $this->unaffiliatedUser->id,
            'display_name' => 'Host Test User',
            'status' => 'verified',
        ]);

        $payout = HostPayout::query()->create([
            'uuid' => (string) Str::uuid(),
            'payout_reference' => 'PAY-REG-001',
            'host_id' => $host->id,
            'schedule_type' => 'weekly',
            'scheduled_for' => now(),
            'gross_revenue_etb' => 50000.00,
            'platform_deductions_etb' => 0.00,
            'adjustments_amount_etb' => 0.00,
            'net_payable_etb' => 50000.00,
            'currency' => 'ETB',
            'status' => PayoutStatus::AwaitingApproval,
            'initiated_by_user_id' => $financeOfficer->id,
            'submitted_by_user_id' => $financeOfficer->id,
            'approval_policy' => PayoutApprovalPolicy::TwoPersonApproval,
            'approval_policy_snapshot' => PayoutApprovalPolicy::TwoPersonApproval->value,
            'created_at' => now(),
        ]);

        // 1. Initiator cannot approve their own payout
        $this->expectException(\DomainException::class);
        $this->expectExceptionMessage('Separation of duties violation');

        $approveAction = app(ApproveOrRejectPayoutAction::class);
        $approveAction->approve(
            payout: $payout,
            approver: $financeOfficer,
            reason: 'Self-approval attempt must fail.'
        );
    }
}
