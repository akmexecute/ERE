<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8"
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

        <!-- Breadcrumb & Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#e7e7ea] pb-6">
            <div>
                <nav class="text-xs text-[#6e6e73] mb-1 flex flex-wrap items-center gap-2">
                    <a href="{{ url('/dashboard') }}" class="text-[#315c50] hover:underline font-medium">Dashboard</a>
                    <span>/</span>
                    <a href="{{ route('leases.show', $lease->uuid) }}" class="text-[#315c50] hover:underline font-medium">Contract #{{ $lease->lease_code }}</a>
                    <span>/</span>
                    <span class="text-[#1d1d1f] font-semibold">Rent Schedule &amp; Financial Ledger</span>
                </nav>
                <h1 class="text-3xl font-semibold text-[#1d1d1f] tracking-tight">Rent Schedule &amp; Payments</h1>
                <p class="text-sm text-[#6e6e73] mt-1">
                    Persistent billing periods for {{ $lease->property?->title ?? 'Contract Property' }}
                    @if($lease->projectUnit) (Unit #{{ $lease->projectUnit->unit_number ?? $lease->projectUnit->id }}) @endif
                </p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('leases.show', $lease->uuid) }}" class="px-5 py-2.5 rounded-full border border-[#e7e7ea] bg-white text-[#1d1d1f] hover:bg-[#f5f5f7] text-xs font-semibold transition">
                    &larr; Back to Contract
                </a>
            </div>
        </div>

        <!-- Ledger Financial Overview Cards -->
        @php
            $schedules = $lease->rentSchedules ?? collect();
            $totalRentDue = $schedules->sum('net_amount_due_etb');
            $totalPaid = $schedules->sum('amount_paid_etb');
            $totalOutstanding = $schedules->sum('outstanding_balance_etb');
        @endphp

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-6">
            <div class="ere-panel p-6">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">Total Contract Value</span>
                <div class="text-2xl font-semibold text-[#1d1d1f] mt-1 tabular-nums">{{ number_format((float) $totalRentDue, 2) }} <span class="text-xs font-semibold text-[#6e6e73]">ETB</span></div>
                <p class="text-xs text-[#6e6e73] mt-1">{{ $schedules->count() }} scheduled payment periods</p>
            </div>

            <div class="ere-panel p-6">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">Confirmed Paid</span>
                <div class="text-2xl font-semibold text-[#315c50] mt-1 tabular-nums">{{ number_format((float) $totalPaid, 2) }} <span class="text-xs font-semibold text-[#6e6e73]">ETB</span></div>
                <p class="text-xs text-[#6e6e73] mt-1">Reconciled via official receipts</p>
            </div>

            <div class="ere-panel p-6">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">Outstanding Balance</span>
                <div class="text-2xl font-semibold {{ $totalOutstanding > 0 ? 'text-amber-700' : 'text-[#1d1d1f]' }} mt-1 tabular-nums">
                    {{ number_format((float) $totalOutstanding, 2) }} <span class="text-xs font-semibold text-[#6e6e73]">ETB</span>
                </div>
                <p class="text-xs text-[#6e6e73] mt-1">Remaining to be settled</p>
            </div>
        </div>

        <!-- Schedule Periods Table -->
        <div class="ere-panel overflow-hidden">
            <div class="p-6 border-b border-[#e7e7ea] flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-[#1d1d1f]">Payment Installments</h2>
                    <p class="text-xs text-[#6e6e73] mt-0.5">Frequency: <span class="capitalize font-semibold text-[#1d1d1f]">{{ is_object($lease->payment_frequency) ? $lease->payment_frequency->label() : ucwords(str_replace('_', ' ', (string) $lease->payment_frequency)) }}</span> • Due Day: Day {{ $lease->due_day_of_month }}</p>
                </div>
            </div>

            @if($schedules->count() > 0)
                <div class="divide-y divide-[#e7e7ea]">
                    @foreach($schedules as $period)
                        @php
                            $pStatusVal = is_object($period->status) ? $period->status->value : $period->status;
                            $pStatusLbl = is_object($period->status) ? $period->status->label() : ucwords(str_replace('_', ' ', (string) $period->status));
                        @endphp
                        <div class="p-6 hover:bg-[#f5f5f7]/60 transition space-y-4">
                            <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                                <div class="space-y-1">
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-mono font-semibold bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea]">
                                            #{{ $period->sequence_number }}
                                        </span>
                                        <span class="font-semibold text-[#1d1d1f] text-base">{{ $period->period_label }}</span>
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold
                                            @if($pStatusVal === 'paid') bg-[#dce8e2] text-[#315c50]
                                            @elseif($pStatusVal === 'partially_paid') bg-[#ece8df] text-[#1d1d1f]
                                            @elseif($pStatusVal === 'pending') bg-amber-100 text-amber-800
                                            @elseif($pStatusVal === 'overdue') bg-rose-100 text-rose-800
                                            @else bg-[#f5f5f7] text-[#6e6e73] @endif">
                                            {{ $pStatusLbl }}
                                        </span>
                                    </div>
                                    <div class="text-xs text-[#6e6e73] flex flex-wrap items-center gap-3">
                                        <span>Period: <x-calendar-date :date="$period->period_start_date" /> – <x-calendar-date :date="$period->period_end_date" /></span>
                                        <span>•</span>
                                        <span>Due Date: <strong class="text-[#1d1d1f]"><x-calendar-date :date="$period->due_date" /></strong></span>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-6 text-xs">
                                    <div>
                                        <span class="text-[#6e6e73] block">Net Due</span>
                                        <span class="font-semibold text-[#1d1d1f] text-sm">{{ number_format((float) $period->net_amount_due_etb, 2) }} ETB</span>
                                    </div>
                                    <div>
                                        <span class="text-[#6e6e73] block">Confirmed Paid</span>
                                        <span class="font-semibold text-[#315c50] text-sm">{{ number_format((float) $period->amount_paid_etb, 2) }} ETB</span>
                                    </div>
                                    <div>
                                        <span class="text-[#6e6e73] block">Balance</span>
                                        <span class="font-semibold {{ $period->outstanding_balance_etb > 0 ? 'text-amber-700' : 'text-[#1d1d1f]' }} text-sm">
                                            {{ number_format((float) $period->outstanding_balance_etb, 2) }} ETB
                                        </span>
                                    </div>

                                    @if(!empty($isTenant) && $period->outstanding_balance_etb > 0)
                                        <div>
                                            <button
                                                type="button"
                                                @click="
                                                    paymentModal = true;
                                                    selectedScheduleUuid = '{{ $period->uuid }}';
                                                    selectedPeriodLabel = '{{ $period->period_label }}';
                                                    selectedScheduleDue = {{ (float) $period->outstanding_balance_etb }};
                                                "
                                                class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold transition text-xs shadow-xs cursor-pointer"
                                            >
                                                Make Payment
                                            </button>
                                        </div>
                                    @endif
                                </div>
                            </div>

                            <!-- Recorded Payments & Adjustments for this period -->
                            @if(($period->payments && $period->payments->count() > 0) || ($period->adjustments && $period->adjustments->count() > 0))
                                <div class="bg-[#f5f5f7] rounded-2xl p-4 border border-[#e7e7ea] space-y-3">
                                    <span class="text-[11px] font-semibold uppercase tracking-wider text-[#6e6e73] block">
                                        Transactions &amp; Financial Adjustments (SRS Section 189)
                                    </span>

                                    <!-- Payments -->
                                    @foreach($period->payments as $pmt)
                                        @php
                                            $pmtStatusVal = is_object($pmt->status) ? $pmt->status->value : $pmt->status;
                                            $pmtStatusLbl = is_object($pmt->status) ? $pmt->status->label() : ucwords(str_replace('_', ' ', (string) $pmt->status));
                                        @endphp
                                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs border-b border-[#e7e7ea] pb-2.5 last:border-0 last:pb-0">
                                            <div class="flex flex-wrap items-center gap-2">
                                                <span class="font-mono font-semibold text-[#1d1d1f]">{{ $pmt->payment_reference }}</span>
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider
                                                    {{ $pmtStatusVal === 'confirmed' ? 'bg-[#dce8e2] text-[#315c50]' : 'bg-amber-100 text-amber-800' }}">
                                                    {{ $pmtStatusLbl }}
                                                </span>
                                                <span class="text-[#6e6e73] capitalize">via {{ str_replace('_', ' ', (string) $pmt->payment_method) }}</span>
                                                <span class="text-[#6e6e73]">• {{ $pmt->created_at?->format('M d, Y H:i') ?? 'Recent' }}</span>
                                            </div>

                                            <div class="flex flex-wrap items-center gap-3">
                                                <span class="font-semibold text-[#1d1d1f]">
                                                    {{ number_format((float) $pmt->effectiveAmountEtb(), 2) }} ETB
                                                    @if($pmt->effectiveAmountEtb() != $pmt->amount_etb)
                                                        <span class="text-[10px] text-[#6e6e73] font-normal">(orig: {{ number_format((float) $pmt->amount_etb, 2) }})</span>
                                                    @endif
                                                </span>

                                                @if($pmtStatusVal === 'pending' && (!empty($isLandlord) || !empty($isStaff)))
                                                    <form method="POST" action="{{ route('rent.payments.confirm', $pmt->uuid) }}">
                                                        @csrf
                                                        <button type="submit" class="px-3.5 py-1 rounded-full bg-[#315c50] hover:bg-[#1d1d1f] text-white font-semibold transition text-[11px] cursor-pointer">
                                                            Confirm Receipt
                                                        </button>
                                                    </form>
                                                @endif

                                                @if($pmt->receipt)
                                                    <a href="{{ route('rent.receipt', $pmt->receipt->uuid) }}" class="text-[#315c50] hover:underline font-semibold text-[11px]">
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
                                                        class="text-amber-700 hover:underline text-[11px] font-semibold cursor-pointer"
                                                    >
                                                        Adjust Amount
                                                    </button>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach

                                    <!-- Adjustments List (Append-Only) -->
                                    @if($period->adjustments && $period->adjustments->count() > 0)
                                        <div class="border-t border-[#e7e7ea] pt-2 space-y-1.5">
                                            <span class="text-[10px] font-bold text-amber-800 uppercase tracking-wider block">Audited Adjustment Entries</span>
                                            @foreach($period->adjustments as $adj)
                                                <div class="text-[11px] text-[#6e6e73] flex flex-wrap justify-between items-center gap-2 bg-amber-50/70 p-2.5 rounded-xl border border-amber-200/70">
                                                    <div>
                                                        <span class="font-semibold {{ $adj->adjustment_amount_etb > 0 ? 'text-[#315c50]' : 'text-rose-700' }}">
                                                            {{ $adj->adjustment_amount_etb > 0 ? '+' : '' }}{{ number_format((float) $adj->adjustment_amount_etb, 2) }} ETB
                                                        </span>
                                                        <span class="text-[#6e6e73] ml-1.5">— {{ $adj->reason }}</span>
                                                    </div>
                                                    <div class="text-[#6e6e73] text-[10px]">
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
                <div class="p-12 text-center text-xs text-[#6e6e73]">
                    No rent schedules generated yet. Once both tenant and landlord complete bilateral signing, schedules are generated automatically.
                </div>
            @endif
        </div>

        <!-- Payment Submission Modal (Alpine.js) -->
        <div
            x-show="paymentModal"
            class="fixed inset-0 z-50 overflow-y-auto bg-[#1d1d1f]/60 backdrop-blur-xs flex items-center justify-center p-4"
            x-cloak
        >
            <div class="ere-panel max-w-md w-full p-6 space-y-6 shadow-xl" @click.away="paymentModal = false">
                <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                    <h3 class="text-base font-semibold text-[#1d1d1f]">
                        Record Rental Payment
                    </h3>
                    <button type="button" @click="paymentModal = false" class="text-[#6e6e73] hover:text-[#1d1d1f] text-lg cursor-pointer">&times;</button>
                </div>

                <div class="bg-[#f5f5f7] p-3.5 rounded-2xl border border-[#e7e7ea] text-xs">
                    <span class="text-[#6e6e73] block">Target Billing Period</span>
                    <span class="font-semibold text-[#1d1d1f]" x-text="selectedPeriodLabel"></span>
                </div>

                <form :action="'/rent-schedules/' + selectedScheduleUuid + '/payments'" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="amount_etb" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1">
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
                            class="ere-input w-full px-3.5 py-2 text-xs"
                        >
                    </div>

                    <div>
                        <label for="payment_method" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1">
                            Payment Channel *
                        </label>
                        <select
                            id="payment_method"
                            name="payment_method"
                            required
                            class="ere-input w-full px-3.5 py-2 text-xs"
                        >
                            <option value="cbe_birr">CBE Birr</option>
                            <option value="telebirr">Telebirr</option>
                            <option value="bank_transfer">Bank Transfer (CBE / Awash / Dashen)</option>
                            <option value="cash">Cash Receipt (Authorized In-Person)</option>
                            <option value="chapa">Chapa Payment Gateway</option>
                        </select>
                    </div>

                    <div>
                        <label for="provider_reference" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1">
                            Transaction / Reference Number
                        </label>
                        <input
                            type="text"
                            id="provider_reference"
                            name="provider_reference"
                            placeholder="e.g. FT260193492 or Telebirr Trans ID"
                            class="ere-input w-full px-3.5 py-2 text-xs"
                        >
                    </div>

                    <div>
                        <label for="notes" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1">
                            Notes
                        </label>
                        <input
                            type="text"
                            id="notes"
                            name="notes"
                            placeholder="Optional notes or teller reference"
                            class="ere-input w-full px-3.5 py-2 text-xs"
                        >
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="paymentModal = false" class="px-5 py-2 rounded-full border border-[#e7e7ea] text-[#1d1d1f] text-xs font-semibold cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold shadow-xs transition cursor-pointer">
                            Submit Payment Record
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Append-Only Adjustment Modal (Alpine.js) -->
        <div
            x-show="adjustModal"
            class="fixed inset-0 z-50 overflow-y-auto bg-[#1d1d1f]/60 backdrop-blur-xs flex items-center justify-center p-4"
            x-cloak
        >
            <div class="ere-panel max-w-md w-full p-6 space-y-6 shadow-xl" @click.away="adjustModal = false">
                <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                    <h3 class="text-base font-semibold text-[#1d1d1f]">
                        Append Financial Adjustment
                    </h3>
                    <button type="button" @click="adjustModal = false" class="text-[#6e6e73] hover:text-[#1d1d1f] text-lg cursor-pointer">&times;</button>
                </div>

                <div class="bg-[#ece8df] p-3.5 rounded-2xl border border-[#e7e7ea] text-xs text-[#1d1d1f] space-y-1">
                    <div class="font-semibold">SRS Section 189 Compliance: Append-Only</div>
                    <p class="text-[#6e6e73]">The original payment (<span class="font-mono font-semibold text-[#1d1d1f]" x-text="selectedPaymentRef"></span>) amount will remain strictly immutable. An explicit signed ledger entry will be recorded.</p>
                </div>

                <form :action="'/rental-payments/' + selectedPaymentUuid + '/adjust'" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label for="adjustment_amount_etb" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1">
                            Adjustment Amount (ETB) *
                        </label>
                        <input
                            type="number"
                            step="0.01"
                            id="adjustment_amount_etb"
                            name="adjustment_amount_etb"
                            placeholder="Use negative (-500) for refund/correction, positive (+500) for penalty/surcharge"
                            required
                            class="ere-input w-full px-3.5 py-2 text-xs"
                        >
                        <span class="text-[10px] text-[#6e6e73] block mt-1">E.g. -1000.00 for partial rebate/refund, 500.00 for late charge</span>
                    </div>

                    <div>
                        <label for="reason" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1">
                            Mandatory Justification / Reason *
                        </label>
                        <textarea
                            id="reason"
                            name="reason"
                            rows="3"
                            required
                            minlength="5"
                            placeholder="State the audit justification (e.g. Utility adjustment agreement, maintenance reimbursement)..."
                            class="ere-input w-full p-3 text-xs"
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="adjustModal = false" class="px-5 py-2 rounded-full border border-[#e7e7ea] text-[#1d1d1f] text-xs font-semibold cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-full bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-xs transition cursor-pointer">
                            Append Ledger Adjustment
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
