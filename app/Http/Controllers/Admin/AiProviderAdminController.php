<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domains\AI\Models\AiUsageLog;
use App\Domains\AI\Services\AiListingCopyService;
use App\Domains\AI\Services\AiProviderManager;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;

final class AiProviderAdminController extends Controller
{
    public function __construct(
        private readonly AiProviderManager $providerManager
    ) {}

    /**
     * Display the centralized AI Provider management dashboard.
     */
    public function index(Request $request): View
    {
        $dashboardData = $this->providerManager->getDashboardData();

        $recentLogs = AiUsageLog::query()
            ->latest('id')
            ->limit(15)
            ->get();

        return view('admin.settings.ai-providers', [
            'data' => $dashboardData,
            'recentLogs' => $recentLogs,
            'activeNav' => 'admin_ai_providers',
        ]);
    }

    /**
     * Toggle the global AI generation feature ON or OFF.
     */
    public function toggle(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'enabled' => ['required', 'boolean'],
        ]);

        $enabled = (bool) $validated['enabled'];
        $this->providerManager->setAiEnabled($enabled, $request->user()?->id);

        $message = $enabled
            ? __('AI generation has been turned ON globally. Supported modules will query configured active providers.')
            : __('AI generation has been turned OFF globally. Modules will use deterministic fallback templates.');

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'ai_enabled' => $enabled,
                'message' => $message,
            ]);
        }

        return back()->with('status', $message);
    }

    /**
     * Switch the currently active AI provider.
     */
    public function switchActive(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'provider_id' => ['required', 'string', 'in:gemini,groq,openrouter'],
        ]);

        $providerId = $validated['provider_id'];

        try {
            $this->providerManager->setActiveProviderId($providerId, $request->user()?->id);
        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withErrors(['provider_id' => $e->getMessage()]);
        }

        $message = __('Active AI provider successfully switched to [:provider].', ['provider' => ucfirst($providerId)]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'active_provider_id' => $providerId,
                'message' => $message,
            ]);
        }

        return back()->with('status', $message);
    }

    /**
     * Save API credentials and/or selected model for a given provider.
     * Preserves existing encrypted key when no new key is submitted.
     */
    public function updateProvider(Request $request, string $providerId): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'api_key' => ['nullable', 'string', 'max:500'],
            'selected_model' => ['nullable', 'string', 'max:120', 'regex:/^[a-zA-Z0-9\-_.\/:]+$/'],
        ]);

        try {
            $config = $this->providerManager->saveConfiguration(
                $providerId,
                [
                    'api_key' => $validated['api_key'] ?? null,
                    'selected_model' => $validated['selected_model'] ?? null,
                ],
                $request->user()?->id
            );
        } catch (InvalidArgumentException $e) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return back()->withErrors(['api_key' => $e->getMessage()]);
        }

        $isActive = $config->provider_id === $this->providerManager->getActiveProviderId();
        $safeData = $config->toSafeArray($isActive);

        $message = __('Settings for [:provider] saved successfully.', ['provider' => $config->provider_name]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'provider' => $safeData,
                'message' => $message,
            ]);
        }

        return back()->with('status', $message);
    }

    /**
     * Execute a live connection test to verify API key validity without saving or leaking secrets.
     */
    public function testConnection(Request $request, string $providerId): JsonResponse
    {
        $validated = $request->validate([
            'api_key' => ['nullable', 'string', 'max:500'],
            'model' => ['nullable', 'string', 'max:120'],
        ]);

        try {
            $result = $this->providerManager->testConnection(
                $providerId,
                $validated['api_key'] ?? null,
                $validated['model'] ?? null
            );

            return response()->json([
                'success' => $result->success,
                'status' => $result->status,
                'message' => $result->message,
                'duration_ms' => $result->durationMs,
                'model' => $result->model,
                'tested_at' => now()->toIso8601String(),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'status' => 'failed',
                'message' => 'Connection test failed: '.$e->getMessage(),
                'duration_ms' => 0,
                'model' => $validated['model'] ?? null,
                'tested_at' => now()->toIso8601String(),
            ], 500);
        }
    }

    /**
     * Remove the stored API key for a provider.
     */
    public function deleteCredentials(Request $request, string $providerId): JsonResponse|RedirectResponse
    {
        $this->providerManager->deleteCredentials($providerId, $request->user()?->id);

        $message = __('API credentials for [:provider] have been securely deleted.', ['provider' => ucfirst($providerId)]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'provider_id' => $providerId,
                'message' => $message,
            ]);
        }

        return back()->with('status', $message);
    }

    /**
     * Refresh the model catalogue dynamically from the upstream provider.
     */
    public function refreshModels(Request $request, string $providerId): JsonResponse
    {
        try {
            $models = $this->providerManager->getProviderModels($providerId, forceRefresh: true);

            return response()->json([
                'success' => true,
                'provider_id' => $providerId,
                'models' => $models,
                'message' => __('Model catalogue for [:provider] refreshed successfully.', [
                    'provider' => ucfirst($providerId),
                ]),
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to refresh model catalogue: '.$e->getMessage(),
            ], 500);
        }
    }

    /**
     * Run a live sample listing generation test from the admin interface.
     */
    public function testGeneration(Request $request, AiListingCopyService $copyService): JsonResponse
    {
        $validated = $request->validate([
            'locale' => ['nullable', 'string', 'in:en,am,om'],
            'property_type' => ['nullable', 'string', 'max:100'],
            'transaction_mode' => ['nullable', 'string', 'in:sale,rent'],
            'city' => ['nullable', 'string', 'max:100'],
            'subcity' => ['nullable', 'string', 'max:100'],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:20'],
            'area_sqm' => ['nullable', 'numeric', 'min:0'],
            'price_etb' => ['nullable', 'numeric', 'min:0'],
            'condition' => ['nullable', 'string'],
            'has_generator' => ['nullable', 'boolean'],
            'has_solar' => ['nullable', 'boolean'],
            'reserve_water_tanker' => ['nullable', 'boolean'],
            'has_security' => ['nullable', 'boolean'],
            'parking_spaces' => ['nullable', 'integer', 'min:0'],
        ]);

        $locale = $validated['locale'] ?? 'en';
        $attributes = array_merge([
            'property_type' => 'Villa',
            'transaction_mode' => 'sale',
            'city' => 'Addis Ababa',
            'subcity' => 'Bole',
            'bedrooms' => 4,
            'bathrooms' => 3,
            'area_sqm' => 280.0,
            'price_etb' => 24000000.0,
            'condition' => 'excellent',
            'has_generator' => true,
            'has_solar' => true,
            'reserve_water_tanker' => true,
            'has_security' => true,
            'parking_spaces' => 2,
        ], array_filter($validated, fn ($val) => $val !== null));

        $detailed = $copyService->generateDetailed($attributes, $locale, $request->user()?->id);

        return response()->json([
            'success' => true,
            'locale' => $locale,
            'description' => $detailed['description'],
            'engine' => $detailed['engine'],
            'provider' => $detailed['provider'],
            'model' => $detailed['model'],
            'is_fallback' => $detailed['is_fallback'],
            'fallback_reason' => $detailed['fallback_reason'],
            'total_tokens' => $detailed['total_tokens'],
            'duration_ms' => $detailed['duration_ms'],
        ]);
    }
}
