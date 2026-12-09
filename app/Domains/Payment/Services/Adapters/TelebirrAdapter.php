<?php

declare(strict_types=1);

namespace App\Domains\Payment\Services\Adapters;

use App\Domains\Payment\Contracts\PaymentProviderAdapterInterface;
use App\Domains\Payment\Models\Payment;
use App\Domains\Payment\Services\PaymentGatewayConfigResolver;
use DomainException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class TelebirrAdapter implements PaymentProviderAdapterInterface
{
    public function __construct(
        private readonly ?PaymentGatewayConfigResolver $configResolver = null,
    ) {}

    public function initiatePayment(Payment $payment, array $options = []): array
    {
        $cfg = $this->resolveConfig();
        $appId = $cfg['credentials']['app_id'] ?? '';
        $appKey = $cfg['credentials']['app_key'] ?? '';
        $shortCode = $cfg['credentials']['short_code'] ?? '';
        $privateKey = $cfg['credentials']['private_key'] ?? '';

        if (! $cfg['enabled'] || $appId === '' || $appKey === '') {
            return [
                'status' => 'scaffolded',
                'action_type' => 'redirect_or_qr',
                'checkout_url' => null,
                'payment_url' => null,
                'provider_reference' => 'TB-SCAF-'.$payment->reference_code,
                'instructions' => 'Telebirr credentials are in sandbox mode or not yet configured.',
            ];
        }

        $endpoint = trim((string) ($cfg['endpoint'] ?: 'https://app.ethiomobilemoney.et:2121/ammapi/payment/service-openup/toTradeWebPay'));
        $notifyUrl = ($cfg['credentials']['notify_url'] ?? '') !== ''
            ? $cfg['credentials']['notify_url']
            : route('api.webhooks.payments', ['provider' => 'telebirr']);
        $returnUrl = route('payments.show', ['uuid' => $payment->uuid]);

        $nonce = bin2hex(random_bytes(16));
        $timestamp = (string) time();
        $amountFormatted = number_format((float) $payment->total_amount_etb, 2, '.', '');

        if (str_contains($endpoint, '/payment/v1')) {
            return $this->initiateFabricPreOrder(
                endpoint: $endpoint,
                appId: $appId,
                appKey: $appKey,
                shortCode: $shortCode,
                privateKey: $privateKey,
                payment: $payment,
                amountFormatted: $amountFormatted,
                notifyUrl: $notifyUrl,
                returnUrl: $returnUrl,
                nonce: $nonce,
                timestamp: $timestamp,
                timeout: $cfg['timeout'],
            );
        }

        $orderParams = array_filter([
            'appId' => $appId,
            'shortCode' => $shortCode !== '' ? $shortCode : null,
            'outTradeNo' => $payment->reference_code,
            'subject' => 'ERE Payment '.$payment->reference_code,
            'totalAmount' => $amountFormatted,
            'timeoutExpress' => '30',
            'notifyUrl' => $notifyUrl,
            'returnUrl' => $returnUrl,
            'receiveName' => 'ERE Real Estate Escrow',
            'nonce' => $nonce,
            'timestamp' => $timestamp,
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        [$signature, $signType] = $this->signPayload($orderParams, $appKey, $privateKey);
        $requestPayload = array_merge($orderParams, [
            'sign' => $signature,
            'signType' => $signType,
        ]);

        try {
            $response = Http::timeout($cfg['timeout'])
                ->acceptJson()
                ->withHeaders(['X-APP-Key' => $appKey])
                ->post($endpoint, $requestPayload);
        } catch (ConnectionException $e) {
            Log::warning("Telebirr initiation connection failed for [{$payment->reference_code}]: {$e->getMessage()}");
            throw new DomainException('Unable to reach Telebirr payment gateway. Please try again or use another method.');
        }

        /** @var array<string, mixed> $body */
        $body = is_array($response->json()) ? $response->json() : [];

        if (! $response->successful()) {
            $message = (string) ($body['msg'] ?? $body['message'] ?? 'HTTP '.$response->status());
            throw new DomainException("Telebirr gateway rejected order initialization: {$message}");
        }

        $gatewayCode = $body['code'] ?? null;
        if ($gatewayCode !== null && (string) $gatewayCode !== '200' && (string) $gatewayCode !== '0') {
            $message = (string) ($body['msg'] ?? $body['message'] ?? "Gateway error code {$gatewayCode}");
            throw new DomainException("Telebirr gateway error: {$message}");
        }

        $checkoutUrl = (string) (
            $body['data']['toPayUrl']
            ?? $body['biz_content']['toPayUrl']
            ?? $body['toPayUrl']
            ?? $body['checkout_url']
            ?? $body['payment_url']
            ?? ''
        );

        if ($checkoutUrl === '') {
            throw new DomainException('Telebirr gateway did not return a customer checkout URL (toPayUrl).');
        }

        $providerRef = (string) (
            $body['data']['prepayId']
            ?? $body['biz_content']['prepay_id']
            ?? $body['tradeNo']
            ?? ('TB-'.$nonce)
        );

        return [
            'status' => 'pending_provider_handoff',
            'action_type' => 'redirect',
            'checkout_url' => $checkoutUrl,
            'payment_url' => $checkoutUrl,
            'provider_reference' => $providerRef,
            'timestamp' => $timestamp,
            'app_id' => $appId,
            'instructions' => 'Continue to the Telebirr SuperApp checkout page to authorize payment.',
        ];
    }

    public function verifyTransaction(string $providerReference): array
    {
        $cfg = $this->resolveConfig();
        $appId = $cfg['credentials']['app_id'] ?? '';
        $appKey = $cfg['credentials']['app_key'] ?? '';

        if (! $cfg['enabled'] || $appId === '' || $appKey === '' || ! str_contains((string) $cfg['endpoint'], '/payment/v1')) {
            return [
                'provider_reference' => $providerReference,
                'status' => 'pending',
                'verified' => false,
                'message' => 'Telebirr verification handled via signed notify webhook.',
            ];
        }

        $v1Base = $this->extractFabricV1Base((string) $cfg['endpoint']);
        $token = $this->fetchFabricToken($v1Base, $appKey, $cfg['timeout']);
        if ($token === null) {
            return [
                'provider_reference' => $providerReference,
                'status' => 'pending',
                'verified' => false,
                'message' => 'Telebirr Fabric token unavailable for direct query; relying on signed webhook.',
            ];
        }

        $nonce = bin2hex(random_bytes(16));
        $timestamp = (string) time();
        $biz = [
            'appid' => $appId,
            'merch_code' => $cfg['credentials']['short_code'] ?: $appId,
            'merch_order_id' => $providerReference,
        ];
        $rootParams = [
            'timestamp' => $timestamp,
            'nonce_str' => $nonce,
            'method' => 'payment.queryorder',
            'version' => '1.0',
        ];
        [$signature, $signType] = $this->signPayload(
            array_merge($rootParams, $biz),
            $appKey,
            $cfg['credentials']['private_key'] ?? ''
        );

        try {
            $response = Http::timeout($cfg['timeout'])
                ->acceptJson()
                ->withHeaders([
                    'X-APP-Key' => $appKey,
                    'Authorization' => $token,
                ])
                ->post("{$v1Base}/merchant/queryOrder", array_merge($rootParams, [
                    'biz_content' => $biz,
                    'sign' => $signature,
                    'sign_type' => $signType,
                ]));
        } catch (ConnectionException) {
            return [
                'provider_reference' => $providerReference,
                'status' => 'pending',
                'verified' => false,
                'message' => 'Network error querying Telebirr order status.',
            ];
        }

        /** @var array<string, mixed> $body */
        $body = is_array($response->json()) ? $response->json() : [];
        $orderStatus = strtoupper((string) ($body['biz_content']['order_status'] ?? $body['order_status'] ?? ''));

        if (in_array($orderStatus, ['PAY_SUCCESS', 'COMPLETED', 'SUCCESS', 'PAID'], true)) {
            return [
                'provider_reference' => (string) ($body['biz_content']['payment_order_id'] ?? $providerReference),
                'status' => 'successful',
                'verified' => true,
                'message' => 'Confirmed by Telebirr Fabric queryOrder API.',
            ];
        }

        if (in_array($orderStatus, ['PAY_FAILED', 'CLOSED', 'FAILED', 'CANCELLED'], true)) {
            return [
                'provider_reference' => $providerReference,
                'status' => 'failed',
                'verified' => false,
                'message' => 'Telebirr queryOrder reported payment failure or closure.',
            ];
        }

        return [
            'provider_reference' => $providerReference,
            'status' => 'pending',
            'verified' => false,
            'message' => 'Telebirr order verification still pending.',
        ];
    }

    public function verifyWebhookSignature(array $headers, string $rawPayload, string $signature): bool
    {
        $cfg = $this->resolveConfig();
        $appKey = $cfg['credentials']['app_key'] ?? '';
        $publicKey = $cfg['credentials']['public_key'] ?? '';

        if ($signature === '') {
            return false;
        }

        if ($appKey !== '') {
            $computed = hash_hmac('sha256', $rawPayload, $appKey);
            if (hash_equals($computed, $signature)) {
                return true;
            }
        }

        if ($publicKey !== '' && function_exists('openssl_verify')) {
            $decodedSig = base64_decode($signature, true);
            $pub = @openssl_pkey_get_public($publicKey);
            if ($decodedSig !== false && $pub !== false) {
                return openssl_verify($rawPayload, $decodedSig, $pub, OPENSSL_ALGO_SHA256) === 1;
            }
        }

        return false;
    }

    public function normalizeWebhookPayload(array $rawPayload): array
    {
        return [
            'provider' => 'telebirr',
            'provider_event_id' => (string) ($rawPayload['msisdn'] ?? $rawPayload['outTradeNo'] ?? $rawPayload['merch_order_id'] ?? $rawPayload['tradeNo'] ?? uniqid('tb_evt_')),
            'event_type' => $rawPayload['tradeStatus'] ?? $rawPayload['trade_status'] ?? 'PAYMENT_COMPLETED',
            'transaction_reference' => (string) ($rawPayload['outTradeNo'] ?? $rawPayload['merch_order_id'] ?? $rawPayload['reference_code'] ?? ''),
            'provider_transaction_reference' => (string) ($rawPayload['tradeNo'] ?? $rawPayload['payment_order_id'] ?? $rawPayload['transactionId'] ?? ''),
            'amount_etb' => (float) ($rawPayload['totalAmount'] ?? $rawPayload['total_amount'] ?? $rawPayload['amount'] ?? 0.0),
            'currency' => 'ETB',
            'status' => in_array(strtoupper((string) ($rawPayload['tradeStatus'] ?? $rawPayload['trade_status'] ?? '')), ['COMPLETED', 'SUCCESS', 'SUCCESSFUL', 'PAID', 'PAY_SUCCESS'], true)
                ? 'successful'
                : 'failed',
            'raw' => $rawPayload,
        ];
    }

    public function refund(Payment $payment, float $amount, string $reason): array
    {
        return [
            'status' => 'unsupported_by_mock',
            'refund_id' => null,
            'message' => 'Telebirr automated direct refunds require dedicated commercial B2B API contracts.',
        ];
    }

    /**
     * Validate credentials, cryptographic keys, and endpoint reachability for Admin UI diagnostics.
     *
     * @return array{ok: bool, status: string, message: string, http_status: ?int}
     */
    public function testConnection(): array
    {
        $cfg = $this->resolveConfig();
        $appId = $cfg['credentials']['app_id'] ?? '';
        $appKey = $cfg['credentials']['app_key'] ?? '';
        $privateKey = $cfg['credentials']['private_key'] ?? '';
        $endpoint = (string) ($cfg['endpoint'] ?? '');

        if ($appId === '' || $appKey === '' || $endpoint === '') {
            return [
                'ok' => false,
                'status' => 'misconfigured',
                'message' => 'Telebirr requires Merchant App ID, App Key/Secret, and API Endpoint URL.',
                'http_status' => null,
            ];
        }

        if ($privateKey !== '' && function_exists('openssl_pkey_get_private') && @openssl_pkey_get_private($privateKey) === false) {
            return [
                'ok' => false,
                'status' => 'misconfigured',
                'message' => 'Configured Telebirr Merchant Private Key is not valid PEM format.',
                'http_status' => null,
            ];
        }

        if (str_contains($endpoint, '/payment/v1')) {
            $v1Base = $this->extractFabricV1Base($endpoint);

            try {
                $response = Http::timeout($cfg['timeout'])
                    ->withHeaders(['X-APP-Key' => $appKey])
                    ->acceptJson()
                    ->post("{$v1Base}/token", ['appSecret' => $appKey]);
            } catch (ConnectionException $e) {
                return [
                    'ok' => false,
                    'status' => 'unreachable',
                    'message' => 'Failed connecting to Telebirr Fabric token URL: '.$e->getMessage(),
                    'http_status' => null,
                ];
            }

            $token = (string) ($response->json('token') ?? '');
            if ($response->successful() && $token !== '') {
                return [
                    'ok' => true,
                    'status' => 'connected',
                    'message' => 'Telebirr Fabric token authentication succeeded.',
                    'http_status' => $response->status(),
                ];
            }

            return [
                'ok' => false,
                'status' => in_array($response->status(), [401, 403], true) ? 'auth_failed' : 'unreachable',
                'message' => 'Telebirr token endpoint returned HTTP '.$response->status().'.',
                'http_status' => $response->status(),
            ];
        }

        try {
            $probe = Http::timeout($cfg['timeout'])->get($endpoint);

            return [
                'ok' => $probe->status() < 500,
                'status' => $probe->status() < 500 ? 'connected' : 'unreachable',
                'message' => 'Telebirr gateway endpoint reachable (HTTP '.$probe->status().'). Note: Fabric/H5 token flow activates automatically for /payment/v1 URLs.',
                'http_status' => $probe->status(),
            ];
        } catch (ConnectionException $e) {
            return [
                'ok' => false,
                'status' => 'unreachable',
                'message' => 'Could not reach Telebirr endpoint: '.$e->getMessage(),
                'http_status' => null,
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function initiateFabricPreOrder(
        string $endpoint,
        string $appId,
        string $appKey,
        string $shortCode,
        string $privateKey,
        Payment $payment,
        string $amountFormatted,
        string $notifyUrl,
        string $returnUrl,
        string $nonce,
        string $timestamp,
        int $timeout,
    ): array {
        $v1Base = $this->extractFabricV1Base($endpoint);
        $token = $this->fetchFabricToken($v1Base, $appKey, $timeout);

        if ($token === null) {
            throw new DomainException('Telebirr Fabric authentication failed: could not obtain app token.');
        }

        $bizContent = [
            'notify_url' => $notifyUrl,
            'redirect_url' => $returnUrl,
            'appid' => $appId,
            'merch_code' => $shortCode !== '' ? $shortCode : $appId,
            'merch_order_id' => $payment->reference_code,
            'trade_type' => 'InApp',
            'title' => 'ERE Payment '.$payment->reference_code,
            'total_amount' => $amountFormatted,
            'trans_currency' => 'ETB',
            'timeout_express' => '30m',
            'business_type' => 'BuyGoods',
        ];

        $rootParams = [
            'timestamp' => $timestamp,
            'nonce_str' => $nonce,
            'method' => 'payment.preorder',
            'version' => '1.0',
        ];

        [$signature, $signType] = $this->signPayload(
            array_merge($rootParams, $bizContent),
            $appKey,
            $privateKey
        );

        $preOrderUrl = str_ends_with($endpoint, '/preOrder') ? $endpoint : "{$v1Base}/merchant/preOrder";

        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->withHeaders([
                    'X-APP-Key' => $appKey,
                    'Authorization' => $token,
                ])
                ->post($preOrderUrl, array_merge($rootParams, [
                    'biz_content' => $bizContent,
                    'sign' => $signature,
                    'sign_type' => $signType,
                ]));
        } catch (ConnectionException $e) {
            Log::warning("Telebirr Fabric preOrder connection error: {$e->getMessage()}");
            throw new DomainException('Unable to reach Telebirr preOrder API.');
        }

        /** @var array<string, mixed> $body */
        $body = is_array($response->json()) ? $response->json() : [];
        $checkoutUrl = (string) ($body['biz_content']['toPayUrl'] ?? $body['toPayUrl'] ?? $body['checkout_url'] ?? '');

        if (! $response->successful() || $checkoutUrl === '') {
            $errMsg = (string) ($body['errorMsg'] ?? $body['msg'] ?? $body['message'] ?? 'HTTP '.$response->status());
            throw new DomainException("Telebirr Fabric preOrder failed: {$errMsg}");
        }

        return [
            'status' => 'pending_provider_handoff',
            'action_type' => 'redirect',
            'checkout_url' => $checkoutUrl,
            'payment_url' => $checkoutUrl,
            'provider_reference' => (string) ($body['biz_content']['prepay_id'] ?? $payment->reference_code),
            'timestamp' => $timestamp,
            'app_id' => $appId,
            'instructions' => 'Continue to the Telebirr SuperApp checkout page to authorize payment.',
        ];
    }

    private function extractFabricV1Base(string $endpoint): string
    {
        $pos = strpos($endpoint, '/payment/v1');

        return $pos !== false
            ? substr($endpoint, 0, $pos + strlen('/payment/v1'))
            : rtrim($endpoint, '/');
    }

    private function fetchFabricToken(string $v1Base, string $appKey, int $timeout): ?string
    {
        try {
            $response = Http::timeout($timeout)
                ->acceptJson()
                ->withHeaders(['X-APP-Key' => $appKey])
                ->post("{$v1Base}/token", ['appSecret' => $appKey]);
        } catch (ConnectionException) {
            return null;
        }

        if (! $response->successful()) {
            return null;
        }

        $token = trim((string) ($response->json('token') ?? ''));

        return $token !== '' ? $token : null;
    }

    /**
     * @param  array<string, scalar>  $params
     * @return array{0: string, 1: string}
     */
    private function signPayload(array $params, string $appKey, string $privateKey): array
    {
        ksort($params);
        $parts = [];
        foreach ($params as $key => $value) {
            if ((string) $value !== '') {
                $parts[] = "{$key}={$value}";
            }
        }
        $canonical = implode('&', $parts);

        if ($privateKey !== '' && function_exists('openssl_sign')) {
            $keyResource = @openssl_pkey_get_private($privateKey);
            if ($keyResource !== false && openssl_sign($canonical, $rawSig, $keyResource, OPENSSL_ALGO_SHA256)) {
                return [base64_encode($rawSig), 'SHA256WithRSA'];
            }
        }

        return [hash_hmac('sha256', $canonical, $appKey), 'HMAC-SHA256'];
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveConfig(): array
    {
        return ($this->configResolver ?? app(PaymentGatewayConfigResolver::class))->resolve('telebirr');
    }
}
