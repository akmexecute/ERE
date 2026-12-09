<x-app-layout>
    @php
        $reqCat = strtolower((string) request('category', ''));
        $reqCatCode = strtoupper((string) request('category_code', ''));
        $reqMode = strtoupper((string) (request('transaction_mode') ?? request('mode') ?? ''));

        if ($reqCat === 'land' || $reqCatCode === 'LND') {
            $heroTitle = __('Land & Investment Plots');
            $heroCrumb = __('Land');
        } elseif ($reqMode === 'RENT') {
            $heroTitle = __('Properties for Rent');
            $heroCrumb = __('Rent');
        } elseif ($reqMode === 'LEASE') {
            $heroTitle = __('Commercial & Land Leases');
            $heroCrumb = __('Lease');
        } elseif ($reqMode === 'STAY') {
            $heroTitle = __('Verified Short Stays');
            $heroCrumb = __('Stays');
        } elseif ($reqMode === 'BUY') {
            $heroTitle = __('Properties for Sale');
            $heroCrumb = __('Buy');
        } else {
            $heroTitle = __('All Marketplace Listings');
            $heroCrumb = __('Search');
        }
    @endphp

    <div x-data="searchSplitView()" class="min-h-screen viva-band-slate pb-16">
        <!-- Dark Architectural Banner + Breadcrumb (Reference Browse Header) -->
        <x-browse.hero
            :title="$heroTitle"
            :breadcrumb-label="$heroCrumb"
        />

        <!-- Floating White Multi-Filter Capsule Straddling Hero Bottom Edge (Full Width, Image 1 Style) -->
        <div class="relative z-20 w-full px-4 sm:px-6 lg:px-8 xl:px-10 -mt-9">
            <div class="rounded-2xl bg-white dark:bg-[#152d47] border border-[var(--viva-border)] shadow-[0_18px_46px_-18px_rgba(14,34,56,0.18)] p-4 sm:p-5">
                <form method="GET" action="{{ url('/search') }}" class="flex flex-col lg:flex-row lg:items-center gap-3">
                    <input type="hidden" name="transaction_mode" :value="transactionMode">
                    <input type="hidden" name="category" :value="categoryFilter">
                    @if(request()->filled('category_code'))
                        <input type="hidden" name="category_code" value="{{ request('category_code') }}">
                    @endif

                    <!-- Keyword / Natural Language Search Input (SRS Section 15 & 131) -->
                    <div class="relative flex-1 min-w-[220px]">
                        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-[var(--viva-muted)]">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                        </span>
                        <input
                            type="text"
                            name="q"
                            x-model="naturalQuery"
                            placeholder="{{ __('marketplace.search_placeholder') }}"
                            class="w-full rounded-xl border border-[var(--viva-border)] bg-[#f8fafc] dark:bg-[#0e2238] text-[var(--viva-ink)] pl-10 pr-9 py-3 text-xs sm:text-sm focus:bg-white dark:focus:bg-[#0e2238] focus:border-[#f15a24] focus:outline-none focus:ring-2 focus:ring-[#f15a24]/20 transition"
                        >
                        <button
                            type="button"
                            x-show="naturalQuery && naturalQuery.length > 0"
                            x-cloak
                            @click="naturalQuery = ''; $nextTick(() => $el.form.submit())"
                            aria-label="Clear search"
                            class="absolute inset-y-0 right-2.5 flex items-center text-[var(--viva-muted)] hover:text-[#f15a24] transition cursor-pointer"
                        >
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                        </button>
                    </div>

                    <!-- Property Type Dropdown (Image 1 Style Filter Field) -->
                    @if(isset($propertyTypes) && $propertyTypes->isNotEmpty())
                        <div class="shrink-0">
                            <select
                                name="property_type"
                                onchange="this.form.submit()"
                                class="w-full lg:w-48 rounded-xl border border-[var(--viva-border)] bg-[#f8fafc] dark:bg-[#0e2238] text-[var(--viva-ink)] text-xs sm:text-sm font-semibold py-3 px-3.5 focus:border-[#f15a24] focus:outline-none cursor-pointer"
                                aria-label="Property Type"
                            >
                                <option value="">{{ __('All Property Types') }}</option>
                                @foreach($propertyTypes as $pt)
                                    <option value="{{ $pt->slug }}" @selected(request('property_type') === $pt->slug)>
                                        {{ $pt->name_en }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <!-- Verified Toggle + Sort Selector + Primary Orange Search CTA -->
                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                        <label class="inline-flex items-center gap-2 px-3.5 py-3 rounded-xl border border-[var(--viva-border)] bg-[#f8fafc] dark:bg-[#0e2238] text-xs font-semibold text-[var(--viva-ink)] cursor-pointer hover:border-[#f15a24]/50 transition">
                            <input
                                type="checkbox"
                                name="verified_only"
                                value="1"
                                x-model="verifiedOnly"
                                @change="$el.form.submit()"
                                class="rounded border-[var(--viva-border)] text-[#f15a24] focus:ring-[#f15a24] accent-[#f15a24] cursor-pointer"
                            >
                            <span>{{ __('marketplace.verified_only') }}</span>
                        </label>

                        <select name="sort" x-model="sortBy" @change="$el.form.submit()" class="rounded-xl border border-[var(--viva-border)] bg-[#f8fafc] dark:bg-[#0e2238] text-[var(--viva-ink)] text-xs sm:text-sm font-semibold py-3 px-3.5 focus:border-[#f15a24] focus:outline-none cursor-pointer">
                            <option value="relevance">{{ __('marketplace.relevance') }}</option>
                            <option value="newest">{{ __('marketplace.newest') }}</option>
                            <option value="price_asc">{{ __('marketplace.price_low_high') }}</option>
                            <option value="price_desc">{{ __('marketplace.price_high_low') }}</option>
                            <option value="largest">{{ __('marketplace.largest') }}</option>
                            <option value="price_per_sqm_asc">{{ __('marketplace.price_sqm_asc') }}</option>
                        </select>

                        <button
                            type="submit"
                            class="viva-btn-orange px-7 py-3 rounded-xl text-xs sm:text-sm font-bold cursor-pointer shrink-0"
                        >
                            {{ __('marketplace.search_btn') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Workspace Body: Full Width Resizable Split Grid (Larger Left Type 6 Cards + Pagination | Right Resizable Hideable GIS Map) -->
        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-6 space-y-5">
            <x-browse.map-toolbar :badge="__('marketplace.prices_in_etb')">
                <x-slot:left>
                    <span>Showing <strong class="text-[var(--viva-ink)]" x-text="listings.length"></strong> {{ __('marketplace.showing_properties') }}</span>
                </x-slot:left>
            </x-browse.map-toolbar>

            <div x-ref="splitContainer" class="flex flex-col lg:flex-row lg:items-start gap-0 relative">
                <!-- Left Pane: Property Type 6 Grid + Centered Pagination -->
                <div
                    :style="isDesktop && showMap ? 'width: calc(' + (100 - mapWidthPct) + '% - 16px)' : 'width: 100%'"
                    :class="mobileView === 'map' && !isDesktop ? 'hidden' : 'block'"
                    class="min-w-0 transition-[width] duration-150 ease-out"
                >
                    <template x-if="listings.length === 0">
                        <div class="p-10 text-center bg-white dark:bg-[#152d47] rounded-2xl border border-[var(--viva-border)] shadow-sm space-y-3 haven-fade">
                            <div class="w-12 h-12 rounded-full bg-[#f15a24]/10 text-[#f15a24] grid place-items-center mx-auto">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/></svg>
                            </div>
                            <h3 class="text-base font-bold text-[var(--viva-ink)]">No properties found</h3>
                            <p class="text-xs text-[var(--viva-muted)] max-w-md mx-auto">
                                No active listings match your current filters. Try expanding your search area, removing specific keywords, or resetting price limits.
                            </p>
                            <div class="pt-1">
                                <a href="{{ $reqCat === 'land' ? url('/search?category=land') : ($reqMode !== '' ? url('/search?mode=' . $reqMode) : url('/search')) }}" class="viva-btn-orange inline-flex px-5 py-2.5 rounded-full text-xs font-bold">
                                    Reset All Filters
                                </a>
                            </div>
                        </div>
                    </template>

                    <div
                        x-show="listings.length > 0"
                        :class="!showMap
                            ? 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4'
                            : (mapWidthPct >= 50
                                ? 'grid-cols-1 xl:grid-cols-2'
                                : (mapWidthPct <= 29
                                    ? 'grid-cols-1 md:grid-cols-2 2xl:grid-cols-3'
                                    : 'grid-cols-1 md:grid-cols-2'))"
                        class="grid gap-6 haven-stagger"
                    >
                        <template x-for="(item, idx) in listings" :key="item.id">
                            <article
                                @mouseenter="hoveredListingId = item.id"
                                @mouseleave="hoveredListingId = null"
                                :class="hoveredListingId === item.id ? 'ring-2 ring-[#f15a24] -translate-y-1 shadow-2xl' : ''"
                                class="viva-type6-card h-[340px] sm:h-[365px] flex flex-col justify-between group"
                            >
                                <!-- Full-Bleed Architectural Cover Image & Scrim Clipped Cleanly Inside Card Radius -->
                                <div class="viva-type6-media">
                                    <a :href="item.url" class="absolute inset-0 block" tabindex="-1" aria-hidden="true">
                                        <img
                                            :src="item.image_url || fallbackImages[idx % fallbackImages.length]"
                                            :alt="item.title"
                                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                            loading="lazy"
                                        >
                                    </a>
                                    <div class="pointer-events-none absolute inset-0 viva-type6-scrim"></div>
                                </div>

                                <!-- Top Floating Corner Pills -->
                                <div class="relative z-20 p-4 sm:p-5 flex items-start justify-between gap-2 pointer-events-none">
                                    <div class="flex flex-wrap items-center gap-1.5 min-w-0">
                                        <span class="px-3 py-1 rounded-full bg-[#0e2238]/85 backdrop-blur-xs text-white text-[11px] font-mono tracking-tight border border-white/15 whitespace-nowrap truncate max-w-[140px]" x-text="item.code"></span>
                                        <template x-if="item.availability_status && item.availability_status !== 'available'">
                                            <span
                                                class="px-3 py-1 rounded-full text-[11px] font-bold uppercase tracking-wider shadow-xs"
                                                :class="item.availability_status === 'occupied' ? 'bg-amber-400 text-[#0e2238]' : 'bg-white/95 text-[#0e2238]'"
                                                x-text="item.availability_badge"
                                            ></span>
                                        </template>
                                    </div>
                                    <div class="pointer-events-auto">
                                        <x-verification.badge dynamic-level="item.verification_level" align="right" />
                                    </div>
                                </div>

                                <!-- Bottom White Overlaid Content Block (Enlarged Type 6 Signature Style) -->
                                <div class="relative z-10 p-4 sm:p-5 space-y-2 text-white">
                                    <h2 class="text-base sm:text-lg font-extrabold text-white leading-snug line-clamp-1 group-hover:text-[#ff9c73] transition">
                                        <a :href="item.url" x-text="item.title"></a>
                                    </h2>

                                    <div class="flex items-baseline justify-between gap-2">
                                        <span class="text-lg sm:text-xl font-black text-white tracking-tight" x-text="item.price_formatted"></span>
                                        <span class="text-xs font-medium text-white/80 shrink-0" x-text="item.price_per_sqm"></span>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-white/90 pt-0.5">
                                        <span class="inline-flex items-center gap-1.5 min-w-0">
                                            <svg class="w-4 h-4 shrink-0 text-[#ff8a5c]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/></svg>
                                            <span class="truncate max-w-[180px]" x-text="item.subcity"></span>
                                        </span>
                                        <span class="opacity-45">&bull;</span>
                                        <span><strong x-text="item.bedrooms"></strong> {{ __('marketplace.beds') }}</span>
                                        <span class="opacity-45">&bull;</span>
                                        <span><strong x-text="item.bathrooms"></strong> {{ __('marketplace.baths') }}</span>
                                        <span class="opacity-45">&bull;</span>
                                        <span><strong x-text="item.area_sqm"></strong> m²</span>
                                    </div>

                                    <!-- Roomier Action Bar (Preserves Exact Transaction & Vault Links) -->
                                    <div class="pt-2.5 flex items-center justify-between gap-3">
                                        <a
                                            :href="item.is_available === false && item.availability_status !== 'occupied' ? item.url : (item.action_url || item.url)"
                                            :class="item.is_available === false && item.availability_status !== 'occupied'
                                                ? 'bg-white/15 hover:bg-white/25 text-white border border-white/25'
                                                : 'bg-[#f15a24] hover:bg-[#d94a18] text-white shadow-md'"
                                            class="inline-flex items-center justify-center px-4 py-2 rounded-full text-xs font-bold transition-all whitespace-nowrap"
                                            x-text="
                                                item.is_available === false && item.availability_status !== 'occupied' ? (item.availability_badge || 'Currently Held') :
                                                (item.availability_status === 'occupied' ? (item.availability_badge + ' · Future Dates →') :
                                                (item.transaction_mode === 'RENT' ? 'Apply to Rent →' :
                                                (item.transaction_mode === 'LEASE' ? 'Lease / Apply →' :
                                                (item.transaction_mode === 'STAY' ? 'Book Stay →' :
                                                (item.category_code === 'LND' ? 'Apply / Buy Land →' : 'Apply / Buy Property →')))))
                                            "
                                        ></a>
                                        <a :href="item.url" class="text-xs font-semibold text-white/90 hover:text-white underline-offset-2 hover:underline truncate max-w-[165px] text-right">
                                            {{ __('marketplace.view_vault') }}
                                        </a>
                                    </div>
                                </div>
                            </article>
                        </template>
                    </div>

                    <!-- Numbered Orange Pill Pagination (Image 1 Style) -->
                    @if(isset($paginator) && $paginator->hasPages())
                        <div class="pt-8 flex justify-center">
                            {{ $paginator->withQueryString()->links() }}
                        </div>
                    @endif
                </div>

                <!-- Interactive Drag Resizer Divider (Desktop Only when Map Shown) -->
                <div
                    x-show="showMap"
                    x-cloak
                    @pointerdown="startMapResize($event)"
                    role="separator"
                    aria-orientation="vertical"
                    aria-label="Drag to resize listings grid and interactive map"
                    title="Drag horizontally to resize map"
                    class="hidden lg:flex ere-split-resizer self-stretch min-h-[540px]"
                >
                    <div class="ere-split-grabber">
                        <span></span><span></span><span></span>
                    </div>
                </div>

                <!-- Right Pane: Sticky Resizable & Hideable Interactive GIS Map -->
                <div
                    x-show="isDesktop ? showMap : mobileView === 'map'"
                    x-cloak
                    :style="isDesktop && showMap ? 'width: ' + mapWidthPct + '%' : 'width: 100%'"
                    class="@container/map relative rounded-2xl overflow-hidden border border-[var(--viva-border)] bg-[var(--surface-2)] shadow-xl min-h-[440px] lg:sticky lg:top-[84px] lg:h-[calc(100vh-116px)] lg:min-h-[540px] shrink-0"
                >
                    <!-- Map Controls Overlay -->
                    <div class="absolute top-3.5 left-3.5 right-3.5 z-30 flex flex-wrap items-center justify-between gap-2 pointer-events-none">
                        <label class="pointer-events-auto inline-flex items-center gap-2 bg-[var(--surface)]/95 backdrop-blur px-3.5 py-2 rounded-full shadow-md border border-[var(--line)] text-xs font-semibold text-[var(--ink)] cursor-pointer">
                            <input type="checkbox" x-model="searchAsMapMoves" class="rounded border-[var(--line)] accent-[#f15a24] text-[#f15a24] focus:ring-[#f15a24]">
                            <span>{{ __('marketplace.search_as_map_moves') }}</span>
                        </label>

                        <div class="pointer-events-auto flex flex-wrap items-center gap-2">
                            <!-- Map Style Switcher: Roadmap vs Satellite -->
                            <div class="inline-flex rounded-full bg-[var(--surface)]/95 backdrop-blur p-1 shadow-md border border-[var(--line)] text-xs font-semibold" role="group" aria-label="Map style switcher">
                                <button
                                    type="button"
                                    @click="setMapStyle('roadmap')"
                                    :aria-pressed="mapStyle === 'roadmap' ? 'true' : 'false'"
                                    :class="mapStyle === 'roadmap' ? 'bg-[#f15a24] text-white shadow-sm' : 'text-[var(--muted)] hover:text-[var(--ink)]'"
                                    class="px-3 py-1 rounded-full transition cursor-pointer"
                                >
                                    Roadmap
                                </button>
                                <button
                                    type="button"
                                    @click="setMapStyle('satellite')"
                                    :aria-pressed="mapStyle === 'satellite' ? 'true' : 'false'"
                                    :class="mapStyle === 'satellite' ? 'bg-[#f15a24] text-white shadow-sm' : 'text-[var(--muted)] hover:text-[var(--ink)]'"
                                    class="px-3 py-1 rounded-full transition cursor-pointer"
                                >
                                    Satellite
                                </button>
                            </div>

                            <!-- Map Layer Mode Switcher: Properties vs ETB/m² Heatmap (Module 34.2) -->
                            <div class="inline-flex rounded-full bg-[var(--surface)]/95 backdrop-blur p-1 shadow-md border border-[var(--line)] text-xs font-semibold">
                                <button
                                    type="button"
                                    @click="setMapMode('properties')"
                                    :class="mapMode === 'properties' ? 'bg-[#f15a24] text-white' : 'text-[var(--muted)] hover:text-[var(--ink)]'"
                                    class="px-3 py-1 rounded-full transition cursor-pointer"
                                >
                                    Properties
                                </button>
                                <button
                                    type="button"
                                    @click="setMapMode('heatmap')"
                                    :class="mapMode === 'heatmap' ? 'bg-[#f15a24] text-white' : 'text-[var(--muted)] hover:text-[var(--ink)]'"
                                    class="px-3 py-1 rounded-full transition flex items-center gap-1 cursor-pointer"
                                >
                                    <span>ETB/m² Heatmap</span>
                                    <span class="px-1.5 py-0.2 rounded-full bg-white/20 text-[9px] font-mono">Pro</span>
                                </button>
                            </div>

                            <!-- Quick Collapse Button Inside Map Header -->
                            <button
                                type="button"
                                @click="toggleMapPanel()"
                                title="Hide map panel"
                                class="hidden lg:inline-flex items-center justify-center w-8 h-8 rounded-full bg-[var(--surface)]/95 backdrop-blur border border-[var(--line)] text-[var(--ink)] hover:bg-[#f15a24] hover:text-white hover:border-[#f15a24] shadow-md transition cursor-pointer"
                                aria-label="Close map panel"
                            >
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                            </button>
                        </div>
                    </div>

                    <!-- Entitlement Gate / Upgrade Notice for Heatmap -->
                    <div
                        x-show="mapMode === 'heatmap' && heatmapError"
                        x-cloak
                        @click.self="setMapMode('properties')"
                        @keydown.escape.window="if (mapMode === 'heatmap' && heatmapError) setMapMode('properties')"
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="heatmap-gate-title"
                        class="absolute inset-0 z-20 flex items-center justify-center bg-[#0b1b2e]/30 backdrop-blur-[2px] px-3 pb-4 pt-32 @[440px]/map:pt-24 @[720px]/map:pt-16 @[440px]/map:px-5 overflow-y-auto"
                    >
                        <div class="haven-modal-in relative w-full max-w-[340px] @[440px]/map:max-w-[400px] rounded-[20px] bg-[var(--surface)]/98 backdrop-blur-md text-[var(--ink)] border border-[var(--line)] shadow-2xl p-4 sm:p-5 space-y-3.5 my-auto">
                            <button
                                type="button"
                                @click="setMapMode('properties')"
                                aria-label="Close upgrade notice"
                                class="absolute top-3.5 right-3.5 w-7 h-7 rounded-full inline-flex items-center justify-center text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] transition cursor-pointer"
                            >
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 6 6 18"/><path d="m6 6 12 12"/></svg>
                            </button>

                            <div class="flex items-start gap-3 pr-7">
                                <span class="w-9 h-9 rounded-xl bg-[#f15a24]/12 text-[#f15a24] inline-flex items-center justify-center text-base shrink-0 mt-0.5">
                                    🔒
                                </span>
                                <div class="min-w-0 space-y-1">
                                    <h4 id="heatmap-gate-title" class="text-sm sm:text-[15px] font-bold leading-snug text-[var(--ink)]">
                                        Advanced Spatial Heatmaps Require Subscription
                                    </h4>
                                    <p class="text-xs text-[var(--muted)] leading-relaxed break-words" x-text="heatmapError"></p>
                                </div>
                            </div>

                            <div class="flex flex-col-reverse @[380px]/map:flex-row @[380px]/map:flex-wrap @[380px]/map:items-center justify-end gap-2 pt-3 border-t border-[var(--line)]">
                                <button
                                    type="button"
                                    @click="setMapMode('properties')"
                                    class="inline-flex items-center justify-center px-3.5 py-2 rounded-full text-xs font-semibold border border-[var(--line)] bg-[var(--surface-2)] text-[var(--ink)] hover:border-[var(--line-strong)] transition cursor-pointer whitespace-nowrap"
                                >
                                    Back to Normal Map
                                </button>
                                <a
                                    href="{{ route('subscriptions.index') }}"
                                    class="viva-btn-orange inline-flex items-center justify-center px-4 py-2 rounded-full text-xs font-bold whitespace-nowrap shadow-sm"
                                >
                                    View Subscription Plans &rarr;
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Heatmap Choropleth Legend (Module 34.2) -->
                    <div
                        x-show="mapMode === 'heatmap' && !heatmapError"
                        x-cloak
                        class="absolute bottom-6 left-4 z-10 bg-[var(--surface)]/95 backdrop-blur p-4 rounded-[20px] shadow-lg border border-[var(--line)] text-xs space-y-2 pointer-events-auto max-w-xs"
                    >
                        <div class="font-bold text-[var(--ink)] flex items-center justify-between gap-2">
                            <span>Asking Price Tiers (ETB/m²)</span>
                            <span class="text-[10px] text-[#f15a24] font-mono" x-text="transactionMode"></span>
                        </div>

                        <div class="space-y-1 text-[11px]">
                            <div class="flex items-center gap-2">
                                <span class="h-3 w-5 rounded bg-[#059669]"></span>
                                <span class="text-[var(--ink)]">Tier 1 (&lt; 25,000 ETB/m²)</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="h-3 w-5 rounded bg-[#0284c7]"></span>
                                <span class="text-[var(--ink)]">Tier 2 (25,000 &ndash; 40,000 ETB/m²)</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="h-3 w-5 rounded bg-[#d97706]"></span>
                                <span class="text-[var(--ink)]">Tier 3 (40,000 &ndash; 55,000 ETB/m²)</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="h-3 w-5 rounded bg-[#c2410c]"></span>
                                <span class="text-[var(--ink)]">Tier 4 (55,000 &ndash; 75,000 ETB/m²)</span>
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="h-3 w-5 rounded bg-[#7f1d1d]"></span>
                                <span class="text-[var(--ink)]">Tier 5 (&ge; 75,000 ETB/m²)</span>
                            </div>
                        </div>

                        <div class="pt-1.5 border-t border-[var(--line)] text-[10px] text-[var(--muted)] leading-tight">
                            * Platform Asking Price Indicator (Not government tax valuation)
                        </div>
                    </div>

                    <!-- Map Canvas Container (Bound to MapAdapter / Leaflet) -->
                    <div id="ep-split-map" class="w-full h-[460px] lg:h-full z-0"></div>
                </div>
            </div>

            <!-- Mobile Sticky Bottom Pill Toggle: [ Map View | List View ] -->
            <div class="lg:hidden fixed bottom-6 inset-x-0 flex justify-center z-30 pointer-events-none">
                <div class="pointer-events-auto inline-flex rounded-full bg-[var(--surface)]/95 backdrop-blur text-[var(--ink)] p-1 shadow-xl border border-[var(--line)]">
                    <button
                        type="button"
                        @click="mobileView = 'list'"
                        :class="mobileView === 'list' ? 'bg-[#f15a24] text-white' : 'text-[var(--muted)]'"
                        class="px-4 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer"
                    >
                        {{ __('marketplace.view_list') }}
                    </button>
                    <button
                        type="button"
                        @click="mobileView = 'map'"
                        :class="mobileView === 'map' ? 'bg-[#f15a24] text-white' : 'text-[var(--muted)]'"
                        class="px-4 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer"
                    >
                        {{ __('marketplace.view_map') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        (function() {
            function initSearchSplitViewComponent() {
                if (!window.Alpine) return;

                const splitMixin = window.ereSplitPaneMixin
                    ? window.ereSplitPaneMixin('ep-split-map', 'ere_search_split')
                    : {
                        showMap: true,
                        mapWidthPct: 34,
                        isResizing: false,
                        isDesktop: true,
                        initSplitPane() {},
                        toggleMapPanel() { this.showMap = !this.showMap; },
                        setMapPreset(pct) { this.mapWidthPct = pct; },
                        startMapResize() {},
                    };

                window.Alpine.data('searchSplitView', () => ({
                    ...splitMixin,
                    mobileView: 'list',
                    hoveredListingId: null,
                    fallbackImages: [
                        'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=900&q=80',
                        'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=900&q=80',
                        'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=900&q=80',
                        'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=900&q=80',
                    ],
                    searchAsMapMoves: {{ request()->boolean('search_as_map_moves') || request()->hasAny(['sw_lat', 'sw_lng', 'ne_lat', 'ne_lng']) ? 'true' : 'false' }},
                    naturalQuery: {!! json_encode($rawQuery ?? request('q', '')) !!},
                    transactionMode: {!! json_encode(request('transaction_mode') ?? request('mode') ?? '') !!},
                    categoryFilter: {!! json_encode((string) request('category', '')) !!},
                    sortBy: {!! json_encode(request('sort', 'relevance')) !!},
                    verifiedOnly: {{ request()->boolean('verified_only') ? 'true' : 'false' }},
                    listings: {!! json_encode($listingsJson ?? []) !!},
                    mapStyle: {!! json_encode(request('map_style', 'roadmap') === 'satellite' ? 'satellite' : 'roadmap') !!},
                    mapMode: 'properties',
                    heatmapLoading: false,
                    heatmapError: null,
                    mapInstance: null,
                    layerController: null,
                    markersLayerGroup: null,
                    heatmapLayer: null,
                    stopResizeObserver: null,

                    init() {
                        this.initSplitPane();

                        this.$watch('mobileView', (view) => {
                            if (view === 'map') {
                                this.$nextTick(() => {
                                    window.dispatchEvent(new CustomEvent('ere-map-invalidate', { detail: { id: 'ep-split-map' } }));
                                });
                            }
                        });

                        this.$nextTick(() => {
                            let attempts = 0;
                            const checkMap = setInterval(() => {
                                attempts += 1;
                                if (window.L && window.EreMapLayers) {
                                    clearInterval(checkMap);
                                    this.initMap();
                                } else if (attempts > 80) {
                                    clearInterval(checkMap);
                                }
                            }, 50);
                        });
                    },

                    setMapStyle(style) {
                        const normalized = window.EreMapLayers
                            ? window.EreMapLayers.normalizeMapMode(style)
                            : (style === 'satellite' ? 'satellite' : 'default');
                        this.mapStyle = normalized;
                        if (this.layerController) {
                            this.layerController.setMode(normalized);
                        }
                    },

                    async setMapMode(mode) {
                        if (this.mapMode === mode) return;
                        this.mapMode = mode;

                        if (mode === 'heatmap') {
                            if (this.mapInstance && this.markersLayerGroup) {
                                this.mapInstance.removeLayer(this.markersLayerGroup);
                            }
                            this.heatmapLoading = true;
                            this.heatmapError = null;
                            try {
                                const resp = await fetch('/api/gis/neighborhood-heatmap?transaction_mode=' + encodeURIComponent(this.transactionMode || 'BUY'), {
                                    headers: { 'Accept': 'application/json' }
                                });
                                const data = await resp.json();
                                if (!resp.ok) {
                                    this.heatmapError = data.message || 'Advanced PostGIS neighborhood heatmaps require an active Agent Pro, Agency, Developer, or Enterprise subscription.';
                                    return;
                                }

                                if (!this.mapInstance) return;

                                if (this.heatmapLayer) {
                                    this.mapInstance.removeLayer(this.heatmapLayer);
                                }

                                const tierPalette = {
                                    1: '#059669',
                                    2: '#0284c7',
                                    3: '#d97706',
                                    4: '#c2410c',
                                    5: '#7f1d1d'
                                };

                                this.heatmapLayer = window.L.geoJSON(data, {
                                    style: (feature) => ({
                                        fillColor: tierPalette[feature.properties.price_tier] || '#64748b',
                                        weight: 2,
                                        opacity: 0.9,
                                        color: '#ffffff',
                                        fillOpacity: 0.65
                                    }),
                                    onEachFeature: (feature, layer) => {
                                        const p = feature.properties;
                                        const content = '<div class="p-2 text-xs font-sans space-y-1">' +
                                            '<div class="font-bold text-[#1d1d1f]">' + p.neighborhood_name + '</div>' +
                                            '<div class="text-[11px] text-[#315c50] font-bold">Avg: ' + new Intl.NumberFormat('en-ET').format(p.avg_price_per_sqm_etb) + ' ETB/m²</div>' +
                                            '<div class="text-[11px] text-[#6e6e73]">Median: ' + new Intl.NumberFormat('en-ET').format(p.median_price_per_sqm_etb) + ' ETB/m²</div>' +
                                            '<div class="text-[10px] text-[#6e6e73]">Sample: ' + p.sample_size + ' listings · Tier ' + p.price_tier + '</div>' +
                                            '</div>';
                                        layer.bindPopup(content);
                                    }
                                }).addTo(this.mapInstance);

                                if (this.heatmapLayer.getBounds().isValid()) {
                                    this.mapInstance.fitBounds(this.heatmapLayer.getBounds(), { padding: [20, 20] });
                                }
                            } catch (e) {
                                this.heatmapError = 'Failed to load geospatial heatmap layer.';
                            } finally {
                                this.heatmapLoading = false;
                            }
                        } else {
                            if (this.mapInstance) {
                                if (this.heatmapLayer) {
                                    this.mapInstance.removeLayer(this.heatmapLayer);
                                }
                                if (this.markersLayerGroup) {
                                    this.mapInstance.addLayer(this.markersLayerGroup);
                                }
                            }
                            this.heatmapError = null;
                        }
                    },

                    initMap() {
                        const mapEl = document.getElementById('ep-split-map');
                        if (!window.L || !window.EreMapLayers || !mapEl || this.mapInstance) return;

                        const validCoords = this.listings
                            .map((item) => ({
                                item,
                                lat: Number.parseFloat(item.lat),
                                lng: Number.parseFloat(item.lng),
                            }))
                            .filter(({ lat, lng }) => Number.isFinite(lat) && Number.isFinite(lng) && (lat !== 0 || lng !== 0));

                        const defaultCenter = validCoords.length > 0
                            ? [validCoords[0].lat, validCoords[0].lng]
                            : [9.0192, 38.7525];

                        const map = window.L.map('ep-split-map', window.EreMapLayers.createMapConfig({
                            center: defaultCenter,
                            zoom: 12,
                        }));

                        this.mapInstance = map;

                        const bounds = validCoords.map(({ lat, lng }) => [lat, lng]);
                        const applyBounds = () => {
                            if (bounds.length === 1) {
                                map.setView(bounds[0], 14, { animate: false });
                            } else if (bounds.length > 1) {
                                map.fitBounds(bounds, { padding: [44, 44], maxZoom: 14, animate: false });
                            }
                        };

                        if (mapEl.offsetWidth > 0 && mapEl.offsetHeight > 0) {
                            applyBounds();
                        }

                        window.L.control.zoom({ position: 'bottomright' }).addTo(map);

                        this.layerController = window.EreMapLayers.createBaseLayerController(window.L, map, {
                            initialMode: this.mapStyle,
                            onChange: (mode) => {
                                this.mapStyle = mode;
                            },
                        });

                        const markers = {};
                        const markerGroup = window.L.layerGroup().addTo(map);
                        this.markersLayerGroup = markerGroup;

                        validCoords.forEach(({ item, lat, lng }) => {
                            const safePrice = window.EreMapLayers.escapeMapHtml(item.compact_price || 'View');
                            const icon = window.L.divIcon({
                                className: 'custom-price-pin',
                                html: '<div class="ere-pin-center"><div id="pin-' + window.EreMapLayers.escapeMapHtml(item.id) + '" class="px-2.5 py-1 rounded-full bg-[#0e2238] text-white text-xs font-bold shadow-lg border border-white/25 cursor-pointer whitespace-nowrap transition-colors hover:bg-[#f15a24]">' + safePrice + '</div></div>',
                                iconSize: [0, 0],
                                iconAnchor: [0, 0]
                            });

                            const marker = window.L.marker([lat, lng], { icon });
                            marker.on('click', () => {
                                window.location.href = item.url;
                            });
                            marker.addTo(markerGroup);
                            markers[item.id] = marker;
                        });

                        this.stopResizeObserver = window.EreMapLayers.observeMapResize(mapEl, map, {
                            onFirstVisible: () => applyBounds(),
                        });
                        window.EreMapLayers.installTrackpadZoom(map, mapEl, { mode: 'wheel_and_pinch' });

                        let userInteracted = false;
                        if (mapEl) {
                            mapEl.addEventListener('pointerdown', () => { userInteracted = true; }, { passive: true });
                            mapEl.addEventListener('wheel', () => { userInteracted = true; }, { passive: true });
                        }

                        let moveTimeout = null;
                        map.on('dragend zoomend', () => {
                            if (!userInteracted || !this.searchAsMapMoves) return;
                            clearTimeout(moveTimeout);
                            moveTimeout = setTimeout(() => {
                                const b = map.getBounds();
                                if (!b.isValid() || b.getSouthWest().lat === b.getNorthEast().lat) return;
                                const params = new URLSearchParams(window.location.search);
                                params.set('sw_lat', b.getSouthWest().lat.toFixed(5));
                                params.set('sw_lng', b.getSouthWest().lng.toFixed(5));
                                params.set('ne_lat', b.getNorthEast().lat.toFixed(5));
                                params.set('ne_lng', b.getNorthEast().lng.toFixed(5));
                                params.set('search_as_map_moves', '1');
                                params.set('map_style', this.mapStyle);
                                window.location.search = params.toString();
                            }, 950);
                        });

                        this.$watch('hoveredListingId', (id) => {
                            document.querySelectorAll('.custom-price-pin [id^="pin-"]').forEach(el => {
                                el.classList.remove('bg-[#f15a24]', 'scale-125', 'ring-2', 'ring-white');
                                el.classList.add('bg-[#0e2238]', 'text-white');
                            });
                            if (id && markers[id]) {
                                const targetPin = document.getElementById('pin-' + id);
                                if (targetPin) {
                                    targetPin.classList.remove('bg-[#0e2238]');
                                    targetPin.classList.add('bg-[#f15a24]', 'scale-125', 'ring-2', 'ring-white');
                                }
                            }
                        });
                    }
                }));
            }

            if (window.Alpine && window.ereSplitPaneMixin) {
                initSearchSplitViewComponent();
            } else {
                document.addEventListener('alpine:init', initSearchSplitViewComponent);
            }
        })();
    </script>
</x-app-layout>
