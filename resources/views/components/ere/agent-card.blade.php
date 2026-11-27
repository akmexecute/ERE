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

<article {{ $attributes->merge(['class' => 'ere-agent-card-themed group bg-white rounded-[22px] border border-ere-border p-5 flex flex-col justify-between transition-all duration-300 hover:border-ere-gold hover:shadow-xl']) }}>
    <div>
        <!-- Top Row: Avatar & Status -->
        <div class="flex items-start justify-between gap-3">
            <div class="relative shrink-0">
                <div class="w-14 h-14 rounded-[14px] bg-ere-black text-ere-primary font-display font-bold text-lg flex items-center justify-center shadow-xs border border-slate-800">
                    {{ $initials }}
                </div>
                @if($isVerified)
                    <span class="absolute -bottom-1 -right-1 w-5 h-5 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[11px] shadow-xs" title="Verified Agent — Proclamation No. 1357/2024">
                        ✓
                    </span>
                @endif
            </div>

            <div class="flex flex-col items-end gap-1">
                <span class="px-2 py-0.5 rounded-full bg-ere-canvas text-ere-muted font-mono text-[10px] font-semibold tracking-wider border border-ere-fill">
                    {{ $agentCode }}
                </span>
                @if($isVerified)
                    <span class="inline-flex items-center gap-1 text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
                        Procl. 1357/2024 Verified
                    </span>
                @endif
            </div>
        </div>

        <!-- Name & Company Affiliation -->
        <div class="mt-4 space-y-1">
            <h3 class="ere-h4 ere-agent-title text-base sm:text-lg font-bold text-ere-black group-hover:text-[#315c50] transition-colors line-clamp-1">
                <a href="{{ $url }}" class="focus:outline-none focus:underline">
                    {{ $name }}
                </a>
            </h3>

            @if($company)
                <p class="text-xs text-ere-muted truncate flex items-center gap-1">
                    <span>🏢</span>
                    <span>{{ $company->trade_name ?: $company->legal_name }}</span>
                </p>
            @endif

            <div class="pt-1 flex flex-wrap items-center gap-1.5">
                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-800 text-[11px] font-medium">
                    {{ $specializationLabel }}
                </span>
                @if($yearsExperience)
                    <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-600 text-[11px]">
                        {{ $yearsExperience }}y Exp.
                    </span>
                @endif
            </div>
        </div>
    </div>

    <!-- Bottom Strip: Metrics & Action -->
    <div class="mt-5 pt-4 border-t border-ere-border">
        <div class="grid grid-cols-3 gap-2 text-center text-xs pb-3.5">
            <div class="p-2 rounded-[10px] bg-ere-canvas/80">
                <span class="text-[10px] text-ere-muted block">Rating</span>
                <span class="font-bold text-ere-black flex items-center justify-center gap-0.5">
                    {{ number_format((float) ($averageRating ?: 5.0), 1) }}
                    <span class="text-amber-500 text-[10px]">★</span>
                </span>
            </div>
            <div class="p-2 rounded-[10px] bg-ere-canvas/80">
                <span class="text-[10px] text-ere-muted block">Listings</span>
                <span class="font-bold text-ere-black">{{ $activeListingsCount }}</span>
            </div>
            <div class="p-2 rounded-[10px] bg-ere-canvas/80">
                <span class="text-[10px] text-ere-muted block">Deals</span>
                <span class="font-bold text-ere-black">{{ $closedDealsCount }}</span>
            </div>
        </div>

        <x-ere.button :href="$url" variant="dark" size="sm" class="w-full">
            {{ __('View Agent Profile') }}
        </x-ere.button>
    </div>
</article>

