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
    $isFinanceStaff = $user ? (
        $user->hasRole('finance_officer')
        || $user->hasRole('finance_manager')
        || $user->hasPermission('payment.reconcile')
        || $user->hasPermission('payouts.approve')
        || $user->hasPermission('payouts.prepare')
    ) : false;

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

    $cmaThemeManager = app(\App\Domains\CMA\Services\CmaThemeManager::class);
    $translationManager = app(\App\Domains\Localization\Services\TranslationManager::class);
    $activeLanguageDirection = $translationManager->getDirection($locale);
    $previewToken = request()->query('preview_theme');
    $cmaActiveTheme = $previewToken ? $cmaThemeManager->getPreviewTheme((string) $previewToken) : $cmaThemeManager->getActiveGlobalTheme();
    $cmaBrand = $cmaThemeManager->resolveBrand($cmaActiveTheme);
    $workspaceTitle = $cmaBrand['site_title'] === 'EthioProperty'
        ? __('EthioProperty Workspace')
        : $cmaBrand['site_title'].' '.__('Workspace');
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', $locale) }}" dir="{{ $activeLanguageDirection }}" class="h-full scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} — {{ $cmaBrand['site_title'] }} Dashboard</title>
    <x-cma.brand-favicon :brand="$cmaBrand" />

    <!-- Preconnect & Haven Editorial Typography: Plus Jakarta Sans, Inter, Noto Sans Ethiopic -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Noto+Sans+Arabic:wght@400..700&family=Noto+Sans+Ethiopic:wght@400..700&display=swap" rel="stylesheet">

    <!-- Anti-FOUC theme detector -->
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
        :root {
            --company-accent: {{ $companyAccent }};
        }
    </style>

    @if($cmaActiveTheme)
        <style id="cma-dynamic-theme">
            {!! $cmaThemeManager->renderCssCustomProperties($cmaActiveTheme) !!}
        </style>
    @endif
