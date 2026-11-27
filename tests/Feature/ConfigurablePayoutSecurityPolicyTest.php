<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Administration\Models\AuditLog;
use App\Domains\CRM\Models\CrmLead;
use App\Domains\Financial\Actions\ApproveOrRejectPayoutAction;
use App\Domains\Financial\Actions\HoldOrReleasePayoutAction;
use App\Domains\Financial\Actions\InitiateHostPayoutAction;
use App\Domains\Financial\Actions\ProcessHostPayoutAction;
use App\Domains\Financial\Enums\LedgerAccountCode;
use App\Domains\Financial\Enums\PayoutApprovalPolicy;
use App\Domains\Financial\Enums\PayoutSchedule;
use App\Domains\Financial\Enums\PayoutStatus;
use App\Domains\Financial\Models\HostPayout;
use App\Domains\Financial\Models\HostPayoutDestination;
use App\Domains\Financial\Models\JournalPostingGroup;
use App\Domains\Financial\Services\PayoutSecurityPolicyService;
use App\Domains\Host\Models\Host;
use App\Domains\User\Models\User;
use Database\Seeders\ChartOfAccountsSeeder;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ConfigurablePayoutSecurityPolicyTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $financeOfficer1;

    private User $financeOfficer2;

    private User $financeManager1;

    private User $buyerUser;

    private User $agentUser1;

    private User $agentUser2;

    private User $hostUserA;

    private User $hostUserB;

    private Host $hostA;

    private Host $hostB;

    private HostPayoutDestination $destinationA;

    private HostPayoutDestination $destinationB;

    private PayoutSecurityPolicyService $policyService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([
            RbacRolePermissionSeeder::class,
            PropertyTaxonomySeeder::class,
            ChartOfAccountsSeeder::class,
        ]);

        $this->policyService = app(PayoutSecurityPolicyService::class);

        $this->superAdmin = $this->createUser('Super Admin', 'super_admin@example.com', 'super_admin');
        $this->financeOfficer1 = $this->createUser('Finance Officer 1', 'officer1@example.com', 'finance_officer');
        $this->financeOfficer2 = $this->createUser('Finance Officer 2', 'officer2@example.com', 'finance_officer');
        $this->financeManager1 = $this->createUser('Finance Manager 1', 'manager1@example.com', 'finance_manager');
        $this->buyerUser = $this->createUser('Dawit Buyer', 'buyer@example.com', 'buyer');
        $this->agentUser1 = $this->createUser('Agent Abebe', 'agent1@example.com', 'agent');
        $this->agentUser2 = $this->createUser('Agent Kebede', 'agent2@example.com', 'agent');

        $this->hostUserA = $this->createUser('Host Almaz', 'host_a@example.com', 'host');
        $this->hostA = Host::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $this->hostUserA->id,
            'display_name' => 'Almaz Tefera Stays',
            'is_superhost' => true,
            'status' => 'verified',
        ]);
        $this->destinationA = HostPayoutDestination::query()->create([
            'uuid' => (string) Str::uuid(),
            'host_id' => $this->hostA->id,
            'user_id' => $this->hostUserA->id,
            'channel' => 'bank_transfer',
            'institution_name' => 'Commercial Bank of Ethiopia',
            'account_holder_name' => 'Almaz Tefera',
            'account_number_encrypted' => encrypt('1000123456789'),
            'account_number_masked' => '1000****6789',
            'is_verified' => true,
            'is_primary' => true,
            'status' => 'active',
        ]);

        $this->hostUserB = $this->createUser('Host Berhanu', 'host_b@example.com', 'host');
        $this->hostB = Host::query()->create([
            'uuid' => (string) Str::uuid(),
            'user_id' => $this->hostUserB->id,
            'display_name' => 'Berhanu Wolde Guesthouse',
            'is_superhost' => false,
            'status' => 'verified',
        ]);
        $this->destinationB = HostPayoutDestination::query()->create([
            'uuid' => (string) Str::uuid(),
            'host_id' => $this->hostB->id,
            'user_id' => $this->hostUserB->id,
            'channel' => 'telebirr',
            'institution_name' => 'Telebirr',
            'account_holder_name' => 'Berhanu Wolde',
            'account_number_encrypted' => encrypt('+251911998877'),
            'account_number_masked' => '+2519****8877',
            'is_verified' => true,
            'is_primary' => true,
            'status' => 'active',
        ]);
    }

    private function createUser(string $name, string $email, string $roleSlug): User
    {
        /** @var User $user */
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => $name,
            'email' => $email,
            'phone' => '+2519'.random_int(10000000, 99999999),
            'status' => 'active',
            'verification_level' => 2,
            'phone_verified_at' => now(),
            'national_id_number' => 'NID-'.random_int(100000, 999999),
            'identity_verified_at' => now(),
        ]);
        $user->assignRole($roleSlug);

        return $user;
    }

    private function createSamplePayout(Host $host, HostPayoutDestination $destination, float $net = 25000.0): HostPayout
    {
        return HostPayout::query()->create([
            'uuid' => (string) Str::uuid(),
            'payout_reference' => 'PO-'.date('Ymd').'-'.Str::upper(Str::random(6)),
            'host_id' => $host->id,
            'payout_destination_id' => $destination->id,
            'schedule_type' => PayoutSchedule::AfterCheckin,
            'scheduled_for' => now()->subHour(),
            'gross_revenue_etb' => $net + 2500.0,
            'platform_deductions_etb' => 2500.0,
            'adjustments_amount_etb' => 0.0,
            'net_payable_etb' => $net,
            'currency' => 'ETB',
            'status' => PayoutStatus::Eligible,
        ]);
    }

    // =========================================================================
    // GROUP A: SETTING INSPECTION AND MANAGEMENT
    // =========================================================================

    public function test_group_a_default_initial_policy_is_two_person_approval(): void
    {
        $active = $this->policyService->getActivePolicy();
        $this->assertSame(PayoutApprovalPolicy::TwoPersonApproval, $active);

        $details = $this->policyService->getActivePolicyDetails();
        $this->assertSame(PayoutApprovalPolicy::TwoPersonApproval, $details['policy']);
        $this->assertSame(1, $details['version']);
    }

    public function test_group_a_access_to_settings_page_restricted_to_super_admin_or_permission(): void
    {
        // Unauthenticated guest redirected to login
        $responseGuest = $this->get('/admin/settings/financial-security');
        $responseGuest->assertRedirect('/login');

        // Normal buyer denied (403)
        $responseBuyer = $this->actingAs($this->buyerUser)->get('/admin/settings/financial-security');
        $responseBuyer->assertStatus(403);

        // Finance Officer without payouts.policy.manage denied (403)
        $responseOfficer = $this->actingAs($this->financeOfficer1)->get('/admin/settings/financial-security');
        $responseOfficer->assertStatus(403);

        // Super Admin granted (200)
        $responseAdmin = $this->actingAs($this->superAdmin)->get('/admin/settings/financial-security');
        $responseAdmin->assertStatus(200);
        $responseAdmin->assertSee('Host Payout Security &amp; Approval Governance', false);
        $responseAdmin->assertSee('Two-Person Approval (Maker-Checker)');
    }

    public function test_group_a_switching_policy_requires_reason_and_confirmation(): void
    {
        // Missing confirmation and reason
        $responseInvalid = $this->actingAs($this->superAdmin)->post('/admin/settings/financial-security', [
            'policy' => 'single_authorized_user',
        ]);
        $responseInvalid->assertSessionHasErrors(['reason', 'confirm']);

        // Empty reason
        $responseEmptyReason = $this->actingAs($this->superAdmin)->post('/admin/settings/financial-security', [
            'policy' => 'single_authorized_user',
            'reason' => '   ',
            'confirm' => '1',
        ]);
        $responseEmptyReason->assertSessionHasErrors(['reason']);

        // Successful update with reason and confirmation
        $responseSuccess = $this->actingAs($this->superAdmin)->post('/admin/settings/financial-security', [
            'policy' => 'single_authorized_user',
            'reason' => 'Authorizing single user mode for emergency operations during holiday weekend.',
            'confirm' => '1',
        ]);
        $responseSuccess->assertRedirect(route('admin.settings.financial_security'));
        $responseSuccess->assertSessionHas('status');

        $this->assertSame(PayoutApprovalPolicy::SingleAuthorizedUser, $this->policyService->getActivePolicy());
    }

    public function test_group_a_successful_switch_logs_audit_entry_with_metadata(): void
    {
        $this->actingAs($this->superAdmin)->post('/admin/settings/financial-security', [
            'policy' => 'single_authorized_user',
            'reason' => 'Authorized switch for holiday weekend processing.',
            'confirm' => '1',
        ]);

        $audit = AuditLog::query()
            ->where('action', 'payout_security_policy_updated')
            ->where('user_id', $this->superAdmin->id)
            ->first();

        $this->assertNotNull($audit);
        $this->assertEquals('two_person_approval', $audit->old_values['policy']);
        $this->assertEquals('single_authorized_user', $audit->new_values['policy']);
        $this->assertEquals(2, $audit->new_values['version']);
        $this->assertEquals('Authorized switch for holiday weekend processing.', $audit->reason);
    }

    public function test_group_a_unprivileged_user_cannot_change_policy(): void
    {
        $responseBuyer = $this->actingAs($this->buyerUser)->post('/admin/settings/financial-security', [
            'policy' => 'single_authorized_user',
            'reason' => 'Malicious policy downgrade attempt.',
            'confirm' => '1',
        ]);
        $responseBuyer->assertStatus(403);

        // Verify policy was NOT modified
        $this->assertSame(PayoutApprovalPolicy::TwoPersonApproval, $this->policyService->getActivePolicy());
    }

    // =========================================================================
    // GROUP B: SINGLE-AUTHORIZED-USER MODE
    // =========================================================================

    public function test_group_b_single_authorized_user_can_prepare_approve_and_process(): void
    {
        // 1. Switch to Single-Authorized-User mode
        $this->policyService->setPolicy(
            PayoutApprovalPolicy::SingleAuthorizedUser,
            $this->superAdmin,
            'Enabling Single-Authorized-User mode for test.'
        );

        // Grant financeOfficer1 individual permissions: submit, approve, and process
        $this->financeOfficer1->givePermission('payouts.submit');
        $this->financeOfficer1->givePermission('payouts.approve');
        $this->financeOfficer1->givePermission('payouts.process');

        $payout = $this->createSamplePayout($this->hostA, $this->destinationA, 15000.0);

        $initiateAction = app(InitiateHostPayoutAction::class);
        $approveAction = app(ApproveOrRejectPayoutAction::class);
        $processAction = app(ProcessHostPayoutAction::class);

        // 2. Finance Officer 1 submits payout for approval
        $submitted = $initiateAction->submitForApproval($payout, $this->financeOfficer1, 'Officer submission in single-user mode');
        $this->assertEquals(PayoutStatus::AwaitingApproval, $submitted->status);
        $this->assertSame(PayoutApprovalPolicy::SingleAuthorizedUser, $submitted->approval_policy);
        $this->assertSame($this->financeOfficer1->id, $submitted->initiated_by_user_id);

        // 3. Under Single-Authorized-User mode: The same officer CAN approve their own payout
        $approved = $approveAction->approve($submitted, $this->financeOfficer1, 'Self approval under Single-User policy');
        $this->assertEquals(PayoutStatus::Approved, $approved->status);
        $this->assertEquals($this->financeOfficer1->id, $approved->approved_by_user_id);

        // 4. Under Single-Authorized-User mode: The same officer CAN process the disbursement
        $settled = $processAction->execute($approved, $this->financeOfficer1, 'CBE-PO-SINGLE-001');
        $this->assertEquals(PayoutStatus::Paid, $settled->status);
        $this->assertEquals('CBE-PO-SINGLE-001', $settled->provider_reference);
    }

    public function test_group_b_single_user_mode_still_enforces_individual_permissions(): void
    {
        $this->policyService->setPolicy(
            PayoutApprovalPolicy::SingleAuthorizedUser,
            $this->superAdmin,
            'Policy A active.'
        );

        $payout = $this->createSamplePayout($this->hostA, $this->destinationA, 12000.0);

        // Normal buyer without payouts.approve permission attempts to approve
        $initiateAction = app(InitiateHostPayoutAction::class);
        $approveAction = app(ApproveOrRejectPayoutAction::class);

        $submitted = $initiateAction->submitForApproval($payout, $this->superAdmin, 'Submitted by admin');

        $this->expectException(AuthorizationException::class);
        $approveAction->approve($submitted, $this->buyerUser);
    }

    // =========================================================================
    // GROUP C: TWO-PERSON APPROVAL MODE (MAKER-CHECKER)
    // =========================================================================

    public function test_group_c_initiator_self_approval_is_blocked_under_two_person_policy(): void
    {
        $this->policyService->setPolicy(
            PayoutApprovalPolicy::TwoPersonApproval,
            $this->superAdmin,
            'Policy B active.'
        );

        $payout = $this->createSamplePayout($this->hostA, $this->destinationA, 18000.0);
        $initiateAction = app(InitiateHostPayoutAction::class);
        $approveAction = app(ApproveOrRejectPayoutAction::class);

        $submitted = $initiateAction->submitForApproval($payout, $this->superAdmin, 'Super Admin submission');

        // Super Admin attempts to self-approve
        try {
            $approveAction->approve($submitted, $this->superAdmin);
            $this->fail('Expected self-approval to fail under TwoPersonApproval policy.');
        } catch (\Throwable $e) {
            $this->assertInstanceOf(DomainException::class, $e);
            $this->assertStringContainsString('Separation of duties violation', $e->getMessage());
        }

        // But a different manager CAN approve
        $approved = $approveAction->approve($submitted, $this->financeManager1, 'Manager approval');
        $this->assertEquals(PayoutStatus::Approved, $approved->status);
    }

    public function test_group_c_initiator_cannot_process_own_payout_disbursement(): void
    {
        $this->policyService->setPolicy(
            PayoutApprovalPolicy::TwoPersonApproval,
            $this->superAdmin,
            'Policy B active.'
        );

        $payout = $this->createSamplePayout($this->hostA, $this->destinationA, 22000.0);
        $initiateAction = app(InitiateHostPayoutAction::class);
        $approveAction = app(ApproveOrRejectPayoutAction::class);
        $processAction = app(ProcessHostPayoutAction::class);

        $submitted = $initiateAction->submitForApproval($payout, $this->financeOfficer1, 'Officer submission');
        $approved = $approveAction->approve($submitted, $this->financeManager1, 'Manager approval');

        // Initiating officer attempts to disburse funds
        try {
            $processAction->execute($approved, $this->financeOfficer1);
            $this->fail('Expected initiator payout processing to fail under TwoPersonApproval.');
        } catch (\Throwable $e) {
            $this->assertInstanceOf(DomainException::class, $e);
            $this->assertStringContainsString('Separation of duties violation', $e->getMessage());
        }

        // Another authorized staff member (with payouts.process) CAN process
        $this->financeOfficer2->givePermission('payouts.process');
        $settled = $processAction->execute($approved, $this->financeOfficer2, 'CBE-TXN-OTHER-002');
        $this->assertEquals(PayoutStatus::Paid, $settled->status);
    }

    public function test_group_c_rejection_and_resubmission_lifecycle(): void
    {
        $this->policyService->setPolicy(
            PayoutApprovalPolicy::TwoPersonApproval,
            $this->superAdmin,
            'Policy B active.'
        );

        $payout = $this->createSamplePayout($this->hostA, $this->destinationA, 14000.0);
        $initiateAction = app(InitiateHostPayoutAction::class);
        $approveAction = app(ApproveOrRejectPayoutAction::class);

        $submitted = $initiateAction->submitForApproval($payout, $this->financeOfficer1, 'Initial submission');

        // Manager rejects with required reason
        $rejected = $approveAction->reject($submitted, $this->financeManager1, 'Missing stay electricity utility deduction receipt.');
        $this->assertEquals(PayoutStatus::Rejected, $rejected->status);
        $this->assertEquals('Missing stay electricity utility deduction receipt.', $rejected->rejection_reason);
        $this->assertEquals($this->financeManager1->id, $rejected->rejected_by_user_id);

        // Officer fixes and resubmits
        $resubmitted = $initiateAction->submitForApproval($rejected, $this->financeOfficer1, 'Utility receipt attached.');
        $this->assertEquals(PayoutStatus::AwaitingApproval, $resubmitted->status);
        $this->assertNull($resubmitted->rejection_reason);
        $this->assertNull($resubmitted->rejected_by_user_id);
    }

    // =========================================================================
    // GROUP D: POLICY SWITCHING & PAYOUT SNAPSHOT IMMUTABILITY
    // =========================================================================

    public function test_group_d_in_flight_payout_retains_two_person_policy_after_platform_switch(): void
    {
        // 1. Initial platform policy is Two-Person Approval
        $this->assertSame(PayoutApprovalPolicy::TwoPersonApproval, $this->policyService->getActivePolicy());

        // 2. Submit Payout 1 under Policy B (snapshot = two_person_approval)
        $payout1 = $this->createSamplePayout($this->hostA, $this->destinationA, 30000.0);
        $initiateAction = app(InitiateHostPayoutAction::class);
        $approveAction = app(ApproveOrRejectPayoutAction::class);

        $submitted1 = $initiateAction->submitForApproval($payout1, $this->financeOfficer1, 'Officer submission under Policy B');
        $this->assertSame(PayoutApprovalPolicy::TwoPersonApproval, $submitted1->approval_policy);
        $this->assertSame(1, $submitted1->approval_policy_version);

        // 3. Super Admin switches global platform policy to Policy A (Single-Authorized-User)
        $this->policyService->setPolicy(
            PayoutApprovalPolicy::SingleAuthorizedUser,
            $this->superAdmin,
            'Switching platform to Single-User mode.'
        );
        $this->assertSame(PayoutApprovalPolicy::SingleAuthorizedUser, $this->policyService->getActivePolicy());

        // 4. In-flight Payout 1 MUST STILL enforce Two-Person Approval!
        // Finance Officer 1 (initiator) CANNOT self-approve Payout 1
        $this->financeOfficer1->givePermission('payouts.approve');
        try {
            $approveAction->approve($submitted1, $this->financeOfficer1);
            $this->fail('Expected self-approval on in-flight Payout 1 to fail because snapshot is TwoPersonApproval.');
        } catch (\Throwable $e) {
            $this->assertInstanceOf(DomainException::class, $e);
            $this->assertStringContainsString('Separation of duties violation', $e->getMessage());
        }

        // 5. Submit Payout 2 AFTER the switch (snapshot = single_authorized_user)
        $payout2 = $this->createSamplePayout($this->hostA, $this->destinationA, 35000.0);
        $submitted2 = $initiateAction->submitForApproval($payout2, $this->financeOfficer1, 'Officer submission under Policy A');
        $this->assertSame(PayoutApprovalPolicy::SingleAuthorizedUser, $submitted2->approval_policy);
        $this->assertSame(2, $submitted2->approval_policy_version);

        // Finance Officer 1 CAN self-approve Payout 2 because its snapshot is SingleAuthorizedUser!
        $approved2 = $approveAction->approve($submitted2, $this->financeOfficer1, 'Self approval permitted under snapshot');
        $this->assertEquals(PayoutStatus::Approved, $approved2->status);
        $this->assertEquals($this->financeOfficer1->id, $approved2->approved_by_user_id);
    }

    public function test_group_d_draft_captures_policy_at_submission_time_not_creation_time(): void
    {
        // Payout created in draft/eligible state while Two-Person Approval is active
        $this->policyService->setPolicy(PayoutApprovalPolicy::TwoPersonApproval, $this->superAdmin, 'Two-person initial');
        $draft = $this->createSamplePayout($this->hostA, $this->destinationA, 10000.0);

        // Global policy switched to Single-Authorized-User BEFORE draft is submitted
        $this->policyService->setPolicy(PayoutApprovalPolicy::SingleAuthorizedUser, $this->superAdmin, 'Switched to Single-User');

        $initiateAction = app(InitiateHostPayoutAction::class);
        $submitted = $initiateAction->submitForApproval($draft, $this->financeOfficer1, 'Submitted after switch');

        // The snapshot must be SingleAuthorizedUser, reflecting the active policy at submission time
        $this->assertSame(PayoutApprovalPolicy::SingleAuthorizedUser, $submitted->approval_policy);
        $this->assertSame($this->policyService->getActivePolicyDetails()['version'], $submitted->approval_policy_version);
    }

    public function test_group_d_resubmission_captures_active_policy_at_resubmission_time(): void
    {
        // 1. Payout submitted under Policy B (snapshot = two_person_approval)
        $this->policyService->setPolicy(PayoutApprovalPolicy::TwoPersonApproval, $this->superAdmin, 'Policy B initial');
        $payout = $this->createSamplePayout($this->hostA, $this->destinationA, 20000.0);

        $initiateAction = app(InitiateHostPayoutAction::class);
        $approveAction = app(ApproveOrRejectPayoutAction::class);

        $submitted = $initiateAction->submitForApproval($payout, $this->financeOfficer1, 'Initial submission under B');
        $this->assertSame(PayoutApprovalPolicy::TwoPersonApproval, $submitted->approval_policy);

        // 2. Manager rejects the payout
        $rejected = $approveAction->reject($submitted, $this->financeManager1, 'Rejected due to missing invoice.');

        // 3. Global policy switches to Policy A
        $this->policyService->setPolicy(PayoutApprovalPolicy::SingleAuthorizedUser, $this->superAdmin, 'Policy A now active');

        // 4. Officer resubmits the rejected payout
        $resubmitted = $initiateAction->submitForApproval($rejected, $this->financeOfficer1, 'Resubmitted with invoice');

        // Resubmitted payout must capture the currently active Policy A snapshot!
        $this->assertSame(PayoutApprovalPolicy::SingleAuthorizedUser, $resubmitted->approval_policy);
        $this->assertSame($this->policyService->getActivePolicyDetails()['version'], $resubmitted->approval_policy_version);

        // Now officer can self-approve
        $this->financeOfficer1->givePermission('payouts.approve');
        $approved = $approveAction->approve($resubmitted, $this->financeOfficer1);
        $this->assertEquals(PayoutStatus::Approved, $approved->status);
    }

    public function test_group_d_hold_and_release_respects_effective_policy(): void
    {
        $holdAction = app(HoldOrReleasePayoutAction::class);
        $initiateAction = app(InitiateHostPayoutAction::class);

        // Case 1: Payout under Two-Person Approval
        $this->policyService->setPolicy(PayoutApprovalPolicy::TwoPersonApproval, $this->superAdmin, 'Two-person');
        $payout1 = $this->createSamplePayout($this->hostA, $this->destinationA, 16000.0);
        $submitted1 = $initiateAction->submitForApproval($payout1, $this->financeOfficer1);

        // Finance Officer 1 places hold
        $held1 = $holdAction->hold($submitted1, 'Investigation required', $this->financeOfficer1);
        $this->assertEquals(PayoutStatus::OnHold, $held1->status);

        // Under Two-Person Approval: Officer 1 cannot release alone without manager review
        try {
            $holdAction->release($held1, $this->financeOfficer1);
            $this->fail('Expected hold release to fail for holding officer under Two-Person policy.');
        } catch (\Throwable $e) {
            $this->assertInstanceOf(DomainException::class, $e);
            $this->assertStringContainsString('Separation of duties violation', $e->getMessage());
        }

        // Finance Manager 1 CAN release
        $released1 = $holdAction->release($held1, $this->financeManager1, 'Cleared after verification');
        $this->assertEquals(PayoutStatus::Eligible, $released1->status);

        // Case 2: Payout under Single-Authorized-User
        $this->policyService->setPolicy(PayoutApprovalPolicy::SingleAuthorizedUser, $this->superAdmin, 'Single-user');
        $payout2 = $this->createSamplePayout($this->hostA, $this->destinationA, 18000.0);
        $submitted2 = $initiateAction->submitForApproval($payout2, $this->financeOfficer1);

        $held2 = $holdAction->hold($submitted2, 'Clarification needed', $this->financeOfficer1);

        // Give officer permission to release
        $this->financeOfficer1->givePermission('payouts.release');

        // Under Single-Authorized-User: Officer 1 CAN release their own hold
        $released2 = $holdAction->release($held2, $this->financeOfficer1, 'Self-cleared by officer');
        $this->assertEquals(PayoutStatus::Eligible, $released2->status);
    }

    // =========================================================================
    // GROUP E: FULL FINANCIAL REGRESSION
    // =========================================================================

    public function test_group_e_complete_payout_lifecycle_posts_balanced_double_entry_ledger(): void
    {
        $payout = $this->createSamplePayout($this->hostA, $this->destinationA, 42000.0);
        $initiateAction = app(InitiateHostPayoutAction::class);
        $approveAction = app(ApproveOrRejectPayoutAction::class);
        $processAction = app(ProcessHostPayoutAction::class);

        $submitted = $initiateAction->submitForApproval($payout, $this->financeOfficer1);
        $approved = $approveAction->approve($submitted, $this->financeManager1);
        $settled = $processAction->execute($approved, $this->superAdmin, 'CBE-TXN-LEDGER-VERIFY-001');

        $this->assertEquals(PayoutStatus::Paid, $settled->status);

        // Ledger postings verification
        $journal = JournalPostingGroup::query()
            ->where('source_type', HostPayout::class)
            ->where('source_id', $payout->id)
            ->first();

        $this->assertNotNull($journal);
        $this->assertTrue($journal->is_balanced);

        $debit = $journal->entries->firstWhere('entry_type', 'debit');
        $credit = $journal->entries->firstWhere('entry_type', 'credit');

        $this->assertEquals(LedgerAccountCode::HostPayable->value, $debit->account->code);
        $this->assertEquals('42000.00', $debit->amount_etb);

        $this->assertEquals(LedgerAccountCode::CashAndClearing->value, $credit->account->code);
        $this->assertEquals('42000.00', $credit->amount_etb);
    }

    public function test_group_e_processing_is_idempotent(): void
    {
        $payout = $this->createSamplePayout($this->hostA, $this->destinationA, 25000.0);
        $initiateAction = app(InitiateHostPayoutAction::class);
        $approveAction = app(ApproveOrRejectPayoutAction::class);
        $processAction = app(ProcessHostPayoutAction::class);

        $submitted = $initiateAction->submitForApproval($payout, $this->financeOfficer1);
        $approved = $approveAction->approve($submitted, $this->financeManager1);

        // First execution
        $settled1 = $processAction->execute($approved, $this->superAdmin, 'TXN-FIRST-RUN-01');
        $this->assertEquals(PayoutStatus::Paid, $settled1->status);

        $journalCountInitial = JournalPostingGroup::query()
            ->where('source_type', HostPayout::class)
            ->where('source_id', $payout->id)
            ->count();
        $this->assertSame(1, $journalCountInitial);

        // Second execution (re-processing) must be a safe no-op
        $settled2 = $processAction->execute($settled1, $this->superAdmin, 'TXN-SECOND-RUN-02');
        $this->assertEquals(PayoutStatus::Paid, $settled2->status);

        $journalCountAfter = JournalPostingGroup::query()
            ->where('source_type', HostPayout::class)
            ->where('source_id', $payout->id)
            ->count();
        $this->assertSame(1, $journalCountAfter);
    }

    public function test_group_e_crm_privacy_and_host_dashboard_isolation_preserved(): void
    {
        // 1. CRM privacy
        $lead1 = CrmLead::query()->create([
            'lead_code' => 'LEAD-CONFIDENTIAL-01',
            'assigned_agent_id' => $this->agentUser1->id,
            'client_name' => 'Confidential Lead 1',
            'client_phone' => '+251911223344',
            'client_email' => 'lead1@example.com',
            'stage' => 'qualified',
            'lead_source' => 'web',
            'budget_max_etb' => 10000000.0,
        ]);

        $lead2 = CrmLead::query()->create([
            'lead_code' => 'LEAD-CONFIDENTIAL-02',
            'assigned_agent_id' => $this->agentUser2->id,
            'client_name' => 'Confidential Lead 2',
            'client_phone' => '+251911556677',
            'client_email' => 'lead2@example.com',
            'stage' => 'qualified',
            'lead_source' => 'web',
            'budget_max_etb' => 20000000.0,
        ]);

        $responseAgent1 = $this->actingAs($this->agentUser1)->get('/crm/dashboard');
        $responseAgent1->assertStatus(200);
        $responseAgent1->assertSee('LEAD-CONFIDENTIAL-01');
        $responseAgent1->assertDontSee('LEAD-CONFIDENTIAL-02');

        // 2. Host dashboard isolation
        $payoutA = $this->createSamplePayout($this->hostA, $this->destinationA, 11000.0);
        $payoutB = $this->createSamplePayout($this->hostB, $this->destinationB, 22000.0);

        $responseHostA = $this->actingAs($this->hostUserA)->get('/payouts');
        $responseHostA->assertStatus(200);
        $responseHostA->assertSee($payoutA->payout_reference);
        $responseHostA->assertDontSee($payoutB->payout_reference);
    }

    // =========================================================================
    // STAGE 1.1 SECURITY HARDENING: SEC-01, SEC-02, SEC-03
    // =========================================================================

    public function test_sec_01_finance_officer_without_payouts_process_permission_is_denied(): void
    {
        $officer = $this->createUser('Officer NoProcess', 'officer_noprocess@example.com', 'finance_officer');
        $this->assertFalse($officer->hasPermission('payouts.process'));

        $payout = $this->createSamplePayout($this->hostA, $this->destinationA, 15000.0);
        $initiateAction = app(InitiateHostPayoutAction::class);
        $approveAction = app(ApproveOrRejectPayoutAction::class);
        $processAction = app(ProcessHostPayoutAction::class);

        $submitted = $initiateAction->submitForApproval($payout, $this->superAdmin);
        $approved = $approveAction->approve($submitted, $this->financeManager1);

        try {
            $processAction->execute($approved, $officer);
            $this->fail('Expected Finance Officer without payouts.process permission to be denied.');
        } catch (\Throwable $e) {
            $this->assertInstanceOf(AuthorizationException::class, $e);
        }

        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'host_payout_processing_denied')
                ->where('user_id', $officer->id)
                ->exists()
        );
    }

    public function test_sec_01_granting_and_revoking_payouts_process_immediately_affects_disbursement(): void
    {
        $officer = $this->createUser('Dynamic Officer', 'dynamic_officer@example.com', 'finance_officer');
        $initiateAction = app(InitiateHostPayoutAction::class);
        $approveAction = app(ApproveOrRejectPayoutAction::class);
        $processAction = app(ProcessHostPayoutAction::class);

        // 1. Grant permission -> Officer can process
        $officer->givePermission('payouts.process');
        $this->assertTrue($officer->hasPermission('payouts.process'));

        $payout1 = $this->createSamplePayout($this->hostA, $this->destinationA, 12000.0);
        $submitted1 = $initiateAction->submitForApproval($payout1, $this->superAdmin);
        $approved1 = $approveAction->approve($submitted1, $this->financeManager1);

        $settled1 = $processAction->execute($approved1, $officer, 'TXN-DYNAMIC-01');
        $this->assertEquals(PayoutStatus::Paid, $settled1->status);

        // 2. Revoke permission -> Same officer is now immediately blocked
        $officer->revokePermission('payouts.process');
        $this->assertFalse($officer->hasPermission('payouts.process'));

        $payout2 = $this->createSamplePayout($this->hostA, $this->destinationA, 13000.0);
        $submitted2 = $initiateAction->submitForApproval($payout2, $this->superAdmin);
        $approved2 = $approveAction->approve($submitted2, $this->financeManager1);

        $this->expectException(AuthorizationException::class);
        $processAction->execute($approved2, $officer, 'TXN-DYNAMIC-02');
    }

    public function test_sec_02_super_admin_cannot_release_own_hold_under_two_person_approval(): void
    {
        $this->policyService->setPolicy(PayoutApprovalPolicy::TwoPersonApproval, $this->superAdmin, 'Strict Two-Person');

        $payout = $this->createSamplePayout($this->hostA, $this->destinationA, 17000.0);
        $initiateAction = app(InitiateHostPayoutAction::class);
        $holdAction = app(HoldOrReleasePayoutAction::class);

        $submitted = $initiateAction->submitForApproval($payout, $this->financeOfficer1);

        // Super Admin places payout on hold
        $held = $holdAction->hold($submitted, 'Super Admin flagged for compliance review', $this->superAdmin);
        $this->assertEquals(PayoutStatus::OnHold, $held->status);
        $this->assertEquals($this->superAdmin->id, $held->held_by_user_id);

        // Under SEC-02: Super Admin attempting to release their OWN hold is strictly rejected!
        try {
            $holdAction->release($held, $this->superAdmin, 'Self-releasing hold');
            $this->fail('Expected Super Admin self-hold release to throw DomainException under Two-Person Approval.');
        } catch (\Throwable $e) {
            $this->assertInstanceOf(DomainException::class, $e);
            $this->assertStringContainsString('Separation of duties violation', $e->getMessage());
        }

        $this->assertTrue(
            AuditLog::query()
                ->where('action', 'host_payout_hold_release_denied')
                ->where('user_id', $this->superAdmin->id)
                ->exists()
        );
    }

    public function test_sec_02_different_authorized_user_can_release_super_admin_hold(): void
    {
        $this->policyService->setPolicy(PayoutApprovalPolicy::TwoPersonApproval, $this->superAdmin, 'Strict Two-Person');

        $payout = $this->createSamplePayout($this->hostA, $this->destinationA, 19000.0);
        $initiateAction = app(InitiateHostPayoutAction::class);
        $holdAction = app(HoldOrReleasePayoutAction::class);

        $submitted = $initiateAction->submitForApproval($payout, $this->financeOfficer1);
        $held = $holdAction->hold($submitted, 'Super Admin review', $this->superAdmin);

        // A DIFFERENT authorized Finance Manager releases the hold
        $released = $holdAction->release($held, $this->financeManager1, 'Manager cleared documentation');
        $this->assertEquals(PayoutStatus::Eligible, $released->status);
        $this->assertEquals($this->financeManager1->id, $released->released_by_user_id);
    }

    public function test_sec_03_snapshot_fields_cannot_be_manipulated_via_mass_assignment(): void
    {
        // 1. Attempt mass assignment via create()
        $malicious = HostPayout::query()->create([
            'uuid' => (string) Str::uuid(),
            'payout_reference' => 'PO-MASS-ASSIGN-01',
            'host_id' => $this->hostA->id,
            'payout_destination_id' => $this->destinationA->id,
            'schedule_type' => PayoutSchedule::AfterCheckin,
            'scheduled_for' => now()->subHour(),
            'gross_revenue_etb' => 20000.0,
            'platform_deductions_etb' => 2000.0,
            'adjustments_amount_etb' => 0.0,
            'net_payable_etb' => 18000.0,
            'currency' => 'ETB',
            'status' => PayoutStatus::Eligible,
            // Malicious mass-assignment payload attempting to forge single-user policy
            'approval_policy' => 'single_authorized_user',
            'approval_policy_version' => 999,
            'approval_policy_snapshot_at' => now()->subYear(),
        ]);

        // Mass assignment must be ignored because fields are excluded from $fillable!
        $this->assertNull($malicious->approval_policy);
        $this->assertNull($malicious->approval_policy_version);
        $this->assertSame(PayoutApprovalPolicy::TwoPersonApproval, $malicious->getEffectiveApprovalPolicy());
        $this->assertSame(PayoutApprovalPolicy::TwoPersonApproval, $malicious->fresh()->approval_policy);

        // 2. Attempt mass assignment via update()
        $malicious->fresh()->update([
            'approval_policy' => 'single_authorized_user',
            'approval_policy_version' => 888,
        ]);

        $fresh = $malicious->fresh();
        $this->assertSame(PayoutApprovalPolicy::TwoPersonApproval, $fresh->approval_policy);
        $this->assertNull($fresh->approval_policy_version);
    }

    public function test_sec_03_trusted_action_sets_snapshot_properly_without_fillable(): void
    {
        $this->policyService->setPolicy(PayoutApprovalPolicy::SingleAuthorizedUser, $this->superAdmin, 'Policy A');

        $payout = $this->createSamplePayout($this->hostA, $this->destinationA, 25000.0);
        $initiateAction = app(InitiateHostPayoutAction::class);

        // Trusted domain action sets properties explicitly
        $submitted = $initiateAction->submitForApproval($payout, $this->financeOfficer1);

        $this->assertSame(PayoutApprovalPolicy::SingleAuthorizedUser, $submitted->approval_policy);
        $this->assertNotNull($submitted->approval_policy_version);
        $this->assertNotNull($submitted->approval_policy_snapshot_at);
    }
}
