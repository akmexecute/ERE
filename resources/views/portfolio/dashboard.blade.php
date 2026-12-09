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
        <a href="{{ route('portfolio.matrix') }}" class="btn haven-btn-press inline-flex items-center gap-1.5 text-xs">
            <x-ere.icon name="building-2" />
            <span>{{ __('Unit Matrix') }}</span>
        </a>
        <a href="{{ route('portfolio.mandates') }}" class="btn haven-btn-press inline-flex items-center gap-1.5 text-xs">
            <x-ere.icon name="file-text" />
            <span>{{ __('Mandates') }}</span>
        </a>
        <a href="{{ route('maintenance.index') }}" class="btn haven-btn-press inline-flex items-center gap-1.5 text-xs">
            <x-ere.icon name="wrench" />
            <span>{{ __('Maintenance') }}</span>
        </a>
        <a href="{{ route('invoices.create') }}" class="btn btn-primary haven-btn-press text-xs">
            + {{ __('Issue Invoice') }}
        </a>
    </x-slot:actions>

    <div class="space-y-8">

        <!-- Filter Bar: Date Range & Branch Scope -->
        <div class="haven-card haven-reveal p-5">
            <form method="GET" action="{{ route('portfolio.dashboard') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-4 items-end">
                @if($branches->isNotEmpty())
                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">Branch Scope</label>
                        <select name="branch_id" class="haven-select max-w-full min-w-0 truncate text-xs font-medium py-2.5 px-3">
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
                    <label class="block text-xs font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">From Date</label>
                    <input type="date" name="from_date" value="{{ request('from_date') }}" class="haven-input text-xs font-medium py-2 px-3">
                </div>
                <div class="min-w-0">
                    <label class="block text-xs font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">To Date</label>
                    <input type="date" name="to_date" value="{{ request('to_date') }}" class="haven-input text-xs font-medium py-2 px-3">
                </div>
                <div class="flex items-center gap-2">
                    <button type="submit" class="w-full btn btn-primary haven-btn-press text-xs cursor-pointer">
                        Update Report
                    </button>
                    @if(request()->hasAny(['from_date', 'to_date', 'branch_id']))
                        <a href="{{ route('portfolio.dashboard') }}" class="btn haven-btn-press text-xs">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- 11 Standard Business KPIs (SRS Section 196) -->
        <div class="haven-stagger grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-4 gap-4">
            <!-- 1. Properties Managed -->
            <div class="haven-card-hover p-6 space-y-1">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Properties Managed</span>
                <div class="text-3xl font-semibold text-[var(--ink)] font-display mt-1 tabular-nums">{{ number_format($kpis['properties_managed']) }}</div>
                <span class="text-xs text-[var(--muted)] font-medium">Under active mandates</span>
            </div>

            <!-- 2. Total Units -->
            <div class="haven-card-hover p-6 space-y-1">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Total Units</span>
                <div class="text-3xl font-semibold text-[var(--ink)] font-display mt-1 tabular-nums">{{ number_format($kpis['total_units']) }}</div>
                <span class="text-xs text-[var(--muted)] font-medium">Inventory portfolio</span>
            </div>

            <!-- 3. Occupied Units -->
            <div class="haven-card-hover p-6 space-y-1">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Occupied Units</span>
                <div class="flex flex-wrap items-baseline gap-2 mt-1">
                    <span class="text-3xl font-semibold text-[var(--ink)] font-display tabular-nums">{{ number_format($kpis['occupied_units']) }}</span>
                    <span class="haven-pill text-xs">
                        {{ $kpis['occupancy_rate_pct'] }}%
                    </span>
                </div>
                <span class="text-xs text-[var(--muted)] font-medium">Active leases &amp; stays</span>
            </div>

            <!-- 4. Vacant Units -->
            <div class="haven-card-hover p-6 space-y-1">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Vacant Units</span>
                <div class="text-3xl font-semibold text-[var(--ink)] font-display mt-1 tabular-nums">{{ number_format($kpis['vacant_units']) }}</div>
                <span class="text-xs text-[var(--muted)] font-medium">Ready for listing / lease</span>
            </div>

            <!-- 5. Tenants -->
            <div class="haven-card-hover p-6 space-y-1">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Distinct Tenants</span>
                <div class="text-3xl font-semibold text-[var(--ink)] font-display mt-1 tabular-nums">{{ number_format($kpis['tenants']) }}</div>
                <span class="text-xs text-[var(--muted)] font-medium">Long-term contracts</span>
            </div>

            <!-- 6. Guests -->
            <div class="haven-card-hover p-6 space-y-1">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Short-Stay Guests</span>
                <div class="text-3xl font-semibold text-[var(--ink)] font-display mt-1 tabular-nums">{{ number_format($kpis['guests']) }}</div>
                <span class="text-xs text-[var(--muted)] font-medium">Active today</span>
            </div>

            <!-- 7. Active Bookings -->
            <div class="haven-card-hover p-6 space-y-1">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Active Bookings</span>
                <div class="text-3xl font-semibold text-[var(--ink)] font-display mt-1 tabular-nums">{{ number_format($kpis['active_bookings']) }}</div>
                <span class="text-xs text-[var(--muted)] font-medium">Checked-in &amp; reserved</span>
            </div>

            <!-- 8. Rent Collected -->
            <div class="haven-card-hover p-6 space-y-1">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Rent Collected</span>
                <div class="text-xl font-semibold text-[var(--accent)] font-mono mt-1 tabular-nums">ETB {{ number_format($kpis['rent_collected_etb'], 2) }}</div>
                <span class="text-xs text-[var(--accent)] font-semibold">Confirmed payments</span>
            </div>

            <!-- Expected Rent -->
            <div class="haven-card-hover p-6 space-y-1">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Expected Rent</span>
                <div class="text-xl font-semibold text-[var(--ink)] font-mono mt-1 tabular-nums">ETB {{ number_format($kpis['expected_rent_etb'] ?? 0.00, 2) }}</div>
                <span class="text-xs text-[var(--muted)] font-medium">Scheduled billing</span>
            </div>

            <!-- Outstanding Rent / Arrears -->
            <div class="haven-card-hover p-6 space-y-1">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Outstanding Arrears</span>
                <div class="text-xl font-semibold {{ ($kpis['outstanding_rent_etb'] ?? 0) > 0 ? 'text-rose-700 dark:text-rose-400' : 'text-[var(--ink)]' }} font-mono mt-1 tabular-nums">
                    ETB {{ number_format($kpis['outstanding_rent_etb'] ?? 0.00, 2) }}
                </div>
                <span class="text-xs {{ ($kpis['outstanding_rent_etb'] ?? 0) > 0 ? 'text-rose-600 dark:text-rose-400 font-semibold' : 'text-[var(--muted)]' }}">Overdue balances</span>
            </div>

            <!-- 9. Open Maintenance Requests -->
            <div class="haven-card-hover p-6 space-y-1">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Open Maintenance</span>
                <div class="text-3xl font-semibold text-amber-700 dark:text-amber-400 font-display mt-1 tabular-nums">{{ number_format($kpis['open_maintenance_requests']) }}</div>
                <span class="text-xs text-[var(--muted)] font-medium">Awaiting completion</span>
            </div>

            <!-- 10. Active Cleaning Operations -->
            <div class="haven-card-hover p-6 space-y-1">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Active Cleaning</span>
                <div class="text-3xl font-semibold text-[var(--accent)] font-display mt-1 tabular-nums">{{ number_format($kpis['active_cleaning_operations']) }}</div>
                <span class="text-xs text-[var(--muted)] font-medium">In-progress housekeeping</span>
            </div>

            <!-- 11. Total Portfolio Revenue -->
            <div class="p-6 sm:p-7 rounded-[24px] bg-gradient-to-r from-[#091829] via-[#0e2238] to-[#173454] text-white space-y-2 col-span-2 sm:col-span-3 lg:col-span-4 border border-white/10 shadow-md">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <span class="text-xs font-semibold uppercase tracking-wider text-white/75">Total Portfolio Realized Revenue</span>
                    <span class="text-[11px] px-3 py-1 rounded-full bg-white/10 text-white font-mono border border-white/15">ETB Realized</span>
                </div>
                <div class="text-3xl sm:text-4xl font-extrabold font-display text-[#ff8e66] tabular-nums">ETB {{ number_format($kpis['total_portfolio_revenue_etb'], 2) }}</div>
                <div class="text-xs text-white/75 flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-white/10">
                    <span>Rent Collections: ETB {{ number_format($kpis['rent_collected_etb']) }}</span>
                    <span>Short-Stay Revenue: ETB {{ number_format($kpis['short_stay_revenue_etb']) }}</span>
                </div>
            </div>
        </div>

        <!-- Recent Workloads & Mandates Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <!-- Open Maintenance Tickets -->
            <div class="haven-card haven-reveal p-6 sm:p-7 space-y-4">
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-4">
                    <h3 class="text-lg font-semibold text-[var(--ink)] font-display">Recent Work Orders</h3>
                    <a href="{{ route('maintenance.index') }}" class="text-xs font-semibold text-[var(--accent)] hover:underline">
                        View All &rarr;
                    </a>
                </div>

                <div class="divide-y divide-[var(--line)] text-xs">
                    @forelse($recentTickets as $ticket)
                        <div class="py-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <span class="font-mono font-semibold text-[var(--accent)]">{{ $ticket->ticket_code }}</span>
                                <div class="font-semibold text-[var(--ink)] text-sm mt-0.5 truncate">{{ $ticket->title }}</div>
                                <span class="text-xs text-[var(--muted)] font-medium">{{ $ticket->property?->title_en }}</span>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="haven-pill-neutral capitalize text-[11px]">
                                    {{ $ticket->status->label() }}
                                </span>
                                <span class="block text-[11px] text-[var(--muted)] mt-1">@ethDate($ticket->created_at)</span>
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-[var(--muted)] font-medium">No active work orders.</div>
                    @endforelse
                </div>
            </div>

            <!-- Active Management Mandates -->
            <div class="haven-card haven-reveal p-6 sm:p-7 space-y-4">
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-4">
                    <h3 class="text-lg font-semibold text-[var(--ink)] font-display">Management Mandates</h3>
                    <a href="{{ route('portfolio.mandates') }}" class="text-xs font-semibold text-[var(--accent)] hover:underline">
                        Manage Mandates &rarr;
                    </a>
                </div>

                <div class="divide-y divide-[var(--line)] text-xs">
                    @forelse($recentMandates as $mandate)
                        <div class="py-3.5 flex items-center justify-between gap-3">
                            <div class="min-w-0">
                                <span class="font-mono font-semibold text-[var(--accent)]">{{ $mandate->mandate_code }}</span>
                                <div class="font-semibold text-[var(--ink)] text-sm mt-0.5 truncate">{{ $mandate->property?->title_en }}</div>
                                <span class="text-xs text-[var(--muted)] font-medium">Owner: {{ $mandate->owner?->name }}</span>
                            </div>
                            <div class="text-right shrink-0">
                                <span class="haven-pill">{{ $mandate->management_fee_pct }}% fee</span>
                                <span class="block text-[11px] text-[var(--muted)] mt-1">From @ethDate($mandate->start_date)</span>
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-[var(--muted)] font-medium">No mandates recorded yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
