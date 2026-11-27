<x-ere.dashboard-shell
    :title="__('Enterprise Property Management')"
    :subtitle="__('Multi-unit occupancy, financial performance, maintenance operations, and organizational management.')"
    activeWorkspace="portfolio"
    activeNav="portfolio"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => __('Enterprise Portfolio')]
    ]"
>
    <x-slot:actions>
        <a href="{{ route('portfolio.matrix') }}" class="px-4 py-2 rounded-full border border-[#e7e7ea] bg-white hover:bg-[#f5f5f7] text-[#1d1d1f] text-xs font-semibold transition">
            🏢 {{ __('Unit Matrix') }}
        </a>
        <a href="{{ route('portfolio.mandates') }}" class="px-4 py-2 rounded-full border border-[#e7e7ea] bg-white hover:bg-[#f5f5f7] text-[#1d1d1f] text-xs font-semibold transition">
            📜 {{ __('Mandates') }}
        </a>
        <a href="{{ route('maintenance.index') }}" class="px-4 py-2 rounded-full border border-[#e7e7ea] bg-white hover:bg-[#f5f5f7] text-[#1d1d1f] text-xs font-semibold transition">
            🔧 {{ __('Maintenance') }}
        </a>
        <a href="{{ route('invoices.create') }}" class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition">
            + {{ __('Issue Invoice') }}
        </a>
    </x-slot:actions>

    <div class="space-y-8">

        <!-- Filter Bar: Date Range & Branch Scope -->
        <div class="ere-panel p-5">
            <form method="GET" action="{{ route('portfolio.dashboard') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                @if($branches->isNotEmpty())
                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1.5">Branch Scope</label>
                        <select name="branch_id" class="ere-input w-full max-w-full min-w-0 truncate text-xs font-medium py-2.5 px-3">
                            <option value="">All Branches (Head Office)</option>
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" {{ (string) request('branch_id') === (string) $branch->id ? 'selected' : '' }}>
                                    {{ $branch->name_en }} ({{ $branch->branch_code }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1.5">From Date</label>
                    <input type="date" name="from_date" value="{{ request('from_date') }}" class="ere-input w-full text-xs font-medium py-2 px-3">
                </div>
                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1.5">To Date</label>
                    <input type="date" name="to_date" value="{{ request('to_date') }}" class="ere-input w-full text-xs font-medium py-2 px-3">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="w-full py-2.5 px-4 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition cursor-pointer">
                        Update Report
                    </button>
                    @if(request()->hasAny(['from_date', 'to_date', 'branch_id']))
                        <a href="{{ route('portfolio.dashboard') }}" class="py-2.5 px-4 rounded-full border border-[#e7e7ea] bg-white text-[#1d1d1f] text-xs font-semibold hover:bg-[#f5f5f7] transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- 11 Standard Business KPIs (SRS Section 196) -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
            <!-- 1. Properties Managed -->
            <div class="ere-panel p-6 hover:shadow-sm transition-all space-y-1">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Properties Managed</span>
                <div class="text-3xl font-semibold text-[#1d1d1f] font-display mt-1">{{ number_format($kpis['properties_managed']) }}</div>
                <span class="text-xs text-[#6e6e73] font-medium">Under active mandates</span>
            </div>

            <!-- 2. Total Units -->
            <div class="ere-panel p-6 hover:shadow-sm transition-all space-y-1">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Total Units</span>
                <div class="text-3xl font-semibold text-[#1d1d1f] font-display mt-1">{{ number_format($kpis['total_units']) }}</div>
                <span class="text-xs text-[#6e6e73] font-medium">Inventory portfolio</span>
            </div>

            <!-- 3. Occupied Units -->
            <div class="ere-panel p-6 hover:shadow-sm transition-all space-y-1">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Occupied Units</span>
                <div class="flex flex-wrap items-baseline gap-2 mt-1">
                    <span class="text-3xl font-semibold text-[#1d1d1f] font-display">{{ number_format($kpis['occupied_units']) }}</span>
                    <span class="text-xs font-semibold px-2.5 py-0.5 rounded-full bg-[#dce8e2] text-[#315c50]">
                        {{ $kpis['occupancy_rate_pct'] }}%
                    </span>
                </div>
                <span class="text-xs text-[#6e6e73] font-medium">Active leases & stays</span>
            </div>

            <!-- 4. Vacant Units -->
            <div class="ere-panel p-6 hover:shadow-sm transition-all space-y-1">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Vacant Units</span>
                <div class="text-3xl font-semibold text-[#1d1d1f] font-display mt-1">{{ number_format($kpis['vacant_units']) }}</div>
                <span class="text-xs text-[#6e6e73] font-medium">Ready for listing / lease</span>
            </div>

            <!-- 5. Tenants -->
            <div class="ere-panel p-6 hover:shadow-sm transition-all space-y-1">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Distinct Tenants</span>
                <div class="text-3xl font-semibold text-[#1d1d1f] font-display mt-1">{{ number_format($kpis['tenants']) }}</div>
                <span class="text-xs text-[#6e6e73] font-medium">Long-term contracts</span>
            </div>

            <!-- 6. Guests -->
            <div class="ere-panel p-6 hover:shadow-sm transition-all space-y-1">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Short-Stay Guests</span>
                <div class="text-3xl font-semibold text-[#1d1d1f] font-display mt-1">{{ number_format($kpis['guests']) }}</div>
                <span class="text-xs text-[#6e6e73] font-medium">Active today</span>
            </div>

            <!-- 7. Active Bookings -->
            <div class="ere-panel p-6 hover:shadow-sm transition-all space-y-1">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Active Bookings</span>
                <div class="text-3xl font-semibold text-[#1d1d1f] font-display mt-1">{{ number_format($kpis['active_bookings']) }}</div>
                <span class="text-xs text-[#6e6e73] font-medium">Checked-in & reserved</span>
            </div>

            <!-- 8. Rent Collected -->
            <div class="ere-panel p-6 hover:shadow-sm transition-all space-y-1">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Rent Collected</span>
                <div class="text-xl font-semibold text-[#315c50] font-mono mt-1">ETB {{ number_format($kpis['rent_collected_etb'], 2) }}</div>
                <span class="text-xs text-[#315c50] font-semibold">Confirmed payments</span>
            </div>

            <!-- Expected Rent -->
            <div class="ere-panel p-6 hover:shadow-sm transition-all space-y-1">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Expected Rent</span>
                <div class="text-xl font-semibold text-[#1d1d1f] font-mono mt-1">ETB {{ number_format($kpis['expected_rent_etb'] ?? 0.00, 2) }}</div>
                <span class="text-xs text-[#6e6e73] font-medium">Scheduled billing</span>
            </div>

            <!-- Outstanding Rent / Arrears -->
            <div class="ere-panel p-6 hover:shadow-sm transition-all space-y-1">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Outstanding Arrears</span>
                <div class="text-xl font-semibold {{ ($kpis['outstanding_rent_etb'] ?? 0) > 0 ? 'text-rose-700' : 'text-[#1d1d1f]' }} font-mono mt-1">
                    ETB {{ number_format($kpis['outstanding_rent_etb'] ?? 0.00, 2) }}
                </div>
                <span class="text-xs {{ ($kpis['outstanding_rent_etb'] ?? 0) > 0 ? 'text-rose-600 font-semibold' : 'text-[#6e6e73]' }}">Overdue balances</span>
            </div>

            <!-- 9. Open Maintenance Requests -->
            <div class="ere-panel p-6 hover:shadow-sm transition-all space-y-1">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Open Maintenance</span>
                <div class="text-3xl font-semibold text-amber-700 font-display mt-1">{{ number_format($kpis['open_maintenance_requests']) }}</div>
                <span class="text-xs text-[#6e6e73] font-medium">Awaiting completion</span>
            </div>

            <!-- 10. Active Cleaning Operations -->
            <div class="ere-panel p-6 hover:shadow-sm transition-all space-y-1">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Active Cleaning</span>
                <div class="text-3xl font-semibold text-[#315c50] font-display mt-1">{{ number_format($kpis['active_cleaning_operations']) }}</div>
                <span class="text-xs text-[#6e6e73] font-medium">In-progress housekeeping</span>
            </div>

            <!-- 11. Total Portfolio Revenue -->
            <div class="p-6 sm:p-7 rounded-[24px] bg-[#1d1d1f] text-white space-y-2 col-span-2 sm:col-span-3 lg:col-span-4 border border-white/10">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-white/70">Total Portfolio Realized Revenue</span>
                    <span class="text-[11px] px-3 py-1 rounded-full bg-white/10 text-white font-mono">ETB Realized</span>
                </div>
                <div class="text-3xl sm:text-4xl font-semibold font-display text-[#dce8e2]">ETB {{ number_format($kpis['total_portfolio_revenue_etb'], 2) }}</div>
                <div class="text-xs text-white/75 flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-white/10">
                    <span>Rent Collections: ETB {{ number_format($kpis['rent_collected_etb']) }}</span>
                    <span>Short-Stay Revenue: ETB {{ number_format($kpis['short_stay_revenue_etb']) }}</span>
                </div>
            </div>
        </div>

        <!-- Recent Workloads & Mandates Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Open Maintenance Tickets -->
            <div class="ere-panel p-6 sm:p-7 space-y-4">
                <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-4">
                    <h3 class="text-lg font-semibold text-[#1d1d1f] font-display">Recent Work Orders</h3>
                    <a href="{{ route('maintenance.index') }}" class="text-xs font-semibold text-[#315c50] hover:underline">
                        View All &rarr;
                    </a>
                </div>

                <div class="divide-y divide-[#e7e7ea] text-xs">
                    @forelse($recentTickets as $ticket)
                        <div class="py-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <span class="font-mono font-semibold text-[#315c50]">{{ $ticket->ticket_code }}</span>
                                <div class="font-semibold text-[#1d1d1f] text-sm mt-0.5 truncate">{{ $ticket->title }}</div>
                                <span class="text-xs text-[#6e6e73] font-medium">{{ $ticket->property?->title_en }}</span>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="capitalize px-3 py-1 rounded-full text-[11px] font-semibold bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea]">
                                    {{ $ticket->status->label() }}
                                </span>
                                <span class="block text-[11px] text-[#6e6e73] mt-1">@ethDate($ticket->created_at)</span>
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-[#6e6e73] font-medium">No active work orders.</div>
                    @endforelse
                </div>
            </div>

            <!-- Active Management Mandates -->
            <div class="ere-panel p-6 sm:p-7 space-y-4">
                <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-4">
                    <h3 class="text-lg font-semibold text-[#1d1d1f] font-display">Management Mandates</h3>
                    <a href="{{ route('portfolio.mandates') }}" class="text-xs font-semibold text-[#315c50] hover:underline">
                        Manage Mandates &rarr;
                    </a>
                </div>

                <div class="divide-y divide-[#e7e7ea] text-xs">
                    @forelse($recentMandates as $mandate)
                        <div class="py-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <span class="font-mono font-semibold text-[#315c50]">{{ $mandate->mandate_code }}</span>
                                <div class="font-semibold text-[#1d1d1f] text-sm mt-0.5 truncate">{{ $mandate->property?->title_en }}</div>
                                <span class="text-xs text-[#6e6e73] font-medium">Owner: {{ $mandate->owner?->name }}</span>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="font-semibold text-[#315c50] bg-[#dce8e2] px-2.5 py-0.5 rounded-full">{{ $mandate->management_fee_pct }}% fee</span>
                                <span class="block text-[11px] text-[#6e6e73] mt-1">From @ethDate($mandate->start_date)</span>
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-[#6e6e73] font-medium">No mandates recorded yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
