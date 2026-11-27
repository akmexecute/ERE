<?php

declare(strict_types=1);

namespace App\Domains\GovernmentIntegration\Connectors;

use App\Domains\GovernmentIntegration\Contracts\GovernmentConnectorInterface;
use App\Domains\GovernmentIntegration\Models\GovernmentConnectorConfig;
use Illuminate\Support\Facades\Http;

final class MorTinConnector implements GovernmentConnectorInterface
{
    public const string IDENTIFIER = 'mor_tin_registry';

    public function getIdentifier(): string
    {
        return self::IDENTIFIER;
    }

    public function getAgencyNameEn(): string
    {
        return 'Ministry of Revenues (MoR) — Tax Identification Registry';
    }

    public function getAgencyNameAm(): string
    {
        return 'የገቢዎች ሚኒስቴር — የግብር ከፋይ መለያ ቁጥር (TIN) ምዝገባ';
    }

    public function verify(GovernmentConnectorConfig $config, array $parameters): array
    {
        $tin = (string) ($parameters['tin'] ?? $parameters['reference'] ?? '');
        $endpoint = $config->api_endpoint_url;
        $timeout = $config->timeout_seconds ?: 10;
        $apiKey = $config->getCredentials();

        $start = microtime(true);
        try {
            $response = Http::timeout($timeout)
                ->withHeaders([
                    'Authorization' => "Bearer {$apiKey}",
                    'Accept' => 'application/json',
                ])
                ->post("{$endpoint}/tin/verify", ['tin' => $tin]);

            $latency = (int) round((microtime(true) - $start) * 1000);
            $status = $response->status();

            if ($response->successful()) {
                $body = $response->json() ?? [];
                $isMatch = ($body['status'] ?? '') === 'active' || ($body['valid'] ?? false) === true;

                return [
                    'success' => true,
                    'status' => $isMatch ? 'verified_api' : 'mismatch',
                    'verified' => $isMatch,
                    'external_reference' => $tin,
                    'message' => $isMatch ? 'TIN number is active and valid in MoR registry.' : 'TIN number is invalid or inactive.',
                    'data' => [
                        'taxpayer_type' => $body['type'] ?? 'individual',
                        'tax_center' => $body['center'] ?? null,
                    ],
                    'http_status' => $status,
                    'latency_ms' => $latency,
                ];
            }

            return [
                'success' => false,
                'status' => $status === 401 ? 'auth_error' : 'api_error',
                'verified' => false,
                'external_reference' => $tin,
                'message' => 'MoR TIN API error: HTTP '.$status,
                'data' => [],
                'http_status' => $status,
                'latency_ms' => $latency,
            ];
        } catch (\Throwable $e) {
            $latency = (int) round((microtime(true) - $start) * 1000);

            return [
                'success' => false,
                'status' => 'timeout',
                'verified' => false,
                'external_reference' => $tin,
                'message' => 'MoR TIN gateway connection error: '.$e->getMessage(),
                'data' => [],
                'http_status' => 504,
                'latency_ms' => $latency,
            ];
        }
    }
}
