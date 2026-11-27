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

<article {{ $attributes->merge(['class' => 'ere-company-card-themed group bg-white rounded-[22px] border border-ere-border p-5 flex flex-col justify-between transition-all duration-300 hover:border-ere-gold hover:shadow-xl']) }}>
    <div>
        <!-- Top Row: Logo / Monogram & Type Badge -->
        <div class="flex items-start justify-between gap-3">
            <div class="relative shrink-0">
                @if($logo)
                    <img src="{{ $logo }}" alt="{{ $name }}" class="w-14 h-14 rounded-[14px] object-cover border border-slate-200">
                @else
                    <div
                        class="w-14 h-14 rounded-[14px] bg-ere-black text-white font-display font-bold text-lg flex items-center justify-center shadow-xs border border-slate-800"
                        @if($accentColor) style="border-bottom: 3px solid {{ $accentColor }};" @endif
                    >
                        {{ $initials }}
                    </div>
                @endif

                @if($isVerified)
                    <span class="absolute -bottom-1 -right-1 w-5 h-5 rounded-full bg-emerald-500 text-white flex items-center justify-center text-[11px] shadow-xs" title="Verified Corporate Entity">
                        ✓
                    </span>
                @endif
            </div>

            <div class="flex flex-col items-end gap-1">
                <span class="px-2.5 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold uppercase tracking-wider">
                    {{ $typeLabel }}
                </span>
                @if($isVerified)
                    <span class="inline-flex items-center gap-1 text-[10px] font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
                        Verified Partner
                    </span>
                @endif
            </div>
        </div>

        <!-- Name & Headquarters -->
        <div class="mt-4 space-y-1">
            <h3 class="ere-h4 ere-company-title text-base sm:text-lg font-bold text-ere-black group-hover:text-[#315c50] transition-colors line-clamp-1">
                <a href="{{ $url }}" class="focus:outline-none focus:underline">
                    {{ $name }}
                </a>
            </h3>

            @if($city)
                <p class="text-xs text-ere-muted truncate flex items-center gap-1">
                    <span>📍</span>
                    <span>{{ $city }}</span>
                </p>
            @endif

            @if(!empty($company?->description_en))
                <p class="text-xs text-ere-muted line-clamp-2 pt-1">
                    {{ $company->description_en }}
                </p>
            @endif
        </div>
    </div>

    <!-- Bottom Strip: Metrics & Action -->
    <div class="mt-5 pt-4 border-t border-ere-border">
        <div class="grid grid-cols-3 gap-2 text-center text-xs pb-3.5">
            <div class="p-2 rounded-[10px] bg-ere-canvas/80">
                <span class="text-[10px] text-ere-muted block">Listings</span>
                <span class="font-bold text-ere-black">{{ $activeListingsCount }}</span>
            </div>
            <div class="p-2 rounded-[10px] bg-ere-canvas/80">
                <span class="text-[10px] text-ere-muted block">Agents</span>
                <span class="font-bold text-ere-black">{{ $agentsCount }}</span>
            </div>
            <div class="p-2 rounded-[10px] bg-ere-canvas/80">
                <span class="text-[10px] text-ere-muted block">Branches</span>
                <span class="font-bold text-ere-black">{{ $branchesCount }}</span>
            </div>
        </div>

        <x-ere.button :href="$url" variant="dark" size="sm" class="w-full">
            {{ __('View Organization') }}
        </x-ere.button>
    </div>
</article>

