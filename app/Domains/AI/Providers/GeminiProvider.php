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

final class GeminiProvider implements AiProviderInterface
{
    use FormatsListingPrompt;

    public const string PROVIDER_ID = 'gemini';

    public const string BASE_URL = 'https://generativelanguage.googleapis.com/v1beta';

    public function getProviderId(): string
    {
        return self::PROVIDER_ID;
    }

    public function getProviderName(): string
    {
        return 'Google Gemini API';
    }

    public function getDefaultModel(): string
    {
        return 'gemini-2.0-flash';
    }

    public function getAvailableModels(): array
    {
        return [
            [
                'id' => 'gemini-2.0-flash',
                'name' => 'Gemini 2.0 Flash (Recommended)',
                'context_window' => '1M tokens',
                'tier' => 'free_tier',
                'tier_label' => 'Free Tier available • Paid pay-as-you-go',
                'is_free' => true,
                'cost_warning' => null,
                'pricing' => [
                    'input_price_per_million' => 0.10,
                    'output_price_per_million' => 0.40,
                    'currency' => 'USD',
                    'unit' => '1M tokens',
                    'source' => 'Google AI Studio Pricing',
                    'verified_at' => '2026-11-11',
                    'status' => 'verified',
                ],
                'quota' => [
                    'provider_allowance' => 'Free Tier available for eligible accounts; pay-as-you-go billing above tier.',
                    'account_quota_status' => 'not_exposed_via_api',
                    'notice' => 'Model-specific usage limits apply. Account quota is not exposed via API — inspect Google AI Studio Console for assigned limits.',
                ],
            ],
            [
                'id' => 'gemini-1.5-flash',
                'name' => 'Gemini 1.5 Flash (Fast & Efficient)',
                'context_window' => '1M tokens',
                'tier' => 'free_tier',
                'tier_label' => 'Free Tier available • Paid pay-as-you-go',
                'is_free' => true,
                'cost_warning' => null,
                'pricing' => [
                    'input_price_per_million' => 0.075,
                    'output_price_per_million' => 0.30,
                    'currency' => 'USD',
                    'unit' => '1M tokens',
                    'source' => 'Google AI Studio Pricing',
                    'verified_at' => '2026-11-11',
                    'status' => 'verified',
                ],
                'quota' => [
                    'provider_allowance' => 'Free Tier available for eligible accounts.',
                    'account_quota_status' => 'not_exposed_via_api',
                    'notice' => 'Model-specific usage limits apply. Account quota is not exposed via API.',
                ],
            ],
            [
                'id' => 'gemini-1.5-pro',
                'name' => 'Gemini 1.5 Pro (High Reasoning)',
                'context_window' => '2M tokens',
                'tier' => 'paid',
                'tier_label' => 'Paid Model (AI Studio Pay-as-you-go)',
                'is_free' => false,
                'cost_warning' => 'Cost Advisory: High-reasoning model with higher token costs.',
                'pricing' => [
                    'input_price_per_million' => 1.25,
                    'output_price_per_million' => 5.00,
                    'currency' => 'USD',
                    'unit' => '1M tokens',
                    'source' => 'Google AI Studio Pricing',
                    'verified_at' => '2026-11-11',
                    'status' => 'verified',
                ],
                'quota' => [
                    'provider_allowance' => 'Tiered allocation with strict rate limits.',
                    'account_quota_status' => 'not_exposed_via_api',
                    'notice' => 'High-reasoning model with paid billing per million tokens.',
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
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                ])
                ->get(self::BASE_URL.'/models');

            if (! $response->successful()) {
                return $this->getAvailableModels();
            }

            $rawModels = $response->json('models') ?? [];
            $parsed = [];

            foreach ($rawModels as $item) {
                $name = $item['name'] ?? '';
                $methods = $item['supportedGenerationMethods'] ?? [];
                if (! in_array('generateContent', $methods, true)) {
                    continue;
                }

                $id = str_starts_with($name, 'models/') ? substr($name, 7) : $name;

                // Filter out non-chat / specialized embedding models
                if (str_contains($id, 'embedding') || str_contains($id, 'aqa') || str_contains($id, 'imagen')) {
                    continue;
                }

                $isPro = str_contains($id, 'pro');
                $isRecommended = $id === 'gemini-2.0-flash';
                $inputLimit = isset($item['inputTokenLimit']) ? number_format($item['inputTokenLimit'] / 1000).'k tokens' : '1M tokens';

                $knownPricing = match ($id) {
                    'gemini-2.0-flash' => ['input' => 0.10, 'output' => 0.40],
                    'gemini-1.5-flash' => ['input' => 0.075, 'output' => 0.30],
                    'gemini-1.5-pro' => ['input' => 1.25, 'output' => 5.00],
                    default => null,
                };

                $parsed[] = [
                    'id' => $id,
                    'name' => ($item['displayName'] ?? $id).($isRecommended ? ' (Recommended)' : ''),
                    'context_window' => $inputLimit,
                    'tier' => $isPro ? 'paid' : 'free_tier',
                    'tier_label' => $isPro
                        ? 'Paid Model (AI Studio Pay-as-you-go)'
                        : 'Free Tier available',
                    'is_free' => ! $isPro,
                    'cost_warning' => $isPro ? 'Cost Advisory: High-reasoning model with higher token costs.' : null,
                    'pricing' => [
                        'input_price_per_million' => $knownPricing['input'] ?? null,
                        'output_price_per_million' => $knownPricing['output'] ?? null,
                        'currency' => 'USD',
                        'unit' => '1M tokens',
                        'source' => 'Google AI Studio Pricing',
                        'verified_at' => '2026-11-11',
                        'status' => $knownPricing ? 'verified' : 'unverified',
                    ],
                    'quota' => [
                        'provider_allowance' => $isPro ? 'Paid tier allowance' : 'Free tier allowance available on AI Studio',
                        'account_quota_status' => 'not_exposed_via_api',
                        'notice' => 'Account quota is not exposed via API — inspect Google AI Studio Console for assigned limits.',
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
        $url = self::BASE_URL."/models/{$model}:generateContent";

        try {
            $response = Http::timeout(10)
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post($url, [
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [['text' => 'ping']],
                        ],
                    ],
                    'generationConfig' => [
                        'maxOutputTokens' => 5,
                    ],
                ]);

            $durationMs = (int) round((hrtime(true) - $startTime) / 1e6);

            if ($response->successful()) {
                return new AiConnectionTestResult(
                    success: true,
                    status: AiProviderConfiguration::STATUS_CONNECTED,
                    message: "Connection verified with Gemini API ({$model}) in {$durationMs}ms.",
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
                    message: 'Authentication failed. Please verify your Google Gemini API key.',
                    durationMs: $durationMs,
                    model: $model,
                );
            }

            if ($status === 404 || str_contains(strtolower($apiErrorMsg), 'not found') || str_contains(strtolower($apiErrorMsg), 'model')) {
                return new AiConnectionTestResult(
                    success: false,
                    status: AiProviderConfiguration::STATUS_INVALID_MODEL,
                    message: "Model '{$model}' is invalid or not available with this key.",
                    durationMs: $durationMs,
                    model: $model,
                );
            }

            if ($status === 429) {
                return new AiConnectionTestResult(
                    success: false,
                    status: AiProviderConfiguration::STATUS_RATE_LIMITED,
                    message: 'Google Gemini quota or rate limit exceeded.',
                    durationMs: $durationMs,
                    model: $model,
                );
            }

            return new AiConnectionTestResult(
                success: false,
                status: AiProviderConfiguration::STATUS_FAILED,
                message: "Gemini API error (HTTP {$status}): {$apiErrorMsg}",
                durationMs: $durationMs,
                model: $model,
            );
        } catch (ConnectionException) {
            $durationMs = (int) round((hrtime(true) - $startTime) / 1e6);

            return new AiConnectionTestResult(
                success: false,
                status: AiProviderConfiguration::STATUS_TIMEOUT,
                message: 'Connection timed out while contacting Google Gemini API.',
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
        $url = self::BASE_URL."/models/{$model}:generateContent";

        $systemInstruction = $this->buildSystemInstruction($locale);
        $userPrompt = $this->buildUserPrompt($attributes, $locale);

        try {
            $response = Http::timeout(15)
                ->withHeaders([
                    'x-goog-api-key' => $apiKey,
                    'Content-Type' => 'application/json',
                ])
                ->post($url, [
                    'system_instruction' => [
                        'parts' => [['text' => $systemInstruction]],
                    ],
                    'contents' => [
                        [
                            'role' => 'user',
                            'parts' => [['text' => $userPrompt]],
                        ],
                    ],
                    'generationConfig' => [
                        'temperature' => 0.7,
                        'maxOutputTokens' => 800,
                    ],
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
                    errorMessage: "Gemini HTTP {$status}: {$err}",
                );
            }

            $json = $response->json();
            $text = $json['candidates'][0]['content']['parts'][0]['text'] ?? null;
            $usage = $json['usageMetadata'] ?? [];

            if (empty($text)) {
                return new AiGenerationResult(
                    success: false,
                    providerId: self::PROVIDER_ID,
                    model: $model,
                    durationMs: $durationMs,
                    errorType: 'empty_response',
                    errorMessage: 'Gemini returned an empty candidate text.',
                );
            }

            return new AiGenerationResult(
                success: true,
                providerId: self::PROVIDER_ID,
                model: $model,
                content: trim($text),
                promptTokens: $usage['promptTokenCount'] ?? null,
                completionTokens: $usage['candidatesTokenCount'] ?? null,
                totalTokens: $usage['totalTokenCount'] ?? null,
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
                errorMessage: 'Request to Gemini API timed out: '.$e->getMessage(),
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
