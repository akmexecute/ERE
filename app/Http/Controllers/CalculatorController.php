<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Investment\Actions\CalculateInvestmentYieldAction;
use App\Domains\Investment\Actions\CalculateMortgageAmortizationAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

final class CalculatorController extends Controller
{
    public function mortgage(
        Request $request,
        CalculateMortgageAmortizationAction $mortgageAction
    ): View {
        $price = $request->query('price') ? (float) $request->query('price') : 20000000.0;
        $downPayment = $request->query('down_payment') ? (float) $request->query('down_payment') : 5000000.0;
        $interest = $request->query('interest') !== null ? (float) $request->query('interest') : 12.0;
        $term = $request->query('term') ? (int) $request->query('term') : 10;

        $calculation = null;
        $error = null;

        try {
            $calculation = $mortgageAction->execute($price, $downPayment, $interest, $term);
        } catch (InvalidArgumentException $e) {
            $error = $e->getMessage();
        }

        return view('calculators.mortgage', [
            'initialPrice' => $price,
            'initialDownPayment' => $downPayment,
            'initialInterest' => $interest,
            'initialTerm' => $term,
            'calculation' => $calculation,
            'error' => $error,
        ]);
    }

    public function calculateMortgage(
        Request $request,
        CalculateMortgageAmortizationAction $mortgageAction
    ): JsonResponse {
        $validated = $request->validate([
            'property_price_etb' => ['required', 'numeric', 'gt:0'],
            'down_payment_etb' => ['required', 'numeric', 'min:0'],
            'annual_interest_rate_pct' => ['required', 'numeric', 'min:0', 'max:100'],
            'term_years' => ['required', 'integer', 'min:1', 'max:50'],
        ]);

        try {
            $result = $mortgageAction->execute(
                (float) $validated['property_price_etb'],
                (float) $validated['down_payment_etb'],
                (float) $validated['annual_interest_rate_pct'],
                (int) $validated['term_years']
            );

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function investmentYield(
        Request $request,
        CalculateInvestmentYieldAction $yieldAction
    ): View {
        $price = $request->query('price') ? (float) $request->query('price') : 20000000.0;
        $rent = $request->query('rent') ? (float) $request->query('rent') : 150000.0;
        $expenses = $request->query('expenses') !== null ? (float) $request->query('expenses') : 200000.0;
        $downPayment = $request->query('down_payment') ? (float) $request->query('down_payment') : 5000000.0;
        $debtService = $request->query('debt_service') ? (float) $request->query('debt_service') : 0.0;

        $calculation = null;
        $error = null;

        try {
            $calculation = $yieldAction->execute($price, $rent, $expenses, $downPayment, $debtService);
        } catch (InvalidArgumentException $e) {
            $error = $e->getMessage();
        }

        return view('calculators.investment-yield', [
            'initialPrice' => $price,
            'initialRent' => $rent,
            'initialExpenses' => $expenses,
            'initialDownPayment' => $downPayment,
            'initialDebtService' => $debtService,
            'calculation' => $calculation,
            'error' => $error,
        ]);
    }

    public function calculateInvestmentYield(
        Request $request,
        CalculateInvestmentYieldAction $yieldAction
    ): JsonResponse {
        $validated = $request->validate([
            'purchase_price_etb' => ['required', 'numeric', 'gt:0'],
            'monthly_gross_rent_etb' => ['required', 'numeric', 'min:0'],
            'annual_operating_expenses_etb' => ['required', 'numeric', 'min:0'],
            'cash_invested_etb' => ['nullable', 'numeric', 'min:0'],
            'annual_debt_service_etb' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $result = $yieldAction->execute(
                (float) $validated['purchase_price_etb'],
                (float) $validated['monthly_gross_rent_etb'],
                (float) $validated['annual_operating_expenses_etb'],
                isset($validated['cash_invested_etb']) && (float) $validated['cash_invested_etb'] > 0 ? (float) $validated['cash_invested_etb'] : null,
                isset($validated['annual_debt_service_etb']) ? (float) $validated['annual_debt_service_etb'] : 0.0
            );

            return response()->json([
                'success' => true,
                'data' => $result,
            ]);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
