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
        <a href="{{ route('payments.checkout') }}" class="inline-flex items-center rounded-full px-5 py-2 text-xs font-semibold transition {{ ($viewMode ?? 'checkout') === 'checkout' ? 'bg-[#1d1d1f] text-white' : 'bg-white border border-[#e7e7ea] text-[#1d1d1f] hover:bg-[#f5f5f7]' }}">
            {{ __('Checkout') }}
        </a>
        <a href="{{ route('payments.payouts') }}" class="inline-flex items-center rounded-full px-5 py-2 text-xs font-semibold transition {{ ($viewMode ?? 'checkout') === 'payouts' ? 'bg-[#1d1d1f] text-white' : 'bg-white border border-[#e7e7ea] text-[#1d1d1f] hover:bg-[#f5f5f7]' }}">
            {{ __('Payout Console') }}
        </a>
        @if(auth()->user()?->hasPermission('payouts.policy.manage') || auth()->user()?->hasRole('super_admin'))
            <a href="{{ route('admin.settings.financial_security') }}" class="inline-flex items-center rounded-full px-4 py-2 text-xs font-semibold bg-white border border-[#e7e7ea] text-[#315c50] hover:bg-[#dce8e2]/40 transition">
                🛡️ {{ __('Security Policy') }}
            </a>
        @endif
    </x-slot:actions>

    <div class="space-y-8">
            @if (session('status'))
                <div class="p-5 rounded-2xl bg-[#dce8e2]/65 border border-[#315c50]/20 text-sm text-[#315c50] font-semibold">
                    {{ session('status') }}
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" id="payment-error-alert" class="p-5 rounded-2xl border border-rose-200 bg-rose-50 text-sm text-rose-800 font-medium">
                    {{ $errors->first() }}
                </div>
            @endif

            @if (($viewMode ?? 'checkout') === 'checkout')
                {{-- CHECKOUT WORKFLOW --}}
                <div class="grid grid-cols-1 gap-8 lg:grid-cols-12" x-data="{
                    paymentMethod: 'telebirr',
                    customAmount: '{{ $serverPricing['total_amount_etb'] ?? 0.0 }}',
                    notes: '',
                    idempotencyKey: '{{ (string) \Illuminate\Support\Str::uuid() }}',
                    isSubmitting: false
                }">
                    {{-- Left column: Payable & Payment Selection --}}
                    <div class="lg:col-span-7 space-y-6">
                        @if ($purchaseDetails)
                            {{-- Property Purchase Banner --}}
                            <div class="ere-panel p-6 sm:p-8 space-y-5">
                                <div class="flex flex-wrap items-start justify-between gap-4">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="inline-flex items-center rounded-full bg-[#dce8e2] px-3 py-1 text-xs font-semibold text-[#315c50]">
                                                {{ __('Property / Land Acquisition') }}
                                            </span>
                                            @if (!empty($purchaseDetails['deal_type']))
                                                <span class="text-xs text-[#6e6e73] font-medium">({{ $purchaseDetails['deal_type'] }})</span>
                                            @endif
                                            @if (!empty($purchaseDetails['is_fully_paid']))
                                                <span class="inline-flex items-center rounded-full bg-[#dce8e2] px-3 py-1 text-xs font-semibold text-[#315c50]">
                                                    {{ __('Fully Settled') }}
                                                </span>
                                            @endif
                                        </div>
                                        <h3 class="mt-3 text-xl font-semibold text-[#1d1d1f] font-display">
                                            {{ $purchaseDetails['property_title'] }}
                                        </h3>
                                        <p class="text-xs text-[#6e6e73] mt-1">
                                            {{ __('Agreement Code:') }} <span class="font-mono font-semibold text-[#1d1d1f]">{{ $purchaseDetails['offer_code'] }}</span>
                                        </p>
                                    </div>
                                    <div class="sm:text-right">
                                        <div class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">{{ __('Agreed Price') }}</div>
                                        <div class="text-xl font-semibold text-[#1d1d1f] font-display mt-0.5">
                                            ETB {{ number_format($purchaseDetails['agreed_price_etb'], 2) }}
                                        </div>
                                    </div>
                                </div>

                                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 border-t border-[#e7e7ea] pt-5">
                                    <div class="p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea]">
                                        <div class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">{{ __('Confirmed Paid') }}</div>
                                        <div class="text-base font-semibold text-[#315c50] font-mono mt-1">
                                            ETB {{ number_format($purchaseDetails['total_paid_etb'], 2) }}
                                        </div>
                                    </div>
                                    <div class="p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea]">
                                        <div class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">{{ __('Remaining Balance') }}</div>
                                        <div class="text-base font-semibold text-amber-700 font-mono mt-1">
                                            ETB {{ number_format($purchaseDetails['remaining_balance_etb'], 2) }}
                                        </div>
                                    </div>
                                </div>

                                <div class="rounded-2xl bg-[#f5f5f7] p-5 border border-[#e7e7ea] space-y-2">
                                    <label for="customAmount" class="block text-xs font-semibold text-[#1d1d1f] uppercase tracking-wider">
                                        {{ __('Installment / Payment Amount (ETB)') }}
                                    </label>
                                    <div class="flex rounded-full bg-white border border-[#e7e7ea] overflow-hidden">
                                        <span class="inline-flex items-center bg-[#f5f5f7] px-4 text-xs text-[#6e6e73] font-semibold border-r border-[#e7e7ea]">
                                            ETB
                                        </span>
                                        <input type="number" id="customAmount" name="custom_amount_display" x-model="customAmount" min="1" step="0.01" class="block w-full border-0 px-4 py-3 text-sm font-mono font-semibold text-[#1d1d1f] focus:ring-0">
                                    </div>
                                    <p class="text-[11px] text-[#6e6e73]">{{ __('Specify deposit, milestone installment, or full remaining balance.') }}</p>
                                </div>

                                <div class="rounded-2xl bg-[#ece8df] p-4 text-xs text-[#1d1d1f] border border-[#e7e7ea] flex items-center gap-2.5">
                                    <svg class="h-4 w-4 shrink-0 text-[#315c50]" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd"/></svg>
                                    <span>{{ __('Notice: Financial settlement records funds on the ledger. Legal title deed transfer remains separate under civil registration.') }}</span>
                                </div>
                            </div>
                        @endif

                        {{-- Payment Method Selection Card --}}
                        <div class="ere-panel p-6 sm:p-8 space-y-5">
                            <div class="border-b border-[#e7e7ea] pb-3">
                                <h2 class="text-lg font-semibold text-[#1d1d1f] font-display">
                                    {{ __('Select Payment Method') }}
                                </h2>
                                <p class="mt-1 text-xs text-[#6e6e73]">
                                    {{ __('All digital transactions are encrypted, idempotent, and authenticated via provider webhooks.') }}
                                </p>
                            </div>

                            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                {{-- Telebirr --}}
                                <label class="relative flex cursor-pointer rounded-2xl border p-4 transition-all focus:outline-none"
                                       :class="paymentMethod === 'telebirr' ? 'border-[#315c50] bg-white ring-2 ring-[#315c50]/20 shadow-xs' : 'border-[#e7e7ea] bg-[#f5f5f7] hover:bg-white'">
                                    <input type="radio" name="payment_method" value="telebirr" x-model="paymentMethod" class="sr-only">
                                    <div class="flex w-full items-center justify-between">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#1d1d1f] text-[#dce8e2] font-bold text-xs font-display">
                                                TB
                                            </div>
                                            <div>
                                                <div class="text-sm font-semibold text-[#1d1d1f]">{{ __('Telebirr') }}</div>
                                                <div class="text-xs text-[#6e6e73]">{{ __('Ethio Telecom SuperApp') }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </label>

                                {{-- CBE Birr --}}
                                <label class="relative flex cursor-pointer rounded-2xl border p-4 transition-all focus:outline-none"
                                       :class="paymentMethod === 'cbe_birr' ? 'border-[#315c50] bg-white ring-2 ring-[#315c50]/20 shadow-xs' : 'border-[#e7e7ea] bg-[#f5f5f7] hover:bg-white'">
                                    <input type="radio" name="payment_method" value="cbe_birr" x-model="paymentMethod" class="sr-only">
                                    <div class="flex w-full items-center justify-between">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#315c50] text-white font-bold text-xs font-display">
                                                CBE
                                            </div>
                                            <div>
                                                <div class="text-sm font-semibold text-[#1d1d1f]">{{ __('CBE Birr') }}</div>
                                                <div class="text-xs text-[#6e6e73]">{{ __('Commercial Bank *847#') }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </label>

                                {{-- Card Payments (Visa / Mastercard via Chapa) --}}
                                <label class="relative flex cursor-pointer rounded-2xl border p-4 transition-all focus:outline-none"
                                       :class="paymentMethod === 'card' ? 'border-[#315c50] bg-white ring-2 ring-[#315c50]/20 shadow-xs' : 'border-[#e7e7ea] bg-[#f5f5f7] hover:bg-white'">
                                    <input type="radio" name="payment_method" value="card" x-model="paymentMethod" class="sr-only">
                                    <div class="flex w-full items-center justify-between">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#dce8e2] text-[#315c50] font-bold text-xs font-display">
                                                CARD
                                            </div>
                                            <div>
                                                <div class="text-sm font-semibold text-[#1d1d1f]">{{ __('Visa / Mastercard') }}</div>
                                                <div class="text-xs text-[#6e6e73]">{{ __('Debit & Credit Cards') }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </label>

                                {{-- Bank Transfer --}}
                                <label class="relative flex cursor-pointer rounded-2xl border p-4 transition-all focus:outline-none"
                                       :class="paymentMethod === 'bank_transfer' ? 'border-[#315c50] bg-white ring-2 ring-[#315c50]/20 shadow-xs' : 'border-[#e7e7ea] bg-[#f5f5f7] hover:bg-white'">
                                    <input type="radio" name="payment_method" value="bank_transfer" x-model="paymentMethod" class="sr-only">
                                    <div class="flex w-full items-center justify-between">
                                        <div class="flex items-center gap-3">
                                            <div class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[#ece8df] text-[#1d1d1f] font-bold text-xs font-display">
                                                SLIP
                                            </div>
                                            <div>
                                                <div class="text-sm font-semibold text-[#1d1d1f]">{{ __('Bank Deposit / Slip') }}</div>
                                                <div class="text-xs text-[#6e6e73]">{{ __('CBE / Awash Transfer') }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </label>
                            </div>

                            {{-- Bank Transfer Instructions Panel --}}
                            <div x-show="paymentMethod === 'bank_transfer'" x-cloak class="mt-6 rounded-2xl border border-[#e7e7ea] bg-[#f5f5f7] p-5 space-y-3">
                                <h4 class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">
                                    {{ __('Official Escrow Bank Accounts') }}
                                </h4>
                                <div class="space-y-2.5 text-xs text-[#1d1d1f] font-mono">
                                    <div class="rounded-2xl bg-white p-3.5 border border-[#e7e7ea] flex flex-wrap justify-between items-center gap-2">
                                        <div>
                                            <div class="font-semibold text-[#1d1d1f]">Commercial Bank of Ethiopia (CBE)</div>
                                            <div class="text-[#6e6e73]">A/C: <span class="font-semibold text-[#1d1d1f]">1000293847561</span> (ERE Escrow Trust)</div>
                                        </div>
                                        <span class="text-[10px] bg-[#f5f5f7] font-semibold px-2.5 py-1 rounded-full text-[#6e6e73] border border-[#e7e7ea]">Bole Branch</span>
                                    </div>
                                    <div class="rounded-2xl bg-white p-3.5 border border-[#e7e7ea] flex flex-wrap justify-between items-center gap-2">
                                        <div>
                                            <div class="font-semibold text-[#1d1d1f]">Awash International Bank</div>
                                            <div class="text-[#6e6e73]">A/C: <span class="font-semibold text-[#1d1d1f]">01425896321400</span> (ERE Real Estate Escrow)</div>
                                        </div>
                                        <span class="text-[10px] bg-[#f5f5f7] font-semibold px-2.5 py-1 rounded-full text-[#6e6e73] border border-[#e7e7ea]">Kazanchis Branch</span>
                                    </div>
                                </div>
                                <p class="text-[11px] text-[#6e6e73] leading-relaxed font-normal">
                                    {{ __('Important: Upload your stamped bank deposit receipt after initiating the transfer. Funds are verified before contract status is confirmed.') }}
                                </p>
                            </div>
                        </div>
                    </div>

                    {{-- Right column: Authoritative Server Breakdown & Action --}}
                    <div class="lg:col-span-5">
                        <div class="rounded-[24px] border border-white/10 bg-[#1d1d1f] text-white p-6 sm:p-8 shadow-xl sticky top-6 space-y-6">
                            <div class="border-b border-white/10 pb-4">
                                <span class="text-xs font-semibold text-[#dce8e2] uppercase tracking-wider block">{{ __('Payment Intent') }}</span>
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
                                        <span class="font-mono font-semibold text-white text-sm">
                                            ETB {{ number_format($serverPricing['principal_amount_etb'], 2) }}
                                        </span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>{{ __('Service / Processing Fees') }}</span>
                                        <span class="font-mono font-medium text-white/80">
                                            ETB {{ number_format($serverPricing['fee_amount_etb'], 2) }}
                                        </span>
                                    </div>
                                    <div class="flex justify-between">
                                        <span>{{ __('Applicable Tax / VAT (15%)') }}</span>
                                        <span class="font-mono font-medium text-white/80">
                                            ETB {{ number_format($serverPricing['tax_amount_etb'], 2) }}
                                        </span>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-baseline justify-between gap-2 pt-1">
                                    <span class="text-sm font-semibold uppercase tracking-wider text-white/65">{{ __('Total Due') }}</span>
                                    <span class="text-3xl font-semibold text-[#dce8e2] font-display">
                                        ETB {{ number_format($serverPricing['total_amount_etb'], 2) }}
                                    </span>
                                </div>

                                {{-- Initiation Form --}}
                                <form action="{{ route('payments.initiate') }}" method="POST" class="pt-2" @submit="isSubmitting = true">
                                    @csrf
                                    <input type="hidden" name="payable_type" value="{{ get_class($payable) }}">
                                    <input type="hidden" name="payable_id" value="{{ $payable->id }}">
                                    <input type="hidden" name="payment_method" :value="paymentMethod">
                                    <input type="hidden" name="idempotency_key" :value="idempotencyKey">
                                    <input type="hidden" name="custom_amount_etb" :value="customAmount">

                                    <button type="submit"
                                            :disabled="isSubmitting"
                                            class="w-full rounded-full bg-[#dce8e2] hover:bg-white py-4 text-sm font-semibold text-[#1d1d1f] shadow-lg transition-all focus:outline-none disabled:opacity-50 cursor-pointer">
                                        <span x-show="!isSubmitting">{{ __('Proceed with Payment') }} &rarr;</span>
                                        <span x-show="isSubmitting" x-cloak>{{ __('Securing Payment Intent...') }}</span>
                                    </button>
                                </form>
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
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div class="ere-panel p-6 hover:shadow-sm transition-all space-y-1">
                            <div class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">{{ __('Gross Booking Revenue') }}</div>
                            <div class="mt-2 text-2xl font-semibold text-[#1d1d1f] font-display">
                                ETB {{ number_format($summary['gross_revenue_etb'] ?? 0.0, 2) }}
                            </div>
                            <div class="text-[11px] text-[#6e6e73] font-medium">{{ __('100% of guest accommodation charges') }}</div>
                        </div>

                        <div class="ere-panel p-6 hover:shadow-sm transition-all space-y-1">
                            <div class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">{{ __('Platform Deductions') }}</div>
                            <div class="mt-2 text-2xl font-semibold text-rose-600 font-display">
                                -ETB {{ number_format($summary['platform_deductions_etb'] ?? 0.0, 2) }}
                            </div>
                            <div class="text-[11px] text-[#6e6e73] font-medium">{{ __('Host commission & service deductions') }}</div>
                        </div>

                        <div class="ere-panel p-6 hover:shadow-sm transition-all space-y-1">
                            <div class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">{{ __('Authorized Adjustments') }}</div>
                            <div class="mt-2 text-2xl font-semibold {{ ($summary['adjustments_amount_etb'] ?? 0) >= 0 ? 'text-[#1d1d1f]' : 'text-amber-600' }} font-display">
                                {{ ($summary['adjustments_amount_etb'] ?? 0) >= 0 ? '+' : '' }}ETB {{ number_format($summary['adjustments_amount_etb'] ?? 0.0, 2) }}
                            </div>
                            <div class="text-[11px] text-[#6e6e73] font-medium">{{ __('Dispute deductions / damage credits') }}</div>
                        </div>

                        <div class="rounded-[24px] border border-white/10 bg-[#1d1d1f] text-white p-6 space-y-1">
                            <div class="text-xs font-semibold uppercase tracking-wider text-white/65">{{ __('Net Host Payable') }}</div>
                            <div class="mt-2 text-2xl font-semibold text-[#dce8e2] font-display">
                                ETB {{ number_format($summary['net_payable_etb'] ?? 0.0, 2) }}
                            </div>
                            <div class="text-[11px] text-white/65 font-medium">{{ __('Decimal-safe reconciled payout liability') }}</div>
                        </div>
                    </div>

                    @if ($host && $host->payoutDestinations->isNotEmpty())
                        @php $primaryDest = $host->payoutDestinations->first(); @endphp
                        <div class="ere-panel p-5 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div class="flex items-center gap-3.5">
                                <div class="h-11 w-11 rounded-2xl bg-[#1d1d1f] text-[#dce8e2] flex items-center justify-center font-bold text-base shrink-0">
                                    🏦
                                </div>
                                <div>
                                    <div class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">{{ __('Verified Payout Destination') }}</div>
                                    <div class="text-sm font-semibold text-[#1d1d1f] mt-0.5">
                                        {{ $primaryDest->institution_name }} &bull; <span class="font-mono text-[#6e6e73]">{{ $primaryDest->account_number_masked }}</span>
                                    </div>
                                </div>
                            </div>
                            <span class="inline-flex items-center rounded-full bg-[#dce8e2] px-3 py-1 text-xs font-semibold text-[#315c50]">
                                ✓ {{ __('Active Settlement Account') }}
                            </span>
                        </div>
                    @endif

                    {{-- Host Payout Schedules Table --}}
                    <div class="ere-panel ere-table-shell overflow-hidden">
                        <div class="border-b border-[#e7e7ea] p-6 flex justify-between items-center">
                            <div>
                                <h3 class="text-lg font-semibold text-[#1d1d1f] font-display">
                                    {{ __('Scheduled & Historical Payouts') }}
                                </h3>
                                <p class="text-xs text-[#6e6e73] mt-0.5">
                                    {{ __('Traceable to bookings, double-entry ledger entries, and provider transactions.') }}
                                </p>
                            </div>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full text-left text-xs text-[#1d1d1f]">
                                <thead class="bg-[#f5f5f7] text-[10px] uppercase tracking-wider font-semibold text-[#6e6e73] border-b border-[#e7e7ea]">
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
                                <tbody class="divide-y divide-[#e7e7ea]">
                                    @forelse ($payouts as $payout)
                                        <tr class="hover:bg-[#f5f5f7]/70 transition">
                                            <td class="px-6 py-4 font-mono text-xs font-semibold text-[#1d1d1f]">
                                                <div>{{ $payout->payout_reference }}</div>
                                                @php
                                                    $payoutPolicy = $payout->getEffectiveApprovalPolicy();
                                                @endphp
                                                <div class="mt-1 flex items-center gap-1 font-sans text-[10px]">
                                                    @if ($payoutPolicy->value === 'two_person_approval')
                                                        <span class="inline-flex items-center rounded-full bg-[#f5f5f7] border border-[#e7e7ea] px-2 py-0.5 font-semibold text-[#1d1d1f]" title="{{ __('Governed by Two-Person Approval policy snapshot') }}">
                                                            👥 {{ __('Two-Person') }}@if($payout->approval_policy_version)<span class="text-[#6e6e73] font-mono ml-0.5">v{{ $payout->approval_policy_version }}</span>@endif
                                                        </span>
                                                    @else
                                                        <span class="inline-flex items-center rounded-full bg-amber-50 px-2 py-0.5 font-semibold text-amber-800" title="{{ __('Governed by Single-Authorized-User policy snapshot') }}">
                                                            👤 {{ __('Single-User') }}@if($payout->approval_policy_version)<span class="text-amber-600 font-mono ml-0.5">v{{ $payout->approval_policy_version }}</span>@endif
                                                        </span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="px-6 py-4 text-xs font-mono font-medium">
                                                {{ $payout->booking?->booking_code ?? 'Manual Payout' }}
                                            </td>
                                            <td class="px-6 py-4 text-xs capitalize font-medium">
                                                {{ str_replace('_', ' ', $payout->schedule_type->value) }}
                                            </td>
                                            <td class="px-6 py-4 text-xs font-medium text-[#6e6e73]">
                                                {{ $payout->scheduled_for?->format('M d, Y H:i') ?? 'Immediate' }}
                                            </td>
                                            <td class="px-6 py-4 text-right font-mono font-semibold text-[#1d1d1f] text-sm">
                                                ETB {{ number_format($payout->net_payable_etb, 2) }}
                                            </td>
                                            <td class="px-6 py-4 text-center">
                                                @php
                                                    $statusClasses = match ($payout->status->value) {
                                                        'paid' => 'bg-[#dce8e2] text-[#315c50]',
                                                        'approved' => 'bg-[#dce8e2]/70 text-[#315c50]',
                                                        'awaiting_approval' => 'bg-amber-100 text-amber-800',
                                                        'prepared' => 'bg-[#ece8df] text-[#1d1d1f]',
                                                        'on_hold' => 'bg-orange-100 text-orange-800',
                                                        'rejected', 'cancelled', 'failed' => 'bg-rose-100 text-rose-800',
                                                        default => 'bg-[#f5f5f7] text-[#6e6e73]',
                                                    };
                                                @endphp
                                                <span class="inline-flex rounded-full px-3 py-1 text-[11px] font-semibold {{ $statusClasses }}">
                                                    {{ ucfirst(str_replace('_', ' ', $payout->status->value)) }}
                                                </span>
                                                @if ($payout->rejection_reason)
                                                    <div class="mt-1 text-[10px] text-rose-600 font-medium max-w-xs truncate" title="{{ $payout->rejection_reason }}">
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
                                                                    <button type="submit" class="rounded-full px-3 py-1 text-xs font-semibold text-[#315c50] bg-[#dce8e2] hover:bg-[#315c50] hover:text-white transition cursor-pointer">
                                                                        {{ __('Release') }}
                                                                    </button>
                                                                </form>
                                                            @elseif ($isHolder && $policy->value === 'two_person_approval')
                                                                <span class="text-[11px] text-amber-600 font-semibold italic" title="{{ __('Independent review required to release under Two-Person policy.') }}">
                                                                    {{ __('Held by you') }}
                                                                </span>
                                                            @endif
                                                        @elseif ($payout->status->value === 'scheduled' || $payout->status->value === 'eligible')
                                                            @if ($canInitiate)
                                                                <form action="{{ route('payments.payouts.submit', $payout->uuid) }}" method="POST">
                                                                    @csrf
                                                                    <button type="submit" class="rounded-full px-3 py-1 text-xs font-semibold text-white bg-[#1d1d1f] hover:bg-[#315c50] transition cursor-pointer">
                                                                        {{ __('Submit') }}
                                                                    </button>
                                                                </form>
                                                            @endif
                                                            <form action="{{ route('payments.payouts.hold', $payout->uuid) }}" method="POST" onsubmit="return confirm('Hold payout pending investigation?');">
                                                                @csrf
                                                                <input type="hidden" name="reason" value="Administrative or dispute review">
                                                                <button type="submit" class="rounded-full px-3 py-1 text-xs font-semibold text-amber-700 hover:bg-amber-50 transition cursor-pointer">
                                                                    {{ __('Hold') }}
                                                                </button>
                                                            </form>
                                                        @elseif ($payout->status->value === 'prepared')
                                                            <form action="{{ route('payments.payouts.submit', $payout->uuid) }}" method="POST">
                                                                @csrf
                                                                <button type="submit" class="rounded-full px-3 py-1 text-xs font-semibold text-[#315c50] bg-[#dce8e2] hover:bg-[#315c50] hover:text-white transition cursor-pointer">
                                                                    {{ __('Submit for Approval') }}
                                                                </button>
                                                            </form>
                                                        @elseif ($payout->status->value === 'awaiting_approval')
                                                            @if ($canApprove)
                                                                <form action="{{ route('payments.payouts.approve', $payout->uuid) }}" method="POST">
                                                                    @csrf
                                                                    <button type="submit" class="rounded-full bg-[#1d1d1f] hover:bg-[#315c50] px-3.5 py-1 text-xs font-semibold text-white transition cursor-pointer">
                                                                        {{ __('Approve') }}
                                                                    </button>
                                                                </form>
                                                                <form action="{{ route('payments.payouts.reject', $payout->uuid) }}" method="POST" onsubmit="var r = prompt('Reason for rejection:'); if(!r) return false; this.reason.value = r;">
                                                                    @csrf
                                                                    <input type="hidden" name="reason" value="">
                                                                    <button type="submit" class="rounded-full px-3 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50 transition cursor-pointer">
                                                                        {{ __('Reject') }}
                                                                    </button>
                                                                </form>
                                                            @elseif ($isInitiator && $policy->value === 'two_person_approval')
                                                                <span class="text-[11px] text-amber-600 font-semibold italic" title="{{ __('A separate manager must review and approve this payout.') }}">
                                                                    {{ __('Pending other manager') }}
                                                                </span>
                                                            @endif
                                                        @elseif ($payout->status->value === 'approved')
                                                            @if ($canProcess)
                                                                <form action="{{ route('payments.payouts.process', $payout->uuid) }}" method="POST" onsubmit="return confirm('Confirm settlement disbursement of ETB {{ number_format($payout->net_payable_etb, 2) }}?');">
                                                                    @csrf
                                                                    <button type="submit" class="rounded-full bg-[#315c50] px-4 py-1.5 text-xs font-semibold text-white hover:bg-[#1d1d1f] transition cursor-pointer">
                                                                        {{ __('Disburse') }}
                                                                    </button>
                                                                </form>
                                                            @elseif ($isInitiator && $policy->value === 'two_person_approval')
                                                                <span class="text-[11px] text-amber-600 font-semibold italic" title="{{ __('A different user must process this payout under Two-Person Approval policy.') }}">
                                                                    {{ __('Pending other processor') }}
                                                                </span>
                                                            @endif
                                                        @endif
                                                    @else
                                                        <span class="text-xs text-[#6e6e73] font-semibold">{{ ucfirst($payout->status->value) }}</span>
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="7" class="px-6 py-12 text-center text-xs text-[#6e6e73] font-medium">
                                                {{ __('No host payouts scheduled yet.') }}
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
    </div>
</x-ere.dashboard-shell>
