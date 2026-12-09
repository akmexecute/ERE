<x-app-layout>
    <div class="ere-dashboard-theme min-h-screen bg-[var(--bg)] text-[var(--ink)] pb-14"
        x-data="{
            paymentModal: false,
            adjustModal: false,
            selectedScheduleUuid: '',
            selectedPeriodLabel: '',
            selectedScheduleDue: 0,
            selectedPaymentUuid: '',
            selectedPaymentAmount: 0,
            selectedPaymentRef: ''
        }">

        <!-- Dark Architectural Navy Hero Banner -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div class="space-y-2">
                    <nav class="haven-breadcrumb mb-0">
                        <a href="{{ url('/dashboard') }}">Dashboard</a>
                        <span>/</span>
                        <a href="{{ route('leases.show', $lease->uuid) }}">Contract #{{ $lease->lease_code }}</a>
                        <span>/</span>
                        <span class="font-semibold">Rent Schedule &amp; Financial Ledger</span>
                    </nav>
                    <h1 class="font-display text-3xl sm:text-4xl font-extrabold text-white tracking-tight">Rent Schedule &amp; Payments</h1>
                    <p class="text-sm text-white/80">
                        Persistent billing periods for {{ $lease->property?->title ?? 'Contract Property' }}
                        @if($lease->projectUnit) (Unit #{{ $lease->projectUnit->unit_number ?? $lease->projectUnit->id }}) @endif
                    </p>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <a href="{{ route('leases.show', $lease->uuid) }}" class="btn haven-btn-press">
                        &larr; Back to Contract
                    </a>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-8 space-y-8">

        <!-- Ledger Financial Overview Cards -->
        @php
            $schedules = $lease->rentSchedules ?? collect();
            $totalRentDue = $schedules->sum('net_amount_due_etb');
            $totalPaid = $schedules->sum('confirmed_paid_etb');
            $totalOutstanding = $schedules->sum('outstanding_balance_etb');
        @endphp

        <div class="haven-stagger grid grid-cols-1 sm:grid-cols-3 gap-6">
            <div class="haven-card p-6">
                <span class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Total Contract Value</span>
                <div class="font-display text-2xl font-semibold text-[var(--ink)] mt-1.5 tabular-nums">{{ number_format((float) $totalRentDue, 2) }} <span class="text-xs font-sans font-semibold text-[var(--muted)]">ETB</span></div>
                <p class="text-xs text-[var(--muted)] mt-1">{{ $schedules->count() }} scheduled payment periods</p>
            </div>

            <div class="rounded-2xl bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173454] text-white p-6 border border-white/10">
                <span class="text-xs font-semibold uppercase tracking-wider text-white/65">Confirmed Paid</span>
                <div class="font-display text-2xl font-bold text-[#ff8e66] mt-1.5 tabular-nums">{{ number_format((float) $totalPaid, 2) }} <span class="text-xs font-sans font-semibold text-white/70">ETB</span></div>
                <p class="text-xs text-white/70 mt-1">Reconciled via official receipts</p>
            </div>

            <div class="haven-card p-6">
                <span class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Outstanding Balance</span>
                <div class="font-display text-2xl font-semibold {{ $totalOutstanding > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-[var(--ink)]' }} mt-1.5 tabular-nums">
                    {{ number_format((float) $totalOutstanding, 2) }} <span class="text-xs font-sans font-semibold text-[var(--muted)]">ETB</span>
                </div>
                <p class="text-xs text-[var(--muted)] mt-1">Remaining to be settled</p>
            </div>
        </div>

        <!-- Schedule Periods Table -->
        <div class="haven-card haven-reveal overflow-hidden">
            <div class="p-6 border-b border-[var(--line)] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="font-display text-lg font-semibold text-[var(--ink)]">Payment Installments</h2>
                    <p class="text-xs text-[var(--muted)] mt-0.5">Frequency: <span class="capitalize font-semibold text-[var(--ink)]">{{ is_object($lease->payment_frequency) ? $lease->payment_frequency->label() : ucwords(str_replace('_', ' ', (string) $lease->payment_frequency)) }}</span> • Due Day: Day {{ $lease->due_day_of_month }}</p>
                </div>
            </div>

            @if($schedules->count() > 0)
                <div class="haven-stagger divide-y divide-[var(--line)]">
                    @foreach($schedules as $period)
                        @php
                            $pStatusVal = is_object($period->status) ? $period->status->value : $period->status;
                            $pStatusLbl = is_object($period->status) ? $period->status->label() : ucwords(str_replace('_', ' ', (string) $period->status));
                        @endphp
                        <div class="p-6 hover:bg-[var(--surface-2)]/60 transition space-y-4">
                            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <span class="haven-pill-neutral font-mono">
                                            #{{ $period->period_sequence }}
                                        </span>
                                        <span class="font-semibold text-[var(--ink)] text-base">{{ $period->period_label }}</span>
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold
                                            @if($pStatusVal === 'paid') bg-[var(--accent-soft)] text-[var(--accent)]
                                            @elseif($pStatusVal === 'partially_paid') bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]
                                            @elseif($pStatusVal === 'pending') bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300
                                            @elseif($pStatusVal === 'overdue') bg-rose-100 text-rose-800 dark:bg-rose-950/50 dark:text-rose-300
                                            @else bg-[var(--surface-2)] text-[var(--muted)] @endif">
                                            {{ $pStatusLbl }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-[var(--muted)] flex flex-wrap items-center gap-3">
                                        <span>Period: <x-calendar-date :date="$period->period_start_date" /> – <x-calendar-date :date="$period->period_end_date" /></span>
                                        <span>•</span>
                                        <span>Due Date: <strong class="text-[var(--ink)]"><x-calendar-date :date="$period->due_date" /></strong></span>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-6 text-xs">
                                    <div>
                                        <span class="text-[var(--muted)] block">Net Due</span>
                                        <span class="font-semibold text-[var(--ink)] text-sm tabular-nums">{{ number_format((float) $period->net_amount_due_etb, 2) }} ETB</span>
                                    </div>
                                    <div>
                                        <span class="text-[var(--muted)] block">Confirmed Paid</span>
                                        <span class="font-semibold text-[var(--accent)] text-sm tabular-nums">{{ number_format((float) $period->confirmed_paid_etb, 2) }} ETB</span>
                                    </div>
                                    <div>
                                        <span class="text-[var(--muted)] block">Balance</span>
                                        <span class="font-semibold {{ $period->outstanding_balance_etb > 0 ? 'text-amber-700 dark:text-amber-400' : 'text-[var(--ink)]' }} text-sm tabular-nums">
                                            {{ number_format((float) $period->outstanding_balance_etb, 2) }} ETB
                                        </span>
                                    </div>

                                    @if(!empty($isTenant) && $period->outstanding_balance_etb > 0)
                                        <div class="flex flex-wrap items-center gap-2">
                                            <a
                                                href="{{ route('payments.checkout', ['payable_type' => \App\Domains\RentalFinancial\Models\RentSchedule::class, 'payable_id' => $period->id]) }}"
                                                class="btn btn-primary haven-btn-press text-xs py-2 px-4"
                                            >
                                                Pay Online &rarr;
                                            </a>
                                            <button
                                                type="button"
                                                @click="
                                                    paymentModal = true;
                                                    selectedScheduleUuid = '{{ $period->uuid }}';
                                                    selectedPeriodLabel = '{{ $period->period_label }}';
                                                    selectedScheduleDue = {{ (float) $period->outstanding_balance_etb }};
                                                "
                                                class="btn haven-btn-press text-xs py-2 px-4 cursor-pointer"
                                            >
                                                Record Payment
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Recorded Payments & Adjustments for this period -->
                            @if(($period->payments && $period->payments->count() > 0) || ($period->adjustments && $period->adjustments->count() > 0))
                                <div class="haven-card-muted p-4 space-y-3">
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-[var(--muted)] block">
                                        Transactions &amp; Financial Adjustments (SRS Section 189)
                                    </span>

                                    <!-- Payments -->
                                    @foreach($period->payments as $pmt)
                                        @php
                                            $pmtStatusVal = is_object($pmt->status) ? $pmt->status->value : $pmt->status;
                                            $pmtStatusLbl = is_object($pmt->status) ? $pmt->status->label() : ucwords(str_replace('_', ' ', (string) $pmt->status));
                                        @endphp
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs border-b border-[var(--line)] pb-2.5 last:border-0 last:pb-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-mono font-semibold text-[var(--ink)]">{{ $pmt->payment_reference }}</span>
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider
                                                    {{ $pmtStatusVal === 'confirmed' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300' }}">
                                                    {{ $pmtStatusLbl }}
                                                </span>
                                                <span class="text-[var(--muted)] capitalize">via {{ str_replace('_', ' ', (string) $pmt->payment_method) }}</span>
                                                <span class="text-[var(--muted)]">• {{ $pmt->created_at?->format('M d, Y H:i') ?? 'Recent' }}</span>
                                            </div>

                                            <div class="flex flex-wrap items-center gap-3">
                                                <span class="font-semibold text-[var(--ink)] tabular-nums">
                                                    {{ number_format((float) $pmt->effectiveAmountEtb(), 2) }} ETB
                                                    @if($pmt->effectiveAmountEtb() != $pmt->amount_etb)
                                                        <span class="text-[10px] text-[var(--muted)] font-normal">(orig: {{ number_format((float) $pmt->amount_etb, 2) }})</span>
                                                    @endif
                                                </span>

                                                @if($pmtStatusVal === 'pending' && (!empty($isLandlord) || !empty($isStaff)))
                                                    <form method="POST" action="{{ route('rent.payments.confirm', $pmt->uuid) }}">
                                                        @csrf
                                                        <button type="submit" class="btn btn-primary haven-btn-press px-3.5 py-1 text-[11px] cursor-pointer">
                                                            Confirm Receipt
                                                        </button>
                                                    </form>
                                                @endif

                                                @if($pmt->receipt)
                                                    <a href="{{ route('rent.receipt', $pmt->receipt->uuid) }}" class="text-[var(--accent)] hover:underline font-semibold text-[11px]">
                                                        Receipt #{{ $pmt->receipt->receipt_number }}
                                                    </a>
                                                @endif

                                                @if((!empty($isLandlord) || !empty($isStaff)) && $pmtStatusVal === 'confirmed')
                                                    <button
                                                        type="button"
                                                        @click="
                                                            adjustModal = true;
                                                            selectedPaymentUuid = '{{ $pmt->uuid }}';
                                                            selectedPaymentRef = '{{ $pmt->payment_reference }}';
                                                            selectedPaymentAmount = {{ (float) $pmt->amount_etb }};
                                                        "
                                                        class="text-amber-700 dark:text-amber-400 hover:underline text-[11px] font-semibold cursor-pointer"
                                                    >
                                                        Adjust Amount
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach

                                    <!-- Adjustments List (Append-Only) -->
                                    @if($period->adjustments && $period->adjustments->count() > 0)
                                        <div class="border-t border-[var(--line)] pt-2 space-y-1.5">
                                            <span class="text-[10px] font-bold text-amber-800 dark:text-amber-300 uppercase tracking-wider block">Audited Adjustment Entries</span>
                                            @foreach($period->adjustments as $adj)
                                                <div class="text-[11px] text-[var(--muted)] flex flex-wrap justify-between items-center gap-2 bg-amber-50/70 dark:bg-amber-950/30 p-2.5 rounded-xl border border-amber-200/70 dark:border-amber-800/40">
                                                    <div>
                                                        <span class="font-semibold {{ $adj->adjustment_amount_etb > 0 ? 'text-[var(--accent)]' : 'text-rose-700 dark:text-rose-400' }}">
                                                            {{ $adj->adjustment_amount_etb > 0 ? '+' : '' }}{{ number_format((float) $adj->adjustment_amount_etb, 2) }} ETB
                                                        </span>
                                                        <span class="text-[var(--muted)] ml-1.5">— {{ $adj->reason }}</span>
                                                    </div>
                                                    <div class="text-[var(--muted)] text-[10px]">
                                                        By {{ $adj->authorizedBy?->name ?? 'System Officer' }} on {{ $adj->created_at?->format('M d, Y H:i') ?? 'Recent' }}
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="p-12 text-center text-xs text-[var(--muted)]">
                    No rent schedules generated yet. Once both tenant and landlord complete bilateral signing, schedules are generated automatically.
                </div>
            @endif
        </div>

        <!-- Payment Submission Modal (Alpine.js) -->
        <div
            x-show="paymentModal"
            class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4"
            x-cloak
        >
            <div class="haven-card haven-modal-in max-w-md w-full p-6 space-y-6 shadow-xl" @click.away="paymentModal = false">
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h3 class="font-display text-lg font-semibold text-[var(--ink)]">
                        Record Rental Payment
                    </h3>
                    <button type="button" @click="paymentModal = false" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg cursor-pointer">&times;</button>
                </div>

                <div class="haven-card-muted p-3.5 text-xs">
                    <span class="text-[var(--muted)] block">Target Billing Period</span>
                    <span class="font-semibold text-[var(--ink)]" x-text="selectedPeriodLabel"></span>
                </div>

                <form :action="'/rent-schedules/' + selectedScheduleUuid + '/payments'" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="amount_etb" class="block text-xs font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">
                            Payment Amount (ETB) *
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            min="1"
                            id="amount_etb"
                            name="amount_etb"
                            :value="selectedScheduleDue"
                            required
                            class="haven-input text-xs"
                        >
                    </div>

                    <div>
                        <label for="payment_method" class="block text-xs font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">
                            Payment Channel *
                        </label>
                        <select
                            id="payment_method"
                            name="payment_method"
                            required
                            class="haven-select text-xs"
                        >
                            <option value="cbe_birr">CBE Birr</option>
                            <option value="telebirr">Telebirr</option>
                            <option value="bank_transfer">Bank Transfer (CBE / Awash / Dashen)</option>
                            <option value="cash">Cash Receipt (Authorized In-Person)</option>
                            <option value="chapa">Chapa Payment Gateway</option>
                        </select>
                    </div>

                    <div>
                        <label for="provider_reference" class="block text-xs font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">
                            Transaction / Reference Number
                        </label>
                        <input
                            type="text"
                            id="provider_reference"
                            name="provider_reference"
                            placeholder="e.g. FT260193492 or Telebirr Trans ID"
                            class="haven-input text-xs"
                        >
                    </div>

                    <div>
                        <label for="notes" class="block text-xs font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">
                            Notes
                        </label>
                        <input
                            type="text"
                            id="notes"
                            name="notes"
                            placeholder="Optional notes or teller reference"
                            class="haven-input text-xs"
                        >
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="paymentModal = false" class="btn haven-btn-press text-xs cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-primary haven-btn-press text-xs cursor-pointer">
                            Submit Payment Record
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Append-Only Adjustment Modal (Alpine.js) -->
        <div
            x-show="adjustModal"
            class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4"
            x-cloak
        >
            <div class="haven-card haven-modal-in max-w-md w-full p-6 space-y-6 shadow-xl" @click.away="adjustModal = false">
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h3 class="font-display text-lg font-semibold text-[var(--ink)]">
                        Append Financial Adjustment
                    </h3>
                    <button type="button" @click="adjustModal = false" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg cursor-pointer">&times;</button>
                </div>

                <div class="haven-card-muted p-3.5 text-xs text-[var(--ink)] space-y-1">
                    <div class="font-semibold">SRS Section 189 Compliance: Append-Only</div>
                    <p class="text-[var(--muted)]">The original payment (<span class="font-mono font-semibold text-[var(--ink)]" x-text="selectedPaymentRef"></span>) amount will remain strictly immutable. An explicit signed ledger entry will be recorded.</p>
                </div>

                <form :action="'/rental-payments/' + selectedPaymentUuid + '/adjust'" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="adjustment_amount_etb" class="block text-xs font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">
                            Adjustment Amount (ETB) *
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            id="adjustment_amount_etb"
                            name="adjustment_amount_etb"
                            placeholder="Use negative (-500) for refund/correction, positive (+500) for penalty/surcharge"
                            required
                            class="haven-input text-xs"
                        >
                        <span class="text-[10px] text-[var(--muted)] block mt-1">E.g. -1000.00 for partial rebate/refund, 500.00 for late charge</span>
                    </div>

                    <div>
                        <label for="reason" class="block text-xs font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">
                            Mandatory Justification / Reason *
                        </label>
                        <textarea
                            id="reason"
                            name="reason"
                            rows="3"
                            required
                            minlength="5"
                            placeholder="State the audit justification (e.g. Utility adjustment agreement, maintenance reimbursement)..."
                            class="haven-textarea text-xs"
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="adjustModal = false" class="btn haven-btn-press text-xs cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2.5 rounded-full bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-xs transition haven-btn-press cursor-pointer">
                            Append Ledger Adjustment
                        </button>
                    </div>
                </form>
            </div>
        </div>
        </div>
    </div>
</x-app-layout>
