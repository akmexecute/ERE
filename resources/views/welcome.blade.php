<x-app-layout>
@php
    $locale = app()->getLocale();
    $cmaPage = $homeCmaPage ?? ((\Illuminate\Support\Facades\Schema::hasTable('cma_pages') && \Illuminate\Support\Facades\Schema::hasTable('cma_sections'))
        ? \App\Domains\CMA\Models\CmaPage::query()->where('slug', 'home')->with(['sections' => fn ($q) => $q->orderBy('order_index'), 'sections.media'])->first()
        : null);
    $cmaSections = $cmaPage ? $cmaPage->sections->keyBy('section_key') : collect();
    $isSectionEnabled = fn (string $key): bool => ! isset($cmaSections[$key]) || (bool) $cmaSections[$key]->is_enabled;
    $sectionSetting = fn (string $key, string $prop, $default = null) => isset($cmaSections[$key]) ? $cmaSections[$key]->getSetting($prop, $default) : $default;
    $localizedSetting = function (string $key, string $base, string $fallback) use ($sectionSetting, $locale): string {
        $val = $sectionSetting($key, "{$base}_{$locale}");
        if (! empty($val)) {
            return (string) $val;
        }
        $enVal = $sectionSetting($key, "{$base}_en");
        return ! empty($enVal) ? (string) $enVal : $fallback;
    };

    $resolveSectionMedia = function (string $key, string $settingKey, string $fallbackUrl) use ($cmaSections, $sectionSetting): string {
        $media = $cmaSections[$key]?->media ?? null;
        if ($media && method_exists($media, 'url') && $media->url()) {
            return $media->url();
        }
        $customUrl = $sectionSetting($key, $settingKey);
        return ! empty($customUrl) ? (string) $customUrl : $fallbackUrl;
    };

    $brandName = app(\App\Domains\CMA\Services\CmaThemeManager::class)->resolveBrand()['site_title'] ?: 'EthioProperty';

    $fallbackPhotos = [
        'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1000&q=85',
        'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1000&q=85',
        'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=1000&q=85',
        'https://images.unsplash.com/photo-1600566753086-00f18fb6b3ea?auto=format&fit=crop&w=1000&q=85',
        'https://images.unsplash.com/photo-1600585154526-990dced4db0d?auto=format&fit=crop&w=1000&q=85',
        'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=1000&q=85',
    ];

    $resolveListingImage = function ($listing, int $idx = 0) use ($fallbackPhotos): string {
        $prop = $listing?->property;
        $cover = $prop?->images?->firstWhere('is_cover', true) ?? $prop?->images?->first();
        $raw = $cover?->webp_medium_path ?? $cover?->webp_large_path ?? $cover?->original_sanitized_path ?? null;
        if (! empty($raw)) {
            if (str_starts_with($raw, 'http') || str_starts_with($raw, '/')) {
                return $raw;
            }
            return asset('storage/' . ltrim($raw, '/'));
        }
        return $fallbackPhotos[$idx % count($fallbackPhotos)];
    };

    // Ordered section keys synced cleanly with CMA order_index
    $defaultSequence = [
        'hero',
        'categories',
        'about_split',
        'featured_listings',
        'latest_listings',
        'cities_showcase',
        'marquee_banner',
        'testimonials',
        'agents_directory',
        'commercial_stays',
        'companies_directory',
    ];

    if ($cmaPage && $cmaPage->sections->isNotEmpty()) {
        $cmaOrdered = $cmaPage->sections
            ->sortBy('order_index')
            ->pluck('section_key')
            ->filter(fn ($k) => ! in_array($k, ['search_capsule', 'statistics', 'cta_footer'], true))
            ->values()
            ->all();
        $orderedSectionKeys = array_values(array_unique(array_merge($cmaOrdered, $defaultSequence)));
    } else {
        $orderedSectionKeys = $defaultSequence;
    }

    // Hero configuration
    $heroBgImg = $resolveSectionMedia('hero', 'hero_image_url', 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1600&q=85');
    $heroOverlayOpacity = (float) ($sectionSetting('hero', 'overlay_opacity', 0.62) ?? 0.62);
    $showTrustPills = (bool) $sectionSetting('hero', 'show_trust_pills', true);

    // Safe translator helper that guards against short words matching lang/<locale>/*.php array groups (e.g. stays.php, projects.php)
    $safeText = static function (string $key, ?string $fallback = null): string {
        $translated = __($key);

        return is_string($translated) ? $translated : ($fallback ?? $key);
    };
    $propertiesWord = $safeText('Properties', 'Properties');

    // Prepare Property Requirement cards (6 Core ERE Modes & Destinations)
    $requirementDestinations = [
        [
            'label' => $safeText('Buy', 'Buy'),
            'url' => url('/search?mode=BUY'),
            'count' => number_format((int) ($modeCounts['BUY'] ?? 0)) . ' ' . $propertiesWord,
            'icon' => 'buy',
        ],
        [
            'label' => $safeText('Rent', 'Rent'),
            'url' => url('/search?mode=RENT'),
            'count' => number_format((int) ($modeCounts['RENT'] ?? 0)) . ' ' . $propertiesWord,
            'icon' => 'rent',
        ],
        [
            'label' => $safeText('Lease', 'Lease'),
            'url' => url('/search?mode=LEASE'),
            'count' => number_format((int) ($modeCounts['LEASE'] ?? 0)) . ' ' . $propertiesWord,
            'icon' => 'lease',
        ],
        [
            'label' => $safeText('Land', 'Land'),
            'url' => url('/search?category=land'),
            'count' => number_format((int) ($landListingsCount ?? 0)) . ' ' . $propertiesWord,
            'icon' => 'land',
        ],
        [
            'label' => $safeText('Stays', 'Stays'),
            'url' => route('stays.index'),
            'count' => number_format((int) ($modeCounts['STAY'] ?? 0)) . ' ' . $propertiesWord,
            'icon' => 'stays',
        ],
        [
            'label' => $safeText('Project', 'Project'),
            'url' => route('projects.index'),
            'count' => number_format((int) ($projectsCount ?? ($projects?->count() ?? 0))) . ' ' . $safeText('Projects', 'Projects'),
            'icon' => 'project',
        ],
    ];

    // Featured Listings Showcase Pool (4 cards per carousel slide, rich multi-category pool)
    $featuredPoolLimit = max(16, (int) ($sectionSetting('featured_listings', 'max_items', 16) ?? 16));
    $featuredItems = ($featuredListings ?? collect())->take($featuredPoolLimit)->values();

    $catTabCounts = [
        'all' => $featuredItems->count(),
        'house' => 0,
        'villa' => 0,
        'apartment' => 0,
        'land' => 0,
        'stay' => 0,
    ];

    $featuredCardsMeta = $featuredItems->map(function ($listing) use (&$catTabCounts) {
        $prop = $listing->property;
        $rawMeta = strtolower(implode(' ', array_filter([
            $prop?->propertyType?->slug,
            $prop?->propertyType?->name_en,
            $prop?->category?->slug,
            $prop?->category?->name_en,
            $listing->transaction_mode,
        ])));

        $keys = ['all'];
        if (str_contains($rawMeta, 'house') || str_contains($rawMeta, 'townhouse') || str_contains($rawMeta, 'duplex') || str_contains($rawMeta, 'residence')) {
            $keys[] = 'house';
            $catTabCounts['house']++;
        }
        if (str_contains($rawMeta, 'villa')) {
            $keys[] = 'villa';
            $catTabCounts['villa']++;
        }
        if (str_contains($rawMeta, 'apartment') || str_contains($rawMeta, 'condo') || str_contains($rawMeta, 'penthouse') || str_contains($rawMeta, 'flat') || str_contains($rawMeta, 'studio')) {
            $keys[] = 'apartment';
            $catTabCounts['apartment']++;
        }
        if (str_contains($rawMeta, 'land') || ($prop?->category?->code === 'LND')) {
            $keys[] = 'land';
            $catTabCounts['land']++;
        }
        if (strtoupper((string) $listing->transaction_mode) === 'STAY' || str_contains($rawMeta, 'guesthouse')) {
            $keys[] = 'stay';
            $catTabCounts['stay']++;
        }

        return [
            'raw' => $rawMeta,
            'keys' => implode(' ', $keys),
        ];
    });

    // Curated Prime Listings for Split Interactive Map Showcase
    $latestMax = max(1, (int) ($sectionSetting('latest_listings', 'max_items', 4) ?? 4));
    $latestItems = ($curatedListings ?? $latestListings ?? ($featuredListings ?? collect())->take(4))->take($latestMax)->values();

    $mapListingsPayload = $latestItems->values()->map(function ($listing, $idx) use ($resolveListingImage) {
        $prop = $listing->property;
        $loc = $prop?->subcity?->name_en
            ? "{$prop->subcity->name_en}, " . ($prop?->city?->name_en ?? 'Addis Ababa')
            : ($prop?->city?->name_en ?? 'Addis Ababa');
        $defaultOffsets = [
            ['lat' => 9.0108, 'lng' => 38.7613, 'x' => 56, 'y' => 48],
            ['lat' => 9.0227, 'lng' => 38.7468, 'x' => 40, 'y' => 36],
            ['lat' => 8.9942, 'lng' => 38.7890, 'x' => 66, 'y' => 62],
            ['lat' => 8.9990, 'lng' => 38.7320, 'x' => 45, 'y' => 64],
        ];
        $fallbackPt = $defaultOffsets[$idx % 4];
        $lat = ($prop && $prop->latitude) ? (float) $prop->latitude : $fallbackPt['lat'];
        $lng = ($prop && $prop->longitude) ? (float) $prop->longitude : $fallbackPt['lng'];

        return [
            'id' => $listing->id,
            'title' => $prop?->title_en ?? 'Verified Ethiopian Residence',
            'price' => 'ETB ' . number_format((float) $listing->price_etb),
            'compact_price' => \App\Support\Money\EtbFormatter::compact($listing->price_etb),
            'subcity' => $loc,
            'code' => $prop?->property_code ?? '',
            'beds' => (int) ($prop?->bedrooms ?? 0),
            'baths' => (int) ($prop?->bathrooms ?? 0),
            'area' => (int) ($prop?->building_area_sqm ?: $prop?->land_area_sqm ?: 0),
            'url' => $listing->slug ? route('listings.show', $listing->slug) : url('/search'),
            'img' => $resolveListingImage($listing, $idx + 1),
            'lat' => $lat,
            'lng' => $lng,
            'x' => $fallbackPt['x'],
            'y' => $fallbackPt['y'],
        ];
    })->all();

    // City / District Portrait Cards hydrated from real Location records + counts
    $locBySlug = ($locations ?? collect())->keyBy('slug');
    $cityCounts = $cityListingCounts ?? [];
    $subcityCounts = $subcityListingCounts ?? [];
    $curatedDistricts = [
        [
            'name' => 'Addis Ababa',
            'slug' => 'addis-ababa',
            'query' => 'Addis Ababa',
            'img' => 'https://images.unsplash.com/photo-1519501025264-65ba15a82390?auto=format&fit=crop&w=750&q=85',
            'fallbackCount' => (int) ($stats['published_listings'] ?? 0),
        ],
        [
            'name' => 'Bole',
            'slug' => 'addis-ababa-bole',
            'query' => 'bole',
            'img' => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=750&q=85',
            'fallbackCount' => 0,
        ],
        [
            'name' => 'Kazanchis',
            'slug' => 'addis-ababa-kirkos',
            'query' => 'kazanchis',
            'img' => 'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=750&q=85',
            'fallbackCount' => 0,
        ],
        [
            'name' => 'Old Airport',
            'slug' => 'addis-ababa-nifas-silk-lafto',
            'query' => 'old-airport',
            'img' => 'https://images.unsplash.com/photo-1600566753086-00f18fb6b3ea?auto=format&fit=crop&w=750&q=85',
            'fallbackCount' => 0,
        ],
        [
            'name' => 'Bahir Dar',
            'slug' => 'bahir-dar',
            'query' => 'Bahir Dar',
            'img' => 'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=750&q=85',
            'fallbackCount' => 0,
        ],
    ];

    $districtCards = collect($curatedDistricts)->map(function (array $item) use ($locBySlug, $cityCounts, $subcityCounts): array {
        $locModel = $locBySlug->get($item['slug']);
        $count = $locModel
            ? (int) (($cityCounts[$locModel->id] ?? 0) + ($subcityCounts[$locModel->id] ?? 0))
            : $item['fallbackCount'];
        if ($item['slug'] === 'addis-ababa' && $count === 0) {
            $count = $item['fallbackCount'];
        }
        return [
            'name' => $item['name'],
            'query' => $item['query'],
            'img' => $item['img'],
            'count' => $count,
        ];
    })->take((int) $sectionSetting('cities_showcase', 'max_items', 5))->values();

    // Testimonials from real published StayReviews first, supplemented by verified homeowner stories
    $dbReviews = ($reviews ?? collect())->map(function ($rev) {
        $reviewerName = $rev->reviewer?->name ?? 'Verified Guest';
        $cityName = $rev->property?->city?->name_en ?? 'Addis Ababa';
        return [
            'rating' => (int) ($rev->overall_rating ?? 5),
            'quote' => $rev->public_comment ?: 'Seamless digital verification, accurate title documentation, and transparent ETB payment scheduling.',
            'author' => $reviewerName,
            'role' => __('Verified Stay & Residence') . ' · ' . $cityName,
            'initials' => strtoupper(substr($reviewerName, 0, 2)),
            'img' => 'https://images.unsplash.com/photo-1600585154526-990dced4db0d?auto=format&fit=crop&w=900&q=85',
        ];
    });

    $fallbackTestimonials = collect([
        [
            'rating' => 5,
            'quote' => __('We verified the title deed, scheduled a live tour in Bole, and settled escrow transparently in ETB — without a single broker surprise.'),
            'author' => 'Abel & Bethlehem T.',
            'role' => __('Purchased Residence in Bole, Addis Ababa'),
            'initials' => 'AB',
            'img' => $resolveSectionMedia('testimonials', 'side_image_url', 'https://images.unsplash.com/photo-1600585154526-990dced4db0d?auto=format&fit=crop&w=900&q=85'),
        ],
        [
            'rating' => 5,
            'quote' => __('The 360° virtual tour and verified escrow receipts gave our diaspora family full peace of mind booking our stay from abroad.'),
            'author' => 'Mekdes K.',
            'role' => __('Booked Verified Short Stay in Kazanchis'),
            'initials' => 'MK',
            'img' => 'https://images.unsplash.com/photo-1600607687920-4e2a09cf159d?auto=format&fit=crop&w=900&q=85',
        ],
        [
            'rating' => 5,
            'quote' => __('Publishing our compound lease took minutes. Monthly rental schedules and automated ETB tax invoices run seamlessly every quarter.'),
            'author' => 'Yonas D.',
            'role' => __('Property Owner · Old Airport, Addis Ababa'),
            'initials' => 'YD',
            'img' => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=900&q=85',
        ],
    ]);
    $testimonialSlides = $dbReviews->isNotEmpty() ? $dbReviews->merge($fallbackTestimonials)->take(4)->values()->all() : $fallbackTestimonials->all();

    // Insights / Developments / Stays 1+3 Asymmetric Grid Data
    $insightCards = collect();
    foreach (($projects ?? collect())->take(4) as $pIdx => $proj) {
        $insightCards->push([
            'tag' => $pIdx === 0 ? ($sectionSetting('commercial_stays', 'featured_tag_en') ?: 'New Development') : ucwords(str_replace('_', ' ', (string) $proj->project_type)),
            'date' => $proj->expected_completion_date ? $proj->expected_completion_date->format('M Y') : now()->format('M d, Y'),
            'title' => $proj->title_en,
            'excerpt' => \Illuminate\Support\Str::limit($proj->description_en ?: 'Construction progress ' . number_format((float) $proj->overall_progress_pct, 0) . '% in ' . ($proj->subcity?->name_en ?? $proj->city?->name_en ?? 'Addis Ababa') . '.', 115),
            'url' => url('/projects/' . $proj->slug),
            'img' => $fallbackPhotos[($pIdx + 2) % count($fallbackPhotos)],
        ]);
    }
    foreach (($stayListings ?? collect()) as $sIdx => $stayL) {
        if ($insightCards->count() >= 4) {
            break;
        }
        $sProp = $stayL->property;
        $insightCards->push([
            'tag' => 'Short Stay · ETB ' . number_format((float) $stayL->price_etb),
            'date' => ($sProp?->city?->name_en ?? 'Addis Ababa'),
            'title' => $sProp?->title_en ?? 'Verified Serviced Stay',
            'excerpt' => __('Instant online booking, security deposit custody, and verified Ethiopian hospitality.'),
            'url' => $stayL->slug ? route('listings.show', $stayL->slug) : route('stays.index'),
            'img' => $resolveListingImage($stayL, $sIdx),
        ]);
    }
    $editorialFallbacks = [
        [
            'tag' => 'Proclamation 1357',
            'date' => now()->format('M Y'),
            'title' => 'How Tiered Property Verification Protects Diaspora Buyers in Ethiopia',
            'excerpt' => 'Explore Level 1–5 Fayda identity checks, digital title deed inspections, and ETB bank escrow workflows.',
            'url' => url('/search?verified_only=1'),
            'img' => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=900&q=85',
        ],
        [
            'tag' => 'Investment Yield',
            'date' => now()->format('M Y'),
            'title' => 'Comparing Rental NOI Across Bole, Kazanchis, and Old Airport Corridors',
            'excerpt' => 'Calculate gross rental yield, vacancy scenarios, and ETB mortgage affordability in seconds.',
            'url' => route('calculators.investment-yield'),
            'img' => 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=800&q=85',
        ],
        [
            'tag' => 'Spatial GIS',
            'date' => now()->format('M Y'),
            'title' => 'Explore Verified Plots & Developments via PostGIS Coordinate Pinpoint',
            'excerpt' => 'Navigate 8-level administrative boundaries down to Woredas and Kebeles with interactive pricing heatmaps.',
            'url' => url('/search'),
            'img' => 'https://images.unsplash.com/photo-1600566753086-00f18fb6b3ea?auto=format&fit=crop&w=800&q=85',
        ],
        [
            'tag' => 'Homeownership',
            'date' => now()->format('M Y'),
            'title' => 'Automated Valuation (AVM) & Ethiopian Mortgage Affordability Planning',
            'excerpt' => 'Estimate fair market ETB price per square meter before placing formal property offers.',
            'url' => route('calculators.mortgage'),
            'img' => 'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=800&q=85',
        ],
    ];
    foreach ($editorialFallbacks as $ed) {
        if ($insightCards->count() >= 4) {
            break;
        }
        $insightCards->push($ed);
    }
@endphp

@push('scripts')
    @vite(['resources/js/hero3d.js'])
@endpush

<!-- Dynamic City & Subcity Autocomplete Datalist -->
<datalist id="cities">
    @foreach(($locations ?? collect()) as $locOption)
        <option value="{{ $locOption->name_en }}">{{ $locOption->name_am ? $locOption->name_en . ' (' . $locOption->name_am . ')' : $locOption->name_en }}</option>
    @endforeach
</datalist>

<div class="viva-landing overflow-x-hidden">
@foreach($orderedSectionKeys as $sectionKey)
    @if($sectionKey === 'hero' && $isSectionEnabled('hero'))
    <!-- ======================================================================
         SECTION 1: FULL-BLEED TWILIGHT HERO + OVERLAY SEARCH CAPSULE
         ====================================================================== -->
    <section class="relative min-h-[590px] sm:min-h-[640px] flex items-center pt-28 pb-16 sm:pt-32 sm:pb-20 overflow-hidden bg-[#0b1b2e]" id="top">
        <!-- Animated Twilight Architectural Background -->
        <div class="absolute inset-0 overflow-hidden pointer-events-none">
            <img
                src="{{ $heroBgImg }}"
                alt="{{ $brandName }} — {{ __('Ethiopian Real Estate Architecture') }}"
                class="w-full h-full object-cover object-center viva-hero-bg-img"
                loading="eager"
                fetchpriority="high"
            >
            <div
                class="absolute inset-0"
                style="background: linear-gradient(95deg, rgba(10, 23, 39, {{ max(0.55, $heroOverlayOpacity + 0.24) }}) 0%, rgba(14, 34, 56, {{ max(0.45, $heroOverlayOpacity + 0.08) }}) 52%, rgba(14, 34, 56, {{ max(0.25, $heroOverlayOpacity - 0.16) }}) 100%);"
            ></div>
        </div>

        <div class="wrap relative z-10 w-full">
            <div class="max-w-4xl pl-4 sm:pl-10 lg:pl-16 pr-2 space-y-6 viva-reveal" data-haven-immediate="true">
                <!-- Live Verified Inventory Kicker Pill -->
                <div class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-white/10 border border-white/20 backdrop-blur-md text-xs font-semibold text-white">
                    <span class="w-2 h-2 rounded-full bg-[#f15a24] animate-pulse"></span>
                    <span>{{ $brandName }}</span>
                    <span class="text-white/40">&bull;</span>
                    <span>{{ number_format((int) ($stats['published_listings'] ?? 0)) }}+ {{ __('Verified Ethiopian Properties') }}</span>
                </div>

                <!-- Hero Display Headline -->
                <h1 class="font-display text-3xl sm:text-5xl lg:text-[3.4rem] font-extrabold text-white tracking-[-0.03em] leading-[1.08] max-w-3xl drop-shadow-sm">
                    {{ $localizedSetting('hero', 'headline', __('app.homepage.hero_headline')) }}
                </h1>

                <!-- Concise Hero Subtitle -->
                <p class="text-sm sm:text-base text-slate-200 max-w-2xl leading-relaxed">
                    {{ $localizedSetting('hero', 'subtitle', __('app.homepage.hero_subtitle')) }}
                </p>

                <!-- Signature Flush-Tab White Search Capsule (Toggled by CMA search_capsule) -->
                @if($isSectionEnabled('search_capsule'))
                    <div class="pt-2">
                        <x-search-bar
                            :action="route('marketplace.search')"
                            variant="replica"
                            :showBuyTab="(bool) $sectionSetting('search_capsule', 'show_buy_tab', true)"
                            :showRentTab="(bool) $sectionSetting('search_capsule', 'show_rent_tab', true)"
                            :showStayTab="(bool) $sectionSetting('search_capsule', 'show_stay_tab', true)"
                            :showLeaseTab="(bool) $sectionSetting('search_capsule', 'show_lease_tab', true)"
                            :buttonLabel="$sectionSetting('search_capsule', 'search_btn_label_en')"
                            :propertyTypes="$propertyTypes ?? collect()"
                        />
                    </div>
                @endif

                <!-- Bottom Dark Frosted Trust Micro-Badges (Matches Reference Pill Row Below Search) -->
                @if($showTrustPills)
                    <div class="flex flex-wrap items-center gap-2.5 pt-2">
                        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#091625]/75 border border-white/15 backdrop-blur-xs text-[11px] font-semibold text-slate-100">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#f15a24]"></span>
                            <span>{{ __('100% ETB Compliance') }}</span>
                        </span>
                        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#091625]/75 border border-white/15 backdrop-blur-xs text-[11px] font-semibold text-slate-100">
                            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400"></span>
                            <span>{{ __('Tiered Verification') }}</span>
                        </span>
                        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#091625]/75 border border-white/15 backdrop-blur-xs text-[11px] font-semibold text-slate-100">
                            <span class="w-1.5 h-1.5 rounded-full bg-sky-400"></span>
                            <span>{{ __('PostGIS Spatial Accuracy') }}</span>
                        </span>
                        <span class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-full bg-[#091625]/75 border border-white/15 backdrop-blur-xs text-[11px] font-semibold text-slate-100">
                            <span class="w-1.5 h-1.5 rounded-full bg-amber-400"></span>
                            <span>{{ __('Ethiopian Calendar Sync') }}</span>
                        </span>
                    </div>
                @endif
            </div>
        </div>
    </section>

    @elseif($sectionKey === 'categories' && $isSectionEnabled('categories'))
    <!-- ======================================================================
         SECTION 2: SEARCH BY PROPERTY REQUIREMENT (6-CARD GRID + SERVICES)
         ====================================================================== -->
    <section class="viva-band-ice py-14 sm:py-20" id="requirements">
        <div class="wrap space-y-10">
            <div class="text-center max-w-2xl mx-auto space-y-2 viva-reveal">
                <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#f15a24]">
                    {{ $sectionSetting('categories', 'eyebrow_en') ?: __('Property Types') }}
                </span>
                <h2 class="font-display text-2xl sm:text-4xl font-extrabold tracking-tight text-[var(--viva-ink)]">
                    {{ $localizedSetting('categories', 'title', __('Search By Property Requirement')) }}
                </h2>
            </div>

            <!-- 6 White Elevated Action & Requirement Tiles (Buy / Rent / Lease / Land / Stays / Project) -->
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4 viva-stagger viva-reveal">
                @foreach($requirementDestinations as $req)
                    <a
                        href="{{ $req['url'] }}"
                        class="viva-card p-5 text-center group flex flex-col items-center justify-center gap-3"
                    >
                        <div class="w-12 h-12 rounded-2xl bg-[var(--viva-ice)] group-hover:bg-[var(--viva-orange-soft)] text-[#0e2238] dark:text-slate-100 group-hover:text-[#f15a24] grid place-items-center transition-colors duration-300">
                            @if($req['icon'] === 'buy')
                                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="m3 10 9-7 9 7v10a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1V10z"/></svg>
                            @elseif($req['icon'] === 'rent')
                                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="7.5" cy="15.5" r="5.5"/><path d="m21 2-9.6 9.6"/><path d="m15.5 7.5 3 3L22 7l-3-3"/></svg>
                            @elseif($req['icon'] === 'lease')
                                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><path d="M7 8h10M7 12h10M7 16h5"/></svg>
                            @elseif($req['icon'] === 'land')
                                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M3 17l6-6 4 4 8-8"/><path d="M3 21h18"/></svg>
                            @elseif($req['icon'] === 'stays')
                                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 17v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5"/><path d="M2 14h20"/><path d="M6 10V7a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v3"/></svg>
                            @else
                                <svg class="w-6 h-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M9 7h1M14 7h1M9 11h1M14 11h1M9 15h1M14 15h1M10 21v-3h4v3"/></svg>
                            @endif
                        </div>
                        <div class="space-y-0.5">
                            <div class="text-xs sm:text-sm font-bold text-[var(--viva-ink)] group-hover:text-[#f15a24] transition-colors">
                                {{ $req['label'] }}
                            </div>
                            <div class="text-[11px] font-medium text-[var(--viva-muted)]">
                                {{ $req['count'] }}
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>

            @if($sectionSetting('categories', 'show_service_cards', true))
            <!-- Specialized Platform Offerings Row (Controlled cleanly by CMA categories section) -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 pt-2 viva-stagger viva-reveal">
                <a href="{{ url('/search?mode=BUY') }}" class="viva-card p-6 flex items-start gap-4 group">
                    <span class="w-11 h-11 rounded-xl bg-[var(--viva-orange-soft)] text-[#f15a24] grid place-items-center text-lg shrink-0 group-hover:scale-105 transition">🏡</span>
                    <div>
                        <h3 class="text-sm font-bold text-[var(--viva-ink)] group-hover:text-[#f15a24] transition">{{ __('Property Acquisitions') }}</h3>
                        <p class="text-xs text-[var(--viva-muted)] mt-1 leading-relaxed">{{ __('Verified residential villas, luxury condominiums, and titled urban land plots.') }}</p>
                    </div>
                </a>
                <a href="{{ route('stays.index') }}" class="viva-card p-6 flex items-start gap-4 group">
                    <span class="w-11 h-11 rounded-xl bg-[var(--viva-orange-soft)] text-[#f15a24] grid place-items-center text-lg shrink-0 group-hover:scale-105 transition">🏨</span>
                    <div>
                        <h3 class="text-sm font-bold text-[var(--viva-ink)] group-hover:text-[#f15a24] transition">{{ __('Verified Short Stays') }}</h3>
                        <p class="text-xs text-[var(--viva-muted)] mt-1 leading-relaxed">{{ __('Serviced furnished residences with instant ETB confirmation and custody protection.') }}</p>
                    </div>
                </a>
                <a href="{{ url('/search?mode=LEASE') }}" class="viva-card p-6 flex items-start gap-4 group">
                    <span class="w-11 h-11 rounded-xl bg-[var(--viva-orange-soft)] text-[#f15a24] grid place-items-center text-lg shrink-0 group-hover:scale-105 transition">🏗️</span>
                    <div>
                        <h3 class="text-sm font-bold text-[var(--viva-ink)] group-hover:text-[#f15a24] transition">{{ __('Commercial & Land Leases') }}</h3>
                        <p class="text-xs text-[var(--viva-muted)] mt-1 leading-relaxed">{{ __('Corporate office suites, retail flagships, and industrial development compounds.') }}</p>
                    </div>
                </a>
            </div>
            @endif
        </div>
    </section>

    @elseif($sectionKey === 'about_split' && $isSectionEnabled('about_split'))
    <!-- ======================================================================
         SECTION 3: ARCHITECTURAL OVERLAPPING COLLAGE + 2x2 CONVENIENCE GRID
         ====================================================================== -->
    <section class="viva-band-white py-16 sm:py-24 overflow-hidden" id="about">
        <div class="wrap grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-14 items-center">
            <!-- Left Column: Staggered 2-Photo Collage + Floating Trust Badge -->
            <div class="lg:col-span-6 viva-reveal">
                <div class="viva-collage max-w-lg mx-auto lg:mx-0">
                    <div class="viva-collage-main aspect-[4/3] bg-slate-200">
                        <img
                            src="{{ $resolveSectionMedia('about_split', 'image_2_url', 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=900&q=85') }}"
                            alt="{{ __('Modern architectural residence') }}"
                            class="w-full h-full object-cover hover:scale-105 transition duration-700"
                            loading="lazy"
                        >
                    </div>

                    <div class="viva-collage-inset aspect-[4/3] bg-slate-100">
                        <img
                            src="{{ $sectionSetting('about_split', 'image_1_url') ?: 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=900&q=85' }}"
                            alt="{{ __('Ethiopian luxury interior residence') }}"
                            class="w-full h-full object-cover hover:scale-105 transition duration-700"
                            loading="lazy"
                        >
                    </div>

                    <!-- Floating Client Trust & Verification Pill -->
                    <div class="viva-float absolute left-4 bottom-2 sm:bottom-4 z-10 rounded-2xl bg-[#0e2238]/92 backdrop-blur-md text-white px-4 py-3 border border-white/15 shadow-2xl flex items-center gap-3.5">
                        <div class="flex -space-x-2">
                            <span class="w-8 h-8 rounded-full bg-[#f15a24] border-2 border-[#0e2238] grid place-items-center text-[10px] font-bold">ET</span>
                            <span class="w-8 h-8 rounded-full bg-emerald-600 border-2 border-[#0e2238] grid place-items-center text-[10px] font-bold">AA</span>
                            <span class="w-8 h-8 rounded-full bg-sky-600 border-2 border-[#0e2238] grid place-items-center text-[10px] font-bold">✓</span>
                        </div>
                        <div class="leading-tight">
                            <div class="text-xs font-extrabold text-amber-300">
                                {{ $sectionSetting('about_split', 'badge_rating') ?: '4.9 ★' }}
                                <span class="text-white font-bold ml-1">{{ number_format((int) ($stats['verified_properties'] ?? 0)) }} {{ __('Verified') }}</span>
                            </div>
                            <div class="text-[11px] text-slate-300">
                                {{ $sectionSetting('about_split', 'badge_label_en') ?: __('Trusted Client Verification') }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Headline + 2x2 Orange Icon Convenience Grid + Action Row -->
            <div class="lg:col-span-6 space-y-6 viva-reveal">
                <div class="space-y-3">
                    <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#f15a24]">
                        {{ $sectionSetting('about_split', 'eyebrow_en') ?: (__('app.homepage.about_badge') . ' · ' . __('Diaspora Protected')) }}
                    </span>
                    <h2 class="font-display text-2xl sm:text-4xl font-extrabold text-[var(--viva-ink)] leading-tight tracking-tight">
                        {{ $localizedSetting('about_split', 'title', __('app.homepage.about_title')) }}
                    </h2>
                    <p class="text-sm text-[var(--viva-muted)] leading-relaxed">
                        {{ $sectionSetting('about_split', 'subtitle_' . $locale) ?: ($sectionSetting('about_split', 'subtitle_en') ?: __('Compare verified title deeds, inspect neighborhoods on PostGIS satellite maps, and transact with confidence in 100% ETB.')) }}
                    </p>
                </div>

                <!-- 2x2 Architectural Trust Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-5 pt-2">
                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-[var(--viva-orange-soft)] text-[#f15a24] grid place-items-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-[var(--viva-ink)]">{{ __('app.homepage.trust_etb_title') }}</h3>
                            <p class="text-xs text-[var(--viva-muted)] mt-0.5 leading-relaxed">{{ __('app.homepage.trust_etb_desc') }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-[var(--viva-orange-soft)] text-[#f15a24] grid place-items-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/></svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-[var(--viva-ink)]">{{ __('app.homepage.trust_verify_title') }}</h3>
                            <p class="text-xs text-[var(--viva-muted)] mt-0.5 leading-relaxed">{{ __('app.homepage.trust_verify_desc') }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-[var(--viva-orange-soft)] text-[#f15a24] grid place-items-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-[var(--viva-ink)]">{{ __('app.homepage.trust_gis_title') }}</h3>
                            <p class="text-xs text-[var(--viva-muted)] mt-0.5 leading-relaxed">{{ __('app.homepage.trust_gis_desc') }}</p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3.5">
                        <div class="w-10 h-10 rounded-xl bg-[var(--viva-orange-soft)] text-[#f15a24] grid place-items-center shrink-0">
                            <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg>
                        </div>
                        <div>
                            <h3 class="text-sm font-bold text-[var(--viva-ink)]">{{ __('app.homepage.trust_calendar_title') }}</h3>
                            <p class="text-xs text-[var(--viva-muted)] mt-0.5 leading-relaxed">{{ __('app.homepage.trust_calendar_desc') }}</p>
                        </div>
                    </div>
                </div>

                <!-- Compact How It Works Steps Bar (Clear Platform Workflow) -->
                <div class="pt-1 space-y-2">
                    <div class="text-[11px] font-bold uppercase tracking-wider text-[var(--viva-muted)]">{{ __('app.homepage.how_it_works_title') }}</div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                        <div class="p-3 rounded-xl bg-[var(--viva-ice)] border border-[var(--viva-border)] flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-full bg-[var(--viva-orange-soft)] text-[#f15a24] text-[11px] font-bold grid place-items-center shrink-0">1</span>
                            <span class="text-xs font-bold text-[var(--viva-ink)]">{{ __('Discover & Filter') }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-[var(--viva-ice)] border border-[var(--viva-border)] flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-full bg-[var(--viva-orange-soft)] text-[#f15a24] text-[11px] font-bold grid place-items-center shrink-0">2</span>
                            <span class="text-xs font-bold text-[var(--viva-ink)]">{{ __('Verify & Inquire') }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-[var(--viva-ice)] border border-[var(--viva-border)] flex items-center gap-2.5">
                            <span class="w-6 h-6 rounded-full bg-[var(--viva-orange-soft)] text-[#f15a24] text-[11px] font-bold grid place-items-center shrink-0">3</span>
                            <span class="text-xs font-bold text-[var(--viva-ink)]">{{ __('Transact Securely') }}</span>
                        </div>
                    </div>
                </div>

                <!-- CTA Button + Secondary Circular Action -->
                <div class="flex flex-wrap items-center gap-4 pt-3">
                    <a
                        href="{{ url($sectionSetting('about_split', 'cta_url', '/search')) }}"
                        class="viva-btn-orange px-7 py-3.5 rounded-full text-xs sm:text-sm font-bold inline-flex items-center gap-2"
                    >
                        <span>{{ $sectionSetting('about_split', 'cta_label_en') ?: __('Explore Properties') }}</span>
                        <span>&rarr;</span>
                    </a>

                    <a
                        href="{{ url($sectionSetting('about_split', 'secondary_url', '/stays')) }}"
                        class="inline-flex items-center gap-3 px-4 py-2 rounded-full hover:bg-[var(--viva-ice)] text-xs sm:text-sm font-bold text-[var(--viva-ink)] hover:text-[#f15a24] transition group"
                    >
                        <span class="w-10 h-10 rounded-full bg-[#0e2238] text-white grid place-items-center group-hover:bg-[#f15a24] transition shadow-md">
                            <svg class="w-4 h-4 translate-x-0.5" viewBox="0 0 24 24" fill="currentColor"><polygon points="6 4 20 12 6 20 6 4"/></svg>
                        </span>
                        <span>{{ $sectionSetting('about_split', 'secondary_label_en') ?: __('Virtual Tours') }}</span>
                    </a>
                </div>
            </div>
        </div>
    </section>

    @elseif($sectionKey === 'featured_listings' && $isSectionEnabled('featured_listings'))
    <!-- ======================================================================
         SECTION 4: INTERACTIVE CATEGORY PROPERTY SHOWCASE (4-CARD CAROUSEL)
         ====================================================================== -->
    @php
        $featuredExploreMap = [
            'all' => ['url' => url('/search'), 'cta' => __('app.homepage.explore_all')],
            'house' => ['url' => url('/search?property_type=house'), 'cta' => __('Browse All Houses')],
            'villa' => ['url' => url('/search?property_type=villa'), 'cta' => __('Browse All Villas')],
            'apartment' => ['url' => url('/search?property_type=apartment'), 'cta' => __('Browse All Apartments')],
            'land' => ['url' => url('/search?category=land'), 'cta' => __('Browse All Land Plots')],
            'stay' => ['url' => route('stays.index'), 'cta' => __('Browse Verified Stays')],
        ];
    @endphp
    <section class="viva-band-slate py-16 sm:py-22 border-y border-[var(--viva-border)]" id="listings">
        <div
            class="wrap space-y-7"
            x-data="{
                selectedCat: 'all',
                slidePage: 0,
                exploreMap: @js($featuredExploreMap),
                selectTab(tab) {
                    this.selectedCat = tab;
                    this.slidePage = 0;
                },
                filteredIndexes() {
                    const cards = Array.from(this.$el.querySelectorAll('[data-featured-idx]'));
                    return cards.filter(c => {
                        if (this.selectedCat === 'all') return true;
                        const keys = (c.dataset.catKeys || '').split(/\s+/);
                        return keys.includes(this.selectedCat);
                    }).map(c => Number(c.dataset.featuredIdx));
                },
                totalSlides() {
                    return Math.max(1, Math.ceil(this.filteredIndexes().length / 4));
                },
                prevSlide() {
                    if (this.totalSlides() <= 1) return;
                    this.slidePage = this.slidePage > 0 ? this.slidePage - 1 : this.totalSlides() - 1;
                },
                nextSlide() {
                    if (this.totalSlides() <= 1) return;
                    this.slidePage = this.slidePage < this.totalSlides() - 1 ? this.slidePage + 1 : 0;
                },
                isCardShown(idx) {
                    const visible = this.filteredIndexes();
                    const pos = visible.indexOf(idx);
                    if (pos === -1) return false;
                    return Math.floor(pos / 4) === this.slidePage;
                },
                visibleSummary() {
                    const total = this.filteredIndexes().length;
                    if (total === 0) return '0 properties in preview';
                    const start = this.slidePage * 4 + 1;
                    const end = Math.min((this.slidePage + 1) * 4, total);
                    return `Showing ${start}–${end} of ${total} verified listings`;
                },
                activeExploreUrl() {
                    return (this.exploreMap[this.selectedCat] || this.exploreMap.all).url;
                },
                activeExploreCta() {
                    return (this.exploreMap[this.selectedCat] || this.exploreMap.all).cta;
                }
            }"
        >
            <!-- Editorial Section Header + Interactive Slide Controls -->
            @php
                $featuredEyebrow = $sectionSetting('featured_listings', 'eyebrow_en');
                if (empty($featuredEyebrow) || $featuredEyebrow === 'Curated Selection' || $featuredEyebrow === 'Comfortable Solution') {
                    $featuredEyebrow = __('Live Category Preview');
                }
                $featuredSubtitle = $sectionSetting('featured_listings', 'subtitle_en');
                if (empty($featuredSubtitle) || $featuredSubtitle === 'Handpicked verified residences across prime Ethiopian neighborhoods.') {
                    $featuredSubtitle = __('Switch by property structure to preview verified houses, villas, apartments, land plots, and short-term stays without leaving the page.');
                }
            @endphp
            <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-5 viva-reveal">
                <div class="max-w-2xl space-y-2.5">
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#f15a24]/10 border border-[#f15a24]/20 text-[11px] font-bold text-[#f15a24]">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#f15a24]"></span>
                        {{ $featuredEyebrow }}
                    </span>
                    <h2 class="font-display text-2xl sm:text-4xl font-extrabold text-[var(--viva-ink)] tracking-tight leading-[1.12]">
                        {{ __('app.homepage.featured_title') }}
                    </h2>
                    <p class="text-xs sm:text-sm text-[var(--viva-muted)] leading-relaxed">
                        {{ $featuredSubtitle }}
                    </p>
                </div>

                @if($featuredItems->isNotEmpty())
                    <div class="flex items-center justify-between sm:justify-end gap-3 shrink-0">
                        <span
                            class="text-xs font-semibold text-[var(--viva-muted)] bg-white/80 dark:bg-[#152d47] px-3.5 py-2 rounded-full border border-[var(--viva-border)]"
                            x-text="visibleSummary()"
                        ></span>

                        <div class="inline-flex items-center gap-1.5">
                            <button
                                type="button"
                                @click="prevSlide()"
                                :disabled="totalSlides() <= 1"
                                aria-label="Previous properties slide"
                                class="w-10 h-10 rounded-full border border-[var(--viva-border)] bg-white dark:bg-[#152d47] text-[var(--viva-ink)] grid place-items-center transition hover:bg-[#f15a24] hover:text-white hover:border-[#f15a24] disabled:opacity-40 disabled:pointer-events-none cursor-pointer shadow-xs"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m15 18-6-6 6-6"/></svg>
                            </button>
                            <button
                                type="button"
                                @click="nextSlide()"
                                :disabled="totalSlides() <= 1"
                                aria-label="Next properties slide"
                                class="w-10 h-10 rounded-full border border-[var(--viva-border)] bg-white dark:bg-[#152d47] text-[var(--viva-ink)] grid place-items-center transition hover:bg-[#f15a24] hover:text-white hover:border-[#f15a24] disabled:opacity-40 disabled:pointer-events-none cursor-pointer shadow-xs"
                            >
                                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="m9 18 6-6-6-6"/></svg>
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Unified Architectural Category Filter Dock -->
            @if($sectionSetting('featured_listings', 'show_category_tabs', true))
            <div class="flex justify-center">
                <div
                    id="featured-category-tabs"
                    role="tablist"
                    aria-label="Filter featured properties by category"
                    class="inline-flex flex-wrap items-center justify-center gap-1.5 p-1.5 rounded-2xl bg-white dark:bg-[#152d47] border border-[var(--viva-border)] shadow-[0_12px_32px_-16px_rgba(14,34,56,0.14)] max-w-full"
                >
                    @foreach([
                        'all' => ['label' => __('All Properties'), 'svg' => '<rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/>'],
                        'house' => ['label' => __('Houses'), 'svg' => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5 9.5V20a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V9.5"/><path d="M9.5 21v-6h5v6"/>'],
                        'villa' => ['label' => __('Villas'), 'svg' => '<path d="M2 20h20"/><path d="M4 20V10l8-6 8 6v10"/><path d="M9 20v-5a3 3 0 0 1 6 0v5"/><path d="M12 4v2"/>'],
                        'apartment' => ['label' => __('Apartments'), 'svg' => '<rect x="4" y="3" width="16" height="18" rx="1.5"/><path d="M9 7h2m2 0h2M9 11h2m2 0h2M9 15h2m2 0h2M10 21v-3h4v3"/>'],
                        'land' => ['label' => __('Land'), 'svg' => '<path d="M3 17l5-5 4 3 5-6 4 4"/><rect x="3" y="4" width="18" height="16" rx="2"/>'],
                        'stay' => ['label' => __('Short Stays'), 'svg' => '<path d="M3 18v-5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v5"/><path d="M3 15h18"/><path d="M7 11V8a2 2 0 0 1 2-2h6a2 2 0 0 1 2 2v3"/>'],
                    ] as $tabKey => $tabMeta)
                        @php $tabCount = (int) ($catTabCounts[$tabKey] ?? 0); @endphp
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="selectedCat === '{{ $tabKey }}'"
                            @click="selectTab('{{ $tabKey }}')"
                            :class="selectedCat === '{{ $tabKey }}'
                                ? 'bg-[#f15a24] text-white shadow-[0_8px_20px_-6px_rgba(241,90,36,0.55)]'
                                : 'bg-transparent text-[var(--viva-muted)] hover:text-[var(--viva-ink)] hover:bg-slate-100/80 dark:hover:bg-white/5'"
                            class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl text-xs font-bold transition-all duration-200 cursor-pointer"
                        >
                            <svg class="w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" stroke-linecap="round" stroke-linejoin="round">{!! $tabMeta['svg'] !!}</svg>
                            <span>{{ $tabMeta['label'] }}</span>
                            <span
                                :class="selectedCat === '{{ $tabKey }}'
                                    ? 'bg-white/20 text-white'
                                    : 'bg-slate-100 dark:bg-white/10 text-[var(--viva-muted)]'"
                                class="inline-flex items-center justify-center min-w-[20px] h-5 px-1.5 rounded-full text-[10px] font-extrabold transition-colors"
                            >{{ $tabCount }}</span>
                        </button>
                    @endforeach
                </div>
            </div>
            @endif

            @if($featuredItems->isNotEmpty())
                <!-- 4-Column Curated Carousel Grid -->
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5 viva-stagger viva-reveal">
                    @foreach($featuredItems as $fIdx => $listing)
                        @php
                            $prop = $listing->property;
                            $cardImg = $resolveListingImage($listing, $fIdx);
                            $beds = (int) ($prop?->bedrooms ?? 0);
                            $baths = (int) ($prop?->bathrooms ?? 0);
                            $area = (int) ($prop?->building_area_sqm ?: $prop?->land_area_sqm ?: 0);
                            $locStr = implode(', ', array_filter([
                                $prop?->subcity?->name_en,
                                $prop?->city?->name_en ?? 'Addis Ababa',
                            ]));
                            $cardMetaItem = $featuredCardsMeta->get($fIdx, ['raw' => '', 'keys' => 'all']);
                            $typeLabel = $prop?->propertyType?->name_en ?? $prop?->category?->name_en ?? 'Property';
                            $detailUrl = $listing->slug ? route('listings.show', $listing->slug) : url("/listings/{$listing->id}");
                            $modeLabel = match (strtoupper((string) $listing->transaction_mode)) {
                                'RENT' => __('For Rent'),
                                'LEASE' => __('Lease'),
                                'STAY' => __('Short Stay'),
                                default => __('For Sale'),
                            };
                        @endphp
                        <article
                            data-featured-idx="{{ $fIdx }}"
                            data-cat-meta="{{ $cardMetaItem['raw'] }}"
                            data-cat-keys="{{ $cardMetaItem['keys'] }}"
                            x-show="isCardShown({{ $fIdx }})"
                            @if($fIdx >= 4) x-cloak @endif
                            class="viva-card p-3 flex flex-col justify-between group"
                        >
                            <div>
                                <!-- Inner Rounded Listing Photo -->
                                <a href="{{ $detailUrl }}" class="block relative aspect-[4/3] rounded-xl overflow-hidden bg-slate-200 dark:bg-[#0e2238] mb-3.5">
                                    <img
                                        src="{{ $cardImg }}"
                                        alt="{{ $prop?->title_en ?? 'Property' }}"
                                        class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                                        loading="lazy"
                                    >
                                    <div class="pointer-events-none absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-[#0e2238]/70 via-[#0e2238]/20 to-transparent"></div>
                                    <span class="absolute top-2.5 left-2.5 px-2.5 py-1 rounded-lg bg-[#0e2238]/85 backdrop-blur-xs text-white text-[10px] font-bold tracking-wide">
                                        {{ $modeLabel }}
                                    </span>
                                    @if(($prop?->verification_level ?? 0) >= 1)
                                        <span class="absolute top-2.5 right-2.5 inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-emerald-600/95 text-white text-[10px] font-bold shadow-xs">
                                            <svg class="w-3 h-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="m5 12 5 5L20 7"/></svg>
                                            Lvl {{ (int) $prop->verification_level }}
                                        </span>
                                    @endif
                                    <span class="absolute bottom-2.5 left-2.5 px-3 py-1 rounded-lg bg-white/95 dark:bg-[#0e2238]/95 text-[#0e2238] dark:text-white text-xs font-extrabold shadow-sm border border-black/5 dark:border-white/15">
                                        {{ number_format((float) $listing->price_etb) }} ETB
                                    </span>
                                </a>

                                <!-- Listing Type, Heading & Subcity -->
                                <div class="px-1 space-y-1.5">
                                    <div class="flex items-center justify-between gap-2 text-[10px] font-bold text-[#f15a24]">
                                        <span class="truncate">{{ $typeLabel }}</span>
                                        @if($prop?->property_code)
                                            <span class="font-mono text-[10px] text-[var(--viva-muted)] font-medium">{{ $prop->property_code }}</span>
                                        @endif
                                    </div>
                                    <h3 class="text-[15px] font-bold text-[var(--viva-ink)] line-clamp-1 group-hover:text-[#f15a24] transition">
                                        <a href="{{ $detailUrl }}">{{ $prop?->title_en ?? 'Verified Ethiopian Residence' }}</a>
                                    </h3>
                                    <p class="text-[11px] text-[var(--viva-muted)] line-clamp-1 flex items-center gap-1.5">
                                        <svg class="w-3.5 h-3.5 shrink-0 text-[#f15a24]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                        <span class="truncate">{{ $locStr ?: 'Addis Ababa' }}</span>
                                    </p>
                                </div>
                            </div>

                            <!-- Bottom Spec Strip (Crisp SVGs + exact test-compatible Beds / Baths / m²) -->
                            <div class="mt-3.5 pt-3 px-1 border-t border-[var(--viva-border)] flex items-center justify-between text-[11px] text-[var(--viva-muted)]">
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-[var(--viva-muted)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 18v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5"/><path d="M4 11V7a2 2 0 0 1 2-2h5v6"/><path d="M2 15h20"/></svg>
                                    <span><strong class="text-[var(--viva-ink)]">{{ $beds }}</strong> Beds</span>
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-[var(--viva-muted)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 12h16v3a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4v-3Z"/><path d="M6 12V6a2 2 0 0 1 2-2h1a2 2 0 0 1 2 2v1"/><path d="M7 19v2m10-2v2"/></svg>
                                    <span><strong class="text-[var(--viva-ink)]">{{ $baths }}</strong> Baths</span>
                                </span>
                                <span class="inline-flex items-center gap-1.5">
                                    <svg class="w-3.5 h-3.5 text-[var(--viva-muted)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h4M3 15h4M9 3v4M15 3v4"/></svg>
                                    <span><strong class="text-[var(--viva-ink)]">{{ $area }}</strong> m²</span>
                                </span>
                            </div>
                        </article>
                    @endforeach
                </div>

                <!-- Graceful Category Empty State when Selected Filter Has 0 Preview Items -->
                <div
                    x-show="filteredIndexes().length === 0"
                    x-cloak
                    class="viva-card p-10 text-center space-y-3"
                >
                    <p class="text-base font-bold text-[var(--viva-ink)]">{{ __('No listings in this category preview right now.') }}</p>
                    <p class="text-xs text-[var(--viva-muted)] max-w-md mx-auto">
                        {{ __('Search our full verified marketplace inventory for more properties matching this category across Ethiopia.') }}
                    </p>
                    <div class="pt-1 flex items-center justify-center gap-3">
                        <button
                            type="button"
                            @click="selectTab('all')"
                            class="px-5 py-2.5 rounded-full border border-[var(--viva-border)] text-xs font-bold text-[var(--viva-ink)] hover:border-[#f15a24] transition cursor-pointer"
                        >
                            {{ __('Show All Featured') }}
                        </button>
                        <a
                            :href="activeExploreUrl()"
                            class="viva-btn-orange px-6 py-2.5 rounded-full text-xs font-bold inline-flex items-center gap-2"
                        >
                            <span x-text="activeExploreCta()">{{ __('app.homepage.explore_all') }}</span>
                            <span>&rarr;</span>
                        </a>
                    </div>
                </div>

                <!-- Carousel Dots + Context-Aware Explore Marketplace Link -->
                <div class="flex flex-wrap items-center justify-between gap-4 pt-2" x-show="filteredIndexes().length > 0">
                    <div class="flex items-center gap-2 mx-auto sm:mx-0">
                        <template x-for="dotIdx in Array.from({length: totalSlides()}, (_, i) => i)" :key="dotIdx">
                            <button
                                type="button"
                                @click="slidePage = dotIdx"
                                :class="slidePage === dotIdx ? 'w-7 bg-[#f15a24]' : 'w-2.5 bg-slate-300 dark:bg-slate-600 hover:bg-slate-400'"
                                class="h-2.5 rounded-full transition-all duration-300 cursor-pointer"
                                :aria-label="'Slide ' + (dotIdx + 1)"
                            ></button>
                        </template>
                    </div>

                    <a
                        :href="activeExploreUrl()"
                        href="{{ url('/search') }}"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-white dark:bg-[#152d47] border border-[var(--viva-border)] hover:border-[#f15a24] text-xs font-bold text-[#f15a24] hover:text-[#d94a18] shadow-xs transition mx-auto sm:mx-0"
                    >
                        <span x-text="activeExploreCta()">{{ __('app.homepage.explore_all') }}</span>
                        <span>&rarr;</span>
                    </a>
                </div>
            @else
                <div class="viva-card p-10 text-center space-y-3">
                    <b class="text-base text-[var(--viva-ink)] block">{{ __('No featured properties published yet.') }}</b>
                    <p class="text-xs text-[var(--viva-muted)]">{{ __('Explore our complete verified Ethiopian catalog or publish a new listing.') }}</p>
                    <a href="{{ url('/search') }}" class="viva-btn-orange inline-flex px-5 py-2.5 rounded-full text-xs font-bold">{{ __('Browse All Properties') }}</a>
                </div>
            @endif
        </div>
    </section>

    @elseif($sectionKey === 'latest_listings' && $isSectionEnabled('latest_listings'))
    <!-- ======================================================================
         SECTION 5: CURATED SELECTION FEATURED PRIME LISTINGS LEFT + REAL LEAFLET MAP RIGHT
         ====================================================================== -->
    @php
        $mapSectionEyebrow = $sectionSetting('latest_listings', 'eyebrow_en');
        if (empty($mapSectionEyebrow) || $mapSectionEyebrow === 'Spatial Directory' || $mapSectionEyebrow === 'Simple Process') {
            $mapSectionEyebrow = __('app.homepage.featured_badge') ?: 'Curated Selection';
        }
        $mapSectionTitle = $localizedSetting('latest_listings', 'title', __('Featured Prime Listings'));
        if ($mapSectionTitle === 'Latest Verified Properties' || $mapSectionTitle === 'How EthioProperty Works') {
            $mapSectionTitle = __('Featured Prime Listings');
        }
        $mapSectionSubtitle = $sectionSetting('latest_listings', 'subtitle_en');
        if (empty($mapSectionSubtitle) || str_contains((string) $mapSectionSubtitle, 'Compare latest verified listings')) {
            $mapSectionSubtitle = __('Handpicked verified properties across prime Ethiopian residential and commercial districts.');
        }
    @endphp
    <section class="viva-band-ice py-16 sm:py-24" id="curated-map">
        <div
            class="wrap grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center"
            x-data='{
                pins: @json($mapListingsPayload),
                activePinIdx: 0,
                mapInstance: null,
                markers: [],
                get activePin() {
                    return this.pins[this.activePinIdx] || null;
                },
                selectPin(idx) {
                    this.activePinIdx = idx;
                    this.syncMarkers();
                    const p = this.pins[idx];
                    if (this.mapInstance && p) {
                        try {
                            this.mapInstance.flyTo([p.lat, p.lng], 13, { duration: 0.65 });
                        } catch (e) {}
                    }
                },
                syncMarkers() {
                    this.markers.forEach((m, i) => {
                        const el = m.getElement()?.querySelector(".viva-map-pin");
                        if (el) {
                            el.classList.toggle("active", i === this.activePinIdx);
                        }
                        m.setZIndexOffset(i === this.activePinIdx ? 500 : 10);
                    });
                },
                initCuratedMap() {
                    const container = document.getElementById("vivaCuratedMap");
                    if (!container || !window.L || this.mapInstance || !this.pins.length) return;
                    try {
                        const center = [this.pins[0].lat, this.pins[0].lng];
                        const map = window.L.map(container, {
                            zoomControl: true,
                            scrollWheelZoom: false,
                            attributionControl: false
                        }).setView(center, 12);

                        if (window.EreMapLayers && typeof window.EreMapLayers.attachLayerControl === "function") {
                            window.EreMapLayers.attachLayerControl(map);
                        } else {
                            window.L.tileLayer("https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png", { maxZoom: 19 }).addTo(map);
                        }

                        const bounds = [];
                        this.pins.forEach((pin, i) => {
                            const iconHtml = `<div class="viva-map-pin ${i === 0 ? "active" : ""}"><span>${pin.compact_price || pin.price}</span></div>`;
                            const icon = window.L.divIcon({
                                className: "custom-price-pin",
                                html: iconHtml,
                                iconSize: [96, 30],
                                iconAnchor: [48, 15]
                            });
                            const marker = window.L.marker([pin.lat, pin.lng], { icon }).addTo(map);
                            marker.on("click", () => this.selectPin(i));
                            this.markers.push(marker);
                            bounds.push([pin.lat, pin.lng]);
                        });

                        if (bounds.length > 1) {
                            map.fitBounds(bounds, { padding: [45, 45], maxZoom: 13 });
                        }
                        this.mapInstance = map;
                        setTimeout(() => map.invalidateSize(), 250);
                    } catch (e) {}
                }
            }'
            x-init="setTimeout(() => initCuratedMap(), 120)"
        >
            <!-- Left 6 Cols: Curated Selection Prime Listings + KPI Summary -->
            <div class="lg:col-span-6 space-y-6 viva-reveal">
                <div class="space-y-2">
                    <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#f15a24]">
                        {{ $mapSectionEyebrow }}
                    </span>
                    <h2 class="font-display text-2xl sm:text-4xl font-extrabold text-[var(--viva-ink)] tracking-tight leading-tight">
                        {{ $mapSectionTitle }}
                    </h2>
                    <p class="text-xs sm:text-sm text-[var(--viva-muted)] leading-relaxed">
                        {{ $mapSectionSubtitle }}
                    </p>
                </div>

                <!-- 4 Curated Prime Property Rows Synced to Interactive Map -->
                <div class="space-y-3 viva-stagger">
                    <template x-for="(pin, pIdx) in pins" :key="pin.id">
                        <div
                            @mouseenter="selectPin(pIdx)"
                            @click="selectPin(pIdx)"
                            :class="activePinIdx === pIdx ? 'border-[#f15a24] shadow-md translate-x-1' : 'border-[var(--viva-border)] hover:border-[#f15a24]/50'"
                            class="bg-white dark:bg-[#152d47] border rounded-2xl p-3 flex items-center gap-4 cursor-pointer transition-all duration-200"
                        >
                            <img :src="pin.img" :alt="pin.title" class="w-24 h-16 rounded-xl object-cover shrink-0 bg-slate-200">
                            <div class="min-w-0 flex-1 space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <a :href="pin.url" class="text-xs sm:text-sm font-bold text-[var(--viva-ink)] hover:text-[#f15a24] truncate transition" x-text="pin.title"></a>
                                    <span class="text-xs font-extrabold text-[#f15a24] shrink-0" x-text="pin.price"></span>
                                </div>
                                <div class="text-[11px] text-[var(--viva-muted)] flex flex-wrap items-center gap-2">
                                    <span>⌖ <span x-text="pin.subcity"></span></span>
                                    <span>&middot;</span>
                                    <span><strong class="text-[var(--viva-ink)]" x-text="pin.beds"></strong> {{ __('Beds') }}</span>
                                    <span>&middot;</span>
                                    <span><strong class="text-[var(--viva-ink)]" x-text="pin.area"></strong> m²</span>
                                </div>
                            </div>
                            <a :href="pin.url" class="w-9 h-9 rounded-full bg-[var(--viva-ice)] hover:bg-[#f15a24] hover:text-white text-[var(--viva-ink)] grid place-items-center text-xs font-bold transition shrink-0" aria-label="View property">
                                &rarr;
                            </a>
                        </div>
                    </template>

                    @if(empty($mapListingsPayload))
                        <div class="viva-card p-6 text-xs text-[var(--viva-muted)]">
                            {{ __('Handpicked curated properties synced with PostGIS sub-city coordinates appear here automatically.') }}
                        </div>
                    @endif
                </div>

                <!-- Compact Marketplace Intelligence Counters (Gated on CMA statistics section) -->
                @if($isSectionEnabled('statistics'))
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 pt-2">
                    <div class="p-3 rounded-xl bg-white dark:bg-[#152d47] border border-[var(--viva-border)]">
                        <b class="block text-base font-extrabold text-[var(--viva-ink)]">{{ number_format((int) ($stats['published_listings'] ?? 0)) }}+</b>
                        <span class="text-[10px] font-semibold text-[var(--viva-muted)]">{{ __('app.homepage.stats_listings') }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-white dark:bg-[#152d47] border border-[var(--viva-border)]">
                        <b class="block text-base font-extrabold text-[#f15a24]">{{ number_format((int) ($stats['verified_properties'] ?? 0)) }}</b>
                        <span class="text-[10px] font-semibold text-[var(--viva-muted)]">{{ __('app.homepage.stats_verified') }}</span>
                    </div>
                    <div class="p-3 rounded-xl bg-white dark:bg-[#152d47] border border-[var(--viva-border)]">
                        <b class="block text-base font-extrabold text-[var(--viva-ink)]">{{ number_format((int) ($stats['active_locations'] ?? 0)) }}</b>
                        <span class="text-[10px] font-semibold text-[var(--viva-muted)]">{{ __('app.homepage.stats_locations') }}</span>
                    </div>
                    <a href="{{ route('companies.index') }}" class="p-3 rounded-xl bg-white dark:bg-[#152d47] border border-[var(--viva-border)] hover:border-[#f15a24]/50 transition">
                        <b class="block text-base font-extrabold text-[var(--viva-ink)]">{{ number_format((int) ($stats['registered_companies'] ?? 0)) }}+</b>
                        <span class="text-[10px] font-semibold text-[var(--viva-muted)]">{{ __('app.homepage.stats_companies') }} ↗</span>
                    </a>
                </div>
                @endif
            </div>

            <!-- Right 6 Cols: Real Interactive GIS Curated Property Map -->
            @if($sectionSetting('latest_listings', 'show_map', true))
            <div class="lg:col-span-6 viva-reveal">
                <div class="relative w-full h-[460px] rounded-3xl overflow-hidden border border-[var(--viva-border)] bg-[#e8eef5] dark:bg-[#101e31] shadow-xl">
                    <!-- Subtle Vector Road & Terrain Canvas Behind Map Tiles -->
                    <svg viewBox="0 0 400 400" class="absolute inset-0 w-full h-full text-slate-300/70 dark:text-slate-700/70 pointer-events-none" fill="none" preserveAspectRatio="none">
                        <path d="M0 140 Q140 100 220 170 T400 120" stroke="currentColor" stroke-width="2"/>
                        <path d="M40 0 Q130 160 190 250 T310 400" stroke="currentColor" stroke-width="2"/>
                        <path d="M0 280 C150 220 260 320 400 260" stroke="currentColor" stroke-width="1.4"/>
                        <circle cx="200" cy="200" r="145" stroke="currentColor" stroke-dasharray="4 6" stroke-width="1"/>
                    </svg>

                    <!-- Interactive Leaflet Map Mount -->
                    <div id="vivaCuratedMap" wire:ignore class="w-full h-full z-10"></div>

                    <!-- Top-Left Curated Selection Map Header Pill -->
                    <div class="pointer-events-none absolute top-4 left-4 right-14 z-20 flex flex-wrap items-center gap-2">
                        <div class="inline-flex items-center gap-2 px-3.5 py-2 rounded-2xl bg-[#0e2238]/92 backdrop-blur-md text-white border border-white/15 shadow-lg">
                            <span class="w-2 h-2 rounded-full bg-[#f15a24]"></span>
                            <div class="leading-tight">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-[#ff8e66]">{{ $mapSectionEyebrow }}</div>
                                <div class="text-xs font-extrabold">{{ $mapSectionTitle }}</div>
                            </div>
                        </div>
                    </div>

                    <!-- Floating Active Curated Property Preview Card -->
                    <div
                        x-show="activePin"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 translate-y-2"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        class="absolute bottom-4 inset-x-4 z-20 rounded-2xl bg-white/95 dark:bg-[#0e2238]/95 backdrop-blur-md border border-slate-200 dark:border-white/15 p-3.5 shadow-xl flex items-center justify-between gap-3"
                    >
                        <div class="flex items-center gap-3 min-w-0">
                            <img :src="activePin?.img" :alt="activePin?.title" class="w-14 h-14 rounded-xl object-cover shrink-0">
                            <div class="min-w-0">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-[#f15a24]">
                                    {{ $sectionSetting('latest_listings', 'map_badge_title') ?: __('Curated Prime Listing') }}
                                </div>
                                <div class="text-xs sm:text-sm font-extrabold text-[var(--viva-ink)] truncate" x-text="activePin?.title"></div>
                                <div class="text-[11px] font-semibold text-[var(--viva-muted)]" x-text="(activePin?.price || '') + ' · ' + (activePin?.subcity || '')"></div>
                            </div>
                        </div>
                        <a :href="activePin?.url" class="viva-btn-orange px-5 py-2.5 rounded-xl text-xs font-bold shrink-0 whitespace-nowrap">
                            {{ __('Inspect') }} &rarr;
                        </a>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </section>

    @elseif($sectionKey === 'cities_showcase' && $isSectionEnabled('cities_showcase'))
    <!-- ======================================================================
         SECTION 6: DEEP MIDNIGHT NAVY DISTRICT & CITIES SHOWCASE (5 VERTICAL CARDS)
         ====================================================================== -->
    <section class="viva-band-navy py-16 sm:py-22" id="cities">
        <div class="wrap space-y-10">
            <div class="text-center max-w-2xl mx-auto space-y-2 viva-reveal">
                <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#ff8e66]">
                    {{ $sectionSetting('cities_showcase', 'eyebrow_en') ?: __('app.homepage.neighborhoods_badge') }}
                </span>
                <h2 class="font-display text-2xl sm:text-4xl font-extrabold text-white tracking-tight">
                    {{ $localizedSetting('cities_showcase', 'title', __('app.homepage.neighborhoods_title')) }}
                </h2>
                <p class="text-xs sm:text-sm text-slate-300">
                    {{ __('app.homepage.neighborhoods_desc') }}
                </p>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4 viva-stagger viva-reveal">
                @foreach($districtCards as $cityCard)
                    <a
                        href="{{ url('/search?location=' . urlencode($cityCard['query'])) }}"
                        class="bg-white rounded-2xl p-2 text-center shadow-lg group hover:-translate-y-1.5 transition duration-300 flex flex-col justify-between"
                    >
                        <div class="aspect-[4/4.3] rounded-xl overflow-hidden bg-slate-100">
                            <img
                                src="{{ $cityCard['img'] }}"
                                alt="{{ $cityCard['name'] }}"
                                class="w-full h-full object-cover group-hover:scale-108 transition duration-500"
                                loading="lazy"
                            >
                        </div>
                        <div class="py-3 px-2 space-y-1.5">
                            <h3 class="text-sm font-extrabold text-[#0f1e2e] group-hover:text-[#f15a24] transition">
                                {{ $cityCard['name'] }}
                            </h3>
                            <span class="inline-flex items-center px-3 py-0.5 rounded-full bg-[#edf2f7] text-[10px] font-bold text-[#5a6b7c]">
                                {{ $cityCard['count'] > 0 ? $cityCard['count'] . ' ' . __('Properties') : __('Explore') }}
                            </span>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    @elseif($sectionKey === 'marquee_banner' && $isSectionEnabled('marquee_banner'))
    <!-- ======================================================================
         SECTION 7: FULL-BLEED ORANGE ANIMATED MARQUEE TICKER BANNER
         ====================================================================== -->
    @php
        $rawPhrases = (string) ($sectionSetting('marquee_banner', 'phrases_csv', 'Verified Properties Across Ethiopia | 100% ETB Escrow Protection | Proclamation 1357/2024 Licensed Brokers | Ethiopian Calendar Sync'));
        $tickerItems = array_values(array_filter(array_map('trim', explode('|', $rawPhrases))));
        if (empty($tickerItems)) {
            $tickerItems = ['Verified Properties Across Ethiopia', '100% ETB Escrow Protection'];
        }
        $marqueeSpeed = max(12, min(80, (int) ($sectionSetting('marquee_banner', 'speed_seconds', 32) ?? 32)));
    @endphp
    <div class="viva-marquee-wrap py-3.5 border-y border-[#d94a18]" aria-label="{{ __('Marketplace Highlights') }}">
        <div class="viva-marquee-track" style="animation-duration: {{ $marqueeSpeed }}s;">
            @for($repeat = 0; $repeat < 2; $repeat++)
                <div class="flex items-center gap-8 px-4">
                    @foreach($tickerItems as $phrase)
                        <span class="text-xs sm:text-sm font-extrabold tracking-wide uppercase whitespace-nowrap">
                            {{ $phrase }}
                        </span>
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full bg-white/20 text-white text-xs shrink-0" aria-hidden="true">🏠</span>
                    @endforeach
                </div>
            @endfor
        </div>
    </div>

    @elseif($sectionKey === 'testimonials' && $isSectionEnabled('testimonials'))
    <!-- ======================================================================
         SECTION 8: HAPPY HOMEOWNERS ELEVATED WHITE TESTIMONIALS CAROUSEL
         ====================================================================== -->
    <section class="viva-band-ice py-16 sm:py-22" id="testimonials">
        <div
            class="wrap"
            x-data='{
                slides: @json($testimonialSlides),
                idx: 0,
                next() { this.idx = (this.idx + 1) % this.slides.length; },
                prev() { this.idx = (this.idx - 1 + this.slides.length) % this.slides.length; },
                get current() { return this.slides[this.idx] || this.slides[0]; }
            }'
        >
            <div class="max-w-5xl mx-auto viva-card rounded-3xl p-6 sm:p-10 shadow-xl grid grid-cols-1 lg:grid-cols-12 gap-8 items-center viva-reveal">
                <!-- Left 7 Cols: Quote + Star Rating + Reviewer + Arrows -->
                <div class="lg:col-span-7 space-y-5">
                    <div class="space-y-1.5">
                        <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#f15a24]">
                            {{ $sectionSetting('testimonials', 'eyebrow_en') ?: __('Client Stories') }}
                        </span>
                        <h2 class="font-display text-2xl sm:text-3xl font-extrabold text-[var(--viva-ink)] tracking-tight">
                            {{ $localizedSetting('testimonials', 'title', __('Our Happy Homeowners')) }}
                        </h2>
                    </div>

                    <div class="flex items-center gap-1 text-amber-400 text-sm" aria-label="5 out of 5 stars">
                        <span>★</span><span>★</span><span>★</span><span>★</span><span>★</span>
                    </div>

                    <blockquote class="text-sm sm:text-base font-medium text-[var(--viva-ink)] leading-relaxed min-h-[72px]" x-text="'“' + current.quote + '”'"></blockquote>

                    <div class="flex flex-wrap items-center justify-between gap-4 pt-3 border-t border-[var(--viva-border)]">
                        <div class="flex items-center gap-3">
                            <span class="w-11 h-11 rounded-full bg-gradient-to-br from-[#0e2238] to-[#f15a24] text-white text-xs font-extrabold grid place-items-center shrink-0" x-text="current.initials"></span>
                            <div>
                                <div class="text-sm font-extrabold text-[var(--viva-ink)]" x-text="current.author"></div>
                                <div class="text-[11px] text-[var(--viva-muted)]" x-text="current.role"></div>
                            </div>
                        </div>

                        <div class="flex items-center gap-2">
                            <button type="button" @click="prev()" class="w-9 h-9 rounded-full border border-[var(--viva-border)] hover:border-[#f15a24] hover:text-[#f15a24] grid place-items-center text-sm transition cursor-pointer" aria-label="Previous testimonial">&larr;</button>
                            <button type="button" @click="next()" class="w-9 h-9 rounded-full bg-[#0e2238] hover:bg-[#f15a24] text-white grid place-items-center text-sm transition cursor-pointer" aria-label="Next testimonial">&rarr;</button>
                        </div>
                    </div>
                </div>

                <!-- Right 5 Cols: Synced Property Image -->
                <div class="lg:col-span-5">
                    <div class="aspect-[4/4.2] rounded-2xl overflow-hidden bg-slate-100 shadow-md">
                        <img
                            :src="current.img"
                            :alt="current.author"
                            class="w-full h-full object-cover transition duration-500"
                            loading="lazy"
                        >
                    </div>
                </div>
            </div>
        </div>
    </section>

    @elseif($sectionKey === 'agents_directory' && $isSectionEnabled('agents_directory'))
    <!-- ======================================================================
         SECTION 9: MEET OUR REAL ESTATE TEAM (CIRCULAR PORTRAIT ROW)
         ====================================================================== -->
    @if(($agents ?? collect())->isNotEmpty())
    <section class="viva-band-white py-16 sm:py-20" id="team">
        <div class="wrap space-y-10">
            <div class="text-center max-w-2xl mx-auto space-y-2 viva-reveal">
                <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#f15a24]">
                    {{ $sectionSetting('agents_directory', 'eyebrow_en') ?: __('Proclamation 1357/2024') }}
                </span>
                <h2 class="font-display text-2xl sm:text-4xl font-extrabold text-[var(--viva-ink)] tracking-tight">
                    {{ $localizedSetting('agents_directory', 'title', __('Meet Our Real Estate Team')) }}
                </h2>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-6 viva-stagger viva-reveal">
                @foreach($agents->take((int) $sectionSetting('agents_directory', 'max_items', 6)) as $aIdx => $agent)
                    @php
                        $agentName = $agent->user?->name ?? 'Licensed Broker';
                        $initials = collect(explode(' ', $agentName))->map(fn ($w) => strtoupper(substr($w, 0, 1)))->take(2)->implode('');
                        $avatarBg = ['#0e2238', '#f15a24', '#12715c', '#1e3a8a', '#0f766e', '#7c2d12'][$aIdx % 6];
                        $specLabel = $agent->specialization ? ucwords(str_replace('_', ' ', (string) $agent->specialization)) : ($agent->company?->trade_name ?? 'Certified Agent');
                    @endphp
                    <a href="{{ route('agents.index', ['search' => $agent->agent_code]) }}" class="text-center group block">
                        <div class="relative w-28 h-28 sm:w-32 sm:h-32 mx-auto rounded-full p-1 bg-white dark:bg-[#152d47] border border-[var(--viva-border)] shadow-md group-hover:scale-105 group-hover:border-[#f15a24] transition-all duration-300">
                            @if($agent->user?->profile_photo_path)
                                <img
                                    src="{{ asset('storage/' . ltrim($agent->user->profile_photo_path, '/')) }}"
                                    alt="{{ $agentName }}"
                                    class="w-full h-full rounded-full object-cover"
                                    loading="lazy"
                                >
                            @else
                                <div class="w-full h-full rounded-full grid place-items-center text-white font-display font-extrabold text-2xl" style="background: linear-gradient(135deg, {{ $avatarBg }}, #0f1e2e);">
                                    {{ $initials }}
                                </div>
                            @endif

                            @if($agent->is_verified_agent)
                                <span class="absolute bottom-1 right-1 w-7 h-7 rounded-full bg-[#f15a24] text-white border-2 border-white grid place-items-center text-[11px] font-bold shadow-sm" title="{{ __('Verified Broker') }}">✓</span>
                            @endif
                        </div>

                        <h3 class="mt-3.5 text-sm font-bold text-[var(--viva-ink)] group-hover:text-[#f15a24] transition line-clamp-1">
                            {{ $agentName }}
                        </h3>
                        <p class="text-[11px] text-[var(--viva-muted)] line-clamp-1 mt-0.5">
                            {{ $specLabel }}
                        </p>
                        <div class="text-[11px] font-bold text-amber-500 mt-1">
                            ★ {{ number_format((float) $agent->average_rating, 1) }}
                        </div>
                    </a>
                @endforeach
            </div>

            <div class="text-center">
                <a href="{{ route('agents.index') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full border border-[var(--viva-border)] hover:border-[#f15a24] text-xs font-bold text-[var(--viva-ink)] hover:text-[#f15a24] transition">
                    <span>{{ __('Explore All Certified Agents') }}</span>
                    <span>&rarr;</span>
                </a>
            </div>
        </div>
    </section>
    @endif

    @elseif($sectionKey === 'commercial_stays' && $isSectionEnabled('commercial_stays'))
    <!-- ======================================================================
         SECTION 10: DEVELOPMENTS, INSIGHTS & SHORT STAYS (1 BIG LEFT + 3 STACKED RIGHT)
         ====================================================================== -->
    @php
        $leadInsight = $insightCards->first();
        $stackedInsights = $insightCards->slice(1, 3);
    @endphp
    <section class="viva-band-slate py-16 sm:py-22" id="insights">
        <div class="wrap space-y-10">
            <div class="text-center max-w-2xl mx-auto space-y-2 viva-reveal">
                <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#f15a24]">
                    {{ $sectionSetting('commercial_stays', 'eyebrow_en') ?: __('Market Insights & Stays') }}
                </span>
                <h2 class="font-display text-2xl sm:text-4xl font-extrabold text-[var(--viva-ink)] tracking-tight">
                    {{ $localizedSetting('commercial_stays', 'title', __('Developments & Short-Stay Highlights')) }}
                </h2>
            </div>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch viva-reveal">
                <!-- Left 6 Cols: Large Featured Article/Project Card -->
                @if($leadInsight)
                <div class="lg:col-span-6">
                    <article class="viva-card p-4 h-full flex flex-col justify-between group">
                        <div>
                            <a href="{{ $leadInsight['url'] }}" class="block relative aspect-[16/10] rounded-2xl overflow-hidden bg-slate-200 mb-4">
                                <img
                                    src="{{ $leadInsight['img'] }}"
                                    alt="{{ $leadInsight['title'] }}"
                                    class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                                    loading="lazy"
                                >
                                <span class="absolute bottom-3 left-3 px-3 py-1 rounded-lg bg-[#f15a24] text-white text-[10px] font-bold uppercase tracking-wider shadow-sm">
                                    {{ $leadInsight['tag'] }}
                                </span>
                            </a>
                            <div class="px-1 space-y-2">
                                <div class="text-[11px] font-semibold text-[#f15a24]">📅 {{ $leadInsight['date'] }}</div>
                                <h3 class="font-display text-lg sm:text-xl font-extrabold text-[var(--viva-ink)] group-hover:text-[#f15a24] transition leading-snug">
                                    <a href="{{ $leadInsight['url'] }}">{{ $leadInsight['title'] }}</a>
                                </h3>
                                <p class="text-xs sm:text-sm text-[var(--viva-muted)] leading-relaxed">
                                    {{ $leadInsight['excerpt'] }}
                                </p>
                            </div>
                        </div>

                        <div class="pt-4 px-1">
                            <a href="{{ $leadInsight['url'] }}" class="text-xs font-bold text-[var(--viva-ink)] hover:text-[#f15a24] transition inline-flex items-center gap-1.5">
                                <span>{{ __('Read More') }}</span>
                                <span>&rarr;</span>
                            </a>
                        </div>
                    </article>
                </div>
                @endif

                <!-- Right 6 Cols: 3 Horizontally Stacked Cards -->
                <div class="lg:col-span-6 flex flex-col justify-between gap-4 viva-stagger">
                    @foreach($stackedInsights as $stackCard)
                        <article class="viva-card p-3 flex flex-col sm:flex-row items-stretch sm:items-center gap-4 group flex-1">
                            <a href="{{ $stackCard['url'] }}" class="relative w-full sm:w-44 aspect-[16/10] sm:aspect-[4/3] rounded-xl overflow-hidden shrink-0 bg-slate-200">
                                <img
                                    src="{{ $stackCard['img'] }}"
                                    alt="{{ $stackCard['title'] }}"
                                    class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                                    loading="lazy"
                                >
                                <span class="absolute bottom-2 left-2 px-2 py-0.5 rounded-md bg-[#f15a24] text-white text-[9px] font-bold uppercase tracking-wide">
                                    {{ \Illuminate\Support\Str::limit($stackCard['tag'], 18) }}
                                </span>
                            </a>

                            <div class="min-w-0 flex-1 space-y-1.5">
                                <div class="text-[10px] font-semibold text-[#f15a24]">📅 {{ $stackCard['date'] }}</div>
                                <h3 class="text-sm font-extrabold text-[var(--viva-ink)] group-hover:text-[#f15a24] transition line-clamp-2 leading-snug">
                                    <a href="{{ $stackCard['url'] }}">{{ $stackCard['title'] }}</a>
                                </h3>
                                <p class="text-xs text-[var(--viva-muted)] line-clamp-2 leading-relaxed">
                                    {{ $stackCard['excerpt'] }}
                                </p>
                                <a href="{{ $stackCard['url'] }}" class="inline-flex items-center gap-1 text-[11px] font-bold text-[var(--viva-ink)] hover:text-[#f15a24] transition pt-0.5">
                                    <span>{{ __('Read More') }}</span>
                                    <span>&rarr;</span>
                                </a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </div>
    </section>

    @elseif($sectionKey === 'companies_directory' && $isSectionEnabled('companies_directory'))
    <!-- ======================================================================
         SECTION 11: LEADING REAL ESTATE COMPANIES & DEVELOPERS (WITH IMAGES)
         ====================================================================== -->
    @if(($companies ?? collect())->isNotEmpty())
    @php
        $companyShowcaseImages = [
            'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=400&q=80',
            'https://images.unsplash.com/photo-1560518883-ce09059eeffa?auto=format&fit=crop&w=400&q=80',
            'https://images.unsplash.com/photo-1582407947304-fd86f028f716?auto=format&fit=crop&w=400&q=80',
            'https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?auto=format&fit=crop&w=400&q=80',
            'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=400&q=80',
            'https://images.unsplash.com/photo-1519501025264-65ba15a82390?auto=format&fit=crop&w=400&q=80',
        ];
    @endphp
    <section class="viva-band-white py-14 border-t border-[var(--viva-border)]" id="partners">
        <div class="wrap space-y-8">
            <div class="text-center space-y-1.5 viva-reveal">
                <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#f15a24]">
                    {{ __('Verified Brokerages & Developers') }}
                </span>
                <h2 class="font-display text-2xl sm:text-3xl font-extrabold text-[var(--viva-ink)] tracking-tight">
                    {{ $localizedSetting('companies_directory', 'title', __('Leading Real Estate Companies & Developers')) }}
                </h2>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 viva-stagger viva-reveal">
                @foreach($companies->take((int) $sectionSetting('companies_directory', 'max_items', 6)) as $cIdx => $comp)
                    @php
                        $compTitle = $comp->trade_name ?: $comp->legal_name;
                        $rawLogo = $comp->logo_path ?: ($comp->cover_image_path ?? null);
                        if (! empty($rawLogo)) {
                            $compImg = (str_starts_with($rawLogo, 'http') || str_starts_with($rawLogo, '/'))
                                ? $rawLogo
                                : asset('storage/' . ltrim($rawLogo, '/'));
                        } else {
                            $compImg = $companyShowcaseImages[$cIdx % count($companyShowcaseImages)];
                        }
                        $typeLabel = ucwords(str_replace('_', ' ', (string) ($comp->company_type ?? 'Developer')));
                    @endphp
                    <a
                        href="{{ route('companies.show', $comp->slug) }}"
                        class="viva-card p-3.5 flex items-center gap-4 group"
                        title="{{ $comp->legal_name }}"
                    >
                        <div class="relative w-16 h-16 rounded-xl overflow-hidden bg-slate-100 dark:bg-[#152d47] shrink-0 border border-[var(--viva-border)]">
                            <img
                                src="{{ $compImg }}"
                                alt="{{ $compTitle }}"
                                class="w-full h-full object-cover group-hover:scale-108 transition duration-500"
                                loading="lazy"
                            >
                            <span class="absolute bottom-1 right-1 w-6 h-6 rounded-md bg-[#0e2238]/85 text-white text-[9px] font-extrabold grid place-items-center border border-white/25">
                                {{ strtoupper(substr($compTitle, 0, 2)) }}
                            </span>
                        </div>

                        <div class="min-w-0 flex-1 space-y-0.5">
                            <div class="flex items-center gap-1.5">
                                <h3 class="text-sm font-bold text-[var(--viva-ink)] group-hover:text-[#f15a24] truncate transition">
                                    {{ $compTitle }}
                                </h3>
                                @if(($comp->verification_level ?? 0) >= 2)
                                    <span class="text-emerald-600 dark:text-emerald-400 text-xs shrink-0" title="{{ __('Verified') }}">✓</span>
                                @endif
                            </div>
                            <div class="text-[11px] font-semibold text-[#f15a24]">
                                {{ $typeLabel }}
                            </div>
                            <p class="text-[11px] text-[var(--viva-muted)] truncate">
                                {{ $comp->headquarters_address ?: 'Addis Ababa, Ethiopia' }}
                            </p>
                        </div>
                    </a>
                @endforeach
            </div>
        </div>
    </section>
    @endif
    @endif
@endforeach
</div>
</x-app-layout>
