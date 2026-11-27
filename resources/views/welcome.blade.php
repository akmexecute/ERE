<x-app-layout>
@php
    $cmaPage = \Illuminate\Support\Facades\Schema::hasTable('cma_pages')
        ? \App\Domains\CMA\Models\CmaPage::query()->where('slug', 'home')->first()
        : null;
    $cmaSections = $cmaPage ? $cmaPage->sections->keyBy('section_key') : collect();
    $isSectionEnabled = fn(string $key) => !isset($cmaSections[$key]) || (bool) $cmaSections[$key]->is_enabled;
    $sectionSetting = fn(string $key, string $prop, $default = null) => isset($cmaSections[$key]) ? $cmaSections[$key]->getSetting($prop, $default) : $default;
@endphp

@push('scripts')
    {{-- Vanilla Three.js 3D Hero loaded exclusively on homepage if enabled --}}
    @vite(['resources/js/hero3d.js'])
@endpush

<div class="pb-16 text-ere-text bg-ere-bg">

    @if($isSectionEnabled('hero'))
    <!-- SECTION 1: APPLE-INSPIRED HERO & FLOATING SEARCH CAPSULE -->
    <section class="hero">
        <div class="wrap">
            <div class="hero-panel">
                <img
                    src="https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=1900&q=90"
                    alt="Ethiopian architectural luxury residence"
                    loading="eager"
                    fetchpriority="high"
                >
                <div class="hero-content">
                    <div class="hero-kicker">ERE · {{ __('Ethiopia, made closer') }}</div>
                    <h1>
                        {{ $sectionSetting('hero', 'headline_' . app()->getLocale()) ?: __('app.homepage.hero_headline') }}
                    </h1>
                    <p>
                        {{ $sectionSetting('hero', 'subtitle_' . app()->getLocale()) ?: __('Thoughtfully discover homes, spaces and stays — all in one place.') }}
                    </p>
                    <div class="hero-actions">
                        <a href="{{ url('/search?mode=BUY') }}" class="btn light">
                            <span>{{ __('Explore homes') }}</span>
                            <span>↗</span>
                        </a>
                        <a href="{{ url('/projects/bole-tower-residences') }}" class="btn ghost" style="color:#fff;border-color:#ffffff80">
                            {{ __('Discover projects') }}
                        </a>
                    </div>
                </div>
                <div class="hero-caption">
                    {{ __('A more considered way to find your next place') }}
                </div>
            </div>

            @if($isSectionEnabled('search_capsule'))
            <!-- Floating Capsule Search Bar -->
            <x-search-bar :action="route('marketplace.search')" />
            @endif
        </div>
    </section>
    @endif

    <!-- SECTION 2: TRUSTLINE STRIP -->
    <div class="wrap trustline">
        <span><b>✳</b> {{ __('100% ETB Compliance') }}</span>
        <span><b>⌖</b> {{ __('PostGIS Spatial Accuracy') }}</span>
        <span><b>♡</b> {{ __('Tiered Verification') }}</span>
        <span><b>📅</b> {{ __('Ethiopian Calendar Sync') }}</span>
        <span><b>↗</b> {{ __('Homes, stays & projects') }}</span>
    </div>

    @if($isSectionEnabled('categories'))
    <!-- SECTION 3: EXPLORE YOUR WAY (CATEGORIES ROW) -->
    <section class="section">
        <div class="wrap">
            <div class="section-head">
                <div>
                    <div class="eyebrow">{{ __('Explore your way') }}</div>
                    <h2>{{ __('What brings you here?') }}</h2>
                    <p>{{ __('Start with what you need. We’ll help you narrow it down.') }}</p>
                </div>
            </div>

            <div class="category-row">
                <a href="{{ url('/search?mode=BUY') }}" class="category">
                    <span class="cat-icon">⌂</span>
                    <strong>{{ __('Find a home') }}</strong>
                    <small>{{ __('app.homepage.search_tab_buy') ?: 'Places to buy' }}</small>
                </a>
                <a href="{{ url('/search?mode=RENT') }}" class="category">
                    <span class="cat-icon">⌑</span>
                    <strong>{{ __('Find a rental') }}</strong>
                    <small>{{ __('app.homepage.search_tab_rent') ?: 'Make somewhere yours' }}</small>
                </a>
                <a href="{{ route('stays.index') }}" class="category">
                    <span class="cat-icon">⌁</span>
                    <strong>{{ __('app.homepage.search_tab_stay') ?: 'Short stays' }}</strong>
                    <small>{{ __('Stay a little longer') }}</small>
                </a>
                <a href="{{ url('/projects/bole-tower-residences') }}" class="category">
                    <span class="cat-icon">▦</span>
                    <strong>{{ __('New developments') }}</strong>
                    <small>{{ __('What’s being built') }}</small>
                </a>
                <a href="{{ url('/search?category=land') }}" class="category">
                    <span class="cat-icon">▰</span>
                    <strong>{{ __('Land & plots') }}</strong>
                    <small>{{ __('Room for what’s next') }}</small>
                </a>
            </div>

            <!-- Specialized Platform Services -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-5 mt-6">
                <div class="p-6 rounded-[21px] bg-white border border-ere-border">
                    <span class="text-xl">🏡</span>
                    <h4 class="font-bold text-sm text-ere-text mt-2">{{ __('Property Acquisitions') }}</h4>
                    <p class="text-xs text-ere-muted mt-1 leading-relaxed">Verified residential villas, luxury condominiums, and land plots.</p>
                </div>
                <div class="p-6 rounded-[21px] bg-white border border-ere-border">
                    <span class="text-xl">🏨</span>
                    <h4 class="font-bold text-sm text-ere-text mt-2">{{ __('Verified Short Stays') }}</h4>
                    <p class="text-xs text-ere-muted mt-1 leading-relaxed">Furnished serviced apartments with backup generators and fiber Wi-Fi.</p>
                </div>
                <div class="p-6 rounded-[21px] bg-white border border-ere-border">
                    <span class="text-xl">🏗️</span>
                    <h4 class="font-bold text-sm text-ere-text mt-2">{{ __('Commercial & Land Leases') }}</h4>
                    <p class="text-xs text-ere-muted mt-1 leading-relaxed">Corporate offices, business centers, and development acreage.</p>
                </div>
            </div>
        </div>
    </section>
    @endif

    @if($isSectionEnabled('featured_listings'))
    <!-- SECTION 4: CURATED FEATURED PROPERTIES -->
    <section class="section soft">
        <div class="wrap">
            <div class="section-head">
                <div>
                    <div class="eyebrow">{{ __('A few good places') }}</div>
                    <h2>{{ __('Worth a closer look.') }}</h2>
                    <p>{{ __('A hand-picked sample of properties from the ERE marketplace.') }} {{ __('app.homepage.featured_title') ?: 'Featured Properties' }}</p>
                </div>
                <a href="{{ url('/search') }}" class="textlink">
                    {{ __('View all properties') }} ↗
                </a>
            </div>

            @if($featuredListings->isNotEmpty())
                <div class="property-grid">
                    @foreach($featuredListings->take(6) as $listing)
                        <x-property-card :listing="$listing" />
                    @endforeach
                </div>
            @else
                <div class="text-center bg-white border border-dashed border-ere-border rounded-[20px] p-12 text-ere-muted">
                    <b class="text-ere-text text-base">{{ __('No featured properties currently selected.') }}</b>
                    <p class="text-xs mt-2">{{ __('Explore our full catalogue of Ethiopian verified real estate.') }}</p>
                    <a href="{{ url('/search') }}" class="btn small mt-4">{{ __('Explore All Properties') }}</a>
                </div>
            @endif
        </div>
    </section>
    @endif

    <!-- SECTION 5: EXPLORE ETHIOPIA (ASYMMETRIC CITY GRID) & DISTRICT GUIDE -->
    <section class="section">
        <div class="wrap">
            <div class="section-head">
                <div>
                    <div class="eyebrow">{{ __('Explore Ethiopia') }}</div>
                    <h2>{{ __('app.homepage.neighborhoods_title') ?: 'Addis Ababa District Guide' }}</h2>
                    <p>{{ __('From the energy of the capital to life by the lake.') }} {{ __('Find your kind of place.') }}</p>
                </div>
            </div>

            <div class="city-grid">
                <!-- Addis Ababa (Tall Hero Card) -->
                <a href="{{ url('/search?location=Addis+Ababa') }}" class="city-card">
                    <img src="https://images.unsplash.com/photo-1519501025264-65ba15a82390?auto=format&fit=crop&w=900&q=85" alt="Addis Ababa City Skyline">
                    <div class="city-copy">
                        <b>Addis Ababa</b>
                        <small>{{ __('Discover the capital') }}</small>
                    </div>
                </a>

                <!-- Bole -->
                <a href="{{ url('/search?location=bole') }}" class="city-card">
                    <img src="https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=750&q=85" alt="Bole District">
                    <div class="city-copy">
                        <b>Bole</b>
                        <small>{{ __('Diplomatic hub & luxury suites') }}</small>
                    </div>
                </a>

                <!-- Kazanchis -->
                <a href="{{ url('/search?location=kazanchis') }}" class="city-card">
                    <img src="https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=750&q=85" alt="Kazanchis Commercial">
                    <div class="city-copy">
                        <b>Kazanchis</b>
                        <small>{{ __('Financial center & ministerial avenue') }}</small>
                    </div>
                </a>

                <!-- Old Airport -->
                <a href="{{ url('/search?location=old-airport') }}" class="city-card">
                    <img src="https://images.unsplash.com/photo-1600566753086-00f18fb6b3ea?auto=format&fit=crop&w=750&q=85" alt="Old Airport Quiet Residential">
                    <div class="city-copy">
                        <b>Old Airport</b>
                        <small>{{ __('Serene gated compounds') }}</small>
                    </div>
                </a>

                <!-- Bahir Dar & Hawassa -->
                <a href="{{ url('/search?location=Bahir+Dar') }}" class="city-card">
                    <img src="https://images.unsplash.com/photo-1500530855697-b586d89ba3ee?auto=format&fit=crop&w=750&q=85" alt="Bahir Dar Lake Tana">
                    <div class="city-copy">
                        <b>Bahir Dar</b>
                        <small>{{ __('Life by Lake Tana') }}</small>
                    </div>
                </a>
            </div>
        </div>
    </section>

    <!-- SECTION 6: EDITORIAL STORYTELLING & ABOUT ERE -->
    <section class="section soft">
        <div class="wrap editorial">
            <div>
                <div class="eyebrow">{{ __('app.homepage.about_badge') ?: 'More than a listing' }} · {{ __('Diaspora Protected') }}</div>
                <h2>{{ __('The right place changes everything.') }}</h2>
                <p>
                    {{ __('app.homepage.about_title') ?: 'A Modern Real Estate Infrastructure Built for Ethiopia.' }}
                </p>
                <p class="text-xs text-ere-muted mt-2">
                    {{ __('Compare the details that matter. Understand the location. Save places you want to revisit. ERE brings residential property, commercial spaces, short stays and new developments into one considered experience.') }}
                </p>

                <div class="mt-8 flex flex-wrap items-center gap-3">
                    <a href="{{ url('/search') }}" class="btn">
                        <span>{{ __('Start exploring') }}</span>
                        <span>↗</span>
                    </a>
                    <a href="{{ url('/listings/create') }}" class="btn ghost">
                        {{ __('app.homepage.cta_post') ?: 'Post Your Property' }}
                    </a>
                </div>
            </div>

            <div class="editorial-img">
                <img
                    src="https://images.unsplash.com/photo-1600607687920-4e2a09cf159d?auto=format&fit=crop&w=1100&q=85"
                    alt="Warm minimalist Ethiopian living space"
                >
            </div>
        </div>
    </section>

    @if($isSectionEnabled('statistics'))
    <!-- SECTION 7: MARKETPLACE STATISTICS -->
    <section class="section">
        <div class="wrap">
            <div class="bg-white rounded-[24px] p-8 sm:p-12 border border-ere-border shadow-sm">
                <div class="grid grid-cols-2 lg:grid-cols-4 gap-6 sm:gap-8 divide-y lg:divide-y-0 lg:divide-x divide-ere-border">
                    <!-- Stat 1: Published Listings -->
                    <div class="text-center pt-6 lg:pt-0 space-y-1">
                        <div class="text-3xl sm:text-5xl font-bold text-[#315c50] tracking-tight">
                            {{ number_format($stats['published_listings']) }}+
                        </div>
                        <p class="text-xs text-ere-muted font-medium">
                            {{ __('app.homepage.stats_listings') ?: 'Published Listings' }}
                        </p>
                    </div>

                    <!-- Stat 2: Verified Properties -->
                    <div class="text-center pt-6 lg:pt-0 space-y-1">
                        <div class="text-3xl sm:text-5xl font-bold text-[#1d1d1f] tracking-tight">
                            {{ number_format($stats['verified_properties']) }}
                        </div>
                        <p class="text-xs text-ere-muted font-medium">
                            {{ __('app.homepage.stats_verified') ?: 'Verified Properties' }}
                        </p>
                    </div>

                    <!-- Stat 3: Cities & Subcities -->
                    <div class="text-center pt-6 lg:pt-0 space-y-1">
                        <div class="text-3xl sm:text-5xl font-bold text-[#315c50] tracking-tight">
                            {{ number_format($stats['active_locations']) }}
                        </div>
                        <p class="text-xs text-ere-muted font-medium">
                            {{ __('app.homepage.stats_locations') ?: 'Cities & Subcities' }}
                        </p>
                    </div>

                    <!-- Stat 4: Registered Companies -->
                    <a href="{{ route('companies.index') }}" class="text-center pt-6 lg:pt-0 group block transition space-y-1">
                        <div class="text-3xl sm:text-5xl font-bold text-[#1d1d1f] group-hover:text-[#315c50] tracking-tight transition-colors">
                            {{ number_format($stats['registered_companies']) }}+
                        </div>
                        <p class="text-xs text-ere-muted group-hover:text-ere-text font-medium flex items-center justify-center gap-1 transition-colors">
                            <span>{{ __('app.homepage.stats_companies') ?: 'Registered Companies' }}</span>
                            <span class="text-[#315c50] font-bold">↗</span>
                        </p>
                    </a>
                </div>
            </div>
        </div>
    </section>
    @endif

    @if($isSectionEnabled('how_it_works'))
    <!-- SECTION 8: HOW ETHIOPROPERTY WORKS & SPECIALIZED SERVICES -->
    <section class="section soft">
        <div class="wrap">
            <div class="section-head">
                <div>
                    <div class="eyebrow">{{ __('Platform Guide') }}</div>
                    <h2>{{ __('app.homepage.how_it_works_title') ?: 'How EthioProperty Works' }}</h2>
                    <p>{{ __('A seamless process designed for Ethiopian buyers, renters and diaspora investors.') }}</p>
                </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Step 1 -->
                <div class="bg-[#f5f5f7] border border-ere-border rounded-[21px] p-8 flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <span class="w-10 h-10 rounded-full bg-white text-[#1d1d1f] shadow-xs font-mono font-bold text-xs flex items-center justify-center">01</span>
                        <h3 class="text-lg font-bold text-[#1d1d1f]">{{ __('app.homepage.step_1_title') ?: 'Discover & Filter' }}</h3>
                        <p class="text-xs text-ere-muted leading-relaxed">
                            {{ __('Explore homes, short stays, and developments with PostGIS maps, budget limits, and verified documentation.') }}
                        </p>
                    </div>
                </div>

                <!-- Step 2 -->
                <div class="bg-[#f5f5f7] border border-ere-border rounded-[21px] p-8 flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <span class="w-10 h-10 rounded-full bg-[#315c50] text-white font-mono font-bold text-xs flex items-center justify-center">02</span>
                        <h3 class="text-lg font-bold text-[#1d1d1f]">{{ __('app.homepage.step_2_title') ?: 'Verify & Inquire' }}</h3>
                        <p class="text-xs text-ere-muted leading-relaxed">
                            {{ __('Connect with verified advertisers and licensed brokers operating under Proclamation No. 1357/2024.') }}
                        </p>
                    </div>
                </div>

                <!-- Step 3 -->
                <div class="bg-[#f5f5f7] border border-ere-border rounded-[21px] p-8 flex flex-col justify-between space-y-4">
                    <div class="space-y-3">
                        <span class="w-10 h-10 rounded-full bg-white text-[#1d1d1f] shadow-xs font-mono font-bold text-xs flex items-center justify-center">03</span>
                        <h3 class="text-lg font-bold text-[#1d1d1f]">{{ __('app.homepage.step_3_title') ?: 'Transact Securely' }}</h3>
                        <p class="text-xs text-ere-muted leading-relaxed">
                            {{ __('Complete payments in 100% ETB through certified national bank escrow and bank transfer mechanisms.') }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </section>
    @endif

    <!-- SECTION 9: CALL TO ACTION FOOTER BANNER -->
    <section class="section">
        <div class="wrap">
            <div class="bg-white rounded-[24px] p-8 sm:p-14 border border-ere-border text-center shadow-sm space-y-6">
                <div class="inline-flex items-center gap-2 px-3.5 py-1 rounded-full bg-[#dce8e2] text-[#315c50] text-xs font-bold uppercase tracking-wider">
                    <span>{{ __('The National Gateway for Ethiopian Real Estate') }}</span>
                </div>

                <h2 class="text-3xl sm:text-5xl font-bold tracking-tight text-[#1d1d1f] max-w-3xl mx-auto leading-tight">
                    {{ $sectionSetting('cta_footer', 'heading_' . app()->getLocale()) ?: __('app.homepage.cta_title') }}
                </h2>

                <p class="text-xs sm:text-sm text-ere-muted max-w-xl mx-auto leading-relaxed">
                    {{ __('app.homepage.cta_subtitle') }}
                </p>

                <div class="pt-4 flex flex-wrap items-center justify-center gap-3">
                    <a href="{{ url('/search') }}" class="btn">
                        <span>{{ __('app.homepage.cta_browse') ?: 'Browse All Properties' }}</span>
                        <span>↗</span>
                    </a>
                    <a href="{{ url('/listings/create') }}" class="btn ghost">
                        {{ __('app.homepage.cta_post') ?: 'Post Your Property' }}
                    </a>
                </div>
            </div>
        </div>
    </section>

</div>
</x-app-layout>
