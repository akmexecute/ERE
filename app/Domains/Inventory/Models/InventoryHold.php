<?php

declare(strict_types=1);

namespace App\Domains\Inventory\Models;

use App\Domains\Developer\Models\ProjectUnit;
use App\Domains\Inventory\Enums\InventoryHoldStatus;
use App\Domains\Inventory\Enums\InventoryTransactionType;
use App\Domains\Listing\Models\Listing;
use App\Domains\Payment\Models\Payment;
use App\Domains\Property\Models\Property;
use App\Domains\Stay\Models\AccommodationUnit;
use App\Domains\User\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

final class InventoryHold extends Model
{
    use HasUuids;

    protected $table = 'inventory_holds';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $fillable = [
        'uuid',
        'hold_code',
        'idempotency_key',
        'inventory_type',
        'inventory_id',
        'property_id',
        'listing_id',
        'project_unit_id',
        'accommodation_unit_id',
        'transaction_type',
        'customer_user_id',
        'subject_type',
        'subject_id',
        'payment_id',
        'payment_reference',
        'start_date',
        'end_date',
        'hold_status',
        'is_exclusive_asset_lock',
        'is_blocking',
        'hold_expires_at',
        'converted_at',
        'released_at',
        'release_reason',
        'released_by_user_id',
        'metadata_json',
    ];

    protected function casts(): array
    {
        return [
            'transaction_type' => InventoryTransactionType::class,
            'hold_status' => InventoryHoldStatus::class,
            'is_exclusive_asset_lock' => 'boolean',
            'is_blocking' => 'boolean',
            'start_date' => 'date',
            'end_date' => 'date',
            'hold_expires_at' => 'immutable_datetime',
            'converted_at' => 'immutable_datetime',
            'released_at' => 'immutable_datetime',
            'metadata_json' => 'array',
        ];
    }

    protected static function booted(): void
    {
        self::creating(function (self $model): void {
            if (empty($model->uuid)) {
                $model->uuid = (string) Str::uuid();
            }
            if (empty($model->hold_code)) {
                $model->hold_code = 'INV-'.date('Y').'-'.str_pad((string) random_int(1, 9999999), 7, '0', STR_PAD_LEFT);
            }
        });
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class, 'property_id');
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'listing_id');
    }

    public function projectUnit(): BelongsTo
    {
        return $this->belongsTo(ProjectUnit::class, 'project_unit_id');
    }

    public function accommodationUnit(): BelongsTo
    {
        return $this->belongsTo(AccommodationUnit::class, 'accommodation_unit_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'customer_user_id');
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }

    public function releasedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'released_by_user_id');
    }

    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    public function scopeBlocking(Builder $query): Builder
    {
        return $query->where('is_blocking', true);
    }

    public function scopeActiveUnexpired(Builder $query): Builder
    {
        return $query
            ->where('is_blocking', true)
            ->where(function (Builder $q): void {
                $q->whereNull('hold_expires_at')
                    ->orWhere('hold_expires_at', '>', now());
            });
    }

    public function scopeExpiredTemporary(Builder $query): Builder
    {
        return $query
            ->where('is_blocking', true)
            ->whereNotNull('hold_expires_at')
            ->where('hold_expires_at', '<=', now());
    }

    public function isExpired(): bool
    {
        return $this->hold_expires_at !== null && $this->hold_expires_at->isPast();
    }

    public function remainingSeconds(): int
    {
        if ($this->hold_expires_at === null) {
            return 0;
        }

        return max(0, (int) now()->diffInSeconds($this->hold_expires_at, false));
    }
}
