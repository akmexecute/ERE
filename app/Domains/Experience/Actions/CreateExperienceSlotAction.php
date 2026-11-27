<?php

declare(strict_types=1);

namespace App\Domains\Experience\Actions;

use App\Domains\Experience\Models\ExperienceSlot;
use App\Domains\Experience\Models\TourismExperience;
use App\Domains\User\Models\User;
use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class CreateExperienceSlotAction
{
    /**
     * @param  User|array<string, mixed>  $actorOrData
     * @param  array<string, mixed>|null  $data
     */
    public function execute(TourismExperience $experience, User|array $actorOrData, ?array $data = null): ExperienceSlot
    {
        if (is_array($actorOrData)) {
            $data = $actorOrData;
            $actor = null;
        } else {
            $actor = $actorOrData;
        }

        if ($actor !== null) {
            $isHost = $experience->host_user_id === $actor->id;
            $isSuperAdmin = method_exists($actor, 'hasRole') && $actor->hasRole('super_admin');

            if (! $isHost && ! $isSuperAdmin) {
                throw new AuthorizationException('You are not authorized to create slots for this experience.');
            }
        }

        if (isset($data['starts_at'])) {
            $dt = Carbon::parse($data['starts_at']);
            $date = $dt->toDateString();
            $startTime = $dt->toTimeString();
            $endTime = isset($data['ends_at']) ? Carbon::parse($data['ends_at'])->toTimeString() : $dt->copy()->addHours(2)->toTimeString();
        } else {
            $date = trim((string) ($data['slot_date'] ?? now()->toDateString()));
            $startTime = trim((string) ($data['start_time'] ?? '09:00:00'));
            $endTime = trim((string) ($data['end_time'] ?? '11:00:00'));
        }

        $maxCapacity = isset($data['max_capacity']) && (int) $data['max_capacity'] > 0
            ? (int) $data['max_capacity']
            : (isset($data['capacity']) && (int) $data['capacity'] > 0
                ? (int) $data['capacity']
                : (int) $experience->max_participants_per_slot);

        // Check for existing slot at same date and start time
        $exists = ExperienceSlot::query()
            ->where('experience_id', $experience->id)
            ->where('slot_date', $date)
            ->where('start_time', $startTime)
            ->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'start_time' => ['A time slot starting at this time already exists for this date.'],
            ]);
        }

        return ExperienceSlot::query()->create([
            'uuid' => (string) Str::uuid(),
            'experience_id' => $experience->id,
            'slot_date' => $date,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'max_capacity' => $maxCapacity,
            'reserved_capacity' => 0,
            'slot_status' => 'available',
        ]);
    }
}
