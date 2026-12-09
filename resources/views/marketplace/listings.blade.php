<x-app-layout>
    <x-slot name="title">{{ __('Property Listings') }}</x-slot>

    @push('scripts')
        {{-- Lazy-loaded Leaflet map chunk for listings directory --}}
        @vite(['resources/js/listings-map.js'])
    @endpush

    <div
        class="ere-detail-theme min-h-screen bg-[var(--bg)] text-[var(--ink)] pb-12 haven-fade"
        x-data="{
            showMap: true,
            mobileTab: 'list', // 'list' | 'map'
            toggleMap() {
                this.showMap = !this.showMap;
            }
        }"
    >
        <!-- Dark Architectural Navy Hero Banner -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 space-y-4">
                <div class="haven-breadcrumb mb-0">
                    <a href="{{ route('home') }}">{{ __('Home') }}</a>
                    <span>/</span>
                    <span class="font-semibold">{{ __('Property Listings') }}</span>
                </div>

                <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                    <div class="space-y-2 max-w-3xl">
                        <div class="haven-pill">Verified Marketplace · Ethiopia</div>
                        <h1 class="text-3xl sm:text-5xl font-extrabold text-white tracking-tight font-display">
                            {{ __('Explore Verified Property Listings') }}
                        </h1>
                        <p class="text-xs sm:text-sm text-white/80 leading-relaxed">
                            {{ __('Discover apartments, luxury villas, commercial offices, and prime land plots with verified documentation and secure escrow options.') }}
                        </p>
                    </div>

                    <div class="flex items-center gap-2 sm:gap-3 shrink-0 flex-wrap">
                        <span class="text-xs font-medium text-white/75 hidden sm:inline">
                            {{ __('Showing :count verified properties', ['count' => $totalListings ?? $paginator->total()]) }}
                        </span>
                        <a
                            href="{{ route('agents.index') }}"
                            class="btn small"
                        >
                            <x-ere.icon name="user-check" />
                            <span>{{ __('Find Agents') }}</span>
                        </a>
                        <a
                            href="{{ route('companies.index') }}"
                            class="btn small"
                        >
                            <x-ere.icon name="building-2" />
                            <span>{{ __('Companies') }}</span>
                        </a>
                        <button
                            type="button"
                            @click="toggleMap()"
                            class="btn btn-primary small hidden lg:inline-flex items-center gap-2 cursor-pointer"
                        >
                            <x-ere.icon name="map" />
                            <span x-text="showMap ? 'Hide Map' : 'Show Map'">Hide Map</span>
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-8 space-y-7">

            <!-- Haven Architectural Filter Capsule Bar -->
            <div class="relative z-20 haven-card haven-reveal p-5 space-y-4">
                <form method="GET" action="{{ route('listings.index') }}" class="space-y-4">
                    <!-- Top Filter Row: Purpose Switcher & Search Bar -->
                    <div class="flex flex-col lg:flex-row items-stretch lg:items-center justify-between gap-3">
                        <!-- Purpose Switcher Pills -->
                        <div class="flex items-center gap-1.5 overflow-x-auto pb-1 lg:pb-0 scrollbar-none">
                            @foreach([
                                '' => 'All Modes',
                                'BUY' => 'For Sale (ግዢ)',
                                'RENT' => 'For Rent (ኪራይ)',
                                'LEASE' => 'Commercial Lease',
                                'STAY' => 'Short Stays'
                            ] as $mKey => $mLabel)
                                <a
                                    href="{{ request()->fullUrlWithQuery(['mode' => $mKey ?: null, 'page' => null]) }}"
                                    class="px-4 py-2 rounded-full text-xs font-semibold whitespace-nowrap transition-all duration-200 cursor-pointer select-none {{ (strtoupper((string)($filters['transaction_mode'] ?? '')) === (string)$mKey) || (!$mKey && empty($filters['transaction_mode'])) ? 'bg-[var(--accent)] text-[var(--on-accent)] shadow-xs' : 'bg-[var(--surface-2)] text-[var(--muted)] hover:text-[var(--ink)] border border-[var(--line)]' }}"
                                >
                                    {{ $mLabel }}
                                </a>
                            @endforeach
                        </div>

                        <!-- Mobile List / Map Toggle Tabs -->
                        <div class="lg:hidden flex items-center rounded-full bg-[var(--surface-2)] p-1 border border-[var(--line)]">
                            <button
                                type="button"
                                @click="mobileTab = 'list'"
                                :class="mobileTab === 'list' ? 'bg-[var(--accent)] text-[var(--on-accent)] font-bold shadow-xs' : 'text-[var(--muted)] hover:text-[var(--ink)]'"
                                class="flex-1 py-1.5 px-3 rounded-full text-xs font-semibold transition cursor-pointer inline-flex items-center justify-center gap-1.5"
                            >
                                <x-ere.icon name="list" />
                                <span>Listings Grid</span>
                            </button>
                            <button
                                type="button"
                                @click="mobileTab = 'map'"
                                :class="mobileTab === 'map' ? 'bg-[var(--accent)] text-[var(--on-accent)] font-bold shadow-xs' : 'text-[var(--muted)] hover:text-[var(--ink)]'"
                                class="flex-1 py-1.5 px-3 rounded-full text-xs font-semibold transition cursor-pointer inline-flex items-center justify-center gap-1.5"
                            >
                                <x-ere.icon name="map" />
                                <span>Map View</span>
                            </button>
                        </div>
                    </div>

                    <!-- Faceted Inputs Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                        <input type="hidden" name="mode" value="{{ $filters['transaction_mode'] ?? '' }}">

                        <!-- Location / Keyword -->
                        <div class="lg:col-span-2 space-y-1">
                            <label for="location" class="block text-[10px] uppercase tracking-wider text-[var(--muted)] font-semibold ml-1">
                                Sub-City / District
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-[var(--accent)]"><x-ere.icon name="map-pin" /></span>
                                <input
                                    type="text"
                                    id="location"
                                    name="location"
                                    value="{{ request('location', request('q', '')) }}"
                                    placeholder="Bole, Kazanchis, Old Airport..."
                                    class="haven-input !pl-9 text-xs"
                                >
                            </div>
                        </div>

                        <!-- Property Category -->
                        <div class="space-y-1">
                            <label for="category_id" class="block text-[10px] uppercase tracking-wider text-[var(--muted)] font-semibold ml-1">
                                Category
                            </label>
                            <select
                                id="category_id"
                                name="category_id"
                                class="haven-select text-xs cursor-pointer"
                            >
                                <option value="">All Categories</option>
                                @foreach($propertyCategories as $cat)
                                    <option value="{{ $cat->id }}" @selected(($filters['category_id'] ?? '') == $cat->id)>
                                        {{ $cat->name_en }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Bedrooms Selector -->
                        <div class="space-y-1">
                            <label for="bedrooms" class="block text-[10px] uppercase tracking-wider text-[var(--muted)] font-semibold ml-1">
                                Bedrooms
                            </label>
                            <select
                                id="bedrooms"
                                name="bedrooms"
                                class="haven-select text-xs cursor-pointer"
                            >
                                <option value="">Any Beds</option>
                                @foreach([1 => '1+ Beds', 2 => '2+ Beds', 3 => '3+ Beds', 4 => '4+ Beds', 5 => '5+ Beds'] as $bdVal => $bdText)
                                    <option value="{{ $bdVal }}" @selected(($filters['min_bedrooms'] ?? '') == $bdVal)>
                                        {{ $bdText }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <!-- Price Range -->
                        <div class="space-y-1">
                            <label class="block text-[10px] uppercase tracking-wider text-[var(--muted)] font-semibold ml-1">
                                Max Price (ETB)
                            </label>
                            <input
                                type="number"
                                name="max_price"
                                value="{{ $filters['max_price_etb'] ?? '' }}"
                                placeholder="Max ETB"
                                class="haven-input text-xs"
                            >
                        </div>

                        <!-- Submit Button -->
                        <div>
                            <button
                                type="submit"
                                class="btn btn-primary small w-full justify-center gap-1.5 cursor-pointer"
                            >
                                <span>Filter</span>
                                <span>&rarr;</span>
                            </button>
                        </div>
                    </div>
                </form>

                <!-- Active Filter Tags & Reset Bar -->
                @php
                    $activeCount = count(array_filter($filters));
                @endphp
                @if($activeCount > 0 || request()->filled('location'))
                    <div class="flex items-center gap-2 pt-3 border-t border-[var(--line)] flex-wrap text-xs">
                        <span class="text-[var(--muted)] font-medium">Active Filters:</span>
                        @if(!empty($filters['transaction_mode']))
                            <span class="haven-pill text-[11px] py-1 px-3">
                                Mode: {{ $filters['transaction_mode'] }}
                            </span>
                        @endif
                        @if(!empty($filters['min_bedrooms']))
                            <span class="haven-pill text-[11px] py-1 px-3">
                                Beds: {{ $filters['min_bedrooms'] }}+
                            </span>
                        @endif
                        @if(!empty($filters['max_price_etb']))
                            <span class="haven-pill text-[11px] py-1 px-3">
                                &le; ETB {{ number_format((float)$filters['max_price_etb']) }}
                            </span>
                        @endif
                        @if(request()->filled('location'))
                            <span class="haven-pill text-[11px] py-1 px-3">
                                Location: {{ request('location') }}
                            </span>
                        @endif
                        <a
                            href="{{ route('listings.index') }}"
                            class="text-xs text-rose-600 dark:text-rose-400 hover:underline font-semibold ml-auto"
                        >
                            Clear All Filters
                        </a>
                    </div>
                @endif
            </div>

            <!-- Responsive 50/50 Split View or 3-Column Full Grid -->
            <div class="grid grid-cols-1 gap-7 transition-all duration-300"
                 :class="showMap ? 'lg:grid-cols-12' : 'lg:grid-cols-1'">

                <!-- Left Column: Listings Cards Grid -->
                <div
                    class="space-y-6"
                    :class="[
                        showMap ? 'lg:col-span-7' : 'lg:col-span-12',
                        mobileTab === 'map' ? 'hidden lg:block' : 'block'
                    ]"
                >
                    <!-- Header sorting row -->
                    <div class="flex items-center justify-between text-xs text-[var(--muted)] pb-3 border-b border-[var(--line)]">
                        <div>
                            Showing <strong class="text-[var(--ink)]">{{ $paginator->total() }}</strong> verified properties
                        </div>
                        <div class="flex items-center gap-2">
                            <span>Sort By:</span>
                            <form method="GET" action="{{ route('listings.index') }}" class="inline">
                                @foreach(request()->except('sort', 'page') as $paramK => $paramV)
                                    @if(is_array($paramV))
                                        @foreach($paramV as $subV)
                                            <input type="hidden" name="{{ $paramK }}[]" value="{{ $subV }}">
                                        @endforeach
                                    @else
                                        <input type="hidden" name="{{ $paramK }}" value="{{ $paramV }}">
                                    @endif
                                @endforeach
                                <select
                                    name="sort"
                                    onchange="this.form.submit()"
                                    class="bg-[var(--surface)] text-[var(--ink)] rounded-[11px] border border-[var(--line)] text-xs py-1 px-3 focus:outline-none focus:border-[var(--accent)] cursor-pointer"
                                >
                                    <option value="newest" @selected(($filters['sort'] ?? '') === 'newest')>Newest First</option>
                                    <option value="price_asc" @selected(($filters['sort'] ?? '') === 'price_asc')>Price: Low to High</option>
                                    <option value="price_desc" @selected(($filters['sort'] ?? '') === 'price_desc')>Price: High to Low</option>
                                </select>
                            </form>
                        </div>
                    </div>

                    <!-- Property Cards Grid -->
                    @if($paginator->isNotEmpty())
                        <div
                            class="grid grid-cols-1 sm:grid-cols-2 gap-5 haven-stagger"
                            :class="showMap ? 'lg:grid-cols-2' : 'lg:grid-cols-3'"
                        >
                            @foreach($paginator as $listing)
                                <x-property-card :listing="$listing" />
                            @endforeach
                        </div>

                        <!-- Styled Pagination Links -->
                        <div class="pt-6 border-t border-[var(--line)]">
                            {{ $paginator->withQueryString()->links() }}
                        </div>
                    @else
                        <x-empty-state
                            title="No properties match your filter criteria"
                            description="Try clearing your budget or bedroom filters, or search a nearby sub-city like Bole or Kazanchis."
                            actionText="Clear All Filters"
                            :actionUrl="route('listings.index')"
                        />
                    @endif
                </div>

                <!-- Right Column: Interactive Leaflet Map -->
                <div
                    class="lg:sticky lg:top-24 lg:self-start"
                    :class="[
                        showMap ? 'lg:col-span-5 lg:block' : 'lg:hidden',
                        mobileTab === 'map' ? 'block' : 'hidden'
                    ]"
                    x-effect="if (showMap || mobileTab === 'map') { $nextTick(() => window.dispatchEvent(new CustomEvent('ere-map-invalidate', { detail: { id: 'ere-leaflet-map' } }))); }"
                >
                    <div class="rounded-[24px] overflow-hidden border border-[var(--line)] shadow-[var(--shadow-sm)] bg-[var(--surface)]">
                        <x-map-panel
                            :properties="$paginator->items()"
                            height="h-[520px] lg:h-[calc(100vh-160px)]"
                        />
                    </div>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
