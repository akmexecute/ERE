@php
    $isAdminWorkspace = ($isGlobalFinanceOrAdmin ?? false);
    $totalBilled = (float) ($stats['total_billed_etb'] ?? 0);
    $collected = (float) ($stats['collected_etb'] ?? 0);
    $outstanding = (float) ($stats['outstanding_etb'] ?? 0);
    $settledPct = $totalBilled > 0 ? min(100, (int) round(($collected / $totalBilled) * 100)) : 100;
    $initialDocTab = in_array($activeTab ?? 'invoices', ['invoices', 'payments', 'rental'], true) ? ($activeTab ?? 'invoices') : 'invoices';
    $selectedPerPage = (int) ($perPage ?? 10);
    $paymentsTotal = method_exists($paymentReceipts ?? null, 'total') ? $paymentReceipts->total() : ($paymentReceipts ?? collect())->count();
    $rentalTotal = method_exists($rentalReceipts ?? null, 'total') ? $rentalReceipts->total() : ($rentalReceipts ?? collect())->count();
    $hasActiveFilters = ($search ?? '') !== '' || ($statusFilter ?? '') !== '' || ($serviceFilter ?? '') !== '' || $selectedPerPage !== 10;
@endphp

<x-ere.dashboard-shell
    :title="$isAdminWorkspace ? __('All Tax Invoices & Receipts') : __('My Invoices & Receipts')"
    :subtitle="$isAdminWorkspace
        ? __('Platform-wide tax invoices, settled gateway receipts, and printable Ethiopian/Gregorian statements.')
        : __('Your personal ETB tax invoices, confirmed payment receipts, and official rental receipts.')"
    :activeWorkspace="$isAdminWorkspace ? 'admin' : 'personal'"
    activeNav="invoices"
    :breadcrumbs="[
        ['label' => __('Workspace'), 'url' => route('dashboard')],
        ['label' => $isAdminWorkspace ? __('Invoicing & Receipts (Global)') : __('My Invoices & Receipts')]
    ]"
