<?php

declare(strict_types=1);

namespace App\Domains\Investment\Models;

use App\Domains\Property\Models\Property;
use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PortfolioAsset extends Model
{
    use Auditable;

    protected $fillable = [
        'portfolio_id',
        'property_id',
        'acquisition_date',
        'acquisition_price_etb',
        'down_payment_etb',
        'annual_debt_service_etb',
        'current_estimated_value_etb',
        'monthly_gross_rent_etb',
        'annual_operating_expenses_etb',
    ];

    protected function casts(): array
    {
        return [
            'acquisition_date' => 'date',
            'acquisition_price_etb' => 'decimal:2',
            'down_payment_etb' => 'decimal:2',
            'annual_debt_service_etb' => 'decimal:2',
            'current_estimated_value_etb' => 'decimal:2',
            'monthly_gross_rent_etb' => 'decimal:2',
            'annual_operating_expenses_etb' => 'decimal:2',
        ];
    }

    public function portfolio(): BelongsTo
    {
        return $this->belongsTo(InvestorPortfolio::class, 'portfolio_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class, 'property_id');
    }

    public function getAnnualGrossRentAttribute(): float
    {
        return round((float) $this->monthly_gross_rent_etb * 12, 2);
    }

    public function getNetOperatingIncomeAttribute(): float
    {
        return round($this->annual_gross_rent - (float) $this->annual_operating_expenses_etb, 2);
    }

    public function getGrossRentalYieldPctAttribute(): float
    {
        $price = (float) $this->acquisition_price_etb;
        if ($price <= 0) {
            return 0.0;
        }

        return round(($this->annual_gross_rent / $price) * 100, 2);
    }

    public function getCapRatePctAttribute(): float
    {
        $price = (float) $this->acquisition_price_etb;
        if ($price <= 0) {
            return 0.0;
        }

        return round(($this->net_operating_income / $price) * 100, 2);
    }

    public function getCashOnCashReturnPctAttribute(): float
    {
        $cashInvested = (float) $this->down_payment_etb > 0
            ? (float) $this->down_payment_etb
            : (float) $this->acquisition_price_etb;

        if ($cashInvested <= 0) {
            return 0.0;
        }

        $cashFlow = $this->net_operating_income - (float) $this->annual_debt_service_etb;

        return round(($cashFlow / $cashInvested) * 100, 2);
    }

    public function getPaybackPeriodYearsAttribute(): ?float
    {
        if ($this->net_operating_income <= 0) {
            return null;
        }

        $price = (float) $this->acquisition_price_etb;

        return round($price / $this->net_operating_income, 2);
    }

    /**
     * Unrealized capital appreciation in ETB: Current Estimated Value - Acquisition Price.
     * Can be negative for depreciating properties.
     */
    public function getCapitalAppreciationEtbAttribute(): float
    {
        $acquisition = (float) $this->acquisition_price_etb;
        $current = (float) $this->current_estimated_value_etb;

        return round($current - $acquisition, 2);
    }

    /**
     * Unrealized capital appreciation percentage: ((Current Estimated Value - Acquisition Price) / Acquisition Price) * 100.
     * Returns 0.0 if acquisition price <= 0.
     */
    public function getCapitalAppreciationPctAttribute(): float
    {
        $acquisition = (float) $this->acquisition_price_etb;
        if ($acquisition <= 0) {
            return 0.0;
        }

        $gain = (float) $this->current_estimated_value_etb - $acquisition;

        return round(($gain / $acquisition) * 100, 2);
    }

    /**
     * Annualized compound appreciation rate (% p.a.).
     * Formula: ((Current / Acquisition) ^ (1 / Holding Years) - 1) * 100.
     * Returns null if acquisition date is missing, in future, or holding period < 0.25 years (90 days).
     */
    public function getAnnualizedCapitalAppreciationPctAttribute(): ?float
    {
        $acquisition = (float) $this->acquisition_price_etb;
        $current = (float) $this->current_estimated_value_etb;

        if ($acquisition <= 0 || $current <= 0 || ! $this->acquisition_date) {
            return null;
        }

        $daysHeld = $this->acquisition_date->diffInDays(now());
        if ($daysHeld < 90) {
            return null;
        }

        $years = $daysHeld / 365.25;
        $ratio = $current / $acquisition;

        if ($ratio <= 0) {
            return null;
        }

        $annualized = (pow($ratio, 1 / $years) - 1) * 100;

        return round($annualized, 2);
    }

    /**
     * Holding period in fractional years.
     */
    public function getHoldingPeriodYearsAttribute(): ?float
    {
        if (! $this->acquisition_date) {
            return null;
        }

        $days = $this->acquisition_date->diffInDays(now());

        return round($days / 365.25, 1);
    }
}
