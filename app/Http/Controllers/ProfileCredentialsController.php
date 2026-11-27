<?php

declare(strict_types=1);

namespace App\Http\Controllers;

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
}
