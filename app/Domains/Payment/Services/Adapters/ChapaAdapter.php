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

final class ChapaAdapter implements PaymentProviderAdapterInterface
{
    public function __construct(
        private readonly ?PaymentGatewayConfigResolver $configResolver = null,
    ) {}

    public function initiatePayment(Payment $payment, array $options = []): array
    {
        $cfg = $this->resolveConfig();
        $secretKey = $cfg['credentials']['secret_key'] ?? '';
        $publicKey = $cfg['credentials']['public_key'] ?? '';

        if (! $cfg['enabled'] || $secretKey === '') {
            return [
                'status' => 'scaffolded',
                'action_type' => 'hosted_checkout',
                'checkout_url' => null,
                'payment_url' => null,
                'provider_reference' => 'CHP-SCAF-'.$payment->reference_code,
                'instructions' => 'Chapa API credentials are running in local sandbox mode. Authorize below to complete payment.',
            ];
        }

        $baseUrl = rtrim($cfg['endpoint'] ?: 'https://api.chapa.co/v1', '/');
        $fullName = trim((string) ($payment->customer?->name ?? 'ERE Customer'));
        $nameParts = preg_split('/\s+/', $fullName, 2) ?: ['ERE', 'Customer'];
        $firstName = $nameParts[0] !== '' ? $nameParts[0] : 'ERE';
        $lastName = ($nameParts[1] ?? '') !== '' ? $nameParts[1] : 'Customer';

        $email = trim((string) ($payment->customer?->email ?? ''));
        if ($email === '') {
            $email = 'customer.'.($payment->customer_user_id ?: '0').'@ethioproperty.et';
        }

        $payload = array_filter([
            'amount' => number_format((float) $payment->total_amount_etb, 2, '.', ''),
            'currency' => $payment->currency ?: 'ETB',
            'email' => $email,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'phone_number' => $payment->customer?->phone ?: null,
            'tx_ref' => $payment->reference_code,
            'callback_url' => route('api.webhooks.payments', ['provider' => 'chapa']),
            'return_url' => route('payments.show', ['uuid' => $payment->uuid]),
            'customization' => [
                'title' => 'ERE Escrow',
                'description' => 'Payment '.$payment->reference_code,
            ],
        ], static fn (mixed $value): bool => $value !== null && $value !== '');

        try {
            $response = Http::withToken($secretKey)
                ->timeout($cfg['timeout'])
                ->acceptJson()
                ->post("{$baseUrl}/transaction/initialize", $payload);
        } catch (ConnectionException $e) {
            Log::warning("Chapa initialization connection failed for [{$payment->reference_code}]: {$e->getMessage()}");
            throw new DomainException('Unable to reach Chapa payment gateway. Please try again or choose another method.');
        }

        /** @var array<string, mixed> $body */
        $body = is_array($response->json()) ? $response->json() : [];

        if (! $response->successful() || strtolower((string) ($body['status'] ?? '')) !== 'success') {
            $message = is_string($body['message'] ?? null)
                ? $body['message']
                : 'Gateway rejected transaction initialization (HTTP '.$response->status().').';

            throw new DomainException("Chapa gateway error: {$message}");
        }

        $checkoutUrl = trim((string) ($body['data']['checkout_url'] ?? ''));
        if ($checkoutUrl === '') {
            throw new DomainException('Chapa gateway did not return a hosted checkout URL.');
        }

        return [
            'status' => 'pending_provider_handoff',
            'action_type' => 'redirect',
            'checkout_url' => $checkoutUrl,
            'payment_url' => $checkoutUrl,
            'provider_reference' => $payment->reference_code,
            'public_key' => $publicKey,
            'instructions' => 'Continue to the hosted Chapa checkout page to authorize your payment.',
        ];
    }

