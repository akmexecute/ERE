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
            class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs shadow-xs transition"
        >
            <span class="text-sm font-bold leading-none">+</span>
            <span>{{ __('Create Listing') }}</span>
        </a>
    </x-slot:actions>

    <div class="space-y-6" x-data="{
        activeTab: '{{ $activeTab }}',
        setTab(tab) {
            this.activeTab = tab;
            const url = new URL(window.location);
            url.searchParams.set('tab', tab);
            window.history.replaceState({}, '', url);
        }
    }">
        <div class="space-y-6">

            <!-- Hero Header: User Identity & Trust Summary -->
            <div class="ere-panel p-6 sm:p-8">
                <div class="flex flex-col md:flex-row md:items-center justify-between gap-6">
                    <div class="flex items-start sm:items-center gap-4 min-w-0">
                        <div class="w-16 h-16 rounded-full bg-[#1d1d1f] text-white font-semibold text-2xl flex items-center justify-center shadow-sm ring-2 ring-[#dce8e2] shrink-0">
                            {{ strtoupper(substr($user->name, 0, 2)) }}
                        </div>
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-2.5">
                                <h1 class="text-2xl font-semibold text-[#1d1d1f] tracking-tight break-words">{{ $user->name }}</h1>
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#dce8e2] text-[#315c50] shadow-xs">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#315c50]"></span>
                                    Verified Level {{ $user->verification_level }}
                                </span>
                                @if($hostProfile)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#ece8df] text-[#1d1d1f] border border-[#e7e7ea]">
                                        🏨 Host
                                    </span>
                                @endif
                                @if($user->isAgent())
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-50 text-sky-900 border border-sky-200">
                                        💼 Licensed Agent
                                    </span>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-3 text-xs text-[#6e6e73] mt-2">
                                <span class="flex items-center gap-1 font-mono text-[#1d1d1f]">📱 {{ $user->phone }}</span>
                                <span>•</span>
                                <span>Privacy: <code class="bg-[#f5f5f7] px-2 py-0.5 rounded-md text-[#1d1d1f] border border-[#e7e7ea] font-medium">{{ $user->phone_privacy?->value ?? 'show_phone' }}</code></span>
                                <span>•</span>
                                <span>Language: <strong class="text-[#1d1d1f]">{{ strtoupper($user->preferred_locale ?? 'en') }}</strong></span>
                                @if($user->email)
                                    <span>•</span>
                                    <span>✉️ {{ $user->email }}</span>
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-3">
                        <a
                            href="{{ route('listings.create') }}"
                            class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold shadow-xs transition"
                        >
                            <span class="text-base leading-none">+</span>
                            <span>Create listing</span>
                        </a>
                        <a
                            href="{{ route('messages.inbox') }}"
                            class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-full border border-[#e7e7ea] text-[#1d1d1f] hover:bg-[#f5f5f7] text-xs font-semibold transition"
                        >
                            <span>💬 Inbox</span>
                        </a>
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <button
                                type="submit"
                                class="px-4 py-2.5 rounded-full border border-[#e7e7ea] text-[#6e6e73] hover:text-rose-700 hover:bg-rose-50 hover:border-rose-200 text-xs font-semibold transition cursor-pointer"
                            >
                                Sign out
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Navigation Tabs -->
                <div class="mt-8 border-t border-[#e7e7ea] pt-4">
                    <nav class="flex space-x-2 overflow-x-auto p-1.5 bg-[#f5f5f7] rounded-full border border-[#e7e7ea]" aria-label="Dashboard Tabs">
                        <!-- Tab: My Listings -->
                        <button
                            type="button"
                            @click="setTab('listings')"
                            :class="activeTab === 'listings'
                                ? 'bg-[#1d1d1f] text-white font-semibold shadow-xs'
                                : 'text-[#6e6e73] hover:text-[#1d1d1f] font-medium'"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs transition shrink-0 cursor-pointer"
                        >
                            <span>🏠 My Listings</span>
                            <span
                                :class="activeTab === 'listings' ? 'bg-[#dce8e2] text-[#315c50]' : 'bg-[#e7e7ea] text-[#1d1d1f]'"
                                class="px-2 py-0.5 text-[11px] rounded-full font-bold"
                            >
                                {{ $listingsCounts['total'] }}
                            </span>
                        </button>

                        <!-- Tab: My Stays -->
                        <button
                            type="button"
                            @click="setTab('stays')"
                            :class="activeTab === 'stays'
                                ? 'bg-[#1d1d1f] text-white font-semibold shadow-xs'
                                : 'text-[#6e6e73] hover:text-[#1d1d1f] font-medium'"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs transition shrink-0 cursor-pointer"
                        >
                            <span>🏨 My Stays</span>
                            @if($hostProfile && $stayKpis['staysCount'] > 0)
                                <span
                                    :class="activeTab === 'stays' ? 'bg-[#dce8e2] text-[#315c50]' : 'bg-[#e7e7ea] text-[#1d1d1f]'"
                                    class="px-2 py-0.5 text-[11px] rounded-full font-bold"
                                >
                                    {{ $stayKpis['staysCount'] }}
                                </span>
                            @endif
                        </button>

                        <!-- Tab: My Purchases & Bookings -->
                        <button
                            type="button"
                            @click="setTab('purchases')"
                            :class="activeTab === 'purchases'
                                ? 'bg-[#1d1d1f] text-white font-semibold shadow-xs'
                                : 'text-[#6e6e73] hover:text-[#1d1d1f] font-medium'"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs transition shrink-0 cursor-pointer"
                        >
                            <span>🛍️ My Purchases &amp; Bookings</span>
                            @php
                                $totalConsumer = $consumerCounts['guestBookings'] + $consumerCounts['rentalApplications'] + $consumerCounts['leases'] + $consumerCounts['reservations'] + ($consumerCounts['salesContracts'] ?? 0) + $consumerCounts['offers'];
                            @endphp
                            @if($totalConsumer > 0)
                                <span
                                    :class="activeTab === 'purchases' ? 'bg-[#dce8e2] text-[#315c50]' : 'bg-[#e7e7ea] text-[#1d1d1f]'"
                                    class="px-2 py-0.5 text-[11px] rounded-full font-bold"
                                >
                                    {{ $totalConsumer }}
                                </span>
                            @endif
                        </button>

                        <!-- Tab: My Profile & Business -->
                        <button
                            type="button"
                            @click="setTab('profile')"
                            :class="activeTab === 'profile'
                                ? 'bg-[#1d1d1f] text-white font-semibold shadow-xs'
                                : 'text-[#6e6e73] hover:text-[#1d1d1f] font-medium'"
                            class="inline-flex items-center gap-2 px-4 py-2 rounded-full text-xs transition shrink-0 cursor-pointer"
                        >
                            <span>👤 My Profile &amp; Business</span>
                        </button>
                    </nav>
                </div>
            </div>

            <!-- ============================================================== -->
            <!-- SECTION 1: MY LISTINGS TAB -->
            <!-- ============================================================== -->
            <div x-show="activeTab === 'listings'" class="space-y-6">
                <!-- Metrics Bar -->
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                    <div class="ere-panel p-6">
                        <span class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">Active Published</span>
                        <div class="mt-2 flex items-baseline gap-2">
                            <span class="text-2xl sm:text-3xl font-semibold text-[#1d1d1f] tabular-nums">{{ $listingsCounts['published'] }}</span>
                            <span class="text-xs text-[#315c50] font-semibold">Live</span>
                        </div>
                    </div>
                    <div class="ere-panel p-6">
                        <span class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">In Draft</span>
                        <div class="mt-2 flex items-baseline gap-2">
                            <span class="text-2xl sm:text-3xl font-semibold text-[#1d1d1f] tabular-nums">{{ $listingsCounts['draft'] }}</span>
                            <span class="text-xs text-[#6e6e73] font-medium">Unsubmitted</span>
                        </div>
                    </div>
                    <div class="ere-panel p-6">
                        <span class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">Under Review</span>
                        <div class="mt-2 flex items-baseline gap-2">
                            <span class="text-2xl sm:text-3xl font-semibold text-[#1d1d1f] tabular-nums">{{ $listingsCounts['pending'] }}</span>
                            <span class="text-xs text-amber-700 font-semibold">Moderation</span>
                        </div>
                    </div>
                    <div class="ere-panel p-6">
                        <span class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">Engagement</span>
                        <div class="mt-2 flex items-baseline gap-2">
                            <span class="text-2xl sm:text-3xl font-semibold text-[#1d1d1f] tabular-nums">{{ $listingsCounts['totalViews'] }}</span>
                            <span class="text-xs text-[#6e6e73] font-medium">Views • {{ $listingsCounts['totalFavorites'] }} Saves</span>
                        </div>
                    </div>
                </div>

                <!-- Listings Grid -->
                <div class="ere-panel p-6 sm:p-8">
                    <div class="flex flex-wrap items-center justify-between gap-3 mb-6">
                        <div>
                            <h2 class="text-lg sm:text-xl font-semibold text-[#1d1d1f]">Commercial &amp; Property Listings</h2>
                            <p class="text-xs text-[#6e6e73] mt-0.5">Properties you own or publish for sale, rent, lease, or land development.</p>
                        </div>
                        <a href="{{ route('listings.create') }}" class="px-4 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition shadow-xs">
                            + New Listing
                        </a>
                    </div>

                    @if($listings->isEmpty())
                        <div class="text-center py-14 px-4 rounded-3xl border border-dashed border-[#e7e7ea] bg-[#f5f5f7]">
                            <span class="text-4xl">🏘️</span>
                            <h3 class="mt-3 text-base font-semibold text-[#1d1d1f]">No listings published yet</h3>
                            <p class="mt-1 text-xs text-[#6e6e73] max-w-md mx-auto">
                                You can list a residential villa, apartment, commercial office lease, plot of land, or development project using your unified account.
                            </p>
                            <div class="mt-5">
                                <a
                                    href="{{ route('listings.create') }}"
                                    class="inline-flex items-center gap-2 px-6 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold shadow-xs transition"
                                >
                                    <span>+</span> Start listing wizard
                                </a>
                            </div>
                        </div>
                    @else
                        <div class="divide-y divide-[#e7e7ea]">
                            @foreach($listings as $item)
                                @php
                                    $st = is_object($item->status) && enum_exists($item->status::class) ? $item->status->value : (string) $item->status;
                                    $mode = $item->listingType?->transaction_mode ?? 'BUY';
                                    $isLand = $item->property?->category?->code === 'LND';
                                @endphp
                                <div class="py-4 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                                    <div class="flex items-center gap-4 min-w-0">
                                        <div class="w-16 h-16 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] overflow-hidden shrink-0 flex items-center justify-center">
                                            @if($item->property && $item->property->coverImage)
                                                <img src="{{ Storage::url($item->property->coverImage->webp_medium_path ?? $item->property->coverImage->original_sanitized_path) }}" alt="" class="w-full h-full object-cover">
                                            @else
                                                <span class="text-2xl">{{ $isLand ? '🌄' : ($mode === 'RENT' ? '🔑' : '🏠') }}</span>
                                            @endif
                                        </div>
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h4 class="text-sm font-semibold text-[#1d1d1f] truncate">
                                                    {{ $item->property?->title_en ?? 'Untitled Property' }}
                                                </h4>
                                                <!-- Mode Badge -->
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider
                                                    {{ $mode === 'BUY' ? 'bg-[#dce8e2] text-[#315c50]' : '' }}
                                                    {{ $mode === 'RENT' ? 'bg-sky-50 text-sky-800 border border-sky-200' : '' }}
                                                    {{ $mode === 'LEASE' ? 'bg-[#ece8df] text-[#1d1d1f]' : '' }}
                                                    {{ $mode === 'STAY' ? 'bg-amber-50 text-amber-800 border border-amber-200' : '' }}
                                                    {{ $mode === 'NEW_PROJECTS' ? 'bg-rose-50 text-rose-800 border border-rose-200' : '' }}
                                                ">
                                                    {{ $isLand ? 'Land • ' . $mode : $mode }}
                                                </span>
                                                <!-- Status Badge -->
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold
                                                    {{ $st === 'published' ? 'bg-[#dce8e2] text-[#315c50]' : '' }}
                                                    {{ $st === 'draft' ? 'bg-[#f5f5f7] text-[#6e6e73] border border-[#e7e7ea]' : '' }}
                                                    {{ in_array($st, ['pending_review', 'under_moderation']) ? 'bg-amber-100 text-amber-900' : '' }}
                                                    {{ $st === 'rejected' ? 'bg-rose-100 text-rose-900' : '' }}
                                                    {{ $st === 'paused' ? 'bg-amber-50 text-amber-900' : '' }}
                                                ">
                                                    {{ ucfirst(str_replace('_', ' ', $st)) }}
                                                </span>
                                            </div>
                                            <p class="text-xs text-[#6e6e73] mt-1">
                                                Code: <span class="font-mono text-[#1d1d1f]">{{ $item->property?->property_code ?? 'Pending' }}</span>
                                                • {{ $item->property?->city?->name_en ?? 'Addis Ababa' }}
                                                @if($item->property?->subcity), {{ $item->property->subcity->name_en }}@endif
                                                • Price: <strong class="text-[#1d1d1f]">ETB {{ number_format((float) $item->price_etb) }}</strong>
                                                <span class="text-[11px] text-[#6e6e73]">/ {{ $item->price_period ?? 'total' }}</span>
                                            </p>
                                        </div>
                                    </div>

                                    <div class="flex items-center gap-2 self-end sm:self-center shrink-0">
                                        @if($item->slug)
                                            <a href="{{ route('listings.show', $item->slug) }}" class="px-3.5 py-1.5 rounded-full border border-[#e7e7ea] hover:bg-[#f5f5f7] text-xs font-semibold text-[#1d1d1f] transition">
                                                View public
                                            </a>
                                        @endif
                                        <a href="{{ route('listings.wizard', ['type' => strtolower($mode), 'property_id' => $item->property_id]) }}" class="px-3.5 py-1.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-xs font-semibold text-white transition">
                                            Manage
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- ============================================================== -->
            <!-- SECTION 2: MY STAYS TAB (HOST OPERATIONS) -->
            <!-- ============================================================== -->
            <div x-show="activeTab === 'stays'" class="space-y-6">
                @if(!$hostProfile)
                    <!-- Welcoming Host Onboarding Empty State -->
                    <div class="ere-panel p-8 sm:p-12 text-center max-w-3xl mx-auto">
                        <div class="w-16 h-16 rounded-2xl bg-[#ece8df] text-[#1d1d1f] font-bold text-3xl flex items-center justify-center mx-auto border border-[#e7e7ea]">
                            🏨
                        </div>
                        <h2 class="mt-4 text-xl font-semibold text-[#1d1d1f]">Start Hosting with ERE Short Stays</h2>
                        <p class="mt-2 text-sm text-[#6e6e73] leading-relaxed">
                            Turn your residential villa, serviced apartment, or guesthouse into a verified short-stay accommodation. Reach business travelers, diaspora visitors, and verified Ethiopian guests with secure escrow payouts in Ethiopian Birr (ETB).
                        </p>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mt-8 text-left">
                            <div class="p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea]">
                                <span class="text-xl">🛡️</span>
                                <h4 class="mt-2 text-xs font-semibold text-[#1d1d1f]">Verified Guests Only</h4>
                                <p class="mt-1 text-[11px] text-[#6e6e73]">Level 1+ verified phone numbers and identity checks prior to check-in.</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea]">
                                <span class="text-xl">📅</span>
                                <h4 class="mt-2 text-xs font-semibold text-[#1d1d1f]">Full Calendar Control</h4>
                                <p class="mt-1 text-[11px] text-[#6e6e73]">Set nightly rates, weekend rates, minimum stays, and iCal synchronisation.</p>
                            </div>
                            <div class="p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea]">
                                <span class="text-xl">💳</span>
                                <h4 class="mt-2 text-xs font-semibold text-[#1d1d1f]">Guaranteed ETB Payouts</h4>
                                <p class="mt-1 text-[11px] text-[#6e6e73]">Automated payouts directly to Telebirr, CBE, or Awash Bank accounts.</p>
                            </div>
                        </div>

                        <!-- Host Profile Setup Trigger Form -->
                        <div class="mt-8 pt-6 border-t border-[#e7e7ea]">
                            <form method="POST" action="{{ route('host.profile.store') }}" class="max-w-md mx-auto space-y-4 text-left">
                                @csrf
                                <div>
                                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">Host Display Name</label>
                                    <input type="text" name="display_name" value="{{ $user->name }}" required class="ere-input w-full text-xs">
                                </div>
                                <div class="grid grid-cols-2 gap-3">
                                    <div>
                                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">Host Type</label>
                                        <select name="host_type" class="ere-input w-full text-xs">
                                            <option value="individual_owner">Individual Owner</option>
                                            <option value="property_manager">Property Manager</option>
                                            <option value="guesthouse">Guesthouse</option>
                                            <option value="hotel">Hotel</option>
                                        </select>
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">Payout Schedule</label>
                                        <select name="payout_schedule" class="ere-input w-full text-xs">
                                            <option value="after_checkin">After check-in</option>
                                            <option value="weekly">Weekly</option>
                                            <option value="monthly">Monthly</option>
                                        </select>
                                    </div>
                                </div>
                                <button type="submit" class="w-full py-2.5 px-5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold shadow-xs transition cursor-pointer">
                                    Activate hosting &amp; create stay listing
                                </button>
                            </form>
                        </div>
                    </div>
                @else
                    <!-- Active Host Dashboard Overview -->
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
                        <div class="ere-panel p-5">
                            <span class="text-xs font-semibold text-[#6e6e73]">Managed Stays</span>
                            <div class="mt-1 flex items-baseline gap-2">
                                <span class="text-2xl font-semibold text-[#1d1d1f] tabular-nums">{{ $stayKpis['staysCount'] }}</span>
                                <span class="text-xs text-[#6e6e73]">Active units</span>
                            </div>
                        </div>
                        <div class="ere-panel p-5">
                            <span class="text-xs font-semibold text-[#6e6e73]">Upcoming Arrivals</span>
                            <div class="mt-1 flex items-baseline gap-2">
                                <span class="text-2xl font-semibold text-[#1d1d1f] tabular-nums">{{ $stayKpis['upcomingCheckins'] }}</span>
                                <span class="text-xs text-amber-700 font-medium">Check-ins pending</span>
                            </div>
                        </div>
                        <div class="ere-panel p-5">
                            <span class="text-xs font-semibold text-[#6e6e73]">Current In-House</span>
                            <div class="mt-1 flex items-baseline gap-2">
                                <span class="text-2xl font-semibold text-[#1d1d1f] tabular-nums">{{ $stayKpis['currentGuests'] }}</span>
                                <span class="text-xs text-[#315c50] font-semibold">Checked in</span>
                            </div>
                        </div>
                        <div class="ere-panel p-5">
                            <span class="text-xs font-semibold text-[#6e6e73]">Earned Revenue</span>
                            <div class="mt-1 flex items-baseline gap-2">
                                <span class="text-2xl font-semibold text-[#1d1d1f] tabular-nums">ETB {{ number_format($stayKpis['totalRevenueEtb']) }}</span>
                            </div>
                        </div>
                    </div>

                    <!-- Stay Properties & Units -->
                    <div class="ere-panel p-6 sm:p-8 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <h3 class="text-base font-semibold text-[#1d1d1f]">Stay Accommodation Units</h3>
                                <p class="text-xs text-[#6e6e73]">Configured stay profiles, nightly rates, and unit availability.</p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('listings.wizard', ['type' => 'stay']) }}" class="px-4 py-1.5 rounded-full bg-[#dce8e2] text-[#315c50] hover:bg-[#315c50] hover:text-white text-xs font-semibold transition">
                                    + Add Stay Listing
                                </a>
                                <a href="{{ route('host.profile') }}" class="px-4 py-1.5 rounded-full border border-[#e7e7ea] text-[#1d1d1f] hover:bg-[#f5f5f7] text-xs font-semibold transition">
                                    Host settings
                                </a>
                            </div>
                        </div>

                        @if($hostProfile->stayProfiles->isEmpty())
                            <div class="text-center py-8 px-4 rounded-2xl border border-dashed border-[#e7e7ea] bg-[#f5f5f7]">
                                <span class="text-3xl">🛏️</span>
                                <p class="mt-2 text-xs text-[#6e6e73]">Your host profile is active, but you have not linked a stay listing yet.</p>
                                <a href="{{ route('listings.wizard', ['type' => 'stay']) }}" class="mt-3 inline-block px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition">
                                    Publish your first stay
                                </a>
                            </div>
                        @else
                            <div class="divide-y divide-[#e7e7ea]">
                                @foreach($hostProfile->stayProfiles as $stay)
                                    <div class="py-3 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <h4 class="text-sm font-semibold text-[#1d1d1f]">{{ $stay->property?->title_en ?? 'Short Stay Accommodation' }}</h4>
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50]">
                                                    {{ ucfirst(str_replace('_', ' ', $stay->accommodation_model ?? 'entire_place')) }}
                                                </span>
                                            </div>
                                            <p class="text-xs text-[#6e6e73] mt-0.5">
                                                Rate: <strong class="text-[#1d1d1f]">ETB {{ number_format((float) $stay->base_nightly_rate_etb) }}/night</strong>
                                                @if($stay->weekend_nightly_rate_etb) • Weekend: ETB {{ number_format((float) $stay->weekend_nightly_rate_etb) }}@endif
                                                • Max {{ $stay->max_guests ?? 2 }} guests
                                                • {{ $stay->accommodationUnits->count() }} units
                                            </p>
                                        </div>
                                        <div class="flex items-center gap-2 shrink-0">
                                            @if($stay->listing && $stay->listing->slug)
                                                <a href="{{ route('stays.show', $stay->listing->slug) }}" class="px-3.5 py-1.5 rounded-full border border-[#e7e7ea] hover:bg-[#f5f5f7] text-xs font-semibold text-[#1d1d1f] transition">
                                                    View public
                                                </a>
                                            @endif
                                            <a href="{{ route('host.dashboard') }}" class="px-3.5 py-1.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition">
                                                Calendar &amp; rates
                                            </a>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    <!-- Upcoming Guest Reservations -->
                    <div class="ere-panel p-6 sm:p-8 space-y-4">
                        <h3 class="text-base font-semibold text-[#1d1d1f]">Recent Guest Reservations</h3>
                        @if($hostBookings->isEmpty())
                            <p class="text-xs text-[#6e6e73] py-4">No reservations booked yet for your stays.</p>
                        @else
                            <div class="divide-y divide-[#e7e7ea]">
                                @foreach($hostBookings as $hb)
                                    @php
                                        $hbst = is_object($hb->status) && enum_exists($hb->status::class) ? $hb->status->value : (string) $hb->status;
                                    @endphp
                                    <div class="py-3 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <strong class="font-mono text-[#1d1d1f]">{{ $hb->booking_code }}</strong>
                                                <span class="text-[#6e6e73]">Guest: <strong class="text-[#1d1d1f]">{{ $hb->guest?->name ?? 'Guest' }}</strong></span>
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50]">
                                                    {{ ucfirst($hbst) }}
                                                </span>
                                            </div>
                                            <p class="text-[#6e6e73] mt-0.5">
                                                {{ $hb->check_in_date?->format('M d, Y') ?? $hb->check_in_date }} &rarr; {{ $hb->check_out_date?->format('M d, Y') ?? $hb->check_out_date }}
                                                ({{ $hb->nights_count }} nights)
                                                • Total: <strong class="text-[#1d1d1f]">ETB {{ number_format((float) $hb->total_amount_etb) }}</strong>
                                            </p>
                                        </div>
                                        <a href="{{ route('messages.inbox') }}" class="px-3.5 py-1.5 rounded-full border border-[#e7e7ea] text-[#1d1d1f] hover:bg-[#f5f5f7] font-semibold transition shrink-0">
                                            Message guest
                                        </a>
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
            <div x-show="activeTab === 'purchases'" class="space-y-6">

                <!-- 1. Guest Stay Reservations -->
                <div class="ere-panel p-6 sm:p-8 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-base font-semibold text-[#1d1d1f]">Guest Stay Bookings</h3>
                            <p class="text-xs text-[#6e6e73]">Short stays and vacation accommodations reserved by you.</p>
                        </div>
                        <a href="{{ route('stays.index') }}" class="px-4 py-1.5 rounded-full bg-[#ece8df] text-[#1d1d1f] hover:bg-[#1d1d1f] hover:text-white text-xs font-semibold transition">
                            Explore stays
                        </a>
                    </div>

                    @if($guestBookings->isEmpty())
                        <div class="text-center py-6 px-4 rounded-2xl border border-dashed border-[#e7e7ea] bg-[#f5f5f7]">
                            <span class="text-3xl">🏖️</span>
                            <p class="mt-2 text-xs text-[#6e6e73]">No short stays reserved yet.</p>
                            <a href="{{ route('stays.index') }}" class="mt-2 inline-block text-xs font-semibold text-[#315c50] hover:underline">
                                Browse Ethiopian stays &rarr;
                            </a>
                        </div>
                    @else
                        <div class="divide-y divide-[#e7e7ea]">
                            @foreach($guestBookings as $gb)
                                @php
                                    $gbst = is_object($gb->status) && enum_exists($gb->status::class) ? $gb->status->value : (string) $gb->status;
                                @endphp
                                <div class="py-3 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h4 class="text-sm font-semibold text-[#1d1d1f]">{{ $gb->property?->title_en ?? 'Accommodation' }}</h4>
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50]">
                                                {{ ucfirst($gbst) }}
                                            </span>
                                        </div>
                                        <p class="text-[#6e6e73] mt-0.5">
                                            Code: <span class="font-mono text-[#1d1d1f]">{{ $gb->booking_code }}</span>
                                            • Host: <strong class="text-[#1d1d1f]">{{ $gb->host?->display_name ?? 'Host' }}</strong>
                                            • {{ $gb->check_in_date?->format('M d, Y') ?? $gb->check_in_date }} &rarr; {{ $gb->check_out_date?->format('M d, Y') ?? $gb->check_out_date }}
                                            • <strong class="text-[#1d1d1f]">ETB {{ number_format((float) $gb->total_amount_etb) }}</strong>
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2 shrink-0">
                                        @if($gb->stayProfile && $gb->stayProfile->listing && $gb->stayProfile->listing->slug)
                                            <a href="{{ route('stays.show', $gb->stayProfile->listing->slug) }}" class="px-3.5 py-1.5 rounded-full border border-[#e7e7ea] hover:bg-[#f5f5f7] text-[#1d1d1f] font-semibold transition">
                                                Stay details
                                            </a>
                                        @endif
                                        <a href="{{ route('messages.inbox') }}" class="px-3.5 py-1.5 rounded-full bg-[#1d1d1f] text-white hover:bg-[#315c50] font-semibold transition">
                                            Contact host
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- 2. Rental Applications & Active Leases -->
                <div class="ere-panel p-6 sm:p-8 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-base font-semibold text-[#1d1d1f]">Rental Applications &amp; Leases</h3>
                            <p class="text-xs text-[#6e6e73]">Long-term tenancy applications and signed lease contracts.</p>
                        </div>
                        <a href="{{ route('tenant.profile') }}" class="px-4 py-1.5 rounded-full border border-[#e7e7ea] hover:bg-[#f5f5f7] text-xs font-semibold text-[#1d1d1f] transition">
                            Tenant profile
                        </a>
                    </div>

                    @if($rentalApplications->isEmpty() && $tenantLeases->isEmpty())
                        <div class="text-center py-6 px-4 rounded-2xl border border-dashed border-[#e7e7ea] bg-[#f5f5f7]">
                            <span class="text-3xl">📋</span>
                            <p class="mt-2 text-xs text-[#6e6e73]">No rental applications or active leases recorded for your account.</p>
                            <a href="{{ url('/search?mode=RENT') }}" class="mt-2 inline-block text-xs font-semibold text-[#315c50] hover:underline">
                                Search properties for rent &rarr;
                            </a>
                        </div>
                    @else
                        <!-- Applications -->
                        @if($rentalApplications->isNotEmpty())
                            <div>
                                <h4 class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73] mb-2">Submitted Applications</h4>
                                <div class="divide-y divide-[#e7e7ea]">
                                    @foreach($rentalApplications as $app)
                                        @php
                                            $appst = is_object($app->status) && enum_exists($app->status::class) ? $app->status->value : (string) $app->status;
                                        @endphp
                                        <div class="py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="font-semibold text-[#1d1d1f]">{{ $app->property?->title_en ?? 'Property' }}</span>
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-sky-50 text-sky-900 border border-sky-200">
                                                        {{ ucfirst($appst) }}
                                                    </span>
                                                </div>
                                                <p class="text-[#6e6e73] mt-0.5">
                                                    Code: <span class="font-mono text-[#1d1d1f]">{{ $app->application_code }}</span>
                                                    • Landlord: {{ $app->landlord?->name ?? 'Landlord' }}
                                                    • Proposed Rent: <strong class="text-[#1d1d1f]">ETB {{ number_format((float) $app->proposed_monthly_rent_etb) }}/mo</strong>
                                                </p>
                                            </div>
                                            <a href="{{ route('rental-applications.show', $app->uuid) }}" class="px-3.5 py-1.5 rounded-full border border-[#e7e7ea] text-[#1d1d1f] hover:bg-[#f5f5f7] font-semibold transition">
                                                View application
                                            </a>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Leases -->
                        @if($tenantLeases->isNotEmpty())
                            <div class="pt-3 border-t border-[#e7e7ea]">
                                <h4 class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73] mb-2">Active Lease Contracts</h4>
                                <div class="divide-y divide-[#e7e7ea]">
                                    @foreach($tenantLeases as $lse)
                                        @php
                                            $lsest = is_object($lse->status) && enum_exists($lse->status::class) ? $lse->status->value : (string) $lse->status;
                                        @endphp
                                        <div class="py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="font-semibold text-[#1d1d1f]">{{ $lse->property?->title_en ?? 'Leased Property' }}</span>
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50]">
                                                        {{ ucfirst($lsest) }}
                                                    </span>
                                                </div>
                                                <p class="text-[#6e6e73] mt-0.5">
                                                    Code: <span class="font-mono text-[#1d1d1f]">{{ $lse->lease_code }}</span>
                                                    • Term: {{ $lse->start_date }} &rarr; {{ $lse->end_date }}
                                                    • Rent: <strong class="text-[#1d1d1f]">ETB {{ number_format((float) $lse->monthly_rent_etb) }}/mo</strong>
                                                </p>
                                            </div>
                                            <div class="flex items-center gap-2 shrink-0">
                                                <a href="{{ route('rent.schedule', $lse->uuid) }}" class="px-3.5 py-1.5 rounded-full border border-[#e7e7ea] text-[#1d1d1f] hover:bg-[#f5f5f7] font-semibold transition">
                                                    Rent schedule
                                                </a>
                                                <a href="{{ route('leases.show', $lse->uuid) }}" class="px-3.5 py-1.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold transition">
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
                <div class="ere-panel p-6 sm:p-8 space-y-4">
                    <h3 class="text-base font-semibold text-[#1d1d1f]">Purchase Offers &amp; Project Unit Holds</h3>
                    <p class="text-xs text-[#6e6e73]">Submitted offers and off-plan apartment unit reservations.</p>

                    @if($purchaseOffers->isEmpty() && $unitReservations->isEmpty())
                        <div class="text-center py-6 px-4 rounded-2xl border border-dashed border-[#e7e7ea] bg-[#f5f5f7]">
                            <span class="text-3xl">🤝</span>
                            <p class="mt-2 text-xs text-[#6e6e73]">No active purchase offers or unit reservations.</p>
                            <a href="{{ url('/search?mode=BUY') }}" class="mt-2 inline-block text-xs font-semibold text-[#315c50] hover:underline">
                                Search properties for sale &rarr;
                            </a>
                        </div>
                    @else
                        <!-- Offers -->
                        @if($purchaseOffers->isNotEmpty())
                            <div class="divide-y divide-[#e7e7ea]">
                                @foreach($purchaseOffers as $ofr)
                                    <div class="py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                                        <div>
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-semibold text-[#1d1d1f]">{{ $ofr->property?->title_en ?? 'Property Offer' }}</span>
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-900 border border-amber-200">
                                                    {{ ucfirst($ofr->status) }}
                                                </span>
                                            </div>
                                            <p class="text-[#6e6e73] mt-0.5">
                                                Offer Code: <span class="font-mono text-[#1d1d1f]">{{ $ofr->offer_code }}</span>
                                                • Offered: <strong class="text-[#1d1d1f]">ETB {{ number_format((float) $ofr->latest_amount_etb) }}</strong>
                                                (Asking: ETB {{ number_format((float) $ofr->listed_asking_price_etb) }})
                                            </p>
                                        </div>
                                        <a href="{{ route('messages.inbox') }}" class="px-3.5 py-1.5 rounded-full border border-[#e7e7ea] text-[#1d1d1f] hover:bg-[#f5f5f7] font-semibold transition">
                                            Negotiation chat
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <!-- Reservations -->
                        @if($unitReservations->isNotEmpty())
                            <div class="pt-3 border-t border-[#e7e7ea]">
                                <h4 class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73] mb-2">Off-Plan Unit Holds</h4>
                                <div class="divide-y divide-[#e7e7ea]">
                                    @foreach($unitReservations as $res)
                                        @php
                                            $resst = is_object($res->status) && enum_exists($res->status::class) ? $res->status->value : (string) $res->status;
                                        @endphp
                                        <div class="py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs">
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="font-semibold text-[#1d1d1f]">{{ $res->project?->name_en ?? 'Development Project' }}</span>
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-50 text-rose-900 border border-rose-200">
                                                        {{ ucfirst($resst) }}
                                                    </span>
                                                </div>
                                                <p class="text-[#6e6e73] mt-0.5">
                                                    Unit Code: <span class="font-mono text-[#1d1d1f]">{{ $res->unit?->unit_code ?? 'Unit' }}</span>
                                                    • Agreed Price: <strong class="text-[#1d1d1f]">ETB {{ number_format((float) $res->agreed_price_etb) }}</strong>
                                                    • Deposit: ETB {{ number_format((float) $res->deposit_amount_etb) }}
                                                </p>
                                            </div>
                                            @if($res->project && $res->project->slug)
                                                <a href="{{ route('projects.show', $res->project->slug) }}" class="px-3.5 py-1.5 rounded-full border border-[#e7e7ea] text-[#1d1d1f] hover:bg-[#f5f5f7] font-semibold transition">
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
                            <div class="pt-3 border-t border-[#e7e7ea]">
                                <div class="flex flex-wrap items-center justify-between gap-2 mb-2">
                                    <h4 class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">Signed Sales Contracts &amp; Verified Seller Identity</h4>
                                    <span class="text-[10px] text-[#315c50] font-semibold bg-[#dce8e2] px-2.5 py-0.5 rounded-full">Statutory Protected Contracts</span>
                                </div>
                                <div class="divide-y divide-[#e7e7ea]">
                                    @foreach($salesContracts as $cnt)
                                        @php
                                            $cntSt = is_object($cnt->status) && enum_exists($cnt->status::class) ? $cnt->status->value : (string) $cnt->status;
                                            $cntSnap = $cnt->seller_identity_snapshot_json ?? [];
                                        @endphp
                                        <div class="py-3 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 text-xs">
                                            <div>
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="font-semibold text-[#1d1d1f]">{{ $cnt->project?->name ?? 'Development Project' }} • {{ $cnt->unit?->unit_code ?? 'Unit' }}</span>
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50]">
                                                        {{ ucfirst($cntSt) }}
                                                    </span>
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#ece8df] text-[#1d1d1f]">
                                                        Seller Verified: {{ $cntSnap['company_legal_name'] ?? $cnt->developerCompany?->name ?? 'Developer' }}
                                                    </span>
                                                </div>
                                                <p class="text-[#6e6e73] mt-0.5">
                                                    Contract: <span class="font-mono text-[#1d1d1f] font-semibold">{{ $cnt->contract_code }}</span>
                                                    • Price: <strong class="text-[#1d1d1f]">ETB {{ number_format((float) $cnt->contract_price_etb) }}</strong>
                                                    • Deposit: <span class="text-[#315c50] font-semibold">ETB {{ number_format((float) $cnt->deposit_paid_etb) }}</span>
                                                    • Signer ID: <span class="font-mono text-[#1d1d1f]">{{ $cntSnap['authorized_representative']['masked_national_id'] ?? 'FAN-****-Verified' }}</span>
                                                </p>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                                <a href="{{ route('buyer.contracts.show', $cnt->contract_code) }}" class="px-4 py-1.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold shadow-xs transition">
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

                <!-- 4. Saved Favorites -->
                @if($favorites->isNotEmpty())
                    <div class="ere-panel p-6 sm:p-8 space-y-4">
                        <div class="flex items-center justify-between">
                            <h3 class="text-base font-semibold text-[#1d1d1f]">Saved Favorites</h3>
                            <a href="{{ route('favorites.index') }}" class="text-xs font-semibold text-[#315c50] hover:underline">
                                View all ({{ $consumerCounts['favorites'] }}) &rarr;
                            </a>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-4">
                            @foreach($favorites as $fav)
                                @if($fav->listing && $fav->listing->property)
                                    <a href="{{ route('listings.show', $fav->listing->slug ?? '') }}" class="p-3 rounded-2xl border border-[#e7e7ea] hover:border-[#315c50] transition group block">
                                        <div class="aspect-video bg-[#f5f5f7] rounded-xl overflow-hidden mb-2">
                                            @if($fav->listing->property->coverImage)
                                                <img src="{{ Storage::url($fav->listing->property->coverImage->webp_medium_path ?? $fav->listing->property->coverImage->original_sanitized_path) }}" alt="" class="w-full h-full object-cover">
                                            @else
                                                <div class="w-full h-full flex items-center justify-center text-[#6e6e73] text-xl">🏠</div>
                                            @endif
                                        </div>
                                        <h5 class="text-xs font-semibold text-[#1d1d1f] group-hover:text-[#315c50] truncate">{{ $fav->listing->property->title_en }}</h5>
                                        <p class="text-[11px] font-semibold text-[#6e6e73] mt-0.5">ETB {{ number_format((float) $fav->listing->price_etb) }}</p>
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
            <div x-show="activeTab === 'profile'" class="space-y-6">

                <!-- Profile Information Card -->
                <div class="ere-panel p-6 sm:p-8 space-y-6">
                    <div>
                        <h3 class="text-base font-semibold text-[#1d1d1f]">Personal Information &amp; Preferences</h3>
                        <p class="text-xs text-[#6e6e73]">Manage your verified identity, contact information, and privacy settings.</p>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea]">
                            <span class="text-[#6e6e73] font-medium">Full Legal Name</span>
                            <p class="text-sm font-semibold text-[#1d1d1f] mt-1">{{ $user->name }}</p>
                        </div>
                        <div class="p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea]">
                            <span class="text-[#6e6e73] font-medium">Normalized Ethiopian Mobile</span>
                            <p class="text-sm font-semibold font-mono text-[#1d1d1f] mt-1">{{ $user->phone }}</p>
                        </div>
                        <div class="p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea]">
                            <span class="text-[#6e6e73] font-medium">Email Address</span>
                            <div class="flex flex-wrap items-center justify-between gap-2 mt-1">
                                <p class="text-sm font-semibold text-[#1d1d1f] break-all">{{ $user->email ?? 'Not linked' }}</p>
                                @if($user->email)
                                    @if($user->hasVerifiedEmail())
                                        <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#315c50] bg-[#dce8e2] px-2.5 py-0.5 rounded-full">
                                            ✓ Verified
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
                        <div class="p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea]">
                            <span class="text-[#6e6e73] font-medium">Phone Privacy Mode</span>
                            <p class="text-sm font-semibold text-[#1d1d1f] mt-1">{{ ucfirst(str_replace('_', ' ', $user->phone_privacy?->value ?? 'show_phone')) }}</p>
                        </div>
                    </div>
                </div>

                <!-- Account Security & Dual Authentication Credentials -->
                <div class="ere-panel p-6 sm:p-8 space-y-6">
                    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                        <div>
                            <h3 class="text-base font-semibold text-[#1d1d1f]">Authentication &amp; Dual-Access Credentials</h3>
                            <p class="text-xs text-[#6e6e73]">Configure both Phone OTP and Email/Password credentials so you can sign in regardless of platform authentication mode.</p>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            @if(!empty($user->password))
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#dce8e2] text-[#315c50]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-[#315c50]"></span>
                                    Dual Access Ready
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold bg-[#ece8df] text-[#1d1d1f]">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-600 animate-pulse"></span>
                                    OTP Only (No Password)
                                </span>
                            @endif
                        </div>
                    </div>

                    @if(session('status'))
                        <div class="p-3.5 rounded-2xl bg-[#dce8e2] border border-[#315c50]/20 text-xs font-semibold text-[#315c50]">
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
                            <label for="cred_email" class="block text-xs font-semibold text-[#1d1d1f] uppercase tracking-wider">
                                Linked Email Address
                            </label>
                            <input
                                id="cred_email"
                                name="email"
                                type="email"
                                value="{{ old('email', $user->email) }}"
                                placeholder="name@example.com"
                                class="ere-input w-full px-4 py-2.5 text-xs sm:text-sm"
                            >
                            <p class="text-[11px] text-[#6e6e73]">Enables password login and recovery notifications.</p>
                        </div>

                        @if(!empty($user->password))
                            <!-- Current Password -->
                            <div class="space-y-1">
                                <label for="current_password" class="block text-xs font-semibold text-[#1d1d1f] uppercase tracking-wider">
                                    Current Password
                                </label>
                                <input
                                    id="current_password"
                                    name="current_password"
                                    type="password"
                                    placeholder="Enter current password to change"
                                    class="ere-input w-full px-4 py-2.5 text-xs sm:text-sm"
                                >
                            </div>
                        @endif

                        <!-- New Password Row -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div class="space-y-1">
                                <label for="new_password" class="block text-xs font-semibold text-[#1d1d1f] uppercase tracking-wider">
                                    {{ empty($user->password) ? 'Establish Password' : 'New Password' }}
                                </label>
                                <input
                                    id="new_password"
                                    name="password"
                                    type="password"
                                    {{ empty($user->password) ? 'required' : '' }}
                                    placeholder="Min. 8 characters"
                                    class="ere-input w-full px-4 py-2.5 text-xs sm:text-sm"
                                >
                            </div>
                            <div class="space-y-1">
                                <label for="new_password_confirmation" class="block text-xs font-semibold text-[#1d1d1f] uppercase tracking-wider">
                                    Confirm Password
                                </label>
                                <input
                                    id="new_password_confirmation"
                                    name="password_confirmation"
                                    type="password"
                                    {{ empty($user->password) ? 'required' : '' }}
                                    placeholder="Confirm password"
                                    class="ere-input w-full px-4 py-2.5 text-xs sm:text-sm"
                                >
                            </div>
                        </div>

                        <button
                            type="submit"
                            class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition shadow-xs cursor-pointer"
                        >
                            {{ empty($user->password) ? 'Save Password & Enable Dual Login' : 'Update Credentials' }}
                        </button>
                    </form>
                </div>

                <!-- Trust & Verification Ladder -->
                <div class="ere-panel p-6 sm:p-8 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <h3 class="text-base font-semibold text-[#1d1d1f]">Platform Trust &amp; Verification Level</h3>
                            <p class="text-xs text-[#6e6e73]">Proclamation No. 1357/2024 compliance and anti-fraud verification tier.</p>
                        </div>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#dce8e2] text-[#315c50]">
                            Level {{ $user->verification_level }} / 5
                        </span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-5 gap-3 pt-2 text-xs">
                        <div class="p-3 rounded-2xl border {{ $user->verification_level >= 1 ? 'border-[#315c50]/30 bg-[#dce8e2]/50' : 'border-[#e7e7ea] opacity-60' }}">
                            <span class="font-semibold text-[#1d1d1f]">Level 1</span>
                            <p class="text-[11px] text-[#6e6e73] mt-1">OTP Mobile Verified</p>
                            <span class="mt-2 inline-block text-[10px] font-semibold text-[#315c50]">{{ $user->verification_level >= 1 ? '✓ Active' : 'Pending' }}</span>
                        </div>
                        <div class="p-3 rounded-2xl border {{ $user->verification_level >= 2 ? 'border-[#315c50]/30 bg-[#dce8e2]/50' : 'border-[#e7e7ea] opacity-60' }}">
                            <span class="font-semibold text-[#1d1d1f]">Level 2</span>
                            <p class="text-[11px] text-[#6e6e73] mt-1">Kebele / Fayda ID</p>
                            <span class="mt-2 inline-block text-[10px] font-semibold text-[#315c50]">{{ $user->verification_level >= 2 ? '✓ Active' : 'Unsubmitted' }}</span>
                        </div>
                        <div class="p-3 rounded-2xl border {{ $user->verification_level >= 3 ? 'border-[#315c50]/30 bg-[#dce8e2]/50' : 'border-[#e7e7ea] opacity-60' }}">
                            <span class="font-semibold text-[#1d1d1f]">Level 3</span>
                            <p class="text-[11px] text-[#6e6e73] mt-1">Title Deed Vault</p>
                            <span class="mt-2 inline-block text-[10px] font-semibold text-[#315c50]">{{ $user->verification_level >= 3 ? '✓ Active' : 'Unsubmitted' }}</span>
                        </div>
                        <div class="p-3 rounded-2xl border {{ $user->verification_level >= 4 ? 'border-[#315c50]/30 bg-[#dce8e2]/50' : 'border-[#e7e7ea] opacity-60' }}">
                            <span class="font-semibold text-[#1d1d1f]">Level 4</span>
                            <p class="text-[11px] text-[#6e6e73] mt-1">Physical Inspection</p>
                            <span class="mt-2 inline-block text-[10px] font-semibold text-[#315c50]">{{ $user->verification_level >= 4 ? '✓ Active' : 'Unsubmitted' }}</span>
                        </div>
                        <div class="p-3 rounded-2xl border {{ $user->verification_level >= 5 ? 'border-[#315c50]/30 bg-[#dce8e2]/50' : 'border-[#e7e7ea] opacity-60' }}">
                            <span class="font-semibold text-[#1d1d1f]">Level 5</span>
                            <p class="text-[11px] text-[#6e6e73] mt-1">Trade License / Tin</p>
                            <span class="mt-2 inline-block text-[10px] font-semibold text-[#315c50]">{{ $user->verification_level >= 5 ? '✓ Active' : 'Unsubmitted' }}</span>
                        </div>
                    </div>
                </div>

                <!-- Business / Company Affiliation -->
                <div class="ere-panel p-6 sm:p-8 space-y-4">
                    <div class="flex items-center justify-between">
                        <div>
                            <h3 class="text-base font-semibold text-[#1d1d1f]">Company &amp; Agency Profiles</h3>
                            <p class="text-xs text-[#6e6e73]">Corporate brokerages, property management entities, or development firms owned by you.</p>
                        </div>
                    </div>

                    @if($companies->isEmpty())
                        <div class="p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] text-xs text-[#6e6e73]">
                            <p>You have not registered a corporate company or agency on ERE. Individual users can publish, buy, rent, and host without a company entity.</p>
                        </div>
                    @else
                        <div class="divide-y divide-[#e7e7ea]">
                            @foreach($companies as $comp)
                                <div class="py-3 flex flex-wrap items-center justify-between gap-2 text-xs">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <h4 class="text-sm font-semibold text-[#1d1d1f]">{{ $comp->legal_name }}</h4>
                                            @if($comp->trade_name)<span class="text-[#6e6e73]">({{ $comp->trade_name }})</span>@endif
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50] uppercase">
                                                {{ $comp->company_type }}
                                            </span>
                                        </div>
                                        <p class="text-[#6e6e73] mt-0.5">
                                            TIN: <span class="font-mono text-[#1d1d1f]">{{ $comp->tin_number ?? 'Pending' }}</span>
                                            • Branches: {{ $comp->branches->count() }}
                                            • Status: <strong class="text-[#1d1d1f]">{{ ucfirst($comp->status) }}</strong>
                                        </p>
                                    </div>
                                    @if($user->isAgent() || $comp->company_type === 'agency')
                                        <a href="{{ route('portfolio.dashboard') }}" class="px-3.5 py-1.5 rounded-full border border-[#e7e7ea] text-[#1d1d1f] hover:bg-[#f5f5f7] font-semibold transition">
                                            Manage portfolio
                                        </a>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <!-- Security & Audit History -->
                <div class="ere-panel p-6 sm:p-8 space-y-4">
                    <h3 class="text-base font-semibold text-[#1d1d1f]">Recent Security &amp; Activity Log</h3>
                    @if($auditLogs->isEmpty())
                        <p class="text-xs text-[#6e6e73]">No audit activity recorded yet.</p>
                    @else
                        <div class="divide-y divide-[#e7e7ea] font-mono text-[11px]">
                            @foreach($auditLogs as $log)
                                <div class="py-2 flex items-center justify-between text-[#6e6e73]">
                                    <span>{{ $log->event ?? 'action' }} &bull; {{ $log->auditable_type ?? 'Entity' }}</span>
                                    <span class="text-[#6e6e73]">{{ $log->created_at?->diffForHumans() }}</span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

            </div>

        </div>
    </div>
</x-ere.dashboard-shell>
