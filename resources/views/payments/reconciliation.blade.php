<x-app-layout>
    <div class="min-h-screen bg-[var(--bg)] pb-14 text-[var(--ink)]">
        <!-- Haven Page Hero -->
        <section class="haven-page-hero mb-8">
            <div class="wrap flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div class="haven-fade">
                    <h1 class="text-2xl sm:text-4xl font-bold tracking-tight text-[var(--ink)] font-display">
                        {{ __('Payment Reconciliation & Unapplied Funds') }}
                    </h1>
                    <p class="text-sm text-[var(--muted)] mt-1">
                        {{ __('Authorized financial review for late provider callbacks exceeding purchase balance or requiring settlement.') }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    <a href="{{ route('admin.payments.slips.index') }}" class="btn btn-primary haven-btn-press text-xs">
                        {{ __('Deposit Slip Verification') }}
                    </a>
                    <a href="{{ route('admin.payments.accounts.index') }}" class="btn haven-btn-press text-xs">
                        {{ __('Escrow Bank Accounts') }}
                    </a>
                    <a href="{{ route('payments.checkout') }}" class="btn haven-btn-press text-xs">
                        {{ __('Checkout Console') }}
                    </a>
                    <a href="{{ route('payments.payouts') }}" class="btn haven-btn-press text-xs">
                        {{ __('Host Payouts') }}
                    </a>
                </div>
            </div>
        </section>

        <div class="wrap space-y-6">
            @if (session('status'))
                <div class="haven-card-muted bg-[var(--accent-soft)] border-[var(--accent)]/25 p-4 text-sm text-[var(--accent)] font-semibold haven-fade">
                    {{ session('status') }}
                </div>
            @endif

            <!-- Informational Banner -->
            <div class="haven-card-muted haven-reveal p-5 sm:p-6 text-sm text-[var(--ink)] space-y-1.5">
                <div class="font-semibold flex items-center gap-2">
                    <svg class="h-5 w-5 text-[var(--accent)] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    {{ __('Unapplied Customer Funds Protocol') }}
                </div>
                <p class="text-xs leading-relaxed text-[var(--muted)]">
                    {{ __('When external payment providers confirm funds received after a 30-minute purchase reservation expires and the contractual balance was already settled, ERE records the money received as an unapplied customer liability (Ledger Account 2040). These funds are never discarded or over-allocated. Financial officers can inspect the audit trail below and execute an authorized refund or manual allocation.') }}
                </p>
            </div>

            <!-- Reconciliation Table -->
            <div class="haven-table-wrap haven-reveal">
                <div class="p-6 border-b border-[var(--line)] flex justify-between items-center">
                    <h2 class="text-base font-bold text-[var(--ink)] font-display">
                        {{ __('Payments Requiring Reconciliation') }} ({{ $exceptions->total() }})
                    </h2>
                </div>

                @if ($exceptions->isEmpty())
                    <div class="p-12 text-center">
                        <div class="mx-auto h-12 w-12 text-[var(--accent)]">
                            <svg class="h-12 w-12" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <h3 class="mt-2 text-sm font-semibold text-[var(--ink)]">{{ __('All accounts fully reconciled') }}</h3>
                        <p class="mt-1 text-xs text-[var(--muted)]">{{ __('No unapplied customer funds or over-allocation exceptions currently pending.') }}</p>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[var(--line)] text-left text-xs">
                            <thead class="bg-[var(--surface-2)] text-[var(--muted)] font-semibold">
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
                            <tbody class="divide-y divide-[var(--line)] font-mono">
                                @foreach ($exceptions as $payment)
                                    <tr>
                                        <td class="px-6 py-4">
                                            <div class="font-bold text-[var(--ink)]">{{ $payment->reference_code }}</div>
                                            <div class="text-[11px] text-[var(--muted)]">{{ $payment->provider_transaction_reference ?? $payment->transaction_id }}</div>
                                            <div class="mt-1 inline-flex rounded-full bg-amber-500/15 px-2.5 py-0.5 text-[10px] font-bold text-amber-700 dark:text-amber-300">
                                                {{ $payment->allocation_status->label() }}
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 font-sans">
                                            <div class="font-medium text-[var(--ink)]">{{ $payment->customer?->name ?? 'User #' . $payment->customer_user_id }}</div>
                                            <div class="text-[11px] text-[var(--muted)]">{{ $payment->customer?->phone ?? $payment->customer?->email }}</div>
                                        </td>
                                        <td class="px-6 py-4 font-sans">
                                            <div class="text-[var(--ink)] font-medium">
                                                {{ class_basename($payment->payable_type) }} #{{ $payment->payable_id }}
                                            </div>
                                            <div class="text-[11px] text-[var(--muted)] capitalize">
                                                {{ str_replace('_', ' ', $payment->payment_type->value) }}
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 text-right font-semibold text-[var(--ink)] tabular-nums">
                                            {{ number_format($payment->total_amount_etb, 2) }}
                                        </td>
                                        <td class="px-6 py-4 text-right font-bold text-amber-600 dark:text-amber-400 tabular-nums">
                                            {{ number_format($payment->unapplied_amount_etb, 2) }}
                                        </td>
                                        <td class="px-6 py-4 font-sans max-w-xs">
                                            <p class="text-xs text-[var(--muted)] line-clamp-2">
                                                {{ $payment->reconciliation_notes ?? __('Late callback received after balance limit reached.') }}
                                            </p>
                                        </td>
                                        <td class="px-6 py-4 text-right font-sans whitespace-nowrap space-x-1.5">
                                            <a href="{{ route('payments.show', $payment->uuid) }}" class="btn haven-btn-press inline-flex py-1.5 px-3 text-xs">
                                                {{ __('Inspect') }}
                                            </a>
                                            <form action="{{ route('payments.refund_unapplied', $payment->uuid) }}" method="POST" class="inline-block" onsubmit="return confirm('Authorize full refund of unapplied customer funds?');">
                                                @csrf
                                                <button type="submit" class="rounded-full bg-rose-600 px-3.5 py-1.5 text-xs font-semibold text-white hover:bg-rose-700 transition cursor-pointer haven-btn-press">
                                                    {{ __('Refund Funds') }}
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="p-4 border-t border-[var(--line)]">
                        {{ $exceptions->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>

