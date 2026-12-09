<x-app-layout :title="__('About Us, Contact & FAQ — EthioProperty')">
@php
    $heroBgImg = 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1600&q=85';
    $collageMain = $exhibitionGallery[0]['url'] ?? 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=900&q=85';
    $collageInset = $exhibitionGallery[1]['url'] ?? 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=900&q=85';
    $brandName = app(\App\Domains\CMA\Services\CmaThemeManager::class)->resolveBrand()['site_title'] ?: 'EthioProperty';
    $defaultFaqCat = array_key_first($faqCategories) ?: 'buying_renting';
    $prefillName = auth()->user()?->name ?? '';
    $prefillEmail = auth()->user()?->email ?? '';
    $prefillPhone = auth()->user()?->phone ?? '';
@endphp

@push('scripts')
    @vite(['resources/js/listings-map.js'])
@endpush

<div
    class="viva-about-page overflow-x-clip"
    x-data="{
        activeChapter: 'about-us',
        observeChapters() {
            const ids = ['about-us', 'contact-us', 'faq'];
            if (!('IntersectionObserver' in window)) return;
            const obs = new IntersectionObserver((entries) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        this.activeChapter = entry.target.id;
                    }
                });
            }, { rootMargin: '-25% 0px -60% 0px', threshold: 0 });
            ids.forEach((id) => {
                const el = document.getElementById(id);
                if (el) obs.observe(el);
            });
        }
    }"
    x-init="observeChapters()"
