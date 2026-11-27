<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Property\Models\Property;
use App\Domains\Valuation\Actions\CalculateAutomatedPropertyValuationAction;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

final class PropertyValuationController extends Controller
{
    public function calculator(Request $request, CalculateAutomatedPropertyValuationAction $avmAction): View
    {
        $area = $request->query('area') ? (float) $request->query('area') : 150.0;
        $medianSqm = $request->query('median_sqm') ? (float) $request->query('median_sqm') : 55000.0;
        $sampleSize = $request->query('sample_size') ? (int) $request->query('sample_size') : 12;
        $condition = $request->query('condition', 'good');
        $hasGenerator = (bool) $request->query('has_generator', false);
        $hasSolar = (bool) $request->query('has_solar', false);
        $hasReserveWater = (bool) $request->query('has_reserve_water', true);
        $verificationLevel = (int) $request->query('verification_level', 3);

        $calculation = null;
        $error = null;

        try {
            $calculation = $avmAction->execute(
                effectiveAreaSqm: $area,
                neighborhoodMedianSqmEtb: $medianSqm,
                comparablesSampleSize: $sampleSize,
                attributes: [
                    'condition' => $condition,
                    'has_generator' => $hasGenerator,
                    'has_solar' => $hasSolar,
                    'has_reserve_water' => $hasReserveWater,
                    'verification_level' => $verificationLevel,
                ]
            );
        } catch (InvalidArgumentException $e) {
            $error = $e->getMessage();
        }

        return view('valuation.calculator', [
            'initialArea' => $area,
            'initialMedianSqm' => $medianSqm,
            'initialSampleSize' => $sampleSize,
            'initialCondition' => $condition,
            'initialHasGenerator' => $hasGenerator,
            'initialHasSolar' => $hasSolar,
            'initialHasReserveWater' => $hasReserveWater,
            'initialVerificationLevel' => $verificationLevel,
            'calculation' => $calculation,
            'error' => $error,
        ]);
    }

    public function calculateEstimate(Request $request, CalculateAutomatedPropertyValuationAction $avmAction): JsonResponse
    {
        $validated = $request->validate([
            'effective_area_sqm' => ['required', 'numeric', 'gt:0'],
            'neighborhood_median_sqm_etb' => ['required', 'numeric', 'gt:0'],
            'comparables_sample_size' => ['required', 'integer', 'min:0'],
            'condition' => ['nullable', 'string'],
            'has_generator' => ['nullable', 'boolean'],
            'has_solar' => ['nullable', 'boolean'],
            'has_reserve_water' => ['nullable', 'boolean'],
            'verification_level' => ['nullable', 'integer', 'min:0', 'max:5'],
        ]);

        try {
            $result = $avmAction->execute(
                effectiveAreaSqm: (float) $validated['effective_area_sqm'],
                neighborhoodMedianSqmEtb: (float) $validated['neighborhood_median_sqm_etb'],
                comparablesSampleSize: (int) $validated['comparables_sample_size'],
                attributes: [
                    'condition' => $validated['condition'] ?? 'good',
                    'has_generator' => (bool) ($validated['has_generator'] ?? false),
                    'has_solar' => (bool) ($validated['has_solar'] ?? false),
                    'has_reserve_water' => (bool) ($validated['has_reserve_water'] ?? false),
                    'verification_level' => (int) ($validated['verification_level'] ?? 0),
                ]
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

    public function showPropertyValuation(Property $property, CalculateAutomatedPropertyValuationAction $avmAction): JsonResponse
    {
        $area = (float) ($property->building_area_sqm ?: $property->land_area_sqm ?: 100.0);
        $medianSqm = 55000.0; // Baseline median
        $sampleSize = 10;

        $result = $avmAction->execute(
            effectiveAreaSqm: $area,
            neighborhoodMedianSqmEtb: $medianSqm,
            comparablesSampleSize: $sampleSize,
            attributes: [
                'condition' => $property->condition,
                'has_generator' => (bool) $property->has_generator,
                'has_solar' => (bool) $property->has_solar,
                'water_supply' => $property->water_supply,
                'verification_level' => (int) $property->verification_level,
            ],
            property: $property
        );

        return response()->json([
            'success' => true,
            'property_id' => $property->id,
            'property_title' => $property->title_en,
            'data' => $result,
        ]);
    }

    public function storePropertyValuation(Request $request, Property $property, CalculateAutomatedPropertyValuationAction $avmAction): JsonResponse
    {
        $user = $request->user();
        $area = (float) ($property->building_area_sqm ?: $property->land_area_sqm ?: 100.0);
        $medianSqm = $request->input('neighborhood_median_sqm_etb') ? (float) $request->input('neighborhood_median_sqm_etb') : 55000.0;
        $sampleSize = $request->input('comparables_sample_size') ? (int) $request->input('comparables_sample_size') : 10;

        $result = $avmAction->execute(
            effectiveAreaSqm: $area,
            neighborhoodMedianSqmEtb: $medianSqm,
            comparablesSampleSize: $sampleSize,
            attributes: [
                'condition' => $property->condition,
                'has_generator' => (bool) $property->has_generator,
                'has_solar' => (bool) $property->has_solar,
                'water_supply' => $property->water_supply,
                'verification_level' => (int) $property->verification_level,
            ],
            property: $property,
            requestingUser: $user,
            persist: true
        );

        return response()->json([
            'success' => true,
            'message' => 'Valuation record generated and saved.',
            'data' => $result,
        ]);
    }
}
