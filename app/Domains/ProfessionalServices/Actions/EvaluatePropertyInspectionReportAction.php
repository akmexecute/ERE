<?php

declare(strict_types=1);

namespace App\Domains\ProfessionalServices\Actions;

use InvalidArgumentException;

final readonly class EvaluatePropertyInspectionReportAction
{
    /**
     * Weights strictly defined by ERE Codebook & SRS:
     * - Structural integrity: 35%
     * - Electrical system: 25%
     * - Plumbing and water: 20%
     * - Roof and waterproofing: 20%
     */
    public const float WEIGHT_STRUCTURAL = 0.35;

    public const float WEIGHT_ELECTRICAL = 0.25;

    public const float WEIGHT_PLUMBING = 0.20;

    public const float WEIGHT_ROOF = 0.20;

    /**
     * @param  float|int  $structural  Structural score (0-100)
     * @param  float|int  $electrical  Electrical score (0-100)
     * @param  float|int  $plumbing  Plumbing score (0-100)
     * @param  float|int  $roof  Roof score (0-100)
     * @return array{
     *   structural_score: float,
     *   electrical_score: float,
     *   plumbing_score: float,
     *   roof_score: float,
     *   overall_score: float,
     *   verdict: string,
     *   verification_level_4_eligible: bool
     * }
     */
    public function execute(
        float|int $structural,
        float|int $electrical,
        float|int $plumbing,
        float|int $roof
    ): array {
        foreach (['structural' => $structural, 'electrical' => $electrical, 'plumbing' => $plumbing, 'roof' => $roof] as $key => $val) {
            if ($val < 0 || $val > 100) {
                throw new InvalidArgumentException("Component score for [{$key}] must be between 0 and 100. Given: {$val}");
            }
        }

        $s = (float) $structural;
        $e = (float) $electrical;
        $p = (float) $plumbing;
        $r = (float) $roof;

        $min = min($s, $e, $p, $r);
        $overall = round($s * self::WEIGHT_STRUCTURAL + $e * self::WEIGHT_ELECTRICAL + $p * self::WEIGHT_PLUMBING + $r * self::WEIGHT_ROOF, 2);

        // Verdict Rules per Section 5.2:
        // 1. Any subsystem score below 50 results in fail_major_defects
        // 2. Overall score below 60 results in fail_major_defects
        // 3. Overall score at least 80, structural at least 75, and all subsystems at least 60 results in pass
        // 4. Otherwise, conditional_pass
        if ($min < 50.0 || $overall < 60.0) {
            $verdict = 'fail_major_defects';
            $vl4Eligible = false;
        } elseif ($overall >= 80.0 && $s >= 75.0 && $min >= 60.0) {
            $verdict = 'pass';
            $vl4Eligible = true;
        } else {
            $verdict = 'conditional_pass';
            $vl4Eligible = false;
        }

        return [
            'structural_score' => $s,
            'electrical_score' => $e,
            'plumbing_score' => $p,
            'roof_score' => $r,
            'overall_score' => $overall,
            'verdict' => $verdict,
            'verification_level_4_eligible' => $vl4Eligible,
        ];
    }
}