</head>
<body class="ere-dashboard-theme min-h-full bg-[var(--bg)] text-[var(--ink)] antialiased transition-colors duration-300" x-data="{ mobileSidebarOpen: false }">
    <!-- Accessible Skip Link -->
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:px-4 focus:py-2 focus:bg-[#f15a24] focus:text-white focus:font-bold focus:rounded-full focus:shadow-md">
        Skip to main content
    </a>

    <!-- Main Unified Dark Navy Frosted Header Bar -->
    <header class="topbar z-30">
        <div class="w-full px-4 sm:px-6 lg:px-8 h-[72px] flex items-center justify-between gap-4">
            <!-- Left: Mobile Menu Button, Brand & Workspace Title -->
            <div class="flex items-center gap-3 sm:gap-5 min-w-0">
                <button
                    type="button"
                    @click="mobileSidebarOpen = !mobileSidebarOpen"
                    class="lg:hidden icon-btn shrink-0"
                    aria-label="Toggle Navigation Drawer"
                >
                    <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                    </svg>
                </button>

                <a href="{{ url('/') }}" class="brand shrink-0" title="{{ $cmaBrand['site_title'] }}">
                    <x-cma.brand-logo :theme="$cmaActiveTheme" labelMode="wordmark" :dark="true" />
                </a>

                <!-- Workspace Scope & Title Pill -->
                <div class="hidden md:flex items-center gap-2.5 pl-4 border-l border-white/15 min-w-0">
                    <span class="inline-flex items-center gap-1.5 text-white/90 font-semibold text-xs truncate">
                        <span class="h-1.5 w-1.5 rounded-full bg-[#f15a24] shrink-0"></span>
                        {{ $workspaceTitle }}
                    </span>
                    @if($activeWorkspace === 'admin')
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-500/20 text-rose-200 border border-rose-400/25 shrink-0">Platform Admin</span>
                    @elseif($activeWorkspace === 'finance')
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-amber-500/20 text-amber-200 border border-amber-400/25 shrink-0">Finance Console</span>
                    @elseif($activeWorkspace === 'company' || $activeWorkspace === 'portfolio')
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-sky-500/20 text-sky-200 border border-sky-400/25 shrink-0">{{ $currentCompany?->legal_name ?? 'Company Org' }}</span>
                    @elseif($activeWorkspace === 'agent')
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#f15a24]/20 text-[#ff9c73] border border-[#f15a24]/30 shrink-0">Licensed Broker</span>
                    @elseif($activeWorkspace === 'host')
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-white/12 text-white border border-white/20 shrink-0">Host Stays</span>
                    @elseif($activeWorkspace === 'seller')
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#f15a24]/20 text-[#ff9c73] border border-[#f15a24]/30 shrink-0">Property Seller</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-white/12 text-white/90 border border-white/20 shrink-0">Personal Account</span>
                    @endif
                </div>
            </div>

            <!-- Right: Contextual Quick Links, Theme Toggle, User Menu & CTA -->
            <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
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

                <a
                    href="{{ route('messages.inbox') }}"
                    class="icon-btn"
                    title="{{ __('Messages & Inquiries') }}"
                >
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.863 9.863 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z" />
                    </svg>
                </a>

                <a
                    href="{{ route('listings.create') }}"
                    class="hidden sm:inline-flex viva-btn-orange px-4 py-2 rounded-full text-xs font-bold whitespace-nowrap"
                >
                    + {{ __('Post Property') }}
                </a>

                <!-- User Dropdown Menu (with Calendar & Language Preferences Inside) -->
                <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                    <button
                        type="button"
                        @click="open = !open"
                        class="flex items-center gap-2 p-1 pr-2.5 rounded-full bg-white/10 hover:bg-white/20 text-white border border-white/20 transition cursor-pointer whitespace-nowrap"
                        aria-expanded="false"
                        :aria-expanded="open.toString()"
                    >
                        <div class="w-7 h-7 rounded-full bg-[#f15a24]/25 text-[#ff9c73] font-bold text-xs flex items-center justify-center shrink-0">
                            {{ $user ? strtoupper(substr($user->name, 0, 2)) : 'ME' }}
                        </div>
                        <div class="hidden lg:block text-left text-xs leading-tight pr-1">
                            <div class="font-semibold text-white truncate max-w-[120px]">{{ $user?->name ?? 'User' }}</div>
                            <div class="text-[10px] text-white/70 font-mono">Lvl {{ $user?->verification_level ?? 0 }} Verified</div>
                        </div>
                        <svg class="w-4 h-4 text-white/75 hidden sm:block" fill="none" viewBox="0 0 24 24" stroke="currentColor">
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
                        class="absolute right-0 mt-2 w-64 rounded-[20px] bg-[var(--surface)] border border-[var(--line)] shadow-2xl py-2 z-50 text-xs text-[var(--ink)]"
                    >
                        <div class="px-4 py-2.5 border-b border-[var(--line)]">
                            <div class="font-bold text-[var(--ink)] truncate">{{ $user?->name }}</div>
                            <div class="text-[11px] text-[var(--muted)] font-mono">{{ $user?->phone }}</div>
                        </div>

                        <!-- Calendar & Language Switcher inside Dropdown (Unified with Navbar) -->
                        <div class="px-4 py-3 border-b border-[var(--line)] bg-[var(--surface-2)]/60 space-y-2.5">
                            <div class="text-[10px] font-bold uppercase tracking-wider text-[var(--accent)]">{{ $workspaceTitle }} · 📅 @ethDate(now())</div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-semibold text-[var(--muted)]">{{ __('Calendar') }}</span>
                                <button
                                    type="button"
                                    @click="$store.preferences.toggleCalendar()"
                                    class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[var(--surface)] border border-[var(--line)] hover:border-[var(--line-strong)] text-[var(--ink)] text-[10px] font-semibold transition cursor-pointer"
                                >
                                    <span>📅</span>
                                    <span x-text="($store.preferences?.calendar ?? 'ethiopian') === 'ethiopian' ? 'ኢትዮጵያዊ (EC)' : 'Gregorian (GC)'">ኢትዮጵያዊ (EC)</span>
                                </button>
                            </div>
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-[11px] font-semibold text-[var(--muted)]">{{ __('Language') }}</span>
                                <x-ere.language-switcher compact />
                            </div>
                        </div>

                        <a href="{{ route('dashboard') }}" class="block px-4 py-2 text-[var(--ink)] hover:bg-[var(--surface-2)]">
                            🏠 {{ __('My Workspace') }}
                        </a>

                        @if($hasAdminAccess)
                            <a href="{{ route('admin.dashboard') }}" class="block px-4 py-2 text-rose-500 hover:bg-rose-500/10 font-medium">
                                🛡️ {{ __('National Admin Center') }}
                            </a>
                            @if($isSuperAdmin || (auth()->user()?->hasPermission('cma.view')))
                                <a href="{{ route('admin.cma.index') }}" class="block px-4 py-2 text-[var(--ink)] hover:bg-[var(--surface-2)] font-medium">
                                    🎨 {{ __('CMA & Theme Manager') }}
                                </a>
                            @endif
                            @if($isSuperAdmin || (auth()->user()?->hasPermission('ai_providers.view')))
                                <a href="{{ route('admin.settings.ai_providers') }}" class="block px-4 py-2 text-[var(--accent)] hover:bg-[var(--accent-soft)] font-medium">
                                    🤖 {{ __('AI Provider Engine') }}
                                </a>
                            @endif
                        @endif

                        <a href="{{ url('/') }}" class="block px-4 py-2 text-[var(--ink)] hover:bg-[var(--surface-2)]">
                            🌐 {{ __('Public Marketplace') }}
                        </a>

                        <div class="border-t border-[var(--line)] my-1"></div>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button type="submit" class="w-full text-left px-4 py-2 text-rose-500 hover:bg-rose-500/10 font-medium transition cursor-pointer">
                                🚪 {{ __('Sign Out') }}
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- Full-Width Workspace Shell: Sidebar + Content -->
    <div class="w-full flex min-h-[calc(100vh-4.5rem)]">

        <!-- Mobile Drawer Overlay -->
        <div
            x-show="mobileSidebarOpen"
            x-cloak
            @click="mobileSidebarOpen = false"
            class="fixed inset-0 bg-[#091829]/65 z-40 lg:hidden backdrop-blur-sm transition-opacity"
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
            class="fixed inset-y-0 left-0 z-50 w-64 bg-[var(--surface)] border-r border-[var(--line)] flex flex-col justify-between transition-transform duration-200 ease-in-out lg:static lg:z-auto lg:shrink-0"
            aria-label="Dashboard Navigation"
        >
            <div class="overflow-y-auto flex-1 px-4 py-6 space-y-6">
                <!-- Mobile Drawer Header -->
                <div class="flex items-center justify-between lg:hidden border-b border-[var(--line)] pb-3 mb-2">
                    <span class="font-bold text-sm text-[var(--ink)]">Navigation Menu</span>
                    <button type="button" @click="mobileSidebarOpen = false" class="p-1.5 rounded-full text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)]">
                        &times;
                    </button>
                </div>

                @php
                    $navLink = fn (bool $isActive) => 'flex items-center gap-2.5 px-3.5 py-2.5 rounded-[14px] transition-all duration-200 hover:translate-x-0.5 ' . ($isActive ? 'bg-[#0e2238] text-white dark:bg-[#f15a24]/20 dark:text-[#ff8e66] dark:border dark:border-[#f15a24]/30 font-semibold shadow-sm' : 'text-[var(--ink-2)] hover:bg-[var(--surface-2)] hover:text-[var(--ink)]');
                @endphp

                <!-- Personal Workspace Nav Group -->
                <div>
                    <h4 class="text-[11px] font-bold uppercase tracking-wider text-[var(--accent)] px-3.5 mb-2">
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
                        <a href="{{ route('invoices.index') }}" class="{{ $navLink($activeNav === 'invoices') }}">
                            <span>🧾</span><span>{{ __('My Invoices & Receipts') }}</span>
                        </a>
                        <a href="{{ route('messages.inbox') }}" class="{{ $navLink($activeNav === 'inbox') }}">
                            <span>💬</span><span>{{ __('Inquiries & Inbox') }}</span>
                        </a>
                    </nav>
                </div>

                <!-- Professional Workspaces Group -->
                @if($isSeller || $isHost || $isAgent || $userCompanies->isNotEmpty())
                    <div class="pt-4 border-t border-[var(--line)]">
                        <h4 class="text-[11px] font-bold uppercase tracking-wider text-[var(--accent)] px-3.5 mb-2">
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
                @if($isFinanceStaff || $isSuperAdmin || $isPlatformAdmin || $isHost)
                    <div class="pt-4 border-t border-[var(--line)]">
                        <h4 class="text-[11px] font-bold uppercase tracking-wider text-[var(--accent)] px-3.5 mb-2">
                            {{ __('Financial Governance') }}
                        </h4>
                        <nav class="space-y-1 text-xs font-medium">
                            @if($isFinanceStaff || $isSuperAdmin || $isPlatformAdmin)
                                <a href="{{ route('admin.payments.slips.index') }}" class="{{ $navLink($activeNav === 'admin_payment_slips') }}">
                                    <span>🧾</span><span>{{ __('Deposit Slip Verification') }}</span>
                                </a>
                                <a href="{{ route('admin.payments.accounts.index') }}" class="{{ $navLink($activeNav === 'admin_payment_accounts') }}">
                                    <span>🏦</span><span>{{ __('Official Escrow Accounts') }}</span>
                                </a>
                                <a href="{{ route('admin.payments.gateways.index') }}" class="{{ $navLink($activeNav === 'admin_payment_gateways') }}">
                                    <span>🔌</span><span>{{ __('Payment Gateways (API)') }}</span>
                                </a>
                                <a href="{{ route('payments.reconciliation') }}" class="{{ $navLink($activeNav === 'admin_payment_reconciliation') }}">
                                    <span>⚖️</span><span>{{ __('Payment Reconciliation') }}</span>
                                </a>
                                <a href="{{ route('invoices.index') }}" class="{{ $navLink($activeNav === 'invoices') }}">
                                    <span>🧾</span><span>{{ __('Tax Invoicing') }}</span>
                                </a>
                            @endif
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
                    <div class="pt-4 border-t border-[var(--line)]">
                        <h4 class="text-[11px] font-bold uppercase tracking-wider text-[var(--accent)] px-3.5 mb-2">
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
                            <a href="{{ route('admin.inventory-holds.index') }}" class="{{ $navLink($activeNav === 'admin_inventory_holds') }}">
                                <span>🔒</span><span>{{ __('Inventory Holds') }}</span>
                            </a>
                            @if($isSuperAdmin || $isPlatformAdmin || $isVerificationOfficer || ($user && $user->hasAnyPermission(['verification.review', 'verification.approve', 'verification.reject'])))
                                <a href="{{ route('admin.verifications.index') }}" class="{{ $navLink($activeNav === 'admin_verifications') }}">
                                    <span>🪪</span><span>{{ __('Verification Queue') }}</span>
                                </a>
                            @endif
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
            <div class="p-4 border-t border-[var(--line)] bg-[var(--surface-2)] text-[11px] text-[var(--muted)] flex items-center justify-between">
                <span>{{ $cmaBrand['site_title'] }} · {{ $cmaBrand['brand_wordmark'] }}</span>
                <a href="{{ route('support.tickets.index') }}" class="font-semibold text-[var(--accent)] hover:underline">
                    {{ __('Support') }}
                </a>
            </div>
        </aside>

        <!-- Main Content Area (Full Width Workspace) -->
        <main id="main-content" class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8 overflow-y-auto">
            <div class="w-full space-y-6 haven-fade">

                <!-- Dark Architectural Navy Workspace Hero Banner -->
                <section class="ere-workspace-hero relative overflow-hidden rounded-[24px] bg-gradient-to-r from-[#091829] via-[#0e2238] to-[#173352] text-white p-6 sm:p-8 shadow-xl border border-white/10">
                    <div aria-hidden="true" class="pointer-events-none absolute -right-12 -top-12 w-64 h-64 rounded-full bg-[#f15a24]/18 blur-3xl"></div>
                    <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-5">
                        <div class="space-y-2 min-w-0">
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/10 border border-white/15 text-[11px] font-bold uppercase tracking-wider text-[#ff8e66]">
                                <span class="h-1.5 w-1.5 rounded-full bg-[#f15a24]"></span>
                                {{ $workspaceTitle }}
                            </span>

                            @if(!empty($breadcrumbs))
                                <div class="block pt-0.5">
                                    <x-ere.breadcrumb :items="$breadcrumbs" class="py-0.5" />
                                </div>
                            @endif

                            <h1 class="font-display text-2xl sm:text-3xl font-extrabold tracking-tight text-white leading-tight">
                                {{ $title }}
                            </h1>

                            @if($subtitle)
                                <p class="text-xs sm:text-sm text-white/75 leading-relaxed max-w-3xl">
                                    {{ $subtitle }}
                                </p>
                            @endif
                        </div>

                        @if($actions)
                            <div class="flex flex-wrap items-center gap-2.5 shrink-0 ere-hero-actions">
                                {{ $actions }}
                            </div>
                        @endif
                    </div>
                </section>

                <!-- Global Alerts -->
                @if (session('status'))
                    <div class="haven-fade rounded-[18px] border border-emerald-500/25 bg-[var(--accent-soft)] p-4 text-xs font-semibold text-[var(--accent)] flex items-center justify-between shadow-xs">
                        <div class="flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-[var(--accent)]"></span>
                            <span>{{ session('status') }}</span>
                        </div>
                        <span class="font-bold ml-2 cursor-pointer opacity-75 hover:opacity-100" onclick="this.parentElement.remove()">&times;</span>
                    </div>
                @endif

                @if ($errors->any())
                    <div class="haven-fade rounded-[18px] border border-rose-500/25 bg-rose-500/10 p-4 text-xs font-medium text-rose-600 dark:text-rose-300 shadow-xs">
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
