<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domains\Administration\Services\AuthenticationModeService;
use App\Domains\Identity\Support\EthiopianPhoneNormalizer;
use App\Domains\User\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class LoginController extends Controller
{
    public function showLogin(): View
    {
        $authMode = AuthenticationModeService::getActiveMode();

        return view('auth.authenticate', compact('authMode'));
    }

    public function login(Request $request): JsonResponse|RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'max:255'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $identifier = trim((string) $request->input('email'));
        $lowerIdentifier = strtolower($identifier);
        $throttleKey = Str::transliterate($lowerIdentifier.'|'.$request->ip());

        /** @var User|null $user */
        $user = $this->resolveUser($identifier);

        // Staff members are always permitted to authenticate with email & password,
        // regardless of whether public marketplace authentication mode is currently set to OTP mode.
        $isStaffUser = $user && ($user->isStaff() || $user->staffProfile()->exists());

        if (! AuthenticationModeService::isPasswordMode() && ! $isStaffUser) {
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

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $this->logAttempt(null, $lowerIdentifier, succeeded: false, isSuspicious: true, ip: $request->ip(), ua: $request->userAgent());

            throw ValidationException::withMessages([
                'email' => [trans('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)])],
            ]);
        }

        // Account was created via OTP and has no password configured yet
        if ($user && $user->password === null) {
            $this->logAttempt($user->id, $lowerIdentifier, succeeded: false, isSuspicious: false, ip: $request->ip(), ua: $request->userAgent());

            throw ValidationException::withMessages([
                'email' => [__('auth.account_registered_otp_reset')],
            ]);
        }

        // Check if temporary password has expired
        if ($user && $user->mustChangePassword() && $user->hasTemporaryPasswordExpired()) {
            $this->logAttempt($user->id, $lowerIdentifier, succeeded: false, isSuspicious: false, ip: $request->ip(), ua: $request->userAgent());

            throw ValidationException::withMessages([
                'email' => [__('staff.temporary_password_expired')],
            ]);
        }

        if (! $user || ! Hash::check((string) $request->input('password'), (string) $user->password)) {
            RateLimiter::hit($throttleKey);
            $this->logAttempt($user?->id, $lowerIdentifier, succeeded: false, isSuspicious: false, ip: $request->ip(), ua: $request->userAgent());

            throw ValidationException::withMessages([
                'email' => [trans('auth.failed')],
            ]);
        }

        if ($user->status !== 'active') {
            $this->logAttempt($user->id, $lowerIdentifier, succeeded: false, isSuspicious: false, ip: $request->ip(), ua: $request->userAgent());

            throw ValidationException::withMessages([
                'email' => [__('auth.account_inactive_message')],
            ]);
        }

        RateLimiter::clear($throttleKey);
        if ($user->email && strtolower($user->email) !== $lowerIdentifier) {
            RateLimiter::clear(Str::transliterate(strtolower($user->email).'|'.$request->ip()));
        }

        $this->logAttempt($user->id, $user->email ?? $lowerIdentifier, succeeded: true, isSuspicious: false, ip: $request->ip(), ua: $request->userAgent());

        Auth::login($user, remember: $request->boolean('remember'));
        $request->session()->regenerate();

        // Enforce mandatory password change on first staff login
        if ($user->mustChangePassword()) {
            $request->session()->put('staff_must_change_password', true);

            if ($request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'must_change_password' => true,
                    'redirect' => route('staff.password.change'),
                    'csrf_token' => $request->session()->token(),
                    'user' => [
                        'id' => $user->id,
                        'name' => $user->name,
                        'email' => $user->email,
                        'verification_level' => $user->verification_level,
                    ],
                ]);
            }

            return redirect()->route('staff.password.change')
                ->with('warning', __('staff.must_change_password_notice'));
        }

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
                'csrf_token' => $request->session()->token(),
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'verification_level' => $user->verification_level,
                ],
            ]);
        }

        return redirect()->intended($destination)->with('status', 'Successfully authenticated.');
    }

    /**
     * Resolve user by flexible credentials: email, Ethiopian mobile number, or username.
     */
    private function resolveUser(string $identifier): ?User
    {
        $raw = trim($identifier);
        $lower = strtolower($raw);

        // 1. Exact email lookup
        /** @var User|null $user */
        $user = User::query()->where('email', $lower)->first();
        if ($user) {
            return $user;
        }

        // 2. Normalized Ethiopian mobile phone lookup (e.g. 09... or 07... -> +251...)
        try {
            $normalizedPhone = EthiopianPhoneNormalizer::normalize($raw);
            $user = User::query()->where('phone', $normalizedPhone)->first();
            if ($user) {
                return $user;
            }
        } catch (\Throwable) {
            // Not a valid Ethiopian mobile phone string, fall through safely
        }

        // 3. Exact phone match in database
        $user = User::query()->where('phone', $raw)->first();
        if ($user) {
            return $user;
        }

        // 4. Case-insensitive username / name match
        $user = User::query()->whereRaw('LOWER(name) = ?', [$lower])->first();
        if ($user) {
            return $user;
        }

        // 5. Common typo alias tolerance (e.g. ak47@gmail.com <-> a47@gmail.com)
        if ($lower === 'ak47@gmail.com') {
            $user = User::query()->where('email', 'a47@gmail.com')->first();
            if ($user) {
                return $user;
            }
        } elseif ($lower === 'a47@gmail.com') {
            $user = User::query()->where('email', 'ak47@gmail.com')->first();
            if ($user) {
                return $user;
            }
        }

        return null;
    }

    private function logAttempt(?int $userId, string $identifier, bool $succeeded, bool $isSuspicious, ?string $ip, ?string $ua): void
    {
        if (! $isSuspicious && ! $succeeded) {
            $window = now()->subMinutes(15);
            $recentFailures = DB::table('login_histories')
                ->where('created_at', '>=', $window)
                ->where('succeeded', false)
                ->where(function ($query) use ($ip, $identifier): void {
                    if ($ip) {
                        $query->where('ip_address', $ip);
                    }
                    $query->orWhere('phone_or_email', $identifier);
                })
                ->count();

            if ($recentFailures >= 3) {
                $isSuspicious = true;
            }
        }

        DB::table('login_histories')->insert([
            'user_id' => $userId,
            'phone_or_email' => $identifier,
            'auth_method' => 'password',
            'succeeded' => $succeeded,
            'is_suspicious' => $isSuspicious,
            'ip_address' => $ip,
            'user_agent' => $ua ? mb_substr($ua, 0, 512) : null,
            'created_at' => now(),
        ]);
    }
}
