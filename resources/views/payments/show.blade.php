<x-app-layout>
    <div class="min-h-screen bg-[var(--bg)] pb-14 text-[var(--ink)]">
        <!-- Dark Architectural Navy Hero Banner -->
        <section class="haven-page-hero mb-8">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 flex flex-wrap items-center justify-between gap-4">
                <div class="min-w-0 haven-fade">
                    <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-white font-display">
                        {{ __('Payment Details') }}
                    </h1>
                    <p class="text-xs sm:text-sm text-white/75 font-mono break-all mt-1">
                        {{ $payment->reference_code }} &bull; {{ $payment->transaction_id }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @php
                        $payableModel = $payment->payable;
                    @endphp
                    @if ($payableModel instanceof \App\Domains\Booking\Models\Booking)
                        <a href="{{ route('stays.trip', $payableModel->uuid) }}" class="btn btn-primary haven-btn-press text-xs py-2 shrink-0">
                            View Stay Trip &amp; Access &rarr;
                        </a>
                    @elseif ($payableModel instanceof \App\Domains\Offer\Models\PropertyOffer)
                        <a href="{{ route('buyer.contracts.show', $payableModel->offer_code) }}" class="btn btn-primary haven-btn-press text-xs py-2 shrink-0">
                            View Sales Agreement &rarr;
                        </a>
                    @elseif ($payableModel instanceof \App\Domains\Developer\Models\DeveloperSalesContract)
                        <a href="{{ route('buyer.contracts.show', $payableModel->contract_code) }}" class="btn btn-primary haven-btn-press text-xs py-2 shrink-0">
                            View Developer Contract &rarr;
                        </a>
                    @elseif ($payableModel instanceof \App\Domains\Developer\Models\ContractInstallment && $payableModel->contract)
                        <a href="{{ route('buyer.contracts.show', $payableModel->contract->contract_code) }}" class="btn btn-primary haven-btn-press text-xs py-2 shrink-0">
                            View Developer Contract &rarr;
                        </a>
                    @elseif ($payableModel instanceof \App\Domains\RentalFinancial\Models\RentSchedule && $payableModel->lease)
                        @if (!empty($officialReceipt) && $payment->status->value === 'successful')
                            <a href="{{ route('rent.receipt', $officialReceipt->uuid) }}" class="btn btn-primary haven-btn-press text-xs py-2 shrink-0">
                                Official Receipt #{{ $officialReceipt->receipt_number }} &rarr;
                            </a>
                        @endif
                        <a href="{{ route('rent.schedule', $payableModel->lease->uuid) }}" class="btn btn-primary haven-btn-press text-xs py-2 shrink-0">
                            View Rent Schedule &rarr;
                        </a>
                    @elseif ($payableModel instanceof \App\Domains\Lease\Models\Lease)
                        <a href="{{ route('leases.show', $payableModel->uuid) }}" class="btn btn-primary haven-btn-press text-xs py-2 shrink-0">
                            View Lease Contract &rarr;
                        </a>
                    @endif
                    <a href="{{ route('payments.checkout') }}" class="btn haven-btn-press text-xs py-2 shrink-0">
                        &larr; {{ __('Back to Checkout') }}
                    </a>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 space-y-6">
            @if (session('status'))
                <div class="haven-card-muted bg-[var(--accent-soft)] border-[var(--accent)]/25 p-4 text-sm text-[var(--accent)] font-semibold haven-fade">
                    {{ session('status') }}
                </div>
            @endif
            @if ($errors->any())
                <div role="alert" class="haven-card-muted border-rose-500/25 bg-rose-500/10 p-4 text-sm text-rose-700 dark:text-rose-300 font-medium haven-fade">
                    {{ $errors->first() }}
                </div>
            @endif

            @php
                $effectiveExpiry = ($activeHold?->hold_expires_at ?? $payment->reservation_expires_at);
                $expiryIso = $effectiveExpiry?->toIso8601String();
                $initialPaymentSecs = $effectiveExpiry ? max(0, (int) now()->diffInSeconds($effectiveExpiry, false)) : 0;
                $isPendingPayment = in_array($payment->status->value, ['pending', 'processing'], true);
                $checkoutRetryUrl = $payment->payable
                    ? route('payments.checkout', ['payable_type' => get_class($payment->payable), 'payable_id' => $payment->payable->getKey()])
                    : route('payments.checkout');
            @endphp

            @if ($isPendingPayment)
                <div
                    id="payment-hold-status-card"
                    class="haven-card haven-reveal p-5 space-y-3"
                    x-data="{
                        expiresAtMs: @js($expiryIso ? (\Carbon\Carbon::parse($expiryIso)->getTimestamp() * 1000) : null),
                        secondsLeft: {{ $initialPaymentSecs }},
                        expired: @js((bool) ($isHoldExpired ?? false) || ($expiryIso && $initialPaymentSecs <= 0)),
                        timerId: null,
                        init() {
                            if (this.expiresAtMs && !this.expired) {
                                this.sync();
                                this.timerId = setInterval(() => this.sync(), 1000);
                            }
                        },
                        sync() {
                            if (!this.expiresAtMs) return;
                            const rem = Math.max(0, Math.floor((this.expiresAtMs - Date.now()) / 1000));
                            this.secondsLeft = rem;
                            if (rem <= 0) {
                                this.expired = true;
                                if (this.timerId) { clearInterval(this.timerId); this.timerId = null; }
                            }
                        },
                        formatted() {
                            const m = String(Math.floor(this.secondsLeft / 60)).padStart(2, '0');
                            const s = String(this.secondsLeft % 60).padStart(2, '0');
                            return m + ':' + s;
                        }
                    }"
                    :class="expired ? 'border-amber-500/35 bg-amber-500/10' : 'border-[var(--accent)]/30 bg-[var(--accent-soft)]/35'"
                >
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-xs font-bold uppercase tracking-wider text-[var(--accent)]" x-show="!expired">
                                    {{ __('Checkout Reservation Hold Active') }}
                                </span>
                                <span class="text-xs font-bold uppercase tracking-wider text-amber-700 dark:text-amber-300" x-show="expired" x-cloak>
                                    {{ __('Checkout Hold Expired — Inventory Released') }}
                                </span>
                                @if (!empty($activeHold))
                                    <span class="haven-pill-neutral font-mono text-[11px]">
                                        {{ $activeHold->hold_code }}
                                    </span>
                                @endif
                            </div>
                            <p class="text-xs text-[var(--muted)]" x-show="!expired">
                                {{ __('Complete payment before the reservation timer expires so the held inventory stays protected for you.') }}
                            </p>
                            <p class="text-xs text-amber-700 dark:text-amber-300" x-show="expired" x-cloak>
                                {{ __('The 15-minute checkout hold has expired. Return to checkout to verify live availability before paying.') }}
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2.5">
                            <template x-if="!expired && expiresAtMs">
                                <div class="rounded-2xl bg-[#0e2238] text-white px-4 py-2 text-center min-w-[92px] border border-white/10">
                                    <div class="text-[10px] uppercase tracking-wider text-white/65">{{ __('Remaining') }}</div>
                                    <div id="payment-show-countdown" class="font-mono text-base font-bold text-[#ff8e66]" x-text="formatted()"></div>
                                </div>
                            </template>
                            <a href="{{ $checkoutRetryUrl }}" x-show="expired" x-cloak class="btn btn-primary haven-btn-press text-xs py-2">
                                {{ __('Check Availability Again') }} &rarr;
                            </a>
                            <form action="{{ route('payments.cancel', $payment->uuid) }}" method="POST" x-show="!expired">
                                @csrf
                                <button type="submit" class="rounded-full border border-[var(--line)] bg-[var(--surface)] hover:bg-rose-500/10 hover:text-rose-600 px-4 py-2 text-xs font-semibold text-[var(--ink)] transition cursor-pointer haven-btn-press">
                                    {{ __('Cancel Checkout & Release Hold') }}
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            @endif

            @if ($payment->allocation_status && $payment->allocation_status->value === 'reconciliation_required')
                <div class="haven-card-muted haven-reveal p-5 text-sm text-[var(--ink)] space-y-2">
                    <div class="font-semibold flex items-center gap-2">
                        <svg class="h-5 w-5 text-[var(--accent)] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                        </svg>
                        {{ __('Payment Held as Unapplied Customer Funds (Reconciliation Required)') }}
                    </div>
                    <p class="text-xs leading-relaxed text-[var(--muted)]">
                        {{ $payment->reconciliation_notes ?? __('This payment was confirmed as successfully received from the external provider after the 30-minute purchase reservation expired, and the remaining contractual purchase balance was already consumed. To prevent over-allocation, funds are safely preserved as an unapplied customer liability (Ledger Account 2040) awaiting administrative settlement or refund.') }}
                    </p>
                    <div class="pt-1 flex flex-wrap items-center gap-3">
                        <span class="haven-pill-neutral text-xs">
                            {{ __('Unapplied Balance:') }} <strong class="tabular-nums">ETB {{ number_format($payment->unapplied_amount_etb, 2) }}</strong>
                        </span>
                        <span class="haven-pill text-xs">
                            {{ __('Liability:') }} <strong>Ledger Account 2040</strong>
                        </span>
                    </div>
                </div>
            @endif

            {{-- Summary Card --}}
            <div class="haven-card haven-reveal overflow-hidden">
                <div class="border-b border-[var(--line)] p-6 flex flex-wrap justify-between items-center gap-4">
                    <div>
                        <span class="text-xs font-semibold text-[var(--muted)]">{{ __('Payment Status') }}</span>
                        @php
                            $statusClasses = match ($payment->status->value) {
                                'successful' => 'bg-[var(--accent-soft)] text-[var(--accent)]',
                                'processing', 'pending' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300',
                                default => 'bg-rose-500/15 text-rose-700 dark:text-rose-300',
                            };
                        @endphp
                        <div class="mt-1.5 flex flex-wrap items-center gap-2">
                            <span class="inline-flex rounded-full px-3 py-1 text-xs font-bold uppercase tracking-wider {{ $statusClasses }}">
                                {{ $payment->status->value }}
                            </span>
                            @if ($payment->allocation_status)
                                <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold tracking-wide {{ $payment->allocation_status->value === 'allocated' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : ($payment->allocation_status->value === 'reconciliation_required' ? 'bg-amber-500/15 text-amber-700 dark:text-amber-300' : 'bg-[var(--surface-2)] text-[var(--muted)]') }}">
                                    {{ $payment->allocation_status->label() }}
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="sm:text-right">
                        <div class="text-xs text-[var(--muted)]">{{ __('Total Charged') }}</div>
                        <div class="text-2xl font-bold text-[var(--ink)] font-mono tabular-nums">
                            ETB {{ number_format($payment->total_amount_etb, 2) }}
                        </div>
                    </div>
                </div>

                <div class="p-6 grid grid-cols-1 md:grid-cols-2 gap-6 text-sm">
                    <div>
                        <h4 class="text-xs font-semibold text-[var(--muted)]">{{ __('Transaction Information') }}</h4>
                        <dl class="mt-3 space-y-2">
                            <div class="flex justify-between gap-2">
                                <dt class="text-[var(--muted)]">{{ __('Payment Purpose') }}:</dt>
                                <dd class="font-medium text-[var(--ink)] capitalize text-right">{{ str_replace('_', ' ', $payment->payment_type->value) }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-[var(--muted)]">{{ __('Payment Method') }}:</dt>
                                <dd class="font-medium text-[var(--ink)] capitalize text-right">{{ $payment->payment_method->label() }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-[var(--muted)]">{{ __('Initiated At') }}:</dt>
                                <dd class="font-mono text-[var(--ink)] text-right">{{ $payment->created_at->format('M d, Y H:i:s') }}</dd>
                            </div>
                            @if ($payment->confirmed_at)
                                <div class="flex justify-between gap-2">
                                    <dt class="text-[var(--muted)]">{{ __('Confirmed At') }}:</dt>
                                    <dd class="font-mono text-[var(--accent)] font-semibold text-right">{{ $payment->confirmed_at->format('M d, Y H:i:s') }}</dd>
                                </div>
                            @endif
                        </dl>
                    </div>

                    <div>
                        <h4 class="text-xs font-semibold text-[var(--muted)]">{{ __('Financial Breakdown') }}</h4>
                        <dl class="mt-3 space-y-2">
                            <div class="flex justify-between gap-2">
                                <dt class="text-[var(--muted)]">{{ __('Principal Subtotal') }}:</dt>
                                <dd class="font-mono text-[var(--ink)] tabular-nums">ETB {{ number_format($payment->principal_amount_etb, 2) }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-[var(--muted)]">{{ __('Customer Fees') }}:</dt>
                                <dd class="font-mono text-[var(--ink)] tabular-nums">ETB {{ number_format($payment->fee_amount_etb, 2) }}</dd>
                            </div>
                            <div class="flex justify-between gap-2">
                                <dt class="text-[var(--muted)]">{{ __('VAT / Taxes') }}:</dt>
                                <dd class="font-mono text-[var(--ink)] tabular-nums">ETB {{ number_format($payment->tax_amount_etb, 2) }}</dd>
                            </div>
                        </dl>
                    </div>
                </div>

                {{-- Digital Payment Provider / Sandbox Gateway Handoff for Pending Digital Methods --}}
                @if (in_array($payment->status->value, ['pending', 'processing'], true) && !empty($gatewayPrompt['is_digital']))
                    <div class="border-t border-[var(--line)] bg-[var(--surface-2)] p-6 space-y-4">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <span class="haven-pill uppercase tracking-wider text-[11px]">
                                    {{ $gatewayPrompt['provider_label'] }}
                                </span>
                                <h3 class="text-base font-bold text-[var(--ink)] mt-2.5 font-display">
                                    {{ __('Complete Digital Payment') }}
                                </h3>
                                <p class="text-xs text-[var(--muted)] mt-1 leading-relaxed">
                                    {{ $gatewayPrompt['instructions'] }}
                                </p>
                            </div>
                            <div class="text-left sm:text-right text-xs">
                                <div class="text-[var(--muted)] font-semibold">{{ __('Reference') }}</div>
                                <div class="font-mono font-semibold text-[var(--ink)] mt-0.5">{{ $payment->reference_code }}</div>
                                @if ($payment->provider_transaction_reference)
                                    <div class="font-mono text-[11px] text-[var(--muted)]">{{ $payment->provider_transaction_reference }}</div>
                                @endif
                            </div>
                        </div>

                        @if ($gatewayPrompt['provider_enabled'] && $gatewayPrompt['action_url'])
                            <div class="pt-1 flex flex-wrap items-center gap-3">
                                <a href="{{ $gatewayPrompt['action_url'] }}" target="_blank" rel="noopener noreferrer" class="btn btn-primary haven-btn-press">
                                    {{ __('Continue to Provider Checkout') }} &rarr;
                                </a>
                            </div>
                        @elseif ($gatewayPrompt['provider_enabled'])
                            <div class="haven-card p-4 text-xs text-[var(--muted)] space-y-1.5">
                                <div class="font-semibold text-[var(--ink)]">
                                    {{ __('Awaiting Gateway Authorization') }}
                                </div>
                                <p>{{ $gatewayPrompt['instructions'] }}</p>
                            </div>
                        @elseif ($gatewayPrompt['is_sandbox_eligible'])
                            <div class="haven-card p-4 sm:p-5 space-y-3">
                                <div class="text-xs font-semibold text-[var(--ink)]">
                                    {{ __('Local Sandbox Gateway Ready') }}
                                </div>
                                <p class="text-xs text-[var(--muted)] leading-relaxed">
                                    {{ __('Live provider API credentials are disabled in this environment. Submitting below dispatches a real HMAC-signed webhook callback through the platform settlement and double-entry ledger pipeline.') }}
                                </p>
                                <div class="flex flex-wrap items-center gap-3 pt-1">
                                    <form action="{{ route('payments.sandbox_complete', $payment->uuid) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="outcome" value="success">
                                        <button type="submit" @if($isHoldExpired ?? false) disabled @endif class="btn btn-primary haven-btn-press disabled:opacity-45 disabled:cursor-not-allowed text-xs cursor-pointer">
                                            {{ __('Authorize & Complete Payment') }} &rarr;
                                        </button>
                                    </form>
                                    <form action="{{ route('payments.sandbox_complete', $payment->uuid) }}" method="POST">
                                        @csrf
                                        <input type="hidden" name="outcome" value="failed">
                                        <button type="submit" class="rounded-full border border-rose-500/30 bg-[var(--surface)] hover:bg-rose-500/10 px-5 py-2.5 text-xs font-semibold text-rose-700 dark:text-rose-300 transition cursor-pointer haven-btn-press">
                                            {{ __('Simulate Payment Failure') }}
                                        </button>
                                    </form>
                                </div>
                            </div>
                        @endif
                    </div>
                @endif

                {{-- Bank Slip Upload Form if Bank Transfer & Pending --}}
                @if ($payment->payment_method->value === 'bank_transfer')
                    <div class="border-t border-[var(--line)] bg-[var(--surface-2)] p-6">
                        <h3 class="text-sm font-bold text-[var(--ink)] mb-3">
                            {{ __('Bank Deposit Slip Submission') }}
                        </h3>

                        {{-- Settlement Account Guidelines --}}
                        <div class="mb-4 haven-card p-4">
                            <div class="flex flex-wrap items-center justify-between gap-2 mb-2.5">
                                <div class="text-xs font-semibold text-[var(--muted)]">
                                    {{ __('Designated Settlement Bank Accounts') }}
                                </div>
                                @if (auth()->user()?->hasRole('super_admin') || auth()->user()?->hasRole('platform_admin') || auth()->user()?->hasRole('finance_officer') || auth()->user()?->hasRole('finance_manager'))
                                    <a href="{{ route('admin.payments.accounts.index') }}" class="text-[11px] font-semibold text-[var(--accent)] hover:underline">
                                        {{ __('Manage Accounts') }}
                                    </a>
                                @endif
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                                @forelse ($escrowBankAccounts ?? [] as $escrowAccount)
                                    <div class="p-3.5 haven-card-muted {{ $escrowAccount->is_primary ? 'border-[var(--accent)]/40' : '' }}">
                                        <div class="flex flex-wrap items-center justify-between gap-1.5">
                                            <div class="font-semibold text-[var(--ink)]">{{ $escrowAccount->bank_name }}</div>
                                            @if ($escrowAccount->is_primary)
                                                <span class="haven-pill text-[10px]">{{ __('Primary') }}</span>
                                            @endif
                                        </div>
                                        <div class="font-mono text-[var(--muted)] mt-1">
                                            {{ __('Account:') }} <span class="font-semibold text-[var(--ink)]">{{ $escrowAccount->account_number }}</span>
                                        </div>
                                        <div class="text-[11px] text-[var(--muted)]">{{ $escrowAccount->account_name }}</div>
                                        @if ($escrowAccount->branch_name || $escrowAccount->swift_code)
                                            <div class="text-[11px] text-[var(--muted)] mt-0.5">
                                                @if ($escrowAccount->branch_name)
                                                    {{ __('Branch:') }} {{ $escrowAccount->branch_name }}
                                                @endif
                                                @if ($escrowAccount->swift_code)
                                                    <span class="ml-1 font-mono">({{ $escrowAccount->swift_code }})</span>
                                                @endif
                                            </div>
                                        @endif
                                    </div>
                                @empty
                                    <div class="sm:col-span-2 p-3 haven-card-muted border-dashed text-[var(--muted)]">
                                        {{ __('No designated settlement bank accounts are currently active. Contact Finance Support for instructions.') }}
                                    </div>
                                @endforelse
                            </div>
                        </div>

                        @if ($payment->bankTransferProof)
                            @php
                                $proof = $payment->bankTransferProof;
                                $isProofRejected = $proof->verification_status === \App\Domains\Payment\Enums\BankTransferVerificationStatus::Rejected;
                                $isProofVerified = $proof->verification_status === \App\Domains\Payment\Enums\BankTransferVerificationStatus::Verified;
                            @endphp
                            <div class="mt-4 haven-card p-4 space-y-3 {{ $isProofRejected ? 'border-rose-500/30 bg-rose-500/5' : ($isProofVerified ? 'border-[var(--accent)]/35 bg-[var(--accent-soft)]/30' : '') }}">
                                <div class="flex flex-wrap justify-between items-center gap-2">
                                    <div>
                                        <div class="text-xs text-[var(--muted)]">{{ __('Slip Status') }}:</div>
                                        <div class="font-semibold text-[var(--ink)]">
                                            {{ $proof->verification_status->label() }}
                                        </div>
                                    </div>
                                    <div class="sm:text-right">
                                        <div class="text-xs text-[var(--muted)]">{{ __('Bank Reference') }}:</div>
                                        <div class="font-mono font-semibold text-[var(--accent)]">{{ $proof->transfer_reference }}</div>
                                    </div>
                                </div>
                                @if ($proof->rejection_reason)
                                    <div class="rounded-xl bg-rose-500/10 border border-rose-500/25 p-3 text-xs text-rose-700 dark:text-rose-300">
                                        <span class="font-semibold">{{ __('Rejection Reason:') }}</span> {{ $proof->rejection_reason }}
                                    </div>
                                @endif
                                @if ($proof->proof_file_path)
                                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1 text-xs">
                                        <span class="text-[var(--muted)]">
                                            {{ __('Submitted:') }} {{ $proof->created_at?->format('M d, Y H:i') }}
                                        </span>
                                        <a href="{{ route('admin.payments.slips.file', $proof->uuid) }}" target="_blank" rel="noopener" class="font-semibold text-[var(--accent)] hover:underline">
                                            {{ __('View Uploaded Slip') }}
                                        </a>
                                    </div>
                                @endif
                            </div>
                        @endif

                        @if (! $payment->bankTransferProof || $payment->bankTransferProof->verification_status === \App\Domains\Payment\Enums\BankTransferVerificationStatus::Rejected)
                            @php
                                $defaultBankName = old('bank_name')
                                    ?? $payment->bankTransferProof?->bank_name
                                    ?? ($escrowBankAccounts ?? collect())->first()?->bank_name
                                    ?? 'Commercial Bank of Ethiopia (CBE)';
                            @endphp
                            <form action="{{ route('payments.slip.submit', $payment->uuid) }}" method="POST" enctype="multipart/form-data" class="mt-4 space-y-4">
                                @csrf
                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                                    <div>
                                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Bank Name') }}</label>
                                        <input type="text" name="bank_name" value="{{ $defaultBankName }}" required class="haven-input text-sm">
                                    </div>
                                    <div>
                                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Transaction / Slip Reference') }}</label>
                                        <input type="text" name="transfer_reference" value="{{ old('transfer_reference') }}" placeholder="e.g. FT26019928374" required class="haven-input text-sm">
                                    </div>
                                </div>

                                <div>
                                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Attach Deposit Slip (Image or PDF, max 10MB)') }}</label>
                                    <input type="file" name="slip_file" accept="image/jpeg,image/png,image/webp,application/pdf" required class="mt-1 block w-full text-xs text-[var(--muted)] file:mr-4 file:py-2 file:px-4 file:rounded-full file:border-0 file:text-xs file:font-semibold file:bg-[var(--accent-soft)] file:text-[var(--accent)] hover:file:bg-[var(--accent)] hover:file:text-white transition">
                                </div>

                                <button type="submit" @if($isHoldExpired ?? false) disabled @endif class="btn btn-primary haven-btn-press disabled:opacity-45 disabled:cursor-not-allowed text-xs cursor-pointer">
                                    {{ $payment->bankTransferProof ? __('Resubmit Corrected Deposit Slip') : __('Submit Slip for Officer Verification') }}
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
