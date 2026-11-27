<?php

declare(strict_types=1);

namespace App\Domains\GovernmentIntegration\Models;

use App\Domains\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class GovernmentVerificationLog extends Model
{
    use HasUuids;

    protected $table = 'government_verification_logs';

    public $timestamps = false;

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $fillable = [
        'uuid',
        'connector_identifier',
        'requesting_user_id',
        'verifiable_type',
        'verifiable_id',
        'external_reference_masked',
        'resolution_status',
        'http_status',
        'latency_ms',
        'sanitized_response_json',
        'is_simulation',
        'ip_address',
        'created_at',
    ];

    protected $casts = [
        'sanitized_response_json' => 'array',
        'is_simulation' => 'boolean',
        'http_status' => 'integer',
        'latency_ms' => 'integer',
        'created_at' => 'datetime',
    ];

    public function requestingUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requesting_user_id');
    }
}
