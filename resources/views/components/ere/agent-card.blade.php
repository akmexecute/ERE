@props([
    'agent' => null,
    'user' => null,
    'company' => null,
    'name' => null,
    'agentCode' => null,
    'licenseNumber' => null,
    'specialization' => null,
    'yearsExperience' => null,
    'averageRating' => null,
    'reviewsCount' => null,
    'activeListingsCount' => null,
    'closedDealsCount' => null,
    'isVerified' => false,
    'url' => null,
])

@php
    if ($agent) {
        $user = $user ?? $agent->user;
        $company = $company ?? $agent->company;
        $name = $name ?? ($user?->name ?? 'Licensed Real Estate Agent');
        $agentCode = $agentCode ?? $agent->agent_code;
        $licenseNumber = $licenseNumber ?? $agent->license_number;
        $specialization = $specialization ?? $agent->specialization;
        $yearsExperience = $yearsExperience ?? $agent->years_experience;
        $averageRating = $averageRating ?? (float) $agent->average_rating;
        $reviewsCount = $reviewsCount ?? (int) $agent->reviews_count;
        $activeListingsCount = $activeListingsCount ?? (int) ($agent->active_listings_count ?? $agent->listings()->where('status', 'published')->count());
        $closedDealsCount = $closedDealsCount ?? (int) $agent->closed_deals_count;
        $isVerified = $isVerified || (bool) $agent->is_verified_agent;
        $url = $url ?? route('agents.show', $agent->agent_code);
    } else {
        $name = $name ?? 'Licensed Agent';
        $agentCode = $agentCode ?? 'AGT-ETH-000000';
        $url = $url ?? '#';
    }

    $specializationLabel = match ($specialization) {
        'luxury_residential' => 'Luxury Residential',
        'commercial_and_offices' => 'Commercial & Offices',
        'land_and_development' => 'Land & Development',
        'short_stays_and_rentals' => 'Short Stays & Rentals',
        default => ucwords(str_replace('_', ' ', (string) ($specialization ?? 'General Real Estate'))),
    };

    $initials = strtoupper(substr($name, 0, 2));
@endphp

<article {{ $attributes->merge(['class' => 'ere-agent-card-themed haven-card haven-card-hover group p-5 flex flex-col justify-between']) }}>
    <div>
        <!-- Top Row: Avatar & Status -->
        <div class="flex items-start justify-between gap-3">
            <div class="relative shrink-0">
                <div class="w-14 h-14 rounded-[16px] bg-[var(--accent-soft)] text-[var(--accent)] font-bold text-lg flex items-center justify-center shadow-xs border border-[var(--line)]">
                    {{ $initials }}
                </div>
                @if($isVerified)
                    <span class="absolute -bottom-1 -right-1 w-5 h-5 rounded-full bg-[var(--accent)] text-[var(--on-accent)] flex items-center justify-center shadow-xs" title="Verified Agent — Proclamation No. 1357/2024">
                        <x-ere.icon name="check" />
                    </span>
                @endif
            </div>

            <div class="flex flex-col items-end gap-1">
                <span class="px-2.5 py-0.5 rounded-full bg-[var(--surface-2)] text-[var(--muted)] font-mono text-[10px] font-semibold tracking-wider border border-[var(--line)]">
                    {{ $agentCode }}
                </span>
                @if($isVerified)
                    <span class="haven-pill text-[10px] py-0.5 px-2.5">
                        Procl. 1357/2024 Verified
                    </span>
                @endif
            </div>
        </div>

        <!-- Name & Company Affiliation -->
        <div class="mt-4 space-y-1">
            <h3 class="ere-h4 ere-agent-title text-base sm:text-lg font-bold text-[var(--ink)] group-hover:text-[var(--accent)] transition-colors line-clamp-1">
                <a href="{{ $url }}" class="focus:outline-none focus:underline">
                    {{ $name }}
                </a>
            </h3>

            @if($company)
                <p class="text-xs text-[var(--muted)] truncate flex items-center gap-1">
                    <x-ere.icon name="building-2" />
                    <span>{{ $company->trade_name ?: $company->legal_name }}</span>
                </p>
            @endif

            <div class="pt-1 flex flex-wrap items-center gap-1.5">
                <span class="haven-pill-neutral text-[11px] py-0.5 px-2.5">
                    {{ $specializationLabel }}
                </span>
                @if($yearsExperience)
                    <span class="haven-pill-neutral text-[11px] py-0.5 px-2.5">
                        {{ $yearsExperience }}y Exp.
                    </span>
                @endif
            </div>
        </div>
    </div>

    <!-- Bottom Strip: Metrics & Action -->
    <div class="mt-5 pt-4 border-t border-[var(--line)]">
        <div class="grid grid-cols-3 gap-2 text-center text-xs pb-3.5">
            <div class="p-2 rounded-[12px] bg-[var(--surface-2)] border border-[var(--line)]">
                <span class="text-[10px] text-[var(--muted)] block">Rating</span>
                <span class="font-bold text-[var(--ink)] flex items-center justify-center gap-1">
                    {{ number_format((float) ($averageRating ?: 5.0), 1) }}
                    <x-ere.icon name="star" :filled="true" class="text-amber-500" />
                </span>
            </div>
            <div class="p-2 rounded-[12px] bg-[var(--surface-2)] border border-[var(--line)]">
                <span class="text-[10px] text-[var(--muted)] block">Listings</span>
                <span class="font-bold text-[var(--ink)]">{{ $activeListingsCount }}</span>
            </div>
            <div class="p-2 rounded-[12px] bg-[var(--surface-2)] border border-[var(--line)]">
                <span class="text-[10px] text-[var(--muted)] block">Deals</span>
                <span class="font-bold text-[var(--ink)]">{{ $closedDealsCount }}</span>
            </div>
        </div>

        <a href="{{ $url }}" class="btn btn-primary small w-full justify-center">
            {{ __('View Agent Profile') }} →
        </a>
    </div>
</article>

