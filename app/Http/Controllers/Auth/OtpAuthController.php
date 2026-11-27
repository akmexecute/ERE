<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Domains\Administration\Services\AuthenticationModeService;
use App\Domains\Identity\Actions\SendOtpAction;
use App\Domains\Identity\Actions\VerifyOtpAndAuthenticateAction;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class OtpAuthController extends Controller
{
    public function showLogin(): View
    {
        $authMode = AuthenticationModeService::getActiveMode();

        return view('auth.authenticate', compact('authMode'));
    }

    public function sendOtp(Request $request, SendOtpAction $sendOtp): JsonResponse
    {
        if (! AuthenticationModeService::isOtpMode()) {
            return response()->json([
                'success' => false,
                'message' => __('auth.otp_disabled_message'),
            ], 422);
        }

        $request->validate([
            'phone' => ['required', 'string', 'max:25'],
            'purpose' => ['nullable', 'string', 'max:32'],
        ]);

        $plainCode = $sendOtp->execute(
            rawPhone: (string) $request->input('phone'),
            purpose: (string) ($request->input('purpose') ?? 'login'),
            ipAddress: $request->ip()
        );

        return response()->json([
            'success' => true,
            'message' => 'Verification code sent successfully.',
            // Return demo code in local/debug environment for testing ease
            'debug_code' => config('app.debug') ? $plainCode : null,
        ]);
    }

    public function verifyOtp(Request $request, VerifyOtpAndAuthenticateAction $verifyOtp): JsonResponse|RedirectResponse
    {
        if (! AuthenticationModeService::isOtpMode()) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __('auth.otp_disabled_message'),
                ], 422);
            }

            throw ValidationException::withMessages([
                'phone' => [__('auth.otp_disabled_message')],
            ]);
        }

        $request->validate([
            'phone' => ['required', 'string', 'max:25'],
            'code' => ['required', 'string', 'size:6'],
            'role' => ['nullable', 'string', 'max:64'],
            'name' => ['nullable', 'string', 'max:140'],
        ]);

        $role = (string) ($request->input('role') ?? 'buyer');

        $user = $verifyOtp->execute(
            rawPhone: (string) $request->input('phone'),
            code: (string) $request->input('code'),
            purpose: (string) ($request->input('purpose') ?? 'login'),
            name: $request->input('name'),
            initialRole: $role,
            ipAddress: $request->ip(),
            userAgent: $request->userAgent()
        );

        Auth::login($user, remember: true);
        $request->session()->regenerate();

        // Resolve context-aware destination based on chosen persona and role
        $destination = match ($role) {
            'agent' => url('/crm/dashboard'),
            'property_owner' => url('/listings/create'),
            'host' => url('/host/dashboard'),
            default => $user->hasRole('super_admin') || $user->hasRole('platform_admin')
                ? url('/admin/dashboard')
                : url('/dashboard'),
        };

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'redirect' => $destination,
                'csrf_token' => $request->session()->token(),
                'user' => [
                    'id' => $user->id,
                    'name' => $user->name,
                    'phone' => $user->phone,
                    'verification_level' => $user->verification_level,
                ],
            ]);
        }

        return redirect()->intended($destination)->with('status', 'Successfully authenticated.');
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/')->with('status', 'Logged out successfully.');
    }
}
