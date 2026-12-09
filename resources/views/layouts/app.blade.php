@php
    $cmaThemeManager = app(\App\Domains\CMA\Services\CmaThemeManager::class);
    $translationManager = app(\App\Domains\Localization\Services\TranslationManager::class);
    $activeLanguageDirection = $translationManager->getDirection(app()->getLocale());
    $previewToken = request()->query('preview_theme');
    $cmaActiveTheme = $previewToken ? $cmaThemeManager->getPreviewTheme((string) $previewToken) : $cmaThemeManager->getActiveGlobalTheme();
    $cmaBrand = $cmaThemeManager->resolveBrand($cmaActiveTheme);
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $activeLanguageDirection }}" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $cmaThemeManager->formatPageTitle(isset($title) ? (string) $title : null, $cmaActiveTheme) }}</title>
    <x-cma.brand-favicon :brand="$cmaBrand" />
    {{ $meta ?? '' }}

    <!-- Preconnect & Haven Editorial Typography: Plus Jakarta Sans, Inter, Noto Sans Ethiopic -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Noto+Sans+Arabic:wght@400..700&family=Noto+Sans+Ethiopic:wght@400..700&display=swap" rel="stylesheet">

    <!-- Anti-FOUC theme detector (defaults cleanly to Haven light #f6f5f2) -->
    <script>
        (function() {
            var stored = localStorage.getItem('ere_theme');
            var theme = stored ? stored : 'light';
            if (theme === 'light') {
                document.documentElement.setAttribute('data-theme', 'light');
                document.documentElement.classList.add('light');
                document.documentElement.classList.remove('dark');
            } else {
                document.documentElement.setAttribute('data-theme', 'dark');
                document.documentElement.classList.add('dark');
                document.documentElement.classList.remove('light');
            }
        })();
    </script>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        [x-cloak] { display: none !important; }
    </style>

    @php
        $isHomepage = request()->is('/');
        $isAboutPage = request()->routeIs('about');
        $flushFooter = $isHomepage || $isAboutPage;
        $cmaNavEnabledByLocation = \Illuminate\Support\Facades\Schema::hasTable('cma_navigations')
            ? \App\Domains\CMA\Models\CmaNavigation::query()
                ->where('is_enabled', true)
                ->orderBy('order_index')
                ->orderBy('id')
                ->get()
                ->groupBy('location')
            : collect();
        $cmaNavHeader = $cmaNavEnabledByLocation->get(\App\Domains\CMA\Models\CmaNavigation::LOCATION_HEADER, collect());
        $cmaFooterSetting = \App\Domains\CMA\Models\CmaFooterSetting::resolved();
        $cmaFooterMatrix = \App\Domains\CMA\Models\CmaFooterColumn::activeMatrix(
            $cmaFooterSetting->rows_count,
            $cmaFooterSetting->columns_count
        );
        $cmaHomeSectionsMap = (\Illuminate\Support\Facades\Schema::hasTable('cma_pages') && \Illuminate\Support\Facades\Schema::hasTable('cma_sections'))
            ? optional(\App\Domains\CMA\Models\CmaPage::query()->where('slug', 'home')->with('sections')->first())->sections?->keyBy('section_key') ?? collect()
            : collect();
        $ctaFooterSection = $cmaHomeSectionsMap->get('cta_footer');
        $ctaFooterEnabled = ! $ctaFooterSection || (bool) $ctaFooterSection->is_enabled;
        $workspaceTitle = $cmaBrand['site_title'] === 'EthioProperty'
            ? __('EthioProperty Workspace')
            : $cmaBrand['site_title'].' '.__('Workspace');
        $isPublicMarketplaceNav = request()->routeIs(
            'home',
            'about',
            'contact',
            'faq',
            'marketplace.*',
            'listings.index',
            'listings.show',
            'stays.index',
            'stays.show',
            'projects.index',
            'projects.show',
            'agents.index',
            'agents.show',
            'companies.index',
            'companies.show',
            'professionals.index',
            'professionals.show',
            'experiences.index',
            'experiences.show',
            'portal.*',
            'calculators.*',
            'valuation.calculator',
            'recommendations.*',
            'subscriptions.index',
            'virtual-tours.show',
            'login',
            'register',
            'register.claim.show',
            'password.*',
            'verification.*',
        );
        $accountWorkspace = match (true) {
            request()->routeIs('admin.*') => 'admin',
            request()->routeIs('invoices.*', 'payments.*', 'rent.*') => 'finance',
            request()->routeIs('portfolio.*') => 'portfolio',
            request()->routeIs('company.*') => 'company',
            request()->routeIs('host.*', 'stays.trip', 'experiences.booking.*') => 'host',
            request()->routeIs('listings.create', 'listings.wizard', 'projects.create', 'projects.manage', 'virtual-tours.manage') => 'seller',
            request()->routeIs('tenant.*', 'leases.*', 'rental-applications.*', 'maintenance.*') => 'tenant',
            default => 'personal',
        };
    @endphp
    @if($cmaActiveTheme)
        <style id="cma-dynamic-theme">
            {!! $cmaThemeManager->renderCssCustomProperties($cmaActiveTheme) !!}
        </style>
    @endif

    <script>
        window.MAP_CONFIG = {
            roadmapUrl: @js(config('services.maps.roadmap_url')),
            roadmapAttribution: @js(config('services.maps.roadmap_attribution')),
            satelliteUrl: @js(config('services.maps.satellite_url')),
            satelliteAttribution: @js(config('services.maps.satellite_attribution'))
        };
    </script>
</head>
<body class="min-h-full bg-[var(--bg)] text-[var(--ink)] flex flex-col antialiased transition-colors duration-300 {{ $isHomepage ? 'is-homepage' : '' }}" x-data="{ mobileMenuOpen: false }">

    <!-- Unified Dark Navy Frosted Header (Public Marketplace Nav vs Compact Workspace Bar) -->
    <header class="topbar z-30">
        @if($isPublicMarketplaceNav)
            <div class="w-full px-4 sm:px-6 lg:px-8 h-[72px] flex items-center justify-between lg:grid lg:grid-cols-[1fr_auto_1fr] gap-4">
                <!-- Far Left: Brand Logo -->
                <div class="flex items-center justify-self-start shrink-0">
                    <a href="{{ url('/') }}" class="brand" title="{{ $cmaBrand['site_title'] }}">
                        <x-cma.brand-logo :theme="$cmaActiveTheme" labelMode="wordmark" :dark="true" />
                    </a>
                </div>

                <!-- Center: Platform Marketplace Links (CMA Controlled) -->
                <nav class="hidden lg:flex items-center justify-center justify-self-center gap-1 navlinks" id="navlinks">
                    @if($cmaNavHeader->isNotEmpty())
                        @foreach($cmaNavHeader as $navItem)
                            @php
                                $navTargetUrl = url($navItem->url);
                                $navIsActive = request()->fullUrlIs($navTargetUrl)
                                    || ($navItem->url !== '/' && ! str_contains($navItem->url, '?') && request()->is(ltrim($navItem->url, '/').'*'));
                            @endphp
                            <a
                                href="{{ $navTargetUrl }}"
                                target="{{ $navItem->target }}"
                                @if($navItem->target === '_blank') rel="noopener noreferrer" @endif
                                class="inline-flex items-center gap-1.5 {{ $navIsActive ? 'active' : '' }}"
                            >
                                <span>{{ $navItem->localizedLabel() }}</span>
                                @if($navItem->badge_text)
                                    <span class="text-[9px] uppercase px-2 py-0.5 rounded-full font-bold {{ $navItem->badgeClasses() }}">
                                        {{ $navItem->badge_text }}
                                    </span>
                                @endif
                            </a>
                        @endforeach
                    @else
                        <a href="{{ url('/') }}" class="{{ request()->is('/') ? 'active' : '' }}">{{ __('Discover') }}</a>
                        <a href="{{ url('/search?mode=BUY') }}" class="{{ request()->query('mode') === 'BUY' ? 'active' : '' }}">{{ __('app.nav.buy') }}</a>
                        <a href="{{ url('/search?mode=RENT') }}" class="{{ request()->query('mode') === 'RENT' ? 'active' : '' }}">{{ __('app.nav.rent') }}</a>
                        <a href="{{ route('stays.index') }}" class="{{ request()->routeIs('stays.*') ? 'active' : '' }}">{{ __('app.nav.stay') }}</a>
                        <a href="{{ url('/projects/bole-tower-residences') }}">{{ __('app.nav.developments') }}</a>
                        <a href="{{ route('about') }}" class="{{ request()->routeIs('about') ? 'active' : '' }}">{{ __('app.nav.about_us') }}</a>
                    @endif
                </nav>

                <!-- Far Right: Theme, Inbox, + Post Property & Verified User Capsule -->
                <x-ere.topbar-actions
                    :brand="$cmaBrand"
                    :workspace-title="$workspaceTitle"
                    :post-modal="true"
                    :show-mobile-menu-trigger="true"
                />
            </div>
        @else
            <div class="w-full px-4 sm:px-6 lg:px-8 h-[72px] flex items-center justify-between gap-4">
                <!-- Left: Mobile Drawer Button, Brand Logo & Workspace Context Pill -->
                <div class="flex items-center gap-3 sm:gap-5 min-w-0">
                    <button
                        type="button"
                        @click="mobileMenuOpen = true"
                        class="lg:hidden icon-btn shrink-0"
                        aria-label="Open Platform Navigation Menu"
                    >
                        <x-ere.icon name="menu" />
                    </button>

                    <a href="{{ url('/') }}" class="brand shrink-0" title="{{ $cmaBrand['site_title'] }}">
                        <x-cma.brand-logo :theme="$cmaActiveTheme" labelMode="wordmark" :dark="true" />
                    </a>

                    @auth
                        <x-ere.topbar-workspace-badge
                            :workspace="$accountWorkspace"
                            :workspace-title="$workspaceTitle"
                        />
                    @endauth
                </div>

                <!-- Right: Exact Compact Controls Mirroring /seller/dashboard -->
                <x-ere.topbar-actions
                    :brand="$cmaBrand"
                    :workspace-title="$workspaceTitle"
                    :post-modal="false"
                    :show-mobile-menu-trigger="false"
                />
            </div>
        @endif
    </header>

    <!-- Urbano Architectural Slide-Over Drawer Navigation (SRS Sections 124, 163 & 214) -->
    <div
        x-show="mobileMenuOpen"
        x-cloak
        class="fixed inset-0 z-[90] overflow-hidden"
        aria-modal="true"
    >
        <!--Backdrop Blur-->
        <div
            x-show="mobileMenuOpen"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="mobileMenuOpen = false"
            class="fixed inset-0 bg-[#091829]/65 backdrop-blur-sm transition-opacity"
        ></div>

        <div class="fixed inset-y-0 right-0 max-w-full flex pl-10">
            <div
                x-show="mobileMenuOpen"
                x-transition:enter="transform transition ease-out duration-300"
                x-transition:enter-start="translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transform transition ease-in duration-250"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="translate-x-full"
                class="w-screen max-w-md bg-[var(--surface)] text-[var(--ink)] border-l border-[var(--line)] shadow-2xl flex flex-col justify-between"
            >
                <!-- Drawer Header -->
                <div class="p-6 border-b border-[var(--line)] flex items-center justify-between bg-[var(--surface-2)]">
                    <div>
                        <div class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-[var(--accent)]">
                            <span>{{ $cmaBrand['site_title'] }}</span>
                            <span class="text-[var(--line-strong)]">/</span>
                            <span>Platform Explorer</span>
                        </div>
                        <div class="flex items-center gap-2.5 mt-1.5">
                            <x-cma.brand-logo :theme="$cmaActiveTheme" labelMode="both" class="text-xl" />
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="mobileMenuOpen = false"
                        class="icon-btn"
                        aria-label="Close Menu"
                    >
                        <x-ere.icon name="x" />
                    </button>
                </div>

                <!-- Drawer Content Scrollable Area -->
                <div class="flex-1 overflow-y-auto p-6 space-y-6 text-sm divide-y divide-[var(--line)]">
                    <!-- Marketplace & Listings Section -->
                    <div class="space-y-3">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[var(--accent)]">Marketplace &amp; Discovery</div>
                        <div class="grid grid-cols-2 gap-2.5 text-xs font-medium">
                            <a href="{{ url('/search?mode=BUY') }}" class="p-3 rounded-[16px] bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] border border-[var(--line)] text-[var(--ink)] hover:text-[var(--accent)] transition flex items-center justify-between">
                                <span>{{ __('app.nav.buy') }}</span>
                                <span class="text-[var(--muted)]">→</span>
                            </a>
                            <a href="{{ url('/search?mode=RENT') }}" class="p-3 rounded-[16px] bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] border border-[var(--line)] text-[var(--ink)] hover:text-[var(--accent)] transition flex items-center justify-between">
                                <span>{{ __('app.nav.rent') }}</span>
                                <span class="text-[var(--muted)]">→</span>
                            </a>
                            <a href="{{ url('/search?mode=LEASE') }}" class="p-3 rounded-[16px] bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] border border-[var(--line)] text-[var(--ink)] hover:text-[var(--accent)] transition flex items-center justify-between">
                                <span>{{ __('app.nav.lease') }}</span>
                                <span class="text-[var(--muted)]">→</span>
                            </a>
                            <a href="{{ url('/search?category=land') }}" class="p-3 rounded-[16px] bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] border border-[var(--line)] text-[var(--ink)] hover:text-[var(--accent)] transition flex items-center justify-between">
                                <span>{{ __('app.nav.land') }}</span>
                                <span class="text-[var(--muted)]">→</span>
                            </a>
                            <a href="{{ route('stays.index') }}" class="p-3 rounded-[16px] bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] border border-[var(--line)] text-[var(--ink)] transition flex items-center justify-between col-span-2">
                                <div class="flex items-center gap-2">
                                    <span>{{ __('app.nav.stay') }}</span>
                                    <span class="haven-pill text-[9px] uppercase py-0.5 px-2">Verified Stays</span>
                                </div>
                                <span class="text-[var(--muted)]">→</span>
                            </a>
                            <a href="{{ url('/projects/bole-tower-residences') }}" class="p-3 rounded-[16px] bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] border border-[var(--line)] text-[var(--ink)] transition flex items-center justify-between col-span-2">
                                <div class="flex items-center gap-2">
                                    <span>{{ __('app.nav.developments') }}</span>
                                    <span class="haven-pill-neutral text-[9px] uppercase py-0.5 px-2">New Projects</span>
                                </div>
                                <span class="text-[var(--muted)]">→</span>
                            </a>
                            <a href="{{ route('agents.index') }}" class="p-3 rounded-[16px] bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] border border-[var(--line)] text-[var(--ink)] transition flex items-center justify-between col-span-2">
                                <div class="flex items-center gap-2">
                                    <x-ere.icon name="user-check" />
                                    <span>{{ __('Licensed Agents & Brokers') }}</span>
                                    <span class="haven-pill text-[9px] uppercase py-0.5 px-2">Procl. 1357</span>
                                </div>
                                <x-ere.icon name="arrow-right" class="text-[var(--muted)]" />
                            </a>
                            <a href="{{ route('companies.index') }}" class="p-3 rounded-[16px] bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] border border-[var(--line)] text-[var(--ink)] transition flex items-center justify-between col-span-2">
                                <div class="flex items-center gap-2">
                                    <x-ere.icon name="building-2" />
                                    <span>{{ __('Companies & Developers') }}</span>
                                    <span class="haven-pill-neutral text-[9px] uppercase py-0.5 px-2">Directory</span>
                                </div>
                                <x-ere.icon name="arrow-right" class="text-[var(--muted)]" />
                            </a>
                            <a href="{{ route('about') }}" class="p-3 rounded-[16px] bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] border border-[var(--line)] text-[var(--ink)] hover:text-[var(--accent)] transition flex items-center justify-between">
                                <span class="flex items-center gap-2">
                                    <x-ere.icon name="info" />
                                    <span>{{ __('app.nav.about_us') }}</span>
                                </span>
                                <x-ere.icon name="arrow-right" class="text-[var(--muted)]" />
                            </a>
                            <a href="{{ route('about') }}#contact-us" @click="mobileMenuOpen = false" class="p-3 rounded-[16px] bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] border border-[var(--line)] text-[var(--ink)] hover:text-[var(--accent)] transition flex items-center justify-between">
                                <span class="flex items-center gap-2">
                                    <x-ere.icon name="phone" />
                                    <span>{{ __('Contact & FAQ') }}</span>
                                </span>
                                <x-ere.icon name="arrow-right" class="text-[var(--muted)]" />
                            </a>
                        </div>
                    </div>

                    <!-- Enterprise & Portfolio Section -->
                    <div class="pt-6 space-y-3">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[var(--accent)]">Enterprise &amp; Operations</div>
                        <div class="space-y-1.5 text-xs">
                            <a href="{{ route('crm.dashboard') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[var(--surface-2)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <x-ere.icon name="briefcase" />
                                    <span>Agent CRM &amp; Pipeline</span>
                                </span>
                                <span class="text-[10px] text-[var(--muted)] font-mono">M20</span>
                            </a>
                            <a href="{{ route('portfolio.dashboard') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[var(--surface-2)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <x-ere.icon name="building-2" />
                                    <span>Enterprise Portfolio Dashboard</span>
                                </span>
                                <span class="text-[10px] text-[var(--muted)] font-mono">M29</span>
                            </a>
                            <a href="{{ route('portfolio.matrix') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[var(--surface-2)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <x-ere.icon name="layout-grid" />
                                    <span>Unit Inventory Matrix</span>
                                </span>
                                <span class="text-[10px] text-[var(--accent)] font-semibold">Live</span>
                            </a>
                            <a href="{{ route('maintenance.index') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[var(--surface-2)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <x-ere.icon name="wrench" />
                                    <span>Maintenance &amp; Work Orders</span>
                                </span>
                                <span class="text-[10px] text-[var(--muted)] font-mono">M28</span>
                            </a>
                            <a href="{{ route('invoices.index') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[var(--surface-2)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <x-ere.icon name="receipt" />
                                    <span>Invoicing, Tax &amp; ERCA Compliance</span>
                                </span>
                                <span class="text-[10px] text-[var(--muted)] font-mono">M30</span>
                            </a>
                            <a href="{{ route('leases.index') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[var(--surface-2)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <x-ere.icon name="scroll-text" />
                                    <span>Lease Contracts &amp; Schedules</span>
                                </span>
                                <span class="text-[10px] text-[var(--muted)] font-mono">M26</span>
                            </a>
                        </div>
                    </div>

                    <!-- Calculators & AI Tools Section -->
                    <div class="pt-6 space-y-3">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[var(--accent)]">{{ __('Calculators & AI') }}</div>
                        <div class="space-y-1.5 text-xs">
                            <a href="{{ route('calculators.mortgage') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[var(--surface-2)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <x-ere.icon name="landmark" />
                                    <span>{{ __('Mortgage Calculator') }}</span>
                                </span>
                                <x-ere.icon name="arrow-right" class="text-[var(--muted)]" />
                            </a>
                            <a href="{{ route('calculators.investment-yield') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[var(--surface-2)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <x-ere.icon name="bar-chart-2" />
                                    <span>{{ __('Investment Yield & NOI') }}</span>
                                </span>
                                <x-ere.icon name="arrow-right" class="text-[var(--muted)]" />
                            </a>
                            <a href="{{ route('valuation.calculator') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[var(--surface-2)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <x-ere.icon name="tag" />
                                    <span>{{ __('Automated Valuation (AVM)') }}</span>
                                </span>
                                <x-ere.icon name="arrow-right" class="text-[var(--muted)]" />
                            </a>
                            <a href="{{ route('recommendations.index') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[var(--surface-2)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <x-ere.icon name="cpu" />
                                    <span>{{ __('AI Recommendations') }}</span>
                                </span>
                                <x-ere.icon name="arrow-right" class="text-[var(--muted)]" />
                            </a>
                            <a href="{{ route('portfolio.investor.index') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[var(--surface-2)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <x-ere.icon name="briefcase" />
                                    <span>{{ __('Investor Portfolio') }}</span>
                                </span>
                                <x-ere.icon name="arrow-right" class="text-[var(--muted)]" />
                            </a>
                        </div>
                    </div>

                    <!-- Administrative Intelligence & GIS Section -->
                    <div class="pt-6 space-y-3">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[var(--accent)]">National Administration (Modules 00–02)</div>
                        <div class="space-y-1.5 text-xs">
                            <a href="{{ route('admin.dashboard') }}" class="flex items-center justify-between p-2.5 rounded-[14px] bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] border border-[var(--line)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <x-ere.icon name="landmark" />
                                    <span class="font-semibold">National Admin Intelligence Center</span>
                                </span>
                                <x-ere.icon name="arrow-right" class="text-[var(--muted)]" />
                            </a>
                            <a href="{{ route('admin.languages') }}" class="flex items-center justify-between p-2.5 rounded-[14px] bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] border border-[var(--line)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <x-ere.icon name="globe" />
                                    <span class="font-semibold">Database-Driven Language Catalog</span>
                                </span>
                                <span class="text-[10px] text-[var(--accent)] font-mono font-bold">M00</span>
                            </a>
                            <a href="{{ route('admin.locations') }}" class="flex items-center justify-between p-2.5 rounded-[14px] bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] border border-[var(--line)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <x-ere.icon name="map-pin" />
                                    <span class="font-semibold">Administrative Locations &amp; GIS</span>
                                </span>
                                <span class="text-[10px] text-[var(--accent)] font-mono font-bold">M02</span>
                            </a>
                            <a href="{{ route('admin.security') }}" class="flex items-center justify-between p-2.5 rounded-[14px] bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] border border-[var(--line)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <x-ere.icon name="shield-alert" />
                                    <span class="font-semibold">Account Security &amp; Access Watchdog</span>
                                </span>
                                <span class="text-[10px] text-[var(--accent)] font-mono font-bold">M01</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Drawer Footer: Quick Concierge & Localization -->
                <div class="p-6 border-t border-[var(--line)] bg-[var(--surface-2)] space-y-4">
                    <div class="flex items-center justify-between text-xs gap-2">
                        <span class="text-[var(--muted)]">Active Localization:</span>
                        <x-ere.language-switcher compact />
                    </div>

                    <a
                        href="{{ url('/listings/create') }}"
                        class="btn btn-primary w-full justify-center text-center"
                    >
                        + Post Property or Listing
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <main id="ere-main-canvas" class="flex-1">
        {{ $slot ?? '' }}
        @yield('content')
    </main>

    <!-- Deep Midnight Navy Footer (CMA Controlled Links & Branding Across All Pages) -->
    <footer class="footer viva-footer {{ $flushFooter ? 'mt-0' : 'mt-12' }} text-xs">
        <div class="{{ $isHomepage ? 'wrap' : 'w-full px-4 sm:px-6 lg:px-8 xl:px-10' }} space-y-8">
            @php
                $brandPosition = $cmaFooterSetting->brand_position;
                $hasSideBrand = in_array($brandPosition, ['left', 'right'], true);
            @endphp

            @if($brandPosition === \App\Domains\CMA\Models\CmaFooterSetting::BRAND_TOP)
                <x-cma.footer-brand-block variant="top" :dark="true" data-footer-brand="top" />
            @endif

            <div class="{{ $hasSideBrand ? 'grid grid-cols-1 lg:grid-cols-12 gap-8 pb-8 border-b border-white/10' : 'pb-8 border-b border-white/10' }}">
                @if($hasSideBrand)
                    <div
                        data-footer-brand="{{ $brandPosition }}"
                        class="lg:col-span-3 {{ $brandPosition === 'left' ? 'lg:order-1' : 'lg:order-2' }}"
                    >
                        <x-cma.footer-brand-block variant="side" :dark="true" />
                    </div>
                @endif

                <div class="{{ $hasSideBrand ? 'lg:col-span-9 ' . ($brandPosition === 'left' ? 'lg:order-2' : 'lg:order-1') : '' }} space-y-8">
                    @foreach($cmaFooterMatrix as $rowIndex => $rowColumns)
                        <div class="grid {{ $cmaFooterSetting->gridCssClass() }} gap-8 {{ $rowIndex > 1 ? 'pt-8 border-t border-white/10' : '' }}">
                            @foreach($rowColumns as $colIndex => $slotColumn)
                                @php
                                    $slotLinks = $cmaNavEnabledByLocation->get($slotColumn->location, collect());
                                    $slotFallbacks = \App\Domains\CMA\Models\CmaNavigation::defaultDefinitionsForLocation($slotColumn->location);
                                @endphp
                                <div class="space-y-3" data-footer-slot="{{ $slotColumn->location }}">
                                    <h3 class="text-[11px] font-bold uppercase tracking-[0.13em] text-white">{{ $slotColumn->localizedTitle() }}</h3>

                                    @if($slotLinks->isNotEmpty())
                                        <ul class="space-y-2 text-slate-300">
                                            <x-cma.footer-links :items="$slotLinks" :dark="true" />
                                        </ul>
                                    @elseif(count($slotFallbacks) > 0)
                                        <ul class="space-y-2 text-slate-300">
                                            @foreach($slotFallbacks as $fallback)
                                                <li>
                                                    <a
                                                        href="{{ url($fallback['url']) }}"
                                                        target="{{ $fallback['target'] }}"
                                                        class="hover:text-[#ff8e66] transition inline-block hover:translate-x-0.5"
                                                    >
                                                        {{ $fallback['label_en'] }}
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="pt-2 flex flex-wrap items-center justify-between gap-4 text-slate-400 text-xs">
                <div class="flex flex-wrap items-center gap-3">
                    <a href="{{ url('/') }}" class="font-bold text-white hover:text-[#ff8e66] transition">{{ $cmaBrand['brand_wordmark'] }}</a>
                    <span>&middot;</span>
                    <span>&copy; {{ date('Y') }} {{ $cmaBrand['site_title'] }}. All rights reserved.</span>
                    <span>&middot;</span>
                    <span>Addis Ababa, Bole Sub-City, Ethiopia</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 text-white border border-white/15 font-semibold text-[11px]">
                        <x-ere.icon name="calendar" /> @ethDate(now())
                    </span>
                    <span class="px-3 py-1 rounded-full bg-white/10 text-slate-300 border border-white/15 text-[11px]">
                        ETB Currency Verified
                    </span>
                </div>
            </div>
        </div>
    </footer>

    <!-- Global Toast Notification Component -->
    <div
        x-data="{ notifications: [] }"
        @notify.window="notifications.push({ id: Date.now(), message: $event.detail.message, type: $event.detail.type || 'success' }); setTimeout(() => notifications.shift(), 4500)"
        class="fixed bottom-5 right-5 z-50 flex flex-col gap-2 max-w-sm w-full pointer-events-none"
    >
        @if (session('status'))
            <div
                x-data="{ show: true }"
                x-show="show"
                x-init="setTimeout(() => show = false, 4500)"
                class="pointer-events-auto rounded-xl px-4 py-3 shadow-lg border border-emerald-200 bg-emerald-50 text-emerald-900 text-sm font-medium flex items-center justify-between"
            >
                <span>{{ session('status') }}</span>
                <button type="button" @click="show = false" class="text-emerald-700 font-bold ml-2">&times;</button>
            </div>
        @endif

        <template x-for="item in notifications" :key="item.id">
            <div
                class="pointer-events-auto rounded-xl px-4 py-3 shadow-lg border text-sm font-medium flex items-center justify-between"
                :class="item.type === 'error' ? 'bg-red-50 border-red-200 text-red-900' : 'bg-emerald-50 border-emerald-200 text-emerald-900'"
            >
                <span x-text="item.message"></span>
            </div>
        </template>
    </div>

    <!-- Alpine Global Store Initialization -->
    <script>
        (function() {
            function initPrefStore() {
                if (window.Alpine && !window.Alpine.store('preferences')) {
                    window.Alpine.store('preferences', {
                        calendar: localStorage.getItem('ep_calendar') || 'ethiopian',
                        toggleCalendar() {
                            this.calendar = this.calendar === 'ethiopian' ? 'gregorian' : 'ethiopian';
                            localStorage.setItem('ep_calendar', this.calendar);
                        }
                    });
                }
            }
            if (window.Alpine) {
                initPrefStore();
            } else {
                document.addEventListener('alpine:init', initPrefStore);
            }
        })();
    </script>
    <!-- Shared Ethiopian Cities Datalist -->
    <datalist id="cities">
        <option value="Addis Ababa">
        <option value="Bahir Dar">
        <option value="Hawassa">
        <option value="Adama">
        <option value="Mekelle">
        <option value="Dire Dawa">
        <option value="Gondar">
        <option value="Jimma">
        <option value="Bole">
        <option value="Kazanchis">
        <option value="Sarbet">
        <option value="Old Airport">
    </datalist>

    <!-- Haven Property Quick Detail Sheet Overlay -->
    <div class="detail-overlay" id="detailModal" onclick="if(event.target===this)closeDetail()">
        <div class="detail-sheet haven-modal-in">
            <button class="close" onclick="closeDetail()" aria-label="Close">×</button>
            <div id="detailBody"></div>
        </div>
    </div>

    <!-- Quick Listing Modal -->
    <div class="modal-overlay" id="listModal" onclick="if(event.target===this)closeModal('listModal')">
        <div class="modal-card haven-modal-in">
            <button class="close" onclick="closeModal('listModal')" aria-label="Close">×</button>
            <h2>Bring your property to {{ $cmaBrand['brand_wordmark'] }}.</h2>
            <p>Start a listing preview. In the live platform, you’ll continue to the secure property submission flow.</p>
            <form onsubmit="event.preventDefault();submitListing()" class="space-y-3">
                <div>
                    <label for="listName" class="block text-xs font-semibold uppercase tracking-wider text-[var(--muted)] mb-1">Your name</label>
                    <input id="listName" class="haven-input" placeholder="Full name" value="{{ auth()->user()?->name ?? '' }}">
                </div>
                <div>
                    <label for="listPhone" class="block text-xs font-semibold uppercase tracking-wider text-[var(--muted)] mb-1">Phone number</label>
                    <input id="listPhone" class="haven-input" placeholder="+251 …" value="{{ auth()->user()?->phone ?? '' }}">
                </div>
                <div>
                    <label for="listKind" class="block text-xs font-semibold uppercase tracking-wider text-[var(--muted)] mb-1">What would you like to list?</label>
                    <select id="listKind" class="haven-select">
                        <option>Property for sale</option>
                        <option>Property for rent</option>
                        <option>Short stay</option>
                        <option>Development project</option>
                    </select>
                </div>
                <button class="btn btn-primary w-full justify-center mt-2" type="submit">Continue ↗</button>
            </form>
        </div>
    </div>

    <!-- Quick Viewing Modal -->
    <div class="modal-overlay" id="viewingModal" onclick="if(event.target===this)closeModal('viewingModal')">
        <div class="modal-card haven-modal-in">
            <button class="close" onclick="closeModal('viewingModal')" aria-label="Close">×</button>
            <h2>Arrange a viewing.</h2>
            <p>Leave your details and a preferred date for the property agent.</p>
            <form onsubmit="event.preventDefault();submitViewing()" class="space-y-3">
                <div>
                    <label for="viewName" class="block text-xs font-semibold uppercase tracking-wider text-[var(--muted)] mb-1">Your name</label>
                    <input id="viewName" class="haven-input" placeholder="Full name" value="{{ auth()->user()?->name ?? '' }}">
                </div>
                <div>
                    <label for="viewPhone" class="block text-xs font-semibold uppercase tracking-wider text-[var(--muted)] mb-1">Phone number</label>
                    <input id="viewPhone" class="haven-input" placeholder="+251 …" value="{{ auth()->user()?->phone ?? '' }}">
                </div>
                <div>
                    <label for="viewDate" class="block text-xs font-semibold uppercase tracking-wider text-[var(--muted)] mb-1">Preferred date</label>
                    <input id="viewDate" class="haven-input" type="date">
                </div>
                <button class="btn btn-primary w-full justify-center mt-2" type="submit">Send request ↗</button>
            </form>
        </div>
    </div>

    <!-- Apple-Inspired Minimalist Floating Toast -->
    <div class="toast" id="toast"></div>

    <script>
        // Global Modal & Interactive State Management
        let savedListings = new Set(JSON.parse(localStorage.getItem('ere_saved_ids') || '[]'));
        function updateSavedCounter() {
            const countEl = document.getElementById('savedCount');
            if (countEl) {
                countEl.textContent = savedListings.size;
                countEl.classList.toggle('on', savedListings.size > 0);
            }
        }
        updateSavedCounter();

        const ereSvgHeartOutline = `<svg class="ere-icon inline-block w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z" /></svg>`;
        const ereSvgHeartFilled = `<svg class="ere-icon inline-block w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="currentColor" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z" /></svg>`;
        const ereSvgPin = `<svg class="ere-icon inline-block w-4 h-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z" /><circle cx="12" cy="10" r="3" /></svg>`;
        const ereSvgCheck = `<svg class="ere-icon inline-block w-4 h-4 shrink-0 text-[var(--accent)]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M20 6 9 17l-5-5" /></svg>`;

        function toggleSave(id, btn) {
            const numId = Number(id);
            const hasSvg = Boolean(btn && btn.querySelector('svg:not(.ere-icon-save)'));
            if (savedListings.has(numId)) {
                savedListings.delete(numId);
                if (btn) {
                    btn.classList.remove('saved', 'active');
                    if (!hasSvg) btn.innerHTML = ereSvgHeartOutline;
                }
                toast('Removed from your saved places');
            } else {
                savedListings.add(numId);
                if (btn) {
                    btn.classList.add('saved', 'active');
                    if (!hasSvg) btn.innerHTML = ereSvgHeartFilled;
                }
                toast('Added to your saved places');
            }
            localStorage.setItem('ere_saved_ids', JSON.stringify([...savedListings]));
            updateSavedCounter();
        }

        function openModal(id) {
            const el = document.getElementById(id);
            if (el) {
                el.classList.add('show');
                document.body.style.overflow = 'hidden';
            }
        }

        function closeModal(id) {
            const el = document.getElementById(id);
            if (el) {
                el.classList.remove('show');
                document.body.style.overflow = '';
            }
        }

        function openDetail(data) {
            const detailModal = document.getElementById('detailModal');
            const detailBody = document.getElementById('detailBody');
            if (!detailModal || !detailBody) return;

            const isSaved = savedListings.has(Number(data.id));
            const formattedPrice = data.price ? ('ETB ' + new Intl.NumberFormat('en-US').format(data.price)) : 'Price on request';

            detailBody.innerHTML = `
                <div class="detail-photo">
                    <img src="${data.img || ''}" alt="${data.title || ''}">
                </div>
                <div class="detail-content">
                    <div class="detail-top">
                        <div>
                            <div class="eyebrow">${data.tag || 'Featured'}</div>
                            <h2>${data.title || ''}</h2>
                            <div class="card-place inline-flex items-center gap-1.5">${ereSvgPin} ${data.location || 'Addis Ababa'} · ${data.type || 'Property'}</div>
                        </div>
                        <div class="detail-price">${formattedPrice} <span class="period">${data.period || ''}</span></div>
                    </div>
                    <div class="detail-stats">
                        ${data.size ? `<span>${data.size} m²</span>` : ''}
                        ${data.beds ? `<span>${data.beds} bedrooms</span>` : ''}
                        ${data.baths ? `<span>${data.baths} bathrooms</span>` : ''}
                        <span class="inline-flex items-center gap-1">${data.verified ? `${ereSvgCheck} Verified advertiser` : 'Proclamation 1357/2024'}</span>
                    </div>
                    <div class="detail-columns">
                        <div>
                            <h3>About this place</h3>
                            <p>${data.desc || @js('A premium verified Ethiopian property registered on ' . $cmaBrand['site_title'] . '.')}</p>
                            <h3>Property highlights</h3>
                            <div class="amenities">
                                <span class="inline-flex items-center gap-1.5">${ereSvgCheck} Natural light</span>
                                <span class="inline-flex items-center gap-1.5">${ereSvgCheck} Practical layout</span>
                                <span class="inline-flex items-center gap-1.5">${ereSvgCheck} Verified title & escrow</span>
                                <span class="inline-flex items-center gap-1.5">${ereSvgCheck} Certified advertiser</span>
                            </div>
                            <h3>Location</h3>
                            <p>${data.location || 'Addis Ababa, Ethiopia'}. Cadastral GIS verified.</p>
                        </div>
                        <aside class="enquiry">
                            <b>Could this be the one?</b>
                            <p>Send the advertiser a message or arrange a viewing.</p>
                            <a href="${data.url || '#'}" class="btn">View full property</a>
                            <button type="button" class="btn ghost mt-2" onclick="closeDetail();openModal('viewingModal')">Arrange a viewing</button>
                            <button type="button" class="btn ghost mt-2 inline-flex items-center gap-1.5" onclick="toggleSave(${data.id});this.innerHTML = savedListings.has(${Number(data.id)}) ? '${ereSvgHeartFilled.replace(/'/g, "\\'")} Saved' : '${ereSvgHeartOutline.replace(/'/g, "\\'")} Save this place'">
                                ${isSaved ? `${ereSvgHeartFilled} Saved` : `${ereSvgHeartOutline} Save this place`}
                            </button>
                        </aside>
                    </div>
                </div>
            `;
            detailModal.classList.add('show');
            document.body.style.overflow = 'hidden';
        }

        function closeDetail() {
            const el = document.getElementById('detailModal');
            if (el) {
                el.classList.remove('show');
                document.body.style.overflow = '';
            }
        }

        let toastTimer;
        function toast(msg) {
            const el = document.getElementById('toast');
            if (!el) return;
            el.textContent = msg;
            el.classList.add('show');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => el.classList.remove('show'), 2400);
        }

        function submitListing() {
            const name = document.getElementById('listName')?.value?.trim();
            const phone = document.getElementById('listPhone')?.value?.trim();
            if (!name || !phone) {
                toast('Please enter your name and phone number');
                return;
            }
            closeModal('listModal');
            window.location.href = "{{ url('/listings/create') }}";
        }

        function submitViewing() {
            const name = document.getElementById('viewName')?.value?.trim();
            const phone = document.getElementById('viewPhone')?.value?.trim();
            if (!name || !phone) {
                toast('Please enter your name and phone number');
                return;
            }
            closeModal('viewingModal');
            toast('Viewing request sent · An agent will contact you');
        }

        document.addEventListener('keydown', e => {
            if (e.key === 'Escape') {
                closeDetail();
                ['listModal', 'viewingModal'].forEach(closeModal);
            }
        });
    </script>
    @stack('scripts')
</body>
</html>
