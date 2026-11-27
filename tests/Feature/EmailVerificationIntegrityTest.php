<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Administration\Services\AuthenticationModeService;
use App\Domains\User\Models\User;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

final class EmailVerificationIntegrityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacRolePermissionSeeder::class);
        AuthenticationModeService::setActiveMode(AuthenticationModeService::MODE_PASSWORD);
    }

    public function test_new_registration_email_remains_unverified(): void
    {
        $response = $this->post('/register', [
            'name' => 'Kenenisa Bekele',
            'email' => 'kenenisa@example.com',
            'phone' => '0911554433',
            'password' => 'Passcode2026!',
            'password_confirmation' => 'Passcode2026!',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();

        $user = User::query()->where('email', 'kenenisa@example.com')->first();
        $this->assertNotNull($user);
        $this->assertNull($user->email_verified_at, 'Vulnerability: Registration must NOT auto-verify email address!');
        $this->assertFalse($user->hasVerifiedEmail());
    }

    public function test_linking_email_to_otp_account_does_not_automatically_verify_it(): void
    {
        $otpUser = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Sara Host',
            'phone' => '+251911887766',
            'email' => null,
            'password' => null,
            'status' => 'active',
        ]);

        $this->actingAs($otpUser)->post('/dashboard/profile/credentials', [
            'email' => 'sara.host@example.com',
            'password' => 'NewHostPass123!',
            'password_confirmation' => 'NewHostPass123!',
        ]);

        $otpUser->refresh();
        $this->assertSame('sara.host@example.com', $otpUser->email);
        $this->assertNull($otpUser->email_verified_at, 'Vulnerability: Linking email to OTP account must NOT auto-verify it!');
        $this->assertFalse($otpUser->hasVerifiedEmail());
    }

    public function test_successful_signed_email_verification_updates_email_verified_at(): void
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Haile Gebrselassie',
            'phone' => '+251911990011',
            'email' => 'haile@example.com',
            'password' => Hash::make('Marathon123!'),
            'email_verified_at' => null,
            'status' => 'active',
        ]);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(60),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())]
        );

        $response = $this->actingAs($user)->get($verificationUrl);

        $response->assertRedirect('/dashboard?tab=profile');
        $response->assertSessionHas('status');

        $user->refresh();
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasVerifiedEmail());
    }

    public function test_changing_email_resets_its_verification_status(): void
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Tirunesh Dibaba',
            'phone' => '+251911332211',
            'email' => 'old.email@example.com',
            'password' => Hash::make('Password123!'),
            'email_verified_at' => now(), // Currently verified
            'status' => 'active',
        ]);

        $this->assertTrue($user->hasVerifiedEmail());

        // Update email via profile credentials
        $this->actingAs($user)->post('/dashboard/profile/credentials', [
            'email' => 'new.email@example.com',
            'current_password' => 'Password123!',
        ]);

        $user->refresh();
        $this->assertSame('new.email@example.com', $user->email);
        $this->assertNull($user->email_verified_at, 'Vulnerability: Changing email must invalidate old verification status!');
        $this->assertFalse($user->hasVerifiedEmail());
    }

    public function test_old_verification_links_cannot_verify_a_newly_changed_email(): void
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Derartu Tulu',
            'phone' => '+251911221100',
            'email' => 'first.email@example.com',
            'password' => Hash::make('Password123!'),
            'email_verified_at' => null,
            'status' => 'active',
        ]);

        // Generate signed link for first email
        $oldVerificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(60),
            ['id' => $user->getKey(), 'hash' => sha1($user->getEmailForVerification())]
        );

        // User changes email before clicking the old link
        $user->update(['email' => 'second.email@example.com']);

        // Attempt to use old link
        $response = $this->actingAs($user)->get($oldVerificationUrl);

        $response->assertForbidden();
        $user->refresh();
        $this->assertNull($user->email_verified_at);
    }

    public function test_unauthorized_user_cannot_verify_another_users_email(): void
    {
        $victim = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Victim User',
            'phone' => '+251911112233',
            'email' => 'victim@example.com',
            'password' => Hash::make('Password123!'),
            'email_verified_at' => null,
            'status' => 'active',
        ]);

        $attacker = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Attacker User',
            'phone' => '+251911998877',
            'email' => 'attacker@example.com',
            'password' => Hash::make('Password123!'),
            'email_verified_at' => null,
            'status' => 'active',
        ]);

        $victimVerificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            Carbon::now()->addMinutes(60),
            ['id' => $victim->getKey(), 'hash' => sha1($victim->getEmailForVerification())]
        );

        // Attacker attempts to click victim's verification URL
        $response = $this->actingAs($attacker)->get($victimVerificationUrl);

        $response->assertForbidden();
        $victim->refresh();
        $this->assertNull($victim->email_verified_at);
    }
}
