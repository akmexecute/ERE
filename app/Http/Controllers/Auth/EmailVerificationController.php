<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Events\Verified;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class EmailVerificationController extends Controller
{
    /**
     * Display the email verification notice.
     */
    public function notice(Request $request): View|RedirectResponse
    {
        if ($request->user()?->hasVerifiedEmail()) {
            return redirect()->intended('/dashboard');
        }

        return view('auth.verify-email');
    }

    /**
     * Mark the authenticated user's email address as verified using signed signature.
     */
    public function verify(Request $request, string $id, string $hash): RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login')->with('info', 'Please sign in to verify your email address.');
        }

        // 1. Enforce that the signed URL belongs to the authenticated user
        if (! hash_equals((string) $user->getKey(), (string) $id)) {
            throw new AuthorizationException('Forbidden: Verification link does not belong to the authenticated user.');
        }

        // 2. Enforce that the hash matches the user's current email (invalidates old links if email changed)
        if (! hash_equals(sha1($user->getEmailForVerification()), (string) $hash)) {
            throw new AuthorizationException('Forbidden: Verification link is invalid or the email address has changed.');
        }

        // 3. Check if already verified
        if ($user->hasVerifiedEmail()) {
            return redirect('/dashboard?tab=profile')->with('status', 'Your email address is already verified.');
        }

        // 4. Mark as verified and fire Verified event
        if ($user->markEmailAsVerified()) {
            event(new Verified($user));
        }

        return redirect('/dashboard?tab=profile')->with('status', 'Your email address has been successfully verified!');
    }

    /**
     * Send a new email verification notification.
     */
    public function resend(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user?->hasVerifiedEmail()) {
            return redirect()->intended('/dashboard');
        }

        try {
            $user?->sendEmailVerificationNotification();
        } catch (\Throwable) {
            // Absorb mail transport errors in local/testing environments
        }

        return back()->with('status', 'A new verification link has been sent to your email address.');
    }
}
