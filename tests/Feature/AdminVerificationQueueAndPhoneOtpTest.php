<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Administration\Services\AuthenticationModeService;
use App\Domains\Lease\Enums\LeaseStatus;
use App\Domains\Lease\Models\Lease;
use App\Domains\Property\Enums\PropertyStatus;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\User\Models\User;
use App\Domains\Verification\Models\Verification;
use Database\Seeders\PropertyTaxonomySeeder;
use Database\Seeders\RbacRolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class AdminVerificationQueueAndPhoneOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RbacRolePermissionSeeder::class);
        $this->seed(PropertyTaxonomySeeder::class);
        Storage::fake('private');
        Storage::fake('s3_private');
        Storage::fake('public');
    }

    /**
     * @return array<string, array{0: string}>
     */
    public static function unauthorizedVerificationQueueRoles(): array
    {
        return [
            'buyer' => ['buyer'],
            'tenant' => ['tenant'],
            'property_owner' => ['property_owner'],
            'host' => ['host'],
            'agent' => ['agent'],
            'finance_officer' => ['finance_officer'],
            'moderator_without_verification_perm' => ['moderator'],
            'property_admin_without_verification_perm' => ['property_admin'],
        ];
    }

    public function test_unauthenticated_users_are_redirected_from_verification_queue_and_identity_routes(): void
    {
        $this->get('/admin/verifications')->assertRedirect('/login');
        $this->get('/identity/verify')->assertRedirect('/login');
        $this->post('/identity/phone/send-otp')->assertRedirect('/login');
        $this->post('/identity/phone/verify-otp', ['code' => '123456'])->assertRedirect('/login');
    }

    #[DataProvider('unauthorizedVerificationQueueRoles')]
    public function test_non_verification_roles_receive_403_on_verification_queue_and_review(string $roleSlug): void
    {
        $actor = $this->createUserWithRole($roleSlug, '+251911220011');
        $applicant = $this->createUserWithRole('property_owner', '+251911220099');
        $verification = $this->submitSampleFaydaVerification($applicant);

        $this->actingAs($actor)
            ->get('/admin/verifications')
            ->assertForbidden();

        $this->actingAs($actor)
            ->get('/admin/verifications/'.$verification->uuid)
            ->assertForbidden();

        $this->actingAs($actor)
            ->post('/admin/verifications/'.$verification->uuid.'/review', [
                'decision' => 'approved',
                'granted_level' => 1,
            ])
            ->assertForbidden();
    }

    public function test_verification_officer_can_inspect_vault_documents_and_approve_kyc_request(): void
    {
        $officer = $this->createUserWithRole('verification_officer', '+251911000101');
        $applicant = $this->createUserWithRole('property_owner', '+251911000202');

        $verification = $this->submitSampleFaydaVerification($applicant);
        $this->assertSame('pending', $verification->status);

        // Queue page displays submission
        $indexResponse = $this->actingAs($officer)->get('/admin/verifications?status=pending&search='.urlencode($applicant->phone));
        $indexResponse->assertOk();
        $indexResponse->assertSee($applicant->name);
        $indexResponse->assertSee($applicant->phone);

        // Show page renders Fayda details & issues signed inline preview URL
        $showResponse = $this->actingAs($officer)->get('/admin/verifications/'.$verification->uuid);
        $showResponse->assertOk();
        $showResponse->assertSee('FAN-4455-6677-8899');
        $showResponse->assertSee('National ID / Fayda');

        // Verify signed preview endpoint authorizes verification_officer cleanly
        $applicant->refresh();
        $frontDoc = $applicant->idFrontDocument;
        $this->assertNotNull($frontDoc);
        $frontVersion = $frontDoc->versions()->firstOrFail();
        $signedInlineUrl = $frontVersion->generateTemporarySignedUrl(minutes: 5, inline: true);

        $previewResponse = $this->actingAs($officer)->get($signedInlineUrl);
        $previewResponse->assertOk();

        // Approve verification request via HTTP controller
        $reviewResponse = $this->actingAs($officer)->post('/admin/verifications/'.$verification->uuid.'/review', [
            'decision' => 'approved',
            'granted_level' => 2,
            'badge_code' => 'verified_seller',
            'reason' => 'Fayda card matches uploaded photo and FAN identifier.',
            'internal_officer_notes' => 'Checked both front and back barcodes.',
        ]);

        $reviewResponse->assertRedirect('/admin/verifications/'.$verification->uuid);
        $reviewResponse->assertSessionHas('status', 'Verification approved and trust level granted.');

        $verification->refresh();
        $applicant->refresh();

        $this->assertSame('approved', $verification->status);
        $this->assertSame(2, $verification->approved_level?->value);
        $this->assertSame('verified_seller', $verification->badge_code);
        $this->assertSame('Checked both front and back barcodes.', $verification->internal_officer_notes);
        $this->assertSame(2, (int) $applicant->verification_level);
        $this->assertNotNull($applicant->identity_verified_at);

        $this->assertDatabaseHas('verification_reviews', [
            'verification_id' => $verification->id,
            'officer_id' => $officer->id,
            'from_status' => 'pending',
            'to_status' => 'approved',
            'granted_level' => 2,
        ]);
    }

    public function test_rejection_and_more_info_require_reason_and_surface_notice_to_applicant(): void
    {
        $officer = $this->createUserWithRole('verification_officer', '+251911000301');
        $applicant = $this->createUserWithRole('buyer', '+251911000302');
        $verification = $this->submitSampleFaydaVerification($applicant);

        // Missing reason on rejection must fail validation cleanly
        $this->actingAs($officer)
            ->from('/admin/verifications/'.$verification->uuid)
            ->post('/admin/verifications/'.$verification->uuid.'/review', [
                'decision' => 'rejected',
                'reason' => '',
            ])
            ->assertRedirect('/admin/verifications/'.$verification->uuid)
            ->assertSessionHasErrors(['reason']);

        // Valid more_info_required surfaces feedback on /identity/verify
        $this->actingAs($officer)
            ->post('/admin/verifications/'.$verification->uuid.'/review', [
                'decision' => 'more_info_required',
                'reason' => 'Back side QR code is cropped; please re-upload.',
            ])
            ->assertRedirect('/admin/verifications/'.$verification->uuid);

        $this->actingAs($applicant)
            ->get('/identity/verify')
            ->assertOk()
            ->assertSee('Verification Officer Notice')
            ->assertSee('Back side QR code is cropped; please re-upload.');
    }

    public function test_review_only_staff_cannot_final_approve_and_officers_cannot_self_approve(): void
    {
        $reviewerOnly = $this->createUserWithRole('moderator', '+251911000401');
        $reviewPermissionId = DB::table('permissions')->where('slug', 'verification.review')->value('id');
        DB::table('user_permissions')->insert([
            'user_id' => $reviewerOnly->id,
            'permission_id' => $reviewPermissionId,
        ]);

        $applicant = $this->createUserWithRole('tenant', '+251911000402');
        $verification = $this->submitSampleFaydaVerification($applicant);

        // Can open queue & flag under_review
        $this->actingAs($reviewerOnly)
            ->post('/admin/verifications/'.$verification->uuid.'/review', [
                'decision' => 'under_review',
                'reason' => 'Initial intake checked.',
            ])
            ->assertRedirect('/admin/verifications/'.$verification->uuid);

        $this->assertSame('under_review', $verification->fresh()->status);

        // Cannot final-approve without verification.approve
        $this->actingAs($reviewerOnly)
            ->from('/admin/verifications/'.$verification->uuid)
            ->post('/admin/verifications/'.$verification->uuid.'/review', [
                'decision' => 'approved',
                'granted_level' => 1,
            ])
            ->assertRedirect('/admin/verifications/'.$verification->uuid)
            ->assertSessionHasErrors();

        $this->assertContains(
            'You do not have permission to approve verification levels.',
            session('errors')->all()
        );

        // Officer cannot self-review or self-approve their own verification request
        $officer = $this->createUserWithRole('verification_officer', '+251911000403');
        $selfVerification = $this->submitSampleFaydaVerification($officer);

        $this->actingAs($officer)
            ->from('/admin/verifications/'.$selfVerification->uuid)
            ->post('/admin/verifications/'.$selfVerification->uuid.'/review', [
                'decision' => 'approved',
                'granted_level' => 1,
            ])
            ->assertRedirect('/admin/verifications/'.$selfVerification->uuid)
            ->assertSessionHasErrors();

        $this->assertSame('pending', $selfVerification->fresh()->status);
    }

    public function test_verification_queue_escapes_script_injection_in_applicant_fields(): void
    {
        $officer = $this->createUserWithRole('platform_admin', '+251911000501');
        $applicant = $this->createUserWithRole('buyer', '+251911000502', [
            'name' => "Tesfaye <script>alert('xss')</script>",
        ]);
        $verification = $this->submitSampleFaydaVerification($applicant);

        $indexHtml = $this->actingAs($officer)->get('/admin/verifications')->getContent();
        $this->assertIsString($indexHtml);
        $this->assertStringContainsString('&lt;script&gt;alert(&#039;xss&#039;)&lt;/script&gt;', $indexHtml);
        $this->assertStringNotContainsString("<script>alert('xss')</script>", $indexHtml);

        $showHtml = $this->actingAs($officer)->get('/admin/verifications/'.$verification->uuid)->getContent();
        $this->assertIsString($showHtml);
        $this->assertStringNotContainsString("<script>alert('xss')</script>", $showHtml);
    }

    public function test_password_mode_user_verifies_phone_via_inline_otp_and_completes_lease_signature(): void
    {
        AuthenticationModeService::setActiveMode(AuthenticationModeService::MODE_PASSWORD);

        // Confirm global login OTP endpoint remains disabled in password mode
        $this->postJson('/auth/otp/send', ['phone' => '+251953521035'])
            ->assertStatus(422);

        $otherUser = $this->createUserWithRole('buyer', '+251911889900');

        $tenant = $this->createUserWithRole('tenant', '+251911112233', [
            'phone_verified_at' => now(),
            'national_id_number' => 'FAN-1111-2222-3333',
            'national_id_type' => 'fayda',
            'verification_level' => 1,
        ]);

        // Reproduces user101 scenario: uploaded Fayda docs but phone_verified_at is null
        $landlord = $this->createUserWithRole('property_owner', '+251953521035', [
            'phone_verified_at' => null,
            'identity_verified_at' => null,
        ]);
        $this->submitSampleFaydaVerification($landlord);
        $landlord->refresh();
        $this->assertNull($landlord->phone_verified_at);
        $this->assertTrue($landlord->hasIdentitySubmitted());

        $category = PropertyCategory::query()->where('code', 'RES')->firstOrFail();
        $type = PropertyType::query()->where('code', 'VILLA')->firstOrFail();
        $property = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'ETH-AA-BOLE-RES-00009911',
            'owner_id' => $landlord->id,
            'category_id' => $category->id,
            'property_type_id' => $type->id,
            'title_en' => 'Bole Lease Verification Property',
            'verification_level' => 0,
            'status' => PropertyStatus::Available,
        ]);

        $lease = Lease::query()->create([
            'uuid' => (string) Str::uuid(),
            'lease_code' => 'LSE-2026-0009999',
            'property_id' => $property->id,
            'tenant_id' => $tenant->id,
            'landlord_id' => $landlord->id,
            'start_date' => now()->addDays(2)->toDateString(),
            'end_date' => now()->addYear()->toDateString(),
            'monthly_rent_etb' => 45000.00,
            'security_deposit_etb' => 45000.00,
            'payment_frequency' => 'monthly',
            'due_day_of_month' => 1,
            'status' => LeaseStatus::PendingSignatures,
            'tenant_signed_at' => now(),
            'tenant_signature_ip' => '127.0.0.1',
        ]);

        // Blocked from signing while phone_verified_at is null
        $blockedResponse = $this->actingAs($landlord)->post('/leases/'.$lease->uuid.'/sign');
        $blockedResponse->assertRedirectContains('/identity/verify');

        // Cannot send OTP to a phone number already claimed by another account
        $this->actingAs($landlord)
            ->postJson('/identity/phone/send-otp', ['phone' => $otherUser->phone])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['phone']);

        // Send inline OTP in password mode
        $sendResponse = $this->actingAs($landlord)
            ->postJson('/identity/phone/send-otp', ['phone' => '+251953521035']);

        $sendResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('phone', '+251953521035');

        $debugCode = (string) $sendResponse->json('debug_code');
        $this->assertNotEmpty($debugCode);

        // Wrong code increments attempts and rejects verification
        $this->actingAs($landlord)
            ->postJson('/identity/phone/verify-otp', [
                'phone' => '+251953521035',
                'code' => '000000',
                'action' => 'sign_lease',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['code']);

        $this->assertDatabaseHas('otp_codes', [
            'phone' => '+251953521035',
            'purpose' => 'phone_verification',
            'attempts' => 1,
        ]);

        // Correct SMS OTP verifies phone_verified_at and passes IdentityGateService
        $verifyResponse = $this->actingAs($landlord)
            ->postJson('/identity/phone/verify-otp', [
                'phone' => '+251953521035',
                'code' => $debugCode,
                'action' => 'sign_lease',
            ]);

        $verifyResponse->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('phone', '+251953521035')
            ->assertJsonPath('gate_passed', true);

        $landlord->refresh();
        $this->assertNotNull($landlord->phone_verified_at);

        // Now landlord can sign the bilateral lease contract and activate the lease
        $signResponse = $this->actingAs($landlord)->post('/leases/'.$lease->uuid.'/sign');
        $signResponse->assertRedirect('/leases/'.$lease->uuid);

        $lease->refresh();
        $this->assertNotNull($lease->landlord_signed_at);
        $this->assertSame(LeaseStatus::Active, $lease->status);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createUserWithRole(string $roleSlug, string $phone, array $attributes = []): User
    {
        $user = User::query()->create(array_merge([
            'uuid' => (string) Str::uuid(),
            'name' => 'Test User '.Str::upper(Str::random(4)),
            'email' => Str::lower(Str::random(8)).'@ere-test.et',
            'phone' => $phone,
            'status' => 'active',
            'phone_verified_at' => now(),
            'verification_level' => 0,
        ], $attributes));

        $user->assignRoleBySlug($roleSlug);

        return $user;
    }

    private function submitSampleFaydaVerification(User $applicant): Verification
    {
        $frontFile = UploadedFile::fake()->image('fayda_front.jpg', 640, 400);
        $backFile = UploadedFile::fake()->image('fayda_back.jpg', 640, 400);

        $this->actingAs($applicant)->post('/identity/verify', [
            'national_id_number' => 'FAN-4455-6677-8899',
            'national_id_type' => 'fayda',
            'id_front_image' => $frontFile,
            'id_back_image' => $backFile,
            'redirect_url' => '/dashboard',
        ])->assertRedirect('/dashboard');

        return Verification::query()
            ->where('verifiable_type', User::class)
            ->where('verifiable_id', $applicant->id)
            ->latest('id')
            ->firstOrFail();
    }
}
