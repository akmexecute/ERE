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
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

final class ProfessionalServiceBooking extends Model
{
    use Auditable, HasUuids, SoftDeletes;

    protected $table = 'professional_service_bookings';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public const array SCOPES = [
        'statutory_valuation',
        'legal_contract_review',
        'boundary_survey',
        'structural_inspection',
        'pre_purchase_inspection',
        'photography_360',
        'licensed_valuer',
        'real_estate_lawyer',
        'land_surveyor',
        'structural_engineer',
        'property_inspector',
        'architect',
        'photographer',
    ];

    public const array STATUSES = [
        'requested',
        'accepted',
        'scheduled',
        'report_uploaded',
        'completed',
        'cancelled',
    ];

    protected $fillable = [
        'uuid',
        'booking_code',
        'professional_profile_id',
        'client_user_id',
        'property_id',
        'service_scope',
        'requested_date',
        'scheduled_site_visit_at',
        'agreed_fee_etb',
        'client_instructions',
        'deliverable_document_id',
        'status',
        'completed_at',
        'cancellation_reason',
    ];

    protected $casts = [
        'requested_date' => 'date',
        'scheduled_site_visit_at' => 'datetime',
        'agreed_fee_etb' => 'decimal:2',
        'completed_at' => 'datetime',
    ];

    public function professionalProfile(): BelongsTo
    {
        return $this->belongsTo(ProfessionalProfile::class, 'professional_profile_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(User::class, 'client_user_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class, 'property_id');
    }

    public function deliverableDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'deliverable_document_id');
    }

    public function inspectionReport(): HasOne
    {
        return $this->hasOne(PropertyInspectionReport::class, 'professional_service_booking_id');
    }

    public function getAgreedPriceEtbAttribute(): float
    {
        return (float) $this->agreed_fee_etb;
    }

    public function getPlatformFeeEtbAttribute(): float
    {
        return round(((float) $this->agreed_fee_etb) * 0.05, 2);
    }

    public function getVatFeeEtbAttribute(): float
    {
        return round(((float) $this->agreed_fee_etb) * 0.15, 2);
    }

    public function getServiceCategoryAttribute(): string
    {
        return $this->service_scope;
    }
}
