<x-ere.dashboard-shell
    :title="__('Personal Workspace')"
    :subtitle="__('Manage your property listings, stays, tenant leases, and client transactions.')"
    activeWorkspace="personal"
    activeNav="overview"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => __('Personal Workspace')]
    ]"
>
    <x-slot:actions>
        <a
            href="{{ route('listings.create') }}"
            class="viva-btn-orange inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full text-xs font-bold shadow-md"
        >
            <span class="text-sm font-bold leading-none">+</span>
            <span>{{ __('Create Listing') }}</span>
        </a>
    </x-slot:actions>

    <div class="space-y-6" x-data="{
        activeTab: '{{ $activeTab }}',
        tabs: ['overview', 'listings', 'stays', 'purchases', 'profile'],
        init() {
            window.addEventListener('popstate', () => {
                const tab = new URL(window.location.href).searchParams.get('tab') || 'overview';
                this.activeTab = this.tabs.includes(tab) ? tab : 'overview';
            });
        },
        setTab(tab) {
            if (!this.tabs.includes(tab)) {
                return;
            }

            this.activeTab = tab;
            const url = new URL(window.location.href);
            if (url.searchParams.get('tab') !== tab) {
                url.searchParams.set('tab', tab);
                window.history.pushState({ tab }, '', url);
            }
        },
        handleTabKeydown(event, currentTab) {
            const currentIndex = this.tabs.indexOf(currentTab);
            let nextIndex = currentIndex;

            if (event.key === 'ArrowRight') {
                nextIndex = (currentIndex + 1) % this.tabs.length;
            } else if (event.key === 'ArrowLeft') {
                nextIndex = (currentIndex - 1 + this.tabs.length) % this.tabs.length;
            } else if (event.key === 'Home') {
                nextIndex = 0;
            } else if (event.key === 'End') {
                nextIndex = this.tabs.length - 1;
            } else {
                return;
            }

            event.preventDefault();
            const nextTab = this.tabs[nextIndex];
            this.setTab(nextTab);
            this.$nextTick(() => document.getElementById(`dashboard-tab-${nextTab}`)?.focus());
        }
    }">
        <div class="space-y-6">
            @if(session('status') || session('success'))
                <div class="p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/25 text-xs font-semibold text-[var(--accent)]">
                    {{ session('status') ?? session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-800">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Hero Header: User Identity & Trust Summary -->
            <div class="haven-card haven-reveal p-6 sm:p-8">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="flex items-start sm:items-center gap-4 min-w-0">
                        <div class="w-16 h-16 rounded-full text-white font-display font-extrabold text-xl flex items-center justify-center shadow-md ring-2 ring-[#f15a24]/25 shrink-0" style="background:linear-gradient(145deg,#0e2238,#f15a24)">
                            {{ strtoupper(substr($user->name, 0, 2)) }}
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h1 class="text-2xl font-semibold text-[var(--ink)] tracking-tight break-words">{{ $user->name }}</h1>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[var(--accent-soft)] text-[var(--accent)] shadow-xs">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[var(--accent)]"></span>
                                    Verified Level {{ $user->verification_level }}
                                </span>
                                @if($hostProfile)
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[var(--accent-soft)] text-[var(--accent)] border border-[var(--line)]">
                                        <x-ere.icon name="hotel" />
                                        <span>Host</span>
                                    </span>
                                @endif
                                @if($user->isAgent())
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]">
                                        <x-ere.icon name="briefcase" />
                                        <span>Licensed Agent</span>
                                    </span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-3 text-xs text-[var(--muted)] mt-2">
                                <span class="flex items-center gap-1 font-mono text-[var(--ink)]"><x-ere.icon name="smartphone" class="text-[var(--accent)]" /> {{ $user->phone }}</span>
                                <span>•</span>
                                <span>Privacy: <code class="bg-[var(--surface-2)] px-2 py-0.5 rounded-md text-[var(--ink)] border border-[var(--line)] font-medium">{{ $user->phone_privacy?->value ?? 'show_phone' }}</code></span>
                                <span>•</span>
                                <span>Language: <strong class="text-[var(--ink)]">{{ strtoupper($user->preferred_locale ?? 'en') }}</strong></span>
                                @if($user->email)
                                    <span>•</span>
                                    <span class="inline-flex items-center gap-1"><x-ere.icon name="mail" class="text-[var(--accent)]" /> {{ $user->email }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <a
                            href="{{ route('messages.inbox') }}"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full border border-[var(--line)] text-[var(--ink)] hover:bg-[var(--surface-2)] text-xs font-semibold transition"
                        >
                            <x-ere.icon name="message-circle" />
                            <span>Inbox</span>
                        </a>
                    </div>
                </div>

                <!-- Navigation Tabs -->
                <div class="mt-8 border-t border-[var(--line)] pt-4">
                    <nav role="tablist" class="flex space-x-2 overflow-x-auto p-1.5 bg-[var(--surface-2)] rounded-full border border-[var(--line)]" aria-label="Dashboard Sections">
                        <button
                            id="dashboard-tab-overview"
                            type="button"
                            role="tab"
                            aria-controls="dashboard-panel-overview"
                            aria-selected="{{ $activeTab === 'overview' ? 'true' : 'false' }}"
                            :aria-selected="activeTab === 'overview'"
                            tabindex="{{ $activeTab === 'overview' ? '0' : '-1' }}"
                            :tabindex="activeTab === 'overview' ? 0 : -1"
                            @click="setTab('overview')"
                            @keydown="handleTabKeydown($event, 'overview')"
                            :class="activeTab === 'overview'
                                ? 'bg-[#0e2238] text-white dark:bg-[#f15a24] font-semibold shadow-sm'
                                : 'text-[var(--muted)] hover:text-[var(--ink)] font-medium'"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs transition shrink-0 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]"
                        >
                            <span class="inline-flex items-center gap-1.5"><x-ere.icon name="bar-chart-2" /> <span>{{ __('Overview') }}</span></span>
                        </button>

                        <!-- Tab: My Listings -->
                        <button
                            id="dashboard-tab-listings"
                            type="button"
                            role="tab"
                            aria-controls="dashboard-panel-listings"
                            aria-selected="{{ $activeTab === 'listings' ? 'true' : 'false' }}"
                            :aria-selected="activeTab === 'listings'"
                            tabindex="{{ $activeTab === 'listings' ? '0' : '-1' }}"
                            :tabindex="activeTab === 'listings' ? 0 : -1"
                            @click="setTab('listings')"
                            @keydown="handleTabKeydown($event, 'listings')"
                            :class="activeTab === 'listings'
                                ? 'bg-[#0e2238] text-white dark:bg-[#f15a24] font-semibold shadow-sm'
                                : 'text-[var(--muted)] hover:text-[var(--ink)] font-medium'"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs transition shrink-0 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]"
                        >
                            <span class="inline-flex items-center gap-1.5"><x-ere.icon name="home" /> <span>My Listings</span></span>
                            <span
                                :class="activeTab === 'listings' ? 'bg-[#f15a24] text-white dark:bg-white/20' : 'bg-[var(--line-strong)] text-[var(--ink-2)]'"
                                class="px-2 py-0.5 text-[11px] rounded-full font-bold"
                            >
                                {{ $listingsCounts['total'] }}
                            </span>
                        </button>

                        <!-- Tab: My Stays -->
                        <button
                            id="dashboard-tab-stays"
                            type="button"
                            role="tab"
                            aria-controls="dashboard-panel-stays"
                            aria-selected="{{ $activeTab === 'stays' ? 'true' : 'false' }}"
                            :aria-selected="activeTab === 'stays'"
                            tabindex="{{ $activeTab === 'stays' ? '0' : '-1' }}"
                            :tabindex="activeTab === 'stays' ? 0 : -1"
                            @click="setTab('stays')"
                            @keydown="handleTabKeydown($event, 'stays')"
                            :class="activeTab === 'stays'
                                ? 'bg-[#0e2238] text-white dark:bg-[#f15a24] font-semibold shadow-sm'
                                : 'text-[var(--muted)] hover:text-[var(--ink)] font-medium'"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs transition shrink-0 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]"
                        >
                            <span class="inline-flex items-center gap-1.5"><x-ere.icon name="hotel" /> <span>My Stays</span></span>
                            @if($hostProfile && $stayKpis['staysCount'] > 0)
                                <span
                                    :class="activeTab === 'stays' ? 'bg-[#f15a24] text-white dark:bg-white/20' : 'bg-[var(--line-strong)] text-[var(--ink-2)]'"
                                    class="px-2 py-0.5 text-[11px] rounded-full font-bold"
                                >
                                    {{ $stayKpis['staysCount'] }}
                                </span>
                            @endif
                        </button>

                        <!-- Tab: My Purchases & Bookings -->
                        <button
                            id="dashboard-tab-purchases"
                            type="button"
                            role="tab"
                            aria-controls="dashboard-panel-purchases"
                            aria-selected="{{ $activeTab === 'purchases' ? 'true' : 'false' }}"
                            :aria-selected="activeTab === 'purchases'"
                            tabindex="{{ $activeTab === 'purchases' ? '0' : '-1' }}"
                            :tabindex="activeTab === 'purchases' ? 0 : -1"
                            @click="setTab('purchases')"
                            @keydown="handleTabKeydown($event, 'purchases')"
                            :class="activeTab === 'purchases'
                                ? 'bg-[#0e2238] text-white dark:bg-[#f15a24] font-semibold shadow-sm'
                                : 'text-[var(--muted)] hover:text-[var(--ink)] font-medium'"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs transition shrink-0 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]"
                        >
                            <span class="inline-flex items-center gap-1.5"><x-ere.icon name="shopping-bag" /> <span>My Purchases &amp; Bookings</span></span>
                            @php
                                $totalConsumer = $consumerCounts['guestBookings'] + $consumerCounts['rentalApplications'] + $consumerCounts['leases'] + $consumerCounts['reservations'] + ($consumerCounts['salesContracts'] ?? 0) + $consumerCounts['offers'];
                            @endphp
                            @if($totalConsumer > 0)
                                <span
                                    :class="activeTab === 'purchases' ? 'bg-[#f15a24] text-white dark:bg-white/20' : 'bg-[var(--line-strong)] text-[var(--ink-2)]'"
                                    class="px-2 py-0.5 text-[11px] rounded-full font-bold"
                                >
                                    {{ $totalConsumer }}
                                </span>
                            @endif
                        </button>

                        <!-- Tab: My Profile & Business -->
                        <button
                            id="dashboard-tab-profile"
                            type="button"
                            role="tab"
                            aria-controls="dashboard-panel-profile"
                            aria-selected="{{ $activeTab === 'profile' ? 'true' : 'false' }}"
                            :aria-selected="activeTab === 'profile'"
                            tabindex="{{ $activeTab === 'profile' ? '0' : '-1' }}"
                            :tabindex="activeTab === 'profile' ? 0 : -1"
                            @click="setTab('profile')"
                            @keydown="handleTabKeydown($event, 'profile')"
                            :class="activeTab === 'profile'
                                ? 'bg-[#0e2238] text-white dark:bg-[#f15a24] font-semibold shadow-sm'
                                : 'text-[var(--muted)] hover:text-[var(--ink)] font-medium'"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs transition shrink-0 cursor-pointer focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]"
                        >
                            <span class="inline-flex items-center gap-1.5"><x-ere.icon name="user" /> <span>My Profile &amp; Business</span></span>
                        </button>
                    </nav>
                </div>
            </div>

            <!-- Account overview: summarize the most useful actions and activity before the detailed workspaces. -->
            <div
                id="dashboard-panel-overview"
                role="tabpanel"
                aria-labelledby="dashboard-tab-overview"
                tabindex="0"
                @if($activeTab !== 'overview') x-cloak @endif
                x-show="activeTab === 'overview'"
                class="haven-tab-panel space-y-6"
            >
                <div class="haven-card p-6 sm:p-8">
                    <span class="text-xs font-semibold uppercase tracking-wider text-[var(--accent)]">{{ __('Workspace overview') }}</span>
                    <h2 class="font-display mt-2 text-xl sm:text-2xl font-semibold tracking-tight text-[var(--ink)]">{{ __('Your account at a glance') }}</h2>
                    <p class="mt-2 max-w-2xl text-sm text-[var(--muted)]">
                        {{ __('See your listings, transactions, saved properties, and verification progress in one place.') }}
                    </p>
                </div>

                <div class="haven-stagger grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
                    <a href="{{ route('dashboard', ['tab' => 'listings']) }}" class="haven-card-hover p-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]">
                        <span class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('Published listings') }}</span>
                        <span class="font-display mt-2 block text-3xl font-semibold tabular-nums text-[var(--ink)]">{{ $listingsCounts['published'] }}</span>
                        <span class="mt-1 block text-xs text-[var(--muted)]">{{ $listingsCounts['draft'] }} {{ __('drafts') }} · {{ $listingsCounts['pending'] }} {{ __('under review') }}</span>
                    </a>

                    <a href="{{ route('dashboard', ['tab' => 'purchases']) }}" class="haven-card-hover p-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]">
                        <span class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('Purchases & bookings') }}</span>
                        <span class="font-display mt-2 block text-3xl font-semibold tabular-nums text-[var(--ink)]">{{ $totalConsumer }}</span>
                        <span class="mt-1 block text-xs text-[var(--muted)]">{{ __('Applications, reservations, and offers') }}</span>
                    </a>

                    <a href="{{ route('dashboard', ['tab' => 'purchases']) }}" class="haven-card-hover p-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]">
                        <span class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('Saved favorites') }}</span>
                        <span class="font-display mt-2 block text-3xl font-semibold tabular-nums text-[var(--ink)]">{{ $consumerCounts['favorites'] }}</span>
                        <span class="mt-1 block text-xs text-[var(--muted)]">{{ __('Properties you saved to revisit') }}</span>
                    </a>

                    <a href="{{ route('dashboard', ['tab' => 'profile']) }}#profile-trust-verification" class="haven-card-hover p-5 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]">
                        <span class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('Verification progress') }}</span>
                        <span class="font-display mt-2 block text-3xl font-semibold tabular-nums text-[var(--ink)]">{{ (int) $user->verification_level }} / 5</span>
                        <span class="mt-1 block text-xs text-[var(--muted)]">{{ __('Review your account trust levels') }}</span>
                    </a>
                </div>
            </div>

            <!-- ============================================================== -->
            <!-- SECTION 1: MY LISTINGS TAB -->
            <!-- ============================================================== -->
            <div
                id="dashboard-panel-listings"
                role="tabpanel"
                aria-labelledby="dashboard-tab-listings"
                tabindex="0"
                @if($activeTab !== 'listings') x-cloak @endif
                x-show="activeTab === 'listings'"
                class="haven-tab-panel space-y-6"
            >
                <!-- Metrics Bar -->
                <div class="haven-stagger grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div class="haven-card-hover p-6">
                        <span class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Active Published</span>
                        <div class="mt-2 flex items-baseline gap-2">
                            <span class="font-display text-2xl sm:text-3xl font-semibold text-[var(--ink)] tabular-nums">{{ $listingsCounts['published'] }}</span>
                            <span class="text-xs text-[var(--accent)] font-semibold">Live</span>
                        </div>
                    </div>
                    <div class="haven-card-hover p-6">
                        <span class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">In Draft</span>
                        <div class="mt-2 flex items-baseline gap-2">
                            <span class="font-display text-2xl sm:text-3xl font-semibold text-[var(--ink)] tabular-nums">{{ $listingsCounts['draft'] }}</span>
                            <span class="text-xs text-[var(--muted)] font-medium">Unsubmitted</span>
                        </div>
                    </div>
                    <div class="haven-card-hover p-6">
                        <span class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Under Review</span>
                        <div class="mt-2 flex items-baseline gap-2">
                            <span class="font-display text-2xl sm:text-3xl font-semibold text-[var(--ink)] tabular-nums">{{ $listingsCounts['pending'] }}</span>
                            <span class="text-xs text-amber-700 dark:text-amber-400 font-semibold">Moderation</span>
                        </div>
                    </div>
                    <div class="haven-card-hover p-6">
                        <span class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Engagement</span>
                        <div class="mt-2 flex items-baseline gap-2">
                            <span class="font-display text-2xl sm:text-3xl font-semibold text-[var(--ink)] tabular-nums">{{ $listingsCounts['totalViews'] }}</span>
                            <span class="text-xs text-[var(--muted)] font-medium">Views • {{ $listingsCounts['totalFavorites'] }} Saves</span>
                        </div>
                    </div>
                </div>

                <!-- Listings Grid -->
                <div class="haven-card p-6 sm:p-8">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
                        <div>
                            <h2 class="text-lg sm:text-xl font-semibold text-[var(--ink)]">Commercial &amp; Property Listings</h2>
                            <p class="text-xs text-[var(--muted)] mt-0.5">Properties you own or publish for sale, rent, lease, or land development.</p>
                        </div>
                        <a href="{{ route('listings.create') }}" class="px-4 py-2 rounded-full bg-[var(--ink)] hover:bg-[var(--accent-2)] text-[var(--on-accent)] text-xs font-semibold transition shadow-xs">
                            + New Listing
                        </a>
                    </div>

                    @if($listings->isEmpty())
                        <div class="text-center py-14 px-4 rounded-3xl border border-dashed border-[var(--line)] bg-[var(--surface-2)]">
                            <span class="w-12 h-12 rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] inline-flex items-center justify-center"><x-ere.icon name="building" /></span>
                            <h3 class="mt-3 text-base font-semibold text-[var(--ink)]">No listings published yet</h3>
                            <p class="mt-1 text-xs text-[var(--muted)] max-w-md mx-auto">
                                You can list a residential villa, apartment, commercial office lease, plot of land, or development project using your unified account.
                            </p>
                            <div class="mt-5">
                                <a
                                    href="{{ route('listings.create') }}"
                                    class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-[var(--ink)] hover:bg-[var(--accent-2)] text-[var(--on-accent)] text-xs font-semibold shadow-xs transition"
                                >
                                    <span>+</span> Start listing wizard
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="divide-y divide-[var(--line)]">
                            @foreach($listings as $item)
                                @php
                                    $st = is_object($item->status) && enum_exists($item->status::class) ? $item->status->value : (string) $item->status;
                                    $mode = $item->listingType?->transaction_mode ?? 'BUY';
                                    $isLand = $item->property?->category?->code === 'LND';
                                @endphp
                                <div class="py-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                                    <div class="flex items-center gap-4 min-w-0">
                                        <div class="w-16 h-16 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] overflow-hidden shrink-0 flex items-center justify-center">
                                            @if($item->property && $item->property->coverImage)
                                                <img src="{{ Storage::url($item->property->coverImage->webp_medium_path ?? $item->property->coverImage->original_sanitized_path) }}" alt="" class="w-full h-full object-cover">
                                            @else
                                                <span class="text-[var(--accent)]"><x-ere.icon :name="$isLand ? 'map-pin' : ($mode === 'RENT' ? 'key' : 'home')" /></span>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h4 class="text-sm font-semibold text-[var(--ink)] truncate">
                                                    {{ $item->property?->title_en ?? 'Untitled Property' }}
                                                </h4>
                                                <!-- Mode Badge -->
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider
                                                    {{ $mode === 'BUY' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : '' }}
                                                    {{ $mode === 'RENT' ? 'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]' : '' }}
                                                    {{ $mode === 'LEASE' ? 'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]' : '' }}
                                                    {{ $mode === 'STAY' ? 'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]' : '' }}
                                                    {{ $mode === 'NEW_PROJECTS' ? 'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]' : '' }}
                                                ">
                                                    {{ $isLand ? 'Land • ' . $mode : $mode }}
                                                </span>
                                                <!-- Status Badge -->
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold
                                                    {{ $st === 'published' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : '' }}
                                                    {{ $st === 'draft' ? 'bg-[var(--surface-2)] text-[var(--muted)] border border-[var(--line)]' : '' }}
                                                    {{ in_array($st, ['pending_review', 'under_moderation']) ? 'bg-amber-100 text-amber-900' : '' }}
                                                    {{ $st === 'rejected' ? 'bg-rose-100 text-rose-900' : '' }}
                                                    {{ $st === 'paused' ? 'bg-[var(--surface-2)] text-[var(--ink)]' : '' }}
                                                ">
                                                    {{ ucfirst(str_replace('_', ' ', $st)) }}
                                                </span>
                                            </div>
                                            <p class="text-xs text-[var(--muted)] mt-1">
                                                Code: <span class="font-mono text-[var(--ink)]">{{ $item->property?->property_code ?? 'Pending' }}</span>
                                                • {{ $item->property?->city?->name_en ?? 'Addis Ababa' }}
                                                @if($item->property?->subcity), {{ $item->property->subcity->name_en }}@endif
                                                • Price: <strong class="text-[var(--ink)]">ETB {{ number_format((float) $item->price_etb) }}</strong>
                                                <span class="text-[11px] text-[var(--muted)]">/ {{ $item->price_period ?? 'total' }}</span>
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 self-end sm:self-center shrink-0">
                                        @if($item->slug)
                                            <a href="{{ route('listings.show', $item->slug) }}" class="px-3.5 py-1.5 rounded-full border border-[var(--line)] hover:bg-[var(--surface-2)] text-xs font-semibold text-[var(--ink)] transition">
                                                View public
                                            </a>
                                        @endif
                                        <a href="{{ route('listings.wizard', ['type' => strtolower($mode), 'property_id' => $item->property_id]) }}" class="px-3.5 py-1.5 rounded-full bg-[var(--ink)] hover:bg-[var(--accent-2)] text-xs font-semibold text-[var(--on-accent)] transition">
                                            Manage
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                @if(isset($receivedOffers) && $receivedOffers->isNotEmpty())
                    <div class="haven-card p-6 sm:p-8 space-y-4">
                        <div>
                            <h3 class="font-display text-base font-semibold text-[var(--ink)]">Received Property Offers ({{ $receivedOffers->count() }})</h3>
                            <p class="text-xs text-[var(--muted)]">Review buyer offers, submit counteroffers, accept, or reject active proposals.</p>
                        </div>
                        <div class="divide-y divide-[var(--line)]">
                            @foreach($receivedOffers as $recOffer)
                                <x-ere.offer-turn-controls :offer="$recOffer" partyRole="seller" />
                            @endforeach
                        </div>
                    </div>
                @endif

                @if(isset($sellerViewings) && $sellerViewings->isNotEmpty())
                    <div class="haven-card p-6 sm:p-8 space-y-4">
                        <div>
                            <h3 class="font-display text-base font-semibold text-[var(--ink)]">Incoming Viewing Appointments ({{ $sellerViewings->count() }})</h3>
                            <p class="text-xs text-[var(--muted)]">Confirm, complete, or manage requested property tours.</p>
                        </div>
                        <div class="divide-y divide-[var(--line)]">
                            @foreach($sellerViewings as $sv)
                                <x-ere.viewing-list-item :viewing="$sv" role="seller" />
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- ============================================================== -->
            <!-- SECTION 2: MY STAYS TAB (HOST OPERATIONS) -->
            <!-- ============================================================== -->
            <div
                id="dashboard-panel-stays"
                role="tabpanel"
                aria-labelledby="dashboard-tab-stays"
                tabindex="0"
                @if($activeTab !== 'stays') x-cloak @endif
                x-show="activeTab === 'stays'"
                class="haven-tab-panel space-y-6"
            >
                @if(!$hostProfile)
                    <!-- Welcoming Host Onboarding Empty State -->
                    <div class="haven-card p-8 sm:p-12 text-center max-w-3xl mx-auto">
                        <div class="w-16 h-16 rounded-2xl bg-[var(--surface-2)] text-[var(--accent)] flex items-center justify-center mx-auto border border-[var(--line)]">
                            <x-ere.icon name="hotel" />
                        </div>
                        <h2 class="mt-4 text-xl font-semibold text-[var(--ink)]">Start Hosting with ERE Short Stays</h2>
                        <p class="mt-2 text-sm text-[var(--muted)] leading-relaxed">
                            Turn your residential villa, serviced apartment, or guesthouse into a verified short-stay accommodation. Reach business travelers, diaspora visitors, and verified Ethiopian guests with secure escrow payouts in Ethiopian Birr (ETB).
                        </p>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-8 text-left">
                            <div class="p-4 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)]">
                                <span class="text-[var(--accent)]"><x-ere.icon name="shield-check" /></span>
                                <h4 class="mt-2 text-xs font-semibold text-[var(--ink)]">Verified Guests Only</h4>
                                <p class="mt-1 text-[11px] text-[var(--muted)]">Level 1+ verified phone numbers and identity checks prior to check-in.</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)]">
                                <span class="text-[var(--accent)]"><x-ere.icon name="calendar" /></span>
                                <h4 class="mt-2 text-xs font-semibold text-[var(--ink)]">Full Calendar Control</h4>
                                <p class="mt-1 text-[11px] text-[var(--muted)]">Set nightly rates, weekend rates, minimum stays, and iCal synchronisation.</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)]">
                                <span class="text-[var(--accent)]"><x-ere.icon name="credit-card" /></span>
                                <h4 class="mt-2 text-xs font-semibold text-[var(--ink)]">Guaranteed ETB Payouts</h4>
                                <p class="mt-1 text-[11px] text-[var(--muted)]">Automated payouts directly to Telebirr, CBE, or Awash Bank accounts.</p>
                            </div>
                        </div>

                        <!-- Host Profile Setup Trigger Form -->
                        <div class="mt-8 pt-6 border-t border-[var(--line)]">
                            <form method="POST" action="{{ route('host.profile.store') }}" class="max-w-md mx-auto space-y-4 text-left">
                                @csrf
                                <div>
                                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1">Host Display Name</label>
                                    <input type="text" name="display_name" value="{{ $user->name }}" required class="haven-input text-xs">
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1">Host Type</label>
                                        <select name="host_type" class="haven-select text-xs">
                                            <option value="individual_owner">Individual Owner</option>
                                            <option value="property_manager">Property Manager</option>
                                            <option value="guesthouse">Guesthouse</option>
                                            <option value="hotel">Hotel</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1">Payout Schedule</label>
                                        <select name="payout_schedule" class="haven-select text-xs">
                                            <option value="after_checkin">After check-in</option>
                                            <option value="weekly">Weekly</option>
                                            <option value="monthly">Monthly</option>
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" class="w-full btn btn-primary haven-btn-press justify-center text-xs cursor-pointer">
                                    Activate hosting &amp; create stay listing
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <!-- Active Host Dashboard Overview -->
                    <div class="haven-stagger grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <div class="haven-card-hover p-5">
                            <span class="text-xs font-semibold text-[var(--muted)]">Managed Stays</span>
                            <div class="mt-1 flex items-baseline gap-2">
                                <span class="font-display text-2xl font-semibold text-[var(--ink)] tabular-nums">{{ $stayKpis['staysCount'] }}</span>
                                <span class="text-xs text-[var(--muted)]">Active units</span>
                            </div>
                        </div>
                        <div class="haven-card-hover p-5">
                            <span class="text-xs font-semibold text-[var(--muted)]">Upcoming Arrivals</span>
                            <div class="mt-1 flex items-baseline gap-2">
                                <span class="font-display text-2xl font-semibold text-[var(--ink)] tabular-nums">{{ $stayKpis['upcomingCheckins'] }}</span>
                                <span class="text-xs text-amber-700 dark:text-amber-400 font-medium">Check-ins pending</span>
                            </div>
                        </div>
                        <div class="haven-card-hover p-5">
                            <span class="text-xs font-semibold text-[var(--muted)]">Current In-House</span>
                            <div class="mt-1 flex items-baseline gap-2">
                                <span class="font-display text-2xl font-semibold text-[var(--ink)] tabular-nums">{{ $stayKpis['currentGuests'] }}</span>
                                <span class="text-xs text-[var(--accent)] font-semibold">Checked in</span>
                            </div>
                        </div>
                        <div class="rounded-2xl bg-gradient-to-br from-[#0e2238] to-[#173454] text-white p-5 border border-white/10 shadow-md">
                            <span class="text-xs font-semibold text-white/70">Earned Revenue</span>
                            <div class="mt-1 flex items-baseline gap-2">
                                <span class="font-display text-2xl font-extrabold text-[#ff8e66] tabular-nums">ETB {{ number_format($stayKpis['totalRevenueEtb']) }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Stay Properties & Units -->
                    <div class="haven-card p-6 sm:p-8 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="text-base font-semibold text-[var(--ink)]">Stay Accommodation Units</h3>
                                <p class="text-xs text-[var(--muted)]">Configured stay profiles, nightly rates, and unit availability.</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('listings.wizard', ['type' => 'stay']) }}" class="px-4 py-1.5 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] hover:bg-[var(--accent-2)] hover:text-[var(--on-accent)] text-xs font-semibold transition">
                                    + Add Stay Listing
                                </a>
                                <a href="{{ route('host.profile') }}" class="px-4 py-1.5 rounded-full border border-[var(--line)] text-[var(--ink)] hover:bg-[var(--surface-2)] text-xs font-semibold transition">
                                    Host settings
                                </a>
                            </div>
                        </div>

                        @if($hostProfile->stayProfiles->isEmpty())
                            <div class="text-center py-8 px-4 rounded-2xl border border-dashed border-[var(--line)] bg-[var(--surface-2)]">
                                <span class="w-11 h-11 rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] inline-flex items-center justify-center"><x-ere.icon name="bed" /></span>
                                <p class="mt-2 text-xs text-[var(--muted)]">Your host profile is active, but you have not linked a stay listing yet.</p>
                                <a href="{{ route('listings.wizard', ['type' => 'stay']) }}" class="mt-3 inline-block px-5 py-2 rounded-full bg-[var(--ink)] hover:bg-[var(--accent-2)] text-[var(--on-accent)] text-xs font-semibold transition">
                                    Publish your first stay
                                </a>
                            </div>
                        @else
                            <div class="divide-y divide-[var(--line)]">
                                @foreach($hostProfile->stayProfiles as $stay)
                                    <div class="py-3 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h4 class="text-sm font-semibold text-[var(--ink)]">{{ $stay->property?->title_en ?? 'Short Stay Accommodation' }}</h4>
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[var(--accent-soft)] text-[var(--accent)]">
                                                    {{ ucfirst(str_replace('_', ' ', $stay->accommodation_model ?? 'entire_place')) }}
                                                </span>
                                            </div>
                                            <p class="text-xs text-[var(--muted)] mt-0.5">
                                                Rate: <strong class="text-[var(--ink)]">ETB {{ number_format((float) $stay->base_nightly_rate_etb) }}/night</strong>
                                                @if($stay->weekend_nightly_rate_etb) • Weekend: ETB {{ number_format((float) $stay->weekend_nightly_rate_etb) }}@endif
                                                • Max {{ $stay->max_guests ?? 2 }} guests
                                                • {{ $stay->accommodationUnits->count() }} units
                                            </p>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            @if($stay->listing && $stay->listing->slug)
                                                <a href="{{ route('stays.show', $stay->listing->slug) }}" class="px-3.5 py-1.5 rounded-full border border-[var(--line)] hover:bg-[var(--surface-2)] text-xs font-semibold text-[var(--ink)] transition">
                                                    View public
                                                </a>
                                            @endif
                                            <a href="{{ route('host.dashboard') }}" class="px-3.5 py-1.5 rounded-full bg-[var(--ink)] hover:bg-[var(--accent-2)] text-[var(--on-accent)] text-xs font-semibold transition">
                                                Calendar &amp; rates
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <!-- Upcoming Guest Reservations -->
                    <div class="haven-card p-6 sm:p-8 space-y-4">
                        <h3 class="text-base font-semibold text-[var(--ink)]">Recent Guest Reservations</h3>
                        @if($hostBookings->isEmpty())
                            <p class="text-xs text-[var(--muted)] py-4">No reservations booked yet for your stays.</p>
                        @else
                            <div class="divide-y divide-[var(--line)]">
                                @foreach($hostBookings as $hb)
                                    @php
                                        $hbst = is_object($hb->status) && enum_exists($hb->status::class) ? $hb->status->value : (string) $hb->status;
                                    @endphp
                                    <div class="py-3 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <strong class="font-mono text-[var(--ink)]">{{ $hb->booking_code }}</strong>
                                                <span class="text-[var(--muted)]">Guest: <strong class="text-[var(--ink)]">{{ $hb->guest?->name ?? 'Guest' }}</strong></span>
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[var(--accent-soft)] text-[var(--accent)]">
                                                    {{ ucfirst($hbst) }}
                                                </span>
                                            </div>
                                            <p class="text-[var(--muted)] mt-0.5">
                                                {{ $hb->check_in_date?->format('M d, Y') ?? $hb->check_in_date }} &rarr; {{ $hb->check_out_date?->format('M d, Y') ?? $hb->check_out_date }}
                                                ({{ $hb->nights_count }} nights)
                                                • Total: <strong class="text-[var(--ink)]">ETB {{ number_format((float) $hb->total_amount_etb) }}</strong>
                                            </p>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                                            <a href="{{ route('stays.trip', $hb->uuid) }}" class="px-3.5 py-1.5 rounded-full bg-[var(--ink)] text-[var(--surface)] hover:bg-[var(--accent)] hover:text-white font-semibold transition">
                                                Manage Reservation
                                            </a>
                                            <a href="{{ route('messages.inbox') }}" class="px-3.5 py-1.5 rounded-full border border-[var(--line)] text-[var(--ink)] hover:bg-[var(--surface-2)] font-semibold transition">
                                                Message guest
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endif
            </div>

            <!-- ============================================================== -->
            <!-- SECTION 3: MY PURCHASES & BOOKINGS TAB -->
            <!-- ============================================================== -->
            <div
                id="dashboard-panel-purchases"
                role="tabpanel"
                aria-labelledby="dashboard-tab-purchases"
                tabindex="0"
                @if($activeTab !== 'purchases') x-cloak @endif
                x-show="activeTab === 'purchases'"
                class="haven-tab-panel space-y-6"
            >

                <!-- 1. Guest Stay Reservations -->
                <div class="haven-card p-6 sm:p-8 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-base font-semibold text-[var(--ink)]">Guest Stay Bookings</h3>
                            <p class="text-xs text-[var(--muted)]">Short stays and vacation accommodations reserved by you.</p>
                        </div>
                        <a href="{{ route('stays.index') }}" class="px-4 py-1.5 rounded-full bg-[var(--surface-2)] text-[var(--ink)] hover:bg-[var(--ink)] hover:text-[var(--on-accent)] text-xs font-semibold transition">
                            Explore stays
                        </a>
                    </div>

                    @if($guestBookings->isEmpty())
                        <div class="text-center py-6 px-4 rounded-2xl border border-dashed border-[var(--line)] bg-[var(--surface-2)]">
                            <span class="w-11 h-11 rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] inline-flex items-center justify-center"><x-ere.icon name="umbrella" /></span>
                            <p class="mt-2 text-xs text-[var(--muted)]">No short stays reserved yet.</p>
                            <a href="{{ route('stays.index') }}" class="mt-2 inline-block text-xs font-semibold text-[var(--accent)] hover:underline">
                                Browse Ethiopian stays &rarr;
                            </a>
                        </div>
                    @else
                        <div class="divide-y divide-[var(--line)]">
                            @foreach($guestBookings as $gb)
                                @php
                                    $gbst = is_object($gb->status) && enum_exists($gb->status::class) ? $gb->status->value : (string) $gb->status;
                                @endphp
                                <div class="py-3 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h4 class="text-sm font-semibold text-[var(--ink)]">{{ $gb->property?->title_en ?? 'Accommodation' }}</h4>
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[var(--accent-soft)] text-[var(--accent)]">
                                                {{ ucfirst($gbst) }}
                                            </span>
                                        </div>
                                        <p class="text-[var(--muted)] mt-0.5">
                                            Code: <span class="font-mono text-[var(--ink)]">{{ $gb->booking_code }}</span>
                                            • Host: <strong class="text-[var(--ink)]">{{ $gb->host?->display_name ?? 'Host' }}</strong>
                                            • {{ $gb->check_in_date?->format('M d, Y') ?? $gb->check_in_date }} &rarr; {{ $gb->check_out_date?->format('M d, Y') ?? $gb->check_out_date }}
                                            • <strong class="text-[var(--ink)]">ETB {{ number_format((float) $gb->total_amount_etb) }}</strong>
                                        </p>
                                    </div>
                                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                                        @if($gbst === 'awaiting_payment')
                                            <a href="{{ route('payments.checkout', ['payable_type' => \App\Domains\Booking\Models\Booking::class, 'payable_id' => $gb->id]) }}" class="px-3.5 py-1.5 rounded-full bg-[var(--accent)] text-white hover:bg-[var(--accent-2)] font-semibold transition">
                                                Pay Now &rarr;
                                            </a>
                                        @endif
                                        <a href="{{ route('stays.trip', $gb->uuid) }}" class="px-3.5 py-1.5 rounded-full bg-[var(--ink)] text-[var(--surface)] hover:bg-[var(--accent)] hover:text-white font-semibold transition">
                                            Trip &amp; Access Vault
                                        </a>
                                        @if($gb->stayProfile && $gb->stayProfile->listing && $gb->stayProfile->listing->slug)
                                            <a href="{{ route('stays.show', $gb->stayProfile->listing->slug) }}" class="px-3.5 py-1.5 rounded-full border border-[var(--line)] hover:bg-[var(--surface-2)] text-[var(--ink)] font-semibold transition">
                                                Stay details
                                            </a>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- 2. Rental Applications & Active Leases -->
                <div class="haven-card p-6 sm:p-8 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-base font-semibold text-[var(--ink)]">Rental Applications &amp; Leases</h3>
                            <p class="text-xs text-[var(--muted)]">Long-term tenancy applications and signed lease contracts.</p>
                        </div>
                        <a href="{{ route('tenant.profile') }}" class="px-4 py-1.5 rounded-full border border-[var(--line)] hover:bg-[var(--surface-2)] text-xs font-semibold text-[var(--ink)] transition">
                            Tenant profile
                        </a>
                    </div>

                    @if($rentalApplications->isEmpty() && $tenantLeases->isEmpty())
                        <div class="text-center py-6 px-4 rounded-2xl border border-dashed border-[var(--line)] bg-[var(--surface-2)]">
                            <span class="w-11 h-11 rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] inline-flex items-center justify-center"><x-ere.icon name="clipboard-list" /></span>
                            <p class="mt-2 text-xs text-[var(--muted)]">No rental applications or active leases recorded for your account.</p>
                            <a href="{{ url('/search?mode=RENT') }}" class="mt-2 inline-block text-xs font-semibold text-[var(--accent)] hover:underline">
                                Search properties for rent &rarr;
                            </a>
                        </div>
                    @else
                        <!-- Applications -->
                        @if($rentalApplications->isNotEmpty())
                            <div>
                                <h4 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)] mb-2">Submitted Applications</h4>
                                <div class="divide-y divide-[var(--line)]">
                                    @foreach($rentalApplications as $app)
                                        @php
                                            $appst = is_object($app->status) && enum_exists($app->status::class) ? $app->status->value : (string) $app->status;
                                        @endphp
                                        <div class="py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="font-semibold text-[var(--ink)]">{{ $app->property?->title_en ?? 'Property' }}</span>
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]">
                                                        {{ ucfirst($appst) }}
                                                    </span>
                                                </div>
                                                <p class="text-[var(--muted)] mt-0.5">
                                                    Code: <span class="font-mono text-[var(--ink)]">{{ $app->application_code }}</span>
                                                    • Landlord: {{ $app->landlord?->name ?? 'Landlord' }}
                                                    • Proposed Rent: <strong class="text-[var(--ink)]">ETB {{ number_format((float) $app->proposed_monthly_rent_etb) }}/mo</strong>
                                                </p>
                                            </div>
                                            <a href="{{ route('rental-applications.show', $app->uuid) }}" class="px-3.5 py-1.5 rounded-full border border-[var(--line)] text-[var(--ink)] hover:bg-[var(--surface-2)] font-semibold transition">
                                                View application
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Leases -->
                        @if($tenantLeases->isNotEmpty())
                            <div class="pt-3 border-t border-[var(--line)]">
                                <h4 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)] mb-2">Active Lease Contracts</h4>
                                <div class="divide-y divide-[var(--line)]">
                                    @foreach($tenantLeases as $lse)
                                        @php
                                            $lsest = is_object($lse->status) && enum_exists($lse->status::class) ? $lse->status->value : (string) $lse->status;
                                        @endphp
                                        <div class="py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="font-semibold text-[var(--ink)]">{{ $lse->property?->title_en ?? 'Leased Property' }}</span>
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[var(--accent-soft)] text-[var(--accent)]">
                                                        {{ ucfirst($lsest) }}
                                                    </span>
                                                </div>
                                                <p class="text-[var(--muted)] mt-0.5">
                                                    Code: <span class="font-mono text-[var(--ink)]">{{ $lse->lease_code }}</span>
                                                    • Term: {{ $lse->start_date }} &rarr; {{ $lse->end_date }}
                                                    • Rent: <strong class="text-[var(--ink)]">ETB {{ number_format((float) $lse->monthly_rent_etb) }}/mo</strong>
                                                </p>
                                            </div>
                                            <div class="flex items-center gap-2 shrink-0">
                                                <a href="{{ route('rent.schedule', $lse->uuid) }}" class="px-3.5 py-1.5 rounded-full border border-[var(--line)] text-[var(--ink)] hover:bg-[var(--surface-2)] font-semibold transition">
                                                    Rent schedule
                                                </a>
                                                <a href="{{ route('leases.show', $lse->uuid) }}" class="px-3.5 py-1.5 rounded-full bg-[var(--ink)] hover:bg-[var(--accent-2)] text-[var(--on-accent)] font-semibold transition">
                                                    View lease
                                                </a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endif
                </div>

                <!-- 3. Purchase Offers & Development Unit Reservations -->
                <div class="haven-card p-6 sm:p-8 space-y-4">
                    <h3 class="text-base font-semibold text-[var(--ink)]">Purchase Offers &amp; Project Unit Holds</h3>
                    <p class="text-xs text-[var(--muted)]">Submitted offers and off-plan apartment unit reservations.</p>

                    @if($purchaseOffers->isEmpty() && $unitReservations->isEmpty())
                        <div class="text-center py-6 px-4 rounded-2xl border border-dashed border-[var(--line)] bg-[var(--surface-2)]">
                            <span class="w-11 h-11 rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] inline-flex items-center justify-center"><x-ere.icon name="handshake" /></span>
                            <p class="mt-2 text-xs text-[var(--muted)]">No active purchase offers or unit reservations.</p>
                            <a href="{{ url('/search?mode=BUY') }}" class="mt-2 inline-block text-xs font-semibold text-[var(--accent)] hover:underline">
                                Search properties for sale &rarr;
                            </a>
                        </div>
                    @else
                        <!-- Offers -->
                        @if($purchaseOffers->isNotEmpty())
                            <div class="divide-y divide-[var(--line)]">
                                @foreach($purchaseOffers as $ofr)
                                    <x-ere.offer-turn-controls :offer="$ofr" partyRole="buyer" />
                                @endforeach
                            </div>
                        @endif

                        <!-- Reservations -->
                        @if($unitReservations->isNotEmpty())
                            <div class="pt-3 border-t border-[var(--line)]">
                                <h4 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)] mb-2">Off-Plan Unit Holds</h4>
                                <div class="divide-y divide-[var(--line)]">
                                    @foreach($unitReservations as $res)
                                        @php
                                            $resst = is_object($res->status) && enum_exists($res->status::class) ? $res->status->value : (string) $res->status;
                                        @endphp
                                        <div class="py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="font-semibold text-[var(--ink)]">{{ $res->project?->name_en ?? 'Development Project' }}</span>
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-900 border border-rose-200">
                                                        {{ ucfirst($resst) }}
                                                    </span>
                                                </div>
                                                <p class="text-[var(--muted)] mt-0.5">
                                                    Unit Code: <span class="font-mono text-[var(--ink)]">{{ $res->unit?->unit_code ?? 'Unit' }}</span>
                                                    • Agreed Price: <strong class="text-[var(--ink)]">ETB {{ number_format((float) $res->agreed_price_etb) }}</strong>
                                                    • Deposit: ETB {{ number_format((float) $res->deposit_amount_etb) }}
                                                </p>
                                            </div>
                                            @if($res->project && $res->project->slug)
                                                <a href="{{ route('projects.show', $res->project->slug) }}" class="px-3.5 py-1.5 rounded-full border border-[var(--line)] text-[var(--ink)] hover:bg-[var(--surface-2)] font-semibold transition">
                                                    Project details
                                                </a>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                        <!-- Sales Contracts & Seller Identity Verification -->
                        @if(isset($salesContracts) && $salesContracts->isNotEmpty())
                            <div class="pt-3 border-t border-[var(--line)]">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                    <h4 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Signed Sales Contracts &amp; Verified Seller Identity</h4>
                                    <span class="text-[10px] text-[var(--accent)] font-semibold bg-[var(--accent-soft)] px-2.5 py-0.5 rounded-full">Statutory Protected Contracts</span>
                                </div>
                                <div class="divide-y divide-[var(--line)]">
                                    @foreach($salesContracts as $cnt)
                                        @php
                                            $cntSt = is_object($cnt->status) && enum_exists($cnt->status::class) ? $cnt->status->value : (string) $cnt->status;
                                            $cntSnap = $cnt->seller_identity_snapshot_json ?? [];
                                        @endphp
                                        <div class="py-3 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs">
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="font-semibold text-[var(--ink)]">{{ $cnt->project?->name ?? 'Development Project' }} • {{ $cnt->unit?->unit_code ?? 'Unit' }}</span>
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[var(--accent-soft)] text-[var(--accent)]">
                                                        {{ ucfirst($cntSt) }}
                                                    </span>
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[var(--surface-2)] text-[var(--ink)]">
                                                        Seller Verified: {{ $cntSnap['company_legal_name'] ?? $cnt->developerCompany?->name ?? 'Developer' }}
                                                    </span>
                                                </div>
                                                <p class="text-[var(--muted)] mt-0.5">
                                                    Contract: <span class="font-mono text-[var(--ink)] font-semibold">{{ $cnt->contract_code }}</span>
                                                    • Price: <strong class="text-[var(--ink)]">ETB {{ number_format((float) $cnt->contract_price_etb) }}</strong>
                                                    • Deposit: <span class="text-[var(--accent)] font-semibold">ETB {{ number_format((float) $cnt->deposit_paid_etb) }}</span>
                                                    • Signer ID: <span class="font-mono text-[var(--ink)]">{{ $cntSnap['authorized_representative']['masked_national_id'] ?? 'FAN-****-Verified' }}</span>
                                                </p>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                                <a href="{{ route('buyer.contracts.show', $cnt->contract_code) }}" class="px-4 py-1.5 rounded-full bg-[var(--ink)] hover:bg-[var(--accent-2)] text-[var(--on-accent)] font-semibold shadow-xs transition">
                                                    Seller Identity &amp; Contract
                                                </a>
                                                <a href="{{ route('buyer.contracts.show', $cnt->contract_code) }}#file-complaint" class="px-3 py-1.5 rounded-full border border-rose-200 text-rose-700 hover:bg-rose-50 font-semibold transition">
                                                    Report Seller
                                                </a>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    @endif
                </div>

                <!-- Requested Viewings -->
                @if(isset($buyerViewings) && $buyerViewings->isNotEmpty())
                    <div class="haven-card p-6 sm:p-8 space-y-4">
                        <div>
                            <h3 class="font-display text-base font-semibold text-[var(--ink)]">Scheduled Property Viewings ({{ $buyerViewings->count() }})</h3>
                            <p class="text-xs text-[var(--muted)]">Your requested inspection and tour appointments.</p>
                        </div>
                        <div class="divide-y divide-[var(--line)]">
                            @foreach($buyerViewings as $bv)
                                <x-ere.viewing-list-item :viewing="$bv" role="buyer" />
                            @endforeach
                        </div>
                    </div>
                @endif

                <!-- 4. Saved Favorites -->
                @if($favorites->isNotEmpty())
                    <div class="haven-card p-6 sm:p-8 space-y-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-base font-semibold text-[var(--ink)]">Saved Favorites</h3>
                            <a href="{{ route('favorites.index') }}" class="text-xs font-semibold text-[var(--accent)] hover:underline">
                                View all ({{ $consumerCounts['favorites'] }}) &rarr;
                            </a>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                            @foreach($favorites as $fav)
                                @if($fav->listing && $fav->listing->property)
                                    <a href="{{ route('listings.show', $fav->listing->slug ?? '') }}" class="p-3 rounded-2xl border border-[var(--line)] hover:border-[var(--accent)] transition group block">
                                        <div class="aspect-video bg-[var(--surface-2)] rounded-xl overflow-hidden mb-2">
                                            @if($fav->listing->property->coverImage)
                                                <img src="{{ Storage::url($fav->listing->property->coverImage->webp_medium_path ?? $fav->listing->property->coverImage->original_sanitized_path) }}" alt="" class="w-full h-full object-cover">
                                            @else
                                                <div class="w-full h-full flex items-center justify-center text-[var(--muted)]"><x-ere.icon name="home" /></div>
                                            @endif
                                        </div>
                                        <h5 class="text-xs font-semibold text-[var(--ink)] group-hover:text-[var(--accent)] truncate">{{ $fav->listing->property->title_en }}</h5>
                                        <p class="text-[11px] font-semibold text-[var(--muted)] mt-0.5">ETB {{ number_format((float) $fav->listing->price_etb) }}</p>
                                    </a>
                                @endif
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <!-- ============================================================== -->
            <!-- SECTION 4: MY PROFILE & BUSINESS TAB -->
            <!-- ============================================================== -->
            <div
                id="dashboard-panel-profile"
                role="tabpanel"
                aria-labelledby="dashboard-tab-profile"
                tabindex="0"
                @if($activeTab !== 'profile') x-cloak @endif
                x-show="activeTab === 'profile'"
                class="haven-tab-panel space-y-6"
            >

                <!-- Profile Information Card -->
                <div class="haven-card p-6 sm:p-8 space-y-6">
                    <div>
                        <h3 class="text-base font-semibold text-[var(--ink)]">Personal Information &amp; Preferences</h3>
                        <p class="text-xs text-[var(--muted)]">Manage your verified identity, contact information, and privacy settings.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)]">
                            <span class="text-[var(--muted)] font-medium">Full Legal Name</span>
                            <p class="text-sm font-semibold text-[var(--ink)] mt-1">{{ $user->name }}</p>
                        </div>
                        <div class="p-4 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)]">
                            <span class="text-[var(--muted)] font-medium">Normalized Ethiopian Mobile</span>
                            <p class="text-sm font-semibold font-mono text-[var(--ink)] mt-1">{{ $user->phone }}</p>
                        </div>
                        <div class="p-4 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)]">
                            <span class="text-[var(--muted)] font-medium">Email Address</span>
                            <div class="flex flex-wrap items-center justify-between gap-2 mt-1">
                                <p class="text-sm font-semibold text-[var(--ink)] break-all">{{ $user->email ?? 'Not linked' }}</p>
                                @if($user->email)
                                    @if($user->hasVerifiedEmail())
                                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-[var(--accent)] bg-[var(--accent-soft)] px-2.5 py-0.5 rounded-full">
                                            <x-ere.icon name="check" /> Verified
                                        </span>
                                    @else
                                        <form method="POST" action="{{ route('verification.send') }}" class="inline">
                                            @csrf
                                            <button type="submit" class="text-[11px] font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 px-2.5 py-0.5 rounded-full border border-amber-200 cursor-pointer transition">
                                                Unverified &bull; Verify Now
                                            </button>
                                        </form>
                                    @endif
                                @endif
                            </div>
                        </div>
                        <div class="p-4 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)]">
                            <span class="text-[var(--muted)] font-medium">Phone Privacy Mode</span>
                            <p class="text-sm font-semibold text-[var(--ink)] mt-1">{{ ucfirst(str_replace('_', ' ', $user->phone_privacy?->value ?? 'show_phone')) }}</p>
                        </div>
                    </div>
                </div>

                <!-- Personalized Top Bar Languages Card (2 to 4 quick switcher languages) -->
                @php
                    $tm = app(\App\Domains\Localization\Services\TranslationManager::class);
                    $catalogLangs = $availableLanguages ?? $tm->getLocales(enabledOnly: true);
                    $resolvedTopBar = $topBarLocales ?? $tm->resolveTopBarLocalesForUser($user);
                    $initialSelectedCodes = array_values(array_keys($resolvedTopBar));
                    $initialPrimaryCode = in_array(strtolower((string) ($user->preferred_locale ?? 'en')), $initialSelectedCodes, true)
                        ? strtolower((string) ($user->preferred_locale ?? 'en'))
                        : ($initialSelectedCodes[0] ?? 'en');
                @endphp

                <div
                    class="haven-card p-6 sm:p-8 space-y-5"
                    x-data="{
                        catalog: @js(array_values($catalogLangs)),
                        selected: @js($initialSelectedCodes),
                        primary: @js($initialPrimaryCode),
                        limitNotice: '',
                        get selectedCount() {
                            return this.selected.length;
                        },
                        langByCode(code) {
                            return this.catalog.find(l => l.code === code) || { code, name: code.toUpperCase(), native: code.toUpperCase(), short_code: code.toUpperCase(), flag: '' };
                        },
                        isSelected(code) {
                            return this.selected.includes(code);
                        },
                        toggleLanguage(code) {
                            this.limitNotice = '';
                            const idx = this.selected.indexOf(code);
                            if (idx !== -1) {
                                if (this.selected.length <= 2) {
                                    this.limitNotice = 'At least 2 languages must remain in your top navigation bar.';
                                    return;
                                }
                                this.selected.splice(idx, 1);
                                if (this.primary === code) {
                                    this.primary = this.selected[0];
                                }
                                return;
                            }
                            if (this.selected.length >= 4) {
                                this.limitNotice = 'Maximum 4 languages can appear in the top bar. Remove 1 first to replace it.';
                                return;
                            }
                            this.selected.push(code);
                        },
                        moveLeft(idx) {
                            if (idx <= 0) return;
                            const next = [...this.selected];
                            [next[idx - 1], next[idx]] = [next[idx], next[idx - 1]];
                            this.selected = next;
                        },
                        moveRight(idx) {
                            if (idx >= this.selected.length - 1) return;
                            const next = [...this.selected];
                            [next[idx], next[idx + 1]] = [next[idx + 1], next[idx]];
                            this.selected = next;
                        }
                    }"
                >
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <h3 class="text-base font-semibold text-[var(--ink)]">Top Navigation Language Bar</h3>
                            <p class="text-xs text-[var(--muted)]">
                                Choose between <strong class="text-[var(--ink)]">2 and 4 languages</strong> to show in your top utility switcher bar, or replace any default slot.
                            </p>
                        </div>

                        <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-full text-xs font-semibold shrink-0"
                             :class="selectedCount >= 2 && selectedCount <= 4 ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-amber-50 text-amber-800'">
                            <span x-text="selectedCount"></span>
                            <span>/ 4 Active Slots (Min 2)</span>
                        </div>
                    </div>

                    @if(session('status'))
                        <div class="p-3.5 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/20 text-xs font-semibold text-[var(--accent)]">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if($errors->has('bar_locales') || $errors->has('bar_locales.*') || $errors->has('preferred_locale'))
                        <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-800">
                            {{ $errors->first('bar_locales') ?: $errors->first('bar_locales.*') ?: $errors->first('preferred_locale') }}
                        </div>
                    @endif

                    <!-- Live Top-Bar Preview & Order Strip -->
                    <div class="p-4 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] space-y-3">
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-[var(--muted)]">
                            <span class="font-semibold uppercase tracking-wider">Live Top-Bar Order Preview</span>
                            <span>Click any selected pill to set as default active language</span>
                        </div>

                        <div class="flex flex-wrap items-center gap-2">
                            <template x-for="(code, idx) in selected" :key="code">
                                <div class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-full bg-[var(--surface)] border shadow-xs text-xs"
                                     :class="primary === code ? 'border-[var(--accent)] ring-1 ring-[var(--accent)]/30' : 'border-[var(--line)]'">
                                    <button
                                        type="button"
                                        @click="primary = code"
                                        class="inline-flex items-center gap-1.5 cursor-pointer"
                                        :title="langByCode(code).name + ' (' + langByCode(code).native + ') — click to set active'"
                                    >
                                        <span class="font-bold tracking-wide text-[var(--ink)]" x-text="((langByCode(code).short_code || code) + '').toUpperCase()"></span>
                                        <span x-show="primary === code" class="px-1.5 py-0.2 rounded-full text-[10px] font-bold bg-[var(--accent-soft)] text-[var(--accent)]">Active</span>
                                    </button>
                                    <span class="text-[#d8d8dc]">|</span>
                                    <button
                                        type="button"
                                        @click="moveLeft(idx)"
                                        :disabled="idx === 0"
                                        class="text-[var(--muted)] hover:text-[var(--ink)] disabled:opacity-30 px-0.5 cursor-pointer"
                                        aria-label="Move left"
                                    >&larr;</button>
                                    <button
                                        type="button"
                                        @click="moveRight(idx)"
                                        :disabled="idx === selected.length - 1"
                                        class="text-[var(--muted)] hover:text-[var(--ink)] disabled:opacity-30 px-0.5 cursor-pointer"
                                        aria-label="Move right"
                                    >&rarr;</button>
                                    <button
                                        type="button"
                                        @click="toggleLanguage(code)"
                                        :disabled="selectedCount <= 2"
                                        class="text-[var(--muted)] hover:text-rose-600 disabled:opacity-30 pl-1 font-bold cursor-pointer"
                                        title="Remove from top bar"
                                        aria-label="Remove language"
                                    >&times;</button>
                                </div>
                            </template>
                        </div>
                    </div>

                    <div x-show="limitNotice" x-cloak class="p-3 rounded-xl bg-amber-50 border border-amber-200 text-xs font-medium text-amber-900" x-text="limitNotice"></div>

                    <!-- Available Platform Languages Picker -->
                    <form method="POST" action="{{ route('profile.languages.update') }}" class="space-y-4">
                        @csrf
                        <input type="hidden" name="preferred_locale" :value="primary">
                        <template x-for="code in selected" :key="'hidden-' + code">
                            <input type="hidden" name="bar_locales[]" :value="code">
                        </template>

                        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                            <template x-for="lang in catalog" :key="lang.code">
                                <button
                                    type="button"
                                    @click="toggleLanguage(lang.code)"
                                    class="p-3.5 rounded-2xl border text-left transition flex items-center justify-between gap-3 cursor-pointer"
                                    :class="isSelected(lang.code)
                                        ? 'bg-[var(--accent-soft)]/55 border-[var(--accent)] shadow-xs'
                                        : 'bg-[var(--surface)] border-[var(--line)] hover:bg-[var(--surface-2)]'"
                                >
                                    <div class="flex items-center gap-2.5 min-w-0">
                                        <span class="w-8 h-8 rounded-xl bg-[var(--accent-soft)] text-[var(--accent)] font-mono text-[11px] font-bold flex items-center justify-center shrink-0" x-text="(lang.short_code || lang.code).toUpperCase()"></span>
                                        <div class="min-w-0">
                                            <div class="text-xs font-semibold text-[var(--ink)] truncate" x-text="lang.name"></div>
                                            <div class="text-[11px] text-[var(--muted)] truncate">
                                                <span x-text="lang.native"></span>
                                                <span class="font-mono uppercase ml-1" x-text="'(' + lang.code + ')'"></span>
                                            </div>
                                        </div>
                                    </div>
                                    <span
                                        class="px-2.5 py-0.5 rounded-full text-[10px] font-bold shrink-0 inline-flex items-center gap-1"
                                        :class="isSelected(lang.code) ? 'bg-[var(--accent)] text-[var(--on-accent)]' : 'bg-[var(--surface-2)] text-[var(--muted)] border border-[var(--line)]'"
                                    >
                                        <x-ere.icon x-show="isSelected(lang.code)" x-cloak name="check" />
                                        <span x-text="isSelected(lang.code) ? 'Included' : '+ Add'"></span>
                                    </span>
                                </button>
                            </template>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                            <span class="text-[11px] text-[var(--muted)]">
                                {{ count($catalogLangs) <= 3 ? 'More languages appear here automatically as administrators add them (e.g. Arabic, French, Somali).' : 'Pick any 2 to 4 languages from the catalog above.' }}
                            </span>
                            <button
                                type="submit"
                                :disabled="selectedCount < 2 || selectedCount > 4"
                                class="px-5 py-2.5 rounded-full bg-[var(--ink)] hover:bg-[var(--accent-2)] disabled:opacity-50 text-[var(--on-accent)] text-xs font-semibold transition shadow-xs cursor-pointer"
                            >
                                Save Top Bar Languages
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Account Security & Dual Authentication Credentials -->
                <div class="haven-card p-6 sm:p-8 space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <h3 class="text-base font-semibold text-[var(--ink)]">Authentication &amp; Dual-Access Credentials</h3>
                            <p class="text-xs text-[var(--muted)]">Configure both Phone OTP and Email/Password credentials so you can sign in regardless of platform authentication mode.</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            @if(!empty($user->password))
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[var(--accent-soft)] text-[var(--accent)]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[var(--accent)]"></span>
                                    Dual Access Ready
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[var(--surface-2)] text-[var(--ink)]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-600 animate-pulse"></span>
                                    OTP Only (No Password)
                                </span>
                            @endif
                        </div>
                    </div>

                    @if(session('status'))
                        <div class="p-3.5 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/20 text-xs font-semibold text-[var(--accent)]">
                            {{ session('status') }}
                        </div>
                    @endif

                    @if($errors->any())
                        <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-xs font-semibold text-rose-800">
                            <ul class="list-disc list-inside space-y-1">
                                @foreach($errors->all() as $err)
                                    <li>{{ $err }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('profile.credentials.update') }}" class="space-y-4 max-w-xl">
                        @csrf

                        <!-- Linked Email Address -->
                        <div class="space-y-1">
                            <label for="cred_email" class="block text-xs font-semibold text-[var(--ink)] uppercase tracking-wider">
                                Linked Email Address
                            </label>
                            <input
                                id="cred_email"
                                name="email"
                                type="email"
                                value="{{ old('email', $user->email) }}"
                                placeholder="name@example.com"
                                class="haven-input px-4 py-2.5 text-xs sm:text-sm"
                            >
                            <p class="text-[11px] text-[var(--muted)]">Enables password login and recovery notifications.</p>
                        </div>

                        @if(!empty($user->password))
                            <!-- Current Password -->
                            <div class="space-y-1">
                                <label for="current_password" class="block text-xs font-semibold text-[var(--ink)] uppercase tracking-wider">
                                    Current Password
                                </label>
                                <input
                                    id="current_password"
                                    name="current_password"
                                    type="password"
                                    placeholder="Enter current password to change"
                                    class="haven-input px-4 py-2.5 text-xs sm:text-sm"
                                >
                            </div>
                        @endif

                        <!-- New Password Row -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label for="new_password" class="block text-xs font-semibold text-[var(--ink)] uppercase tracking-wider">
                                    {{ empty($user->password) ? 'Establish Password' : 'New Password' }}
                                </label>
                                <input
                                    id="new_password"
                                    name="password"
                                    type="password"
                                    {{ empty($user->password) ? 'required' : '' }}
                                    placeholder="Min. 8 characters"
                                    class="haven-input px-4 py-2.5 text-xs sm:text-sm"
                                >
                            </div>
                            <div class="space-y-1">
                                <label for="new_password_confirmation" class="block text-xs font-semibold text-[var(--ink)] uppercase tracking-wider">
                                    Confirm Password
                                </label>
                                <input
                                    id="new_password_confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    {{ empty($user->password) ? 'required' : '' }}
                                    placeholder="Confirm password"
                                    class="haven-input px-4 py-2.5 text-xs sm:text-sm"
                                >
                            </div>
                        </div>

                        <button
                            type="submit"
                            class="px-5 py-2.5 rounded-full bg-[var(--ink)] hover:bg-[var(--accent-2)] text-[var(--on-accent)] text-xs font-semibold transition shadow-xs cursor-pointer"
                        >
                            {{ empty($user->password) ? 'Save Password & Enable Dual Login' : 'Update Credentials' }}
                        </button>
                    </form>
                </div>

                <!-- Trust & Verification Ladder -->
                @include('dashboard.partials.profile-trust-ladder', [
                    'user' => $user,
                    'trustStages' => $trustStages ?? null,
                    'initialTrustStage' => $initialTrustStage ?? null,
                    'ownedProperties' => $ownedProperties ?? collect(),
                ])

                <!-- Business / Company Affiliation -->
                <div class="haven-card p-6 sm:p-8 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-[var(--ink)]">Company &amp; Agency Profiles</h3>
                            <p class="text-xs text-[var(--muted)]">Corporate brokerages, property management entities, or development firms owned by you.</p>
                        </div>
                    </div>

                    @if($companies->isEmpty())
                        <div class="p-4 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] text-xs text-[var(--muted)]">
                            <p>You have not registered a corporate company or agency on ERE. Individual users can publish, buy, rent, and host without a company entity.</p>
                        </div>
                    @else
                        <div class="divide-y divide-[var(--line)]">
                            @foreach($companies as $comp)
                                <div class="py-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h4 class="text-sm font-semibold text-[var(--ink)]">{{ $comp->legal_name }}</h4>
                                            @if($comp->trade_name)<span class="text-[var(--muted)]">({{ $comp->trade_name }})</span>@endif
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[var(--accent-soft)] text-[var(--accent)] uppercase">
                                                {{ $comp->company_type }}
                                            </span>
                                        </div>
                                        <p class="text-[var(--muted)] mt-0.5">
                                            TIN: <span class="font-mono text-[var(--ink)]">{{ $comp->tin_number ?? 'Pending' }}</span>
                                            • Branches: {{ $comp->branches->count() }}
                                            • Status: <strong class="text-[var(--ink)]">{{ ucfirst($comp->status) }}</strong>
                                        </p>
                                    </div>
                                    @if($user->isAgent() || $comp->company_type === 'agency')
                                        <a href="{{ route('portfolio.dashboard') }}" class="px-3.5 py-1.5 rounded-full border border-[var(--line)] text-[var(--ink)] hover:bg-[var(--surface-2)] font-semibold transition">
                                            Manage portfolio
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Security & Audit History -->
                <div class="haven-card p-6 sm:p-8 space-y-4">
                    <h3 class="text-base font-semibold text-[var(--ink)]">Recent Security &amp; Activity Log</h3>
                    @if($auditLogs->isEmpty())
                        <p class="text-xs text-[var(--muted)]">No audit activity recorded yet.</p>
                    @else
                        <div class="divide-y divide-[var(--line)] font-mono text-[11px]">
                            @foreach($auditLogs as $log)
                                <div class="py-2 flex items-center justify-between text-[var(--muted)]">
                                    <span>{{ $log->event ?? 'action' }} &bull; {{ $log->auditable_type ?? 'Entity' }}</span>
                                    <span class="text-[var(--muted)]">{{ $log->created_at?->diffForHumans() }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

            </div>

        </div>
    </div>
</x-ere.dashboard-shell>
