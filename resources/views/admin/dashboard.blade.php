<x-ere.dashboard-shell
    :title="__('National Admin & Market Intelligence Center')"
    :subtitle="__('Platform oversight, fraud signals, live listing moderation, and city price indicators.')"
    activeWorkspace="admin"
    activeNav="admin_dashboard"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => __('Admin Intelligence Center')]
    ]"
>
    <x-slot:actions>
        <a
            href="{{ route('admin.moderation.index') }}"
            class="px-4 py-2 rounded-full bg-rose-700 hover:bg-rose-800 text-white font-semibold text-xs flex items-center gap-1.5 transition haven-btn-press"
        >
            <x-ere.icon name="shield-check" />
            <span>{{ __('Moderation Queue') }}</span>
        </a>
        @if(auth()->user()?->hasAnyRole(['super_admin', 'platform_admin']))
            <a
                href="{{ route('admin.staff.index') }}"
                class="px-4 py-2 rounded-full bg-[var(--accent-soft)] hover:bg-[var(--accent)] text-[var(--accent)] hover:text-white font-semibold text-xs flex items-center gap-1.5 transition haven-btn-press"
            >
                <x-ere.icon name="users" />
                <span>{{ __('staff.staff_management') }}</span>
            </a>
        @endif
        @if(auth()->user()?->hasRole('super_admin'))
            <a
                href="{{ route('admin.rbac.index') }}"
                class="btn btn-primary haven-btn-press text-xs flex items-center gap-1.5"
            >
                <x-ere.icon name="lock-keyhole" />
                <span>{{ __('RBAC Workbench') }}</span>
            </a>
        @endif
        <a
            href="{{ route('admin.languages') }}"
            class="btn haven-btn-press text-xs flex items-center gap-1.5"
        >
            <x-ere.icon name="globe" />
            <span>{{ __('Languages') }}</span>
        </a>
    </x-slot:actions>

    <div class="space-y-8">

        <!-- SRS Sections 37 & 127 Mandatory Data-Source Attribution Disclosure -->
        <div class="haven-card-muted p-5 text-xs text-[var(--ink)] flex flex-col sm:flex-row sm:items-center justify-between gap-4 haven-fade">
            <div>
                <strong class="text-[var(--ink)]">Market Intelligence Data Basis:</strong>
                <span class="text-[var(--muted)] font-normal ml-1">{{ $disclosureNotice ?? 'Platform-Derived Market Indicator: Metrics reflect active asking prices published on the platform and do not represent official government transaction registry valuations (SRS Sections 37 & 127).' }}</span>
            </div>
            <span class="haven-pill-neutral font-mono text-[11px] self-start sm:self-auto shrink-0">
                {{ $dataBasis ?? 'platform_asking_price_indicator' }}
            </span>
        </div>

        <!-- Live Database-Backed KPI Cards (SRS Section 120 & 214) -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4 haven-stagger">
            <div class="haven-card p-5 sm:p-6 space-y-1">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider block">Total Users</span>
                <div class="text-3xl font-normal text-[var(--ink)] font-display mt-1 tabular-nums">
                    {{ number_format($kpis['total_users'] ?? 0) }}
                </div>
                <span class="text-[11px] text-[var(--muted)] font-medium block">Registered Accounts</span>
            </div>

            <div class="haven-card p-5 sm:p-6 space-y-1">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider block">Master Properties</span>
                <div class="text-3xl font-normal text-[var(--ink)] font-display mt-1 tabular-nums">
                    {{ number_format($kpis['master_properties'] ?? 0) }}
                </div>
                <span class="text-[11px] text-[var(--muted)] font-medium block">Property Records</span>
            </div>

            <div class="haven-card bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173352] border-white/10! text-white p-5 sm:p-6 space-y-1">
                <span class="text-xs font-semibold text-[#ff8e66] uppercase tracking-wider block">Active Listings</span>
                <div class="text-3xl font-normal text-white font-display mt-1 tabular-nums">
                    {{ number_format($kpis['active_listings'] ?? 0) }}
                </div>
                <span class="text-[11px] text-white/75 font-semibold block">Live on Market</span>
            </div>

            <div class="haven-card p-5 sm:p-6 space-y-1">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider block">Inquiry Leads</span>
                <div class="text-3xl font-normal text-[var(--ink)] font-display mt-1 tabular-nums">
                    {{ number_format($kpis['inquiry_volume'] ?? 0) }}
                </div>
                <span class="text-[11px] text-[var(--muted)] font-medium block">Pipeline Volume</span>
            </div>

            @php
                $canReviewVerifications = auth()->user()?->hasRole('super_admin')
                    || auth()->user()?->hasAnyRole(['platform_admin', 'verification_officer'])
                    || auth()->user()?->hasAnyPermission(['verification.review', 'verification.approve', 'verification.reject']);
            @endphp
            @if($canReviewVerifications)
                <a href="{{ route('admin.verifications.index') }}" class="haven-card-hover hover:border-[var(--accent)]/40 p-5 sm:p-6 space-y-1 block">
                    <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider block">Verifications</span>
                    <div class="text-3xl font-normal text-amber-600 dark:text-amber-400 font-display mt-1 tabular-nums">
                        {{ number_format($kpis['pending_verifications'] ?? 0) }}
                    </div>
                    <span class="text-[11px] text-[var(--accent)] font-semibold inline-flex items-center gap-1">
                        <span>Open Review Queue</span>
                        <x-ere.icon name="arrow-right" />
                    </span>
                </a>
            @else
                <div class="haven-card p-5 sm:p-6 space-y-1">
                    <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider block">Verifications</span>
                    <div class="text-3xl font-normal text-amber-600 dark:text-amber-400 font-display mt-1 tabular-nums">
                        {{ number_format($kpis['pending_verifications'] ?? 0) }}
                    </div>
                    <span class="text-[11px] text-amber-700 dark:text-amber-400 font-semibold block">Pending Review</span>
                </div>
            @endif

            <div class="haven-card p-5 sm:p-6 space-y-1">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider block">Fraud Signals</span>
                <div class="text-3xl font-normal text-rose-600 dark:text-rose-400 font-display mt-1 tabular-nums">
                    {{ number_format($kpis['open_fraud_signals'] ?? 0) }}
                </div>
                <span class="text-[11px] text-rose-600 dark:text-rose-400 font-semibold block">Requires Action</span>
            </div>
        </div>

        <!-- SRS Section 215: National City Analytics Comparison Table -->
        <div class="haven-table-wrap haven-reveal overflow-hidden">
            <div class="px-6 sm:px-8 py-5 border-b border-[var(--line)] bg-[var(--surface-2)] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-normal text-[var(--ink)] font-display">National City Analytics Breakdown</h2>
                    <p class="text-xs text-[var(--muted)] mt-0.5">Aggregated live asking price indicators and active listing liquidity</p>
                </div>
                <span class="haven-pill-neutral text-xs">
                    Currency: ETB
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-[var(--surface-2)] text-[var(--muted)] border-b border-[var(--line)] uppercase tracking-wider text-[10px] font-semibold">
                            <th class="py-4 px-6 sm:px-8">City / Location</th>
                            <th class="py-4 px-4 text-right">Active Sales</th>
                            <th class="py-4 px-4 text-right">Active Rentals</th>
                            <th class="py-4 px-4 text-right">Median Asking Price</th>
                            <th class="py-4 px-4 text-right">Avg Price / m²</th>
                            <th class="py-4 px-6 sm:px-8 text-right">Inquiry Volume</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)] text-[var(--ink)] bg-[var(--surface)]">
                        @forelse($cityAnalytics as $row)
                            <tr class="hover:bg-[var(--surface-2)]/70 transition-colors">
                                <td class="py-4 px-6 sm:px-8 font-semibold text-[var(--ink)]">
                                    {{ $row['name_en'] }}
                                    @if(!empty($row['name_am']))
                                        <span class="font-normal text-[var(--muted)] ml-1">({{ $row['name_am'] }})</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-right font-medium tabular-nums">
                                    {{ number_format($row['active_sale_count']) }}
                                </td>
                                <td class="py-4 px-4 text-right font-medium tabular-nums">
                                    {{ number_format($row['active_rent_count']) }}
                                </td>
                                <td class="py-4 px-4 text-right font-semibold text-[var(--ink)] font-mono tabular-nums">
                                    @if($row['median_sale_price'] > 0)
                                        {{ \App\Support\Money\EtbFormatter::format($row['median_sale_price']) }}
                                    @else
                                        <span class="text-[var(--muted)] font-normal">N/A</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-right text-[var(--accent)] font-semibold font-mono tabular-nums">
                                    @if($row['avg_price_per_sqm'] > 0)
                                        {{ \App\Support\Money\EtbFormatter::format($row['avg_price_per_sqm']) }}/m²
                                    @else
                                        <span class="text-[var(--muted)] font-normal">N/A</span>
                                    @endif
                                </td>
                                <td class="py-4 px-6 sm:px-8 text-right font-semibold text-[var(--ink)] tabular-nums">
                                    {{ number_format($row['inquiries_count']) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 px-6 text-center text-[var(--muted)] font-medium">
                                    No city location analytics available yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
