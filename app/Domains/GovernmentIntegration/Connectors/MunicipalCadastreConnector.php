<?php

declare(strict_types=1);

namespace App\Domains\GovernmentIntegration\Connectors;

use App\Domains\GovernmentIntegration\Contracts\GovernmentConnectorInterface;
use App\Domains\GovernmentIntegration\Models\GovernmentConnectorConfig;
use Illuminate\Support\Facades\Http;

final class MunicipalCadastreConnector implements GovernmentConnectorInterface
{
    public const string IDENTIFIER = 'municipal_land_cadastre';

    public function getIdentifier(): string
    {
        return self::IDENTIFIER;
    }

    public function getAgencyNameEn(): string
    {
        return 'Municipal Land Holding & Cadastre Agency';
    }

    public function getAgencyNameAm(): string
    {
        return 'የከተማ የመሬት ይዞታ ምዝገባ እና ካዳስተር ኤጀንሲ';
    }

    public function verify(GovernmentConnectorConfig $config, array $parameters): array
    {
        $parcelId = (string) ($parameters['parcel_id'] ?? $parameters['reference'] ?? '');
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
                ->get("{$endpoint}/parcels/{$parcelId}");

            $latency = (int) round((microtime(true) - $start) * 1000);
            $status = $response->status();

            if ($response->successful()) {
                $body = $response->json() ?? [];
                $isMatch = ($body['status'] ?? '') === 'valid' || ($body['verified'] ?? false) === true;

                return [
                    'success' => true,
                    'status' => $isMatch ? 'verified_api' : 'mismatch',
                    'verified' => $isMatch,
                    'external_reference' => $parcelId,
                    'message' => $isMatch ? 'Land parcel verified with Municipal Cadastre registry.' : 'Land parcel not found in cadastre.',
                    'data' => [
                        'parcel_id' => $parcelId,
                        'subcity' => $body['subcity'] ?? null,
                        'area_sqm' => $body['area_sqm'] ?? null,
                    ],
                    'http_status' => $status,
                    'latency_ms' => $latency,
                ];
            }

            return [
                'success' => false,
                'status' => $status === 401 ? 'auth_error' : 'api_error',
                'verified' => false,
                'external_reference' => $parcelId,
                'message' => 'Cadastre API error: HTTP '.$status,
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
                'external_reference' => $parcelId,
                'message' => 'Cadastre gateway connection error: '.$e->getMessage(),
                'data' => [],
                'http_status' => 504,
                'latency_ms' => $latency,
            ];
        }
    }
}
