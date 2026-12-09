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
                    <x-ere.icon name="menu" />
                </button>

                <a href="{{ url('/') }}" class="brand shrink-0" title="{{ $cmaBrand['site_title'] }}">
                    <x-cma.brand-logo :theme="$cmaActiveTheme" labelMode="wordmark" :dark="true" />
                </a>

                <x-ere.topbar-workspace-badge
                    :workspace="$activeWorkspace"
                    :workspace-title="$workspaceTitle"
                    :company="$currentCompany"
                />
            </div>

            <!-- Right: Shared Theme Toggle, Inbox, + Post Property & Verified User Capsule -->
            <x-ere.topbar-actions
                :brand="$cmaBrand"
                :workspace-title="$workspaceTitle"
                :post-modal="false"
                :show-mobile-menu-trigger="false"
            />
        </div>
    </header>

    <!-- Full-Width Workspace Shell: Pinned Viewport Sidebar + Scrollable Content -->
    <div class="w-full flex items-start min-h-[calc(100vh-73px)]">

        <!-- Mobile Drawer Overlay -->
        <div
            x-show="mobileSidebarOpen"
            x-cloak
            @click="mobileSidebarOpen = false"
            class="fixed inset-0 bg-[#091829]/65 z-[85] lg:hidden backdrop-blur-sm transition-opacity"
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
            class="max-lg:fixed max-lg:inset-y-0 max-lg:left-0 max-lg:z-[90] lg:sticky lg:top-[73px] lg:h-[calc(100vh-73px)] lg:self-start lg:z-20 w-64 bg-[var(--surface)] border-r border-[var(--line)] flex flex-col justify-between transition-transform duration-200 ease-in-out lg:shrink-0 overflow-hidden"
            aria-label="Dashboard Navigation"
        >
            <div class="overflow-y-auto flex-1 min-h-0 px-4 py-6 space-y-6">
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
                            <x-ere.icon name="bar-chart-2" /><span>{{ __('Overview') }}</span>
                        </a>
                        <a href="{{ route('dashboard', ['tab' => 'listings']) }}" class="{{ $navLink($activeNav === 'my_listings') }}">
                            <x-ere.icon name="home" /><span>{{ __('My Listings') }}</span>
                        </a>
                        <a href="{{ route('dashboard', ['tab' => 'stays']) }}" class="{{ $navLink($activeNav === 'stays') }}">
                            <x-ere.icon name="hotel" /><span>{{ __('Stays & Reservations') }}</span>
                        </a>
                        <a href="{{ route('dashboard', ['tab' => 'purchases']) }}" class="{{ $navLink($activeNav === 'purchases') }}">
                            <x-ere.icon name="scroll-text" /><span>{{ __('Rentals & Deals') }}</span>
                        </a>
                        <a href="{{ route('invoices.index') }}" class="{{ $navLink($activeNav === 'invoices') }}">
                            <x-ere.icon name="receipt" /><span>{{ __('My Invoices & Receipts') }}</span>
                        </a>
                        <a href="{{ route('messages.inbox') }}" class="{{ $navLink($activeNav === 'inbox') }}">
                            <x-ere.icon name="message-square" /><span>{{ __('Inquiries & Inbox') }}</span>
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
                                    <x-ere.icon name="key" /><span>{{ __('Seller Operations') }}</span>
                                </a>
                            @endif

                            @if($isHost)
                                <a href="{{ route('host.dashboard') }}" class="{{ $navLink($activeNav === 'host') }}">
                                    <x-ere.icon name="bed" /><span>{{ __('Host Housekeeping') }}</span>
                                </a>
                            @endif

                            @if($isAgent)
                                <a href="{{ route('crm.dashboard') }}" class="{{ $navLink($activeNav === 'crm') }}">
                                    <x-ere.icon name="briefcase" /><span>{{ __('Agent CRM Pipeline') }}</span>
                                </a>
                            @endif

                            @if($userCompanies->isNotEmpty() || $user?->hasRole('developer') || $user?->hasRole('company_admin'))
                                <a href="{{ route('portfolio.dashboard') }}" class="{{ $navLink($activeNav === 'portfolio') }}">
                                    <x-ere.icon name="building-2" /><span>{{ __('Enterprise Portfolio') }}</span>
                                </a>
                                <a href="{{ route('maintenance.index') }}" class="{{ $navLink($activeNav === 'maintenance') }}">
                                    <x-ere.icon name="wrench" /><span>{{ __('Work Orders') }}</span>
                                </a>
                                <a href="{{ route('invoices.index') }}" class="{{ $navLink($activeNav === 'invoices') }}">
                                    <x-ere.icon name="receipt" /><span>{{ __('Tax Invoicing') }}</span>
                                </a>
                                @if($currentCompany)
                                    <a href="{{ route('company.members.index', $currentCompany->id) }}" class="{{ $navLink($activeNav === 'company_members') }}">
                                        <x-ere.icon name="users" /><span>{{ __('Company Staff') }}</span>
                                    </a>
                                    <a href="{{ route('company.branches.index', $currentCompany->id) }}" class="{{ $navLink($activeNav === 'company_branches') }}">
                                        <x-ere.icon name="map-pin" /><span>{{ __('Branch Network') }}</span>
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
                                    <x-ere.icon name="receipt" /><span>{{ __('Deposit Slip Verification') }}</span>
                                </a>
                                <a href="{{ route('admin.payments.accounts.index') }}" class="{{ $navLink($activeNav === 'admin_payment_accounts') }}">
                                    <x-ere.icon name="landmark" /><span>{{ __('Official Escrow Accounts') }}</span>
                                </a>
                                <a href="{{ route('admin.payments.gateways.index') }}" class="{{ $navLink($activeNav === 'admin_payment_gateways') }}">
                                    <x-ere.icon name="plug" /><span>{{ __('Payment Gateways (API)') }}</span>
                                </a>
                                <a href="{{ route('payments.reconciliation') }}" class="{{ $navLink($activeNav === 'admin_payment_reconciliation') }}">
                                    <x-ere.icon name="scale" /><span>{{ __('Payment Reconciliation') }}</span>
                                </a>
                                <a href="{{ route('invoices.index') }}" class="{{ $navLink($activeNav === 'invoices') }}">
                                    <x-ere.icon name="receipt" /><span>{{ __('Tax Invoicing') }}</span>
                                </a>
                            @endif
                            <a href="{{ route('payments.payouts') }}" class="{{ $navLink($activeNav === 'payouts') }}">
                                <x-ere.icon name="credit-card" /><span>{{ __('Payout Console (4-Eyes)') }}</span>
                            </a>
                            <a href="{{ route('payments.checkout') }}" class="{{ $navLink($activeNav === 'checkout') }}">
                                <x-ere.icon name="banknote" /><span>{{ __('Unified Checkout') }}</span>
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
                                <x-ere.icon name="shield-check" /><span>{{ __('Intelligence Center') }}</span>
                            </a>
                            @if($isSuperAdmin || $isPlatformAdmin)
                                <a href="{{ route('admin.staff.index') }}" class="{{ $navLink(str_starts_with($activeNav, 'admin_staff')) }}">
                                    <x-ere.icon name="users" /><span>{{ __('staff.staff_management') }}</span>
                                </a>
                            @endif
                            <a href="{{ route('admin.moderation.index') }}" class="{{ $navLink($activeNav === 'admin_moderation') }}">
                                <x-ere.icon name="scale" /><span>{{ __('Moderation Queue') }}</span>
                            </a>
                            <a href="{{ route('admin.inventory-holds.index') }}" class="{{ $navLink($activeNav === 'admin_inventory_holds') }}">
                                <x-ere.icon name="lock" /><span>{{ __('Inventory Holds') }}</span>
                            </a>
                            @if($isSuperAdmin || $isPlatformAdmin || $isVerificationOfficer || ($user && $user->hasAnyPermission(['verification.review', 'verification.approve', 'verification.reject'])))
                                <a href="{{ route('admin.verifications.index') }}" class="{{ $navLink($activeNav === 'admin_verifications') }}">
                                    <x-ere.icon name="id-card" /><span>{{ __('Verification Queue') }}</span>
                                </a>
                            @endif
                            @if($isSuperAdmin)
                                <a href="{{ route('admin.rbac.index') }}" class="{{ $navLink($activeNav === 'admin_rbac') }}">
                                    <x-ere.icon name="lock-keyhole" /><span>{{ __('RBAC Workbench') }}</span>
                                </a>
                            @endif
                            @if($isSuperAdmin || (auth()->user()?->hasPermission('cma.view')))
                                <a href="{{ route('admin.cma.index') }}" class="{{ $navLink(str_starts_with($activeNav, 'admin_cma')) }}">
                                    <x-ere.icon name="palette" /><span>{{ __('CMA & Theme Manager') }}</span>
                                </a>
                            @endif
                            @if($isSuperAdmin || (auth()->user()?->hasPermission('ai_providers.view')))
                                <a href="{{ route('admin.settings.ai_providers') }}" class="{{ $navLink($activeNav === 'admin_ai_providers') }}">
                                    <x-ere.icon name="cpu" /><span>{{ __('AI Provider Engine') }}</span>
                                </a>
                            @endif
                            <a href="{{ route('admin.settings.financial_security') }}" class="{{ $navLink($activeNav === 'admin_fin_security') }}">
                                <x-ere.icon name="lock" /><span>{{ __('Payout Policy Settings') }}</span>
                            </a>
                            @if($isSuperAdmin || (auth()->user()?->hasRole('platform_admin')) || (auth()->user()?->hasPermission('security.manage')))
                                <a href="{{ route('admin.settings.authentication.index') }}" class="{{ $navLink($activeNav === 'admin_auth_settings') }}">
                                    <x-ere.icon name="key" /><span>{{ __('Authentication Settings') }}</span>
                                </a>
                            @endif
                            <a href="{{ route('admin.languages') }}" class="{{ $navLink($activeNav === 'admin_languages') }}">
                                <x-ere.icon name="globe" /><span>{{ __('Languages & i18n') }}</span>
                            </a>
                            <a href="{{ route('admin.locations') }}" class="{{ $navLink($activeNav === 'admin_locations') }}">
                                <x-ere.icon name="map-pin" /><span>{{ __('Locations & GIS') }}</span>
                            </a>
                            <a href="{{ route('admin.security') }}" class="{{ $navLink($activeNav === 'admin_security') }}">
                                <x-ere.icon name="shield-alert" /><span>{{ __('Security Watchdog') }}</span>
                            </a>
                        </nav>
                    </div>
                @endif
            </div>

            <!-- Sidebar Bottom Support Link -->
            <div class="shrink-0 p-4 border-t border-[var(--line)] bg-[var(--surface-2)] text-[11px] text-[var(--muted)] flex items-center justify-between">
                <span>{{ $cmaBrand['site_title'] }} · {{ $cmaBrand['brand_wordmark'] }}</span>
                <a href="{{ route('support.tickets.index') }}" class="font-semibold text-[var(--accent)] hover:underline">
                    {{ __('Support') }}
                </a>
            </div>
        </aside>

        <!-- Main Content Area (Full Width Workspace) -->
        <main id="main-content" class="flex-1 min-w-0 p-4 sm:p-6 lg:p-8">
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
