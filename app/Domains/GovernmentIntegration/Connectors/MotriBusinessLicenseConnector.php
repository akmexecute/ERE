<?php

declare(strict_types=1);

namespace App\Domains\GovernmentIntegration\Connectors;

use App\Domains\GovernmentIntegration\Contracts\GovernmentConnectorInterface;
use App\Domains\GovernmentIntegration\Models\GovernmentConnectorConfig;
use Illuminate\Support\Facades\Http;

final class MotriBusinessLicenseConnector implements GovernmentConnectorInterface
{
    public const string IDENTIFIER = 'motri_business_license';

    public function getIdentifier(): string
    {
        return self::IDENTIFIER;
    }

    public function getAgencyNameEn(): string
    {
        return 'Ministry of Trade & Regional Integration (MoTRI) — Commercial Registry';
    }

    public function getAgencyNameAm(): string
    {
        return 'የንግድ እና ቀጣናዊ ትስስር ሚኒስቴር — የንግድ ምዝገባ እና ፈቃድ';
    }

    public function verify(GovernmentConnectorConfig $config, array $parameters): array
    {
        $licenseNumber = (string) ($parameters['license_number'] ?? $parameters['reference'] ?? '');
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
                ->get("{$endpoint}/licenses/{$licenseNumber}");

            $latency = (int) round((microtime(true) - $start) * 1000);
            $status = $response->status();

            if ($response->successful()) {
                $body = $response->json() ?? [];
                $isMatch = ($body['status'] ?? '') === 'active' || ($body['valid'] ?? false) === true;

                return [
                    'success' => true,
                    'status' => $isMatch ? 'verified_api' : 'mismatch',
                    'verified' => $isMatch,
                    'external_reference' => $licenseNumber,
                    'message' => $isMatch ? 'Trade licence verified with MoTRI commercial registry.' : 'Trade licence not found or expired.',
                    'data' => [
                        'commercial_name' => $body['name'] ?? null,
                        'business_category' => $body['category'] ?? 'real_estate',
                    ],
                    'http_status' => $status,
                    'latency_ms' => $latency,
                ];
            }

            return [
                'success' => false,
                'status' => $status === 401 ? 'auth_error' : 'api_error',
                'verified' => false,
                'external_reference' => $licenseNumber,
                'message' => 'MoTRI API error: HTTP '.$status,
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
                'external_reference' => $licenseNumber,
                'message' => 'MoTRI gateway connection error: '.$e->getMessage(),
                'data' => [],
                'http_status' => 504,
                'latency_ms' => $latency,
            ];
        }
    }
}
