<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Financial\Models\JournalPostingGroup;
use App\Domains\Lease\Enums\LeaseStatus;
use App\Domains\Lease\Models\Lease;
use App\Domains\Payment\Enums\BankTransferVerificationStatus;
use App\Domains\Payment\Enums\PaymentMethod;
use App\Domains\Payment\Enums\PaymentStatus;
use App\Domains\Payment\Models\BankTransferProof;
use App\Domains\Payment\Models\Payment;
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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

final class BankTransferVerificationWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $tenant;

    private User $landlord;

    private User $financeOfficer;

    private User $financeManager;

    private User $platformAdmin;

    private Property $property;

    private RentSchedule $schedule;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
        $this->seed(ChartOfAccountsSeeder::class);

        $this->tenant = $this->createUserWithRole('tenant', 'Tenant Abebe', '+251911234567');
        $this->landlord = $this->createUserWithRole('property_owner', 'Landlord Selam', '+251911234568');
        $this->financeOfficer = $this->createUserWithRole('finance_officer', 'Finance Officer Hana', '+251911234569');
        $this->financeManager = $this->createUserWithRole('finance_manager', 'Finance Manager Dawit', '+251911234570');
        $this->platformAdmin = $this->createUserWithRole('platform_admin', 'Platform Admin Meron', '+251911234571');

        $category = PropertyCategory::query()->where('code', 'RES')->firstOrFail();
        $type = PropertyType::query()->where('code', 'VILLA')->firstOrFail();

        $this->property = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-AA-BOL-RES-0000101',
            'owner_id' => $this->landlord->id,
            'category_id' => $category->id,
            'property_type_id' => $type->id,
            'title_en' => 'Bole Bank Slip Test Residence',
            'status' => PropertyStatus::Available,
            'verification_level' => 1,
        ]);

        $lease = Lease::query()->create([
            'uuid' => (string) Str::uuid(),
            'lease_code' => 'LSE-2026-000101',
            'property_id' => $this->property->id,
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

    public function test_non_finance_users_cannot_access_slip_verification_workbench_or_review_actions(): void
    {
        Storage::fake('local');

        $buyer = $this->createUserWithRole('buyer', 'Regular Buyer', '+251911234572');
        $host = $this->createUserWithRole('host', 'Stay Host', '+251911234573');

        [$payment, $proof] = $this->initiatePaymentAndUploadSlip('FT26010000001');

        foreach ([$this->tenant, $this->landlord, $buyer, $host] as $unauthorizedUser) {
            $this->actingAs($unauthorizedUser)
                ->get(route('admin.payments.slips.index'))
                ->assertForbidden();

            $this->actingAs($unauthorizedUser)
                ->post(route('admin.payments.slips.review', $proof->uuid), [
                    'decision' => 'verify',
                ])
                ->assertForbidden();
        }

        // Unrelated buyer/landlord cannot view customer's private slip file
        $this->actingAs($buyer)
            ->get(route('admin.payments.slips.file', $proof->uuid))
            ->assertForbidden();

        // Paying customer can view their own uploaded slip file
        $this->actingAs($this->tenant)
            ->get(route('admin.payments.slips.file', $proof->uuid))
            ->assertOk();

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => PaymentStatus::Pending->value,
        ]);
    }

    public function test_finance_officer_can_inspect_filter_and_verify_submitted_deposit_slip_to_settle_payment(): void
    {
        Storage::fake('local');

        [$payment, $proof] = $this->initiatePaymentAndUploadSlip('FT26019991112');

        // Finance officer sees slip on workbench queue and search results
        $indexResponse = $this->actingAs($this->financeOfficer)
            ->get(route('admin.payments.slips.index', [
                'status' => 'submitted',
                'q' => 'FT26019991112',
            ]));

        $this->assertNotEmpty($payment->reference_code);
        $indexResponse->assertOk();
        $indexResponse->assertSee('FT26019991112');
        $indexResponse->assertSee($payment->reference_code);
        $indexResponse->assertSee('Tenant Abebe');

        // Searching by payment reference_code also finds the slip
        $this->actingAs($this->financeOfficer)
            ->get(route('admin.payments.slips.index', [
                'status' => 'submitted',
                'q' => $payment->reference_code,
            ]))
            ->assertOk()
            ->assertSee('FT26019991112');

        // Finance officer can securely stream the stored deposit slip document
        $fileResponse = $this->actingAs($this->financeOfficer)
            ->get(route('admin.payments.slips.file', $proof->uuid));

        $fileResponse->assertOk();
        $this->assertStringContainsString('private', (string) $fileResponse->headers->get('Cache-Control'));

        // Finance officer verifies the deposit slip
        $reviewResponse = $this->actingAs($this->financeOfficer)
            ->post(route('admin.payments.slips.review', $proof->uuid), [
                'decision' => 'verify',
                'redirect_status' => 'submitted',
            ]);

        $reviewResponse->assertRedirect(route('admin.payments.slips.index', ['status' => 'submitted']));
        $reviewResponse->assertSessionHas('success');

        $proof->refresh();
        $payment->refresh();
        $this->schedule->refresh();

        $this->assertSame(BankTransferVerificationStatus::Verified, $proof->verification_status);
        $this->assertSame($this->financeOfficer->id, $proof->verified_by_user_id);
        $this->assertNotNull($proof->verified_at);

        $this->assertSame(PaymentStatus::Successful, $payment->status);
        $this->assertNotNull($payment->confirmed_at);
        $this->assertSame(RentScheduleStatus::Paid, $this->schedule->status);

        $postingGroup = JournalPostingGroup::query()
            ->where('source_type', Payment::class)
            ->where('source_id', $payment->id)
            ->first();

        $this->assertNotNull($postingGroup, 'Verifying bank deposit slip should post double-entry journal lines.');
        $this->assertTrue($postingGroup->is_balanced);
    }

    public function test_rejecting_slip_requires_reason_and_allows_customer_resubmission(): void
    {
        Storage::fake('local');

        [$payment, $proof] = $this->initiatePaymentAndUploadSlip('FT26019990009');

        // Rejecting without a reason must fail validation
        $this->actingAs($this->financeManager)
            ->post(route('admin.payments.slips.review', $proof->uuid), [
                'decision' => 'reject',
                'reason' => '',
            ])
            ->assertSessionHasErrors('reason');

        // Finance manager rejects with a specific reason
        $rejectionReason = 'Amount mismatch on stamped bank receipt.';
        $this->actingAs($this->financeManager)
            ->post(route('admin.payments.slips.review', $proof->uuid), [
                'decision' => 'reject',
                'reason' => $rejectionReason,
                'redirect_status' => 'rejected',
            ])
            ->assertRedirect(route('admin.payments.slips.index', ['status' => 'rejected']));

        $proof->refresh();
        $payment->refresh();

        $this->assertSame(BankTransferVerificationStatus::Rejected, $proof->verification_status);
        $this->assertSame($rejectionReason, $proof->rejection_reason);
        $this->assertNotSame(PaymentStatus::Successful, $payment->status);

        // Customer visits payment details page and sees rejection reason + resubmission form
        $showResponse = $this->actingAs($this->tenant)
            ->get(route('payments.show', $payment->uuid));

        $showResponse->assertOk();
        $showResponse->assertSee($rejectionReason);
        $showResponse->assertSee('Resubmit Corrected Deposit Slip');

        // Customer uploads corrected deposit slip
        $resubmitResponse = $this->actingAs($this->tenant)
            ->post(route('payments.slip.submit', $payment->uuid), [
                'bank_name' => 'Commercial Bank of Ethiopia (CBE)',
                'transfer_reference' => 'FT26019992223',
                'slip_file' => UploadedFile::fake()->image('corrected_slip.jpg', 900, 700),
            ]);

        $resubmitResponse->assertRedirect(route('payments.show', $payment->uuid));

        $proof->refresh();
        $this->assertSame(BankTransferVerificationStatus::Submitted, $proof->verification_status);
        $this->assertSame('FT26019992223', $proof->transfer_reference);

        // Resubmitted slip returns to the pending queue and platform admin can verify it
        $this->actingAs($this->platformAdmin)
            ->get(route('admin.payments.slips.index', ['status' => 'submitted']))
            ->assertOk()
            ->assertSee('FT26019992223');

        $this->actingAs($this->platformAdmin)
            ->post(route('admin.payments.slips.review', $proof->uuid), [
                'decision' => 'verify',
            ])
            ->assertRedirect();

        $this->assertSame(PaymentStatus::Successful, $payment->fresh()->status);
    }

    /**
     * @return array{0: Payment, 1: BankTransferProof}
     */
    private function initiatePaymentAndUploadSlip(string $transferReference): array
    {
        $this->actingAs($this->tenant)
            ->post(route('payments.initiate'), [
                'payable_type' => RentSchedule::class,
                'payable_id' => $this->schedule->id,
                'payment_method' => PaymentMethod::BankTransfer->value,
                'idempotency_key' => (string) Str::uuid(),
                'custom_amount_etb' => '45000.00',
            ])
            ->assertRedirect();

        $payment = Payment::query()->latest('id')->firstOrFail();

        $this->actingAs($this->tenant)
            ->post(route('payments.slip.submit', $payment->uuid), [
                'bank_name' => 'Commercial Bank of Ethiopia (CBE)',
                'transfer_reference' => $transferReference,
                'slip_file' => UploadedFile::fake()->image('deposit_slip.jpg', 1000, 700),
            ])
            ->assertRedirect(route('payments.show', $payment->uuid));

        $proof = BankTransferProof::query()->where('payment_id', $payment->id)->firstOrFail();

        return [$payment->fresh(), $proof];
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
