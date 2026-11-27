<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureUserHasPermission
{
    /**
     * Handle an incoming request.
     * Enforces permission requirements using ERE's custom relational RBAC system.
     * Supports multiple allowed permissions with any-of semantics.
     */
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        // 1. Enforce authentication
        if (! $user) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'error' => 'Unauthenticated',
                    'message' => 'Authentication is required.',
                ], 401);
            }

            return redirect()->guest(route('login'));
        }

        // 2. Reject inactive, suspended, or banned accounts
        if ($user->status !== 'active') {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'error' => 'Forbidden',
                    'message' => 'Your account has been suspended or deactivated. Access is denied.',
                ], 403);
            }

            abort(403, 'Your account has been suspended or deactivated. Access is denied.');
        }

        // 3. Active super_admin possesses wildcard permissions
        if ($user->hasRole('super_admin')) {
            return $next($request);
        }

        // 4. Flatten comma-separated permission arguments
        $permissionList = [];
        foreach ($permissions as $permission) {
            if (str_contains($permission, ',')) {
                $permissionList = array_merge($permissionList, array_map('trim', explode(',', $permission)));
            } else {
                $permissionList[] = trim($permission);
            }
        }

        // 5. Check if user possesses any of the required permissions (any-of semantics)
        foreach ($permissionList as $perm) {
            if ($user->hasPermission($perm)) {
                return $next($request);
            }
        }

        // 6. Deny unauthorized access
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'Unauthorized: Insufficient permissions.',
            ], 403);
        }

        abort(403, 'Unauthorized: Insufficient permissions.');
    }
}
