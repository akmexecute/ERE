<?php

declare(strict_types=1);

namespace App\Domains\Investment\Models;

use App\Domains\User\Models\User;
use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class InvestorPortfolio extends Model
{
    use Auditable;

    protected $fillable = [
        'uuid',
        'portfolio_code',
        'user_id',
        'name',
        'target_annual_yield_pct',
    ];

    protected function casts(): array
    {
        return [
            'target_annual_yield_pct' => 'decimal:2',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(PortfolioAsset::class, 'portfolio_id');
    }

    public function calculateSummary(): array
    {
        $assets = $this->assets;

        $totalProperties = $assets->count();
        $totalAcquisition = 0.0;
        $totalEstimatedValue = 0.0;
        $totalDownPayment = 0.0;
        $totalDebtService = 0.0;
        $totalMonthlyRent = 0.0;
        $totalAnnualExpenses = 0.0;

        foreach ($assets as $asset) {
            $totalAcquisition += (float) $asset->acquisition_price_etb;
            $totalEstimatedValue += (float) $asset->current_estimated_value_etb;
            $totalDownPayment += (float) $asset->down_payment_etb;
            $totalDebtService += (float) $asset->annual_debt_service_etb;
            $totalMonthlyRent += (float) $asset->monthly_gross_rent_etb;
            $totalAnnualExpenses += (float) $asset->annual_operating_expenses_etb;
        }

        $annualGrossRent = $totalMonthlyRent * 12;
        $netOperatingIncome = $annualGrossRent - $totalAnnualExpenses;

        $grossRentalYield = $totalAcquisition > 0
            ? round(($annualGrossRent / $totalAcquisition) * 100, 2)
            : 0.0;

        $capRate = $totalAcquisition > 0
            ? round(($netOperatingIncome / $totalAcquisition) * 100, 2)
            : 0.0;

        $cashInvested = $totalDownPayment > 0 ? $totalDownPayment : $totalAcquisition;
        $cashOnCash = $cashInvested > 0
            ? round((($netOperatingIncome - $totalDebtService) / $cashInvested) * 100, 2)
            : 0.0;

        $paybackPeriod = $netOperatingIncome > 0
            ? round($totalAcquisition / $netOperatingIncome, 2)
            : null;

        $totalAppreciationEtb = round($totalEstimatedValue - $totalAcquisition, 2);
        $totalAppreciationPct = $totalAcquisition > 0
            ? round(($totalAppreciationEtb / $totalAcquisition) * 100, 2)
            : 0.0;

        $appreciatingCount = 0;
        $depreciatingCount = 0;
        $neutralCount = 0;

        foreach ($assets as $asset) {
            $gain = (float) $asset->current_estimated_value_etb - (float) $asset->acquisition_price_etb;
            if ($gain > 0.001) {
                $appreciatingCount++;
            } elseif ($gain < -0.001) {
                $depreciatingCount++;
            } else {
                $neutralCount++;
            }
        }

        return [
            'total_properties' => $totalProperties,
            'total_acquisition_price_etb' => round($totalAcquisition, 2),
            'total_current_estimated_value_etb' => round($totalEstimatedValue, 2),
            'total_unrealized_appreciation_etb' => $totalAppreciationEtb,
            'total_appreciation_pct' => $totalAppreciationPct,
            'appreciating_assets_count' => $appreciatingCount,
            'depreciating_assets_count' => $depreciatingCount,
            'neutral_assets_count' => $neutralCount,
            'total_down_payment_etb' => round($totalDownPayment, 2),
            'total_annual_debt_service_etb' => round($totalDebtService, 2),
            'monthly_gross_rent_etb' => round($totalMonthlyRent, 2),
            'annual_gross_rent_etb' => round($annualGrossRent, 2),
            'annual_operating_expenses_etb' => round($totalAnnualExpenses, 2),
            'net_operating_income_etb' => round($netOperatingIncome, 2),
            'gross_rental_yield_pct' => $grossRentalYield,
            'cap_rate_pct' => $capRate,
            'cash_on_cash_return_pct' => $cashOnCash,
            'payback_period_years' => $paybackPeriod,
            'target_annual_yield_pct' => $this->target_annual_yield_pct ? (float) $this->target_annual_yield_pct : null,
        ];
    }
}