>
    {{-- =====================================================================
         TOP ARCHITECTURAL HERO BANNER
         ===================================================================== --}}
    <section class="relative bg-[#0b1b2e] py-14 sm:py-20 overflow-hidden">
        <div class="absolute inset-0 pointer-events-none">
            <img
                src="{{ $heroBgImg }}"
                alt="{{ $brandName }} — {{ __('Ethiopian Real Estate Platform') }}"
                class="w-full h-full object-cover object-center opacity-35"
                loading="eager"
            >
            <div
                class="absolute inset-0"
                style="background: linear-gradient(100deg, rgba(10, 23, 39, 0.94) 0%, rgba(14, 34, 56, 0.82) 55%, rgba(14, 34, 56, 0.62) 100%);"
            ></div>
        </div>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 relative z-10 w-full space-y-6">
            <nav class="flex items-center gap-2 text-xs text-slate-300 font-medium" aria-label="Breadcrumb">
                <a href="{{ route('home') }}" class="hover:text-[#ff8e66] transition">{{ __('Home') }}</a>
                <span class="text-slate-500">/</span>
                <span class="text-white font-semibold">{{ __('About Us') }}</span>
            </nav>

            <div class="max-w-3xl space-y-3">
                <h1 class="font-display text-3xl sm:text-5xl font-extrabold text-white tracking-[-0.03em] leading-[1.08]">
                    {{ __('About EthioProperty') }}
                </h1>
                <p class="text-sm sm:text-base text-slate-200 leading-relaxed">
                    {{ __('Ethiopia’s unified real estate marketplace, short-stay booking hub, and spatial intelligence platform built around +251 verification, ETB escrow governance, and Proclamation No. 1357/2024 compliance.') }}
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-2.5 pt-2">
                <a
                    href="#about-us"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#f15a24] hover:bg-[#d94d1a] text-white text-xs font-bold transition shadow-md"
                >
                    <x-ere.icon name="building-2" />
                    <span>01 · {{ __('About Us') }}</span>
                </a>
                <a
                    href="#contact-us"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 hover:bg-white/20 text-white border border-white/20 backdrop-blur-xs text-xs font-bold transition"
                >
                    <x-ere.icon name="map-pin" />
                    <span>02 · {{ __('Contact Us') }}</span>
                </a>
                <a
                    href="#faq"
                    class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white/10 hover:bg-white/20 text-white border border-white/20 backdrop-blur-xs text-xs font-bold transition"
                >
                    <x-ere.icon name="info" />
                    <span>03 · {{ __('FAQ') }}</span>
                </a>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         CHAPTER 01: ABOUT US (STICKY CHAPTER HEADER + CONTENT BANDS)
         ===================================================================== --}}
    <section id="about-us" class="scroll-mt-[73px] relative overflow-x-clip">
        <!-- Sticky Chapter 01 Title Bar -->
        <div class="sticky top-[73px] z-30 border-b border-[var(--viva-border)] bg-[var(--surface)]/95 dark:bg-[#0b1b2e]/95 backdrop-blur-md shadow-xs">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-3.5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-8 h-8 rounded-full bg-[#f15a24] text-white text-xs font-extrabold grid place-items-center shrink-0">
                        01
                    </span>
                    <div class="min-w-0">
                        <h2 class="font-display text-base sm:text-lg font-extrabold text-[var(--viva-ink)] tracking-tight leading-tight">
                            {{ __('About Us') }}
                        </h2>
                        <p class="hidden sm:block text-[11px] text-[var(--viva-muted)] truncate">
                            {{ __('Platform Capabilities, Trust Hierarchy & Verified Real Estate Network') }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 text-[11px] font-bold">
                    <a
                        href="#about-us"
                        class="px-3 py-1 rounded-full transition"
                        :class="activeChapter === 'about-us' ? 'bg-[#0e2238] text-white dark:bg-[#f15a24]' : 'bg-[var(--surface-2)] text-[var(--viva-muted)] hover:text-[var(--viva-ink)]'"
                    >
                        {{ __('About Us') }}
                    </a>
                    <a
                        href="#contact-us"
                        class="px-3 py-1 rounded-full transition"
                        :class="activeChapter === 'contact-us' ? 'bg-[#0e2238] text-white dark:bg-[#f15a24]' : 'bg-[var(--surface-2)] text-[var(--viva-muted)] hover:text-[var(--viva-ink)]'"
                    >
                        {{ __('Contact Us') }}
                    </a>
                    <a
                        href="#faq"
                        class="px-3 py-1 rounded-full transition"
                        :class="activeChapter === 'faq' ? 'bg-[#0e2238] text-white dark:bg-[#f15a24]' : 'bg-[var(--surface-2)] text-[var(--viva-muted)] hover:text-[var(--viva-ink)]'"
                    >
                        {{ __('FAQ') }}
                    </a>
                </div>
            </div>
        </div>

        <!-- Band 1A: Property Requirements (6-Card Strip Matching Image 1) -->
        <div class="viva-band-white py-14 sm:py-16">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 space-y-8">
                <div class="max-w-2xl space-y-2">
                    <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#f15a24]">
                        {{ __('Explore Ecosystem') }}
                    </span>
                    <h3 class="font-display text-2xl sm:text-3xl font-extrabold text-[var(--viva-ink)] tracking-tight">
                        {{ __('Property Requirement') }}
                    </h3>
                    <p class="text-xs sm:text-sm text-[var(--viva-muted)] leading-relaxed">
                        {{ __('One unified marketplace engineered for every transaction workflow in Ethiopia — residential purchases, leases, commercial land, verified short stays, and off-plan developments.') }}
                    </p>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
                    @foreach($requirements as $req)
                        <a
                            href="{{ $req['url'] }}"
                            class="viva-card p-5 text-center flex flex-col items-center justify-center gap-3 group"
                        >
                            <span class="w-11 h-11 rounded-2xl bg-[var(--surface-2)] border border-[var(--viva-border)] text-[var(--viva-ink)] group-hover:bg-[var(--viva-orange-soft)] group-hover:text-[#f15a24] group-hover:border-[#f15a24]/30 grid place-items-center transition">
                                <x-ere.icon :name="$req['icon']" />
                            </span>
                            <div class="space-y-0.5">
                                <div class="text-sm font-bold text-[var(--viva-ink)] group-hover:text-[#f15a24] transition">
                                    {{ $req['label'] }}
                                </div>
                                <div class="text-[11px] text-[var(--viva-muted)] font-medium">
                                    {{ $req['count'] }}
                                </div>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Band 1B: Architectural Split Collage + Real System Stats (Matching Image 1) -->
        <div class="viva-band-ice py-16 sm:py-20">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 grid grid-cols-1 lg:grid-cols-12 gap-12 lg:gap-14 items-center">
                <!-- Left Column: Staggered 2-Photo Architectural Collage -->
                <div class="lg:col-span-6">
                    <div class="viva-collage max-w-2xl lg:max-w-none mx-auto lg:mx-0">
                        <div class="viva-collage-main aspect-[4/3] bg-slate-200 dark:bg-slate-800">
                            <img
                                src="{{ $collageMain }}"
                                alt="{{ __('Ethiopian modern architectural property') }}"
                                class="w-full h-full object-cover hover:scale-105 transition duration-700"
                                loading="lazy"
                            >
                        </div>

                        <div class="viva-collage-inset aspect-[4/3] bg-slate-100 dark:bg-slate-800">
                            <img
                                src="{{ $collageInset }}"
                                alt="{{ __('Luxury interior living space') }}"
                                class="w-full h-full object-cover hover:scale-105 transition duration-700"
                                loading="lazy"
                            >
                        </div>

                        <div class="viva-float absolute left-4 bottom-2 sm:bottom-4 z-10 rounded-2xl bg-[#0e2238]/94 backdrop-blur-md text-white px-4 py-3 border border-white/15 shadow-2xl flex items-center gap-3">
                            <div class="flex -space-x-2">
                                <span class="w-8 h-8 rounded-full bg-[#f15a24] border-2 border-[#0e2238] grid place-items-center text-[10px] font-bold">ET</span>
                                <span class="w-8 h-8 rounded-full bg-emerald-600 border-2 border-[#0e2238] grid place-items-center text-[10px] font-bold">KYC</span>
                                <span class="w-8 h-8 rounded-full bg-sky-600 border-2 border-[#0e2238] grid place-items-center"><x-ere.icon name="shield-check" /></span>
                            </div>
                            <div class="leading-tight">
                                <div class="text-xs font-extrabold text-amber-300 flex items-center gap-1">
                                    <x-ere.icon name="check-circle" />
                                    <span class="text-white">{{ number_format((int) ($stats['verified_properties'] ?? 0)) }}+ {{ __('Verified Properties') }}</span>
                                </div>
                                <div class="text-[11px] text-slate-300">
                                    {{ __('Fayda & Proclamation 1357 Screened') }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Headline + Live System Stats Grid + Action Pill -->
                <div class="lg:col-span-6 space-y-6">
                    <div class="space-y-3">
                        <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#f15a24]">
                            {{ __('Verified Infrastructure') }}
                        </span>
                        <h3 class="font-display text-2xl sm:text-4xl font-extrabold text-[var(--viva-ink)] leading-tight tracking-tight">
                            {{ __('Welcome To Ethiopia’s Verified Properties, Built With End-to-End Protections') }}
                        </h3>
                        <p class="text-xs sm:text-sm text-[var(--viva-muted)] leading-relaxed max-w-2xl">
                            {{ __('From +251 OTP onboarding and 8-level PostGIS spatial hierarchy to dual-control 4-eyes escrow payouts in ETB, EthioProperty brings institutional clarity to every property transaction across Addis Ababa and regional centers.') }}
                        </p>
                    </div>

                    <!-- 2-Row x 3-Col Real Platform Stats (Mirroring Reference Number Grid with Live Data) -->
                    <div class="grid grid-cols-3 gap-4 sm:gap-6 pt-2 border-t border-[var(--viva-border)]">
                        <div class="space-y-1">
                            <div class="font-display text-2xl sm:text-3xl font-extrabold text-[var(--viva-ink)] tabular-nums">
                                {{ number_format((int) ($stats['published_listings'] ?? 0)) }}
                            </div>
                            <div class="text-[11px] text-[var(--viva-muted)] font-semibold">{{ __('Published Listings') }}</div>
                        </div>
                        <div class="space-y-1">
                            <div class="font-display text-2xl sm:text-3xl font-extrabold text-[var(--viva-ink)] tabular-nums">
                                {{ number_format((int) ($stats['active_locations'] ?? 0)) }}
                            </div>
                            <div class="text-[11px] text-[var(--viva-muted)] font-semibold">{{ __('Cities & Sub-Cities') }}</div>
                        </div>
                        <div class="space-y-1">
                            <div class="font-display text-2xl sm:text-3xl font-extrabold text-[var(--viva-ink)] tabular-nums">
                                {{ number_format((int) ($stats['verified_agents'] ?? 0)) }}
                            </div>
                            <div class="text-[11px] text-[var(--viva-muted)] font-semibold">{{ __('Licensed Agents') }}</div>
                        </div>
                        <div class="space-y-1">
                            <div class="font-display text-2xl sm:text-3xl font-extrabold text-[var(--viva-ink)] tabular-nums">
                                {{ number_format((int) ($stats['registered_companies'] ?? 0)) }}
                            </div>
                            <div class="text-[11px] text-[var(--viva-muted)] font-semibold">{{ __('Verified Companies') }}</div>
                        </div>
                        <div class="space-y-1">
                            <div class="font-display text-2xl sm:text-3xl font-extrabold text-[var(--viva-ink)] tabular-nums">
                                {{ number_format((int) ($stats['development_projects'] ?? 0)) }}
                            </div>
                            <div class="text-[11px] text-[var(--viva-muted)] font-semibold">{{ __('Active Developments') }}</div>
                        </div>
                        <div class="space-y-1">
                            <div class="font-display text-2xl sm:text-3xl font-extrabold text-[#f15a24] tabular-nums">
                                100%
                            </div>
                            <div class="text-[11px] text-[var(--viva-muted)] font-semibold">{{ __('ETB Escrow Settlement') }}</div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-4 pt-2">
                        <a
                            href="{{ route('marketplace.search') }}"
                            class="viva-btn-orange rounded-full text-xs font-bold gap-2"
                        >
                            <span>{{ __('Explore Properties') }}</span>
                            <x-ere.icon name="arrow-right" />
                        </a>

                        <a
                            href="#contact-us"
                            class="inline-flex items-center gap-3 text-xs font-bold text-[var(--viva-ink)] hover:text-[#f15a24] transition"
                        >
                            <span class="w-10 h-10 rounded-full bg-[#0e2238] text-white grid place-items-center shrink-0">
                                <x-ere.icon name="phone" />
                            </span>
                            <span>
                                <span class="block text-[10px] uppercase tracking-wider text-[var(--viva-muted)]">{{ __('Speak With Us') }}</span>
                                <span>{{ $contactInfo['phone_primary'] }}</span>
                            </span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Band 1C: 6-Card 3x2 Craftsmanship & Platform Safeguards (Matching Image 1 Center Grid) -->
        <div class="viva-band-slate py-16 sm:py-20">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 space-y-10">
                <div class="text-center max-w-2xl mx-auto space-y-2">
                    <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#f15a24]">
                        {{ __('Platform Architecture') }}
                    </span>
                    <h3 class="font-display text-2xl sm:text-3xl font-extrabold text-[var(--viva-ink)] tracking-tight">
                        {{ __('Engineered Governance: Six Pillars of Marketplace Integrity') }}
                    </h3>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    @foreach($craftsmanshipPillars as $pillar)
                        <div class="viva-card p-6 flex items-start justify-between gap-4">
                            <div class="space-y-2.5 min-w-0">
                                <div class="flex items-center gap-2.5">
                                    <span class="font-display text-xl font-extrabold text-[var(--viva-ink)]/20 tabular-nums">
                                        {{ $pillar['step'] }}
                                    </span>
                                    <h4 class="text-sm font-bold text-[var(--viva-ink)]">
                                        {{ $pillar['title'] }}
                                    </h4>
                                </div>
                                <p class="text-xs text-[var(--viva-muted)] leading-relaxed">
                                    {{ $pillar['description'] }}
                                </p>
                            </div>
                            <span class="w-11 h-11 rounded-2xl bg-[var(--surface-2)] border border-[var(--viva-border)] text-[#f15a24] grid place-items-center shrink-0">
                                <x-ere.icon :name="$pillar['icon']" />
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Band 1D: Interactive Milestones Strip (Matching Image 1 Timeline Strip) -->
        <div
            class="viva-band-white py-16 sm:py-20"
            x-data='{ activeStep: {{ count($milestones) - 1 }} }'
        >
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 space-y-10">
                <div class="text-center max-w-2xl mx-auto space-y-2">
                    <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#f15a24]">
                        {{ __('System Evolution') }}
                    </span>
                    <h3 class="font-display text-2xl sm:text-3xl font-extrabold text-[var(--viva-ink)] tracking-tight">
                        {{ __('From Spatial Foundations To Sovereign Governance') }}
                    </h3>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
                    @foreach($milestones as $mIdx => $ms)
                        <button
                            type="button"
                            @click="activeStep = {{ $mIdx }}"
                            class="text-left p-5 rounded-2xl border transition flex flex-col justify-between gap-3 cursor-pointer"
                            :class="activeStep === {{ $mIdx }}
                                ? 'bg-[var(--surface)] border-[#f15a24] ring-2 ring-[#f15a24]/20 shadow-lg'
                                : 'bg-[var(--surface-2)]/70 border-[var(--viva-border)] hover:border-[#f15a24]/40'"
                        >
                            <div class="space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-[var(--viva-muted)]">
                                        {{ $ms['tag'] }}
                                    </span>
                                    <span
                                        class="w-2.5 h-2.5 rounded-full transition"
                                        :class="activeStep === {{ $mIdx }} ? 'bg-[#f15a24]' : 'bg-[var(--viva-border)]'"
                                    ></span>
                                </div>
                                <div class="flex items-center gap-2.5 pt-1">
                                    <span
                                        class="w-9 h-9 rounded-full grid place-items-center shrink-0 transition"
                                        :class="activeStep === {{ $mIdx }} ? 'bg-[#f15a24] text-white' : 'bg-[var(--surface)] border border-[var(--viva-border)] text-[#f15a24]'"
                                    >
                                        <x-ere.icon :name="$ms['icon']" />
                                    </span>
                                    <span class="text-xs font-bold text-[var(--viva-ink)]">
                                        {{ $ms['label'] }}
                                    </span>
                                </div>
                            </div>
                            <p class="text-[11px] text-[var(--viva-muted)] leading-relaxed">
                                {{ $ms['summary'] }}
                            </p>
                        </button>
                    @endforeach
                </div>
            </div>
        </div>

        <!-- Band 1E: Curated Architectural Exhibition (Left Copy + Right 3x2 Gallery Matching Image 1) -->
        <div class="viva-band-ice py-16 sm:py-20">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-4 space-y-5">
                    <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#f15a24]">
                        {{ __('Curated Showcase') }}
                    </span>
                    <h3 class="font-display text-2xl sm:text-3xl font-extrabold text-[var(--viva-ink)] tracking-tight leading-tight">
                        {{ __('An Image Speaks Volumes: Explore Live Ethiopian Properties') }}
                    </h3>
                    <p class="text-xs sm:text-sm text-[var(--viva-muted)] leading-relaxed">
                        {{ __('Inspect verified photography, floorplans, 360° virtual tours, and neighborhood ETB/m² heatmaps before scheduling a site viewing.') }}
                    </p>
                    <div class="pt-1">
                        <a
                            href="{{ route('marketplace.search') }}"
                            class="viva-btn-orange rounded-full text-xs font-bold gap-2"
                        >
                            <span>{{ __('View All Properties') }}</span>
                            <x-ere.icon name="arrow-right" />
                        </a>
                    </div>
                </div>

                <div class="lg:col-span-8">
                    <div class="grid grid-cols-2 sm:grid-cols-3 gap-4">
                        @foreach($exhibitionGallery as $photo)
                            <a
                                href="{{ $photo['link'] }}"
                                class="group relative aspect-[4/3.6] rounded-2xl overflow-hidden bg-slate-200 dark:bg-slate-800 border border-[var(--viva-border)] shadow-sm"
                            >
                                <img
                                    src="{{ $photo['url'] }}"
                                    alt="{{ $photo['title'] }}"
                                    class="w-full h-full object-cover group-hover:scale-105 transition duration-500"
                                    loading="lazy"
                                >
                                <div class="absolute inset-x-0 bottom-0 p-3 bg-gradient-to-t from-[#0b1b2e]/85 via-[#0b1b2e]/40 to-transparent">
                                    <span class="text-[11px] font-bold text-white line-clamp-1">
                                        {{ $photo['title'] }}
                                    </span>
                                </div>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <!-- Band 1F: Homeowners Testimonial Spotlight (Matching Image 1) -->
        <div class="viva-band-white py-16 sm:py-20">
            <div
                class="w-full px-4 sm:px-6 lg:px-8 xl:px-10"
                x-data='{
                    slides: @json($testimonialSlides),
                    idx: 0,
                    next() { this.idx = (this.idx + 1) % this.slides.length; },
                    prev() { this.idx = (this.idx - 1 + this.slides.length) % this.slides.length; },
                    get current() { return this.slides[this.idx] || this.slides[0]; }
                }'
            >
                <div class="w-full viva-card rounded-3xl p-6 sm:p-10 shadow-xl grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
                    <div class="lg:col-span-7 space-y-5">
                        <div class="space-y-1.5">
                            <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#f15a24]">
                                {{ __('Client Trust') }}
                            </span>
                            <h3 class="font-display text-2xl sm:text-3xl font-extrabold text-[var(--viva-ink)] tracking-tight">
                                {{ __('Our Happy Homeowners & Brokers') }}
                            </h3>
                        </div>

                        <div class="flex items-center gap-1 text-amber-400" aria-label="5 out of 5 stars">
                            <x-ere.icon name="star" :filled="true" /><x-ere.icon name="star" :filled="true" /><x-ere.icon name="star" :filled="true" /><x-ere.icon name="star" :filled="true" /><x-ere.icon name="star" :filled="true" />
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
                                <button type="button" @click="prev()" class="w-9 h-9 rounded-full border border-[var(--viva-border)] hover:border-[#f15a24] hover:text-[#f15a24] grid place-items-center transition cursor-pointer" aria-label="Previous testimonial">
                                    <x-ere.icon name="arrow-left" />
                                </button>
                                <button type="button" @click="next()" class="w-9 h-9 rounded-full bg-[#0e2238] hover:bg-[#f15a24] text-white grid place-items-center transition cursor-pointer" aria-label="Next testimonial">
                                    <x-ere.icon name="arrow-right" />
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="lg:col-span-5">
                        <div class="aspect-[4/4] rounded-2xl overflow-hidden bg-slate-100 dark:bg-slate-800 shadow-md">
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
        </div>

        <!-- Band 1G: Meet Our Expert Agents (Matching Image 1 Bottom Team Row) -->
        @if($agents->isNotEmpty())
        <div class="viva-band-ice py-16 sm:py-20">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 space-y-10">
                <div class="text-center max-w-2xl mx-auto space-y-2">
                    <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#f15a24]">
                        {{ __('Proclamation 1357/2024 Directory') }}
                    </span>
                    <h3 class="font-display text-2xl sm:text-3xl font-extrabold text-[var(--viva-ink)] tracking-tight">
                        {{ __('Meet Our Certified Agents') }}
                    </h3>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-6">
                    @foreach($agents as $aIdx => $agent)
                        @php
                            $agentName = $agent->user?->name ?? 'Licensed Broker';
                            $initials = collect(explode(' ', $agentName))->map(fn ($w) => strtoupper(substr($w, 0, 1)))->take(2)->implode('');
                            $avatarBg = ['#0e2238', '#f15a24', '#12715c', '#1e3a8a', '#0f766e', '#7c2d12'][$aIdx % 6];
                            $specLabel = $agent->specialization ? ucwords(str_replace('_', ' ', (string) $agent->specialization)) : ($agent->company?->trade_name ?? 'Certified Agent');
                        @endphp
                        <a href="{{ route('agents.index', ['search' => $agent->agent_code]) }}" class="text-center group block">
                            <div class="relative w-28 h-28 sm:w-32 sm:h-32 mx-auto rounded-full p-1 bg-[var(--surface)] border border-[var(--viva-border)] shadow-md group-hover:scale-105 group-hover:border-[#f15a24] transition-all duration-300">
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
                                    <span class="absolute bottom-1 right-1 w-7 h-7 rounded-full bg-[#f15a24] text-white border-2 border-[var(--surface)] grid place-items-center shadow-sm" title="{{ __('Verified Broker') }}">
                                        <x-ere.icon name="check" />
                                    </span>
                                @endif
                            </div>

                            <h4 class="mt-3.5 text-sm font-bold text-[var(--viva-ink)] group-hover:text-[#f15a24] transition line-clamp-1">
                                {{ $agentName }}
                            </h4>
                            <p class="text-[11px] text-[var(--viva-muted)] line-clamp-1 mt-0.5">
                                {{ $specLabel }}
                            </p>
                            <div class="text-[11px] font-bold text-amber-500 mt-1 inline-flex items-center justify-center gap-1">
                                <x-ere.icon name="star" :filled="true" />
                                <span>{{ number_format((float) $agent->average_rating, 1) }}</span>
                            </div>
                        </a>
                    @endforeach
                </div>

                <div class="text-center">
                    <a href="{{ route('agents.index') }}" class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full border border-[var(--viva-border)] hover:border-[#f15a24] text-xs font-bold text-[var(--viva-ink)] hover:text-[#f15a24] transition">
                        <span>{{ __('Explore All Certified Agents') }}</span>
                        <x-ere.icon name="arrow-right" />
                    </a>
                </div>
            </div>
        </div>
        @endif
    </section>

    {{-- =====================================================================
         CHAPTER 02: CONTACT US (STICKY CHAPTER HEADER + MAP + FORM)
         ===================================================================== --}}
    <section id="contact-us" class="scroll-mt-[73px] relative overflow-x-clip border-t border-[var(--viva-border)]">
        <!-- Sticky Chapter 02 Title Bar (Unsticks Chapter 01 when scrolled into view) -->
        <div class="sticky top-[73px] z-30 border-b border-[var(--viva-border)] bg-[var(--surface)]/95 dark:bg-[#0b1b2e]/95 backdrop-blur-md shadow-xs">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-3.5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-8 h-8 rounded-full bg-[#f15a24] text-white text-xs font-extrabold grid place-items-center shrink-0">
                        02
                    </span>
                    <div class="min-w-0">
                        <h2 class="font-display text-base sm:text-lg font-extrabold text-[var(--viva-ink)] tracking-tight leading-tight">
                            {{ __('Contact Us') }}
                        </h2>
                        <p class="hidden sm:block text-[11px] text-[var(--viva-muted)] truncate">
                            {{ __('Addis Ababa Headquarters, Live Map & Consultation Scheduling') }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 text-[11px] font-bold">
                    <a
                        href="#about-us"
                        class="px-3 py-1 rounded-full transition"
                        :class="activeChapter === 'about-us' ? 'bg-[#0e2238] text-white dark:bg-[#f15a24]' : 'bg-[var(--surface-2)] text-[var(--viva-muted)] hover:text-[var(--viva-ink)]'"
                    >
                        {{ __('About Us') }}
                    </a>
                    <a
                        href="#contact-us"
                        class="px-3 py-1 rounded-full transition"
                        :class="activeChapter === 'contact-us' ? 'bg-[#0e2238] text-white dark:bg-[#f15a24]' : 'bg-[var(--surface-2)] text-[var(--viva-muted)] hover:text-[var(--viva-ink)]'"
                    >
                        {{ __('Contact Us') }}
                    </a>
                    <a
                        href="#faq"
                        class="px-3 py-1 rounded-full transition"
                        :class="activeChapter === 'faq' ? 'bg-[#0e2238] text-white dark:bg-[#f15a24]' : 'bg-[var(--surface-2)] text-[var(--viva-muted)] hover:text-[var(--viva-ink)]'"
                    >
                        {{ __('FAQ') }}
                    </a>
                </div>
            </div>
        </div>

        <div class="viva-band-ice py-14 sm:py-20">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 space-y-12 sm:space-y-16">
                <!-- Interactive Full-Width Rounded Map + Address Card (Matching Image 2 Top Map) -->
                <div class="relative">
                    <x-map-panel
                        id="about-hq-map"
                        :markers="$hqMarkers"
                        :latitude="$contactInfo['latitude']"
                        :longitude="$contactInfo['longitude']"
                        :zoom="14"
                        height="h-[340px] sm:h-[400px]"
                        :entityLabel="$contactInfo['hq_title']"
                    />

                    <!-- Centered Floating Address Pill matching Reference Overlay -->
                    <div class="mt-4 sm:mt-0 sm:absolute sm:bottom-5 sm:left-1/2 sm:-translate-x-1/2 z-20 max-w-md w-full sm:w-auto px-4 py-3 rounded-2xl bg-[var(--surface)]/95 backdrop-blur-md border border-[var(--viva-border)] shadow-xl flex items-center gap-3">
                        <span class="w-9 h-9 rounded-full bg-[var(--viva-orange-soft)] text-[#f15a24] grid place-items-center shrink-0">
                            <x-ere.icon name="map-pin" />
                        </span>
                        <div class="min-w-0 text-xs">
                            <div class="font-bold text-[var(--viva-ink)]">{{ $contactInfo['hq_title'] }}</div>
                            <div class="text-[11px] text-[var(--viva-muted)] truncate">{{ $contactInfo['address'] }}</div>
                        </div>
                    </div>
                </div>

                <!-- Below Map: 5-Col Contact Info Grid + 7-Col Consultation Scheduling Card (Matching Image 2) -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">
                    <!-- Left 5 Cols: Contact Details 2x2 -->
                    <div class="lg:col-span-5 space-y-8">
                        <div class="space-y-2.5">
                            <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#f15a24]">
                                {{ __('CONTACT US') }}
                            </span>
                            <h3 class="font-display text-2xl sm:text-3xl font-extrabold text-[var(--viva-ink)] tracking-tight leading-tight">
                                {{ __('To Know More About Properties') }}
                            </h3>
                            <p class="text-xs sm:text-sm text-[var(--viva-muted)] leading-relaxed">
                                {{ __('Reach our Addis Ababa specialist desk for property verifications, escrow guidance, corporate onboarding, or viewing assistance.') }}
                            </p>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div class="flex items-start gap-3">
                                <span class="w-10 h-10 rounded-xl bg-[var(--surface)] border border-[var(--viva-border)] text-[#f15a24] grid place-items-center shrink-0 shadow-xs">
                                    <x-ere.icon name="map-pin" />
                                </span>
                                <div class="text-xs space-y-1">
                                    <h4 class="font-bold text-[var(--viva-ink)]">{{ __('Our Address') }}</h4>
                                    <p class="text-[var(--viva-muted)] leading-relaxed">
                                        {{ $contactInfo['address'] }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-start gap-3">
                                <span class="w-10 h-10 rounded-xl bg-[var(--surface)] border border-[var(--viva-border)] text-[#f15a24] grid place-items-center shrink-0 shadow-xs">
                                    <x-ere.icon name="phone" />
                                </span>
                                <div class="text-xs space-y-1">
                                    <h4 class="font-bold text-[var(--viva-ink)]">{{ __('Contact Us') }}</h4>
                                    <p class="text-[var(--viva-muted)] font-mono">{{ $contactInfo['phone_primary'] }}</p>
                                    <p class="text-[var(--viva-muted)] font-mono">{{ $contactInfo['phone_mobile'] }}</p>
                                </div>
                            </div>

                            <div class="flex items-start gap-3">
                                <span class="w-10 h-10 rounded-xl bg-[var(--surface)] border border-[var(--viva-border)] text-[#f15a24] grid place-items-center shrink-0 shadow-xs">
                                    <x-ere.icon name="clock" />
                                </span>
                                <div class="text-xs space-y-1">
                                    <h4 class="font-bold text-[var(--viva-ink)]">{{ __('Working Hours') }}</h4>
                                    <p class="text-[var(--viva-muted)]">{{ $contactInfo['hours_weekday'] }}</p>
                                    <p class="text-[var(--viva-muted)]">{{ $contactInfo['hours_weekend'] }}</p>
                                </div>
                            </div>

                            <div class="flex items-start gap-3">
                                <span class="w-10 h-10 rounded-xl bg-[var(--surface)] border border-[var(--viva-border)] text-[#f15a24] grid place-items-center shrink-0 shadow-xs">
                                    <x-ere.icon name="mail" />
                                </span>
                                <div class="text-xs space-y-1">
                                    <h4 class="font-bold text-[var(--viva-ink)]">{{ __('Email Us') }}</h4>
                                    <p class="text-[var(--viva-muted)] break-all">{{ $contactInfo['email_primary'] }}</p>
                                    <p class="text-[var(--viva-muted)] break-all">{{ $contactInfo['email_compliance'] }}</p>
                                </div>
                            </div>
                        </div>

                        <div class="p-4 rounded-2xl bg-[var(--surface)] border border-[var(--viva-border)] flex flex-wrap items-center justify-between gap-3 text-xs">
                            <span class="text-[var(--viva-muted)]">{{ __('Already have an active transaction or contract?') }}</span>
                            @auth
                                <a href="{{ route('support.tickets.index') }}" class="font-bold text-[#f15a24] hover:underline inline-flex items-center gap-1">
                                    <span>{{ __('Open Support Tickets') }}</span>
                                    <x-ere.icon name="arrow-right" />
                                </a>
                            @else
                                <a href="{{ route('login') }}" class="font-bold text-[#f15a24] hover:underline inline-flex items-center gap-1">
                                    <span>{{ __('Sign In for Ticket Tracking') }}</span>
                                    <x-ere.icon name="arrow-right" />
                                </a>
                            @endauth
                        </div>
                    </div>

                    <!-- Right 7 Cols: Elevated Form Card (Matching Image 2 Form Card) -->
                    <div id="contact-form" class="lg:col-span-7 bg-[var(--surface)] border border-[var(--viva-border)] rounded-3xl p-6 sm:p-8 shadow-xl space-y-5">
                        @if(session('contact_status'))
                            <div class="p-4 rounded-2xl bg-[var(--accent-soft)] border border-[#f15a24]/25 text-[var(--viva-ink)] text-xs font-semibold flex items-center gap-2.5">
                                <span class="text-[#f15a24] shrink-0 inline-flex"><x-ere.icon name="check-circle" /></span>
                                <span>{{ session('contact_status') }}</span>
                            </div>
                        @endif

                        @if($errors->contactForm->any())
                            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-800 dark:text-rose-200 text-xs space-y-1">
                                <div class="font-bold flex items-center gap-1.5">
                                    <x-ere.icon name="alert-triangle" />
                                    <span>{{ __('Please review your inquiry fields:') }}</span>
                                </div>
                                <ul class="list-disc pl-5 space-y-0.5">
                                    @foreach($errors->contactForm->all() as $err)
                                        <li>{{ $err }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('about.contact.store') }}" class="space-y-4">
                            @csrf
                            <input type="hidden" name="source" value="contact_form">

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="contact-name" class="block text-xs font-semibold text-[var(--viva-ink)] mb-1.5">
                                        {{ __('Name') }} <span class="text-[#f15a24]">*</span>
                                    </label>
                                    <input
                                        id="contact-name"
                                        type="text"
                                        name="name"
                                        value="{{ old('name', $prefillName) }}"
                                        required
                                        placeholder="{{ __('Abebe Bikila') }}"
                                        class="w-full rounded-xl bg-[var(--surface-2)] border border-[var(--viva-border)] px-3.5 py-2.5 text-xs text-[var(--viva-ink)] focus:outline-none focus:border-[#f15a24] transition"
                                    >
                                </div>
                                <div>
                                    <label for="contact-email" class="block text-xs font-semibold text-[var(--viva-ink)] mb-1.5">
                                        {{ __('Email') }} <span class="text-[#f15a24]">*</span>
                                    </label>
                                    <input
                                        id="contact-email"
                                        type="email"
                                        name="email"
                                        value="{{ old('email', $prefillEmail) }}"
                                        required
                                        placeholder="you@example.com"
                                        class="w-full rounded-xl bg-[var(--surface-2)] border border-[var(--viva-border)] px-3.5 py-2.5 text-xs text-[var(--viva-ink)] focus:outline-none focus:border-[#f15a24] transition"
                                    >
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="contact-date" class="block text-xs font-semibold text-[var(--viva-ink)] mb-1.5">
                                        {{ __('Desired Date') }}
                                    </label>
                                    <input
                                        id="contact-date"
                                        type="date"
                                        name="desired_date"
                                        value="{{ old('desired_date') }}"
                                        min="{{ now()->format('Y-m-d') }}"
                                        class="w-full rounded-xl bg-[var(--surface-2)] border border-[var(--viva-border)] px-3.5 py-2.5 text-xs text-[var(--viva-ink)] focus:outline-none focus:border-[#f15a24] transition"
                                    >
                                </div>
                                <div>
                                    <label for="contact-time" class="block text-xs font-semibold text-[var(--viva-ink)] mb-1.5">
                                        {{ __('Desired Time (EAT)') }}
                                    </label>
                                    <input
                                        id="contact-time"
                                        type="time"
                                        name="desired_time"
                                        value="{{ old('desired_time', '10:30') }}"
                                        class="w-full rounded-xl bg-[var(--surface-2)] border border-[var(--viva-border)] px-3.5 py-2.5 text-xs text-[var(--viva-ink)] focus:outline-none focus:border-[#f15a24] transition"
                                    >
                                </div>
                            </div>

                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                <div>
                                    <label for="contact-phone" class="block text-xs font-semibold text-[var(--viva-ink)] mb-1.5">
                                        {{ __('Phone (+251)') }}
                                    </label>
                                    <input
                                        id="contact-phone"
                                        type="text"
                                        name="phone"
                                        value="{{ old('phone', $prefillPhone) }}"
                                        placeholder="+251 91 100 0000"
                                        class="w-full rounded-xl bg-[var(--surface-2)] border border-[var(--viva-border)] px-3.5 py-2.5 text-xs text-[var(--viva-ink)] font-mono focus:outline-none focus:border-[#f15a24] transition"
                                    >
                                </div>
                                <div>
                                    <label for="contact-topic" class="block text-xs font-semibold text-[var(--viva-ink)] mb-1.5">
                                        {{ __('Consultation Topic') }}
                                    </label>
                                    <select
                                        id="contact-topic"
                                        name="topic"
                                        class="w-full rounded-xl bg-[var(--surface-2)] border border-[var(--viva-border)] px-3.5 py-2.5 text-xs text-[var(--viva-ink)] focus:outline-none focus:border-[#f15a24] transition"
                                    >
                                        <option value="property_consultation">{{ __('Property Viewing & Advisory') }}</option>
                                        <option value="verification_kyc">{{ __('Seller / Agency Verification (Lvl 1–3)') }}</option>
                                        <option value="payments_escrow">{{ __('ETB Escrow & Bank Slip Support') }}</option>
                                        <option value="developer_projects">{{ __('Developer & Off-Plan Onboarding') }}</option>
                                    </select>
                                </div>
                            </div>

                            <div>
                                <label for="contact-message" class="block text-xs font-semibold text-[var(--viva-ink)] mb-1.5">
                                    {{ __('Additional Message') }} <span class="text-[#f15a24]">*</span>
                                </label>
                                <textarea
                                    id="contact-message"
                                    name="message"
                                    rows="4"
                                    required
                                    placeholder="{{ __('Share your preferred Ethiopian neighborhood, transaction type, or question...') }}"
                                    class="w-full rounded-xl bg-[var(--surface-2)] border border-[var(--viva-border)] px-3.5 py-2.5 text-xs text-[var(--viva-ink)] focus:outline-none focus:border-[#f15a24] transition"
                                >{{ old('message') }}</textarea>
                            </div>

                            <div class="pt-1">
                                <button
                                    type="submit"
                                    class="viva-btn-orange rounded-xl text-xs font-bold gap-2 cursor-pointer"
                                >
                                    <span>{{ __('Submit Consultation Request') }}</span>
                                    <x-ere.icon name="send" />
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- =====================================================================
         CHAPTER 03: FAQ (STICKY CHAPTER HEADER + TABS + ACCORDION + ASK SIDEBAR)
         ===================================================================== --}}
    <section id="faq" class="scroll-mt-[73px] relative overflow-x-clip border-t border-[var(--viva-border)]">
        <!-- Sticky Chapter 03 Title Bar (Unsticks Chapter 02 when scrolled into view) -->
        <div class="sticky top-[73px] z-30 border-b border-[var(--viva-border)] bg-[var(--surface)]/95 dark:bg-[#0b1b2e]/95 backdrop-blur-md shadow-xs">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-3.5 flex flex-wrap items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                    <span class="w-8 h-8 rounded-full bg-[#f15a24] text-white text-xs font-extrabold grid place-items-center shrink-0">
                        03
                    </span>
                    <div class="min-w-0">
                        <h2 class="font-display text-base sm:text-lg font-extrabold text-[var(--viva-ink)] tracking-tight leading-tight">
                            {{ __('FAQ') }}
                        </h2>
                        <p class="hidden sm:block text-[11px] text-[var(--viva-muted)] truncate">
                            {{ __('Verified Answers Across Marketplace Workflows, Payments & Legal Compliance') }}
                        </p>
                    </div>
                </div>

                <div class="flex items-center gap-1.5 text-[11px] font-bold">
                    <a
                        href="#about-us"
                        class="px-3 py-1 rounded-full transition"
                        :class="activeChapter === 'about-us' ? 'bg-[#0e2238] text-white dark:bg-[#f15a24]' : 'bg-[var(--surface-2)] text-[var(--viva-muted)] hover:text-[var(--viva-ink)]'"
                    >
                        {{ __('About Us') }}
                    </a>
                    <a
                        href="#contact-us"
                        class="px-3 py-1 rounded-full transition"
                        :class="activeChapter === 'contact-us' ? 'bg-[#0e2238] text-white dark:bg-[#f15a24]' : 'bg-[var(--surface-2)] text-[var(--viva-muted)] hover:text-[var(--viva-ink)]'"
                    >
                        {{ __('Contact Us') }}
                    </a>
                    <a
                        href="#faq"
                        class="px-3 py-1 rounded-full transition"
                        :class="activeChapter === 'faq' ? 'bg-[#0e2238] text-white dark:bg-[#f15a24]' : 'bg-[var(--surface-2)] text-[var(--viva-muted)] hover:text-[var(--viva-ink)]'"
                    >
                        {{ __('FAQ') }}
                    </a>
                </div>
            </div>
        </div>

        <div
            class="viva-band-white py-16 sm:py-20"
            x-data="{
                activeCategory: '{{ $defaultFaqCat }}',
                openItem: 0,
                selectCategory(cat) {
                    this.activeCategory = cat;
                    this.openItem = 0;
                },
                toggleItem(idx) {
                    this.openItem = this.openItem === idx ? -1 : idx;
                }
            }"
        >
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 space-y-12">
                <!-- Centered Intro + Category Pills (Matching Image 3 Header) -->
                <div class="text-center max-w-2xl mx-auto space-y-5">
                    <div class="space-y-1.5">
                        <span class="text-[11px] font-bold uppercase tracking-[0.14em] text-[#f15a24]">
                            {{ __('DISCOVER MORE') }}
                        </span>
                        <h3 class="font-display text-2xl sm:text-4xl font-extrabold text-[var(--viva-ink)] tracking-tight">
                            {{ __('All You Need to Know.') }}
                        </h3>
                    </div>

                    <div class="flex flex-wrap items-center justify-center gap-2.5">
                        @foreach($faqCategories as $catKey => $catData)
                            <button
                                type="button"
                                @click="selectCategory('{{ $catKey }}')"
                                class="inline-flex items-center gap-2 px-4 py-2 rounded-full border text-xs font-bold transition cursor-pointer shadow-xs"
                                :class="activeCategory === '{{ $catKey }}'
                                    ? 'bg-[#f15a24] text-white border-[#f15a24]'
                                    : 'bg-[var(--surface-2)] text-[var(--viva-ink)] border-[var(--viva-border)] hover:border-[#f15a24]/50'"
                            >
                                <span
                                    class="w-6 h-6 rounded-full grid place-items-center shrink-0 transition"
                                    :class="activeCategory === '{{ $catKey }}' ? 'bg-white/20 text-white' : 'bg-[var(--surface)] text-[#f15a24]'"
                                >
                                    <x-ere.icon :name="$catData['icon']" />
                                </span>
                                <span>{{ $catData['label'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- 8-Col FAQ Accordion + 4-Col Sticky Right Ask Panel (Matching Image 3 Body) -->
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-10 items-start">
                    <!-- Left 8 Cols: Accordion Questions -->
                    <div class="lg:col-span-8">
                        @foreach($faqCategories as $catKey => $catData)
                            <div
                                x-show="activeCategory === '{{ $catKey }}'"
                                @if($catKey !== $defaultFaqCat) x-cloak @endif
                                class="divide-y divide-[var(--viva-border)] border-t border-b border-[var(--viva-border)]"
                            >
                                @foreach($catData['items'] as $qIdx => $qa)
                                    <div class="py-1">
                                        <button
                                            type="button"
                                            @click="toggleItem({{ $qIdx }})"
                                            class="w-full py-4 flex items-center gap-4 text-left group cursor-pointer"
                                            :aria-expanded="(openItem === {{ $qIdx }}).toString()"
                                        >
                                            <span
                                                class="w-6 h-6 rounded-full grid place-items-center shrink-0 transition"
                                                :class="openItem === {{ $qIdx }}
                                                    ? 'bg-[#f15a24] text-white'
                                                    : 'bg-[var(--surface-2)] text-[var(--viva-ink)] group-hover:text-[#f15a24]'"
                                            >
                                                <span x-show="openItem === {{ $qIdx }}" class="w-2.5 h-0.5 bg-white rounded-full"></span>
                                                <span x-show="openItem !== {{ $qIdx }}" class="inline-flex"><x-ere.icon name="plus" /></span>
                                            </span>
                                            <span class="text-sm sm:text-base font-bold text-[var(--viva-ink)] group-hover:text-[#f15a24] transition">
                                                {{ $qa['q'] }}
                                            </span>
                                        </button>

                                        <div
                                            x-show="openItem === {{ $qIdx }}"
                                            @if($qIdx !== 0) x-cloak @endif
                                            class="pb-5 pl-10 pr-2 text-xs sm:text-sm text-[var(--viva-muted)] leading-relaxed"
                                        >
                                            {{ $qa['a'] }}
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>

                    <!-- Right 4 Cols: Help Card & Quick Question Callback Card -->
                    <div class="lg:col-span-4 space-y-5 lg:sticky lg:top-[152px]">
                        <!-- Visual Support SLA Summary Card (Replaces clip-art illustration cleanly using uniform system icons) -->
                        <div class="rounded-3xl bg-[var(--viva-ice)] border border-[var(--viva-border)] p-6 space-y-4">
                            <div class="flex items-center justify-between gap-3">
                                <span class="w-11 h-11 rounded-2xl bg-[#0e2238] text-[#ff8e66] grid place-items-center shrink-0">
                                    <x-ere.icon name="message-square" />
                                </span>
                                <span class="px-3 py-1 rounded-full bg-[var(--surface)] border border-[var(--viva-border)] text-[10px] font-bold uppercase tracking-wider text-[#f15a24]">
                                    {{ __('Support Desk') }}
                                </span>
                            </div>

                            <div class="space-y-1.5">
                                <h4 class="font-display text-base font-extrabold text-[var(--viva-ink)]">
                                    {{ __('Still Have Platform Questions?') }}
                                </h4>
                                <p class="text-xs text-[var(--viva-muted)] leading-relaxed">
                                    {{ __('Send us a quick question below for direct assistance from verified onboarding, escrow, or legal specialists in Addis Ababa.') }}
                                </p>
                            </div>

                            <div class="pt-2 border-t border-[var(--viva-border)] space-y-2 text-[11px] text-[var(--viva-muted)]">
                                <div class="flex items-center gap-2">
                                    <x-ere.icon name="shield-check" class="text-[#f15a24]" />
                                    <span>{{ __('Verified Compliance & KYC Guidance') }}</span>
                                </div>
                                <div class="flex items-center gap-2">
                                    <x-ere.icon name="clock" class="text-[#f15a24]" />
                                    <span>{{ __('Tracked Ticket Reference (CNT-...)') }}</span>
                                </div>
                            </div>
                        </div>

                        <!-- Quick FAQ Question Form (Matching Image 3 Bottom-Right Form) -->
                        <div class="bg-[var(--surface)] border border-[var(--viva-border)] rounded-3xl p-6 shadow-xl space-y-4">
                            @if(session('faq_status'))
                                <div class="p-3.5 rounded-2xl bg-[var(--accent-soft)] border border-[#f15a24]/25 text-[var(--viva-ink)] text-xs font-semibold flex items-center gap-2">
                                    <span class="text-[#f15a24] shrink-0 inline-flex"><x-ere.icon name="check-circle" /></span>
                                    <span>{{ session('faq_status') }}</span>
                                </div>
                            @endif

                            @if($errors->faqContact->any())
                                <div class="p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-800 dark:text-rose-200 text-xs space-y-1">
                                    @foreach($errors->faqContact->all() as $err)
                                        <div>{{ $err }}</div>
                                    @endforeach
                                </div>
                            @endif

                            <form method="POST" action="{{ route('about.contact.store') }}" class="space-y-3.5">
                                @csrf
                                <input type="hidden" name="source" value="faq_quick_form">

                                <div>
                                    <label for="faq-email" class="sr-only">{{ __('Your Email') }}</label>
                                    <input
                                        id="faq-email"
                                        type="email"
                                        name="email"
                                        value="{{ old('email', $prefillEmail) }}"
                                        required
                                        placeholder="{{ __('Your Email') }} *"
                                        class="w-full rounded-xl bg-[var(--surface-2)] border border-[var(--viva-border)] px-3.5 py-2.5 text-xs text-[var(--viva-ink)] focus:outline-none focus:border-[#f15a24] transition"
                                    >
                                </div>

                                <div>
                                    <label for="faq-phone" class="sr-only">{{ __('Mobile Number') }}</label>
                                    <input
                                        id="faq-phone"
                                        type="text"
                                        name="phone"
                                        value="{{ old('phone', $prefillPhone) }}"
                                        required
                                        placeholder="{{ __('Mobile Number (+251)') }} *"
                                        class="w-full rounded-xl bg-[var(--surface-2)] border border-[var(--viva-border)] px-3.5 py-2.5 text-xs text-[var(--viva-ink)] font-mono focus:outline-none focus:border-[#f15a24] transition"
                                    >
                                </div>

                                <div>
                                    <label for="faq-message" class="sr-only">{{ __('Additional Question') }}</label>
                                    <textarea
                                        id="faq-message"
                                        name="message"
                                        rows="3"
                                        required
                                        placeholder="{{ __('Additional Question') }} *"
                                        class="w-full rounded-xl bg-[var(--surface-2)] border border-[var(--viva-border)] px-3.5 py-2.5 text-xs text-[var(--viva-ink)] focus:outline-none focus:border-[#f15a24] transition"
                                    >{{ old('message') }}</textarea>
                                </div>

                                <button
                                    type="submit"
                                    class="viva-btn-orange w-full rounded-xl text-xs font-bold gap-2 cursor-pointer"
                                >
                                    <span>{{ __('Submit') }}</span>
                                    <x-ere.icon name="send" />
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
</x-app-layout>
