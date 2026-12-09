<x-app-layout>
    @push('scripts')
        @vite(['resources/js/listings-map.js'])
    @endpush

    @php
        $stayFallbackPhotos = [
            'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=900&q=80',
            'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=900&q=80',
        ];
    @endphp

    <div
        class="min-h-screen viva-band-slate pb-16"
        x-data="{
            ...(window.ereSplitPaneMixin ? window.ereSplitPaneMixin('ere-stays-map', 'ere_stays_split') : { showMap: true, mapWidthPct: 34, isResizing: false, isDesktop: true, initSplitPane() {}, toggleMapPanel() { this.showMap = !this.showMap; }, setMapPreset(p) { this.mapWidthPct = p; }, startMapResize() {} }),
            mobileView: 'list',
            location: '{{ request('location', '') }}',
            guests: '{{ request('guests', '') }}',
            checkIn: '{{ request('check_in', '') }}',
            checkOut: '{{ request('check_out', '') }}',
            minPrice: '{{ request('min_price', '') }}',
            maxPrice: '{{ request('max_price', '') }}',
            init() {
                this.initSplitPane();
            },
            toggleMap() {
                this.toggleMapPanel();
            }
        }"
    >
        <!-- Dark Architectural Banner + Breadcrumb (Reference Browse Header) -->
        <x-browse.hero
            title="Verified Short Stays"
            breadcrumb-label="Stays"
            subtitle="Discover Short-Stay Accommodations — hand-picked serviced villas, executive apartments, and luxury guest suites across Addis Ababa with guaranteed backup power, fiber internet, and instant booking holds."
            bg-image="https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1600&q=80"
        />

        <!-- Floating White Stays Search & Filter Capsule Straddling Hero Edge (Full Width) -->
        <div class="relative z-20 w-full px-4 sm:px-6 lg:px-8 xl:px-10 -mt-9">
            <div class="rounded-2xl bg-white dark:bg-[#152d47] border border-[var(--viva-border)] shadow-[0_18px_46px_-18px_rgba(14,34,56,0.18)] p-4 sm:p-5">
                <form method="GET" action="{{ route('stays.index') }}" class="space-y-3.5">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                        <!-- Location Filter -->
                        <div class="space-y-1">
                            <label for="filter-location" class="block text-[10px] font-bold uppercase tracking-wider text-[var(--viva-muted)]">Location / Area</label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-[#f15a24]">
                                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                    </svg>
                                </span>
                                <input
                                    type="text"
                                    id="filter-location"
                                    name="location"
                                    value="{{ request('location') }}"
                                    placeholder="Bole, Kazanchis, CMC..."
                                    class="w-full rounded-xl border border-[var(--viva-border)] bg-[#f8fafc] dark:bg-[#0e2238] text-[var(--viva-ink)] pl-9 pr-3 py-2.5 text-xs sm:text-sm focus:border-[#f15a24] focus:outline-none"
                                />
                            </div>
                        </div>

                        <!-- Check-In Date -->
                        <div class="space-y-1">
                            <label for="filter-check-in" class="block text-[10px] font-bold uppercase tracking-wider text-[var(--viva-muted)]">Check-in</label>
                            <input
                                type="date"
                                id="filter-check-in"
                                name="check_in"
                                value="{{ request('check_in') }}"
                                class="w-full rounded-xl border border-[var(--viva-border)] bg-[#f8fafc] dark:bg-[#0e2238] text-[var(--viva-ink)] px-3 py-2.5 text-xs sm:text-sm focus:border-[#f15a24] focus:outline-none"
                            />
                        </div>

                        <!-- Check-Out Date -->
                        <div class="space-y-1">
                            <label for="filter-check-out" class="block text-[10px] font-bold uppercase tracking-wider text-[var(--viva-muted)]">Check-out</label>
                            <input
                                type="date"
                                id="filter-check-out"
                                name="check_out"
                                value="{{ request('check_out') }}"
                                class="w-full rounded-xl border border-[var(--viva-border)] bg-[#f8fafc] dark:bg-[#0e2238] text-[var(--viva-ink)] px-3 py-2.5 text-xs sm:text-sm focus:border-[#f15a24] focus:outline-none"
                            />
                        </div>

                        <!-- Guests Counter -->
                        <div class="space-y-1">
                            <label for="filter-guests" class="block text-[10px] font-bold uppercase tracking-wider text-[var(--viva-muted)]">Guests</label>
                            <select
                                id="filter-guests"
                                name="guests"
                                class="w-full rounded-xl border border-[var(--viva-border)] bg-[#f8fafc] dark:bg-[#0e2238] text-[var(--viva-ink)] px-3 py-2.5 text-xs sm:text-sm focus:border-[#f15a24] focus:outline-none cursor-pointer"
                            >
                                <option value="">Any Guests</option>
                                <option value="1" @selected(request('guests') == '1')>1 Guest</option>
                                <option value="2" @selected(request('guests') == '2')>2 Guests</option>
                                <option value="4" @selected(request('guests') == '4')>4+ Guests</option>
                                <option value="6" @selected(request('guests') == '6')>6+ Guests</option>
                                <option value="8" @selected(request('guests') == '8')>8+ Guests</option>
                            </select>
                        </div>

                        <!-- Action Buttons -->
                        <div class="flex items-end gap-2">
                            <button
                                type="submit"
                                class="viva-btn-orange flex-1 py-2.5 px-5 rounded-xl text-xs font-bold inline-flex items-center justify-center gap-2 cursor-pointer"
                            >
                                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                </svg>
                                <span>Search</span>
                            </button>
                            @if(request()->anyFilled(['location', 'guests', 'check_in', 'check_out', 'min_price', 'max_price', 'property_type']))
                                <a
                                    href="{{ route('stays.index') }}"
                                    class="px-3.5 py-2.5 rounded-xl border border-[var(--viva-border)] bg-[#f8fafc] dark:bg-[#0e2238] text-xs font-bold text-[var(--viva-ink)] hover:border-[#f15a24] transition"
                                    title="Reset all search filters"
                                >
                                    Reset
                                </a>
                            @endif
                        </div>
                    </div>

                    <!-- Nightly Price Range & Popular Neighborhood Links -->
                    <div class="flex flex-wrap items-center gap-4 pt-3 border-t border-[var(--viva-border)] text-xs">
                        <span class="font-bold text-[var(--viva-ink)]">Nightly Price (ETB):</span>
                        <div class="flex items-center gap-2">
                            <input
                                type="number"
                                name="min_price"
                                value="{{ request('min_price') }}"
                                placeholder="Min ETB"
                                class="w-28 rounded-xl border border-[var(--viva-border)] bg-[#f8fafc] dark:bg-[#0e2238] text-[var(--viva-ink)] px-3 py-1.5 text-xs focus:border-[#f15a24] focus:outline-none"
                            />
                            <span class="text-[var(--viva-muted)] font-semibold">—</span>
                            <input
                                type="number"
                                name="max_price"
                                value="{{ request('max_price') }}"
                                placeholder="Max ETB"
                                class="w-28 rounded-xl border border-[var(--viva-border)] bg-[#f8fafc] dark:bg-[#0e2238] text-[var(--viva-ink)] px-3 py-1.5 text-xs focus:border-[#f15a24] focus:outline-none"
                            />
                        </div>

                        <div class="flex flex-wrap items-center gap-1.5 sm:ml-auto text-[11px] text-[var(--viva-muted)]">
                            <span>Popular:</span>
                            <a href="{{ route('stays.index', ['location' => 'Bole']) }}" class="px-2.5 py-1 rounded-full border border-[var(--viva-border)] bg-[#f8fafc] dark:bg-[#0e2238] text-[var(--viva-ink)] hover:border-[#f15a24] hover:text-[#f15a24] transition">Bole</a>
                            <a href="{{ route('stays.index', ['location' => 'Kazanchis']) }}" class="px-2.5 py-1 rounded-full border border-[var(--viva-border)] bg-[#f8fafc] dark:bg-[#0e2238] text-[var(--viva-ink)] hover:border-[#f15a24] hover:text-[#f15a24] transition">Kazanchis</a>
                            <a href="{{ route('stays.index', ['location' => 'CMC']) }}" class="px-2.5 py-1 rounded-full border border-[var(--viva-border)] bg-[#f8fafc] dark:bg-[#0e2238] text-[var(--viva-ink)] hover:border-[#f15a24] hover:text-[#f15a24] transition">CMC</a>
                        </div>
                    </div>
                </form>
            </div>
        </div>

        <!-- Stays Split Discovery Section (Full Width) -->
        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-6 space-y-5">
            @if(count($stays) > 0)
                <x-browse.map-toolbar badge="All rates in ETB (Ethiopian Birr)">
                    <x-slot:left>
                        <span>Showing <strong class="text-[var(--viva-ink)]">{{ $totalCount }}</strong> {{ \Illuminate\Support\Str::plural('Short-Stay Property', $totalCount) }} Available</span>
                    </x-slot:left>
                </x-browse.map-toolbar>

                @php
                    $stayMarkers = collect($stays)->map(fn (array $s): array => [
                        'id' => $s['id'],
                        'title' => $s['title'],
                        'subtitle' => $s['location'],
                        'price' => (float) $s['nightly_price_etb'],
                        'price_formatted' => $s['price_formatted'] . ' / night',
                        'compact_price' => $s['price_formatted'] . '/nt',
                        'lat' => $s['lat'],
                        'lng' => $s['lng'],
                        'url' => $s['url'],
                        'image' => $s['image_url'],
                    ])->values()->all();
                @endphp

                <div x-ref="splitContainer" class="flex flex-col lg:flex-row lg:items-start gap-0 relative">
                    <!-- Left Column: Type 6 Stays Cards + Centered Orange Pagination -->
                    <div
                        :style="isDesktop && showMap ? 'width: calc(' + (100 - mapWidthPct) + '% - 16px)' : 'width: 100%'"
                        :class="mobileView === 'map' && !isDesktop ? 'hidden' : 'block'"
                        class="min-w-0 transition-[width] duration-150 ease-out"
                    >
                        <div
                            :class="!showMap
                                ? 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4'
                                : (mapWidthPct >= 50
                                    ? 'grid-cols-1 xl:grid-cols-2'
                                    : (mapWidthPct <= 29
                                        ? 'grid-cols-1 md:grid-cols-2 2xl:grid-cols-3'
                                        : 'grid-cols-1 md:grid-cols-2'))"
                            class="grid gap-6 haven-stagger"
                        >
                            @foreach($stays as $stayIdx => $stay)
                                @php
                                    $stayCover = ! empty($stay['image_url'])
                                        ? $stay['image_url']
                                        : $stayFallbackPhotos[$stayIdx % count($stayFallbackPhotos)];
                                @endphp
                                <article
                                    data-property-card
                                    data-property-id="{{ $stay['id'] }}"
                                    class="viva-type6-card h-[350px] sm:h-[370px] flex flex-col justify-between group"
                                >
                                    <!-- Full-Bleed Property Cover Image & Scrim Clipped Cleanly Inside Card Radius -->
                                    <div class="viva-type6-media">
                                        <a href="{{ $stay['url'] }}" target="_self" class="absolute inset-0 block" tabindex="-1" aria-hidden="true">
                                            <img
                                                src="{{ $stayCover }}"
                                                alt="{{ $stay['title'] }}"
                                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                                loading="lazy"
                                            />
                                        </a>
                                        <div class="pointer-events-none absolute inset-0 viva-type6-scrim"></div>
                                    </div>

                                    <!-- Top Corner Badges -->
                                    <div class="relative z-10 p-4 sm:p-5 flex items-start justify-between gap-2 pointer-events-none">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            @if($stay['verification_level'] >= 3)
                                                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-emerald-600/90 backdrop-blur-xs text-white text-[11px] font-bold shadow-xs">
                                                    <span>✓</span>
                                                    <span>Verified Tier {{ $stay['verification_level'] }}</span>
                                                </span>
                                            @endif
                                            @if($stay['is_superhost'])
                                                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-white/95 text-[#0e2238] text-[11px] font-bold shadow-xs">
                                                    <span>★</span>
                                                    <span>Superhost</span>
                                                </span>
                                            @endif
                                        </div>

                                        <div class="flex flex-wrap items-center justify-end gap-1.5">
                                            @if($stay['instant_book_enabled'])
                                                <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full bg-[#f15a24]/95 text-white text-[11px] font-bold shadow-xs">
                                                    <span>⚡</span>
                                                    <span>Instant Book</span>
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    <!-- Bottom White Overlaid Content Block (Enlarged Type 6 Style) -->
                                    <div class="relative z-10 p-4 sm:p-5 space-y-2 text-white">
                                        <div class="flex items-center justify-between gap-2 text-[11px] font-bold uppercase tracking-wider text-[#ff9c73]">
                                            <span class="truncate">{{ $stay['property_type'] }}</span>
                                            <span class="inline-flex items-center gap-1 text-white shrink-0">
                                                <span class="text-[#ff9c73]">★</span>
                                                <span>{{ number_format($stay['rating'], 2) }}</span>
                                                <span class="text-white/75 font-normal">({{ $stay['reviews_count'] }})</span>
                                            </span>
                                        </div>

                                        <h3 class="font-extrabold text-base sm:text-lg text-white line-clamp-1 leading-snug group-hover:text-[#ff9c73] transition">
                                            <a href="{{ $stay['url'] }}" target="_self">{{ $stay['title'] }}</a>
                                        </h3>

                                        <div class="flex items-baseline gap-2">
                                            <span class="text-lg sm:text-xl font-black text-white leading-none">{{ $stay['price_formatted'] }}</span>
                                            <span class="text-xs text-white/80">per night • taxes extra</span>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-white/90 pt-0.5">
                                            <span class="inline-flex items-center gap-1.5 min-w-0">
                                                <svg class="w-4 h-4 shrink-0 text-[#ff8a5c]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                                </svg>
                                                <span class="truncate max-w-[180px]">{{ $stay['location'] }}</span>
                                            </span>
                                            <span class="opacity-45">&bull;</span>
                                            <span>Up to {{ $stay['max_guests'] }} guests</span>
                                            @if(!empty($stay['rooms_overview']))
                                                <span class="opacity-45">&bull;</span>
                                                <span>{{ $stay['rooms_overview'] }}</span>
                                            @endif
                                        </div>

                                        <div class="pt-2.5 flex items-center justify-between gap-3">
                                            <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                                @foreach(array_slice($stay['amenities'], 0, 2) as $amenity)
                                                    <span class="px-2.5 py-0.5 rounded-full bg-white/15 border border-white/20 backdrop-blur-xs text-[11px] font-medium text-white truncate max-w-[115px]">
                                                        {{ $amenity }}
                                                    </span>
                                                @endforeach
                                            </div>

                                            <a
                                                href="{{ $stay['url'] }}"
                                                target="_self"
                                                class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#f15a24] hover:bg-[#d94a18] text-white text-xs font-bold shadow-md transition shrink-0 whitespace-nowrap"
                                            >
                                                <span>Select Stay</span>
                                                <span>&rarr;</span>
                                            </a>
                                        </div>
                                    </div>
                                </article>
                            @endforeach
                        </div>

                        <!-- Centered Orange Pagination (Image 1 Style) -->
                        @if($paginator->hasPages())
                            <div class="pt-8 flex justify-center">
                                {{ $paginator->links() }}
                            </div>
                        @endif
                    </div>

                    <!-- Interactive Drag Resizer Divider -->
                    <div
                        x-show="showMap"
                        x-cloak
                        @pointerdown="startMapResize($event)"
                        role="separator"
                        aria-orientation="vertical"
                        aria-label="Drag to resize stays grid and interactive map"
                        title="Drag horizontally to resize map"
                        class="hidden lg:flex ere-split-resizer self-stretch min-h-[540px]"
                    >
                        <div class="ere-split-grabber">
                            <span></span><span></span><span></span>
                        </div>
                    </div>

                    <!-- Right Sticky Hideable & Resizable Interactive Map Panel -->
                    <div
                        x-show="isDesktop ? showMap : mobileView === 'map'"
                        x-cloak
                        :style="isDesktop && showMap ? 'width: ' + mapWidthPct + '%' : 'width: 100%'"
                        class="relative rounded-2xl overflow-hidden lg:sticky lg:top-[84px] lg:h-[calc(100vh-116px)] lg:min-h-[540px] shrink-0"
                    >
                        <x-map-panel
                            id="ere-stays-map"
                            :markers="$stayMarkers"
                            entityLabel="Stays Located"
                            height="h-[440px] lg:h-full"
                        />
                    </div>
                </div>

                <!-- Mobile Bottom Map / List Switcher Pill -->
                <div class="lg:hidden fixed bottom-6 inset-x-0 flex justify-center z-30 pointer-events-none">
                    <div class="pointer-events-auto inline-flex rounded-full bg-[var(--surface)]/95 backdrop-blur text-[var(--ink)] p-1 shadow-xl border border-[var(--line)]">
                        <button
                            type="button"
                            @click="mobileView = 'list'"
                            :class="mobileView === 'list' ? 'bg-[#f15a24] text-white' : 'text-[var(--muted)]'"
                            class="px-4 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer"
                        >
                            List View
                        </button>
                        <button
                            type="button"
                            @click="mobileView = 'map'; $nextTick(() => window.dispatchEvent(new CustomEvent('ere-map-invalidate', { detail: { id: 'ere-stays-map' } })))"
                            :class="mobileView === 'map' ? 'bg-[#f15a24] text-white' : 'text-[var(--muted)]'"
                            class="px-4 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer"
                        >
                            Map View
                        </button>
                    </div>
                </div>
            @else
                <!-- Clean Helpful Empty State -->
                <div class="bg-white dark:bg-[#152d47] rounded-2xl border border-[var(--viva-border)] p-10 sm:p-14 text-center max-w-2xl mx-auto space-y-5 shadow-sm">
                    <div class="w-16 h-16 rounded-full bg-[#f15a24]/10 text-[#f15a24] flex items-center justify-center mx-auto">
                        <svg class="w-7 h-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                    </div>
                    <div class="space-y-2">
                        <h3 class="text-xl font-bold text-[var(--viva-ink)]">
                            No Short-Stays Found Matching Your Criteria
                        </h3>
                        <p class="text-xs sm:text-sm text-[var(--viva-muted)] leading-relaxed">
                            We couldn't find any available short-stay listings matching your current location, date range, or price filters. Try adjusting your search criteria or resetting filters to see all available properties.
                        </p>
                    </div>
                    <div class="pt-1 flex flex-wrap items-center justify-center gap-3">
                        <a
                            href="{{ route('stays.index') }}"
                            class="viva-btn-orange px-6 py-2.5 rounded-full text-xs font-bold inline-flex items-center gap-2"
                        >
                            Clear All Filters &amp; View All Stays
                        </a>
                    </div>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
