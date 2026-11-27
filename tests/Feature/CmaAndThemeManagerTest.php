<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Administration\Services\AuditService;
use App\Domains\CMA\Models\CmaMedia;
use App\Domains\CMA\Models\CmaNavigation;
use App\Domains\CMA\Models\CmaPage;
use App\Domains\CMA\Models\CmaSection;
use App\Domains\CMA\Services\CmaPublishService;
use App\Domains\CMA\Services\CmaThemeManager;
use App\Domains\Company\Models\Company;
use App\Domains\Company\Models\CompanyMembership;
use App\Domains\User\Models\Role;
use App\Domains\User\Models\User;
use Database\Seeders\CmaSeeder;
use Database\Seeders\RbacCompanyRoleSeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Feature Test Suite for ERE Milestone 5:
 * Centralized Content Management Application (CMA), Theme Manager & Visual Page Builder.
 */
final class CmaAndThemeManagerTest extends TestCase
{
    use RefreshDatabase;

    protected User $superAdmin;

    protected User $platformAdmin;

    protected User $peerAdmin;

    protected User $regularBuyer;

    protected User $companyAdmin;

    protected User $companyMember;

    protected Company $testCompany;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(RbacCompanyRoleSeeder::class);
        $this->seed(CmaSeeder::class);

        $this->superAdmin = $this->createTestUser('Super Admin', 'super@example.com', 'super_admin');
        $this->platformAdmin = $this->createTestUser('Platform Admin', 'platform@example.com', 'platform_admin');
        $this->peerAdmin = $this->createTestUser('Peer Admin', 'peer@example.com', 'platform_admin');
        $this->regularBuyer = $this->createTestUser('Regular Buyer', 'buyer@example.com', 'buyer');

        $this->companyAdmin = $this->createTestUser('Company Manager', 'cadmin@example.com', 'company_admin');

        // Create Company and assign Company Admin
        $this->testCompany = Company::query()->create([
            'uuid' => (string) Str::uuid(),
            'owner_user_id' => $this->companyAdmin->id,
            'legal_name' => 'Oromia Real Estate PLC',
            'trade_name' => 'Oromia Homes',
            'slug' => 'oromia-homes',
            'company_type' => 'developer',
            'status' => 'verified',
            'is_verified' => true,
            'is_active' => true,
            'city' => 'Addis Ababa',
            'brand_accent_color' => '#0d9488',
        ]);

