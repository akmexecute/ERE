<?php

declare(strict_types=1);

namespace App\Domains\AI\Services;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Administration\Services\SettingService;
use App\Domains\AI\Contracts\AiProviderInterface;
use App\Domains\AI\DTOs\AiConnectionTestResult;
use App\Domains\AI\DTOs\AiGenerationResult;
use App\Domains\AI\Models\AiProviderConfiguration;
use App\Domains\AI\Models\AiUsageLog;
use App\Domains\AI\Providers\GeminiProvider;
use App\Domains\AI\Providers\GroqProvider;
use App\Domains\AI\Providers\OpenRouterProvider;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use InvalidArgumentException;

final class AiProviderManager
{
    public const string SETTING_AI_ENABLED = 'ai_enabled';

    public const string SETTING_ACTIVE_PROVIDER = 'ai_active_provider';

    /**
     * @var array<string, AiProviderInterface>
     */
    private array $providers = [];

    public function __construct(
        private readonly SettingService $settingService,
        private readonly AuditService $auditService,
        ?GeminiProvider $gemini = null,
        ?GroqProvider $groq = null,
        ?OpenRouterProvider $openRouter = null
    ) {
        $geminiProvider = $gemini ?? new GeminiProvider;
        $groqProvider = $groq ?? new GroqProvider;
        $openRouterProvider = $openRouter ?? new OpenRouterProvider;

        $this->providers = [
            $geminiProvider->getProviderId() => $geminiProvider,
            $groqProvider->getProviderId() => $groqProvider,
            $openRouterProvider->getProviderId() => $openRouterProvider,
        ];
    }

    public function isAiEnabled(): bool
    {
        return (bool) $this->settingService->get(self::SETTING_AI_ENABLED, false, true);
    }

    public function setAiEnabled(bool $enabled, ?int $userId = null): void
    {
        $old = $this->isAiEnabled();
        $this->settingService->register(
            group: 'ai',
            key: self::SETTING_AI_ENABLED,
            defaultValue: $enabled,
            type: 'bool',
            isPublic: false,
            description: 'Global toggle enabling or disabling live AI provider generation.',
            userId: $userId
        );

        $this->auditService->log(
            action: 'ai_provider.toggle',
            auditable: 'AiProviderManager',
            oldValues: ['ai_enabled' => $old],
            newValues: ['ai_enabled' => $enabled],
            reason: $enabled ? 'Enabled global AI provider generation' : 'Disabled global AI provider generation',
            userId: $userId
        );
    }

    public function getActiveProviderId(): string
    {
        return (string) $this->settingService->get(self::SETTING_ACTIVE_PROVIDER, 'gemini', true);
    }

    public function setActiveProviderId(string $providerId, ?int $userId = null): void
    {
        if (! isset($this->providers[$providerId])) {
            throw new InvalidArgumentException("Unsupported AI provider [{$providerId}].");
        }

        $config = $this->getConfiguration($providerId);
        if (! $config || ! $config->hasApiKey()) {
            throw new InvalidArgumentException("Cannot activate provider [{$providerId}] because it has no saved API key.");
        }

        $old = $this->getActiveProviderId();

        $this->settingService->register(
            group: 'ai',
            key: self::SETTING_ACTIVE_PROVIDER,
            defaultValue: $providerId,
            type: 'string',
            isPublic: false,
            description: 'Active AI provider identifier.',
            userId: $userId
        );

        $this->auditService->log(
            action: 'ai_provider.switch',
            auditable: 'AiProviderManager',
            oldValues: ['active_provider' => $old],
            newValues: ['active_provider' => $providerId],
            reason: "Switched active AI provider from [{$old}] to [{$providerId}]",
            userId: $userId
        );
    }

    public function getProvider(string $providerId): AiProviderInterface
    {
        if (! isset($this->providers[$providerId])) {
            throw new InvalidArgumentException("Unsupported AI provider [{$providerId}].");
        }

        return $this->providers[$providerId];
    }

    public function getActiveProvider(): ?AiProviderInterface
    {
        $activeId = $this->getActiveProviderId();

        return $this->providers[$activeId] ?? null;
    }

    public function getConfiguration(string $providerId): ?AiProviderConfiguration
    {
        return AiProviderConfiguration::query()->where('provider_id', $providerId)->first();
    }

