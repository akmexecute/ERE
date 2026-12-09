@props([
    'brand' => [],
    'workspaceTitle' => 'EthioProperty Workspace',
    'postModal' => false,
    'showMobileMenuTrigger' => false,
])

@php
    $authUser = auth()->user();
    $isSuperAdmin = $authUser?->hasRole('super_admin') ?? false;
    $isPlatformAdmin = $authUser?->hasRole('platform_admin') ?? false;
    $isPropertyAdmin = $authUser?->hasRole('property_admin') ?? false;
    $isModerator = $authUser?->hasRole('moderator') ?? false;
    $isVerificationOfficer = $authUser?->hasRole('verification_officer') ?? false;
    $hasAdminAccess = $authUser
        ? ($isSuperAdmin || $isPlatformAdmin || $isPropertyAdmin || $isModerator || $isVerificationOfficer || $authUser->isStaff())
        : false;
    $isEnterpriseUser = $authUser
        ? ($authUser->isAgent() || $authUser->companies()->exists() || $authUser->hasRole('developer'))
        : false;
    $calculatorNavLinks = [
        ['route' => 'calculators.mortgage', 'icon' => 'landmark', 'label' => __('Mortgage Calculator'), 'testid' => 'link-nav-mortgage'],
        ['route' => 'calculators.investment-yield', 'icon' => 'bar-chart-2', 'label' => __('Investment Yield & NOI'), 'testid' => 'link-nav-yield'],
        ['route' => 'valuation.calculator', 'icon' => 'tag', 'label' => __('Automated Valuation (AVM)'), 'testid' => 'link-nav-avm'],
        ['route' => 'recommendations.index', 'icon' => 'cpu', 'label' => __('AI Recommendations'), 'testid' => 'link-nav-recommendations'],
        ['route' => 'portfolio.investor.index', 'icon' => 'briefcase', 'label' => __('Investor Portfolio'), 'testid' => 'link-nav-investor-portfolio'],
    ];
@endphp

