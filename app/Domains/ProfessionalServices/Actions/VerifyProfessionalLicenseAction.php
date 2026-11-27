<?php

declare(strict_types=1);

namespace App\Domains\ProfessionalServices\Actions;

use App\Domains\ProfessionalServices\Models\ProfessionalProfile;
use App\Domains\User\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

final readonly class VerifyProfessionalLicenseAction
{
    /**
     * Authorized officer approves or rejects a professional's license evidence.
     */
    public function execute(
        ProfessionalProfile $profile,
        User $officer,
        bool $approve,
        ?string $rejectionReason = null,
        ?string $newExpiryDate = null
    ): ProfessionalProfile {
        // Enforce RBAC: Verification officer or Super Admin only
        $isAuthorized = method_exists($officer, 'hasRole') &&
            ($officer->hasRole('super_admin') || $officer->hasRole('platform_admin') || $officer->hasRole('verification_officer'));

        if (! $isAuthorized) {
            throw new AuthorizationException('Only authorized verification officers can verify professional licences.');
        }

        if ($approve) {
            $expiry = $newExpiryDate ?: $profile->license_expiry_date;
            if ($expiry && Carbon::parse($expiry)->isPast()) {
                throw ValidationException::withMessages([
                    'license_expiry_date' => ['Cannot verify an expired licence.'],
                ]);
            }

            $profile->update([
                'license_verification_status' => 'verified',
                'verified_at' => now(),
                'verified_by_user_id' => $officer->id,
                'rejection_reason' => null,
                'license_expiry_date' => $expiry,
            ]);
        } else {
            $profile->update([
                'license_verification_status' => 'rejected',
                'verified_at' => now(),
                'verified_by_user_id' => $officer->id,
                'rejection_reason' => $rejectionReason ?: 'Licence documentation rejected by verification officer.',
            ]);
        }

        return $profile->fresh();
    }
}
