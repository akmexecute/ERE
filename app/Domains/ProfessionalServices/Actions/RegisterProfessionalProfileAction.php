<?php

declare(strict_types=1);

namespace App\Domains\ProfessionalServices\Actions;

use App\Domains\ProfessionalServices\Models\ProfessionalProfile;
use App\Domains\User\Models\User;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class RegisterProfessionalProfileAction
{
    /**
     * @param array{
     *   profession_type: string,
     *   license_number?: string|null,
     *   licensing_authority?: string|null,
     *   license_issue_date?: string|null,
     *   license_expiry_date?: string|null,
     *   primary_city: string,
     *   bio_en?: string|null,
     *   bio_am?: string|null,
     *   bio_om?: string|null,
     *   starting_fee_etb?: float|int|null,
     *   estimated_turnaround_days?: int|null,
     *   company_id?: int|null
     * } $data
     */
    public function execute(User $user, array $data): ProfessionalProfile
    {
        $professionType = $data['profession_type'] ?? $data['category'] ?? '';
        if (! in_array($professionType, ProfessionalProfile::PROFESSIONS, true)) {
            throw ValidationException::withMessages([
                'profession_type' => ["Invalid profession type [{$professionType}]."],
            ]);
        }

        // Check if user already has a professional profile
        $existing = ProfessionalProfile::query()->where('user_id', $user->id)->first();
        if ($existing) {
            throw ValidationException::withMessages([
                'user' => ['User already has a registered professional profile.'],
            ]);
        }

        $code = 'PRO-'.date('Y').'-'.strtoupper(Str::random(6));

        $licenseNum = $data['license_number'] ?? $data['licence_number'] ?? null;
        $initialStatus = ! empty($licenseNum) ? 'pending' : 'unverified';

        $startingFee = $data['starting_fee_etb'] ?? $data['hourly_rate_etb'] ?? 0.00;
        $expiryDate = $data['license_expiry_date'] ?? $data['licence_expires_at'] ?? null;
        $city = $data['primary_city'] ?? $data['jurisdiction_region'] ?? 'Addis Ababa';

        return ProfessionalProfile::query()->create([
            'uuid' => (string) Str::uuid(),
            'professional_code' => $code,
            'user_id' => $user->id,
            'company_id' => $data['company_id'] ?? null,
            'profession_type' => $professionType,
            'license_number' => $licenseNum ? trim((string) $licenseNum) : null,
            'licensing_authority' => isset($data['licensing_authority']) ? trim((string) $data['licensing_authority']) : null,
            'license_issue_date' => $data['license_issue_date'] ?? null,
            'license_expiry_date' => $expiryDate,
            'primary_city' => trim((string) $city),
            'bio_en' => $data['bio_en'] ?? null,
            'bio_am' => $data['bio_am'] ?? null,
            'bio_om' => $data['bio_om'] ?? null,
            'starting_fee_etb' => max(0, (float) $startingFee),
            'estimated_turnaround_days' => isset($data['estimated_turnaround_days']) ? max(1, (int) $data['estimated_turnaround_days']) : 3,
            'license_verification_status' => $initialStatus,
            'profile_status' => 'active',
        ]);
    }
}
