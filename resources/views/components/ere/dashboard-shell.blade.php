@props([
    'title' => 'Dashboard',
    'subtitle' => null,
    'activeWorkspace' => 'personal', // personal, seller, host, agent, company, portfolio, admin, finance
    'activeNav' => 'overview',
    'breadcrumbs' => [],
    'actions' => null,
    'company' => null,
])

@php
    $user = auth()->user();
    $locale = app()->getLocale();

    // Check roles and capabilities safely
    $isSuperAdmin = $user?->hasRole('super_admin') ?? false;
    $isPlatformAdmin = $user?->hasRole('platform_admin') ?? false;
    $isPropertyAdmin = $user?->hasRole('property_admin') ?? false;
    $isModerator = $user?->hasRole('moderator') ?? false;
    $isVerificationOfficer = $user?->hasRole('verification_officer') ?? false;
    $hasAdminAccess = $isSuperAdmin || $isPlatformAdmin || $isPropertyAdmin || $isModerator || $isVerificationOfficer;

    $isAgent = $user ? ($user->isAgent() || $user->hasRole('agent')) : false;
    $isHost = $user ? ($user->hasRole('host') || \App\Domains\Host\Models\Host::where('user_id', $user->id)->exists()) : false;
    $isSeller = $user ? ($user->hasRole('property_owner') || \App\Domains\Listing\Models\Listing::where('published_by_user_id', $user->id)->exists()) : false;

    // Company scoping
    $userCompanies = $user ? \App\Domains\Company\Models\Company::query()
        ->where(function ($q) use ($user) {
            $q->where('owner_user_id', $user->id)
              ->orWhereHas('memberships', fn ($mq) => $mq->where('user_id', $user->id)->where('status', 'active'));
        })
        ->get() : collect();

    $currentCompany = $company ?? $userCompanies->first();
    $companyAccent = $currentCompany?->accent_color ?? '#0f3a38';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — EthioProperty Dashboard</title>

    <!-- Preconnect & Apple-inspired typography for Latin (en/om) & Ethiopic (am) -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400..700;1,9..40,400..700&family=Noto+Sans+Ethiopic:wght@400..700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        body {
            font-family: -apple-system, BlinkMacSystemFont, "SF Pro Display", "SF Pro Text", "DM Sans", "Noto Sans Ethiopic", "Helvetica Neue", Arial, sans-serif;
            line-height: 1.6;
            letter-spacing: -0.015em;
        }
        [x-cloak] { display: none !important; }
        :root {
            --company-accent: {{ $companyAccent }};
        }
    </style>

    @php
        $cmaThemeManager = app(\App\Domains\CMA\Services\CmaThemeManager::class);
        $previewToken = request()->query('preview_theme');
        $cmaActiveTheme = $previewToken ? $cmaThemeManager->getPreviewTheme((string) $previewToken) : $cmaThemeManager->getActiveGlobalTheme();
    @endphp
    @if($cmaActiveTheme)
        <style id="cma-dynamic-theme">
            {!! $cmaThemeManager->renderCssCustomProperties($cmaActiveTheme) !!}
        </style>
    @endif
