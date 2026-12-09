<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Financial\Models\JournalPostingGroup;
use App\Domains\Lease\Enums\LeaseStatus;
use App\Domains\Lease\Models\Lease;
use App\Domains\Payment\Enums\PaymentMethod;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Enums\PurchaseAllocationStatus;
use App\Domains\Payment\Models\Payment;
use App\Domains\Property\Enums\PropertyStatus;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\RentalFinancial\Actions\GenerateRentScheduleAction;
use App\Domains\RentalFinancial\Enums\RentalPaymentStatus;
use App\Domains\RentalFinancial\Enums\RentScheduleStatus;
use App\Domains\RentalFinancial\Models\RentalPayment;
use App\Domains\RentalFinancial\Models\RentalReceipt;
use App\Domains\RentalFinancial\Models\RentSchedule;
use App\Domains\User\Models\User;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class RentScheduleCheckoutAndSandboxPaymentTest extends TestCase
{
    use RefreshDatabase;

    private User $tenant;

    private User $landlord;

    private Lease $lease;

    private RentSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);

        $this->tenant = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Tenant Abebe',
            'phone' => '+251911234567',
            'status' => 'active',
            'phone_verified_at' => now(),
            'verification_level' => 1,
        ]);
        $this->tenant->assignRoleBySlug('tenant');

        $this->landlord = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Landlord User101',
            'phone' => '+251953521035',
            'status' => 'active',
            'phone_verified_at' => now(),
            'verification_level' => 1,
        ]);
        $this->landlord->assignRoleBySlug('property_owner');

        $category = PropertyCategory::query()->where('code', 'RES')->firstOrFail();
        $type = PropertyType::query()->where('code', 'VILLA')->firstOrFail();

        $property = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-MQX-GEN-RES-00000099',
            'owner_id' => $this->landlord->id,
            'category_id' => $category->id,
            'property_type_id' => $type->id,
            'title_en' => 'lease2',
            'status' => PropertyStatus::Available,
            'verification_level' => 1,
        ]);

        $this->lease = Lease::query()->create([
            'uuid' => (string) Str::uuid(),
            'lease_code' => 'LSE-2026-0000099',
            'property_id' => $property->id,
            'tenant_id' => $this->tenant->id,
            'landlord_id' => $this->landlord->id,
            'start_date' => now()->startOfMonth()->addMonth()->addDays(4)->toDateString(),
            'end_date' => now()->startOfMonth()->addMonths(13)->subDay()->toDateString(),
            'monthly_rent_etb' => 9000001.00,
            'security_deposit_etb' => 9000001.00,
            'payment_frequency' => 'quarterly',
            'due_day_of_month' => 5,
            'status' => LeaseStatus::Active,
            'tenant_signed_at' => now(),
            'landlord_signed_at' => now(),
        ]);

        $schedules = app(GenerateRentScheduleAction::class)->execute($this->lease);
        $this->schedule = $schedules->firstOrFail();
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function digitalPaymentMethods(): array
    {
        return [
            'telebirr' => [PaymentMethod::Telebirr->value, 'Telebirr'],
            'cbe_birr' => [PaymentMethod::CbeBirr->value, 'CBE Birr'],
            'card' => [PaymentMethod::Card->value, 'Debit / Credit Card'],
        ];
    }

    public function test_unauthorized_actor_is_forbidden_from_tenant_rent_schedule_checkout_and_sandbox(): void
    {
        $checkoutUrl = route('payments.checkout', [
            'payable_type' => RentSchedule::class,
            'payable_id' => $this->schedule->id,
        ]);

        // Landlord does not owe rent on this schedule
        $this->actingAs($this->landlord)
            ->get($checkoutUrl)
            ->assertForbidden();

        // Stranger cannot initiate payment
        $stranger = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Stranger',
            'phone' => '+251911998877',
            'status' => 'active',
        ]);

        $this->actingAs($stranger)
            ->postJson(route('payments.initiate'), [
                'payable_type' => RentSchedule::class,
                'payable_id' => $this->schedule->id,
                'payment_method' => PaymentMethod::Telebirr->value,
            ])
            ->assertStatus(422);

        $payment = Payment::query()->create([
            'idempotency_key' => 'IDEMP-OWNER-GUARD-01',
            'customer_user_id' => $this->tenant->id,
            'payable_type' => RentSchedule::class,
            'payable_id' => $this->schedule->id,
            'property_id' => $this->lease->property_id,
            'payment_type' => 'rent',
            'principal_amount_etb' => 27000003.00,
            'fee_amount_etb' => 0.00,
            'tax_amount_etb' => 0.00,
            'total_amount_etb' => 27000003.00,
            'currency' => 'ETB',
            'payment_method' => PaymentMethod::Telebirr,
            'provider' => 'telebirr',
            'status' => PaymentStatus::Pending,
        ]);

        $this->actingAs($this->landlord)
            ->post(route('payments.sandbox_complete', $payment->uuid), ['outcome' => 'success'])
            ->assertForbidden();
    }

    #[DataProvider('digitalPaymentMethods')]
    public function test_tenant_can_initiate_and_complete_digital_rent_payment_via_sandbox_webhook(
        string $method,
        string $expectedLabel
    ): void {
        Config::set('services.telebirr.enabled', false);
        Config::set('services.cbe_birr.enabled', false);
        Config::set('services.chapa.enabled', false);

        $checkoutUrl = route('payments.checkout', [
            'payable_type' => RentSchedule::class,
            'payable_id' => $this->schedule->id,
        ]);

        $checkoutResponse = $this->actingAs($this->tenant)->get($checkoutUrl);
        $checkoutResponse->assertOk();
        $checkoutResponse->assertSee('Proceed with Payment');
        $checkoutResponse->assertSee('pageshow.window', false);

        $initiateResponse = $this->actingAs($this->tenant)->post(route('payments.initiate'), [
            'payable_type' => RentSchedule::class,
            'payable_id' => $this->schedule->id,
            'payment_method' => $method,
            'idempotency_key' => (string) Str::uuid(),
            'custom_amount_etb' => '27000003.00',
        ]);

        $payment = Payment::query()->latest('id')->firstOrFail();
        $initiateResponse->assertRedirect(route('payments.show', $payment->uuid));

        // Payment details screen must expose digital completion UI instead of a dead-end PENDING status
        $showResponse = $this->actingAs($this->tenant)->get(route('payments.show', $payment->uuid));
        $showResponse->assertOk();
        $showResponse->assertSee('Complete Digital Payment');
        $showResponse->assertSee($expectedLabel);
        $showResponse->assertSee('Authorize &amp; Complete Payment', false);

        // Execute sandbox settlement through the real signed webhook pipeline
        $completeResponse = $this->actingAs($this->tenant)->post(route('payments.sandbox_complete', $payment->uuid), [
            'outcome' => 'success',
        ]);
        $completeResponse->assertRedirect(route('payments.show', $payment->uuid));
        $completeResponse->assertSessionHas('status');

        $payment->refresh();
        $this->schedule->refresh();

        $this->assertSame(PaymentStatus::Successful, $payment->status);
        $this->assertSame(PurchaseAllocationStatus::Allocated, $payment->allocation_status);
        $this->assertNotNull($payment->confirmed_at);

        // Balanced journal entry created
        $postingGroup = JournalPostingGroup::query()
            ->where('source_type', Payment::class)
            ->where('source_id', $payment->id)
            ->first();
        $this->assertNotNull($postingGroup);
        $this->assertTrue($postingGroup->is_balanced);

        // RentSchedule + RentalPayment + Official RentalReceipt created & reconciled
        $this->assertSame(RentScheduleStatus::Paid, $this->schedule->status);
        $this->assertSame(27000003.00, (float) $this->schedule->confirmed_paid_etb);
        $this->assertSame(0.00, (float) $this->schedule->outstanding_balance_etb);

        $rentalPayment = RentalPayment::query()
            ->where('idempotency_key', 'payment_'.$payment->uuid)
            ->first();
        $this->assertNotNull($rentalPayment);
        $this->assertSame(RentalPaymentStatus::Confirmed, $rentalPayment->status);

        $receipt = RentalReceipt::query()
            ->where('rental_payment_id', $rentalPayment->id)
            ->first();
        $this->assertNotNull($receipt);

        // Subsequent reconcileFinancials() preserves paid balance
        $this->schedule->reconcileFinancials();
        $this->assertSame(RentScheduleStatus::Paid, $this->schedule->fresh()->status);
        $this->assertSame(27000003.00, (float) $this->schedule->fresh()->confirmed_paid_etb);

        // Checkout screen now reflects fully paid state and blocks re-initiation
        $paidCheckout = $this->actingAs($this->tenant)->get($checkoutUrl);
        $paidCheckout->assertOk();
        $paidCheckout->assertSee('This payment obligation is already settled in full.');

        $this->actingAs($this->tenant)
            ->from($checkoutUrl)
            ->post(route('payments.initiate'), [
                'payable_type' => RentSchedule::class,
                'payable_id' => $this->schedule->id,
                'payment_method' => $method,
                'idempotency_key' => (string) Str::uuid(),
                'custom_amount_etb' => '27000003.00',
            ])
            ->assertRedirect($checkoutUrl)
            ->assertSessionHasErrors(['error' => 'This rent schedule period has already been paid in full.']);
    }

    public function test_duplicate_pending_rent_schedule_payments_preserve_excess_funds_in_account_2040(): void
    {
        Config::set('services.telebirr.enabled', false);

        // Two pending intents created before settlement (reproduces user double-submit history)
        $this->actingAs($this->tenant)->post(route('payments.initiate'), [
            'payable_type' => RentSchedule::class,
            'payable_id' => $this->schedule->id,
            'payment_method' => PaymentMethod::Telebirr->value,
            'idempotency_key' => (string) Str::uuid(),
        ]);
        $firstPayment = Payment::query()->latest('id')->firstOrFail();

        $this->actingAs($this->tenant)->post(route('payments.initiate'), [
            'payable_type' => RentSchedule::class,
            'payable_id' => $this->schedule->id,
            'payment_method' => PaymentMethod::Telebirr->value,
            'idempotency_key' => (string) Str::uuid(),
        ]);
        $secondPayment = Payment::query()->latest('id')->firstOrFail();

        $this->actingAs($this->tenant)
            ->post(route('payments.sandbox_complete', $secondPayment->uuid), ['outcome' => 'success'])
            ->assertRedirect();

        $this->actingAs($this->tenant)
            ->post(route('payments.sandbox_complete', $firstPayment->uuid), ['outcome' => 'success'])
            ->assertRedirect();

        $firstPayment->refresh();
        $this->schedule->refresh();

        $this->assertSame(PurchaseAllocationStatus::ReconciliationRequired, $firstPayment->allocation_status);
        $this->assertSame(27000003.00, (float) $firstPayment->unapplied_amount_etb);
        $this->assertSame(27000003.00, (float) $this->schedule->confirmed_paid_etb);
        $this->assertSame(0.00, (float) $this->schedule->outstanding_balance_etb);
    }

    public function test_sandbox_endpoint_supports_failed_outcome_and_blocks_live_or_production_modes(): void
    {
        Config::set('services.telebirr.enabled', false);

        $this->actingAs($this->tenant)->post(route('payments.initiate'), [
            'payable_type' => RentSchedule::class,
            'payable_id' => $this->schedule->id,
            'payment_method' => PaymentMethod::Telebirr->value,
            'idempotency_key' => (string) Str::uuid(),
        ]);
        $payment = Payment::query()->latest('id')->firstOrFail();

        // Failed sandbox outcome updates payment cleanly without marking RentSchedule paid
        $this->actingAs($this->tenant)
            ->post(route('payments.sandbox_complete', $payment->uuid), ['outcome' => 'failed'])
            ->assertRedirect(route('payments.show', $payment->uuid));

        $this->assertSame(PaymentStatus::Failed, $payment->fresh()->status);
        $this->assertSame(RentScheduleStatus::Upcoming, $this->schedule->fresh()->status);

        // Enabled live gateway rejects sandbox settlement
        Config::set('services.telebirr.enabled', true);

        $livePayment = Payment::query()->create([
            'idempotency_key' => 'IDEMP-LIVE-GATE-01',
            'customer_user_id' => $this->tenant->id,
            'payable_type' => RentSchedule::class,
            'payable_id' => $this->schedule->id,
            'property_id' => $this->lease->property_id,
            'payment_type' => 'rent',
            'principal_amount_etb' => 27000003.00,
            'fee_amount_etb' => 0.00,
            'tax_amount_etb' => 0.00,
            'total_amount_etb' => 27000003.00,
            'currency' => 'ETB',
            'payment_method' => PaymentMethod::Telebirr,
            'provider' => 'telebirr',
            'status' => PaymentStatus::Pending,
        ]);

        $this->actingAs($this->tenant)
            ->post(route('payments.sandbox_complete', $livePayment->uuid), ['outcome' => 'success'])
            ->assertForbidden();
    }
}
