<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domains\GovernmentIntegration\Models\GovernmentConnectorConfig;
use App\Domains\GovernmentIntegration\Models\GovernmentVerificationLog;
use App\Domains\GovernmentIntegration\Services\GovernmentConnectorManager;
use App\Domains\Verification\Models\Verification;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final class GovernmentGatewayAdminController extends Controller
{
    public function __construct(
        private GovernmentConnectorManager $manager
    ) {}

    public function index(): View
    {
        $connectors = [];
        foreach (GovernmentConnectorConfig::CONNECTORS as $identifier) {
            $config = $this->manager->getOrCreateConfig($identifier);
            $connectors[$identifier] = $config;
        }

        $recentLogs = GovernmentVerificationLog::query()
            ->with('requestingUser')
            ->orderByDesc('id')
            ->limit(15)
            ->get();

        $pendingManualTasksCount = Verification::query()
            ->where('evidence_type', 'government_gateway_fallback')
            ->where('status', 'pending')
            ->count();

        return view('admin.settings.government-gateway', [
            'connectors' => $connectors,
            'recentLogs' => $recentLogs,
            'pendingManualTasksCount' => $pendingManualTasksCount,
        ]);
    }

    public function toggle(Request $request, string $connector): Response
    {
        $config = $this->manager->getOrCreateConfig($connector);

        // Section 6.2: A connector can only be enabled if official authorization evidence has been recorded!
        if (! $config->is_enabled && ! $config->isAuthorized()) {
            if ($request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => "Cannot enable connector [{$connector}]: official government authorization evidence is missing.",
                ], 422);
            }

            return back()->with('error', "Cannot enable connector [{$connector}]: official government authorization evidence is missing.");
        }

        $config->is_enabled = ! $config->is_enabled;
        $config->save();

        $statusStr = $config->is_enabled ? 'enabled' : 'disabled';

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'is_enabled' => $config->is_enabled,
                'message' => "Connector [{$connector}] is now {$statusStr}.",
            ]);
        }

        return back()->with('success', "Connector [{$connector}] is now {$statusStr}.");
    }

    public function updateAuthorization(Request $request, string $connector): Response
    {
        $validated = $request->validate([
            'authorization_status' => 'required|string',
            'authorization_reference' => 'nullable|string|max:128',
            'authorized_by' => 'nullable|string|max:128',
            'api_endpoint_url' => 'nullable|url|max:512',
            'credentials' => 'nullable|string',
        ]);

        $config = $this->manager->getOrCreateConfig($connector);

        $config->authorization_status = $validated['authorization_status'];
        $config->authorization_reference = $validated['authorization_reference'] ?? null;
        $config->authorized_by = $validated['authorized_by'] ?? null;
        $config->authorized_at = $validated['authorization_status'] === 'authorized' ? now() : null;
        $config->api_endpoint_url = $validated['api_endpoint_url'] ?? null;

        if (! empty($validated['credentials'])) {
            $config->setCredentials($validated['credentials']);
        }

        $config->save();

        return back()->with('success', "Authorization settings for [{$connector}] updated successfully.");
    }

    public function verify(Request $request): Response
    {
        $validated = $request->validate([
            'connector_identifier' => 'required|string',
            'reference' => 'required|string|max:128',
            'is_simulation' => 'nullable|boolean',
        ]);

        $result = $this->manager->verifyReference($request->user(), $validated);

        if ($request->wantsJson()) {
            return response()->json($result);
        }

        return back()->with('verification_result', $result);
    }
}
