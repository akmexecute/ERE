<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Administration\Services\AuthenticationModeService;
use App\Domains\User\Models\User;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Tests\TestCase;

final class PasswordHashingSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacRolePermissionSeeder::class);
        AuthenticationModeService::setActiveMode(AuthenticationModeService::MODE_PASSWORD);
    }

    public function test_newly_registered_passwords_are_stored_hashed(): void
    {
        $this->post('/register', [
            'name' => 'Abebe Test',
            'email' => 'abebe.test@example.com',
            'phone' => '0911002233',
            'password' => 'PlaintextPass2026!',
            'password_confirmation' => 'PlaintextPass2026!',
        ]);

        $user = User::query()->where('email', 'abebe.test@example.com')->first();
        $this->assertNotNull($user);

        // Assert not stored plaintext
        $this->assertNotSame('PlaintextPass2026!', $user->password);
        $this->assertStringStartsWith('$2y$', $user->password);
        $this->assertTrue(Hash::check('PlaintextPass2026!', $user->password));
    }

    public function test_otp_users_establishing_passwords_receive_hashed_passwords(): void
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'OTP Member',
            'phone' => '+251911448822',
            'password' => null,
            'status' => 'active',
        ]);

        $this->actingAs($user)->post('/dashboard/profile/credentials', [
            'email' => 'otp.member@example.com',
            'password' => 'MyNewSecretPassword99!',
            'password_confirmation' => 'MyNewSecretPassword99!',
        ]);

        $user->refresh();
        $this->assertNotNull($user->password);
        $this->assertNotSame('MyNewSecretPassword99!', $user->password);
        $this->assertTrue(Hash::check('MyNewSecretPassword99!', $user->password));
    }

    public function test_password_authentication_succeeds_with_correct_and_fails_with_incorrect(): void
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Auth User',
            'email' => 'auth.user@example.com',
            'phone' => '+251911335577',
            'password' => Hash::make('CorrectPassword1!'),
            'status' => 'active',
        ]);
        $user->assignRoleBySlug('buyer');

        // Incorrect password fails
        $badResponse = $this->post('/login', [
            'email' => 'auth.user@example.com',
            'password' => 'WrongPassword1!',
        ]);
        $badResponse->assertSessionHasErrors('email');
        $this->assertGuest();

        // Correct password succeeds
        $goodResponse = $this->post('/login', [
            'email' => 'auth.user@example.com',
            'password' => 'CorrectPassword1!',
        ]);
        $goodResponse->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_passwords_are_not_double_hashed(): void
    {
        $plain = 'SingleHashPass123!';
        $user = new User;
        $user->uuid = (string) Str::uuid();
        $user->name = 'Double Hash Test';
        $user->phone = '+251911999888';

        // When assigning plaintext to Eloquent attribute with 'hashed' cast
        $user->password = $plain;
        $hash1 = $user->password;

        // Verify valid bcrypt hash format
        $this->assertStringStartsWith('$2y$', $hash1);
        $this->assertTrue(Hash::check($plain, $hash1));

        // When re-assigning the same hash to Eloquent attribute, it should NOT re-hash
        $user->password = $hash1;
        $hash2 = $user->password;

        $this->assertSame($hash1, $hash2, 'Password was double-hashed on attribute reassignment!');
        $this->assertTrue(Hash::check($plain, $hash2));
    }

    public function test_password_hashes_are_never_exposed_in_user_facing_responses(): void
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Exposed Hash Test',
            'email' => 'hidden.hash@example.com',
            'phone' => '+251911884400',
            'password' => Hash::make('TopSecretPass999!'),
            'status' => 'active',
        ]);

        // Model toArray and toJson must not include password
        $array = $user->toArray();
        $this->assertArrayNotHasKey('password', $array);

        $json = $user->toJson();
        $this->assertStringNotContainsString('TopSecretPass999!', $json);
        $this->assertStringNotContainsString('$2y$', $json);

        // API login response must not include password
        $response = $this->postJson('/login', [
            'email' => 'hidden.hash@example.com',
            'password' => 'TopSecretPass999!',
        ]);

        $response->assertOk();
        $response->assertJsonMissing(['password' => $user->password]);
    }
}
