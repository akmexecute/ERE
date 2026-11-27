<?php

declare(strict_types=1);

namespace App\Domains\CMA\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class CmaSection extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'cma_sections';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }

    protected $fillable = [
        'uuid',
        'page_id',
        'section_key',
        'name',
        'order_index',
        'is_enabled',
        'settings_json',
        'media_id',
    ];

    protected $casts = [
        'is_enabled' => 'boolean',
        'settings_json' => 'array',
        'order_index' => 'integer',
    ];

    public function page(): BelongsTo
    {
        return $this->belongsTo(CmaPage::class, 'page_id');
    }

    public function media(): BelongsTo
    {
        return $this->belongsTo(CmaMedia::class, 'media_id');
    }

    public function getSetting(string $key, mixed $default = null): mixed
    {
        return data_get($this->settings_json, $key, $default);
    }
}
