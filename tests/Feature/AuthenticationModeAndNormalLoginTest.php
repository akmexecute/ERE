<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Administration\Services\AuthenticationModeService;
use App\Domains\User\Models\User;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

final class AuthenticationModeAndNormalLoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacRolePermissionSeeder::class);
    }

    public function test_default_authentication_mode_is_otp(): void
    {
        $this->assertSame(AuthenticationModeService::MODE_OTP, AuthenticationModeService::getActiveMode());
        $this->assertTrue(AuthenticationModeService::isOtpMode());
        $this->assertFalse(AuthenticationModeService::isPasswordMode());
    }

    public function test_super_admin_can_view_authentication_settings_page(): void
    {
        $admin = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Super Administrator',
            'phone' => '+251911000001',
            'status' => 'active',
        ]);
        $admin->assignRoleBySlug('super_admin');

        $response = $this->actingAs($admin)->get('/admin/settings/authentication');
        $response->assertOk();
        $response->assertSee('Authentication Settings');
        $response->assertSee('Option A — OTP Login');
        $response->assertSee('Option B — Normal Login');
        $response->assertSee('OTP Login (Phone &amp; One-Time Code)', false);
    }

    public function test_super_admin_can_switch_authentication_mode_to_password_and_back(): void
    {
        $admin = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Super Administrator',
            'phone' => '+251911000002',
            'status' => 'active',
        ]);
        $admin->assignRoleBySlug('super_admin');

        // Switch to password mode
        $response = $this->actingAs($admin)->post('/admin/settings/authentication', [
            'mode' => 'password',
        ]);
        $response->assertRedirect('/admin/settings/authentication');
        $this->assertSame(AuthenticationModeService::MODE_PASSWORD, AuthenticationModeService::getActiveMode());
        $this->assertTrue(AuthenticationModeService::isPasswordMode());

        // Switch back to otp mode
        $response = $this->actingAs($admin)->post('/admin/settings/authentication', [
            'mode' => 'otp',
        ]);
        $response->assertRedirect('/admin/settings/authentication');
        $this->assertSame(AuthenticationModeService::MODE_OTP, AuthenticationModeService::getActiveMode());
        $this->assertTrue(AuthenticationModeService::isOtpMode());
    }

    public function test_unauthorized_user_cannot_access_or_update_authentication_settings(): void
    {
        $buyer = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Standard Buyer',
            'phone' => '+251911000003',
            'status' => 'active',
        ]);
        $buyer->assignRoleBySlug('buyer');

        // GET should fail with 403
        $this->actingAs($buyer)->get('/admin/settings/authentication')->assertForbidden();

        // POST should fail with 403
        $this->actingAs($buyer)->post('/admin/settings/authentication', ['mode' => 'password'])->assertForbidden();
    }

    public function test_guest_is_redirected_to_login_when_accessing_authentication_settings(): void
    {
        $this->get('/admin/settings/authentication')->assertRedirect('/login');
        $this->post('/admin/settings/authentication', ['mode' => 'password'])->assertRedirect('/login');
    }

    public function test_login_page_renders_otp_form_when_mode_is_otp(): void
    {
        AuthenticationModeService::setActiveMode(AuthenticationModeService::MODE_OTP);

        $response = $this->get('/login');
        $response->assertOk();
        $response->assertSee('Send 6-Digit Verification Code');
        $response->assertSee('Unified Real Estate Account');
        $response->assertDontSee('Remember me');
    }

    public function test_login_page_renders_password_form_when_mode_is_password(): void
    {
        AuthenticationModeService::setActiveMode(AuthenticationModeService::MODE_PASSWORD);

        $response = $this->get('/login');
        $response->assertOk();
        $response->assertSee('Welcome back!');
        $response->assertSee('Remember me');
        $response->assertSee('Forgot password?');
        $response->assertSee('Sign In');
        $response->assertDontSee('Send 6-Digit Verification Code');
    }

    public function test_password_login_succeeds_when_in_password_mode(): void
    {
        AuthenticationModeService::setActiveMode(AuthenticationModeService::MODE_PASSWORD);

        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Almaz Ayana',
            'email' => 'almaz@example.com',
            'phone' => '+251911554433',
            'password' => Hash::make('SecretPass123!'),
            'status' => 'active',
        ]);
        $user->assignRoleBySlug('buyer');

        $response = $this->post('/login', [
            'email' => 'almaz@example.com',
            'password' => 'SecretPass123!',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $this->assertDatabaseHas('login_histories', [
            'user_id' => $user->id,
            'phone_or_email' => 'almaz@example.com',
            'auth_method' => 'password',
            'succeeded' => true,
        ]);
    }

    public function test_password_login_fails_with_invalid_credentials(): void
    {
        AuthenticationModeService::setActiveMode(AuthenticationModeService::MODE_PASSWORD);

        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Almaz Ayana',
            'email' => 'almaz@example.com',
            'phone' => '+251911554433',
            'password' => Hash::make('SecretPass123!'),
            'status' => 'active',
        ]);

        $response = $this->post('/login', [
            'email' => 'almaz@example.com',
            'password' => 'WrongPassword!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->assertDatabaseHas('login_histories', [
            'user_id' => $user->id,
            'phone_or_email' => 'almaz@example.com',
            'auth_method' => 'password',
            'succeeded' => false,
        ]);
    }

    public function test_password_login_rejected_when_mode_is_otp(): void
    {
        AuthenticationModeService::setActiveMode(AuthenticationModeService::MODE_OTP);

        $response = $this->post('/login', [
            'email' => 'almaz@example.com',
            'password' => 'SecretPass123!',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_otp_endpoints_rejected_when_mode_is_password(): void
    {
        AuthenticationModeService::setActiveMode(AuthenticationModeService::MODE_PASSWORD);

        $sendResponse = $this->postJson('/auth/otp/send', [
            'phone' => '0911223344',
        ]);
        $sendResponse->assertStatus(422);
        $sendResponse->assertJsonFragment([
            'success' => false,
        ]);

        $verifyResponse = $this->postJson('/auth/otp/verify', [
            'phone' => '0911223344',
            'code' => '123456',
        ]);
        $verifyResponse->assertStatus(422);
    }

    public function test_password_registration_creates_active_user(): void
    {
        AuthenticationModeService::setActiveMode(AuthenticationModeService::MODE_PASSWORD);

        $response = $this->post('/register', [
            'name' => 'Haile Gebrselassie',
            'email' => 'haile@example.com',
            'phone' => '0911887766',
            'role' => 'property_owner',
            'password' => 'Marathon2026!',
            'password_confirmation' => 'Marathon2026!',
        ]);

        $response->assertRedirect('/listings/create');
        $this->assertAuthenticated();

        $this->assertDatabaseHas('users', [
            'email' => 'haile@example.com',
            'phone' => '+251911887766',
            'name' => 'Haile Gebrselassie',
        ]);

        $user = User::query()->where('email', 'haile@example.com')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('property_owner'));
    }

    public function test_password_reset_flow(): void
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Tirunesh Dibaba',
            'email' => 'tirunesh@example.com',
            'phone' => '+251911332211',
            'password' => Hash::make('OldPassword1!'),
            'status' => 'active',
        ]);

        // Request reset link
        $reqResponse = $this->post('/forgot-password', [
            'email' => 'tirunesh@example.com',
        ]);
        $reqResponse->assertRedirect();
        $reqResponse->assertSessionHas('status');

        // Create token directly via broker for reset verification
        $token = Password::broker()->createToken($user);

        // Reset password
        $resetResponse = $this->post('/reset-password', [
            'token' => $token,
            'email' => 'tirunesh@example.com',
            'password' => 'BrandNewPassword99!',
            'password_confirmation' => 'BrandNewPassword99!',
        ]);

        $resetResponse->assertRedirect('/login');

        // Verify new password works
        $user->refresh();
        $this->assertTrue(Hash::check('BrandNewPassword99!', $user->password));
    }

    public function test_user_can_login_using_ethiopian_phone_number_instead_of_email(): void
    {
        AuthenticationModeService::setActiveMode(AuthenticationModeService::MODE_PASSWORD);

        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Kenenisa Bekele',
            'email' => 'kenenisa@example.com',
            'phone' => '+251953521099',
            'password' => Hash::make('RunningChampion1!'),
            'status' => 'active',
        ]);
        $user->assignRoleBySlug('buyer');

        // Login using local 09... format
        $response = $this->post('/login', [
            'email' => '0953521099',
            'password' => 'RunningChampion1!',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_can_login_using_username_instead_of_email(): void
    {
        AuthenticationModeService::setActiveMode(AuthenticationModeService::MODE_PASSWORD);

        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'ak47',
            'email' => 'ak47@gmail.com',
            'phone' => '+251953521032',
            'password' => Hash::make('MySecurePass1!'),
            'status' => 'active',
        ]);
        $user->assignRoleBySlug('buyer');

        // Login using username
        $response = $this->post('/login', [
            'email' => 'ak47',
            'password' => 'MySecurePass1!',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_buyer_registration_redirects_to_unified_dashboard(): void
    {
        AuthenticationModeService::setActiveMode(AuthenticationModeService::MODE_PASSWORD);

        $response = $this->post('/register', [
            'name' => 'Meseret Defar',
            'email' => 'meseret@example.com',
            'phone' => '0911559988',
            'role' => 'buyer',
            'password' => 'GoldMedal2026!',
            'password_confirmation' => 'GoldMedal2026!',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticated();
    }
}
