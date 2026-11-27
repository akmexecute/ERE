<?php

declare(strict_types=1);

namespace App\Domains\WhiteLabel\Models;

use App\Domains\Company\Models\Company;
use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

final class WhiteLabelTenant extends Model
{
    use Auditable, HasUuids, SoftDeletes;

    protected $table = 'white_label_tenants';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public const array ALL_MODULES = [
        'BUY',
        'RENT',
        'LEASE',
        'STAY',
        'NEW_PROJECTS',
    ];

    protected $fillable = [
        'uuid',
        'company_id',
        'tenant_slug',
        'custom_domain',
        'custom_domain_verified_at',
        'custom_domain_verification_token',
        'brand_name_en',
        'brand_name_am',
        'primary_brand_color',
        'accent_brand_color',
        'logo_path',
        'enabled_modules',
        'is_active',
    ];

    protected $casts = [
        'enabled_modules' => 'array',
        'is_active' => 'boolean',
        'custom_domain_verified_at' => 'datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function isModuleEnabled(string $module): bool
    {
        $enabled = $this->enabled_modules ?? self::ALL_MODULES;

        return in_array(strtoupper($module), array_map('strtoupper', $enabled), true);
    }

    public function isModuleAllowed(string $module): bool
    {
        return $this->isModuleEnabled($module);
    }

    public function isCustomDomainVerified(): bool
    {
        return ! empty($this->custom_domain) && ! empty($this->custom_domain_verified_at);
    }

    public function getLocalizedBrandName(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        return ($locale === 'am' && $this->brand_name_am) ? $this->brand_name_am : $this->brand_name_en;
    }
}
