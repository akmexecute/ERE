<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Company\Models\Company;
use App\Domains\Financial\Enums\PayoutApprovalPolicy;
use App\Domains\Financial\Enums\PayoutStatus;
use App\Domains\Financial\Models\HostPayout;
use App\Domains\Host\Models\Host;
use App\Domains\Property\Models\Property;
use App\Domains\User\Models\Role;
use App\Domains\User\Models\User;
use Database\Seeders\EthiopianLocationsSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Feature Test Suite for ERE Milestone 4:
 * Role-Based Dashboards, User Workspaces, and Platform Administration.
 */
final class RoleBasedDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected User $buyerUser;

    protected User $sellerUser;

    protected User $hostUser;

    protected User $agentUser;

    protected User $platformAdminUser;

    protected User $superAdminUser;

    protected User $financeUser;

    protected User $suspendedUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
        $this->seed(EthiopianLocationsSeeder::class);

        // 1. Regular Buyer
        $this->buyerUser = $this->createUser('Dawit Buyer', 'buyer@example.com', 'buyer', '+251911000001', 1);

        // 2. Property Owner / Seller
        $this->sellerUser = $this->createUser('Abebe Seller', 'seller@example.com', 'property_owner', '+251911000002', 2);

        // 3. Short-Stay Host
        $this->hostUser = $this->createUser('Sara Host', 'host@example.com', 'host', '+251911000003', 3);
        Host::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $this->hostUser->id,
            'status' => 'verified',
            'display_name' => 'Sara Host Stays',
            'commission_rate' => 0.10,
        ]);

        // 4. Licensed Real Estate Agent
        $this->agentUser = $this->createUser('Kebede Agent', 'agent@example.com', 'agent', '+251911000004', 4);

        // 5. Platform Admin
        $this->platformAdminUser = $this->createUser('Admin Platform', 'platform_admin@example.com', 'platform_admin', '+251911000005', 5);

        // 6. Super Admin
        $this->superAdminUser = $this->createUser('Admin Super', 'super_admin@example.com', 'super_admin', '+251911000006', 5);

        // 7. Finance Officer
        $this->financeUser = $this->createUser('Fin Officer', 'finance@example.com', 'finance_officer', '+251911000007', 4);
        $this->financeUser->givePermission('payouts.view');
        $this->financeUser->givePermission('payouts.approve');
        $this->financeUser->givePermission('payouts.policy.manage');

        // 8. Suspended User
        $this->suspendedUser = $this->createUser('Suspended User', 'suspended@example.com', 'platform_admin', '+251911000008', 1, 'suspended');
    }

    private function createUser(
        string $name,
        string $email,
        string $roleSlug,
        string $phone,
        int $verificationLevel = 1,
        string $status = 'active'
    ): User {
        /** @var User $user */
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'status' => $status,
            'verification_level' => $verificationLevel,
            'phone_verified_at' => now(),
            'national_id_number' => 'NID-'.random_int(100000, 999999),
            'identity_verified_at' => now(),
        ]);
        $user->assignRole($roleSlug);

        return $user;
    }

    /**
     * 1. Personal Unified Dashboard Access Tests
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $response = $this->get('/dashboard');
        $response->assertRedirect('/login');
    }

    public function test_authenticated_buyer_can_access_unified_dashboard(): void
    {
        $response = $this->actingAs($this->buyerUser)->get('/dashboard');

        $response->assertStatus(200);
        $response->assertSee('EthioProperty Workspace');
        $response->assertSee('Personal Workspace');
        $response->assertSee('Overview');
        $response->assertSee('My Listings');
        $response->assertSee($this->buyerUser->name);
        $response->assertViewHas('activeTab', 'overview');
        $response->assertSee('Your account at a glance');
        $response->assertSee('role="tablist"', false);
        $response->assertSee('aria-selected="true"', false);
        $response->assertSee('id="dashboard-panel-overview"', false);
    }

    public function test_unified_dashboard_tab_navigation(): void
    {
        $response = $this->actingAs($this->buyerUser)->get('/dashboard?tab=listings');
        $response->assertStatus(200);
        $response->assertSee('Commercial &amp; Property Listings', false);

        $responseStays = $this->actingAs($this->buyerUser)->get('/dashboard?tab=stays');
        $responseStays->assertStatus(200);
        $responseStays->assertSee('Start Hosting with ERE Short Stays', false);

        $responsePurchases = $this->actingAs($this->buyerUser)->get('/dashboard?tab=purchases');
        $responsePurchases->assertStatus(200);
        $responsePurchases->assertSee('Guest Stay Bookings', false);

        $responseProfile = $this->actingAs($this->buyerUser)->get('/dashboard?tab=profile');
        $responseProfile->assertStatus(200);
        $responseProfile->assertSee('Platform Trust &amp; Verification Level', false);
    }

    /**
     * 2. Seller Dashboard Tests
     */
    public function test_seller_can_access_seller_dashboard(): void
    {
        $response = $this->actingAs($this->sellerUser)->get('/seller/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Seller Operations &amp; Pipeline', false);
        $response->assertSee('Active Listings');
        $response->assertSee('Draft / Inactive');
        $response->assertSee('Total Inquiries');
    }

    /**
     * 3. Host Dashboard Tests
     */
    public function test_host_can_access_host_dashboard(): void
    {
        $response = $this->actingAs($this->hostUser)->get('/host/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Host Management &amp; Stays', false);
        $response->assertSee('Housekeeping');
    }

    public function test_non_host_user_is_denied_access_to_host_dashboard(): void
    {
        $response = $this->actingAs($this->buyerUser)->get('/host/dashboard');
        $response->assertStatus(403);
    }

    /**
     * 4. Agent CRM Pipeline Tests
     */
    public function test_licensed_agent_can_access_crm_dashboard(): void
    {
        $response = $this->actingAs($this->agentUser)->get('/crm/dashboard');

        $response->assertStatus(200);
        $response->assertSee('Agent CRM &amp; Negotiation Room', false);
        $response->assertSee('Operational Branch');
    }

    public function test_ordinary_buyer_is_denied_crm_dashboard(): void
    {
        $response = $this->actingAs($this->buyerUser)->get('/crm/dashboard');
        $response->assertStatus(403);
    }

    /**
     * 5. Platform Admin Intelligence Center Tests
     */
    public function test_platform_admin_can_access_admin_dashboard(): void
    {
        $response = $this->actingAs($this->platformAdminUser)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('National Admin &amp; Market Intelligence Center', false);
        $response->assertSee('Total Users');
        $response->assertSee('Master Properties');
        $response->assertSee('Active Listings');
        $response->assertSee('Moderation Queue');
    }

    public function test_super_admin_sees_rbac_workbench_action(): void
    {
        $response = $this->actingAs($this->superAdminUser)->get('/admin/dashboard');

        $response->assertStatus(200);
        $response->assertSee('RBAC Workbench');
    }

    public function test_regular_user_cannot_access_admin_dashboard(): void
    {
        $response = $this->actingAs($this->buyerUser)->get('/admin/dashboard');
        $response->assertStatus(403);
    }

    /**
     * 6. Financial Payout Console & 4-Eyes Governance Tests
     */
    public function test_finance_officer_can_access_payout_console(): void
    {
        $response = $this->actingAs($this->financeUser)->get('/payouts');

        $response->assertStatus(200);
        $response->assertSee('Host &amp; Landlord Payout Console', false);
        $response->assertSee('Security Policy');
    }

    public function test_unauthorized_user_cannot_access_payout_console(): void
    {
        $response = $this->actingAs($this->buyerUser)->get('/payouts');
        $response->assertStatus(403);
    }

    public function test_maker_checker_approval_prevents_initiator_self_approval(): void
    {
        // Two-person approval policy requires that initiator cannot approve their own payout
        $initiator = $this->financeUser;
        $otherApprover = $this->createUser('Fin Manager 2', 'mgr2@example.com', 'finance_manager', '+251911000099', 4);
        $otherApprover->givePermission('payouts.approve');

        $payout = HostPayout::create([
            'uuid' => (string) Str::uuid(),
            'host_id' => Host::first()->id,
            'booking_id' => null,
            'payout_reference' => 'PO-TEST-001',
            'schedule_type' => 'after_checkin',
            'status' => PayoutStatus::AwaitingApproval,
            'gross_revenue_etb' => 50000.00,
            'platform_deductions_etb' => 5000.00,
            'net_payable_etb' => 45000.00,
            'currency' => 'ETB',
            'initiated_by_user_id' => $initiator->id,
            'approval_policy' => PayoutApprovalPolicy::TwoPersonApproval,
            'approval_policy_snapshot' => 'two_person_approval',
            'approval_policy_version' => 1,
            'scheduled_for' => now(),
        ]);

        // 1. Initiator cannot approve under two-person policy
        $responseInitiator = $this->actingAs($initiator)->postJson("/payouts/{$payout->uuid}/approve");
        $responseInitiator->assertStatus(422);
        $this->assertFalse($responseInitiator->json('success'));

        // Fresh check: payout is still not approved by initiator
        $payout->refresh();
        $this->assertNotEquals($initiator->id, $payout->approved_by_user_id);
        $this->assertEquals(PayoutStatus::AwaitingApproval, $payout->status);

        // 2. Distinct second approver can approve
        $responseApprover = $this->actingAs($otherApprover)->postJson("/payouts/{$payout->uuid}/approve");
        $responseApprover->assertStatus(200);
        $this->assertTrue($responseApprover->json('success'));

        $payout->refresh();
        $this->assertEquals(PayoutStatus::Approved, $payout->status);
        $this->assertEquals($otherApprover->id, $payout->approved_by_user_id);
    }

    /**
     * 7. Multi-Tenant Organization & Branch Isolation Tests
     */
    public function test_company_members_view_enforces_membership(): void
    {
        $companyA = Company::create([
            'uuid' => (string) Str::uuid(),
            'legal_name' => 'Abyssinia Real Estate PLC',
            'company_type' => 'developer',
            'owner_user_id' => $this->agentUser->id,
            'status' => 'verified',
        ]);

        $companyB = Company::create([
            'uuid' => (string) Str::uuid(),
            'legal_name' => 'Rift Valley Properties',
            'company_type' => 'agency',
            'owner_user_id' => $this->sellerUser->id,
            'status' => 'verified',
        ]);

        // Agent owns Company A -> can access Company A members
        $responseA = $this->actingAs($this->agentUser)->get("/company/{$companyA->id}/members");
        $responseA->assertStatus(200);
        $responseA->assertSee('Abyssinia Real Estate PLC');

        // Agent is NOT a member of Company B -> denied access to Company B members
        $responseB = $this->actingAs($this->agentUser)->get("/company/{$companyB->id}/members");
        $responseB->assertStatus(403);
    }

    /**
     * 8. Suspended / Inactive Account Security
     */
    public function test_suspended_account_has_no_permissions(): void
    {
        $this->assertFalse($this->suspendedUser->hasPermission('users.manage'));
        $this->assertFalse($this->suspendedUser->hasPermission('payouts.approve'));

        $response = $this->actingAs($this->suspendedUser)->get('/admin/dashboard');
        // Suspended users should be denied
        $this->assertTrue(in_array($response->status(), [403, 302]));
    }

    /**
     * 9. Trilingual Localization in Dashboard
     */
    public function test_dashboard_renders_in_all_three_languages(): void
    {
        // 1. English
        $responseEn = $this->actingAs($this->buyerUser)->get('/dashboard?lang=en');
        $responseEn->assertStatus(200);
        $responseEn->assertSee('EthioProperty Workspace');
        $responseEn->assertSee('Personal Workspace');

        // 2. Amharic
        $responseAm = $this->actingAs($this->buyerUser)->get('/dashboard?lang=am');
        $responseAm->assertStatus(200);
        $responseAm->assertSee('የኢትዮ ፕሮፐርቲ የሥራ ቦታ');
        $responseAm->assertSee('የግል የሥራ ቦታ');

        // 3. Afaan Oromo
        $responseOm = $this->actingAs($this->buyerUser)->get('/dashboard?lang=om');
        $responseOm->assertStatus(200);
        $responseOm->assertSee('Bakka Hojii EthioProperty');
        $responseOm->assertSee('Bakka Hojii Dhuunfaa');
    }

    /**
     * 10. Shared ERE Dashboard Blade Components
     */
    public function test_stat_card_component_renders(): void
    {
        $rendered = Blade::render('<x-ere.stat-card title="Active Listings" value="42" subtext="Live on marketplace" badge="Published" badgeVariant="success" />');

        $this->assertStringContainsString('Active Listings', $rendered);
        $this->assertStringContainsString('42', $rendered);
        $this->assertStringContainsString('Live on marketplace', $rendered);
        $this->assertStringContainsString('Published', $rendered);
    }

    public function test_data_table_component_renders(): void
    {
        $rendered = Blade::render('<x-ere.data-table :headers="[\'Code\', \'Price\']"><tr><td>#001</td><td>ETB 5M</td></tr></x-ere.data-table>');

        $this->assertStringContainsString('Code', $rendered);
        $this->assertStringContainsString('Price', $rendered);
        $this->assertStringContainsString('#001', $rendered);
        $this->assertStringContainsString('ETB 5M', $rendered);
    }

    public function test_filter_bar_component_renders(): void
    {
        $rendered = Blade::render('<x-ere.filter-bar action="/search" resetUrl="/search"><input name="q" value="Bole" /></x-ere.filter-bar>');

        $this->assertStringContainsString('action="/search"', $rendered);
        $this->assertStringContainsString('value="Bole"', $rendered);
    }

    public function test_activity_feed_component_renders(): void
    {
        $rendered = Blade::render('<x-ere.activity-feed title="Audit History" badge="Immutable"><div>Action: login</div></x-ere.activity-feed>');

        $this->assertStringContainsString('Audit History', $rendered);
        $this->assertStringContainsString('Immutable', $rendered);
        $this->assertStringContainsString('Action: login', $rendered);
    }
}
