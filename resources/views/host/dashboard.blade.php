<x-ere.dashboard-shell
    :title="__('Host Management & Stays')"
    :subtitle="__('Live reservations, housekeeping pipeline, security deposit custody, payouts, and two-way guest reviews.')"
    activeWorkspace="host"
    activeNav="host"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => __('Host Operations')]
    ]"
>
    <x-slot:actions>
        <a href="{{ route('payments.payouts') }}" class="btn haven-btn-press text-xs">
            Payouts Console
        </a>
        <button
            type="button"
            @click="window.dispatchEvent(new CustomEvent('open-host-kpi-modal'))"
            class="btn haven-btn-press text-xs flex items-center gap-1.5 cursor-pointer"
        >
            <x-ere.icon name="settings" />
            <span>{{ __('KPI Preferences') }}</span>
        </button>
        <a href="{{ route('listings.create') }}" class="btn btn-primary haven-btn-press text-xs">
            + {{ __('Add Stay Unit') }}
        </a>
    </x-slot:actions>

    <div
        x-data="{
            showKpiSettings: false,
            prefs: {{ json_encode($preferences ?? \App\Domains\Host\Services\HostDashboardKpiCalculator::defaultPreferences()) }},
            cleaningTasks: {{ json_encode($cleaningTasks ?? []) }},
            cleaningBusyUuid: null,
            cleaningError: '',
            selectedClaimBookingUuid: @js($claimEligibleBookings->first()?->uuid ?? ''),
            selectedReviewBookingUuid: @js($reviewEligibleBookings->first()?->uuid ?? ''),
            showClaimForm: false,
            showReviewForm: false,

            async advanceCleaning(task) {
                this.cleaningError = '';
                this.cleaningBusyUuid = task.uuid || task.id;
                try {
                    const res = await fetch('{{ route('host.dashboard.advance_cleaning') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        },
                        body: JSON.stringify({
                            current_status: task.status,
                            task_code: task.id,
                            task_uuid: task.uuid || null,
                            cleaner_id: task.selected_cleaner_id || null
                        })
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        task.status = data.new_status;
                        if (data.cleaner) {
                            task.cleaner = data.cleaner;
                        }
                    } else {
                        this.cleaningError = data.message || 'Unable to advance cleaning task stage.';
                    }
                } catch (e) {
                    this.cleaningError = 'Network error while updating housekeeping task.';
                } finally {
                    this.cleaningBusyUuid = null;
                }
            },

            init() {
                window.addEventListener('open-host-kpi-modal', () => {
                    this.showKpiSettings = true;
                });
            }
        }"
        x-init="init()"
        class="space-y-6"
    >
        <!-- Flash Alerts & Validation Errors -->
        @if(session('success') || session('status'))
            <div class="p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/25 text-[var(--accent)] text-xs font-semibold haven-fade">
                {{ session('success') ?? session('status') }}
            </div>
        @endif
        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/40 text-rose-900 dark:text-rose-200 text-xs font-semibold haven-fade">
                {{ session('error') }}
            </div>
        @endif
        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/40 text-rose-900 dark:text-rose-200 text-xs space-y-1 haven-fade">
                <p class="font-semibold">Please fix the following submission errors:</p>
                <ul class="list-disc list-inside">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Scope & Date Range Controls Bar -->
        <div class="haven-card haven-reveal p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
            <div class="flex flex-wrap items-center gap-3 text-xs">
                @if($host)
                    <div class="space-y-0.5">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-display font-semibold text-sm text-[var(--ink)]">{{ $host->display_name }}</span>
                            @if($host->is_superhost)
                                <span class="haven-pill inline-flex items-center gap-1 text-[11px]"><x-ere.icon name="star" :filled="true" /> Superhost</span>
                            @endif
                            <span class="haven-pill-neutral text-[11px]">
                                {{ ucfirst(str_replace('_', ' ', (string) ($host->host_type ?? 'host'))) }}
                            </span>
                        </div>
                        <p class="text-[var(--muted)]">
                            Real-time database records scoped to host profile
                            @if($host->user?->name)
                                ({{ $host->user->name }})
                            @endif
                        </p>
                    </div>
                @else
                    <div>
                        <span class="font-display font-semibold text-sm text-[var(--ink)]">Administrator Host Operations View</span>
                        <p class="text-[var(--muted)]">Select any active host profile to inspect live bookings, cleaning tasks, escrow deposits, and reviews.</p>
                    </div>
                @endif
            </div>

            <form method="GET" action="{{ route('host.dashboard') }}" class="flex flex-wrap items-end gap-2.5 text-xs">
                @if($isAdmin && $availableHosts->isNotEmpty())
                    <div>
                        <label for="host_selector" class="block text-[10px] font-semibold uppercase tracking-wider text-[var(--muted)] mb-1">Host Account</label>
                        <select id="host_selector" name="host_id" onchange="this.form.submit()" class="haven-select py-2 px-3 text-xs">
                            <option value="">-- Current / Default Host --</option>
                            @foreach($availableHosts as $candidateHost)
                                <option value="{{ $candidateHost->id }}" @selected($host && (int) $host->id === (int) $candidateHost->id)>
                                    {{ $candidateHost->display_name }} ({{ $candidateHost->stay_profiles_count }} stays)
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div>
                    <label for="start_date_filter" class="block text-[10px] font-semibold uppercase tracking-wider text-[var(--muted)] mb-1">From Date</label>
                    <input id="start_date_filter" type="date" name="start_date" value="{{ $startDate }}" class="haven-input py-2 px-3 text-xs">
                </div>
                <div>
                    <label for="end_date_filter" class="block text-[10px] font-semibold uppercase tracking-wider text-[var(--muted)] mb-1">To Date</label>
                    <input id="end_date_filter" type="date" name="end_date" value="{{ $endDate }}" class="haven-input py-2 px-3 text-xs">
                </div>
                <button type="submit" class="btn btn-primary haven-btn-press px-4 py-2 text-xs cursor-pointer">
                    Apply Filter
                </button>
                @if($startDate || $endDate || ($isAdmin && request()->filled('host_id')))
                    <a href="{{ route('host.dashboard') }}" class="btn haven-btn-press px-3.5 py-2 text-xs">
                        Reset
                    </a>
                @endif
            </form>
        </div>

        @if($isAdmin && ! $host && $availableHosts->isNotEmpty())
            <div class="haven-card haven-reveal p-6 space-y-3 text-xs">
                <h2 class="font-display text-sm font-semibold text-[var(--ink)]">Select a Host Profile to Inspect Live Operations</h2>
                <div class="flex flex-wrap gap-2">
                    @foreach($availableHosts as $candidateHost)
                        <a href="{{ route('host.dashboard', ['host_id' => $candidateHost->id]) }}" class="btn haven-btn-press px-4 py-2 text-xs">
                            {{ $candidateHost->display_name }} ({{ $candidateHost->stay_profiles_count }} stays)
                        </a>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Critical Action-Required Alerts (ALWAYS VISIBLE regardless of optional card preferences) -->
        @if(($kpis['tasks_inspection'] ?? 0) > 0 || ($kpis['deposits_disputed_etb'] ?? 0) > 0 || ($damageClaims->where('status', 'submitted')->count() > 0))
            <div class="space-y-3">
                @if(($kpis['tasks_inspection'] ?? 0) > 0)
                    <div class="p-5 rounded-3xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/40 text-xs text-amber-900 dark:text-amber-200 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5">
                            <span class="w-10 h-10 rounded-xl bg-amber-100 dark:bg-amber-900/60 text-amber-800 dark:text-amber-200 inline-flex items-center justify-center shrink-0"><x-ere.icon name="alert-triangle" /></span>
                            <div>
                                <span class="font-bold text-sm block">Cleaning Awaiting Inspection</span>
                                <span class="text-[var(--ink)]/80">{{ $kpis['tasks_inspection'] }} unit(s) submitted by cleaners require host inspection and sign-off before marking ready for incoming guests.</span>
                            </div>
                        </div>
                        <span class="px-3.5 py-1.5 bg-amber-200 dark:bg-amber-900 text-amber-950 dark:text-amber-100 font-bold rounded-full text-xs shrink-0">Action Required</span>
                    </div>
                @endif
                @if($damageClaims->where('status', 'submitted')->count() > 0)
                    <div class="p-5 rounded-3xl bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-800/40 text-xs text-blue-900 dark:text-blue-200 flex items-center justify-between gap-4">
                        <div class="flex items-center gap-3.5">
                            <span class="w-10 h-10 rounded-xl bg-blue-100 dark:bg-blue-900/60 text-blue-800 dark:text-blue-200 inline-flex items-center justify-center shrink-0"><x-ere.icon name="shield-check" /></span>
                            <div>
                                <span class="font-bold text-sm block">Pending Damage Claim</span>
                                <span class="text-[var(--ink)]/80">{{ $damageClaims->where('status', 'submitted')->count() }} claim(s) currently awaiting guest response within the 48-hour inspection window.</span>
                            </div>
                        </div>
                        <span class="px-3.5 py-1.5 bg-blue-200 dark:bg-blue-900 text-blue-950 dark:text-blue-100 font-bold rounded-full text-xs shrink-0">Under Review</span>
                    </div>
                @endif
            </div>
        @endif

        <!-- SRS Section 55 Host Dashboard Configurable Real KPI Strip -->
        <div class="haven-stagger grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
            <!-- Properties & Units -->
            <div x-show="prefs.kpi_booking_stats !== false" class="haven-card-hover p-6">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Properties</span>
                <div class="font-display text-3xl font-semibold text-[var(--ink)] mt-2 tabular-nums">{{ (int) ($kpis['properties_count'] ?? 0) }}</div>
                <div class="mt-3">
                    <span class="haven-pill text-xs">
                        {{ (int) ($kpis['bookable_units_count'] ?? 0) }} Units ({{ (int) ($kpis['ready_units_count'] ?? 0) }} Ready)
                    </span>
                </div>
            </div>

            <!-- Upcoming Bookings -->
            <div x-show="prefs.kpi_booking_stats !== false" class="haven-card-hover p-6">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Upcoming Bookings</span>
                <div class="font-display text-3xl font-semibold text-[var(--ink)] mt-2 tabular-nums">{{ (int) ($kpis['upcoming_bookings_count'] ?? 0) }}</div>
                <div class="mt-3 text-xs font-medium text-[var(--muted)]">
                    Avg Stay: {{ number_format((float) ($kpis['avg_length_of_stay'] ?? 0), 1) }} Nights • {{ (int) ($kpis['pending_requests_count'] ?? 0) }} Pending
                </div>
            </div>

            <!-- Current Guests & Arrivals -->
            <div x-show="prefs.kpi_arrivals_departures !== false" class="haven-card-hover p-6">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">In-House Guests</span>
                <div class="font-display text-3xl font-semibold text-[var(--ink)] mt-2 tabular-nums">{{ (int) ($kpis['current_guests_count'] ?? 0) }}</div>
                <div class="mt-3">
                    <span class="haven-pill text-xs">
                        {{ (int) ($kpis['today_arrivals_count'] ?? 0) }} In • {{ (int) ($kpis['today_departures_count'] ?? 0) }} Out
                    </span>
                </div>
            </div>

            <!-- Occupancy Rate & ADR -->
            <div x-show="prefs.kpi_occupancy !== false" class="haven-card-hover p-6">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Occupancy Rate</span>
                <div class="font-display text-3xl font-semibold text-[var(--ink)] mt-2 tabular-nums">{{ (int) ($kpis['occupancy_pct'] ?? 0) }}%</div>
                <div class="mt-3 text-xs text-[var(--muted)] font-medium">
                    ADR: ETB {{ number_format((float) ($kpis['adr_etb'] ?? 0), 0) }}
                </div>
            </div>

            <!-- Net Host Earnings -->
            <div x-show="prefs.kpi_revenue !== false" class="bg-gradient-to-br from-[#0e2238] to-[#173454] text-white rounded-[20px] p-6 shadow-md col-span-2 sm:col-span-1 border border-white/10">
                <span class="text-xs font-semibold text-white/70 uppercase tracking-wider">Net Host Earnings</span>
                <div class="font-display text-2xl font-extrabold text-[#ff8e66] mt-2 tabular-nums">ETB {{ number_format((float) ($kpis['net_earnings_etb'] ?? 0), 0) }}</div>
                <div class="mt-3 text-xs text-white/75 font-medium">
                    Gross: ETB {{ number_format((float) ($kpis['gross_booking_value_etb'] ?? 0), 0) }}
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Left 7 Cols: Live Housekeeping & Real Reservations -->
            <div class="lg:col-span-7 space-y-8 min-w-0">

                <!-- Housekeeping Workflow Tracker (Live DB Tasks Only) -->
                <div x-show="prefs.kpi_housekeeping !== false" class="haven-card haven-fade p-6 sm:p-7 space-y-5 min-w-0">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] pb-4">
                        <div>
                            <div class="haven-pill inline-flex items-center gap-1.5 mb-2">
                                <x-ere.icon name="sparkles" />
                                <span>Housekeeping State Machine</span>
                            </div>
                            <h2 class="font-display text-xl font-semibold text-[var(--ink)]">Housekeeping & Turnover Pipeline</h2>
                            <p class="text-xs text-[var(--muted)] mt-0.5">Live tasks generated at checkout: Pending → Assigned → Cleaning → Inspection → Ready</p>
                        </div>
                        <span class="haven-pill-neutral">
                            {{ count($cleaningTasks) }} {{ \Illuminate\Support\Str::plural('Task', count($cleaningTasks)) }}
                        </span>
                    </div>

                    <div x-show="cleaningError" x-cloak class="p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/40 text-xs text-rose-800 dark:text-rose-200 font-semibold" x-text="cleaningError"></div>

                    <div class="space-y-3" x-show="cleaningTasks.length > 0">
                        <template x-for="task in cleaningTasks" :key="task.uuid || task.id">
                            <div class="p-5 rounded-2xl border border-[var(--line)] flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-[var(--surface-2)]/60 hover:bg-[var(--surface)] hover:border-[var(--accent)]/30 transition-all shadow-xs">
                                <div class="space-y-1 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs font-semibold text-[var(--muted)] bg-[var(--surface)] px-2.5 py-0.5 rounded-full border border-[var(--line)]" x-text="task.id"></span>
                                        <span class="text-sm font-semibold text-[var(--ink)] truncate" x-text="task.unit"></span>
                                    </div>
                                    <p class="text-xs text-[var(--muted)] font-medium">
                                        Cleaner: <strong class="text-[var(--ink)]" x-text="task.cleaner"></strong>
                                        • Scheduled: <span x-text="task.scheduled_date"></span>
                                        <template x-if="task.booking_code">
                                            <span>• Booking <span class="font-mono text-[var(--ink)]" x-text="task.booking_code"></span></span>
                                        </template>
                                    </p>
                                </div>

                                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                                    @if($cleaners->isNotEmpty())
                                        <select
                                            x-show="task.status === 'pending'"
                                            x-model="task.selected_cleaner_id"
                                            class="haven-select py-1.5 px-2.5 text-[11px]"
                                        >
                                            <option value="">Assign Cleaner...</option>
                                            @foreach($cleaners as $cleanerOption)
                                                <option value="{{ $cleanerOption->id }}">{{ $cleanerOption->name }}</option>
                                            @endforeach
                                        </select>
                                    @endif

                                    <span
                                        :class="{
                                            'bg-[var(--accent-soft)] text-[var(--accent)] border-[var(--accent)]/20': task.status === 'ready',
                                            'bg-amber-100 text-amber-900 border-amber-300 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/40': task.status === 'inspection',
                                            'bg-sky-100 text-sky-900 border-sky-300 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800/40': task.status === 'cleaning' || task.status === 'assigned',
                                            'bg-[var(--surface-2)] text-[var(--muted)] border-[var(--line)]': task.status === 'pending'
                                        }"
                                        class="px-3 py-1 rounded-full text-xs font-bold uppercase border shadow-2xs"
                                        x-text="task.status"
                                    ></span>

                                    <button
                                        type="button"
                                        x-show="task.status !== 'ready'"
                                        :disabled="cleaningBusyUuid === (task.uuid || task.id)"
                                        @click="advanceCleaning(task)"
                                        class="btn btn-primary haven-btn-press px-4 py-1.5 text-xs cursor-pointer disabled:opacity-50"
                                    >
                                        <span x-show="cleaningBusyUuid !== (task.uuid || task.id)">Advance Stage →</span>
                                        <span x-show="cleaningBusyUuid === (task.uuid || task.id)">Updating...</span>
                                    </button>
                                    <span x-show="task.status === 'ready'" class="haven-pill inline-flex items-center gap-1 text-xs">
                                        <x-ere.icon name="check" />
                                        <span>Ready for Guest</span>
                                    </span>
                                </div>
                            </div>
                        </template>
                    </div>

                    <div x-show="cleaningTasks.length === 0" x-cloak class="p-6 haven-card-muted border-dashed text-center text-xs text-[var(--muted)]">
                        No housekeeping tasks in the database for this host yet. Tasks are created automatically upon guest checkout.
                    </div>
                </div>

                <!-- Live Reservations & Check-In / Checkout Ledger -->
                <div class="haven-card haven-reveal p-6 sm:p-7 space-y-5 min-w-0">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--line)] pb-4">
                        <div>
                            <h2 class="font-display text-lg font-semibold text-[var(--ink)]">Stay Reservations Ledger</h2>
                            <p class="text-xs text-[var(--muted)]">Confirmed, in-house, and completed short-stay bookings from your properties.</p>
                        </div>
                        <span class="haven-pill-neutral">
                            {{ $bookings->count() }} {{ \Illuminate\Support\Str::plural('Booking', $bookings->count()) }}
                        </span>
                    </div>

                    @forelse($bookings as $booking)
                        @php
                            $bStatus = $booking->status instanceof \BackedEnum ? $booking->status->value : (string) $booking->status;
                            $statusBadgeTone = match ($bStatus) {
                                'confirmed', 'checked_in', 'active' => 'bg-[var(--accent-soft)] text-[var(--accent)]',
                                'checked_out', 'completed' => 'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]',
                                'pending', 'awaiting_payment' => 'bg-amber-100 text-amber-900 dark:bg-amber-950/50 dark:text-amber-300',
                                default => 'bg-[var(--surface-2)] text-[var(--muted)]',
                            };
                        @endphp
                        <div class="p-4 rounded-2xl border border-[var(--line)] bg-[var(--surface-2)]/60 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono font-semibold text-[var(--ink)] bg-[var(--surface)] px-2.5 py-0.5 rounded-full border border-[var(--line)]">
                                        {{ $booking->booking_code }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $statusBadgeTone }}">
                                        {{ str_replace('_', ' ', $bStatus) }}
                                    </span>
                                </div>
                                <div class="font-semibold text-[var(--ink)] truncate">
                                    {{ $booking->property?->title_en ?? 'Short Stay Property' }}
                                    @if($booking->unit)
                                        <span class="text-[var(--muted)] font-normal">• Unit {{ $booking->unit->unit_number_or_code }}</span>
                                    @endif
                                </div>
                                <p class="text-[var(--muted)]">
                                    Guest: <strong class="text-[var(--ink)]">{{ $booking->guest?->name ?? 'Guest' }}</strong>
                                    • {{ $booking->check_in_date?->format('M d') }} → {{ $booking->check_out_date?->format('M d, Y') }} ({{ $booking->nights_count }} nights)
                                </p>
                            </div>

                            <div class="flex flex-wrap items-center gap-3 shrink-0">
                                <div class="text-right">
                                    <div class="font-semibold text-[var(--ink)] tabular-nums">ETB {{ number_format((float) $booking->total_amount_etb, 0) }}</div>
                                    @if((float) $booking->security_deposit_etb > 0)
                                        <div class="text-[11px] text-[var(--muted)]">Deposit: ETB {{ number_format((float) $booking->security_deposit_etb, 0) }}</div>
                                    @endif
                                </div>
                                <a href="{{ route('stays.trip', $booking->uuid) }}" class="btn btn-primary haven-btn-press px-4 py-1.5 text-xs">
                                    Manage Stay
                                </a>
                            </div>
                        </div>
                    @empty
                        <div class="p-6 haven-card-muted border-dashed text-center text-xs text-[var(--muted)]">
                            No reservations recorded for this host yet.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Right 5 Cols: Reputation, Deposit Custody & Payouts Summary -->
            <div class="lg:col-span-5 space-y-6 min-w-0">
                <!-- Two-Way Reputation (Real DB Metrics) -->
                <div x-show="prefs.kpi_reputation !== false" class="haven-card haven-fade p-6 sm:p-7 space-y-4">
                    <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                        <h3 class="font-display text-lg font-semibold text-[var(--ink)]">Two-Way Reputation</h3>
                        <span class="haven-pill inline-flex items-center gap-1">
                            <x-ere.icon name="star" :filled="true" /> {{ number_format((float) ($kpis['average_rating'] ?? 0), 2) }} ({{ (int) ($kpis['reviews_count'] ?? 0) }} Published)
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div class="haven-card-muted p-3.5">
                            <span class="text-[var(--muted)] font-semibold text-[11px] uppercase tracking-wider block">Cleanliness</span>
                            <div class="font-semibold text-[var(--ink)] text-base mt-1 tabular-nums inline-flex items-center gap-1">
                                <x-ere.icon name="star" :filled="true" class="text-[var(--accent)]" /> {{ number_format((float) ($kpis['rating_breakdown']['cleanliness'] ?? 0), 1) }} / 5.0
                            </div>
                        </div>
                        <div class="haven-card-muted p-3.5">
                            <span class="text-[var(--muted)] font-semibold text-[11px] uppercase tracking-wider block">Accuracy</span>
                            <div class="font-semibold text-[var(--ink)] text-base mt-1 tabular-nums inline-flex items-center gap-1">
                                <x-ere.icon name="star" :filled="true" class="text-[var(--accent)]" /> {{ number_format((float) ($kpis['rating_breakdown']['accuracy'] ?? 0), 1) }} / 5.0
                            </div>
                        </div>
                        <div class="haven-card-muted p-3.5">
                            <span class="text-[var(--muted)] font-semibold text-[11px] uppercase tracking-wider block">Communication</span>
                            <div class="font-semibold text-[var(--ink)] text-base mt-1 tabular-nums inline-flex items-center gap-1">
                                <x-ere.icon name="star" :filled="true" class="text-[var(--accent)]" /> {{ number_format((float) ($kpis['rating_breakdown']['communication'] ?? 0), 1) }} / 5.0
                            </div>
                        </div>
                        <div class="haven-card-muted p-3.5">
                            <span class="text-[var(--muted)] font-semibold text-[11px] uppercase tracking-wider block">Location</span>
                            <div class="font-semibold text-[var(--ink)] text-base mt-1 tabular-nums inline-flex items-center gap-1">
                                <x-ere.icon name="star" :filled="true" class="text-[var(--accent)]" /> {{ number_format((float) ($kpis['rating_breakdown']['location'] ?? 0), 1) }} / 5.0
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Security Deposit Custody Summary (Real DB Sums) -->
                <div x-show="prefs.kpi_deposits !== false" class="haven-card haven-fade p-6 sm:p-7 space-y-4">
                    <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                        <h3 class="font-display text-lg font-semibold text-[var(--ink)]">Security Deposit Custody</h3>
                        <span class="haven-pill text-[11px]">
                            Licensed Escrow
                        </span>
                    </div>
                    <p class="text-xs text-[var(--muted)] leading-relaxed font-normal">
                        Escrow balances reflect live security deposits held, deducted for accepted claims, or released back to guests.
                    </p>
                    <div class="grid grid-cols-2 gap-3 text-xs pt-1">
                        <div class="p-4 rounded-2xl bg-[var(--accent-soft)]/60 border border-[var(--accent)]/20 text-[var(--accent)]">
                            <span class="text-[10px] uppercase font-semibold tracking-wider block">Held in Custody</span>
                            <strong class="text-base font-semibold text-[var(--ink)] tabular-nums block mt-1">ETB {{ number_format((float) ($kpis['deposits_held_etb'] ?? 0), 0) }}</strong>
                        </div>
                        <div class="haven-card-muted p-4 text-[var(--ink)]">
                            <span class="text-[10px] uppercase text-[var(--muted)] font-semibold tracking-wider block">Released to Guests</span>
                            <strong class="text-base font-semibold tabular-nums block mt-1">ETB {{ number_format((float) ($kpis['deposits_released_etb'] ?? 0), 0) }}</strong>
                        </div>
                        <div class="haven-card-muted p-4 text-[var(--ink)]">
                            <span class="text-[10px] uppercase text-[var(--muted)] font-semibold tracking-wider block">Claimed / Deducted</span>
                            <strong class="text-base font-semibold tabular-nums block mt-1">ETB {{ number_format((float) ($kpis['deposits_deducted_etb'] ?? 0), 0) }}</strong>
                        </div>
                        <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/40 text-amber-950 dark:text-amber-200">
                            <span class="text-[10px] uppercase text-amber-800 dark:text-amber-300 font-semibold tracking-wider block">In Dispute</span>
                            <strong class="text-base font-semibold tabular-nums block mt-1">ETB {{ number_format((float) ($kpis['deposits_disputed_etb'] ?? 0), 0) }}</strong>
                        </div>
                    </div>
                </div>

                <!-- Real Host Payouts Summary -->
                <div class="haven-card haven-reveal p-6 sm:p-7 space-y-4">
                    <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                        <h3 class="font-display text-lg font-semibold text-[var(--ink)]">Recent Payouts</h3>
                        <a href="{{ route('payments.payouts') }}" class="text-xs font-semibold text-[var(--accent)] hover:underline">
                            Open Console &rarr;
                        </a>
                    </div>
                    @forelse($payouts as $payout)
                        @php
                            $pStatus = $payout->status instanceof \BackedEnum ? $payout->status->value : (string) $payout->status;
                        @endphp
                        <div class="haven-card-muted p-3.5 flex items-center justify-between gap-2 text-xs">
                            <div>
                                <div class="font-mono font-semibold text-[var(--ink)]">{{ $payout->payout_reference }}</div>
                                <div class="text-[11px] text-[var(--muted)]">
                                    Booking: {{ $payout->booking?->booking_code ?? 'Stay Payout' }}
                                </div>
                            </div>
                            <div class="text-right">
                                <div class="font-semibold text-[var(--ink)] tabular-nums">ETB {{ number_format((float) $payout->net_payable_etb, 0) }}</div>
                                <span class="haven-pill text-[10px] uppercase">
                                    {{ str_replace('_', ' ', $pStatus) }}
                                </span>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-[var(--muted)]">No payout disbursements recorded for this host yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- LIVE DATABASE OPERATIONS: Security Deposits / Damage Claims & Two-Way Reviews -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 pt-2">

            <!-- Panel 1: Real Security Deposits, Damage Claims & Disputes -->
            <div class="haven-card haven-reveal p-6 sm:p-7 space-y-5 min-w-0">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--line)] pb-4">
                    <div>
                        <h3 class="font-display text-lg font-semibold text-[var(--ink)]">Deposits, Damage Claims &amp; Disputes</h3>
                        <p class="text-xs text-[var(--muted)] mt-0.5">Live escrow records and 48-hour post-checkout claim submissions.</p>
                    </div>
                    @if($claimEligibleBookings->isNotEmpty())
                        <button
                            type="button"
                            @click="showClaimForm = !showClaimForm"
                            class="px-4 py-1.5 rounded-full bg-amber-700 hover:bg-amber-800 text-white text-xs font-semibold transition cursor-pointer"
                        >
                            + File Damage Claim
                        </button>
                    @endif
                </div>

                @if($claimEligibleBookings->isNotEmpty())
                    <form
                        x-show="showClaimForm"
                        x-cloak
                        method="POST"
                        :action="'{{ url('/stays/bookings') }}/' + selectedClaimBookingUuid + '/claims'"
                        class="haven-fade p-4 rounded-2xl bg-amber-50/70 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/40 space-y-3 text-xs"
                    >
                        @csrf
                        <div>
                            <label for="claim_booking_select" class="block text-[10px] font-semibold uppercase text-amber-950 dark:text-amber-200 mb-1">Eligible Checked-Out Booking (48h Window)</label>
                            <select id="claim_booking_select" x-model="selectedClaimBookingUuid" class="haven-select text-xs p-2.5">
                                @foreach($claimEligibleBookings as $cb)
                                    <option value="{{ $cb->uuid }}">
                                        {{ $cb->booking_code }} — {{ $cb->guest?->name ?? 'Guest' }} (Deposit ETB {{ number_format((float) $cb->security_deposit_etb, 0) }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="claim_amount_input" class="block text-[10px] font-semibold uppercase text-amber-950 dark:text-amber-200 mb-1">Claimed Amount (ETB)</label>
                            <input id="claim_amount_input" type="number" step="0.01" min="1" name="claimed_amount_etb" required placeholder="e.g. 500" class="haven-input text-xs font-mono p-2.5">
                        </div>
                        <div>
                            <label for="claim_description_input" class="block text-[10px] font-semibold uppercase text-amber-950 dark:text-amber-200 mb-1">Damage Description</label>
                            <textarea id="claim_description_input" name="description" rows="2" required minlength="10" placeholder="Describe damaged item and repair cost..." class="haven-textarea text-xs p-2.5"></textarea>
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="showClaimForm = false" class="btn haven-btn-press px-4 py-1.5 text-xs cursor-pointer">Cancel</button>
                            <button type="submit" class="px-4 py-1.5 rounded-full bg-amber-700 hover:bg-amber-800 text-white text-xs font-semibold cursor-pointer">Submit Claim</button>
                        </div>
                    </form>
                @endif

                <div class="space-y-3 text-xs">
                    @forelse($securityDeposits as $deposit)
                        <div class="haven-card-muted p-4 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="font-semibold text-[var(--ink)]">{{ $deposit->booking?->booking_code ?? 'Deposit #'.$deposit->id }}</span>
                                    <span class="text-[var(--muted)] ml-1">• {{ $deposit->guest?->name ?? 'Guest' }}</span>
                                </div>
                                <span class="haven-pill-neutral text-[10px] uppercase">
                                    {{ str_replace('_', ' ', $deposit->status) }}
                                </span>
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2 text-[var(--muted)]">
                                <span>
                                    Held: <strong class="text-[var(--ink)]">ETB {{ number_format((float) $deposit->held_amount_etb, 0) }}</strong>
                                    • Deducted: <strong class="text-[var(--ink)]">ETB {{ number_format((float) $deposit->deducted_amount_etb, 0) }}</strong>
                                    • Released: <strong class="text-[var(--accent)]">ETB {{ number_format((float) $deposit->released_to_guest_etb, 0) }}</strong>
                                </span>
                                @if($deposit->status === 'held' && $deposit->damageClaims->whereIn('status', ['submitted', 'disputed_by_guest'])->isEmpty())
                                    <form method="POST" action="{{ route('host.dashboard.release_deposit', $deposit->uuid) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-primary haven-btn-press px-3 py-1 text-[11px] cursor-pointer">
                                            Release Deposit
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    @empty
                        <div class="p-5 haven-card-muted border-dashed text-center text-[var(--muted)]">
                            No security deposit escrow entries recorded for this host yet.
                        </div>
                    @endforelse

                    @if($damageClaims->isNotEmpty())
                        <div class="pt-2 space-y-2">
                            <h4 class="text-[11px] font-semibold uppercase tracking-wider text-[var(--muted)]">Filed Damage Claims ({{ $damageClaims->count() }})</h4>
                            @foreach($damageClaims as $claim)
                                <div class="p-3.5 rounded-2xl bg-[var(--surface)] border border-[var(--line)] flex items-center justify-between gap-2">
                                    <div>
                                        <div class="font-semibold text-[var(--ink)]">{{ $claim->claim_code }} — ETB {{ number_format((float) $claim->claimed_amount_etb, 0) }}</div>
                                        <div class="text-[11px] text-[var(--muted)]">{{ $claim->description }}</div>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/40 shrink-0">
                                        {{ str_replace('_', ' ', $claim->status) }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if($disputes->isNotEmpty())
                        <div class="pt-2 space-y-2">
                            <h4 class="text-[11px] font-semibold uppercase tracking-wider text-[var(--muted)]">Open &amp; Historical Disputes ({{ $disputes->count() }})</h4>
                            @foreach($disputes as $dispute)
                                <div class="p-3.5 rounded-2xl bg-rose-50/60 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/40 flex items-center justify-between gap-2">
                                    <div>
                                        <div class="font-semibold text-[var(--ink)]">{{ $dispute->dispute_code }}</div>
                                        <div class="text-[11px] text-[var(--muted)]">{{ $dispute->issue_description }}</div>
                                    </div>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-[var(--surface)] border border-rose-200 dark:border-rose-800/40 text-rose-800 dark:text-rose-300 shrink-0">
                                        {{ str_replace('_', ' ', $dispute->status) }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>

            <!-- Panel 2: Real Two-Way Stay Reviews & Pending Host Reviews -->
            <div class="haven-card haven-reveal p-6 sm:p-7 space-y-5 min-w-0">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--line)] pb-4">
                    <div>
                        <h3 class="font-display text-lg font-semibold text-[var(--ink)]">Two-Way Stay Reviews</h3>
                        <p class="text-xs text-[var(--muted)] mt-0.5">Live guest and host reviews governed by double-blind publication rules.</p>
                    </div>
                    @if($reviewEligibleBookings->isNotEmpty())
                        <button
                            type="button"
                            @click="showReviewForm = !showReviewForm"
                            class="btn btn-primary haven-btn-press px-4 py-1.5 text-xs cursor-pointer"
                        >
                            + Review Checked-Out Guest ({{ $reviewEligibleBookings->count() }})
                        </button>
                    @endif
                </div>

                @if($reviewEligibleBookings->isNotEmpty())
                    <form
                        x-show="showReviewForm"
                        x-cloak
                        method="POST"
                        :action="'{{ url('/stays/bookings') }}/' + selectedReviewBookingUuid + '/reviews'"
                        class="haven-fade p-4 rounded-2xl bg-[var(--accent-soft)]/35 border border-[var(--accent)]/25 space-y-3 text-xs"
                    >
                        @csrf
                        <input type="hidden" name="direction" value="host_to_guest">
                        <div>
                            <label for="review_booking_select" class="block text-[10px] font-semibold uppercase text-[var(--accent)] mb-1">Checked-Out Stay Awaiting Host Review</label>
                            <select id="review_booking_select" x-model="selectedReviewBookingUuid" class="haven-select text-xs p-2.5">
                                @foreach($reviewEligibleBookings as $rb)
                                    <option value="{{ $rb->uuid }}">
                                        {{ $rb->booking_code }} — {{ $rb->guest?->name ?? 'Guest' }} ({{ $rb->property?->title_en ?? 'Stay' }})
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="grid grid-cols-3 gap-2.5">
                            <div>
                                <label for="score_comm" class="block text-[10px] font-semibold uppercase text-[var(--muted)] mb-1">Communication</label>
                                <input id="score_comm" type="number" min="1" max="5" name="scores[communication]" value="5" required class="haven-input p-2 text-xs">
                            </div>
                            <div>
                                <label for="score_care" class="block text-[10px] font-semibold uppercase text-[var(--muted)] mb-1">Property Care</label>
                                <input id="score_care" type="number" min="1" max="5" name="scores[property_care]" value="5" required class="haven-input p-2 text-xs">
                            </div>
                            <div>
                                <label for="score_rule" class="block text-[10px] font-semibold uppercase text-[var(--muted)] mb-1">Rule Compliance</label>
                                <input id="score_rule" type="number" min="1" max="5" name="scores[rule_compliance]" value="5" required class="haven-input p-2 text-xs">
                            </div>
                        </div>
                        <div>
                            <label for="host_public_comment" class="block text-[10px] font-semibold uppercase text-[var(--muted)] mb-1">Public Review Comment</label>
                            <textarea id="host_public_comment" name="public_comment" rows="2" required minlength="5" placeholder="Share feedback about the guest stay..." class="haven-textarea text-xs p-2.5"></textarea>
                        </div>
                        <div>
                            <label for="host_private_note" class="block text-[10px] font-semibold uppercase text-[var(--muted)] mb-1">Private Note (Optional)</label>
                            <input id="host_private_note" type="text" name="private_feedback_note" placeholder="Private feedback only visible to recipient..." class="haven-input text-xs p-2.5">
                        </div>
                        <div class="flex justify-end gap-2">
                            <button type="button" @click="showReviewForm = false" class="btn haven-btn-press px-4 py-1.5 text-xs cursor-pointer">Cancel</button>
                            <button type="submit" class="btn btn-primary haven-btn-press px-4 py-1.5 text-xs cursor-pointer">Publish Review</button>
                        </div>
                    </form>
                @endif

                <div class="space-y-3 text-xs">
                    @forelse($stayReviews as $rev)
                        @php
                            $canSeeContent = (bool) $rev->is_published || (int) $rev->reviewer_user_id === (int) auth()->id();
                        @endphp
                        <div class="haven-card-muted p-4 space-y-2">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="haven-pill-neutral text-[10px]">
                                        {{ $rev->direction === 'guest_to_host' ? 'Guest → Host' : 'Host → Guest' }}
                                    </span>
                                    <span class="font-mono text-[11px] text-[var(--muted)]">{{ $rev->booking?->booking_code }}</span>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full inline-flex items-center gap-1 text-[10px] font-bold uppercase {{ $rev->is_published ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-amber-100 dark:bg-amber-950/50 text-amber-800 dark:text-amber-300' }}">
                                    @if($rev->is_published)
                                        <span>Published •</span>
                                        <x-ere.icon name="star" :filled="true" />
                                        <span>{{ $rev->overall_rating }}</span>
                                    @else
                                        <span>Double-Blind Hold</span>
                                    @endif
                                </span>
                            </div>

                            @if($canSeeContent)
                                <p class="text-[var(--ink)] leading-relaxed">{{ $rev->public_comment }}</p>
                                <div class="text-[11px] text-[var(--muted)]">
                                    By <strong class="text-[var(--ink)]">{{ $rev->reviewer?->name ?? 'User' }}</strong>
                                    • {{ $rev->property?->title_en }}
                                    @if($rev->published_at)
                                        • Published {{ $rev->published_at->format('M d, Y') }}
                                    @endif
                                </div>
                            @else
                                <p class="text-[var(--muted)] italic">
                                    Submitted on {{ $rev->created_at?->format('M d, Y') }}. Rating and comment remain hidden under double-blind protocol until your host-to-guest review is submitted or the 14-day window closes.
                                </p>
                            @endif
                        </div>
                    @empty
                        <div class="p-5 haven-card-muted border-dashed text-center text-[var(--muted)]">
                            No stay reviews have been submitted for this host yet.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Real Stay Properties & Accommodation Units Inventory -->
        <div class="haven-card haven-reveal p-6 sm:p-7 space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--line)] pb-4">
                <div>
                    <h3 class="font-display text-lg font-semibold text-[var(--ink)]">Stay Properties &amp; Unit Inventory</h3>
                    <p class="text-xs text-[var(--muted)]">Active short-stay listings, nightly rates, deposits, and live unit readiness.</p>
                </div>
                <span class="haven-pill-neutral">
                    {{ $stayProfiles->count() }} {{ \Illuminate\Support\Str::plural('Stay Listing', $stayProfiles->count()) }}
                </span>
            </div>

            <div class="haven-stagger grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 text-xs">
                @forelse($stayProfiles as $profile)
                    @php
                        $units = $profile->unitTypes->flatMap(fn ($ut) => $ut->units);
                    @endphp
                    <div class="haven-card-hover bg-[var(--surface-2)]/60 p-5 space-y-3 flex flex-col justify-between">
                        <div class="space-y-1.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="haven-pill-neutral uppercase text-[10px]">
                                    {{ str_replace('_', ' ', (string) $profile->accommodation_model) }}
                                </span>
                                @if($profile->listing?->slug)
                                    <a href="{{ route('stays.show', $profile->listing->slug) }}" class="text-[11px] font-semibold text-[var(--accent)] hover:underline">
                                        View Listing &rarr;
                                    </a>
                                @endif
                            </div>
                            <h4 class="font-display text-sm font-semibold text-[var(--ink)]">{{ $profile->property?->title_en ?? 'Stay Property' }}</h4>
                            <p class="text-[var(--muted)]">
                                {{ $profile->property?->city?->name_en ?? 'Ethiopia' }}
                                • Rate: <strong class="text-[var(--ink)]">ETB {{ number_format((float) $profile->base_nightly_rate_etb, 0) }}/night</strong>
                                • Deposit: <strong class="text-[var(--ink)]">ETB {{ number_format((float) $profile->security_deposit_etb, 0) }}</strong>
                            </p>
                        </div>

                        <div class="flex flex-wrap gap-1.5 pt-2 border-t border-[var(--line)]">
                            @forelse($units as $unit)
                                <span class="px-2.5 py-1 rounded-full text-[10px] font-semibold {{ $unit->status === 'ready' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-[var(--surface)] border border-[var(--line)] text-[var(--ink)]' }}">
                                    {{ $unit->unit_number_or_code }}: {{ ucfirst((string) $unit->status) }}
                                </span>
                            @empty
                                <span class="text-[11px] text-[var(--muted)]">No accommodation units configured</span>
                            @endforelse
                        </div>
                    </div>
                @empty
                    <div class="col-span-full p-6 haven-card-muted border-dashed text-center text-[var(--muted)]">
                        No short-stay property profiles are linked to this host account yet.
                    </div>
                @endforelse
            </div>
        </div>

        <!-- HOST-CONTROLLED KPI VISIBILITY SETTINGS MODAL (SRS Section 55 & Section 7.6) -->
        <div
            x-show="showKpiSettings"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div
                @click.away="showKpiSettings = false"
                class="haven-card haven-modal-in max-w-lg w-full p-6 sm:p-8 space-y-6 shadow-2xl"
            >
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-4">
                    <div>
                        <h3 class="font-display text-xl font-semibold text-[var(--ink)]">Customize Host KPI Cards</h3>
                        <p class="text-xs text-[var(--muted)] mt-0.5">Toggle which optional performance metrics appear on your dashboard.</p>
                    </div>
                    <button type="button" @click="showKpiSettings = false" class="text-[var(--muted)] hover:text-[var(--ink)] text-2xl font-bold cursor-pointer">
                        &times;
                    </button>
                </div>

                <form action="{{ route('host.dashboard.preferences') }}" method="POST" class="space-y-4">
                    @csrf
                    @if($host)
                        <input type="hidden" name="host_id" value="{{ $host->id }}">
                    @endif
                    <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                        @foreach($availableCards as $cardKey => $cardLabel)
                            <label class="flex items-center justify-between p-3.5 rounded-2xl border border-[var(--line)] hover:bg-[var(--surface-2)] cursor-pointer transition">
                                <span class="text-xs font-semibold text-[var(--ink)]">{{ $cardLabel }}</span>
                                <input
                                    type="checkbox"
                                    name="cards[{{ $cardKey }}]"
                                    value="1"
                                    x-model="prefs.{{ $cardKey }}"
                                    class="rounded border-[var(--line)] accent-[var(--accent)] text-[var(--accent)] focus:ring-[var(--accent)] h-4 w-4"
                                >
                            </label>
                        @endforeach
                    </div>

                    <div class="haven-card-muted p-3.5 text-[11px] text-[var(--ink)] font-medium">
                        <strong>Note:</strong> Critical action alerts (pending damage claims and tasks awaiting inspection) will always remain visible.
                    </div>

                    <div class="flex items-center justify-between pt-4 border-t border-[var(--line)]">
                        <button
                            type="submit"
                            name="reset"
                            value="1"
                            class="text-xs font-semibold text-[var(--muted)] hover:text-rose-700 dark:hover:text-rose-400 underline cursor-pointer"
                        >
                            Reset to Defaults
                        </button>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="showKpiSettings = false"
                                class="btn haven-btn-press text-xs cursor-pointer"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                            >
                                Save Preferences
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
