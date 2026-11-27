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

final class OpenRouterProvider implements AiProviderInterface
{
    use FormatsListingPrompt;

    public const string PROVIDER_ID = 'openrouter';

    public const string BASE_URL = 'https://openrouter.ai/api/v1';

    public function getProviderId(): string
    {
        return self::PROVIDER_ID;
    }

    public function getProviderName(): string
    {
        return 'OpenRouter API';
    }

    public function getDefaultModel(): string
    {
        return 'meta-llama/llama-3.3-70b-instruct';
    }

    public function getAvailableModels(): array
    {
        return [
            [
                'id' => 'meta-llama/llama-3.3-70b-instruct:free',
                'name' => 'Llama 3.3 70B Instruct (Free Variant)',
                'context_window' => '128k tokens',
                'tier' => 'free_variant',
                'tier_label' => 'Free Variant ($0 / token)',
                'is_free' => true,
                'cost_warning' => null,
                'pricing' => [
                    'input_price_per_million' => 0.0,
                    'output_price_per_million' => 0.0,
                    'currency' => 'USD',
                    'unit' => '1M tokens',
                    'source' => 'OpenRouter Public API (https://openrouter.ai/models)',
                    'verified_at' => '2026-11-11',
                    'status' => 'verified',
                ],
                'quota' => [
                    'provider_allowance' => 'Zero-cost per token variant ($0 prompt, $0 completion).',
                    'account_quota_status' => 'not_exposed_via_api',
                    'notice' => 'Free model availability subject to provider capacity and OpenRouter rate limits.',
                ],
            ],
            [
                'id' => 'meta-llama/llama-3.3-70b-instruct',
                'name' => 'Llama 3.3 70B Instruct (Standard Paid)',
                'context_window' => '128k tokens',
                'tier' => 'paid',
                'tier_label' => 'Paid Model (~$0.12 / 1M prompt, $0.30 / 1M completion)',
                'is_free' => false,
                'cost_warning' => 'Cost Advisory: Paid model. Usage billed against OpenRouter account credits.',
                'pricing' => [
                    'input_price_per_million' => 0.12,
                    'output_price_per_million' => 0.30,
                    'currency' => 'USD',
                    'unit' => '1M tokens',
                    'source' => 'OpenRouter Public API (https://openrouter.ai/models)',
                    'verified_at' => '2026-11-11',
                    'status' => 'verified',
                ],
                'quota' => [
                    'provider_allowance' => 'Paid usage billed to account credit balance.',
                    'account_quota_status' => 'not_exposed_via_api',
                    'notice' => 'Requires positive OpenRouter account credit balance.',
                ],
            ],
            [
                'id' => 'google/gemini-2.0-flash-exp:free',
                'name' => 'Gemini 2.0 Flash Exp (Free Variant)',
                'context_window' => '1M tokens',
                'tier' => 'free_variant',
                'tier_label' => 'Free Variant ($0 / token)',
                'is_free' => true,
                'cost_warning' => null,
                'pricing' => [
                    'input_price_per_million' => 0.0,
                    'output_price_per_million' => 0.0,
                    'currency' => 'USD',
                    'unit' => '1M tokens',
                    'source' => 'OpenRouter Public API (https://openrouter.ai/models)',
                    'verified_at' => '2026-11-11',
                    'status' => 'verified',
                ],
                'quota' => [
                    'provider_allowance' => 'Zero-cost per token experimental variant ($0 prompt, $0 completion).',
                    'account_quota_status' => 'not_exposed_via_api',
                    'notice' => 'Subject to OpenRouter free variant rate limits and uptime.',
                ],
            ],
            [
                'id' => 'anthropic/claude-3.5-sonnet',
                'name' => 'Claude 3.5 Sonnet (Premium Intelligence)',
                'context_window' => '200k tokens',
                'tier' => 'paid',
                'tier_label' => 'Paid Model (~$3.00 / 1M prompt, $15.00 / 1M completion)',
                'is_free' => false,
                'cost_warning' => 'Cost Advisory: Premium pricing tier. Billed against OpenRouter credit balance.',
                'pricing' => [
                    'input_price_per_million' => 3.00,
                    'output_price_per_million' => 15.00,
                    'currency' => 'USD',
                    'unit' => '1M tokens',
                    'source' => 'OpenRouter Public API (https://openrouter.ai/models)',
                    'verified_at' => '2026-11-11',
                    'status' => 'verified',
                ],
                'quota' => [
                    'provider_allowance' => 'Pay-per-token model billed against OpenRouter account credits.',
                    'account_quota_status' => 'not_exposed_via_api',
                    'notice' => 'Requires adequate OpenRouter credit balance.',
                ],
            ],
            [
                'id' => 'openai/gpt-4o',
                'name' => 'GPT-4o (Multimodal Leader)',
                'context_window' => '128k tokens',
                'tier' => 'paid',
                'tier_label' => 'Paid Model (~$2.50 / 1M prompt, $10.00 / 1M completion)',
                'is_free' => false,
                'cost_warning' => 'Cost Advisory: Paid model. Billed against OpenRouter credit balance.',
                'pricing' => [
                    'input_price_per_million' => 2.50,
                    'output_price_per_million' => 10.00,
                    'currency' => 'USD',
                    'unit' => '1M tokens',
                    'source' => 'OpenRouter Public API (https://openrouter.ai/models)',
                    'verified_at' => '2026-11-11',
                    'status' => 'verified',
                ],
                'quota' => [
                    'provider_allowance' => 'Pay-per-token model billed against OpenRouter account credits.',
                    'account_quota_status' => 'not_exposed_via_api',
                    'notice' => 'Requires adequate OpenRouter credit balance.',
                ],
            ],
        ];
    }

