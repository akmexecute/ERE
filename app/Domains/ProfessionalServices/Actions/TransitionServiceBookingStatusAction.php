<?php

declare(strict_types=1);

namespace App\Domains\ProfessionalServices\Actions;

use App\Domains\ProfessionalServices\Models\ProfessionalServiceBooking;
use App\Domains\User\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;

final readonly class TransitionServiceBookingStatusAction
{
    /**
     * Allowed transition map:
     * - requested -> accepted, cancelled
     * - accepted -> scheduled, cancelled
     * - scheduled -> report_uploaded, completed, cancelled
     * - report_uploaded -> completed, cancelled
     * - completed -> (terminal)
     * - cancelled -> (terminal)
     */
    public const array ALLOWED_TRANSITIONS = [
        'requested' => ['accepted', 'cancelled'],
        'accepted' => ['scheduled', 'cancelled'],
        'scheduled' => ['report_uploaded', 'completed', 'cancelled'],
        'report_uploaded' => ['completed', 'cancelled'],
        'completed' => [],
        'cancelled' => [],
    ];

    public function execute(
        ProfessionalServiceBooking $booking,
        User $actor,
        string $newStatus,
        array $extraData = []
    ): ProfessionalServiceBooking {
        $profile = $booking->professionalProfile;
        $isProfessional = $profile && $profile->user_id === $actor->id;
        $isClient = $booking->client_user_id === $actor->id;
        $isSuperAdmin = method_exists($actor, 'hasRole') && $actor->hasRole('super_admin');

        if (! $isProfessional && ! $isClient && ! $isSuperAdmin) {
            throw new AuthorizationException('You are not authorized to manage this service booking.');
        }

        $currentStatus = $booking->status;
        $allowed = self::ALLOWED_TRANSITIONS[$currentStatus] ?? [];

        if (! in_array($newStatus, $allowed, true)) {
            throw ValidationException::withMessages([
                'status' => ["Cannot transition booking from [{$currentStatus}] to [{$newStatus}]."],
            ]);
        }

        // Role-based transition permissions
        if (in_array($newStatus, ['accepted', 'scheduled', 'report_uploaded'], true) && ! $isProfessional && ! $isSuperAdmin) {
            throw new AuthorizationException("Only the assigned professional can transition booking to [{$newStatus}].");
        }

        if ($newStatus === 'completed' && ! $isClient && ! $isSuperAdmin && ! $isProfessional) {
            throw new AuthorizationException('Unauthorized to complete booking.');
        }

        // Section 4.5: A client cannot mark a professional service complete before a deliverable exists when required
        if ($newStatus === 'completed' && empty($booking->deliverable_document_id) && ! $booking->inspectionReport()->exists()) {
            throw ValidationException::withMessages([
                'deliverable' => ['Cannot complete service booking: deliverable report document has not been uploaded yet.'],
            ]);
        }

        $update = ['status' => $newStatus];

        if ($newStatus === 'scheduled' && isset($extraData['scheduled_site_visit_at'])) {
            $update['scheduled_site_visit_at'] = $extraData['scheduled_site_visit_at'];
        }

        if ($newStatus === 'completed') {
            $update['completed_at'] = now();
            // Increment completed jobs on professional profile
            if ($profile) {
                $profile->increment('completed_jobs_count');
            }
        }

        if ($newStatus === 'cancelled' && isset($extraData['cancellation_reason'])) {
            $update['cancellation_reason'] = $extraData['cancellation_reason'];
        }

        $booking->update($update);

        return $booking->fresh();
    }
}
