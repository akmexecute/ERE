<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Administration\Services\AuthenticationModeService;
use App\Domains\Identity\Support\EthiopianPhoneNormalizer;
use App\Domains\User\Models\User;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Tests\TestCase;

final class PhoneNormalizationAndUniquenessTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacRolePermissionSeeder::class);
        AuthenticationModeService::setActiveMode(AuthenticationModeService::MODE_PASSWORD);
    }

    public function test_local_ethiopian_format_normalizes_correctly(): void
    {
        // Ethio Telecom (09...)
        $this->assertSame('+251911223344', EthiopianPhoneNormalizer::normalize('0911223344'));
        $this->assertSame('+251953521032', EthiopianPhoneNormalizer::normalize('0953521032'));

        // Safaricom Ethiopia (07...)
        $this->assertSame('+251711223344', EthiopianPhoneNormalizer::normalize('0711223344'));
        $this->assertSame('+251799887766', EthiopianPhoneNormalizer::normalize('0799887766'));

        // With formatting characters (spaces, dashes, parentheses)
        $this->assertSame('+251911223344', EthiopianPhoneNormalizer::normalize('09 11 22 33 44'));
        $this->assertSame('+251911223344', EthiopianPhoneNormalizer::normalize('(0911) 22-33-44'));
    }

    public function test_international_format_normalizes_correctly(): void
    {
        $this->assertSame('+251911223344', EthiopianPhoneNormalizer::normalize('+251911223344'));
        $this->assertSame('+251711223344', EthiopianPhoneNormalizer::normalize('+251711223344'));
        $this->assertSame('+251911223344', EthiopianPhoneNormalizer::normalize('251911223344'));
        $this->assertSame('+251711223344', EthiopianPhoneNormalizer::normalize('251711223344'));
        $this->assertSame('+251911223344', EthiopianPhoneNormalizer::normalize('00251911223344'));
        $this->assertSame('+251711223344', EthiopianPhoneNormalizer::normalize('00251711223344'));
    }

    public function test_equivalent_phone_formats_resolve_to_same_account(): void
    {
        $user = User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Equivalent Phone User',
            'phone' => '+251953521032',
            'email' => 'phone.equiv@example.com',
            'password' => Hash::make('LoginSecret1!'),
            'status' => 'active',
        ]);
        $user->assignRoleBySlug('buyer');

        // Login using local 09... format
        $response1 = $this->post('/login', [
            'email' => '0953521032',
            'password' => 'LoginSecret1!',
        ]);
        $response1->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        auth()->logout();

        // Login using international +2519... format
        $response2 = $this->post('/login', [
            'email' => '+251953521032',
            'password' => 'LoginSecret1!',
        ]);
        $response2->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        auth()->logout();

        // Login using 2519... format without plus
        $response3 = $this->post('/login', [
            'email' => '251953521032',
            'password' => 'LoginSecret1!',
        ]);
        $response3->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);
    }

    public function test_invalid_numbers_are_rejected(): void
    {
        $this->expectException(InvalidArgumentException::class);
        EthiopianPhoneNormalizer::normalize('12345'); // too short
    }

    public function test_invalid_numbers_are_rejected_during_registration_validation(): void
    {
        // Letters in phone
        $res1 = $this->post('/register', [
            'name' => 'Invalid Phone',
            'email' => 'invalid1@example.com',
            'phone' => '0911abcde',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);
        $res1->assertSessionHasErrors('phone');

        // Foreign country code (+1 USA)
        $res2 = $this->post('/register', [
            'name' => 'Foreign Phone',
            'email' => 'invalid2@example.com',
            'phone' => '+14155552671',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);
        $res2->assertSessionHasErrors('phone');

        // Invalid Ethiopian mobile prefix (08...)
        $res3 = $this->post('/register', [
            'name' => 'Invalid Prefix',
            'email' => 'invalid3@example.com',
            'phone' => '0812345678',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);
        $res3->assertSessionHasErrors('phone');
    }

    public function test_duplicate_normalized_phone_numbers_cannot_be_registered(): void
    {
        // First user registers with international format +251911443322
        $this->post('/register', [
            'name' => 'User One',
            'email' => 'one@example.com',
            'phone' => '+251911443322',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        auth()->logout();

        // Second user attempts to register with equivalent local format 0911443322
        $response = $this->post('/register', [
            'name' => 'User Two',
            'email' => 'two@example.com',
            'phone' => '0911443322',
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertSessionHasErrors('phone');
        $this->assertSame(1, User::query()->where('phone', '+251911443322')->count());
    }

    public function test_database_level_unique_constraint_on_phone_enforces_integrity(): void
    {
        User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Unique User 1',
            'phone' => '+251999112233',
            'email' => 'user1@example.com',
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        // Attempting direct raw DB insert with duplicate phone must be blocked by DB unique index
        User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'Unique User 2',
            'phone' => '+251999112233', // Duplicate
            'email' => 'user2@example.com',
        ]);
    }
}
