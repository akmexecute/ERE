<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Identity\Support\EthiopianPhoneNormalizer;
use App\Domains\Staff\Models\StaffInvitation;
use App\Domains\Staff\Models\StaffProfile;
use App\Domains\User\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

final class StaffInvitationController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function show(string $token, Request $request): View
    {
        $tokenHash = hash('sha256', $token);

        /** @var StaffInvitation|null $invitation */
        $invitation = StaffInvitation::query()
            ->with(['staffProfile.role', 'staffProfile.company', 'staffProfile.branch'])
            ->where('token_hash', $tokenHash)
            ->first();

        if (! $invitation) {
            abort(404, 'Invalid or unrecognized invitation link.');
        }

        $profile = $invitation->staffProfile;
        $workEmail = $invitation->work_email;
        $currentUser = $request->user();

        // Check if existing user exists with this work email
        $existingUser = User::where('email', $workEmail)->first();

        return view('staff.invitations.accept', compact(
            'token',
            'invitation',
            'profile',
            'workEmail',
            'currentUser',
            'existingUser'
        ));
    }

    public function accept(string $token, Request $request): RedirectResponse
    {
        $tokenHash = hash('sha256', $token);

        /** @var StaffInvitation|null $invitation */
        $invitation = StaffInvitation::query()
            ->with(['staffProfile.role', 'staffProfile.company'])
            ->where('token_hash', $tokenHash)
            ->first();

        if (! $invitation) {
            abort(404, 'Invalid or unrecognized invitation link.');
        }

        if ($invitation->isExpired()) {
            throw ValidationException::withMessages([
                'invitation' => ['This invitation has expired. Please contact an administrator to request a new invitation.'],
            ]);
        }

        if ($invitation->isRevoked()) {
            throw ValidationException::withMessages([
                'invitation' => ['This invitation has been revoked by an administrator.'],
            ]);
        }

        if ($invitation->isAccepted()) {
            throw ValidationException::withMessages([
                'invitation' => ['This invitation has already been accepted.'],
            ]);
        }

        $profile = $invitation->staffProfile;
        $workEmail = strtolower(trim($invitation->work_email));
        $currentUser = $request->user();
        $targetUser = null;

        // Mode A: Currently authenticated user
        if ($currentUser) {
            // If logged-in user matches work email, link directly
            // Or if admin invited an existing staff/agent to link their profile
            $targetUser = $currentUser;
        } else {
            // Mode B: Existing registered user with matching email
            $existingUser = User::where('email', $workEmail)->first();

            if ($existingUser) {
                // Must verify password of existing account to prove ownership
                $request->validate([
                    'password' => ['required', 'string'],
                ]);

                if (! Hash::check((string) $request->input('password'), (string) $existingUser->password)) {
                    throw ValidationException::withMessages([
                        'password' => ['The provided password does not match the existing account credentials for '.$workEmail],
                    ]);
                }

                $targetUser = $existingUser;
                Auth::login($targetUser);
            } else {
                // Mode C: Brand new user registration
                $request->validate([
                    'name' => ['required', 'string', 'max:140'],
                    'phone' => ['required', 'string', 'max:25', function (string $attribute, mixed $value, \Closure $fail): void {
                        if (! EthiopianPhoneNormalizer::isValid((string) $value)) {
                            $fail('Please enter a valid Ethiopian mobile number (e.g. 0912345678 or +251912345678).');
                        }
                    }, 'unique:users,phone'],
                    'password' => ['required', 'string', 'min:8', 'confirmed'],
                ]);

                $normalizedPhone = EthiopianPhoneNormalizer::tryNormalize(trim((string) $request->input('phone')));

                $targetUser = User::create([
                    'uuid' => (string) Str::uuid(),
                    'name' => trim((string) $request->input('name')),
                    'email' => $workEmail,
                    'phone' => $normalizedPhone,
                    'password' => (string) $request->input('password'), // hashed via cast
                    'email_verified_at' => now(), // verified via cryptographically signed invitation email
                    'phone_verified_at' => now(),
                    'status' => 'active',
                ]);

                Auth::login($targetUser);
            }
        }

        // Complete activation in atomic transaction
        DB::transaction(function () use ($invitation, $profile, $targetUser): void {
            // 1. Mark invitation accepted
            $invitation->update([
                'status' => StaffInvitation::STATUS_ACCEPTED,
                'accepted_at' => now(),
            ]);

            // 2. Link staff profile and mark active
            $profile->update([
                'user_id' => $targetUser->id,
                'status' => StaffProfile::STATUS_ACTIVE,
                'joined_at' => now(),
            ]);

            // 3. Assign canonical staff role
            if ($profile->role) {
                $targetUser->assignRoleBySlug($profile->role->slug);
            }

            // 4. Record security audit log
            $this->auditService->log(
                action: 'staff.invitation_accepted',
                auditable: $profile,
                oldValues: ['status' => StaffProfile::STATUS_INVITED],
                newValues: [
                    'status' => StaffProfile::STATUS_ACTIVE,
                    'user_id' => $targetUser->id,
                    'assigned_role' => $profile->role?->slug,
                    'accepted_at' => now()->toIso8601String(),
                ],
                reason: "Staff invitation successfully accepted by {$targetUser->name} ({$profile->work_email})",
                userId: $targetUser->id
            );
        });

        return redirect()->route('dashboard')
            ->with('status', "Welcome to the team, {$targetUser->name}! Your staff account for the {$profile->department} department has been activated.");
    }
}
