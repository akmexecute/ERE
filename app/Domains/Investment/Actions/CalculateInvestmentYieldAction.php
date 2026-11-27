<?php

declare(strict_types=1);

namespace App\Domains\Investment\Actions;

use InvalidArgumentException;

final class CalculateInvestmentYieldAction
{
    public function execute(
        float $purchasePriceEtb,
        float $monthlyGrossRentEtb,
        float $annualOperatingExpensesEtb,
        ?float $cashInvestedEtb = null,
        float $annualDebtServiceEtb = 0.0
    ): array {
        if ($purchasePriceEtb <= 0) {
            throw new InvalidArgumentException('Purchase price must be greater than zero ETB.');
        }

        if ($monthlyGrossRentEtb < 0) {
            throw new InvalidArgumentException('Monthly rental income cannot be negative.');
        }

        if ($annualOperatingExpensesEtb < 0) {
            throw new InvalidArgumentException('Annual operating expenses cannot be negative.');
        }

        if ($annualDebtServiceEtb < 0) {
            throw new InvalidArgumentException('Annual debt service cannot be negative.');
        }

        $annualGrossRent = round($monthlyGrossRentEtb * 12, 2);
        $netOperatingIncome = round($annualGrossRent - $annualOperatingExpensesEtb, 2);

        $grossRentalYield = round(($annualGrossRent / $purchasePriceEtb) * 100, 2);
        $capRate = round(($netOperatingIncome / $purchasePriceEtb) * 100, 2);

        $effectiveCashInvested = ($cashInvestedEtb !== null && $cashInvestedEtb > 0)
            ? $cashInvestedEtb
            : $purchasePriceEtb;

        $cashFlow = $netOperatingIncome - $annualDebtServiceEtb;
        $cashOnCash = round(($cashFlow / $effectiveCashInvested) * 100, 2);

        $paybackPeriod = $netOperatingIncome > 0
            ? round($purchasePriceEtb / $netOperatingIncome, 2)
            : null;

        return [
            'purchase_price_etb' => round($purchasePriceEtb, 2),
            'monthly_gross_rent_etb' => round($monthlyGrossRentEtb, 2),
            'annual_gross_rent_etb' => $annualGrossRent,
            'annual_operating_expenses_etb' => round($annualOperatingExpensesEtb, 2),
            'annual_debt_service_etb' => round($annualDebtServiceEtb, 2),
            'cash_invested_etb' => round($effectiveCashInvested, 2),
            'net_operating_income_etb' => $netOperatingIncome,
            'gross_rental_yield_pct' => $grossRentalYield,
            'cap_rate_pct' => $capRate,
            'cash_on_cash_return_pct' => $cashOnCash,
            'payback_period_years' => $paybackPeriod,
            'disclaimer' => 'Indicative investment analytics for financial modeling. Does not represent an underwriting commitment or guaranteed investment return.',
        ];
    }
}
