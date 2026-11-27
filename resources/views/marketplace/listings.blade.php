<x-app-layout>
    <x-slot name="title">{{ __('Property Listings — EthioProperty Marketplace') }}</x-slot>

    @push('scripts')
        {{-- Lazy-loaded Leaflet map chunk for listings directory --}}
        @vite(['resources/js/listings-map.js'])
    @endpush

    <div
        class="min-h-screen py-8 lg:py-12 bg-[#f5f5f7] text-[#1d1d1f]"
        x-data="{
            showMap: true,
            mobileTab: 'list', // 'list' | 'map'
            toggleMap() {
                this.showMap = !this.showMap;
            }
        }"
    >
        <div class="wrap space-y-7">

            <!-- Breadcrumbs -->
            <div class="flex items-center gap-2 text-xs text-[#6e6e73]">
                <a href="{{ route('home') }}" class="hover:text-[#1d1d1f] transition">{{ __('Home') }}</a>
                <span>/</span>
                <span class="text-[#1d1d1f] font-medium">{{ __('Property Listings') }}</span>
            </div>

            <!-- Page Header -->
            <div class="flex flex-col md:flex-row md:items-end justify-between gap-6 pb-6 border-b border-[#e7e7ea]">
                <div class="space-y-2 max-w-2xl">
                    <div class="eyebrow">Verified Marketplace · Ethiopia</div>
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold text-[#1d1d1f] tracking-tight">
                        {{ __('Explore Verified Property Listings') }}
                    </h1>
                    <p class="text-xs sm:text-sm text-[#6e6e73] leading-relaxed">
                        {{ __('Discover apartments, luxury villas, commercial offices, and prime land plots with verified documentation and secure escrow options.') }}
                    </p>
                </div>

                <div class="flex items-center gap-2 sm:gap-3 shrink-0 flex-wrap">
                    <span class="text-xs font-medium text-[#6e6e73] hidden sm:inline">
                        {{ __('Showing :count verified properties', ['count' => $totalListings ?? $paginator->total()]) }}
                    </span>
                    <a
                        href="{{ route('agents.index') }}"
                        class="btn ghost small"
                    >
                        <span>👨‍💼</span>
                        <span>{{ __('Find Agents') }}</span>
                    </a>
                    <a
                        href="{{ route('companies.index') }}"
                        class="btn ghost small"
                    >
                        <span>🏢</span>
                        <span>{{ __('Companies') }}</span>
                    </a>
                    <button
                        type="button"
                        @click="toggleMap()"
                        class="btn ghost small hidden lg:inline-flex items-center gap-2 cursor-pointer"
                    >
                        <span>🗺️</span>
                        <span x-text="showMap ? 'Hide Map' : 'Show Map'">Hide Map</span>
                    </button>
                </div>
            </div>

            <!-- Sticky Architectural Filter Capsule Bar -->
            <div class="sticky top-20 z-30 bg-white rounded-[24px] border border-[#e7e7ea] p-5 shadow-[0_18px_55px_rgba(16,26,24,0.08)] space-y-4">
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
                                    class="px-4 py-2 rounded-full text-xs font-semibold whitespace-nowrap transition-all duration-200 cursor-pointer select-none {{ (strtoupper((string)($filters['transaction_mode'] ?? '')) === (string)$mKey) || (!$mKey && empty($filters['transaction_mode'])) ? 'bg-[#315c50] text-white shadow-xs' : 'bg-[#f5f5f7] text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#eaecee]' }}"
                                >
                                    {{ $mLabel }}
                                </a>
                            @endforeach
                        </div>

                        <!-- Mobile List / Map Toggle Tabs -->
                        <div class="lg:hidden flex items-center rounded-full bg-[#f5f5f7] p-1 border border-[#e7e7ea]">
                            <button
                                type="button"
                                @click="mobileTab = 'list'"
                                :class="mobileTab === 'list' ? 'bg-[#1d1d1f] text-white font-bold shadow-xs' : 'text-[#6e6e73] hover:text-[#1d1d1f]'"
                                class="flex-1 py-1.5 px-3 rounded-full text-xs font-semibold transition cursor-pointer text-center"
                            >
                                📋 Listings Grid
                            </button>
                            <button
                                type="button"
                                @click="mobileTab = 'map'"
                                :class="mobileTab === 'map' ? 'bg-[#1d1d1f] text-white font-bold shadow-xs' : 'text-[#6e6e73] hover:text-[#1d1d1f]'"
                                class="flex-1 py-1.5 px-3 rounded-full text-xs font-semibold transition cursor-pointer text-center"
                            >
                                🗺️ Map View
                            </button>
                        </div>
                    </div>

                    <!-- Faceted Inputs Grid -->
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3 items-end">
                        <input type="hidden" name="mode" value="{{ $filters['transaction_mode'] ?? '' }}">

                        <!-- Location / Keyword -->
                        <div class="lg:col-span-2 space-y-1">
                            <label for="location" class="block text-[10px] uppercase tracking-wider text-[#6e6e73] font-semibold ml-1">
                                Sub-City / District
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-[#315c50]">📍</span>
                                <input
                                    type="text"
                                    id="location"
                                    name="location"
                                    value="{{ request('location', request('q', '')) }}"
                                    placeholder="Bole, Kazanchis, Old Airport..."
                                    class="w-full pl-9 pr-3 py-2.5 rounded-[14px] bg-[#f5f5f7] text-[#1d1d1f] placeholder:text-[#8e8e93] text-xs border border-transparent focus:border-[#315c50]/30 focus:bg-white focus:outline-none transition"
                                >
                            </div>
                        </div>

                        <!-- Property Category -->
                        <div class="space-y-1">
                            <label for="category_id" class="block text-[10px] uppercase tracking-wider text-[#6e6e73] font-semibold ml-1">
                                Category
                            </label>
                            <select
                                id="category_id"
                                name="category_id"
                                class="w-full px-3.5 py-2.5 rounded-[14px] bg-[#f5f5f7] text-[#1d1d1f] text-xs border border-transparent focus:border-[#315c50]/30 focus:bg-white focus:outline-none transition cursor-pointer"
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
                            <label for="bedrooms" class="block text-[10px] uppercase tracking-wider text-[#6e6e73] font-semibold ml-1">
                                Bedrooms
                            </label>
                            <select
                                id="bedrooms"
                                name="bedrooms"
                                class="w-full px-3.5 py-2.5 rounded-[14px] bg-[#f5f5f7] text-[#1d1d1f] text-xs border border-transparent focus:border-[#315c50]/30 focus:bg-white focus:outline-none transition cursor-pointer"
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
                            <label class="block text-[10px] uppercase tracking-wider text-[#6e6e73] font-semibold ml-1">
                                Max Price (ETB)
                            </label>
                            <input
                                type="number"
                                name="max_price"
                                value="{{ $filters['max_price_etb'] ?? '' }}"
                                placeholder="Max ETB"
                                class="w-full px-3.5 py-2.5 rounded-[14px] bg-[#f5f5f7] text-[#1d1d1f] placeholder:text-[#8e8e93] text-xs border border-transparent focus:border-[#315c50]/30 focus:bg-white focus:outline-none transition"
                            >
                        </div>

                        <!-- Submit Button -->
                        <div>
                            <button
                                type="submit"
                                class="btn small w-full justify-center !py-2.5 gap-1.5 cursor-pointer"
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
                    <div class="flex items-center gap-2 pt-3 border-t border-[#e7e7ea] flex-wrap text-xs">
                        <span class="text-[#6e6e73] font-medium">Active Filters:</span>
                        @if(!empty($filters['transaction_mode']))
                            <span class="px-3 py-1 rounded-full bg-[#dce8e2] text-[#315c50] text-[11px] font-semibold">
                                Mode: {{ $filters['transaction_mode'] }}
                            </span>
                        @endif
                        @if(!empty($filters['min_bedrooms']))
                            <span class="px-3 py-1 rounded-full bg-[#dce8e2] text-[#315c50] text-[11px] font-semibold">
                                Beds: {{ $filters['min_bedrooms'] }}+
                            </span>
                        @endif
                        @if(!empty($filters['max_price_etb']))
                            <span class="px-3 py-1 rounded-full bg-[#dce8e2] text-[#315c50] text-[11px] font-semibold">
                                &le; ETB {{ number_format((float)$filters['max_price_etb']) }}
                            </span>
                        @endif
                        @if(request()->filled('location'))
                            <span class="px-3 py-1 rounded-full bg-[#dce8e2] text-[#315c50] text-[11px] font-semibold">
                                Location: {{ request('location') }}
                            </span>
                        @endif
                        <a
                            href="{{ route('listings.index') }}"
                            class="text-xs text-[#b34e4e] hover:underline font-semibold ml-auto"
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
                    <div class="flex items-center justify-between text-xs text-[#6e6e73] pb-3 border-b border-[#e7e7ea]">
                        <div>
                            Showing <strong class="text-[#1d1d1f]">{{ $paginator->total() }}</strong> verified properties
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
                                    class="bg-white text-[#1d1d1f] rounded-[11px] border border-[#e7e7ea] text-xs py-1 px-3 focus:outline-none focus:border-[#315c50] cursor-pointer"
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
                            class="grid grid-cols-1 sm:grid-cols-2 gap-5"
                            :class="showMap ? 'lg:grid-cols-2' : 'lg:grid-cols-3'"
                        >
                            @foreach($paginator as $listing)
                                <x-property-card :listing="$listing" />
                            @endforeach
                        </div>

                        <!-- Styled Pagination Links -->
                        <div class="pt-6 border-t border-[#e7e7ea]">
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
                    class="sticky top-24 self-start"
                    :class="[
                        showMap ? 'lg:col-span-5' : 'hidden',
                        mobileTab === 'list' ? 'hidden lg:block' : 'block'
                    ]"
                >
                    <div class="rounded-[24px] overflow-hidden border border-[#e7e7ea] shadow-[0_18px_55px_rgba(16,26,24,0.06)] bg-white">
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
