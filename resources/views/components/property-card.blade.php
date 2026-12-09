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
                'BUY', 'SALE', 'FOR_SALE' => 'For Sale',
                'INVESTMENT' => 'Investment',
                'RENT' => 'For Rent',
                'LEASE' => 'Commercial Lease',
                'STAY' => 'Short Stay',
                default => 'Available',
            };
        }
        $cardCategoryCode = strtoupper((string) ($listing->property?->category?->code ?? $property?->category?->code ?? ''));
        $cardPropStatus = $property?->status instanceof \App\Domains\Property\Enums\PropertyStatus
            ? $property->status->value
            : (string) ($property?->status ?? 'available');
        $cardHold = $property?->relationLoaded('activeInventoryHolds')
            ? $property->activeInventoryHolds->first()
            : null;
        $viewerId = auth()->id();
        $isBlockedByOther = ($cardPropStatus === 'sold')
            || ($cardPropStatus === 'reserved' && (! $cardHold || (int) $cardHold->customer_user_id !== (int) $viewerId))
            || ($cardHold && (int) $cardHold->customer_user_id !== (int) $viewerId);

        if ($cardPropStatus === 'sold') {
            $badge = 'Sold';
        } elseif ($cardHold && (int) $cardHold->customer_user_id !== (int) $viewerId) {
            $badge = $cardHold->hold_status === \App\Domains\Inventory\Enums\InventoryHoldStatus::Occupied
                ? ($cardHold->end_date ? 'Occupied · ' . $cardHold->end_date->format('M Y') : 'Occupied')
                : ($cardHold->hold_status === \App\Domains\Inventory\Enums\InventoryHoldStatus::Reserved ? 'Reserved' : 'Held in Checkout');
        } elseif (in_array($cardPropStatus, ['reserved', 'leased', 'rented', 'occupied'], true)) {
            $badge = ucfirst($cardPropStatus);
        }

        $actionCta = $isBlockedByOther
            ? ($cardHold?->hold_status === \App\Domains\Inventory\Enums\InventoryHoldStatus::Occupied ? 'Check Future Dates' : null)
            : match (strtoupper((string) $listing->transaction_mode)) {
                'BUY', 'SALE', 'FOR_SALE', 'INVESTMENT' => $cardCategoryCode === 'LND' ? 'Apply / Buy Land' : 'Apply / Buy',
                'RENT' => 'Apply to Rent',
                'LEASE' => 'Lease / Apply',
                'STAY' => 'Book Stay',
                default => null,
            };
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

@php
    $isRentBadge = $listing && strtoupper((string) $listing->transaction_mode) === 'RENT';
@endphp

<article {{ $attributes->merge(['class' => 'property-card group select-none']) }}
         data-property-card
         data-property-id="{{ $property?->id ?? '' }}"
         data-cat="{{ strtolower((string) ($property?->propertyType?->slug ?? $property?->category?->code ?? 'residence')) }}"
         data-mode="{{ strtolower((string) ($listing?->transaction_mode ?? 'sale')) }}"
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
        <span class="photo-tag {{ $isRentBadge ? 'rent' : '' }}">{{ $badge ?? 'Featured' }}</span>
        <button
            type="button"
            class="heart"
            data-save-id="{{ $listing?->id ?? $property?->id ?? '' }}"
            aria-label="Save property"
            onclick="event.stopPropagation();toggleSave('{{ $listing?->id ?? $property?->id ?? rand(100,999) }}', this)"
        >
            <svg viewBox="0 0 24 24" class="w-[18px] h-[18px]" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round">
                <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 1 0-7.8 7.8l1 1.1L12 21.2l7.8-7.7 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>
            </svg>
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
                <span class="text-[10px] font-mono font-medium text-[var(--muted)] ml-1.5">#{{ $code }}</span>
            @endif
        </div>
        <div class="card-title line-clamp-1">{{ $title }}</div>
        <div class="card-place">
            <svg class="w-3.5 h-3.5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/>
            </svg>
            <span class="truncate">{{ $location }}</span>
        </div>
        <div class="verified">
            @if($verificationLevel && (int)$verificationLevel > 0)
                ✓ Verified advertiser (Lvl {{ $verificationLevel }})
            @else
                ✓ Verified advertiser
            @endif
        </div>
        <div class="card-bottom items-center justify-between flex-wrap">
            <div class="flex items-center gap-3.5 flex-wrap">
                @if($bedrooms !== null)
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-[var(--muted)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M3 18v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6M3 18h18M7 10V7a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1v3"/></svg>
                        <strong class="font-semibold text-[var(--ink)]">{{ $bedrooms }}</strong> Beds
                    </span>
                @endif
                @if($bathrooms !== null)
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-[var(--muted)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16v3a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4v-3z"/><path d="M7 12V6.5A2.5 2.5 0 0 1 12 6"/></svg>
                        <strong class="font-semibold text-[var(--ink)]">{{ $bathrooms }}</strong> Baths
                    </span>
                @endif
                @if($areaSqm)
                    <span class="inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5 text-[var(--muted)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2.5"/><path d="M9 3v6H3M15 21v-6h6"/></svg>
                        <strong class="font-semibold text-[var(--ink)]">{{ number_format((float)$areaSqm) }}</strong> m²
                    </span>
                @endif
                @if(!$bedrooms && !$bathrooms && !$areaSqm)
                    <span>Prime Opportunity</span>
                @endif
            </div>
            @if(!empty($actionCta))
                <a href="{{ $url }}#listing-actions" onclick="event.stopPropagation()" class="font-semibold text-[var(--accent)] hover:underline whitespace-nowrap">
                    {{ $actionCta }} &rarr;
                </a>
            @endif
        </div>
    </div>
</article>

