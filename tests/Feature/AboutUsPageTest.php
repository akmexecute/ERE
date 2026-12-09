<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Agency\Models\AgentProfile;
use App\Domains\CMA\Models\CmaNavigation;
use App\Domains\Company\Models\Company;
use App\Domains\Developer\Enums\ProjectStatus;
use App\Domains\Developer\Models\DeveloperProfile;
use App\Domains\Developer\Models\DevelopmentProject;
use App\Domains\Listing\Enums\ListingStatus;
use App\Domains\Listing\Models\Listing;
use App\Domains\Listing\Models\ListingType;
use App\Domains\Location\Models\Location;
use App\Domains\Property\Enums\PropertyStatus;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\Support\Models\ContactInquiry;
use App\Domains\User\Models\User;
use Database\Seeders\CmaSeeder;
use Database\Seeders\EthiopianLocationsSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AboutUsPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
        $this->seed(EthiopianLocationsSeeder::class);
        $this->seed(CmaSeeder::class);
    }

    public function test_homepage_and_cma_navigation_include_about_us_link_across_locales(): void
    {
        $this->assertTrue(
            CmaNavigation::query()
                ->where('location', CmaNavigation::LOCATION_HEADER)
                ->where('url', '/about')
                ->where('is_enabled', true)
                ->exists()
        );

        $enHome = $this->get(route('home'));
        $enHome->assertOk();
        $enHome->assertSee('About Us');
        $enHome->assertSee('/about', false);

        $amHome = $this->get('/?lang=am');
        $amHome->assertOk();
        $amHome->assertSee('ስለ እኛ');

        $omHome = $this->get('/?lang=om');
        $omHome->assertOk();
        $omHome->assertSee("Waa'ee Keenya");
    }

    public function test_about_page_renders_all_three_sticky_chapters_with_live_system_data(): void
    {
        $owner = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'first_name' => 'Abebe',
            'last_name' => 'Tadesse',
            'name' => 'Abebe Tadesse',
            'email' => 'abebe_about@example.com',
            'password' => bcrypt('Password123!'),
            'phone' => '+251911334455',
            'verification_level' => 2,
            'status' => 'active',
        ]);

        $company = Company::query()->create([
            'uuid' => (string) Str::uuid(),
            'owner_user_id' => $owner->id,
            'legal_name' => 'Bole Skyline Realty PLC',
            'trade_name' => 'Bole Skyline',
            'slug' => 'bole-skyline-realty',
            'company_type' => 'brokerage',
            'status' => 'verified',
            'verification_level' => 3,
        ]);

        $developer = DeveloperProfile::query()->create([
            'company_id' => $company->id,
            'user_id' => $owner->id,
            'developer_code' => 'DEV-ABT-001',
            'verification_status' => 'verified',
        ]);

        AgentProfile::query()->create([
            'user_id' => $owner->id,
            'company_id' => $company->id,
            'agent_code' => 'AGT-ETH-001',
            'specialization' => 'luxury_residential',
            'status' => 'active',
            'is_verified_agent' => true,
            'average_rating' => 4.9,
        ]);

        $city = Location::query()->where('level', 'city')->first();
        $subcity = Location::query()->where('level', 'subcity')->first();
        $category = PropertyCategory::query()->where('code', 'RES')->first();
        $propertyType = PropertyType::query()->first();
        $listingType = ListingType::query()->where('code', 'FOR_SALE')->first();

        if ($category && $propertyType && $listingType) {
            $property = Property::query()->create([
                'uuid' => (string) Str::uuid(),
                'property_code' => 'PRP-ABT-001',
                'owner_id' => $owner->id,
                'category_id' => $category->id,
                'property_type_id' => $propertyType->id,
                'title_en' => 'Bole Atlas Architectural Villa',
                'city_id' => $city?->id,
                'subcity_id' => $subcity?->id,
                'verification_level' => 2,
                'status' => PropertyStatus::Available,
            ]);

            Listing::query()->create([
                'uuid' => (string) Str::uuid(),
                'listing_code' => 'LST-ABT-001',
                'property_id' => $property->id,
                'published_by_user_id' => $owner->id,
                'listing_type_id' => $listingType->id,
                'transaction_mode' => 'BUY',
                'slug' => 'bole-atlas-villa-about-test',
                'price_etb' => 28_500_000,
                'status' => ListingStatus::Published->value,
                'is_featured' => true,
            ]);
        }

        DevelopmentProject::query()->create([
            'developer_id' => $developer->id,
            'company_id' => $company->id,
            'project_code' => 'PRJ-ABT-001',
            'slug' => 'bole-heights-residences',
            'title_en' => 'Bole Heights Residences',
            'project_type' => 'residential_complex',
            'status' => ProjectStatus::UnderConstruction,
            'overall_progress_pct' => 60.00,
        ]);

        $response = $this->get(route('about'));

        $response->assertOk();
        $response->assertSee('About EthioProperty');
        $response->assertSee('id="about-us"', false);
        $response->assertSee('id="contact-us"', false);
        $response->assertSee('id="faq"', false);
        $response->assertSee('sticky top-[73px]', false);
        $response->assertSee('Property Requirement');
        $response->assertSee('Abebe Tadesse');
        $response->assertSee('id="about-hq-map"', false);
        $response->assertSee('To Know More About Properties');
        $response->assertSee('Bole Medhanialem Corridor');
        $response->assertSee('All You Need to Know.');
        $response->assertSee('Buying &amp; Renting', false);
        $response->assertSee('Payments &amp; Escrow', false);
        $response->assertSee('Verification &amp; Legal', false);
        $response->assertSee('Stays &amp; Projects', false);
        $response->assertSee('4-Eyes Payout Governance', false);

        // Enforce system rule: zero emojis rendered
        $this->assertDoesNotMatchRegularExpression('/[\x{1F300}-\x{1FAFF}]/u', $response->getContent());
    }

    public function test_contact_and_faq_forms_validate_and_persist_inquiries(): void
    {
        // Validation rejects empty consultation payload cleanly into named contactForm error bag
        $invalidContact = $this->from(route('about'))
            ->post(route('about.contact.store'), [
                'source' => 'contact_form',
                'name' => '',
                'email' => 'not-an-email',
                'message' => 'hi',
            ]);

        $invalidContact->assertRedirect(route('about'));
        $invalidContact->assertSessionHasErrorsIn('contactForm', ['name', 'email', 'message']);

        // Valid Consultation Request persists with generated CNT-... tracking reference
        $validContact = $this->post(route('about.contact.store'), [
            'source' => 'contact_form',
            'name' => 'Hanna Tesfaye',
            'email' => 'hanna@example.com',
            'phone' => '+251911223344',
            'topic' => 'verification_kyc',
            'desired_date' => now()->addDays(2)->format('Y-m-d'),
            'desired_time' => '11:00',
            'message' => 'Requesting consultation on Level 3 company verification requirements.',
        ]);

        $validContact->assertRedirect(route('about').'#contact-us');
        $validContact->assertSessionHas('contact_status');

        $contactRecord = ContactInquiry::query()->where('email', 'hanna@example.com')->first();
        $this->assertNotNull($contactRecord);
        $this->assertSame('contact_form', $contactRecord->source);
        $this->assertStringStartsWith('CNT-', $contactRecord->inquiry_code);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'about.contact_inquiry_submitted',
            'auditable_id' => (string) $contactRecord->id,
        ]);

        // Valid FAQ Quick Question persists with phone and redirects to #faq
        $validFaq = $this->post(route('about.contact.store'), [
            'source' => 'faq_quick_form',
            'email' => 'faq_user@example.com',
            'phone' => '+251922334455',
            'message' => 'How does Telebirr payment reconciliation work for lease deposits?',
        ]);

        $validFaq->assertRedirect(route('about').'#faq');
        $validFaq->assertSessionHas('faq_status');

        $this->assertDatabaseHas('contact_inquiries', [
            'source' => 'faq_quick_form',
            'email' => 'faq_user@example.com',
            'name' => 'FAQ Visitor',
        ]);
    }

    public function test_contact_and_faq_routes_redirect_to_respective_about_chapters(): void
    {
        $this->get(route('contact'))->assertRedirect(route('about').'#contact-us');
        $this->get(route('faq'))->assertRedirect(route('about').'#faq');
    }
}