>
    <x-slot:actions>
        <div class="flex flex-wrap items-center gap-2">
            @if($canSyncPayments ?? false)
                <form method="POST" action="{{ route('invoices.sync_payments') }}">
                    @csrf
                    <button
                        type="submit"
                        class="btn {{ ($unsyncedPaymentsCount ?? 0) > 0 ? 'btn-primary' : '' }} haven-btn-press text-xs whitespace-nowrap cursor-pointer"
                    >
                        @if(($unsyncedPaymentsCount ?? 0) > 0)
                            {{ __('Sync Settled Payments (:count)', ['count' => $unsyncedPaymentsCount]) }}
                        @else
                            {{ __('Sync Settled Payments') }}
                        @endif
                    </button>
                </form>
            @endif

            @if($canCreateInvoice ?? true)
                <a
                    href="{{ route('invoices.create') }}"
                    class="btn btn-primary haven-btn-press text-xs flex items-center gap-1.5 whitespace-nowrap"
                >
                    <span>+</span>
                    <span>Issue New Invoice</span>
                </a>
            @endif
        </div>
    </x-slot:actions>

    <div
        x-data="{
            docTab: @js($initialDocTab),
            expandedId: null,
            toggleDetails(id) {
                this.expandedId = this.expandedId === id ? null : id;
            }
        }"
        class="space-y-6"
    >
        @if(session('status'))
            <div class="p-4 haven-card-muted bg-[var(--accent-soft)] border-[var(--accent)]/25 text-[var(--accent)] text-xs font-medium flex items-center gap-3 haven-fade">
                <span class="text-base font-semibold">✓</span>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if(session('error'))
            <div class="p-4 haven-card-muted bg-rose-500/10 border-rose-500/25 text-rose-700 dark:text-rose-300 text-xs font-medium haven-fade">
                {{ session('error') }}
            </div>
        @endif

        {{-- Haven Asymmetric Financial Balance Strip --}}
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5">
            {{-- Left Highlight Card (Dark Architectural Navy) --}}
            <div class="lg:col-span-7 rounded-[24px] bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173454] text-white border border-white/10 p-6 sm:p-7 flex flex-col justify-between gap-5 shadow-md haven-reveal">
                <div class="flex flex-wrap items-start justify-between gap-4">
                    <div>
                        <span class="text-xs font-medium text-white/70">
                            {{ $isAdminWorkspace ? __('Total Collected Across Platform Invoices') : __('Settled Payments & Paid Invoices') }}
                        </span>
                        <div class="text-2xl sm:text-3xl font-bold tracking-tight tabular-nums mt-1 text-white font-display">
                            ETB {{ number_format($collected, 2) }}
                        </div>
                    </div>

                    @if($outstanding > 0)
                        <a
                            href="{{ route('invoices.index', ['payment_status' => 'unpaid']) }}"
                            class="px-3.5 py-1.5 rounded-full bg-amber-400/15 border border-amber-300/30 text-amber-200 hover:bg-amber-400/25 text-xs font-semibold transition tabular-nums shrink-0"
                        >
                            {{ __('Due: ETB :amt', ['amt' => number_format($outstanding, 2)]) }}
                        </a>
                    @else
                        <span class="px-3.5 py-1.5 rounded-full bg-[#f15a24]/20 border border-[#f15a24]/35 text-[#ff8e66] text-xs font-semibold shrink-0">
                            {{ __('No Open Balance Due') }}
                        </span>
                    @endif
                </div>

                <div class="space-y-2">
                    <div class="flex items-center justify-between text-xs text-white/75 tabular-nums">
                        <span>{{ __('Active Billed Volume:') }} ETB {{ number_format($totalBilled, 2) }}</span>
                        <span class="font-semibold text-[#ff8e66]">{{ $settledPct }}% {{ __('settled') }}</span>
                    </div>
                    <div class="h-2.5 w-full rounded-full bg-white/10 overflow-hidden">
                        <div class="h-full rounded-full bg-[#f15a24] haven-progress-fill" style="width: {{ $settledPct }}%"></div>
                    </div>
                </div>
            </div>

            {{-- Right Document Directory Counters (Clickable to Switch Tabs) --}}
            <div class="lg:col-span-5 haven-card haven-reveal p-5 flex flex-col justify-between divide-y divide-[var(--line)]">
                <button
                    type="button"
                    @click="docTab = 'invoices'"
                    class="w-full py-2.5 px-3 rounded-xl flex items-center justify-between text-left transition cursor-pointer hover:bg-[var(--surface-2)]"
                    :class="docTab === 'invoices' ? 'bg-[var(--surface-2)]' : ''"
                >
                    <div>
                        <div class="text-xs font-semibold text-[var(--ink)]">{{ __('Official ETB Tax Invoices') }}</div>
                        <div class="text-[11px] text-[var(--muted)]">
                            {{ __(':paid paid · :open open', ['paid' => $stats['paid_count'], 'open' => $stats['open_count']]) }}
                        </div>
                    </div>
                    <span class="haven-pill tabular-nums">
                        {{ number_format($stats['total_count']) }}
                    </span>
                </button>

                <button
                    type="button"
                    @click="docTab = 'payments'"
                    class="w-full py-2.5 px-3 rounded-xl flex items-center justify-between text-left transition cursor-pointer hover:bg-[var(--surface-2)]"
                    :class="docTab === 'payments' ? 'bg-[var(--surface-2)]' : ''"
                >
                    <div>
                        <div class="text-xs font-semibold text-[var(--ink)]">{{ __('Gateway & Bank Payment Receipts') }}</div>
                        <div class="text-[11px] text-[var(--muted)]">{{ __('Telebirr, CBE Birr, Chapa & Bank Slips') }}</div>
                    </div>
                    <span class="haven-pill-neutral tabular-nums">
                        {{ number_format($paymentsTotal) }}
                    </span>
                </button>

                <button
                    type="button"
                    @click="docTab = 'rental'"
                    class="w-full py-2.5 px-3 rounded-xl flex items-center justify-between text-left transition cursor-pointer hover:bg-[var(--surface-2)]"
                    :class="docTab === 'rental' ? 'bg-[var(--surface-2)]' : ''"
                >
                    <div>
                        <div class="text-xs font-semibold text-[var(--ink)]">{{ __('Official Lease Rental Receipts') }}</div>
                        <div class="text-[11px] text-[var(--muted)]">{{ __('Monthly & quarterly confirmed lease rent') }}</div>
                    </div>
                    <span class="haven-pill-neutral tabular-nums">
                        {{ number_format($rentalTotal) }}
                    </span>
                </button>
            </div>
        </div>

        {{-- Unified Search Bar & Document Workspace Switcher --}}
        <div class="haven-card haven-reveal p-4 sm:p-5 space-y-3.5">
            <div class="flex flex-col xl:flex-row xl:items-center justify-between gap-3">
                {{-- Primary Document Type Tabs --}}
                <div class="inline-flex flex-wrap items-center gap-1.5 rounded-2xl bg-[var(--surface-2)] p-1 border border-[var(--line)] self-start">
                    <button
                        type="button"
                        @click="docTab = 'invoices'"
                        :class="docTab === 'invoices' ? 'bg-[var(--surface)] text-[var(--ink)] shadow-xs font-semibold' : 'text-[var(--muted)] hover:text-[var(--ink)]'"
                        class="px-4 py-1.5 rounded-xl text-xs transition cursor-pointer"
                    >
                        {{ __('Tax Invoices') }} ({{ number_format($stats['total_count']) }})
                    </button>
                    <button
                        type="button"
                        @click="docTab = 'payments'"
                        :class="docTab === 'payments' ? 'bg-[var(--surface)] text-[var(--ink)] shadow-xs font-semibold' : 'text-[var(--muted)] hover:text-[var(--ink)]'"
                        class="px-4 py-1.5 rounded-xl text-xs transition cursor-pointer"
                    >
                        {{ __('Payment Receipts') }} ({{ number_format($paymentsTotal) }})
                    </button>
                    <button
                        type="button"
                        @click="docTab = 'rental'"
                        :class="docTab === 'rental' ? 'bg-[var(--surface)] text-[var(--ink)] shadow-xs font-semibold' : 'text-[var(--muted)] hover:text-[var(--ink)]'"
                        class="px-4 py-1.5 rounded-xl text-xs transition cursor-pointer"
                    >
                        {{ __('Rental Receipts') }} ({{ number_format($rentalTotal) }})
                    </button>
                </div>

                {{-- Search Form & Per-Page Selector --}}
                <form method="GET" action="{{ route('invoices.index') }}" class="flex flex-wrap sm:flex-nowrap items-center gap-2 flex-1 xl:max-w-2xl">
                    <input type="hidden" name="tab" :value="docTab">
                    @if(($statusFilter ?? '') !== '')
                        <input type="hidden" name="payment_status" value="{{ $statusFilter }}">
                    @endif

                    <input
                        type="text"
                        name="q"
                        value="{{ $search ?? '' }}"
                        placeholder="{{ __('Search invoice #, property, PAY-ref, customer...') }}"
                        class="haven-input flex-1 min-w-[160px] text-xs"
                    >

                    <select name="service_type" class="haven-select text-xs sm:w-40">
                        <option value="">{{ __('All Services') }}</option>
                        @foreach([
                            'short_stay' => __('Short-Stay'),
                            'rent' => __('Rent & Leases'),
                            'lease' => __('Sales & Deals'),
                            'maintenance' => __('Maintenance'),
                            'commission' => __('Commission'),
                            'other' => __('Other'),
                        ] as $sKey => $sLabel)
                            <option value="{{ $sKey }}" @selected(($serviceFilter ?? '') === $sKey)>{{ $sLabel }}</option>
                        @endforeach
                    </select>

                    <select
                        name="per_page"
                        aria-label="{{ __('Items per page') }}"
                        onchange="this.form.submit()"
                        class="haven-select text-xs sm:w-28 shrink-0 cursor-pointer"
                    >
                        @foreach([10, 15, 25, 50] as $pageSize)
                            <option value="{{ $pageSize }}" @selected($selectedPerPage === $pageSize)>{{ __(':n / page', ['n' => $pageSize]) }}</option>
                        @endforeach
                    </select>

                    <button type="submit" class="btn btn-primary haven-btn-press text-xs py-2 px-4 shrink-0 cursor-pointer">
                        {{ __('Filter') }}
                    </button>

                    @if($hasActiveFilters)
                        <a
                            href="{{ route('invoices.index') }}"
                            :href="docTab !== 'invoices' ? '{{ route('invoices.index') }}?tab=' + docTab : '{{ route('invoices.index') }}'"
                            class="btn haven-btn-press text-xs py-2 px-3.5 shrink-0"
                        >
                            {{ __('Reset') }}
                        </a>
                    @endif
                </form>
            </div>

            {{-- Invoice Status Sub-Pills (Shown on Tax Invoices Tab) --}}
            <div x-show="docTab === 'invoices'" class="flex flex-wrap items-center gap-2 pt-2.5 border-t border-[var(--line)]">
                @foreach([
                    '' => ['label' => __('All'), 'count' => $stats['total_count']],
                    'paid' => ['label' => __('Paid'), 'count' => $stats['paid_count']],
                    'partially_paid' => ['label' => __('Partially Paid'), 'count' => $stats['partially_paid_count']],
                    'unpaid' => ['label' => __('Unpaid'), 'count' => $stats['unpaid_count']],
                    'voided' => ['label' => __('Voided'), 'count' => $stats['voided_count']],
                ] as $tabVal => $tabMeta)
                    @php $isActiveStatusPill = ($statusFilter ?? '') === $tabVal; @endphp
                    <a
                        href="{{ route('invoices.index', array_filter(['tab' => 'invoices', 'payment_status' => $tabVal ?: null, 'service_type' => $serviceFilter ?: null, 'q' => $search ?: null, 'per_page' => $selectedPerPage !== 10 ? $selectedPerPage : null])) }}"
                        class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-semibold border transition {{ $isActiveStatusPill ? 'bg-[var(--ink)] text-[var(--bg)] border-[var(--ink)]' : 'bg-[var(--surface-2)] text-[var(--muted)] border-[var(--line)] hover:text-[var(--ink)]' }}"
                    >
                        <span>{{ $tabMeta['label'] }}</span>
                        <span class="text-[10px] tabular-nums {{ $isActiveStatusPill ? 'opacity-75' : 'text-[var(--muted)]' }}">
                            {{ $tabMeta['count'] }}
                        </span>
                    </a>
                @endforeach
            </div>
        </div>

        {{-- TAB 1: TAX INVOICES FEED --}}
        <div x-show="docTab === 'invoices'" class="space-y-3 haven-tab-panel">
            @forelse($invoices as $inv)
                @php
                    $linkedPayment = $inv->reference instanceof \App\Domains\Payment\Models\Payment ? $inv->reference : null;
                    $primaryLine = $inv->lineItems->first();
                    $extraLinesCount = max(0, $inv->lineItems->count() - 1);
                    $statusClass = match($inv->payment_status) {
                        'paid' => 'bg-[var(--accent-soft)] text-[var(--accent)] border-[var(--accent)]/25',
                        'partially_paid' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/25',
                        'unpaid' => 'bg-rose-500/10 text-rose-700 dark:text-rose-300 border-rose-500/25',
                        'voided' => 'bg-[var(--surface-2)] text-[var(--muted)] border-[var(--line)]',
                        default => 'bg-[var(--surface-2)] text-[var(--ink)] border-[var(--line)]',
                    };
                    $canPayNow = in_array($inv->payment_status, ['unpaid', 'partially_paid'], true)
                        && (float) $inv->outstanding_balance_etb > 0
                        && (int) $inv->customer_user_id === (int) auth()->id();
                @endphp

                <article class="haven-card overflow-hidden transition hover:border-[var(--line-strong)]">
                    <div class="p-5 flex flex-col lg:flex-row lg:items-center justify-between gap-4">
                        {{-- Left: Real Subject, Invoice Number & Parties --}}
                        <div class="min-w-0 flex-1 space-y-1.5">
                            <div class="flex flex-wrap items-center gap-2">
                                <a href="{{ route('invoices.show', $inv->uuid) }}" class="font-mono text-xs font-bold text-[var(--accent)] hover:underline">
                                    {{ $inv->invoice_number }}
                                </a>
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold border capitalize {{ $statusClass }}">
                                    {{ str_replace('_', ' ', $inv->payment_status) }}
                                </span>
                                <span class="haven-pill-neutral text-[11px] capitalize">
                                    {{ str_replace('_', ' ', $inv->service_type) }}
                                </span>
                                @if($linkedPayment)
                                    <a href="{{ route('payments.show', $linkedPayment->uuid) }}" class="font-mono text-[11px] font-semibold px-2.5 py-0.5 rounded-full bg-[var(--surface-2)] border border-[var(--line)] text-[var(--ink)] hover:bg-[var(--accent-soft)] hover:text-[var(--accent)] transition">
                                        {{ $linkedPayment->reference_code }}
                                    </a>
                                @endif
                            </div>

                            <div class="text-sm font-semibold text-[var(--ink)] truncate">
                                {{ $primaryLine?->description ?? __('Official Tax Invoice (:service)', ['service' => str_replace('_', ' ', $inv->service_type)]) }}
                                @if($extraLinesCount > 0)
                                    <span class="text-xs font-normal text-[var(--muted)]">+{{ $extraLinesCount }} {{ \Illuminate\Support\Str::plural('item', $extraLinesCount) }}</span>
                                @endif
                            </div>

                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[var(--muted)]">
                                @if($isAdminWorkspace)
                                    <span>
                                        {{ __('Customer:') }} <strong class="text-[var(--ink)] font-medium">{{ $inv->customer_name_snapshot }}</strong>
                                        @if($inv->customer?->phone)
                                            <span class="font-mono text-[11px]">({{ $inv->customer->phone }})</span>
                                        @endif
                                    </span>
                                @endif
                                <span>{{ __('Issuer:') }} {{ $inv->company?->legal_name }}</span>
                                <span>
                                    @ethDate($inv->issue_date)
                                    <span class="text-[11px]">({{ $inv->issue_date->format('M d, Y') }})</span>
                                </span>
                            </div>
                        </div>

                        {{-- Right: Amount Readout & Focused Actions --}}
                        <div class="flex flex-col sm:flex-row lg:items-center justify-between lg:justify-end gap-4 shrink-0 pt-3 lg:pt-0 border-t lg:border-t-0 border-[var(--line)]">
                            <div class="sm:text-right tabular-nums">
                                <div class="text-base font-bold text-[var(--ink)] font-mono">
                                    ETB {{ number_format((float) $inv->total_amount_etb, 2) }}
                                </div>
                                <div class="text-[11px] text-[var(--muted)]">
                                    @if((float) $inv->tax_amount_etb > 0)
                                        {{ __('Incl. ETB :tax tax', ['tax' => number_format((float) $inv->tax_amount_etb, 2)]) }}
                                    @elseif((float) $inv->outstanding_balance_etb > 0 && $inv->payment_status !== 'voided')
                                        <span class="text-rose-600 dark:text-rose-400 font-semibold">{{ __('Due: ETB :amt', ['amt' => number_format((float) $inv->outstanding_balance_etb, 2)]) }}</span>
                                    @else
                                        {{ __('Paid: ETB :amt', ['amt' => number_format((float) $inv->paid_amount_etb, 2)]) }}
                                    @endif
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-2 shrink-0">
                                @if($canPayNow)
                                    <a
                                        href="{{ route('payments.checkout', ['payable_type' => \App\Domains\Invoice\Models\Invoice::class, 'payable_id' => $inv->id]) }}"
                                        class="btn btn-primary haven-btn-press py-2 px-4 text-xs whitespace-nowrap"
                                    >
                                        {{ __('Pay Now') }}
                                    </a>
                                @endif

                                <a
                                    href="{{ route('invoices.show', $inv->uuid) }}"
                                    class="btn haven-btn-press py-2 px-4 text-xs whitespace-nowrap"
                                >
                                    {{ __('View') }}
                                </a>

                                <a
                                    href="{{ route('invoices.print', $inv->uuid) }}"
                                    target="_blank"
                                    rel="noopener"
                                    class="px-3.5 py-2 rounded-full bg-[var(--accent-soft)] hover:bg-[var(--accent)] text-[var(--accent)] hover:text-white text-xs font-semibold transition whitespace-nowrap haven-btn-press"
                                >
                                    {{ __('Print') }}
                                </a>

                                @if($inv->lineItems->isNotEmpty())
                                    <button
                                        type="button"
                                        @click="toggleDetails('{{ $inv->uuid }}')"
                                        class="px-3.5 py-2 rounded-full border border-[var(--line)] bg-[var(--surface)] hover:bg-[var(--surface-2)] text-[var(--muted)] hover:text-[var(--ink)] text-xs font-semibold transition cursor-pointer"
                                        :aria-expanded="expandedId === '{{ $inv->uuid }}'"
                                    >
                                        <span x-text="expandedId === '{{ $inv->uuid }}' ? '{{ __('Hide') }}' : '{{ __('Details') }}'"></span>
                                    </button>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Inline Quick-Look Line Items Drawer --}}
                    @if($inv->lineItems->isNotEmpty())
                        <div
                            x-show="expandedId === '{{ $inv->uuid }}'"
                            x-cloak
                            class="border-t border-[var(--line)] bg-[var(--surface-2)] px-5 py-4 space-y-3 text-xs haven-fade"
                        >
                            <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] font-semibold text-[var(--muted)]">
                                <span>{{ __('Itemized Statement') }}</span>
                                <span>{{ __('Due Date:') }} {{ $inv->due_date?->format('M d, Y') ?? '—' }}</span>
                            </div>

                            <div class="space-y-1.5">
                                @foreach($inv->lineItems as $item)
                                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl bg-[var(--surface)] px-3.5 py-2.5 border border-[var(--line)]">
                                        <span class="font-medium text-[var(--ink)]">
                                            {{ $item->description }}
                                            @if((float) $item->quantity != 1.0)
                                                <span class="text-[var(--muted)] font-mono">× {{ number_format((float) $item->quantity, 2) }}</span>
                                            @endif
                                        </span>
                                        <span class="font-mono font-semibold text-[var(--ink)] tabular-nums">
                                            ETB {{ number_format((float) $item->line_total_etb, 2) }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>

                            @if($inv->notes)
                                <p class="text-[11px] text-[var(--muted)]">{{ $inv->notes }}</p>
                            @endif
                        </div>
                    @endif
                </article>
            @empty
                <div class="haven-card p-10 text-center space-y-3">
                    <div class="text-sm font-semibold text-[var(--ink)]">
                        @if(($statusFilter ?? '') !== '' || ($search ?? '') !== '' || ($serviceFilter ?? '') !== '')
                            {{ __('No invoices match these filters') }}
                        @else
                            {{ __('No tax invoices issued yet') }}
                        @endif
                    </div>
                    <p class="text-xs text-[var(--muted)] max-w-md mx-auto">
                        @if(($unsyncedPaymentsCount ?? 0) > 0 && ($canSyncPayments ?? false))
                            {{ __('Click "Sync Settled Payments" in the header to create official invoices for completed transactions.') }}
                        @elseif(($statusFilter ?? '') !== '' || ($search ?? '') !== '')
                            {{ __('Try clearing your active filters or switching tabs to check Payment & Rental Receipts.') }}
                        @else
                            {{ __('Invoices appear here automatically when bookings, offers, contracts, or rent payments settle.') }}
                        @endif
                    </p>
                    @if(($statusFilter ?? '') !== '' || ($search ?? '') !== '' || ($serviceFilter ?? '') !== '')
                        <a href="{{ route('invoices.index') }}" class="btn btn-primary haven-btn-press inline-flex text-xs">
                            {{ __('View All Invoices') }}
                        </a>
                    @endif
                </div>
            @endforelse

            @if($invoices->total() > 0)
                <div class="haven-card px-5 py-3.5">
                    @if($invoices->hasPages())
                        {{ $invoices->onEachSide(1)->links() }}
                    @else
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-[var(--muted)]">
                            <p>
                                {{ __('Showing') }}
                                <span class="font-semibold text-[var(--ink)]">{{ $invoices->firstItem() }}</span>
                                {{ __('to') }}
                                <span class="font-semibold text-[var(--ink)]">{{ $invoices->lastItem() }}</span>
                                {{ __('of') }}
                                <span class="font-semibold text-[var(--ink)]">{{ $invoices->total() }}</span>
                                {{ __('results') }}
                            </p>
                            <span class="haven-pill-neutral text-[11px] tabular-nums">
                                {{ __('Page 1 of 1') }}
                            </span>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        {{-- TAB 2: PAYMENT RECEIPTS --}}
        <div x-show="docTab === 'payments'" x-cloak class="haven-card overflow-hidden haven-tab-panel">
            <div class="px-6 py-4 border-b border-[var(--line)] flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-[var(--ink)]">
                        {{ $isAdminWorkspace ? __('Settled Payment Receipts (All Users)') : __('My Payment Receipts') }}
                    </h2>
                    <p class="text-xs text-[var(--muted)] mt-0.5">
                        {{ __('Confirmed Telebirr, CBE Birr, Chapa, and Verified Bank Slip transaction receipts.') }}
                    </p>
                </div>
                <span class="haven-pill tabular-nums">
                    {{ number_format($paymentsTotal) }}
                </span>
            </div>

            <div class="divide-y divide-[var(--line)]">
                @forelse($paymentReceipts ?? [] as $pr)
                    <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3 text-xs hover:bg-[var(--surface-2)] transition">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono font-semibold text-[var(--accent)]">{{ $pr->reference_code }}</span>
                                <span class="haven-pill-neutral text-[10px]">
                                    {{ $pr->payment_method->label() }}
                                </span>
                            </div>
                            <div class="text-sm font-semibold text-[var(--ink)] truncate">
                                {{ $pr->property?->title_en ?? ucfirst(str_replace('_', ' ', $pr->payment_type->value)) }}
                                @if($isAdminWorkspace && $pr->customer)
                                    <span class="text-xs font-normal text-[var(--muted)]">· {{ $pr->customer->name }}</span>
                                @endif
                            </div>
                            <div class="text-[11px] text-[var(--muted)]">
                                {{ ($pr->confirmed_at ?? $pr->created_at)?->format('M d, Y H:i') }}
                            </div>
                        </div>

                        <div class="flex items-center gap-3 shrink-0">
                            <div class="text-right font-mono font-semibold text-sm text-[var(--ink)] tabular-nums">
                                ETB {{ number_format((float) $pr->total_amount_etb, 2) }}
                            </div>
                            <a href="{{ route('payments.show', $pr->uuid) }}" class="btn btn-primary haven-btn-press py-2 px-4 text-xs">
                                {{ __('Open Receipt') }}
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="p-10 text-center text-xs text-[var(--muted)]">
                        {{ __('No settled payment receipts recorded yet.') }}
                    </div>
                @endforelse
            </div>

            @if(method_exists($paymentReceipts ?? null, 'total') && $paymentReceipts->total() > 0)
                <div class="px-6 py-4 border-t border-[var(--line)] bg-[var(--surface-2)]">
                    @if($paymentReceipts->hasPages())
                        {{ $paymentReceipts->onEachSide(1)->links() }}
                    @else
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-[var(--muted)]">
                            <p>
                                {{ __('Showing') }}
                                <span class="font-semibold text-[var(--ink)]">{{ $paymentReceipts->firstItem() }}</span>
                                {{ __('to') }}
                                <span class="font-semibold text-[var(--ink)]">{{ $paymentReceipts->lastItem() }}</span>
                                {{ __('of') }}
                                <span class="font-semibold text-[var(--ink)]">{{ $paymentReceipts->total() }}</span>
                                {{ __('results') }}
                            </p>
                            <span class="haven-pill-neutral text-[11px] tabular-nums">
                                {{ __('Page 1 of 1') }}
                            </span>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        {{-- TAB 3: OFFICIAL LEASE RENTAL RECEIPTS --}}
        <div x-show="docTab === 'rental'" x-cloak class="haven-card overflow-hidden haven-tab-panel">
            <div class="px-6 py-4 border-b border-[var(--line)] flex items-center justify-between gap-2">
                <div>
                    <h2 class="text-sm font-bold text-[var(--ink)]">
                        {{ $isAdminWorkspace ? __('Official Rental Receipts (All Leases)') : __('My Rental Receipts') }}
                    </h2>
                    <p class="text-xs text-[var(--muted)] mt-0.5">
                        {{ __('Confirmed monthly and quarterly residential or commercial lease payment receipts.') }}
                    </p>
                </div>
                <span class="haven-pill-neutral tabular-nums">
                    {{ number_format($rentalTotal) }}
                </span>
            </div>

            <div class="divide-y divide-[var(--line)]">
                @forelse($rentalReceipts ?? [] as $rr)
                    <div class="px-6 py-4 flex flex-wrap items-center justify-between gap-3 text-xs hover:bg-[var(--surface-2)] transition">
                        <div class="min-w-0 space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="font-mono font-semibold text-[var(--accent)]">{{ $rr->receipt_number }}</span>
                                <span class="haven-pill-neutral text-[10px] capitalize">
                                    {{ str_replace('_', ' ', (string) $rr->payment_method) }}
                                </span>
                            </div>
                            <div class="text-sm font-semibold text-[var(--ink)] truncate">
                                {{ $rr->lease?->property?->title_en ?? __('Lease Receipt') }}
                                @if($isAdminWorkspace && $rr->payer)
                                    <span class="text-xs font-normal text-[var(--muted)]">· {{ $rr->payer->name }}</span>
                                @endif
                            </div>
                            <div class="text-[11px] text-[var(--muted)]">
                                {{ $rr->issued_at?->format('M d, Y H:i') }}
                            </div>
                        </div>

                        <div class="flex items-center gap-3 shrink-0">
                            <div class="text-right font-mono font-semibold text-sm text-[var(--ink)] tabular-nums">
                                ETB {{ number_format((float) $rr->amount_etb, 2) }}
                            </div>
                            <a href="{{ route('rent.receipt', $rr->uuid) }}" class="px-4 py-2 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] hover:bg-[var(--accent)] hover:text-white text-xs font-semibold transition haven-btn-press">
                                {{ __('View Receipt') }}
                            </a>
                        </div>
                    </div>
                @empty
                    <div class="p-10 text-center text-xs text-[var(--muted)]">
                        {{ __('No official rental receipts issued yet.') }}
                    </div>
                @endforelse
            </div>

            @if(method_exists($rentalReceipts ?? null, 'total') && $rentalReceipts->total() > 0)
                <div class="px-6 py-4 border-t border-[var(--line)] bg-[var(--surface-2)]">
                    @if($rentalReceipts->hasPages())
                        {{ $rentalReceipts->onEachSide(1)->links() }}
                    @else
                        <div class="flex flex-wrap items-center justify-between gap-2 text-xs text-[var(--muted)]">
                            <p>
                                {{ __('Showing') }}
                                <span class="font-semibold text-[var(--ink)]">{{ $rentalReceipts->firstItem() }}</span>
                                {{ __('to') }}
                                <span class="font-semibold text-[var(--ink)]">{{ $rentalReceipts->lastItem() }}</span>
                                {{ __('of') }}
                                <span class="font-semibold text-[var(--ink)]">{{ $rentalReceipts->total() }}</span>
                                {{ __('results') }}
                            </p>
                            <span class="haven-pill-neutral text-[11px] tabular-nums">
                                {{ __('Page 1 of 1') }}
                            </span>
                        </div>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-ere.dashboard-shell>
