<?php

declare(strict_types=1);

namespace App\Domains\Payment\Services;

use App\Domains\Payment\Models\PaymentGatewayConfiguration;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

final class PaymentGatewayConfigResolver
{
    public const array PROVIDER_DEFINITIONS = [
        'telebirr' => [
            'provider' => 'telebirr',
            'display_name' => 'Telebirr SuperApp (Ethio Telecom)',
            'tagline' => 'Hosted H5/WebPay redirect & HMAC/RSA signed notify webhooks',
            'default_endpoint' => 'https://app.ethiomobilemoney.et:2121/ammapi/payment/service-openup/toTradeWebPay',
            'required_for_live' => ['app_id', 'app_key'],
            'fields' => [
                ['key' => 'app_id', 'label' => 'Merchant App ID', 'type' => 'text', 'secret' => false, 'placeholder' => 'e.g. 1234567890123456'],
                ['key' => 'short_code', 'label' => 'Short Code / Merchant Code', 'type' => 'text', 'secret' => false, 'placeholder' => 'e.g. 492019'],
                ['key' => 'app_key', 'label' => 'App Key / Fabric App Secret', 'type' => 'secret', 'secret' => true, 'placeholder' => 'Enter Telebirr App Key / Secret'],
                ['key' => 'public_key', 'label' => 'Telebirr Public Key (PEM)', 'type' => 'textarea', 'secret' => false, 'placeholder' => '-----BEGIN PUBLIC KEY----- ...'],
                ['key' => 'private_key', 'label' => 'Merchant Private Key (PEM, RSA signing)', 'type' => 'secret_textarea', 'secret' => true, 'placeholder' => '-----BEGIN PRIVATE KEY----- ...'],
                ['key' => 'notify_url', 'label' => 'Webhook Notify URL Override (optional)', 'type' => 'url', 'secret' => false, 'placeholder' => 'Defaults to platform /api/webhooks/payments/telebirr'],
            ],
        ],
        'chapa' => [
            'provider' => 'chapa',
            'display_name' => 'Chapa Payment Gateway (Cards, Telebirr & Banks)',
            'tagline' => 'REST v1 transaction initialize, hosted checkout_url redirect, & verify endpoint',
            'default_endpoint' => 'https://api.chapa.co/v1',
            'required_for_live' => ['secret_key'],
            'fields' => [
                ['key' => 'public_key', 'label' => 'Chapa Public Key (CHAPUBK-...)', 'type' => 'text', 'secret' => false, 'placeholder' => 'CHAPUBK-xxxxxxxxxxxxxxxx'],
                ['key' => 'secret_key', 'label' => 'Chapa Secret Key (CHASECK-...)', 'type' => 'secret', 'secret' => true, 'placeholder' => 'CHASECK-xxxxxxxxxxxxxxxx'],
                ['key' => 'webhook_secret', 'label' => 'Chapa Webhook Hash Secret', 'type' => 'secret', 'secret' => true, 'placeholder' => 'Custom HMAC webhook secret'],
            ],
        ],
        'cbe_birr' => [
            'provider' => 'cbe_birr',
            'display_name' => 'CBE Birr Direct (Commercial Bank of Ethiopia)',
            'tagline' => 'Merchant USSD (*847#) push / gateway initiation & signed callback verification',
            'default_endpoint' => '',
            'required_for_live' => ['merchant_id', 'app_secret'],
            'fields' => [
                ['key' => 'merchant_id', 'label' => 'CBE Birr Merchant ID', 'type' => 'text', 'secret' => false, 'placeholder' => 'e.g. CBE_MERCH_001'],
                ['key' => 'app_secret', 'label' => 'CBE Birr API / Signing Secret', 'type' => 'secret', 'secret' => true, 'placeholder' => 'Enter CBE Birr signing secret'],
            ],
        ],
    ];

    public function normalizeProvider(string $provider): string
    {
        return match (strtolower(trim($provider))) {
            'card', 'chapa' => 'chapa',
            'cbe', 'cbe_birr' => 'cbe_birr',
            'telebirr' => 'telebirr',
            default => strtolower(trim($provider)),
        };
    }

