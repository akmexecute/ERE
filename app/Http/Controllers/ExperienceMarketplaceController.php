<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\CMA\Services\CmaThemeManager;
use App\Domains\Experience\Actions\BookExperienceAction;
use App\Domains\Experience\Models\ExperienceBooking;
use App\Domains\Experience\Models\TourismExperience;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final class ExperienceMarketplaceController extends Controller
{
    public function index(Request $request): View
    {
        $query = TourismExperience::query()
            ->where('status', 'published')
            ->with(['host', 'slots' => function ($q) {
                $q->where('slot_status', 'available')
                    ->where('slot_date', '>=', now()->toDateString())
                    ->orderBy('slot_date')
                    ->orderBy('start_time');
            }]);

        if ($request->filled('category')) {
            $query->where('category', $request->query('category'));
        }

        if ($request->filled('city')) {
            $query->where('city', 'ilike', '%'.trim((string) $request->query('city')).'%');
        }

        if ($request->filled('min_price')) {
            $query->where('price_per_person_etb', '>=', (float) $request->query('min_price'));
        }

        if ($request->filled('max_price')) {
            $query->where('price_per_person_etb', '<=', (float) $request->query('max_price'));
        }

        if ($request->filled('q')) {
            $term = '%'.trim((string) $request->query('q')).'%';
            $query->where(function ($sub) use ($term) {
                $sub->where('title_en', 'ilike', $term)
                    ->orWhere('title_am', 'ilike', $term)
                    ->orWhere('title_om', 'ilike', $term)
                    ->orWhere('description_en', 'ilike', $term);
            });
        }

        $experiences = $query->orderByDesc('average_rating')->paginate(12)->withQueryString();

        return view('experiences.index', [
            'experiences' => $experiences,
            'selectedCategory' => $request->query('category'),
            'selectedCity' => $request->query('city'),
            'searchQuery' => $request->query('q'),
        ]);
    }

    public function show(string $slug, CmaThemeManager $themeManager): View
    {
        $experience = TourismExperience::query()
            ->where('slug', $slug)
            ->with(['host', 'slots' => function ($q) {
                $q->where('slot_status', 'available')
                    ->where('slot_date', '>=', now()->toDateString())
                    ->orderBy('slot_date')
                    ->orderBy('start_time');
            }])
            ->firstOrFail();

        return view('experiences.show', [
            'experience' => $experience,
            'cmaBrand' => $themeManager->resolveBrand(),
        ]);
    }

    public function book(Request $request, TourismExperience $experience, BookExperienceAction $action): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'idempotency_key' => 'required|string|max:128',
            'slot_id' => 'required|integer',
            'participant_count' => 'required|integer|min:1',
            'linked_short_stay_booking_id' => 'nullable|integer',
        ]);

        $booking = $action->execute($user, array_merge($validated, [
            'experience_id' => $experience->id,
        ]));

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'booking' => $booking,
                'message' => 'Experience booking placed successfully.',
            ]);
        }

        return redirect()->route('experiences.booking.show', $booking->booking_code)
            ->with('success', 'Experience reserved! Please proceed with payment confirmation.');
    }

    public function showBooking(string $bookingCode, Request $request): View
    {
        $booking = ExperienceBooking::query()
            ->where('booking_code', $bookingCode)
            ->with(['experience.host', 'slot', 'guest'])
            ->firstOrFail();

        $user = $request->user();
        if ($user && $booking->guest_user_id !== $user->id && ! $user->hasRole('super_admin')) {
            abort(403);
        }

        return view('experiences.booking-confirmation', [
            'booking' => $booking,
        ]);
    }
}
