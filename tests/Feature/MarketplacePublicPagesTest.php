<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Agency\Models\AgentProfile;
use App\Domains\Company\Models\Company;
use App\Domains\Listing\Models\Listing;
use App\Domains\Location\Models\Location;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\User\Models\User;
use Database\Seeders\EthiopianLocationsSeeder;
use Database\Seeders\MarketplacePublicDirectorySeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Database\Seeders\SystemTranslationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class MarketplacePublicPagesTest extends TestCase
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

    /**
     * Page 1: Property Listings (/listings)
     */
    public function test_public_listings_index_loads_and_displays_published_listings(): void
    {
        $response = $this->get(route('listings.index'));

        $response->assertOk();
        $response->assertSee('Property Listings');
        $response->assertViewHas('paginator');
        $response->assertSee('Filter');
    }

    public function test_public_listings_index_filters_by_transaction_mode(): void
    {
        $response = $this->get(route('listings.index', ['mode' => 'BUY']));

        $response->assertOk();
        $response->assertViewHas('paginator');
        $listings = $response->viewData('paginator');

        foreach ($listings as $listing) {
            $this->assertSame('BUY', $listing->transaction_mode);
        }
    }

    public function test_public_listings_index_hides_draft_and_unpublished_listings(): void
    {
        $category = PropertyCategory::first();
        $type = PropertyType::first();
        $city = Location::where('slug', 'addis-ababa')->first();
        $user = User::first();

        $property = Property::create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'PRP-DRAFT-999',
            'owner_id' => $user->id,
            'category_id' => $category->id,
            'property_type_id' => $type->id,
            'city_id' => $city->id,
            'title_en' => 'Draft Secret Property Nowhere',
            'status' => 'draft',
        ]);

        $draftListing = Listing::create([
            'uuid' => (string) Str::uuid(),
            'listing_code' => 'LST-DRAFT-999',
            'slug' => 'draft-secret-property-nowhere',
            'property_id' => $property->id,
            'published_by_user_id' => $user->id,
            'listing_type_id' => 1,
            'transaction_mode' => 'BUY',
            'price_etb' => 5000000,
            'status' => 'draft',
        ]);

        $response = $this->get(route('listings.index'));
        $response->assertOk();
        $response->assertDontSee('Draft Secret Property Nowhere');
        $response->assertDontSee('LST-DRAFT-999');
    }

    /**
     * Page 2: Property Search Split-View (/search)
     */
    public function test_public_search_split_view_loads_and_contains_map_container(): void
    {
        $response = $this->get(route('marketplace.search'));

        $response->assertOk();
        $response->assertSee('ep-split-map');
        $response->assertSee('Leaflet');
        $response->assertViewHas('paginator');
    }

    public function test_public_search_split_view_filters_by_mode(): void
    {
        $response = $this->get(route('marketplace.search', ['mode' => 'RENT']));

        $response->assertOk();
        $response->assertViewHas('paginator');
        $listings = $response->viewData('paginator');

        foreach ($listings as $listing) {
            $this->assertSame('RENT', $listing->transaction_mode);
        }
    }

    /**
     * Page 3: Property Details (/listings/{slug})
     */
    public function test_public_property_details_page_loads_with_valid_slug(): void
    {
        $listing = Listing::where('status', 'published')->firstOrFail();

        $response = $this->get(route('listings.show', $listing->slug));

        $response->assertOk();
        $response->assertSee($listing->property->title_en);
        $response->assertSee('ETB');
        $response->assertSee('Direct Platform Inquiry');
    }

    public function test_public_property_details_page_returns_404_for_invalid_slug(): void
    {
        $response = $this->get(route('listings.show', 'non-existent-listing-slug-xyz'));

        $response->assertNotFound();
    }

    /**
     * Page 4: Agent Directory & Profiles (/agents, /agents/{code})
     */
    public function test_public_agent_directory_loads_and_displays_verified_agents(): void
    {
        $response = $this->get(route('agents.index'));

        $response->assertOk();
        $response->assertSee('Licensed Real Estate Agents');
        $response->assertSee('Proclamation No. 1357/2024');
        $response->assertSee('AGT-ETH-000186');
        $response->assertViewHas('agents');
    }

    public function test_public_agent_directory_filters_by_specialization(): void
    {
        $response = $this->get(route('agents.index', ['specialization' => 'luxury_residential']));

        $response->assertOk();
        $agents = $response->viewData('agents');

        foreach ($agents as $agent) {
            $this->assertSame('luxury_residential', $agent->specialization);
        }
    }

    public function test_public_agent_profile_displays_agent_details_and_listings(): void
    {
        $agent = AgentProfile::where('agent_code', 'AGT-ETH-000186')->firstOrFail();

        $response = $this->get(route('agents.show', $agent->agent_code));

        $response->assertOk();
        $response->assertSee($agent->user->name);
        $response->assertSee('Procl. 1357/2024 Verified');
        $response->assertSee('Professional Biography');
        $response->assertSee('Closed Transactions');
    }

    public function test_public_agent_profile_returns_404_for_invalid_code(): void
    {
        $response = $this->get(route('agents.show', 'INVALID-AGENT-CODE-999'));

        $response->assertNotFound();
    }

    /**
     * Page 5: Company Directory & Profiles (/companies, /companies/{company})
     */
    public function test_public_company_directory_loads_and_displays_companies(): void
    {
        $response = $this->get(route('companies.index'));

        $response->assertOk();
        $response->assertSee('Real Estate Companies & Developers');
        $response->assertSee('Abyssinia Premier Brokerage');
        $response->assertSee('Entoto Heights Luxury Developments');
        $response->assertViewHas('companies');
    }

    public function test_public_company_directory_filters_by_type(): void
    {
        $response = $this->get(route('companies.index', ['type' => 'developer']));

        $response->assertOk();
        $companies = $response->viewData('companies');

        foreach ($companies as $company) {
            $this->assertSame('developer', $company->company_type);
        }
    }

    public function test_public_company_profile_displays_branding_branches_and_agents(): void
    {
        $company = Company::where('slug', 'abyssinia-premier-brokerage')->firstOrFail();

        $response = $this->get(route('companies.show', $company->slug));

        $response->assertOk();
        $response->assertSee('Abyssinia Premier Brokerage');
        $response->assertSee('--company-accent: '.$company->brand_accent_color, false);
        $response->assertSee('Company Profile & Operations');
        $response->assertSee('Branch Network');
        $response->assertSee('Corporate Inquiries');
    }

    public function test_public_company_profile_returns_404_for_invalid_identifier(): void
    {
        $response = $this->get(route('companies.show', 'non-existent-company-slug'));

        $response->assertNotFound();
    }

    /**
     * Trilingual Localization Integrity
     */
    public function test_trilingual_locale_switching_on_public_marketplace_pages(): void
    {
        // Amharic locale
        app()->setLocale('am');
        $responseAm = $this->get(route('listings.index', ['lang' => 'am']));
        $responseAm->assertOk();
        $responseAm->assertSee('ዝርዝር ቤቶች');

        // Afaan Oromoo locale
        app()->setLocale('om');
        $responseOm = $this->get(route('listings.index', ['lang' => 'om']));
        $responseOm->assertOk();
        $responseOm->assertSee('Tarree Qabeenyaa');

        // Reset locale
        app()->setLocale('en');
    }
}
