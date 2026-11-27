<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Investment\Models\InvestorPortfolio;
use App\Domains\Investment\Models\PortfolioAsset;
use App\Domains\Property\Models\Property;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

final class InvestorPortfolioController extends Controller
{
    private function authorizePortfolio(InvestorPortfolio $portfolio, Request $request): void
    {
        $user = $request->user();
        if ($portfolio->user_id !== $user->id && ! $user->hasRole('super_admin')) {
            abort(403, 'Unauthorized. You do not own this investor portfolio.');
        }
    }

    public function index(Request $request): View
    {
        $user = $request->user();

        $portfolios = InvestorPortfolio::query()
            ->with(['assets.property'])
            ->where('user_id', $user->id)
            ->latest()
            ->get();

        // Rollup across all user portfolios
        $totalPortfolios = $portfolios->count();
        $totalProperties = 0;
        $totalAcquisition = 0.0;
        $totalCurrentValue = 0.0;
        $totalDownPayment = 0.0;
        $totalDebtService = 0.0;
        $totalMonthlyRent = 0.0;
        $totalAnnualExpenses = 0.0;

        $portfolioSummaries = [];
        foreach ($portfolios as $p) {
            $summary = $p->calculateSummary();
            $portfolioSummaries[$p->id] = $summary;

            $totalProperties += $summary['total_properties'];
            $totalAcquisition += $summary['total_acquisition_price_etb'];
            $totalCurrentValue += $summary['total_current_estimated_value_etb'];
            $totalDownPayment += $summary['total_down_payment_etb'];
            $totalDebtService += $summary['total_annual_debt_service_etb'];
            $totalMonthlyRent += $summary['monthly_gross_rent_etb'];
            $totalAnnualExpenses += $summary['annual_operating_expenses_etb'];
        }

        $annualGrossRent = $totalMonthlyRent * 12;
        $netOperatingIncome = $annualGrossRent - $totalAnnualExpenses;
        $grossYield = $totalAcquisition > 0 ? round(($annualGrossRent / $totalAcquisition) * 100, 2) : 0.0;
        $capRate = $totalAcquisition > 0 ? round(($netOperatingIncome / $totalAcquisition) * 100, 2) : 0.0;
        $cashInvested = $totalDownPayment > 0 ? $totalDownPayment : $totalAcquisition;
        $cashOnCash = $cashInvested > 0 ? round((($netOperatingIncome - $totalDebtService) / $cashInvested) * 100, 2) : 0.0;
        $paybackPeriod = $netOperatingIncome > 0 ? round($totalAcquisition / $netOperatingIncome, 2) : null;
        $totalAppreciationEtb = round($totalCurrentValue - $totalAcquisition, 2);
        $totalAppreciationPct = $totalAcquisition > 0 ? round(($totalAppreciationEtb / $totalAcquisition) * 100, 2) : 0.0;

        $aggregateKpis = [
            'total_portfolios' => $totalPortfolios,
            'total_properties' => $totalProperties,
            'total_acquisition_price_etb' => $totalAcquisition,
            'total_current_estimated_value_etb' => $totalCurrentValue,
            'total_unrealized_appreciation_etb' => $totalAppreciationEtb,
            'total_appreciation_pct' => $totalAppreciationPct,
            'monthly_gross_rent_etb' => $totalMonthlyRent,
            'annual_gross_rent_etb' => $annualGrossRent,
            'annual_operating_expenses_etb' => $totalAnnualExpenses,
            'net_operating_income_etb' => $netOperatingIncome,
            'gross_rental_yield_pct' => $grossYield,
            'cap_rate_pct' => $capRate,
            'cash_on_cash_return_pct' => $cashOnCash,
            'payback_period_years' => $paybackPeriod,
        ];

        return view('portfolio.investor.index', [
            'portfolios' => $portfolios,
            'portfolioSummaries' => $portfolioSummaries,
            'kpis' => $aggregateKpis,
        ]);
    }

