<?php

declare(strict_types=1);

namespace App\Domains\Valuation\Actions;

use App\Domains\Property\Models\Property;
use App\Domains\User\Models\User;
use App\Domains\Valuation\Models\PropertyValuation;
use Illuminate\Support\Str;
use InvalidArgumentException;

final class CalculateAutomatedPropertyValuationAction
{
    public function execute(
        float $effectiveAreaSqm,
        float $neighborhoodMedianSqmEtb,
        int $comparablesSampleSize = 0,
        array $attributes = [],
        ?Property $property = null,
        ?User $requestingUser = null,
        bool $persist = false
    ): array {
        if ($effectiveAreaSqm <= 0) {
            throw new InvalidArgumentException('Effective area must be greater than zero square metres.');
        }

        if ($neighborhoodMedianSqmEtb <= 0) {
            throw new InvalidArgumentException('Neighbourhood median price per square metre must be greater than zero ETB.');
        }

        if ($comparablesSampleSize < 0) {
            throw new InvalidArgumentException('Comparable properties sample size cannot be negative.');
        }

        $adjustmentFactors = [];
        $totalAdjustmentPct = 0.0;

        // Condition adjustments
        $condition = strtolower((string) ($attributes['condition'] ?? 'good'));
        if (in_array($condition, ['brand_new', 'brand new', 'new'], true)) {
            $totalAdjustmentPct += 0.08;
            $adjustmentFactors['condition'] = ['label' => 'Brand New Condition', 'pct' => 8.0];
        } elseif (in_array($condition, ['excellent', 'excellent_condition'], true)) {
            $totalAdjustmentPct += 0.04;
            $adjustmentFactors['condition'] = ['label' => 'Excellent Condition', 'pct' => 4.0];
        } elseif (in_array($condition, ['needs_renovation', 'needs renovation', 'poor'], true)) {
            $totalAdjustmentPct -= 0.12;
            $adjustmentFactors['condition'] = ['label' => 'Needs Renovation', 'pct' => -12.0];
        } else {
            $adjustmentFactors['condition'] = ['label' => 'Good Standard Condition', 'pct' => 0.0];
        }

        // Backup generator (+3.5%)
        if (! empty($attributes['has_generator'])) {
            $totalAdjustmentPct += 0.035;
            $adjustmentFactors['has_generator'] = ['label' => 'Backup Generator', 'pct' => 3.5];
        }

        // Solar inverter (+2.5%)
        if (! empty($attributes['has_solar'])) {
            $totalAdjustmentPct += 0.025;
            $adjustmentFactors['has_solar'] = ['label' => 'Solar Inverter System', 'pct' => 2.5];
        }

        // Reserve water tanker (+1.5%)
        $waterSupply = strtolower((string) ($attributes['water_supply'] ?? ''));
        $hasReserveWater = ! empty($attributes['has_reserve_water']) ||
            ! empty($attributes['reserve_water_tanker']) ||
            str_contains($waterSupply, 'tanker') ||
            str_contains($waterSupply, 'reserve');
        if ($hasReserveWater) {
            $totalAdjustmentPct += 0.015;
            $adjustmentFactors['reserve_water'] = ['label' => 'Reserve Water Tanker', 'pct' => 1.5];
        }

        // Verification level 3 or higher (+2.5%)
        $verificationLevel = (int) ($attributes['verification_level'] ?? 0);
        if ($verificationLevel >= 3) {
            $totalAdjustmentPct += 0.025;
            $adjustmentFactors['verification_level'] = ['label' => 'Platform Verified (Level 3+)', 'pct' => 2.5];
        }

        $adjustedPricePerSqm = round($neighborhoodMedianSqmEtb * (1 + $totalAdjustmentPct), 2);
        $midpoint = round($adjustedPricePerSqm * $effectiveAreaSqm, 2);

        // Confidence score: min(92, max(45, 50 + (sample_size * 2)))
        $confidenceScore = (int) min(92, max(45, 50 + ($comparablesSampleSize * 2)));

        // Range: ±7% if confidence >= 80, otherwise ±12%
        $rangePct = $confidenceScore >= 80 ? 0.07 : 0.12;

        $low = round($midpoint * (1 - $rangePct), 2);
        $high = round($midpoint * (1 + $rangePct), 2);

        $result = [
            'valuation_basis' => PropertyValuation::BASIS_AUTOMATED,
            'effective_area_sqm' => round($effectiveAreaSqm, 2),
            'neighborhood_median_sqm_etb' => round($neighborhoodMedianSqmEtb, 2),
            'adjusted_price_per_sqm_etb' => $adjustedPricePerSqm,
            'estimated_low_etb' => $low,
            'estimated_mid_etb' => $midpoint,
            'estimated_high_etb' => $high,
            'confidence_score' => $confidenceScore,
            'comparables_count' => $comparablesSampleSize,
            'adjustment_factors' => $adjustmentFactors,
            'total_adjustment_pct' => round($totalAdjustmentPct * 100, 2),
            'statutory_disclaimer_notice' => PropertyValuation::STATUTORY_DISCLAIMER_NOTICE,
        ];

        if ($persist && $property !== null) {
            $valuationCode = 'AVM-'.strtoupper(Str::random(10));
            $valuation = PropertyValuation::create([
                'uuid' => (string) Str::uuid(),
                'valuation_code' => $valuationCode,
                'property_id' => $property->id,
                'requesting_user_id' => $requestingUser?->id,
                'valuation_basis' => PropertyValuation::BASIS_AUTOMATED,
                'comparables_count' => $comparablesSampleSize,
                'neighborhood_median_sqm_etb' => $result['neighborhood_median_sqm_etb'],
                'effective_area_sqm' => $result['effective_area_sqm'],
                'adjusted_price_per_sqm_etb' => $result['adjusted_price_per_sqm_etb'],
                'estimated_low_etb' => $result['estimated_low_etb'],
                'estimated_mid_etb' => $result['estimated_mid_etb'],
                'estimated_high_etb' => $result['estimated_high_etb'],
                'confidence_score' => $result['confidence_score'],
                'adjustment_factors' => $result['adjustment_factors'],
                'statutory_disclaimer_notice' => $result['statutory_disclaimer_notice'],
            ]);

            $result['id'] = $valuation->id;
            $result['uuid'] = $valuation->uuid;
            $result['valuation_code'] = $valuation->valuation_code;
        }

        return $result;
    }
}
