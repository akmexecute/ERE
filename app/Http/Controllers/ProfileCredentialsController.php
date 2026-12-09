<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Localization\Services\TranslationManager;
use App\Domains\User\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class ProfileCredentialsController extends Controller
{
    public function update(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $request->validate([
            'email' => [
                'nullable',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'password' => [
                $user->password === null ? 'required' : 'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
            'current_password' => [
                'nullable',
                'string',
            ],
        ]);

        // If user already has a password and is updating it, verify current password
        if ($user->password !== null && $request->filled('password')) {
            if (! $request->filled('current_password') || ! Hash::check((string) $request->input('current_password'), (string) $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => ['The provided current password does not match our records.'],
                ]);
            }
        }

        if ($request->filled('email')) {
            $newEmail = strtolower(trim((string) $request->input('email')));
            if ($user->email !== $newEmail) {
                $user->email = $newEmail;
                $user->email_verified_at = null; // Reset verification on add/change
                try {
                    $user->sendEmailVerificationNotification();
                } catch (\Throwable) {
                    // Absorb mail transport errors in local/testing
                }
            }
        }

        if ($request->filled('password')) {
            $user->password = (string) $request->input('password'); // hashed via model cast
        }

        $user->save();

        return redirect('/dashboard?tab=profile')->with('status', 'Account credentials updated successfully! You can now authenticate using your email, phone, or password.');
    }

    /**
     * Save the user's personalized 2–4 quick languages for the top navigation bar.
     */
    public function updateLanguages(Request $request, TranslationManager $translationManager): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $enabledCodes = $translationManager->getSupportedLocaleCodes(enabledOnly: true);

        $validated = $request->validate([
            'bar_locales' => ['required', 'array', 'min:2', 'max:4'],
            'bar_locales.*' => ['required', 'string', Rule::in($enabledCodes)],
            'preferred_locale' => ['nullable', 'string', Rule::in($enabledCodes)],
        ]);

        $orderedLocales = [];
        foreach ($validated['bar_locales'] as $rawCode) {
            $code = strtolower(trim((string) $rawCode));
            if ($code !== '' && in_array($code, $enabledCodes, true) && ! in_array($code, $orderedLocales, true)) {
                $orderedLocales[] = $code;
            }
        }

        if (count($orderedLocales) < 2 || count($orderedLocales) > 4) {
            throw ValidationException::withMessages([
                'bar_locales' => ['Select between 2 and 4 unique languages for your top navigation bar.'],
            ]);
        }

        $activeLocale = strtolower(trim((string) ($validated['preferred_locale'] ?? $user->preferred_locale ?? 'en')));
        if (! in_array($activeLocale, $orderedLocales, true)) {
            $activeLocale = $orderedLocales[0];
        }

        $user->preferred_bar_locales = $orderedLocales;
        $user->preferred_locale = $activeLocale;
        $user->save();

        $request->session()->put('locale', $activeLocale);

        return redirect('/dashboard?tab=profile')
            ->with('status', 'Top navigation bar languages updated ('.count($orderedLocales).' active).');
    }
}
