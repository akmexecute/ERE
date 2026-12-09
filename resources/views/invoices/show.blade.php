@php
    $linkedPayment = $invoice->reference instanceof \App\Domains\Payment\Models\Payment ? $invoice->reference : null;
    $isCustomerViewer = (int) $invoice->customer_user_id === (int) auth()->id();
    $isGlobalAdmin = auth()->user()?->hasRole('super_admin') || auth()->user()?->hasRole('platform_admin');
    $statusClass = match($invoice->payment_status) {
        'paid' => 'bg-[var(--accent-soft)] text-[var(--accent)] border-[var(--accent)]/20',
        'partially_paid' => 'bg-amber-100 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-800/50',
        'unpaid' => 'bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300 border-rose-200 dark:border-rose-800/50',
        'voided' => 'bg-[var(--surface-2)] text-[var(--muted)] border-[var(--line)]',
        default => 'bg-[var(--surface-2)] text-[var(--ink)] border-[var(--line)]',
    };
@endphp

<x-ere.dashboard-shell
    :title="__('Invoice :number', ['number' => $invoice->invoice_number])"
    :subtitle="__('Issued on :eth (:greg)', ['eth' => $ethDate, 'greg' => $invoice->issue_date->format('F d, Y')])"
    :activeWorkspace="$isGlobalAdmin ? 'admin' : 'personal'"
    activeNav="invoices"
    :breadcrumbs="[
        ['label' => __('Invoicing & Tax Engine'), 'url' => route('invoices.index')],
        ['label' => $invoice->invoice_number]
    ]"
