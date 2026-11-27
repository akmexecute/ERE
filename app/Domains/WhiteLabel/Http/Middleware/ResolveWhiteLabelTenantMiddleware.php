<?php

declare(strict_types=1);

namespace App\Domains\WhiteLabel\Http\Middleware;

use App\Domains\WhiteLabel\Services\TenantResolutionService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class ResolveWhiteLabelTenantMiddleware
{
    public function __construct(
        private TenantResolutionService $resolver
    ) {}

    public function handle(Request $request, Closure $next, ?string $requiredModule = null): Response
    {
        $tenant = $this->resolver->resolveFromRequest($request);

        if ($tenant) {
            $request->attributes->set('white_label_tenant', $tenant);

            // If a required module is specified on the route or inferred from path, enforce it
            $moduleToCheck = $requiredModule;
            if (! $moduleToCheck) {
                $path = strtolower($request->path());
                if (str_starts_with($path, 'stay') || str_contains($path, '/stay')) {
                    $moduleToCheck = 'STAY';
                } elseif (str_starts_with($path, 'lease') || str_contains($path, '/lease')) {
                    $moduleToCheck = 'LEASE';
                } elseif (str_starts_with($path, 'projects') || str_contains($path, '/projects')) {
                    $moduleToCheck = 'NEW_PROJECTS';
                }
            }

            if ($moduleToCheck && ! $tenant->isModuleEnabled($moduleToCheck)) {
                throw new AccessDeniedHttpException("The [{$moduleToCheck}] module is not enabled for this branded portal.");
            }
        }

        return $next($request);
    }
}
