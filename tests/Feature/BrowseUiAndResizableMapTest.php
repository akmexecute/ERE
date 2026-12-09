<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Developer\Enums\ProjectStatus;
use App\Domains\Developer\Models\DeveloperProfile;
use App\Domains\Developer\Models\DevelopmentProject;
use App\Domains\Host\Models\Host;
use App\Domains\Listing\Enums\ListingStatus;
use App\Domains\Listing\Models\Listing;
use App\Domains\Listing\Models\ListingType;
use App\Domains\Location\Models\Location;
use App\Domains\Property\Enums\PropertyStatus;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\Stay\Models\StayListingProfile;
use App\Domains\User\Models\User;
use Database\Seeders\EthiopianLocationsSeeder;
use Database\Seeders\MarketplacePublicDirectorySeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Database\Seeders\SystemTranslationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

final class BrowseUiAndResizableMapTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
        $this->seed(EthiopianLocationsSeeder::class);
        $this->seed(SystemTranslationSeeder::class);
        $this->seed(MarketplacePublicDirectorySeeder::class);
    }

    public function test_buy_rent_lease_and_land_search_routes_render_hero_type6_cards_and_resizable_map(): void
    {
        $routes = [
            ['/search?mode=BUY', 'Properties for Sale', 'Buy'],
            ['/search?mode=RENT', 'Properties for Rent', 'Rent'],
            ['/search?mode=LEASE', 'Commercial &amp; Land Leases', 'Lease'],
            ['/search?category=land', 'Land &amp; Investment Plots', 'Land'],
        ];

        foreach ($routes as [$uri, $heading, $crumb]) {
            $response = $this->get($uri);

            $response->assertOk();
            $response->assertSee($heading, false);
            $response->assertSee($crumb);
            $response->assertSee('viva-type6-card', false);
            $response->assertSee('ere-split-resizer', false);
            $response->assertSee('toggleMapPanel()', false);
            $response->assertSee('startMapResize($event)', false);
            $response->assertSee('id="ep-split-map"', false);
            $response->assertSee('onLeave()', false);
            $response->assertSee('currentMeta()', false);
            $response->assertSee('Documents Submitted (Level 3)');
            $response->assertDontSee("transactionMode = 'BUY'", false);
            $response->assertDontSee("transactionMode = 'RENT'", false);
            $response->assertDontSee("transactionMode = 'LEASE'", false);
            $response->assertSee('name="property_type"', false);
            $response->assertSee('name="transaction_mode"', false);
            $response->assertSee('name="category"', false);
        }
    }

    public function test_search_filters_by_title_property_code_and_hybrid_keywords(): void
    {
        $seller = User::query()->firstOrFail();
        $category = PropertyCategory::query()->where('code', 'RES')->firstOrFail();
        $type = PropertyType::query()->where('code', 'VILLA')->firstOrFail();
        $city = Location::query()->where('slug', 'addis-ababa')->firstOrFail();
        $saleType = ListingType::query()->where('code', 'FOR_SALE')->firstOrFail();

        $propMatch = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-AA-KEY-0091',
            'owner_id' => $seller->id,
            'category_id' => $category->id,
            'property_type_id' => $type->id,
            'city_id' => $city->id,
            'title_en' => 'Unique Sapphire Ambassador Palace',
            'bedrooms' => 5,
            'bathrooms' => 4,
            'building_area_sqm' => 420,
            'status' => PropertyStatus::Available->value,
        ]);

        Listing::query()->create([
            'uuid' => (string) Str::uuid(),
            'listing_code' => 'LST-KEY-0091',
            'slug' => 'unique-sapphire-ambassador-palace',
            'property_id' => $propMatch->id,
            'published_by_user_id' => $seller->id,
            'listing_type_id' => $saleType->id,
            'transaction_mode' => 'BUY',
            'price_etb' => 55_000_000,
            'currency' => 'ETB',
            'status' => ListingStatus::Published->value,
            'published_at' => now(),
        ]);

        // 1. Exact title keyword match returns only matching listing
        $titleResponse = $this->get('/search?mode=BUY&q=Sapphire');
        $titleResponse->assertOk();
        $titleItems = $titleResponse->viewData('listingsJson');
        $this->assertCount(1, $titleItems);
        $this->assertSame('ETH-AA-KEY-0091', $titleItems[0]['code']);

        // 2. Exact property code search returns only that property
        $codeResponse = $this->get('/search?mode=BUY&q=ETH-AA-KEY-0091');
        $codeResponse->assertOk();
        $codeItems = $codeResponse->viewData('listingsJson');
        $this->assertCount(1, $codeItems);
        $this->assertSame('Unique Sapphire Ambassador Palace', $codeItems[0]['title']);

        // 3. Hybrid query mixing title keyword + structured property type returns matching item only
        $hybridResponse = $this->get('/search?mode=BUY&q=Sapphire+Villa');
        $hybridResponse->assertOk();
        $hybridItems = $hybridResponse->viewData('listingsJson');
        $this->assertCount(1, $hybridItems);

        // 4. Unmatched keyword returns zero listings instead of returning all
        $missResponse = $this->get('/search?mode=BUY&q=ZzzNoSuchTerm999');
        $missResponse->assertOk();
        $this->assertCount(0, $missResponse->viewData('listingsJson'));

        // 5. Location keyword inside title without subcity_id still matches when searching by location
        $titleLocProp = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-AA-LOC-0092',
            'owner_id' => $seller->id,
            'category_id' => $category->id,
            'property_type_id' => $type->id,
            'city_id' => $city->id,
            'subcity_id' => null,
            'title_en' => 'Signature Luxury Residence in Bole',
            'bedrooms' => 4,
            'bathrooms' => 3,
            'building_area_sqm' => 350,
            'status' => PropertyStatus::Available->value,
        ]);
        Listing::query()->create([
            'uuid' => (string) Str::uuid(),
            'listing_code' => 'LST-LOC-0092',
            'slug' => 'signature-luxury-residence-in-bole',
            'property_id' => $titleLocProp->id,
            'published_by_user_id' => $seller->id,
            'listing_type_id' => $saleType->id,
            'transaction_mode' => 'BUY',
            'price_etb' => 42_000_000,
            'currency' => 'ETB',
            'status' => ListingStatus::Published->value,
            'published_at' => now(),
        ]);

        $boleResponse = $this->get('/search?mode=BUY&q=Bole');
        $boleResponse->assertOk();
        $boleTitles = array_column($boleResponse->viewData('listingsJson'), 'title');
        $this->assertContains('Signature Luxury Residence in Bole', $boleTitles);

        // 6. Searching explicit keyword 'rent' under explicit mode BUY matches keyword instead of dropping term
        $rentWordProp = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-AA-WORD-0093',
            'owner_id' => $seller->id,
            'category_id' => $category->id,
            'property_type_id' => $type->id,
            'city_id' => $city->id,
            'title_en' => 'rent',
            'status' => PropertyStatus::Available->value,
        ]);
        Listing::query()->create([
            'uuid' => (string) Str::uuid(),
            'listing_code' => 'LST-WORD-0093',
            'slug' => 'rent-word-test-listing',
            'property_id' => $rentWordProp->id,
            'published_by_user_id' => $seller->id,
            'listing_type_id' => $saleType->id,
            'transaction_mode' => 'BUY',
            'price_etb' => 12_000_000,
            'currency' => 'ETB',
            'status' => ListingStatus::Published->value,
            'published_at' => now(),
        ]);

        $wordResponse = $this->get('/search?mode=BUY&q=rent');
        $wordResponse->assertOk();
        $wordItems = $wordResponse->viewData('listingsJson');
        $this->assertCount(1, $wordItems);
        $this->assertSame('rent', $wordItems[0]['title']);

        // 7. Bare /search (without ?mode=) includes listings across all active modes
        $allModesResponse = $this->get('/search');
        $allModesResponse->assertOk();
        $modes = array_unique(array_column($allModesResponse->viewData('listingsJson'), 'transaction_mode'));
        $this->assertContains('BUY', $modes);
        $this->assertContains('RENT', $modes);
    }

    public function test_stays_route_renders_hero_type6_cards_and_resizable_map(): void
    {
        $user = User::query()->firstOrFail();
        $host = Host::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'host_type' => 'individual_owner',
            'display_name' => 'UI Stay Host',
            'payout_schedule' => 'after_checkin',
        ]);

        $category = PropertyCategory::query()->where('code', 'RES')->firstOrFail();
        $type = PropertyType::query()->firstOrFail();
        $city = Location::query()->where('slug', 'addis-ababa')->firstOrFail();

        $property = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-AA-STAY-UI-01',
            'owner_id' => $user->id,
            'category_id' => $category->id,
            'property_type_id' => $type->id,
            'city_id' => $city->id,
            'title_en' => 'Type 6 Executive Bole Residence',
            'latitude' => 8.9954,
            'longitude' => 38.7891,
            'status' => PropertyStatus::Available->value,
            'verification_level' => 3,
        ]);

        $listingType = ListingType::query()->firstOrCreate(
            ['code' => 'SHORT_STAY_ENTIRE'],
            [
                'slug' => 'short-stay-entire',
                'transaction_mode' => 'STAY',
                'name_en' => 'Short Stay',
                'name_am' => 'የአጭር ጊዜ ቆይታ',
                'name_om' => 'Turtii Gabaabaa',
            ]
        );

        $listing = Listing::query()->create([
            'uuid' => (string) Str::uuid(),
            'listing_code' => 'LST-STAY-UI-01',
            'slug' => 'type-6-executive-bole-residence',
            'property_id' => $property->id,
            'published_by_user_id' => $user->id,
            'listing_type_id' => $listingType->id,
            'transaction_mode' => 'STAY',
            'price_etb' => 7500,
            'currency' => 'ETB',
            'status' => ListingStatus::Published->value,
            'published_at' => now(),
        ]);

        StayListingProfile::query()->create([
            'listing_id' => $listing->id,
            'property_id' => $property->id,
            'host_id' => $host->id,
            'accommodation_model' => 'entire_place',
            'max_guests' => 4,
            'base_nightly_rate_etb' => 7500,
            'instant_book_enabled' => true,
            'cancellation_policy' => 'flexible',
        ]);

        $response = $this->get(route('stays.index'));

        $response->assertOk();
        $response->assertSee('Verified Short Stays');
        $response->assertSee('Type 6 Executive Bole Residence');
        $response->assertSee('viva-type6-card', false);
        $response->assertSee('ere-split-resizer', false);
        $response->assertSee('toggleMapPanel()', false);
        $response->assertSee('startMapResize($event)', false);
        $response->assertSee('id="ere-stays-map"', false);
    }

    public function test_projects_route_renders_hero_type6_cards_and_resizable_map(): void
    {
        $user = User::query()->firstOrFail();
        $companyId = DB::table('companies')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'owner_user_id' => $user->id,
            'legal_name' => 'Bole Skyline Developers PLC',
            'company_type' => 'developer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $developer = DeveloperProfile::query()->create([
            'company_id' => $companyId,
            'user_id' => $user->id,
            'developer_code' => 'DEV-UI-01',
            'verification_status' => 'verified',
        ]);

        DevelopmentProject::query()->create([
            'developer_id' => $developer->id,
            'company_id' => $companyId,
            'project_code' => 'PRJ-UI-01',
            'slug' => 'bole-skyline-type6-community',
            'title_en' => 'Bole Skyline Type 6 Community',
            'project_type' => 'residential_complex',
            'status' => ProjectStatus::UnderConstruction,
            'overall_progress_pct' => 62.5,
            'latitude' => 9.0185,
            'longitude' => 38.7655,
        ]);

        $response = $this->get(route('projects.index'));

        $response->assertOk();
        $response->assertSee('Masterplanned Developments');
        $response->assertSee('Bole Skyline Type 6 Community');
        $response->assertSee('viva-type6-card', false);
        $response->assertSee('ere-split-resizer', false);
        $response->assertSee('toggleMapPanel()', false);
        $response->assertSee('startMapResize($event)', false);
        $response->assertSee('id="ere-projects-map"', false);
        $response->assertSee('name="q"', false);
        $response->assertSee('name="project_type"', false);
        $response->assertSee('name="status"', false);
        $response->assertSee('name="verified_only"', false);
    }

    public function test_projects_route_filters_by_keyword_type_status_and_verified_permit(): void
    {
        $user = User::query()->firstOrFail();
        $companyId = DB::table('companies')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'owner_user_id' => $user->id,
            'legal_name' => 'Zemen Horizon Developers PLC',
            'company_type' => 'developer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $developer = DeveloperProfile::query()->create([
            'company_id' => $companyId,
            'user_id' => $user->id,
            'developer_code' => 'DEV-FILT-01',
            'verification_status' => 'verified',
        ]);

        $city = Location::query()->where('slug', 'addis-ababa')->firstOrFail();

        DevelopmentProject::query()->create([
            'developer_id' => $developer->id,
            'company_id' => $companyId,
            'city_id' => $city->id,
            'project_code' => 'PRJ-SAPPHIRE-01',
            'slug' => 'sapphire-kazanchis-tower',
            'title_en' => 'Sapphire Kazanchis Commercial Tower',
            'project_type' => 'commercial_tower',
            'status' => ProjectStatus::UnderConstruction,
            'building_permit_number' => 'AA/CON/BP-2026-0991',
            'overall_progress_pct' => 75.0,
        ]);

        DevelopmentProject::query()->create([
            'developer_id' => $developer->id,
            'company_id' => $companyId,
            'city_id' => $city->id,
            'project_code' => 'PRJ-PLAIN-02',
            'slug' => 'plain-villa-community',
            'title_en' => 'Summit Villa Enclave',
            'project_type' => 'villa_community',
            'status' => ProjectStatus::Planning,
            'building_permit_number' => null,
            'overall_progress_pct' => 15.0,
        ]);

        // 1. Keyword search matches title / company / permit
        $keywordResp = $this->get(route('projects.index', ['q' => 'Sapphire']));
        $keywordResp->assertOk();
        $keywordResp->assertSee('Sapphire Kazanchis Commercial Tower');
        $keywordResp->assertDontSee('Summit Villa Enclave');

        // 2. Project type + lifecycle status + verified permit filter
        $filteredResp = $this->get(route('projects.index', [
            'project_type' => 'commercial_tower',
            'status' => 'under_construction',
            'verified_only' => '1',
        ]));
        $filteredResp->assertOk();
        $filteredResp->assertSee('Sapphire Kazanchis Commercial Tower');
        $filteredResp->assertDontSee('Summit Villa Enclave');

        // 3. Unmatched search renders clean empty state with reset link
        $emptyResp = $this->get(route('projects.index', ['q' => 'NonExistentProjectXYZ']));
        $emptyResp->assertOk();
        $emptyResp->assertSee('No development projects found');
        $emptyResp->assertSee('Reset All Filters');
    }
}
