<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domains\User\Models\Permission;
use App\Domains\User\Models\Role;
use App\Domains\User\Models\User;
use App\Domains\User\Services\RbacWorkbenchService;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class RbacAdminController extends Controller
{
    public function __construct(
        private readonly RbacWorkbenchService $workbenchService
    ) {}

    /**
     * RBAC Overview Dashboard.
     */
    public function index(Request $request): View|JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $metrics = $this->workbenchService->getOverviewMetrics();

        if ($request->wantsJson()) {
            return response()->json($metrics);
        }

        return view('admin.rbac.index', $metrics);
    }

    /**
     * Role Directory.
     */
    public function roles(Request $request): View|JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $roles = $this->workbenchService->getRolesWithCounts();

        if ($request->wantsJson()) {
            return response()->json(['roles' => $roles]);
        }

        return view('admin.rbac.roles', [
            'roles' => $roles,
        ]);
    }

    /**
     * Specific Role Details & Permission Map.
     */
    public function roleShow(Request $request, Role $role): View|JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $data = $this->workbenchService->getRoleDetails($role);

        if ($request->wantsJson()) {
            return response()->json($data);
        }

        return view('admin.rbac.role-show', $data);
    }

    /**
     * Permission Catalog grouped by module.
     */
    public function permissions(Request $request): View|JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $search = $request->input('search');
        $catalog = $this->workbenchService->getPermissionsGroupedByModule($search);

        if ($request->wantsJson()) {
            return response()->json(['catalog' => $catalog]);
        }

        return view('admin.rbac.permissions', [
            'catalog' => $catalog,
            'search' => $search,
            'totalPermissions' => Permission::query()->count(),
            'totalModules' => $catalog->count(),
        ]);
    }

    /**
     * Specific Permission Details.
     */
    public function permissionShow(Request $request, Permission $permission): View|JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $data = $this->workbenchService->getPermissionDetails($permission);

        if ($request->wantsJson()) {
            return response()->json($data);
        }

        return view('admin.rbac.permission-show', $data);
    }

    /**
     * Staff Directory.
     */
    public function staff(Request $request): View|JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $staffUsers = $this->workbenchService->getStaffUsers($request);
        $availableStaffRoles = Role::query()->where('is_staff_role', true)->orderBy('name_en')->get();

        if ($request->wantsJson()) {
            return response()->json([
                'staff' => $staffUsers,
                'available_roles' => $availableStaffRoles,
            ]);
        }

        return view('admin.rbac.staff', [
            'staffUsers' => $staffUsers,
            'availableStaffRoles' => $availableStaffRoles,
            'currentRole' => $request->input('role', ''),
            'currentStatus' => $request->input('status', ''),
            'currentSearch' => $request->input('search', ''),
            'currentScope' => $request->input('scope', 'staff'),
        ]);
    }

    /**
     * Specific Staff Member RBAC Profile & Inspector.
     */
    public function staffShow(Request $request, User $user): View|JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $profile = $this->workbenchService->getUserRbacProfile($user);

        if ($request->wantsJson()) {
            return response()->json($profile);
        }

        return view('admin.rbac.staff-show', $profile);
    }

    /**
     * Assign a staff role to a target user.
     */
    public function assignRole(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $actor = $this->authorizeSuperAdmin($request);

        $validated = $request->validate([
            'role_id' => ['required', 'integer', 'exists:roles,id'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $role = Role::query()->findOrFail((int) $validated['role_id']);

        $this->workbenchService->assignStaffRole($actor, $user, $role, $validated['reason']);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Staff role '{$role->name_en}' assigned successfully to {$user->name}.",
            ]);
        }

        return redirect()->route('admin.rbac.staff.show', $user)->with(
            'status',
            "Staff role '{$role->name_en}' assigned successfully."
        );
    }

    /**
     * Remove a staff role assignment from a target user.
     */
    public function removeRole(Request $request, User $user, Role $role): JsonResponse|RedirectResponse
    {
        $actor = $this->authorizeSuperAdmin($request);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $this->workbenchService->removeStaffRole($actor, $user, $role, $validated['reason']);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Staff role '{$role->name_en}' removed successfully from {$user->name}.",
            ]);
        }

        return redirect()->route('admin.rbac.staff.show', $user)->with(
            'status',
            "Staff role '{$role->name_en}' removed successfully."
        );
    }

    /**
     * Grant a direct individual permission to a staff user.
     */
    public function grantPermission(Request $request, User $user): JsonResponse|RedirectResponse
    {
        $actor = $this->authorizeSuperAdmin($request);

        $validated = $request->validate([
            'permission_id' => ['required', 'integer', 'exists:permissions,id'],
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $permission = Permission::query()->findOrFail((int) $validated['permission_id']);

        $this->workbenchService->grantDirectPermission($actor, $user, $permission, $validated['reason']);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => "Direct permission '{$permission->slug}' granted successfully to {$user->name}.",
            ]);
        }

        return redirect()->route('admin.rbac.staff.show', $user)->with(
            'status',
            "Direct permission '{$permission->slug}' granted successfully."
        );
    }

    /**
     * Revoke a direct individual permission from a staff user.
     */
    public function revokePermission(Request $request, User $user, Permission $permission): JsonResponse|RedirectResponse
    {
        $actor = $this->authorizeSuperAdmin($request);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $stillHasViaRole = $this->workbenchService->revokeDirectPermission($actor, $user, $permission, $validated['reason']);

        $message = "Direct permission '{$permission->slug}' revoked.";
        if ($stillHasViaRole) {
            $message .= ' Note: The user retains effective access through an assigned role.';
        }

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'retains_role_access' => $stillHasViaRole,
            ]);
        }

        return redirect()->route('admin.rbac.staff.show', $user)->with('status', $message);
    }

    /**
     * RBAC Assignment Audit History.
     */
    public function audit(Request $request): View|JsonResponse
    {
        $this->authorizeSuperAdmin($request);

        $auditLogs = $this->workbenchService->getAuditLogs($request);

        if ($request->wantsJson()) {
            return response()->json(['audit_logs' => $auditLogs]);
        }

        return view('admin.rbac.audit', [
            'auditLogs' => $auditLogs,
            'currentAction' => $request->input('action_type', ''),
            'currentSearch' => $request->input('search', ''),
        ]);
    }

    /**
     * Enforce strict Super Administrator authorization.
     *
     * @throws AccessDeniedHttpException
     */
    private function authorizeSuperAdmin(Request $request): User
    {
        $user = $request->user();
        if (! $user || $user->status !== 'active' || ! $user->hasRole('super_admin')) {
            abort(403, 'Unauthorized access to Super Admin Role & Permission Management Workbench.');
        }

        return $user;
    }
}
