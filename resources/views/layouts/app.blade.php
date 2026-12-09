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

    <!-- Primary Marketplace Navigation (Far Left Logo | Center Menus | Far Right Actions) -->
    <header class="topbar">
        <div class="w-full px-4 sm:px-6 lg:px-8 h-[72px] flex items-center justify-between lg:grid lg:grid-cols-[1fr_auto_1fr] gap-4">
            <!-- Far Left: Brand Logo -->
            <div class="flex items-center justify-self-start shrink-0">
                <a href="{{ url('/') }}" class="brand" title="{{ $cmaBrand['site_title'] }}">
                    <x-cma.brand-logo :theme="$cmaActiveTheme" labelMode="wordmark" :dark="true" />
                </a>
            </div>

            <!-- True Center: Platform Navigation Menus -->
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
                @endif

                {{-- Phase 6: Calculators & AI Dropdown --}}
                <div class="relative" x-data="{ calcOpen: false }" @click.outside="calcOpen = false">
                    <button
                        type="button"
                        @click="calcOpen = !calcOpen"
                        class="inline-flex items-center gap-1"
                        data-testid="nav-calculators-btn"
                    >
                        <span>Calculators &amp; AI</span>
                        <svg class="w-3.5 h-3.5 opacity-60" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                        </svg>
                    </button>
                    <div
                        x-show="calcOpen"
                        x-cloak
                        class="absolute top-full left-0 mt-2 w-64 bg-[var(--surface)] rounded-[18px] shadow-2xl border border-[var(--line)] py-2 z-50 text-xs text-[var(--ink)]"
                    >
                        <a href="{{ route('calculators.mortgage') }}" class="flex items-center gap-2.5 px-4 py-2.5 hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition" data-testid="link-nav-mortgage">
                            <span>🏦</span> Mortgage Calculator
                        </a>
                        <a href="{{ route('calculators.investment-yield') }}" class="flex items-center gap-2.5 px-4 py-2.5 hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition" data-testid="link-nav-yield">
                            <span>📊</span> Investment Yield &amp; NOI
                        </a>
                        <a href="{{ route('valuation.calculator') }}" class="flex items-center gap-2.5 px-4 py-2.5 hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition" data-testid="link-nav-avm">
                            <span>🏷️</span> Automated Valuation (AVM)
                        </a>
                        <a href="{{ route('recommendations.index') }}" class="flex items-center gap-2.5 px-4 py-2.5 hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition" data-testid="link-nav-recommendations">
                            <span>🤖</span> AI Recommendations
                        </a>
                        <a href="{{ route('portfolio.investor.index') }}" class="flex items-center gap-2.5 px-4 py-2.5 hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition border-t border-[var(--line)]" data-testid="link-nav-investor-portfolio">
                            <span>💼</span> Investor Portfolio
                        </a>
                    </div>
                </div>
            </nav>

            <!-- Far Right: Light/Dark Switcher, Favorites, User Dropdown, + Post Property -->
            <div class="navright flex items-center justify-end justify-self-end gap-2.5 shrink-0">
                <!-- Circular Theme Mode Switcher matching UI1/UI2 -->
                <button
                    type="button"
                    @click="$store.theme.toggle()"
                    class="icon-btn"
                    aria-label="Toggle dark mode"
                    title="Toggle light or dark mode"
                >
                    <svg class="ico-sun" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round">
                        <circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>
                    </svg>
                    <svg class="ico-moon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>
                    </svg>
                </button>

                <!-- Circular Saved Homes Button with Counter Badge -->
                <a href="{{ route('favorites.index') }}" class="icon-btn" id="globalSavedBtn" aria-label="{{ __('Saved') }}" title="{{ __('Saved') }}">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round">
                        <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 1 0-7.8 7.8l1 1.1L12 21.2l7.8-7.7 1-1.1a5.5 5.5 0 0 0 0-7.8z"/>
                    </svg>
                    <span class="saved-count-badge" id="savedCount">0</span>
                </a>

                @auth
                    <!-- User & Tenant Navigation Dropdown -->
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button
                            type="button"
                            @click="open = !open"
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-semibold bg-white/10 hover:bg-white/20 text-white border border-white/20 transition cursor-pointer whitespace-nowrap"
                        >
                            <span class="w-6 h-6 rounded-full bg-[#f15a24]/25 text-[#ff9c73] font-bold text-[10px] flex items-center justify-center">
                                {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                            </span>
                            <span class="max-w-[100px] truncate hidden sm:inline">{{ auth()->user()->name }}</span>
                            <svg class="w-3.5 h-3.5 text-white/75" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div
                            x-show="open"
                            x-cloak
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            class="absolute right-0 mt-2 w-64 rounded-[20px] bg-[var(--surface)] shadow-2xl border border-[var(--line)] py-2 z-50 text-xs text-[var(--ink)]"
                        >
                            <div class="px-4 py-2.5 border-b border-[var(--line)]">
                                <div class="flex items-center justify-between">
                                    <p class="font-bold text-[var(--ink)] truncate">{{ auth()->user()->name }}</p>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[var(--accent-soft)] text-[var(--accent)]">
                                        Lvl {{ auth()->user()->verification_level }}
                                    </span>
                                </div>
                                <p class="text-[var(--muted)] font-mono text-[11px] mt-0.5">{{ auth()->user()->phone }}</p>
                            </div>

                            <!-- Calendar & Language Preferences Inside User Dropdown -->
                            <div class="px-4 py-3 border-b border-[var(--line)] bg-[var(--surface-2)]/60 space-y-2.5">
                                <div class="text-[10px] font-bold uppercase tracking-wider text-[var(--accent)]">{{ __('app.tagline') }}</div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-semibold text-[var(--muted)]">{{ __('Calendar') }}</span>
                                    <button
                                        type="button"
                                        @click="$store.preferences.toggleCalendar()"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[var(--surface)] hover:border-[var(--line-strong)] text-[var(--ink)] text-[10px] font-semibold border border-[var(--line)] transition cursor-pointer"
                                    >
                                        <span>📅</span>
                                        <span x-text="($store.preferences?.calendar ?? 'ethiopian') === 'ethiopian' ? 'ኢትዮጵያዊ ቀን (EC)' : 'Gregorian (GC)'">ኢትዮጵያዊ ቀን (EC)</span>
                                    </button>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-semibold text-[var(--muted)]">{{ __('Language') }}</span>
                                    <x-ere.language-switcher compact />
                                </div>
                            </div>

                            <div class="py-1">
                                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--ink)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-semibold transition">
                                    <span>📊</span> My Dashboard
                                </a>
                                <a href="{{ route('listings.create') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                                    <span>➕</span> Create Listing / Post Property
                                </a>
                                <a href="{{ route('messages.inbox') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                                    <span>💬</span> Messages &amp; Inquiries
                                </a>
                                <a href="{{ route('favorites.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                                    <span>⭐</span> Saved Favorites
                                </a>
                                <a href="{{ url('/dashboard?tab=stays') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                                    <span>🏨</span> My Stays &amp; Host Operations
                                </a>
                                <a href="{{ url('/dashboard?tab=purchases') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                                    <span>🛍️</span> My Purchases &amp; Bookings
                                </a>
                                <a href="{{ route('invoices.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                                    <span>🧾</span> My Invoices &amp; Receipts
                                </a>
                                <a href="{{ route('subscriptions.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                                    <span>👑</span> Membership &amp; Upgrades
                                </a>
                            </div>

                            @if(auth()->user()->isAgent() || auth()->user()->companies()->exists() || auth()->user()->hasRole('developer'))
                                <div class="border-t border-[var(--line)] my-1"></div>
                                <div class="px-4 py-1 text-[10px] uppercase font-bold text-[var(--muted)] tracking-wider">Enterprise &amp; Agency</div>

                                <a href="{{ route('crm.dashboard') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                                    <span>💼</span> Agent CRM &amp; Pipeline
                                </a>
                                <a href="{{ route('portfolio.dashboard') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                                    <span>🏢</span> Portfolio Dashboard
                                </a>
                                <a href="{{ route('portfolio.matrix') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                                    <span>🔲</span> Unit Inventory Matrix
                                </a>
                                <a href="{{ route('invoices.index') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                                    <span>🧾</span> Billing &amp; Invoices
                                </a>
                            @endif

                            @if(auth()->user()->isStaff())
                                <div class="border-t border-[var(--line)] my-1"></div>
                                <div class="px-4 py-1 text-[10px] uppercase font-bold text-[var(--accent)] tracking-wider">Administration</div>

                                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                                    <span>🏛️</span> Admin Center
                                </a>
                                <a href="{{ route('admin.moderation.index') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                                    <span>⚖️</span> Moderation Queue
                                </a>
                                <a href="{{ route('admin.security') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                                    <span>🛡️</span> Security &amp; Access
                                </a>
                                @if(auth()->user()?->hasPermission('payouts.policy.manage') || auth()->user()?->hasRole('super_admin'))
                                    <a href="{{ route('admin.settings.financial_security') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                                        <span>💳</span> Financial Security
                                    </a>
                                @endif
                                @if(auth()->user()?->hasRole('super_admin'))
                                    <a href="{{ route('admin.rbac.index') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                                        <span>🔐</span> Role &amp; Permission Workbench
                                    </a>
                                @endif
                                @if(auth()->user()?->hasRole('super_admin') || auth()->user()?->hasPermission('cma.view'))
                                    <a href="{{ route('admin.cma.index') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                                        <span>🎨</span> Content &amp; Themes (CMA)
                                    </a>
                                @endif
                                @if(auth()->user()?->hasRole('super_admin') || auth()->user()?->hasPermission('ai_providers.view'))
                                    <a href="{{ route('admin.settings.ai_providers') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                                        <span>🤖</span> AI Provider Engine
                                    </a>
                                @endif
                            @endif

                            <div class="border-t border-[var(--line)] my-1"></div>

                            <form method="POST" action="{{ url('/logout') }}">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2 text-left text-rose-600 hover:bg-rose-500/10 font-medium transition cursor-pointer">
                                    <span>🚪</span> {{ __('app.nav.logout') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <!-- Guest Login / Register Dropdown with Calendar & Language Switcher -->
                    <div class="relative hidden sm:block" x-data="{ authOpen: false }" @click.outside="authOpen = false">
                        <button
                            type="button"
                            @click="authOpen = !authOpen"
                            class="px-4 py-2 rounded-full border border-white/25 bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap"
                        >
                            <span>{{ __('app.nav.login') }}</span>
                            <svg class="w-3.5 h-3.5 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                        </button>

                        <div
                            x-show="authOpen"
                            x-cloak
                            x-transition:enter="transition ease-out duration-150"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-100"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            class="absolute right-0 mt-2 w-72 rounded-[20px] bg-[var(--surface)] shadow-2xl border border-[var(--line)] py-2 z-50 text-xs text-[var(--ink)]"
                        >
                            <div class="px-4 py-2.5 border-b border-[var(--line)]">
                                <span class="text-[10px] font-bold uppercase tracking-wider text-[var(--accent)] block">{{ __('app.tagline') }}</span>
                                <span class="text-[11px] text-[var(--muted)] block mt-0.5">{{ __('app.currency') }}</span>
                            </div>

                            <div class="py-1.5">
                                <a href="{{ url('/login') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--ink)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-semibold transition">
                                    <span>🔐</span>
                                    <span>{{ __('app.nav.login') }}</span>
                                </a>
                                <a href="{{ route('register') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                                    <span>✨</span>
                                    <span>{{ __('Create New Account') }}</span>
                                </a>
                            </div>

                            <div class="px-4 py-3 border-t border-[var(--line)] bg-[var(--surface-2)]/60 space-y-2.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-semibold text-[var(--muted)]">{{ __('Calendar') }}</span>
                                    <button
                                        type="button"
                                        @click="$store.preferences.toggleCalendar()"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[var(--surface)] hover:border-[var(--line-strong)] text-[var(--ink)] text-[10px] font-semibold border border-[var(--line)] transition cursor-pointer"
                                    >
                                        <span>📅</span>
                                        <span x-text="($store.preferences?.calendar ?? 'ethiopian') === 'ethiopian' ? 'ኢትዮጵያዊ ቀን (EC)' : 'Gregorian (GC)'">ኢትዮጵያዊ ቀን (EC)</span>
                                    </button>
                                </div>
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-[11px] font-semibold text-[var(--muted)]">{{ __('Language') }}</span>
                                    <x-ere.language-switcher compact />
                                </div>
                            </div>
                        </div>
                    </div>
                @endauth

                <button type="button" onclick="openModal('listModal')" class="viva-btn-orange px-5 py-2.5 rounded-full text-xs font-bold hidden sm:inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap">
                    + {{ __('app.nav.post_property') }}
                </button>

                <!-- Mobile Hamburger Menu Button -->
                <button
                    type="button"
                    @click="mobileMenuOpen = true"
                    class="icon-btn inline-flex lg:hidden"
                    aria-label="Open Platform Navigation Menu"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="M4 7h16M4 12h16M4 17h16"/>
                    </svg>
                </button>
            </div>
        </div>
    </header>

    <!-- Urbano Architectural Slide-Over Drawer Navigation (SRS Sections 124, 163 & 214) -->
    <div
        x-show="mobileMenuOpen"
        x-cloak
        class="fixed inset-0 z-50 overflow-hidden"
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
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"><path d="M6 18L18 6M6 6l12 12"/></svg>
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
                                    <span>👨‍💼</span>
                                    <span>{{ __('Licensed Agents & Brokers') }}</span>
                                    <span class="haven-pill text-[9px] uppercase py-0.5 px-2">Procl. 1357</span>
                                </div>
                                <span class="text-[var(--muted)]">→</span>
                            </a>
                            <a href="{{ route('companies.index') }}" class="p-3 rounded-[16px] bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] border border-[var(--line)] text-[var(--ink)] transition flex items-center justify-between col-span-2">
                                <div class="flex items-center gap-2">
                                    <span>🏢</span>
                                    <span>{{ __('Companies & Developers') }}</span>
                                    <span class="haven-pill-neutral text-[9px] uppercase py-0.5 px-2">Directory</span>
                                </div>
                                <span class="text-[var(--muted)]">→</span>
                            </a>
                        </div>
                    </div>

                    <!-- Enterprise & Portfolio Section -->
                    <div class="pt-6 space-y-3">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[var(--accent)]">Enterprise &amp; Operations</div>
                        <div class="space-y-1.5 text-xs">
                            <a href="{{ route('crm.dashboard') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[var(--surface-2)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <span>💼</span>
                                    <span>Agent CRM &amp; Pipeline</span>
                                </span>
                                <span class="text-[10px] text-[var(--muted)] font-mono">M20</span>
                            </a>
                            <a href="{{ route('portfolio.dashboard') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[var(--surface-2)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <span>🏢</span>
                                    <span>Enterprise Portfolio Dashboard</span>
                                </span>
                                <span class="text-[10px] text-[var(--muted)] font-mono">M29</span>
                            </a>
                            <a href="{{ route('portfolio.matrix') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[var(--surface-2)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <span>🔲</span>
                                    <span>Unit Inventory Matrix</span>
                                </span>
                                <span class="text-[10px] text-[var(--accent)] font-semibold">Live</span>
                            </a>
                            <a href="{{ route('maintenance.index') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[var(--surface-2)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <span>🔧</span>
                                    <span>Maintenance &amp; Work Orders</span>
                                </span>
                                <span class="text-[10px] text-[var(--muted)] font-mono">M28</span>
                            </a>
                            <a href="{{ route('invoices.index') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[var(--surface-2)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <span>🧾</span>
                                    <span>Invoicing, Tax &amp; ERCA Compliance</span>
                                </span>
                                <span class="text-[10px] text-[var(--muted)] font-mono">M30</span>
                            </a>
                            <a href="{{ route('leases.index') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[var(--surface-2)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <span>📜</span>
                                    <span>Lease Contracts &amp; Schedules</span>
                                </span>
                                <span class="text-[10px] text-[var(--muted)] font-mono">M26</span>
                            </a>
                        </div>
                    </div>

                    <!-- Administrative Intelligence & GIS Section -->
                    <div class="pt-6 space-y-3">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[var(--accent)]">National Administration (Modules 00–02)</div>
                        <div class="space-y-1.5 text-xs">
                            <a href="{{ route('admin.dashboard') }}" class="flex items-center justify-between p-2.5 rounded-[14px] bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] border border-[var(--line)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <span>🏛️</span>
                                    <span class="font-semibold">National Admin Intelligence Center</span>
                                </span>
                                <span class="text-[var(--muted)]">→</span>
                            </a>
                            <a href="{{ route('admin.languages') }}" class="flex items-center justify-between p-2.5 rounded-[14px] bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] border border-[var(--line)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <span>🌐</span>
                                    <span class="font-semibold">Database-Driven Language Catalog</span>
                                </span>
                                <span class="text-[10px] text-[var(--accent)] font-mono font-bold">M00</span>
                            </a>
                            <a href="{{ route('admin.locations') }}" class="flex items-center justify-between p-2.5 rounded-[14px] bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] border border-[var(--line)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <span>📍</span>
                                    <span class="font-semibold">Administrative Locations &amp; GIS</span>
                                </span>
                                <span class="text-[10px] text-[var(--accent)] font-mono font-bold">M02</span>
                            </a>
                            <a href="{{ route('admin.security') }}" class="flex items-center justify-between p-2.5 rounded-[14px] bg-[var(--surface-2)] hover:bg-[var(--accent-soft)] border border-[var(--line)] text-[var(--ink)] hover:text-[var(--accent)] transition">
                                <span class="flex items-center gap-2.5">
                                    <span>🛡️</span>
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
    <footer class="footer viva-footer {{ $isHomepage ? 'mt-0' : 'mt-12' }} text-xs">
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
                    <span class="px-3 py-1 rounded-full bg-white/10 text-white border border-white/15 font-semibold text-[11px]">
                        📅 @ethDate(now())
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

        function toggleSave(id, btn) {
            const numId = Number(id);
            const hasSvg = Boolean(btn && btn.querySelector('svg'));
            if (savedListings.has(numId)) {
                savedListings.delete(numId);
                if (btn) {
                    btn.classList.remove('saved', 'active');
                    if (!hasSvg) btn.innerHTML = '♡';
                }
                toast('Removed from your saved places');
            } else {
                savedListings.add(numId);
                if (btn) {
                    btn.classList.add('saved', 'active');
                    if (!hasSvg) btn.innerHTML = '♥';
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
                            <div class="card-place">⌖ ${data.location || 'Addis Ababa'} · ${data.type || 'Property'}</div>
                        </div>
                        <div class="detail-price">${formattedPrice} <span class="period">${data.period || ''}</span></div>
                    </div>
                    <div class="detail-stats">
                        ${data.size ? `<span>${data.size} m²</span>` : ''}
                        ${data.beds ? `<span>${data.beds} bedrooms</span>` : ''}
                        ${data.baths ? `<span>${data.baths} bathrooms</span>` : ''}
                        <span>${data.verified ? '✓ Verified advertiser' : 'Proclamation 1357/2024'}</span>
                    </div>
                    <div class="detail-columns">
                        <div>
                            <h3>About this place</h3>
                            <p>${data.desc || @js('A premium verified Ethiopian property registered on ' . $cmaBrand['site_title'] . '.')}</p>
                            <h3>Property highlights</h3>
                            <div class="amenities">
                                <span>✓ Natural light</span>
                                <span>✓ Practical layout</span>
                                <span>✓ Verified title & escrow</span>
                                <span>✓ Certified advertiser</span>
                            </div>
                            <h3>Location</h3>
                            <p>${data.location || 'Addis Ababa, Ethiopia'}. Cadastral GIS verified.</p>
                        </div>
                        <aside class="enquiry">
                            <b>Could this be the one?</b>
                            <p>Send the advertiser a message or arrange a viewing.</p>
                            <a href="${data.url || '#'}" class="btn">View full property ↗</a>
                            <button type="button" class="btn ghost mt-2" onclick="closeDetail();openModal('viewingModal')">Arrange a viewing</button>
                            <button type="button" class="btn ghost mt-2" onclick="toggleSave(${data.id});this.textContent = savedListings.has(${Number(data.id)}) ? '♥ Saved' : '♡ Save this place'">
                                ${isSaved ? '♥ Saved' : '♡ Save this place'}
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
