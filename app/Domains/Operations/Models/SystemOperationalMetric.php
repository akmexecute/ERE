<?php

declare(strict_types=1);

namespace App\Domains\Operations\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class SystemOperationalMetric extends Model
{
    use HasUuids;

    protected $table = 'system_operational_metrics';

    public $timestamps = false;

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $fillable = [
        'uuid',
        'metric_category',
        'metric_name',
        'status',
        'metric_value',
        'context_json',
        'recorded_at',
    ];

    protected $casts = [
        'metric_value' => 'decimal:4',
        'context_json' => 'array',
        'recorded_at' => 'datetime',
    ];
}
