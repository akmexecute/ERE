<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Administration\Services\AuthenticationModeService;
use App\Domains\Identity\Actions\VerifyOtpAndAuthenticateAction;
use App\Domains\User\Models\User;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

final class DualModeAccountLinkingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacRolePermissionSeeder::class);
    }

    public function test_otp_user_can_claim_account_and_set_password_via_registration_without_duplication(): void
    {
        // 1. Simulate user initially created via OTP
        $otpUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Akrem Mohammed',
            'phone' => '+251953521031',
            'email' => null,
            'password' => null,
            'verification_level' => 1,
            'status' => 'active',
            'phone_verified_at' => now(),
        ]);
        $otpUser->assignRoleBySlug('buyer');

        $originalUserId = $otpUser->id;

        // 2. Admin switches platform to password mode
        AuthenticationModeService::setActiveMode(AuthenticationModeService::MODE_PASSWORD);

        // 3. User registers with the SAME phone number to set password (triggers OTP challenge)
        $response = $this->post('/register', [
            'name' => 'Akrem Mohammed',
            'email' => 'akrem@ethioproperty.et',
            'phone' => '0953521031', // Local Ethiopian format
            'role' => 'buyer',
            'password' => 'SecurePass2026!',
            'password_confirmation' => 'SecurePass2026!',
        ]);

        $response->assertRedirect(route('register.claim.show'));
        $this->assertGuest();

        // Retrieve challenge and verify with test code
        $otpRecord = DB::table('otp_codes')
            ->where('phone', '+251953521031')
            ->where('purpose', 'claim_account')
            ->whereNull('consumed_at')
            ->first();
        $this->assertNotNull($otpRecord);

        $code = '987654';
        $codeHash = hash_hmac('sha256', $code, (string) config('app.key'));
        DB::table('otp_codes')->where('id', $otpRecord->id)->update([
            'code_hash' => $codeHash,
        ]);

        $verifyResponse = $this->post('/register/claim', [
            'code' => '987654',
        ]);

        $verifyResponse->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($otpUser);

        // 4. Assert NO duplicate user created, same ID preserved
        $this->assertSame(1, User::query()->where('phone', '+251953521031')->count());
        $otpUser->refresh();
        $this->assertSame($originalUserId, $otpUser->id);
        $this->assertSame('akrem@ethioproperty.et', $otpUser->email);
        $this->assertNotNull($otpUser->password);
        $this->assertTrue(Hash::check('SecurePass2026!', $otpUser->password));
        $this->assertTrue($otpUser->hasRole('buyer'));

        // 5. Assert user can immediately log in with password using email
        auth()->logout();
        $loginWithEmail = $this->post('/login', [
            'email' => 'akrem@ethioproperty.et',
            'password' => 'SecurePass2026!',
        ]);
        $loginWithEmail->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($otpUser);

        // 6. Assert user can also log in with password using their phone number
        auth()->logout();
        $loginWithPhone = $this->post('/login', [
            'email' => '0953521031',
            'password' => 'SecurePass2026!',
        ]);
        $loginWithPhone->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($otpUser);
    }

    public function test_dual_mode_user_can_still_authenticate_via_otp_when_admin_switches_back_to_otp(): void
    {
        // User created with both email and password
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Sara Host',
            'phone' => '+251911443322',
            'email' => 'sara.host@example.com',
            'password' => Hash::make('HostPassword1!'),
            'verification_level' => 1,
            'status' => 'active',
            'phone_verified_at' => now(),
        ]);
        $user->assignRoleBySlug('host');

        // Admin switches back to OTP mode
        AuthenticationModeService::setActiveMode(AuthenticationModeService::MODE_OTP);

        // Create an unconsumed OTP code in database
        $code = '654321';
        $codeHash = hash_hmac('sha256', $code, (string) config('app.key'));
        DB::table('otp_codes')->insert([
            'phone' => '+251911443322',
            'code_hash' => $codeHash,
            'purpose' => 'login',
            'attempts' => 0,
            'expires_at' => now()->addMinutes(10),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $verifyAction = app(VerifyOtpAndAuthenticateAction::class);
        $authenticatedUser = $verifyAction->execute(
            rawPhone: '0911443322',
            code: '654321',
            purpose: 'login'
        );

        // Must resolve to identical user ID and preserve email/password
        $this->assertSame($user->id, $authenticatedUser->id);
        $this->assertSame('sara.host@example.com', $authenticatedUser->email);
        $this->assertTrue(Hash::check('HostPassword1!', $authenticatedUser->password));
    }

    public function test_authenticated_user_can_link_credentials_from_dashboard_profile(): void
    {
        $otpUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Dawit Buyer',
            'phone' => '+251911776655',
            'email' => null,
            'password' => null,
            'status' => 'active',
        ]);
        $otpUser->assignRoleBySlug('buyer');

        // Authenticate in session
        $response = $this->actingAs($otpUser)->post('/dashboard/profile/credentials', [
            'email' => 'dawit.buyer@example.com',
            'password' => 'NewPassword2026!',
            'password_confirmation' => 'NewPassword2026!',
        ]);

        $response->assertRedirect('/dashboard?tab=profile');
        $response->assertSessionHas('status');

        $otpUser->refresh();
        $this->assertSame('dawit.buyer@example.com', $otpUser->email);
        $this->assertNotNull($otpUser->password);
        $this->assertTrue(Hash::check('NewPassword2026!', $otpUser->password));
    }

    public function test_registration_prevents_hijacking_if_account_already_has_password(): void
    {
        AuthenticationModeService::setActiveMode(AuthenticationModeService::MODE_PASSWORD);

        User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Existing User',
            'phone' => '+251911998877',
            'email' => 'existing@example.com',
            'password' => Hash::make('OriginalPass123!'),
            'status' => 'active',
        ]);

        // Attempting to register again with same phone should be rejected
        $response = $this->post('/register', [
            'name' => 'Impostor',
            'email' => 'impostor@example.com',
            'phone' => '0911998877',
            'password' => 'HijackPass123!',
            'password_confirmation' => 'HijackPass123!',
        ]);

        $response->assertSessionHasErrors('phone');
    }
}
