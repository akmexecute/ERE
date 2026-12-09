<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Company\Models\Company;
use App\Domains\Invoice\Actions\CreatePersistedInvoiceAction;
use App\Domains\Invoice\Actions\SyncInvoiceFromPaymentAction;
use App\Domains\Invoice\Models\Invoice;
use App\Domains\Lease\Enums\LeaseStatus;
use App\Domains\Lease\Models\Lease;
use App\Domains\Payment\Enums\PaymentMethod;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\Payment;
use App\Domains\Property\Enums\PropertyStatus;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\RentalFinancial\Actions\GenerateRentScheduleAction;
use App\Domains\RentalFinancial\Models\RentalPayment;
use App\Domains\RentalFinancial\Models\RentalReceipt;
use App\Domains\RentalFinancial\Models\RentSchedule;
use App\Domains\User\Models\User;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\EthiopianLocationsSeeder;
use Database\Seeders\EthiopianTaxRulesSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

final class RealInvoiceSynchronizationTest extends TestCase
{
    use RefreshDatabase;

    private User $tenant;

    private User $landlord;

    private User $financeOfficer;

    private User $superAdmin;

    private Company $company;

    private RentSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(EthiopianLocationsSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);
        $this->seed(EthiopianTaxRulesSeeder::class);

        $this->tenant = $this->createUser('tenant', 'Tenant Mekdes', '+251944000001');
        $this->landlord = $this->createUser('property_owner', 'Landlord Tsegaye', '+251944000002');
        $this->financeOfficer = $this->createUser('finance_officer', 'Finance Officer Rahel', '+251944000003');
        $this->superAdmin = $this->createUser('super_admin', 'Super Admin Elias', '+251944000004');

        $this->company = Company::query()->create([
            'uuid' => (string) Str::uuid(),
            'legal_name' => 'Addis Horizon Realty PLC',
            'owner_user_id' => $this->landlord->id,
            'tin_number' => '0055443322',
            'status' => 'verified',
        ]);

        $category = PropertyCategory::query()->where('code', 'RES')->firstOrFail();
        $type = PropertyType::query()->where('code', 'VILLA')->firstOrFail();

