<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domains\Administration\Services\AuthenticationModeService;
use App\Domains\Identity\Actions\SendOtpAction;
use App\Domains\Identity\Support\EthiopianPhoneNormalizer;
use App\Domains\User\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class RegistrationController extends Controller
{
    public const array ALLOWED_SELF_SERVICE_ROLES = [
        'buyer',
        'tenant',
        'property_owner',
        'host',
        'agent',
    ];

    public function showRegistrationForm(): View|RedirectResponse
    {
        if (! AuthenticationModeService::isPasswordMode()) {
            return redirect()->route('login')->with('info', __('auth.password_disabled_message'));
        }

        return view('auth.register');
    }

    public function register(Request $request, SendOtpAction $sendOtp): JsonResponse|RedirectResponse
    {
        if (! AuthenticationModeService::isPasswordMode()) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('auth.password_disabled_message'),
                ], 422);
            }

            throw ValidationException::withMessages([
                'email' => [__('auth.password_disabled_message')],
            ]);
        }

        $request->validate([
            'name' => ['required', 'string', 'max:140'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:25', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! EthiopianPhoneNormalizer::isValid((string) $value)) {
                    $fail('Please enter a valid Ethiopian mobile number starting with 09, 07, +2519, or +2517.');
                }
            }],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'role' => ['nullable', 'string', 'max:64'],
        ]);

        $normalizedPhone = EthiopianPhoneNormalizer::normalize((string) $request->input('phone'));
        $existingUser = User::query()->where('phone', $normalizedPhone)->first();

        $rawRole = (string) ($request->input('role') ?? 'buyer');
        $safeRole = in_array($rawRole, self::ALLOWED_SELF_SERVICE_ROLES, true)
            ? $rawRole
            : 'buyer';

        // Area One: Securely Claiming an Existing OTP Account
        if ($existingUser) {
            // Case 1: Account already has a password -> Reject claim, direct to login
            if ($existingUser->password !== null) {
                throw ValidationException::withMessages([
                    'phone' => ['An account with this mobile phone number is already registered. Please sign in with your password.'],
                ]);
            }

            // Case 2: Account was created via OTP and has no password yet
            // Security requirement: Phone alone MUST NEVER authorize account claiming.
            // Require OTP challenge verification sent to the existing account's registered phone!
            $email = strtolower(trim((string) $request->input('email')));
            $emailTaken = User::query()
                ->where('email', $email)
                ->where('id', '!=', $existingUser->id)
                ->exists();

            if ($emailTaken) {
                throw ValidationException::withMessages([
                    'email' => ['This email address is already associated with another account.'],
                ]);
            }

            // Dispatch secure Keyed-HMAC OTP code for account claiming
            $plainCode = $sendOtp->execute(
                rawPhone: $normalizedPhone,
                purpose: 'claim_account',
                ipAddress: $request->ip()
            );

            // Store claim intention securely in session (never in plaintext DB field)
            $request->session()->put('pending_claim', [
                'user_id' => $existingUser->id,
                'phone' => $normalizedPhone,
                'email' => $email,
                'password' => (string) $request->input('password'), // cast will hash upon model update
                'name' => (string) ($request->input('name') ?: $existingUser->name),
                'role' => $safeRole,
            ]);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'requires_otp' => true,
                    'phone' => $normalizedPhone,
                    'purpose' => 'claim_account',
                    'message' => 'This phone number belongs to an SMS-verified account. A 6-digit verification code has been sent to confirm ownership and establish your password.',
                    'debug_code' => config('app.debug') ? $plainCode : null,
                ]);
            }

            return redirect()->route('register.claim.show')
                ->with('status', 'A 6-digit verification code was sent to your phone to confirm ownership and establish your password.');
        }

        // Standard New Registration
        /** @var User $user */
        $user = DB::transaction(function () use ($request, $normalizedPhone, $safeRole): User {
            $createdUser = User::query()->create([
                'uuid' => (string) Str::uuid(),
                'name' => (string) $request->input('name'),
                'email' => strtolower(trim((string) $request->input('email'))),
                'phone' => $normalizedPhone,
                'password' => (string) $request->input('password'), // hashed via model cast
                'verification_level' => 1,
                'status' => 'active',
                'email_verified_at' => null, // Area Two: Never auto-verify!
                'phone_verified_at' => null,
            ]);

            $createdUser->assignRole($safeRole);

            return $createdUser;
        });

        // Area Two: Dispatch signed email verification notification
        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable) {
            // Absorb mail transport errors in local/testing
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        $destination = match ($safeRole) {
            'agent' => url('/crm/dashboard'),
            'property_owner' => url('/listings/create'),
            'host' => url('/host/dashboard'),
            default => url('/dashboard'),
        };

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => $destination,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                ],
            ]);
        }

        return redirect()->intended($destination)->with('status', 'Account registered successfully! Please check your email to verify your email address.');
    }

    /**
     * Show the OTP verification form for claiming an existing OTP-only account.
     */
    public function showClaimVerifyForm(Request $request): View|RedirectResponse
    {
        if (! $request->session()->has('pending_claim')) {
            return redirect()->route('register')->with('info', 'No pending account claim found. Please register.');
        }

        $pending = $request->session()->get('pending_claim');

        return view('auth.claim-verify', [
            'phone' => $pending['phone'],
            'email' => $pending['email'],
        ]);
    }

    /**
     * Verify the OTP challenge and finalize account claiming.
     */
    public function verifyClaim(Request $request): JsonResponse|RedirectResponse
    {
        $pending = $request->session()->get('pending_claim');

        if (! $pending) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No pending account claim request found. Please restart registration.',
                ], 422);
            }

            throw ValidationException::withMessages([
                'code' => ['No pending account claim request found. Please restart registration.'],
            ]);
        }

        $request->validate([
            'code' => ['required', 'string', 'size:6'],
        ]);

        $phone = (string) $pending['phone'];
        $trimmedCode = trim((string) $request->input('code'));

        /** @var object|null $otpRecord */
        $otpRecord = DB::table('otp_codes')
            ->where('phone', $phone)
            ->where('purpose', 'claim_account')
            ->whereNull('consumed_at')
            ->orderByDesc('id')
            ->first();

        if (! $otpRecord || now()->greaterThan($otpRecord->expires_at) || $otpRecord->attempts >= 5) {
            throw ValidationException::withMessages([
                'code' => ['The verification code has expired or exceeded maximum allowed attempts.'],
            ]);
        }

        // Constant-time Keyed-HMAC verification
        $computedHash = hash_hmac('sha256', $trimmedCode, (string) config('app.key'));
        if (! hash_equals($otpRecord->code_hash, $computedHash)) {
            DB::table('otp_codes')->where('id', $otpRecord->id)->increment('attempts');

            throw ValidationException::withMessages([
                'code' => ['Invalid verification code. Please check and try again.'],
            ]);
        }

        /** @var User $user */
        $user = DB::transaction(function () use ($otpRecord, $pending): User {
            // 1. Atomically consume OTP challenge
            $lockedOtp = DB::table('otp_codes')
                ->where('id', $otpRecord->id)
                ->whereNull('consumed_at')
                ->lockForUpdate()
                ->first();

            if (! $lockedOtp) {
                throw ValidationException::withMessages([
                    'code' => ['The verification code has already been consumed.'],
                ]);
            }

            DB::table('otp_codes')->where('id', $lockedOtp->id)->update([
                'consumed_at' => now(),
                'updated_at' => now(),
            ]);

            // 2. Lock and retrieve the existing user
            /** @var User|null $existingUser */
            $existingUser = User::query()
                ->where('id', $pending['user_id'])
                ->lockForUpdate()
                ->first();

            if (! $existingUser) {
                throw ValidationException::withMessages([
                    'code' => ['The account to be claimed no longer exists.'],
                ]);
            }

            if ($existingUser->password !== null) {
                throw ValidationException::withMessages([
                    'code' => ['This account has already established password credentials.'],
                ]);
            }

            // 3. Securely update credentials on original user record (preserving ID and all relations)
            $existingUser->update([
                'name' => $pending['name'],
                'email' => $pending['email'],
                'password' => $pending['password'], // model cast hashes with bcrypt
                'status' => 'active',
                'email_verified_at' => null, // Area Two: Never auto-verify!
                'phone_verified_at' => now(), // Re-confirmed phone possession via OTP
            ]);

            if (! $existingUser->roles()->exists()) {
                $existingUser->assignRole($pending['role']);
            }

            return $existingUser;
        });

        // Clear session pending claim
        $request->session()->forget('pending_claim');

        // Area Two: Dispatch signed email verification notification
        try {
            $user->sendEmailVerificationNotification();
        } catch (\Throwable) {
            // Absorb mail transport errors in local/testing
        }

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        $destination = match (true) {
            $user->hasRole('super_admin') || $user->hasRole('platform_admin') => url('/admin/dashboard'),
            $user->hasRole('agent') => url('/crm/dashboard'),
            $user->hasRole('host') => url('/host/dashboard'),
            $user->hasRole('property_owner') => url('/listings/create'),
            default => url('/dashboard'),
        };

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => $destination,
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                ],
            ]);
        }

        return redirect()->intended($destination)->with('status', 'Account successfully claimed! Your password is now established.');
    }

    /**
     * Resend the account claiming OTP code.
     */
    public function resendClaimOtp(Request $request, SendOtpAction $sendOtp): JsonResponse|RedirectResponse
    {
        $pending = $request->session()->get('pending_claim');

        if (! $pending) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'No pending claim request found.',
                ], 422);
            }

            return redirect()->route('register')->with('error', 'No pending claim request found.');
        }

        $plainCode = $sendOtp->execute(
            rawPhone: (string) $pending['phone'],
            purpose: 'claim_account',
            ipAddress: $request->ip()
        );

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'A new verification code has been sent.',
                'debug_code' => config('app.debug') ? $plainCode : null,
            ]);
        }

        return back()->with('status', 'A new verification code has been sent to your phone.');
    }
}
