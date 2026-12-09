<?php

declare(strict_types=1);

namespace App\Domains\ProfessionalServices\Models;

use App\Domains\Company\Models\Company;
use App\Domains\Document\Models\Document;
use App\Domains\User\Models\User;
use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class ProfessionalProfile extends Model
{
    use Auditable, HasUuids, SoftDeletes;

    protected $table = 'professional_profiles';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public const array PROFESSIONS = [
        'licensed_valuer',
        'real_estate_lawyer',
        'land_surveyor',
        'structural_engineer',
        'property_inspector',
        'architect',
        'photographer',
    ];

    public const array CATEGORIES = self::PROFESSIONS;

    protected $fillable = [
        'uuid',
        'professional_code',
        'user_id',
        'company_id',
        'profession_type',
        'license_number',
        'licensing_authority',
        'license_issue_date',
        'license_expiry_date',
        'primary_city',
        'bio_en',
        'bio_am',
        'bio_om',
        'starting_fee_etb',
        'estimated_turnaround_days',
        'average_rating',
        'completed_jobs_count',
        'license_verification_status',
        'verified_at',
        'verified_by_user_id',
        'rejection_reason',
        'profile_status',
    ];

    protected $casts = [
        'license_issue_date' => 'date',
        'license_expiry_date' => 'date',
        'starting_fee_etb' => 'decimal:2',
        'average_rating' => 'decimal:2',
        'estimated_turnaround_days' => 'integer',
        'completed_jobs_count' => 'integer',
        'verified_at' => 'datetime',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by_user_id');
    }

    public function serviceBookings(): HasMany
    {
        return $this->hasMany(ProfessionalServiceBooking::class, 'professional_profile_id');
    }

    public function documents(): MorphMany
    {
        return $this->morphMany(Document::class, 'documentable');
    }

    public function isLicenseVerified(): bool
    {
        return $this->license_verification_status === 'verified';
    }

    public function isLicenseExpired(): bool
    {
        return $this->license_expiry_date && $this->license_expiry_date->isPast();
    }

    public function getCategoryAttribute(): string
    {
        return $this->profession_type;
    }

    public function getLicenceNumberAttribute(): ?string
    {
        return $this->license_number;
    }

    public function getVerificationStatusAttribute(): string
    {
        return $this->license_verification_status;
    }

    public function getIsVerifiedAttribute(): bool
    {
        return $this->license_verification_status === 'verified';
    }

    public function getJurisdictionRegionAttribute(): string
    {
        return $this->primary_city ?? 'Addis Ababa';
    }

    public function getLocalizedBio(?string $locale = null): ?string
    {
        $locale = $locale ?? app()->getLocale();

        return match ($locale) {
            'am' => $this->bio_am ?: $this->bio_en,
            'om' => $this->bio_om ?: $this->bio_en,
            default => $this->bio_en,
        };
    }

    public function getProfessionLabel(): string
    {
        return match ($this->profession_type) {
            'licensed_valuer' => 'Licensed Real Estate Valuer',
            'real_estate_lawyer' => 'Real Estate Lawyer',
            'land_surveyor' => 'Land Surveyor',
            'structural_engineer' => 'Structural Engineer',
            'property_inspector' => 'Property Inspector',
            'architect' => 'Architect',
            'photographer' => 'Professional Photographer',
            default => ucfirst(str_replace('_', ' ', $this->profession_type)),
        };
    }
}
