<?php

declare(strict_types=1);

namespace App\Domains\Experience\Actions;

use App\Domains\Booking\Models\Booking;
use App\Domains\Experience\Models\ExperienceBooking;
use App\Domains\Experience\Models\ExperienceSlot;
use App\Domains\Experience\Models\TourismExperience;
use App\Domains\User\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final readonly class BookExperienceAction
{
    /**
     * @param  TourismExperience|array<string, mixed>  $experienceOrData
     * @param  ExperienceSlot|array<string, mixed>|null  $slotOrData
     * @param  array<string, mixed>|null  $data
     */
    public function execute(
        User $guest,
        TourismExperience|array $experienceOrData,
        ExperienceSlot|array|null $slotOrData = null,
        ?array $data = null
    ): ExperienceBooking {
        if ($experienceOrData instanceof TourismExperience && $slotOrData instanceof ExperienceSlot) {
            $data = $data ?? [];
            $data['experience_id'] = $experienceOrData->id;
            $data['slot_id'] = $slotOrData->id;
            if (isset($data['guests_count']) && ! isset($data['participant_count'])) {
                $data['participant_count'] = $data['guests_count'];
            }
        } elseif (is_array($experienceOrData)) {
            $data = $experienceOrData;
            if (isset($data['guests_count']) && ! isset($data['participant_count'])) {
                $data['participant_count'] = $data['guests_count'];
            }
        }

        $idempotencyKey = trim((string) ($data['idempotency_key'] ?? ''));
        if ($idempotencyKey === '') {
            throw ValidationException::withMessages([
                'idempotency_key' => ['Idempotency key is required.'],
            ]);
        }

        // 1. Idempotency Check: Return existing booking if same key was used
        $existing = ExperienceBooking::query()
            ->where('idempotency_key', $idempotencyKey)
            ->with(['experience', 'slot'])
            ->first();

        if ($existing) {
            // Verify request parameters match original submission
            if (
                $existing->experience_id === (int) $data['experience_id'] &&
                $existing->slot_id === (int) $data['slot_id'] &&
                $existing->participant_count === (int) $data['participant_count'] &&
                $existing->guest_user_id === $guest->id
            ) {
                return $existing;
            }

            throw ValidationException::withMessages([
                'idempotency_key' => ['The provided idempotency key has already been used for a different booking request.'],
            ]);
        }

        // 2. Validate participant count
        $participants = (int) $data['participant_count'];
        if ($participants < 1) {
            throw ValidationException::withMessages([
                'participant_count' => ['Participant count must be at least 1.'],
            ]);
        }

        // 3. Validate Linked Short-Stay Booking if provided
        $linkedStayId = isset($data['linked_short_stay_booking_id']) && $data['linked_short_stay_booking_id']
            ? (int) $data['linked_short_stay_booking_id']
            : null;

        if ($linkedStayId !== null) {
            $stayBooking = Booking::query()->find($linkedStayId);
            if (! $stayBooking) {
                throw ValidationException::withMessages([
                    'linked_short_stay_booking_id' => ['The linked short-stay booking does not exist.'],
                ]);
            }

            // Must belong to the authenticated guest
            if ($stayBooking->guest_user_id !== $guest->id) {
                throw new AuthorizationException('You cannot link an experience to another customer\'s stay booking.');
            }
        }

        // 4. Concurrency-Safe Booking within Transaction with Row-Level Locking
        return DB::transaction(function () use ($guest, $data, $participants, $idempotencyKey, $linkedStayId): ExperienceBooking {
            // Fetch experience
            $experience = TourismExperience::query()
                ->lockForUpdate()
                ->findOrFail($data['experience_id']);

            if ($experience->status !== 'published') {
                throw ValidationException::withMessages([
                    'experience' => ['This experience is currently not available for public bookings.'],
                ]);
            }

            // Prevent host from booking their own experience
            if ($experience->host_user_id === $guest->id) {
                throw ValidationException::withMessages([
                    'guest' => ['Hosts cannot book their own experiences.'],
                ]);
            }

            // Fetch and lock the specific time slot
            $slot = ExperienceSlot::query()
                ->where('experience_id', $experience->id)
                ->where('id', $data['slot_id'])
                ->lockForUpdate()
                ->first();

            if (! $slot) {
                throw ValidationException::withMessages([
                    'slot_id' => ['The selected time slot does not belong to this experience.'],
                ]);
            }

            if ($slot->slot_status !== 'available') {
                throw ValidationException::withMessages([
                    'slot' => ["The selected slot is {$slot->slot_status} and cannot be booked."],
                ]);
            }

            $remainingCapacity = $slot->max_capacity - $slot->reserved_capacity;
            if ($remainingCapacity < $participants) {
                throw ValidationException::withMessages([
                    'participant_count' => [
                        "Insufficient capacity. Only {$remainingCapacity} space(s) remaining for this time slot.",
                    ],
                ]);
            }

            // Calculate Itemized Price Snapshot
            $unitPrice = (float) $experience->price_per_person_etb;
            $subtotal = $unitPrice * $participants;
            $platformFeePct = 0.05; // 5% platform fee
            $taxRatePct = 0.15;     // 15% VAT

            $platformFee = round($subtotal * $platformFeePct, 2);
            $taxAmount = round(($subtotal + $platformFee) * $taxRatePct, 2);
            $totalAmount = round($subtotal + $platformFee + $taxAmount, 2);

            // Reserve capacity atomically
            $slot->reserved_capacity += $participants;
            if ($slot->reserved_capacity >= $slot->max_capacity) {
                $slot->slot_status = 'full';
            }
            $slot->save();

            // Generate unique booking code: EBK-YYYY-XXXXXXX
            $year = date('Y');
            $code = 'EBK-'.$year.'-'.strtoupper(Str::random(7));

            return ExperienceBooking::query()->create([
                'uuid' => (string) Str::uuid(),
                'booking_code' => $code,
                'idempotency_key' => $idempotencyKey,
                'experience_id' => $experience->id,
                'slot_id' => $slot->id,
                'linked_short_stay_booking_id' => $linkedStayId,
                'guest_user_id' => $guest->id,
                'experience_date' => $slot->slot_date,
                'time_slot' => $slot->getFormattedTimeSlot(),
                'participant_count' => $participants,
                'unit_price_etb' => $unitPrice,
                'platform_fee_etb' => $platformFee,
                'tax_amount_etb' => $taxAmount,
                'total_amount_etb' => $totalAmount,
                'currency' => 'ETB',
                'status' => 'pending_payment',
                'payment_status' => 'unpaid',
                'hold_expires_at' => now()->addMinutes(15),
            ]);
        });
    }
}
