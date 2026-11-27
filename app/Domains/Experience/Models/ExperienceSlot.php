<?php

declare(strict_types=1);

namespace App\Domains\Experience\Models;

use App\Support\Calendar\EthiopianCalendarConverter;
use App\Support\Calendar\EthiopianDate;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

final class ExperienceSlot extends Model
{
    use HasUuids;

    protected $table = 'experience_slots';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $fillable = [
        'uuid',
        'experience_id',
        'slot_date',
        'start_time',
        'end_time',
        'max_capacity',
        'reserved_capacity',
        'slot_status',
    ];

    protected $casts = [
        'slot_date' => 'date',
        'max_capacity' => 'integer',
        'reserved_capacity' => 'integer',
    ];

    public function experience(): BelongsTo
    {
        return $this->belongsTo(TourismExperience::class, 'experience_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ExperienceBooking::class, 'slot_id');
    }

    public function getAvailableCapacity(): int
    {
        return max(0, $this->max_capacity - $this->reserved_capacity);
    }

    public function remainingCapacity(): int
    {
        return $this->getAvailableCapacity();
    }

    public function getCapacityAttribute(): int
    {
        return $this->max_capacity;
    }

    public function getBookedCountAttribute(): int
    {
        return $this->reserved_capacity;
    }

    public function getCustomPricePerPersonEtbAttribute(): float
    {
        return (float) ($this->experience?->price_per_person_etb ?? 1100.00);
    }

    public function isAvailableFor(int $participants): bool
    {
        return $this->slot_status === 'available' && $this->getAvailableCapacity() >= $participants;
    }

    public function getEthiopianDate(): EthiopianDate
    {
        return EthiopianCalendarConverter::fromGregorian($this->slot_date);
    }

    public function getFormattedTimeSlot(): string
    {
        $start = substr((string) $this->start_time, 0, 5);
        $end = substr((string) $this->end_time, 0, 5);

        return "{$start} - {$end}";
    }
}
