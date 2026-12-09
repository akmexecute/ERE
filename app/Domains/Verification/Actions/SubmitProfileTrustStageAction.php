<?php

declare(strict_types=1);

namespace App\Domains\Verification\Actions;

use App\Domains\Document\Actions\UploadDocumentVersionAction;
use App\Domains\Document\Enums\DocumentAccessLevel;
use App\Domains\Portfolio\Services\MultiTenantOrganizationGuard;
use App\Domains\Property\Models\Property;
use App\Domains\User\Models\User;
use App\Domains\Verification\Models\Verification;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SubmitProfileTrustStageAction
{
    public function __construct(
        private readonly UploadDocumentVersionAction $uploadDocumentAction,
        private readonly RequestVerificationAction $requestVerificationAction,
    ) {}

    /**
     * Submit an individual Trust & Verification level (1..5) into the staff review queue.
     * Enforces strict sequential prerequisite approval before advancing to subsequent levels.
     *
     * @param  array<string, mixed>  $validated
     * @param  array<string, UploadedFile|null>  $files
     *
     * @throws ValidationException
     */
    public function execute(User $user, int $level, array $validated, array $files = []): Verification
    {
        if ($level < 1 || $level > 5) {
            throw ValidationException::withMessages([
                'level' => ['Verification level must be between 1 and 5.'],
            ]);
        }

        return DB::transaction(function () use ($user, $level, $validated, $files): Verification {
            $lockedUser = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $currentLevel = (int) $lockedUser->verification_level;

            if ($currentLevel >= $level) {
                throw ValidationException::withMessages([
                    'level' => ["Level {$level} is already verified on your account."],
                ]);
            }

            if ($level > 1 && $currentLevel < ($level - 1)) {
                throw ValidationException::withMessages([
                    'level' => ['Level '.$level.' is locked until verification staff approve Level '.($level - 1).'.'],
                ]);
            }

            $activeSubmissionExists = Verification::query()
                ->whereIn('verifiable_type', [User::class, 'user'])
                ->where('verifiable_id', $lockedUser->id)
                ->where('requested_level', $level)
                ->whereIn('status', ['pending', 'under_review'])
                ->lockForUpdate()
                ->exists();

            if ($activeSubmissionExists) {
                throw ValidationException::withMessages([
                    'level' => ["Level {$level} is already awaiting staff verification."],
                ]);
            }

            return match ($level) {
                1 => $this->submitLevel1Otp($lockedUser),
                2 => $this->submitLevel2PassportOrFayda($lockedUser, $validated, $files),
                3 => $this->submitLevel3TitleDeed($lockedUser, $validated, $files),
                4 => $this->submitLevel4PhysicalInspection($lockedUser, $validated, $files),
                5 => $this->submitLevel5TradeLicenseTin($lockedUser, $validated, $files),
            };
        });
    }

    private function submitLevel1Otp(User $user): Verification
    {
        if ($user->phone_verified_at === null || empty($user->phone)) {
            throw ValidationException::withMessages([
                'phone_otp' => ['Verify your Ethiopian mobile number with the 6-digit SMS code before submitting Level 1 for staff review.'],
            ]);
        }

        $verification = $this->requestVerificationAction->execute(
            requester: $user,
            target: $user,
            verifiableId: $user->id,
            requestedLevel: 1,
            documentVersionIds: []
        );

        return $this->finalizeSubmissionMetadata(
            verification: $verification,
            evidenceType: 'phone_otp',
            verificationMethod: 'sms_otp_review',
            payload: [
                'stage' => 1,
                'stage_label' => 'OTP Mobile Verified',
                'phone' => $user->phone,
                'phone_verified_at' => $user->phone_verified_at->toIso8601String(),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, UploadedFile|null>  $files
     */
    private function submitLevel2PassportOrFayda(User $user, array $validated, array $files): Verification
    {
        $idType = strtolower(trim((string) ($validated['id_type'] ?? 'fayda')));
        if (! in_array($idType, ['fayda', 'passport'], true)) {
            throw ValidationException::withMessages([
                'id_type' => ['Select either Fayda ID or Passport for Level 2 verification.'],
            ]);
        }

        $frontFile = $files['front_image'] ?? null;
        if (! $frontFile instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'front_image' => ['A front document image is required for Level 2 verification.'],
            ]);
        }

        $backFile = $files['back_image'] ?? null;
        if ($idType === 'fayda' && ! $backFile instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'back_image' => ['Fayda ID verification requires both Front and Back document images.'],
            ]);
        }

        $idNumber = trim((string) ($idType === 'passport'
            ? ($validated['passport_number'] ?? '')
            : ($validated['fan_number'] ?? '')));

        if (mb_strlen($idNumber) < 4 || mb_strlen($idNumber) > 64) {
            $field = $idType === 'passport' ? 'passport_number' : 'fan_number';
            throw ValidationException::withMessages([
                $field => ['Provide a valid identification number (4 to 64 characters).'],
            ]);
        }

        $frontTitle = $idType === 'passport' ? 'Passport Bio Page (Front)' : 'Fayda ID Card (Front)';
        $frontDoc = $this->uploadDocumentAction->execute(
            uploader: $user,
            documentableType: 'user',
            documentableId: $user->id,
            documentTypeCode: 'national_id_front',
            title: $frontTitle,
            file: $frontFile,
            accessLevel: DocumentAccessLevel::VerificationOnly,
            changeNotes: 'Submitted for Level 2 '.$frontTitle.' verification'
        );

        $backDoc = null;
        if ($idType === 'fayda' && $backFile instanceof UploadedFile) {
            $backDoc = $this->uploadDocumentAction->execute(
                uploader: $user,
                documentableType: 'user',
                documentableId: $user->id,
                documentTypeCode: 'national_id_back',
                title: 'Fayda ID Card (Back)',
                file: $backFile,
                accessLevel: DocumentAccessLevel::VerificationOnly,
                changeNotes: 'Submitted for Level 2 Fayda ID Card (Back) verification'
            );
        }

        $user->update([
            'national_id_number' => $idNumber,
            'national_id_type' => $idType,
            'id_front_document_id' => $frontDoc->id,
            'id_back_document_id' => $backDoc?->id,
        ]);

        $versionIds = array_values(array_filter([
            $frontDoc->versions()->first()?->id,
            $backDoc?->versions()->first()?->id,
        ]));

        $verification = $this->requestVerificationAction->execute(
            requester: $user,
            target: $user,
            verifiableId: $user->id,
            requestedLevel: 2,
            documentVersionIds: $versionIds
        );

        return $this->finalizeSubmissionMetadata(
            verification: $verification,
            evidenceType: 'passport_or_fayda',
            verificationMethod: $idType === 'passport' ? 'passport_front_review' : 'fayda_card_review',
            payload: [
                'stage' => 2,
                'stage_label' => 'Passport / Fayda ID',
                'id_type' => $idType,
                'credential_label' => $idType === 'passport' ? 'Passport ID' : 'FAN Number',
                'id_number' => $idNumber,
                'front_uploaded' => true,
                'back_uploaded' => $backDoc !== null,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, UploadedFile|null>  $files
     */
    private function submitLevel3TitleDeed(User $user, array $validated, array $files): Verification
    {
        $deedFile = $files['title_deed_file'] ?? null;
        if (! $deedFile instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'title_deed_file' => ['Please upload your Title Deed document file.'],
            ]);
        }

        $property = $this->resolveOwnedProperty($user, $validated['property_id'] ?? null);
        $deedNumber = trim((string) ($validated['title_deed_number'] ?? ''));

        $doc = $this->uploadDocumentAction->execute(
            uploader: $user,
            documentableType: $property ? 'property' : 'user',
            documentableId: $property ? $property->id : $user->id,
            documentTypeCode: 'title_deed',
            title: 'Title Deed ('.$deedNumber.')',
            file: $deedFile,
            accessLevel: DocumentAccessLevel::VerificationOnly,
            changeNotes: 'Level 3 Title Deed Vault submission'
        );

        $versionIds = array_values(array_filter([$doc->versions()->first()?->id]));

        $verification = $this->requestVerificationAction->execute(
            requester: $user,
            target: $user,
            verifiableId: $user->id,
            requestedLevel: 3,
            documentVersionIds: $versionIds
        );

        return $this->finalizeSubmissionMetadata(
            verification: $verification,
            evidenceType: 'title_deed_vault',
            verificationMethod: 'title_deed_audit',
            payload: [
                'stage' => 3,
                'stage_label' => 'Title Deed Vault',
                'title_deed_number' => $deedNumber,
                'issuing_authority' => trim((string) ($validated['issuing_authority'] ?? '')),
                'parcel_reference' => trim((string) ($validated['parcel_reference'] ?? '')),
                'property_id' => $property?->id,
                'property_label' => $property ? ($property->title_en.' ('.$property->property_code.')') : null,
                'vault_notes' => trim((string) ($validated['vault_notes'] ?? '')),
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, UploadedFile|null>  $files
     */
    private function submitLevel4PhysicalInspection(User $user, array $validated, array $files): Verification
    {
        $property = $this->resolveOwnedProperty($user, $validated['property_id'] ?? null);
        $photoFile = $files['inspection_photo'] ?? null;
        $versionIds = [];

        if ($photoFile instanceof UploadedFile) {
            $doc = $this->uploadDocumentAction->execute(
                uploader: $user,
                documentableType: $property ? 'property' : 'user',
                documentableId: $property ? $property->id : $user->id,
                documentTypeCode: 'physical_inspection_photo',
                title: 'Physical Inspection Property Photo',
                file: $photoFile,
                accessLevel: DocumentAccessLevel::VerificationOnly,
                changeNotes: 'Level 4 Physical Inspection supporting photo'
            );

            $versionId = $doc->versions()->first()?->id;
            if ($versionId) {
                $versionIds[] = $versionId;
            }
        }

        $verification = $this->requestVerificationAction->execute(
            requester: $user,
            target: $user,
            verifiableId: $user->id,
            requestedLevel: 4,
            documentVersionIds: $versionIds
        );

        return $this->finalizeSubmissionMetadata(
            verification: $verification,
            evidenceType: 'physical_inspection',
            verificationMethod: 'field_inspection',
            payload: [
                'stage' => 4,
                'stage_label' => 'Physical Inspection',
                'property_id' => $property?->id,
                'property_label' => $property ? ($property->title_en.' ('.$property->property_code.')') : null,
                'property_address' => trim((string) ($validated['property_address'] ?? '')),
                'city_subcity' => trim((string) ($validated['city_subcity'] ?? '')),
                'preferred_inspection_date' => trim((string) ($validated['preferred_inspection_date'] ?? '')),
                'contact_phone' => trim((string) ($validated['contact_phone'] ?? '')),
                'inspection_notes' => trim((string) ($validated['inspection_notes'] ?? '')),
                'photo_attached' => $photoFile instanceof UploadedFile,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $validated
     * @param  array<string, UploadedFile|null>  $files
     */
    private function submitLevel5TradeLicenseTin(User $user, array $validated, array $files): Verification
    {
        $licenseFile = $files['trade_license_file'] ?? null;
        if (! $licenseFile instanceof UploadedFile) {
            throw ValidationException::withMessages([
                'trade_license_file' => ['Please upload your Trade License document.'],
            ]);
        }

        $licenseNumber = trim((string) ($validated['trade_license_number'] ?? ''));
        $tinNumber = trim((string) ($validated['tin_number'] ?? ''));

        $licenseDoc = $this->uploadDocumentAction->execute(
            uploader: $user,
            documentableType: 'user',
            documentableId: $user->id,
            documentTypeCode: 'trade_license',
            title: 'Trade License ('.$licenseNumber.')',
            file: $licenseFile,
            accessLevel: DocumentAccessLevel::VerificationOnly,
            changeNotes: 'Level 5 Trade License verification submission'
        );

        $tinDoc = null;
        $tinFile = $files['tin_certificate_file'] ?? null;
        if ($tinFile instanceof UploadedFile) {
            $tinDoc = $this->uploadDocumentAction->execute(
                uploader: $user,
                documentableType: 'user',
                documentableId: $user->id,
                documentTypeCode: 'tin_certificate',
                title: 'TIN Certificate ('.$tinNumber.')',
                file: $tinFile,
                accessLevel: DocumentAccessLevel::VerificationOnly,
                changeNotes: 'Level 5 TIN Certificate verification submission'
            );
        }

        $versionIds = array_values(array_filter([
            $licenseDoc->versions()->first()?->id,
            $tinDoc?->versions()->first()?->id,
        ]));

        $verification = $this->requestVerificationAction->execute(
            requester: $user,
            target: $user,
            verifiableId: $user->id,
            requestedLevel: 5,
            documentVersionIds: $versionIds
        );

        return $this->finalizeSubmissionMetadata(
            verification: $verification,
            evidenceType: 'trade_license_tin',
            verificationMethod: 'commercial_registry_audit',
            payload: [
                'stage' => 5,
                'stage_label' => 'Trade License / TIN',
                'business_legal_name' => trim((string) ($validated['business_legal_name'] ?? '')),
                'trade_license_number' => $licenseNumber,
                'tin_number' => $tinNumber,
                'tin_certificate_uploaded' => $tinDoc !== null,
            ],
        );
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function finalizeSubmissionMetadata(
        Verification $verification,
        string $evidenceType,
        string $verificationMethod,
        array $payload,
    ): Verification {
        $reference = $verification->verification_reference
            ?? ('VER-ERE-'.date('Y').'-'.str_pad((string) $verification->id, 6, '0', STR_PAD_LEFT));

        $verification->update([
            'evidence_type' => $evidenceType,
            'verification_method' => $verificationMethod,
            'verification_reference' => $reference,
            'submitted_payload_json' => $payload,
        ]);

        return $verification->fresh(['documents']);
    }

    private function resolveOwnedProperty(User $user, mixed $rawPropertyId): ?Property
    {
        if ($rawPropertyId === null || $rawPropertyId === '') {
            return null;
        }

        $propertyId = (int) $rawPropertyId;
        if ($propertyId <= 0) {
            return null;
        }

        $property = Property::query()->find($propertyId);
        if (! $property) {
            throw ValidationException::withMessages([
                'property_id' => ['The selected property could not be found.'],
            ]);
        }

        $userCompanyIds = MultiTenantOrganizationGuard::resolveActorCompanyIds($user);
        $isOwner = (int) $property->owner_id === (int) $user->id;
        $isCompanyMember = $property->company_id && in_array((int) $property->company_id, $userCompanyIds, true);

        if (! $isOwner && ! $isCompanyMember) {
            throw ValidationException::withMessages([
                'property_id' => ['You can only select a property owned or managed by your account.'],
            ]);
        }

        return $property;
    }
}
