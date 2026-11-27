<?php

declare(strict_types=1);

namespace App\Domains\ProfessionalServices\Actions;

use App\Domains\Document\Enums\DocumentAccessLevel;
use App\Domains\Document\Models\Document;
use App\Domains\Document\Models\DocumentVersion;
use App\Domains\ProfessionalServices\Models\ProfessionalProfile;
use App\Domains\ProfessionalServices\Models\ProfessionalServiceBooking;
use App\Domains\ProfessionalServices\Models\PropertyInspectionReport;
use App\Domains\Property\Models\Property;
use App\Domains\User\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class SignAndStoreInspectionReportAction
{
    public function __construct(
        private EvaluatePropertyInspectionReportAction $evaluator = new EvaluatePropertyInspectionReportAction
    ) {}

    /**
     * @param array{
     *   property_id: int,
     *   professional_service_booking_id?: int|null,
     *   structural_score: float|int,
     *   electrical_score: float|int,
     *   plumbing_score: float|int,
     *   roof_score: float|int,
     *   estimated_repair_cost_etb?: float|int|null,
     *   checklist_findings_json: array<mixed>,
     *   professional_notes?: string|null
     * } $data
     */
    public function execute(User $inspector, array $data): PropertyInspectionReport
    {
        $property = Property::query()->findOrFail($data['property_id']);

        // Verify inspector has an active professional profile
        $profile = ProfessionalProfile::query()->where('user_id', $inspector->id)->first();
        if (! $profile) {
            throw new AuthorizationException('Inspector must have a registered professional profile to create inspection reports.');
        }

        // Verify licence status
        if ($profile->license_verification_status !== 'verified') {
            throw ValidationException::withMessages([
                'license' => ['Cannot sign official inspection report: inspector licence is not verified.'],
            ]);
        }

        if ($profile->isLicenseExpired()) {
            throw ValidationException::withMessages([
                'license' => ['Cannot sign official inspection report: inspector licence has expired.'],
            ]);
        }

        $repairCost = isset($data['estimated_repair_cost_etb']) ? (float) $data['estimated_repair_cost_etb'] : 0.00;
        if ($repairCost < 0) {
            throw ValidationException::withMessages([
                'estimated_repair_cost_etb' => ['Estimated repair cost cannot be negative.'],
            ]);
        }

        // Evaluate scores strictly via authoritative action
        $evaluation = $this->evaluator->execute(
            $data['structural_score'],
            $data['electrical_score'],
            $data['plumbing_score'],
            $data['roof_score']
        );

        $bookingId = isset($data['professional_service_booking_id']) && $data['professional_service_booking_id']
            ? (int) $data['professional_service_booking_id']
            : null;

        $booking = null;
        if ($bookingId) {
            $booking = ProfessionalServiceBooking::query()->findOrFail($bookingId);
            if ($booking->professional_profile_id !== $profile->id) {
                throw new AuthorizationException('This service booking is assigned to a different professional.');
            }
        }

        return DB::transaction(function () use ($inspector, $profile, $property, $booking, $data, $evaluation, $repairCost): PropertyInspectionReport {
            $reportCode = 'PIR-'.date('Y').'-'.strtoupper(Str::random(6));
            $now = CarbonImmutable::now();

            // Create preliminary report record
            $report = PropertyInspectionReport::query()->create([
                'uuid' => (string) Str::uuid(),
                'report_code' => $reportCode,
                'professional_service_booking_id' => $booking?->id,
                'property_id' => $property->id,
                'inspector_user_id' => $inspector->id,
                'structural_score' => $evaluation['structural_score'],
                'electrical_score' => $evaluation['electrical_score'],
                'plumbing_score' => $evaluation['plumbing_score'],
                'roof_score' => $evaluation['roof_score'],
                'overall_score' => $evaluation['overall_score'],
                'verdict' => $evaluation['verdict'],
                'verification_level_4_eligible' => $evaluation['verification_level_4_eligible'],
                'estimated_repair_cost_etb' => $repairCost,
                'checklist_findings_json' => $data['checklist_findings_json'] ?? [],
                'professional_notes' => $data['professional_notes'] ?? null,
                'inspection_timestamp' => $now,
                'status' => 'finalized',
            ]);

            // Build structured deliverable payload
            $payload = [
                'report_code' => $reportCode,
                'property_id' => $property->id,
                'property_title' => $property->title_en,
                'inspector' => [
                    'id' => $inspector->id,
                    'name' => $inspector->name,
                    'profession' => $profile->getProfessionLabel(),
                    'license_number' => $profile->license_number,
                    'licensing_authority' => $profile->licensing_authority,
                ],
                'scores' => [
                    'structural' => $evaluation['structural_score'],
                    'electrical' => $evaluation['electrical_score'],
                    'plumbing' => $evaluation['plumbing_score'],
                    'roof' => $evaluation['roof_score'],
                    'overall' => $evaluation['overall_score'],
                ],
                'verdict' => $evaluation['verdict'],
                'vl4_eligible' => $evaluation['verification_level_4_eligible'],
                'estimated_repair_cost_etb' => $repairCost,
                'checklist_findings' => $data['checklist_findings_json'] ?? [],
                'notes' => $data['professional_notes'] ?? null,
                'inspected_at' => $now->toIso8601String(),
            ];

            $jsonContent = (string) json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            $sha256 = hash('sha256', $jsonContent);

            // Generate electronic signature hash
            $signatureHash = hash('sha256', implode('|', [
                $reportCode,
                $inspector->id,
                $profile->license_number,
                $evaluation['verdict'],
                $evaluation['overall_score'],
                $now->timestamp,
                $sha256,
            ]));

            // Store in Module 05 Private Document Vault
            $disk = config('filesystems.default', 'local');
            $storagePath = "vault/inspections/{$reportCode}.json";
            Storage::disk($disk)->put($storagePath, $jsonContent);

            $document = Document::query()->create([
                'uuid' => (string) Str::uuid(),
                'documentable_type' => PropertyInspectionReport::class,
                'documentable_id' => $report->id,
                'uploaded_by' => $inspector->id,
                'document_type_code' => 'PROPERTY_INSPECTION_REPORT',
                'title' => "Inspection Report {$reportCode}",
                'access_level' => DocumentAccessLevel::Private,
                'current_version_number' => 1,
                'verification_status' => 'verified',
            ]);

            DocumentVersion::query()->create([
                'document_id' => $document->id,
                'version_number' => 1,
                'storage_disk' => $disk,
                'storage_path' => $storagePath,
                'original_filename' => "{$reportCode}.json",
                'mime_type' => 'application/json',
                'file_size_bytes' => strlen($jsonContent),
                'sha256_checksum' => $sha256,
                'uploaded_by' => $inspector->id,
                'change_notes' => 'Official structured signed inspection deliverable.',
                'created_at' => $now,
            ]);

            // Update report with signature and vault document
            $report->update([
                'signed_document_id' => $document->id,
                'signature_hash' => $signatureHash,
                'signed_at' => $now,
                'signed_by_user_id' => $inspector->id,
                'signer_license_snapshot' => $profile->license_number,
                'status' => 'signed',
            ]);

            // If linked to booking, transition booking to report_uploaded / attach deliverable
            if ($booking) {
                $booking->update([
                    'deliverable_document_id' => $document->id,
                    'status' => 'report_uploaded',
                ]);
            }

            return $report->fresh();
        });
    }
}
