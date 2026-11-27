<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
        <!-- Header & Breadcrumbs -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#e7e7ea] pb-6">
            <div>
                <nav class="text-xs text-[#6e6e73] mb-1 flex items-center gap-2">
                    <a href="{{ url('/dashboard') }}" class="hover:text-[#315c50] transition">Dashboard</a>
                    <span>/</span>
                    <span class="text-[#1d1d1f] font-medium">Invoicing & Tax Engine</span>
                </nav>
                <h1 class="text-3xl font-semibold text-[#1d1d1f] tracking-tight">ETB Tax Invoices & Receipts</h1>
                <p class="text-sm text-[#6e6e73] mt-1">Database-driven tax calculations, sequential numbering, and official receipts with dual Ethiopian/Gregorian calendars.</p>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <a href="{{ route('invoices.create') }}" class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition flex items-center gap-2">
                    <span>+</span>
                    <span>Issue New Invoice</span>
                </a>
            </div>
        </div>

        <!-- Invoices Table -->
        <div class="ere-panel ere-table-shell overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-[#1d1d1f]">
                    <thead class="bg-[#f5f5f7] border-b border-[#e7e7ea] text-[#6e6e73] uppercase font-semibold">
                        <tr>
                            <th class="px-6 py-3.5">Invoice #</th>
                            <th class="px-6 py-3.5">Customer</th>
                            <th class="px-6 py-3.5">Service Type</th>
                            <th class="px-6 py-3.5">Issue Date</th>
                            <th class="px-6 py-3.5">Subtotal</th>
                            <th class="px-6 py-3.5">Tax (VAT/TOT)</th>
                            <th class="px-6 py-3.5">Total (ETB)</th>
                            <th class="px-6 py-3.5">Status</th>
                            <th class="px-6 py-3.5 text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e7e7ea]">
                        @forelse($invoices as $inv)
                            <tr class="hover:bg-[#f5f5f7]/70 transition">
                                <td class="px-6 py-4 font-mono font-bold text-[#315c50]">
                                    {{ $inv->invoice_number }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-[#1d1d1f]">{{ $inv->customer_name_snapshot }}</div>
                                    <span class="text-[11px] text-[#6e6e73] font-mono">{{ $inv->customer?->phone }}</span>
                                </td>
                                <td class="px-6 py-4 capitalize font-medium">
                                    {{ str_replace('_', ' ', $inv->service_type) }}
                                </td>
                                <td class="px-6 py-4">
                                    <div>@ethDate($inv->issue_date)</div>
                                    <span class="text-[11px] text-[#6e6e73] font-mono">{{ $inv->issue_date->format('M d, Y') }}</span>
                                </td>
                                <td class="px-6 py-4 font-mono">
                                    {{ number_format((float) $inv->subtotal_amount_etb, 2) }}
                                </td>
                                <td class="px-6 py-4 font-mono text-[#6e6e73]">
                                    {{ number_format((float) $inv->tax_amount_etb, 2) }}
                                </td>
                                <td class="px-6 py-4 font-mono font-semibold text-[#1d1d1f]">
                                    ETB {{ number_format((float) $inv->total_amount_etb, 2) }}
                                </td>
                                <td class="px-6 py-4">
                                    @php
                                        $statusClass = match($inv->payment_status) {
                                            'paid' => 'bg-[#dce8e2] text-[#315c50] border-[#315c50]/20',
                                            'partially_paid' => 'bg-amber-100 text-amber-800 border-amber-200',
                                            'unpaid' => 'bg-rose-50 text-rose-700 border-rose-200',
                                            'voided' => 'bg-[#f5f5f7] text-[#6e6e73] border-[#e7e7ea]',
                                            default => 'bg-[#f5f5f7] text-[#1d1d1f] border-[#e7e7ea]',
                                        };
                                    @endphp
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold border capitalize {{ $statusClass }}">
                                        {{ str_replace('_', ' ', $inv->payment_status) }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-right whitespace-nowrap space-x-2">
                                    <a href="{{ route('invoices.show', $inv->uuid) }}" class="inline-flex items-center px-3 py-1.5 rounded-full bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f] hover:bg-[#e7e7ea] font-semibold transition">
                                        View
                                    </a>
                                    <a href="{{ route('invoices.print', $inv->uuid) }}" target="_blank" class="inline-flex items-center px-3 py-1.5 rounded-full bg-[#dce8e2] text-[#315c50] hover:bg-[#315c50] hover:text-white font-semibold transition">
                                        🖨️ Print
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="9" class="px-6 py-12 text-center text-[#6e6e73]">
                                    No invoices issued yet. Click "+ Issue New Invoice" to create a tax invoice.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($invoices->hasPages())
                <div class="p-4 border-t border-[#e7e7ea]">
                    {{ $invoices->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
