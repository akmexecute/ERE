<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Company\Models\Company;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CompanyPublicController extends Controller
{
    /**
     * Display the public directory of registered and verified real estate companies.
     */
    public function index(Request $request): View
    {
        $query = Company::query()
            ->with(['branches'])
            ->withCount([
                'branches',
                'agentProfiles',
                'listings' => function ($q) {
                    $q->where('status', 'published');
                },
            ]);

        // Search by legal name, trade name, or description
        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $lower = mb_strtolower($search);
            $query->where(function ($q) use ($lower) {
                $q->whereRaw('LOWER(trade_name) LIKE ?', ["%{$lower}%"])
                    ->orWhereRaw('LOWER(legal_name) LIKE ?', ["%{$lower}%"])
                    ->orWhereRaw('LOWER(description_en) LIKE ?', ["%{$lower}%"])
                    ->orWhereRaw('LOWER(city) LIKE ?', ["%{$lower}%"]);
            });
        }

        // Filter by company type
        if ($type = $request->input('type')) {
            $query->where('company_type', $type);
        }

        // Verified-only filter
        if ($request->boolean('verified_only')) {
            $query->where('is_verified', true);
        }

        // Sorting
        $sort = $request->input('sort', 'featured');
        match ($sort) {
            'name' => $query->orderBy('trade_name')->orderBy('legal_name'),
            'agents' => $query->orderByDesc('agent_profiles_count'),
            'listings' => $query->orderByDesc('listings_count'),
            'newest' => $query->latest('id'),
            default => $query->orderByDesc('is_verified')->latest('id'),
        };

        $companies = $query->paginate(12)->withQueryString();

        return view('company.public.index', [
            'companies' => $companies,
            'filters' => [
                'search' => $search,
                'type' => $type,
                'verified_only' => $request->boolean('verified_only'),
                'sort' => $sort,
            ],
            'companyTypes' => [
                'agency' => 'Real Estate Agency',
                'developer' => 'Property Developer',
                'property_management' => 'Property Management',
            ],
        ]);
    }

    /**
     * Display a specific public company profile with branches, agents, and active listings.
     */
    public function show(string $company): View
    {
        $companyModel = Company::query()
            ->where('slug', $company)
            ->orWhere('uuid', $company)
            ->orWhere('id', is_numeric($company) ? (int) $company : 0)
            ->with([
                'branches',
                'agentProfiles.user',
            ])
            ->firstOrFail();

        $listings = $companyModel->listings()
            ->where('status', 'published')
            ->with(['property.images', 'property.city', 'property.subcity'])
            ->latest()
            ->paginate(9)
            ->withQueryString();

        return view('company.public.show', [
            'company' => $companyModel,
            'branches' => $companyModel->branches,
            'agents' => $companyModel->agentProfiles,
            'listings' => $listings,
        ]);
    }
}
