<?php

declare(strict_types=1);

namespace App\Domains\Operations\Models;

use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

final class DataRetentionPolicy extends Model
{
    use Auditable, HasUuids;

    protected $table = 'data_retention_policies';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    public const array CATEGORIES = [
        'audit_logs',
        'financial_ledger',
        'expired_otps',
        'raw_webhook_payloads',
        'verification_logs',
    ];

    protected $fillable = [
        'uuid',
        'data_category',
        'retention_days',
        'is_cold_storage_archived',
        'never_purge',
        'is_active',
        'last_executed_at',
        'last_purged_count',
        'last_archived_count',
    ];

    protected $casts = [
        'retention_days' => 'integer',
        'is_cold_storage_archived' => 'boolean',
        'never_purge' => 'boolean',
        'is_active' => 'boolean',
        'last_purged_count' => 'integer',
        'last_archived_count' => 'integer',
        'last_executed_at' => 'datetime',
    ];

    public function isImmutable(): bool
    {
        return $this->never_purge || $this->data_category === 'financial_ledger';
    }
}
