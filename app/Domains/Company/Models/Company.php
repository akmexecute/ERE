<?php

declare(strict_types=1);

namespace App\Domains\Company\Models;

use App\Domains\Agency\Models\AgentProfile;
use App\Domains\Listing\Models\Listing;
use App\Domains\Portfolio\Models\PropertyManagementMandate;
use App\Domains\Property\Models\Property;
use App\Domains\User\Models\User;
use App\Domains\Verification\Models\Verification;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Support\Str;

class Company extends Model
{
    use HasUuids;

    protected $table = 'companies';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $fillable = [
        'uuid',
        'owner_user_id',
        'legal_name',
        'trade_name',
        'slug',
        'company_type',
        'tin_number',
        'trade_registration_number',
        'license_number',
        'verification_level',
        'status',
        'is_verified',
        'logo_path',
        'cover_image_path',
        'brand_accent_color',
        'description_en',
        'description_am',
        'description_om',
        'email',
        'phone',
        'website',
        'headquarters_address',
        'city',
    ];

    protected $casts = [
        'verification_level' => 'integer',
        'is_verified' => 'boolean',
    ];

    protected static function booted(): void
    {
        static::creating(function (self $model): void {
            if (empty($model->slug)) {
                $base = $model->trade_name ?: $model->legal_name;
                $model->slug = Str::slug($base ?: 'company-'.Str::random(6));
            }
        });
    }

    public function agentProfiles(): HasMany
    {
        return $this->hasMany(AgentProfile::class, 'company_id');
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class, 'company_id');
    }

    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'owner_user_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(CompanyMembership::class, 'company_id');
    }

    public function activeMemberships(): HasMany
    {
        return $this->hasMany(CompanyMembership::class, 'company_id')->where('status', 'active');
    }

    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'company_memberships', 'company_id', 'user_id')
            ->withPivot('uuid', 'role_id', 'branch_id', 'status', 'created_at');
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['active', 'verified'], true);
    }

    public function branches(): HasMany
    {
        return $this->hasMany(CompanyBranch::class);
    }

    public function properties(): HasMany
    {
        return $this->hasMany(Property::class);
    }

    public function mandates(): HasMany
    {
        return $this->hasMany(PropertyManagementMandate::class);
    }

    public function verifications(): MorphMany
    {
        return $this->morphMany(Verification::class, 'verifiable');
    }
}
