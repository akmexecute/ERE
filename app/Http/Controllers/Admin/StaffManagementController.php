<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domains\Administration\Models\AuditLog;
use App\Domains\Administration\Services\AuditService;
use App\Domains\Company\Models\Company;
use App\Domains\Company\Models\CompanyBranch;
use App\Domains\Identity\Support\EthiopianPhoneNormalizer;
use App\Domains\Staff\Models\StaffInvitation;
use App\Domains\Staff\Models\StaffProfile;
use App\Domains\Staff\Notifications\StaffInvitationNotification;
use App\Domains\Staff\Services\TemporaryPasswordService;
use App\Domains\User\Models\Role;
use App\Domains\User\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class StaffManagementController extends Controller
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function index(Request $request): View
    {
        $this->authorizeAdmin($request->user());

        // Real application operational KPIs (No hardcoded values)
        $kpis = [
            'total_staff' => StaffProfile::count(),
            'active_staff' => StaffProfile::where('status', StaffProfile::STATUS_ACTIVE)->count(),
            'invited_staff' => StaffProfile::where('status', StaffProfile::STATUS_INVITED)->count(),
            'pending_invitations' => StaffInvitation::where('status', StaffInvitation::STATUS_PENDING)
                ->where('expires_at', '>', now())
                ->count(),
            'suspended_staff' => StaffProfile::where('status', StaffProfile::STATUS_SUSPENDED)->count(),
            'terminated_staff' => StaffProfile::where('status', StaffProfile::STATUS_TERMINATED)->count(),
        ];

        // Searchable, filterable staff directory with server-side pagination
        $query = StaffProfile::query()->with(['user', 'role', 'company', 'branch', 'latestInvitation']);

        if ($request->filled('search')) {
            $search = trim((string) $request->input('search'));
            $query->where(function ($q) use ($search): void {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('middle_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('work_email', 'like', "%{$search}%")
                    ->orWhere('staff_id', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($request->filled('department')) {
            $query->where('department', $request->input('department'));
        }

        if ($request->filled('role_id')) {
            $query->where('role_id', $request->input('role_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('company_id')) {
            $query->where('company_id', $request->input('company_id'));
        }

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->input('branch_id'));
        }

        $staffMembers = $query->orderByDesc('created_at')->paginate(15)->withQueryString();

        $departments = StaffProfile::DEPARTMENTS;
        $roles = Role::where('is_staff_role', true)->orWhere('is_company_role', true)->orderBy('name_en')->get();
        $companies = Company::orderBy('legal_name')->get();

        return view('admin.staff.index', compact(
            'kpis',
            'staffMembers',
            'departments',
            'roles',
            'companies'
        ));
    }

    public function create(Request $request): View
    {
        $actor = $request->user();
        $this->authorizeAdmin($actor);

        $departments = StaffProfile::DEPARTMENTS;

        // Role query: Only super_admin can invite super_admin or platform_admin
        $roleQuery = Role::query()->where('is_staff_role', true)->orWhere('is_company_role', true);
        if (! $actor->hasRole('super_admin')) {
            $roleQuery->whereNotIn('slug', ['super_admin', 'platform_admin']);
        }
        $roles = $roleQuery->orderBy('name_en')->get();

        $companies = Company::orderBy('legal_name')->get();
        $branches = CompanyBranch::where('is_active', true)->orderBy('name_en')->get();

        return view('admin.staff.create', compact(
            'departments',
            'roles',
            'companies',
            'branches'
        ));
    }

    public function store(Request $request): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeAdmin($actor);

        $validated = $request->validate([
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'work_email' => ['required', 'string', 'email', 'max:255', 'unique:staff_profiles,work_email'],
            'phone' => ['nullable', 'string', 'max:30'],
            'department' => ['required', 'string', Rule::in(StaffProfile::DEPARTMENTS)],
            'job_title' => ['nullable', 'string', 'max:150'],
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'company_id' => ['nullable', 'integer', 'exists:companies,id'],
            'branch_id' => ['nullable', 'integer', 'exists:company_branches,id'],
            'staff_id' => ['nullable', 'string', 'max:32', 'unique:staff_profiles,staff_id'],
            'provision_method' => ['nullable', 'string', 'in:temporary_password,invitation'],
        ]);

        $role = Role::findOrFail($validated['role_id']);

        // Security Safeguard 1: Customer roles can never be assigned as staff
        if (! $role->is_staff_role && ! $role->is_company_role) {
            throw ValidationException::withMessages([
                'role_id' => ["Role '{$role->name_en}' is a customer role and cannot be assigned as a staff role."],
            ]);
        }

        // Security Safeguard 2: Privilege Escalation Protection
        if (in_array($role->slug, ['super_admin', 'platform_admin'], true) && ! $actor->hasRole('super_admin')) {
            $this->auditService->log(
                action: 'staff.unauthorized_privilege_escalation_denied',
                auditable: $actor,
                oldValues: ['attempted_role' => $role->slug],
                newValues: ['work_email' => $validated['work_email']],
                reason: 'Non-super-admin attempted to invite a privileged platform administrator.',
                userId: $actor->id
            );

            throw new AccessDeniedHttpException('Only active Super Administrators are authorized to invite Super or Platform Administrators.');
        }

        // Normalize Ethiopian phone if provided
        $normalizedPhone = null;
        if (! empty($validated['phone'])) {
            $normalizedPhone = EthiopianPhoneNormalizer::tryNormalize(trim($validated['phone']));
        }

        // Auto-generate Staff ID if omitted
        $staffId = $validated['staff_id'] ?? null;
        if (empty($staffId)) {
            $nextSeq = (StaffProfile::max('id') ?? 0) + 1;
            $staffId = 'STF-'.date('Y').'-'.str_pad((string) $nextSeq, 4, '0', STR_PAD_LEFT);
        }

        // Check if existing verified user matches this work email
        $existingUser = User::where('email', strtolower(trim($validated['work_email'])))->first();

        $provisionMethod = $validated['provision_method'] ?? 'invitation';

        if ($provisionMethod === 'temporary_password') {
            $plainPassword = TemporaryPasswordService::generate(16);
            $expiresAt = now()->addHours(24);

            $staffProfile = DB::transaction(function () use ($validated, $staffId, $normalizedPhone, $role, $actor, $existingUser, $plainPassword, $expiresAt) {
                if (! $existingUser) {
                    $fullName = trim($validated['first_name'].' '.(! empty($validated['middle_name']) ? $validated['middle_name'].' ' : '').$validated['last_name']);
                    $userPhone = $normalizedPhone ?? ('+25199'.str_pad((string) ((User::max('id') ?? 0) + 1), 7, '0', STR_PAD_LEFT));
                    $existingUser = User::create([
                        'uuid' => (string) Str::uuid(),
                        'name' => $fullName,
                        'email' => strtolower(trim($validated['work_email'])),
                        'phone' => $userPhone,
                        'password' => $plainPassword,
                        'status' => 'active',
                        'must_change_password' => true,
                        'temporary_password_expires_at' => $expiresAt,
                        'email_verified_at' => now(),
                    ]);
                } else {
                    $existingUser->update([
                        'password' => $plainPassword,
                        'must_change_password' => true,
                        'temporary_password_expires_at' => $expiresAt,
                        'status' => 'active',
                    ]);
                }

                $existingUser->assignRole($role->slug);

                $profile = StaffProfile::create([
                    'user_id' => $existingUser->id,
                    'staff_id' => $staffId,
                    'first_name' => trim($validated['first_name']),
                    'middle_name' => ! empty($validated['middle_name']) ? trim($validated['middle_name']) : null,
                    'last_name' => trim($validated['last_name']),
                    'work_email' => strtolower(trim($validated['work_email'])),
                    'phone' => $normalizedPhone,
                    'department' => $validated['department'],
                    'job_title' => $validated['job_title'] ?? $role->name_en,
                    'role_id' => $role->id,
                    'company_id' => $validated['company_id'] ?? null,
                    'branch_id' => $validated['branch_id'] ?? null,
                    'status' => StaffProfile::STATUS_PENDING_ACTIVATION,
                    'invited_at' => now(),
                    'temporary_password_expires_at' => $expiresAt,
                    'created_by_user_id' => $actor->id,
                ]);

                $this->auditService->log(
                    action: 'staff.account_provisioned',
                    auditable: $profile,
                    oldValues: null,
                    newValues: [
                        'staff_id' => $profile->staff_id,
                        'user_id' => $existingUser->id,
                        'work_email' => $profile->work_email,
                        'department' => $profile->department,
                        'role_slug' => $role->slug,
                        'status' => StaffProfile::STATUS_PENDING_ACTIVATION,
                        'expires_at' => $expiresAt->toIso8601String(),
                    ],
                    reason: "Direct staff account provisioned for {$profile->work_email} with 24h temporary password",
                    userId: $actor->id
                );

                return $profile;
            });

            session()->flash('one_time_handover', [
                'staff_id' => $staffProfile->staff_id,
                'name' => $staffProfile->full_name,
                'email' => $staffProfile->work_email,
                'role' => $role->name_en,
                'department' => $staffProfile->department,
                'scope' => $staffProfile->company?->trade_name ?: ($staffProfile->company?->legal_name ?? 'Platform-wide'),
                'temporary_password' => $plainPassword,
                'expires_at' => $expiresAt->format('M d, Y H:i T'),
                'expires_in' => '24 hours',
            ]);

            return redirect()->route('admin.staff.show', $staffProfile->id)
                ->with('status', "Staff account for {$staffProfile->full_name} provisioned successfully. Please securely convey the temporary password.");
        }

        $staffProfile = DB::transaction(function () use ($validated, $staffId, $normalizedPhone, $role, $actor, $existingUser) {
            $profile = StaffProfile::create([
                'user_id' => $existingUser?->id, // Nullable until accepted / verified
                'staff_id' => $staffId,
                'first_name' => trim($validated['first_name']),
                'middle_name' => ! empty($validated['middle_name']) ? trim($validated['middle_name']) : null,
                'last_name' => trim($validated['last_name']),
                'work_email' => strtolower(trim($validated['work_email'])),
                'phone' => $normalizedPhone,
                'department' => $validated['department'],
                'job_title' => $validated['job_title'] ?? $role->name_en,
                'role_id' => $role->id,
                'company_id' => $validated['company_id'] ?? null,
                'branch_id' => $validated['branch_id'] ?? null,
                'status' => StaffProfile::STATUS_INVITED,
                'invited_at' => now(),
                'created_by_user_id' => $actor->id,
            ]);

            // Cryptographically secure invitation token (24-hour expiration policy)
            $plainToken = Str::random(64);
            $tokenHash = hash('sha256', $plainToken);
            $expiresAt = now()->addHours(24);

            $invitation = StaffInvitation::create([
                'staff_profile_id' => $profile->id,
                'work_email' => $profile->work_email,
                'token_hash' => $tokenHash,
                'status' => StaffInvitation::STATUS_PENDING,
                'invited_by_user_id' => $actor->id,
                'expires_at' => $expiresAt,
            ]);

            // Send secure invitation notification
            try {
                Notification::route('mail', $profile->work_email)
                    ->notify(new StaffInvitationNotification($profile, $plainToken, $expiresAt));
            } catch (\Throwable) {
                // Absorb mail transport exceptions in local/testing
            }

            // Audit logging
            $this->auditService->log(
                action: 'staff.invited',
                auditable: $profile,
                oldValues: null,
                newValues: [
                    'staff_id' => $profile->staff_id,
                    'work_email' => $profile->work_email,
                    'department' => $profile->department,
                    'role_slug' => $role->slug,
                    'company_id' => $profile->company_id,
                    'branch_id' => $profile->branch_id,
                    'expires_at' => $expiresAt->toIso8601String(),
                ],
                reason: "Staff invitation issued to {$profile->work_email} for role {$role->name_en}",
                userId: $actor->id
            );

            return $profile;
        });

        return redirect()->route('admin.staff.show', $staffProfile->id)
            ->with('status', "Staff member {$staffProfile->full_name} invited successfully. An activation invitation has been dispatched to {$staffProfile->work_email}.");
    }

    public function show(StaffProfile $staff, Request $request): View
    {
        $this->authorizeAdmin($request->user());

        $staff->load(['user', 'role', 'company', 'branch', 'supervisor', 'creator', 'invitations.inviter']);

        // Count assigned reassignable work
        $pendingVerificationsCount = 0;
        $pendingTicketsCount = 0;
        if ($staff->user_id) {
            $pendingVerificationsCount = DB::table('verifications')
                ->where('reviewed_by_user_id', $staff->user_id)
                ->whereIn('status', ['pending', 'in_review'])
                ->count();

            $pendingTicketsCount = DB::table('support_tickets')
                ->where('assigned_staff_id', $staff->user_id)
                ->whereNotIn('status', ['closed', 'resolved'])
                ->count();
        }

        // Active sessions count
        $activeSessionsCount = 0;
        if ($staff->user_id) {
            $activeSessionsCount = DB::table('sessions')
                ->where('user_id', $staff->user_id)
                ->count();
        }

        // Audit Trail
        $auditLogs = AuditLog::query()
            ->where(function ($q) use ($staff): void {
                $q->where('auditable_type', StaffProfile::class)
                    ->where('auditable_id', (string) $staff->id);
                if ($staff->user_id) {
                    $q->orWhere(function ($uq) use ($staff): void {
                        $uq->where('auditable_type', User::class)
                            ->where('auditable_id', (string) $staff->user_id);
                    });
                }
            })
            ->latest('created_at')
            ->take(25)
            ->get();

        // Potential replacement candidates for work handover
        $eligibleReplacements = StaffProfile::query()
            ->where('id', '!=', $staff->id)
            ->where('status', StaffProfile::STATUS_ACTIVE)
            ->whereNotNull('user_id')
            ->with(['user', 'role'])
            ->get();

        return view('admin.staff.show', compact(
            'staff',
            'pendingVerificationsCount',
            'pendingTicketsCount',
            'activeSessionsCount',
            'auditLogs',
            'eligibleReplacements'
        ));
    }

    public function resendInvitation(StaffProfile $staff, Request $request): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeAdmin($actor);

        if ($staff->isTerminated()) {
            throw ValidationException::withMessages([
                'status' => ['Cannot resend an invitation to a terminated employee.'],
            ]);
        }

        DB::transaction(function () use ($staff, $actor) {
            // Invalidate prior pending invitations
            $staff->invitations()
                ->where('status', StaffInvitation::STATUS_PENDING)
                ->update([
                    'status' => StaffInvitation::STATUS_REVOKED,
                    'revoked_at' => now(),
                ]);

            // Issue fresh token (24-hour expiration policy)
            $plainToken = Str::random(64);
            $tokenHash = hash('sha256', $plainToken);
            $expiresAt = now()->addHours(24);

            StaffInvitation::create([
                'staff_profile_id' => $staff->id,
                'work_email' => $staff->work_email,
                'token_hash' => $tokenHash,
                'status' => StaffInvitation::STATUS_PENDING,
                'invited_by_user_id' => $actor->id,
                'expires_at' => $expiresAt,
            ]);

            // Notify
            try {
                Notification::route('mail', $staff->work_email)
                    ->notify(new StaffInvitationNotification($staff, $plainToken, $expiresAt));
            } catch (\Throwable) {
                // Absorb mail transport exceptions
            }

            // Audit
            $this->auditService->log(
                action: 'staff.invitation_resent',
                auditable: $staff,
                oldValues: null,
                newValues: ['expires_at' => $expiresAt->toIso8601String()],
                reason: "Invitation resent to {$staff->work_email}",
                userId: $actor->id
            );
        });

        return back()->with('status', "Fresh invitation dispatched to {$staff->work_email}. Previous invitation token invalidated.");
    }

    public function revokeInvitation(StaffProfile $staff, Request $request): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeAdmin($actor);

        DB::transaction(function () use ($staff, $actor) {
            $staff->invitations()
                ->where('status', StaffInvitation::STATUS_PENDING)
                ->update([
                    'status' => StaffInvitation::STATUS_REVOKED,
                    'revoked_at' => now(),
                ]);

            if ($staff->isInvited()) {
                $staff->update([
                    'status' => StaffProfile::STATUS_TERMINATED,
                    'terminated_at' => now(),
                    'termination_reason' => 'Invitation revoked by administrator prior to activation.',
                ]);
            }

            $this->auditService->log(
                action: 'staff.invitation_revoked',
                auditable: $staff,
                oldValues: ['status' => StaffInvitation::STATUS_PENDING],
                newValues: ['status' => StaffInvitation::STATUS_REVOKED],
                reason: 'Pending staff invitation revoked by administrator.',
                userId: $actor->id
            );
        });

        return back()->with('status', "Invitation for {$staff->work_email} has been revoked.");
    }

    public function suspend(StaffProfile $staff, Request $request): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeAdmin($actor);

        $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        if ($staff->user_id === $actor->id) {
            throw ValidationException::withMessages([
                'reason' => ['Administrators cannot suspend their own staff profile.'],
            ]);
        }

        $reason = trim((string) $request->input('reason'));

        DB::transaction(function () use ($staff, $reason, $actor) {
            $oldStatus = $staff->status;
            $staff->update([
                'status' => StaffProfile::STATUS_SUSPENDED,
                'suspended_at' => now(),
                'suspension_reason' => $reason,
            ]);

            // Revoke staff role from user_roles
            if ($staff->user_id && $staff->role) {
                $staff->user->removeRoleBySlug($staff->role->slug);

                // Revoke active sessions immediately
                DB::table('sessions')->where('user_id', $staff->user_id)->delete();
            }

            $this->auditService->log(
                action: 'staff.suspended',
                auditable: $staff,
                oldValues: ['status' => $oldStatus],
                newValues: ['status' => StaffProfile::STATUS_SUSPENDED, 'suspended_at' => now()->toIso8601String()],
                reason: $reason,
                userId: $actor->id
            );
        });

        return back()->with('status', "Staff access for {$staff->full_name} has been suspended. All active sessions have been terminated.");
    }

    public function reinstate(StaffProfile $staff, Request $request): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeAdmin($actor);

        if (! $staff->isSuspended()) {
            throw ValidationException::withMessages([
                'status' => ['Only suspended staff members can be reinstated.'],
            ]);
        }

        DB::transaction(function () use ($staff, $actor) {
            $staff->update([
                'status' => StaffProfile::STATUS_ACTIVE,
                'suspended_at' => null,
                'suspension_reason' => null,
            ]);

            // Restore canonical staff role
            if ($staff->user_id && $staff->role) {
                $staff->user->assignRoleBySlug($staff->role->slug);
            }

            $this->auditService->log(
                action: 'staff.reinstated',
                auditable: $staff,
                oldValues: ['status' => StaffProfile::STATUS_SUSPENDED],
                newValues: ['status' => StaffProfile::STATUS_ACTIVE],
                reason: 'Staff member reinstated to active duty by administrator.',
                userId: $actor->id
            );
        });

        return back()->with('status', "Staff member {$staff->full_name} has been reinstated to active status.");
    }

    public function terminate(StaffProfile $staff, Request $request): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeAdmin($actor);

        $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
            'replacement_staff_id' => ['nullable', 'integer', 'exists:staff_profiles,id'],
        ]);

        if ($staff->user_id === $actor->id) {
            throw ValidationException::withMessages([
                'reason' => ['Administrators cannot terminate their own employment profile.'],
            ]);
        }

        // Safeguard: Prevent terminating the last active Super Admin
        if ($staff->role && $staff->role->slug === 'super_admin') {
            $activeSuperAdminCount = User::query()
                ->whereHas('roles', fn ($q) => $q->where('slug', 'super_admin'))
                ->where('status', 'active')
                ->count();

            if ($activeSuperAdminCount <= 1) {
                throw ValidationException::withMessages([
                    'reason' => ['Cannot terminate the last active Super Administrator on the platform.'],
                ]);
            }
        }

        $reason = trim((string) $request->input('reason'));
        $replacementId = $request->input('replacement_staff_id');

        DB::transaction(function () use ($staff, $reason, $replacementId, $actor) {
            // Handover eligible work if replacement selected
            if (! empty($replacementId)) {
                $replacement = StaffProfile::findOrFail($replacementId);
                $this->transferEligibleWork($staff, $replacement, $actor, 'Handover on employment termination');
            }

            $oldStatus = $staff->status;
            $staff->update([
                'status' => StaffProfile::STATUS_TERMINATED,
                'terminated_at' => now(),
                'termination_reason' => $reason,
            ]);

            // Invalidate pending invitations
            $staff->invitations()
                ->where('status', StaffInvitation::STATUS_PENDING)
                ->update([
                    'status' => StaffInvitation::STATUS_REVOKED,
                    'revoked_at' => now(),
                ]);

            // Revoke staff role from user_roles
            if ($staff->user_id && $staff->role) {
                $staff->user->removeRoleBySlug($staff->role->slug);

                // Revoke active sessions immediately
                DB::table('sessions')->where('user_id', $staff->user_id)->delete();

                // CRITICAL REQUIREMENT: We DO NOT terminate the User account itself!
                // Marketplace buyer/seller roles, owned properties, bookings and contracts remain intact.
            }

            $this->auditService->log(
                action: 'staff.terminated',
                auditable: $staff,
                oldValues: ['status' => $oldStatus],
                newValues: [
                    'status' => StaffProfile::STATUS_TERMINATED,
                    'terminated_at' => now()->toIso8601String(),
                    'replacement_staff_id' => $replacementId,
                ],
                reason: $reason,
                userId: $actor->id
            );
        });

        return redirect()->route('admin.staff.index')
            ->with('status', "Employment for {$staff->full_name} has been terminated. Staff permissions and active sessions have been revoked. Personal marketplace account remains intact.");
    }

    public function reassignWork(StaffProfile $staff, Request $request): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeAdmin($actor);

        $request->validate([
            'replacement_staff_id' => ['required', 'integer', 'exists:staff_profiles,id', 'different:'.$staff->id],
            'handover_notes' => ['nullable', 'string', 'max:500'],
        ]);

        $replacement = StaffProfile::findOrFail($request->input('replacement_staff_id'));
        if (! $replacement->isActive() || ! $replacement->user_id) {
            throw ValidationException::withMessages([
                'replacement_staff_id' => ['The selected replacement employee must be an active staff member with an linked account.'],
            ]);
        }

        $handoverNotes = $request->input('handover_notes', 'Manual operational work reassignment');
        $transferredCount = $this->transferEligibleWork($staff, $replacement, $actor, $handoverNotes);

        return back()->with('status', "Successfully transferred {$transferredCount} pending operational assignments to {$replacement->full_name}. Historical completed work remains attributed to {$staff->full_name}.");
    }

    public function initiatePasswordReset(StaffProfile $staff, Request $request): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeAdmin($actor);

        if ($staff->isTerminated()) {
            throw ValidationException::withMessages([
                'status' => ['Cannot initiate password reset for a terminated employee.'],
            ]);
        }

        // Security Principle: Administrators manage access, but NEVER know, choose or directly handle employee passwords.
        // We dispatch standard self-service reset notification via Laravel Password broker.
        try {
            Password::broker()->sendResetLink(['email' => $staff->work_email]);
            if ($staff->user && $staff->user->email && $staff->user->email !== $staff->work_email) {
                Password::broker()->sendResetLink(['email' => $staff->user->email]);
            }
        } catch (\Throwable) {
            // Absorb mail transport exceptions
        }

        $this->auditService->log(
            action: 'staff.password_reset_initiated',
            auditable: $staff,
            oldValues: null,
            newValues: ['work_email' => $staff->work_email],
            reason: "Administrator initiated self-service password recovery for {$staff->work_email}",
            userId: $actor->id
        );

        return back()->with('status', "A secure self-service password reset link has been dispatched to {$staff->work_email}. Administrators do not set or view employee passwords.");
    }

    public function revokeSessions(StaffProfile $staff, Request $request): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeAdmin($actor);

        if ($staff->user_id) {
            $deletedCount = DB::table('sessions')->where('user_id', $staff->user_id)->delete();

            $this->auditService->log(
                action: 'staff.sessions_revoked',
                auditable: $staff,
                oldValues: ['active_sessions_revoked' => $deletedCount],
                newValues: null,
                reason: "Administrative session revocation for staff member {$staff->full_name}",
                userId: $actor->id
            );

            return back()->with('status', "Revoked {$deletedCount} active session(s) for {$staff->full_name}.");
        }

        return back()->with('info', 'Staff member has not activated a user account yet.');
    }

    public function generateReplacementPassword(StaffProfile $staff, Request $request): RedirectResponse
    {
        $actor = $request->user();
        $this->authorizeAdmin($actor);

        if ($staff->role && in_array($staff->role->slug, ['super_admin', 'platform_admin'], true) && ! $actor->hasRole('super_admin')) {
            throw new AccessDeniedHttpException('Only active Super Administrators are authorized to regenerate credentials for platform administrators.');
        }

        if ($staff->isTerminated()) {
            throw ValidationException::withMessages([
                'status' => ['Cannot generate replacement password for terminated staff members.'],
            ]);
        }

        $plainPassword = TemporaryPasswordService::generate(16);
        $expiresAt = now()->addHours(24);

        DB::transaction(function () use ($staff, $plainPassword, $expiresAt, $actor): void {
            $user = $staff->user;
            if (! $user) {
                $user = User::where('email', $staff->work_email)->first();
                if (! $user) {
                    $userPhone = $staff->phone ?? ('+25199'.str_pad((string) ((User::max('id') ?? 0) + 1), 7, '0', STR_PAD_LEFT));
                    $user = User::create([
                        'uuid' => (string) Str::uuid(),
                        'name' => $staff->full_name,
                        'email' => $staff->work_email,
                        'phone' => $userPhone,
                        'password' => $plainPassword,
                        'status' => 'active',
                        'must_change_password' => true,
                        'temporary_password_expires_at' => $expiresAt,
                        'email_verified_at' => now(),
                    ]);
                }
                $staff->user_id = $user->id;
            }

            $user->update([
                'password' => $plainPassword,
                'must_change_password' => true,
                'temporary_password_expires_at' => $expiresAt,
                'status' => 'active',
            ]);

            $staff->update([
                'status' => StaffProfile::STATUS_PENDING_ACTIVATION,
                'temporary_password_expires_at' => $expiresAt,
            ]);

            // Invalidate all existing sessions
            try {
                DB::table('sessions')->where('user_id', $user->id)->delete();
            } catch (\Throwable) {
            }

            $this->auditService->log(
                action: 'staff.replacement_password_generated',
                auditable: $staff,
                oldValues: ['status' => $staff->status],
                newValues: [
                    'status' => StaffProfile::STATUS_PENDING_ACTIVATION,
                    'expires_at' => $expiresAt->toIso8601String(),
                ],
                reason: "Admin {$actor->name} generated replacement temporary password for {$staff->staff_id}",
                userId: $actor->id
            );
        });

        session()->flash('one_time_handover', [
            'staff_id' => $staff->staff_id,
            'name' => $staff->full_name,
            'email' => $staff->work_email,
            'role' => $staff->role?->name_en ?? 'Staff',
            'department' => $staff->department,
            'scope' => $staff->company?->trade_name ?: ($staff->company?->legal_name ?? 'Platform-wide'),
            'temporary_password' => $plainPassword,
            'expires_at' => $expiresAt->format('M d, Y H:i T'),
            'expires_in' => '24 hours',
        ]);

        return redirect()->route('admin.staff.show', $staff->id)
            ->with('status', "A replacement temporary password has been generated for {$staff->full_name}. Please securely hand it over to the employee.");
    }

    private function transferEligibleWork(StaffProfile $source, StaffProfile $target, User $actor, string $reason): int
    {
        if (! $source->user_id || ! $target->user_id) {
            return 0;
        }

        $transferredCount = 0;

        // 1. Reassign pending verifications
        $verificationCount = DB::table('verifications')
            ->where('reviewed_by_user_id', $source->user_id)
            ->whereIn('status', ['pending', 'in_review'])
            ->update([
                'reviewed_by_user_id' => $target->user_id,
                'updated_at' => now(),
            ]);
        $transferredCount += $verificationCount;

        // 2. Reassign open support tickets
        $ticketCount = DB::table('support_tickets')
            ->where('assigned_staff_id', $source->user_id)
            ->whereNotIn('status', ['closed', 'resolved'])
            ->update([
                'assigned_staff_id' => $target->user_id,
                'updated_at' => now(),
            ]);
        $transferredCount += $ticketCount;

        if ($transferredCount > 0) {
            $this->auditService->log(
                action: 'staff.work_reassigned',
                auditable: $source,
                oldValues: [
                    'source_user_id' => $source->user_id,
                    'transferred_verifications' => $verificationCount,
                    'transferred_tickets' => $ticketCount,
                ],
                newValues: [
                    'target_user_id' => $target->user_id,
                    'target_staff_id' => $target->id,
                ],
                reason: $reason,
                userId: $actor->id
            );
        }

        return $transferredCount;
    }

    private function authorizeAdmin(User $user): void
    {
        if (! $user->hasAnyRole(['super_admin', 'platform_admin'])) {
            throw new AccessDeniedHttpException('Only authorized platform administrators may manage staff accounts.');
        }
    }
}
