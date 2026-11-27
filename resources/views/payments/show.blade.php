<x-app-layout>
    <div class="py-8">
        <div class="mx-auto max-w-4xl px-4 sm:px-6 lg:px-8 space-y-6">
            <!-- Header -->
            <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#e7e7ea] pb-5">
                <div class="min-w-0">
                    <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-[#1d1d1f]">
                        {{ __('Payment Details') }}
                    </h1>
                    <p class="text-sm text-[#6e6e73] font-mono break-all">
                        {{ $payment->reference_code }} &bull; {{ $payment->transaction_id }}
                    </p>
                </div>
                <a href="{{ route('payments.checkout') }}" class="rounded-full border border-[#e7e7ea] bg-white px-4 py-2 text-xs font-semibold text-[#1d1d1f] hover:bg-[#f5f5f7] transition shrink-0">
                    &larr; {{ __('Back to Checkout') }}
                </a>
            </div>
            @if (session('status'))
                <div class="rounded-2xl border border-[#315c50]/20 bg-[#dce8e2]/65 p-4 text-sm text-[#315c50] font-semibold">
                    {{ session('status') }}
                </div>
            @endif

            @if ($payment->allocation_status && $payment->allocation_status->value === 'reconciliation_required')
                <div class="rounded-2xl border border-[#e7e7ea] bg-[#ece8df] p-5 text-sm text-[#1d1d1f] space-y-2">
                    <div class="font-semibold flex items-center gap-2">
                        <svg class="h-5 w-5 text-[#315c50]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        {{ __('Payment Held as Unapplied Customer Funds (Reconciliation Required)') }}
                    </div>
                    <p class="text-xs leading-relaxed text-[#6e6e73]">
                        {{ $payment->reconciliation_notes ?? __('This payment was confirmed as successfully received from the external provider after the 30-minute purchase reservation expired, and the remaining contractual purchase balance was already consumed. To prevent over-allocation, funds are safely preserved as an unapplied customer liability (Ledger Account 2040) awaiting administrative settlement or refund.') }}
                    </p>
                    <div class="pt-1 flex flex-wrap items-center gap-3">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-xs font-semibold text-[#1d1d1f] border border-[#e7e7ea]">
                            {{ __('Unapplied Balance:') }} <strong>ETB {{ number_format($payment->unapplied_amount_etb, 2) }}</strong>
                        </span>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1 text-xs font-semibold text-[#315c50] border border-[#e7e7ea]">
                            {{ __('Liability:') }} <strong>Ledger Account 2040</strong>
                        </span>
                    </div>
                </div>
            @endif

            {{-- Summary Card --}}
            <div class="ere-panel overflow-hidden">
                <div class="border-b border-[#e7e7ea] p-6 flex flex-wrap justify-between items-center gap-4">
                    <div>
                        <span class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">{{ __('Payment Status') }}</span>
                        @php
                            $statusClasses = match ($payment->status->value) {
                                'successful' => 'bg-[#dce8e2] text-[#315c50]',
                                'processing', 'pending' => 'bg-amber-100 text-amber-800',
                                default => 'bg-rose-100 text-rose-800',
                            };
                        @endphp
                        <div class="mt-1 flex flex-wrap items-center gap-2">
                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider {{ $statusClasses }}">
                                {{ $payment->status->value }}
                            </span>
                            @if ($payment->allocation_status)
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold tracking-wide {{ $payment->allocation_status->value === 'allocated' ? 'bg-[#dce8e2] text-[#315c50]' : ($payment->allocation_status->value === 'reconciliation_required' ? 'bg-amber-100 text-amber-800' : 'bg-[#f5f5f7] text-[#6e6e73]') }}">
                                    {{ $payment->allocation_status->label() }}
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="sm:text-right">
                        <div class="text-xs text-[#6e6e73]">{{ __('Total Charged') }}</div>
                        <div class="text-2xl font-semibold text-[#1d1d1f] font-mono">
                            ETB {{ number_format($payment->total_amount_etb, 2) }}
                        </div>
                    </div>
                </div>

                <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                    <div>
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">{{ __('Transaction Information') }}</h4>
                        <dl class="mt-3 space-y-2">
                            <div class="flex justify-between gap-2">
                                <dt class="text-[#6e6e73]">{{ __('Payment Purpose') }}:</dt>
                                <dd class="font-medium text-[#1d1d1f] capitalize text-right">{{ str_replace('_', ' ', $payment->payment_type->value) }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-[#6e6e73]">{{ __('Payment Method') }}:</dt>
                                <dd class="font-medium text-[#1d1d1f] capitalize text-right">{{ $payment->payment_method->label() }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-[#6e6e73]">{{ __('Initiated At') }}:</dt>
                                <dd class="font-mono text-[#1d1d1f] text-right">{{ $payment->created_at->format('M d, Y H:i:s') }}</dd>
                            </div>
                            @if ($payment->confirmed_at)
                                <div class="flex justify-between gap-2">
                                    <dt class="text-[#6e6e73]">{{ __('Confirmed At') }}:</dt>
                                    <dd class="font-mono text-[#315c50] font-semibold text-right">{{ $payment->confirmed_at->format('M d, Y H:i:s') }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>

                    <div>
                        <h4 class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">{{ __('Financial Breakdown') }}</h4>
                        <dl class="mt-3 space-y-2">
                            <div class="flex justify-between gap-2">
                                <dt class="text-[#6e6e73]">{{ __('Principal Subtotal') }}:</dt>
                                <dd class="font-mono text-[#1d1d1f]">ETB {{ number_format($payment->principal_amount_etb, 2) }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-[#6e6e73]">{{ __('Customer Fees') }}:</dt>
                                <dd class="font-mono text-[#1d1d1f]">ETB {{ number_format($payment->fee_amount_etb, 2) }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-[#6e6e73]">{{ __('VAT / Taxes') }}:</dt>
                                <dd class="font-mono text-[#1d1d1f]">ETB {{ number_format($payment->tax_amount_etb, 2) }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                {{-- Bank Slip Upload Form if Bank Transfer & Pending --}}
                @if ($payment->payment_method->value === 'bank_transfer')
                    <div class="border-t border-[#e7e7ea] bg-[#f5f5f7] p-6">
                        <h3 class="text-sm font-semibold text-[#1d1d1f] mb-3">
                            {{ __('Bank Deposit Slip Submission') }}
                        </h3>

                        {{-- Settlement Account Guidelines --}}
                        <div class="mb-4 rounded-2xl border border-[#e7e7ea] bg-white p-4">
                            <div class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-2">
                                {{ __('Designated Settlement Bank Accounts') }}
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                <div class="p-3 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea]">
                                    <div class="font-semibold text-[#1d1d1f]">Commercial Bank of Ethiopia (CBE)</div>
                                    <div class="font-mono text-[#6e6e73]">Account: 1000234567891</div>
                                    <div class="text-[11px] text-[#6e6e73]">Branch: Finfine Main Branch</div>
                                </div>
                                <div class="p-3 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea]">
                                    <div class="font-semibold text-[#1d1d1f]">Awash International Bank</div>
                                    <div class="font-mono text-[#6e6e73]">Account: 01304859382000</div>
                                    <div class="text-[11px] text-[#6e6e73]">Branch: Bole Medhanialem</div>
                                </div>
                            </div>
                        </div>

                        @if ($payment->bankTransferProof)
                            <div class="mt-4 rounded-2xl border border-[#e7e7ea] bg-white p-4">
                                <div class="flex flex-wrap justify-between items-center gap-2">
                                    <div>
                                        <div class="text-xs text-[#6e6e73]">{{ __('Slip Status') }}:</div>
                                        <div class="font-semibold text-[#1d1d1f] capitalize">
                                            {{ str_replace('_', ' ', $payment->bankTransferProof->verification_status->value) }}
                                        </div>
                                    </div>
                                    <div class="sm:text-right">
                                        <div class="text-xs text-[#6e6e73]">{{ __('Bank Reference') }}:</div>
                                        <div class="font-mono font-semibold text-[#315c50]">{{ $payment->bankTransferProof->transfer_reference }}</div>
                                    </div>
                                </div>
                                @if ($payment->bankTransferProof->rejection_reason)
                                    <div class="mt-3 rounded-xl bg-rose-50 border border-rose-200 p-3 text-xs text-rose-700">
                                        {{ __('Rejection Reason:') }} {{ $payment->bankTransferProof->rejection_reason }}
                                    </div>
                                @endif
                            </div>
                        @else
                            <form action="{{ route('payments.slip.submit', $payment->uuid) }}" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
                                @csrf
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Bank Name') }}</label>
                                        <input type="text" name="bank_name" value="Commercial Bank of Ethiopia" required class="ere-input block w-full text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Transaction / Slip Reference') }}</label>
                                        <input type="text" name="transfer_reference" placeholder="e.g. FT26019928374" required class="ere-input block w-full text-sm">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Attach Deposit Slip (Image or PDF, max 10MB)') }}</label>
                                    <input type="file" name="slip_file" accept="image/jpeg,image/png,image/webp,application/pdf" required class="mt-1 block w-full text-xs text-[#6e6e73] file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-[#dce8e2] file:text-[#315c50] hover:file:bg-[#315c50] hover:file:text-white transition">
                                </div>

                                <button type="submit" class="rounded-full bg-[#1d1d1f] hover:bg-[#315c50] px-5 py-2.5 text-xs font-semibold text-white transition cursor-pointer">
                                    {{ __('Submit Slip for Officer Verification') }}
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
