<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\User\Models\User;
use Database\Seeders\EthiopianLocationsSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Test Suite for ERE Milestone 1 Design System Foundation & Reusable Blade Components.
 *
 * Verifies rendering, semantic variants, accessible attributes, and data integration
 * across all foundational Blade components.
 */
final class EreDesignSystemComponentsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
        $this->seed(EthiopianLocationsSeeder::class);
    }

    public function test_ere_button_renders_primary_variant_with_rolling_effect(): void
    {
        $rendered = Blade::render('<x-ere.button variant="primary">Explore Properties</x-ere.button>');

        $this->assertStringContainsString('bg-ere-primary', $rendered);
        $this->assertStringContainsString('text-ere-black', $rendered);
        $this->assertStringContainsString('rounded-ere-sm', $rendered);
        $this->assertStringContainsString('ere-btn-roll', $rendered);
        $this->assertStringContainsString('ere-btn-roll-inner', $rendered);
        $this->assertStringContainsString('aria-hidden="true"', $rendered);
        $this->assertStringContainsString('Explore Properties', $rendered);
    }

    public function test_ere_button_renders_secondary_and_dark_variants(): void
    {
        $secondary = Blade::render('<x-ere.button variant="secondary">Cancel</x-ere.button>');
        $this->assertStringContainsString('bg-ere-canvas', $secondary);
        $this->assertStringContainsString('border-ere-border', $secondary);

        $dark = Blade::render('<x-ere.button variant="dark">Search</x-ere.button>');
        $this->assertStringContainsString('bg-ere-black', $dark);
        $this->assertStringContainsString('text-white', $dark);
    }

    public function test_ere_button_renders_as_link_when_href_is_provided(): void
    {
        $rendered = Blade::render('<x-ere.button href="/properties" variant="outline">Browse All</x-ere.button>');

        $this->assertStringContainsString('<a', $rendered);
        $this->assertStringContainsString('href="/properties"', $rendered);
        $this->assertStringNotContainsString('<button', $rendered);
    }

    public function test_ere_button_disables_rolling_when_specified_or_disabled(): void
    {
        $rendered = Blade::render('<x-ere.button :rolling="false" disabled>Disabled Action</x-ere.button>');

        $this->assertStringNotContainsString('ere-btn-roll', $rendered);
        $this->assertStringContainsString('disabled', $rendered);
    }

    public function test_ere_price_pill_formats_ethiopian_birr_and_period(): void
    {
        $rendered = Blade::render('<x-ere.price-pill :amount="12500000" currency="ETB" period="mo" />');

        $this->assertStringContainsString('12,500,000', $rendered);
        $this->assertStringContainsString('ETB', $rendered);
        $this->assertStringContainsString('/ mo', $rendered);
        $this->assertStringContainsString('rounded-ere-pill', $rendered);
        $this->assertStringContainsString('bg-ere-canvas', $rendered);
    }

    public function test_ere_badge_renders_controlled_variants_and_dots(): void
    {
        $goldBadge = Blade::render('<x-ere.badge variant="gold" dot>Verified</x-ere.badge>');
        $this->assertStringContainsString('bg-ere-primary', $goldBadge);
        $this->assertStringContainsString('text-ere-black', $goldBadge);
        $this->assertStringContainsString('rounded-full bg-ere-black', $goldBadge);

        $glassBadge = Blade::render('<x-ere.badge variant="glass">For Rent</x-ere.badge>');
        $this->assertStringContainsString('bg-[#1d1d1f]/80', $glassBadge);
        $this->assertStringContainsString('text-white', $glassBadge);
    }

    public function test_ere_section_heading_renders_title_subtitle_and_action(): void
    {
        $rendered = Blade::render('
            <x-ere.section-heading
                title="Featured Listings"
                subtitle="Prime Properties"
                description="High value opportunities across Addis Ababa."
                action-text="View All"
                action-url="/properties"
            />
        ');

        $this->assertStringContainsString('Featured Listings', $rendered);
        $this->assertStringContainsString('PRIME PROPERTIES', strtoupper($rendered));
        $this->assertStringContainsString('High value opportunities across Addis Ababa.', $rendered);
        $this->assertStringContainsString('href="/properties"', $rendered);
        $this->assertStringContainsString('View All', $rendered);
    }

    public function test_ere_form_input_and_select_render_labels_and_attributes(): void
    {
        $input = Blade::render('<x-ere.input name="email" type="email" label="Email Address" placeholder="you@example.com" required />');
        $this->assertStringContainsString('for="email"', $input);
        $this->assertStringContainsString('Email Address', $input);
        $this->assertStringContainsString('placeholder="you@example.com"', $input);
        $this->assertStringContainsString('rounded-ere-md', $input);
        $this->assertStringContainsString('bg-ere-canvas', $input);

        $select = Blade::render('<x-ere.select name="city" label="City" :options="[\'AA\' => \'Addis Ababa\', \'DD\' => \'Dire Dawa\']" selected="AA" />');
        $this->assertStringContainsString('Addis Ababa', $select);
        $this->assertStringContainsString('value="AA"', $select);
        $this->assertStringContainsString('selected', $select);
    }

    public function test_ere_tab_group_renders_capsule_switcher(): void
    {
        $rendered = Blade::render('
            <x-ere.tab-group :tabs="[\'all\' => \'All\', \'rent\' => \'For Rent\', \'buy\' => \'For Buy\']" active="rent" />
        ');

        $this->assertStringContainsString('All', $rendered);
        $this->assertStringContainsString('For Rent', $rendered);
        $this->assertStringContainsString('bg-ere-canvas', $rendered);
        $this->assertStringContainsString('rounded-ere-pill', $rendered);
    }

    public function test_ere_container_renders_max_width_and_padding(): void
    {
        $rendered = Blade::render('<x-ere.container>Content Block</x-ere.container>');

        $this->assertStringContainsString('max-w-[1320px]', $rendered);
        $this->assertStringContainsString('mx-auto', $rendered);
        $this->assertStringContainsString('px-4 sm:px-6 lg:px-8', $rendered);
        $this->assertStringContainsString('Content Block', $rendered);
    }

    public function test_ere_property_card_renders_with_explicit_props(): void
    {
        $rendered = Blade::render('
            <x-ere.property-card
                title="Bole Luxury Penthouse"
                :price="25000000"
                currency="ETB"
                location="Bole Atlas, Addis Ababa"
                code="ETH-AA-BOLE-001"
                badge="For Buy"
                :bedrooms="3"
                :bathrooms="2"
                :area-sqm="210"
                url="/properties/bole-penthouse"
            />
        ');

        $this->assertStringContainsString('Bole Luxury Penthouse', $rendered);
        $this->assertStringContainsString('25,000,000', $rendered);
        $this->assertStringContainsString('ETB', $rendered);
        $this->assertStringContainsString('Bole Atlas, Addis Ababa', $rendered);
        $this->assertStringContainsString('ETH-AA-BOLE-001', $rendered);
        $this->assertStringContainsString('For Buy', $rendered);
        $this->assertStringContainsString('3</strong> Beds', $rendered);
        $this->assertStringContainsString('2</strong> Baths', $rendered);
        $this->assertStringContainsString('210</strong> m²', $rendered);
    }

    public function test_ere_property_card_renders_with_eloquent_model(): void
    {
        $user = User::create([
            'uuid' => (string) Str::uuid(),
            'first_name' => 'Design',
            'last_name' => 'Tester',
            'name' => 'Design Tester',
            'email' => 'design_test_'.uniqid().'@example.com',
            'password' => bcrypt('Password123!'),
            'phone' => '+251911998877',
            'phone_privacy' => 'show_phone',
            'status' => 'active',
        ]);
        $category = PropertyCategory::first();
        $type = PropertyType::first();

        $property = Property::create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-TEST-PROP-0099',
            'title_en' => 'Seeded Villa in Old Airport',
            'owner_id' => $user->id,
            'category_id' => $category->id,
            'property_type_id' => $type->id,
            'price' => 18000000.00,
            'currency' => 'ETB',
            'latitude' => 9.01,
            'longitude' => 38.75,
            'status' => 'available',
            'verification_level' => 3,
        ]);

        $rendered = Blade::render('<x-ere.property-card :property="$property" :price="18000000" />', ['property' => $property]);

        $this->assertStringContainsString('Seeded Villa in Old Airport', $rendered);
        $this->assertStringContainsString('18,000,000', $rendered);
        $this->assertStringContainsString('ETB', $rendered);
        $this->assertStringContainsString('ETH-TEST-PROP-0099', $rendered);
    }

    public function test_hyphenated_blade_syntax_renders_identically(): void
    {
        $button = Blade::render('<x-ere-button variant="primary">Hyphen Test</x-ere-button>');
        $this->assertStringContainsString('Hyphen Test', $button);
        $this->assertStringContainsString('bg-ere-primary', $button);

        $badge = Blade::render('<x-ere-badge variant="gold">Active</x-ere-badge>');
        $this->assertStringContainsString('Active', $badge);

        $pricePill = Blade::render('<x-ere-price-pill :amount="500000" />');
        $this->assertStringContainsString('500,000', $pricePill);
    }

    public function test_multilingual_script_rendering_in_blade_components(): void
    {
        // Amharic (Ge'ez Script)
        $amharicBtn = Blade::render('<x-ere.button variant="primary">ንብረቶችን ያስሱ</x-ere.button>');
        $this->assertStringContainsString('ንብረቶችን ያስሱ', $amharicBtn);

        $amharicHeading = Blade::render('
            <x-ere.section-heading
                title="ተለይተው የቀረቡ ንብረቶች"
                subtitle="ፕሪሚየም ቤቶች"
                description="በአዲስ አበባ ውስጥ ያሉ ከፍተኛ ዋጋ ያላቸው የመኖሪያ እና የንግድ ቤቶች።"
            />
        ');
        $this->assertStringContainsString('ተለይተው የቀረቡ ንብረቶች', $amharicHeading);
        $this->assertStringContainsString('ፕሪሚየም ቤቶች', $amharicHeading);

        // Afaan Oromoo
        $oromooBadge = Blade::render('<x-ere.badge variant="success">Mirkanaa\'aa</x-ere.badge>');
        $this->assertStringContainsString('Mirkanaa\'aa', $oromooBadge);

        $oromooCard = Blade::render('
            <x-ere.property-card
                title="Mana Jireenyaa Ammayyaa"
                :price="8500000"
                currency="ETB"
                location="Boolee, Finfinnee"
                badge="Gurgurtaaf"
            />
        ');
        $this->assertStringContainsString('Mana Jireenyaa Ammayyaa', $oromooCard);
        $this->assertStringContainsString('Boolee, Finfinnee', $oromooCard);
        $this->assertStringContainsString('Gurgurtaaf', $oromooCard);
    }
}