</head>
<body class="min-h-full bg-[#f5f5f7] text-[#1d1d1f] antialiased selection:bg-[#dce8e2] selection:text-[#315c50]" x-data="{ mobileSidebarOpen: false }">
    <!-- Accessible Skip Link -->
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2 focus:bg-[#1d1d1f] focus:text-white focus:font-bold focus:rounded-full focus:shadow-md">
        Skip to main content
    </a>

    <!-- Top Utility Bar: Calendar, Currency, Language Switcher -->
    <div class="bg-[#f5f5f7] text-[#6e6e73] text-xs border-b border-[#e7e7ea]">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 py-1.5 flex flex-wrap items-center justify-between gap-2">
            <div class="flex items-center gap-3">
                <span class="inline-flex items-center gap-1.5 text-[#315c50] font-semibold text-[11px]">
                    <span class="h-1.5 w-1.5 rounded-full bg-[#315c50]"></span>
                    {{ __('EthioProperty Workspace') }}
                </span>
                <span class="hidden sm:inline text-[#d8d8dc]">|</span>
                <span class="hidden sm:inline text-[#6e6e73] text-[11px] font-mono">📅 @ethDate(now())</span>
            </div>

            <div class="flex items-center gap-2.5">
                <!-- Calendar Toggle -->
                <button
                    type="button"
                    @click="$store.preferences.toggleCalendar()"
                    class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] bg-white border border-[#e7e7ea] hover:bg-[#dce8e2]/40 text-[#1d1d1f] font-medium transition cursor-pointer"
                >
                    <span>📅</span>
                    <span x-text="($store.preferences?.calendar ?? 'ethiopian') === 'ethiopian' ? 'ኢትዮጵያዊ (EC)' : 'Gregorian (GC)'">ኢትዮጵያዊ (EC)</span>
                </button>

                <!-- Trilingual Switcher -->
                <div class="inline-flex items-center rounded-full bg-white border border-[#e7e7ea] p-0.5 text-[11px]">
                    @foreach(['en' => 'EN', 'am' => 'አማ', 'om' => 'OM'] as $code => $lbl)
                        <a
                            href="{{ request()->fullUrlWithQuery(['lang' => $code]) }}"
                            class="px-2.5 py-0.5 rounded-full transition {{ $locale === $code ? 'bg-[#dce8e2] text-[#315c50] font-bold' : 'text-[#6e6e73] hover:text-[#1d1d1f]' }}"
                            title="{{ $code === 'en' ? 'English' : ($code === 'am' ? 'Amharic' : 'Afaan Oromo') }}"
                        >
                            {{ $lbl }}
                        </a>
                    @endforeach
                </div>
            </div>
        </div>
    </div>

    <!-- Main Header Bar -->
    <header class="bg-[#f5f5f7e8] backdrop-blur-xl border-b border-[#dcdce080] sticky top-0 z-30">
        <div class="max-w-[1440px] mx-auto px-4 sm:px-6 lg:px-8 h-16 flex items-center justify-between gap-4">
            <!-- Left: Mobile Menu Button & Brand -->
            <div class="flex items-center gap-3 sm:gap-5">
                <button
                    type="button"
                    @click="mobileSidebarOpen = !mobileSidebarOpen"
                    class="lg:hidden p-2 rounded-full text-[#1d1d1f] hover:bg-black/5 transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#315c50]"
                    aria-label="Toggle Navigation Drawer"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                <a href="{{ url('/') }}" class="flex items-center gap-2.5 font-bold text-lg text-[#1d1d1f] shrink-0 tracking-tight">
                    <span class="brand-mark">E</span>
                    <span class="hidden sm:inline font-bold tracking-[-0.04em]">ere <span class="font-normal text-[#6e6e73] text-sm">· EthioProperty</span></span>
                </a>

                <!-- Workspace Scope Pill -->
                <div class="hidden md:flex items-center gap-2 pl-3 border-l border-[#e7e7ea]">
                    <span class="text-[11px] font-semibold text-[#6e6e73]">{{ __('Workspace') }}</span>
                    @if($activeWorkspace === 'admin')
                        <x-ere.badge variant="danger" size="xs" dot>Platform Admin</x-ere.badge>
                    @elseif($activeWorkspace === 'finance')
                        <x-ere.badge variant="warning" size="xs" dot>Finance Console</x-ere.badge>
                    @elseif($activeWorkspace === 'company' || $activeWorkspace === 'portfolio')
                        <x-ere.badge variant="info" size="xs" dot>{{ $currentCompany?->legal_name ?? 'Company Org' }}</x-ere.badge>
                    @elseif($activeWorkspace === 'agent')
                        <x-ere.badge variant="gold" size="xs" dot>Licensed Broker</x-ere.badge>
                    @elseif($activeWorkspace === 'host')
                        <x-ere.badge variant="info" size="xs" dot>Host Stays</x-ere.badge>
                    @elseif($activeWorkspace === 'seller')
                        <x-ere.badge variant="warning" size="xs" dot>Property Seller</x-ere.badge>
                    @else
                        <x-ere.badge variant="neutral" size="xs" dot>Personal Account</x-ere.badge>
                    @endif
                </div>
            </div>

            <!-- Right: Contextual Quick Links & User Menu -->
            <div class="flex items-center gap-2 sm:gap-3">
                <a
                    href="{{ route('messages.inbox') }}"
                    class="relative p-2 rounded-full bg-white border border-[#e7e7ea] text-[#1d1d1f] hover:border-[#315c50] transition"
                    title="{{ __('Messages & Inquiries') }}"
                >
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                    </svg>
                </a>

                <a
                    href="{{ route('listings.create') }}"
                    class="hidden sm:inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#3c3c40] text-white font-semibold text-xs transition"
                >
                    <span class="text-sm leading-none">+</span>
                    <span>{{ __('Post Property') }}</span>
                </a>

                <!-- User Dropdown Menu -->
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button
                        type="button"
                        @click="open = !open"
                        class="flex items-center gap-2 p-1 pr-2.5 rounded-full bg-white border border-[#e7e7ea] hover:border-[#c2d2c9] transition focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[#315c50]"
                        aria-expanded="false"
                        :aria-expanded="open.toString()"
                    >
                        <div class="w-7 h-7 rounded-full bg-[#dce8e2] text-[#315c50] font-bold text-xs flex items-center justify-center shrink-0">
                            {{ $user ? strtoupper(substr($user->name, 0, 2)) : 'ME' }}
                        </div>
                        <div class="hidden lg:block text-left text-xs leading-tight pr-1">
                            <div class="font-semibold text-[#1d1d1f] truncate max-w-[120px]">{{ $user?->name ?? 'User' }}</div>
                            <div class="text-[10px] text-[#6e6e73] font-mono">Lvl {{ $user?->verification_level ?? 0 }} Verified</div>
                        </div>
                        <svg class="w-4 h-4 text-[#6e6e73] hidden sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div
                        x-show="open"
                        x-cloak
                        x-transition:enter="transition ease-out duration-100"
                        x-transition:enter-start="transform opacity-0 scale-95"
                        x-transition:enter-end="transform opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-75"
                        x-transition:leave-start="transform opacity-100 scale-100"
                        x-transition:leave-end="transform opacity-0 scale-95"
                        class="absolute right-0 mt-2 w-56 rounded-[22px] bg-white border border-black/10 shadow-2xl py-2 z-50 text-xs"
                    >
                        <div class="px-4 py-2 border-b border-[#e7e7ea]">
                            <div class="font-semibold text-[#1d1d1f] truncate">{{ $user?->name }}</div>
                            <div class="text-[11px] text-[#6e6e73] font-mono">{{ $user?->phone }}</div>
                        </div>

                        <a href="{{ route('dashboard') }}" class="block px-4 py-2 text-[#1d1d1f] hover:bg-[#f5f5f7]">
                            🏠 {{ __('My Workspace') }}
                        </a>

                        @if($hasAdminAccess)
                            <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 text-rose-700 hover:bg-rose-50 font-medium">
                                🛡️ {{ __('National Admin Center') }}
                            </a>
                            @if($isSuperAdmin || (auth()->user()?->hasPermission('cma.view')))
                                <a href="{{ route('admin.cma.index') }}" class="block px-4 py-2 text-[#1d1d1f] hover:bg-[#ece8df] font-medium">
                                    🎨 {{ __('CMA & Theme Manager') }}
                                </a>
                            @endif
                            @if($isSuperAdmin || (auth()->user()?->hasPermission('ai_providers.view')))
                                <a href="{{ route('admin.settings.ai_providers') }}" class="block px-4 py-2 text-[#315c50] hover:bg-[#dce8e2]/60 font-medium">
                                    🤖 {{ __('AI Provider Engine') }}
                                </a>
                            @endif
                        @endif

                        <a href="{{ url('/') }}" class="block px-4 py-2 text-[#1d1d1f] hover:bg-[#f5f5f7]">
                            🌐 {{ __('Public Marketplace') }}
                        </a>

                        <div class="border-t border-[#e7e7ea] my-1"></div>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-left px-4 py-2 text-rose-600 hover:bg-rose-50 font-medium transition">
                                🚪 {{ __('Sign Out') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Layout Shell: Sidebar + Content -->
    <div class="max-w-[1440px] mx-auto flex min-h-[calc(100vh-6.5rem)]">

        <!-- Mobile Drawer Overlay -->
        <div
            x-show="mobileSidebarOpen"
            x-cloak
            @click="mobileSidebarOpen = false"
            class="fixed inset-0 bg-[#1d1d1f]/60 z-40 lg:hidden backdrop-blur-xs transition-opacity"
            x-transition:enter="transition-opacity ease-linear duration-200"
            x-transition:enter-start="opacity-0"
            x-transition:enter-end="opacity-100"
            x-transition:leave="transition-opacity ease-linear duration-200"
            x-transition:leave-start="opacity-100"
            x-transition:leave-end="opacity-0"
        ></div>

        <!-- Sidebar Navigation -->
        <aside
            :class="mobileSidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
            class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-ere-border flex flex-col justify-between transition-transform duration-200 ease-in-out lg:static lg:z-auto lg:shrink-0"
            aria-label="Dashboard Navigation"
        >
            <div class="overflow-y-auto flex-1 px-4 py-6 space-y-6">
                <!-- Mobile Drawer Header -->
                <div class="flex items-center justify-between lg:hidden border-b border-[#e7e7ea] pb-3 mb-2">
                    <span class="font-bold text-sm text-[#1d1d1f]">Navigation Menu</span>
                    <button type="button" @click="mobileSidebarOpen = false" class="p-1.5 rounded-full text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7]">
                        &times;
                    </button>
                </div>

                @php
                    $navLink = fn (bool $isActive) => 'flex items-center gap-2.5 px-3.5 py-2.5 rounded-[14px] transition ' . ($isActive ? 'bg-[#dce8e2] text-[#315c50] font-bold' : 'text-[#515156] hover:bg-[#f5f5f7] hover:text-[#1d1d1f]');
                @endphp

                <!-- Personal Workspace Nav Group -->
                <div>
                    <h4 class="text-[11px] font-bold uppercase tracking-wider text-[#315c50] px-3.5 mb-2">
                        {{ __('Personal Account') }}
                    </h4>
                    <nav class="space-y-1 text-xs font-medium">
                        <a href="{{ route('dashboard') }}" class="{{ $navLink($activeNav === 'overview') }}">
                            <span>📊</span><span>{{ __('Overview') }}</span>
                        </a>
                        <a href="{{ route('dashboard', ['tab' => 'listings']) }}" class="{{ $navLink($activeNav === 'my_listings') }}">
                            <span>🏠</span><span>{{ __('My Listings') }}</span>
                        </a>
                        <a href="{{ route('dashboard', ['tab' => 'stays']) }}" class="{{ $navLink($activeNav === 'stays') }}">
                            <span>🏨</span><span>{{ __('Stays & Reservations') }}</span>
                        </a>
                        <a href="{{ route('dashboard', ['tab' => 'purchases']) }}" class="{{ $navLink($activeNav === 'purchases') }}">
                            <span>📜</span><span>{{ __('Rentals & Deals') }}</span>
                        </a>
                        <a href="{{ route('messages.inbox') }}" class="{{ $navLink($activeNav === 'inbox') }}">
                            <span>💬</span><span>{{ __('Inquiries & Inbox') }}</span>
                        </a>
                    </nav>
                </div>

                <!-- Professional Workspaces Group -->
                @if($isSeller || $isHost || $isAgent || $userCompanies->isNotEmpty())
                    <div class="pt-4 border-t border-[#e7e7ea]">
                        <h4 class="text-[11px] font-bold uppercase tracking-wider text-[#315c50] px-3.5 mb-2">
                            {{ __('Commercial Workspaces') }}
                        </h4>
                        <nav class="space-y-1 text-xs font-medium">
                            @if($isSeller)
                                <a href="{{ route('seller.dashboard') }}" class="{{ $navLink($activeNav === 'seller') }}">
                                    <span>🔑</span><span>{{ __('Seller Operations') }}</span>
                                </a>
                            @endif

                            @if($isHost)
                                <a href="{{ route('host.dashboard') }}" class="{{ $navLink($activeNav === 'host') }}">
                                    <span>🛏️</span><span>{{ __('Host Housekeeping') }}</span>
                                </a>
                            @endif

                            @if($isAgent)
                                <a href="{{ route('crm.dashboard') }}" class="{{ $navLink($activeNav === 'crm') }}">
                                    <span>💼</span><span>{{ __('Agent CRM Pipeline') }}</span>
                                </a>
                            @endif

                            @if($userCompanies->isNotEmpty() || $user?->hasRole('developer') || $user?->hasRole('company_admin'))
                                <a href="{{ route('portfolio.dashboard') }}" class="{{ $navLink($activeNav === 'portfolio') }}">
                                    <span>🏢</span><span>{{ __('Enterprise Portfolio') }}</span>
                                </a>
                                <a href="{{ route('maintenance.index') }}" class="{{ $navLink($activeNav === 'maintenance') }}">
                                    <span>🔧</span><span>{{ __('Work Orders') }}</span>
                                </a>
                                <a href="{{ route('invoices.index') }}" class="{{ $navLink($activeNav === 'invoices') }}">
                                    <span>🧾</span><span>{{ __('Tax Invoicing') }}</span>
                                </a>
                                @if($currentCompany)
                                    <a href="{{ route('company.members.index', $currentCompany->id) }}" class="{{ $navLink($activeNav === 'company_members') }}">
                                        <span>👥</span><span>{{ __('Company Staff') }}</span>
                                    </a>
                                    <a href="{{ route('company.branches.index', $currentCompany->id) }}" class="{{ $navLink($activeNav === 'company_branches') }}">
                                        <span>📍</span><span>{{ __('Branch Network') }}</span>
                                    </a>
                                @endif
                            @endif
                        </nav>
                    </div>
                @endif

                <!-- Finance & Payouts Group -->
                @if($user?->hasPermission('payouts.approve') || $user?->hasRole('finance_manager') || $user?->hasRole('finance_officer') || $isSuperAdmin || $isHost)
                    <div class="pt-4 border-t border-[#e7e7ea]">
                        <h4 class="text-[11px] font-bold uppercase tracking-wider text-[#315c50] px-3.5 mb-2">
                            {{ __('Financial Governance') }}
                        </h4>
                        <nav class="space-y-1 text-xs font-medium">
                            <a href="{{ route('payments.payouts') }}" class="{{ $navLink($activeNav === 'payouts') }}">
                                <span>💳</span><span>{{ __('Payout Console (4-Eyes)') }}</span>
                            </a>
                            <a href="{{ route('payments.checkout') }}" class="{{ $navLink($activeNav === 'checkout') }}">
                                <span>💸</span><span>{{ __('Unified Checkout') }}</span>
                            </a>
                        </nav>
                    </div>
                @endif

                <!-- National Platform Admin Group -->
                @if($hasAdminAccess)
                    <div class="pt-4 border-t border-[#e7e7ea]">
                        <h4 class="text-[11px] font-bold uppercase tracking-wider text-[#315c50] px-3.5 mb-2">
                            {{ __('National Platform Admin') }}
                        </h4>
                        <nav class="space-y-1 text-xs font-medium">
                            <a href="{{ route('admin.dashboard') }}" class="{{ $navLink($activeNav === 'admin_dashboard') }}">
                                <span>🛡️</span><span>{{ __('Intelligence Center') }}</span>
                            </a>
                            @if($isSuperAdmin || $isPlatformAdmin)
                                <a href="{{ route('admin.staff.index') }}" class="{{ $navLink(str_starts_with($activeNav, 'admin_staff')) }}">
                                    <span>👥</span><span>{{ __('staff.staff_management') }}</span>
                                </a>
                            @endif
                            <a href="{{ route('admin.moderation.index') }}" class="{{ $navLink($activeNav === 'admin_moderation') }}">
                                <span>⚖️</span><span>{{ __('Moderation Queue') }}</span>
                            </a>
                            @if($isSuperAdmin)
                                <a href="{{ route('admin.rbac.index') }}" class="{{ $navLink($activeNav === 'admin_rbac') }}">
                                    <span>🔐</span><span>{{ __('RBAC Workbench') }}</span>
                                </a>
                            @endif
                            @if($isSuperAdmin || (auth()->user()?->hasPermission('cma.view')))
                                <a href="{{ route('admin.cma.index') }}" class="{{ $navLink(str_starts_with($activeNav, 'admin_cma')) }}">
                                    <span>🎨</span><span>{{ __('CMA & Theme Manager') }}</span>
                                </a>
                            @endif
                            @if($isSuperAdmin || (auth()->user()?->hasPermission('ai_providers.view')))
                                <a href="{{ route('admin.settings.ai_providers') }}" class="{{ $navLink($activeNav === 'admin_ai_providers') }}">
                                    <span>🤖</span><span>{{ __('AI Provider Engine') }}</span>
                                </a>
                            @endif
                            <a href="{{ route('admin.settings.financial_security') }}" class="{{ $navLink($activeNav === 'admin_fin_security') }}">
                                <span>🔒</span><span>{{ __('Payout Policy Settings') }}</span>
                            </a>
                            @if($isSuperAdmin || (auth()->user()?->hasRole('platform_admin')) || (auth()->user()?->hasPermission('security.manage')))
                                <a href="{{ route('admin.settings.authentication.index') }}" class="{{ $navLink($activeNav === 'admin_auth_settings') }}">
                                    <span>🔑</span><span>{{ __('Authentication Settings') }}</span>
                                </a>
                            @endif
                            <a href="{{ route('admin.languages') }}" class="{{ $navLink($activeNav === 'admin_languages') }}">
                                <span>🌐</span><span>{{ __('Languages & i18n') }}</span>
                            </a>
                            <a href="{{ route('admin.locations') }}" class="{{ $navLink($activeNav === 'admin_locations') }}">
                                <span>📍</span><span>{{ __('Locations & GIS') }}</span>
                            </a>
                            <a href="{{ route('admin.security') }}" class="{{ $navLink($activeNav === 'admin_security') }}">
                                <span>🛡️</span><span>{{ __('Security Watchdog') }}</span>
                            </a>
                        </nav>
                    </div>
                @endif
            </div>

            <!-- Sidebar Bottom Support Link -->
            <div class="p-4 border-t border-[#e7e7ea] bg-[#f5f5f7] text-[11px] text-[#6e6e73] flex items-center justify-between">
                <span>EthioProperty · ere</span>
                <a href="{{ route('support.tickets.index') }}" class="font-semibold text-[#315c50] hover:underline">
                    {{ __('Support') }}
                </a>
            </div>
        </aside>

        <!-- Main Content Area -->
        <main id="main-content" class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 overflow-y-auto">
            <div class="max-w-7xl mx-auto space-y-6">

                <!-- Breadcrumbs & Header Actions -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#e7e7ea] pb-5">
                    <div>
                        @if(!empty($breadcrumbs))
                            <x-ere.breadcrumb :items="$breadcrumbs" class="mb-2" />
                        @endif

                        <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-[#1d1d1f]">
                            {{ $title }}
                        </h1>

                        @if($subtitle)
                            <p class="text-xs sm:text-sm text-[#6e6e73] mt-1 leading-relaxed">
                                {{ $subtitle }}
                            </p>
                        @endif
                    </div>

                    @if($actions)
                        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                            {{ $actions }}
                        </div>
                    @endif
                </div>

                <!-- Global Alerts -->
                @if (session('status'))
                    <div class="rounded-[18px] border border-emerald-200 bg-emerald-50 p-4 text-xs font-semibold text-emerald-950 flex items-center justify-between shadow-xs">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                            <span>{{ session('status') }}</span>
                        </div>
                        <span class="text-emerald-700 font-bold ml-2 cursor-pointer hover:text-emerald-900" onclick="this.parentElement.remove()">&times;</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="rounded-[18px] border border-rose-200 bg-rose-50 p-4 text-xs font-medium text-rose-950 shadow-xs">
                        <ul class="list-disc list-inside space-y-1">
                            @foreach ($errors->all() as $err)
                                <li>{{ $err }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <!-- Dynamic Page Slot -->
                {{ $slot }}

            </div>
        </main>
    </div>

    <!-- Alpine Global Preferences Store -->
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
</body>
</html>
