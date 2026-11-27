<?php

declare(strict_types=1);

namespace App\Domains\Investment\Actions;

use InvalidArgumentException;

final class CalculateMortgageAmortizationAction
{
    public function execute(
        float $propertyPriceEtb,
        float $downPaymentEtb,
        float $annualInterestRatePct,
        int $termYears
    ): array {
        if ($propertyPriceEtb <= 0) {
            throw new InvalidArgumentException('Property price must be greater than zero ETB.');
        }

        if ($downPaymentEtb < 0) {
            throw new InvalidArgumentException('Down payment cannot be negative.');
        }

        if ($downPaymentEtb >= $propertyPriceEtb) {
            throw new InvalidArgumentException('Down payment must be less than the property purchase price.');
        }

        if ($annualInterestRatePct < 0) {
            throw new InvalidArgumentException('Annual interest rate cannot be negative.');
        }

        if ($termYears <= 0) {
            throw new InvalidArgumentException('Loan term must be at least one year.');
        }

        $loanAmount = $propertyPriceEtb - $downPaymentEtb;
        $ltvPct = round(($loanAmount / $propertyPriceEtb) * 100, 2);
        $totalMonths = $termYears * 12;

        if ($annualInterestRatePct === 0.0) {
            $monthlyPayment = round($loanAmount / $totalMonths, 2);
            $totalPayment = round($loanAmount, 2);
            $totalInterest = 0.0;
        } else {
            $monthlyRate = ($annualInterestRatePct / 100) / 12;
            $factor = pow(1 + $monthlyRate, $totalMonths);
            $rawMonthly = $loanAmount * (($monthlyRate * $factor) / ($factor - 1));
            $monthlyPayment = round($rawMonthly, 2);
            $totalPayment = round($monthlyPayment * $totalMonths, 2);
            $totalInterest = round($totalPayment - $loanAmount, 2);
        }

        return [
            'property_price_etb' => round($propertyPriceEtb, 2),
            'down_payment_etb' => round($downPaymentEtb, 2),
            'loan_amount_etb' => round($loanAmount, 2),
            'loan_to_value_pct' => $ltvPct,
            'annual_interest_rate_pct' => round($annualInterestRatePct, 2),
            'term_years' => $termYears,
            'total_months' => $totalMonths,
            'monthly_payment_etb' => $monthlyPayment,
            'total_interest_etb' => $totalInterest,
            'total_payment_etb' => $totalPayment,
            'disclaimer' => 'Indicative mortgage amortization estimate for informational purposes. Final lending terms, eligibility, and service charges are determined by licensed commercial banks.',
        ];
    }
}
