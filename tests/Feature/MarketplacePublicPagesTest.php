<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Agency\Models\AgentProfile;
use App\Domains\Company\Models\Company;
use App\Domains\Experience\Models\TourismExperience;
use App\Domains\Listing\Models\Listing;
use App\Domains\Location\Models\Location;
use App\Domains\ProfessionalServices\Models\ProfessionalProfile;
use App\Domains\ProfessionalServices\Models\ProfessionalServiceBooking;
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

    public function test_public_experience_details_render_for_unrated_experiences(): void
    {
        $host = User::query()->firstOrFail();
        $experience = TourismExperience::create([
            'experience_code' => 'EXP-UI-TEST-001',
            'slug' => 'coffee-ceremony-ui-test',
            'host_user_id' => $host->id,
            'city' => 'Addis Ababa',
            'category' => 'coffee_ceremony',
            'title_en' => 'Coffee Ceremony UI Test',
            'title_am' => 'የቡና ስነ-ስርዓት ሙከራ',
            'title_om' => 'Sirna Bunaa Qormaata',
            'description_en' => 'A public experience used to verify the detail page.',
            'description_am' => 'የዝርዝር ገጹን ለማረጋገጥ የተጠቀመ ልምድ።',
            'description_om' => 'Muxannoo fuula isaa mirkaneessuuf fayyadu.',
            'price_per_person_etb' => 850,
            'status' => 'published',
        ]);

        $response = $this->get(route('experiences.show', $experience->slug));

        $response->assertOk();
        $response->assertSee('Coffee Ceremony UI Test');
        $response->assertSee('EthioProperty');
        $response->assertSee('Coffee Ceremony');
        $response->assertDontSee('(0 reviews)');
    }

    public function test_professional_directory_and_profile_render_biographies_in_the_selected_locale(): void
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Localization Test Professional',
            'phone' => '+2519'.random_int(10000000, 99999999),
            'status' => 'active',
        ]);
        $profile = ProfessionalProfile::create([
            'professional_code' => 'PRO-UI-TEST-001',
            'user_id' => $user->id,
            'profession_type' => 'licensed_valuer',
            'primary_city' => 'Addis Ababa',
            'bio_en' => 'English biography for localization test.',
            'bio_am' => 'የባለሙያው የአማርኛ መግለጫ።',
            'bio_om' => 'Ibsa ogeessaa Afaan Oromoo.',
            'profile_status' => 'active',
        ]);

        $directoryResponse = $this->get(route('professionals.index', ['lang' => 'am']));
        $profileResponse = $this->get(route('professionals.show', [
            'code' => $profile->professional_code,
            'lang' => 'am',
        ]));

        $directoryResponse->assertOk();
        $directoryResponse->assertSee('የባለሙያው የአማርኛ መግለጫ።');
        $directoryResponse->assertDontSee('English biography for localization test.');

        $profileResponse->assertOk();
        $profileResponse->assertSee('የባለሙያው የአማርኛ መግለጫ።');
        $profileResponse->assertDontSee('English biography for localization test.');
    }

    public function test_professional_registration_preserves_input_after_validation_failure(): void
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Professional Registration Test',
            'phone' => '+2519'.random_int(10000000, 99999999),
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)
            ->from(route('professionals.register'))
            ->post(route('professionals.register.store'), [
                'profession_type' => 'architect',
                'license_number' => 'LIC-REG-TEST-001',
                'primary_city' => 'Addis Ababa',
                'license_issue_date' => '2024-02-01',
                'license_expiry_date' => '2028-02-01',
                'estimated_turnaround_days' => 0,
                'bio_en' => 'English profile biography.',
                'bio_am' => 'የመገለጫ የአማርኛ መግለጫ።',
                'bio_om' => 'Ibsa Afaan Oromoo.',
            ]);

        $response->assertRedirectBackWithErrors(['estimated_turnaround_days']);

        $formResponse = $this->get(route('professionals.register'));

        $formResponse->assertOk();
        $formResponse->assertSee('value="architect" selected', false);
        $formResponse->assertSee('value="LIC-REG-TEST-001"', false);
        $formResponse->assertSee('value="2024-02-01"', false);
        $formResponse->assertSee('value="2028-02-01"', false);
        $formResponse->assertSee('value="0"', false);
        $formResponse->assertSee('English profile biography.');
        $formResponse->assertSee('የመገለጫ የአማርኛ መግለጫ።');
        $formResponse->assertSee('Ibsa Afaan Oromoo.');
    }

    public function test_professional_booking_form_shows_validation_errors_and_preserves_input(): void
    {
        $client = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Professional Service Client',
            'phone' => '+2519'.random_int(10000000, 99999999),
            'status' => 'active',
        ]);
        $professional = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Professional Service Provider',
            'phone' => '+2519'.random_int(10000000, 99999999),
            'status' => 'active',
        ]);
        $profile = ProfessionalProfile::query()->create([
            'professional_code' => 'PRO-BOOK-UI-TEST-001',
            'user_id' => $professional->id,
            'profession_type' => 'licensed_valuer',
            'primary_city' => 'Addis Ababa',
            'starting_fee_etb' => 1500,
            'profile_status' => 'active',
        ]);

        $response = $this->followingRedirects()
            ->actingAs($client)
            ->from(route('professionals.show', $profile->professional_code))
            ->post(route('professionals.book', $profile), [
                'service_scope' => 'structural_inspection',
                'requested_date' => '2000-01-01',
                'property_id' => '42',
                'client_instructions' => 'Check the building foundation.',
            ]);

        $response->assertOk();
        $response->assertSee('value="structural_inspection" selected', false);
        $response->assertSee('value="2000-01-01"', false);
        $response->assertSee('value="42"', false);
        $response->assertSee('Check the building foundation.');
        $response->assertSee('The requested date field must be a date after or equal to today.');
    }

    public function test_professional_can_retry_schedule_after_validation_error(): void
    {
        $professional = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Scheduling Professional',
            'phone' => '+2519'.random_int(10000000, 99999999),
            'status' => 'active',
        ]);
        $client = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Scheduling Client',
            'phone' => '+2519'.random_int(10000000, 99999999),
            'status' => 'active',
        ]);
        $profile = ProfessionalProfile::query()->create([
            'professional_code' => 'PRO-SCHEDULE-UI-TEST-001',
            'user_id' => $professional->id,
            'profession_type' => 'licensed_valuer',
            'primary_city' => 'Addis Ababa',
            'profile_status' => 'active',
        ]);
        $booking = ProfessionalServiceBooking::query()->create([
            'uuid' => (string) Str::uuid(),
            'booking_code' => 'PSB-SCHEDULE-UI-TEST-001',
            'professional_profile_id' => $profile->id,
            'client_user_id' => $client->id,
            'service_scope' => 'statutory_valuation',
            'requested_date' => now()->addDays(2)->toDateString(),
            'agreed_fee_etb' => 1500,
            'status' => 'accepted',
        ]);

        $response = $this->followingRedirects()
            ->actingAs($professional)
            ->from(route('services.bookings.show', $booking->booking_code))
            ->post(route('services.bookings.status', $booking->booking_code), [
                'status' => 'scheduled',
                'scheduled_site_visit_at' => 'not-a-date',
            ]);

        $response->assertOk();
        $response->assertSee('The scheduled site visit at field must be a valid date.');
        $response->assertSee('openScheduleModal: true', false);
        $response->assertSee('value="not-a-date"', false);
        $this->assertSame('accepted', $booking->fresh()->status);

        $scheduledAt = now()->addDays(3)->setTime(10, 30);
        $successfulResponse = $this->post(route('services.bookings.status', $booking->booking_code), [
            'status' => 'scheduled',
            'scheduled_site_visit_at' => $scheduledAt->format('Y-m-d\\TH:i'),
        ]);

        $successfulResponse->assertRedirect(route('services.bookings.show', $booking->booking_code));
        $this->assertSame('scheduled', $booking->fresh()->status);
        $this->assertSame(
            $scheduledAt->format('Y-m-d H:i'),
            $booking->fresh()->scheduled_site_visit_at->format('Y-m-d H:i')
        );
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
