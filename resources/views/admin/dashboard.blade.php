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
            class="px-4 py-2 rounded-full bg-rose-700 hover:bg-rose-800 text-white font-semibold text-xs flex items-center gap-1.5 transition"
        >
            <span>🛡️</span>
            <span>{{ __('Moderation Queue') }}</span>
        </a>
        @if(auth()->user()?->hasAnyRole(['super_admin', 'platform_admin']))
            <a
                href="{{ route('admin.staff.index') }}"
                class="px-4 py-2 rounded-full bg-[#dce8e2] hover:bg-[#315c50] text-[#315c50] hover:text-white font-semibold text-xs flex items-center gap-1.5 transition"
            >
                <span>👥</span>
                <span>{{ __('staff.staff_management') }}</span>
            </a>
        @endif
        @if(auth()->user()?->hasRole('super_admin'))
            <a
                href="{{ route('admin.rbac.index') }}"
                class="px-4 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs flex items-center gap-1.5 transition"
            >
                <span>🔐</span>
                <span>{{ __('RBAC Workbench') }}</span>
            </a>
        @endif
        <a
            href="{{ route('admin.languages') }}"
            class="px-4 py-2 rounded-full bg-white border border-[#e7e7ea] text-[#1d1d1f] hover:bg-[#f5f5f7] font-semibold text-xs flex items-center gap-1.5 transition"
        >
            <span>🌐</span>
            <span>{{ __('Languages') }}</span>
        </a>
    </x-slot:actions>

    <div class="space-y-8">

        <!-- SRS Sections 37 & 127 Mandatory Data-Source Attribution Disclosure -->
        <div class="p-5 rounded-2xl bg-[#ece8df] border border-[#e7e7ea] text-xs text-[#1d1d1f] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <strong class="text-[#1d1d1f]">Market Intelligence Data Basis:</strong>
                <span class="text-[#6e6e73] font-normal ml-1">{{ $disclosureNotice ?? 'Platform-Derived Market Indicator: Metrics reflect active asking prices published on the platform and do not represent official government transaction registry valuations (SRS Sections 37 & 127).' }}</span>
            </div>
            <span class="inline-block px-3 py-1 rounded-full bg-white font-mono text-[11px] font-semibold text-[#1d1d1f] border border-[#e7e7ea] self-start sm:self-auto shrink-0">
                {{ $dataBasis ?? 'platform_asking_price_indicator' }}
            </span>
        </div>

        <!-- Live Database-Backed KPI Cards (SRS Section 120 & 214) -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            <div class="ere-panel p-5 sm:p-6 hover:shadow-sm transition-all space-y-1">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block">Total Users</span>
                <div class="text-3xl font-semibold text-[#1d1d1f] font-display mt-1">
                    {{ number_format($kpis['total_users'] ?? 0) }}
                </div>
                <span class="text-[11px] text-[#6e6e73] font-medium block">Registered Accounts</span>
            </div>

            <div class="ere-panel p-5 sm:p-6 hover:shadow-sm transition-all space-y-1">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block">Master Properties</span>
                <div class="text-3xl font-semibold text-[#1d1d1f] font-display mt-1">
                    {{ number_format($kpis['master_properties'] ?? 0) }}
                </div>
                <span class="text-[11px] text-[#6e6e73] font-medium block">Property Records</span>
            </div>

            <div class="ere-panel p-5 sm:p-6 hover:shadow-sm transition-all space-y-1">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block">Active Listings</span>
                <div class="text-3xl font-semibold text-[#1d1d1f] font-display mt-1">
                    {{ number_format($kpis['active_listings'] ?? 0) }}
                </div>
                <span class="text-[11px] text-[#315c50] font-semibold block">Live on Market</span>
            </div>

            <div class="ere-panel p-5 sm:p-6 hover:shadow-sm transition-all space-y-1">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block">Inquiry Leads</span>
                <div class="text-3xl font-semibold text-[#1d1d1f] font-display mt-1">
                    {{ number_format($kpis['inquiry_volume'] ?? 0) }}
                </div>
                <span class="text-[11px] text-[#6e6e73] font-medium block">Pipeline Volume</span>
            </div>

            <div class="ere-panel p-5 sm:p-6 hover:shadow-sm transition-all space-y-1">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block">Verifications</span>
                <div class="text-3xl font-semibold text-amber-700 font-display mt-1">
                    {{ number_format($kpis['pending_verifications'] ?? 0) }}
                </div>
                <span class="text-[11px] text-amber-800 font-semibold block">Pending Review</span>
            </div>

            <div class="ere-panel p-5 sm:p-6 hover:shadow-sm transition-all space-y-1">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block">Fraud Signals</span>
                <div class="text-3xl font-semibold text-rose-700 font-display mt-1">
                    {{ number_format($kpis['open_fraud_signals'] ?? 0) }}
                </div>
                <span class="text-[11px] text-rose-700 font-semibold block">Requires Action</span>
            </div>
        </div>

        <!-- SRS Section 215: National City Analytics Comparison Table -->
        <div class="ere-panel ere-table-shell overflow-hidden">
            <div class="px-6 sm:px-8 py-5 border-b border-[#e7e7ea] flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-lg font-semibold text-[#1d1d1f] font-display">National City Analytics Breakdown</h2>
                    <p class="text-xs text-[#6e6e73] mt-0.5">Aggregated live asking price indicators and active listing liquidity</p>
                </div>
                <span class="text-xs font-semibold px-3 py-1 rounded-full bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea]">
                    Currency: ETB
                </span>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-[#f5f5f7] text-[#6e6e73] border-b border-[#e7e7ea] uppercase tracking-wider text-[10px] font-semibold">
                            <th class="py-4 px-6 sm:px-8">City / Location</th>
                            <th class="py-4 px-4 text-right">Active Sales</th>
                            <th class="py-4 px-4 text-right">Active Rentals</th>
                            <th class="py-4 px-4 text-right">Median Asking Price</th>
                            <th class="py-4 px-4 text-right">Avg Price / m²</th>
                            <th class="py-4 px-6 sm:px-8 text-right">Inquiry Volume</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e7e7ea] text-[#1d1d1f]">
                        @forelse($cityAnalytics as $row)
                            <tr class="hover:bg-[#f5f5f7]/70 transition">
                                <td class="py-4 px-6 sm:px-8 font-semibold text-[#1d1d1f]">
                                    {{ $row['name_en'] }}
                                    @if(!empty($row['name_am']))
                                        <span class="font-normal text-[#6e6e73] ml-1">({{ $row['name_am'] }})</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-right font-medium">
                                    {{ number_format($row['active_sale_count']) }}
                                </td>
                                <td class="py-4 px-4 text-right font-medium">
                                    {{ number_format($row['active_rent_count']) }}
                                </td>
                                <td class="py-4 px-4 text-right font-semibold text-[#1d1d1f] font-mono">
                                    @if($row['median_sale_price'] > 0)
                                        {{ \App\Support\Money\EtbFormatter::format($row['median_sale_price']) }}
                                    @else
                                        <span class="text-[#6e6e73] font-normal">N/A</span>
                                    @endif
                                </td>
                                <td class="py-4 px-4 text-right text-[#315c50] font-semibold font-mono">
                                    @if($row['avg_price_per_sqm'] > 0)
                                        {{ \App\Support\Money\EtbFormatter::format($row['avg_price_per_sqm']) }}/m²
                                    @else
                                        <span class="text-[#6e6e73] font-normal">N/A</span>
                                    @endif
                                </td>
                                <td class="py-4 px-6 sm:px-8 text-right font-semibold text-[#1d1d1f]">
                                    {{ number_format($row['inquiries_count']) }}
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-12 px-6 text-center text-[#6e6e73] font-medium">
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
