<x-app-layout>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
        <!-- Header & Breadcrumbs -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#e7e7ea] pb-6">
            <div class="min-w-0">
                <nav class="text-xs text-[#6e6e73] mb-1 flex items-center gap-2">
                    <a href="{{ route('invoices.index') }}" class="hover:text-[#315c50] transition">Invoices</a>
                    <span>/</span>
                    <span class="font-mono text-[#1d1d1f] font-semibold">{{ $invoice->invoice_number }}</span>
                </nav>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-2xl sm:text-3xl font-semibold text-[#1d1d1f] tracking-tight break-words">Invoice {{ $invoice->invoice_number }}</h1>
                    @php
                        $statusClass = match($invoice->payment_status) {
                            'paid' => 'bg-[#dce8e2] text-[#315c50] border-[#315c50]/20',
                            'partially_paid' => 'bg-amber-100 text-amber-800 border-amber-200',
                            'unpaid' => 'bg-rose-50 text-rose-700 border-rose-200',
                            'voided' => 'bg-[#f5f5f7] text-[#6e6e73] border-[#e7e7ea]',
                            default => 'bg-[#f5f5f7] text-[#1d1d1f] border-[#e7e7ea]',
                        };
                    @endphp
                    <span class="px-3 py-1 rounded-full text-xs font-semibold border capitalize {{ $statusClass }}">
                        {{ str_replace('_', ' ', $invoice->payment_status) }}
                    </span>
                </div>
                <p class="text-xs text-[#6e6e73] mt-1">
                    Issued on <strong class="text-[#1d1d1f]">@ethDate($invoice->issue_date)</strong> ({{ $invoice->issue_date->format('F d, Y') }})
                </p>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <a href="{{ route('invoices.print', $invoice->uuid) }}" target="_blank" class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition flex items-center gap-2">
                    <span>🖨️</span>
                    <span>Print Official Invoice</span>
                </a>

                @if($invoice->payment_status !== 'voided' && $invoice->payment_status !== 'paid' && \App\Domains\Portfolio\Services\MultiTenantOrganizationGuard::canAccess(auth()->user(), $invoice))
                    <div x-data="{ open: false }" class="relative">
                        <button type="button" @click="open = !open" class="px-4 py-2.5 rounded-full border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer">
                            <span>🚫</span>
                            <span>Void Invoice</span>
                        </button>

                        <div x-show="open" @click.outside="open = false" x-cloak class="absolute right-0 mt-2 w-80 max-w-[calc(100vw-2rem)] ere-panel shadow-xl p-5 z-50 space-y-4">
                            <div>
                                <h4 class="text-sm font-semibold text-[#1d1d1f]">Void Invoice {{ $invoice->invoice_number }}</h4>
                                <p class="text-xs text-[#6e6e73] mt-1">This will permanently cancel the outstanding balance. Recorded payments and audit history will be preserved.</p>
                            </div>
                            <form method="POST" action="{{ route('invoices.void', $invoice->uuid) }}" class="space-y-3">
                                @csrf
                                <div>
                                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">Reason for Voiding</label>
                                    <textarea name="reason" required rows="2" class="ere-input w-full text-xs p-2.5" placeholder="e.g. Issued in error as duplicate, contract canceled..."></textarea>
                                </div>
                                <div class="flex justify-end gap-2 pt-1">
                                    <button type="button" @click="open = false" class="px-3.5 py-1.5 rounded-full border border-[#e7e7ea] text-xs font-semibold text-[#1d1d1f] hover:bg-[#f5f5f7]">Cancel</button>
                                    <button type="submit" class="px-4 py-1.5 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold cursor-pointer">Confirm Void</button>
                                </div>
                            </form>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <!-- Invoice Card -->
        <div class="ere-panel p-6 sm:p-8 space-y-8">
            <!-- Header Grid: Company vs Customer -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 sm:gap-8 border-b border-[#e7e7ea] pb-6">
                <div>
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-[#6e6e73] block mb-1">Billed By / Issuer</span>
                    <div class="text-base font-semibold text-[#1d1d1f]">{{ $invoice->company->legal_name }}</div>
                    @if($invoice->company->tin_number)
                        <div class="text-xs text-[#6e6e73] font-mono mt-0.5">TIN: {{ $invoice->company->tin_number }}</div>
                    @endif
                    <div class="text-xs text-[#6e6e73] mt-0.5">{{ $invoice->branch?->name_en ?? 'Head Office' }}</div>
                </div>

                <div class="sm:text-right">
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-[#6e6e73] block mb-1">Billed To / Customer</span>
                    <div class="text-base font-semibold text-[#1d1d1f]">{{ $invoice->customer_name_snapshot }}</div>
                    @if($invoice->customer_tin_snapshot)
                        <div class="text-xs text-[#6e6e73] font-mono mt-0.5">Customer TIN: {{ $invoice->customer_tin_snapshot }}</div>
                    @endif
                    <div class="text-xs text-[#6e6e73] font-mono mt-0.5">{{ $invoice->customer?->phone }}</div>
                </div>
            </div>

            <!-- Itemized Line Items -->
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-[#1d1d1f]">
                    <thead class="bg-[#f5f5f7] border-b border-[#e7e7ea] text-[#6e6e73] uppercase font-semibold">
                        <tr>
                            <th class="px-4 py-3">Description</th>
                            <th class="px-4 py-3 text-center">Qty</th>
                            <th class="px-4 py-3 text-right">Unit Price</th>
                            <th class="px-4 py-3 text-right">Tax Applied</th>
                            <th class="px-4 py-3 text-right">Line Total (ETB)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e7e7ea]">
                        @foreach($invoice->lineItems as $item)
                            <tr>
                                <td class="px-4 py-3.5 font-medium text-[#1d1d1f]">
                                    {{ $item->description }}
                                </td>
                                <td class="px-4 py-3.5 text-center font-mono">
                                    {{ number_format((float) $item->quantity, 2) }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono">
                                    {{ number_format((float) $item->unit_price_etb, 2) }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono text-[#6e6e73]">
                                    {{ $item->tax_code ? $item->tax_code.' ('.(float)$item->tax_rate_pct.'%)' : 'None' }}
                                </td>
                                <td class="px-4 py-3.5 text-right font-mono font-semibold text-[#1d1d1f]">
                                    {{ number_format((float) $item->line_total_etb, 2) }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <!-- Financial Totals & Tax Snapshots -->
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 pt-4 border-t border-[#e7e7ea]">
                <!-- Applied Tax Breakdown -->
                <div class="space-y-2">
                    <span class="text-[10px] font-semibold uppercase tracking-wider text-[#6e6e73] block">Applied Tax Rules Snapshot</span>
                    @if(!empty($invoice->tax_snapshots_json))
                        <div class="p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] text-xs space-y-1.5">
                            @foreach($invoice->tax_snapshots_json as $rule)
                                <div class="flex justify-between text-[#6e6e73]">
                                    <span>{{ $rule['name_en'] ?? $rule['tax_code'] }} ({{ $rule['rate_pct'] }}%):</span>
                                    <span class="font-mono font-semibold text-[#1d1d1f]">ETB {{ number_format((float) $rule['tax_amount_etb'], 2) }}</span>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <span class="text-xs text-[#6e6e73] italic">No statutory taxes applied (Zero-rated or exempt).</span>
                    @endif
                </div>

                <!-- Ledger Totals -->
                <div class="bg-[#f5f5f7] rounded-2xl p-4 border border-[#e7e7ea] space-y-2.5 text-xs">
                    <div class="flex justify-between text-[#6e6e73]">
                        <span>Subtotal:</span>
                        <span class="font-mono font-semibold text-[#1d1d1f]">ETB {{ number_format((float) $invoice->subtotal_amount_etb, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-[#6e6e73]">
                        <span>Total Statutory Taxes:</span>
                        <span class="font-mono font-semibold text-[#1d1d1f]">ETB {{ number_format((float) $invoice->tax_amount_etb, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-sm font-semibold text-[#1d1d1f] pt-2 border-t border-[#e7e7ea]">
                        <span>Invoice Total:</span>
                        <span class="font-mono text-[#315c50]">ETB {{ number_format((float) $invoice->total_amount_etb, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-[#6e6e73] pt-1 border-t border-[#e7e7ea]">
                        <span>Amount Paid:</span>
                        <span class="font-mono text-[#315c50] font-semibold">ETB {{ number_format((float) $invoice->paid_amount_etb, 2) }}</span>
                    </div>
                    <div class="flex justify-between text-xs font-semibold text-[#1d1d1f]">
                        <span>Outstanding Balance:</span>
                        <span class="font-mono text-rose-700">ETB {{ number_format((float) $invoice->outstanding_balance_etb, 2) }}</span>
                    </div>
                </div>
            </div>

            @if($invoice->notes)
                <div class="pt-4 border-t border-[#e7e7ea] text-xs text-[#6e6e73]">
                    <strong class="text-[#1d1d1f]">Notes:</strong> {{ $invoice->notes }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
