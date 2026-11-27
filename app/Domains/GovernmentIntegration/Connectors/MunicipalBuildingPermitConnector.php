<?php

declare(strict_types=1);

namespace App\Domains\GovernmentIntegration\Connectors;

use App\Domains\GovernmentIntegration\Contracts\GovernmentConnectorInterface;
use App\Domains\GovernmentIntegration\Models\GovernmentConnectorConfig;
use Illuminate\Support\Facades\Http;

final class MunicipalBuildingPermitConnector implements GovernmentConnectorInterface
{
    public const string IDENTIFIER = 'municipal_building_permit';

    public function getIdentifier(): string
    {
        return self::IDENTIFIER;
    }

    public function getAgencyNameEn(): string
    {
        return 'Municipal Construction & Building Permit Authority';
    }

    public function getAgencyNameAm(): string
    {
        return 'የከተማ የግንባታ ፈቃድ እና ቁጥጥር ባለስልጣን';
    }

    public function verify(GovernmentConnectorConfig $config, array $parameters): array
    {
        $permitNumber = (string) ($parameters['permit_number'] ?? $parameters['reference'] ?? '');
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
                ->get("{$endpoint}/permits/{$permitNumber}");

            $latency = (int) round((microtime(true) - $start) * 1000);
            $status = $response->status();

            if ($response->successful()) {
                $body = $response->json() ?? [];
                $isMatch = ($body['status'] ?? '') === 'approved' || ($body['valid'] ?? false) === true;

                return [
                    'success' => true,
                    'status' => $isMatch ? 'verified_api' : 'mismatch',
                    'verified' => $isMatch,
                    'external_reference' => $permitNumber,
                    'message' => $isMatch ? 'Building permit is approved and valid in municipal registry.' : 'Building permit not approved or invalid.',
                    'data' => [
                        'permit_type' => $body['type'] ?? 'residential',
                        'approved_floors' => $body['floors'] ?? null,
                    ],
                    'http_status' => $status,
                    'latency_ms' => $latency,
                ];
            }

            return [
                'success' => false,
                'status' => $status === 401 ? 'auth_error' : 'api_error',
                'verified' => false,
                'external_reference' => $permitNumber,
                'message' => 'Municipal Permit API error: HTTP '.$status,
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
                'external_reference' => $permitNumber,
                'message' => 'Building Permit gateway connection error: '.$e->getMessage(),
                'data' => [],
                'http_status' => 504,
                'latency_ms' => $latency,
            ];
        }
    }
}
