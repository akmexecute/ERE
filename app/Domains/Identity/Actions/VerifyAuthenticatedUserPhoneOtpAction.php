<?php

declare(strict_types=1);

namespace App\Domains\Identity\Actions;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Identity\Support\EthiopianPhoneNormalizer;
use App\Domains\User\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final readonly class VerifyAuthenticatedUserPhoneOtpAction
{
    public function __construct(
        private AuditService $auditService,
    ) {}

    /**
     * Verifies a 6-digit SMS OTP for an already-authenticated user regardless of global auth_primary_mode.
     *
     * @throws ValidationException
     */
    public function execute(
        User $user,
        string $rawPhone,
        string $code,
        string $purpose = 'phone_verification',
        ?string $ipAddress = null,
    ): User {
        try {
            $phone = EthiopianPhoneNormalizer::normalize($rawPhone);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([
                'phone' => [$e->getMessage()],
            ]);
        }

        $trimmedCode = trim($code);

        if ($trimmedCode === '') {
            throw ValidationException::withMessages([
                'code' => ['Please enter the 6-digit SMS verification code.'],
            ]);
        }

        $phoneTaken = User::query()
            ->where('phone', $phone)
            ->where('id', '!=', $user->id)
            ->exists();

        if ($phoneTaken) {
            throw ValidationException::withMessages([
                'phone' => ['This Ethiopian phone number is already linked to another account.'],
            ]);
        }

        /** @var object|null $otpRecord */
        $otpRecord = DB::table('otp_codes')
            ->where('phone', $phone)
            ->where('purpose', $purpose)
            ->whereNull('consumed_at')
            ->orderByDesc('id')
            ->first();

        if (! $otpRecord || now()->greaterThan($otpRecord->expires_at) || $otpRecord->attempts >= 5) {
            throw ValidationException::withMessages([
                'code' => ['The verification code has expired or exceeded maximum allowed attempts. Request a new code.'],
            ]);
        }

        $computedHash = hash_hmac('sha256', $trimmedCode, (string) config('app.key'));

        if (! hash_equals($otpRecord->code_hash, $computedHash)) {
            DB::table('otp_codes')->where('id', $otpRecord->id)->increment('attempts');

            throw ValidationException::withMessages([
                'code' => ['Invalid verification code. Please check the SMS digits and try again.'],
            ]);
        }

        return DB::transaction(function () use ($user, $otpRecord, $phone, $ipAddress): User {
            $lockedOtp = DB::table('otp_codes')
                ->where('id', $otpRecord->id)
                ->whereNull('consumed_at')
                ->lockForUpdate()
                ->first();

            if (! $lockedOtp) {
                throw ValidationException::withMessages([
                    'code' => ['This verification code has already been used. Request a new code.'],
                ]);
            }

            DB::table('otp_codes')->where('id', $lockedOtp->id)->update([
                'consumed_at' => now(),
                'updated_at' => now(),
            ]);

            $oldPhone = $user->phone;
            $oldVerifiedAt = $user->phone_verified_at?->toIso8601String();

            $user->forceFill([
                'phone' => $phone,
                'phone_verified_at' => now(),
            ])->save();

            $this->auditService->log(
                action: 'identity_phone_otp_verified',
                auditable: $user,
                oldValues: [
                    'phone' => $oldPhone,
                    'phone_verified_at' => $oldVerifiedAt,
                ],
                newValues: [
                    'phone' => $phone,
                    'phone_verified_at' => $user->phone_verified_at?->toIso8601String(),
                    'ip_address' => $ipAddress,
                ],
                reason: 'Authenticated user verified mobile telephone via inline SMS OTP on /identity/verify',
                userId: $user->id,
            );

            return $user->fresh();
        });
    }
}