        $companyAdminRoleId = Role::query()->where('slug', 'company_admin')->value('id');
        CompanyMembership::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $this->testCompany->id,
            'user_id' => $this->companyAdmin->id,
            'role_id' => $companyAdminRoleId,
            'status' => 'active',
        ]);

        $this->companyMember = $this->createTestUser('Company Agent', 'cmember@example.com', 'agent');
        $agentRoleId = Role::query()->where('slug', 'agent')->value('id');
        CompanyMembership::query()->create([
            'uuid' => (string) Str::uuid(),
            'company_id' => $this->testCompany->id,
            'user_id' => $this->companyMember->id,
            'role_id' => $agentRoleId,
            'status' => 'active',
        ]);
    }

    private function createTestUser(string $name, string $email, string $roleSlug): User
    {
        /** @var User $user */
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => $name,
            'email' => $email,
            'phone' => '+251911'.str_pad((string) random_int(100000, 999999), 6, '0', STR_PAD_LEFT),
            'status' => 'active',
            'verification_level' => 3,
            'phone_verified_at' => now(),
            'identity_verified_at' => now(),
        ]);

        $user->assignRole($roleSlug);

        return $user;
    }

    // =========================================================================
    // 1. RBAC & Access Control Tests
    // =========================================================================

    public function test_unauthenticated_user_is_redirected_from_cma_portal(): void
    {
        $response = $this->get(route('admin.cma.index'));
        $response->assertRedirect('/login');
    }

    public function test_unauthorized_buyer_receives_403_forbidden_when_accessing_cma(): void
    {
        $response = $this->actingAs($this->regularBuyer)->get(route('admin.cma.index'));
        $response->assertForbidden();
    }

    public function test_authorized_super_admin_and_platform_admin_can_access_cma_overview(): void
    {
        app(AuditService::class)->log(
            action: 'cma_theme_published',
            auditable: $this->platformAdmin,
            oldValues: null,
            newValues: ['test' => true],
            reason: 'Theme published during automated test',
            userId: $this->platformAdmin->id
        );

        $response = $this->actingAs($this->platformAdmin)->get(route('admin.cma.index'));
        $response->assertOk();
        $response->assertSee('Visual Theme Manager');
        $response->assertSee('CMA Overview');
        $response->assertSee('Publishing Queue');
        $response->assertSee('cma_theme_published');
        $response->assertSee('Theme published during automated test');

        $superResponse = $this->actingAs($this->superAdmin)->get(route('admin.cma.index'));
        $superResponse->assertOk();
    }

    // =========================================================================
    // 2. Page & Section Management Tests
    // =========================================================================

    public function test_cma_pages_index_displays_seeded_system_pages(): void
    {
        $response = $this->actingAs($this->platformAdmin)->get(route('admin.cma.pages.index'));
        $response->assertOk();
        $response->assertSee('Homepage');
        $response->assertSee('Property Listings');
        $response->assertSee('Certified Agents');
        $response->assertSee('Companies & Developers');
    }

    public function test_cma_page_show_displays_page_details_and_configured_sections(): void
    {
        $homePage = CmaPage::query()->where('slug', 'home')->firstOrFail();

        $response = $this->actingAs($this->platformAdmin)->get(route('admin.cma.pages.show', $homePage));
        $response->assertOk();
        $response->assertSee('Hero & Editorial Headline');
        $response->assertSee('Floating Multi-Filter Search Capsule');
        $response->assertSee('Featured Prime Listings');
    }

    public function test_admin_can_update_page_seo_metadata(): void
    {
        $homePage = CmaPage::query()->where('slug', 'home')->firstOrFail();

        $response = $this->actingAs($this->platformAdmin)->put(route('admin.cma.pages.update', $homePage), [
            'name_en' => 'National Ethiopian Real Estate Homepage',
            'name_am' => 'የኢትዮጵያ ንብረት መነሻ ገጽ',
            'name_om' => 'Fuula Duraa Qabeenya Itoophiyaa',
            'title_en' => 'EthioProperty — Premier Marketplace 2026',
            'meta_description_en' => 'Updated meta description for national real estate marketplace SEO.',
            'status' => 'published',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('cma_pages', [
            'id' => $homePage->id,
            'title_en' => 'EthioProperty — Premier Marketplace 2026',
            'meta_description_en' => 'Updated meta description for national real estate marketplace SEO.',
        ]);
    }

    public function test_admin_can_toggle_section_enabled_state_and_reflects_on_homepage(): void
    {
        $homePage = CmaPage::query()->where('slug', 'home')->firstOrFail();
        $featuredSection = CmaSection::query()
            ->where('page_id', $homePage->id)
            ->where('section_key', 'featured_listings')
            ->firstOrFail();

        // 1. Initial state: section is enabled
        $this->assertTrue($featuredSection->is_enabled);

        // 2. Toggle section off
        $response = $this->actingAs($this->platformAdmin)->post(
            route('admin.cma.sections.toggle', $featuredSection)
        );
        $response->assertRedirect();

        $featuredSection->refresh();
        $this->assertFalse($featuredSection->is_enabled);

        // 3. Request public homepage and assert section is suppressed
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeResponse->assertDontSee('Featured Property Listings Section (Urbano Curated Grid)');
    }

    public function test_admin_can_update_section_content_and_settings(): void
    {
        $homePage = CmaPage::query()->where('slug', 'home')->firstOrFail();
        $heroSection = CmaSection::query()
            ->where('page_id', $homePage->id)
            ->where('section_key', 'hero')
            ->firstOrFail();

        $response = $this->actingAs($this->platformAdmin)->put(
            route('admin.cma.sections.update', $heroSection),
            [
                'name' => 'Custom Hero Title Section',
                'order_index' => 1,
                'is_enabled' => 1,
                'settings' => [
                    'headline_en' => 'Discover Ethiopia Luxury Living 2026',
                    'headline_am' => 'የ2026 የኢትዮጵያ የቅንጦት ኑሮን ያግኙ',
                    'subtitle_en' => 'Premium architectural residences in Bole, Kazanchis, and Sarbet.',
                ],
            ]
        );

        $response->assertRedirect();
        $heroSection->refresh();
        $this->assertSame('Discover Ethiopia Luxury Living 2026', $heroSection->getSetting('headline_en'));

        // Public homepage renders updated headline
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeResponse->assertSee('Discover Ethiopia Luxury Living 2026');
    }

    // =========================================================================
    // 3. Theme Manager & CSS Custom Properties
    // =========================================================================

    public function test_cma_theme_manager_renders_active_theme_css_custom_properties(): void
    {
        /** @var CmaThemeManager $themeManager */
        $themeManager = app(CmaThemeManager::class);
        $activeTheme = $themeManager->getActiveGlobalTheme();

        $this->assertNotNull($activeTheme);
        $css = $themeManager->renderCssCustomProperties($activeTheme);

        $this->assertStringContainsString(':root {', $css);
        $this->assertStringContainsString('--ere-canvas-bg:', $css);
        $this->assertStringContainsString('--ere-card-bg:', $css);
        $this->assertStringContainsString('--ere-btn-primary-bg:', $css);
        $this->assertStringContainsString('--ere-font-family-sans:', $css);
    }

    public function test_admin_can_apply_theme_preset(): void
    {
        $response = $this->actingAs($this->platformAdmin)->post(route('admin.cma.theme.preset'), [
            'preset_key' => 'modern_dark',
        ]);

        $response->assertRedirect();

        // Check draft theme tokens
        /** @var CmaThemeManager $themeManager */
        $themeManager = app(CmaThemeManager::class);
        $draft = $themeManager->getDraftTheme();

        $this->assertNotNull($draft);
        $this->assertSame('#121217', $draft->tokens_json['canvas']['bg_color']);
        $this->assertSame('#1E1E26', $draft->tokens_json['cards']['property']['bg_color']);
    }

    public function test_live_visual_simulator_supports_responsive_viewports(): void
    {
        $viewports = ['desktop', 'tablet', 'mobile'];

        foreach ($viewports as $vp) {
            $response = $this->actingAs($this->platformAdmin)->get(route('admin.cma.theme.preview', [
                'viewport' => $vp,
            ]));
            $response->assertOk();
            $response->assertSee('ERE Visual Theme Live Simulator');
        }
    }

    // =========================================================================
    // 4. Media Library & Timed Video Validation
    // =========================================================================

    public function test_media_library_accepts_valid_image_and_gif_uploads(): void
    {
        Storage::fake('public');

        $imageFile = UploadedFile::fake()->image('hero-residence.jpg', 1920, 1080)->size(2048); // 2MB

        $response = $this->actingAs($this->platformAdmin)->post(route('admin.cma.media.store'), [
            'media_file' => $imageFile,
            'alt_text_en' => 'Luxury apartment skyline view',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('cma_media', [
            'alt_text_en' => 'Luxury apartment skyline view',
            'media_type' => 'image',
        ]);
    }

    public function test_media_library_validates_video_duration_and_size(): void
    {
        Storage::fake('public');

        // Fake short video under 25MB with timed playback duration
        $videoFile = UploadedFile::fake()->create('ambiance.mp4', 8192, 'video/mp4');

        $response = $this->actingAs($this->platformAdmin)->post(route('admin.cma.media.store'), [
            'media_file' => $videoFile,
            'alt_text_en' => 'Ambiance Video',
            'duration_seconds' => 15,
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('cma_media', [
            'alt_text_en' => 'Ambiance Video',
            'media_type' => 'video',
            'duration_seconds' => 15,
        ]);
    }

    public function test_media_library_prevents_deletion_of_in_use_assets(): void
    {
        Storage::fake('public');

        $media = CmaMedia::query()->create([
            'uuid' => (string) Str::uuid(),
            'file_name' => 'protected.jpg',
            'original_name' => 'protected.jpg',
            'disk' => 'public',
            'path' => 'cma_media/protected.jpg',
            'mime_type' => 'image/jpeg',
            'media_type' => 'image',
            'size_bytes' => 1024,
            'usage_count' => 3, // Currently in use by 3 sections
        ]);

        $response = $this->actingAs($this->platformAdmin)->delete(route('admin.cma.media.destroy', $media->uuid));
        $response->assertRedirect();
        $response->assertSessionHasErrors(['media']);

        // Assert asset was NOT deleted
        $this->assertDatabaseHas('cma_media', [
            'id' => $media->id,
        ]);
    }

    // =========================================================================
    // 5. 4-Eyes Maker-Checker Publishing Workflow
    // =========================================================================

    public function test_maker_checker_prevents_self_approval(): void
    {
        /** @var CmaPublishService $publishService */
        $publishService = app(CmaPublishService::class);

        // 1. Platform admin creates a submission
        $submission = $publishService->submitForApproval(
            entityType: 'theme',
            entityId: 1,
            submitter: $this->platformAdmin,
            changeSummary: 'Test Theme Palette Adjustment',
            snapshotData: ['canvas' => ['bg_color' => '#EAEAEA']]
        );

        $this->assertSame('pending_approval', $submission->status);

        // 2. The SAME user attempts to approve their own submission via HTTP
        $response = $this->actingAs($this->platformAdmin)->post(
            route('admin.cma.publishing.approve', $submission->uuid)
        );

        $response->assertRedirect();
        $response->assertSessionHasErrors(['approval']);

        // Ensure status did not change
        $submission->refresh();
        $this->assertSame('pending_approval', $submission->status);
    }

    public function test_maker_checker_distinct_peer_admin_can_approve_and_publish(): void
    {
        /** @var CmaPublishService $publishService */
        $publishService = app(CmaPublishService::class);

        // 1. Maker submits
        $submission = $publishService->submitForApproval(
            entityType: 'theme',
            entityId: 1,
            submitter: $this->platformAdmin,
            changeSummary: 'Palette update for approval',
            snapshotData: [
                'canvas' => ['bg_color' => '#EAEAEA'],
                'cards' => ['property' => ['bg_color' => '#FFFFFF']],
            ]
        );

        // 2. Peer admin approves
        $approveResponse = $this->actingAs($this->peerAdmin)->post(
            route('admin.cma.publishing.approve', $submission->uuid)
        );
        $approveResponse->assertRedirect();
        $approveResponse->assertSessionHas('status');

        $submission->refresh();
        $this->assertSame('approved', $submission->status);
        $this->assertSame($this->peerAdmin->id, $submission->reviewed_by_user_id);

        // 3. Execute live publish
        $publishResponse = $this->actingAs($this->peerAdmin)->post(
            route('admin.cma.publishing.publish', $submission->uuid)
        );
        $publishResponse->assertRedirect();
        $publishResponse->assertSessionHas('status');

        $submission->refresh();
        $this->assertSame('published', $submission->status);
        $this->assertNotNull($submission->published_at);
    }

    public function test_rejection_requires_valid_reason_and_updates_status(): void
    {
        /** @var CmaPublishService $publishService */
        $publishService = app(CmaPublishService::class);

        $submission = $publishService->submitForApproval(
            entityType: 'theme',
            entityId: 1,
            submitter: $this->platformAdmin,
            changeSummary: 'Red background experiment',
            snapshotData: ['canvas' => ['bg_color' => '#FF0000']]
        );

        // Reject with reason
        $response = $this->actingAs($this->peerAdmin)->post(
            route('admin.cma.publishing.reject', $submission->uuid),
            [
                'reason' => 'Red background violates platform accessibility standards.',
            ]
        );

        $response->assertRedirect();
        $submission->refresh();
        $this->assertSame('rejected', $submission->status);
        $this->assertSame('Red background violates platform accessibility standards.', $submission->rejection_reason);
    }

    public function test_theme_version_rollback_restores_target_version(): void
    {
        /** @var CmaThemeManager $themeManager */
        $themeManager = app(CmaThemeManager::class);
        $initialActiveTheme = $themeManager->getActiveGlobalTheme();

        $response = $this->actingAs($this->superAdmin)->post(
            route('admin.cma.publishing.rollback'),
            [
                'target_version' => 1,
            ]
        );

        $response->assertRedirect();
        $activeThemeAfter = $themeManager->getActiveGlobalTheme();
        $this->assertStringContainsString('Rollback to v1', $activeThemeAfter->name);
        $this->assertSame($initialActiveTheme->tokens_json, $activeThemeAfter->tokens_json);
    }

    // =========================================================================
    // 6. Company Branding Isolation Tests
    // =========================================================================

    public function test_company_admin_can_update_branding_without_affecting_global_theme(): void
    {
        Storage::fake('public');

        /** @var CmaThemeManager $themeManager */
        $themeManager = app(CmaThemeManager::class);
        $globalThemeBefore = $themeManager->getActiveGlobalTheme();

        $response = $this->actingAs($this->companyAdmin)->put(
            route('company.branding.update', $this->testCompany),
            [
                'brand_accent_color' => '#0d9488',
                'description_en' => 'Premier developer of luxury apartments in Addis Ababa.',
                'description_am' => 'በአዲስ አበባ የቅንጦት አፓርታማዎችን የሚያለማ መሪ ድርጅት።',
                'website' => 'https://oromiahomes.example.com',
                'phone' => '+251911223344',
                'email' => 'contact@oromiahomes.example.com',
                'city' => 'Addis Ababa',
                'headquarters_address' => 'Bole Medhanialem Plaza, Suite 402',
            ]
        );

        $response->assertRedirect();
        $this->testCompany->refresh();
        $this->assertSame('#0d9488', $this->testCompany->brand_accent_color);
        $this->assertSame('Premier developer of luxury apartments in Addis Ababa.', $this->testCompany->description_en);

        // Assert global platform theme was completely untouched
        $globalThemeAfter = $themeManager->getActiveGlobalTheme();
        $this->assertSame($globalThemeBefore->id, $globalThemeAfter->id);
        $this->assertSame($globalThemeBefore->tokens_json, $globalThemeAfter->tokens_json);
    }

    public function test_unauthorized_company_member_without_permission_cannot_update_branding(): void
    {
        // An ordinary member of the company without company_admin role cannot modify branding
        $response = $this->actingAs($this->companyMember)->put(
            route('company.branding.update', $this->testCompany),
            [
                'brand_accent_color' => '#FF0000',
            ]
        );

        $response->assertForbidden();
    }

    // =========================================================================
    // 7. Navigation & Footer Manager Tests
    // =========================================================================

    public function test_navigation_manager_can_update_menu_item(): void
    {
        $navItem = CmaNavigation::query()->where('location', 'header')->firstOrFail();

        $response = $this->actingAs($this->platformAdmin)->put(
            route('admin.cma.navigation.update', $navItem->uuid),
            [
                'label_en' => 'Search Properties',
                'label_am' => 'ንብረት ይፈልጉ',
                'label_om' => 'Qabeenya Barbaadaa',
                'url' => '/search',
                'target' => '_self',
            ]
        );

        $response->assertRedirect();
        $navItem->refresh();
        $this->assertSame('Search Properties', $navItem->label_en);
    }

    public function test_admin_can_publish_theme_immediately_and_tokens_affect_public_site(): void
    {
        $response = $this->actingAs($this->platformAdmin)->post(route('admin.cma.theme.update'), [
            'theme_name' => 'Instant Luxury Emerald Theme',
            'action_type' => 'publish_now',
            'canvas' => [
                'target' => 'body',
                'bg_type' => 'color',
                'bg_color' => '#0F172A',
            ],
            'buttons' => [
                'primary' => [
                    'bg_color' => '#10B981',
                    'text_color' => '#FFFFFF',
                    'hover_bg' => '#059669',
                ],
            ],
            'cards' => [
                'property' => [
                    'bg_color' => '#1E293B',
                    'border_color' => 'rgba(255, 255, 255, 0.1)',
                ],
            ],
        ]);

        $response->assertRedirect(route('admin.cma.theme.index'));
        $response->assertSessionHas('status');

        /** @var CmaThemeManager $themeManager */
        $themeManager = app(CmaThemeManager::class);
        $activeTheme = $themeManager->getActiveGlobalTheme();
        $this->assertSame('Instant Luxury Emerald Theme', $activeTheme->name);
        $this->assertTrue((bool) $activeTheme->is_active);
        $this->assertSame('published', $activeTheme->status);

        // Check public layout renders the new tokens and CSS bridges
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeResponse->assertSee('--ere-color-primary: #10B981', false);
        $homeResponse->assertSee('--ere-color-bg: #0F172A', false);
        $homeResponse->assertSee('--ere-color-surface: #1E293B', false);
        $homeResponse->assertSee('.ere-btn-primary', false);
    }

    public function test_admin_can_target_whole_web_app_background_canvas(): void
    {
        $response = $this->actingAs($this->platformAdmin)->post(route('admin.cma.theme.update'), [
            'theme_name' => 'Whole App Midnight Gold Theme',
            'action_type' => 'publish_now',
            'canvas' => [
                'target' => 'whole_app',
                'bg_type' => 'color',
                'bg_color' => '#0A0A10',
            ],
            'buttons' => [
                'primary' => [
                    'bg_color' => '#EAB308',
                    'text_color' => '#000000',
                ],
            ],
        ]);

        $response->assertRedirect(route('admin.cma.theme.index'));
        $response->assertSessionHas('status');

        /** @var CmaThemeManager $themeManager */
        $themeManager = app(CmaThemeManager::class);
        $activeTheme = $themeManager->getActiveGlobalTheme();
        $this->assertSame('whole_app', $activeTheme->tokens_json['canvas']['target']);

        $css = $themeManager->renderCssCustomProperties($activeTheme);
        $this->assertStringContainsString('html, body {', $css);
        $this->assertStringContainsString('#ere-main-canvas, #main-content, .bg-ere-canvas, .bg-ere-bg', $css);

        // Verify public marketplace renders whole-app styling
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeResponse->assertSee('#ere-main-canvas, #main-content', false);

        // Verify dashboard workspace renders whole-app styling
        $dashboardResponse = $this->actingAs($this->superAdmin)->get(route('admin.dashboard'));
        $dashboardResponse->assertOk();
        $dashboardResponse->assertSee('cma-dynamic-theme', false);
        $dashboardResponse->assertSee('--ere-color-primary: #EAB308', false);
    }

    public function test_navigation_items_render_dynamically_on_public_layout(): void
    {
        // 1. Add a custom header link
        $this->actingAs($this->platformAdmin)->post(route('admin.cma.navigation.store'), [
            'location' => 'header',
            'label_en' => 'VIP Concierge',
            'url' => '/vip-concierge',
            'target' => '_blank',
            'badge_text' => 'NEW',
            'badge_variant' => 'primary',
        ]);

        // 2. Add a custom footer column 2 link
        $this->actingAs($this->platformAdmin)->post(route('admin.cma.navigation.store'), [
            'location' => 'footer_col2',
            'label_en' => 'Diplomatic Real Estate',
            'url' => '/diplomatic',
            'target' => '_self',
        ]);

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeResponse->assertSee('VIP Concierge');
        $homeResponse->assertSee('Diplomatic Real Estate');
    }

    public function test_media_search_executes_without_sql_errors(): void
    {
        $response = $this->actingAs($this->platformAdmin)->get(route('admin.cma.media.index', [
            'search' => 'luxury residence',
        ]));

        $response->assertOk();
        $response->assertSee('Media Library');
    }

    public function test_homepage_builder_categories_section_toggle(): void
    {
        $homePage = CmaPage::query()->where('slug', 'home')->firstOrFail();
        $categoriesSection = CmaSection::query()
            ->where('page_id', $homePage->id)
            ->where('section_key', 'categories')
            ->firstOrFail();

        $this->assertTrue($categoriesSection->is_enabled);

        // Toggle categories section off
        $response = $this->actingAs($this->platformAdmin)->post(
            route('admin.cma.sections.toggle', $categoriesSection)
        );
        $response->assertRedirect();

        $categoriesSection->refresh();
        $this->assertFalse($categoriesSection->is_enabled);

        // Verify public home does not show the categories section
        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeResponse->assertDontSee('Commercial &amp; Land Leases', false);
    }
}
