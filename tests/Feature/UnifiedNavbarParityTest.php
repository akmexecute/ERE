<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\User\Models\User;
use Database\Seeders\EthiopianLocationsSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class UnifiedNavbarParityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
        $this->seed(EthiopianLocationsSeeder::class);
    }

    public function test_public_marketplace_renders_cma_links_and_seller_dashboard_style_right_controls(): void
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'first_name' => 'user101',
            'last_name' => 'Seller',
            'name' => 'user101',
            'email' => 'seller101@example.com',
            'password' => bcrypt('Password123!'),
            'phone' => '+251911220011',
            'verification_level' => 2,
            'status' => 'active',
        ]);

        // Public guest view keeps CMA links + theme + inbox + post property + login
        $guestHome = $this->get(route('home'));
        $guestHome->assertOk();
        $guestHome->assertSee('id="navlinks"', false);
        $guestHome->assertSee(route('messages.inbox'), false);
        $guestHome->assertSee(__('app.nav.post_property'));
        $guestHome->assertSee(__('app.nav.login'));

        // Authenticated public marketplace view shows verified user capsule matching /seller/dashboard
        $authCalc = $this->actingAs($user)->get(route('calculators.mortgage'));
        $authCalc->assertOk();
        $authCalc->assertSee('id="navlinks"', false);
        $authCalc->assertSee(route('messages.inbox'), false);
        $authCalc->assertSee('Lvl 2 Verified');
        $authCalc->assertSee('user101');
        $authCalc->assertSee('data-testid="nav-calculators-btn"', false);
        $authCalc->assertSee('data-testid="link-nav-mortgage"', false);
        $authCalc->assertSee('data-testid="link-nav-investor-portfolio"', false);

        // Verify Calculators & AI is no longer rendered inside the top center #navlinks bar
        $html = $authCalc->getContent();
        preg_match('/<nav[^>]*id="navlinks"[^>]*>(.*?)<\/nav>/s', $html, $navMatch);
        $this->assertNotEmpty($navMatch);
        $this->assertStringNotContainsString('nav-calculators-btn', $navMatch[1]);
        $this->assertStringNotContainsString('Calculators &amp; AI', $navMatch[1]);
    }

    public function test_account_and_admin_pages_duplicate_compact_seller_dashboard_navbar(): void
    {
        $seller = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'first_name' => 'user101',
            'last_name' => 'Owner',
            'name' => 'user101',
            'email' => 'owner101@example.com',
            'password' => bcrypt('Password123!'),
            'phone' => '+251911220022',
            'verification_level' => 2,
            'status' => 'active',
        ]);
        $seller->assignRoleBySlug('property_owner');

        $admin = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'first_name' => 'Admin',
            'last_name' => 'Reviewer',
            'name' => 'Admin Reviewer',
            'email' => 'admin_nav@example.com',
            'password' => bcrypt('Password123!'),
            'phone' => '+251911220033',
            'verification_level' => 3,
            'status' => 'active',
        ]);
        $admin->assignRoleBySlug('super_admin');

        // Dashboard shell (/seller/dashboard)
        $sellerDash = $this->actingAs($seller)->get(route('seller.dashboard'));
        $sellerDash->assertOk();
        $sellerDash->assertSee('EthioProperty Workspace');
        $sellerDash->assertSee('Property Seller');
        $sellerDash->assertSee('Lvl 2 Verified');
        $sellerDash->assertDontSee('id="navlinks"', false);
        $sellerDash->assertSee('data-testid="nav-calculators-btn"', false);
        $sellerDash->assertSee('data-testid="link-nav-mortgage"', false);

        // Standalone <x-app-layout> account page (/favorites) uses identical compact header
        $favorites = $this->actingAs($seller)->get(route('favorites.index'));
        $favorites->assertOk();
        $favorites->assertSee('EthioProperty Workspace');
        $favorites->assertSee('Personal Account');
        $favorites->assertSee('Lvl 2 Verified');
        $favorites->assertDontSee('id="navlinks"', false);

        // Standalone <x-app-layout> admin console (/admin/languages) uses compact admin header
        $languages = $this->actingAs($admin)->get(route('admin.languages'));
        $languages->assertOk();
        $languages->assertSee('EthioProperty Workspace');
        $languages->assertSee('Platform Admin');
        $languages->assertSee('Lvl 3 Verified');
        $languages->assertDontSee('id="navlinks"', false);
    }
}