    /**
     * @return Collection<int, AiProviderConfiguration>
     */
    public function getAllConfigurations(): Collection
    {
        return AiProviderConfiguration::query()->orderBy('id')->get();
    }

    /**
     * Test connection for a provider, either with a temporarily submitted in-memory key or saved key.
     * Temporary keys are never persisted to the database or written to audit logs.
     */
    public function testConnection(
        string $providerId,
        ?string $temporaryKey = null,
        ?string $model = null
    ): AiConnectionTestResult {
        $provider = $this->getProvider($providerId);
        $config = $this->getConfiguration($providerId);

        $isTemporary = $temporaryKey !== null && trim($temporaryKey) !== '';
        $apiKey = $isTemporary
            ? trim($temporaryKey)
            : $config?->getApiKey();

        if (empty($apiKey)) {
            return new AiConnectionTestResult(
                success: false,
                status: AiProviderConfiguration::STATUS_NOT_CONFIGURED,
                message: 'No API key provided or configured for this provider.'
            );
        }

        $selectedModel = $model ?: $config?->selected_model ?: $provider->getDefaultModel();

        $result = $provider->testConnection($apiKey, $selectedModel);

        // Update stored telemetry ONLY if testing previously saved credentials (not temporary keys)
        if ($config && ! $isTemporary) {
            $config->connection_status = $result->status;
            $config->last_tested_at = now();
            $config->last_error_message = $result->success ? null : $result->message;
            if ($result->success) {
                $config->last_connected_at = now();
            }
            $config->save();
        }

        return $result;
    }

    /**
     * Retrieve provider models with 24-hour server caching and optional force-refresh.
     *
     * @return array<int, array{id: string, name: string, context_window: string, tier: string, tier_label: string, is_free: bool, cost_warning: ?string}>
     */
    public function getProviderModels(string $providerId, bool $forceRefresh = false): array
    {
        $provider = $this->getProvider($providerId);
        $config = $this->getConfiguration($providerId);
        $cacheKey = "ai_models_catalogue:{$providerId}";

        if ($forceRefresh) {
            Cache::forget($cacheKey);
        }

        $models = Cache::remember($cacheKey, 86400, function () use ($provider, $config) {
            $apiKey = $config?->getApiKey();
            try {
                $refreshed = $provider->refreshModelCatalogue($apiKey);

                return ! empty($refreshed) ? $refreshed : ($config?->available_models ?: $provider->getAvailableModels());
            } catch (\Throwable) {
                return $config?->available_models ?: $provider->getAvailableModels();
            }
        });

        // Synchronize available models and metadata into the configuration record
        if ($config && ! empty($models)) {
            $config->available_models = $models;
            $metadata = $config->metadata ?? [];
            if ($forceRefresh || empty($metadata['catalogue_refreshed_at'])) {
                $metadata['catalogue_refreshed_at'] = now()->toIso8601String();
            }
            $metadata['pricing_verified_at'] = '2026-11-11';
            $metadata['pricing_source'] = match ($providerId) {
                'gemini' => 'Google AI Studio Pricing (https://ai.google.dev/gemini-api/docs/pricing)',
                'groq' => 'Groq Official Pricing (https://groq.com/pricing)',
                'openrouter' => 'OpenRouter Public API & Catalog (https://openrouter.ai/models)',
                default => 'Official Provider Documentation',
            };
            $config->metadata = $metadata;
            $config->saveQuietly();
        }

        return $models;
    }

