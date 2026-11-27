<?php

declare(strict_types=1);

namespace App\Domains\ProfessionalServices\Models;

use App\Domains\Document\Models\Document;
use App\Domains\Property\Models\Property;
use App\Domains\User\Models\User;
use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

final class PropertyInspectionReport extends Model
{
    use Auditable, HasUuids, SoftDeletes;

    protected $table = 'property_inspection_reports';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public const string VERDICT_PASS = 'pass';

    public const string VERDICT_CONDITIONAL_PASS = 'conditional_pass';

    public const string VERDICT_FAIL_MAJOR_DEFECTS = 'fail_major_defects';

    protected $fillable = [
        'uuid',
        'report_code',
        'professional_service_booking_id',
        'property_id',
        'inspector_user_id',
        'structural_score',
        'electrical_score',
        'plumbing_score',
        'roof_score',
        'overall_score',
        'verdict',
        'verification_level_4_eligible',
        'estimated_repair_cost_etb',
        'checklist_findings_json',
        'professional_notes',
        'signed_document_id',
        'signature_hash',
        'signed_at',
        'signed_by_user_id',
        'signer_license_snapshot',
        'status',
        'inspection_timestamp',
    ];

    protected $casts = [
        'structural_score' => 'decimal:2',
        'electrical_score' => 'decimal:2',
        'plumbing_score' => 'decimal:2',
        'roof_score' => 'decimal:2',
        'overall_score' => 'decimal:2',
        'verification_level_4_eligible' => 'boolean',
        'estimated_repair_cost_etb' => 'decimal:2',
        'checklist_findings_json' => 'array',
        'signed_at' => 'datetime',
        'inspection_timestamp' => 'datetime',
    ];

    public function serviceBooking(): BelongsTo
    {
        return $this->belongsTo(ProfessionalServiceBooking::class, 'professional_service_booking_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class, 'property_id');
    }

    public function inspector(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inspector_user_id');
    }

    public function signedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'signed_by_user_id');
    }

    public function signedDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'signed_document_id');
    }

    public function getVl4EligibleAttribute(): bool
    {
        return (bool) $this->verification_level_4_eligible;
    }

    public function getElectronicSignatureHashAttribute(): ?string
    {
        return $this->signature_hash;
    }

    public function isSigned(): bool
    {
        return $this->status === 'signed' && ! empty($this->signature_hash);
    }
}
