<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class EnsureStaffPasswordChanged
{
    /**
     * Intercept authenticated staff/users flagged with must_change_password
     * and strictly quarantine their access until a permanent password is saved.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ($user->mustChangePassword() || $request->session()->get('staff_must_change_password', false))) {
            $allowedRouteNames = [
                'staff.password.change',
                'staff.password.update',
                'logout',
            ];

            $currentRoute = $request->route()?->getName();

            if (! in_array($currentRoute, $allowedRouteNames, true)) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'message' => 'You must establish a new permanent password before accessing the platform.',
                        'must_change_password' => true,
                        'redirect' => route('staff.password.change'),
                    ], 403);
                }

                return redirect()->route('staff.password.change')
                    ->with('warning', __('staff.must_change_password_notice'));
            }
        }

        return $next($request);
    }
}