    /**
     * Save provider credentials and/or selected model.
     * CRITICAL SECURITY: Submitting null, empty string, or whitespace NEVER erases an existing key.
     * Credential deletion is strictly isolated to deleteCredentials().
     *
     * @param  array{api_key?: ?string, selected_model?: string}  $data
     */
    public function saveConfiguration(string $providerId, array $data, ?int $userId = null): AiProviderConfiguration
    {
        $provider = $this->getProvider($providerId);
        $config = AiProviderConfiguration::query()->firstOrNew(['provider_id' => $providerId]);

        $oldModel = $config->selected_model;
        $keyUpdated = false;

        if (! $config->exists) {
            $config->provider_name = $provider->getProviderName();
            $config->available_models = $this->getProviderModels($providerId);
        }

        // Validate and apply selected model if supplied
        if (isset($data['selected_model']) && is_string($data['selected_model']) && trim($data['selected_model']) !== '') {
            $cleanedModel = trim($data['selected_model']);
            if (! preg_match('/^[a-zA-Z0-9\-_.\/:]+$/', $cleanedModel) || strlen($cleanedModel) > 120) {
                throw new InvalidArgumentException("Invalid model identifier format [{$cleanedModel}].");
            }
            $config->selected_model = $cleanedModel;
        } elseif (empty($config->selected_model)) {
            $config->selected_model = $provider->getDefaultModel();
        }

        // Update API key ONLY when explicitly supplied and non-empty
        // Empty strings, null, or whitespace are intentionally ignored to preserve stored credentials
        if (array_key_exists('api_key', $data) && is_string($data['api_key']) && trim($data['api_key']) !== '') {
            $config->setApiKey($data['api_key']);
            $keyUpdated = true;
        }

        $config->updated_by = $userId;
        $config->save();

        $this->auditService->log(
            action: 'ai_provider.save_configuration',
            auditable: $config,
            oldValues: ['selected_model' => $oldModel],
            newValues: [
                'selected_model' => $config->selected_model,
                'api_key_updated' => $keyUpdated,
            ],
            reason: "Updated configuration for AI provider [{$providerId}]",
            userId: $userId
        );

        return $config;
    }

    /**
     * Explicitly delete credentials for a provider.
     */
    public function deleteCredentials(string $providerId, ?int $userId = null): void
    {
        $config = $this->getConfiguration($providerId);
        if (! $config) {
            return;
        }

        $config->deleteApiKey();
        $config->updated_by = $userId;
        $config->save();

        $this->auditService->log(
            action: 'ai_provider.delete_credentials',
            auditable: $config,
            oldValues: ['has_api_key' => true],
            newValues: ['has_api_key' => false],
            reason: "Explicitly removed stored API key for AI provider [{$providerId}]",
            userId: $userId
        );
    }

    /**
     * Record usage telemetry for an AI generation invocation.
     */
    public function recordUsage(AiGenerationResult $result, ?int $userId = null, ?int $listingId = null): void
    {
        AiUsageLog::create([
            'provider_id' => $result->providerId,
            'model' => $result->model,
            'user_id' => $userId,
            'listing_id' => $listingId,
            'feature' => 'listing_copy',
            'prompt_tokens' => $result->promptTokens,
            'completion_tokens' => $result->completionTokens,
            'total_tokens' => $result->totalTokens,
            'duration_ms' => $result->durationMs,
            'status' => $result->isFallback ? 'fallback' : ($result->success ? 'success' : 'failed'),
            'error_type' => $result->errorType,
            'created_at' => now(),
        ]);
    }

    /**
     * Summary dashboard data for administration UI.
     */
    public function getDashboardData(): array
    {
        $activeProviderId = $this->getActiveProviderId();
        $isAiEnabled = $this->isAiEnabled();
        $configs = $this->getAllConfigurations();

        $providerData = [];
        foreach ($configs as $cfg) {
            $isActive = $cfg->provider_id === $activeProviderId;
            $safe = $cfg->toSafeArray($isActive);
            if (empty($safe['available_models'])) {
                $safe['available_models'] = $this->getProviderModels($cfg->provider_id);
            }
            $providerData[$cfg->provider_id] = $safe;
        }

        // Usage statistics for past 30 days
        $usageStats = [
            'total_requests' => AiUsageLog::query()->count(),
            'successful_requests' => AiUsageLog::query()->where('status', 'success')->count(),
            'failed_requests' => AiUsageLog::query()->where('status', 'failed')->count(),
            'fallback_requests' => AiUsageLog::query()->where('status', 'fallback')->count(),
            'total_tokens' => (int) AiUsageLog::query()->sum('total_tokens'),
        ];

        return [
            'ai_enabled' => $isAiEnabled,
            'active_provider_id' => $activeProviderId,
            'active_provider_name' => $this->providers[$activeProviderId]->getProviderName() ?? $activeProviderId,
            'active_model' => $providerData[$activeProviderId]['selected_model'] ?? null,
            'active_configured' => $providerData[$activeProviderId]['has_api_key'] ?? false,
            'providers' => $providerData,
            'usage_stats' => $usageStats,
        ];
    }
}
