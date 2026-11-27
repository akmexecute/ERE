<?php

declare(strict_types=1);

namespace App\Domains\Experience\Actions;

use App\Domains\Experience\Models\ExperienceBooking;
use App\Domains\Experience\Models\ExperienceSlot;
use App\Domains\User\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final readonly class CancelExperienceBookingAction
{
    public function execute(ExperienceBooking $booking, User $actor, ?string $reason = null): ExperienceBooking
    {
        $isGuest = $booking->guest_user_id === $actor->id;
        $isHost = $booking->experience && $booking->experience->host_user_id === $actor->id;
        $isSuperAdmin = method_exists($actor, 'hasRole') && $actor->hasRole('super_admin');

        if (! $isGuest && ! $isHost && ! $isSuperAdmin) {
            throw new AuthorizationException('You are not authorized to cancel this booking.');
        }

        if (in_array($booking->status, ['cancelled', 'completed', 'refunded'], true)) {
            throw ValidationException::withMessages([
                'booking' => ["Cannot cancel a booking that is already {$booking->status}."],
            ]);
        }

        return DB::transaction(function () use ($booking, $reason): ExperienceBooking {
            // Lock and release slot capacity
            if ($booking->slot_id) {
                $slot = ExperienceSlot::query()->lockForUpdate()->find($booking->slot_id);
                if ($slot) {
                    $slot->reserved_capacity = max(0, $slot->reserved_capacity - $booking->participant_count);
                    if ($slot->slot_status === 'full' && $slot->reserved_capacity < $slot->max_capacity) {
                        $slot->slot_status = 'available';
                    }
                    $slot->save();
                }
            }

            $booking->update([
                'status' => 'cancelled',
                'cancelled_at' => now(),
                'cancellation_reason' => $reason ?: 'Cancelled by user',
            ]);

            return $booking->fresh();
        });
    }
}
