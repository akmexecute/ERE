<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Administration\Models\AuditLog;
use App\Domains\User\Models\Permission;
use App\Domains\User\Models\Role;
use App\Domains\User\Models\User;
use Database\Seeders\EthiopianLocationsSeeder;
use Database\Seeders\EthiopianTaxRulesSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Database\Seeders\SubscriptionFeatureSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class RbacWorkbenchTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $platformAdmin;

    private User $financeManager;

    private User $financeOfficer;

    private User $moderator;

    private User $buyer;

    private User $tenant;

    private User $host;

    private User $propertyOwner;

    private User $staffCandidate;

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
            'name' => 'Root Super Admin',
            'phone' => '+251911001001',
            'status' => 'active',
        ]);
        $this->superAdmin->assignRoleBySlug('super_admin');

        $this->platformAdmin = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Platform Admin',
            'phone' => '+251911001002',
            'status' => 'active',
        ]);
        $this->platformAdmin->assignRoleBySlug('platform_admin');

        $this->financeManager = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Finance Manager',
            'phone' => '+251911001003',
            'status' => 'active',
        ]);
        $this->financeManager->assignRoleBySlug('finance_manager');

        $this->financeOfficer = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Finance Officer',
            'phone' => '+251911001004',
            'status' => 'active',
        ]);
        $this->financeOfficer->assignRoleBySlug('finance_officer');

        $this->moderator = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Content Moderator',
            'phone' => '+251911001005',
            'status' => 'active',
        ]);
        $this->moderator->assignRoleBySlug('moderator');

        $this->buyer = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Customer Buyer',
            'phone' => '+251911001006',
            'status' => 'active',
        ]);
        $this->buyer->assignRoleBySlug('buyer');

        $this->tenant = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Customer Tenant',
            'phone' => '+251911001007',
            'status' => 'active',
        ]);
        $this->tenant->assignRoleBySlug('tenant');

        $this->host = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Short Stay Host',
            'phone' => '+251911001008',
            'status' => 'active',
        ]);
        $this->host->assignRoleBySlug('host');

        $this->propertyOwner = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Property Owner',
            'phone' => '+251911001009',
            'status' => 'active',
        ]);
        $this->propertyOwner->assignRoleBySlug('property_owner');

        $this->staffCandidate = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Dawit Staff Candidate',
            'phone' => '+251911001010',
            'status' => 'active',
        ]);
    }

    // =========================================================================
    // A. Workbench Access & Authorization Tests
    // =========================================================================

    public function test_guest_is_redirected_from_workbench(): void
    {
        $response = $this->get('/admin/rbac');
        $response->assertRedirect('/login');
    }

    public function test_non_super_admin_roles_receive_forbidden_403(): void
    {
        $forbiddenUsers = [
            $this->buyer,
            $this->tenant,
            $this->propertyOwner,
            $this->host,
            $this->financeOfficer,
            $this->financeManager,
            $this->moderator,
            $this->platformAdmin, // Platform Admin receives 403 as mandated by Section 4.A
        ];

        foreach ($forbiddenUsers as $user) {
            $this->actingAs($user)->get('/admin/rbac')->assertStatus(403);
            $this->actingAs($user)->get('/admin/rbac/roles')->assertStatus(403);
            $this->actingAs($user)->get('/admin/rbac/permissions')->assertStatus(403);
            $this->actingAs($user)->get('/admin/rbac/staff')->assertStatus(403);
            $this->actingAs($user)->get('/admin/rbac/audit')->assertStatus(403);
        }
    }

    public function test_active_super_admin_can_access_workbench_endpoints(): void
    {
        $this->actingAs($this->superAdmin)->get('/admin/rbac')->assertStatus(200);
        $this->actingAs($this->superAdmin)->get('/admin/rbac/roles')->assertStatus(200);
        $this->actingAs($this->superAdmin)->get('/admin/rbac/permissions')->assertStatus(200);
        $this->actingAs($this->superAdmin)->get('/admin/rbac/staff')->assertStatus(200);
        $this->actingAs($this->superAdmin)->get('/admin/rbac/audit')->assertStatus(200);
    }

    public function test_suspended_super_admin_is_denied_access(): void
    {
        $suspendedSuperAdmin = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Suspended Admin',
            'phone' => '+251911999888',
            'status' => 'suspended',
        ]);
        $suspendedSuperAdmin->assignRoleBySlug('super_admin');

        $this->actingAs($suspendedSuperAdmin)->getJson('/admin/rbac')->assertStatus(403);
        $this->actingAs($suspendedSuperAdmin)->getJson('/admin/rbac/roles')->assertStatus(403);
    }

    // =========================================================================
    // B. Role Directory Tests
    // =========================================================================

    public function test_role_directory_lists_all_15_official_roles(): void
    {
        $response = $this->actingAs($this->superAdmin)->getJson('/admin/rbac/roles');
        $response->assertStatus(200);

        $roles = $response->json('roles');
        $this->assertCount(15, $roles);

        $slugs = collect($roles)->pluck('slug')->all();
        $this->assertContains('super_admin', $slugs);
        $this->assertContains('platform_admin', $slugs);
        $this->assertContains('property_admin', $slugs);
        $this->assertContains('moderator', $slugs);
        $this->assertContains('verification_officer', $slugs);
        $this->assertContains('finance_manager', $slugs);
        $this->assertContains('finance_officer', $slugs);
        $this->assertContains('customer_support', $slugs);
        $this->assertContains('agent', $slugs);
        $this->assertContains('buyer', $slugs);
        $this->assertContains('developer', $slugs);
        $this->assertContains('host', $slugs);
        $this->assertContains('property_owner', $slugs);
        $this->assertContains('tenant', $slugs);
        $this->assertContains('investor', $slugs);
    }

    public function test_role_details_displays_mapped_permissions(): void
    {
        $moderatorRole = Role::query()->where('slug', 'moderator')->firstOrFail();

        $response = $this->actingAs($this->superAdmin)->getJson("/admin/rbac/roles/{$moderatorRole->id}");
        $response->assertStatus(200);

        $data = $response->json();
        $this->assertSame('moderator', $data['role']['slug']);
        $this->assertTrue((bool) $data['role']['is_staff_role']);

        $permsByModule = $data['permissions_by_module'];
        $this->assertArrayHasKey('property', $permsByModule);

        $propertyPermSlugs = collect($permsByModule['property'])->pluck('slug')->all();
        $this->assertContains('property.approve', $propertyPermSlugs);
    }

    public function test_unknown_role_id_returns_404(): void
    {
        $this->actingAs($this->superAdmin)->get('/admin/rbac/roles/99999')->assertStatus(404);
    }

    // =========================================================================
    // C. Staff Role Assignment Tests
    // =========================================================================

    public function test_super_admin_can_assign_approved_staff_role(): void
    {
        $modRole = Role::query()->where('slug', 'moderator')->firstOrFail();

        $response = $this->actingAs($this->superAdmin)->post("/admin/rbac/staff/{$this->staffCandidate->id}/roles", [
            'role_id' => $modRole->id,
            'reason' => 'Appointed as Addis Ababa listing compliance moderator.',
        ]);

        $response->assertRedirect();
        $this->assertTrue($this->staffCandidate->fresh()->hasRole('moderator'));

        // Verify audit log
        $audit = AuditLog::query()
            ->where('action', 'rbac.staff_role_assigned')
            ->where('auditable_id', (string) $this->staffCandidate->id)
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame($this->superAdmin->id, $audit->user_id);
        $this->assertStringContainsString('Appointed as Addis Ababa listing compliance moderator', $audit->reason);
    }

    public function test_existing_roles_are_preserved_when_adding_another_role(): void
    {
        $this->staffCandidate->assignRoleBySlug('customer_support');

        $foRole = Role::query()->where('slug', 'finance_officer')->firstOrFail();

        $this->actingAs($this->superAdmin)->post("/admin/rbac/staff/{$this->staffCandidate->id}/roles", [
            'role_id' => $foRole->id,
            'reason' => 'Granted secondary financial review privileges.',
        ]);

        $this->staffCandidate->refresh();
        $this->assertTrue($this->staffCandidate->hasRole('customer_support'));
        $this->assertTrue($this->staffCandidate->hasRole('finance_officer'));
    }

    public function test_duplicate_role_assignment_is_prevented(): void
    {
        $modRole = Role::query()->where('slug', 'moderator')->firstOrFail();
        $this->staffCandidate->assignRoleBySlug('moderator');

        $response = $this->actingAs($this->superAdmin)->post("/admin/rbac/staff/{$this->staffCandidate->id}/roles", [
            'role_id' => $modRole->id,
            'reason' => 'Duplicate assignment attempt.',
        ]);

        $response->assertSessionHasErrors('role_id');
    }

    public function test_customer_roles_cannot_be_assigned_through_staff_workbench(): void
    {
        $buyerRole = Role::query()->where('slug', 'buyer')->firstOrFail();

        $response = $this->actingAs($this->superAdmin)->post("/admin/rbac/staff/{$this->staffCandidate->id}/roles", [
            'role_id' => $buyerRole->id,
            'reason' => 'Attempting to assign customer role via staff interface.',
        ]);

        $response->assertSessionHasErrors('role_id');
    }

    public function test_super_admin_role_cannot_be_assigned_via_ui(): void
    {
        $saRole = Role::query()->where('slug', 'super_admin')->firstOrFail();

        $response = $this->actingAs($this->superAdmin)->post("/admin/rbac/staff/{$this->staffCandidate->id}/roles", [
            'role_id' => $saRole->id,
            'reason' => 'Attempting UI super admin elevation.',
        ]);

        $response->assertStatus(403);
        $this->assertFalse($this->staffCandidate->fresh()->hasRole('super_admin'));

        // Verify denial is audited
        $denialAudit = AuditLog::query()
            ->where('action', 'rbac.unauthorized_assignment_denied')
            ->where('auditable_id', (string) $this->staffCandidate->id)
            ->first();

        $this->assertNotNull($denialAudit);
    }

    public function test_super_admin_cannot_remove_their_own_super_admin_role(): void
    {
        $saRole = Role::query()->where('slug', 'super_admin')->firstOrFail();

        $response = $this->actingAs($this->superAdmin)->post("/admin/rbac/staff/{$this->superAdmin->id}/roles/{$saRole->id}/remove", [
            'reason' => 'Attempted self-removal of super admin role.',
        ]);

        $response->assertStatus(403);
        $this->assertTrue($this->superAdmin->fresh()->hasRole('super_admin'));
    }

    public function test_super_admin_can_remove_ordinary_staff_role(): void
    {
        $this->staffCandidate->assignRoleBySlug('finance_officer');
        $foRole = Role::query()->where('slug', 'finance_officer')->firstOrFail();

        $response = $this->actingAs($this->superAdmin)->post("/admin/rbac/staff/{$this->staffCandidate->id}/roles/{$foRole->id}/remove", [
            'reason' => 'Staff transfer to non-financial department.',
        ]);

        $response->assertRedirect();
        $this->assertFalse($this->staffCandidate->fresh()->hasRole('finance_officer'));

        // Verify audit log
        $audit = AuditLog::query()
            ->where('action', 'rbac.staff_role_removed')
            ->where('auditable_id', (string) $this->staffCandidate->id)
            ->first();

        $this->assertNotNull($audit);
    }

    // =========================================================================
    // D. Direct Permission Management Tests
    // =========================================================================

    public function test_super_admin_can_grant_direct_permission(): void
    {
        $perm = Permission::query()->where('slug', 'portfolio.view')->firstOrFail();

        $response = $this->actingAs($this->superAdmin)->post("/admin/rbac/staff/{$this->staffCandidate->id}/permissions", [
            'permission_id' => $perm->id,
            'reason' => 'Authorized for temporary portfolio overview.',
        ]);

        $response->assertRedirect();
        $this->assertTrue($this->staffCandidate->fresh()->hasPermission('portfolio.view'));

        // Verify direct permission record
        $hasDirect = DB::table('user_permissions')
            ->where('user_id', $this->staffCandidate->id)
            ->where('permission_id', $perm->id)
            ->exists();
        $this->assertTrue($hasDirect);

        // Verify audit log
        $audit = AuditLog::query()
            ->where('action', 'rbac.direct_permission_granted')
            ->where('auditable_id', (string) $this->staffCandidate->id)
            ->first();
        $this->assertNotNull($audit);
    }

    public function test_protected_permissions_cannot_be_granted_directly(): void
    {
        $protectedPerm = Permission::query()->where('slug', 'subscriptions.entitlements.bypass')->firstOrFail();

        $response = $this->actingAs($this->superAdmin)->post("/admin/rbac/staff/{$this->staffCandidate->id}/permissions", [
            'permission_id' => $protectedPerm->id,
            'reason' => 'Attempted bypass permission grant.',
        ]);

        $response->assertStatus(403);
        $this->assertFalse($this->staffCandidate->fresh()->hasPermission('subscriptions.entitlements.bypass'));

        // Verify denial audit
        $audit = AuditLog::query()
            ->where('action', 'rbac.unauthorized_assignment_denied')
            ->where('auditable_id', (string) $this->staffCandidate->id)
            ->first();
        $this->assertNotNull($audit);
    }

    public function test_super_admin_can_revoke_direct_permission(): void
    {
        $perm = Permission::query()->where('slug', 'portfolio.view')->firstOrFail();
        $this->staffCandidate->givePermission('portfolio.view');

        $response = $this->actingAs($this->superAdmin)->post("/admin/rbac/staff/{$this->staffCandidate->id}/permissions/{$perm->id}/revoke", [
            'reason' => 'Direct access period expired.',
        ]);

        $response->assertRedirect();
        $this->assertFalse($this->staffCandidate->fresh()->hasPermission('portfolio.view'));

        $audit = AuditLog::query()
            ->where('action', 'rbac.direct_permission_revoked')
            ->where('auditable_id', (string) $this->staffCandidate->id)
            ->first();
        $this->assertNotNull($audit);
    }

    public function test_revoking_direct_permission_preserves_role_based_permission(): void
    {
        // Moderator inherently possesses property.approve via role
        $this->staffCandidate->assignRoleBySlug('moderator');
        // Also grant direct override
        $this->staffCandidate->givePermission('property.approve');

        $perm = Permission::query()->where('slug', 'property.approve')->firstOrFail();

        $response = $this->actingAs($this->superAdmin)->postJson("/admin/rbac/staff/{$this->staffCandidate->id}/permissions/{$perm->id}/revoke", [
            'reason' => 'Cleaned up redundant direct grant.',
        ]);

        $response->assertStatus(200);
        $response->assertJson([
            'success' => true,
            'retains_role_access' => true,
        ]);

        // Direct record is deleted
        $hasDirect = DB::table('user_permissions')
            ->where('user_id', $this->staffCandidate->id)
            ->where('permission_id', $perm->id)
            ->exists();
        $this->assertFalse($hasDirect);

        // But user STILL has property.approve because moderator role grants it!
        $this->assertTrue($this->staffCandidate->fresh()->hasPermission('property.approve'));
    }

    // =========================================================================
    // E. Effective Permission Inspector Tests
    // =========================================================================

    public function test_effective_permission_profile_maps_sources_correctly(): void
    {
        $this->staffCandidate->assignRoleBySlug('finance_officer');
        $this->staffCandidate->givePermission('portfolio.view');

        $response = $this->actingAs($this->superAdmin)->getJson("/admin/rbac/staff/{$this->staffCandidate->id}");
        $response->assertStatus(200);

        $profile = $response->json();
        $this->assertFalse($profile['is_super_admin']);
        $this->assertTrue($profile['is_active']);

        $effective = $profile['effective_permissions'];
        $financialPerms = collect($effective['financial']);

        // Check payouts.prepare (granted via role)
        $payoutsPrepare = $financialPerms->firstWhere('slug', 'payouts.prepare');
        $this->assertNotNull($payoutsPrepare);
        $this->assertTrue($payoutsPrepare['is_effective']);
        $this->assertContains('Role: Finance Officer', $payoutsPrepare['sources']);
        $this->assertFalse($payoutsPrepare['is_direct']);
        $this->assertFalse($payoutsPrepare['can_revoke_direct']);

        // Check portfolio.view (granted via direct user grant)
        $portfolioPerms = collect($effective['portfolio']);
        $portfolioView = $portfolioPerms->firstWhere('slug', 'portfolio.view');
        $this->assertNotNull($portfolioView);
        $this->assertTrue($portfolioView['is_effective']);
        $this->assertContains('Direct Grant', $portfolioView['sources']);
        $this->assertTrue($portfolioView['is_direct']);
        $this->assertTrue($portfolioView['can_revoke_direct']);
    }

    public function test_inactive_user_has_zero_effective_permissions(): void
    {
        $suspendedOfficer = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Suspended Officer',
            'phone' => '+251911999777',
            'status' => 'suspended',
        ]);
        $suspendedOfficer->assignRoleBySlug('finance_officer');
        $suspendedOfficer->givePermission('portfolio.view');

        $response = $this->actingAs($this->superAdmin)->getJson("/admin/rbac/staff/{$suspendedOfficer->id}");
        $response->assertStatus(200);

        $profile = $response->json();
        $this->assertFalse($profile['is_active']);

        // Every permission must have is_effective = false
        foreach ($profile['effective_permissions'] as $module => $perms) {
            foreach ($perms as $p) {
                $this->assertFalse($p['is_effective'], "Permission {$p['slug']} must not be effective for suspended user.");
            }
        }
    }

    public function test_super_admin_has_wildcard_effective_permissions(): void
    {
        $response = $this->actingAs($this->superAdmin)->getJson("/admin/rbac/staff/{$this->superAdmin->id}");
        $response->assertStatus(200);

        $profile = $response->json();
        $this->assertTrue($profile['is_super_admin']);

        // Check a random permission
        $propertyPerms = collect($profile['effective_permissions']['property']);
        $propDel = $propertyPerms->firstWhere('slug', 'property.delete');
        $this->assertTrue($propDel['is_effective']);
        $this->assertContains('Super Admin Wildcard (*)', $propDel['sources']);
    }

    // =========================================================================
    // F. Privilege Escalation & Safeguard Tests
    // =========================================================================

    public function test_platform_admin_cannot_access_or_modify_staff_roles(): void
    {
        $modRole = Role::query()->where('slug', 'moderator')->firstOrFail();

        $response = $this->actingAs($this->platformAdmin)->postJson("/admin/rbac/staff/{$this->staffCandidate->id}/roles", [
            'role_id' => $modRole->id,
            'reason' => 'Unauthorized attempt by platform admin.',
        ]);

        $response->assertStatus(403);
    }

    public function test_finance_manager_cannot_grant_themselves_super_admin(): void
    {
        $saRole = Role::query()->where('slug', 'super_admin')->firstOrFail();

        $response = $this->actingAs($this->financeManager)->postJson("/admin/rbac/staff/{$this->financeManager->id}/roles", [
            'role_id' => $saRole->id,
            'reason' => 'Privilege escalation attempt.',
        ]);

        $response->assertStatus(403);
        $this->assertFalse($this->financeManager->fresh()->hasRole('super_admin'));
    }

    public function test_audit_logs_endpoint_displays_audit_history(): void
    {
        // Generate an audit event
        $modRole = Role::query()->where('slug', 'moderator')->firstOrFail();
        $this->actingAs($this->superAdmin)->post("/admin/rbac/staff/{$this->staffCandidate->id}/roles", [
            'role_id' => $modRole->id,
            'reason' => 'Official moderation assignment.',
        ]);

        $response = $this->actingAs($this->superAdmin)->getJson('/admin/rbac/audit');
        $response->assertStatus(200);

        $logs = $response->json('audit_logs')['data'];
        $this->assertNotEmpty($logs);
        $this->assertSame('rbac.staff_role_assigned', $logs[0]['action']);
        $this->assertSame('Official moderation assignment.', $logs[0]['reason']);
    }
}