    /**
     * Resolve effective runtime gateway configuration combining encrypted DB records and config/services.php.
     *
     * @return array{
     *     provider: string,
     *     display_name: string,
     *     enabled: bool,
     *     mode: string,
     *     endpoint: string,
     *     timeout: int,
     *     source: string,
     *     db_record: ?PaymentGatewayConfiguration,
     *     credentials: array<string, string>
     * }
     */
    public function resolve(string $provider): array
    {
        $normalized = $this->normalizeProvider($provider);
        $definition = self::PROVIDER_DEFINITIONS[$normalized] ?? [
            'display_name' => ucfirst($normalized),
            'default_endpoint' => '',
            'fields' => [],
        ];

        /** @var array<string, mixed> $envConfig */
        $envConfig = config("services.{$normalized}", []);
        $dbRecord = $this->findRecord($normalized);
        $dbCredentials = $dbRecord ? $dbRecord->getCredentials() : [];

        $mergedCredentials = [];
        foreach ($definition['fields'] as $field) {
            $key = $field['key'];
            $dbValue = isset($dbCredentials[$key]) ? trim((string) $dbCredentials[$key]) : '';
            $envValue = isset($envConfig[$key]) ? trim((string) $envConfig[$key]) : '';
            $mergedCredentials[$key] = $dbValue !== '' ? $dbValue : $envValue;
        }

        // Preserve backwards compatibility with tests setting Config::set('services.*.enabled', ...)
        // while letting explicit DB updates override the default .env switch.
        if ($dbRecord !== null && $dbRecord->updated_by_user_id !== null) {
            $enabled = (bool) $dbRecord->is_enabled;
            $source = $enabled ? 'database_live' : 'database_sandbox';
        } else {
            $enabled = (bool) (($dbRecord?->is_enabled ?? false) || ($envConfig['enabled'] ?? false));
            $source = $enabled ? 'env_live' : 'sandbox';
        }

        $endpoint = '';
        if ($dbRecord && trim((string) $dbRecord->endpoint_url) !== '') {
            $endpoint = trim((string) $dbRecord->endpoint_url);
        } elseif (! empty($envConfig['endpoint'])) {
            $endpoint = trim((string) $envConfig['endpoint']);
        } else {
            $endpoint = (string) ($definition['default_endpoint'] ?? '');
        }

        return [
            'provider' => $normalized,
            'display_name' => $dbRecord?->display_name ?? (string) $definition['display_name'],
            'enabled' => $enabled,
            'mode' => $enabled ? 'live' : ($dbRecord?->mode ?? 'sandbox'),
            'endpoint' => $endpoint,
            'timeout' => max(3, min(60, (int) ($dbRecord?->timeout_seconds ?: 15))),
            'source' => $source,
            'db_record' => $dbRecord,
            'credentials' => $mergedCredentials,
        ];
    }

    public function isEnabled(string $provider): bool
    {
        return $this->resolve($provider)['enabled'];
    }

    /**
     * Ensure every supported gateway has a persistent configuration row.
     */
    public function getOrCreateRecord(string $provider): PaymentGatewayConfiguration
    {
        $normalized = $this->normalizeProvider($provider);
        $definition = self::PROVIDER_DEFINITIONS[$normalized] ?? null;

        if ($definition === null) {
            throw new \InvalidArgumentException("Unsupported payment gateway [{$provider}].");
        }

        return PaymentGatewayConfiguration::query()->firstOrCreate(
            ['provider' => $normalized],
            [
                'uuid' => (string) Str::uuid(),
                'display_name' => $definition['display_name'],
                'is_enabled' => false,
                'mode' => 'sandbox',
                'endpoint_url' => $definition['default_endpoint'] !== '' ? $definition['default_endpoint'] : null,
                'timeout_seconds' => 15,
                'last_test_status' => 'untested',
            ]
        );
    }

    /**
     * Check whether minimum required live credentials exist for a provider.
     *
     * @param  array<string, string>|null  $overrideCredentials
     * @return array<int, string> Missing credential field keys
     */
    public function missingRequiredCredentials(string $provider, ?array $overrideCredentials = null): array
    {
        $normalized = $this->normalizeProvider($provider);
        $definition = self::PROVIDER_DEFINITIONS[$normalized] ?? null;
        if ($definition === null) {
            return ['provider'];
        }

        $resolved = $this->resolve($normalized)['credentials'];
        if ($overrideCredentials !== null) {
            foreach ($overrideCredentials as $k => $v) {
                $resolved[$k] = trim((string) $v);
            }
        }

        $missing = [];
        foreach ($definition['required_for_live'] as $requiredKey) {
            if (trim((string) ($resolved[$requiredKey] ?? '')) === '') {
                $missing[] = $requiredKey;
            }
        }

        return $missing;
    }

    public function findRecord(string $normalizedProvider): ?PaymentGatewayConfiguration
    {
        if (! Schema::hasTable('payment_gateway_configurations')) {
            return null;
        }

        return PaymentGatewayConfiguration::query()
            ->where('provider', $normalizedProvider)
            ->first();
    }
}
