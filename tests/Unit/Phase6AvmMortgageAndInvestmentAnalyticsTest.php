<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Domains\AI\Actions\RankPropertyRecommendationsAction;
use App\Domains\AI\Services\AiListingCopyService;
use App\Domains\Investment\Actions\CalculateInvestmentYieldAction;
use App\Domains\Investment\Actions\CalculateMortgageAmortizationAction;
use App\Domains\Investment\Models\InvestorPortfolio;
use App\Domains\Investment\Models\PortfolioAsset;
use App\Domains\Property\Models\Property;
use App\Domains\User\Models\User;
use App\Domains\Valuation\Actions\CalculateAutomatedPropertyValuationAction;
use App\Domains\Valuation\Models\PropertyValuation;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

final class Phase6AvmMortgageAndInvestmentAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
    }

    /*
    |--------------------------------------------------------------------------
    | 11.1 AVM Tests
    |--------------------------------------------------------------------------
    */

    public function test_avm_calculates_correct_midpoint_low_and_high_range_with_adjustments(): void
    {
        $action = new CalculateAutomatedPropertyValuationAction;

        // Baseline: 100 sqm, 50,000 ETB/sqm, sample size 15 (confidence = 50 + 30 = 80 -> ±7%)
        // Attributes: brand_new (+8%), has_generator (+3.5%), has_solar (+2.5%), verification_level 3 (+2.5%)
        // Total adjustments = 8 + 3.5 + 2.5 + 2.5 = 16.5%
        // Adjusted sqm = 50,000 * 1.165 = 58,250 ETB
        // Midpoint = 58,250 * 100 = 5,825,000 ETB
        // Range at 80 confidence is ±7%
        // Low = 5,825,000 * 0.93 = 5,417,250 ETB
        // High = 5,825,000 * 1.07 = 6,232,750 ETB

        $result = $action->execute(
            effectiveAreaSqm: 100.0,
            neighborhoodMedianSqmEtb: 50000.0,
            comparablesSampleSize: 15,
            attributes: [
                'condition' => 'brand_new',
                'has_generator' => true,
                'has_solar' => true,
                'verification_level' => 3,
            ]
        );

        $this->assertSame(PropertyValuation::BASIS_AUTOMATED, $result['valuation_basis']);
        $this->assertSame(100.0, $result['effective_area_sqm']);
        $this->assertSame(50000.0, $result['neighborhood_median_sqm_etb']);
        $this->assertSame(58250.0, $result['adjusted_price_per_sqm_etb']);
        $this->assertSame(5825000.0, $result['estimated_mid_etb']);
        $this->assertSame(5417250.0, $result['estimated_low_etb']);
        $this->assertSame(6232750.0, $result['estimated_high_etb']);
        $this->assertSame(80, $result['confidence_score']);
        $this->assertStringContainsString('Ethiopian Real Estate Proclamation No. 1357/2024', $result['statutory_disclaimer_notice']);
        $this->assertStringContainsString('Licensed Real Estate Valuer', $result['statutory_disclaimer_notice']);
    }

    public function test_avm_adjusts_correctly_for_needs_renovation_reserve_water_and_low_sample_size(): void
    {
        $action = new CalculateAutomatedPropertyValuationAction;

        // 200 sqm, 40,000 ETB/sqm, sample size 2 (confidence = 50 + 4 = 54 -> ±12%)
        // Attributes: needs_renovation (-12%), reserve_water (+1.5%)
        // Total adjustments = -10.5%
        // Adjusted sqm = 40,000 * (1 - 0.105) = 35,800 ETB
        // Midpoint = 35,800 * 200 = 7,160,000 ETB
        // Range at 54 confidence is ±12%
        // Low = 7,160,000 * 0.88 = 6,300,800 ETB
        // High = 7,160,000 * 1.12 = 8,019,200 ETB

        $result = $action->execute(
            effectiveAreaSqm: 200.0,
            neighborhoodMedianSqmEtb: 40000.0,
            comparablesSampleSize: 2,
            attributes: [
                'condition' => 'needs_renovation',
                'has_reserve_water' => true,
            ]
        );

        $this->assertSame(54, $result['confidence_score']);
        $this->assertSame(35800.0, $result['adjusted_price_per_sqm_etb']);
        $this->assertSame(7160000.0, $result['estimated_mid_etb']);
        $this->assertSame(6300800.0, $result['estimated_low_etb']);
        $this->assertSame(8019200.0, $result['estimated_high_etb']);
    }

    public function test_avm_clamps_confidence_score_to_min_45_and_max_92(): void
    {
        $action = new CalculateAutomatedPropertyValuationAction;

        $minResult = $action->execute(100.0, 50000.0, 0);
        $this->assertSame(50, $minResult['confidence_score']);

        $maxResult = $action->execute(100.0, 50000.0, 50);
        $this->assertSame(92, $maxResult['confidence_score']);
    }

    public function test_avm_rejects_non_positive_area_median_price_or_negative_sample_size(): void
    {
        $action = new CalculateAutomatedPropertyValuationAction;

        $this->expectException(InvalidArgumentException::class);
        $action->execute(0.0, 50000.0, 5);
    }

    public function test_avm_rejects_non_positive_median_price(): void
    {
        $action = new CalculateAutomatedPropertyValuationAction;

        $this->expectException(InvalidArgumentException::class);
        $action->execute(100.0, 0.0, 5);
    }

    public function test_avm_rejects_negative_sample_size(): void
    {
        $action = new CalculateAutomatedPropertyValuationAction;

        $this->expectException(InvalidArgumentException::class);
        $action->execute(100.0, 50000.0, -1);
    }

    /*
    |--------------------------------------------------------------------------
    | 11.2 Recommendation Tests
    |--------------------------------------------------------------------------
    */

    public function test_recommendations_rank_correctly_with_exact_weights_and_sort_descending(): void
    {
        $action = new RankPropertyRecommendationsAction;

        $preferences = [
            'preferred_city' => 'Addis Ababa',
            'preferred_subcity' => 'Bole',
            'preferred_transaction_mode' => 'sale',
            'target_budget_etb' => 10000000,
            'min_bedrooms' => 3,
        ];

        $candidates = [
            [
                'listing_id' => 101,
                'title' => 'Perfect Bole Villa',
                'city' => 'Addis Ababa',
                'subcity' => 'Bole',
                'transaction_mode' => 'sale',
                'price_etb' => 10500000, // within ±15% (20 pts)
                'bedrooms' => 4, // meets min 3 (5 pts)
                'verification_level' => 3, // level 3+ (5 pts)
                // Mode (25) + City (25) + Subcity (20) + Budget (20) + Bed (5) + Verified (5) = 100 pts
            ],
            [
                'listing_id' => 102,
                'title' => 'Yeka Apartment',
                'city' => 'Addis Ababa',
                'subcity' => 'Yeka',
                'transaction_mode' => 'sale',
                'price_etb' => 7000000, // below budget (< 8.5M) -> 12 pts
                'bedrooms' => 2, // does not meet 3 (0 pts)
                'verification_level' => 2, // < 3 (0 pts)
                // Mode (25) + City (25) + Subcity (0) + Budget (12) + Bed (0) + Verified (0) = 62 pts
            ],
            [
                'listing_id' => 103,
                'title' => 'Hawassa Rental House',
                'city' => 'Hawassa',
                'subcity' => 'Tabor',
                'transaction_mode' => 'rent',
                'price_etb' => 30000,
                'bedrooms' => 3,
                'verification_level' => 4,
                // Mode (0) + City (0) + Subcity (0) + Budget (12) + Bed (5) + Verified (5) = 22 pts
            ],
        ];

        $ranked = $action->execute($preferences, $candidates);

        $this->assertCount(3, $ranked);
        $this->assertSame(101, $ranked[0]['listing_id']);
        $this->assertSame(100, $ranked[0]['match_score']);
        $this->assertSame(102, $ranked[1]['listing_id']);
        $this->assertSame(62, $ranked[1]['match_score']);
        $this->assertSame(103, $ranked[2]['listing_id']);
        $this->assertSame(22, $ranked[2]['match_score']);
    }

    public function test_recommendations_handle_empty_candidates_and_incomplete_preferences_gracefully(): void
    {
        $action = new RankPropertyRecommendationsAction;

        $rankedEmpty = $action->execute([], []);
        $this->assertEmpty($rankedEmpty);

        $candidates = [
            [
                'listing_id' => 201,
                'title' => 'Test Property',
                'city' => 'Addis Ababa',
                'subcity' => 'Bole',
                'transaction_mode' => 'sale',
                'price_etb' => 5000000,
                'bedrooms' => 2,
                'verification_level' => 3,
            ],
        ];

        $ranked = $action->execute([], $candidates);
        // With empty preferences, only the verification bonus (5) applies
        $this->assertSame(5, $ranked[0]['match_score']);
    }

    /*
    |--------------------------------------------------------------------------
    | 11.3 AI Listing Copy Assistant Tests
    |--------------------------------------------------------------------------
    */

    public function test_ai_listing_copy_assistant_generates_accurate_descriptions_across_en_am_om(): void
    {
        $service = new AiListingCopyService;

        $attributes = [
            'property_type' => 'Apartment',
            'transaction_mode' => 'sale',
            'city' => 'Addis Ababa',
            'subcity' => 'Bole',
            'bedrooms' => 3,
            'bathrooms' => 2,
            'area_sqm' => 140.0,
            'price_etb' => 14500000.0,
            'condition' => 'excellent',
            'has_generator' => true,
            'has_solar' => true,
            'water_supply' => 'tanker',
            'parking_spaces' => 2,
        ];

        // English
        $enText = $service->generate($attributes, 'en');
        $this->assertStringContainsString('Apartment', $enText);
        $this->assertStringContainsString('for sale', $enText);
        $this->assertStringContainsString('Bole, Addis Ababa', $enText);
        $this->assertStringContainsString('3-bedroom', $enText);
        $this->assertStringContainsString('140 m²', $enText);
        $this->assertStringContainsString('14,500,000.00', $enText);

        // Amharic
        $amText = $service->generate($attributes, 'am');
        $this->assertStringContainsString('ቦሌ', $amText);
        $this->assertStringContainsString('3 መኝታ', $amText);
        $this->assertStringContainsString('ለሽያጭ', $amText);
        $this->assertStringContainsString('140 ካሬ ሜትር', $amText);

        // Afaan Oromo
        $omText = $service->generate($attributes, 'om');
        $this->assertStringContainsString('Bolee', $omText);
        $this->assertStringContainsString('kutaa ciisichaa 3', $omText);
        $this->assertStringContainsString('gurgurtaaf', $omText);
        $this->assertStringContainsString('140 m²', $omText);
    }

    public function test_ai_listing_assistant_does_not_invent_nonexistent_attributes(): void
    {
        $service = new AiListingCopyService;

        $minimal = [
            'property_type' => 'Land',
            'transaction_mode' => 'sale',
            'city' => 'Adama',
            'area_sqm' => 500.0,
            'price_etb' => 3000000.0,
        ];

        $desc = $service->generate($minimal, 'en');
        $this->assertStringNotContainsString('generator', $desc);
        $this->assertStringNotContainsString('solar', $desc);
        $this->assertStringNotContainsString('bedroom', $desc);
    }

    /*
    |--------------------------------------------------------------------------
    | 11.4 Mortgage Amortization Tests
    |--------------------------------------------------------------------------
    */

    public function test_mortgage_action_matches_codebook_baseline_exactly(): void
    {
        $action = new CalculateMortgageAmortizationAction;

        // Baseline:
        // Property price: ETB 20,000,000
        // Down payment: ETB 5,000,000
        // Loan: ETB 15,000,000
        // Annual interest: 12%
        // Term: 10 years (120 months)
        // Monthly payment: ETB 215,206.42
        // Total payment: ETB 25,824,770.40
        // Total interest: ETB 10,824,770.40
        // LTV: 75%

        $result = $action->execute(
            propertyPriceEtb: 20000000.0,
            downPaymentEtb: 5000000.0,
            annualInterestRatePct: 12.0,
            termYears: 10
        );

        $this->assertSame(15000000.0, $result['loan_amount_etb']);
        $this->assertSame(75.0, $result['loan_to_value_pct']);
        $this->assertSame(120, $result['total_months']);
        $this->assertSame(215206.42, $result['monthly_payment_etb']);
        $this->assertSame(25824770.40, $result['total_payment_etb']);
        $this->assertSame(10824770.40, $result['total_interest_etb']);
    }

    public function test_mortgage_action_supports_zero_interest_loans(): void
    {
        $action = new CalculateMortgageAmortizationAction;

        $result = $action->execute(1200000.0, 200000.0, 0.0, 10);

        $this->assertSame(1000000.0, $result['loan_amount_etb']);
        $this->assertSame(8333.33, $result['monthly_payment_etb']);
        $this->assertSame(0.0, $result['total_interest_etb']);
        $this->assertSame(1000000.0, $result['total_payment_etb']);
    }

    public function test_mortgage_action_validates_non_positive_prices(): void
    {
        $action = new CalculateMortgageAmortizationAction;
        $this->expectException(InvalidArgumentException::class);
        $action->execute(0.0, 100.0, 10.0, 5);
    }

    public function test_mortgage_action_validates_down_payment_greater_than_or_equal_to_price(): void
    {
        $action = new CalculateMortgageAmortizationAction;
        $this->expectException(InvalidArgumentException::class);
        $action->execute(1000.0, 1000.0, 10.0, 5);
    }

    public function test_mortgage_action_validates_negative_interest(): void
    {
        $action = new CalculateMortgageAmortizationAction;
        $this->expectException(InvalidArgumentException::class);
        $action->execute(1000.0, 100.0, -1.0, 5);
    }

    public function test_mortgage_action_validates_zero_term(): void
    {
        $action = new CalculateMortgageAmortizationAction;
        $this->expectException(InvalidArgumentException::class);
        $action->execute(1000.0, 100.0, 10.0, 0);
    }

    /*
    |--------------------------------------------------------------------------
    | 11.5 Investment Analytics Tests
    |--------------------------------------------------------------------------
    */

    public function test_investment_yield_action_matches_codebook_baseline_exactly(): void
    {
        $action = new CalculateInvestmentYieldAction;

        // Baseline:
        // Purchase price: ETB 20,000,000
        // Monthly rent: ETB 150,000
        // Annual rent: ETB 1,800,000
        // Annual expenses: ETB 200,000
        // NOI: ETB 1,600,000
        // Gross yield: 9%
        // Cap rate: 8%
        // Payback period: 12.5 years

        $result = $action->execute(
            purchasePriceEtb: 20000000.0,
            monthlyGrossRentEtb: 150000.0,
            annualOperatingExpensesEtb: 200000.0
        );

        $this->assertSame(1800000.0, $result['annual_gross_rent_etb']);
        $this->assertSame(1600000.0, $result['net_operating_income_etb']);
        $this->assertSame(9.0, $result['gross_rental_yield_pct']);
        $this->assertSame(8.0, $result['cap_rate_pct']);
        $this->assertSame(12.5, $result['payback_period_years']);
    }

    public function test_investment_yield_handles_cash_on_cash_and_negative_noi_safely(): void
    {
        $action = new CalculateInvestmentYieldAction;

        // Cash-on-cash with down payment 4,000,000 and annual debt service 500,000
        // NOI: 1,600,000 -> cash flow = 1,600,000 - 500,000 = 1,100,000
        // Cash-on-cash: (1,100,000 / 4,000,000) * 100 = 27.5%
        $cocResult = $action->execute(
            purchasePriceEtb: 20000000.0,
            monthlyGrossRentEtb: 150000.0,
            annualOperatingExpensesEtb: 200000.0,
            cashInvestedEtb: 4000000.0,
            annualDebtServiceEtb: 500000.0
        );

        $this->assertSame(27.5, $cocResult['cash_on_cash_return_pct']);

        // Negative NOI: expenses > gross rent
        $negResult = $action->execute(
            purchasePriceEtb: 1000000.0,
            monthlyGrossRentEtb: 10000.0,
            annualOperatingExpensesEtb: 200000.0
        );

        $this->assertSame(-80000.0, $negResult['net_operating_income_etb']);
        $this->assertNull($negResult['payback_period_years']);
    }

    public function test_investment_yield_rejects_non_positive_purchase_price(): void
    {
        $action = new CalculateInvestmentYieldAction;
        $this->expectException(InvalidArgumentException::class);
        $action->execute(0.0, 10000.0, 5000.0);
    }

    /*
    |--------------------------------------------------------------------------
    | 11.6 Investor Portfolio & Multi-Tenant Tests
    |--------------------------------------------------------------------------
    */

    public function test_investor_can_create_portfolio_add_assets_and_calculate_summary(): void
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Investor User',
            'email' => 'investor@example.com',
            'phone' => '+251911999888',
            'status' => 'active',
            'verification_level' => 3,
        ]);

        $portfolio = InvestorPortfolio::create([
            'uuid' => (string) Str::uuid(),
            'portfolio_code' => 'PORT-001',
            'user_id' => $user->id,
            'name' => 'Addis Prime Residential',
            'target_annual_yield_pct' => 10.5,
        ]);

        $this->assertGreaterThan(0, $portfolio->id);
        $this->assertSame($user->id, $portfolio->user_id);

        $prop1 = Property::create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'PROP-101',
            'owner_id' => $user->id,
            'category_id' => 1,
            'property_type_id' => 1,
            'title_en' => 'Bole Luxury Villa',
            'land_area_sqm' => 250.0,
            'building_area_sqm' => 300.0,
            'condition' => 'excellent',
            'status' => 'available',
        ]);

        $prop2 = Property::create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'PROP-102',
            'owner_id' => $user->id,
            'category_id' => 1,
            'property_type_id' => 1,
            'title_en' => 'Sarbet Modern Apartment',
            'land_area_sqm' => 120.0,
            'building_area_sqm' => 120.0,
            'condition' => 'good',
            'status' => 'available',
        ]);

        PortfolioAsset::create([
            'portfolio_id' => $portfolio->id,
            'property_id' => $prop1->id,
            'acquisition_date' => '2025-01-15',
            'acquisition_price_etb' => 10000000.0,
            'down_payment_etb' => 3000000.0,
            'annual_debt_service_etb' => 600000.0,
            'current_estimated_value_etb' => 12000000.0,
            'monthly_gross_rent_etb' => 80000.0,
            'annual_operating_expenses_etb' => 100000.0,
        ]);

        PortfolioAsset::create([
            'portfolio_id' => $portfolio->id,
            'property_id' => $prop2->id,
            'acquisition_date' => '2025-03-01',
            'acquisition_price_etb' => 6000000.0,
            'down_payment_etb' => 2000000.0,
            'annual_debt_service_etb' => 350000.0,
            'current_estimated_value_etb' => 7000000.0,
            'monthly_gross_rent_etb' => 50000.0,
            'annual_operating_expenses_etb' => 60000.0,
        ]);

        $summary = $portfolio->calculateSummary();

        $this->assertSame(2, $summary['total_properties']);
        $this->assertSame(16000000.0, $summary['total_acquisition_price_etb']);
        $this->assertSame(19000000.0, $summary['total_current_estimated_value_etb']);
        $this->assertSame(130000.0, $summary['monthly_gross_rent_etb']);
        $this->assertSame(1560000.0, $summary['annual_gross_rent_etb']);
        $this->assertSame(1400000.0, $summary['net_operating_income_etb']);
        $this->assertSame(9.75, $summary['gross_rental_yield_pct']);
        $this->assertSame(8.75, $summary['cap_rate_pct']);
        $this->assertSame(9.0, $summary['cash_on_cash_return_pct']);
        $this->assertSame(11.43, $summary['payback_period_years']);
    }

    public function test_duplicate_property_in_same_portfolio_is_rejected(): void
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Investor Duplicate Test',
            'email' => 'duplicate@example.com',
            'phone' => '+251911999887',
            'status' => 'active',
            'verification_level' => 3,
        ]);

        $portfolio = InvestorPortfolio::create([
            'uuid' => (string) Str::uuid(),
            'portfolio_code' => 'PORT-002',
            'user_id' => $user->id,
            'name' => 'Single Asset Test',
        ]);

        $prop = Property::create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'PROP-103',
            'owner_id' => $user->id,
            'category_id' => 1,
            'property_type_id' => 1,
            'title_en' => 'Test House',
            'status' => 'available',
        ]);

        PortfolioAsset::create([
            'portfolio_id' => $portfolio->id,
            'property_id' => $prop->id,
            'acquisition_price_etb' => 5000000.0,
            'current_estimated_value_etb' => 5500000.0,
        ]);

        $this->expectException(QueryException::class);
        PortfolioAsset::create([
            'portfolio_id' => $portfolio->id,
            'property_id' => $prop->id,
            'acquisition_price_etb' => 5000000.0,
            'current_estimated_value_etb' => 5500000.0,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Capital Appreciation & Audit Verification Tests
    |--------------------------------------------------------------------------
    */

    public function test_capital_appreciation_asset_level_calculations_positive_negative_and_zero(): void
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Appreciation Test User',
            'email' => 'appreciation@example.com',
            'phone' => '+251911999886',
            'status' => 'active',
        ]);

        $portfolio = InvestorPortfolio::create([
            'uuid' => (string) Str::uuid(),
            'portfolio_code' => 'PORT-APP-1',
            'user_id' => $user->id,
            'name' => 'Capital Appreciation Test Portfolio',
        ]);

        $prop1 = Property::create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'PROP-APP-1',
            'owner_id' => $user->id,
            'category_id' => 1,
            'property_type_id' => 1,
            'title_en' => 'Appreciating Villa',
            'status' => 'available',
        ]);

        $prop2 = Property::create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'PROP-APP-2',
            'owner_id' => $user->id,
            'category_id' => 1,
            'property_type_id' => 1,
            'title_en' => 'Depreciating Apartment',
            'status' => 'available',
        ]);

        $prop3 = Property::create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'PROP-APP-3',
            'owner_id' => $user->id,
            'category_id' => 1,
            'property_type_id' => 1,
            'title_en' => 'Neutral Commercial',
            'status' => 'available',
        ]);

        // Asset 1: Positive appreciation (Gain +2.5M, +25%)
        $asset1 = PortfolioAsset::create([
            'portfolio_id' => $portfolio->id,
            'property_id' => $prop1->id,
            'acquisition_price_etb' => 10000000.0,
            'current_estimated_value_etb' => 12500000.0,
        ]);

        // Asset 2: Negative appreciation (Loss -1.5M, -15%)
        $asset2 = PortfolioAsset::create([
            'portfolio_id' => $portfolio->id,
            'property_id' => $prop2->id,
            'acquisition_price_etb' => 10000000.0,
            'current_estimated_value_etb' => 8500000.0,
        ]);

        // Asset 3: Neutral appreciation (0M, 0%)
        $asset3 = PortfolioAsset::create([
            'portfolio_id' => $portfolio->id,
            'property_id' => $prop3->id,
            'acquisition_price_etb' => 5000000.0,
            'current_estimated_value_etb' => 5000000.0,
        ]);

        $this->assertSame(2500000.0, $asset1->capital_appreciation_etb);
        $this->assertSame(25.0, $asset1->capital_appreciation_pct);

        $this->assertSame(-1500000.0, $asset2->capital_appreciation_etb);
        $this->assertSame(-15.0, $asset2->capital_appreciation_pct);

        $this->assertSame(0.0, $asset3->capital_appreciation_etb);
        $this->assertSame(0.0, $asset3->capital_appreciation_pct);
    }

    public function test_portfolio_aggregate_appreciation_is_properly_weighted_by_acquisition_cost(): void
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Weighted Test User',
            'email' => 'weighted@example.com',
            'phone' => '+251911999885',
            'status' => 'active',
        ]);

        $portfolio = InvestorPortfolio::create([
            'uuid' => (string) Str::uuid(),
            'portfolio_code' => 'PORT-WEIGHTED',
            'user_id' => $user->id,
            'name' => 'Weighted Appreciation Portfolio',
        ]);

        $prop1 = Property::create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'PROP-W-1',
            'owner_id' => $user->id,
            'category_id' => 1,
            'property_type_id' => 1,
            'title_en' => 'Large Property',
            'status' => 'available',
        ]);

        $prop2 = Property::create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'PROP-W-2',
            'owner_id' => $user->id,
            'category_id' => 1,
            'property_type_id' => 1,
            'title_en' => 'Small Property',
            'status' => 'available',
        ]);

        // Large property: 90M acquisition, 99M current -> +10% gain (+9M)
        PortfolioAsset::create([
            'portfolio_id' => $portfolio->id,
            'property_id' => $prop1->id,
            'acquisition_price_etb' => 90000000.0,
            'current_estimated_value_etb' => 99000000.0,
        ]);

        // Small property: 10M acquisition, 15M current -> +50% gain (+5M)
        PortfolioAsset::create([
            'portfolio_id' => $portfolio->id,
            'property_id' => $prop2->id,
            'acquisition_price_etb' => 10000000.0,
            'current_estimated_value_etb' => 15000000.0,
        ]);

        // Total acquisition = 100M, Total current = 114M -> Total appreciation = +14M, +14.0%
        // Note: A simple average of (10% + 50%) / 2 = 30%, which would be completely WRONG.
        // The weighted portfolio percentage MUST be 14.0%.
        $summary = $portfolio->calculateSummary();

        $this->assertSame(100000000.0, $summary['total_acquisition_price_etb']);
        $this->assertSame(114000000.0, $summary['total_current_estimated_value_etb']);
        $this->assertSame(14000000.0, $summary['total_unrealized_appreciation_etb']);
        $this->assertSame(14.0, $summary['total_appreciation_pct']);
        $this->assertSame(2, $summary['appreciating_assets_count']);
        $this->assertSame(0, $summary['depreciating_assets_count']);
        $this->assertSame(0, $summary['neutral_assets_count']);
    }

    public function test_annualized_capital_appreciation_requires_valid_historical_dates(): void
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Annualized Test User',
            'email' => 'annualized@example.com',
            'phone' => '+251911999884',
            'status' => 'active',
        ]);

        $portfolio = InvestorPortfolio::create([
            'uuid' => (string) Str::uuid(),
            'portfolio_code' => 'PORT-ANNUALIZED',
            'user_id' => $user->id,
            'name' => 'Annualized Test Portfolio',
        ]);

        $prop1 = Property::create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'PROP-ANN-1',
            'owner_id' => $user->id,
            'category_id' => 1,
            'property_type_id' => 1,
            'title_en' => 'Two-Year Held Asset',
            'status' => 'available',
        ]);

        $prop2 = Property::create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'PROP-ANN-2',
            'owner_id' => $user->id,
            'category_id' => 1,
            'property_type_id' => 1,
            'title_en' => 'Just Bought Asset',
            'status' => 'available',
        ]);

        // Exactly 2 years ago (730.5 days)
        // 10,000,000 to 12,100,000: (12.1 / 10) ^ (1/2) - 1 = 1.1 - 1 = 10% p.a.
        $twoYearsAgo = now()->subDays(730);

        $asset1 = PortfolioAsset::create([
            'portfolio_id' => $portfolio->id,
            'property_id' => $prop1->id,
            'acquisition_date' => $twoYearsAgo->format('Y-m-d'),
            'acquisition_price_etb' => 10000000.0,
            'current_estimated_value_etb' => 12100000.0,
        ]);

        // Acquired 10 days ago: < 90 days threshold must return null
        $asset2 = PortfolioAsset::create([
            'portfolio_id' => $portfolio->id,
            'property_id' => $prop2->id,
            'acquisition_date' => now()->subDays(10)->format('Y-m-d'),
            'acquisition_price_etb' => 10000000.0,
            'current_estimated_value_etb' => 10500000.0,
        ]);

        $this->assertNotNull($asset1->annualized_capital_appreciation_pct);
        $this->assertEqualsWithDelta(10.0, $asset1->annualized_capital_appreciation_pct, 0.5);

        $this->assertNull($asset2->annualized_capital_appreciation_pct);
    }

    public function test_clear_separation_of_noi_debt_service_and_appreciation(): void
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Separation Test User',
            'email' => 'separation@example.com',
            'phone' => '+251911999883',
            'status' => 'active',
        ]);

        $portfolio = InvestorPortfolio::create([
            'uuid' => (string) Str::uuid(),
            'portfolio_code' => 'PORT-SEP',
            'user_id' => $user->id,
            'name' => 'Separation Portfolio',
        ]);

        $prop = Property::create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'PROP-SEP-1',
            'owner_id' => $user->id,
            'category_id' => 1,
            'property_type_id' => 1,
            'title_en' => 'Separation Asset',
            'status' => 'available',
        ]);

        // Purchase: 20M, Current: 25M (Appreciation = +5M)
        // Rent: 150k/mo -> Gross Rent = 1.8M/yr
        // Operating Expenses = 200k/yr
        // NOI MUST be: 1.8M - 200k = 1.6M
        // Debt Service = 600k/yr (MUST NOT be deducted from NOI)
        // Cash flow for Cash-on-Cash = NOI - Debt Service = 1.6M - 600k = 1.0M
        // Down Payment = 5M -> Cash-on-Cash = 1.0M / 5M = 20%
        $asset = PortfolioAsset::create([
            'portfolio_id' => $portfolio->id,
            'property_id' => $prop->id,
            'acquisition_price_etb' => 20000000.0,
            'down_payment_etb' => 5000000.0,
            'annual_debt_service_etb' => 600000.0,
            'current_estimated_value_etb' => 25000000.0,
            'monthly_gross_rent_etb' => 150000.0,
            'annual_operating_expenses_etb' => 200000.0,
        ]);

        $this->assertSame(1600000.0, $asset->net_operating_income);
        $this->assertSame(8.0, $asset->cap_rate_pct);
        $this->assertSame(20.0, $asset->cash_on_cash_return_pct);
        $this->assertSame(5000000.0, $asset->capital_appreciation_etb);
        $this->assertSame(25.0, $asset->capital_appreciation_pct);
    }

    public function test_ai_listing_copy_service_reports_deterministic_engine_classification(): void
    {
        $service = new AiListingCopyService;

        $this->assertSame('deterministic_template', $service->getEngineType());
        $this->assertStringContainsString('Classification B', $service->getEngineDescription());

        // Generates cleanly without hallucinating amenities
        $text = $service->generate([
            'property_type' => 'Villa',
            'city' => 'Addis Ababa',
            'subcity' => 'Bole',
            'bedrooms' => 4,
            'bathrooms' => 3,
            'price_etb' => 25000000.0,
        ], 'en');

        $this->assertStringContainsString('4-bedroom', $text);
        $this->assertStringContainsString('3-bathroom', $text);
        $this->assertStringNotContainsString('generator', $text);
        $this->assertStringNotContainsString('solar', $text);
    }

    public function test_recommendation_scoring_strictly_adheres_to_codebook_weights(): void
    {
        $action = new RankPropertyRecommendationsAction;

        $preferences = [
            'preferred_transaction_mode' => 'sale',
            'preferred_city' => 'Addis Ababa',
            'preferred_subcity' => 'Bole',
            'target_budget_etb' => 10000000.0,
            'min_bedrooms' => 3,
        ];

        $candidates = [
            // Perfect match: mode(25) + city(25) + subcity(20) + budget ±15%(20) + beds(5) + verified level 3(5) = 100
            [
                'id' => 1,
                'title' => 'Perfect Match',
                'transaction_mode' => 'sale',
                'city' => 'Addis Ababa',
                'subcity' => 'Bole',
                'price_etb' => 10500000.0, // within ±15% of 10M
                'bedrooms' => 3,
                'verification_level' => 3,
            ],
            // Below budget outside 15%: mode(25) + city(25) + subcity(20) + below budget(12) + beds(5) + unverified(0) = 87
            [
                'id' => 2,
                'title' => 'Bargain Below Budget',
                'transaction_mode' => 'sale',
                'city' => 'Addis Ababa',
                'subcity' => 'Bole',
                'price_etb' => 7000000.0, // < 8.5M (lower bound)
                'bedrooms' => 3,
                'verification_level' => 1,
            ],
            // Above budget outside 15%: mode(25) + city(25) + subcity(20) + above budget(0) + beds(5) + verified(5) = 80
            [
                'id' => 3,
                'title' => 'Expensive Above Budget',
                'transaction_mode' => 'sale',
                'city' => 'Addis Ababa',
                'subcity' => 'Bole',
                'price_etb' => 15000000.0, // > 11.5M (upper bound)
                'bedrooms' => 4,
                'verification_level' => 3,
            ],
        ];

        $ranked = $action->execute($preferences, $candidates);

        $this->assertCount(3, $ranked);
        $this->assertSame(100, $ranked[0]['match_score']);
        $this->assertSame(87, $ranked[1]['match_score']);
        $this->assertSame(80, $ranked[2]['match_score']);
    }

    public function test_recommendation_signal_requires_authentication_and_validates_type(): void
    {
        // 1. Unauthenticated request rejected
        $response = $this->postJson('/recommendations/signal', [
            'signal_type' => 'view',
        ]);
        $response->assertStatus(401);

        // 2. Authenticated request with invalid signal type rejected
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Signal User',
            'email' => 'signal@example.com',
            'phone' => '+251911999882',
            'status' => 'active',
        ]);

        $response = $this->actingAs($user)->postJson('/recommendations/signal', [
            'signal_type' => 'invalid_signal_type',
        ]);
        $response->assertStatus(422);

        // 3. Valid signal recorded strictly for authenticated user
        $response = $this->actingAs($user)->postJson('/recommendations/signal', [
            'signal_type' => 'favorite',
            'city' => 'Addis Ababa',
            'subcity' => 'Bole',
            'user_id' => 9999, // Attempted impersonation must be ignored
        ]);
        $response->assertStatus(200);
        $this->assertDatabaseHas('user_recommendation_signals', [
            'user_id' => $user->id,
            'signal_type' => 'favorite',
            'signal_weight' => 3.00,
        ]);
    }
}
