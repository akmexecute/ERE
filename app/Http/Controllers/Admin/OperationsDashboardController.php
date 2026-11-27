<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domains\Operations\Models\DataRetentionPolicy;
use App\Domains\Operations\Services\DataRetentionService;
use App\Domains\Operations\Services\DisasterRecoveryService;
use App\Domains\Operations\Services\SystemHealthMonitoringService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final class OperationsDashboardController extends Controller
{
    public function __construct(
        private DataRetentionService $retentionService,
        private DisasterRecoveryService $drService,
        private SystemHealthMonitoringService $healthService
    ) {}

    public function index(): View
    {
        // Ensure baseline policies exist
        foreach (DataRetentionPolicy::CATEGORIES as $category) {
            DataRetentionPolicy::query()->firstOrCreate(
                ['data_category' => $category],
                [
                    'uuid' => (string) Str::uuid(),
                    'retention_days' => match ($category) {
                        'audit_logs' => 365,
                        'financial_ledger' => 2555, // 7 years statutory
                        'expired_otps' => 7,
                        'raw_webhook_payloads' => 90,
                        'verification_logs' => 180,
                        default => 365,
                    },
                    'is_cold_storage_archived' => in_array($category, ['audit_logs', 'raw_webhook_payloads', 'verification_logs'], true),
                    'never_purge' => $category === 'financial_ledger', // IMMUTABLE
                    'is_active' => true,
                ]
            );
        }

        $policies = DataRetentionPolicy::query()->orderBy('id')->get();
        $drStatus = $this->drService->getDisasterRecoveryStatus();
        $healthSnapshot = $this->healthService->checkSystemHealth(recordSnapshot: true);

        return view('admin.settings.operations', [
            'policies' => $policies,
            'drStatus' => $drStatus,
            'health' => $healthSnapshot,
        ]);
    }

    public function retentionDryRun(Request $request): Response
    {
        $category = $request->query('category');
        $results = $this->retentionService->processPolicies(dryRun: true, specificCategory: $category);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'dry_run' => true,
                'results' => $results,
            ]);
        }

        return back()->with('retention_results', $results)->with('is_dry_run', true);
    }

    public function retentionExecute(Request $request): Response
    {
        $category = $request->input('category');
        $results = $this->retentionService->processPolicies(dryRun: false, specificCategory: $category);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'dry_run' => false,
                'results' => $results,
            ]);
        }

        return back()->with('retention_results', $results)->with('is_dry_run', false);
    }

    public function verifyRestore(Request $request): Response
    {
        $result = $this->drService->verifyRestoreInIsolatedEnvironment();

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return back()->with('restore_result', $result);
    }
}
