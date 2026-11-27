<?php

declare(strict_types=1);

namespace App\Domains\Experience\Models;

use App\Domains\User\Models\User;
use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

final class TourismExperience extends Model
{
    use Auditable, HasUuids, SoftDeletes;

    protected $table = 'tourism_experiences';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $fillable = [
        'uuid',
        'experience_code',
        'slug',
        'host_user_id',
        'city',
        'subcity',
        'category',
        'title_en',
        'title_am',
        'title_om',
        'description_en',
        'description_am',
        'description_om',
        'duration_hours',
        'max_participants_per_slot',
        'price_per_person_etb',
        'languages_offered',
        'included_items',
        'latitude',
        'longitude',
        'featured_image_path',
        'gallery_images',
        'average_rating',
        'review_count',
        'status',
        'rejection_reason',
        'approved_at',
        'approved_by_user_id',
    ];

    protected $casts = [
        'duration_hours' => 'decimal:2',
        'price_per_person_etb' => 'decimal:2',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
        'average_rating' => 'decimal:2',
        'review_count' => 'integer',
        'max_participants_per_slot' => 'integer',
        'languages_offered' => 'array',
        'included_items' => 'array',
        'gallery_images' => 'array',
        'approved_at' => 'datetime',
    ];

    public function host(): BelongsTo
    {
        return $this->belongsTo(User::class, 'host_user_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function slots(): HasMany
    {
        return $this->hasMany(ExperienceSlot::class, 'experience_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ExperienceBooking::class, 'experience_id');
    }

    public function getLocalizedTitle(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        return match ($locale) {
            'am' => $this->title_am ?: $this->title_en,
            'om' => $this->title_om ?: $this->title_en,
            default => $this->title_en,
        };
    }

    public function getLocalizedDescription(?string $locale = null): string
    {
        $locale = $locale ?? app()->getLocale();

        return match ($locale) {
            'am' => $this->description_am ?: $this->description_en,
            'om' => $this->description_om ?: $this->description_en,
            default => $this->description_en,
        };
    }
}
