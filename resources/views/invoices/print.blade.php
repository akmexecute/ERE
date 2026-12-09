@php
    $cmaBrand = app(\App\Domains\CMA\Services\CmaThemeManager::class)->resolveBrand();
@endphp
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tax Invoice {{ $invoice->invoice_number }} — {{ $cmaBrand['site_title'] }}</title>
    <x-cma.brand-favicon :brand="$cmaBrand" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Plus+Jakarta+Sans:wght@600;700;800&family=Noto+Sans+Ethiopic:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body {
            background-color: #f8fafc;
            color: #0e2238;
        }
        @media print {
            body {
                background-color: #ffffff;
                color: #000000;
            }
            .no-print {
                display: none !important;
            }
            .print-container {
                box-shadow: none !important;
                border: none !important;
                padding: 0 !important;
                max-width: 100% !important;
            }
        }
    </style>
</head>
<body class="py-8 px-4 sm:px-6 bg-[var(--bg)] text-[#0e2238]">

    <!-- Action Toolbar (Hidden in Print) -->
    <div class="max-w-3xl mx-auto mb-6 flex flex-wrap items-center justify-between gap-3 no-print">
        <a href="{{ route('invoices.show', $invoice->uuid) }}" class="btn bg-[var(--surface)] border border-[var(--line)] text-[var(--ink-2)] hover:text-[var(--ink)] text-xs font-semibold">
            &larr; Return to Invoices
        </a>
        <button
            type="button"
            onclick="window.print()"
            class="btn btn-primary haven-btn-press text-xs font-semibold flex items-center gap-2 cursor-pointer"
        >
            <x-ere.icon name="printer" />
            <span>Print or Save as PDF</span>
        </button>
    </div>

    <!-- Official Printable Invoice Container -->
    <div class="max-w-3xl mx-auto bg-white text-[#0e2238] border border-slate-200 rounded-2xl shadow-sm p-6 sm:p-12 print-container space-y-8">
        <!-- Top Official Header -->
        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-4 border-b-2 border-[#0e2238] pb-6">
            <div>
                <div class="flex items-center gap-2.5">
                    <x-cma.brand-logo labelMode="title" class="text-lg font-semibold" />
                </div>
                <div class="mt-3 text-xs text-[#6e6e73] space-y-0.5">
                    <div class="font-semibold text-[#1d1d1f]">{{ $invoice->company->legal_name }}</div>
                    @if($invoice->company->tin_number)
                        <div class="font-mono">TIN: <strong class="text-[#1d1d1f]">{{ $invoice->company->tin_number }}</strong></div>
                    @endif
                    <div>{{ $invoice->branch?->name_en ?? 'National Head Office' }}, Addis Ababa, Ethiopia</div>
                </div>
            </div>

            <div class="sm:text-right space-y-1">
                <span class="text-[10px] uppercase font-semibold tracking-widest text-[#6e6e73] block">OFFICIAL TAX INVOICE / የግብር ደረሰኝ</span>
                <div class="text-xl font-bold font-mono text-[#1d1d1f]">{{ $invoice->invoice_number }}</div>
                <div class="text-xs text-[#6e6e73] font-medium space-y-0.5">
                    <div class="inline-flex items-center gap-1.5"><x-ere.icon name="calendar" class="text-[#0e2238]" /> Gregorian: <strong class="text-[#1d1d1f]">{{ $invoice->issue_date->format('F d, Y') }}</strong></div>
                    <div class="text-[#315c50] font-semibold inline-flex items-center gap-1.5"><x-ere.icon name="globe" /> Ethiopian: <strong>{{ $ethDateAm }}</strong> ({{ $ethDateEn }})</div>
                </div>
            </div>
        </div>

        <!-- Customer & Due Details Grid -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 sm:gap-8 text-xs">
            <div>
                <span class="text-[10px] uppercase font-semibold tracking-wider text-[#6e6e73] block mb-1">Billed To (Customer / ተከራይ)</span>
                <div class="text-sm font-semibold text-[#1d1d1f]">{{ $invoice->customer_name_snapshot }}</div>
                @if($invoice->customer_tin_snapshot)
                    <div class="font-mono text-[#6e6e73] mt-0.5">Customer TIN: {{ $invoice->customer_tin_snapshot }}</div>
                @endif
                <div class="font-mono text-[#6e6e73] mt-0.5">Phone: {{ $invoice->customer?->phone }}</div>
            </div>

            <div class="sm:text-right space-y-1">
                <span class="text-[10px] uppercase font-semibold tracking-wider text-[#6e6e73] block mb-1">Invoice Status & Terms</span>
                <div>Payment Terms: <strong class="text-[#1d1d1f]">Due in 30 Days</strong></div>
                @if($invoice->due_date)
                    <div>Due Date: <strong class="text-[#1d1d1f]">{{ $invoice->due_date->format('M d, Y') }}</strong> (@ethDate($invoice->due_date))</div>
                @endif
                <div class="pt-1">
                    <span class="px-2.5 py-0.5 rounded-full text-[11px] font-bold uppercase border {{ $invoice->payment_status === 'paid' ? 'bg-[var(--accent-soft)] text-[#0e2238] border-[#f15a24]/30' : 'bg-slate-100 text-[#0e2238] border-slate-200' }}">
                        {{ strtoupper($invoice->payment_status) }}
                    </span>
                </div>
            </div>
        </div>

        <!-- Line Items Table -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs text-[#1d1d1f]">
                <thead class="border-b-2 border-[#e7e7ea] uppercase font-semibold text-[11px] text-[#6e6e73]">
                    <tr>
                        <th class="py-2.5">Item & Description</th>
                        <th class="py-2.5 text-center">Qty</th>
                        <th class="py-2.5 text-right">Unit Price (ETB)</th>
                        <th class="py-2.5 text-right">Tax Applied</th>
                        <th class="py-2.5 text-right">Total (ETB)</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#e7e7ea]">
                    @foreach($invoice->lineItems as $item)
                        <tr>
                            <td class="py-3 font-medium">
                                {{ $item->description }}
                            </td>
                            <td class="py-3 text-center font-mono">
                                {{ number_format((float) $item->quantity, 2) }}
                            </td>
                            <td class="py-3 text-right font-mono">
                                {{ number_format((float) $item->unit_price_etb, 2) }}
                            </td>
                            <td class="py-3 text-right font-mono text-[#6e6e73]">
                                {{ $item->tax_code ? $item->tax_code.' ('.(float)$item->tax_rate_pct.'%)' : '0.00%' }}
                            </td>
                            <td class="py-3 text-right font-mono font-semibold text-[#1d1d1f]">
                                {{ number_format((float) $item->line_total_etb, 2) }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <!-- Tax Breakdown & Grand Totals -->
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 sm:gap-8 pt-4 border-t border-[#e7e7ea] text-xs">
            <!-- Applied Statutory Tax Breakdown -->
            <div class="space-y-2">
                <span class="text-[10px] uppercase font-semibold tracking-wider text-[#6e6e73] block">Tax Reconciliation & Breakdown</span>
                @if(!empty($invoice->tax_snapshots_json))
                    <div class="space-y-1 text-[#6e6e73]">
                        @foreach($invoice->tax_snapshots_json as $tax)
                            <div class="flex justify-between py-0.5 border-b border-[#e7e7ea] font-mono text-[11px]">
                                <span>{{ $tax['tax_code'] }} ({{ $tax['rate_pct'] }}%):</span>
                                <span>ETB {{ number_format((float) $tax['tax_amount_etb'], 2) }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <span class="text-[#6e6e73] italic">Zero-rated statutory transaction.</span>
                @endif

                @if($invoice->notes)
                    <div class="pt-2 text-[#6e6e73] text-[11px]">
                        <strong class="text-[#1d1d1f]">Notes:</strong> {{ $invoice->notes }}
                    </div>
                @endif
            </div>

            <!-- Ledger Summary -->
            <div class="space-y-2 text-[#1d1d1f]">
                <div class="flex justify-between font-mono">
                    <span>Subtotal:</span>
                    <span>ETB {{ number_format((float) $invoice->subtotal_amount_etb, 2) }}</span>
                </div>
                <div class="flex justify-between font-mono">
                    <span>Statutory Taxes:</span>
                    <span>ETB {{ number_format((float) $invoice->tax_amount_etb, 2) }}</span>
                </div>
                <div class="flex justify-between text-sm font-bold text-[#1d1d1f] pt-2 border-t-2 border-[#1d1d1f] font-mono">
                    <span>Invoice Total:</span>
                    <span>ETB {{ number_format((float) $invoice->total_amount_etb, 2) }}</span>
                </div>
                <div class="flex justify-between font-mono text-[#315c50] font-semibold pt-1 border-t border-[#e7e7ea]">
                    <span>Amount Paid:</span>
                    <span>ETB {{ number_format((float) $invoice->paid_amount_etb, 2) }}</span>
                </div>
                <div class="flex justify-between font-mono text-rose-700 font-bold">
                    <span>Balance Due:</span>
                    <span>ETB {{ number_format((float) $invoice->outstanding_balance_etb, 2) }}</span>
                </div>
            </div>
        </div>

        <!-- Statutory Footer Notice (SRS Section 177) -->
        <div class="pt-6 border-t border-[#e7e7ea] text-center text-[10px] text-[#6e6e73] space-y-1">
            <p>
                This invoice is issued under the Ethiopian Real Estate Proclamation No. 1357/2024 and Ethiopian Tax Authority regulations.
            </p>
            <p class="font-mono break-all">
                Verification Hash: {{ hash('sha256', $invoice->invoice_number . '|' . $invoice->total_amount_etb . '|' . $invoice->issue_date->toDateString()) }}
            </p>
        </div>
    </div>

</body>
</html>
