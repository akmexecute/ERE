<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Listing\Enums\ListingStatus;
use App\Domains\Listing\Models\Listing;
use App\Domains\Location\Models\Location;
use App\Domains\Offer\Models\PropertyOffer;
use App\Domains\Property\Enums\PropertyStatus;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\User\Models\User;
use Database\Seeders\EthiopianLocationsSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

final class BuyAndLandListingActionTest extends TestCase
{
    use RefreshDatabase;

    private User $seller;

    private User $verifiedBuyer;

    private User $unverifiedBuyer;

    private int $cityId;

    private int $forSaleTypeId;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
        $this->seed(EthiopianLocationsSeeder::class);

        $this->seller = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Seller Dawit Mekonnen',
            'phone' => '+251911700001',
            'phone_verified_at' => now(),
            'national_id_number' => 'FIN-SLR-0001',
            'verification_level' => 2,
            'status' => 'active',
        ]);
        $this->seller->assignRoleBySlug('seller');

        $this->verifiedBuyer = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Buyer Selamawit Tesfaye',
            'phone' => '+251911700002',
            'phone_verified_at' => now(),
            'national_id_number' => 'FIN-BYR-0002',
            'verification_level' => 1,
            'status' => 'active',
        ]);
        $this->verifiedBuyer->assignRoleBySlug('buyer');

        $this->unverifiedBuyer = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Unverified Buyer',
            'phone' => '+251911700003',
            'verification_level' => 0,
            'status' => 'active',
        ]);
        $this->unverifiedBuyer->assignRoleBySlug('buyer');

        $this->cityId = (int) Location::query()->where('slug', 'addis-ababa')->value('id');
        $this->forSaleTypeId = (int) DB::table('listing_types')->where('code', 'FOR_SALE')->value('id');
    }

    #[TestWith(['RES', 'APT', 'BUY', true, 'Apply to Buy Property', 'Submit Formal Offer'])]
    #[TestWith(['RES', 'APT', 'SALE', true, 'Apply to Buy Property', 'Submit Formal Offer'])]
    #[TestWith(['RES', 'APT', 'BUY', false, 'Buy at Asking Price', 'Submit Formal Offer'])]
    #[TestWith(['LND', 'RES_LAND', 'BUY', true, 'Apply to Buy Land', 'Submit Formal Offer'])]
    #[TestWith(['LND', 'RES_LAND', 'BUY', false, 'Buy Land at Asking Price', 'Submit Formal Offer'])]
    public function test_buy_and_land_detail_pages_display_apply_buy_and_offer_buttons(
        string $categoryCode,
        string $propertyTypeCode,
        string $transactionMode,
        bool $isNegotiable,
        string $expectedPrimaryCta,
        string $expectedOfferCta,
    ): void {
        $listing = $this->createPublishedListing($categoryCode, $propertyTypeCode, $transactionMode, $isNegotiable, 12500000.00);

        $response = $this->actingAs($this->verifiedBuyer)->get(route('listings.show', $listing->slug));

        $response->assertOk();
        $response->assertSee($expectedPrimaryCta);
        $response->assertSee($expectedOfferCta);
        $response->assertSee('For Sale');
        $response->assertDontSee('FOR BUY');
        $response->assertDontSee('You own this listing');
    }

    public function test_listing_owner_sees_seller_management_notice_instead_of_buyer_purchase_buttons(): void
    {
        $landListing = $this->createPublishedListing('LND', 'RES_LAND', 'BUY', true, 6500000.00);

        $response = $this->actingAs($this->seller)->get(route('listings.show', $landListing->slug));

        $response->assertOk();
        $response->assertSee('You own this listing');
        $response->assertSee('Manage in Seller Dashboard');
        $response->assertDontSee('Apply to Buy Land');
        $response->assertDontSee('Submit Formal Offer');
    }

    public function test_buyer_with_active_offer_sees_negotiation_status_and_withdrawn_offer_still_allows_reapplying(): void
    {
        $listing = $this->createPublishedListing('LND', 'RES_LAND', 'BUY', true, 7500000.00);

        PropertyOffer::query()->create([
            'listing_id' => $listing->id,
            'property_id' => $listing->property_id,
            'buyer_user_id' => $this->verifiedBuyer->id,
            'seller_user_id' => $this->seller->id,
            'listed_asking_price_etb' => 7500000.00,
            'initial_offer_amount_etb' => 7200000.00,
            'latest_amount_etb' => 7200000.00,
            'status' => 'withdrawn',
            'expires_at' => now()->addDays(7),
            'awaiting_response_from' => null,
        ]);

        $withdrawnResponse = $this->actingAs($this->verifiedBuyer)->get(route('listings.show', $listing->slug));

        $withdrawnResponse->assertOk();
        $withdrawnResponse->assertSee('Apply to Buy Land');
        $withdrawnResponse->assertSee('Submit Formal Offer');

        $activeOffer = PropertyOffer::query()->create([
            'listing_id' => $listing->id,
            'property_id' => $listing->property_id,
            'buyer_user_id' => $this->verifiedBuyer->id,
            'seller_user_id' => $this->seller->id,
            'listed_asking_price_etb' => 7500000.00,
            'initial_offer_amount_etb' => 7500000.00,
            'latest_amount_etb' => 7500000.00,
            'status' => 'submitted',
            'expires_at' => now()->addDays(7),
            'awaiting_response_from' => 'seller',
        ]);

        $activeResponse = $this->actingAs($this->verifiedBuyer)->get(route('listings.show', $listing->slug));

        $activeResponse->assertOk();
        $activeResponse->assertSee($activeOffer->offer_code);
        $activeResponse->assertSee('View Offer &amp; Negotiation', false);
        $activeResponse->assertDontSee('Apply to Buy Land');
    }

    public function test_buyer_with_accepted_offer_sees_contract_and_checkout_actions(): void
    {
        $listing = $this->createPublishedListing('RES', 'APT', 'BUY', false, 18000000.00);

        $acceptedOffer = PropertyOffer::query()->create([
            'listing_id' => $listing->id,
            'property_id' => $listing->property_id,
            'buyer_user_id' => $this->verifiedBuyer->id,
            'seller_user_id' => $this->seller->id,
            'listed_asking_price_etb' => 18000000.00,
            'initial_offer_amount_etb' => 18000000.00,
            'latest_amount_etb' => 18000000.00,
            'status' => 'accepted',
            'expires_at' => now()->addDays(7),
            'accepted_at' => now(),
            'awaiting_response_from' => null,
        ]);

        $response = $this->actingAs($this->verifiedBuyer)->get(route('listings.show', $listing->slug));

        $response->assertOk();
        $response->assertSee($acceptedOffer->offer_code);
        $response->assertSee('Open Sales Contract');
        $response->assertSee('Pay &amp; Settle Purchase', false);
    }

    public function test_verified_buyer_can_submit_asking_price_purchase_application_on_land_listing(): void
    {
        $landListing = $this->createPublishedListing('LND', 'RES_LAND', 'BUY', false, 6500000.00);

        $response = $this->actingAs($this->verifiedBuyer)->post(route('listings.offers.store', $landListing), [
            'offered_amount_etb' => '6500000',
            'message' => 'Formal purchase application at asking price.',
        ]);

        $response->assertRedirect(route('dashboard', ['tab' => 'purchases']));
        $this->assertDatabaseHas('property_offers', [
            'listing_id' => $landListing->id,
            'buyer_user_id' => $this->verifiedBuyer->id,
            'seller_user_id' => $this->seller->id,
            'status' => 'submitted',
            'latest_amount_etb' => 6500000.00,
        ]);
    }

    public function test_unverified_buyer_is_blocked_and_owner_cannot_submit_offer_on_own_listing(): void
    {
        $listing = $this->createPublishedListing('RES', 'APT', 'BUY', true, 9000000.00);

        $unverifiedResponse = $this->actingAs($this->unverifiedBuyer)->post(route('listings.offers.store', $listing), [
            'offered_amount_etb' => '9000000',
            'message' => 'Trying without KYC.',
        ]);

        $unverifiedResponse->assertRedirect();
        $this->assertDatabaseMissing('property_offers', [
            'listing_id' => $listing->id,
            'buyer_user_id' => $this->unverifiedBuyer->id,
        ]);

        $ownerResponse = $this->actingAs($this->seller)->post(route('listings.offers.store', $listing), [
            'offered_amount_etb' => '9000000',
            'message' => 'Self offer.',
        ]);

        $ownerResponse->assertRedirect();
        $this->assertDatabaseMissing('property_offers', [
            'listing_id' => $listing->id,
            'buyer_user_id' => $this->seller->id,
        ]);
    }

    public function test_search_split_view_exposes_land_filter_and_buy_land_action_metadata(): void
    {
        $buyListing = $this->createPublishedListing('RES', 'APT', 'BUY', true, 9200000.00);
        $landListing = $this->createPublishedListing('LND', 'RES_LAND', 'BUY', true, 4800000.00);

        $landResponse = $this->get('/search?category=land');

        $landResponse->assertOk();
        $landResponse->assertSee('name="category"', false);
        $landResponse->assertSee('Apply / Buy Land');
        $landListingsJson = $landResponse->viewData('listingsJson');
        $this->assertCount(1, $landListingsJson);
        $this->assertSame('LND', $landListingsJson[0]['category_code']);
        $this->assertSame('BUY', $landListingsJson[0]['transaction_mode']);
        $this->assertStringEndsWith('#listing-actions', $landListingsJson[0]['action_url']);

        $buyResponse = $this->get('/search?mode=BUY');

        $buyResponse->assertOk();
        $buyListingsJson = $buyResponse->viewData('listingsJson');
        $slugs = array_column($buyListingsJson, 'id');
        $this->assertContains($buyListing->id, $slugs);
        $this->assertContains($landListing->id, $slugs);
    }

    public function test_property_detail_escapes_dangerous_title_markup(): void
    {
        $category = PropertyCategory::query()->where('code', 'LND')->firstOrFail();
        $type = PropertyType::query()->where('code', 'RES_LAND')->firstOrFail();

        $property = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'PRP-XSS-'.random_int(1000, 9999),
            'owner_id' => $this->seller->id,
            'category_id' => $category->id,
            'property_type_id' => $type->id,
            'city_id' => $this->cityId,
            'title_en' => "Prime Land <script>alert('xss')</script>",
            'land_area_sqm' => 400,
            'status' => PropertyStatus::Available->value,
        ]);

        $listing = Listing::query()->create([
            'uuid' => (string) Str::uuid(),
            'listing_code' => 'LST-XSS-'.random_int(1000, 9999),
            'slug' => 'xss-safe-land-'.Str::random(6),
            'property_id' => $property->id,
            'published_by_user_id' => $this->seller->id,
            'listing_type_id' => $this->forSaleTypeId,
            'transaction_mode' => 'BUY',
            'price_etb' => 5000000,
            'is_negotiable' => true,
            'status' => ListingStatus::Published->value,
        ]);

        $response = $this->actingAs($this->verifiedBuyer)->get(route('listings.show', $listing->slug));

        $response->assertOk();
        $response->assertSee('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', false);
        $response->assertDontSee("<script>alert('xss')</script>", false);
    }

    private function createPublishedListing(
        string $categoryCode,
        string $propertyTypeCode,
        string $transactionMode,
        bool $isNegotiable,
        float $priceEtb,
    ): Listing {
        $category = PropertyCategory::query()->where('code', $categoryCode)->firstOrFail();
        $type = PropertyType::query()->where('code', $propertyTypeCode)->firstOrFail();

        $property = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'PRP-'.strtoupper(Str::random(6)),
            'owner_id' => $this->seller->id,
            'category_id' => $category->id,
            'property_type_id' => $type->id,
            'city_id' => $this->cityId,
            'title_en' => $categoryCode === 'LND' ? 'Bole Bulbula 500sqm Land Plot' : 'Modern Bole Residence',
            'land_area_sqm' => 500,
            'building_area_sqm' => $categoryCode === 'LND' ? 0 : 180,
            'status' => PropertyStatus::Available->value,
        ]);

        return Listing::query()->create([
            'uuid' => (string) Str::uuid(),
            'listing_code' => 'LST-'.strtoupper(Str::random(6)),
            'slug' => 'test-'.strtolower($categoryCode).'-'.strtolower(Str::random(8)),
            'property_id' => $property->id,
            'published_by_user_id' => $this->seller->id,
            'listing_type_id' => $this->forSaleTypeId,
            'transaction_mode' => $transactionMode,
            'price_etb' => $priceEtb,
            'is_negotiable' => $isNegotiable,
            'status' => ListingStatus::Published->value,
        ]);
    }
}
