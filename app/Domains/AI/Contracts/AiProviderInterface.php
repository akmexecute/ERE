<?php

declare(strict_types=1);

namespace App\Domains\AI\Contracts;

use App\Domains\AI\DTOs\AiConnectionTestResult;
use App\Domains\AI\DTOs\AiGenerationResult;

interface AiProviderInterface
{
    /**
     * Unique system identifier (e.g. 'gemini', 'groq', 'openrouter').
     */
    public function getProviderId(): string;

    /**
     * Human-readable provider display name.
     */
    public function getProviderName(): string;

    /**
     * Default model identifier for this provider.
     */
    public function getDefaultModel(): string;

    /**
     * List of recommended models supported by this provider adapter with tier and cost metadata.
     *
     * @return array<int, array{id: string, name: string, context_window: string, tier: string, tier_label: string, is_free: bool, cost_warning: ?string}>
     */
    public function getAvailableModels(): array;

    /**
     * Refresh the model catalogue dynamically from the upstream provider API when possible,
     * falling back to the maintained curated catalogue if the API call fails or no API key is provided.
     *
     * @return array<int, array{id: string, name: string, context_window: string, tier: string, tier_label: string, is_free: bool, cost_warning: ?string}>
     */
    public function refreshModelCatalogue(?string $apiKey = null): array;

    /**
     * Execute a lightweight ping/test connection request using the given API key and model.
     * Must not log or leak the API key.
     */
    public function testConnection(string $apiKey, string $model): AiConnectionTestResult;

    /**
     * Generate marketing property copy strictly based on verified listing attributes.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function generateCopy(string $apiKey, string $model, array $attributes, string $locale = 'en'): AiGenerationResult;
}
