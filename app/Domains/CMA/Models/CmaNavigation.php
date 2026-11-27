<?php

declare(strict_types=1);

namespace App\Domains\CMA\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

final class CmaNavigation extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'cma_navigations';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $fillable = [
        'uuid',
        'location',
        'label_en',
        'label_am',
        'label_om',
        'url',
        'target',
        'order_index',
        'is_enabled',
        'badge_text',
        'badge_variant',
    ];

    protected $casts = [
        'order_index' => 'integer',
        'is_enabled' => 'boolean',
    ];

    public function localizedLabel(?string $locale = null): string
    {
        $loc = $locale ?? app()->getLocale();

        return match ($loc) {
            'am' => $this->label_am ?: $this->label_en,
            'om' => $this->label_om ?: $this->label_en,
            default => $this->label_en,
        };
    }
}
