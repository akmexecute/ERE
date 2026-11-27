<?php

declare(strict_types=1);

namespace App\Domains\CMA\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class CmaPage extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'cma_pages';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'slug';
    }

    protected $fillable = [
        'uuid',
        'slug',
        'name_en',
        'name_am',
        'name_om',
        'title_en',
        'title_am',
        'title_om',
        'meta_description_en',
        'meta_description_am',
        'meta_description_om',
        'status',
        'is_system',
        'published_at',
    ];

    protected $casts = [
        'is_system' => 'boolean',
        'published_at' => 'immutable_datetime',
    ];

    public function sections(): HasMany
    {
        return $this->hasMany(CmaSection::class, 'page_id')->orderBy('order_index');
    }

    public function enabledSections(): HasMany
    {
        return $this->sections()->where('is_enabled', true);
    }

    public function localizedName(?string $locale = null): string
    {
        $loc = $locale ?? app()->getLocale();

        return match ($loc) {
            'am' => $this->name_am ?: $this->name_en,
            'om' => $this->name_om ?: $this->name_en,
            default => $this->name_en,
        };
    }

    public function localizedTitle(?string $locale = null): string
    {
        $loc = $locale ?? app()->getLocale();

        return match ($loc) {
            'am' => $this->title_am ?: $this->title_en ?: $this->name_en,
            'om' => $this->title_om ?: $this->title_en ?: $this->name_en,
            default => $this->title_en ?: $this->name_en,
        };
    }
}
