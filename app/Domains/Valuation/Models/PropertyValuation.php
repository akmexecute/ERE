<?php

declare(strict_types=1);

namespace App\Domains\Valuation\Models;

use App\Domains\Property\Models\Property;
use App\Domains\User\Models\User;
use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class PropertyValuation extends Model
{
    use Auditable;

    public const string STATUTORY_DISCLAIMER_NOTICE = 'Indicative Automated Market Estimate (SRS Sections 128 & 177): This range is computed algorithmically from platform asking-price comparables and property attributes. Pursuant to Ethiopian Real Estate Proclamation No. 1357/2024, this estimate does NOT constitute an official statutory real property valuation. For bank mortgage collateral or legal transfer purposes, commission a Licensed Real Estate Valuer via the Professional Services Marketplace.';

    public const string BASIS_AUTOMATED = 'automated_avm_estimate';

    public const string BASIS_CERTIFIED = 'certified_valuer_inspection';

    protected $fillable = [
        'uuid',
        'valuation_code',
        'property_id',
        'requesting_user_id',
        'valuation_basis',
        'certified_valuer_profile_id',
        'comparables_count',
        'neighborhood_median_sqm_etb',
        'effective_area_sqm',
        'adjusted_price_per_sqm_etb',
        'estimated_low_etb',
        'estimated_mid_etb',
        'estimated_high_etb',
        'confidence_score',
        'adjustment_factors',
        'statutory_disclaimer_notice',
    ];

    protected function casts(): array
    {
        return [
            'comparables_count' => 'integer',
            'neighborhood_median_sqm_etb' => 'decimal:2',
            'effective_area_sqm' => 'decimal:2',
            'adjusted_price_per_sqm_etb' => 'decimal:2',
            'estimated_low_etb' => 'decimal:2',
            'estimated_mid_etb' => 'decimal:2',
            'estimated_high_etb' => 'decimal:2',
            'confidence_score' => 'integer',
            'adjustment_factors' => 'array',
        ];
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class, 'property_id');
    }

    public function requestingUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requesting_user_id');
    }
}
