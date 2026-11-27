<?php

declare(strict_types=1);

namespace App\Domains\AI\Providers;

use App\Domains\AI\Contracts\AiProviderInterface;
use App\Domains\AI\DTOs\AiConnectionTestResult;
use App\Domains\AI\DTOs\AiGenerationResult;
use App\Domains\AI\Models\AiProviderConfiguration;
use App\Domains\AI\Providers\Concerns\FormatsListingPrompt;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Throwable;

final class GroqProvider implements AiProviderInterface
{
    use FormatsListingPrompt;

    public const string PROVIDER_ID = 'groq';

    public const string BASE_URL = 'https://api.groq.com/openai/v1';

    public function getProviderId(): string
    {
        return self::PROVIDER_ID;
    }

    public function getProviderName(): string
    {
        return 'Groq API';
    }

    public function getDefaultModel(): string
    {
        return 'llama-3.3-70b-versatile';
    }

    public function getAvailableModels(): array
    {
        return [
            [
                'id' => 'llama-3.3-70b-versatile',
                'name' => 'Llama 3.3 70B Versatile (Recommended)',
                'context_window' => '128k tokens',
                'tier' => 'free_tier',
                'tier_label' => 'Free Developer Tier (Subject to account limits)',
                'is_free' => true,
                'cost_warning' => null,
                'pricing' => [
                    'input_price_per_million' => 0.59,
                    'output_price_per_million' => 0.79,
                    'currency' => 'USD',
                    'unit' => '1M tokens',
                    'source' => 'Groq Official Pricing (https://groq.com/pricing)',
                    'verified_at' => '2026-11-11',
                    'status' => 'verified',
                ],
                'quota' => [
                    'provider_allowance' => 'Free Developer Tier available for eligible accounts; on-demand billing above tier.',
                    'account_quota_status' => 'not_exposed_via_api',
                    'notice' => 'Model-specific usage limits apply. Account quota is not exposed via API — inspect Groq Console for assigned limits.',
                ],
            ],
            [
                'id' => 'llama-3.1-8b-instant',
                'name' => 'Llama 3.1 8B Instant (Ultra Fast)',
                'context_window' => '128k tokens',
                'tier' => 'free_tier',
                'tier_label' => 'Free Developer Tier (Subject to account limits)',
                'is_free' => true,
                'cost_warning' => null,
                'pricing' => [
                    'input_price_per_million' => 0.05,
                    'output_price_per_million' => 0.08,
                    'currency' => 'USD',
                    'unit' => '1M tokens',
                    'source' => 'Groq Official Pricing (https://groq.com/pricing)',
                    'verified_at' => '2026-11-11',
                    'status' => 'verified',
                ],
                'quota' => [
                    'provider_allowance' => 'Free Developer Tier available for eligible accounts.',
                    'account_quota_status' => 'not_exposed_via_api',
                    'notice' => 'Model-specific limits apply. Verify assigned quota in Groq Console.',
                ],
            ],
            [
                'id' => 'llama-3.2-3b-preview',
                'name' => 'Llama 3.2 3B Preview (Compact & Fast)',
                'context_window' => '128k tokens',
                'tier' => 'free_tier',
                'tier_label' => 'Free Developer Tier (Subject to account limits)',
                'is_free' => true,
                'cost_warning' => null,
                'pricing' => [
                    'input_price_per_million' => 0.06,
                    'output_price_per_million' => 0.06,
                    'currency' => 'USD',
                    'unit' => '1M tokens',
                    'source' => 'Groq Official Pricing (https://groq.com/pricing)',
                    'verified_at' => '2026-11-11',
                    'status' => 'verified',
                ],
                'quota' => [
                    'provider_allowance' => 'Free Developer Tier preview model.',
                    'account_quota_status' => 'not_exposed_via_api',
                    'notice' => 'Preview model subject to Groq evaluation rate limits.',
                ],
            ],
            [
                'id' => 'mixtral-8x7b-32768',
                'name' => 'Mixtral 8x7B (Legacy / Deprecated)',
                'context_window' => '32k tokens',
                'tier' => 'paid',
                'tier_label' => 'Legacy Model (Subject to Groq deprecation)',
                'is_free' => false,
                'cost_warning' => 'Notice: Mixtral 8x7B is deprecated on Groq and subject to removal.',
                'pricing' => [
                    'input_price_per_million' => 0.24,
                    'output_price_per_million' => 0.24,
                    'currency' => 'USD',
                    'unit' => '1M tokens',
                    'source' => 'Groq Official Pricing (https://groq.com/pricing)',
                    'verified_at' => '2026-11-11',
                    'status' => 'verified',
                ],
                'quota' => [
                    'provider_allowance' => 'Legacy model with restricted capacity.',
                    'account_quota_status' => 'not_exposed_via_api',
                    'notice' => 'May be unavailable or restricted. Check Groq Console.',
                ],
            ],
        ];
    }

