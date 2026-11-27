<?php

declare(strict_types=1);

namespace App\Domains\GovernmentIntegration\Connectors;

use App\Domains\GovernmentIntegration\Contracts\GovernmentConnectorInterface;
use App\Domains\GovernmentIntegration\Models\GovernmentConnectorConfig;
use Illuminate\Support\Facades\Http;

final class FaydaConnector implements GovernmentConnectorInterface
{
    public const string IDENTIFIER = 'fayda_national_id';

    public function getIdentifier(): string
    {
        return self::IDENTIFIER;
    }

    public function getAgencyNameEn(): string
    {
        return 'National ID Program of Ethiopia (Fayda / NIDP)';
    }

    public function getAgencyNameAm(): string
    {
        return 'የኢትዮጵያ ብሔራዊ መታወቂያ ፕሮግራም (ፋይዳ)';
    }

    public function verify(GovernmentConnectorConfig $config, array $parameters): array
    {
        $faydaId = (string) ($parameters['fayda_id'] ?? $parameters['reference'] ?? '');
        $endpoint = $config->api_endpoint_url;
        $timeout = $config->timeout_seconds ?: 10;
        $apiKey = $config->getCredentials();

        $start = microtime(true);
        try {
            $response = Http::timeout($timeout)
                ->withHeaders([
                    'Authorization' => "Bearer {$apiKey}",
                    'Accept' => 'application/json',
                    'X-Client-ID' => 'ethioproperty-gateway',
                ])
                ->post($endpoint, [
                    'fayda_id' => $faydaId,
                    'consent_obtained' => true,
                ]);

            $latency = (int) round((microtime(true) - $start) * 1000);
            $status = $response->status();

            if ($response->successful()) {
                $body = $response->json() ?? [];
                $isMatch = ($body['status'] ?? '') === 'verified' || ($body['verified'] ?? false) === true;

                return [
                    'success' => true,
                    'status' => $isMatch ? 'verified_api' : 'mismatch',
                    'verified' => $isMatch,
                    'external_reference' => $faydaId,
                    'message' => $isMatch ? 'Fayda National ID verified with NIDP registry.' : 'Fayda ID verification mismatch.',
                    'data' => [
                        'status' => $body['status'] ?? 'unknown',
                        'registry_timestamp' => $body['timestamp'] ?? now()->toIso8601String(),
                    ],
                    'http_status' => $status,
                    'latency_ms' => $latency,
                ];
            }

            return [
                'success' => false,
                'status' => $status === 401 ? 'auth_error' : 'api_error',
                'verified' => false,
                'external_reference' => $faydaId,
                'message' => 'NIDP Fayda API error: HTTP '.$status,
                'data' => [],
                'http_status' => $status,
                'latency_ms' => $latency,
            ];
        } catch (\Throwable $e) {
            $latency = (int) round((microtime(true) - $start) * 1000);

            return [
                'success' => false,
                'status' => str_contains($e->getMessage(), 'timed out') ? 'timeout' : 'connection_failed',
                'verified' => false,
                'external_reference' => $faydaId,
                'message' => 'NIDP Fayda gateway connection error: '.$e->getMessage(),
                'data' => [],
                'http_status' => 504,
                'latency_ms' => $latency,
            ];
        }
    }
}
