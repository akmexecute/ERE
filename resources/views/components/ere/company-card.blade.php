@props([
    'company' => null,
    'name' => null,
    'slug' => null,
    'logo' => null,
    'type' => null,
    'isVerified' => false,
    'activeListingsCount' => null,
    'branchesCount' => null,
    'agentsCount' => null,
    'city' => null,
    'accentColor' => null,
    'url' => null,
])

@php
    if ($company) {
        $name = $name ?? ($company->trade_name ?: $company->legal_name);
        $slug = $slug ?? ($company->slug ?? $company->id);
        $logo = $logo ?? $company->logo_path;
        $type = $type ?? $company->company_type;
        $isVerified = $isVerified || (bool) $company->is_verified;
        $activeListingsCount = $activeListingsCount ?? (int) ($company->listings_count ?? $company->listings()->where('status', 'published')->count());
        $branchesCount = $branchesCount ?? (int) ($company->branches_count ?? $company->branches()->count());
        $agentsCount = $agentsCount ?? (int) ($company->agent_profiles_count ?? $company->agentProfiles()->count());
        $city = $city ?? $company->city;
        $accentColor = $accentColor ?? $company->brand_accent_color;
        $url = $url ?? route('companies.show', $slug);
    } else {
        $name = $name ?? 'Real Estate Company';
        $url = $url ?? '#';
    }

    $typeLabel = match ($type) {
        'agency' => 'Real Estate Agency',
        'developer' => 'Property Developer',
        'property_management' => 'Property Management',
        default => ucwords(str_replace('_', ' ', (string) ($type ?? 'Enterprise Entity'))),
    };

    $initials = strtoupper(substr($name, 0, 2));
@endphp

<article {{ $attributes->merge(['class' => 'ere-company-card-themed haven-card haven-card-hover group p-5 flex flex-col justify-between']) }}>
    <div>
        <!-- Top Row: Logo / Monogram & Type Badge -->
        <div class="flex items-start justify-between gap-3">
            <div class="relative shrink-0">
                @if($logo)
                    <img src="{{ $logo }}" alt="{{ $name }}" class="w-14 h-14 rounded-[16px] object-cover border border-[var(--line)]">
                @else
                    <div
                        class="w-14 h-14 rounded-[16px] bg-[var(--accent-soft)] text-[var(--accent)] font-bold text-lg flex items-center justify-center shadow-xs border border-[var(--line)]"
                        @if($accentColor) style="border-bottom: 3px solid {{ $accentColor }};" @endif
                    >
                        {{ $initials }}
                    </div>
                @endif

                @if($isVerified)
                    <span class="absolute -bottom-1 -right-1 w-5 h-5 rounded-full bg-[var(--accent)] text-[var(--on-accent)] flex items-center justify-center shadow-xs" title="Verified Corporate Entity">
                        <x-ere.icon name="check" />
                    </span>
                @endif
            </div>

            <div class="flex flex-col items-end gap-1">
                <span class="haven-pill-neutral text-[10px] uppercase tracking-wider py-0.5 px-2.5">
                    {{ $typeLabel }}
                </span>
                @if($isVerified)
                    <span class="haven-pill text-[10px] py-0.5 px-2.5">
                        Verified Partner
                    </span>
                @endif
            </div>
        </div>

        <!-- Name & Headquarters -->
        <div class="mt-4 space-y-1">
            <h3 class="ere-h4 ere-company-title text-base sm:text-lg font-bold text-[var(--ink)] group-hover:text-[var(--accent)] transition-colors line-clamp-1">
                <a href="{{ $url }}" class="focus:outline-none focus:underline">
                    {{ $name }}
                </a>
            </h3>

            @if($city)
                <p class="text-xs text-[var(--muted)] truncate flex items-center gap-1">
                    <x-ere.icon name="map-pin" />
                    <span>{{ $city }}</span>
                </p>
            @endif

            @if(!empty($company?->description_en))
                <p class="text-xs text-[var(--muted)] line-clamp-2 pt-1">
                    {{ $company->description_en }}
                </p>
            @endif
        </div>
    </div>

    <!-- Bottom Strip: Metrics & Action -->
    <div class="mt-5 pt-4 border-t border-[var(--line)]">
        <div class="grid grid-cols-3 gap-2 text-center text-xs pb-3.5">
            <div class="p-2 rounded-[12px] bg-[var(--surface-2)] border border-[var(--line)]">
                <span class="text-[10px] text-[var(--muted)] block">Listings</span>
                <span class="font-bold text-[var(--ink)]">{{ $activeListingsCount }}</span>
            </div>
            <div class="p-2 rounded-[12px] bg-[var(--surface-2)] border border-[var(--line)]">
                <span class="text-[10px] text-[var(--muted)] block">Agents</span>
                <span class="font-bold text-[var(--ink)]">{{ $agentsCount }}</span>
            </div>
            <div class="p-2 rounded-[12px] bg-[var(--surface-2)] border border-[var(--line)]">
                <span class="text-[10px] text-[var(--muted)] block">Branches</span>
                <span class="font-bold text-[var(--ink)]">{{ $branchesCount }}</span>
            </div>
        </div>

        <a href="{{ $url }}" class="btn btn-primary small w-full justify-center">
            {{ __('View Organization') }} →
        </a>
    </div>
</article>