    public function refreshModelCatalogue(?string $apiKey = null): array
    {
        if (empty($apiKey)) {
            return $this->getAvailableModels();
        }

        try {
            $response = Http::timeout(6)
                ->withToken($apiKey)
                ->get(self::BASE_URL.'/models');

            if (! $response->successful()) {
                return $this->getAvailableModels();
            }

            $raw = $response->json('data') ?? [];
            $parsed = [];

            foreach ($raw as $item) {
                $id = $item['id'] ?? '';
                if (empty($id) || str_contains($id, 'whisper') || str_contains($id, 'guard') || str_contains($id, 'tool')) {
                    continue;
                }

                $isLegacy = str_contains($id, 'mixtral');
                $isRecommended = $id === 'llama-3.3-70b-versatile';
                $contextWindow = isset($item['context_window']) ? number_format($item['context_window'] / 1000).'k tokens' : '128k tokens';

                $knownPricing = match ($id) {
                    'llama-3.3-70b-versatile' => ['input' => 0.59, 'output' => 0.79],
                    'llama-3.1-8b-instant' => ['input' => 0.05, 'output' => 0.08],
                    'llama-3.2-3b-preview' => ['input' => 0.06, 'output' => 0.06],
                    'mixtral-8x7b-32768' => ['input' => 0.24, 'output' => 0.24],
                    default => null,
                };

                $parsed[] = [
                    'id' => $id,
                    'name' => ($isLegacy ? "{$id} (Legacy / Deprecated)" : $id).($isRecommended ? ' (Recommended)' : ''),
                    'context_window' => $contextWindow,
                    'tier' => $isLegacy ? 'paid' : 'free_tier',
                    'tier_label' => $isLegacy ? 'Legacy Model' : 'Free Developer Tier (Subject to account limits)',
                    'is_free' => ! $isLegacy,
                    'cost_warning' => $isLegacy ? 'Notice: Legacy model subject to Groq deprecation schedule.' : null,
                    'pricing' => [
                        'input_price_per_million' => $knownPricing['input'] ?? null,
                        'output_price_per_million' => $knownPricing['output'] ?? null,
                        'currency' => 'USD',
                        'unit' => '1M tokens',
                        'source' => 'Groq Official Pricing (https://groq.com/pricing)',
                        'verified_at' => '2026-11-11',
                        'status' => $knownPricing ? 'verified' : 'unverified',
                    ],
                    'quota' => [
                        'provider_allowance' => $isLegacy ? 'Restricted / legacy access' : 'Free Developer Tier available',
                        'account_quota_status' => 'not_exposed_via_api',
                        'notice' => 'Account quota is not exposed via API — check Groq Console for assigned limits.',
                    ],
                ];
            }

            return ! empty($parsed) ? $parsed : $this->getAvailableModels();
        } catch (Throwable) {
            return $this->getAvailableModels();
        }
    }

    public function testConnection(string $apiKey, string $model): AiConnectionTestResult
    {
        $startTime = hrtime(true);
        $url = self::BASE_URL.'/chat/completions';

        try {
            $response = Http::timeout(10)
                ->withToken($apiKey)
                ->post($url, [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'user', 'content' => 'ping'],
                    ],
                    'max_tokens' => 1,
                ]);

            $durationMs = (int) round((hrtime(true) - $startTime) / 1e6);

            if ($response->successful()) {
                return new AiConnectionTestResult(
                    success: true,
                    status: AiProviderConfiguration::STATUS_CONNECTED,
                    message: "Connection verified with Groq API ({$model}) in {$durationMs}ms.",
                    durationMs: $durationMs,
                    model: $model,
                );
            }

            $status = $response->status();
            $body = $response->json() ?? [];
            $apiErrorMsg = $body['error']['message'] ?? $response->body();

            if ($status === 401 || $status === 403) {
                return new AiConnectionTestResult(
                    success: false,
                    status: AiProviderConfiguration::STATUS_AUTH_FAILED,
                    message: 'Authentication failed. Please verify your Groq API key.',
                    durationMs: $durationMs,
                    model: $model,
                );
            }

