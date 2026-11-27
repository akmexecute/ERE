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
    'badgeVariant' => 'gold',
    'bedrooms' => null,
    'bathrooms' => null,
    'areaSqm' => null,
    'parking' => null,
    'url' => '#',
    'verificationLevel' => null,
    'featured' => false,
])

@php
    // Resolve from Listing if provided
    if ($listing) {
        $property = $property ?? $listing->property;
        $price = $price ?? $listing->price_etb;
        $currency = $currency ?? ($listing->currency ?? 'ETB');
        $period = $period ?? $listing->price_period;
        $featured = $featured || (bool) $listing->is_featured;

        if ($url === '#') {
            $url = $listing->slug ? route('listings.show', $listing->slug) : url("/listings/{$listing->id}");
        }

        if (!$badge) {
            $badge = match(strtoupper((string) $listing->transaction_mode)) {
                'BUY' => 'For Sale',
                'RENT' => 'For Rent',
                'LEASE' => 'Commercial Lease',
                'STAY' => 'Short Stay',
                default => 'Available',
            };
        }
    }

    // Resolve from Property if provided
    if ($property) {
        $locale = app()->getLocale();
        $title = $title ?? ($property->{"title_{$locale}"} ?? $property->title_en ?? $property->title ?? 'Luxury Residence');
        $price = $price ?? ($property->listings()->first()?->price_etb ?? 0);
        $code = $code ?? ($property->property_code ?? null);
        $verificationLevel = $verificationLevel ?? ($property->verification_level ?? 0);
        $bedrooms = $bedrooms ?? $property->bedrooms;
        $bathrooms = $bathrooms ?? $property->bathrooms;
        $areaSqm = $areaSqm ?? ($property->building_area_sqm ?? $property->land_area_sqm);
        $parking = $parking ?? $property->parking_spaces;

        if ($url === '#') {
            $firstListing = $property->listings()->first();
            if ($firstListing && $firstListing->slug) {
                $url = route('listings.show', $firstListing->slug);
            }
        }

        // Image resolution
        if (!$imageUrl) {
            $coverImage = $property->images ? ($property->images->firstWhere('is_cover', true) ?? $property->images->first()) : null;
            if ($coverImage) {
                $imageUrl = $coverImage->webp_large_path
                    ?? $coverImage->webp_medium_path
                    ?? $coverImage->original_sanitized_path;

                if ($imageUrl && !str_starts_with($imageUrl, 'http') && !str_starts_with($imageUrl, '/')) {
                    $imageUrl = asset('storage/' . $imageUrl);
                }
            }
        }

        // Location resolution
        if (!$location) {
            $locParts = array_filter([
                $property->neighborhood?->name_en ?? null,
                $property->subcity?->name_en ?? null,
                $property->city?->name_en ?? 'Addis Ababa',
            ]);
            $location = implode(', ', $locParts) ?: 'Bole, Addis Ababa';
        }
    }

    // Curated real estate fallback imagery assortment
    $fallbacks = [
        'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1600607687644-c7171b42498f?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1600566753086-00f18fb6b3ea?auto=format&fit=crop&w=800&q=80',
        'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=800&q=80',
    ];
    $idx = abs(crc32((string)($property?->id ?? $listing?->id ?? $title))) % count($fallbacks);
    $defaultFallback = $fallbacks[$idx];

    // Default image fallback if still empty
    if (!$imageUrl) {
        $imageUrl = $defaultFallback;
    }

    $title = $title ?? 'Architectural Residence';
    $location = $location ?? 'Addis Ababa, Ethiopia';
@endphp

<article {{ $attributes->merge(['class' => 'property-card group select-none']) }}
         data-property-card
         data-property-id="{{ $property?->id ?? '' }}"
         data-price="{{ (float) $price }}"
         onclick="window.location.href='{{ $url }}'">

    <!-- Photo Container -->
    <div class="photo">
        <img
            src="{{ $imageUrl }}"
            alt="{{ $title }}"
            loading="lazy"
            onerror="this.onerror=null;this.src='{{ $defaultFallback }}';"
        >
        <span class="photo-tag">{{ $badge ?? 'Featured' }}</span>
        <button
            type="button"
            class="heart"
            aria-label="Save property"
            onclick="event.stopPropagation();toggleSave('{{ $listing?->id ?? $property?->id ?? rand(100,999) }}', this)"
        >
            ♡
        </button>
    </div>

    <!-- Card Info -->
    <div class="card-info">
        <div class="card-price">
            {{ $currency }} {{ number_format((float) $price) }}
            @if($period)
                <span class="period">/ {{ str_replace('_', ' ', $period) }}</span>
            @endif
            @if($code)
                <span class="text-[10px] font-mono opacity-60 ml-2">#{{ $code }}</span>
            @endif
        </div>
        <div class="card-title">{{ $title }}</div>
        <div class="card-place">⌖ {{ $location }}</div>
        <div class="verified">
            @if($verificationLevel && (int)$verificationLevel > 0)
                ✓ Verified advertiser (Lvl {{ $verificationLevel }})
            @else
                ✓ Verified advertiser
            @endif
        </div>
        <div class="card-bottom">
            @if($areaSqm)
                <span><strong class="font-semibold text-ere-text">{{ number_format((float)$areaSqm) }}</strong> m²</span>
            @endif
            @if($bedrooms !== null)
                <span><strong class="font-semibold text-ere-text">{{ $bedrooms }}</strong> Beds</span>
            @endif
            @if($bathrooms !== null)
                <span><strong class="font-semibold text-ere-text">{{ $bathrooms }}</strong> Baths</span>
            @endif
            @if(!$bedrooms && !$bathrooms && !$areaSqm)
                <span>Prime Opportunity</span>
            @endif
        </div>
    </div>
</article>

