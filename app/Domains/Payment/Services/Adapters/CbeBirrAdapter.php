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

final class CbeBirrAdapter implements PaymentProviderAdapterInterface
{
    public function __construct(
        private readonly ?PaymentGatewayConfigResolver $configResolver = null,
    ) {}

    public function initiatePayment(Payment $payment, array $options = []): array
    {
        $cfg = $this->resolveConfig();
        $merchantId = $cfg['credentials']['merchant_id'] ?? '';
        $appSecret = $cfg['credentials']['app_secret'] ?? '';
        $endpoint = trim((string) ($cfg['endpoint'] ?? ''));

        if (! $cfg['enabled'] || $merchantId === '') {
            return [
                'status' => 'scaffolded',
                'action_type' => 'ussd_or_push',
                'checkout_url' => null,
                'payment_url' => null,
                'provider_reference' => 'CBE-SCAF-'.$payment->reference_code,
                'instructions' => 'CBE Birr merchant credentials are running in local sandbox mode.',
            ];
        }

        if ($endpoint === '') {
            throw new DomainException('CBE Birr API endpoint URL must be configured in Admin Payment Gateways before live initiation.');
        }

        $payload = [
            'merchant_id' => $merchantId,
            'reference' => $payment->reference_code,
            'amount' => number_format((float) $payment->total_amount_etb, 2, '.', ''),
            'currency' => $payment->currency ?: 'ETB',
            'customer_phone' => $payment->customer?->phone,
            'notify_url' => route('api.webhooks.payments', ['provider' => 'cbe_birr']),
            'return_url' => route('payments.show', ['uuid' => $payment->uuid]),
        ];

        $raw = (string) json_encode($payload, JSON_THROW_ON_ERROR);
        $signature = $appSecret !== '' ? hash_hmac('sha256', $raw, $appSecret) : '';

        try {
            $response = Http::timeout($cfg['timeout'])
                ->acceptJson()
                ->withHeaders($signature !== '' ? ['X-Signature' => $signature] : [])
                ->post($endpoint, $payload);
        } catch (ConnectionException $e) {
            Log::warning("CBE Birr initiation connection error for [{$payment->reference_code}]: {$e->getMessage()}");
            throw new DomainException('Unable to reach CBE Birr merchant gateway. Please try again.');
        }

        /** @var array<string, mixed> $body */
        $body = is_array($response->json()) ? $response->json() : [];

        if (! $response->successful()) {
            $msg = (string) ($body['message'] ?? $body['error'] ?? 'HTTP '.$response->status());
            throw new DomainException("CBE Birr gateway error: {$msg}");
        }

        $checkoutUrl = trim((string) ($body['checkout_url'] ?? $body['payment_url'] ?? ''));

        return [
            'status' => 'pending_provider_handoff',
            'action_type' => $checkoutUrl !== '' ? 'redirect' : 'ussd_push',
            'checkout_url' => $checkoutUrl !== '' ? $checkoutUrl : null,
            'payment_url' => $checkoutUrl !== '' ? $checkoutUrl : null,
            'merchant_id' => $merchantId,
            'provider_reference' => (string) ($body['provider_reference'] ?? $body['cbe_txn_id'] ?? ('CBE-'.bin2hex(random_bytes(8)))),
            'instructions' => (string) ($body['instructions'] ?? 'Authorize payment push request on your CBE Birr mobile app or dial *847#.'),
        ];
    }

    public function verifyTransaction(string $providerReference): array
    {
        return [
            'provider_reference' => $providerReference,
            'status' => 'pending',
            'verified' => false,
            'message' => 'CBE Birr verification handled via signed merchant webhook.',
        ];
    }

    public function verifyWebhookSignature(array $headers, string $rawPayload, string $signature): bool
    {
        $cfg = $this->resolveConfig();
        $secret = $cfg['credentials']['app_secret'] ?? '';

        if ($secret === '' || $signature === '') {
            return false;
        }

        $computed = hash_hmac('sha256', $rawPayload, $secret);

        return hash_equals($computed, $signature);
    }

    public function normalizeWebhookPayload(array $rawPayload): array
    {
        return [
            'provider' => 'cbe_birr',
            'provider_event_id' => (string) ($rawPayload['cbe_txn_id'] ?? $rawPayload['eventId'] ?? uniqid('cbe_evt_')),
            'event_type' => (string) ($rawPayload['event_type'] ?? 'cbe.payment.success'),
            'transaction_reference' => (string) ($rawPayload['reference'] ?? $rawPayload['order_id'] ?? ''),
            'provider_transaction_reference' => (string) ($rawPayload['cbe_txn_id'] ?? ''),
            'amount_etb' => (float) ($rawPayload['amount'] ?? 0.0),
            'currency' => 'ETB',
            'status' => in_array(strtolower((string) ($rawPayload['status'] ?? '')), ['success', 'completed', 'paid'], true)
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
            'message' => 'CBE Birr direct automated refund API requires active merchant clearance.',
        ];
    }

    /**
     * Validate merchant configuration & endpoint reachability for Admin UI diagnostics.
     *
     * @return array{ok: bool, status: string, message: string, http_status: ?int}
     */
    public function testConnection(): array
    {
        $cfg = $this->resolveConfig();
        $merchantId = $cfg['credentials']['merchant_id'] ?? '';
        $appSecret = $cfg['credentials']['app_secret'] ?? '';
        $endpoint = (string) ($cfg['endpoint'] ?? '');

        if ($merchantId === '' || $appSecret === '' || $endpoint === '') {
            return [
                'ok' => false,
                'status' => 'misconfigured',
                'message' => 'CBE Birr requires Merchant ID, App Secret, and Merchant API Endpoint URL.',
                'http_status' => null,
            ];
        }

        try {
            $probe = Http::timeout($cfg['timeout'])->get($endpoint);

            return [
                'ok' => $probe->status() < 500,
                'status' => $probe->status() < 500 ? 'connected' : 'unreachable',
                'message' => 'CBE Birr merchant endpoint reachable (HTTP '.$probe->status().').',
                'http_status' => $probe->status(),
            ];
        } catch (ConnectionException $e) {
            return [
                'ok' => false,
                'status' => 'unreachable',
                'message' => 'Could not reach CBE Birr endpoint: '.$e->getMessage(),
                'http_status' => null,
            ];
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveConfig(): array
    {
        return ($this->configResolver ?? app(PaymentGatewayConfigResolver::class))->resolve('cbe_birr');
    }
}
