<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Identity\Services\IdentityGateService;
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
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

final class ProfileTrustLadderWorkflowTest extends TestCase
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

    public function test_profile_tab_displays_passport_or_fayda_id_and_five_sequential_stages(): void
    {
        $user = $this->createTestUser('buyer', '+251911223344', [
            'verification_level' => 0,
        ]);

        $response = $this->actingAs($user)->get(route('dashboard', ['tab' => 'profile']));

        $response->assertOk()
            ->assertSee('Platform Trust &amp; Verification Level', false)
            ->assertSee('OTP Mobile Verified')
            ->assertSee('Passport / Fayda ID')
            ->assertSee('Title Deed Vault')
            ->assertSee('Physical Inspection')
            ->assertSee('Trade License / TIN')
            ->assertDontSee('Kebele / Fayda ID');
    }

    public function test_sequential_gating_blocks_level_submission_until_prior_level_verified_by_staff(): void
    {
        $user = $this->createTestUser('buyer', '+251911220001', [
            'phone_verified_at' => null,
            'verification_level' => 0,
        ]);

        // Unverified OTP cannot submit Level 1
        $noOtpResponse = $this->actingAs($user)
            ->from(route('dashboard', ['tab' => 'profile']))
            ->post(route('profile.verification.submit', ['level' => 1]));

        $noOtpResponse->assertSessionHasErrors('phone_otp');

        // Cannot jump straight to Level 2 while Level 1 is unapproved
        $skipResponse = $this->actingAs($user)
            ->from(route('dashboard', ['tab' => 'profile']))
            ->post(route('profile.verification.submit', ['level' => 2]), [
                'id_type' => 'fayda',
                'fan_number' => 'FAN-1122-3344-5566',
                'front_image' => UploadedFile::fake()->image('front.jpg', 600, 400),
                'back_image' => UploadedFile::fake()->image('back.jpg', 600, 400),
            ]);

        $skipResponse->assertSessionHasErrors('level');
        $this->assertDatabaseCount('verifications', 0);

        // Verify phone OTP via endpoint, then submit Level 1 -> enters queue
        $otpRes = $this->actingAs($user)
            ->postJson(route('identity.phone.send'), ['phone' => '+251911220001'])
            ->assertOk();

        $debugCode = (string) $otpRes->json('debug_code');
        $this->assertNotEmpty($debugCode);

        $this->actingAs($user)
            ->postJson(route('identity.phone.verify'), [
                'phone' => '+251911220001',
                'code' => $debugCode,
            ])
            ->assertOk()
            ->assertJsonPath('success', true);

        $level1Response = $this->actingAs($user)
            ->post(route('profile.verification.submit', ['level' => 1]));

        $level1Response->assertRedirect(route('dashboard', ['tab' => 'profile']));
        $this->assertDatabaseHas('verifications', [
            'verifiable_id' => $user->id,
            'requested_level' => 1,
            'evidence_type' => 'phone_otp',
            'status' => 'pending',
        ]);

        // Cannot submit duplicate pending Level 1
        $dupResponse = $this->actingAs($user)
            ->from(route('dashboard', ['tab' => 'profile']))
            ->post(route('profile.verification.submit', ['level' => 1]));

        $dupResponse->assertSessionHasErrors('level');

        // Still cannot submit Level 2 before staff approves Level 1
        $beforeApprovalResponse = $this->actingAs($user)
            ->from(route('dashboard', ['tab' => 'profile']))
            ->post(route('profile.verification.submit', ['level' => 2]), [
                'id_type' => 'passport',
                'passport_number' => 'EP4455667',
                'front_image' => UploadedFile::fake()->image('passport.jpg', 600, 400),
            ]);

        $beforeApprovalResponse->assertSessionHasErrors('level');
    }

    public function test_full_five_stage_sequential_verification_with_staff_reviews(): void
    {
        $officer = $this->createTestUser('verification_officer', '+251911000099');
        $applicant = $this->createTestUser('property_owner', '+251911220002', [
            'phone_verified_at' => now(),
            'verification_level' => 0,
        ]);

        // Level 1: Submit OTP verification
        $this->actingAs($applicant)
            ->post(route('profile.verification.submit', ['level' => 1]))
            ->assertRedirect(route('dashboard', ['tab' => 'profile']));

        $ver1 = Verification::query()->where('verifiable_id', $applicant->id)->where('requested_level', 1)->firstOrFail();

        // Staff views & approves Level 1
        $this->actingAs($officer)
            ->get(route('admin.verifications.show', $ver1->uuid))
            ->assertOk()
            ->assertSee('OTP Mobile Verified')
            ->assertSee($applicant->phone);

        $this->actingAs($officer)
            ->post(route('admin.verifications.review', $ver1->uuid), [
                'decision' => 'approved',
                'granted_level' => 1,
                'reason' => 'OTP mobile ownership confirmed.',
            ])
            ->assertRedirect(route('admin.verifications.show', $ver1->uuid));

        $this->assertSame(1, (int) $applicant->fresh()->verification_level);

        // Level 2: Fayda without back image fails validation
        $this->actingAs($applicant)
            ->from(route('dashboard', ['tab' => 'profile']))
            ->post(route('profile.verification.submit', ['level' => 2]), [
                'id_type' => 'fayda',
                'fan_number' => 'FAN-9988-7766-5544',
                'front_image' => UploadedFile::fake()->image('fayda_front.jpg', 640, 400),
            ])
            ->assertSessionHasErrors('back_image');

        // Level 2: Fayda with front + back + FAN succeeds
        $this->actingAs($applicant)
            ->post(route('profile.verification.submit', ['level' => 2]), [
                'id_type' => 'fayda',
                'fan_number' => 'FAN-9988-7766-5544',
                'front_image' => UploadedFile::fake()->image('fayda_front.jpg', 640, 400),
                'back_image' => UploadedFile::fake()->image('fayda_back.jpg', 640, 400),
            ])
            ->assertRedirect(route('dashboard', ['tab' => 'profile']));

        $ver2 = Verification::query()->where('verifiable_id', $applicant->id)->where('requested_level', 2)->firstOrFail();
        $this->assertSame('fayda', $ver2->submitted_payload_json['id_type'] ?? null);
        $this->assertSame('FAN-9988-7766-5544', $applicant->fresh()->national_id_number);

        $this->actingAs($officer)
            ->get(route('admin.verifications.show', $ver2->uuid))
            ->assertOk()
            ->assertSee('FAN-9988-7766-5544')
            ->assertSee('Fayda ID Card (Front)')
            ->assertSee('Fayda ID Card (Back)');

        $this->actingAs($officer)
            ->post(route('admin.verifications.review', $ver2->uuid), [
                'decision' => 'approved',
                'granted_level' => 2,
                'reason' => 'Fayda front and back images match FAN.',
            ])
            ->assertRedirect();

        $this->assertSame(2, (int) $applicant->fresh()->verification_level);

        // Level 3: Title Deed Vault
        $this->actingAs($applicant)
            ->post(route('profile.verification.submit', ['level' => 3]), [
                'title_deed_number' => 'AA-BOLE-03-8821',
                'issuing_authority' => 'Addis Ababa Land Administration Bureau',
                'parcel_reference' => 'Bole Woreda 03 Block 09',
                'title_deed_file' => UploadedFile::fake()->create('title_deed.pdf', 120, 'application/pdf'),
                'vault_notes' => 'Original lease holding deed scan.',
            ])
            ->assertRedirect(route('dashboard', ['tab' => 'profile']));

        $ver3 = Verification::query()->where('verifiable_id', $applicant->id)->where('requested_level', 3)->firstOrFail();

        $this->actingAs($officer)
            ->get(route('admin.verifications.show', $ver3->uuid))
            ->assertOk()
            ->assertSee('AA-BOLE-03-8821')
            ->assertSee('Title Deed Vault');

        $this->actingAs($officer)
            ->post(route('admin.verifications.review', $ver3->uuid), [
                'decision' => 'approved',
                'granted_level' => 3,
                'reason' => 'Title deed verified in vault.',
            ])
            ->assertRedirect();

        $this->assertSame(3, (int) $applicant->fresh()->verification_level);

        // Level 4: Physical Inspection
        $inspectionDate = now()->addDays(3)->format('Y-m-d');
        $this->actingAs($applicant)
            ->post(route('profile.verification.submit', ['level' => 4]), [
                'property_address' => 'Cameroon St, Atlas Area Villa #14',
                'city_subcity' => 'Bole, Addis Ababa',
                'preferred_inspection_date' => $inspectionDate,
                'contact_phone' => '+251911220002',
                'inspection_notes' => 'Available 09:00-14:00 EAT.',
                'inspection_photo' => UploadedFile::fake()->image('exterior.jpg', 800, 600),
            ])
            ->assertRedirect(route('dashboard', ['tab' => 'profile']));

        $ver4 = Verification::query()->where('verifiable_id', $applicant->id)->where('requested_level', 4)->firstOrFail();

        $this->actingAs($officer)
            ->get(route('admin.verifications.show', $ver4->uuid))
            ->assertOk()
            ->assertSee('Cameroon St, Atlas Area Villa #14')
            ->assertSee('Physical Inspection');

        $this->actingAs($officer)
            ->post(route('admin.verifications.review', $ver4->uuid), [
                'decision' => 'approved',
                'granted_level' => 4,
                'reason' => 'Physical site inspection completed cleanly.',
            ])
            ->assertRedirect();

        $this->assertSame(4, (int) $applicant->fresh()->verification_level);

        // Level 5: Trade License / TIN
        $this->actingAs($applicant)
            ->post(route('profile.verification.submit', ['level' => 5]), [
                'business_legal_name' => 'Abyssinia Horizon Properties PLC',
                'trade_license_number' => 'MT/AA/2026/001290',
                'tin_number' => '0044991122',
                'trade_license_file' => UploadedFile::fake()->create('trade_license.pdf', 150, 'application/pdf'),
                'tin_certificate_file' => UploadedFile::fake()->image('tin_cert.png', 640, 480),
            ])
            ->assertRedirect(route('dashboard', ['tab' => 'profile']));

        $ver5 = Verification::query()->where('verifiable_id', $applicant->id)->where('requested_level', 5)->firstOrFail();

        $this->actingAs($officer)
            ->get(route('admin.verifications.show', $ver5->uuid))
            ->assertOk()
            ->assertSee('Abyssinia Horizon Properties PLC')
            ->assertSee('0044991122')
            ->assertSee('Trade License / TIN');

        $this->actingAs($officer)
            ->post(route('admin.verifications.review', $ver5->uuid), [
                'decision' => 'approved',
                'granted_level' => 5,
                'reason' => 'Trade license and TIN verified.',
            ])
            ->assertRedirect();

        $applicant->refresh();
        $this->assertSame(5, (int) $applicant->verification_level);

        $this->actingAs($applicant)
            ->get(route('dashboard', ['tab' => 'profile']))
            ->assertOk()
            ->assertSee('Level 5 / 5');
    }

    public function test_level_2_passport_option_requires_only_front_image_and_passes_identity_gate(): void
    {
        $officer = $this->createTestUser('verification_officer', '+251911000088');
        $applicant = $this->createTestUser('buyer', '+251911220003', [
            'phone_verified_at' => now(),
            'verification_level' => 1,
        ]);

        $response = $this->actingAs($applicant)
            ->post(route('profile.verification.submit', ['level' => 2]), [
                'id_type' => 'passport',
                'passport_number' => 'EP8877665',
                'front_image' => UploadedFile::fake()->image('passport_bio.jpg', 800, 500),
            ]);

        $response->assertRedirect(route('dashboard', ['tab' => 'profile']));

        $applicant->refresh();
        $this->assertSame('passport', $applicant->national_id_type);
        $this->assertSame('EP8877665', $applicant->national_id_number);
        $this->assertNotNull($applicant->id_front_document_id);
        $this->assertNull($applicant->id_back_document_id);

        $ver2 = Verification::query()->where('verifiable_id', $applicant->id)->where('requested_level', 2)->firstOrFail();
        $this->assertSame('passport', $ver2->submitted_payload_json['id_type'] ?? null);
        $this->assertFalse((bool) ($ver2->submitted_payload_json['back_uploaded'] ?? true));

        // Approve Level 2 & confirm IdentityGateService allows transaction without back image
        $this->actingAs($officer)
            ->post(route('admin.verifications.review', $ver2->uuid), [
                'decision' => 'approved',
                'granted_level' => 2,
                'reason' => 'Passport bio page verified.',
            ]);

        $gateCheck = app(IdentityGateService::class)->check($applicant->fresh(), 'make_offer');
        $this->assertTrue($gateCheck['allowed']);

        // Direct /identity/verify passport upload without back_image is also permitted
        $directUser = $this->createTestUser('buyer', '+251911220004', [
            'phone_verified_at' => now(),
            'verification_level' => 0,
        ]);

        $this->actingAs($directUser)
            ->post(route('identity.verify.store'), [
                'national_id_type' => 'passport',
                'national_id_number' => 'EP1122334',
                'id_front_image' => UploadedFile::fake()->image('passport_direct.jpg', 700, 480),
            ])
            ->assertRedirect(route('dashboard'));

        $this->assertSame('passport', $directUser->fresh()->national_id_type);
        $this->assertNull($directUser->fresh()->id_back_document_id);
    }

    public function test_rejected_stage_blocks_next_stage_and_allows_user_resubmission(): void
    {
        $officer = $this->createTestUser('verification_officer', '+251911000077');
        $applicant = $this->createTestUser('buyer', '+251911220005', [
            'phone_verified_at' => now(),
            'verification_level' => 1,
        ]);

        $this->actingAs($applicant)
            ->post(route('profile.verification.submit', ['level' => 2]), [
                'id_type' => 'passport',
                'passport_number' => 'EP1010101',
                'front_image' => UploadedFile::fake()->image('blurry.jpg', 600, 400),
            ]);

        $ver2 = Verification::query()->where('verifiable_id', $applicant->id)->where('requested_level', 2)->firstOrFail();

        $this->actingAs($officer)
            ->post(route('admin.verifications.review', $ver2->uuid), [
                'decision' => 'rejected',
                'reason' => 'Passport MRZ line is cut off; please upload full bio page.',
            ])
            ->assertRedirect();

        $this->assertSame(1, (int) $applicant->fresh()->verification_level);

        $this->actingAs($applicant)
            ->get(route('dashboard', ['tab' => 'profile']))
            ->assertOk()
            ->assertSee('Passport MRZ line is cut off; please upload full bio page.');

        // Level 3 must remain locked
        $this->actingAs($applicant)
            ->from(route('dashboard', ['tab' => 'profile']))
            ->post(route('profile.verification.submit', ['level' => 3]), [
                'title_deed_number' => 'AA-TEST-99',
                'issuing_authority' => 'Land Bureau',
                'title_deed_file' => UploadedFile::fake()->create('deed.pdf', 80, 'application/pdf'),
            ])
            ->assertSessionHasErrors('level');

        // User can cleanly resubmit Level 2
        $this->actingAs($applicant)
            ->post(route('profile.verification.submit', ['level' => 2]), [
                'id_type' => 'passport',
                'passport_number' => 'EP1010101',
                'front_image' => UploadedFile::fake()->image('clear_passport.jpg', 900, 600),
            ])
            ->assertRedirect(route('dashboard', ['tab' => 'profile']));

        $this->assertSame(2, Verification::query()->where('verifiable_id', $applicant->id)->where('requested_level', 2)->count());
    }

    public function test_user_cannot_link_another_owners_property_on_title_deed_or_inspection(): void
    {
        $owner = $this->createTestUser('property_owner', '+251911220006');
        $applicant = $this->createTestUser('buyer', '+251911220007', [
            'phone_verified_at' => now(),
            'verification_level' => 2,
        ]);

        $category = PropertyCategory::query()->firstOrFail();
        $type = PropertyType::query()->firstOrFail();

        $otherProperty = Property::query()->create([
            'uuid' => (string) Str::uuid(),
            'property_code' => 'PROP-OTHER-001',
            'owner_id' => $owner->id,
            'category_id' => $category->id,
            'property_type_id' => $type->id,
            'title_en' => 'Foreign Property',
            'status' => PropertyStatus::Draft,
        ]);

        $response = $this->actingAs($applicant)
            ->from(route('dashboard', ['tab' => 'profile']))
            ->post(route('profile.verification.submit', ['level' => 3]), [
                'property_id' => $otherProperty->id,
                'title_deed_number' => 'AA-FAKE-999',
                'issuing_authority' => 'Land Bureau',
                'title_deed_file' => UploadedFile::fake()->create('deed.pdf', 80, 'application/pdf'),
            ]);

        $response->assertSessionHasErrors('property_id');
        $this->assertDatabaseCount('verifications', 0);
    }

    /**
     * @param  array<string, mixed>  $attributes
     */
    private function createTestUser(string $roleSlug, string $phone, array $attributes = []): User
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
}
