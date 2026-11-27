<?php

declare(strict_types=1);

namespace App\Domains\AI\Actions;

final class RankPropertyRecommendationsAction
{
    public function execute(array $preferences, array $candidates): array
    {
        $preferredCity = isset($preferences['preferred_city']) && $preferences['preferred_city'] !== ''
            ? strtolower(trim((string) $preferences['preferred_city']))
            : null;

        $preferredSubcity = isset($preferences['preferred_subcity']) && $preferences['preferred_subcity'] !== ''
            ? strtolower(trim((string) $preferences['preferred_subcity']))
            : null;

        $preferredMode = isset($preferences['preferred_transaction_mode']) && $preferences['preferred_transaction_mode'] !== ''
            ? strtolower(trim((string) $preferences['preferred_transaction_mode']))
            : null;

        $targetBudget = isset($preferences['target_budget_etb']) && (float) $preferences['target_budget_etb'] > 0
            ? (float) $preferences['target_budget_etb']
            : null;

        $minBedrooms = isset($preferences['min_bedrooms']) && (int) $preferences['min_bedrooms'] > 0
            ? (int) $preferences['min_bedrooms']
            : null;

        $ranked = [];

        foreach ($candidates as $candidate) {
            $score = 0;
            $reasons = [];

            // 1. Transaction mode match (25 points)
            $candidateMode = strtolower(trim((string) ($candidate['transaction_mode'] ?? '')));
            if ($preferredMode !== null && $candidateMode === $preferredMode) {
                $score += 25;
                $reasons[] = 'Matches preferred transaction mode ('.ucfirst($candidateMode).')';
            }

            // 2. City match (25 points)
            $candidateCity = strtolower(trim((string) ($candidate['city'] ?? '')));
            if ($preferredCity !== null && $candidateCity !== '' && ($candidateCity === $preferredCity || str_contains($candidateCity, $preferredCity) || str_contains($preferredCity, $candidateCity))) {
                $score += 25;
                $reasons[] = 'Located in preferred city ('.($candidate['city'] ?? '').')';
            }

            // 3. Subcity match (20 points)
            $candidateSubcity = strtolower(trim((string) ($candidate['subcity'] ?? '')));
            if ($preferredSubcity !== null && $candidateSubcity !== '' && ($candidateSubcity === $preferredSubcity || str_contains($candidateSubcity, $preferredSubcity) || str_contains($preferredSubcity, $candidateSubcity))) {
                $score += 20;
                $reasons[] = 'Located in preferred sub-city ('.($candidate['subcity'] ?? '').')';
            }

            // 4. Budget match (20 points within ±15%, 12 points if under budget outside ±15%)
            $candidatePrice = (float) ($candidate['price_etb'] ?? 0);
            if ($targetBudget !== null && $candidatePrice > 0) {
                $lowerBound = $targetBudget * 0.85;
                $upperBound = $targetBudget * 1.15;

                if ($candidatePrice >= $lowerBound && $candidatePrice <= $upperBound) {
                    $score += 20;
                    $reasons[] = 'Within target budget (±15%)';
                } elseif ($candidatePrice < $lowerBound) {
                    $score += 12;
                    $reasons[] = 'Below target budget (favorable price)';
                }
            }

            // 5. Bedroom match (5 points)
            $candidateBedrooms = (int) ($candidate['bedrooms'] ?? 0);
            if ($minBedrooms !== null && $candidateBedrooms >= $minBedrooms) {
                $score += 5;
                $reasons[] = "Meets minimum bedroom requirement ({$candidateBedrooms} >= {$minBedrooms})";
            }

            // 6. Verification level 3 or higher (5 points)
            $verificationLevel = (int) ($candidate['verification_level'] ?? 0);
            if ($verificationLevel >= 3) {
                $score += 5;
                $reasons[] = "High trust verified property (Level {$verificationLevel})";
            }

            $score = min(100, $score);

            $ranked[] = array_merge($candidate, [
                'listing_id' => $candidate['listing_id'] ?? $candidate['id'] ?? null,
                'title' => $candidate['title'] ?? 'Property',
                'match_score' => $score,
                'match_reasons' => $reasons,
            ]);
        }

        // Sort results by highest score first
        usort($ranked, fn (array $a, array $b): int => $b['match_score'] <=> $a['match_score']);

        return $ranked;
    }
}
