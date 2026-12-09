<?php

declare(strict_types=1);

namespace App\Domains\Verification\Services;

use App\Domains\User\Models\User;
use App\Domains\Verification\Models\Verification;

final class ProfileTrustStageService
{
    /**
     * Canonical stage definitions for the 5-level sequential Profile Trust Ladder.
     *
     * @return array<int, array{level: int, title: string, description: string, badge_hint: string}>
     */
    public function stageDefinitions(): array
    {
        return [
            1 => [
                'level' => 1,
                'title' => 'OTP Mobile Verified',
                'description' => 'Verify your Ethiopian mobile number via 6-digit SMS OTP and submit for staff verification.',
                'badge_hint' => 'Unlocks Level 2 after staff approval',
            ],
            2 => [
                'level' => 2,
                'title' => 'Passport / Fayda ID',
                'description' => 'Submit Fayda ID (front & back images + FAN number) or Passport (front image + Passport ID).',
                'badge_hint' => 'Unlocks Level 3 after staff approval',
            ],
            3 => [
                'level' => 3,
                'title' => 'Title Deed Vault',
                'description' => 'Upload official property Title Deed documentation into the encrypted ERE vault.',
                'badge_hint' => 'Unlocks Level 4 after staff approval',
            ],
            4 => [
                'level' => 4,
                'title' => 'Physical Inspection',
                'description' => 'Request an on-site physical property inspection by authorized ERE verification staff.',
                'badge_hint' => 'Unlocks Level 5 after staff approval',
            ],
            5 => [
                'level' => 5,
                'title' => 'Trade License / TIN',
                'description' => 'Submit your commercial Trade License and Tax Identification Number (TIN) for full tier approval.',
                'badge_hint' => 'Grants Full Level 5 / 5 Trust Tier',
            ],
        ];
    }

    /**
     * Build sequential per-level verification states for the user's dashboard profile card.
     *
     * @return array<int, array{
     *     level: int,
     *     title: string,
     *     description: string,
     *     badge_hint: string,
     *     status: string,
     *     status_label: string,
     *     unlocked: bool,
     *     can_submit: bool,
     *     lock_reason: string|null,
     *     feedback: string|null,
     *     verification_reference: string|null,
     *     submitted_at: string|null,
     *     reviewed_at: string|null,
     *     payload: array<string, mixed>,
     *     verification: Verification|null
     * }>
     */
    public function buildStagesForUser(User $user): array
    {
        $currentLevel = (int) $user->verification_level;

        $latestByLevel = Verification::query()
            ->whereIn('verifiable_type', [User::class, 'user'])
            ->where('verifiable_id', $user->id)
            ->whereBetween('requested_level', [1, 5])
            ->orderByDesc('id')
            ->get()
            ->unique('requested_level')
            ->keyBy('requested_level');

        $stages = [];

        foreach ($this->stageDefinitions() as $level => $meta) {
            /** @var Verification|null $verification */
            $verification = $latestByLevel->get($level);
            $payload = is_array($verification?->submitted_payload_json) ? $verification->submitted_payload_json : [];

            if ($currentLevel >= $level) {
                $status = 'approved';
                $statusLabel = 'Verified';
                $unlocked = true;
                $canSubmit = false;
                $lockReason = null;
                $feedback = null;
            } elseif ($level > 1 && $currentLevel < ($level - 1)) {
                $status = 'locked';
                $statusLabel = 'Locked';
                $unlocked = false;
                $canSubmit = false;
                $lockReason = 'Staff must approve Level '.($level - 1).' before submitting Level '.$level.'.';
                $feedback = null;
            } elseif ($verification !== null && in_array($verification->status, ['pending', 'under_review'], true)) {
                $status = (string) $verification->status;
                $statusLabel = $verification->status === 'under_review' ? 'Under Staff Review' : 'Pending Staff Approval';
                $unlocked = true;
                $canSubmit = false;
                $lockReason = null;
                $feedback = null;
            } elseif ($verification !== null && in_array($verification->status, ['rejected', 'more_info_required'], true)) {
                $status = (string) $verification->status;
                $statusLabel = $verification->status === 'more_info_required' ? 'Action Required' : 'Resubmit';
                $unlocked = true;
                $canSubmit = true;
                $lockReason = null;
                $feedback = $verification->rejection_reason;
            } else {
                $status = 'unsubmitted';
                $statusLabel = 'Ready to Submit';
                $unlocked = true;
                $canSubmit = true;
                $lockReason = null;
                $feedback = null;
            }

            $stages[$level] = [
                'level' => $level,
                'title' => $meta['title'],
                'description' => $meta['description'],
                'badge_hint' => $meta['badge_hint'],
                'status' => $status,
                'status_label' => $statusLabel,
                'unlocked' => $unlocked,
                'can_submit' => $canSubmit,
                'lock_reason' => $lockReason,
                'feedback' => $feedback,
                'verification_reference' => $verification?->verification_reference,
                'submitted_at' => $verification?->created_at?->format('M d, Y H:i'),
                'reviewed_at' => $verification?->reviewed_at?->format('M d, Y H:i'),
                'payload' => $payload,
                'verification' => $verification,
            ];
        }

        return $stages;
    }

    /**
     * Determine which level tab (1..5) should be open by default on the user's profile card.
     *
     * @param  array<int, array<string, mixed>>  $stages
     */
    public function resolveInitialActiveStage(array $stages): int
    {
        foreach ($stages as $level => $stage) {
            if ($stage['status'] !== 'approved') {
                return (int) $level;
            }
        }

        return 5;
    }
}
