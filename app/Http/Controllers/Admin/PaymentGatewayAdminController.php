<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Payment\Models\WebhookEvent;
use App\Domains\Payment\Services\Adapters\CbeBirrAdapter;
use App\Domains\Payment\Services\Adapters\ChapaAdapter;
use App\Domains\Payment\Services\Adapters\TelebirrAdapter;
use App\Domains\Payment\Services\PaymentGatewayConfigResolver;
use App\Domains\User\Models\User;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class PaymentGatewayAdminController extends Controller
{
    public function __construct(
        private readonly PaymentGatewayConfigResolver $resolver,
        private readonly AuditService $auditService,
    ) {}

    public function index(Request $request): View
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user || ! $this->canManageGateways($user)) {
            abort(403, __('Administrator or Finance Manager access required to manage payment gateway APIs.'));
        }

        $gateways = [];
        foreach (PaymentGatewayConfigResolver::PROVIDER_DEFINITIONS as $provider => $definition) {
            $record = $this->resolver->getOrCreateRecord($provider);
            $record->loadMissing('updatedBy:id,name');

            $secretKeys = array_values(array_map(
                static fn (array $f): string => $f['key'],
                array_filter($definition['fields'], static fn (array $f): bool => ! empty($f['secret']))
            ));

            $masked = $record->maskedCredentials($secretKeys);
            $resolved = $this->resolver->resolve($provider);

            /** @var array<string, mixed> $envRaw */
            $envRaw = config("services.{$provider}", []);
            $envFallbacks = [];
            foreach ($definition['fields'] as $field) {
                $key = $field['key'];
                $envFallbacks[$key] = trim((string) ($envRaw[$key] ?? '')) !== '';
            }

            $gateways[$provider] = [
                'provider' => $provider,
                'definition' => $definition,
                'record' => $record,
                'masked' => $masked,
                'resolved' => $resolved,
                'env_fallbacks' => $envFallbacks,
                'missing_for_live' => $this->resolver->missingRequiredCredentials($provider),
                'webhook_url' => route('api.webhooks.payments', ['provider' => $provider]),
            ];
        }

        $recentWebhooks = WebhookEvent::query()
            ->latest('id')
            ->limit(15)
            ->get();

        $liveCount = collect($gateways)->filter(static fn (array $g): bool => $g['resolved']['enabled'])->count();

        return view('admin.payments.gateways', [
            'user' => $user,
            'gateways' => $gateways,
            'liveCount' => $liveCount,
            'recentWebhooks' => $recentWebhooks,
        ]);
    }

    public function update(Request $request, string $provider): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user || ! $this->canManageGateways($user)) {
            abort(403, __('Administrator or Finance Manager access required to update payment gateway credentials.'));
        }

        $normalized = $this->resolver->normalizeProvider($provider);
        $definition = PaymentGatewayConfigResolver::PROVIDER_DEFINITIONS[$normalized] ?? null;
        if ($definition === null) {
            abort(404, __('Unsupported payment gateway provider.'));
        }

        $rules = [
            'mode' => ['required', 'string', 'in:sandbox,live'],
            'endpoint_url' => ['nullable', 'url', 'max:500'],
            'timeout_seconds' => ['nullable', 'integer', 'min:3', 'max:60'],
            'is_enabled' => ['nullable', 'boolean'],
            'clear_fields' => ['nullable', 'array'],
        ];

        foreach ($definition['fields'] as $field) {
            $key = $field['key'];
            $rules["credentials.{$key}"] = $field['type'] === 'url'
                ? ['nullable', 'url', 'max:500']
                : ['nullable', 'string', 'max:4000'];
        }

        $validated = $request->validate($rules);

        $record = $this->resolver->getOrCreateRecord($normalized);
        $existingCredentials = $record->getCredentials();
        /** @var array<string, mixed> $submittedCredentials */
        $submittedCredentials = $validated['credentials'] ?? [];
        /** @var array<string, mixed> $clearFields */
        $clearFields = $validated['clear_fields'] ?? [];

        $mergedCredentials = $existingCredentials;
        $updatedKeys = [];

        foreach ($definition['fields'] as $field) {
            $key = $field['key'];
            if (! empty($clearFields[$key])) {
                unset($mergedCredentials[$key]);
                $updatedKeys[] = "{$key}:cleared";

                continue;
            }

            $incoming = trim((string) ($submittedCredentials[$key] ?? ''));
            if ($incoming !== '') {
                $mergedCredentials[$key] = $incoming;
                $updatedKeys[] = $key;
            }
        }

        $wantsLive = $validated['mode'] === 'live' || $request->boolean('is_enabled');
        $endpoint = trim((string) ($validated['endpoint_url'] ?? ''));

        if ($wantsLive) {
            $missing = $this->resolver->missingRequiredCredentials($normalized, $mergedCredentials);
            if ($normalized === 'cbe_birr' && $endpoint === '' && trim((string) config('services.cbe_birr.endpoint', '')) === '') {
                $missing[] = 'endpoint_url';
            }

            if ($missing !== []) {
                return back()
                    ->withErrors([
                        $normalized => __('Cannot activate Live mode for :name cleanly. Missing required fields: :fields', [
                            'name' => $definition['display_name'],
                            'fields' => implode(', ', $missing),
                        ]),
                    ])
                    ->withInput();
            }
        }

        $oldSnapshot = [
            'is_enabled' => (bool) $record->is_enabled,
            'mode' => $record->mode,
            'endpoint_url' => $record->endpoint_url,
            'timeout_seconds' => $record->timeout_seconds,
        ];

        $record->setCredentials($mergedCredentials);
        $record->endpoint_url = $endpoint !== '' ? $endpoint : null;
        $record->timeout_seconds = (int) ($validated['timeout_seconds'] ?? $record->timeout_seconds ?: 15);
        $record->is_enabled = $wantsLive;
        $record->mode = $wantsLive ? 'live' : 'sandbox';
        $record->updated_by_user_id = $user->id;
        $record->save();

        $this->auditService->log(
            action: 'payment_gateway.updated',
            auditable: $record,
            oldValues: $oldSnapshot,
            newValues: [
                'is_enabled' => $record->is_enabled,
                'mode' => $record->mode,
                'endpoint_url' => $record->endpoint_url,
                'timeout_seconds' => $record->timeout_seconds,
                'updated_credential_keys' => $updatedKeys,
            ],
            reason: "Updated {$normalized} gateway configuration via Admin UI.",
            userId: $user->id,
        );

        return redirect()
            ->route('admin.payments.gateways.index')
            ->with('success', __(':name settings saved (:mode mode).', [
                'name' => $definition['display_name'],
                'mode' => $record->is_enabled ? __('Live Gateway') : __('Local Sandbox'),
            ]));
    }

    public function toggle(Request $request, string $provider): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user || ! $this->canManageGateways($user)) {
            abort(403, __('Administrator or Finance Manager access required to toggle payment gateways.'));
        }

        $normalized = $this->resolver->normalizeProvider($provider);
        $definition = PaymentGatewayConfigResolver::PROVIDER_DEFINITIONS[$normalized] ?? null;
        if ($definition === null) {
            abort(404);
        }

        $record = $this->resolver->getOrCreateRecord($normalized);
        $nextEnabled = ! $this->resolver->isEnabled($normalized);

        if ($nextEnabled) {
            $missing = $this->resolver->missingRequiredCredentials($normalized);
            $resolvedEndpoint = $this->resolver->resolve($normalized)['endpoint'];
            if ($normalized === 'cbe_birr' && trim((string) $resolvedEndpoint) === '') {
                $missing[] = 'endpoint_url';
            }

            if ($missing !== []) {
                return back()->withErrors([
                    $normalized => __('Please configure required credentials (:fields) before enabling Live mode for :name.', [
                        'fields' => implode(', ', $missing),
                        'name' => $definition['display_name'],
                    ]),
                ]);
            }
        }

        $oldEnabled = (bool) $record->is_enabled;
        $record->is_enabled = $nextEnabled;
        $record->mode = $nextEnabled ? 'live' : 'sandbox';
        $record->updated_by_user_id = $user->id;
        $record->save();

        $this->auditService->log(
            action: 'payment_gateway.toggled',
            auditable: $record,
            oldValues: ['is_enabled' => $oldEnabled],
            newValues: ['is_enabled' => $nextEnabled, 'mode' => $record->mode],
            reason: $nextEnabled ? 'Switched payment gateway to Live mode.' : 'Switched payment gateway to Local Sandbox mode.',
            userId: $user->id,
        );

        return redirect()
            ->route('admin.payments.gateways.index')
            ->with('success', $nextEnabled
                ? __(':name switched to Live Gateway mode.', ['name' => $definition['display_name']])
                : __(':name switched back to Local Sandbox mode.', ['name' => $definition['display_name']]));
    }

    public function testConnection(Request $request, string $provider): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        if (! $user || ! $this->canManageGateways($user)) {
            abort(403, __('Administrator or Finance Manager access required to test payment gateway connections.'));
        }

        $normalized = $this->resolver->normalizeProvider($provider);
        if (! isset(PaymentGatewayConfigResolver::PROVIDER_DEFINITIONS[$normalized])) {
            abort(404);
        }

        $record = $this->resolver->getOrCreateRecord($normalized);

        /** @var ChapaAdapter|TelebirrAdapter|CbeBirrAdapter $adapter */
        $adapter = match ($normalized) {
            'chapa' => app(ChapaAdapter::class),
            'telebirr' => app(TelebirrAdapter::class),
            'cbe_birr' => app(CbeBirrAdapter::class),
        };

        $diagnostic = $adapter->testConnection();

        $record->last_tested_at = now();
        $record->last_test_status = (string) $diagnostic['status'];
        $record->last_test_message = mb_substr((string) $diagnostic['message'], 0, 500);
        $record->save();

        $this->auditService->log(
            action: 'payment_gateway.tested',
            auditable: $record,
            oldValues: null,
            newValues: [
                'status' => $record->last_test_status,
                'http_status' => $diagnostic['http_status'] ?? null,
            ],
            reason: 'Executed payment gateway connectivity test from Admin UI.',
            userId: $user->id,
        );

        if ($diagnostic['ok']) {
            return redirect()
                ->route('admin.payments.gateways.index')
                ->with('success', '['.strtoupper($normalized).'] '.$diagnostic['message']);
        }

        return redirect()
            ->route('admin.payments.gateways.index')
            ->withErrors([$normalized => '['.strtoupper($normalized).'] '.$diagnostic['message']]);
    }

    private function canManageGateways(User $user): bool
    {
        return $user->hasRole('super_admin')
            || $user->hasRole('platform_admin')
            || $user->hasRole('finance_manager')
            || $user->hasRole('finance_officer')
            || $user->hasPermission('payouts.policy.manage')
            || $user->hasPermission('payment.reconcile');
    }
}
