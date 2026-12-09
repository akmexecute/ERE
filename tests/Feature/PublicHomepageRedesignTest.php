<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Agency\Models\AgentProfile;
use App\Domains\CMA\Models\CmaPage;
use App\Domains\CMA\Models\CmaSection;
use App\Domains\Company\Models\Company;
use App\Domains\Listing\Enums\ListingStatus;
use App\Domains\Listing\Models\Listing;
use App\Domains\Listing\Models\ListingType;
use App\Domains\Location\Models\Location;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\User\Models\User;
use Database\Seeders\CmaSeeder;
use Database\Seeders\EthiopianLocationsSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Feature Test Suite for ERE Milestone 2: Public Marketplace Homepage Redesign.
 *
 * Verifies live database integration, Urbano-inspired sections, multilingual localization,
 * search parameter routing, and data fidelity.
 */
final class PublicHomepageRedesignTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
        $this->seed(EthiopianLocationsSeeder::class);
    }

    public function test_homepage_loads_successfully_with_status_200(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertViewIs('welcome');
        $response->assertViewHasAll([
            'featuredListings',
            'modeCounts',
            'stats',
            'locations',
            'propertyTypes',
            'propertyCategories',
        ]);
    }

    public function test_homepage_renders_all_core_urbano_sections(): void
    {
        $response = $this->get('/');

        // 1. Hero & Branding
        $response->assertSee('Find Your Place in Ethiopia.');
        $response->assertSee('EthioProperty');

        // 2. Search Capsule & Filters
        $response->assertSee('For Sale');
        $response->assertSee('For Rent');
        $response->assertSee('Commercial Lease');
        $response->assertSee('Short Stays');
        $response->assertSee('Search Properties');

        // 3. Trust Highlights
        $response->assertSee('100% ETB Compliance');
        $response->assertSee('Tiered Verification');
        $response->assertSee('PostGIS Spatial Accuracy');
        $response->assertSee('Ethiopian Calendar Sync');

        // 4. About ERE Section
        $response->assertSee('A Modern Real Estate Infrastructure Built for Ethiopia.');
        $response->assertSee('Diaspora Protected');

        // 5. Featured Properties Heading & Category Dock
        $response->assertSee('Featured Properties');
        $response->assertSee('Live Category Preview');
        $response->assertSee('featured-category-tabs');
        $response->assertSee('All Properties');
        $response->assertSee('Houses');
        $response->assertSee('Villas');
        $response->assertSee('Apartments');
        $response->assertSee('Short Stays');

        // 6. Marketplace Statistics
        $response->assertSee('Published Listings');
        $response->assertSee('Verified Properties');
        $response->assertSee('Cities &amp; Subcities', false);

        // 7. Services
        $response->assertSee('Property Acquisitions');
        $response->assertSee('Verified Short Stays');
        $response->assertSee('Commercial &amp; Land Leases', false);

        // 8. How ERE Works
        $response->assertSee('How EthioProperty Works');
        $response->assertSee('Discover &amp; Filter', false);
        $response->assertSee('Verify &amp; Inquire', false);
        $response->assertSee('Transact Securely');

        // 9. District Guide
        $response->assertSee('Addis Ababa District Guide');
        $response->assertSee('Bole');
        $response->assertSee('Kazanchis');
        $response->assertSee('Old Airport');

        // 10. Footer & Currency Verification
        $response->assertSee('Browse All Properties');
        $response->assertSee('ETB Currency Verified');
        $response->assertDontSee('Subscribe For Latest Property Alerts');
    }

    public function test_homepage_displays_real_published_listings_with_property_cards(): void
    {
        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'first_name' => 'Marketplace',
            'last_name' => 'Owner',
            'name' => 'Marketplace Owner',
            'email' => 'owner_'.uniqid().'@example.com',
            'password' => bcrypt('Password123!'),
            'phone' => '+251911223344',
            'phone_privacy' => 'show_phone',
            'status' => 'active',
        ]);

        $category = PropertyCategory::first();
        $type = PropertyType::first();
        $city = Location::where('level', 'city')->first();
        $listingType = ListingType::firstOrCreate(
            ['code' => 'STANDARD'],
            ['name_en' => 'Standard Listing', 'slug' => 'standard', 'transaction_mode' => 'BUY']
        );

        $property = Property::create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-TEST-HOME-001',
            'title_en' => 'Grand Diplomatic Residence in Old Airport',
            'owner_id' => $user->id,
            'category_id' => $category->id,
            'property_type_id' => $type->id,
            'city_id' => $city?->id,
            'price' => 65000000.00,
            'currency' => 'ETB',
            'bedrooms' => 5,
            'bathrooms' => 4,
            'building_area_sqm' => 450,
            'latitude' => 9.01,
            'longitude' => 38.75,
            'status' => 'available',
            'verification_level' => 3,
        ]);

        $listing = Listing::create([
            'uuid' => (string) Str::uuid(),
            'listing_code' => 'ETH-TEST-LST-001',
            'property_id' => $property->id,
            'listing_type_id' => $listingType->id,
            'published_by_user_id' => $user->id,
            'slug' => 'grand-diplomatic-residence-old-airport',
            'transaction_mode' => 'BUY',
            'price_etb' => 65000000.00,
            'status' => ListingStatus::Published->value,
            'published_at' => now(),
        ]);

        $response = $this->get('/');

        $response->assertStatus(200);
        $response->assertSee('Grand Diplomatic Residence in Old Airport');
        $response->assertSee('65,000,000');
        $response->assertSee('ETB');
        $response->assertSee('ETH-TEST-HOME-001');
        $response->assertSee('5</strong> Beds', false);
        $response->assertSee('4</strong> Baths', false);
        $response->assertSee('450</strong> m²', false);
    }

    public function test_homepage_multilingual_rendering_amharic(): void
    {
        $response = $this->get('/?lang=am');

        $response->assertStatus(200);
        $response->assertSee('በኢትዮጵያ ውስጥ የእርስዎን ምርጥ ንብረት ያግኙ።');
        $response->assertSee('ለሽያጭ');
        $response->assertSee('ለኪራይ');
        $response->assertSee('ተለይተው የቀረቡ ንብረቶች');
        $response->assertSee('የተለጠፉ ንብረቶች');
        $response->assertSee('የተረጋገጡ ንብረቶች');
        $response->assertSee('ኢትዮ ፕሮፐርቲ እንዴት ይሰራል?');
    }

    public function test_homepage_multilingual_rendering_afaan_oromoo(): void
    {
        $response = $this->get('/?lang=om');

        $response->assertStatus(200);
        $response->assertSee('Ityoophiyaa Keessatti Manaafi Qabeenya Filatamaa Argadhaa.');
        $response->assertSee('Bittaa / Gurgurtaaf');
        $response->assertSee('Kireeffachuuf');
        $response->assertSee('Qabeenya Filataman');
        $response->assertSee('Qabeenya Maxxanfaman');
        $response->assertSee('EthioProperty Akkamiin Hojjeta?');
    }

    public function test_homepage_search_capsule_submits_valid_filters_to_marketplace_search(): void
    {
        $response = $this->get('/search?transaction_mode=BUY&location=addis-ababa&max_price=30000000');

        $response->assertStatus(200);
        $response->assertViewIs('marketplace.search-split-view');
    }

    public function test_homepage_renders_live_agents_partners_and_is_customizable_via_cma(): void
    {
        $this->seed(CmaSeeder::class);

        $agentUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Kaleb Tadesse',
            'email' => 'kaleb_'.uniqid().'@example.com',
            'phone' => '+251911778899',
            'password' => bcrypt('Password123!'),
            'status' => 'active',
        ]);

        AgentProfile::query()->create([
            'uuid' => (string) Str::uuid(),
            'agent_code' => 'AGT-ETH-HOME01',
            'user_id' => $agentUser->id,
            'license_number' => 'LIC-ET-9901',
            'specialization' => 'luxury_residential',
            'average_rating' => 4.95,
            'is_verified_agent' => true,
            'status' => 'active',
        ]);

        Company::query()->create([
            'uuid' => (string) Str::uuid(),
            'owner_user_id' => $agentUser->id,
            'legal_name' => 'Addis Skyline Developers PLC',
            'trade_name' => 'Addis Skyline',
            'slug' => 'addis-skyline-'.uniqid(),
            'company_type' => 'developer',
            'status' => 'verified',
            'is_verified' => true,
            'is_active' => true,
            'verification_level' => 3,
        ]);

        $homeResponse = $this->get(route('home'));
        $homeResponse->assertOk();
        $homeResponse->assertSee('Search By Property Requirement');
        $homeResponse->assertSee('/search?mode=BUY', false);
        $homeResponse->assertSee('/search?mode=RENT', false);
        $homeResponse->assertSee('/search?mode=LEASE', false);
        $homeResponse->assertSee('/search?category=land', false);
        $homeResponse->assertSee('/stays', false);
        $homeResponse->assertSee('/projects', false);
        $homeResponse->assertSee('vivaCuratedMap', false);
        $homeResponse->assertSee('Our Happy Homeowners');
        $homeResponse->assertSee('Meet Our Real Estate Team');
        $homeResponse->assertSee('Kaleb Tadesse');
        $homeResponse->assertSee('Addis Skyline');

        // Verify /favorites renders cleanly for authenticated users without Blade syntax errors
        $favResponse = $this->actingAs($agentUser)->get(route('favorites.index'));
        $favResponse->assertOk();
        $favResponse->assertSee('Saved Listings &amp; Favorites', false);

        // Customize & toggle marquee_banner via CMA admin endpoint
        $admin = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'CMA Admin',
            'email' => 'cmaadmin_'.uniqid().'@example.com',
            'phone' => '+251911665544',
            'password' => bcrypt('Password123!'),
            'status' => 'active',
        ]);
        $admin->assignRoleBySlug('super_admin');

        $homePage = CmaPage::query()->where('slug', 'home')->firstOrFail();
        $marqueeSection = CmaSection::query()
            ->where('page_id', $homePage->id)
            ->where('section_key', 'marquee_banner')
            ->firstOrFail();

        $this->actingAs($admin)->put(route('admin.cma.sections.update', $marqueeSection), [
            'name' => 'Custom Orange Ticker',
            'settings' => [
                'phrases_csv' => 'Exclusive Bole Penthouses 2026 | Zero Commission Broker Deals',
                'speed_seconds' => 28,
            ],
        ])->assertRedirect();

        $updatedHome = $this->get(route('home'));
        $updatedHome->assertOk();
        $updatedHome->assertSee('Exclusive Bole Penthouses 2026');

        // Toggle off marquee_banner in CMA and verify it stops rendering
        $this->actingAs($admin)->post(route('admin.cma.sections.toggle', $marqueeSection))
            ->assertRedirect();

        $hiddenHome = $this->get(route('home'));
        $hiddenHome->assertOk();
        $hiddenHome->assertDontSee('Exclusive Bole Penthouses 2026');
    }
}
