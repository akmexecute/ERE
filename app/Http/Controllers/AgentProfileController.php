<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Agency\Actions\VerifyAgentProfileAction;
use App\Domains\Agency\Models\AgentProfile;
use App\Domains\Agency\Services\AgentPerformanceMetricsCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AgentProfileController extends Controller
{
    public function __construct(
        protected AgentPerformanceMetricsCalculator $metricsCalculator,
        protected VerifyAgentProfileAction $verifyAction
    ) {}

    /**
     * Display directory of licensed real estate agents.
     */
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('search', ''));
        $specialization = $request->input('specialization');
        $verifiedOnly = $request->boolean('verified_only');
        $sort = $request->input('sort', 'rating');

        $filters = [
            'search' => $search,
            'specialization' => $specialization,
            'verified_only' => $verifiedOnly,
            'sort' => $sort,
        ];

        $query = AgentProfile::query()
            ->with(['user', 'company', 'branch', 'serviceLocations', 'listings']);

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('agent_code', 'like', "%{$search}%")
                    ->orWhere('license_number', 'like', "%{$search}%")
                    ->orWhereHas('user', function ($uq) use ($search): void {
                        $uq->where('name', 'like', "%{$search}%");
                    });
            });
        }

        if ($specialization) {
            $query->where('specialization', $specialization);
        }

        if ($verifiedOnly) {
            $query->where('is_verified_agent', true);
        }

        match ($sort) {
            'deals' => $query->orderByDesc('closed_deals_count'),
            'listings' => $query->orderByDesc('active_listings_count'),
            'newest' => $query->orderByDesc('id'),
            default => $query->orderByDesc('average_rating')->orderByDesc('is_verified_agent'),
        };

        $agents = $query->paginate(12)->withQueryString();

        $specializations = [
            'residential' => 'Residential Sales & Leasing',
            'luxury_residential' => 'Luxury Residential & Villas',
            'commercial' => 'Commercial & Office Leasing',
            'industrial' => 'Industrial & Warehouses',
            'land' => 'Land & Development Plots',
            'property_management' => 'Property Management',
        ];

        return view('agents.index', [
            'agents' => $agents,
            'filters' => $filters,
            'specializations' => $specializations,
        ]);
    }

    /**
     * Display public agent profile.
     */
    public function show(string $code): View
    {
        $profile = AgentProfile::query()
            ->where('agent_code', $code)
            ->orWhere('id', is_numeric($code) ? (int) $code : 0)
            ->with(['user', 'company', 'branch', 'serviceLocations', 'listings.property'])
            ->firstOrFail();

        // Ensure metrics are up to date
        $this->metricsCalculator->recalculate($profile);

        return view('agents.show', [
            'agent' => $profile,
            'user' => $profile->user,
            'company' => $profile->company,
            'branch' => $profile->branch,
            'locations' => $profile->serviceLocations,
            'listings' => $profile->listings()->where('status', 'published')->latest()->take(6)->get(),
        ]);
    }

    /**
     * Verify an agent profile (restricted to authorized platform staff).
     */
    public function verify(Request $request, string $code): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user, 401);

        $profile = AgentProfile::query()
            ->where('agent_code', $code)
            ->firstOrFail();

        $this->verifyAction->execute(
            actor: $user,
            profile: $profile,
            notes: $request->input('notes')
        );

        return back()->with('success', "Agent {$profile->agent_code} has been successfully verified under Proclamation No. 1357/2024.");
    }
}