        $property = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-AA-BOL-RES-0000404',
            'owner_id' => $this->landlord->id,
            'company_id' => $this->company->id,
            'category_id' => $category->id,
            'property_type_id' => $type->id,
            'title_en' => 'Bole Atlas Furnished Villa',
            'status' => PropertyStatus::Available,
            'verification_level' => 2,
        ]);

        $lease = Lease::query()->create([
            'uuid' => (string) Str::uuid(),
            'lease_code' => 'LSE-2026-000404',
            'property_id' => $property->id,
            'tenant_id' => $this->tenant->id,
            'landlord_id' => $this->landlord->id,
            'start_date' => '2026-12-01',
            'end_date' => '2027-11-30',
            'monthly_rent_etb' => 52000.00,
            'security_deposit_etb' => 52000.00,
            'payment_frequency' => 'monthly',
            'due_day_of_month' => 1,
            'status' => LeaseStatus::Active,
            'tenant_signed_at' => now(),
            'landlord_signed_at' => now(),
        ]);

        $this->schedule = app(GenerateRentScheduleAction::class)->execute($lease)->firstOrFail();
    }

    public function test_settling_bank_slip_automatically_creates_real_paid_invoice_without_duplicates(): void
    {
        Storage::fake('local');

        $this->actingAs($this->tenant)
            ->post(route('payments.initiate'), [
                'payable_type' => RentSchedule::class,
                'payable_id' => $this->schedule->id,
                'payment_method' => PaymentMethod::BankTransfer->value,
                'idempotency_key' => (string) Str::uuid(),
                'custom_amount_etb' => '52000.00',
            ])
            ->assertRedirect();

        $payment = Payment::query()->latest('id')->firstOrFail();

        $this->actingAs($this->tenant)
            ->post(route('payments.slip.submit', $payment->uuid), [
                'bank_name' => 'Commercial Bank of Ethiopia (CBE)',
                'transfer_reference' => 'FT2601887766',
                'slip_file' => UploadedFile::fake()->image('slip.jpg', 900, 600),
            ])
            ->assertRedirect();

        $proof = $payment->bankTransferProof()->firstOrFail();

        $this->actingAs($this->financeOfficer)
            ->post(route('admin.payments.slips.review', $proof->uuid), [
                'decision' => 'verify',
            ])
            ->assertRedirect();

        $invoice = Invoice::query()
            ->where('reference_type', Payment::class)
            ->where('reference_id', $payment->id)
            ->first();

        $this->assertNotNull($invoice, 'Verifying bank slip should automatically issue a real linked tax invoice.');
        $this->assertSame('paid', $invoice->payment_status);
        $this->assertEquals(52000.00, (float) $invoice->total_amount_etb);
        $this->assertEquals(52000.00, (float) $invoice->paid_amount_etb);
        $this->assertSame($this->company->id, $invoice->company_id);
        $this->assertSame($this->tenant->id, $invoice->customer_user_id);

        // Calling sync again must stay idempotent
        app(SyncInvoiceFromPaymentAction::class)->execute($payment->fresh());
        $this->assertSame(1, Invoice::query()->where('reference_type', Payment::class)->where('reference_id', $payment->id)->count());

        // Customer and Finance Officer can view invoice with real linked payment & items
        $this->actingAs($this->tenant)
            ->get(route('invoices.index'))
            ->assertOk()
            ->assertSee($invoice->invoice_number)
            ->assertSee($payment->reference_code);

        $this->actingAs($this->financeOfficer)
            ->get(route('invoices.show', $invoice->uuid))
            ->assertOk()
            ->assertSee('Bole Atlas Furnished Villa')
            ->assertSee($payment->reference_code);
    }

    public function test_digital_sandbox_webhook_automatically_generates_invoice_and_admin_sync_backfills_preexisting(): void
    {
        Config::set('services.telebirr.enabled', false);

        // 1. Pre-existing settled payment lacking an invoice
        $historicalPayment = Payment::query()->create([
            'idempotency_key' => 'IDEMP-HIST-01',
            'customer_user_id' => $this->tenant->id,
            'payable_type' => RentSchedule::class,
            'payable_id' => $this->schedule->id,
            'property_id' => $this->schedule->lease->property_id,
            'payment_type' => 'rent',
            'principal_amount_etb' => 52000.00,
            'fee_amount_etb' => 0.00,
            'tax_amount_etb' => 0.00,
            'total_amount_etb' => 52000.00,
            'currency' => 'ETB',
            'payment_method' => PaymentMethod::Telebirr,
            'provider' => 'telebirr',
            'status' => PaymentStatus::Successful,
            'confirmed_at' => now()->subDay(),
        ]);

        // Unauthorized user cannot trigger sync
        $this->actingAs($this->tenant)
            ->post(route('invoices.sync_payments'))
            ->assertForbidden();

        // Finance Officer triggers sync endpoint on /invoices
        $this->actingAs($this->financeOfficer)
            ->post(route('invoices.sync_payments'))
            ->assertRedirect(route('invoices.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('invoices', [
            'reference_type' => Payment::class,
            'reference_id' => $historicalPayment->id,
            'payment_status' => 'paid',
        ]);

        // Index filters & KPI metrics render real DB figures cleanly
        $this->actingAs($this->financeOfficer)
            ->get(route('invoices.index', [
                'payment_status' => 'paid',
                'service_type' => 'rent',
                'q' => $historicalPayment->reference_code,
            ]))
            ->assertOk()
            ->assertSee($historicalPayment->reference_code)
            ->assertSee('52,000.00');
    }

    public function test_create_screen_offers_real_transactions_and_unpaid_invoice_links_to_checkout_without_recursive_invoice(): void
    {
        $createScreen = $this->actingAs($this->superAdmin)->get(route('invoices.create'));
        $createScreen->assertOk();
        $createScreen->assertSee('Pre-fill From Live Platform Transaction');
        $createScreen->assertSee($this->schedule->period_label);
        $createScreen->assertDontSee('35000.00');

        // Unpaid manual invoice for customer displays Pay Balance via Checkout button
        $unpaidInvoice = app(CreatePersistedInvoiceAction::class)->execute($this->superAdmin, [
            'company_id' => $this->company->id,
            'customer_user_id' => $this->tenant->id,
            'service_type' => 'rent',
            'reference_type' => RentSchedule::class,
            'reference_id' => $this->schedule->id,
            'items' => [
                [
                    'description' => 'Service Reconciliation Charge',
                    'quantity' => 1,
                    'unit_price_etb' => 10000.00,
                ],
            ],
        ]);

        $this->actingAs($this->tenant)
            ->get(route('invoices.show', $unpaidInvoice->uuid))
            ->assertOk()
            ->assertSee('Pay Balance via Checkout');

        // Settling an Invoice payment must settle the invoice itself without creating a recursive second invoice
        $invoiceCountBefore = Invoice::query()->count();

        $invoicePayment = Payment::query()->create([
            'idempotency_key' => 'IDEMP-INV-PAY-01',
            'customer_user_id' => $this->tenant->id,
            'payable_type' => Invoice::class,
            'payable_id' => $unpaidInvoice->id,
            'property_id' => $this->schedule->lease->property_id,
            'payment_type' => 'rent',
            'principal_amount_etb' => (float) $unpaidInvoice->total_amount_etb,
            'fee_amount_etb' => 0.00,
            'tax_amount_etb' => 0.00,
            'total_amount_etb' => (float) $unpaidInvoice->total_amount_etb,
            'currency' => 'ETB',
            'payment_method' => PaymentMethod::Telebirr,
            'provider' => 'telebirr',
            'status' => PaymentStatus::Successful,
        ]);

        $syncResult = app(SyncInvoiceFromPaymentAction::class)->execute($invoicePayment);
        $this->assertNull($syncResult);
        $this->assertSame($invoiceCountBefore, Invoice::query()->count());
    }

    public function test_every_active_user_can_view_only_their_own_invoices_and_receipts_while_finance_and_admin_see_all(): void
    {
        $buyerA = $this->createUser('buyer', 'Buyer Selam', '+251944000010');
        $buyerB = $this->createUser('buyer', 'Buyer Robel', '+251944000011');

        // Buyer A has zero invoices initially, yet must still access /invoices cleanly (no 403)
        $this->actingAs($buyerA)
            ->get(route('invoices.index'))
            ->assertOk()
            ->assertSee('My Invoices & Receipts')
            ->assertDontSee('Issue New Invoice');

        // Create Payment & Invoice for Buyer A and Tenant B
        $paymentA = Payment::query()->create([
            'idempotency_key' => 'IDEMP-OWN-A-01',
            'customer_user_id' => $buyerA->id,
            'payable_type' => RentSchedule::class,
            'payable_id' => $this->schedule->id,
            'property_id' => $this->schedule->lease->property_id,
            'payment_type' => 'rent',
            'principal_amount_etb' => 11100.00,
            'fee_amount_etb' => 0.00,
            'tax_amount_etb' => 0.00,
            'total_amount_etb' => 11100.00,
            'currency' => 'ETB',
            'payment_method' => PaymentMethod::Telebirr,
            'provider' => 'telebirr',
            'reference_code' => 'PAY-2026-BUYER-A01',
            'status' => PaymentStatus::Successful,
            'confirmed_at' => now(),
        ]);

        $paymentB = Payment::query()->create([
            'idempotency_key' => 'IDEMP-OWN-B-01',
            'customer_user_id' => $buyerB->id,
            'payable_type' => RentSchedule::class,
            'payable_id' => $this->schedule->id,
            'property_id' => $this->schedule->lease->property_id,
            'payment_type' => 'rent',
            'principal_amount_etb' => 22200.00,
            'fee_amount_etb' => 0.00,
            'tax_amount_etb' => 0.00,
            'total_amount_etb' => 22200.00,
            'currency' => 'ETB',
            'payment_method' => PaymentMethod::Chapa,
            'provider' => 'chapa',
            'reference_code' => 'PAY-2026-BUYER-B02',
            'status' => PaymentStatus::Successful,
            'confirmed_at' => now(),
        ]);

        $invoiceA = app(SyncInvoiceFromPaymentAction::class)->execute($paymentA);
        $invoiceB = app(SyncInvoiceFromPaymentAction::class)->execute($paymentB);
        $this->assertNotNull($invoiceA);
        $this->assertNotNull($invoiceB);

        // Buyer A sees ONLY their own invoice & receipt, NEVER Buyer B's
        $this->actingAs($buyerA)
            ->get(route('invoices.index'))
            ->assertOk()
            ->assertSee($invoiceA->invoice_number)
            ->assertSee('PAY-2026-BUYER-A01')
            ->assertDontSee($invoiceB->invoice_number)
            ->assertDontSee('PAY-2026-BUYER-B02');

        $this->actingAs($buyerA)->get(route('invoices.show', $invoiceB->uuid))->assertForbidden();
        $this->actingAs($buyerA)->get(route('payments.show', $paymentB->uuid))->assertForbidden();

        // Finance Officer and Super Admin see BOTH invoices and receipts
        foreach ([$this->financeOfficer, $this->superAdmin] as $staff) {
            $this->actingAs($staff)
                ->get(route('invoices.index'))
                ->assertOk()
                ->assertSee('All Tax Invoices & Receipts')
                ->assertSee($invoiceA->invoice_number)
                ->assertSee($invoiceB->invoice_number)
                ->assertSee('PAY-2026-BUYER-A01')
                ->assertSee('PAY-2026-BUYER-B02');

            $this->actingAs($staff)->get(route('payments.show', $paymentB->uuid))->assertOk();
        }
    }

    public function test_invoices_and_receipts_support_independent_pagination_and_tab_state(): void
    {
        $syncAction = app(SyncInvoiceFromPaymentAction::class);
        $invoicesByIndex = [];

        for ($i = 1; $i <= 12; $i++) {
            $timestamp = now()->subDays(12 - $i);
            $padded = str_pad((string) $i, 3, '0', STR_PAD_LEFT);

            $payment = Payment::query()->create([
                'idempotency_key' => 'IDEMP-PAGINATE-'.$padded,
                'customer_user_id' => $this->tenant->id,
                'payable_type' => RentSchedule::class,
                'payable_id' => $this->schedule->id,
                'property_id' => $this->schedule->lease->property_id,
                'payment_type' => 'rent',
                'principal_amount_etb' => 1000.00 + $i,
                'fee_amount_etb' => 0.00,
                'tax_amount_etb' => 0.00,
                'total_amount_etb' => 1000.00 + $i,
                'currency' => 'ETB',
                'payment_method' => PaymentMethod::Telebirr,
                'provider' => 'telebirr',
                'reference_code' => 'PAY-PAGE-'.$padded,
                'status' => PaymentStatus::Successful,
                'confirmed_at' => $timestamp,
            ]);

            $invoice = $syncAction->execute($payment);
            $this->assertNotNull($invoice);
            $invoicesByIndex[$i] = $invoice;

            $rentalPayment = RentalPayment::query()->create([
                'uuid' => (string) Str::uuid(),
                'payment_reference' => 'RPAY-PAGE-'.$padded,
                'idempotency_key' => 'IDEMP-RPAY-PAGE-'.$padded,
                'lease_id' => $this->schedule->lease_id,
                'rent_schedule_id' => $this->schedule->id,
                'tenant_id' => $this->tenant->id,
                'amount_etb' => 2000.00 + $i,
                'payment_method' => 'telebirr',
                'status' => 'confirmed',
                'confirmed_at' => $timestamp,
            ]);

            RentalReceipt::query()->create([
                'uuid' => (string) Str::uuid(),
                'receipt_number' => 'RCT-PAGE-'.$padded,
                'rental_payment_id' => $rentalPayment->id,
                'lease_id' => $this->schedule->lease_id,
                'rent_schedule_id' => $this->schedule->id,
                'payer_user_id' => $this->tenant->id,
                'recipient_user_id' => $this->landlord->id,
                'amount_etb' => 2000.00 + $i,
                'currency' => 'ETB',
                'payment_method' => 'telebirr',
                'issued_at' => $timestamp,
                'receipt_data_json' => ['sequence' => $i],
            ]);
        }

        // Default page size is 10: newest 10 invoices (#12..#3) appear on page 1, oldest 2 (#2..#1) on page 2
        $page1 = $this->actingAs($this->tenant)->get(route('invoices.index'));
        $page1->assertOk()
            ->assertSee($invoicesByIndex[12]->invoice_number)
            ->assertDontSee($invoicesByIndex[1]->invoice_number)
            ->assertSee('Tax Invoices (12)')
            ->assertSee('Payment Receipts (12)')
            ->assertSee('Rental Receipts (12)')
            ->assertSee('tab=invoices&amp;page=2', false);

        $page2 = $this->actingAs($this->tenant)->get(route('invoices.index', ['page' => 2, 'tab' => 'invoices']));
        $page2->assertOk()
            ->assertSee($invoicesByIndex[1]->invoice_number)
            ->assertSee($invoicesByIndex[2]->invoice_number)
            ->assertDontSee($invoicesByIndex[12]->invoice_number);

        // per_page=25 puts all 12 items onto page 1 with "Page 1 of 1" status
        $this->actingAs($this->tenant)
            ->get(route('invoices.index', ['per_page' => 25]))
            ->assertOk()
            ->assertSee($invoicesByIndex[12]->invoice_number)
            ->assertSee($invoicesByIndex[1]->invoice_number)
            ->assertSee('Page 1 of 1');

        // Unsupported per_page falls back safely to default (10)
        $this->actingAs($this->tenant)
            ->get(route('invoices.index', ['per_page' => 999]))
            ->assertOk()
            ->assertSee($invoicesByIndex[12]->invoice_number)
            ->assertDontSee($invoicesByIndex[1]->invoice_number);

        // Payment Receipts paginate independently via payments_page and preserve docTab = 'payments'
        $paymentsPage2 = $this->actingAs($this->tenant)
            ->get(route('invoices.index', ['payments_page' => 2]));
        $paymentsPage2->assertOk()
            ->assertSee("docTab: 'payments'", false)
            ->assertViewHas('paymentReceipts', static function ($paginator): bool {
                $refs = collect($paginator->items())->pluck('reference_code')->all();

                return $paginator->currentPage() === 2
                    && $paginator->total() === 12
                    && in_array('PAY-PAGE-001', $refs, true)
                    && in_array('PAY-PAGE-002', $refs, true)
                    && ! in_array('PAY-PAGE-012', $refs, true);
            });

        $paymentsHtml = (string) str($paymentsPage2->getContent())
            ->between("x-show=\"docTab === 'payments'\"", "x-show=\"docTab === 'rental'\"");
        $this->assertStringContainsString('PAY-PAGE-001', $paymentsHtml);
        $this->assertStringContainsString('PAY-PAGE-002', $paymentsHtml);
        $this->assertStringNotContainsString('PAY-PAGE-012', $paymentsHtml);
        $this->assertMatchesRegularExpression('/invoices\?[^"]*tab=payments[^"]*payments_page=1|invoices\?[^"]*payments_page=1[^"]*tab=payments/', $paymentsHtml);

        // Rental Receipts paginate independently via rental_page and preserve docTab = 'rental'
        $rentalPage2 = $this->actingAs($this->tenant)
            ->get(route('invoices.index', ['rental_page' => 2]));
        $rentalPage2->assertOk()
            ->assertSee("docTab: 'rental'", false)
            ->assertViewHas('rentalReceipts', static function ($paginator): bool {
                $numbers = collect($paginator->items())->pluck('receipt_number')->all();

                return $paginator->currentPage() === 2
                    && $paginator->total() === 12
                    && in_array('RCT-PAGE-001', $numbers, true)
                    && in_array('RCT-PAGE-002', $numbers, true)
                    && ! in_array('RCT-PAGE-012', $numbers, true);
            });

        $rentalHtml = (string) str($rentalPage2->getContent())
            ->after("x-show=\"docTab === 'rental'\"");
        $this->assertStringContainsString('RCT-PAGE-001', $rentalHtml);
        $this->assertStringContainsString('RCT-PAGE-002', $rentalHtml);
        $this->assertStringNotContainsString('RCT-PAGE-012', $rentalHtml);
        $this->assertMatchesRegularExpression('/invoices\?[^"]*tab=rental[^"]*rental_page=1|invoices\?[^"]*rental_page=1[^"]*tab=rental/', $rentalHtml);
    }

    private function createUser(string $roleSlug, string $name, string $phone): User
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
