<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Administration\Models\AuditLog;
use App\Domains\Financial\Models\JournalPostingGroup;
use App\Domains\Lease\Enums\LeaseStatus;
use App\Domains\Lease\Models\Lease;
use App\Domains\Payment\Enums\PaymentMethod;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\Payment;
use App\Domains\Payment\Models\PaymentGatewayConfiguration;
use App\Domains\Property\Enums\PropertyStatus;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\RentalFinancial\Actions\GenerateRentScheduleAction;
use App\Domains\RentalFinancial\Enums\RentScheduleStatus;
use App\Domains\RentalFinancial\Models\RentSchedule;
use App\Domains\User\Models\User;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Tests\TestCase;

final class PaymentGatewayIntegrationAndAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $tenant;

    private User $landlord;

    private User $superAdmin;

    private User $financeManager;

    private RentSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);

        $this->tenant = $this->createUserWithRole('tenant', 'Tenant Dawit', '+251933100001');
        $this->landlord = $this->createUserWithRole('property_owner', 'Landlord Genet', '+251933100002');
        $this->superAdmin = $this->createUserWithRole('super_admin', 'Super Admin Bereket', '+251933100003');
        $this->financeManager = $this->createUserWithRole('finance_manager', 'Finance Manager Liya', '+251933100004');

        $category = PropertyCategory::query()->where('code', 'RES')->firstOrFail();
        $type = PropertyType::query()->where('code', 'VILLA')->firstOrFail();

        $property = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-AA-BOL-RES-0000303',
            'owner_id' => $this->landlord->id,
            'category_id' => $category->id,
            'property_type_id' => $type->id,
            'title_en' => 'Bole Gateway API Test Villa',
            'status' => PropertyStatus::Available,
            'verification_level' => 1,
        ]);

        $lease = Lease::query()->create([
            'uuid' => (string) Str::uuid(),
            'lease_code' => 'LSE-2026-000303',
            'property_id' => $property->id,
            'tenant_id' => $this->tenant->id,
            'landlord_id' => $this->landlord->id,
            'start_date' => '2026-12-01',
            'end_date' => '2027-11-30',
            'monthly_rent_etb' => 45000.00,
            'security_deposit_etb' => 45000.00,
            'payment_frequency' => 'monthly',
            'due_day_of_month' => 1,
            'status' => LeaseStatus::Active,
            'tenant_signed_at' => now(),
            'landlord_signed_at' => now(),
        ]);

        $this->schedule = app(GenerateRentScheduleAction::class)->execute($lease)->firstOrFail();
    }

    public function test_non_admin_and_non_finance_users_cannot_access_or_mutate_payment_gateways(): void
    {
        $buyer = $this->createUserWithRole('buyer', 'Buyer Tadesse', '+251933100005');
        $host = $this->createUserWithRole('host', 'Host Selamawit', '+251933100006');

        foreach ([$this->tenant, $this->landlord, $buyer, $host] as $unauthorized) {
            $this->actingAs($unauthorized)
                ->get(route('admin.payments.gateways.index'))
                ->assertForbidden();

            $this->actingAs($unauthorized)
                ->put(route('admin.payments.gateways.update', 'chapa'), [
                    'mode' => 'live',
                ])
                ->assertForbidden();

            $this->actingAs($unauthorized)
                ->post(route('admin.payments.gateways.toggle', 'telebirr'))
                ->assertForbidden();

            $this->actingAs($unauthorized)
                ->post(route('admin.payments.gateways.test', 'chapa'))
                ->assertForbidden();
        }

        $this->actingAs($this->financeManager)
            ->get(route('admin.payments.gateways.index'))
            ->assertOk()
            ->assertSee('Telebirr SuperApp')
            ->assertSee('Chapa Payment Gateway');
    }

    public function test_admin_can_save_encrypted_gateway_credentials_without_leaking_secrets_and_requires_keys_for_live_mode(): void
    {
        // Activating Chapa Live mode without a secret key must fail validation cleanly
        $this->actingAs($this->superAdmin)
            ->put(route('admin.payments.gateways.update', 'chapa'), [
                'mode' => 'live',
                'endpoint_url' => 'https://api.chapa.co/v1',
                'credentials' => [
                    'public_key' => 'CHAPUBK-PUBLIC-ONLY',
                    'secret_key' => '',
                ],
            ])
            ->assertSessionHasErrors('chapa');

        // Saving full encrypted credentials succeeds
        $rawSecret = 'CHASECK_LIVE_SUPER_SECRET_99887766';
        $rawWebhookSecret = 'wh_secret_very_private_5544';

        $this->actingAs($this->superAdmin)
            ->put(route('admin.payments.gateways.update', 'chapa'), [
                'mode' => 'live',
                'endpoint_url' => 'https://api.chapa.co/v1',
                'timeout_seconds' => 20,
                'credentials' => [
                    'public_key' => 'CHAPUBK-LIVE-PUBLIC-01',
                    'secret_key' => $rawSecret,
                    'webhook_secret' => $rawWebhookSecret,
                ],
            ])
            ->assertRedirect(route('admin.payments.gateways.index'))
            ->assertSessionHas('success');

        $record = PaymentGatewayConfiguration::query()->where('provider', 'chapa')->firstOrFail();
        $this->assertTrue($record->is_enabled);
        $this->assertSame('live', $record->mode);
        $this->assertNotSame($rawSecret, (string) $record->credentials_encrypted);

        $decrypted = $record->getCredentials();
        $this->assertSame($rawSecret, $decrypted['secret_key']);
        $this->assertSame($rawWebhookSecret, $decrypted['webhook_secret']);

        // Admin UI HTML must NEVER print the plaintext secret or webhook secret
        $page = $this->actingAs($this->superAdmin)->get(route('admin.payments.gateways.index'));
        $page->assertOk();
        $page->assertDontSee($rawSecret);
        $page->assertDontSee($rawWebhookSecret);
        $page->assertSee('7766'); // Tail mask visible

        // Saving timeout update with blank secret fields preserves encrypted secrets
        $this->actingAs($this->superAdmin)
            ->put(route('admin.payments.gateways.update', 'chapa'), [
                'mode' => 'live',
                'endpoint_url' => 'https://api.chapa.co/v1',
                'timeout_seconds' => 25,
                'credentials' => [
                    'public_key' => 'CHAPUBK-LIVE-PUBLIC-01',
                    'secret_key' => '',
                    'webhook_secret' => '',
                ],
            ])
            ->assertRedirect(route('admin.payments.gateways.index'));

        $reloaded = $record->fresh()->getCredentials();
        $this->assertSame($rawSecret, $reloaded['secret_key']);
        $this->assertSame($rawWebhookSecret, $reloaded['webhook_secret']);

        // Audit logs must NEVER persist raw secrets
        $audit = AuditLog::query()->where('action', 'payment_gateway.updated')->latest('id')->firstOrFail();
        $serializedAudit = json_encode($audit->toArray());
        $this->assertStringNotContainsString($rawSecret, (string) $serializedAudit);
        $this->assertStringNotContainsString($rawWebhookSecret, (string) $serializedAudit);
    }

    public function test_live_chapa_gateway_initializes_real_http_checkout_url_and_authoritatively_verifies_webhook(): void
    {
        $rawSecret = 'CHASECK_TEST_REAL_HTTP_KEY';
        $webhookSecret = 'chapa_wh_live_hmac_secret';

        $this->actingAs($this->superAdmin)
            ->put(route('admin.payments.gateways.update', 'chapa'), [
                'mode' => 'live',
                'endpoint_url' => 'https://api.chapa.co/v1',
                'timeout_seconds' => 15,
                'credentials' => [
                    'public_key' => 'CHAPUBK_TEST_HTTP',
                    'secret_key' => $rawSecret,
                    'webhook_secret' => $webhookSecret,
                ],
            ])
            ->assertRedirect();

        Http::fake([
            'https://api.chapa.co/v1/transaction/initialize' => Http::response([
                'message' => 'Hosted Link',
                'status' => 'success',
                'data' => [
                    'checkout_url' => 'https://checkout.chapa.co/checkout/payment/test-session-777',
                ],
            ], 200),
            'https://api.chapa.co/v1/transaction/verify/*' => Http::response([
                'message' => 'Payment details',
                'status' => 'success',
                'data' => [
                    'status' => 'success',
                    'amount' => 45000.00,
                    'currency' => 'ETB',
                    'reference' => 'CHP-VERIFIED-REF-777',
                ],
            ], 200),
        ]);

        // Tenant initiates card payment via Chapa Live API
        $this->actingAs($this->tenant)
            ->post(route('payments.initiate'), [
                'payable_type' => RentSchedule::class,
                'payable_id' => $this->schedule->id,
                'payment_method' => PaymentMethod::Card->value,
                'idempotency_key' => (string) Str::uuid(),
                'custom_amount_etb' => '45000.00',
            ])
            ->assertRedirect();

        $payment = Payment::query()->latest('id')->firstOrFail();

        Http::assertSent(static function (ClientRequest $request) use ($rawSecret, $payment): bool {
            return $request->url() === 'https://api.chapa.co/v1/transaction/initialize'
                && $request->hasHeader('Authorization', 'Bearer '.$rawSecret)
                && $request['tx_ref'] === $payment->reference_code
                && $request['amount'] === '45000.00';
        });

        $this->assertSame(
            'https://checkout.chapa.co/checkout/payment/test-session-777',
            $payment->metadata_json['provider_checkout_url'] ?? null
        );

        // Payment page shows returned hosted checkout link and disables sandbox simulator
        $showPage = $this->actingAs($this->tenant)->get(route('payments.show', $payment->uuid));
        $showPage->assertOk();
        $showPage->assertSee('https://checkout.chapa.co/checkout/payment/test-session-777');
        $showPage->assertSee('Continue to Provider Checkout');
        $showPage->assertDontSee('Local Sandbox Gateway Ready');

        $this->actingAs($this->tenant)
            ->post(route('payments.sandbox_complete', $payment->uuid), ['outcome' => 'success'])
            ->assertForbidden();

        // Signed Chapa webhook callback triggers authoritative verify GET before settling ledger
        $webhookPayload = [
            'event' => 'charge.complete',
            'event_id' => 'evt_chapa_live_777',
            'tx_ref' => $payment->reference_code,
            'reference' => 'CHP-VERIFIED-REF-777',
            'amount' => 45000.00,
            'currency' => 'ETB',
            'status' => 'success',
        ];
        $rawBody = (string) json_encode($webhookPayload, JSON_THROW_ON_ERROR);
        $sig = hash_hmac('sha256', $rawBody, $webhookSecret);

        $this->call(
            'POST',
            route('api.webhooks.payments', 'chapa'),
            [],
            [],
            [],
            [
                'CONTENT_TYPE' => 'application/json',
                'HTTP_x-chapa-signature' => $sig,
            ],
            $rawBody
        )->assertOk()->assertJsonPath('result.status', 'success');

        Http::assertSent(static fn (ClientRequest $req): bool => str_starts_with(
            $req->url(),
            'https://api.chapa.co/v1/transaction/verify/'
        ));

        $this->assertSame(PaymentStatus::Successful, $payment->fresh()->status);
        $this->assertSame(RentScheduleStatus::Paid, $this->schedule->fresh()->status);
        $this->assertTrue(
            JournalPostingGroup::query()
                ->where('source_type', Payment::class)
                ->where('source_id', $payment->id)
                ->exists()
        );
    }

    public function test_live_telebirr_gateway_sends_signed_order_request_and_handles_returned_url_and_errors(): void
    {
        $telebirrEndpoint = 'https://telebirr.example.test/ammapi/payment/service-openup/toTradeWebPay';

        $this->actingAs($this->financeManager)
            ->put(route('admin.payments.gateways.update', 'telebirr'), [
                'mode' => 'live',
                'endpoint_url' => $telebirrEndpoint,
                'timeout_seconds' => 12,
                'credentials' => [
                    'app_id' => 'TB_APP_9900',
                    'short_code' => '492019',
                    'app_key' => 'tb_secret_app_key_live',
                ],
            ])
            ->assertRedirect();

        Http::fake([
            $telebirrEndpoint => Http::sequence()
                ->push([
                    'code' => 200,
                    'msg' => 'success',
                    'data' => [
                        'prepayId' => 'TB-PREPAY-5544',
                        'toPayUrl' => 'https://h5.telebirr.example.test/pay?prepay=TB-PREPAY-5544',
                    ],
                ], 200)
                ->push([
                    'code' => 400,
                    'msg' => 'Invalid merchant signature',
                ], 400),
        ]);

        // 1. Successful Telebirr H5/WebPay handoff URL persistence & rendering
        $this->actingAs($this->tenant)
            ->post(route('payments.initiate'), [
                'payable_type' => RentSchedule::class,
                'payable_id' => $this->schedule->id,
                'payment_method' => PaymentMethod::Telebirr->value,
                'idempotency_key' => (string) Str::uuid(),
                'custom_amount_etb' => '45000.00',
            ])
            ->assertRedirect();

        $payment = Payment::query()->latest('id')->firstOrFail();

        Http::assertSent(static function (ClientRequest $request) use ($telebirrEndpoint, $payment): bool {
            return $request->url() === $telebirrEndpoint
                && $request['appId'] === 'TB_APP_9900'
                && $request['shortCode'] === '492019'
                && $request['outTradeNo'] === $payment->reference_code
                && $request['totalAmount'] === '45000.00'
                && ! empty($request['sign'])
                && $request['signType'] === 'HMAC-SHA256';
        });

        $this->assertSame('TB-PREPAY-5544', $payment->provider_transaction_reference);
        $this->assertSame(
            'https://h5.telebirr.example.test/pay?prepay=TB-PREPAY-5544',
            $payment->metadata_json['provider_checkout_url'] ?? null
        );

        $this->actingAs($this->tenant)
            ->get(route('payments.show', $payment->uuid))
            ->assertOk()
            ->assertSee('https://h5.telebirr.example.test/pay?prepay=TB-PREPAY-5544');

        // 2. Rejected gateway HTTP response rolls back and returns 422 JSON error
        $countBefore = Payment::query()->count();
        $this->actingAs($this->tenant)
            ->postJson(route('payments.initiate'), [
                'payable_type' => RentSchedule::class,
                'payable_id' => $this->schedule->id,
                'payment_method' => PaymentMethod::Telebirr->value,
                'idempotency_key' => (string) Str::uuid(),
                'custom_amount_etb' => '45000.00',
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        $this->assertSame($countBefore, Payment::query()->count());
    }

    public function test_gateway_test_connection_records_diagnostics(): void
    {
        $this->actingAs($this->superAdmin)
            ->put(route('admin.payments.gateways.update', 'chapa'), [
                'mode' => 'sandbox',
                'endpoint_url' => 'https://api.chapa.co/v1',
                'credentials' => [
                    'secret_key' => 'CHASECK_DIAG_1234',
                ],
            ])
            ->assertRedirect();

        Http::fake([
            'https://api.chapa.co/v1/banks' => Http::sequence()
                ->push(['message' => 'Banks retrieved', 'data' => []], 200)
                ->push(['message' => 'Invalid API key'], 401),
        ]);

        // Passing connectivity check
        $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.gateways.test', 'chapa'))
            ->assertRedirect(route('admin.payments.gateways.index'))
            ->assertSessionHas('success');

        $record = PaymentGatewayConfiguration::query()->where('provider', 'chapa')->firstOrFail();
        $this->assertSame('connected', $record->last_test_status);
        $this->assertNotNull($record->last_tested_at);

        // Failing 401 auth check
        $this->actingAs($this->superAdmin)
            ->post(route('admin.payments.gateways.test', 'chapa'))
            ->assertRedirect(route('admin.payments.gateways.index'))
            ->assertSessionHasErrors('chapa');

        $this->assertSame('auth_failed', $record->fresh()->last_test_status);
    }

    private function createUserWithRole(string $roleSlug, string $name, string $phone): User
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => $name,
            'email' => Str::slug($name).'.'.Str::random(4).'@ere.test',
            'phone' => $phone,
            'status' => 'active',
            'phone_verified_at' => now(),
            'verification_level' => 2,
        ]);

        $user->assignRoleBySlug($roleSlug);

        return $user;
    }
}
