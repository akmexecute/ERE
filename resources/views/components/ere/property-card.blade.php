@props([
    'property' => null,
    'listing' => null,
    'title' => null,
    'price' => null,
    'currency' => 'ETB',
    'period' => null,
    'imageUrl' => null,
    'location' => null,
    'code' => null,
    'badge' => null,
    'badgeVariant' => 'white',
    'bedrooms' => null,
    'bathrooms' => null,
    'areaSqm' => null,
    'url' => '#',
    'verificationLevel' => null,
    'featured' => false,
])

@php
    // If a Listing model is passed, resolve property and listing attributes
    if ($listing) {
        $property = $property ?? $listing->property;
        $price = $price ?? $listing->price_etb;
        if ($url === '#') {
            $url = \Illuminate\Support\Facades\Route::has('listings.show') && $listing->slug
                ? route('listings.show', $listing->slug)
                : url("/listings/{$listing->slug}");
        }
        if (! $badge) {
            $badge = match (strtoupper((string) $listing->transaction_mode)) {
                'BUY' => 'For Sale',
                'RENT' => 'For Rent',
                'LEASE' => 'For Lease',
                'STAY' => 'Short Stay',
                default => 'Available',
            };
            $badgeVariant = match (strtoupper((string) $listing->transaction_mode)) {
                'BUY' => 'gold',
                'RENT' => 'dark',
                'STAY' => 'glass',
                default => 'white',
            };
        }
    }

    // If a Property model is passed, resolve attributes seamlessly
    if ($property) {
        $locale = app()->getLocale();
        $title = $title ?? ($property->{"title_{$locale}"} ?? $property->title_en ?? $property->title ?? 'Untitled Property');
        $price = $price ?? ($property->price ?? $property->activeListing?->price ?? 0);
        $currency = $currency ?? ($property->currency ?? $property->activeListing?->currency ?? 'ETB');
        $code = $code ?? ($property->property_code ?? null);
        if ($url === '#') {
            if (\Illuminate\Support\Facades\Route::has('listings.show') && ($property->slug ?? $property->uuid ?? null)) {
                $url = route('listings.show', $property->slug ?? $property->uuid);
            } elseif (\Illuminate\Support\Facades\Route::has('marketplace.properties.show') && ($property->uuid ?? null)) {
                $url = route('marketplace.properties.show', $property->uuid);
            } else {
                $url = '#';
            }
        }
        $location = $location ?? ($property->subcity?->name_en
            ? "{$property->subcity->name_en}, " . ($property->city?->name_en ?? 'Addis Ababa')
            : ($property->city?->name_en ?? $property->address_line ?? 'Addis Ababa, Ethiopia'));
        $bedrooms = $bedrooms ?? ($property->bedrooms ?? null);
        $bathrooms = $bathrooms ?? ($property->bathrooms ?? null);
        $rawArea = $property->land_area_sqm ?: $property->building_area_sqm ?: $property->built_up_area_sqm ?: $property->plot_area_sqm ?: null;
        $areaSqm = $areaSqm ?? ($rawArea ? (int) (float) $rawArea : null);
        $verificationLevel = $verificationLevel ?? ($property->verification_level ?? null);
        
        if (! $imageUrl) {
            $imageUrl = $property->featured_image_url ?? $property->primaryMedia?->url ?? null;
            if (! $imageUrl && $property->relationLoaded('images') && $property->images->isNotEmpty()) {
                $cover = $property->images->firstWhere('is_cover', true) ?? $property->images->first();
                if ($cover) {
                    $imageUrl = asset('storage/' . $cover->original_sanitized_path);
                }
            }
        }

        if (! $badge) {
            $type = $property->activeListing?->listing_type ?? $property->listing_type ?? null;
            $badge = match ($type) {
                'rent' => 'For Rent',
                'buy', 'sale' => 'For Buy',
                'lease' => 'For Lease',
                default => null,
            };
        }
    }
@endphp

