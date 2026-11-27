<x-ere.dashboard-shell
    :title="__('Host Management & Stays')"
    :subtitle="__('Live housekeeping workflow, security deposit custody, and guest review reputation.')"
    activeWorkspace="host"
    activeNav="host"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => __('Host Operations')]
    ]"
>
    <x-slot:actions>
        <button
            type="button"
            @click="showKpiSettings = true"
            class="px-4 py-2 rounded-full border border-[#e7e7ea] bg-white text-xs font-semibold text-[#1d1d1f] hover:bg-[#f5f5f7] transition shadow-xs flex items-center gap-1.5 cursor-pointer"
        >
            <span>⚙️</span> {{ __('KPI Preferences') }}
        </button>
        <a href="{{ url('/listings/create') }}" class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition shadow-xs">
            + {{ __('Add Stay Unit') }}
        </a>
    </x-slot:actions>

    <div
        x-data="{
            showKpiSettings: false,
            prefs: {{ json_encode($preferences ?? \App\Domains\Host\Services\HostDashboardKpiCalculator::defaultPreferences()) }},

            // Housekeeping Pipeline State (SRS Section 63)
            cleaningTasks: {{ json_encode($cleaningTasks ?? []) }},

            async advanceCleaning(task) {
                try {
                    const res = await fetch('/api/host/advance-cleaning', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            current_status: task.status,
                            task_code: task.id
                        })
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        task.status = data.new_status;
                    } else {
                        // Fallback transition
                        const order = ['pending', 'assigned', 'cleaning', 'inspection', 'ready'];
                        const idx = order.indexOf(task.status);
                        if (idx >= 0 && idx < order.length - 1) {
                            task.status = order[idx + 1];
                        }
                    }
                } catch (e) {
                    const order = ['pending', 'assigned', 'cleaning', 'inspection', 'ready'];
                    const idx = order.indexOf(task.status);
                    if (idx >= 0 && idx < order.length - 1) {
                        task.status = order[idx + 1];
                    }
                }
            },

            // Security Deposit & Damage Claim Settlement State (SRS Sections 66–68)
            depositAmount: 5000,
            claimAmount: 1500,
            guestDecision: 'accept',
            settlementLoading: false,
            settlementResult: null,

            async runDepositSettlement() {
                this.settlementLoading = true;
                try {
                    const res = await fetch('/api/host/settle-deposit', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        },
                        body: JSON.stringify({
                            held_deposit_etb: this.depositAmount,
                            claimed_damage_etb: this.claimAmount,
                            decision: this.guestDecision
                        })
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.settlementResult = data.result;
                    }
                } catch (e) {
                    console.error('Deposit settlement error', e);
                } finally {
                    this.settlementLoading = false;
                }
            },

            // Two-Way Review Evaluator State (SRS Sections 69, 70, 119)
            reviewDirection: 'guest_to_host',
            reviewScores: { cleanliness: 5, accuracy: 5, communication: 5, location: 4, value: 5 },
            reviewComment: 'Wonderful stay in Bole with reliable backup generator and fast Wi-Fi!',
            counterpartySubmitted: true,
            reviewLoading: false,
            reviewResult: null,

            async runReviewEvaluation() {
                this.reviewLoading = true;
                try {
                    const res = await fetch('/api/host/evaluate-review', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || ''
                        },
                        body: JSON.stringify({
                            direction: this.reviewDirection,
                            scores: this.reviewScores,
                            comment: this.reviewComment,
                            counterparty_already_submitted: this.counterpartySubmitted
                        })
                    });
                    const data = await res.json();
                    if (res.ok && data.success) {
                        this.reviewResult = data.result;
                    }
                } catch (e) {
                    console.error('Review evaluation error', e);
                } finally {
                    this.reviewLoading = false;
                }
            },

            init() {
                this.runDepositSettlement();
                this.runReviewEvaluation();
            }
        }"
        x-init="init()"
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8"
    >
        <!-- Critical Action-Required Alerts (ALWAYS VISIBLE regardless of optional card preferences) -->
        @if(($kpis['tasks_inspection'] ?? 0) > 0 || ($kpis['deposits_disputed_etb'] ?? 0) > 0 || (isset($damageClaims) && $damageClaims->where('status', 'submitted')->count() > 0))
            <div class="space-y-3">
                @if(($kpis['tasks_inspection'] ?? 0) > 0)
                    <div class="p-5 rounded-[24px] bg-amber-50 border border-amber-200 text-xs text-amber-900 flex items-center justify-between">
                        <div class="flex items-center gap-3.5">
                            <span class="text-2xl">⚠️</span>
                            <div>
                                <span class="font-bold text-sm block">Cleaning Awaiting Inspection:</span>
                                <span class="text-gray-700">{{ $kpis['tasks_inspection'] }} unit(s) submitted by cleaners require host inspection and sign-off before marking ready for incoming guests.</span>
                            </div>
                        </div>
                        <span class="px-3.5 py-1.5 bg-amber-200 text-amber-950 font-bold rounded-full text-xs shrink-0">Action Required</span>
                    </div>
                @endif
                @if(isset($damageClaims) && $damageClaims->where('status', 'submitted')->count() > 0)
                    <div class="p-5 rounded-[24px] bg-blue-50 border border-blue-200 text-xs text-blue-900 flex items-center justify-between">
                        <div class="flex items-center gap-3.5">
                            <span class="text-2xl">🛡️</span>
                            <div>
                                <span class="font-bold text-sm block">Pending Damage Claim:</span>
                                <span class="text-gray-700">{{ $damageClaims->where('status', 'submitted')->count() }} claim(s) currently awaiting guest response within the 48-hour inspection window.</span>
                            </div>
                        </div>
                        <span class="px-3.5 py-1.5 bg-blue-200 text-blue-950 font-bold rounded-full text-xs shrink-0">Under Review</span>
                    </div>
                @endif
            </div>
        @endif

        <!-- SRS Section 55 Host Dashboard Configurable KPI Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
            <!-- Properties & Units -->
            <div x-show="prefs.kpi_booking_stats !== false" class="ere-panel p-6 hover:shadow-md transition-all">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Properties</span>
                <div class="text-3xl font-semibold text-[#1d1d1f] mt-2 tabular-nums">{{ $kpis['properties_count'] ?? 12 }}</div>
                <div class="mt-3">
                    <span class="text-xs font-semibold text-[#315c50] bg-[#dce8e2] px-2.5 py-0.5 rounded-full">{{ $kpis['bookable_units_count'] ?? 12 }} Units ({{ $kpis['ready_units_count'] ?? 0 }} Ready)</span>
                </div>
            </div>

            <!-- Upcoming Bookings -->
            <div x-show="prefs.kpi_booking_stats !== false" class="ere-panel p-6 hover:shadow-md transition-all">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Upcoming Bookings</span>
                <div class="text-3xl font-semibold text-[#1d1d1f] mt-2 tabular-nums">{{ $kpis['upcoming_bookings_count'] ?? 8 }}</div>
                <div class="mt-3">
                    <span class="text-xs font-medium text-[#6e6e73]">Avg Stay: {{ $kpis['avg_length_of_stay'] ?? 3 }} Nights</span>
                </div>
            </div>

            <!-- Current Guests & Arrivals -->
            <div x-show="prefs.kpi_arrivals_departures !== false" class="ere-panel p-6 hover:shadow-md transition-all">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">In-House Guests</span>
                <div class="text-3xl font-semibold text-[#1d1d1f] mt-2 tabular-nums">{{ $kpis['current_guests_count'] ?? 4 }}</div>
                <div class="mt-3">
                    <span class="text-xs font-semibold text-[#315c50] bg-[#dce8e2] px-2.5 py-0.5 rounded-full">{{ $kpis['today_arrivals_count'] ?? 0 }} In • {{ $kpis['today_departures_count'] ?? 0 }} Out</span>
                </div>
            </div>

            <!-- Occupancy Rate & ADR -->
            <div x-show="prefs.kpi_occupancy !== false" class="ere-panel p-6 hover:shadow-md transition-all">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Occupancy Rate</span>
                <div class="text-3xl font-semibold text-[#1d1d1f] mt-2 tabular-nums">{{ $kpis['occupancy_pct'] ?? 72 }}%</div>
                <div class="mt-3 text-xs text-[#6e6e73] font-medium">
                    ADR: ETB {{ number_format($kpis['adr_etb'] ?? 11805.56, 0) }}
                </div>
            </div>

            <!-- Monthly / Net Revenue -->
            <div x-show="prefs.kpi_revenue !== false" class="bg-[#1d1d1f] text-white rounded-3xl p-6 shadow-md col-span-2 sm:col-span-1 border border-white/10">
                <span class="text-xs font-semibold text-white/60 uppercase tracking-wider">Net Host Earnings</span>
                <div class="text-2xl font-semibold text-[#dce8e2] mt-2 tabular-nums">ETB {{ number_format($kpis['net_earnings_etb'] ?? $kpis['total_revenue_etb'] ?? 850000) }}</div>
                <div class="mt-3 text-xs text-white/75 font-medium">
                    Gross: ETB {{ number_format($kpis['gross_booking_value_etb'] ?? $kpis['total_revenue_etb'] ?? 850000) }}
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Left 7 Cols: SRS Section 63 Housekeeping Workflow Tracker -->
            <div x-show="prefs.kpi_housekeeping !== false" class="lg:col-span-7 ere-panel p-6 sm:p-7 space-y-6 min-w-0">
                <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-4">
                    <div>
                        <div class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full bg-[#dce8e2] text-[#315c50] text-xs font-semibold mb-2">
                            <span>🧹</span>
                            <span>Housekeeping State Machine</span>
                        </div>
                        <h2 class="text-xl font-semibold text-[#1d1d1f]">Housekeeping & Turnover Pipeline</h2>
                        <p class="text-xs text-[#6e6e73] mt-0.5">Checkout → Cleaning Task → Cleaner Assigned → Cleaning → Inspection → Ready</p>
                    </div>
                </div>

                <div class="space-y-3">
                    <template x-for="task in cleaningTasks" :key="task.id">
                        <div class="p-5 rounded-2xl border border-[#e7e7ea] flex flex-wrap items-center justify-between gap-4 bg-[#f5f5f7]/60 hover:bg-white hover:border-[#315c50]/30 transition-all shadow-xs">
                            <div class="space-y-1">
                                <div class="flex items-center gap-2">
                                    <span class="font-mono text-xs font-semibold text-[#6e6e73] bg-white px-2.5 py-0.5 rounded-full border border-[#e7e7ea]" x-text="task.id"></span>
                                    <span class="text-sm font-semibold text-[#1d1d1f]" x-text="task.unit"></span>
                                </div>
                                <p class="text-xs text-[#6e6e73] font-medium">
                                    Cleaner: <strong class="text-[#1d1d1f]" x-text="task.cleaner"></strong> • Checkout: <span x-text="task.checkout_time"></span>
                                </p>
                            </div>

                            <div class="flex items-center gap-2.5">
                                <span
                                    :class="{
                                        'bg-[#dce8e2] text-[#315c50] border-[#315c50]/20': task.status === 'ready',
                                        'bg-amber-100 text-amber-900 border-amber-300': task.status === 'inspection',
                                        'bg-sky-100 text-sky-900 border-sky-300': task.status === 'cleaning' || task.status === 'assigned',
                                        'bg-[#f5f5f7] text-[#6e6e73] border-[#e7e7ea]': task.status === 'pending'
                                    }"
                                    class="px-3 py-1 rounded-full text-xs font-bold uppercase border shadow-2xs"
                                    x-text="task.status"
                                ></span>

                                <button
                                    type="button"
                                    x-show="task.status !== 'ready'"
                                    @click="advanceCleaning(task)"
                                    class="px-4 py-1.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition-all cursor-pointer shadow-xs"
                                >
                                    Advance Stage →
                                </button>
                                <span x-show="task.status === 'ready'" class="text-xs text-[#315c50] font-semibold px-3 py-1 bg-[#dce8e2] rounded-full">
                                    ✓ Ready for Guest
                                </span>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <!-- Right 5 Cols: Reputation & Security Deposit Custody Summary -->
            <div :class="prefs.kpi_housekeeping === false ? 'lg:col-span-12' : 'lg:col-span-5'" class="space-y-6 min-w-0">
                <!-- SRS Sections 69 & 70: Two-Way Review Summary -->
                <div x-show="prefs.kpi_reputation !== false" class="ere-panel p-6 sm:p-7 space-y-4">
                    <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                        <h3 class="text-lg font-semibold text-[#1d1d1f]">Two-Way Reputation</h3>
                        <span class="text-xs font-semibold px-3 py-1 rounded-full bg-[#dce8e2] text-[#315c50]">
                            ★ {{ number_format($kpis['average_rating'] ?? 4.93, 2) }} Overall
                        </span>
                    </div>
                    <div class="grid grid-cols-2 gap-3 text-xs">
                        <div class="p-3.5 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea]">
                            <span class="text-[#6e6e73] font-semibold text-[11px] uppercase tracking-wider block">Cleanliness</span>
                            <div class="font-semibold text-[#1d1d1f] text-base mt-1 tabular-nums">★ {{ $kpis['rating_breakdown']['cleanliness'] ?? '4.95' }} / 5.0</div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea]">
                            <span class="text-[#6e6e73] font-semibold text-[11px] uppercase tracking-wider block">Accuracy &amp; Value</span>
                            <div class="font-semibold text-[#1d1d1f] text-base mt-1 tabular-nums">★ {{ $kpis['rating_breakdown']['accuracy'] ?? '4.88' }} / 5.0</div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea]">
                            <span class="text-[#6e6e73] font-semibold text-[11px] uppercase tracking-wider block">Communication</span>
                            <div class="font-semibold text-[#1d1d1f] text-base mt-1 tabular-nums">★ {{ $kpis['rating_breakdown']['communication'] ?? '4.98' }} / 5.0</div>
                        </div>
                        <div class="p-3.5 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea]">
                            <span class="text-[#6e6e73] font-semibold text-[11px] uppercase tracking-wider block">Location</span>
                            <div class="font-semibold text-[#1d1d1f] text-base mt-1 tabular-nums">★ {{ $kpis['rating_breakdown']['location'] ?? '4.91' }} / 5.0</div>
                        </div>
                    </div>
                </div>

                <!-- SRS Sections 66–68: Security Deposits Custody Status -->
                <div x-show="prefs.kpi_deposits !== false" class="ere-panel p-6 sm:p-7 space-y-4">
                    <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                        <h3 class="text-lg font-semibold text-[#1d1d1f]">Security Deposit Custody</h3>
                        <span class="text-[11px] font-semibold text-[#315c50] bg-[#dce8e2] px-3 py-1 rounded-full">
                            Licensed Escrow
                        </span>
                    </div>
                    <p class="text-xs text-[#6e6e73] leading-relaxed font-normal">
                        Funds remain held in third-party custody and automatically release 48 hours after checkout unless an evidence-based damage claim is submitted by the host. Missing checkout forms do not forfeit deposits.
                    </p>
                    <div class="grid grid-cols-2 gap-3 text-xs pt-1">
                        <div class="p-4 rounded-2xl bg-[#dce8e2]/60 border border-[#315c50]/20 text-[#315c50]">
                            <span class="text-[10px] uppercase text-[#315c50] font-semibold tracking-wider block">Held in Custody</span>
                            <strong class="text-base font-semibold text-[#1d1d1f] tabular-nums block mt-1">ETB {{ number_format($kpis['deposits_held_etb'] ?? 20000, 0) }}</strong>
                        </div>
                        <div class="p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f]">
                            <span class="text-[10px] uppercase text-[#6e6e73] font-semibold tracking-wider block">Released to Guests</span>
                            <strong class="text-base font-semibold tabular-nums block mt-1">ETB {{ number_format($kpis['deposits_released_etb'] ?? 3500, 0) }}</strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- LIVE INTERACTIVE ENGINES: Deposit Settlement & Review Moderation Simulators -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8 pt-2">

            <!-- Simulator 1: SettleSecurityDepositClaimAction (SRS Sections 66, 67, 68) -->
            <div class="ere-panel p-6 sm:p-7 space-y-5 min-w-0">
                <div class="flex items-start justify-between border-b border-[#e7e7ea] pb-4">
                    <div>
                        <div class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full bg-[#ece8df] text-[#1d1d1f] text-[11px] font-semibold mb-2">
                            <span>⚖️</span>
                            <span>Live Action: SettleSecurityDepositClaimAction</span>
                        </div>
                        <h3 class="text-lg font-semibold text-[#1d1d1f]">Deposit Settlement Simulator</h3>
                        <p class="text-xs text-[#6e6e73] mt-0.5">Test how funds are split upon Guest Acceptance vs Dispute escalation</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] text-xs">
                    <div>
                        <label class="block text-[10px] font-semibold uppercase text-[#6e6e73] mb-1">Held Deposit</label>
                        <input type="number" x-model="depositAmount" @input="runDepositSettlement()" class="ere-input w-full text-xs font-mono font-semibold p-2">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold uppercase text-[#6e6e73] mb-1">Claimed Damage</label>
                        <input type="number" x-model="claimAmount" @input="runDepositSettlement()" class="ere-input w-full text-xs font-mono font-semibold p-2">
                    </div>
                    <div>
                        <label class="block text-[10px] font-semibold uppercase text-[#6e6e73] mb-1">Guest Decision</label>
                        <select x-model="guestDecision" @change="runDepositSettlement()" class="ere-input w-full text-xs font-semibold p-2">
                            <option value="accept">Accept Claim</option>
                            <option value="dispute">Dispute Claim</option>
                        </select>
                    </div>
                </div>

                <template x-if="settlementResult">
                    <div class="p-5 rounded-2xl border border-[#315c50]/20 bg-[#dce8e2]/40 space-y-3 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2 font-semibold">
                            <span class="text-[#1d1d1f]">Settlement Engine Output:</span>
                            <span class="font-mono text-xs px-3 py-1 rounded-full uppercase"
                                  :class="settlementResult.deposit_status === 'disputed' ? 'bg-amber-100 text-amber-900' : 'bg-[#dce8e2] text-[#315c50]'"
                                  x-text="'Deposit: ' + settlementResult.deposit_status"></span>
                        </div>
                        <div class="grid grid-cols-3 gap-2.5 text-center pt-1">
                            <div class="p-3 bg-white rounded-2xl border border-[#e7e7ea] shadow-2xs">
                                <span class="text-[10px] text-[#6e6e73] block uppercase font-semibold">Host Deducted</span>
                                <strong class="text-xs text-[#1d1d1f] font-mono mt-0.5 block" x-text="'ETB ' + settlementResult.deducted_amount_etb.toLocaleString()"></strong>
                            </div>
                            <div class="p-3 bg-white rounded-2xl border border-[#e7e7ea] shadow-2xs">
                                <span class="text-[10px] text-[#6e6e73] block uppercase font-semibold">Released to Guest</span>
                                <strong class="text-xs text-[#315c50] font-mono mt-0.5 block" x-text="'ETB ' + settlementResult.released_to_guest_etb.toLocaleString()"></strong>
                            </div>
                            <div class="p-3 bg-white rounded-2xl border border-[#e7e7ea] shadow-2xs">
                                <span class="text-[10px] text-[#6e6e73] block uppercase font-semibold">Dispute Opened</span>
                                <strong class="text-xs mt-0.5 block" :class="settlementResult.dispute_opened ? 'text-amber-700' : 'text-[#6e6e73]'" x-text="settlementResult.dispute_opened ? 'Yes (' + settlementResult.dispute_stage + ')' : 'No'"></strong>
                            </div>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Simulator 2: EvaluateTwoWayReviewSubmissionAction (SRS Sections 69, 70, 119) -->
            <div class="ere-panel p-6 sm:p-7 space-y-5 min-w-0">
                <div class="flex items-start justify-between border-b border-[#e7e7ea] pb-4">
                    <div>
                        <div class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full bg-[#ece8df] text-[#1d1d1f] text-[11px] font-semibold mb-2">
                            <span>⭐</span>
                            <span>Live Action: EvaluateTwoWayReviewSubmissionAction</span>
                        </div>
                        <h3 class="text-lg font-semibold text-[#1d1d1f]">Review &amp; Anti-Spam Moderation</h3>
                        <p class="text-xs text-[#6e6e73] mt-0.5">Criteria score calculation, spam/contact detection, and double-blind publication</p>
                    </div>
                </div>

                <div class="space-y-3 p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] text-xs">
                    <div>
                        <label class="block text-[10px] font-semibold uppercase text-[#6e6e73] mb-1">Review Comment (Test with t.me / whatsapp / http to trigger spam filter)</label>
                        <input
                            type="text"
                            x-model="reviewComment"
                            @input="runReviewEvaluation()"
                            class="ere-input w-full text-xs font-medium p-2.5"
                        >
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <label class="flex items-center gap-2 cursor-pointer">
                            <input type="checkbox" x-model="counterpartySubmitted" @change="runReviewEvaluation()" class="rounded border-[#e7e7ea] text-[#315c50] focus:ring-[#315c50]">
                            <span class="text-[#1d1d1f] font-medium text-xs">Counterparty has also submitted review</span>
                        </label>
                        <button type="button" @click="reviewComment = 'Contact me on telegram t.me/fake_host for direct booking!'; runReviewEvaluation()" class="text-[11px] text-amber-700 font-semibold hover:underline cursor-pointer">
                            Insert Spam Sample
                        </button>
                    </div>
                </div>

                <template x-if="reviewResult">
                    <div class="p-5 rounded-2xl border border-[#315c50]/20 bg-[#dce8e2]/40 space-y-3 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2 font-semibold">
                            <span class="text-[#1d1d1f]">Review Evaluation Output:</span>
                            <span class="font-mono text-xs px-3 py-1 rounded-full uppercase"
                                  :class="reviewResult.moderation_status === 'approved' ? 'bg-[#dce8e2] text-[#315c50]' : 'bg-rose-100 text-rose-900'"
                                  x-text="'Moderation: ' + reviewResult.moderation_status"></span>
                        </div>
                        <div class="grid grid-cols-2 gap-2.5 text-center pt-1">
                            <div class="p-3 bg-white rounded-2xl border border-[#e7e7ea] shadow-2xs">
                                <span class="text-[10px] text-[#6e6e73] block uppercase font-semibold">Computed Rating</span>
                                <strong class="text-sm text-[#315c50] font-semibold mt-0.5 block" x-text="'★ ' + reviewResult.computed_overall_rating + ' / 5.0'"></strong>
                            </div>
                            <div class="p-3 bg-white rounded-2xl border border-[#e7e7ea] shadow-2xs">
                                <span class="text-[10px] text-[#6e6e73] block uppercase font-semibold">Double-Blind Publication</span>
                                <strong class="text-sm mt-0.5 block font-semibold" :class="reviewResult.publish_both_now ? 'text-[#315c50]' : 'text-[#6e6e73]'" x-text="reviewResult.publish_both_now ? '✓ Publish Both Now' : '🔒 Hold (Double-Blind)'"></strong>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>

        <!-- HOST-CONTROLLED KPI VISIBILITY SETTINGS MODAL (SRS Section 55 & Section 7.6) -->
        <div
            x-show="showKpiSettings"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto bg-[#1d1d1f]/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div
                @click.away="showKpiSettings = false"
                class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 space-y-6 shadow-2xl border border-[#e7e7ea]"
            >
                <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-4">
                    <div>
                        <h3 class="text-xl font-semibold text-[#1d1d1f]">Customize Host KPI Cards</h3>
                        <p class="text-xs text-[#6e6e73] mt-0.5">Toggle which optional performance metrics appear on your dashboard.</p>
                    </div>
                    <button type="button" @click="showKpiSettings = false" class="text-[#6e6e73] hover:text-[#1d1d1f] text-2xl font-bold cursor-pointer">
                        &times;
                    </button>
                </div>

                <form action="{{ route('host.dashboard.preferences') }}" method="POST" class="space-y-4">
                    @csrf
                    <div class="space-y-2.5 max-h-72 overflow-y-auto pr-1">
                        @foreach($availableCards as $cardKey => $cardLabel)
                            <label class="flex items-center justify-between p-3.5 rounded-2xl border border-[#e7e7ea] hover:bg-[#f5f5f7] cursor-pointer transition">
                                <span class="text-xs font-semibold text-[#1d1d1f]">{{ $cardLabel }}</span>
                                <input
                                    type="checkbox"
                                    name="cards[{{ $cardKey }}]"
                                    value="1"
                                    x-model="prefs.{{ $cardKey }}"
                                    class="rounded border-[#e7e7ea] text-[#315c50] focus:ring-[#315c50] h-4 w-4"
                                >
                            </label>
                        @endforeach
                    </div>

                    <div class="p-3.5 bg-[#ece8df] rounded-2xl text-[11px] text-[#1d1d1f] font-medium">
                        <strong>Note:</strong> Critical action alerts (pending damage claims and tasks awaiting inspection) will always remain visible.
                    </div>

                    <div class="flex items-center justify-between pt-4 border-t border-[#e7e7ea]">
                        <button
                            type="submit"
                            name="reset"
                            value="1"
                            class="text-xs font-semibold text-[#6e6e73] hover:text-rose-700 underline cursor-pointer"
                        >
                            Reset to Defaults
                        </button>

                        <div class="flex items-center gap-2">
                            <button
                                type="button"
                                @click="showKpiSettings = false"
                                class="px-5 py-2.5 rounded-full border border-[#e7e7ea] text-xs font-semibold text-[#1d1d1f] hover:bg-[#f5f5f7] transition cursor-pointer"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="px-6 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition shadow-xs cursor-pointer"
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