<?php

declare(strict_types=1);

namespace App\Domains\User\Services;

use App\Domains\Administration\Models\AuditLog;
use App\Domains\Administration\Services\AuditService;
use App\Domains\User\Models\Permission;
use App\Domains\User\Models\Role;
use App\Domains\User\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class RbacWorkbenchService
{
    /**
     * Highly sensitive permissions reserved for root platform administration.
     */
    public const array PROTECTED_PERMISSIONS = [
        'payouts.policy.manage',
        'subscriptions.entitlements.bypass',
        'security.manage',
        'listings.moderate.override_subscription_quota',
    ];

    public function __construct(
        private readonly AuditService $auditService
    ) {}

    public function isProtectedPermission(string $slug): bool
    {
        return in_array($slug, self::PROTECTED_PERMISSIONS, true);
    }

    /**
     * Live metrics for the RBAC Overview dashboard.
     *
     * @return array<string, mixed>
     */
    public function getOverviewMetrics(): array
    {
        $totalRoles = Role::query()->count();
        $staffRolesCount = Role::query()->where('is_staff_role', true)->count();
        $customerRolesCount = Role::query()->where('is_staff_role', false)->count();
        $totalPermissions = Permission::query()->count();
        $modulesCount = Permission::query()->distinct('module')->count('module');

        $staffUsersCount = User::query()
            ->whereHas('roles', fn ($q) => $q->where('is_staff_role', true))
            ->count();

        $staffRoleAssignmentsCount = DB::table('user_roles')
            ->join('roles', 'roles.id', '=', 'user_roles.role_id')
            ->where('roles.is_staff_role', true)
            ->count();

        $directUserPermissionsCount = DB::table('user_permissions')->count();

        $recentAuditLogs = AuditLog::query()
            ->where('action', 'like', 'rbac.%')
            ->orderByDesc('created_at')
            ->take(8)
            ->get();

        return [
            'total_roles' => $totalRoles,
            'staff_roles_count' => $staffRolesCount,
            'customer_roles_count' => $customerRolesCount,
            'total_permissions' => $totalPermissions,
            'modules_count' => $modulesCount,
            'staff_users_count' => $staffUsersCount,
            'staff_role_assignments_count' => $staffRoleAssignmentsCount,
            'direct_user_permissions_count' => $directUserPermissionsCount,
            'recent_audit_logs' => $recentAuditLogs,
        ];
    }

    /**
     * Get all official roles with counts of assigned permissions and users.
     *
     * @return Collection<int, Role>
     */
    public function getRolesWithCounts(): Collection
    {
        return Role::query()
            ->withCount(['permissions', 'users'])
            ->orderByDesc('is_staff_role')
            ->orderBy('name_en')
            ->get();
    }

    /**
     * Get comprehensive details for a specific role.
     *
     * @return array<string, mixed>
     */
    public function getRoleDetails(Role $role): array
    {
        $permissions = $role->permissions()
            ->orderBy('module')
            ->orderBy('slug')
            ->get()
            ->groupBy('module');

        $assignedUsers = $role->users()
            ->orderBy('name')
            ->paginate(15);

        return [
            'role' => $role,
            'permissions_by_module' => $permissions,
            'assigned_users' => $assignedUsers,
            'total_permissions' => $role->permissions()->count(),
            'total_users' => $role->users()->count(),
        ];
    }

    /**
     * Get permissions catalog grouped by module with assigned roles and direct user grant counts.
     *
     * @return \Illuminate\Support\Collection<string, \Illuminate\Support\Collection<int, array<string, mixed>>>
     */
    public function getPermissionsGroupedByModule(?string $search = null): \Illuminate\Support\Collection
    {
        $query = Permission::query()
            ->with(['roles:id,slug,name_en,is_staff_role'])
            ->withCount('users');

        if ($search !== null && trim($search) !== '') {
            $term = trim($search);
            $query->where(function ($q) use ($term): void {
                $q->where('slug', 'like', "%{$term}%")
                    ->orWhere('module', 'like', "%{$term}%")
                    ->orWhere('description', 'like', "%{$term}%");
            });
        }

        $all = $query->orderBy('module')->orderBy('slug')->get();

        return $all->groupBy('module')->map(function ($perms) {
            return $perms->map(function (Permission $perm) {
                return [
                    'id' => $perm->id,
                    'slug' => $perm->slug,
                    'module' => $perm->module,
                    'description' => $perm->description,
                    'roles' => $perm->roles,
                    'direct_users_count' => $perm->users_count,
                    'is_protected' => $this->isProtectedPermission($perm->slug),
                ];
            });
        });
    }

    /**
     * Get permission details including granting roles and directly assigned users.
     *
     * @return array<string, mixed>
     */
    public function getPermissionDetails(Permission $permission): array
    {
        $grantingRoles = $permission->roles()
            ->orderByDesc('is_staff_role')
            ->orderBy('name_en')
            ->get();

        $directUsers = $permission->users()
            ->orderBy('name')
            ->paginate(15);

        return [
            'permission' => $permission,
            'granting_roles' => $grantingRoles,
            'direct_users' => $directUsers,
            'is_protected' => $this->isProtectedPermission($permission->slug),
        ];
    }

    /**
     * Search and paginate staff users or all users eligible for staff roles.
     */
    public function getStaffUsers(Request $request): LengthAwarePaginator
    {
        $query = User::query()
            ->with(['roles'])
            ->withCount('directPermissions');

        // By default, show staff users unless "all" filter is explicitly chosen to find users for onboarding
        $filterScope = $request->input('scope', 'staff');
        if ($filterScope === 'staff') {
            $query->whereHas('roles', fn ($q) => $q->where('is_staff_role', true));
        }

        $roleFilter = $request->input('role');
        if (! empty($roleFilter)) {
            $query->whereHas('roles', fn ($q) => $q->where('slug', $roleFilter));
        }

        $statusFilter = $request->input('status');
        if (! empty($statusFilter) && in_array($statusFilter, ['active', 'suspended', 'banned'], true)) {
            $query->where('status', $statusFilter);
        }

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        return $query->orderByDesc('updated_at')->paginate(15)->withQueryString();
    }

    /**
     * Calculate comprehensive effective permissions and assignment sources for a target user.
     *
     * @return array<string, mixed>
     */
    public function getUserRbacProfile(User $targetUser): array
    {
        $targetUser->load(['roles', 'directPermissions']);

        $isSuperAdmin = $targetUser->hasRole('super_admin');
        $isActive = ($targetUser->status === 'active');

        // 1. Collect all permissions from assigned roles
        $roleIds = $targetUser->roles->pluck('id')->all();
        $rolePermissionsMap = [];

        if (! empty($roleIds)) {
            $rolePermRecords = DB::table('role_permissions')
                ->join('roles', 'roles.id', '=', 'role_permissions.role_id')
                ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
                ->whereIn('role_permissions.role_id', $roleIds)
                ->select(['permissions.slug', 'roles.name_en as role_name', 'roles.slug as role_slug'])
                ->get();

            foreach ($rolePermRecords as $rp) {
                $rolePermissionsMap[$rp->slug][] = $rp->role_name;
            }
        }

        // 2. Collect all direct user permissions
        $directPermissionSlugs = $targetUser->directPermissions->pluck('slug')->all();

        // 3. Inspect all catalog permissions and map effective access + sources
        $catalogPermissions = Permission::query()->orderBy('module')->orderBy('slug')->get();
        $effectivePermissions = [];

        foreach ($catalogPermissions as $perm) {
            $slug = $perm->slug;
            $sources = [];
            $hasRoleSource = isset($rolePermissionsMap[$slug]);
            $hasDirectSource = in_array($slug, $directPermissionSlugs, true);

            if ($isSuperAdmin) {
                $sources[] = 'Super Admin Wildcard (*)';
            }

            if ($hasRoleSource) {
                foreach ($rolePermissionsMap[$slug] as $roleName) {
                    $sources[] = "Role: {$roleName}";
                }
            }

            if ($hasDirectSource) {
                $sources[] = 'Direct Grant';
            }

            $isEffective = $isActive && ($isSuperAdmin || $hasRoleSource || $hasDirectSource);

            $effectivePermissions[] = [
                'id' => $perm->id,
                'slug' => $perm->slug,
                'module' => $perm->module,
                'description' => $perm->description,
                'is_effective' => $isEffective,
                'sources' => $sources,
                'is_direct' => $hasDirectSource,
                'can_revoke_direct' => $hasDirectSource,
                'has_role_coverage' => $hasRoleSource,
                'is_protected' => $this->isProtectedPermission($slug),
            ];
        }

        // Available staff roles for assignment (excluding super_admin and already assigned roles)
        $alreadyAssignedRoleIds = $targetUser->roles->pluck('id')->all();
        $assignableStaffRoles = Role::query()
            ->where('is_staff_role', true)
            ->where('slug', '!=', 'super_admin')
            ->whereNotIn('id', $alreadyAssignedRoleIds)
            ->orderBy('name_en')
            ->get();

        // Available permissions for direct grant (excluding already directly assigned permissions)
        $assignablePermissions = Permission::query()
            ->whereNotIn('id', $targetUser->directPermissions->pluck('id')->all())
            ->orderBy('module')
            ->orderBy('slug')
            ->get();

        return [
            'user' => $targetUser,
            'assigned_roles' => $targetUser->roles,
            'direct_permissions' => $targetUser->directPermissions,
            'effective_permissions' => collect($effectivePermissions)->groupBy('module'),
            'assignable_staff_roles' => $assignableStaffRoles,
            'assignable_permissions' => $assignablePermissions,
            'is_super_admin' => $isSuperAdmin,
            'is_active' => $isActive,
        ];
    }

    /**
     * Assign a staff role to a target user with strict validation and audit logging.
     *
     * @throws ValidationException|AccessDeniedHttpException
     */
    public function assignStaffRole(User $actor, User $targetUser, Role $role, string $reason): void
    {
        $this->assertActingSuperAdmin($actor);

        // Security Safeguard 1: Never allow assigning super_admin in UI
        if ($role->slug === 'super_admin') {
            $this->auditService->log(
                action: 'rbac.unauthorized_assignment_denied',
                auditable: $targetUser,
                oldValues: ['attempted_role' => 'super_admin'],
                newValues: ['denial_reason' => 'super_admin_ui_assignment_forbidden'],
                reason: 'Attempted to assign Super Admin role through UI workbench.',
                userId: $actor->id
            );

            throw new AccessDeniedHttpException('Super Administrator accounts cannot be created or assigned through the standard management interface.');
        }

        // Security Safeguard 2: Only official staff roles may be assigned through this interface
        if (! $role->is_staff_role) {
            throw ValidationException::withMessages([
                'role_id' => ["Role '{$role->name_en}' is a customer role and cannot be assigned through the staff management workbench."],
            ]);
        }

        // Validate reason
        $trimmedReason = trim($reason);
        if (mb_strlen($trimmedReason) < 5 || mb_strlen($trimmedReason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => ['A documented administrative reason (5-1000 characters) is required for staff role assignment.'],
            ]);
        }

        DB::transaction(function () use ($actor, $targetUser, $role, $trimmedReason): void {
            // Lock target user
            $lockedUser = User::query()->where('id', $targetUser->id)->lockForUpdate()->firstOrFail();

            if ($lockedUser->hasRole($role->slug)) {
                throw ValidationException::withMessages([
                    'role_id' => ["The user already possesses the role '{$role->name_en}'."],
                ]);
            }

            $previousRoles = $lockedUser->roles()->pluck('slug')->all();

            $lockedUser->assignRoleBySlug($role->slug);

            $newRoles = $lockedUser->roles()->pluck('slug')->all();

            $this->auditService->log(
                action: 'rbac.staff_role_assigned',
                auditable: $lockedUser,
                oldValues: [
                    'roles' => $previousRoles,
                ],
                newValues: [
                    'roles' => $newRoles,
                    'assigned_role_id' => $role->id,
                    'assigned_role_slug' => $role->slug,
                    'assigned_role_name' => $role->name_en,
                ],
                reason: $trimmedReason,
                userId: $actor->id
            );
        });
    }

    /**
     * Remove a staff role assignment from a target user with safety checks.
     *
     * @throws ValidationException|AccessDeniedHttpException
     */
    public function removeStaffRole(User $actor, User $targetUser, Role $role, string $reason): void
    {
        $this->assertActingSuperAdmin($actor);

        // Security Safeguard 1: Never remove super_admin role through this interface
        if ($role->slug === 'super_admin') {
            $this->auditService->log(
                action: 'rbac.unauthorized_assignment_denied',
                auditable: $targetUser,
                oldValues: ['attempted_removal' => 'super_admin'],
                newValues: ['denial_reason' => 'super_admin_ui_removal_forbidden'],
                reason: 'Attempted to remove Super Admin role through UI workbench.',
                userId: $actor->id
            );

            throw new AccessDeniedHttpException('Super Administrator role cannot be removed through the standard management interface.');
        }

        // Security Safeguard 2: Prevent self-modification that alters own staff privileges
        if ($actor->id === $targetUser->id) {
            throw new AccessDeniedHttpException('Self-modification protection: You cannot remove administrative roles from your own account.');
        }

        // Validate reason
        $trimmedReason = trim($reason);
        if (mb_strlen($trimmedReason) < 5 || mb_strlen($trimmedReason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => ['A documented administrative reason (5-1000 characters) is required for staff role removal.'],
            ]);
        }

        DB::transaction(function () use ($actor, $targetUser, $role, $trimmedReason): void {
            $lockedUser = User::query()->where('id', $targetUser->id)->lockForUpdate()->firstOrFail();

            if (! $lockedUser->hasRole($role->slug)) {
                throw ValidationException::withMessages([
                    'role' => ["The user does not possess the role '{$role->name_en}'."],
                ]);
            }

            $previousRoles = $lockedUser->roles()->pluck('slug')->all();

            $lockedUser->removeRoleBySlug($role->slug);

            $newRoles = $lockedUser->roles()->pluck('slug')->all();

            $this->auditService->log(
                action: 'rbac.staff_role_removed',
                auditable: $lockedUser,
                oldValues: [
                    'roles' => $previousRoles,
                    'removed_role_id' => $role->id,
                    'removed_role_slug' => $role->slug,
                    'removed_role_name' => $role->name_en,
                ],
                newValues: [
                    'roles' => $newRoles,
                ],
                reason: $trimmedReason,
                userId: $actor->id
            );
        });
    }

    /**
     * Grant a direct individual permission to a staff user.
     *
     * @throws ValidationException|AccessDeniedHttpException
     */
    public function grantDirectPermission(User $actor, User $targetUser, Permission $permission, string $reason): void
    {
        $this->assertActingSuperAdmin($actor);

        // Security Safeguard 1: Direct grant of protected administrative permissions is blocked
        if ($this->isProtectedPermission($permission->slug)) {
            $this->auditService->log(
                action: 'rbac.unauthorized_assignment_denied',
                auditable: $targetUser,
                oldValues: ['attempted_permission' => $permission->slug],
                newValues: ['denial_reason' => 'protected_permission_direct_grant_forbidden'],
                reason: "Attempted direct grant of protected permission '{$permission->slug}'.",
                userId: $actor->id
            );

            throw new AccessDeniedHttpException("Protected administrative permission '{$permission->slug}' cannot be granted as an individual user override.");
        }

        // Validate reason
        $trimmedReason = trim($reason);
        if (mb_strlen($trimmedReason) < 5 || mb_strlen($trimmedReason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => ['A documented administrative reason (5-1000 characters) is required to grant direct permissions.'],
            ]);
        }

        DB::transaction(function () use ($actor, $targetUser, $permission, $trimmedReason): void {
            $lockedUser = User::query()->where('id', $targetUser->id)->lockForUpdate()->firstOrFail();

            $alreadyDirect = DB::table('user_permissions')
                ->where('user_id', $lockedUser->id)
                ->where('permission_id', $permission->id)
                ->exists();

            if ($alreadyDirect) {
                throw ValidationException::withMessages([
                    'permission_id' => ["The user already has a direct grant for '{$permission->slug}'."],
                ]);
            }

            $previousDirect = $lockedUser->directPermissions()->pluck('slug')->all();

            $lockedUser->givePermission($permission->slug);

            $newDirect = $lockedUser->directPermissions()->pluck('slug')->all();

            $this->auditService->log(
                action: 'rbac.direct_permission_granted',
                auditable: $lockedUser,
                oldValues: [
                    'direct_permissions' => $previousDirect,
                ],
                newValues: [
                    'direct_permissions' => $newDirect,
                    'granted_permission_id' => $permission->id,
                    'granted_permission_slug' => $permission->slug,
                ],
                reason: $trimmedReason,
                userId: $actor->id
            );
        });
    }

    /**
     * Revoke a direct individual permission from a staff user.
     *
     * @throws ValidationException|AccessDeniedHttpException
     */
    public function revokeDirectPermission(User $actor, User $targetUser, Permission $permission, string $reason): bool
    {
        $this->assertActingSuperAdmin($actor);

        // Validate reason
        $trimmedReason = trim($reason);
        if (mb_strlen($trimmedReason) < 5 || mb_strlen($trimmedReason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => ['A documented administrative reason (5-1000 characters) is required to revoke direct permissions.'],
            ]);
        }

        return DB::transaction(function () use ($actor, $targetUser, $permission, $trimmedReason): bool {
            $lockedUser = User::query()->where('id', $targetUser->id)->lockForUpdate()->firstOrFail();

            $hasDirect = DB::table('user_permissions')
                ->where('user_id', $lockedUser->id)
                ->where('permission_id', $permission->id)
                ->exists();

            if (! $hasDirect) {
                throw ValidationException::withMessages([
                    'permission' => ["User does not have a direct grant for '{$permission->slug}'."],
                ]);
            }

            $previousDirect = $lockedUser->directPermissions()->pluck('slug')->all();

            $lockedUser->revokePermission($permission->slug);

            $newDirect = $lockedUser->directPermissions()->pluck('slug')->all();

            // Check if user still possesses this permission via an assigned role
            $stillHasViaRole = DB::table('user_roles')
                ->join('role_permissions', 'role_permissions.role_id', '=', 'user_roles.role_id')
                ->where('user_roles.user_id', $lockedUser->id)
                ->where('role_permissions.permission_id', $permission->id)
                ->exists();

            $this->auditService->log(
                action: 'rbac.direct_permission_revoked',
                auditable: $lockedUser,
                oldValues: [
                    'direct_permissions' => $previousDirect,
                    'revoked_permission_id' => $permission->id,
                    'revoked_permission_slug' => $permission->slug,
                ],
                newValues: [
                    'direct_permissions' => $newDirect,
                    'retains_effective_access_via_role' => $stillHasViaRole,
                ],
                reason: $trimmedReason,
                userId: $actor->id
            );

            return $stillHasViaRole;
        });
    }

    /**
     * Query append-only audit trail for RBAC operations.
     */
    public function getAuditLogs(Request $request): LengthAwarePaginator
    {
        $query = DB::table('audit_logs')
            ->leftJoin('users as actors', 'actors.id', '=', 'audit_logs.user_id')
            ->leftJoin('users as targets', function ($join): void {
                $join->on('targets.id', '=', DB::raw('CAST(audit_logs.auditable_id AS INTEGER)'))
                    ->where('audit_logs.auditable_type', '=', User::class);
            })
            ->where('audit_logs.action', 'like', 'rbac.%')
            ->select([
                'audit_logs.*',
                'actors.name as actor_name',
                'actors.phone as actor_phone',
                'targets.name as target_name',
                'targets.phone as target_phone',
            ])
            ->orderByDesc('audit_logs.created_at');

        $actionFilter = $request->input('action_type');
        if (! empty($actionFilter)) {
            $query->where('audit_logs.action', $actionFilter);
        }

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('actors.name', 'like', "%{$search}%")
                    ->orWhere('targets.name', 'like', "%{$search}%")
                    ->orWhere('audit_logs.reason', 'like', "%{$search}%");
            });
        }

        return $query->paginate(20)->withQueryString();
    }

    /**
     * Assert that the acting user is an active Super Administrator.
     *
     * @throws AccessDeniedHttpException
     */
    private function assertActingSuperAdmin(User $actor): void
    {
        if ($actor->status !== 'active') {
            throw new AccessDeniedHttpException('Inactive or suspended administrators cannot perform role and permission management.');
        }

        if (! $actor->hasRole('super_admin')) {
            throw new AccessDeniedHttpException('Access denied. Super Administrator authorization required.');
        }
    }
}
