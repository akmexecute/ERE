<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'EthioProperty — National Real Estate Marketplace & Stays' }}</title>
    {{ $meta ?? '' }}

    <!-- Preconnect & Apple-inspired typography: DM Sans, Instrument Serif, Hanken Grotesk, Noto Sans Ethiopic -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..700&family=Hanken+Grotesk:ital,wght@0,300..800;1,300..800&family=Instrument+Serif:ital@0;1&family=Noto+Sans+Ethiopic:wght@400..700&display=swap" rel="stylesheet">

    <!-- Anti-FOUC theme detector (defaults cleanly to daylight #f5f5f7 Apple aesthetic) -->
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
        body {
            font-family: -apple-system, BlinkMacSystemFont, "SF Pro Display", "SF Pro Text", "DM Sans", "Hanken Grotesk", "Noto Sans Ethiopic", system-ui, sans-serif;
            line-height: 1.6;
            letter-spacing: -0.015em;
        }
        [x-cloak] { display: none !important; }
    </style>

    @php
        $cmaThemeManager = app(\App\Domains\CMA\Services\CmaThemeManager::class);
        $previewToken = request()->query('preview_theme');
        $cmaActiveTheme = $previewToken ? $cmaThemeManager->getPreviewTheme((string) $previewToken) : $cmaThemeManager->getActiveGlobalTheme();

        $cmaNavHeader = \Illuminate\Support\Facades\Schema::hasTable('cma_navigations')
            ? \App\Domains\CMA\Models\CmaNavigation::query()->where('location', 'header')->where('is_enabled', true)->orderBy('order_index')->get()
            : collect();
        $cmaNavFooterCol2 = \Illuminate\Support\Facades\Schema::hasTable('cma_navigations')
            ? \App\Domains\CMA\Models\CmaNavigation::query()->where('location', 'footer_col2')->where('is_enabled', true)->orderBy('order_index')->get()
            : collect();
        $cmaNavFooterCol3 = \Illuminate\Support\Facades\Schema::hasTable('cma_navigations')
            ? \App\Domains\CMA\Models\CmaNavigation::query()->where('location', 'footer_col3')->where('is_enabled', true)->orderBy('order_index')->get()
            : collect();
        $cmaNavFooterCol4 = \Illuminate\Support\Facades\Schema::hasTable('cma_navigations')
            ? \App\Domains\CMA\Models\CmaNavigation::query()->where('location', 'footer_col4')->where('is_enabled', true)->orderBy('order_index')->get()
            : collect();
    @endphp
    @if($cmaActiveTheme)
        <style id="cma-dynamic-theme">
            {!! $cmaThemeManager->renderCssCustomProperties($cmaActiveTheme) !!}
        </style>
    @endif

    <script>
        window.MAP_CONFIG = {
            satelliteUrl: @js(config('services.maps.satellite_url')),
            satelliteAttribution: @js(config('services.maps.satellite_attribution'))
        };
    </script>
</head>
<body class="min-h-full bg-[#f5f5f7] text-[#1d1d1f] flex flex-col antialiased selection:bg-[#dce8e2] selection:text-[#315c50] transition-colors duration-200 {{ request()->is('/') ? 'is-homepage' : '' }}" x-data="{ mobileMenuOpen: false }">

    <!-- Top Utility Bar: Language (en / am / om) + Ethiopian Calendar Toggle + Currency + Theme Toggle -->
    <div class="ere-utility-bar bg-[#f5f5f7] text-[#6e6e73] text-xs border-b border-[#e7e7ea]">
        <div class="wrap py-2 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center gap-1.5 text-[#315c50] font-semibold">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#315c50]"></span>
                    {{ __('app.tagline') }}
                </span>
                <span class="hidden sm:inline text-[#d8d8dc]">|</span>
                <span class="hidden sm:inline text-[#6e6e73]">{{ __('app.currency') }}</span>
            </div>

            <div class="flex items-center gap-2 sm:gap-2.5 flex-wrap">
                <!-- Theme Mode Toggle (Light Apple default / Dark option) -->
                <button
                    type="button"
                    @click="$store.theme.toggle()"
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white hover:bg-[#dce8e2]/50 text-[#1d1d1f] text-[11px] font-medium border border-[#e7e7ea] transition cursor-pointer"
                    aria-label="Toggle color theme"
                >
                    <span x-show="($store.theme?.mode ?? 'light') === 'dark'" x-cloak class="text-[11px]">☀️ Light</span>
                    <span x-show="($store.theme?.mode ?? 'light') === 'light'" class="text-[11px]">🌙 Dark</span>
                </button>

                <!-- Ethiopian vs Gregorian Calendar Toggle -->
                <button
                    type="button"
                    @click="$store.preferences.toggleCalendar()"
                    class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white hover:bg-[#dce8e2]/50 text-[#1d1d1f] text-[11px] font-medium border border-[#e7e7ea] transition cursor-pointer"
                >
                    <span>📅</span>
                    <span x-text="($store.preferences?.calendar ?? 'ethiopian') === 'ethiopian' ? 'ኢትዮጵያዊ ቀን (EC)' : 'Gregorian (GC)'">ኢትዮጵያዊ ቀን (EC)</span>
                </button>

                <!-- Trilingual Switcher -->
                <div class="inline-flex items-center rounded-full bg-white p-0.5 border border-[#e7e7ea]">
                    @foreach(['en' => 'English', 'am' => 'አማርኛ', 'om' => 'Afaan Oromo'] as $code => $label)
                        <a
                            href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}"
                            class="px-2.5 py-0.5 rounded-full text-[11px] font-medium transition {{ app()->getLocale() === $code ? 'bg-[#dce8e2] text-[#315c50] font-bold' : 'text-[#6e6e73] hover:text-[#1d1d1f]' }}"
                        >
                            {{ $label }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Primary Marketplace Navigation (Apple-Inspired Frosted Sticky Topbar) -->
    <header class="topbar sticky top-0 z-40">
        <div class="wrap nav">
            <div class="flex items-center gap-8">
                <a href="{{ url('/') }}" class="brand" title="EthioProperty">
                    <span class="brand-mark">E</span>
                    <span>ere</span>
                </a>

                <nav class="hidden lg:flex items-center gap-7 navlinks" id="navlinks">
                    @if($cmaNavHeader->isNotEmpty())
                        @foreach($cmaNavHeader as $navItem)
                            <a
                                href="{{ url($navItem->url) }}"
                                target="{{ $navItem->target }}"
                                class="hover:text-ere-text transition inline-flex items-center gap-1.5 py-1"
                            >
                                <span>{{ $navItem->localizedLabel() }}</span>
                                @if($navItem->badge_text)
                                    <span class="text-[9px] uppercase px-2 py-0.5 rounded-full font-bold {{ $navItem->badge_variant === 'primary' ? 'bg-[#dce8e2] text-[#315c50]' : 'bg-[#f5f5f7] text-[#1d1d1f] border border-ere-border' }}">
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
                            class="hover:text-ere-text transition inline-flex items-center gap-1 py-1"
                            data-testid="nav-calculators-btn"
                        >
                            <span>Calculators &amp; AI</span>
                            <svg class="w-3.5 h-3.5 text-ere-muted" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                            </svg>
                        </button>
                        <div
                            x-show="calcOpen"
                            x-cloak
                            class="absolute top-full left-0 mt-2 w-64 bg-white rounded-[18px] shadow-2xl border border-ere-border py-2 z-50 text-xs text-ere-text"
                        >
                            <a href="{{ route('calculators.mortgage') }}" class="flex items-center gap-2.5 px-4 py-2 hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition" data-testid="link-nav-mortgage">
                                <span>🏦</span> Mortgage Calculator
                            </a>
                            <a href="{{ route('calculators.investment-yield') }}" class="flex items-center gap-2.5 px-4 py-2 hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition" data-testid="link-nav-yield">
                                <span>📊</span> Investment Yield &amp; NOI
                            </a>
                            <a href="{{ route('valuation.calculator') }}" class="flex items-center gap-2.5 px-4 py-2 hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition" data-testid="link-nav-avm">
                                <span>🏷️</span> Automated Valuation (AVM)
                            </a>
                            <a href="{{ route('recommendations.index') }}" class="flex items-center gap-2.5 px-4 py-2 hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition" data-testid="link-nav-recommendations">
                                <span>🤖</span> AI Recommendations
                            </a>
                            <a href="{{ route('portfolio.investor.index') }}" class="flex items-center gap-2.5 px-4 py-2 hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition border-t border-ere-border" data-testid="link-nav-investor-portfolio">
                                <span>💼</span> Investor Portfolio
                            </a>
                        </div>
                    </div>
                </nav>
            </div>

            <div class="navright">
                <a href="{{ route('favorites.index') }}" class="savedBtn" id="globalSavedBtn">
                    {{ __('Saved') }} <span id="savedCount">0</span>
                </a>

                <button type="button" onclick="openModal('listModal')" class="btn small hidden sm:inline-flex">
                    + {{ __('app.nav.post_property') }}
                </button>

                @auth
                    <!-- User & Tenant Navigation Dropdown -->
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button
                            type="button"
                            @click="open = !open"
                            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-medium bg-white text-[#1d1d1f] hover:bg-[#dce8e2]/40 transition border border-[#e7e7ea]"
                        >
                            <span class="w-6 h-6 rounded-full bg-[#dce8e2] text-[#315c50] font-bold text-[10px] flex items-center justify-center">
                                {{ strtoupper(substr(auth()->user()->name, 0, 2)) }}
                            </span>
                            <span class="max-w-[100px] truncate hidden sm:inline">{{ auth()->user()->name }}</span>
                            <svg class="w-3.5 h-3.5 text-[#6e6e73]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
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
                            class="absolute right-0 mt-2 w-64 rounded-[20px] bg-white shadow-2xl border border-[#e7e7ea] py-2 z-50 text-xs text-[#1d1d1f]"
                        >
                            <div class="px-4 py-2.5 border-b border-[#e7e7ea]">
                                <div class="flex items-center justify-between">
                                    <p class="font-bold text-[#1d1d1f] truncate">{{ auth()->user()->name }}</p>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50]">
                                        Lvl {{ auth()->user()->verification_level }}
                                    </span>
                                </div>
                                <p class="text-[#6e6e73] font-mono text-[11px] mt-0.5">{{ auth()->user()->phone }}</p>
                            </div>

                            <div class="py-1">
                                <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-4 py-2 text-[#1d1d1f] hover:bg-[#f5f5f7] hover:text-[#315c50] font-semibold transition">
                                    <span>📊</span> My Dashboard
                                </a>
                                <a href="{{ route('listings.create') }}" class="flex items-center gap-2.5 px-4 py-2 text-[#6e6e73] hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition">
                                    <span>➕</span> Create Listing / Post Property
                                </a>
                                <a href="{{ route('messages.inbox') }}" class="flex items-center gap-2.5 px-4 py-2 text-[#6e6e73] hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition">
                                    <span>💬</span> Messages &amp; Inquiries
                                </a>
                                <a href="{{ route('favorites.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-[#6e6e73] hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition">
                                    <span>⭐</span> Saved Favorites
                                </a>
                                <a href="{{ url('/dashboard?tab=stays') }}" class="flex items-center gap-2.5 px-4 py-2 text-[#6e6e73] hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition">
                                    <span>🏨</span> My Stays &amp; Host Operations
                                </a>
                                <a href="{{ url('/dashboard?tab=purchases') }}" class="flex items-center gap-2.5 px-4 py-2 text-[#6e6e73] hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition">
                                    <span>🛍️</span> My Purchases &amp; Bookings
                                </a>
                                <a href="{{ route('subscriptions.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-[#6e6e73] hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition">
                                    <span>👑</span> Membership &amp; Upgrades
                                </a>
                            </div>

                            @if(auth()->user()->isAgent() || auth()->user()->companies()->exists() || auth()->user()->hasRole('developer'))
                                <div class="border-t border-[#e7e7ea] my-1"></div>
                                <div class="px-4 py-1 text-[10px] uppercase font-bold text-[#6e6e73] tracking-wider">Enterprise &amp; Agency</div>

                                <a href="{{ route('crm.dashboard') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[#6e6e73] hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition">
                                    <span>💼</span> Agent CRM &amp; Pipeline
                                </a>
                                <a href="{{ route('portfolio.dashboard') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[#6e6e73] hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition">
                                    <span>🏢</span> Portfolio Dashboard
                                </a>
                                <a href="{{ route('portfolio.matrix') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[#6e6e73] hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition">
                                    <span>🔲</span> Unit Inventory Matrix
                                </a>
                                <a href="{{ route('invoices.index') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[#6e6e73] hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition">
                                    <span>🧾</span> Billing &amp; Invoices
                                </a>
                            @endif

                            @if(auth()->user()->isStaff())
                                <div class="border-t border-[#e7e7ea] my-1"></div>
                                <div class="px-4 py-1 text-[10px] uppercase font-bold text-[#315c50] tracking-wider">Administration</div>

                                <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[#6e6e73] hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition">
                                    <span>🏛️</span> Admin Center
                                </a>
                                <a href="{{ route('admin.moderation.index') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[#6e6e73] hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition">
                                    <span>⚖️</span> Moderation Queue
                                </a>
                                <a href="{{ route('admin.security') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[#6e6e73] hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition">
                                    <span>🛡️</span> Security &amp; Access
                                </a>
                                @if(auth()->user()?->hasPermission('payouts.policy.manage') || auth()->user()?->hasRole('super_admin'))
                                    <a href="{{ route('admin.settings.financial_security') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[#6e6e73] hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition">
                                        <span>💳</span> Financial Security
                                    </a>
                                @endif
                                @if(auth()->user()?->hasRole('super_admin'))
                                    <a href="{{ route('admin.rbac.index') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[#6e6e73] hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition">
                                        <span>🔐</span> Role &amp; Permission Workbench
                                    </a>
                                @endif
                                @if(auth()->user()?->hasRole('super_admin') || auth()->user()?->hasPermission('cma.view'))
                                    <a href="{{ route('admin.cma.index') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[#6e6e73] hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition">
                                        <span>🎨</span> Content &amp; Themes (CMA)
                                    </a>
                                @endif
                                @if(auth()->user()?->hasRole('super_admin') || auth()->user()?->hasPermission('ai_providers.view'))
                                    <a href="{{ route('admin.settings.ai_providers') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[#6e6e73] hover:bg-[#f5f5f7] hover:text-[#315c50] font-medium transition">
                                        <span>🤖</span> AI Provider Engine
                                    </a>
                                @endif
                            @endif

                            <div class="border-t border-[#e7e7ea] my-1"></div>

                            <form method="POST" action="{{ url('/logout') }}">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2 text-left text-rose-600 hover:bg-rose-50 font-medium transition">
                                    <span>🚪</span> {{ __('app.nav.logout') }}
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <a href="{{ url('/login') }}" class="btn small">
                        {{ __('app.nav.login') }}
                    </a>
                @endauth

                <!-- Mobile Hamburger Menu Button -->
                <button
                    type="button"
                    @click="mobileMenuOpen = true"
                    class="menuBtn inline-flex lg:hidden items-center justify-center p-2 rounded-full hover:bg-black/5 transition text-lg"
                    aria-label="Open Platform Navigation Menu"
                >
                    ☰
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
        <!-- Backdrop Blur -->
        <div
            x-show="mobileMenuOpen"
            x-transition:enter="ease-out duration-300"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="ease-in duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
            @click="mobileMenuOpen = false"
            class="fixed inset-0 bg-[#1d1d1f]/45 backdrop-blur-sm transition-opacity"
        ></div>

        <div class="fixed inset-y-0 right-0 max-w-full flex pl-10">
            <div
                x-show="mobileMenuOpen"
                x-transition:enter="transform transition ease-in-out duration-300"
                x-transition:enter-start="translate-x-full"
                x-transition:enter-end="translate-x-0"
                x-transition:leave="transform transition ease-in-out duration-300"
                x-transition:leave-start="translate-x-0"
                x-transition:leave-end="translate-x-full"
                class="w-screen max-w-md bg-white text-[#1d1d1f] border-l border-[#e7e7ea] shadow-2xl flex flex-col justify-between"
            >
                <!-- Drawer Header -->
                <div class="p-6 border-b border-[#e7e7ea] flex items-center justify-between bg-[#f5f5f7]/60">
                    <div>
                        <div class="flex items-center gap-2 text-[11px] font-bold uppercase tracking-wider text-[#315c50]">
                            <span>ERE Marketplace</span>
                            <span class="text-[#d8d8dc]">/</span>
                            <span>Platform Explorer</span>
                        </div>
                        <div class="flex items-center gap-2.5 mt-1.5">
                            <span class="brand-mark">E</span>
                            <h2 class="text-xl font-bold tracking-tight text-[#1d1d1f]">ere · EthioProperty</h2>
                        </div>
                    </div>

                    <button
                        type="button"
                        @click="mobileMenuOpen = false"
                        class="p-2 rounded-full bg-white hover:bg-[#dce8e2]/50 text-[#1d1d1f] border border-[#e7e7ea] transition"
                        aria-label="Close Menu"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <!-- Drawer Content Scrollable Area -->
                <div class="flex-1 overflow-y-auto p-6 space-y-6 text-sm divide-y divide-[#e7e7ea]">
                    <!-- Marketplace & Listings Section -->
                    <div class="space-y-3">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#315c50]">Marketplace &amp; Discovery</div>
                        <div class="grid grid-cols-2 gap-2.5 text-xs font-medium">
                            <a href="{{ url('/search?mode=BUY') }}" class="p-3 rounded-[14px] bg-[#f5f5f7] hover:bg-[#dce8e2]/60 border border-[#e7e7ea] text-[#1d1d1f] hover:text-[#315c50] transition flex items-center justify-between">
                                <span>{{ __('app.nav.buy') }}</span>
                                <span class="text-[#6e6e73]">→</span>
                            </a>
                            <a href="{{ url('/search?mode=RENT') }}" class="p-3 rounded-[14px] bg-[#f5f5f7] hover:bg-[#dce8e2]/60 border border-[#e7e7ea] text-[#1d1d1f] hover:text-[#315c50] transition flex items-center justify-between">
                                <span>{{ __('app.nav.rent') }}</span>
                                <span class="text-[#6e6e73]">→</span>
                            </a>
                            <a href="{{ url('/search?mode=LEASE') }}" class="p-3 rounded-[14px] bg-[#f5f5f7] hover:bg-[#dce8e2]/60 border border-[#e7e7ea] text-[#1d1d1f] hover:text-[#315c50] transition flex items-center justify-between">
                                <span>{{ __('app.nav.lease') }}</span>
                                <span class="text-[#6e6e73]">→</span>
                            </a>
                            <a href="{{ url('/search?category=land') }}" class="p-3 rounded-[14px] bg-[#f5f5f7] hover:bg-[#dce8e2]/60 border border-[#e7e7ea] text-[#1d1d1f] hover:text-[#315c50] transition flex items-center justify-between">
                                <span>{{ __('app.nav.land') }}</span>
                                <span class="text-[#6e6e73]">→</span>
                            </a>
                            <a href="{{ route('stays.index') }}" class="p-3 rounded-[14px] bg-[#f5f5f7] hover:bg-[#dce8e2]/60 border border-[#e7e7ea] text-[#1d1d1f] transition flex items-center justify-between col-span-2">
                                <div class="flex items-center gap-2">
                                    <span>{{ __('app.nav.stay') }}</span>
                                    <span class="text-[9px] uppercase px-2 py-0.5 rounded-full bg-[#dce8e2] text-[#315c50] font-bold">Verified Stays</span>
                                </div>
                                <span class="text-[#6e6e73]">→</span>
                            </a>
                            <a href="{{ url('/projects/bole-tower-residences') }}" class="p-3 rounded-[14px] bg-[#f5f5f7] hover:bg-[#dce8e2]/60 border border-[#e7e7ea] text-[#1d1d1f] transition flex items-center justify-between col-span-2">
                                <div class="flex items-center gap-2">
                                    <span>{{ __('app.nav.developments') }}</span>
                                    <span class="text-[9px] uppercase px-2 py-0.5 rounded-full bg-[#ece8df] text-[#1d1d1f] font-bold">New Projects</span>
                                </div>
                                <span class="text-[#6e6e73]">→</span>
                            </a>
                            <a href="{{ route('agents.index') }}" class="p-3 rounded-[14px] bg-[#f5f5f7] hover:bg-[#dce8e2]/60 border border-[#e7e7ea] text-[#1d1d1f] transition flex items-center justify-between col-span-2">
                                <div class="flex items-center gap-2">
                                    <span>👨‍💼</span>
                                    <span>{{ __('Licensed Agents & Brokers') }}</span>
                                    <span class="text-[9px] uppercase px-2 py-0.5 rounded-full bg-[#dce8e2] text-[#315c50] font-bold">Procl. 1357</span>
                                </div>
                                <span class="text-[#6e6e73]">→</span>
                            </a>
                            <a href="{{ route('companies.index') }}" class="p-3 rounded-[14px] bg-[#f5f5f7] hover:bg-[#dce8e2]/60 border border-[#e7e7ea] text-[#1d1d1f] transition flex items-center justify-between col-span-2">
                                <div class="flex items-center gap-2">
                                    <span>🏢</span>
                                    <span>{{ __('Companies & Developers') }}</span>
                                    <span class="text-[9px] uppercase px-2 py-0.5 rounded-full bg-white text-[#6e6e73] border border-[#e7e7ea] font-bold">Directory</span>
                                </div>
                                <span class="text-[#6e6e73]">→</span>
                            </a>
                        </div>
                    </div>

                    <!-- Enterprise & Portfolio Section -->
                    <div class="pt-6 space-y-3">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#315c50]">Enterprise &amp; Operations</div>
                        <div class="space-y-1.5 text-xs">
                            <a href="{{ route('crm.dashboard') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[#f5f5f7] text-[#1d1d1f] hover:text-[#315c50] transition">
                                <span class="flex items-center gap-2.5">
                                    <span>💼</span>
                                    <span>Agent CRM &amp; Pipeline</span>
                                </span>
                                <span class="text-[10px] text-[#6e6e73] font-mono">M20</span>
                            </a>
                            <a href="{{ route('portfolio.dashboard') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[#f5f5f7] text-[#1d1d1f] hover:text-[#315c50] transition">
                                <span class="flex items-center gap-2.5">
                                    <span>🏢</span>
                                    <span>Enterprise Portfolio Dashboard</span>
                                </span>
                                <span class="text-[10px] text-[#6e6e73] font-mono">M29</span>
                            </a>
                            <a href="{{ route('portfolio.matrix') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[#f5f5f7] text-[#1d1d1f] hover:text-[#315c50] transition">
                                <span class="flex items-center gap-2.5">
                                    <span>🔲</span>
                                    <span>Unit Inventory Matrix</span>
                                </span>
                                <span class="text-[10px] text-[#315c50] font-semibold">Live</span>
                            </a>
                            <a href="{{ route('maintenance.index') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[#f5f5f7] text-[#1d1d1f] hover:text-[#315c50] transition">
                                <span class="flex items-center gap-2.5">
                                    <span>🔧</span>
                                    <span>Maintenance &amp; Work Orders</span>
                                </span>
                                <span class="text-[10px] text-[#6e6e73] font-mono">M28</span>
                            </a>
                            <a href="{{ route('invoices.index') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[#f5f5f7] text-[#1d1d1f] hover:text-[#315c50] transition">
                                <span class="flex items-center gap-2.5">
                                    <span>🧾</span>
                                    <span>Invoicing, Tax &amp; ERCA Compliance</span>
                                </span>
                                <span class="text-[10px] text-[#6e6e73] font-mono">M30</span>
                            </a>
                            <a href="{{ route('leases.index') }}" class="flex items-center justify-between p-2.5 rounded-[14px] hover:bg-[#f5f5f7] text-[#1d1d1f] hover:text-[#315c50] transition">
                                <span class="flex items-center gap-2.5">
                                    <span>📜</span>
                                    <span>Lease Contracts &amp; Schedules</span>
                                </span>
                                <span class="text-[10px] text-[#6e6e73] font-mono">M26</span>
                            </a>
                        </div>
                    </div>

                    <!-- Administrative Intelligence & GIS Section -->
                    <div class="pt-6 space-y-3">
                        <div class="text-[11px] font-bold uppercase tracking-wider text-[#315c50]">National Administration (Modules 00–02)</div>
                        <div class="space-y-1.5 text-xs">
                            <a href="{{ route('admin.dashboard') }}" class="flex items-center justify-between p-2.5 rounded-[14px] bg-[#f5f5f7] hover:bg-[#dce8e2]/60 border border-[#e7e7ea] text-[#1d1d1f] hover:text-[#315c50] transition">
                                <span class="flex items-center gap-2.5">
                                    <span>🏛️</span>
                                    <span class="font-semibold">National Admin Intelligence Center</span>
                                </span>
                                <span class="text-[#6e6e73]">→</span>
                            </a>
                            <a href="{{ route('admin.languages') }}" class="flex items-center justify-between p-2.5 rounded-[14px] bg-[#f5f5f7] hover:bg-[#dce8e2]/60 border border-[#e7e7ea] text-[#1d1d1f] hover:text-[#315c50] transition">
                                <span class="flex items-center gap-2.5">
                                    <span>🌐</span>
                                    <span class="font-semibold">Database-Driven Language Catalog</span>
                                </span>
                                <span class="text-[10px] text-[#315c50] font-mono font-bold">M00</span>
                            </a>
                            <a href="{{ route('admin.locations') }}" class="flex items-center justify-between p-2.5 rounded-[14px] bg-[#f5f5f7] hover:bg-[#dce8e2]/60 border border-[#e7e7ea] text-[#1d1d1f] hover:text-[#315c50] transition">
                                <span class="flex items-center gap-2.5">
                                    <span>📍</span>
                                    <span class="font-semibold">Administrative Locations &amp; GIS</span>
                                </span>
                                <span class="text-[10px] text-[#315c50] font-mono font-bold">M02</span>
                            </a>
                            <a href="{{ route('admin.security') }}" class="flex items-center justify-between p-2.5 rounded-[14px] bg-[#f5f5f7] hover:bg-[#dce8e2]/60 border border-[#e7e7ea] text-[#1d1d1f] hover:text-[#315c50] transition">
                                <span class="flex items-center gap-2.5">
                                    <span>🛡️</span>
                                    <span class="font-semibold">Account Security &amp; Access Watchdog</span>
                                </span>
                                <span class="text-[10px] text-[#315c50] font-mono font-bold">M01</span>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Drawer Footer: Quick Concierge & Localization -->
                <div class="p-6 border-t border-[#e7e7ea] bg-[#f5f5f7] space-y-4">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-[#6e6e73]">Active Localization:</span>
                        <div class="flex items-center gap-1">
                            @foreach(['en' => 'EN', 'am' => 'አማ', 'om' => 'OM'] as $code => $lbl)
                                <a
                                    href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}"
                                    class="px-2.5 py-1 rounded-full text-[11px] font-bold transition {{ app()->getLocale() === $code ? 'bg-[#dce8e2] text-[#315c50]' : 'bg-white text-[#6e6e73] border border-[#e7e7ea] hover:text-[#1d1d1f]' }}"
                                >
                                    {{ $lbl }}
                                </a>
                            @endforeach
                        </div>
                    </div>

                    <a
                        href="{{ url('/listings/create') }}"
                        class="btn w-full justify-center text-center"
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

    <!-- Apple-Inspired Full-Width Minimal Footer -->
    <footer class="footer mt-16 text-xs">
        <div class="wrap">
            <div class="grid grid-cols-1 md:grid-cols-4 gap-8 pb-10 border-b border-[#e7e7ea]">
                <!-- Col 1: Brand & National Context -->
                <div class="space-y-3">
                    <a href="{{ url('/') }}" class="brand inline-flex">
                        <span class="brand-mark">E</span>
                        <span>ere</span>
                    </a>
                    <p class="text-[#6e6e73] leading-relaxed text-xs">
                        The National Ethiopian Real Estate Marketplace and Enterprise Property Management Platform. Built for certified brokerages, institutional owners, diaspora investors, and residents.
                    </p>
                    <div class="flex items-center gap-2 text-[11px] text-[#315c50] font-semibold">
                        <span class="w-1.5 h-1.5 rounded-full bg-[#315c50]"></span>
                        <span>PostGIS &amp; Ethiopian Geocoding Engine</span>
                    </div>
                </div>

                <!-- Col 2: Marketplace Discovery -->
                <div class="space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#1d1d1f]">Marketplace Discovery</h3>
                    <ul class="space-y-2 text-[#6e6e73]">
                        @if($cmaNavFooterCol2->isNotEmpty())
                            @foreach($cmaNavFooterCol2 as $fItem)
                                <li>
                                    <a href="{{ url($fItem->url) }}" target="{{ $fItem->target }}" class="hover:text-[#315c50] transition">
                                        {{ $fItem->localizedLabel() }}
                                    </a>
                                </li>
                            @endforeach
                        @else
                            <li><a href="{{ url('/search?mode=BUY') }}" class="hover:text-[#315c50] transition">Residential &amp; Commercial Sale</a></li>
                            <li><a href="{{ url('/search?mode=RENT') }}" class="hover:text-[#315c50] transition">Long-Term Rentals</a></li>
                            <li><a href="{{ url('/search?mode=LEASE') }}" class="hover:text-[#315c50] transition">Commercial &amp; Industrial Leases</a></li>
                            <li><a href="{{ url('/search?category=land') }}" class="hover:text-[#315c50] transition">Agricultural &amp; Urban Land</a></li>
                            <li><a href="{{ route('stays.index') }}" class="hover:text-[#315c50] transition">Luxury Short-Term Stays</a></li>
                            <li><a href="{{ route('agents.index') }}" class="hover:text-[#315c50] transition">Licensed Agents (Procl. 1357/2024)</a></li>
                            <li><a href="{{ route('companies.index') }}" class="hover:text-[#315c50] transition">Real Estate Companies &amp; Developers</a></li>
                        @endif
                    </ul>
                </div>

                <!-- Col 3: Operations & Portfolios -->
                <div class="space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#1d1d1f]">Financial Tools &amp; Portfolios</h3>
                    <ul class="space-y-2 text-[#6e6e73]">
                        @if($cmaNavFooterCol3->isNotEmpty())
                            @foreach($cmaNavFooterCol3 as $fItem)
                                <li>
                                    <a href="{{ url($fItem->url) }}" target="{{ $fItem->target }}" class="hover:text-[#315c50] transition">
                                        {{ $fItem->localizedLabel() }}
                                    </a>
                                </li>
                            @endforeach
                        @else
                            <li><a href="{{ route('portfolio.investor.index') }}" class="hover:text-[#315c50] transition font-semibold text-[#1d1d1f]">💼 Investor Portfolio Dashboard</a></li>
                            <li><a href="{{ route('calculators.mortgage') }}" class="hover:text-[#315c50] transition">Mortgage Amortization Calculator</a></li>
                            <li><a href="{{ route('calculators.investment-yield') }}" class="hover:text-[#315c50] transition">Investment Yield &amp; NOI Calculator</a></li>
                            <li><a href="{{ route('valuation.calculator') }}" class="hover:text-[#315c50] transition">Automated Valuation Model (AVM)</a></li>
                            <li><a href="{{ route('portfolio.dashboard') }}" class="hover:text-[#315c50] transition">Enterprise Portfolio Dashboard</a></li>
                            <li><a href="{{ route('portfolio.matrix') }}" class="hover:text-[#315c50] transition">Unit Inventory Matrix</a></li>
                            <li><a href="{{ route('invoices.index') }}" class="hover:text-[#315c50] transition">Tax Invoicing &amp; VAT/TOT Compliance</a></li>
                        @endif
                    </ul>
                </div>

                <!-- Col 4: National Admin & GIS -->
                <div class="space-y-3">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-[#1d1d1f]">Administration &amp; Trust</h3>
                    <ul class="space-y-2 text-[#6e6e73]">
                        @if($cmaNavFooterCol4->isNotEmpty())
                            @foreach($cmaNavFooterCol4 as $fItem)
                                <li>
                                    <a href="{{ url($fItem->url) }}" target="{{ $fItem->target }}" class="hover:text-[#315c50] transition">
                                        {{ $fItem->localizedLabel() }}
                                    </a>
                                </li>
                            @endforeach
                        @else
                            <li><a href="{{ route('admin.dashboard') }}" class="hover:text-[#315c50] transition">National Admin Center</a></li>
                            <li><a href="{{ route('admin.languages') }}" class="hover:text-[#315c50] transition">Language Management (Module 00)</a></li>
                            <li><a href="{{ route('admin.security') }}" class="hover:text-[#315c50] transition">Security &amp; OTP Watchdog (Module 01)</a></li>
                            <li><a href="{{ route('admin.locations') }}" class="hover:text-[#315c50] transition">8-Level Location Hierarchy (Module 02)</a></li>
                        @endif
                    </ul>
                </div>
            </div>

            <div class="pt-6 flex flex-wrap items-center justify-between gap-4 text-[#6e6e73] text-[11px]">
                <div class="flex items-center gap-3">
                    <span>&copy; {{ date('Y') }} EthioProperty (ERE). All rights reserved.</span>
                    <span>•</span>
                    <span>Addis Ababa, Bole Sub-City, Ethiopia</span>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-3 py-1 rounded-full bg-[#f5f5f7] text-[#315c50] border border-[#e7e7ea] font-semibold">
                        📅 @ethDate(now())
                    </span>
                    <span class="px-3 py-1 rounded-full bg-[#f5f5f7] text-[#6e6e73] border border-[#e7e7ea]">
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

    <!-- Apple-Inspired Property Quick Detail Sheet Overlay -->
    <div class="detail-overlay" id="detailModal" onclick="if(event.target===this)closeDetail()">
        <div class="detail-sheet">
            <button class="close" onclick="closeDetail()" aria-label="Close">×</button>
            <div id="detailBody"></div>
        </div>
    </div>

    <!-- Quick Listing Modal -->
    <div class="modal-overlay" id="listModal" onclick="if(event.target===this)closeModal('listModal')">
        <div class="modal-card">
            <button class="close" onclick="closeModal('listModal')">×</button>
            <h2>Bring your property to ERE.</h2>
            <p>Start a listing preview. In the live platform, you’ll continue to the secure property submission flow.</p>
            <form onsubmit="event.preventDefault();submitListing()">
                <label for="listName">Your name</label>
                <input id="listName" placeholder="Full name" value="{{ auth()->user()?->name ?? '' }}">
                <label for="listPhone">Phone number</label>
                <input id="listPhone" placeholder="+251 …" value="{{ auth()->user()?->phone ?? '' }}">
                <label for="listKind">What would you like to list?</label>
                <select id="listKind">
                    <option>Property for sale</option>
                    <option>Property for rent</option>
                    <option>Short stay</option>
                    <option>Development project</option>
                </select>
                <button class="btn" type="submit">Continue ↗</button>
            </form>
        </div>
    </div>

    <!-- Quick Viewing Modal -->
    <div class="modal-overlay" id="viewingModal" onclick="if(event.target===this)closeModal('viewingModal')">
        <div class="modal-card">
            <button class="close" onclick="closeModal('viewingModal')">×</button>
            <h2>Arrange a viewing.</h2>
            <p>Leave your details and a preferred date for the property agent.</p>
            <form onsubmit="event.preventDefault();submitViewing()">
                <label for="viewName">Your name</label>
                <input id="viewName" placeholder="Full name" value="{{ auth()->user()?->name ?? '' }}">
                <label for="viewPhone">Phone number</label>
                <input id="viewPhone" placeholder="+251 …" value="{{ auth()->user()?->phone ?? '' }}">
                <label for="viewDate">Preferred date</label>
                <input id="viewDate" type="date">
                <button class="btn" type="submit">Send request ↗</button>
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
            if (countEl) countEl.textContent = savedListings.size;
        }
        updateSavedCounter();

        function toggleSave(id, btn) {
            const numId = Number(id);
            if (savedListings.has(numId)) {
                savedListings.delete(numId);
                if (btn) {
                    btn.classList.remove('saved');
                    btn.innerHTML = '♡';
                }
                toast('Removed from your saved places');
            } else {
                savedListings.add(numId);
                if (btn) {
                    btn.classList.add('saved');
                    btn.innerHTML = '♥';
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
                            <p>${data.desc || 'A premium verified Ethiopian property registered on EthioProperty.'}</p>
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
</body>
</html>