            if ($status === 404 || str_contains(strtolower($apiErrorMsg), 'model_not_found') || str_contains(strtolower($apiErrorMsg), 'model')) {
                return new AiConnectionTestResult(
                    success: false,
                    status: AiProviderConfiguration::STATUS_INVALID_MODEL,
                    message: "Model '{$model}' is invalid or not available on Groq.",
                    durationMs: $durationMs,
                    model: $model,
                );
            }

            if ($status === 429) {
                return new AiConnectionTestResult(
                    success: false,
                    status: AiProviderConfiguration::STATUS_RATE_LIMITED,
                    message: 'Groq quota or rate limit exceeded.',
                    durationMs: $durationMs,
                    model: $model,
                );
            }

            return new AiConnectionTestResult(
                success: false,
                status: AiProviderConfiguration::STATUS_FAILED,
                message: "Groq API error (HTTP {$status}): {$apiErrorMsg}",
                durationMs: $durationMs,
                model: $model,
            );
        } catch (ConnectionException) {
            $durationMs = (int) round((hrtime(true) - $startTime) / 1e6);

            return new AiConnectionTestResult(
                success: false,
                status: AiProviderConfiguration::STATUS_TIMEOUT,
                message: 'Connection timed out while contacting Groq API.',
                durationMs: $durationMs,
                model: $model,
            );
        } catch (Throwable $e) {
            $durationMs = (int) round((hrtime(true) - $startTime) / 1e6);

            return new AiConnectionTestResult(
                success: false,
                status: AiProviderConfiguration::STATUS_FAILED,
                message: 'Unexpected error: '.$e->getMessage(),
                durationMs: $durationMs,
                model: $model,
            );
        }
    }

    public function generateCopy(string $apiKey, string $model, array $attributes, string $locale = 'en'): AiGenerationResult
    {
        $startTime = hrtime(true);
        $url = self::BASE_URL.'/chat/completions';

        $systemInstruction = $this->buildSystemInstruction($locale);
        $userPrompt = $this->buildUserPrompt($attributes, $locale);

        try {
            $response = Http::timeout(15)
                ->withToken($apiKey)
                ->post($url, [
                    'model' => $model,
                    'messages' => [
                        ['role' => 'system', 'content' => $systemInstruction],
                        ['role' => 'user', 'content' => $userPrompt],
                    ],
                    'temperature' => 0.7,
                    'max_tokens' => 800,
                ]);

            $durationMs = (int) round((hrtime(true) - $startTime) / 1e6);

            if (! $response->successful()) {
                $status = $response->status();
                $err = $response->json()['error']['message'] ?? $response->body();

                return new AiGenerationResult(
                    success: false,
                    providerId: self::PROVIDER_ID,
                    model: $model,
                    durationMs: $durationMs,
                    errorType: $status === 429 ? 'rate_limited' : 'api_error',
                    errorMessage: "Groq HTTP {$status}: {$err}",
                );
            }

            $json = $response->json();
            $text = $json['choices'][0]['message']['content'] ?? null;
            $usage = $json['usage'] ?? [];

            if (empty($text)) {
                return new AiGenerationResult(
                    success: false,
                    providerId: self::PROVIDER_ID,
                    model: $model,
                    durationMs: $durationMs,
                    errorType: 'empty_response',
                    errorMessage: 'Groq returned an empty response text.',
                );
            }

            return new AiGenerationResult(
                success: true,
                providerId: self::PROVIDER_ID,
                model: $model,
                content: trim($text),
                promptTokens: $usage['prompt_tokens'] ?? null,
                completionTokens: $usage['completion_tokens'] ?? null,
                totalTokens: $usage['total_tokens'] ?? null,
                durationMs: $durationMs,
            );
        } catch (ConnectionException $e) {
            $durationMs = (int) round((hrtime(true) - $startTime) / 1e6);

            return new AiGenerationResult(
                success: false,
                providerId: self::PROVIDER_ID,
                model: $model,
                durationMs: $durationMs,
                errorType: 'timeout',
                errorMessage: 'Request to Groq API timed out: '.$e->getMessage(),
            );
        } catch (Throwable $e) {
            $durationMs = (int) round((hrtime(true) - $startTime) / 1e6);

            return new AiGenerationResult(
                success: false,
                providerId: self::PROVIDER_ID,
                model: $model,
                durationMs: $durationMs,
                errorType: 'exception',
                errorMessage: $e->getMessage(),
            );
        }
    }
}
