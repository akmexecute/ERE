<?php

declare(strict_types=1);

namespace App\Domains\Experience\Models;

use App\Domains\Booking\Models\Booking;
use App\Domains\User\Models\User;
use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

final class ExperienceBooking extends Model
{
    use Auditable, HasUuids, SoftDeletes;

    protected $table = 'experience_bookings';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $fillable = [
        'uuid',
        'booking_code',
        'idempotency_key',
        'experience_id',
        'slot_id',
        'linked_short_stay_booking_id',
        'guest_user_id',
        'experience_date',
        'time_slot',
        'participant_count',
        'unit_price_etb',
        'platform_fee_etb',
        'tax_amount_etb',
        'total_amount_etb',
        'currency',
        'payment_reference',
        'payment_status',
        'status',
        'cancellation_reason',
        'cancelled_at',
        'hold_expires_at',
    ];

    protected $casts = [
        'experience_date' => 'date',
        'participant_count' => 'integer',
        'unit_price_etb' => 'decimal:2',
        'platform_fee_etb' => 'decimal:2',
        'tax_amount_etb' => 'decimal:2',
        'total_amount_etb' => 'decimal:2',
        'cancelled_at' => 'datetime',
        'hold_expires_at' => 'datetime',
    ];

    public function experience(): BelongsTo
    {
        return $this->belongsTo(TourismExperience::class, 'experience_id');
    }

    public function slot(): BelongsTo
    {
        return $this->belongsTo(ExperienceSlot::class, 'slot_id');
    }

    public function getSubtotalEtbAttribute(): float
    {
        return (float) ($this->unit_price_etb * $this->participant_count);
    }

    public function getVatFeeEtbAttribute(): float
    {
        return (float) $this->tax_amount_etb;
    }

    public function getTotalPriceEtbAttribute(): float
    {
        return (float) $this->total_amount_etb;
    }

    public function guest(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guest_user_id');
    }

    public function linkedShortStay(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'linked_short_stay_booking_id');
    }
}