    public function refreshModelCatalogue(?string $apiKey = null): array
    {
        try {
            $response = Http::timeout(6)
                ->withHeaders([
                    'HTTP-Referer' => 'https://ethioproperty.et',
                    'X-Title' => 'EthioProperty Real Estate Marketplace',
                ])
                ->get(self::BASE_URL.'/models');

            if (! $response->successful()) {
                return $this->getAvailableModels();
            }

            $raw = $response->json('data') ?? [];
            if (empty($raw)) {
                return $this->getAvailableModels();
            }

            $parsed = [];
            // Target key models from the large catalog
            $targetPrefixes = ['meta-llama/llama-3.3', 'google/gemini', 'anthropic/claude-3.5', 'openai/gpt-4o', 'mistralai/mistral'];

            foreach ($raw as $item) {
                $id = $item['id'] ?? '';
                $matchesTarget = false;
                foreach ($targetPrefixes as $prefix) {
                    if (str_starts_with($id, $prefix)) {
                        $matchesTarget = true;
                        break;
                    }
                }

                if (! $matchesTarget && ! str_ends_with($id, ':free')) {
                    continue;
                }

                $pricing = $item['pricing'] ?? [];
                $hasPricing = isset($pricing['prompt']) && isset($pricing['completion']);
                $promptPrice = $hasPricing ? (float) $pricing['prompt'] : null;
                $completionPrice = $hasPricing ? (float) $pricing['completion'] : null;

                // Only classify as free_variant if pricing metadata verifies 0 cost
                $isFree = $hasPricing && $promptPrice === 0.0 && $completionPrice === 0.0;
                $tier = $isFree ? 'free_variant' : ($hasPricing ? 'paid' : 'unverified');

                $contextWindow = isset($item['context_length'])
                    ? number_format($item['context_length'] / 1000).'k tokens'
                    : '128k tokens';

                $inputPerMillion = $hasPricing ? round($promptPrice * 1e6, 4) : null;
                $outputPerMillion = $hasPricing ? round($completionPrice * 1e6, 4) : null;

                $parsed[] = [
                    'id' => $id,
                    'name' => ($item['name'] ?? $id).($isFree ? ' (Free Variant)' : ''),
                    'context_window' => $contextWindow,
                    'tier' => $tier,
                    'tier_label' => $isFree
                        ? 'Free Variant ($0 / token)'
                        : ($hasPricing ? 'Paid Model (~$'.number_format($inputPerMillion, 2).' in / $'.number_format($outputPerMillion, 2).' out)' : 'Pricing Unverified'),
                    'is_free' => $isFree,
                    'cost_warning' => $isFree ? null : 'Cost Advisory: Paid model billed against OpenRouter account credits.',
                    'pricing' => [
                        'input_price_per_million' => $inputPerMillion,
                        'output_price_per_million' => $outputPerMillion,
                        'currency' => 'USD',
                        'unit' => '1M tokens',
                        'source' => 'OpenRouter Public API (https://openrouter.ai/models)',
                        'verified_at' => '2026-11-11',
                        'status' => $hasPricing ? 'verified' : 'unverified',
                    ],
                    'quota' => [
                        'provider_allowance' => $isFree ? 'Zero-cost per token routing variant' : 'Pay-per-token model',
                        'account_quota_status' => 'not_exposed_via_api',
                        'notice' => 'Usage governed by OpenRouter account credit balance and routing rules.',
                    ],
                ];

                if (count($parsed) >= 12) {
                    break;
                }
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
                ->withHeaders([
                    'HTTP-Referer' => 'https://ethioproperty.et',
                    'X-Title' => 'EthioProperty Real Estate Marketplace',
                ])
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
                    message: "Connection verified with OpenRouter ({$model}) in {$durationMs}ms.",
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
                    message: 'Authentication failed. Please verify your OpenRouter API key.',
                    durationMs: $durationMs,
                    model: $model,
                );
            }

            if ($status === 404 || str_contains(strtolower($apiErrorMsg), 'model') || str_contains(strtolower($apiErrorMsg), 'not found')) {
                return new AiConnectionTestResult(
                    success: false,
                    status: AiProviderConfiguration::STATUS_INVALID_MODEL,
                    message: "Model '{$model}' is invalid or not available on OpenRouter.",
                    durationMs: $durationMs,
                    model: $model,
                );
            }

            if ($status === 429) {
                return new AiConnectionTestResult(
                    success: false,
                    status: AiProviderConfiguration::STATUS_RATE_LIMITED,
                    message: 'OpenRouter quota or rate limit exceeded.',
                    durationMs: $durationMs,
                    model: $model,
                );
            }

            return new AiConnectionTestResult(
                success: false,
                status: AiProviderConfiguration::STATUS_FAILED,
                message: "OpenRouter API error (HTTP {$status}): {$apiErrorMsg}",
                durationMs: $durationMs,
                model: $model,
            );
        } catch (ConnectionException) {
            $durationMs = (int) round((hrtime(true) - $startTime) / 1e6);

            return new AiConnectionTestResult(
                success: false,
                status: AiProviderConfiguration::STATUS_TIMEOUT,
                message: 'Connection timed out while contacting OpenRouter API.',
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
                ->withHeaders([
                    'HTTP-Referer' => 'https://ethioproperty.et',
                    'X-Title' => 'EthioProperty Real Estate Marketplace',
                ])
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
                    errorMessage: "OpenRouter HTTP {$status}: {$err}",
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
                    errorMessage: 'OpenRouter returned an empty response text.',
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
                errorMessage: 'Request to OpenRouter API timed out: '.$e->getMessage(),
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
