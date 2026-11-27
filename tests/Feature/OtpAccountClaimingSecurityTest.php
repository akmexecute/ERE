<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Administration\Services\AuthenticationModeService;
use App\Domains\User\Models\User;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

final class OtpAccountClaimingSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacRolePermissionSeeder::class);
        AuthenticationModeService::setActiveMode(AuthenticationModeService::MODE_PASSWORD);
    }

    public function test_otp_only_user_cannot_claim_account_using_phone_number_alone(): void
    {
        // 1. Existing OTP-only user
        $otpUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Original Owner',
            'phone' => '+251911223344',
            'email' => null,
            'password' => null,
            'verification_level' => 1,
            'status' => 'active',
            'phone_verified_at' => now(),
        ]);

        // 2. Attacker attempts to register with victim's phone number
        $response = $this->post('/register', [
            'name' => 'Attacker',
            'email' => 'attacker@evil.com',
            'phone' => '0911223344',
            'password' => 'AttackerPass123!',
            'password_confirmation' => 'AttackerPass123!',
        ]);

        // Must redirect to OTP verification challenge, NOT log in or update account!
        $response->assertRedirect(route('register.claim.show'));
        $this->assertGuest();

        // 3. CRITICAL: Account must NOT be modified yet!
        $otpUser->refresh();
        $this->assertNull($otpUser->password, 'Vulnerability: Password was attached before OTP verification!');
        $this->assertNull($otpUser->email, 'Vulnerability: Email was replaced before OTP verification!');
        $this->assertSame('Original Owner', $otpUser->name);
    }

    public function test_otp_only_user_can_claim_account_after_successful_otp_verification(): void
    {
        $otpUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Legitimate User',
            'phone' => '+251953521031',
            'email' => null,
            'password' => null,
            'verification_level' => 1,
            'status' => 'active',
            'phone_verified_at' => now(),
        ]);
        $otpUser->assignRoleBySlug('buyer');
        $originalId = $otpUser->id;

        // 1. Submit initial claim registration
        $regResponse = $this->post('/register', [
            'name' => 'Legitimate User',
            'email' => 'legit@example.com',
            'phone' => '0953521031',
            'password' => 'ValidPassword123!',
            'password_confirmation' => 'ValidPassword123!',
            'role' => 'buyer',
        ]);
        $regResponse->assertRedirect(route('register.claim.show'));

        // 2. Fetch dispatched OTP challenge
        $otpRecord = DB::table('otp_codes')
            ->where('phone', '+251953521031')
            ->where('purpose', 'claim_account')
            ->whereNull('consumed_at')
            ->first();

        $this->assertNotNull($otpRecord);

        // We know SendOtpAction generates 6 digits. Let's find code matching HMAC or create deterministic test challenge
        $code = '789123';
        $codeHash = hash_hmac('sha256', $code, (string) config('app.key'));
        DB::table('otp_codes')->where('id', $otpRecord->id)->update([
            'code_hash' => $codeHash,
            'attempts' => 0,
        ]);

        // 3. Submit valid OTP challenge
        $verifyResponse = $this->post('/register/claim', [
            'code' => '789123',
        ]);

        $verifyResponse->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($otpUser);

        // 4. Assert user ID preserved, credentials set securely
        $otpUser->refresh();
        $this->assertSame($originalId, $otpUser->id);
        $this->assertSame('legit@example.com', $otpUser->email);
        $this->assertNotNull($otpUser->password);
        $this->assertTrue(Hash::check('ValidPassword123!', $otpUser->password));
        $this->assertNull($otpUser->email_verified_at, 'Email must remain unverified until email confirmation link is clicked!');

        // 5. Challenge must be consumed
        $this->assertNotNull(DB::table('otp_codes')->where('id', $otpRecord->id)->value('consumed_at'));
    }

    public function test_incorrect_otp_cannot_authorize_account_claiming(): void
    {
        $otpUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Victim',
            'phone' => '+251911445566',
            'password' => null,
            'status' => 'active',
        ]);

        // Submit claim intent
        $this->post('/register', [
            'name' => 'Attacker',
            'email' => 'hacker@example.com',
            'phone' => '0911445566',
            'password' => 'HackerPass123!',
            'password_confirmation' => 'HackerPass123!',
        ]);

        // Attempt verify with incorrect code
        $response = $this->post('/register/claim', [
            'code' => '000000',
        ]);

        $response->assertSessionHasErrors('code');
        $this->assertGuest();

        $otpUser->refresh();
        $this->assertNull($otpUser->password);
        $this->assertNull($otpUser->email);
    }

    public function test_expired_otp_cannot_authorize_account_claiming(): void
    {
        $otpUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Victim',
            'phone' => '+251911778899',
            'password' => null,
            'status' => 'active',
        ]);

        $this->post('/register', [
            'name' => 'Claimant',
            'email' => 'claimant@example.com',
            'phone' => '0911778899',
            'password' => 'ClaimantPass1!',
            'password_confirmation' => 'ClaimantPass1!',
        ]);

        $code = '112233';
        $codeHash = hash_hmac('sha256', $code, (string) config('app.key'));
        DB::table('otp_codes')->where('phone', '+251911778899')->update([
            'code_hash' => $codeHash,
            'expires_at' => now()->subMinutes(1), // EXPIRED
        ]);

        $response = $this->post('/register/claim', [
            'code' => '112233',
        ]);

        $response->assertSessionHasErrors('code');
        $this->assertGuest();
        $otpUser->refresh();
        $this->assertNull($otpUser->password);
    }

    public function test_reused_otp_cannot_authorize_account_claiming(): void
    {
        $otpUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Victim',
            'phone' => '+251911334455',
            'password' => null,
            'status' => 'active',
        ]);

        $this->post('/register', [
            'name' => 'Claimant',
            'email' => 'claimant2@example.com',
            'phone' => '0911334455',
            'password' => 'ClaimantPass2!',
            'password_confirmation' => 'ClaimantPass2!',
        ]);

        $code = '445566';
        $codeHash = hash_hmac('sha256', $code, (string) config('app.key'));
        DB::table('otp_codes')->where('phone', '+251911334455')->update([
            'code_hash' => $codeHash,
            'consumed_at' => now(), // ALREADY CONSUMED
        ]);

        $response = $this->post('/register/claim', [
            'code' => '445566',
        ]);

        $response->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_existing_password_account_cannot_be_taken_over_through_claiming_flow(): void
    {
        $passwordUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Secure User',
            'phone' => '+251911998877',
            'email' => 'secure@example.com',
            'password' => Hash::make('ExistingSecret123!'),
            'status' => 'active',
        ]);

        $response = $this->post('/register', [
            'name' => 'Attacker',
            'email' => 'attacker@example.com',
            'phone' => '0911998877',
            'password' => 'NewHackerPass123!',
            'password_confirmation' => 'NewHackerPass123!',
        ]);

        $response->assertSessionHasErrors('phone');
        $this->assertGuest();

        $passwordUser->refresh();
        $this->assertSame('secure@example.com', $passwordUser->email);
        $this->assertTrue(Hash::check('ExistingSecret123!', $passwordUser->password));
    }
}