<article {{ $attributes->merge(['class' => 'ere-card-themed haven-card haven-card-hover group flex flex-col p-3.5 overflow-hidden']) }}>
    <!-- Image Media Container with Rounded Architectural Corners -->
    <div class="relative w-full aspect-[4/3] bg-[var(--surface-2)] overflow-hidden rounded-[18px]">
        @if($imageUrl)
            <img
                src="{{ $imageUrl }}"
                alt="{{ $title }}"
                loading="lazy"
                class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-105"
            >
        @else
            <div class="w-full h-full flex flex-col items-center justify-center text-[var(--muted)]/50 bg-[var(--surface-2)]">
                <svg class="h-12 w-12 stroke-[1.2]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" />
                </svg>
                <span class="text-xs text-ere-muted mt-2 font-medium">ERE Showcase</span>
            </div>
        @endif

        <!-- Floating Badges Overlay (Top-Left & Top-Right) -->
        <div class="absolute top-3 inset-x-3 flex items-center justify-between gap-2 pointer-events-none">
            @if($badge)
                <span class="pointer-events-auto shadow-sm">
                    <x-ere.badge :variant="$badgeVariant" size="sm" rounded="pill">
                        {{ $badge }}
                    </x-ere.badge>
                </span>
            @else
                <span></span>
            @endif

            <div class="flex items-center gap-1.5 pointer-events-auto">
                @if($verificationLevel !== null && $verificationLevel >= 1)
                    <x-verification.badge :level="$verificationLevel" />
                @endif
                <!-- Circular Favorite / Save Button -->
                <button
                    type="button"
                    class="w-8 h-8 rounded-full bg-[var(--surface)]/90 backdrop-blur-md border border-[var(--line)] text-[var(--muted)] hover:text-rose-600 hover:bg-[var(--surface)] flex items-center justify-center transition shadow-xs cursor-pointer"
                    aria-label="Save property"
                    onclick="event.preventDefault();"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4.318 6.318a4.5 4.5 0 000 6.364L12 20.364l7.682-7.682a4.5 4.5 0 00-6.364-6.364L12 7.636l-1.318-1.318a4.5 4.5 0 00-6.364 0z"/>
                    </svg>
                </button>
            </div>
        </div>

        <!-- Bottom Tag Overlay if Code exists -->
        @if($code)
            <div class="absolute bottom-2 left-2.5 pointer-events-none">
                <span class="px-2 py-0.5 rounded-full bg-black/60 backdrop-blur-md text-[10px] font-mono font-medium text-white tracking-wider uppercase border border-white/10">{{ $code }}</span>
            </div>
        @endif
    </div>

    <!-- Content Block -->
    <div class="p-3 sm:p-4 pt-3 flex flex-col flex-1 justify-between gap-3">
        <div>
            <!-- Title & Location -->
            <h3 class="ere-h4 ere-card-title text-base sm:text-lg font-bold text-[var(--ink)] line-clamp-1 group-hover:text-[var(--accent)] transition-colors">
                <a href="{{ $url }}" class="focus:outline-none focus:underline">
                    {{ $title }}
                </a>
            </h3>

            @if($location)
                <p class="mt-1 text-xs text-[var(--muted)] ere-card-text line-clamp-1 flex items-center gap-1">
                    <svg class="h-3.5 w-3.5 shrink-0 text-[var(--accent)] opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span>{{ $location }}</span>
                </p>
            @endif
        </div>

        <!-- Specifications Row -->
        @if($bedrooms !== null || $bathrooms !== null || $areaSqm !== null)
            <div class="pt-2.5 border-t border-[var(--line)] flex items-center gap-4 text-xs text-[var(--muted)]">
                @if($bedrooms !== null)
                    <span class="flex items-center gap-1">
                        <strong class="font-semibold text-[var(--ink)]">{{ $bedrooms }}</strong> Beds
                    </span>
                @endif
                @if($bathrooms !== null)
                    <span class="flex items-center gap-1">
                        <strong class="font-semibold text-[var(--ink)]">{{ $bathrooms }}</strong> Baths
                    </span>
                @endif
                @if($areaSqm !== null)
                    <span class="flex items-center gap-1">
                        <strong class="font-semibold text-[var(--ink)]">{{ $areaSqm }}</strong> m²
                    </span>
                @endif
            </div>
        @endif

        <!-- Price & Architectural Action Button Footer -->
        <div class="pt-2.5 border-t border-[var(--line)] flex items-center justify-between gap-2">
            @if($price !== null)
                <x-ere.price-pill
                    :amount="$price"
                    :currency="$currency"
                    :period="$period"
                    variant="canvas"
                    size="sm"
                />
            @else
                <span class="text-xs font-semibold text-[var(--muted)]">Price on Inquiry</span>
            @endif

            <!-- Bottom-right Action with Circular Arrow Button & Accessible Label -->
            <a
                href="{{ $url }}"
                class="group/btn inline-flex items-center gap-2 text-xs font-semibold text-[var(--ink)] hover:text-[var(--accent)] transition-colors"
                aria-label="View {{ $title }}"
            >
                <span class="hidden sm:inline">Details</span>
                <span class="w-9 h-9 sm:w-10 sm:h-10 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] group-hover/btn:bg-[var(--accent)] group-hover/btn:text-[var(--on-accent)] transition-all duration-300 flex items-center justify-center shadow-xs">
                    <svg class="h-3.5 w-3.5 transition-transform group-hover/btn:translate-x-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                    </svg>
                </span>
            </a>
        </div>
    </div>
</article>
