<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Administration\Models\AuditLog;
use App\Domains\Lease\Enums\LeaseStatus;
use App\Domains\Lease\Models\Lease;
use App\Domains\Payment\Enums\PaymentMethod;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\Payment;
use App\Domains\Payment\Models\ReceivingPaymentAccount;
use App\Domains\Payment\Services\Adapters\BankTransferAdapter;
use App\Domains\Property\Enums\PropertyStatus;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\RentalFinancial\Actions\GenerateRentScheduleAction;
use App\Domains\RentalFinancial\Models\RentSchedule;
use App\Domains\User\Models\User;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ReceivingPaymentAccountsAndCheckoutTest extends TestCase
{
    use RefreshDatabase;

    private User $tenant;

    private User $landlord;

    private User $financeOfficer;

    private User $superAdmin;

    private RentSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);

        $this->tenant = $this->createUserWithRole('tenant', 'Tenant Alemu', '+251922110001');
        $this->landlord = $this->createUserWithRole('property_owner', 'Landlord Marta', '+251922110002');
        $this->financeOfficer = $this->createUserWithRole('finance_officer', 'Finance Officer Kidist', '+251922110003');
        $this->superAdmin = $this->createUserWithRole('super_admin', 'Super Admin Samuel', '+251922110004');

        $category = PropertyCategory::query()->where('code', 'RES')->firstOrFail();
        $type = PropertyType::query()->where('code', 'VILLA')->firstOrFail();

        $property = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-AA-KZK-RES-0000202',
            'owner_id' => $this->landlord->id,
            'category_id' => $category->id,
            'property_type_id' => $type->id,
            'title_en' => 'Kazanchis Escrow Account Test Villa',
            'status' => PropertyStatus::Available,
            'verification_level' => 1,
        ]);

        $lease = Lease::query()->create([
            'uuid' => (string) Str::uuid(),
            'lease_code' => 'LSE-2026-000202',
            'property_id' => $property->id,
            'tenant_id' => $this->tenant->id,
            'landlord_id' => $this->landlord->id,
            'start_date' => '2026-12-01',
            'end_date' => '2027-11-30',
            'monthly_rent_etb' => 60000.00,
            'security_deposit_etb' => 60000.00,
            'payment_frequency' => 'monthly',
            'due_day_of_month' => 1,
            'status' => LeaseStatus::Active,
            'tenant_signed_at' => now(),
            'landlord_signed_at' => now(),
        ]);

        $this->schedule = app(GenerateRentScheduleAction::class)->execute($lease)->firstOrFail();
    }

    public function test_migration_seeds_default_official_escrow_accounts(): void
    {
        $this->assertDatabaseHas('receiving_payment_accounts', [
            'bank_name' => 'Commercial Bank of Ethiopia (CBE)',
            'account_number' => '1000293847561',
            'is_active' => true,
            'is_primary' => true,
        ]);

        $this->assertDatabaseHas('receiving_payment_accounts', [
            'bank_name' => 'Awash International Bank',
            'account_number' => '01425896321400',
            'is_active' => true,
        ]);

        $checkoutResponse = $this->actingAs($this->tenant)->get($this->checkoutUrl());
        $checkoutResponse->assertOk();
        $checkoutResponse->assertSee('Official Escrow Bank Accounts');
        $checkoutResponse->assertSee('1000293847561');
        $checkoutResponse->assertSee('01425896321400');
    }

    public function test_non_finance_users_cannot_access_or_mutate_escrow_accounts(): void
    {
        $buyer = $this->createUserWithRole('buyer', 'Standard Buyer', '+251922110005');
        $host = $this->createUserWithRole('host', 'Standard Host', '+251922110006');
        $existing = ReceivingPaymentAccount::query()->firstOrFail();

        foreach ([$this->tenant, $this->landlord, $buyer, $host] as $unauthorizedUser) {
            $this->actingAs($unauthorizedUser)
                ->get(route('admin.payments.accounts.index'))
                ->assertForbidden();

            $this->actingAs($unauthorizedUser)
                ->post(route('admin.payments.accounts.store'), [
                    'bank_name' => 'Unauthorized Bank',
                    'account_name' => 'Unauthorized',
                    'account_number' => '999999999',
                ])
                ->assertForbidden();

            $this->actingAs($unauthorizedUser)
                ->put(route('admin.payments.accounts.update', $existing->uuid), [
                    'bank_name' => 'Tampered Bank',
                    'account_name' => 'Tampered',
                    'account_number' => '888888888',
                ])
                ->assertForbidden();

            $this->actingAs($unauthorizedUser)
                ->post(route('admin.payments.accounts.toggle', $existing->uuid))
                ->assertForbidden();

            $this->actingAs($unauthorizedUser)
                ->delete(route('admin.payments.accounts.destroy', $existing->uuid))
                ->assertForbidden();
        }
    }

    public function test_finance_officer_and_admin_can_perform_full_crud_and_sync_to_checkout(): void
    {
        // Read / index
        $this->actingAs($this->financeOfficer)
            ->get(route('admin.payments.accounts.index'))
            ->assertOk()
            ->assertSee('Commercial Bank of Ethiopia (CBE)')
            ->assertSee('1000293847561');

        // Create new Primary escrow account
        $this->actingAs($this->financeOfficer)
            ->post(route('admin.payments.accounts.store'), [
                'bank_name' => 'Dashen Bank S.C.',
                'account_name' => 'ERE Dashen Escrow Vault',
                'account_number' => '5008192837465',
                'branch_name' => 'Bole Medhaneialem',
                'swift_code' => 'dashetaa',
                'instructions' => 'Use PAY code in narration.',
                'sort_order' => 1,
                'is_active' => '1',
                'is_primary' => '1',
            ])
            ->assertRedirect(route('admin.payments.accounts.index'))
            ->assertSessionHas('success');

        $dashen = ReceivingPaymentAccount::query()->where('account_number', '5008192837465')->firstOrFail();
        $this->assertTrue($dashen->is_primary);
        $this->assertTrue($dashen->is_active);
        $this->assertSame('DASHETAA', $dashen->swift_code);

        // Ensure prior primary account was demoted so only one primary exists
        $this->assertSame(1, ReceivingPaymentAccount::query()->where('is_primary', true)->count());

        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'receiving_payment_account.created')
                ->where('auditable_id', (string) $dashen->id)
                ->exists()
        );

        // Checkout screen & BankTransferAdapter immediately reflect new account
        $this->actingAs($this->tenant)
            ->get($this->checkoutUrl())
            ->assertOk()
            ->assertSee('Dashen Bank S.C.')
            ->assertSee('5008192837465')
            ->assertSee('DASHETAA');

        $mockPayment = new Payment([
            'reference_code' => 'PAY-2026-ADAPTER-01',
            'total_amount_etb' => 60000.00,
            'payment_method' => PaymentMethod::BankTransfer,
            'status' => PaymentStatus::Pending,
        ]);
        $adapterPayload = app(BankTransferAdapter::class)->initiatePayment($mockPayment);
        $this->assertContains('5008192837465', array_column($adapterPayload['bank_accounts'], 'account_number'));

        // Update by super_admin
        $this->actingAs($this->superAdmin)
            ->put(route('admin.payments.accounts.update', $dashen->uuid), [
                'bank_name' => 'Dashen Bank S.C.',
                'account_name' => 'ERE Dashen Updated Trust',
                'account_number' => '5008999000111',
                'branch_name' => 'Atlas Branch',
                'swift_code' => 'DASHETAA',
                'instructions' => 'Updated branch instructions.',
                'sort_order' => 2,
                'is_active' => '1',
                'is_primary' => '1',
            ])
            ->assertRedirect(route('admin.payments.accounts.index'));

        $this->actingAs($this->tenant)
            ->get($this->checkoutUrl())
            ->assertOk()
            ->assertSee('5008999000111')
            ->assertSee('Atlas Branch')
            ->assertDontSee('5008192837465');

        // Deactivate hides account from checkout while keeping record in registry
        $this->actingAs($this->financeOfficer)
            ->post(route('admin.payments.accounts.toggle', $dashen->uuid))
            ->assertRedirect(route('admin.payments.accounts.index'));

        $dashen->refresh();
        $this->assertFalse($dashen->is_active);
        $this->assertFalse($dashen->is_primary);

        $this->actingAs($this->tenant)
            ->get($this->checkoutUrl())
            ->assertOk()
            ->assertDontSee('5008999000111')
            ->assertSee('1000293847561');

        // Delete removes account cleanly
        $dashenId = $dashen->id;
        $this->actingAs($this->superAdmin)
            ->delete(route('admin.payments.accounts.destroy', $dashen->uuid))
            ->assertRedirect(route('admin.payments.accounts.index'));

        $this->assertDatabaseMissing('receiving_payment_accounts', ['id' => $dashenId]);
        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'receiving_payment_account.deleted')
                ->where('auditable_id', (string) $dashenId)
                ->exists()
        );
    }

    public function test_checkout_renders_graceful_empty_state_when_no_active_escrow_accounts_exist(): void
    {
        ReceivingPaymentAccount::query()->update([
            'is_active' => false,
            'is_primary' => false,
        ]);

        $this->actingAs($this->tenant)
            ->get($this->checkoutUrl())
            ->assertOk()
            ->assertSee('No official escrow bank accounts are currently active.');
    }

    private function checkoutUrl(): string
    {
        return route('payments.checkout', [
            'payable_type' => RentSchedule::class,
            'payable_id' => $this->schedule->id,
        ]);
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
