<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Operations\Services\SystemHealthMonitoringService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class HealthCheckController extends Controller
{
    public function __construct(
        private SystemHealthMonitoringService $healthService
    ) {}

    /**
     * Safe Public Health Endpoint (/api/health)
     * Section 12.3: Reveals no database credentials, internal service names, stack traces, paths, or secrets.
     */
    public function summary(): JsonResponse
    {
        $summary = $this->healthService->getPublicHealthSummary();
        $httpStatus = $summary['status'] === 'healthy' ? 200 : 503;

        return response()->json($summary, $httpStatus);
    }

    /**
     * Detailed Protected Diagnostics Endpoint (/admin/health)
     */
    public function diagnostics(Request $request): JsonResponse
    {
        $user = $request->user();
        if (! $user || ! method_exists($user, 'hasRole') || ! $user->hasRole('super_admin')) {
            abort(403, 'Unauthorized access to operational health diagnostics.');
        }

        $health = $this->healthService->checkSystemHealth(recordSnapshot: true);

        return response()->json($health);
    }
}