    public function create(): View
    {
        return view('portfolio.investor.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'target_annual_yield_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $code = 'PORT-'.strtoupper(Str::random(8));

        $portfolio = InvestorPortfolio::create([
            'uuid' => (string) Str::uuid(),
            'portfolio_code' => $code,
            'user_id' => $request->user()->id,
            'name' => $validated['name'],
            'target_annual_yield_pct' => $validated['target_annual_yield_pct'] ?? null,
        ]);

        return redirect()->route('portfolio.investor.portfolios.show', $portfolio)
            ->with('status', 'Portfolio created successfully.');
    }

    public function show(InvestorPortfolio $portfolio, Request $request): View
    {
        $this->authorizePortfolio($portfolio, $request);

        $portfolio->load(['assets.property']);
        $summary = $portfolio->calculateSummary();

        // Get available properties that can be added to this portfolio
        $user = $request->user();
        $existingPropertyIds = $portfolio->assets->pluck('property_id')->toArray();

        $availableProperties = Property::query()
            ->whereNotIn('id', $existingPropertyIds)
            ->where(function ($q) use ($user) {
                $q->where('owner_id', $user->id)
                    ->orWhere('status', 'available');
            })
            ->limit(20)
            ->get();

        return view('portfolio.investor.show', [
            'portfolio' => $portfolio,
            'summary' => $summary,
            'availableProperties' => $availableProperties,
        ]);
    }

    public function edit(InvestorPortfolio $portfolio, Request $request): View
    {
        $this->authorizePortfolio($portfolio, $request);

        return view('portfolio.investor.edit', [
            'portfolio' => $portfolio,
        ]);
    }

    public function update(Request $request, InvestorPortfolio $portfolio): RedirectResponse
    {
        $this->authorizePortfolio($portfolio, $request);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'target_annual_yield_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $portfolio->update($validated);

        return redirect()->route('portfolio.investor.portfolios.show', $portfolio)
            ->with('status', 'Portfolio updated successfully.');
    }

    public function destroy(InvestorPortfolio $portfolio, Request $request): RedirectResponse
    {
        $this->authorizePortfolio($portfolio, $request);

        $portfolio->delete();

        return redirect()->route('portfolio.investor.index')
            ->with('status', 'Portfolio deleted.');
    }

    public function storeAsset(Request $request, InvestorPortfolio $portfolio): RedirectResponse|JsonResponse
    {
        $this->authorizePortfolio($portfolio, $request);

        $validated = $request->validate([
            'property_id' => ['required', 'exists:properties,id'],
            'acquisition_date' => ['nullable', 'date'],
            'acquisition_price_etb' => ['required', 'numeric', 'gt:0'],
            'down_payment_etb' => ['nullable', 'numeric', 'min:0'],
            'annual_debt_service_etb' => ['nullable', 'numeric', 'min:0'],
            'current_estimated_value_etb' => ['required', 'numeric', 'gt:0'],
            'monthly_gross_rent_etb' => ['nullable', 'numeric', 'min:0'],
            'annual_operating_expenses_etb' => ['nullable', 'numeric', 'min:0'],
        ]);

        // Check if property is already in portfolio
        $exists = PortfolioAsset::query()
            ->where('portfolio_id', $portfolio->id)
            ->where('property_id', $validated['property_id'])
            ->exists();

        if ($exists) {
            if ($request->wantsJson()) {
                return response()->json(['success' => false, 'message' => 'Property is already in this portfolio.'], 422);
            }

            return back()->withErrors(['property_id' => 'This property already exists in the selected portfolio.']);
        }

        $asset = PortfolioAsset::create([
            'portfolio_id' => $portfolio->id,
            'property_id' => $validated['property_id'],
            'acquisition_date' => $validated['acquisition_date'] ?? null,
            'acquisition_price_etb' => $validated['acquisition_price_etb'],
            'down_payment_etb' => $validated['down_payment_etb'] ?? 0,
            'annual_debt_service_etb' => $validated['annual_debt_service_etb'] ?? 0,
            'current_estimated_value_etb' => $validated['current_estimated_value_etb'],
            'monthly_gross_rent_etb' => $validated['monthly_gross_rent_etb'] ?? 0,
            'annual_operating_expenses_etb' => $validated['annual_operating_expenses_etb'] ?? 0,
        ]);

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'asset' => $asset]);
        }

        return redirect()->route('portfolio.investor.portfolios.show', $portfolio)
            ->with('status', 'Property asset added to portfolio.');
    }

    public function updateAsset(Request $request, InvestorPortfolio $portfolio, PortfolioAsset $asset): RedirectResponse|JsonResponse
    {
        $this->authorizePortfolio($portfolio, $request);

        if ($asset->portfolio_id !== $portfolio->id) {
            abort(404);
        }

        $validated = $request->validate([
            'acquisition_price_etb' => ['nullable', 'numeric', 'gt:0'],
            'down_payment_etb' => ['nullable', 'numeric', 'min:0'],
            'annual_debt_service_etb' => ['nullable', 'numeric', 'min:0'],
            'current_estimated_value_etb' => ['nullable', 'numeric', 'gt:0'],
            'monthly_gross_rent_etb' => ['nullable', 'numeric', 'min:0'],
            'annual_operating_expenses_etb' => ['nullable', 'numeric', 'min:0'],
        ]);

        $asset->update(array_filter($validated, fn ($val) => $val !== null));

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'asset' => $asset]);
        }

        return redirect()->route('portfolio.investor.portfolios.show', $portfolio)
            ->with('status', 'Property asset updated.');
    }

    public function destroyAsset(InvestorPortfolio $portfolio, PortfolioAsset $asset, Request $request): RedirectResponse|JsonResponse
    {
        $this->authorizePortfolio($portfolio, $request);

        if ($asset->portfolio_id !== $portfolio->id) {
            abort(404);
        }

        $asset->delete();

        if ($request->wantsJson()) {
            return response()->json(['success' => true, 'message' => 'Asset removed.']);
        }

        return redirect()->route('portfolio.investor.portfolios.show', $portfolio)
            ->with('status', 'Property asset removed from portfolio.');
    }
}