    public function verifyTransaction(string $providerReference): array
    {
        $cfg = $this->resolveConfig();
        $secretKey = $cfg['credentials']['secret_key'] ?? '';

        if (! $cfg['enabled'] || $secretKey === '') {
            return [
                'provider_reference' => $providerReference,
                'status' => 'pending',
                'verified' => false,
                'message' => 'Chapa running in sandbox/offline mode; authenticated by signed webhook.',
            ];
        }

        $baseUrl = rtrim($cfg['endpoint'] ?: 'https://api.chapa.co/v1', '/');

        try {
            $response = Http::withToken($secretKey)
                ->timeout($cfg['timeout'])
                ->acceptJson()
                ->get("{$baseUrl}/transaction/verify/".urlencode($providerReference));
        } catch (ConnectionException $e) {
            Log::warning("Chapa verification request failed for [{$providerReference}]: {$e->getMessage()}");

            return [
                'provider_reference' => $providerReference,
                'status' => 'pending',
                'verified' => false,
                'message' => 'Temporary network error contacting Chapa verification API.',
            ];
        }

        /** @var array<string, mixed> $body */
        $body = is_array($response->json()) ? $response->json() : [];
        $txStatus = strtolower((string) ($body['data']['status'] ?? ''));

        if ($response->successful() && strtolower((string) ($body['status'] ?? '')) === 'success' && $txStatus === 'success') {
            return [
                'provider_reference' => (string) ($body['data']['reference'] ?? $providerReference),
                'status' => 'successful',
                'verified' => true,
                'amount_etb' => (float) ($body['data']['amount'] ?? 0),
                'currency' => (string) ($body['data']['currency'] ?? 'ETB'),
                'message' => 'Verified with Chapa transaction API.',
            ];
        }

        if ($response->clientError() || in_array($txStatus, ['failed', 'cancelled', 'reversed'], true)) {
            return [
                'provider_reference' => $providerReference,
                'status' => 'failed',
                'verified' => false,
                'message' => (string) ($body['message'] ?? 'Chapa reported transaction unsuccessful.'),
            ];
        }

        return [
            'provider_reference' => $providerReference,
            'status' => 'pending',
            'verified' => false,
            'message' => (string) ($body['message'] ?? 'Chapa transaction verification still pending.'),
        ];
    }

    public function verifyWebhookSignature(array $headers, string $rawPayload, string $signature): bool
    {
        $cfg = $this->resolveConfig();
        $secret = $cfg['credentials']['webhook_secret'] !== ''
            ? $cfg['credentials']['webhook_secret']
            : ($cfg['credentials']['secret_key'] ?? '');

        if ($secret === '' || $signature === '') {
            return false;
        }

        $computed = hash_hmac('sha256', $rawPayload, $secret);

        return hash_equals($computed, $signature);
    }

    public function normalizeWebhookPayload(array $rawPayload): array
    {
        return [
            'provider' => 'chapa',
            'provider_event_id' => (string) ($rawPayload['event_id'] ?? $rawPayload['reference'] ?? uniqid('chp_evt_')),
            'event_type' => (string) ($rawPayload['event'] ?? 'charge.complete'),
            'transaction_reference' => (string) ($rawPayload['tx_ref'] ?? $rawPayload['reference'] ?? ''),
            'provider_transaction_reference' => (string) ($rawPayload['reference'] ?? $rawPayload['transaction_id'] ?? ''),
            'amount_etb' => (float) ($rawPayload['amount'] ?? 0.0),
            'currency' => (string) ($rawPayload['currency'] ?? 'ETB'),
            'status' => in_array(strtolower((string) ($rawPayload['status'] ?? '')), ['success', 'completed'], true)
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
            'message' => 'Chapa automated refund requires merchant balance clearance.',
        ];
    }

    /**
     * Test live connectivity against Chapa /banks endpoint using configured Secret Key.
     *
     * @return array{ok: bool, status: string, message: string, http_status: ?int}
     */
    public function testConnection(): array
    {
        $cfg = $this->resolveConfig();
        $secretKey = $cfg['credentials']['secret_key'] ?? '';

        if ($secretKey === '') {
            return [
                'ok' => false,
                'status' => 'misconfigured',
                'message' => 'Chapa Secret Key (CHASECK-...) is required before testing live API connectivity.',
                'http_status' => null,
            ];
        }

        $baseUrl = rtrim($cfg['endpoint'] ?: 'https://api.chapa.co/v1', '/');

        try {
            $response = Http::withToken($secretKey)
                ->timeout($cfg['timeout'])
                ->acceptJson()
                ->get("{$baseUrl}/banks");
        } catch (ConnectionException $e) {
            return [
                'ok' => false,
                'status' => 'unreachable',
                'message' => 'Network error connecting to Chapa API endpoint: '.$e->getMessage(),
                'http_status' => null,
            ];
        }

        if ($response->successful()) {
            return [
                'ok' => true,
                'status' => 'connected',
                'message' => 'Connected to Chapa API cleanly (authenticated bank directory check passed).',
                'http_status' => $response->status(),
            ];
        }

        if (in_array($response->status(), [401, 403], true)) {
            return [
                'ok' => false,
                'status' => 'auth_failed',
                'message' => 'Chapa rejected the configured Secret Key (HTTP '.$response->status().').',
                'http_status' => $response->status(),
            ];
        }

        return [
            'ok' => false,
            'status' => 'unreachable',
            'message' => 'Chapa API returned HTTP '.$response->status().'.',
            'http_status' => $response->status(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveConfig(): array
    {
        return ($this->configResolver ?? app(PaymentGatewayConfigResolver::class))->resolve('chapa');
    }
}
