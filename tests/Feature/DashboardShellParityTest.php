<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Host\Models\Host;
use App\Domains\User\Models\User;
use Database\Seeders\EthiopianLocationsSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Database\Seeders\SubscriptionFeatureSeeder;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class DashboardShellParityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
        $this->seed(EthiopianLocationsSeeder::class);
        $this->seed(SubscriptionFeatureSeeder::class);
        $this->seed(SubscriptionPlanSeeder::class);
    }

    public function test_admin_pages_render_inside_dashboard_shell_matching_host_dashboard(): void
    {
        $admin = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'first_name' => 'Admin',
            'last_name' => 'Governance',
            'name' => 'Admin Governance',
            'email' => 'admin_shell_parity@example.com',
            'password' => bcrypt('Password123!'),
            'phone' => '+251911223300',
            'verification_level' => 3,
            'status' => 'active',
        ]);
        $admin->assignRoleBySlug('super_admin');

        $adminRoutes = [
            'payments.reconciliation',
            'admin.moderation.index',
            'admin.languages',
            'admin.locations',
            'admin.security',
            'admin.settings',
            'admin.taxonomy.index',
            'admin.gis.heatmaps.index',
            'admin.promotions.index',
            'admin.advertising.index',
            'admin.subscriptions.features.index',
            'admin.subscriptions.plans.index',
            'admin.settings.government_gateway.index',
            'admin.settings.operations.index',
            'admin.settings.white_label.index',
            'admin.rbac.roles',
            'admin.rbac.permissions',
            'admin.rbac.staff',
            'admin.rbac.audit',
        ];

        foreach ($adminRoutes as $routeName) {
            $response = $this->actingAs($admin)->get(route($routeName));

            $response->assertOk();
            $response->assertSee('aria-label="Dashboard Navigation"', false);
            $response->assertSee('lg:sticky lg:top-[73px] lg:h-[calc(100vh-73px)]', false);
            $response->assertDontSee('lg:static', false);
            $response->assertSee('ere-workspace-hero', false);
            $response->assertSee('EthioProperty Workspace');
            $response->assertDontSee('<section class="haven-page-hero', false);
        }
    }

    public function test_user_and_workspace_subpages_render_inside_dashboard_shell_matching_host_dashboard(): void
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'first_name' => 'Workspace',
            'last_name' => 'Host',
            'name' => 'Workspace Host',
            'email' => 'workspace_shell_parity@example.com',
            'password' => bcrypt('Password123!'),
            'phone' => '+251911223399',
            'phone_verified_at' => now(),
            'verification_level' => 3,
            'status' => 'active',
        ]);
        $user->assignRoleBySlug('host');
        $user->assignRoleBySlug('property_owner');
        $user->assignRoleBySlug('tenant');
        $user->assignRoleBySlug('buyer');

        Host::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'display_name' => 'Workspace Host Villa',
            'host_type' => 'individual_owner',
        ]);

        $workspaceRoutes = [
            'host.dashboard',
            'host.profile',
            'host.experiences.index',
            'host.experiences.create',
            'messages.inbox',
            'maintenance.index',
            'maintenance.create',
            'support.tickets.index',
            'support.tickets.create',
            'favorites.index',
            'saved-searches.index',
            'collections.index',
            'tenant.profile',
            'rental-applications.index',
            'leases.index',
            'portfolio.mandates',
            'portfolio.investor.index',
            'portfolio.investor.portfolios.create',
            'notifications.preferences',
            'identity.verify',
            'listings.create',
            'listings.wizard',
        ];

        foreach ($workspaceRoutes as $routeName) {
            $response = $this->actingAs($user)->get(route($routeName));

            $response->assertOk();
            $response->assertSee('aria-label="Dashboard Navigation"', false);
            $response->assertSee('lg:sticky lg:top-[73px] lg:h-[calc(100vh-73px)]', false);
            $response->assertDontSee('lg:static', false);
            $response->assertSee('ere-workspace-hero', false);
            $response->assertSee('EthioProperty Workspace');
            $response->assertDontSee('<section class="haven-page-hero', false);
        }
    }
}
