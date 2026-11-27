<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class ForgotPasswordController extends Controller
{
    public function showLinkRequestForm(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLinkEmail(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string', 'email'],
        ]);

        $throttleKey = 'forgot-password:'.$request->ip();
        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);

            throw ValidationException::withMessages([
                'email' => [trans('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)])],
            ]);
        }
        RateLimiter::hit($throttleKey, 300);

        // Send reset link via broker. Regardless of whether user exists or not, return generic message for enumeration prevention
        try {
            Password::broker()->sendResetLink($request->only('email'));
        } catch (\Throwable) {
            // Silently absorb mailer transport exceptions in local/testing environments without failing user experience
        }

        return back()->with('status', 'If an account exists with that email address, a password reset link has been sent.');
    }
}
