<x-app-layout>
    <div class="py-8">
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Header -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between border-b border-[#e7e7ea] pb-5 gap-4">
                <div>
                    <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-[#1d1d1f]">
                        {{ __('Payment Reconciliation & Unapplied Funds') }}
                    </h1>
                    <p class="text-sm text-[#6e6e73] mt-1">
                        {{ __('Authorized financial review for late provider callbacks exceeding purchase balance or requiring settlement.') }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a href="{{ route('payments.checkout') }}" class="rounded-full border border-[#e7e7ea] bg-white px-4 py-2 text-xs font-semibold text-[#1d1d1f] hover:bg-[#f5f5f7] transition">
                        {{ __('Checkout Console') }}
                    </a>
                    <a href="{{ route('payments.payouts') }}" class="rounded-full border border-[#e7e7ea] bg-white px-4 py-2 text-xs font-semibold text-[#1d1d1f] hover:bg-[#f5f5f7] transition">
                        {{ __('Host Payouts') }}
                    </a>
                </div>
            </div>

            @if (session('status'))
                <div class="rounded-2xl border border-[#315c50]/20 bg-[#dce8e2]/65 p-4 text-sm text-[#315c50] font-semibold">
                    {{ session('status') }}
                </div>
            @endif

            <!-- Informational Banner -->
            <div class="rounded-2xl border border-[#e7e7ea] bg-[#ece8df] p-5 text-sm text-[#1d1d1f] space-y-1">
                <div class="font-semibold flex items-center gap-2">
                    <svg class="h-5 w-5 text-[#315c50]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    {{ __('Unapplied Customer Funds Protocol') }}
                </div>
                <p class="text-xs leading-relaxed text-[#6e6e73]">
                    {{ __('When external payment providers confirm funds received after a 30-minute purchase reservation expires and the contractual balance was already settled, ERE records the money received as an unapplied customer liability (Ledger Account 2040). These funds are never discarded or over-allocated. Financial officers can inspect the audit trail below and execute an authorized refund or manual allocation.') }}
                </p>
            </div>

            <!-- Reconciliation Table -->
            <div class="ere-panel ere-table-shell overflow-hidden">
                <div class="p-6 border-b border-[#e7e7ea] flex justify-between items-center">
                    <h2 class="text-base font-semibold text-[#1d1d1f]">
                        {{ __('Payments Requiring Reconciliation') }} ({{ $exceptions->total() }})
                    </h2>
                </div>

                @if ($exceptions->isEmpty())
                    <div class="p-12 text-center">
                        <div class="mx-auto h-12 w-12 text-[#315c50]">
                            <svg class="h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <h3 class="mt-2 text-sm font-semibold text-[#1d1d1f]">{{ __('All accounts fully reconciled') }}</h3>
                        <p class="mt-1 text-xs text-[#6e6e73]">{{ __('No unapplied customer funds or over-allocation exceptions currently pending.') }}</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#e7e7ea] text-left text-xs">
                            <thead class="bg-[#f5f5f7] text-[#6e6e73] uppercase font-semibold">
                                <tr>
                                    <th class="px-6 py-3.5">{{ __('Reference / ID') }}</th>
                                    <th class="px-6 py-3.5">{{ __('Customer') }}</th>
                                    <th class="px-6 py-3.5">{{ __('Target Agreement') }}</th>
                                    <th class="px-6 py-3.5 text-right">{{ __('Captured (ETB)') }}</th>
                                    <th class="px-6 py-3.5 text-right">{{ __('Unapplied (ETB)') }}</th>
                                    <th class="px-6 py-3.5">{{ __('Reconciliation Notes') }}</th>
                                    <th class="px-6 py-3.5 text-right">{{ __('Actions') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#e7e7ea] font-mono">
                                @foreach ($exceptions as $payment)
                                    <tr class="hover:bg-[#f5f5f7]/70">
                                        <td class="px-6 py-4">
                                            <div class="font-bold text-[#1d1d1f]">{{ $payment->reference_code }}</div>
                                            <div class="text-[11px] text-[#6e6e73]">{{ $payment->provider_transaction_reference ?? $payment->transaction_id }}</div>
                                            <div class="mt-1 inline-flex rounded-full bg-amber-100 px-2.5 py-0.5 text-[10px] font-bold text-amber-800">
                                                {{ $payment->allocation_status->label() }}
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 font-sans">
                                            <div class="font-medium text-[#1d1d1f]">{{ $payment->customer?->name ?? 'User #' . $payment->customer_user_id }}</div>
                                            <div class="text-[11px] text-[#6e6e73]">{{ $payment->customer?->phone ?? $payment->customer?->email }}</div>
                                        </td>
                                        <td class="px-6 py-4 font-sans">
                                            <div class="text-[#1d1d1f] font-medium">
                                                {{ class_basename($payment->payable_type) }} #{{ $payment->payable_id }}
                                            </div>
                                            <div class="text-[11px] text-[#6e6e73] capitalize">
                                                {{ str_replace('_', ' ', $payment->payment_type->value) }}
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-right font-semibold text-[#1d1d1f]">
                                            {{ number_format($payment->total_amount_etb, 2) }}
                                        </td>
                                        <td class="px-6 py-4 text-right font-bold text-amber-700">
                                            {{ number_format($payment->unapplied_amount_etb, 2) }}
                                        </td>
                                        <td class="px-6 py-4 font-sans max-w-xs">
                                            <p class="text-xs text-[#6e6e73] line-clamp-2">
                                                {{ $payment->reconciliation_notes ?? __('Late callback received after balance limit reached.') }}
                                            </p>
                                        </td>
                                        <td class="px-6 py-4 text-right font-sans whitespace-nowrap space-x-1.5">
                                            <a href="{{ route('payments.show', $payment->uuid) }}" class="inline-block rounded-full border border-[#e7e7ea] bg-[#f5f5f7] px-3 py-1.5 text-xs font-semibold text-[#1d1d1f] hover:bg-[#e7e7ea] transition">
                                                {{ __('Inspect') }}
                                            </a>
                                            <form action="{{ route('payments.refund_unapplied', $payment->uuid) }}" method="POST" class="inline-block" onsubmit="return confirm('Authorize full refund of unapplied customer funds?');">
                                                @csrf
                                                <button type="submit" class="rounded-full bg-rose-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-rose-700 transition cursor-pointer">
                                                    {{ __('Refund Funds') }}
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="p-4 border-t border-[#e7e7ea]">
                        {{ $exceptions->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>

