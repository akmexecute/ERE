<x-ere.dashboard-shell
    :title="__('Bank Deposit Slip Verification')"
    :subtitle="__('Inspect customer bank transfer receipts, confirm escrow receipt against designated accounts, and settle ledger entries.')"
    activeWorkspace="admin"
    activeNav="admin_payment_slips"
    :breadcrumbs="[
        ['label' => __('Admin & Finance'), 'url' => route('admin.dashboard')],
        ['label' => __('Deposit Slip Verification')]
    ]"
>
    <x-slot:actions>
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('admin.payments.accounts.index') }}"
                class="btn btn-primary haven-btn-press text-xs whitespace-nowrap"
            >
                {{ __('Official Escrow Accounts (:count)', ['count' => $stats['active_escrow_accounts']]) }}
            </a>
            <a
                href="{{ route('admin.payments.gateways.index') }}"
                class="btn haven-btn-press text-xs whitespace-nowrap"
            >
                {{ __('Payment Gateways (API)') }}
            </a>
            <a
                href="{{ route('payments.reconciliation') }}"
                class="btn haven-btn-press text-xs whitespace-nowrap"
            >
                {{ __('Payment Reconciliation') }}
            </a>
        </div>
    </x-slot:actions>

    <div class="space-y-6">
        @if (session('success'))
            <div class="haven-fade p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/25 text-[var(--ink)] text-xs font-medium flex items-center gap-3">
                <span class="text-base text-[var(--accent)] font-semibold">✓</span>
                <span>{{ session('success') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="haven-fade p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-800 dark:text-rose-200 text-xs space-y-1">
                @foreach ($errors->all() as $error)
                    <div>{{ $error }}</div>
                @endforeach
            </div>
        @endif

        {{-- Pipeline KPI Tabs --}}
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 haven-stagger">
            @foreach ([
                'submitted' => [
                    'label' => __('Pending Review'),
                    'count' => $stats['pending_count'],
                    'sub' => 'ETB ' . number_format($stats['pending_amount_etb'], 2),
                    'tone' => 'text-amber-600 dark:text-amber-400',
                ],
                'verified' => [
                    'label' => __('Verified & Settled'),
                    'count' => $stats['verified_count'],
                    'sub' => 'ETB ' . number_format($stats['verified_amount_etb'], 2),
                    'tone' => 'text-[var(--accent)]',
                ],
                'rejected' => [
                    'label' => __('Rejected'),
                    'count' => $stats['rejected_count'],
                    'sub' => __('Awaiting customer resubmission'),
                    'tone' => 'text-rose-600 dark:text-rose-400',
                ],
                'all' => [
                    'label' => __('All Submitted Slips'),
                    'count' => $stats['total_count'],
                    'sub' => __('Complete ledger trail'),
                    'tone' => 'text-[var(--ink)]',
                ],
            ] as $tabKey => $tabMeta)
                @php $isActive = $statusFilter === $tabKey; @endphp
                <a
                    href="{{ route('admin.payments.slips.index', ['status' => $tabKey, 'q' => $search]) }}"
                    class="haven-card-hover p-4 block transition {{ $isActive ? ($tabKey === 'verified' ? 'bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173352] border-white/10! text-white' : 'bg-[var(--accent-soft)]/70 border-[var(--accent)]/40 ring-1 ring-[var(--accent)]/25') : 'hover:border-[var(--accent)]/30' }}"
                >
                    <span class="text-[11px] font-semibold uppercase tracking-wider block {{ $isActive && $tabKey === 'verified' ? 'text-[#ff8e66]' : 'text-[var(--muted)]' }}">{{ $tabMeta['label'] }}</span>
                    <span class="font-display text-2xl font-normal tracking-tight mt-1 block {{ $isActive && $tabKey === 'verified' ? 'text-white' : $tabMeta['tone'] }} tabular-nums">
                        {{ number_format($tabMeta['count']) }}
                    </span>
                    <span class="text-[11px] mt-0.5 block truncate {{ $isActive && $tabKey === 'verified' ? 'text-white/75' : 'text-[var(--muted)]' }}">{{ $tabMeta['sub'] }}</span>
                </a>
            @endforeach
        </div>

        {{-- Search & Filter Toolbar --}}
        <div class="haven-card p-4 haven-reveal">
            <form action="{{ route('admin.payments.slips.index') }}" method="GET" class="flex flex-col sm:flex-row sm:items-center gap-3">
                <input type="hidden" name="status" value="{{ $statusFilter }}">
                <div class="relative flex-1">
                    <input
                        type="text"
                        name="q"
                        value="{{ $search }}"
                        placeholder="{{ __('Search by bank transfer ref (e.g. FT...), PAY-reference, bank name, or customer name/email...') }}"
                        class="haven-input block w-full text-xs"
                    >
                </div>
                <div class="flex items-center gap-2 shrink-0">
                    <button
                        type="submit"
                        class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                    >
                        {{ __('Filter Queue') }}
                    </button>
                    @if ($search !== '')
                        <a
                            href="{{ route('admin.payments.slips.index', ['status' => $statusFilter]) }}"
                            class="btn haven-btn-press text-xs"
                        >
                            {{ __('Reset') }}
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Reusable Incoming Slips Panel --}}
        <x-ere.incoming-bank-slips-panel
            :slips="$slips"
            :can-review="true"
            :can-preview-file="true"
            :status-filter="$statusFilter"
            :search="$search"
        />

        @if ($slips->hasPages())
            <div class="pt-2">
                {{ $slips->links() }}
            </div>
        @endif
    </div>
</x-ere.dashboard-shell>
