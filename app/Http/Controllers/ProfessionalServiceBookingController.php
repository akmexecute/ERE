<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\ProfessionalServices\Actions\TransitionServiceBookingStatusAction;
use App\Domains\ProfessionalServices\Models\ProfessionalServiceBooking;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final class ProfessionalServiceBookingController extends Controller
{
    public function show(string $code, Request $request): View
    {
        $booking = ProfessionalServiceBooking::query()
            ->where('booking_code', $code)
            ->with(['professionalProfile.user', 'client', 'property', 'deliverableDocument', 'inspectionReport'])
            ->firstOrFail();

        $user = $request->user();
        $isClient = $user && $booking->client_user_id === $user->id;
        $isProf = $user && $booking->professionalProfile && $booking->professionalProfile->user_id === $user->id;
        $isSuperAdmin = $user && method_exists($user, 'hasRole') && $user->hasRole('super_admin');

        if (! $isClient && ! $isProf && ! $isSuperAdmin) {
            abort(403, 'Unauthorized access to service booking.');
        }

        return view('services.bookings.show', [
            'booking' => $booking,
            'isClient' => $isClient,
            'isProfessional' => $isProf,
        ]);
    }

    public function transitionStatus(
        Request $request,
        ProfessionalServiceBooking $booking,
        TransitionServiceBookingStatusAction $action
    ): Response {
        $validated = $request->validate([
            'status' => 'required|string',
            'scheduled_site_visit_at' => 'nullable|date',
            'cancellation_reason' => 'nullable|string',
        ]);

        $booking = $action->execute($booking, $request->user(), $validated['status'], $validated);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'status' => $booking->status,
                'message' => "Service booking updated to [{$booking->status}].",
            ]);
        }

        return redirect()->route('services.bookings.show', $booking->booking_code)
            ->with('success', "Service booking updated to [{$booking->status}].");
    }
}