>
    <x-slot:actions>
        <div class="flex flex-wrap items-center gap-2.5">
            @if(in_array($invoice->payment_status, ['unpaid', 'partially_paid'], true) && (float) $invoice->outstanding_balance_etb > 0 && ($isCustomerViewer || $isGlobalAdmin))
                <a
                    href="{{ route('payments.checkout', ['payable_type' => \App\Domains\Invoice\Models\Invoice::class, 'payable_id' => $invoice->id]) }}"
                    class="btn btn-primary haven-btn-press flex items-center gap-1.5 text-xs whitespace-nowrap"
                >
                    <span>{{ __('Pay Balance via Checkout') }} &rarr;</span>
                </a>
            @endif

            <a href="{{ route('invoices.print', $invoice->uuid) }}" target="_blank" class="btn haven-btn-press flex items-center gap-2 text-xs whitespace-nowrap">
                <x-ere.icon name="printer" />
                <span>Print Official Invoice</span>
            </a>

            @if($invoice->payment_status !== 'voided' && $invoice->payment_status !== 'paid' && \App\Domains\Portfolio\Services\MultiTenantOrganizationGuard::canAccess(auth()->user(), $invoice))
                <div x-data="{ open: false }" class="relative">
                    <button type="button" @click="open = !open" class="px-4 py-2.5 rounded-full border border-rose-500/30 bg-rose-500/10 hover:bg-rose-500/20 text-rose-700 dark:text-rose-300 text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer haven-btn-press">
                        <x-ere.icon name="ban" />
                        <span>Void Invoice</span>
                    </button>

                    <div x-show="open" @click.outside="open = false" x-cloak class="absolute right-0 mt-2 w-80 max-w-[calc(100vw-2rem)] haven-card haven-modal-in shadow-xl p-5 z-50 space-y-4">
                        <div>
                            <h4 class="text-sm font-bold text-[var(--ink)] font-display">Void Invoice {{ $invoice->invoice_number }}</h4>
                            <p class="text-xs text-[var(--muted)] mt-1">This will permanently cancel the outstanding balance. Recorded payments and audit history will be preserved.</p>
                        </div>
                        <form method="POST" action="{{ route('invoices.void', $invoice->uuid) }}" class="space-y-3">
                            @csrf
                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Reason for Voiding</label>
                                <textarea name="reason" required rows="2" class="haven-textarea text-xs" placeholder="e.g. Issued in error as duplicate, contract canceled..."></textarea>
                            </div>
                            <div class="flex justify-end gap-2 pt-1">
                                <button type="button" @click="open = false" class="btn haven-btn-press py-1.5 px-3.5 text-xs">Cancel</button>
                                <button type="submit" class="px-4 py-1.5 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold cursor-pointer haven-btn-press">Confirm Void</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endif
        </div>
    </x-slot:actions>

    <div class="w-full space-y-6">
        @if(session('status'))
            <div class="p-4 haven-card-muted bg-[var(--accent-soft)] border-[var(--accent)]/25 text-[var(--accent)] text-xs font-medium haven-fade">
                {{ session('status') }}
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 haven-card-muted bg-rose-500/10 border-rose-500/25 text-rose-700 dark:text-rose-300 text-xs font-medium haven-fade">
                {{ session('error') }}
            </div>
        @endif

        <!-- Invoice Card -->
        <div class="haven-card haven-reveal p-6 sm:p-8 space-y-8">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] pb-4">
                <div class="flex flex-wrap items-center gap-2.5">
                    @php
                        $havenStatusClass = match($invoice->payment_status) {
                            'paid' => 'bg-[var(--accent-soft)] text-[var(--accent)] border-[var(--accent)]/25',
                            'partially_paid' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/25',
                            'unpaid' => 'bg-rose-500/10 text-rose-700 dark:text-rose-300 border-rose-500/25',
                            'voided' => 'bg-[var(--surface-2)] text-[var(--muted)] border-[var(--line)]',
                            default => 'bg-[var(--surface-2)] text-[var(--ink)] border-[var(--line)]',
                        };
                    @endphp
                    <span class="px-3 py-1 rounded-full text-xs font-semibold border capitalize {{ $havenStatusClass }}">
                        {{ str_replace('_', ' ', $invoice->payment_status) }}
                    </span>
                    <span class="haven-pill-neutral capitalize">
                        {{ str_replace('_', ' ', $invoice->service_type) }}
                    </span>
                </div>

                @if($linkedPayment)
                    <a href="{{ route('payments.show', $linkedPayment->uuid) }}" class="text-xs font-mono font-semibold text-[var(--accent)] hover:underline">
                        {{ __('Linked Payment:') }} {{ $linkedPayment->reference_code }} &rarr;
                    </a>
                @elseif($invoice->reference_type && $invoice->reference_id)
                    <span class="text-xs font-mono text-[var(--muted)]">
                        {{ __('Source:') }} {{ class_basename($invoice->reference_type) }} #{{ $invoice->reference_id }}
                    </span>
                @endif
            </div>

            <!-- Header Grid: Company vs Customer -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 sm:gap-8 border-b border-[var(--line)] pb-6">
                <div>
                    <span class="text-[11px] font-semibold text-[var(--muted)] block mb-1">Billed By / Issuer</span>
                    <div class="text-base font-bold text-[var(--ink)]">{{ $invoice->company->legal_name }}</div>
                    @if($invoice->company->tin_number)
                        <div class="text-xs text-[var(--muted)] font-mono mt-0.5">TIN: {{ $invoice->company->tin_number }}</div>
                    @endif
                    <div class="text-xs text-[var(--muted)] mt-0.5">{{ $invoice->branch?->name_en ?? 'Head Office' }}</div>
                </div>

                <div class="sm:text-right">
                    <span class="text-[11px] font-semibold text-[var(--muted)] block mb-1">Billed To / Customer</span>
                    <div class="text-base font-bold text-[var(--ink)]">{{ $invoice->customer_name_snapshot }}</div>
                    @if($invoice->customer_tin_snapshot)
                        <div class="text-xs text-[var(--muted)] font-mono mt-0.5">Customer TIN: {{ $invoice->customer_tin_snapshot }}</div>
                    @endif
                    <div class="text-xs text-[var(--muted)] font-mono mt-0.5">{{ $invoice->customer?->phone }}</div>
                </div>
            </div>

            <!-- Itemized Line Items -->
            <div class="haven-table-wrap">
                <table class="w-full text-left text-xs text-[var(--ink)]">
                    <thead class="bg-[var(--surface-2)] border-b border-[var(--line)] text-[var(--muted)] font-semibold">
                        <tr>
                            <th class="px-4 py-3.5">Description</th>
                            <th class="px-4 py-3.5 text-center">Qty</th>
                            <th class="px-4 py-3.5 text-right">Unit Price</th>
                            <th class="px-4 py-3.5 text-right">Tax Applied</th>
                            <th class="px-4 py-3.5 text-right">Line Total (ETB)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)]">
                        @foreach($invoice->lineItems as $item)
                            <tr>
                                <td class="px-4 py-3.5 font-medium text-[var(--ink)]">
                                    {{ $item->description }}
                                </td>
                                <td class="px-4 py-3.5 text-center font-mono tabular-nums">
                                    {{ number_format((float) $item->quantity, 2) }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono tabular-nums">
                                    {{ number_format((float) $item->unit_price_etb, 2) }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono text-[var(--muted)]">
                                    {{ $item->tax_code ? $item->tax_code.' ('.(float)$item->tax_rate_pct.'%)' : 'None' }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono font-semibold text-[var(--ink)] tabular-nums">
                                    {{ number_format((float) $item->line_total_etb, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Financial Totals & Tax Snapshots -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-4 border-t border-[var(--line)]">
                <div class="space-y-2.5">
                    <span class="text-xs font-semibold text-[var(--muted)] block">Applied Tax Rules Snapshot</span>
                    @if(!empty($invoice->tax_snapshots_json))
                        <div class="p-4 haven-card-muted text-xs space-y-1.5">
                            @foreach($invoice->tax_snapshots_json as $rule)
                                <div class="flex justify-between text-[var(--muted)]">
                                    <span>{{ $rule['name_en'] ?? $rule['tax_code'] }} ({{ $rule['rate_pct'] }}%):</span>
                                    <span class="font-mono font-semibold text-[var(--ink)] tabular-nums">ETB {{ number_format((float) $rule['tax_amount_etb'], 2) }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <span class="text-xs text-[var(--muted)] italic">No statutory taxes applied (Zero-rated or exempt).</span>
                    @endif
                </div>

                <div class="bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173454] text-white rounded-2xl p-5 border border-white/10 space-y-2.5 text-xs shadow-sm">
                    <div class="flex justify-between text-white/75">
                        <span>Subtotal:</span>
                        <span class="font-mono font-semibold text-white tabular-nums">ETB {{ number_format((float) $invoice->subtotal_amount_etb, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-white/75">
                        <span>Total Statutory Taxes:</span>
                        <span class="font-mono font-semibold text-white tabular-nums">ETB {{ number_format((float) $invoice->tax_amount_etb, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-sm font-bold text-white pt-2.5 border-t border-white/15">
                        <span>Invoice Total:</span>
                        <span class="font-mono text-[#ff8e66] tabular-nums">ETB {{ number_format((float) $invoice->total_amount_etb, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-white/75 pt-1.5 border-t border-white/10">
                        <span>Amount Paid:</span>
                        <span class="font-mono text-[#ff8e66] font-semibold tabular-nums">ETB {{ number_format((float) $invoice->paid_amount_etb, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-xs font-semibold text-white">
                        <span>Outstanding Balance:</span>
                        <span class="font-mono tabular-nums {{ (float) $invoice->outstanding_balance_etb > 0 ? 'text-amber-300' : 'text-[#ff8e66]' }}">
                            ETB {{ number_format((float) $invoice->outstanding_balance_etb, 2) }}
                        </span>
                    </div>
                </div>
            </div>

            @if(($invoicePayments ?? collect())->isNotEmpty())
                <div class="pt-4 border-t border-[var(--line)] space-y-2.5">
                    <span class="text-xs font-semibold text-[var(--muted)] block">{{ __('Recorded Payments Against Invoice') }}</span>
                    <div class="space-y-2 text-xs">
                        @foreach($invoicePayments as $invPay)
                            <div class="flex flex-wrap items-center justify-between gap-2 p-3.5 haven-card-muted">
                                <div>
                                    <a href="{{ route('payments.show', $invPay->uuid) }}" class="font-mono font-semibold text-[var(--accent)] hover:underline">
                                        {{ $invPay->reference_code }}
                                    </a>
                                    <span class="text-[var(--muted)] ml-2">{{ $invPay->payment_method->label() }}</span>
                                </div>
                                <div class="font-mono font-semibold text-[var(--ink)] tabular-nums">
                                    ETB {{ number_format((float) $invPay->total_amount_etb, 2) }}
                                    <span class="ml-1 text-[11px] uppercase text-[var(--muted)]">({{ $invPay->status->value }})</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            @if($invoice->notes)
                <div class="pt-4 border-t border-[var(--line)] text-xs text-[var(--muted)]">
                    <strong class="text-[var(--ink)]">Notes:</strong> {{ $invoice->notes }}
                </div>
            @endif
        </div>
    </div>
</x-ere.dashboard-shell>
