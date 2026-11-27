<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\ProfessionalServices\Actions\BookProfessionalServiceAction;
use App\Domains\ProfessionalServices\Actions\RegisterProfessionalProfileAction;
use App\Domains\ProfessionalServices\Models\ProfessionalProfile;
use App\Domains\ProfessionalServices\Models\ProfessionalServiceBooking;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

final class ProfessionalMarketplaceController extends Controller
{
    public function index(Request $request): View
    {
        $query = ProfessionalProfile::query()
            ->where('profile_status', 'active')
            ->with(['user', 'company']);

        if ($request->filled('profession')) {
            $query->where('profession_type', $request->query('profession'));
        }

        if ($request->filled('city')) {
            $query->where('primary_city', 'ilike', '%'.trim((string) $request->query('city')).'%');
        }

        if ($request->filled('verified_only')) {
            $query->where('license_verification_status', 'verified');
        }

        if ($request->filled('q')) {
            $term = '%'.trim((string) $request->query('q')).'%';
            $query->whereHas('user', function ($sub) use ($term) {
                $sub->where('name', 'ilike', $term);
            });
        }

        $professionals = $query->orderByDesc('average_rating')
            ->orderByDesc('completed_jobs_count')
            ->paginate(12)
            ->withQueryString();

        return view('professionals.index', [
            'professionals' => $professionals,
            'selectedProfession' => $request->query('profession'),
            'selectedCity' => $request->query('city'),
            'verifiedOnly' => $request->boolean('verified_only'),
            'searchQuery' => $request->query('q'),
        ]);
    }

    public function show(string $code): View
    {
        $profile = ProfessionalProfile::query()
            ->where('professional_code', $code)
            ->with(['user', 'company'])
            ->firstOrFail();

        return view('professionals.show', [
            'profile' => $profile,
            'scopes' => ProfessionalServiceBooking::SCOPES,
        ]);
    }

    public function register(): View
    {
        return view('professionals.register', [
            'professions' => ProfessionalProfile::PROFESSIONS,
        ]);
    }

    public function storeRegister(Request $request, RegisterProfessionalProfileAction $action): Response
    {
        $validated = $request->validate([
            'profession_type' => 'required|string',
            'license_number' => 'nullable|string|max:128',
            'licensing_authority' => 'nullable|string|max:255',
            'license_issue_date' => 'nullable|date',
            'license_expiry_date' => 'nullable|date',
            'primary_city' => 'required|string|max:100',
            'bio_en' => 'nullable|string',
            'bio_am' => 'nullable|string',
            'bio_om' => 'nullable|string',
            'starting_fee_etb' => 'nullable|numeric|min:0',
            'estimated_turnaround_days' => 'nullable|integer|min:1',
        ]);

        $profile = $action->execute($request->user(), $validated);

        return redirect()->route('professionals.show', $profile->professional_code)
            ->with('success', 'Professional profile registered! Pending licence verification.');
    }

    public function book(Request $request, ProfessionalProfile $profile, BookProfessionalServiceAction $action): Response
    {
        $user = $request->user();
        if (! $user) {
            return redirect()->route('login');
        }

        $validated = $request->validate([
            'service_scope' => 'required|string',
            'requested_date' => 'required|date|after_or_equal:today',
            'agreed_fee_etb' => 'nullable|numeric|min:0',
            'client_instructions' => 'nullable|string',
            'property_id' => 'nullable|integer',
        ]);

        $booking = $action->execute($user, array_merge($validated, [
            'professional_profile_id' => $profile->id,
        ]));

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'booking' => $booking,
                'message' => 'Service booking requested successfully.',
            ]);
        }

        return redirect()->route('services.bookings.show', $booking->booking_code)
            ->with('success', 'Service booking requested successfully.');
    }
}
