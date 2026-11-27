<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureUserHasRole
{
    /**
     * Handle an incoming request.
     * Enforces role requirements using ERE's custom relational RBAC system.
     * Supports multiple allowed roles with any-of semantics.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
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

        // 3. Active super_admin possesses wildcard access across all role gates
        if ($user->hasRole('super_admin')) {
            return $next($request);
        }

        // 4. Flatten comma- or pipe-separated role arguments
        $roleList = [];
        foreach ($roles as $role) {
            $split = preg_split('/[,|]/', (string) $role);
            if ($split !== false && count($split) > 0) {
                foreach ($split as $r) {
                    $trimmed = trim($r);
                    if ($trimmed !== '') {
                        $roleList[] = $trimmed;
                    }
                }
            } else {
                $roleList[] = trim($role);
            }
        }

        // 5. Check if user possesses any of the required roles
        if ($user->hasAnyRole($roleList)) {
            return $next($request);
        }

        // 6. Deny unauthorized access
        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => 'Unauthorized: Insufficient role.',
            ], 403);
        }

        abort(403, 'Unauthorized: Insufficient role.');
    }
}
