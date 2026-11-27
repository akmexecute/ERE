<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Staff\Models\StaffProfile;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class StaffPasswordChangeController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function showChangeForm(Request $request): View|RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        if (! $user->mustChangePassword() && ! $request->session()->get('staff_must_change_password', false)) {
            return redirect()->route('dashboard');
        }

        $staffProfile = $user->staffProfile;

        return view('staff.password-change', compact('user', 'staffProfile'));
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $request->validate([
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                'confirmed',
                'different:current_password',
                Password::min(8)
                    ->letters()
                    ->mixedCase()
                    ->numbers()
                    ->symbols(),
            ],
        ], [
            'password.different' => __('staff.password_must_differ_from_temporary'),
        ]);

        if (! Hash::check((string) $request->input('current_password'), (string) $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => [__('staff.current_password_incorrect')],
            ]);
        }

        if ($user->hasTemporaryPasswordExpired()) {
            throw ValidationException::withMessages([
                'current_password' => [__('staff.temporary_password_expired')],
            ]);
        }

        // Establish permanent password and clear temporary credentials flags
        $user->forceFill([
            'password' => (string) $request->input('password'),
            'must_change_password' => false,
            'temporary_password_expires_at' => null,
        ])->save();

        /** @var StaffProfile|null $staffProfile */
        $staffProfile = $user->staffProfile;
        if ($staffProfile) {
            $staffProfile->update([
                'status' => StaffProfile::STATUS_ACTIVE,
                'joined_at' => $staffProfile->joined_at ?? now(),
                'temporary_password_expires_at' => null,
            ]);
        }

        // Revoke any other concurrent sessions for security
        try {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
        } catch (\Throwable) {
            // In case database session driver is not active
        }

        // Clear restricted first-login session flag
        $request->session()->forget('staff_must_change_password');
        $request->session()->regenerate();

        $this->auditService->log(
            action: 'staff.permanent_password_established',
            auditable: $staffProfile ?? $user,
            oldValues: ['must_change_password' => true],
            newValues: [
                'must_change_password' => false,
                'staff_status' => $staffProfile?->status ?? 'active',
            ],
            reason: 'Staff member established permanent password on mandatory first-login prompt.',
            userId: $user->id
        );

        $destination = match (true) {
            $user->hasRole('super_admin') || $user->hasRole('platform_admin') => route('admin.staff.index'),
            $user->hasRole('agent') => url('/crm/dashboard'),
            $user->hasRole('host') => url('/host/dashboard'),
            default => route('dashboard'),
        };

        return redirect($destination)->with('status', __('staff.permanent_password_established'));
    }
}