<div {{ $attributes->merge(['class' => 'navright flex items-center justify-end justify-self-end gap-2 sm:gap-2.5 shrink-0']) }}>
    <!-- Circular Theme Mode Switcher -->
    <button
        type="button"
        @click="$store.theme.toggle()"
        class="icon-btn"
        aria-label="Toggle dark mode"
        title="Toggle light or dark mode"
    >
        <x-ere.icon name="sun" class="ico-sun" />
        <x-ere.icon name="moon" class="ico-moon" />
    </button>

    <!-- Circular Messages & Inbox Shortcut -->
    <a
        href="{{ route('messages.inbox') }}"
        class="icon-btn"
        aria-label="{{ __('Messages & Inquiries') }}"
        title="{{ __('Messages & Inquiries') }}"
    >
        <x-ere.icon name="message-square" />
    </a>

    <!-- Primary Orange CTA: + Post Property -->
    @if($postModal)
        <button
            type="button"
            onclick="openModal('listModal')"
            class="hidden sm:inline-flex items-center gap-1.5 viva-btn-orange px-4 py-2 rounded-full text-xs font-bold cursor-pointer whitespace-nowrap"
        >
            + {{ __('app.nav.post_property') }}
        </button>
    @else
        <a
            href="{{ route('listings.create') }}"
            class="hidden sm:inline-flex items-center gap-1.5 viva-btn-orange px-4 py-2 rounded-full text-xs font-bold whitespace-nowrap"
        >
            + {{ __('app.nav.post_property') }}
        </a>
    @endif

    @auth
        <!-- Far Right: User Verification Capsule & Workspace Dropdown -->
        <div class="relative" x-data="{ open: false }" @click.outside="open = false">
            <button
                type="button"
                @click="open = !open"
                class="flex items-center gap-2 p-1 pr-2.5 rounded-full bg-white/10 hover:bg-white/20 text-white border border-white/20 transition cursor-pointer whitespace-nowrap"
                aria-expanded="false"
                :aria-expanded="open.toString()"
            >
                <div class="w-7 h-7 rounded-full bg-[#f15a24]/25 text-[#ff9c73] font-bold text-xs flex items-center justify-center shrink-0">
                    {{ strtoupper(substr($authUser->name, 0, 2)) }}
                </div>
                <div class="hidden lg:block text-left text-xs leading-tight pr-1">
                    <div class="font-semibold text-white truncate max-w-[120px]">{{ $authUser->name }}</div>
                    <div class="text-[10px] text-white/70 font-mono">Lvl {{ $authUser->verification_level ?? 0 }} Verified</div>
                </div>
                <x-ere.icon name="chevron-down" class="text-white/75 hidden sm:block" />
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
                class="absolute right-0 mt-2 w-64 max-h-[calc(100vh-5.5rem)] overflow-y-auto rounded-[20px] bg-[var(--surface)] shadow-2xl border border-[var(--line)] py-2 z-50 text-xs text-[var(--ink)]"
            >
                <div class="px-4 py-2.5 border-b border-[var(--line)]">
                    <div class="flex items-center justify-between gap-2">
                        <p class="font-bold text-[var(--ink)] truncate">{{ $authUser->name }}</p>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[var(--accent-soft)] text-[var(--accent)] shrink-0">
                            Lvl {{ $authUser->verification_level ?? 0 }}
                        </span>
                    </div>
                    <p class="text-[var(--muted)] font-mono text-[11px] mt-0.5">{{ $authUser->phone }}</p>
                </div>

                <!-- Calendar & Language Preferences -->
                <div class="px-4 py-3 border-b border-[var(--line)] bg-[var(--surface-2)]/60 space-y-2.5">
                    <div class="text-[10px] font-bold uppercase tracking-wider text-[var(--accent)] inline-flex items-center gap-1.5">
                        <span>{{ $workspaceTitle }} ·</span>
                        <x-ere.icon name="calendar" />
                        <span>@ethDate(now())</span>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-semibold text-[var(--muted)]">{{ __('Calendar') }}</span>
                        <button
                            type="button"
                            @click="$store.preferences.toggleCalendar()"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[var(--surface)] hover:border-[var(--line-strong)] text-[var(--ink)] text-[10px] font-semibold border border-[var(--line)] transition cursor-pointer"
                        >
                            <x-ere.icon name="calendar" />
                            <span x-text="($store.preferences?.calendar ?? 'ethiopian') === 'ethiopian' ? 'ኢትዮጵያዊ (EC)' : 'Gregorian (GC)'">ኢትዮጵያዊ (EC)</span>
                        </button>
                    </div>
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-semibold text-[var(--muted)]">{{ __('Language') }}</span>
                        <x-ere.language-switcher compact />
                    </div>
                </div>

                <div class="py-1">
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--ink)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-semibold transition">
                        <x-ere.icon name="bar-chart-2" /> {{ __('My Dashboard') }}
                    </a>
                    <a href="{{ route('listings.create') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                        <x-ere.icon name="plus" /> {{ __('Create Listing / Post Property') }}
                    </a>
                    <a href="{{ route('messages.inbox') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                        <x-ere.icon name="message-square" /> {{ __('Messages & Inquiries') }}
                    </a>
                    <a href="{{ route('favorites.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                        <x-ere.icon name="star" /> {{ __('Saved Favorites') }}
                    </a>
                    <a href="{{ url('/dashboard?tab=stays') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                        <x-ere.icon name="hotel" /> {{ __('My Stays & Host Operations') }}
                    </a>
                    <a href="{{ url('/dashboard?tab=purchases') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                        <x-ere.icon name="shopping-bag" /> {{ __('My Purchases & Bookings') }}
                    </a>
                    <a href="{{ route('invoices.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                        <x-ere.icon name="receipt" /> {{ __('My Invoices & Receipts') }}
                    </a>
                    <a href="{{ route('subscriptions.index') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                        <x-ere.icon name="crown" /> {{ __('Membership & Upgrades') }}
                    </a>
                    <a href="{{ url('/') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                        <x-ere.icon name="globe" /> {{ __('Public Marketplace') }}
                    </a>
                </div>

                <!-- Calculators & AI Suite (Moved from main navbar into User Dropdown) -->
                <div class="border-t border-[var(--line)] my-1"></div>
                <div x-data="{ calcOpen: true }">
                    <button
                        type="button"
                        @click="calcOpen = !calcOpen"
                        data-testid="nav-calculators-btn"
                        class="w-full px-4 py-1.5 flex items-center justify-between text-[10px] uppercase font-bold text-[var(--accent)] tracking-wider hover:bg-[var(--surface-2)]/60 transition cursor-pointer"
                    >
                        <span>{{ __('Calculators & AI') }}</span>
                        <x-ere.icon name="chevron-down" class="opacity-70" />
                    </button>

                    <div x-show="calcOpen" class="py-0.5">
                        @foreach($calculatorNavLinks as $calcItem)
                            <a href="{{ route($calcItem['route']) }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition" data-testid="{{ $calcItem['testid'] }}">
                                <x-ere.icon :name="$calcItem['icon']" /> {{ $calcItem['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>

                @if($isEnterpriseUser)
                    <div class="border-t border-[var(--line)] my-1"></div>
                    <div class="px-4 py-1 text-[10px] uppercase font-bold text-[var(--muted)] tracking-wider">{{ __('Enterprise & Agency') }}</div>

                    <a href="{{ route('crm.dashboard') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                        <x-ere.icon name="briefcase" /> {{ __('Agent CRM & Pipeline') }}
                    </a>
                    <a href="{{ route('portfolio.dashboard') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                        <x-ere.icon name="building-2" /> {{ __('Portfolio Dashboard') }}
                    </a>
                    <a href="{{ route('portfolio.matrix') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                        <x-ere.icon name="layout-grid" /> {{ __('Unit Inventory Matrix') }}
                    </a>
                @endif

                @if($hasAdminAccess)
                    <div class="border-t border-[var(--line)] my-1"></div>
                    <div class="px-4 py-1 text-[10px] uppercase font-bold text-[var(--accent)] tracking-wider">{{ __('Administration') }}</div>

                    <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                        <x-ere.icon name="landmark" /> {{ __('National Admin Center') }}
                    </a>
                    <a href="{{ route('admin.moderation.index') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                        <x-ere.icon name="scale" /> {{ __('Moderation Queue') }}
                    </a>
                    <a href="{{ route('admin.security') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                        <x-ere.icon name="shield-alert" /> {{ __('Security & Access') }}
                    </a>
                    @if($authUser->hasPermission('payouts.policy.manage') || $isSuperAdmin)
                        <a href="{{ route('admin.settings.financial_security') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                            <x-ere.icon name="credit-card" /> {{ __('Financial Security') }}
                        </a>
                    @endif
                    @if($isSuperAdmin)
                        <a href="{{ route('admin.rbac.index') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                            <x-ere.icon name="lock-keyhole" /> {{ __('Role & Permission Workbench') }}
                        </a>
                    @endif
                    @if($isSuperAdmin || $authUser->hasPermission('cma.view'))
                        <a href="{{ route('admin.cma.index') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                            <x-ere.icon name="palette" /> {{ __('Content & Themes (CMA)') }}
                        </a>
                    @endif
                    @if($isSuperAdmin || $authUser->hasPermission('ai_providers.view'))
                        <a href="{{ route('admin.settings.ai_providers') }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                            <x-ere.icon name="cpu" /> {{ __('AI Provider Engine') }}
                        </a>
                    @endif
                @endif

                <div class="border-t border-[var(--line)] my-1"></div>

                <form method="POST" action="{{ url('/logout') }}">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-2.5 px-4 py-2 text-left text-rose-500 hover:bg-rose-500/10 font-medium transition cursor-pointer">
                        <x-ere.icon name="log-out" /> {{ __('app.nav.logout') }}
                    </button>
                </form>
            </div>
        </div>
    @else
        <!-- Guest Login / Register Dropdown -->
        <div class="relative hidden sm:block" x-data="{ authOpen: false }" @click.outside="authOpen = false">
            <button
                type="button"
                @click="authOpen = !authOpen"
                class="px-4 py-2 rounded-full border border-white/25 bg-white/10 hover:bg-white/20 text-white text-xs font-semibold transition inline-flex items-center gap-1.5 cursor-pointer whitespace-nowrap"
            >
                <span>{{ __('app.nav.login') }}</span>
                <x-ere.icon name="chevron-down" class="opacity-80" />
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
                class="absolute right-0 mt-2 w-72 max-h-[calc(100vh-5.5rem)] overflow-y-auto rounded-[20px] bg-[var(--surface)] shadow-2xl border border-[var(--line)] py-2 z-50 text-xs text-[var(--ink)]"
            >
                <div class="px-4 py-2.5 border-b border-[var(--line)]">
                    <span class="text-[10px] font-bold uppercase tracking-wider text-[var(--accent)] block">{{ __('app.tagline') }}</span>
                    <span class="text-[11px] text-[var(--muted)] block mt-0.5">{{ __('app.currency') }}</span>
                </div>

                <div class="py-1.5">
                    <a href="{{ url('/login') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--ink)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-semibold transition">
                        <x-ere.icon name="lock-keyhole" />
                        <span>{{ __('app.nav.login') }}</span>
                    </a>
                    <a href="{{ route('register') }}" class="flex items-center gap-2.5 px-4 py-2 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition">
                        <x-ere.icon name="sparkles" />
                        <span>{{ __('Create New Account') }}</span>
                    </a>
                </div>

                <!-- Calculators & AI Suite for Guests -->
                <div class="border-t border-[var(--line)] my-1"></div>
                <div x-data="{ guestCalcOpen: false }">
                    <button
                        type="button"
                        @click="guestCalcOpen = !guestCalcOpen"
                        data-testid="nav-calculators-btn"
                        class="w-full px-4 py-2 flex items-center justify-between text-[11px] font-bold text-[var(--ink)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] transition cursor-pointer"
                    >
                        <span class="flex items-center gap-2.5">
                            <x-ere.icon name="cpu" />
                            <span>{{ __('Calculators & AI') }}</span>
                        </span>
                        <x-ere.icon name="chevron-down" class="opacity-70" />
                    </button>

                    <div x-show="guestCalcOpen" x-cloak class="py-1 bg-[var(--surface-2)]/50 border-t border-[var(--line)]/60">
                        @foreach($calculatorNavLinks as $calcItem)
                            <a href="{{ route($calcItem['route']) }}" class="flex items-center gap-2.5 px-4 py-1.5 text-[var(--muted)] hover:bg-[var(--surface-2)] hover:text-[var(--accent)] font-medium transition" data-testid="{{ $calcItem['testid'] }}">
                                <x-ere.icon :name="$calcItem['icon']" /> {{ $calcItem['label'] }}
                            </a>
                        @endforeach
                    </div>
                </div>

                <div class="px-4 py-3 border-t border-[var(--line)] bg-[var(--surface-2)]/60 space-y-2.5">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-semibold text-[var(--muted)]">{{ __('Calendar') }}</span>
                        <button
                            type="button"
                            @click="$store.preferences.toggleCalendar()"
                            class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-[var(--surface)] hover:border-[var(--line-strong)] text-[var(--ink)] text-[10px] font-semibold border border-[var(--line)] transition cursor-pointer"
                        >
                            <x-ere.icon name="calendar" />
                            <span x-text="($store.preferences?.calendar ?? 'ethiopian') === 'ethiopian' ? 'ኢትዮጵያዊ (EC)' : 'Gregorian (GC)'">ኢትዮጵያዊ (EC)</span>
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

    @if($showMobileMenuTrigger)
        <button
            type="button"
            @click="mobileMenuOpen = true"
            class="icon-btn inline-flex lg:hidden"
            aria-label="Open Platform Navigation Menu"
        >
            <x-ere.icon name="menu" />
        </button>
    @endif
</div>
