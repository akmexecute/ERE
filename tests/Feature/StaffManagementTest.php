<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Administration\Models\AuditLog;
use App\Domains\Administration\Services\AuthenticationModeService;
use App\Domains\Staff\Models\StaffInvitation;
use App\Domains\Staff\Models\StaffProfile;
use App\Domains\Staff\Notifications\StaffInvitationNotification;
use App\Domains\User\Models\Role;
use App\Domains\User\Models\User;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

final class StaffManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $platformAdmin;

    private User $buyer;

    private Role $verificationOfficerRole;

    private Role $superAdminRole;

    private Role $buyerRole;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacRolePermissionSeeder::class);

        $this->superAdminRole = Role::where('slug', 'super_admin')->firstOrFail();
        $this->verificationOfficerRole = Role::where('slug', 'verification_officer')->firstOrFail();
        $this->buyerRole = Role::where('slug', 'buyer')->firstOrFail();

        $this->superAdmin = User::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Super Administrator',
            'email' => 'superadmin@ethioproperty.et',
            'phone' => '+251911000001',
            'password' => 'AdminPass2026!',
            'status' => 'active',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);
        $this->superAdmin->assignRoleBySlug('super_admin');

        $this->platformAdmin = User::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Platform Administrator',
            'email' => 'platformadmin@ethioproperty.et',
            'phone' => '+251911000002',
            'password' => 'PlatformPass2026!',
            'status' => 'active',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);
        $this->platformAdmin->assignRoleBySlug('platform_admin');

        $this->buyer = User::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Marketplace Buyer',
            'email' => 'buyer@ethioproperty.et',
            'phone' => '+251911000003',
            'password' => 'BuyerPass2026!',
            'status' => 'active',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);
        $this->buyer->assignRoleBySlug('buyer');
    }

    public function test_guest_or_unauthorized_user_cannot_access_staff_management(): void
    {
        // 1. Guest redirected to login
        $response = $this->get(route('admin.staff.index'));
        $response->assertRedirect(route('login'));

        // 2. Regular marketplace user denied access (403)
        $response = $this->actingAs($this->buyer)->get(route('admin.staff.index'));
        $response->assertForbidden();

        $response = $this->actingAs($this->buyer)->get(route('admin.staff.create'));
        $response->assertForbidden();
    }

    public function test_authorized_admin_can_view_staff_management_dashboard_and_directory(): void
    {
        $response = $this->actingAs($this->superAdmin)->get(route('admin.staff.index'));
        $response->assertOk();
        $response->assertViewIs('admin.staff.index');
        $response->assertSee('Staff Management');
        $response->assertSee('Invite Staff Member');
    }

    public function test_authorized_admin_can_invite_staff_member_with_canonical_role(): void
    {
        Notification::fake();

        $response = $this->actingAs($this->superAdmin)->post(route('admin.staff.store'), [
            'first_name' => 'Dawit',
            'middle_name' => 'Bekele',
            'last_name' => 'Haile',
            'work_email' => 'dawit.h@ethioproperty.et',
            'phone' => '0911554433',
            'department' => 'Verification',
            'job_title' => 'Senior Verification Specialist',
            'role_id' => $this->verificationOfficerRole->id,
        ]);

        $response->assertSessionDoesntHaveErrors();
        $profile = StaffProfile::where('work_email', 'dawit.h@ethioproperty.et')->first();
        $this->assertNotNull($profile);
        $this->assertSame(StaffProfile::STATUS_INVITED, $profile->status);
        $this->assertSame('Verification', $profile->department);
        $this->assertSame('+251911554433', $profile->phone);

        $response->assertRedirect(route('admin.staff.show', $profile->id));
        $response->assertSessionHas('status');

        // Verify StaffInvitation created with hashed token
        $invitation = StaffInvitation::where('staff_profile_id', $profile->id)->first();
        $this->assertNotNull($invitation);
        $this->assertSame(StaffInvitation::STATUS_PENDING, $invitation->status);
        $this->assertNotNull($invitation->token_hash);
        $this->assertSame(64, strlen($invitation->token_hash)); // SHA-256 hash length

        // Verify notification sent to work email
        Notification::assertSentTo(
            new AnonymousNotifiable,
            StaffInvitationNotification::class,
            function ($notification, $channels, $notifiable) use ($profile) {
                return $notifiable->routes['mail'] === $profile->work_email;
            }
        );
    }

    public function test_inviting_customer_role_as_staff_is_rejected(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.staff.store'), [
            'first_name' => 'Almaz',
            'last_name' => 'Ayana',
            'work_email' => 'almaz@ethioproperty.et',
            'department' => 'Operations',
            'role_id' => $this->buyerRole->id, // Customer role!
        ]);

        $response->assertSessionHasErrors('role_id');
        $this->assertDatabaseMissing('staff_profiles', ['work_email' => 'almaz@ethioproperty.et']);
    }

    public function test_privilege_escalation_platform_admin_cannot_invite_super_admin(): void
    {
        $response = $this->actingAs($this->platformAdmin)->post(route('admin.staff.store'), [
            'first_name' => 'Privilege',
            'last_name' => 'Escalator',
            'work_email' => 'escalate@ethioproperty.et',
            'department' => 'Executive',
            'role_id' => $this->superAdminRole->id, // Super admin role attempted by platform admin!
        ]);

        $response->assertForbidden();
        $this->assertDatabaseMissing('staff_profiles', ['work_email' => 'escalate@ethioproperty.et']);
    }

    public function test_resending_invitation_invalidates_prior_token_and_issues_new_token(): void
    {
        Notification::fake();

        $profile = StaffProfile::create([
            'staff_id' => 'STF-TEST-0001',
            'first_name' => 'Solomon',
            'last_name' => 'Tekle',
            'work_email' => 'solomon@ethioproperty.et',
            'department' => 'Finance',
            'role_id' => $this->verificationOfficerRole->id,
            'status' => StaffProfile::STATUS_INVITED,
            'invited_at' => now(),
            'created_by_user_id' => $this->superAdmin->id,
        ]);

        $oldToken = Str::random(64);
        $firstInvitation = StaffInvitation::create([
            'staff_profile_id' => $profile->id,
            'work_email' => $profile->work_email,
            'token_hash' => hash('sha256', $oldToken),
            'status' => StaffInvitation::STATUS_PENDING,
            'invited_by_user_id' => $this->superAdmin->id,
            'expires_at' => now()->addHours(24),
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.staff.resend', $profile->id));
        $response->assertRedirect();

        $firstInvitation->refresh();
        $this->assertSame(StaffInvitation::STATUS_REVOKED, $firstInvitation->status);
        $this->assertNotNull($firstInvitation->revoked_at);

        // Verify fresh pending invitation exists
        $newInvitation = StaffInvitation::where('staff_profile_id', $profile->id)
            ->where('status', StaffInvitation::STATUS_PENDING)
            ->first();
        $this->assertNotNull($newInvitation);
        $this->assertNotSame($firstInvitation->id, $newInvitation->id);
    }

    public function test_revoked_invitation_cannot_be_accepted(): void
    {
        $profile = StaffProfile::create([
            'staff_id' => 'STF-TEST-0002',
            'first_name' => 'Hanna',
            'last_name' => 'Girma',
            'work_email' => 'hanna@ethioproperty.et',
            'department' => 'Moderation',
            'role_id' => $this->verificationOfficerRole->id,
            'status' => StaffProfile::STATUS_INVITED,
            'invited_at' => now(),
            'created_by_user_id' => $this->superAdmin->id,
        ]);

        $plainToken = Str::random(64);
        StaffInvitation::create([
            'staff_profile_id' => $profile->id,
            'work_email' => $profile->work_email,
            'token_hash' => hash('sha256', $plainToken),
            'status' => StaffInvitation::STATUS_REVOKED,
            'invited_by_user_id' => $this->superAdmin->id,
            'expires_at' => now()->addHours(24),
            'revoked_at' => now(),
        ]);

        $response = $this->post(route('staff.invitations.accept.store', $plainToken), [
            'name' => 'Hanna Girma',
            'phone' => '0912345678',
            'password' => 'StaffPass2026!',
            'password_confirmation' => 'StaffPass2026!',
        ]);

        $response->assertSessionHasErrors('invitation');
        $this->assertNull($profile->fresh()->user_id);
    }

    public function test_expired_invitation_cannot_be_accepted(): void
    {
        $profile = StaffProfile::create([
            'staff_id' => 'STF-TEST-0003',
            'first_name' => 'Yared',
            'last_name' => 'Negash',
            'work_email' => 'yared@ethioproperty.et',
            'department' => 'Customer Support',
            'role_id' => $this->verificationOfficerRole->id,
            'status' => StaffProfile::STATUS_INVITED,
            'invited_at' => now()->subDays(3),
            'created_by_user_id' => $this->superAdmin->id,
        ]);

        $plainToken = Str::random(64);
        StaffInvitation::create([
            'staff_profile_id' => $profile->id,
            'work_email' => $profile->work_email,
            'token_hash' => hash('sha256', $plainToken),
            'status' => StaffInvitation::STATUS_PENDING,
            'invited_by_user_id' => $this->superAdmin->id,
            'expires_at' => now()->subHour(), // Expired!
        ]);

        $response = $this->post(route('staff.invitations.accept.store', $plainToken), [
            'name' => 'Yared Negash',
            'phone' => '0912345679',
            'password' => 'StaffPass2026!',
            'password_confirmation' => 'StaffPass2026!',
        ]);

        $response->assertSessionHasErrors('invitation');
        $this->assertNull($profile->fresh()->user_id);
    }

    public function test_new_staff_member_accepts_invitation_and_activates_account(): void
    {
        $profile = StaffProfile::create([
            'staff_id' => 'STF-TEST-0004',
            'first_name' => 'Bethlehem',
            'last_name' => 'Tilahun',
            'work_email' => 'bethlehem@ethioproperty.et',
            'department' => 'Verification',
            'role_id' => $this->verificationOfficerRole->id,
            'status' => StaffProfile::STATUS_INVITED,
            'invited_at' => now(),
            'created_by_user_id' => $this->superAdmin->id,
        ]);

        $plainToken = Str::random(64);
        $invitation = StaffInvitation::create([
            'staff_profile_id' => $profile->id,
            'work_email' => $profile->work_email,
            'token_hash' => hash('sha256', $plainToken),
            'status' => StaffInvitation::STATUS_PENDING,
            'invited_by_user_id' => $this->superAdmin->id,
            'expires_at' => now()->addHours(24),
        ]);

        // Access view
        $viewResponse = $this->get(route('staff.invitations.accept', $plainToken));
        $viewResponse->assertOk();
        $viewResponse->assertSee('Staff Account Activation');
        $viewResponse->assertSee('bethlehem@ethioproperty.et');

        // Submit acceptance & credentials
        $response = $this->post(route('staff.invitations.accept.store', $plainToken), [
            'name' => 'Bethlehem Tilahun',
            'phone' => '0922334455',
            'password' => 'BethlehemPass2026!',
            'password_confirmation' => 'BethlehemPass2026!',
        ]);

        $response->assertRedirect(route('dashboard'));

        // Verify User record created
        $newUser = User::where('email', 'bethlehem@ethioproperty.et')->first();
        $this->assertNotNull($newUser);
        $this->assertSame('+251922334455', $newUser->phone);
        $this->assertNotNull($newUser->email_verified_at);
        $this->assertTrue($newUser->hasRole('verification_officer'));
        $this->assertTrue($newUser->isStaff());

        // Verify StaffProfile updated to active
        $profile->refresh();
        $this->assertSame($newUser->id, $profile->user_id);
        $this->assertSame(StaffProfile::STATUS_ACTIVE, $profile->status);
        $this->assertNotNull($profile->joined_at);

        // Verify StaffInvitation marked accepted
        $invitation->refresh();
        $this->assertSame(StaffInvitation::STATUS_ACCEPTED, $invitation->status);
        $this->assertNotNull($invitation->accepted_at);

        // Verify logged in
        $this->assertAuthenticatedAs($newUser);
    }

    public function test_existing_verified_user_links_staff_profile_without_duplicating_user(): void
    {
        // Existing user has buyer role
        $existingUser = User::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Kenenisa Bekele',
            'email' => 'kenenisa@ethioproperty.et',
            'phone' => '+251911998877',
            'password' => 'KenenisaPass2026!',
            'status' => 'active',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);
        $existingUser->assignRoleBySlug('buyer');

        $userCountBefore = User::count();

        $profile = StaffProfile::create([
            'staff_id' => 'STF-TEST-0005',
            'first_name' => 'Kenenisa',
            'last_name' => 'Bekele',
            'work_email' => 'kenenisa@ethioproperty.et',
            'department' => 'Operations',
            'role_id' => $this->verificationOfficerRole->id,
            'status' => StaffProfile::STATUS_INVITED,
            'invited_at' => now(),
            'created_by_user_id' => $this->superAdmin->id,
        ]);

        $plainToken = Str::random(64);
        StaffInvitation::create([
            'staff_profile_id' => $profile->id,
            'work_email' => $profile->work_email,
            'token_hash' => hash('sha256', $plainToken),
            'status' => StaffInvitation::STATUS_PENDING,
            'invited_by_user_id' => $this->superAdmin->id,
            'expires_at' => now()->addHours(24),
        ]);

        // Accept invitation verifying existing password
        $response = $this->post(route('staff.invitations.accept.store', $plainToken), [
            'password' => 'KenenisaPass2026!',
        ]);

        $response->assertRedirect(route('dashboard'));

        // Verify NO duplicate user was created
        $this->assertSame($userCountBefore, User::count());

        // Verify both buyer and staff roles are retained on the same unified User
        $existingUser->refresh();
        $this->assertTrue($existingUser->hasRole('buyer'));
        $this->assertTrue($existingUser->hasRole('verification_officer'));
        $this->assertTrue($existingUser->isStaff());

        // Verify profile linked to existing user
        $profile->refresh();
        $this->assertSame($existingUser->id, $profile->user_id);
        $this->assertSame(StaffProfile::STATUS_ACTIVE, $profile->status);
    }

    public function test_accepted_invitation_cannot_be_reused(): void
    {
        $profile = StaffProfile::create([
            'staff_id' => 'STF-TEST-0006',
            'first_name' => 'Tirunesh',
            'last_name' => 'Dibaba',
            'work_email' => 'tirunesh@ethioproperty.et',
            'department' => 'Finance',
            'role_id' => $this->verificationOfficerRole->id,
            'status' => StaffProfile::STATUS_ACTIVE,
            'invited_at' => now()->subDay(),
            'joined_at' => now(),
            'created_by_user_id' => $this->superAdmin->id,
        ]);

        $plainToken = Str::random(64);
        StaffInvitation::create([
            'staff_profile_id' => $profile->id,
            'work_email' => $profile->work_email,
            'token_hash' => hash('sha256', $plainToken),
            'status' => StaffInvitation::STATUS_ACCEPTED, // Already accepted!
            'invited_by_user_id' => $this->superAdmin->id,
            'expires_at' => now()->addHours(24),
            'accepted_at' => now()->subHour(),
        ]);

        $response = $this->post(route('staff.invitations.accept.store', $plainToken), [
            'name' => 'Tirunesh Dibaba',
            'phone' => '0933445566',
            'password' => 'NewPassword2026!',
            'password_confirmation' => 'NewPassword2026!',
        ]);

        $response->assertSessionHasErrors('invitation');
    }

    public function test_suspending_staff_revokes_role_and_purges_active_sessions(): void
    {
        $staffUser = User::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Suspending Staff',
            'email' => 'suspend@ethioproperty.et',
            'phone' => '+251911444001',
            'password' => 'Secret2026!',
            'status' => 'active',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);
        $staffUser->assignRoleBySlug('verification_officer');

        $profile = StaffProfile::create([
            'user_id' => $staffUser->id,
            'staff_id' => 'STF-TEST-0007',
            'first_name' => 'Suspending',
            'last_name' => 'Staff',
            'work_email' => 'suspend@ethioproperty.et',
            'department' => 'Verification',
            'role_id' => $this->verificationOfficerRole->id,
            'status' => StaffProfile::STATUS_ACTIVE,
            'joined_at' => now()->subMonth(),
            'created_by_user_id' => $this->superAdmin->id,
        ]);

        // Create an active session
        DB::table('sessions')->insert([
            'id' => 'session_test_token_123',
            'user_id' => $staffUser->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => 'dummy',
            'last_activity' => time(),
        ]);

        $this->assertDatabaseHas('sessions', ['user_id' => $staffUser->id]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.staff.suspend', $profile->id), [
            'reason' => 'Compliance audit temporary suspension',
        ]);

        $response->assertRedirect();
        $profile->refresh();
        $this->assertSame(StaffProfile::STATUS_SUSPENDED, $profile->status);
        $this->assertNotNull($profile->suspended_at);
        $this->assertSame('Compliance audit temporary suspension', $profile->suspension_reason);

        // Verify staff role removed
        $staffUser->refresh();
        $this->assertFalse($staffUser->hasRole('verification_officer'));
        $this->assertFalse($staffUser->isStaff());

        // Verify sessions purged
        $this->assertDatabaseMissing('sessions', ['user_id' => $staffUser->id]);
    }

    public function test_reinstating_staff_restores_canonical_role(): void
    {
        $staffUser = User::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Reinstating Staff',
            'email' => 'reinstate@ethioproperty.et',
            'phone' => '+251911444002',
            'password' => 'Secret2026!',
            'status' => 'active',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);

        $profile = StaffProfile::create([
            'user_id' => $staffUser->id,
            'staff_id' => 'STF-TEST-0008',
            'first_name' => 'Reinstating',
            'last_name' => 'Staff',
            'work_email' => 'reinstate@ethioproperty.et',
            'department' => 'Verification',
            'role_id' => $this->verificationOfficerRole->id,
            'status' => StaffProfile::STATUS_SUSPENDED,
            'suspended_at' => now()->subWeek(),
            'suspension_reason' => 'Previous inquiry',
            'created_by_user_id' => $this->superAdmin->id,
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.staff.reinstate', $profile->id));
        $response->assertRedirect();

        $profile->refresh();
        $this->assertSame(StaffProfile::STATUS_ACTIVE, $profile->status);
        $this->assertNull($profile->suspended_at);
        $this->assertNull($profile->suspension_reason);

        // Verify role restored
        $staffUser->refresh();
        $this->assertTrue($staffUser->hasRole('verification_officer'));
        $this->assertTrue($staffUser->isStaff());
    }

    public function test_terminating_staff_preserves_personal_user_account_and_revokes_staff_role(): void
    {
        $staffUser = User::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Terminating Staff',
            'email' => 'terminated@ethioproperty.et',
            'phone' => '+251911444003',
            'password' => 'Secret2026!',
            'status' => 'active',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);
        $staffUser->assignRoleBySlug('buyer'); // Independent marketplace role
        $staffUser->assignRoleBySlug('verification_officer'); // Staff role

        $profile = StaffProfile::create([
            'user_id' => $staffUser->id,
            'staff_id' => 'STF-TEST-0009',
            'first_name' => 'Terminating',
            'last_name' => 'Staff',
            'work_email' => 'terminated@ethioproperty.et',
            'department' => 'Verification',
            'role_id' => $this->verificationOfficerRole->id,
            'status' => StaffProfile::STATUS_ACTIVE,
            'joined_at' => now()->subMonths(6),
            'created_by_user_id' => $this->superAdmin->id,
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.staff.terminate', $profile->id), [
            'reason' => 'Voluntary resignation and planned offboarding',
        ]);

        $response->assertRedirect(route('admin.staff.index'));

        $profile->refresh();
        $this->assertSame(StaffProfile::STATUS_TERMINATED, $profile->status);
        $this->assertNotNull($profile->terminated_at);
        $this->assertSame('Voluntary resignation and planned offboarding', $profile->termination_reason);

        // Staff role revoked
        $staffUser->refresh();
        $this->assertFalse($staffUser->hasRole('verification_officer'));
        $this->assertFalse($staffUser->isStaff());

        // CRITICAL: Personal marketplace account is NOT terminated or deleted!
        $this->assertSame('active', $staffUser->status);
        $this->assertTrue($staffUser->hasRole('buyer'));
        $this->assertNull($staffUser->deleted_at);
    }

    public function test_cannot_terminate_last_active_super_admin(): void
    {
        // $this->superAdmin is the ONLY active super_admin
        $profile = StaffProfile::create([
            'user_id' => $this->superAdmin->id,
            'staff_id' => 'STF-ROOT-0001',
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'work_email' => $this->superAdmin->email,
            'department' => 'Executive',
            'role_id' => $this->superAdminRole->id,
            'status' => StaffProfile::STATUS_ACTIVE,
            'created_by_user_id' => $this->superAdmin->id,
        ]);

        // Attempting to terminate self or the only super admin is blocked
        $response = $this->actingAs($this->superAdmin)->post(route('admin.staff.terminate', $profile->id), [
            'reason' => 'Accidental termination',
        ]);

        $response->assertSessionHasErrors('reason');
        $this->assertSame(StaffProfile::STATUS_ACTIVE, $profile->fresh()->status);
    }

    public function test_admin_can_initiate_self_service_password_reset_without_handling_password(): void
    {
        $staffUser = User::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Reset Target Staff',
            'email' => 'reset.target@ethioproperty.et',
            'phone' => '+251911444004',
            'password' => 'OldPassword2026!',
            'status' => 'active',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);

        $profile = StaffProfile::create([
            'user_id' => $staffUser->id,
            'staff_id' => 'STF-TEST-0010',
            'first_name' => 'Reset',
            'last_name' => 'Target',
            'work_email' => 'reset.target@ethioproperty.et',
            'department' => 'Verification',
            'role_id' => $this->verificationOfficerRole->id,
            'status' => StaffProfile::STATUS_ACTIVE,
            'created_by_user_id' => $this->superAdmin->id,
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.staff.password_reset', $profile->id));
        $response->assertRedirect();
        $response->assertSessionHas('status');

        // Verify password in DB was NOT changed or set to a plaintext value
        $staffUser->refresh();
        $this->assertTrue(Hash::check('OldPassword2026!', $staffUser->password));
    }

    public function test_can_reassign_eligible_pending_verifications_and_support_tickets_on_handover(): void
    {
        $sourceUser = User::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Source Officer',
            'email' => 'source@ethioproperty.et',
            'phone' => '+251911444005',
            'password' => 'Pass2026!',
            'status' => 'active',
        ]);

        $sourceProfile = StaffProfile::create([
            'user_id' => $sourceUser->id,
            'staff_id' => 'STF-TEST-0011',
            'first_name' => 'Source',
            'last_name' => 'Officer',
            'work_email' => 'source@ethioproperty.et',
            'department' => 'Verification',
            'role_id' => $this->verificationOfficerRole->id,
            'status' => StaffProfile::STATUS_ACTIVE,
        ]);

        $targetUser = User::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Target Officer',
            'email' => 'target@ethioproperty.et',
            'phone' => '+251911444006',
            'password' => 'Pass2026!',
            'status' => 'active',
        ]);

        $targetProfile = StaffProfile::create([
            'user_id' => $targetUser->id,
            'staff_id' => 'STF-TEST-0012',
            'first_name' => 'Target',
            'last_name' => 'Officer',
            'work_email' => 'target@ethioproperty.et',
            'department' => 'Verification',
            'role_id' => $this->verificationOfficerRole->id,
            'status' => StaffProfile::STATUS_ACTIVE,
        ]);

        // Create pending verification assigned to source
        $verificationId = DB::table('verifications')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'verifiable_type' => User::class,
            'verifiable_id' => $this->buyer->id,
            'requested_by_user_id' => $this->buyer->id,
            'status' => 'pending',
            'reviewed_by_user_id' => $sourceUser->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Create open support ticket assigned to source
        $ticketId = DB::table('support_tickets')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'ticket_code' => 'TCK-2026-0001',
            'user_id' => $this->buyer->id,
            'category' => 'general',
            'priority' => 'medium',
            'subject' => 'Dispute inquiry',
            'description' => 'Need officer assistance',
            'assigned_staff_id' => $sourceUser->id,
            'status' => 'open',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        // Execute reassignment
        $response = $this->actingAs($this->superAdmin)->post(route('admin.staff.reassign_work', $sourceProfile->id), [
            'replacement_staff_id' => $targetProfile->id,
            'handover_notes' => 'Workload rebalancing',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('status');

        // Verify reassigned
        $this->assertSame($targetUser->id, DB::table('verifications')->where('id', $verificationId)->value('reviewed_by_user_id'));
        $this->assertSame($targetUser->id, DB::table('support_tickets')->where('id', $ticketId)->value('assigned_staff_id'));
    }

    public function test_authenticated_user_accepts_invitation_links_profile_directly(): void
    {
        $existingStaffCandidate = User::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Candidate User',
            'email' => 'candidate@ethioproperty.et',
            'phone' => '+251911999888',
            'password' => 'Pass2026!',
            'status' => 'active',
            'email_verified_at' => now(),
            'phone_verified_at' => now(),
        ]);

        $profile = StaffProfile::create([
            'staff_id' => 'STF-TEST-0013',
            'first_name' => 'Candidate',
            'last_name' => 'User',
            'work_email' => 'candidate@ethioproperty.et',
            'department' => 'Moderation',
            'role_id' => Role::where('slug', 'moderator')->firstOrFail()->id,
            'status' => StaffProfile::STATUS_INVITED,
            'invited_at' => now(),
            'created_by_user_id' => $this->superAdmin->id,
        ]);

        $plainToken = Str::random(64);
        StaffInvitation::create([
            'staff_profile_id' => $profile->id,
            'work_email' => $profile->work_email,
            'token_hash' => hash('sha256', $plainToken),
            'status' => StaffInvitation::STATUS_PENDING,
            'invited_by_user_id' => $this->superAdmin->id,
            'expires_at' => now()->addHours(24),
        ]);

        // When logged in as that candidate
        $response = $this->actingAs($existingStaffCandidate)->post(route('staff.invitations.accept.store', $plainToken));
        $response->assertRedirect(route('dashboard'));

        $profile->refresh();
        $this->assertSame($existingStaffCandidate->id, $profile->user_id);
        $this->assertSame(StaffProfile::STATUS_ACTIVE, $profile->status);
        $this->assertTrue($existingStaffCandidate->hasRole('moderator'));
    }

    public function test_suspended_staff_member_is_denied_access_to_admin_staff_endpoints(): void
    {
        $suspendedUser = User::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Suspended Staff',
            'email' => 'suspended.staff@ethioproperty.et',
            'phone' => '+251911000999',
            'password' => 'Secret2026!',
            'status' => 'active',
        ]);
        // Although they used to have platform_admin role, when suspended it was removed
        $profile = StaffProfile::create([
            'user_id' => $suspendedUser->id,
            'staff_id' => 'STF-SUSP-0001',
            'first_name' => 'Suspended',
            'last_name' => 'Staff',
            'work_email' => 'suspended.staff@ethioproperty.et',
            'department' => 'Security',
            'role_id' => Role::where('slug', 'platform_admin')->firstOrFail()->id,
            'status' => StaffProfile::STATUS_SUSPENDED,
            'created_by_user_id' => $this->superAdmin->id,
        ]);

        // Trying to access admin staff index
        $response = $this->actingAs($suspendedUser)->get(route('admin.staff.index'));
        $response->assertForbidden();
    }

    public function test_cannot_suspend_self(): void
    {
        $profile = StaffProfile::create([
            'user_id' => $this->superAdmin->id,
            'staff_id' => 'STF-ROOT-0002',
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'work_email' => $this->superAdmin->email,
            'department' => 'Executive',
            'role_id' => $this->superAdminRole->id,
            'status' => StaffProfile::STATUS_ACTIVE,
            'created_by_user_id' => $this->superAdmin->id,
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.staff.suspend', $profile->id), [
            'reason' => 'Accidental self-suspension',
        ]);

        $response->assertSessionHasErrors('reason');
        $this->assertSame(StaffProfile::STATUS_ACTIVE, $profile->fresh()->status);
    }

    public function test_cannot_terminate_self(): void
    {
        $profile = StaffProfile::create([
            'user_id' => $this->superAdmin->id,
            'staff_id' => 'STF-ROOT-0003',
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'work_email' => $this->superAdmin->email,
            'department' => 'Executive',
            'role_id' => $this->superAdminRole->id,
            'status' => StaffProfile::STATUS_ACTIVE,
            'created_by_user_id' => $this->superAdmin->id,
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.staff.terminate', $profile->id), [
            'reason' => 'Self termination attempt',
        ]);

        $response->assertSessionHasErrors('reason');
        $this->assertSame(StaffProfile::STATUS_ACTIVE, $profile->fresh()->status);
    }

    public function test_work_handover_during_termination_transfers_eligible_work(): void
    {
        // Add a second super admin so termination is allowed
        $secondSuperAdmin = User::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Second Super Admin',
            'email' => 'super2@ethioproperty.et',
            'phone' => '+251911000991',
            'password' => 'Pass2026!',
            'status' => 'active',
        ]);
        $secondSuperAdmin->assignRoleBySlug('super_admin');

        $departingUser = User::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Departing Staff',
            'email' => 'departing@ethioproperty.et',
            'phone' => '+251911000992',
            'password' => 'Pass2026!',
            'status' => 'active',
        ]);
        $departingUser->assignRoleBySlug('verification_officer');

        $departingProfile = StaffProfile::create([
            'user_id' => $departingUser->id,
            'staff_id' => 'STF-DEP-0001',
            'first_name' => 'Departing',
            'last_name' => 'Staff',
            'work_email' => 'departing@ethioproperty.et',
            'department' => 'Verification',
            'role_id' => $this->verificationOfficerRole->id,
            'status' => StaffProfile::STATUS_ACTIVE,
            'created_by_user_id' => $this->superAdmin->id,
        ]);

        $successorUser = User::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Successor Staff',
            'email' => 'successor@ethioproperty.et',
            'phone' => '+251911000993',
            'password' => 'Pass2026!',
            'status' => 'active',
        ]);
        $successorUser->assignRoleBySlug('verification_officer');

        $successorProfile = StaffProfile::create([
            'user_id' => $successorUser->id,
            'staff_id' => 'STF-SUCC-0001',
            'first_name' => 'Successor',
            'last_name' => 'Staff',
            'work_email' => 'successor@ethioproperty.et',
            'department' => 'Verification',
            'role_id' => $this->verificationOfficerRole->id,
            'status' => StaffProfile::STATUS_ACTIVE,
            'created_by_user_id' => $this->superAdmin->id,
        ]);

        // Create pending verification assigned to departing staff
        $vId = DB::table('verifications')->insertGetId([
            'uuid' => (string) Str::uuid(),
            'verifiable_type' => User::class,
            'verifiable_id' => $this->buyer->id,
            'requested_by_user_id' => $this->buyer->id,
            'status' => 'pending',
            'reviewed_by_user_id' => $departingUser->id,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.staff.terminate', $departingProfile->id), [
            'reason' => 'Retirement and workload handover',
            'replacement_staff_id' => $successorProfile->id,
        ]);

        $response->assertRedirect(route('admin.staff.index'));

        // Verify work transferred to successor
        $this->assertSame($successorUser->id, DB::table('verifications')->where('id', $vId)->value('reviewed_by_user_id'));

        // Verify departing staff terminated
        $this->assertSame(StaffProfile::STATUS_TERMINATED, $departingProfile->fresh()->status);
    }

    public function test_admin_can_provision_staff_account_with_generated_temporary_password_handover(): void
    {
        $response = $this->actingAs($this->superAdmin)->post(route('admin.staff.store'), [
            'first_name' => 'Kidus',
            'middle_name' => 'Girma',
            'last_name' => 'Alemu',
            'work_email' => 'kidus.alemu@ethioproperty.et',
            'phone' => '0911889900',
            'department' => 'Finance',
            'job_title' => 'Financial Analyst',
            'role_id' => $this->verificationOfficerRole->id,
            'provision_method' => 'temporary_password',
        ]);

        $response->assertSessionDoesntHaveErrors();
        $response->assertSessionHas('one_time_handover');

        $handover = session('one_time_handover');
        $this->assertIsArray($handover);
        $this->assertSame('kidus.alemu@ethioproperty.et', $handover['email']);
        $this->assertNotEmpty($handover['temporary_password']);
        $this->assertGreaterThanOrEqual(14, strlen($handover['temporary_password']));

        // Verify StaffProfile created with pending_activation
        $profile = StaffProfile::where('work_email', 'kidus.alemu@ethioproperty.et')->first();
        $this->assertNotNull($profile);
        $this->assertSame(StaffProfile::STATUS_PENDING_ACTIVATION, $profile->status);
        $this->assertNotNull($profile->temporary_password_expires_at);

        // Verify unified User record created
        $user = User::where('email', 'kidus.alemu@ethioproperty.et')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->mustChangePassword());
        $this->assertNotNull($user->temporary_password_expires_at);
        $this->assertSame('active', $user->status);

        // Plaintext password is NEVER stored in database
        $this->assertNotSame($handover['temporary_password'], $user->password);
        $this->assertTrue(Hash::check($handover['temporary_password'], $user->password));

        // Audit log exists and does NOT contain plaintext password
        $log = AuditLog::where('action', 'staff.account_provisioned')->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertStringNotContainsString($handover['temporary_password'], json_encode($log->toArray()));
    }

    public function test_staff_member_can_authenticate_via_email_and_password_when_marketplace_is_in_otp_mode(): void
    {
        // 1. Set global authentication mode to OTP
        AuthenticationModeService::setActiveMode('otp');
        $this->assertFalse(AuthenticationModeService::isPasswordMode());

        // 2. Provision staff member
        $this->actingAs($this->superAdmin)->post(route('admin.staff.store'), [
            'first_name' => 'Bethlehem',
            'last_name' => 'Solomon',
            'work_email' => 'bethlehem.s@ethioproperty.et',
            'phone' => '0922334455',
            'department' => 'Customer Support',
            'role_id' => $this->verificationOfficerRole->id,
            'provision_method' => 'temporary_password',
        ]);

        $handover = session('one_time_handover');
        $tempPassword = $handover['temporary_password'];

        // 3. Log out admin
        $this->post(route('logout'));
        $this->assertGuest();

        // 4. Regular buyer attempting password login in OTP mode is DENIED
        $regularResponse = $this->post(route('login.store'), [
            'email' => $this->buyer->email,
            'password' => 'BuyerPass2026!',
        ]);
        $regularResponse->assertSessionHasErrors(['email']);

        // 5. Staff member attempting password login in OTP mode is PERMITTED
        $staffResponse = $this->post(route('login.store'), [
            'email' => 'bethlehem.s@ethioproperty.et',
            'password' => $tempPassword,
        ]);

        $staffResponse->assertSessionDoesntHaveErrors();
        $this->assertAuthenticated();
        // Redirects directly to mandatory password change page
        $staffResponse->assertRedirect(route('staff.password.change'));
    }

    public function test_temporary_password_expires_after_24_hours_and_rejects_authentication(): void
    {
        AuthenticationModeService::setActiveMode('password');

        // Provision staff member
        $this->actingAs($this->superAdmin)->post(route('admin.staff.store'), [
            'first_name' => 'Tariku',
            'last_name' => 'Worku',
            'work_email' => 'tariku.w@ethioproperty.et',
            'phone' => '0933445566',
            'department' => 'Moderation',
            'role_id' => $this->verificationOfficerRole->id,
            'provision_method' => 'temporary_password',
        ]);

        $handover = session('one_time_handover');
        $tempPassword = $handover['temporary_password'];

        $user = User::where('email', 'tariku.w@ethioproperty.et')->firstOrFail();
        $profile = StaffProfile::where('work_email', 'tariku.w@ethioproperty.et')->firstOrFail();

        // Simulate 25 hours elapsed (expiration)
        $user->update(['temporary_password_expires_at' => now()->subHour()]);
        $profile->update(['temporary_password_expires_at' => now()->subHour()]);

        $this->post(route('logout'));
        $this->assertGuest();

        // Login attempt fails with expired credentials message
        $response = $this->post(route('login.store'), [
            'email' => 'tariku.w@ethioproperty.et',
            'password' => $tempPassword,
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_first_login_quarantines_employee_and_middleware_blocks_direct_url_access(): void
    {
        AuthenticationModeService::setActiveMode('password');

        // Provision staff member
        $this->actingAs($this->superAdmin)->post(route('admin.staff.store'), [
            'first_name' => 'Almaz',
            'last_name' => 'Tesfaye',
            'work_email' => 'almaz.t@ethioproperty.et',
            'department' => 'Operations',
            'role_id' => $this->verificationOfficerRole->id,
            'provision_method' => 'temporary_password',
        ]);

        $handover = session('one_time_handover');
        $tempPassword = $handover['temporary_password'];

        $this->post(route('logout'));

        // Staff logs in with temporary password
        $response = $this->post(route('login.store'), [
            'email' => 'almaz.t@ethioproperty.et',
            'password' => $tempPassword,
        ]);

        $response->assertRedirect(route('staff.password.change'));
        $this->assertAuthenticated();

        // Attempt direct access to operational / dashboard pages -> Blocked by EnsureStaffPasswordChanged middleware
        $dashboardResponse = $this->get(route('dashboard'));
        $dashboardResponse->assertRedirect(route('staff.password.change'));

        $adminResponse = $this->get(route('admin.staff.index'));
        $adminResponse->assertRedirect(route('staff.password.change'));

        // Can access the password change page itself
        $changeFormResponse = $this->get(route('staff.password.change'));
        $changeFormResponse->assertOk();
        $changeFormResponse->assertViewIs('staff.password-change');
    }

    public function test_employee_establishes_permanent_password_and_activates_staff_profile(): void
    {
        AuthenticationModeService::setActiveMode('password');

        // Provision staff member
        $this->actingAs($this->superAdmin)->post(route('admin.staff.store'), [
            'first_name' => 'Yonas',
            'last_name' => 'Desta',
            'work_email' => 'yonas.desta@ethioproperty.et',
            'department' => 'Verification',
            'role_id' => $this->verificationOfficerRole->id,
            'provision_method' => 'temporary_password',
        ]);

        $handover = session('one_time_handover');
        $tempPassword = $handover['temporary_password'];

        $this->post(route('logout'));

        // Login as Yonas
        $this->post(route('login.store'), [
            'email' => 'yonas.desta@ethioproperty.et',
            'password' => $tempPassword,
        ]);

        $user = User::where('email', 'yonas.desta@ethioproperty.et')->firstOrFail();
        $profile = StaffProfile::where('work_email', 'yonas.desta@ethioproperty.et')->firstOrFail();

        // Rejects if new password equals temporary password
        $samePassResponse = $this->post(route('staff.password.update'), [
            'current_password' => $tempPassword,
            'password' => $tempPassword,
            'password_confirmation' => $tempPassword,
        ]);
        $samePassResponse->assertSessionHasErrors(['password']);

        // Rejects if incorrect current password
        $badCurrentResponse = $this->post(route('staff.password.update'), [
            'current_password' => 'WrongTempPass!',
            'password' => 'NewStrongPermanentPass2026!#',
            'password_confirmation' => 'NewStrongPermanentPass2026!#',
        ]);
        $badCurrentResponse->assertSessionHasErrors(['current_password']);

        // Successfully establishes permanent password
        $permanentPass = 'SecureNewPassword2026!#@';
        $successResponse = $this->post(route('staff.password.update'), [
            'current_password' => $tempPassword,
            'password' => $permanentPass,
            'password_confirmation' => $permanentPass,
        ]);

        $successResponse->assertSessionDoesntHaveErrors();
        $successResponse->assertRedirect();

        // Refresh user and profile
        $user->refresh();
        $profile->refresh();

        $this->assertFalse($user->mustChangePassword());
        $this->assertNull($user->temporary_password_expires_at);
        $this->assertSame(StaffProfile::STATUS_ACTIVE, $profile->status);
        $this->assertNotNull($profile->joined_at);

        // Old temporary password no longer works
        $this->assertFalse(Hash::check($tempPassword, $user->password));
        $this->assertTrue(Hash::check($permanentPass, $user->password));

        // Can now access dashboard freely without redirection
        $dashboardResponse = $this->get(route('dashboard'));
        $dashboardResponse->assertOk();
    }

    public function test_admin_can_generate_replacement_temporary_password(): void
    {
        $staffUser = User::create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Expired User',
            'email' => 'expired@ethioproperty.et',
            'phone' => '+251911998877',
            'password' => 'OldExpired123!',
            'status' => 'active',
            'must_change_password' => false,
        ]);
        $staffUser->assignRoleBySlug('verification_officer');

        $staffProfile = StaffProfile::create([
            'user_id' => $staffUser->id,
            'staff_id' => 'STF-REPL-0001',
            'first_name' => 'Expired',
            'last_name' => 'User',
            'work_email' => 'expired@ethioproperty.et',
            'department' => 'Verification',
            'role_id' => $this->verificationOfficerRole->id,
            'status' => StaffProfile::STATUS_ACTIVE,
            'created_by_user_id' => $this->superAdmin->id,
        ]);

        $response = $this->actingAs($this->superAdmin)->post(route('admin.staff.replacement_password', $staffProfile->id));

        $response->assertSessionDoesntHaveErrors();
        $response->assertSessionHas('one_time_handover');

        $handover = session('one_time_handover');
        $this->assertNotEmpty($handover['temporary_password']);

        $staffUser->refresh();
        $staffProfile->refresh();

        $this->assertTrue($staffUser->mustChangePassword());
        $this->assertNotNull($staffUser->temporary_password_expires_at);
        $this->assertSame(StaffProfile::STATUS_PENDING_ACTIVATION, $staffProfile->status);
        $this->assertTrue(Hash::check($handover['temporary_password'], $staffUser->password));
    }

    public function test_non_super_admin_cannot_regenerate_password_for_super_or_platform_admin(): void
    {
        // Platform admin attempts to regenerate password for Super Admin -> Denied
        $superProfile = StaffProfile::create([
            'user_id' => $this->superAdmin->id,
            'staff_id' => 'STF-SUP-0001',
            'first_name' => 'Super',
            'last_name' => 'Admin',
            'work_email' => $this->superAdmin->email,
            'department' => 'Executive',
            'role_id' => $this->superAdminRole->id,
            'status' => StaffProfile::STATUS_ACTIVE,
            'created_by_user_id' => $this->superAdmin->id,
        ]);

        $response = $this->actingAs($this->platformAdmin)->post(route('admin.staff.replacement_password', $superProfile->id));
        $response->assertForbidden();
    }
}
