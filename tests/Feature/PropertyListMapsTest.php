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

final class PropertyListMapsTest extends TestCase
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

    public function test_listings_page_renders_map_panel_script_and_marker_coordinates(): void
    {
        $response = $this->get(route('listings.index'));

        $response->assertOk();
        $response->assertSee('data-map-panel', false);
        $response->assertSee('id="ere-leaflet-map"', false);
        $response->assertSee('listings-map', false);
        $response->assertSee('data-markers=', false);
    }

    public function test_search_split_view_renders_roadmap_and_satellite_map_switcher(): void
    {
        $response = $this->get(route('marketplace.search'));

        $response->assertOk();
        $response->assertSee('id="ep-split-map"', false);
        $response->assertSee("setMapStyle('roadmap')", false);
        $response->assertSee("setMapStyle('satellite')", false);
        $response->assertSee('Roadmap');
        $response->assertSee('Satellite');
        $response->assertSee('roadmapUrl', false);
        $response->assertSee('window.EreMapLayers.createBaseLayerController', false);
        $response->assertSee('window.EreMapLayers.installTrackpadZoom', false);
        $response->assertSee('window.EreMapLayers.createMapConfig', false);
    }

    public function test_property_detail_page_attaches_shared_roadmap_and_satellite_map_controls(): void
    {
        $listing = Listing::query()->where('status', ListingStatus::Published->value)->firstOrFail();

        $response = $this->get(route('listings.show', $listing->slug));

        $response->assertOk();
        $response->assertSee('window.EreMapLayers.attachBaseLayerControl', false);
        $response->assertSee('window.EreMapLayers.observeMapResize', false);
        $response->assertSee('window.EreMapLayers.installTrackpadZoom', false);
    }

    public function test_stays_index_includes_coordinates_and_renders_interactive_map_panel(): void
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Stay Map Host',
            'phone' => '+251911882233',
            'status' => 'active',
        ]);

        $host = Host::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $user->id,
            'host_type' => 'individual_owner',
            'display_name' => 'Stay Map Host',
            'payout_schedule' => 'after_checkin',
        ]);

        $category = PropertyCategory::query()->where('code', 'RES')->firstOrFail();
        $type = PropertyType::query()->firstOrFail();
        $city = Location::query()->where('slug', 'addis-ababa')->firstOrFail();

        $property = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-AA-STAY-MAP-01',
            'owner_id' => $user->id,
            'category_id' => $category->id,
            'property_type_id' => $type->id,
            'city_id' => $city->id,
            'title_en' => 'Bole Map Stay Suite',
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
            'listing_code' => 'LST-STAY-MAP-01',
            'slug' => 'bole-map-stay-suite',
            'property_id' => $property->id,
            'published_by_user_id' => $user->id,
            'listing_type_id' => $listingType->id,
            'transaction_mode' => 'STAY',
            'price_etb' => 6500,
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
            'base_nightly_rate_etb' => 6500,
            'instant_book_enabled' => true,
            'cancellation_policy' => 'flexible',
        ]);

        $response = $this->get(route('stays.index'));

        $response->assertOk();
        $response->assertSee('id="ere-stays-map"', false);
        $response->assertSee('listings-map', false);

        $stays = $response->viewData('stays');
        $matched = collect($stays)->firstWhere('id', $listing->id);

        $this->assertNotNull($matched);
        $this->assertSame(8.9954, $matched['lat']);
        $this->assertSame(38.7891, $matched['lng']);
    }

    public function test_projects_index_renders_interactive_map_panel_and_project_markers(): void
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Project Map Dev',
            'phone' => '+251911773344',
            'status' => 'active',
        ]);

        $companyId = DB::table('companies')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'owner_user_id' => $user->id,
            'legal_name' => 'Addis Horizon Developers PLC',
            'company_type' => 'developer',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $developer = DeveloperProfile::query()->create([
            'company_id' => $companyId,
            'user_id' => $user->id,
            'developer_code' => 'DEV-MAP-TEST',
            'verification_status' => 'verified',
        ]);

        DevelopmentProject::query()->create([
            'developer_id' => $developer->id,
            'company_id' => $companyId,
            'project_code' => 'PRJ-MAP-01',
            'slug' => 'kazanchis-skyline-map-test',
            'title_en' => 'Kazanchis Skyline Map Residences',
            'project_type' => 'residential_complex',
            'status' => ProjectStatus::UnderConstruction,
            'overall_progress_pct' => 45.0,
            'latitude' => 9.0185,
            'longitude' => 38.7655,
        ]);

        $response = $this->get(route('projects.index'));

        $response->assertOk();
        $response->assertSee('id="ere-projects-map"', false);
        $response->assertSee('listings-map', false);
        $response->assertSee('Kazanchis Skyline Map Residences');
    }
}
