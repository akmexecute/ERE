<x-ere.dashboard-shell
    :title="($viewMode ?? 'checkout') === 'payouts' ? __('Host & Landlord Payout Console') : __('Secure Unified Checkout')"
    :subtitle="($viewMode ?? 'checkout') === 'payouts' ? __('Auditable financial waterfall, release schedules, and payout settlement.') : __('Unified Ethiopian payment engine supporting Telebirr, CBE Birr, Chapa cards, and bank transfers.')"
    activeWorkspace="finance"
    :activeNav="($viewMode ?? 'checkout') === 'payouts' ? 'payouts' : 'checkout'"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => ($viewMode ?? 'checkout') === 'payouts' ? __('Payout Console') : __('Checkout Engine')]
    ]"
>
    <x-slot:actions>
        <a href="{{ route('payments.checkout') }}" class="inline-flex items-center rounded-full px-5 py-2 text-xs font-semibold transition {{ ($viewMode ?? 'checkout') === 'checkout' ? 'bg-[var(--ink)] text-[var(--bg)]' : 'bg-[var(--surface)] border border-[var(--line)] text-[var(--ink)] hover:bg-[var(--surface-2)]' }}">
            {{ __('Checkout') }}
        </a>
        <a href="{{ route('payments.payouts') }}" class="inline-flex items-center rounded-full px-5 py-2 text-xs font-semibold transition {{ ($viewMode ?? 'checkout') === 'payouts' ? 'bg-[var(--ink)] text-[var(--bg)]' : 'bg-[var(--surface)] border border-[var(--line)] text-[var(--ink)] hover:bg-[var(--surface-2)]' }}">
            {{ __('Payout Console') }}
        </a>
        @if(auth()->user()?->hasPermission('payouts.policy.manage') || auth()->user()?->hasRole('super_admin'))
            <a href="{{ route('admin.settings.financial_security') }}" class="inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-xs font-semibold bg-[var(--surface)] border border-[var(--line)] text-[var(--accent)] hover:bg-[var(--accent-soft)] transition">
                <x-ere.icon name="shield-check" />
                <span>{{ __('Security Policy') }}</span>
            </a>
        @endif
    </x-slot:actions>

    <div class="space-y-8">
            @if (session('status'))
                <div class="p-5 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/20 text-sm text-[var(--accent)] font-semibold haven-fade">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" id="payment-error-alert" class="p-5 rounded-2xl border border-rose-200 dark:border-rose-800/40 bg-rose-50 dark:bg-rose-950/30 text-sm text-rose-800 dark:text-rose-200 font-medium haven-fade">
                    {{ $errors->first() }}
                </div>
            @endif

            @if (($viewMode ?? 'checkout') === 'checkout')
                {{-- CHECKOUT WORKFLOW --}}
                @php
                    $holdExpiresIso = $activeHold?->hold_expires_at?->toIso8601String();
                    $holdInitialSeconds = $activeHold?->hold_expires_at
                        ? max(0, (int) now()->diffInSeconds($activeHold->hold_expires_at, false))
                        : 0;
                    $holdIsTemporary = (bool) ($activeHold?->hold_status?->isTemporary() ?? false);
                @endphp
                <div class="grid grid-cols-1 gap-8 lg:grid-cols-12" x-data="{
                    paymentMethod: @js(in_array((string) request()->query('preferred_method', 'telebirr'), ['telebirr', 'cbe_birr', 'card', 'bank_transfer'], true) ? (string) request()->query('preferred_method', 'telebirr') : 'telebirr'),
                    customAmount: '{{ number_format((float) ($serverPricing['total_amount_etb'] ?? 0.0), 2, '.', '') }}',
                    notes: '',
                    idempotencyKey: '{{ (string) \Illuminate\Support\Str::uuid() }}',
                    isSubmitting: false,
                    holdHasExpiry: @js($holdIsTemporary && !empty($holdExpiresIso)),
                    holdExpiresAtMs: @js($holdExpiresIso ? (\Carbon\Carbon::parse($holdExpiresIso)->getTimestamp() * 1000) : null),
                    holdSecondsRemaining: {{ $holdInitialSeconds }},
                    isHoldExpired: @js((bool) ($isHoldExpired ?? false) || ($holdIsTemporary && !empty($holdExpiresIso) && $holdInitialSeconds <= 0)),
                    hasHoldConflict: @js(!empty($holdError)),
                    holdTimerId: null,
                    init() {
                        if (this.holdHasExpiry && this.holdExpiresAtMs && !this.isHoldExpired) {
                            this.syncCountdown();
                            this.holdTimerId = setInterval(() => this.syncCountdown(), 1000);
                        }
                    },
                    syncCountdown() {
                        if (!this.holdExpiresAtMs) return;
                        const remaining = Math.max(0, Math.floor((this.holdExpiresAtMs - Date.now()) / 1000));
                        this.holdSecondsRemaining = remaining;
                        if (remaining <= 0) {
                            this.isHoldExpired = true;
                            if (this.holdTimerId) {
                                clearInterval(this.holdTimerId);
                                this.holdTimerId = null;
                            }
                        }
                    },
                    formattedHoldTime() {
                        const mins = String(Math.floor(this.holdSecondsRemaining / 60)).padStart(2, '0');
                        const secs = String(this.holdSecondsRemaining % 60).padStart(2, '0');
                        return mins + ':' + secs;
                    },
                    refreshIdempotencyKey() {
                        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
                            this.idempotencyKey = window.crypto.randomUUID();
                        } else {
                            this.idempotencyKey = 'idemp-' + Date.now() + '-' + Math.random().toString(36).slice(2, 10);
                        }
                    }
                }"
                x-init="$watch('paymentMethod', () => refreshIdempotencyKey()); $watch('customAmount', () => refreshIdempotencyKey());"
                @pageshow.window="isSubmitting = false; refreshIdempotencyKey()">
                    {{-- Left column: Payable & Payment Selection --}}
                    <div class="lg:col-span-7 space-y-6">
                        @if ($payable && (!empty($holdError) || ($activeHold ?? null)))
                            <div
                                id="checkout-hold-banner"
                                class="rounded-2xl border p-5 space-y-3"
                                :class="(hasHoldConflict || isHoldExpired) ? 'border-amber-300 dark:border-amber-700 bg-amber-50 dark:bg-amber-950/30 text-amber-950 dark:text-amber-100' : 'border-[var(--accent)]/25 bg-[var(--accent-soft)] text-[var(--ink)]'"
                            >
                                @if (!empty($holdError))
                                    <div role="alert" id="hold-conflict-alert" class="flex flex-wrap items-start justify-between gap-4">
                                        <div class="space-y-1">
                                            <div class="text-xs font-bold uppercase tracking-wider text-rose-800 dark:text-rose-300">
                                                {{ ($isHoldExpired ?? false) ? __('Checkout Hold Expired') : __('Inventory Unavailable') }}
                                            </div>
                                            <p class="text-sm font-medium text-[var(--ink)]">{{ $holdError }}</p>
                                            <p class="text-xs text-[var(--muted)]">{{ __('Refresh availability before initiating another payment attempt.') }}</p>
                                        </div>
                                        <button type="button" onclick="window.location.reload()" class="btn btn-primary haven-btn-press text-xs cursor-pointer shrink-0">
                                            {{ __('Check Availability Again') }}
                                        </button>
                                    </div>
                                @elseif ($activeHold)
                                    <template x-if="isHoldExpired">
                                        <div role="alert" id="hold-expired-alert" class="flex flex-wrap items-center justify-between gap-4">
                                            <div class="space-y-1">
                                                <div class="text-xs font-bold uppercase tracking-wider text-amber-900 dark:text-amber-300">
                                                    {{ __('Hold Window Expired — Released') }}
                                                </div>
                                                <p class="text-xs text-amber-900 dark:text-amber-200">
                                                    {{ __('Your temporary reservation window elapsed. Re-check availability before submitting payment.') }}
                                                </p>
                                            </div>
                                            <button type="button" onclick="window.location.reload()" class="btn btn-primary haven-btn-press text-xs cursor-pointer shrink-0">
                                                {{ __('Check Availability Again') }}
                                            </button>
                                        </div>
                                    </template>

                                    <template x-if="!isHoldExpired">
                                        <div class="flex flex-wrap items-center justify-between gap-4">
                                            <div class="space-y-1">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <span class="haven-pill">
                                                        {{ $activeHold->hold_status->label() }}
                                                    </span>
                                                    <span class="text-[11px] font-mono text-[var(--muted)]">{{ $activeHold->hold_code }}</span>
                                                    <span class="text-[11px] text-[var(--muted)]">{{ $activeHold->transaction_type->label() }}</span>
                                                </div>
                                                <p class="text-xs text-[var(--ink)]">
                                                    @if ($activeHold->hold_status->isTemporary())
                                                        {{ __('This inventory item is temporarily locked exclusively for your checkout.') }}
                                                    @elseif ($activeHold->end_date)
                                                        {{ __('Active confirmed occupancy reserved through') }} <strong>{{ $activeHold->end_date->format('M d, Y') }}</strong>.
                                                    @else
                                                        {{ __('Confirmed reservation lock active under your contract.') }}
                                                    @endif
                                                </p>
                                            </div>

                                            <div class="flex flex-wrap items-center gap-3">
                                                @if ($holdIsTemporary && $holdExpiresIso)
                                                    <div class="rounded-2xl bg-[#0e2238] text-white px-4 py-2 text-center min-w-[96px] border border-white/10">
                                                        <div class="text-[10px] uppercase tracking-wider text-white/65">{{ __('Expires In') }}</div>
                                                        <div id="checkout-hold-countdown" class="font-mono text-lg font-bold text-[#ff8e66]" x-text="formattedHoldTime()"></div>
                                                    </div>
                                                    <form action="{{ route('payments.checkout.cancel') }}" method="POST">
                                                        @csrf
                                                        <input type="hidden" name="payable_type" value="{{ get_class($payable) }}">
                                                        <input type="hidden" name="payable_id" value="{{ $payable->id }}">
                                                        <button type="submit" class="btn haven-btn-press text-xs cursor-pointer">
                                                            {{ __('Cancel Checkout & Release Hold') }}
                                                        </button>
                                                    </form>
                                                @endif
                                            </div>
                                        </div>
                                    </template>
                                @endif
                            </div>
                        @endif
                        @if ($purchaseDetails)
                            {{-- Property Purchase Banner --}}
                            <div class="haven-card haven-reveal p-6 sm:p-8 space-y-5">
                                <div class="flex flex-wrap items-start justify-between gap-4">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="haven-pill">
                                                {{ __('Property / Land Acquisition') }}
                                            </span>
                                            @if (!empty($purchaseDetails['deal_type']))
                                                <span class="text-xs text-[var(--muted)] font-medium">({{ $purchaseDetails['deal_type'] }})</span>
                                            @endif
                                            @if (!empty($purchaseDetails['is_fully_paid']))
                                                <span class="haven-pill">
                                                    {{ __('Fully Settled') }}
                                                </span>
                                            @endif
                                        </div>
                                        <h3 class="mt-3 text-xl font-semibold text-[var(--ink)] font-display">
                                            {{ $purchaseDetails['property_title'] }}
                                        </h3>
                                        <p class="text-xs text-[var(--muted)] mt-1">
                                            {{ __('Agreement Code:') }} <span class="font-mono font-semibold text-[var(--ink)]">{{ $purchaseDetails['offer_code'] }}</span>
                                        </p>
                                    </div>
                                    <div class="sm:text-right">
                                        <div class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('Agreed Price') }}</div>
                                        <div class="text-xl font-semibold text-[var(--ink)] font-display mt-0.5 tabular-nums">
                                            ETB {{ number_format($purchaseDetails['agreed_price_etb'], 2) }}
                                        </div>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-[var(--line)] pt-5">
                                    <div class="haven-card-muted p-4">
                                        <div class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('Confirmed Paid') }}</div>
                                        <div class="text-base font-semibold text-[var(--accent)] font-mono mt-1 tabular-nums">
                                            ETB {{ number_format($purchaseDetails['total_paid_etb'], 2) }}
                                        </div>
                                    </div>
                                    <div class="haven-card-muted p-4">
                                        <div class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('Remaining Balance') }}</div>
                                        <div class="text-base font-semibold text-amber-700 dark:text-amber-400 font-mono mt-1 tabular-nums">
                                            ETB {{ number_format($purchaseDetails['remaining_balance_etb'], 2) }}
                                        </div>
                                    </div>
                                </div>

                                @if ($payable instanceof \App\Domains\Offer\Models\PropertyOffer || $payable instanceof \App\Domains\Developer\Models\DeveloperSalesContract || $payable instanceof \App\Domains\Developer\Models\ContractInstallment)
                                    <div class="haven-card-muted p-5 space-y-2">
                                        <label for="customAmount" class="block text-xs font-semibold text-[var(--ink)] uppercase tracking-wider">
                                            {{ __('Installment / Payment Amount (ETB)') }}
                                        </label>
                                        <div class="flex rounded-full bg-[var(--surface)] border border-[var(--line)] overflow-hidden">
                                            <span class="inline-flex items-center bg-[var(--surface-2)] px-4 text-xs text-[var(--muted)] font-semibold border-r border-[var(--line)]">
                                                ETB
                                            </span>
                                            <input type="number" id="customAmount" name="custom_amount_display" x-model="customAmount" min="1" step="0.01" class="block w-full border-0 bg-transparent px-4 py-3 text-sm font-mono font-semibold text-[var(--ink)] focus:ring-0">
                                        </div>
                                        <p class="text-[11px] text-[var(--muted)]">{{ __('Specify deposit, milestone installment, or full remaining balance.') }}</p>
                                    </div>
                                @endif

                                <div class="haven-card-muted p-4 text-xs text-[var(--ink)] flex items-center gap-2.5">
                                    <x-ere.icon name="info" class="text-[var(--accent)]" />
                                    <span>{{ __('Notice: Financial settlement records funds on the ledger. Legal title deed transfer remains separate under civil registration.') }}</span>
                                </div>
                            </div>
                        @endif

                        {{-- Payment Method Selection Card --}}
                        <div class="haven-card haven-reveal p-6 sm:p-8 space-y-5">
                            <div class="flex flex-wrap items-start justify-between gap-2 border-b border-[var(--line)] pb-3">
                                <div>
                                    <h2 class="text-lg font-semibold text-[var(--ink)] font-display">
                                        {{ __('Select Payment Method') }}
                                    </h2>
                                    <p class="mt-1 text-xs text-[var(--muted)]">
                                        {{ __('All digital transactions are encrypted, idempotent, and authenticated via provider webhooks.') }}
                                    </p>
                                </div>
                                @if ($user?->hasRole('super_admin') || $user?->hasRole('platform_admin') || $user?->hasRole('finance_manager') || $user?->hasRole('finance_officer') || $user?->hasPermission('payouts.policy.manage'))
                                    <a href="{{ route('admin.payments.gateways.index') }}" class="text-[11px] font-semibold text-[var(--accent)] hover:text-[var(--ink)] underline underline-offset-2 shrink-0 transition">
                                        {{ __('Configure Payment APIs') }}
                                    </a>
                                @endif
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                {{-- Telebirr --}}
                                <label class="relative flex cursor-pointer rounded-2xl border p-4 transition-all focus:outline-none"
                                       :class="paymentMethod === 'telebirr' ? 'border-[var(--accent)] bg-[var(--surface)] ring-2 ring-[var(--accent)]/20 shadow-xs' : 'border-[var(--line)] bg-[var(--surface-2)] hover:bg-[var(--surface)]'">
                                    <input type="radio" name="payment_method" value="telebirr" x-model="paymentMethod" class="sr-only">
                                    <div class="flex w-full items-center justify-between gap-2">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#0e2238] text-[#ff8e66] font-bold text-xs font-display shrink-0 border border-white/10">
                                                TB
                                            </div>
                                            <div>
                                                <div class="text-sm font-semibold text-[var(--ink)]">{{ __('Telebirr') }}</div>
                                                <div class="text-xs text-[var(--muted)]">{{ __('Ethio Telecom SuperApp') }}</div>
                                            </div>
                                        </div>
                                        @if (! empty($gatewayStatuses['telebirr']))
                                            <span class="haven-pill text-[10px] shrink-0">{{ __('Live') }}</span>
                                        @endif
                                    </div>
                                </label>

                                {{-- CBE Birr --}}
                                <label class="relative flex cursor-pointer rounded-2xl border p-4 transition-all focus:outline-none"
                                       :class="paymentMethod === 'cbe_birr' ? 'border-[var(--accent)] bg-[var(--surface)] ring-2 ring-[var(--accent)]/20 shadow-xs' : 'border-[var(--line)] bg-[var(--surface-2)] hover:bg-[var(--surface)]'">
                                    <input type="radio" name="payment_method" value="cbe_birr" x-model="paymentMethod" class="sr-only">
                                    <div class="flex w-full items-center justify-between gap-2">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[var(--accent)] text-white font-bold text-xs font-display shrink-0">
                                                CBE
                                            </div>
                                            <div>
                                                <div class="text-sm font-semibold text-[var(--ink)]">{{ __('CBE Birr') }}</div>
                                                <div class="text-xs text-[var(--muted)]">{{ __('Commercial Bank *847#') }}</div>
                                            </div>
                                        </div>
                                        @if (! empty($gatewayStatuses['cbe_birr']))
                                            <span class="haven-pill text-[10px] shrink-0">{{ __('Live') }}</span>
                                        @endif
                                    </div>
                                </label>

                                {{-- Card Payments (Visa / Mastercard via Chapa) --}}
                                <label class="relative flex cursor-pointer rounded-2xl border p-4 transition-all focus:outline-none"
                                       :class="paymentMethod === 'card' ? 'border-[var(--accent)] bg-[var(--surface)] ring-2 ring-[var(--accent)]/20 shadow-xs' : 'border-[var(--line)] bg-[var(--surface-2)] hover:bg-[var(--surface)]'">
                                    <input type="radio" name="payment_method" value="card" x-model="paymentMethod" class="sr-only">
                                    <div class="flex w-full items-center justify-between gap-2">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] font-bold text-xs font-display shrink-0">
                                                CARD
                                            </div>
                                            <div>
                                                <div class="text-sm font-semibold text-[var(--ink)]">{{ __('Visa / Mastercard') }}</div>
                                                <div class="text-xs text-[var(--muted)]">{{ __('Debit & Credit Cards (Chapa)') }}</div>
                                            </div>
                                        </div>
                                        @if (! empty($gatewayStatuses['chapa']))
                                            <span class="haven-pill text-[10px] shrink-0">{{ __('Live') }}</span>
                                        @endif
                                    </div>
                                </label>

                                {{-- Bank Transfer --}}
                                <label class="relative flex cursor-pointer rounded-2xl border p-4 transition-all focus:outline-none"
                                       :class="paymentMethod === 'bank_transfer' ? 'border-[var(--accent)] bg-[var(--surface)] ring-2 ring-[var(--accent)]/20 shadow-xs' : 'border-[var(--line)] bg-[var(--surface-2)] hover:bg-[var(--surface)]'">
                                    <input type="radio" name="payment_method" value="bank_transfer" x-model="paymentMethod" class="sr-only">
                                    <div class="flex w-full items-center justify-between">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)] font-bold text-xs font-display shrink-0">
                                                SLIP
                                            </div>
                                            <div>
                                                <div class="text-sm font-semibold text-[var(--ink)]">{{ __('Bank Deposit / Slip') }}</div>
                                                <div class="text-xs text-[var(--muted)]">{{ __('CBE / Awash Transfer') }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </label>
                            </div>

                            {{-- Bank Transfer Instructions Panel --}}
                            <div x-show="paymentMethod === 'bank_transfer'" x-cloak class="haven-card-muted haven-fade mt-6 p-5 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <h4 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">
                                        {{ __('Official Escrow Bank Accounts') }}
                                    </h4>
                                    @if ($user?->hasRole('super_admin') || $user?->hasRole('platform_admin') || $user?->hasRole('finance_officer') || $user?->hasRole('finance_manager') || $user?->hasPermission('payment.reconcile') || $user?->hasPermission('payouts.approve'))
                                        <a href="{{ route('admin.payments.accounts.index') }}" class="text-[11px] font-semibold text-[var(--accent)] hover:text-[var(--ink)] underline underline-offset-2 transition">
                                            {{ __('Manage Escrow Accounts') }}
                                        </a>
                                    @endif
                                </div>
                                <div class="space-y-2.5 text-xs text-[var(--ink)] font-mono">
                                    @forelse ($escrowBankAccounts ?? [] as $escrowAccount)
                                        <div class="rounded-2xl bg-[var(--surface)] p-3.5 border {{ $escrowAccount->is_primary ? 'border-[var(--accent)]/40 ring-1 ring-[var(--accent)]/15' : 'border-[var(--line)]' }} space-y-1.5">
                                            <div class="flex flex-wrap justify-between items-center gap-2">
                                                <div>
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <span class="font-semibold text-[var(--ink)]">{{ $escrowAccount->bank_name }}</span>
                                                        @if ($escrowAccount->is_primary)
                                                            <span class="haven-pill font-sans text-[10px]">
                                                                {{ __('Primary Escrow') }}
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="text-[var(--muted)] mt-0.5">
                                                        {{ __('A/C:') }} <span class="font-semibold text-[var(--ink)]">{{ $escrowAccount->account_number }}</span>
                                                        <span>({{ $escrowAccount->account_name }})</span>
                                                    </div>
                                                </div>
                                                <div class="flex flex-wrap items-center gap-1.5 font-sans">
                                                    @if ($escrowAccount->branch_name)
                                                        <span class="haven-pill-neutral text-[10px]">
                                                            {{ $escrowAccount->branch_name }}
                                                        </span>
                                                    @endif
                                                    @if ($escrowAccount->swift_code)
                                                        <span class="haven-pill-neutral font-mono text-[10px]">
                                                            SWIFT: {{ $escrowAccount->swift_code }}
                                                        </span>
                                                    @endif
                                                </div>
                                            </div>
                                            @if ($escrowAccount->instructions)
                                                <p class="font-sans text-[11px] text-[var(--muted)] leading-relaxed">
                                                    {{ $escrowAccount->instructions }}
                                                </p>
                                            @endif
                                        </div>
                                    @empty
                                        <div class="rounded-2xl bg-[var(--surface)] p-4 border border-dashed border-[var(--line-strong)] font-sans text-xs text-[var(--muted)]">
                                            {{ __('No official escrow bank accounts are currently active. Please choose another payment method or contact the Finance Desk.') }}
                                        </div>
                                    @endforelse
                                </div>
                                <p class="text-[11px] text-[var(--muted)] leading-relaxed font-normal">
                                    {{ __('Important: Upload your stamped bank deposit receipt after initiating the transfer. Funds are verified before contract status is confirmed.') }}
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Right column: Authoritative Server Breakdown & Action --}}
                    <div class="lg:col-span-5">
                        <div class="rounded-[24px] border border-white/10 bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173454] text-white p-6 sm:p-8 shadow-xl sticky top-6 space-y-6">
                            <div class="border-b border-white/10 pb-4">
                                <span class="text-xs font-semibold text-[#ff8e66] uppercase tracking-wider block">{{ __('Payment Intent') }}</span>
                                <h2 class="text-xl font-semibold font-display text-white mt-1">
                                    {{ __('Payment Summary') }}
                                </h2>
                                <p class="text-xs text-white/65 mt-0.5">
                                    {{ __('Authoritative backend calculated breakdown in ETB.') }}
                                </p>
                            </div>

                            @if ($serverPricing)
                                <div class="space-y-3.5 text-xs text-white/80 border-b border-white/10 pb-5">
                                    <div class="flex justify-between">
                                        <span>{{ __('Base Principal') }}</span>
                                        <span class="font-mono font-semibold text-white text-sm tabular-nums">
                                            ETB {{ number_format($serverPricing['principal_amount_etb'], 2) }}
                                        </span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>{{ __('Service / Processing Fees') }}</span>
                                        <span class="font-mono font-medium text-white/80 tabular-nums">
                                            ETB {{ number_format($serverPricing['fee_amount_etb'], 2) }}
                                        </span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>{{ __('Applicable Tax / VAT (15%)') }}</span>
                                        <span class="font-mono font-medium text-white/80 tabular-nums">
                                            ETB {{ number_format($serverPricing['tax_amount_etb'], 2) }}
                                        </span>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-baseline justify-between gap-2 pt-1">
                                    <span class="text-sm font-semibold uppercase tracking-wider text-white/65">{{ __('Total Due') }}</span>
                                    <span class="text-3xl font-semibold text-[#ff8e66] font-display tabular-nums">
                                        ETB {{ number_format($serverPricing['total_amount_etb'], 2) }}
                                    </span>
                                </div>

                                @if ($errors->any())
                                    <div class="rounded-2xl border border-rose-400/40 bg-rose-950/60 p-3.5 text-xs text-rose-100 font-medium">
                                        {{ $errors->first() }}
                                    </div>
                                @endif

                                @if (($purchaseDetails['is_fully_paid'] ?? false) || (float) ($serverPricing['total_amount_etb'] ?? 0) <= 0)
                                    <div class="rounded-2xl border border-[#f15a24]/30 bg-white/10 p-4 text-xs text-[#ff8e66] space-y-3">
                                        <div class="font-semibold">{{ __('This payment obligation is already settled in full.') }}</div>
                                        @if ($payable instanceof \App\Domains\RentalFinancial\Models\RentSchedule && $payable->lease)
                                            <a href="{{ route('rent.schedule', $payable->lease->uuid) }}" class="inline-flex w-full items-center justify-center rounded-full bg-[#f15a24] hover:bg-[#d94d1a] py-3 text-xs font-semibold text-white transition">
                                                {{ __('View Rent Schedule & Receipts') }} &rarr;
                                            </a>
                                        @endif
                                    </div>
                                @else
                                    {{-- Initiation Form --}}
                                    <form action="{{ route('payments.initiate') }}" method="POST" class="pt-2" @submit="isSubmitting = true">
                                        @csrf
                                        <input type="hidden" name="payable_type" value="{{ get_class($payable) }}">
                                        <input type="hidden" name="payable_id" value="{{ $payable->id }}">
                                        <input type="hidden" name="payment_method" :value="paymentMethod">
                                        <input type="hidden" name="idempotency_key" :value="idempotencyKey">
                                        <input type="hidden" name="custom_amount_etb" :value="customAmount">

                                        <button type="submit"
                                                :disabled="isSubmitting || isHoldExpired || hasHoldConflict"
                                                class="w-full rounded-full bg-[#f15a24] hover:bg-[#d94d1a] py-4 text-sm font-bold text-white shadow-lg transition-all focus:outline-none disabled:opacity-50 disabled:cursor-not-allowed haven-btn-press cursor-pointer">
                                            <span x-show="!isSubmitting && !isHoldExpired && !hasHoldConflict">{{ __('Proceed with Payment') }} &rarr;</span>
                                            <span x-show="isSubmitting && !isHoldExpired" x-cloak>{{ __('Securing Payment Intent...') }}</span>
                                            <span x-show="isHoldExpired || hasHoldConflict" x-cloak>{{ __('Hold Expired / Unavailable') }}</span>
                                        </button>
                                    </form>
                                @endif
                            @else
                                <div class="rounded-2xl border border-dashed border-white/20 p-8 text-center text-xs text-white/70">
                                    {{ __('No active payable transaction selected. Select a booking, reservation, lease schedule, or property purchase agreement to checkout.') }}
                                </div>
                            @endif
                        </div>
                    </div>
                </div>

            @else
                {{-- HOST PAYOUT CONSOLE --}}
                <div class="space-y-8">
                    {{-- Waterfall KPI Metrics Cards --}}
                    <div class="haven-stagger grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="haven-card-hover p-6 space-y-1">
                            <div class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('Gross Booking Revenue') }}</div>
                            <div class="mt-2 text-2xl font-semibold text-[var(--ink)] font-display tabular-nums">
                                ETB {{ number_format($summary['gross_revenue_etb'] ?? 0.0, 2) }}
                            </div>
                            <div class="text-[11px] text-[var(--muted)] font-medium">{{ __('100% of guest accommodation charges') }}</div>
                        </div>

                        <div class="haven-card-hover p-6 space-y-1">
                            <div class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('Platform Deductions') }}</div>
                            <div class="mt-2 text-2xl font-semibold text-rose-600 dark:text-rose-400 font-display tabular-nums">
                                -ETB {{ number_format($summary['platform_deductions_etb'] ?? 0.0, 2) }}
                            </div>
                            <div class="text-[11px] text-[var(--muted)] font-medium">{{ __('Host commission & service deductions') }}</div>
                        </div>

                        <div class="haven-card-hover p-6 space-y-1">
                            <div class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('Authorized Adjustments') }}</div>
                            <div class="mt-2 text-2xl font-semibold {{ ($summary['adjustments_amount_etb'] ?? 0) >= 0 ? 'text-[var(--ink)]' : 'text-amber-600 dark:text-amber-400' }} font-display tabular-nums">
                                {{ ($summary['adjustments_amount_etb'] ?? 0) >= 0 ? '+' : '' }}ETB {{ number_format($summary['adjustments_amount_etb'] ?? 0.0, 2) }}
                            </div>
                            <div class="text-[11px] text-[var(--muted)] font-medium">{{ __('Dispute deductions / damage credits') }}</div>
                        </div>

                        <div class="rounded-[24px] border border-white/10 bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173454] text-white p-6 space-y-1">
                            <div class="text-xs font-semibold uppercase tracking-wider text-white/65">{{ __('Net Host Payable') }}</div>
                            <div class="mt-2 text-2xl font-semibold text-[#ff8e66] font-display tabular-nums">
                                ETB {{ number_format($summary['net_payable_etb'] ?? 0.0, 2) }}
                            </div>
                            <div class="text-[11px] text-white/65 font-medium">{{ __('Decimal-safe reconciled payout liability') }}</div>
                        </div>
                    </div>

                    @php
                        $destinationsList = $destinations ?? collect();
                        $verifiedOwnDest = $host?->payoutDestinations?->firstWhere('is_verified', true);
                        $hasDestinationErrors = $errors->hasAny(['host_id', 'channel', 'institution_name', 'account_holder_name', 'account_number', 'branch_name', 'swift_code']);
                    @endphp

                    @if ($host && $verifiedOwnDest)
                        <div class="haven-card haven-reveal p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="flex items-center gap-3.5">
                                <div class="h-11 w-11 rounded-2xl bg-[#0e2238] text-[#ff8e66] flex items-center justify-center shrink-0 border border-white/10">
                                    <x-ere.icon name="landmark" />
                                </div>
                                <div>
                                    <div class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('Verified Payout Destination') }}</div>
                                    <div class="text-sm font-semibold text-[var(--ink)] mt-0.5">
                                        {{ $verifiedOwnDest->institution_name }} &bull; <span class="font-mono text-[var(--muted)]">{{ $verifiedOwnDest->account_number_masked }}</span>
                                    </div>
                                </div>
                            </div>
                            <span class="haven-pill inline-flex items-center gap-1">
                                <x-ere.icon name="check" />
                                <span>{{ __('Active Settlement Account') }}</span>
                            </span>
                        </div>
                    @endif

                    {{-- Payout Destinations Management & Finance Verification Workbench --}}
                    @php
                        $statusCounts = $destStatusCounts ?? [
                            'all' => $destinationsList->count(),
                            'pending' => $destinationsList->where('status', 'pending')->count(),
                            'verified' => $destinationsList->filter(fn ($d) => (bool) $d->is_verified)->count(),
                            'rejected' => $destinationsList->where('status', 'rejected')->count(),
                        ];
                        $pendingDestCount = (int) ($statusCounts['pending'] ?? 0);
                        $verifiedDestCount = (int) ($statusCounts['verified'] ?? 0);
                        $rejectedDestCount = (int) ($statusCounts['rejected'] ?? 0);
                        $allDestCount = (int) ($statusCounts['all'] ?? 0);
                        $currentDestStatus = $activeDestStatus ?? 'all';
                        $currentDestSearch = $destSearch ?? '';
                        $isPaginatedDest = $destinationsList instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
                        $hasAnyDestinations = $allDestCount > 0;
                    @endphp
                    <div
                        class="haven-card haven-reveal p-5 sm:p-6 space-y-4"
                        x-data="{
                            showAddDestination: {{ ($hasDestinationErrors || ! $hasAnyDestinations) ? 'true' : 'false' }},
                            queueOpen: true
                        }"
                    >
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <div class="flex flex-wrap items-center gap-2">
                                    <h3 class="text-base font-semibold text-[var(--ink)] font-display">
                                        {{ __('Payout Destinations & Account Verification') }}
                                    </h3>
                                    @if ($pendingDestCount > 0)
                                        <span class="rounded-full bg-amber-100 dark:bg-amber-950/50 px-2.5 py-0.5 text-[11px] font-semibold text-amber-900 dark:text-amber-300">
                                            {{ $pendingDestCount }} {{ __('Pending') }}
                                        </span>
                                    @endif
                                </div>
                                <p class="text-xs text-[var(--muted)] mt-0.5">
                                    {{ __('Fast paginated verification queue (up to 4 per page in a 2×2 grid). Compare account holder & audited number against host KYC.') }}
                                </p>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if ($hasAnyDestinations)
                                    <button
                                        type="button"
                                        @click="queueOpen = !queueOpen"
                                        class="btn haven-btn-press px-3.5 py-2 text-xs cursor-pointer"
                                    >
                                        <span x-text="queueOpen ? 'Collapse Queue' : 'Show Queue ({{ $allDestCount }})'">Collapse Queue</span>
                                    </button>
                                @endif
                                <button
                                    type="button"
                                    @click="showAddDestination = !showAddDestination"
                                    class="btn btn-primary haven-btn-press px-4 py-2 text-xs cursor-pointer"
                                >
                                    <span x-text="showAddDestination ? 'Close Form' : '+ Add Payout Account'">+ Add Payout Account</span>
                                </button>
                            </div>
                        </div>

                        <form
                            x-show="showAddDestination"
                            x-cloak
                            action="{{ route('payments.payouts.destinations.store') }}"
                            method="POST"
                            class="haven-card-muted haven-fade p-5 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4 text-xs"
                        >
                            @csrf
                            @if (($isStaffAuthorized ?? false) && ($hostsList ?? collect())->isNotEmpty())
                                <div>
                                    <label class="block font-semibold text-[var(--ink)] mb-1.5">{{ __('Host Account') }}</label>
                                    <select name="host_id" class="haven-select text-xs" required>
                                        <option value="">Select Host...</option>
                                        @foreach ($hostsList as $hostItem)
                                            <option value="{{ $hostItem->id }}" @selected((int) old('host_id', request('host_id')) === (int) $hostItem->id)>
                                                {{ $hostItem->display_name }} (Host #{{ $hostItem->id }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            @elseif ($host)
                                <input type="hidden" name="host_id" value="{{ $host->id }}">
                            @endif

                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1.5">{{ __('Payout Channel') }}</label>
                                <select name="channel" class="haven-select text-xs" required>
                                    <option value="bank_account" @selected(old('channel') === 'bank_account')>Bank Account (CBE / Awash / Dashen)</option>
                                    <option value="telebirr" @selected(old('channel') === 'telebirr')>Telebirr Wallet</option>
                                    <option value="cbe_birr" @selected(old('channel') === 'cbe_birr')>CBE Birr</option>
                                </select>
                            </div>

                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1.5">{{ __('Institution / Provider Name') }}</label>
                                <input type="text" name="institution_name" value="{{ old('institution_name', 'Commercial Bank of Ethiopia') }}" placeholder="e.g. Commercial Bank of Ethiopia or Telebirr" class="haven-input text-xs" required>
                            </div>

                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1.5">{{ __('Account Holder Name') }}</label>
                                <input type="text" name="account_holder_name" value="{{ old('account_holder_name') }}" placeholder="Legal name on bank / wallet account" class="haven-input text-xs" required>
                            </div>

                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1.5">{{ __('Account / Phone Number') }}</label>
                                <input type="text" name="account_number" value="{{ old('account_number') }}" placeholder="e.g. 1000293847561 or +2519..." class="haven-input font-mono text-xs" required>
                            </div>

                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1.5">{{ __('Branch / SWIFT (Optional)') }}</label>
                                <input type="text" name="branch_name" value="{{ old('branch_name') }}" placeholder="e.g. Bole Branch" class="haven-input text-xs">
                            </div>

                            <div class="sm:col-span-2 lg:col-span-3 flex flex-wrap items-center justify-between gap-3 pt-1">
                                <label class="inline-flex items-center gap-2 text-xs text-[var(--ink)] font-medium cursor-pointer">
                                    <input type="checkbox" name="is_primary" value="1" checked class="rounded border-[var(--line)] accent-[var(--accent)] text-[var(--accent)] focus:ring-[var(--accent)]">
                                    <span>{{ __('Set as primary payout settlement account') }}</span>
                                </label>
                                <button type="submit" class="btn btn-primary haven-btn-press text-xs cursor-pointer">
                                    {{ __('Save Payout Destination') }}
                                </button>
                            </div>
                        </form>

                        @if ($hasAnyDestinations)
                            <div x-show="queueOpen" class="space-y-3">
                                {{-- Server-Side Status Tabs & Query Search --}}
                                <div class="flex flex-wrap items-center justify-between gap-3 border-y border-[var(--line)] py-2.5">
                                    <div class="flex flex-wrap items-center gap-1.5 text-xs">
                                        @php
                                            $tabBaseQuery = request()->except(['dest_page', 'dest_status']);
                                        @endphp
                                        <a
                                            href="{{ route('payments.payouts', array_merge($tabBaseQuery, ['dest_status' => 'pending'])) }}"
                                            class="rounded-full px-3 py-1 font-semibold transition {{ $currentDestStatus === 'pending' ? 'bg-[var(--ink)] text-[var(--bg)]' : 'bg-[var(--surface-2)] text-[var(--ink)] hover:bg-[var(--line)]' }}"
                                        >
                                            Pending ({{ $pendingDestCount }})
                                        </a>
                                        <a
                                            href="{{ route('payments.payouts', array_merge($tabBaseQuery, ['dest_status' => 'verified'])) }}"
                                            class="rounded-full px-3 py-1 font-semibold transition {{ $currentDestStatus === 'verified' ? 'bg-[var(--accent)] text-white' : 'bg-[var(--surface-2)] text-[var(--ink)] hover:bg-[var(--line)]' }}"
                                        >
                                            Verified ({{ $verifiedDestCount }})
                                        </a>
                                        <a
                                            href="{{ route('payments.payouts', array_merge($tabBaseQuery, ['dest_status' => 'rejected'])) }}"
                                            class="rounded-full px-3 py-1 font-semibold transition {{ $currentDestStatus === 'rejected' ? 'bg-rose-700 text-white' : 'bg-[var(--surface-2)] text-[var(--ink)] hover:bg-[var(--line)]' }}"
                                        >
                                            Rejected ({{ $rejectedDestCount }})
                                        </a>
                                        <a
                                            href="{{ route('payments.payouts', array_merge($tabBaseQuery, ['dest_status' => 'all'])) }}"
                                            class="rounded-full px-3 py-1 font-semibold transition {{ $currentDestStatus === 'all' ? 'bg-[var(--ink)] text-[var(--bg)]' : 'bg-[var(--surface-2)] text-[var(--ink)] hover:bg-[var(--line)]' }}"
                                        >
                                            All ({{ $allDestCount }})
                                        </a>
                                    </div>

                                    <form action="{{ route('payments.payouts') }}" method="GET" class="flex flex-wrap items-center gap-1.5">
                                        <input type="hidden" name="dest_status" value="{{ $currentDestStatus }}">
                                        @if (request()->filled('host_id'))
                                            <input type="hidden" name="host_id" value="{{ request('host_id') }}">
                                        @endif
                                        @if (request()->filled('page'))
                                            <input type="hidden" name="page" value="{{ request('page') }}">
                                        @endif
                                        <input
                                            type="search"
                                            name="dest_q"
                                            value="{{ $currentDestSearch }}"
                                            placeholder="Search host, holder, bank, or last 4..."
                                            class="haven-input w-48 sm:w-56 py-1.5 px-3 text-xs"
                                            aria-label="Search payout destinations"
                                        >
                                        <button type="submit" class="btn btn-primary haven-btn-press px-3 py-1.5 text-xs cursor-pointer">
                                            Find
                                        </button>
                                        @if ($currentDestSearch !== '')
                                            <a
                                                href="{{ route('payments.payouts', array_merge(request()->except(['dest_q', 'dest_page']), ['dest_status' => $currentDestStatus])) }}"
                                                class="btn haven-btn-press px-2.5 py-1.5 text-xs"
                                            >
                                                Clear
                                            </a>
                                        @endif
                                    </form>
                                </div>

                                @if ($destinationsList->isNotEmpty())
                                    <div class="haven-stagger grid grid-cols-1 md:grid-cols-2 gap-3">
                                        @foreach ($destinationsList as $dest)
                                            @php
                                                $hostUser = $dest->host?->user;
                                                $kycLevel = (int) ($hostUser?->verification_level ?? 0);
                                                $kycName = $hostUser?->name ?? $dest->host?->display_name ?? 'Unknown';
                                                $kycPhone = $hostUser?->phone ?? 'N/A';
                                                $nameMatches = $kycName !== 'Unknown'
                                                    && (
                                                        str_contains(mb_strtolower((string) $dest->account_holder_name), mb_strtolower((string) $kycName))
                                                        || str_contains(mb_strtolower((string) $kycName), mb_strtolower((string) $dest->account_holder_name))
                                                    );
                                                $destBorderBg = $dest->is_verified
                                                    ? 'border-[var(--accent)]/25 bg-[var(--accent-soft)]/35'
                                                    : ($dest->status === 'rejected'
                                                        ? 'border-rose-200 dark:border-rose-800/40 bg-rose-50/70 dark:bg-rose-950/20'
                                                        : 'border-amber-200 dark:border-amber-800/40 bg-amber-50/70 dark:bg-amber-950/20');
                                            @endphp
                                            <div
                                                x-data="{
                                                    rejectOpen: false,
                                                    revealing: false,
                                                    revealedNumber: null,
                                                    revealError: null,
                                                    hideTimer: null,
                                                    async toggleReveal() {
                                                        if (this.revealedNumber) {
                                                            this.revealedNumber = null;
                                                            if (this.hideTimer) clearTimeout(this.hideTimer);
                                                            return;
                                                        }
                                                        this.revealing = true;
                                                        this.revealError = null;
                                                        try {
                                                            const res = await fetch('{{ route('payments.payouts.destinations.reveal', $dest->uuid) }}', {
                                                                method: 'POST',
                                                                headers: {
                                                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content || '{{ csrf_token() }}',
                                                                    'Accept': 'application/json',
                                                                    'Content-Type': 'application/json'
                                                                },
                                                                body: '{}'
                                                            });
                                                            const data = await res.json();
                                                            if (!res.ok || !data.success) {
                                                                this.revealError = data.message || 'Could not unmask account number.';
                                                            } else {
                                                                this.revealedNumber = data.account_number;
                                                                if (this.hideTimer) clearTimeout(this.hideTimer);
                                                                this.hideTimer = setTimeout(() => { this.revealedNumber = null; }, 60000);
                                                            }
                                                        } catch (e) {
                                                            this.revealError = 'Network error unmasking account number.';
                                                        } finally {
                                                            this.revealing = false;
                                                        }
                                                    }
                                                }"
                                                class="rounded-2xl border p-4 space-y-2.5 {{ $destBorderBg }}"
                                            >
                                            <div class="flex flex-wrap items-start justify-between gap-3">
                                                <div class="space-y-1.5 min-w-0 flex-1">
                                                    <div class="flex flex-wrap items-center gap-2">
                                                        <span class="text-xs font-semibold text-[var(--ink)]">{{ $dest->institution_name }}</span>
                                                        <span class="haven-pill-neutral text-[10px] uppercase">
                                                            {{ str_replace('_', ' ', $dest->channel) }}
                                                        </span>
                                                        @if ($dest->is_primary)
                                                            <span class="rounded-full bg-[#0e2238] px-2 py-0.5 text-[10px] font-semibold text-white">Primary</span>
                                                        @endif
                                                        @if ($dest->is_verified)
                                                            <span class="haven-pill inline-flex items-center gap-1 text-[10px]"><x-ere.icon name="check" /> Verified</span>
                                                        @elseif ($dest->status === 'rejected')
                                                            <span class="rounded-full bg-rose-100 dark:bg-rose-950/50 px-2.5 py-0.5 text-[10px] font-semibold text-rose-800 dark:text-rose-300">Rejected</span>
                                                        @else
                                                            <span class="rounded-full bg-amber-100 dark:bg-amber-950/50 px-2.5 py-0.5 text-[10px] font-semibold text-amber-900 dark:text-amber-300">Pending Review</span>
                                                        @endif
                                                    </div>

                                                    <div class="flex flex-wrap items-center gap-2 text-xs">
                                                        <span class="font-mono font-semibold text-[var(--ink)]" x-text="revealedNumber ? revealedNumber : '{{ $dest->account_number_masked }}'">
                                                            {{ $dest->account_number_masked }}
                                                        </span>
                                                        <span x-show="revealedNumber" x-cloak class="rounded-full bg-[#0e2238] px-2 py-0.5 text-[10px] font-semibold text-[#ff8e66]">
                                                            Audited Reveal (auto-hides)
                                                        </span>
                                                        @if ($canVerifyDestinations ?? false)
                                                            <button
                                                                type="button"
                                                                @click="toggleReveal()"
                                                                :disabled="revealing"
                                                                class="rounded-full border border-[var(--line)] bg-[var(--surface)] hover:bg-[var(--surface-2)] px-2.5 py-0.5 text-[11px] font-semibold text-[var(--ink)] transition cursor-pointer"
                                                            >
                                                                <span x-text="revealing ? 'Checking...' : (revealedNumber ? 'Hide Number' : 'Reveal Account Number')">Reveal Account Number</span>
                                                            </button>
                                                        @endif
                                                    </div>

                                                    <div x-show="revealError" x-cloak class="text-[11px] text-rose-700 dark:text-rose-400 font-medium" x-text="revealError"></div>

                                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-[11px] text-[var(--muted)]">
                                                        <span>Holder: <strong class="text-[var(--ink)]">{{ $dest->account_holder_name }}</strong></span>
                                                        @if ($dest->branch_name)
                                                            <span>&bull; Branch: {{ $dest->branch_name }}</span>
                                                        @endif
                                                        @if ($isStaffAuthorized ?? false)
                                                            <span>&bull; Host KYC: <strong class="text-[var(--ink)]">{{ $kycName }}</strong> ({{ $kycPhone }} &middot; Lvl {{ $kycLevel }})</span>
                                                            @if ($nameMatches)
                                                                <span class="haven-pill text-[10px]">Name Match</span>
                                                            @else
                                                                <span class="rounded-full bg-amber-100 dark:bg-amber-950/50 px-2 py-0.5 text-[10px] font-semibold text-amber-800 dark:text-amber-300">Verify Name Diff</span>
                                                            @endif
                                                        @endif
                                                    </div>

                                                    @if ($dest->status === 'rejected' && $dest->rejection_reason)
                                                        <div class="rounded-xl bg-[var(--surface)] border border-rose-200 dark:border-rose-800/40 px-3 py-1.5 text-[11px] text-rose-800 dark:text-rose-300">
                                                            <strong>Rejection Reason:</strong> {{ $dest->rejection_reason }}
                                                        </div>
                                                    @endif
                                                </div>

                                                @if ($canVerifyDestinations ?? false)
                                                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                                                        @if (! $dest->is_verified)
                                                            <form action="{{ route('payments.payouts.destinations.verify', $dest->uuid) }}" method="POST">
                                                                @csrf
                                                                <button type="submit" class="btn btn-primary haven-btn-press inline-flex items-center gap-1 px-3.5 py-1.5 text-xs cursor-pointer">
                                                                    <x-ere.icon name="check" /> Verify &amp; Link
                                                                </button>
                                                            </form>
                                                        @endif
                                                        @if ($dest->status !== 'rejected')
                                                            <button
                                                                type="button"
                                                                @click="rejectOpen = !rejectOpen"
                                                                class="rounded-full border border-rose-200 dark:border-rose-800/40 bg-[var(--surface)] hover:bg-rose-50 dark:hover:bg-rose-950/30 px-3 py-1.5 text-xs font-semibold text-rose-700 dark:text-rose-300 transition cursor-pointer"
                                                            >
                                                                Reject
                                                            </button>
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>

                                            @if ($canVerifyDestinations ?? false)
                                                <form
                                                    x-show="rejectOpen"
                                                    x-cloak
                                                    action="{{ route('payments.payouts.destinations.reject', $dest->uuid) }}"
                                                    method="POST"
                                                    class="pt-2 border-t border-[var(--line)] flex flex-wrap items-center gap-2 text-xs"
                                                >
                                                    @csrf
                                                    <input
                                                        type="text"
                                                        name="reason"
                                                        required
                                                        maxlength="500"
                                                        placeholder="Enter rejection reason (e.g. Holder name does not match Fayda KYC or invalid account number)"
                                                        class="haven-input flex-1 min-w-[220px] py-1.5 px-3 text-xs"
                                                    >
                                                    <button type="submit" class="rounded-full bg-rose-600 hover:bg-rose-700 px-3.5 py-1.5 text-xs font-semibold text-white transition cursor-pointer">
                                                        Confirm Reject
                                                    </button>
                                                    <button type="button" @click="rejectOpen = false" class="btn haven-btn-press px-3 py-1.5 text-xs cursor-pointer">
                                                        Cancel
                                                    </button>
                                                </form>
                                            @endif
                                            </div>
                                        @endforeach
                                    </div>

                                    @if ($isPaginatedDest && ($destinationsList->hasPages() || $destinationsList->total() > 0))
                                        <div class="flex flex-wrap items-center justify-between gap-3 pt-2 border-t border-[var(--line)] text-xs text-[var(--muted)]">
                                            <span>
                                                Showing <strong class="text-[var(--ink)]">{{ $destinationsList->firstItem() }}</strong>&ndash;<strong class="text-[var(--ink)]">{{ $destinationsList->lastItem() }}</strong>
                                                of <strong class="text-[var(--ink)]">{{ $destinationsList->total() }}</strong> accounts
                                                (Page <strong class="text-[var(--ink)]">{{ $destinationsList->currentPage() }}</strong> of {{ $destinationsList->lastPage() }})
                                            </span>
                                            @if ($destinationsList->hasPages())
                                                <div class="flex flex-wrap items-center gap-1.5">
                                                    @if ($destinationsList->onFirstPage())
                                                        <span class="rounded-full border border-[var(--line)] px-3 py-1 text-[var(--muted)]/60 cursor-not-allowed">&larr; Prev</span>
                                                    @else
                                                        <a href="{{ $destinationsList->previousPageUrl() }}" class="rounded-full border border-[var(--line)] bg-[var(--surface)] hover:bg-[var(--surface-2)] px-3 py-1 font-semibold text-[var(--ink)] transition">&larr; Prev</a>
                                                    @endif

                                                    @for ($p = max(1, $destinationsList->currentPage() - 2); $p <= min($destinationsList->lastPage(), $destinationsList->currentPage() + 2); $p++)
                                                        <a
                                                            href="{{ $destinationsList->url($p) }}"
                                                            class="rounded-full px-3 py-1 font-semibold transition {{ $p === $destinationsList->currentPage() ? 'bg-[var(--ink)] text-[var(--bg)]' : 'border border-[var(--line)] bg-[var(--surface)] hover:bg-[var(--surface-2)] text-[var(--ink)]' }}"
                                                        >
                                                            {{ $p }}
                                                        </a>
                                                    @endfor

                                                    @if ($destinationsList->hasMorePages())
                                                        <a href="{{ $destinationsList->nextPageUrl() }}" class="rounded-full border border-[var(--line)] bg-[var(--surface)] hover:bg-[var(--surface-2)] px-3 py-1 font-semibold text-[var(--ink)] transition">Next &rarr;</a>
                                                    @else
                                                        <span class="rounded-full border border-[var(--line)] px-3 py-1 text-[var(--muted)]/60 cursor-not-allowed">Next &rarr;</span>
                                                    @endif
                                                </div>
                                            @endif
                                        </div>
                                    @endif
                                @else
                                    <div class="rounded-2xl border border-dashed border-[var(--line-strong)] bg-[var(--surface-2)] p-4 text-xs text-[var(--muted)]">
                                        {{ __('No payout destinations match the selected tab or search query.') }}
                                    </div>
                                @endif
                            </div>
                        @else
                            <div class="rounded-2xl border border-dashed border-amber-300 dark:border-amber-700 bg-amber-50/70 dark:bg-amber-950/20 p-4 text-xs text-amber-900 dark:text-amber-200">
                                {{ __('No payout destination account is configured yet. Add a Bank Account, Telebirr, or CBE Birr account above and verify it to enable payout submissions.') }}
                            </div>
                        @endif
                    </div>

                    {{-- Host Payout Schedules Table --}}
                    <div class="haven-table-wrap haven-reveal">
                        <div class="border-b border-[var(--line)] p-6 flex justify-between items-center">
                            <div>
                                <h3 class="text-lg font-semibold text-[var(--ink)] font-display">
                                    {{ __('Scheduled & Historical Payouts') }}
                                </h3>
                                <p class="text-xs text-[var(--muted)] mt-0.5">
                                    {{ __('Traceable to bookings, double-entry ledger entries, and provider transactions.') }}
                                </p>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs text-[var(--ink)]">
                                <thead class="bg-[var(--surface-2)] text-[10px] uppercase tracking-wider font-semibold text-[var(--muted)] border-b border-[var(--line)]">
                                    <tr>
                                        <th class="px-6 py-4">{{ __('Reference') }}</th>
                                        <th class="px-6 py-4">{{ __('Source Booking') }}</th>
                                        <th class="px-6 py-4">{{ __('Schedule') }}</th>
                                        <th class="px-6 py-4">{{ __('Release Date') }}</th>
                                        <th class="px-6 py-4 text-right">{{ __('Net Amount') }}</th>
                                        <th class="px-6 py-4 text-center">{{ __('Status') }}</th>
                                        <th class="px-6 py-4 text-right">{{ __('Actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-[var(--line)]">
                                    @forelse ($payouts as $payout)
                                        <tr class="hover:bg-[var(--surface-2)]/70 transition">
                                            <td class="px-6 py-4 font-mono text-xs font-semibold text-[var(--ink)]">
                                                <div>{{ $payout->payout_reference }}</div>
                                                @php
                                                    $payoutPolicy = $payout->getEffectiveApprovalPolicy();
                                                @endphp
                                                <div class="mt-1 flex items-center gap-1 font-sans text-[10px]">
                                                    @if ($payoutPolicy->value === 'two_person_approval')
                                                        <span class="haven-pill-neutral inline-flex items-center gap-1" title="{{ __('Governed by Two-Person Approval policy snapshot') }}">
                                                            <x-ere.icon name="users" /> {{ __('Two-Person') }}@if($payout->approval_policy_version)<span class="text-[var(--muted)] font-mono ml-0.5">v{{ $payout->approval_policy_version }}</span>@endif
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center gap-1 rounded-full bg-amber-50 dark:bg-amber-950/40 px-2 py-0.5 font-semibold text-amber-800 dark:text-amber-300" title="{{ __('Governed by Single-Authorized-User policy snapshot') }}">
                                                            <x-ere.icon name="user" /> {{ __('Single-User') }}@if($payout->approval_policy_version)<span class="text-amber-600 dark:text-amber-400 font-mono ml-0.5">v{{ $payout->approval_policy_version }}</span>@endif
                                                        </span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 text-xs font-mono font-medium">
                                                <div>{{ $payout->booking?->booking_code ?? 'Manual Payout' }}</div>
                                                @if (($isStaffAuthorized ?? false) && $payout->host)
                                                    <div class="font-sans text-[11px] text-[var(--muted)] mt-0.5">{{ $payout->host->display_name }}</div>
                                                @endif
                                                @if ($payout->destination && $payout->destination->is_verified)
                                                    <div class="font-sans text-[10px] text-[var(--accent)] mt-0.5 inline-flex items-center gap-1"><x-ere.icon name="check" /> {{ $payout->destination->institution_name }} ({{ $payout->destination->account_number_masked }})</div>
                                                @else
                                                    <div class="font-sans text-[10px] text-amber-700 dark:text-amber-400 font-semibold mt-0.5 inline-flex items-center gap-1"><x-ere.icon name="alert-triangle" /> Missing verified destination</div>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 text-xs capitalize font-medium">
                                                {{ str_replace('_', ' ', $payout->schedule_type->value) }}
                                            </td>
                                            <td class="px-6 py-4 text-xs font-medium text-[var(--muted)]">
                                                {{ $payout->scheduled_for?->format('M d, Y H:i') ?? 'Immediate' }}
                                            </td>
                                            <td class="px-6 py-4 text-right font-mono font-semibold text-[var(--ink)] text-sm tabular-nums">
                                                ETB {{ number_format($payout->net_payable_etb, 2) }}
                                            </td>
                                            <td class="px-6 py-4 text-center">
                                                @php
                                                    $statusClasses = match ($payout->status->value) {
                                                        'paid' => 'bg-[var(--accent-soft)] text-[var(--accent)]',
                                                        'approved' => 'bg-[var(--accent-soft)]/80 text-[var(--accent)]',
                                                        'awaiting_approval' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300',
                                                        'prepared' => 'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]',
                                                        'on_hold' => 'bg-orange-100 text-orange-800 dark:bg-orange-950/50 dark:text-orange-300',
                                                        'rejected', 'cancelled', 'failed' => 'bg-rose-100 text-rose-800 dark:bg-rose-950/50 dark:text-rose-300',
                                                        default => 'bg-[var(--surface-2)] text-[var(--muted)]',
                                                    };
                                                @endphp
                                                <span class="inline-flex rounded-full px-3 py-1 text-[11px] font-semibold {{ $statusClasses }}">
                                                    {{ ucfirst(str_replace('_', ' ', $payout->status->value)) }}
                                                </span>
                                                @if ($payout->rejection_reason)
                                                    <div class="mt-1 text-[10px] text-rose-600 dark:text-rose-400 font-medium max-w-xs truncate" title="{{ $payout->rejection_reason }}">
                                                        {{ $payout->rejection_reason }}
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4 text-right">
                                                <div class="flex items-center justify-end gap-1.5 flex-wrap">
                                                    @php
                                                        $currentUser = auth()->user();
                                                        $policy = $payout->getEffectiveApprovalPolicy();
                                                        $isInitiator = $currentUser && (int) $payout->initiated_by_user_id === (int) $currentUser->id;
                                                        $isHolder = $currentUser && (int) $payout->held_by_user_id === (int) $currentUser->id;
                                                        $canApprove = $currentUser && ($currentUser->hasPermission('payouts.approve') || $currentUser->hasRole('finance_manager') || $currentUser->hasRole('super_admin')) && (! $isInitiator || $policy->value === 'single_authorized_user');
                                                        $canProcess = $currentUser && ($currentUser->hasPermission('payouts.process') || $currentUser->hasRole('finance_manager') || $currentUser->hasRole('super_admin')) && (! $isInitiator || $policy->value === 'single_authorized_user');
                                                        $canRelease = $currentUser && ($currentUser->hasPermission('payouts.release') || $currentUser->hasRole('finance_manager') || $currentUser->hasRole('super_admin')) && (! $isHolder || $policy->value === 'single_authorized_user' || $currentUser->hasRole('super_admin'));
                                                        $canInitiate = $currentUser && ($currentUser->hasPermission('payouts.prepare') || $currentUser->hasPermission('payouts.submit') || $currentUser->hasRole('finance_officer') || $currentUser->hasRole('super_admin'));
                                                    @endphp

                                                    @if ($payout->status->value !== 'paid' && $payout->status->value !== 'cancelled')
                                                        @if ($payout->status->value === 'on_hold')
                                                            @if ($canRelease)
                                                                <form action="{{ route('payments.payouts.release', $payout->uuid) }}" method="POST">
                                                                    @csrf
                                                                    <button type="submit" class="rounded-full px-3 py-1 text-xs font-semibold text-[var(--accent)] bg-[var(--accent-soft)] hover:bg-[var(--accent)] hover:text-white transition cursor-pointer">
                                                                        {{ __('Release') }}
                                                                    </button>
                                                                </form>
                                                            @elseif ($isHolder && $policy->value === 'two_person_approval')
                                                                <span class="text-[11px] text-amber-600 dark:text-amber-400 font-semibold italic" title="{{ __('Independent review required to release under Two-Person policy.') }}">
                                                                    {{ __('Held by you') }}
                                                                </span>
                                                            @endif
                                                        @elseif ($payout->status->value === 'scheduled' || $payout->status->value === 'eligible')
                                                            @if ($canInitiate)
                                                                <form action="{{ route('payments.payouts.submit', $payout->uuid) }}" method="POST">
                                                                    @csrf
                                                                    <button type="submit" class="btn btn-primary haven-btn-press px-3 py-1 text-xs cursor-pointer">
                                                                        {{ __('Submit') }}
                                                                    </button>
                                                                </form>
                                                            @endif
                                                            <form action="{{ route('payments.payouts.hold', $payout->uuid) }}" method="POST" onsubmit="return confirm('Hold payout pending investigation?');">
                                                                @csrf
                                                                <input type="hidden" name="reason" value="Administrative or dispute review">
                                                                <button type="submit" class="rounded-full px-3 py-1 text-xs font-semibold text-amber-700 dark:text-amber-300 hover:bg-amber-50 dark:hover:bg-amber-950/30 transition cursor-pointer">
                                                                    {{ __('Hold') }}
                                                                </button>
                                                            </form>
                                                        @elseif ($payout->status->value === 'prepared')
                                                            <form action="{{ route('payments.payouts.submit', $payout->uuid) }}" method="POST">
                                                                @csrf
                                                                <button type="submit" class="rounded-full px-3 py-1 text-xs font-semibold text-[var(--accent)] bg-[var(--accent-soft)] hover:bg-[var(--accent)] hover:text-white transition cursor-pointer">
                                                                    {{ __('Submit for Approval') }}
                                                                </button>
                                                            </form>
                                                        @elseif ($payout->status->value === 'awaiting_approval')
                                                            @if ($canApprove)
                                                                <form action="{{ route('payments.payouts.approve', $payout->uuid) }}" method="POST">
                                                                    @csrf
                                                                    <button type="submit" class="btn btn-primary haven-btn-press px-3.5 py-1 text-xs cursor-pointer">
                                                                        {{ __('Approve') }}
                                                                    </button>
                                                                </form>
                                                                <form action="{{ route('payments.payouts.reject', $payout->uuid) }}" method="POST" onsubmit="var r = prompt('Reason for rejection:'); if(!r) return false; this.reason.value = r;">
                                                                    @csrf
                                                                    <input type="hidden" name="reason" value="">
                                                                    <button type="submit" class="rounded-full px-3 py-1 text-xs font-semibold text-rose-600 dark:text-rose-400 hover:bg-rose-50 dark:hover:bg-rose-950/30 transition cursor-pointer">
                                                                        {{ __('Reject') }}
                                                                    </button>
                                                                </form>
                                                            @elseif ($isInitiator && $policy->value === 'two_person_approval')
                                                                <span class="text-[11px] text-amber-600 dark:text-amber-400 font-semibold italic" title="{{ __('A separate manager must review and approve this payout.') }}">
                                                                    {{ __('Pending other manager') }}
                                                                </span>
                                                            @endif
                                                        @elseif ($payout->status->value === 'approved')
                                                            @if ($canProcess)
                                                                <form action="{{ route('payments.payouts.process', $payout->uuid) }}" method="POST" onsubmit="return confirm('Confirm settlement disbursement of ETB {{ number_format($payout->net_payable_etb, 2) }}?');">
                                                                    @csrf
                                                                    <button type="submit" class="btn btn-primary haven-btn-press px-4 py-1.5 text-xs cursor-pointer">
                                                                        {{ __('Disburse') }}
                                                                    </button>
                                                                </form>
                                                            @elseif ($isInitiator && $policy->value === 'two_person_approval')
                                                                <span class="text-[11px] text-amber-600 dark:text-amber-400 font-semibold italic" title="{{ __('A different user must process this payout under Two-Person Approval policy.') }}">
                                                                    {{ __('Pending other processor') }}
                                                                </span>
                                                            @endif
                                                        @endif
                                                    @else
                                                        <span class="text-xs text-[var(--muted)] font-semibold">{{ ucfirst($payout->status->value) }}</span>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="px-6 py-12 text-center text-xs text-[var(--muted)] font-medium">
                                                {{ __('No host payouts scheduled yet.') }}
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                        @if ($payouts->hasPages())
                            <div class="border-t border-[var(--line)] px-6 py-4 flex flex-wrap items-center justify-between gap-3 text-xs text-[var(--muted)]">
                                <span>
                                    Showing <strong class="text-[var(--ink)]">{{ $payouts->firstItem() }}</strong>&ndash;<strong class="text-[var(--ink)]">{{ $payouts->lastItem() }}</strong>
                                    of <strong class="text-[var(--ink)]">{{ $payouts->total() }}</strong> payouts
                                </span>
                                <div class="flex flex-wrap items-center gap-1.5">
                                    @if ($payouts->onFirstPage())
                                        <span class="rounded-full border border-[var(--line)] px-3 py-1 text-[var(--muted)]/60 cursor-not-allowed">&larr; Prev</span>
                                    @else
                                        <a href="{{ $payouts->previousPageUrl() }}" class="rounded-full border border-[var(--line)] bg-[var(--surface)] hover:bg-[var(--surface-2)] px-3 py-1 font-semibold text-[var(--ink)] transition">&larr; Prev</a>
                                    @endif
                                    @for ($p = max(1, $payouts->currentPage() - 2); $p <= min($payouts->lastPage(), $payouts->currentPage() + 2); $p++)
                                        <a
                                            href="{{ $payouts->url($p) }}"
                                            class="rounded-full px-3 py-1 font-semibold transition {{ $p === $payouts->currentPage() ? 'bg-[var(--ink)] text-[var(--bg)]' : 'border border-[var(--line)] bg-[var(--surface)] hover:bg-[var(--surface-2)] text-[var(--ink)]' }}"
                                        >
                                            {{ $p }}
                                        </a>
                                    @endfor
                                    @if ($payouts->hasMorePages())
                                        <a href="{{ $payouts->nextPageUrl() }}" class="rounded-full border border-[var(--line)] bg-[var(--surface)] hover:bg-[var(--surface-2)] px-3 py-1 font-semibold text-[var(--ink)] transition">Next &rarr;</a>
                                    @else
                                        <span class="rounded-full border border-[var(--line)] px-3 py-1 text-[var(--muted)]/60 cursor-not-allowed">Next &rarr;</span>
                                    @endif
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
    </div>
</x-ere.dashboard-shell>
