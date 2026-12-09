<x-ere.dashboard-shell
    :title="__('Centralized Inventory Holds & Reservations')"
    :subtitle="__('Monitor active checkout holds, committed sales, leased occupancies, and audited release controls across all six transaction flows.')"
    activeWorkspace="admin"
    activeNav="admin_inventory_holds"
    :breadcrumbs="[
        ['label' => __('Admin Dashboard'), 'url' => route('admin.dashboard')],
        ['label' => __('Inventory Holds')]
    ]"
>
    <x-slot:actions>
        <form action="{{ route('admin.inventory-holds.sweep') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-primary haven-btn-press inline-flex items-center text-xs cursor-pointer">
                {{ __('Run Expiration & Lease Sweep') }}
            </button>
        </form>
    </x-slot:actions>

    <div class="space-y-6">
        @if (session('status'))
            <div class="haven-fade rounded-2xl border border-[var(--accent)]/25 bg-[var(--accent-soft)] p-4 text-sm font-semibold text-[var(--accent)]">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error') || $errors->any())
            <div role="alert" class="haven-fade rounded-2xl border border-rose-200 dark:border-rose-800/50 bg-rose-50 dark:bg-rose-950/30 p-4 text-sm font-medium text-rose-800 dark:text-rose-200">
                {{ session('error') ?: $errors->first() }}
            </div>
        @endif

        {{-- KPI Cards --}}
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 haven-stagger">
            <div class="haven-card bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173352] border-white/10! text-white p-5">
                <div class="text-xs font-semibold uppercase tracking-wider text-[#ff8e66]">{{ __('Active Blocking Locks') }}</div>
                <div class="mt-2 text-2xl font-normal font-display text-white tabular-nums">{{ number_format($stats['active_blocking']) }}</div>
            </div>
            <div class="haven-card p-5">
                <div class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('Temporary Checkouts') }}</div>
                <div class="mt-2 text-2xl font-normal font-display text-amber-600 dark:text-amber-400 tabular-nums">{{ number_format($stats['temporary_checkout']) }}</div>
            </div>
            <div class="haven-card p-5">
                <div class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('Reserved / Occupied') }}</div>
                <div class="mt-2 text-2xl font-normal font-display text-[var(--accent)] tabular-nums">{{ number_format($stats['committed_reserved_or_occupied']) }}</div>
            </div>
            <div class="haven-card p-5">
                <div class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('Sold & Permanent') }}</div>
                <div class="mt-2 text-2xl font-normal font-display text-[var(--ink)] tabular-nums">{{ number_format($stats['sold_locked']) }}</div>
            </div>
            <div class="haven-card p-5">
                <div class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('Released / Expired') }}</div>
                <div class="mt-2 text-2xl font-normal font-display text-[var(--muted)] tabular-nums">{{ number_format($stats['expired_or_released']) }}</div>
            </div>
        </div>

        {{-- Filters --}}
        <form method="GET" action="{{ route('admin.inventory-holds.index') }}" class="haven-card p-5 flex flex-wrap items-end gap-3 haven-reveal">
            <div class="flex-1 min-w-[200px]">
                <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Search Hold / Payment Ref') }}</label>
                <input type="text" name="q" value="{{ request('q') }}" placeholder="INV-2026-... or PAY-..." class="haven-input w-full text-xs">
            </div>
            <div class="min-w-[180px]">
                <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Hold Status') }}</label>
                <select name="status" class="haven-select w-full text-xs">
                    <option value="">{{ __('All Statuses') }}</option>
                    @foreach ($holdStatuses as $st)
                        <option value="{{ $st->value }}" @selected(request('status') === $st->value)>{{ $st->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="min-w-[190px]">
                <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Transaction Type') }}</label>
                <select name="transaction_type" class="haven-select w-full text-xs">
                    <option value="">{{ __('All Transaction Types') }}</option>
                    @foreach ($transactionTypes as $tt)
                        <option value="{{ $tt->value }}" @selected(request('transaction_type') === $tt->value)>{{ $tt->label() }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn btn-primary haven-btn-press text-xs cursor-pointer">
                {{ __('Filter') }}
            </button>
            <a href="{{ route('admin.inventory-holds.index') }}" class="btn haven-btn-press text-xs">
                {{ __('Reset') }}
            </a>
        </form>

        {{-- Holds Table --}}
        <div class="haven-table-wrap haven-reveal overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--line)] text-xs">
                    <thead class="bg-[var(--surface-2)] text-[var(--muted)] uppercase tracking-wider text-[11px]">
                        <tr>
                            <th class="px-4 py-3 text-left font-semibold">{{ __('Hold / Type') }}</th>
                            <th class="px-4 py-3 text-left font-semibold">{{ __('Inventory Asset') }}</th>
                            <th class="px-4 py-3 text-left font-semibold">{{ __('Customer') }}</th>
                            <th class="px-4 py-3 text-left font-semibold">{{ __('Period / Expiry') }}</th>
                            <th class="px-4 py-3 text-left font-semibold">{{ __('Payment') }}</th>
                            <th class="px-4 py-3 text-left font-semibold">{{ __('Status') }}</th>
                            <th class="px-4 py-3 text-right font-semibold">{{ __('Audit Action') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)] bg-[var(--surface)]">
                        @forelse ($holds as $hold)
                            <tr class="hover:bg-[var(--surface-2)]/60 transition-colors">
                                <td class="px-4 py-3.5 align-top">
                                    <div class="font-mono font-semibold text-[var(--ink)]">{{ $hold->hold_code }}</div>
                                    <div class="text-[var(--muted)] mt-0.5">{{ $hold->transaction_type->label() }}</div>
                                    <div class="text-[10px] font-mono text-[var(--muted)]">{{ class_basename($hold->subject_type) }} #{{ $hold->subject_id }}</div>
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    @if ($hold->projectUnit)
                                        <div class="font-semibold text-[var(--ink)]">Unit {{ $hold->projectUnit->unit_number }}</div>
                                        <div class="text-[var(--muted)]">{{ $hold->projectUnit->project?->title_en ?? 'Project' }}</div>
                                    @elseif ($hold->property)
                                        <div class="font-semibold text-[var(--ink)]">{{ $hold->property->title_en }}</div>
                                        <div class="font-mono text-[11px] text-[var(--muted)]">{{ $hold->property->property_code }}</div>
                                    @else
                                        <span class="font-mono text-[var(--muted)]">{{ $hold->inventory_type }} #{{ $hold->inventory_id }}</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    <div class="font-semibold text-[var(--ink)]">{{ $hold->customer?->name ?? 'User #'.$hold->customer_user_id }}</div>
                                    <div class="font-mono text-[11px] text-[var(--muted)]">{{ $hold->customer?->phone ?? '' }}</div>
                                </td>
                                <td class="px-4 py-3.5 align-top space-y-1">
                                    @if ($hold->start_date && $hold->end_date)
                                        <div class="font-mono text-[var(--ink)] inline-flex items-center gap-1.5">
                                            <span>{{ $hold->start_date->format('Y-m-d') }}</span>
                                            <x-ere.icon name="arrow-right" class="text-[var(--muted)]" />
                                            <span>{{ $hold->end_date->format('Y-m-d') }}</span>
                                        </div>
                                    @else
                                        <span class="text-[var(--muted)]">Exclusive Asset Lock</span>
                                    @endif

                                    @if ($hold->hold_expires_at)
                                        <div class="text-[11px] {{ $hold->isExpired() ? 'text-rose-600 dark:text-rose-400 font-semibold' : 'text-[var(--accent)]' }}">
                                            Exp: {{ $hold->hold_expires_at->format('M d H:i') }}
                                            @if ($hold->is_blocking && ! $hold->isExpired())
                                                ({{ gmdate('i:s', min(3599, $hold->remainingSeconds())) }})
                                            @endif
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    @if ($hold->payment)
                                        <div class="font-mono text-[var(--ink)]">{{ $hold->payment->reference_code }}</div>
                                        <span class="haven-pill-neutral inline-flex text-[10px]">
                                            {{ $hold->payment->status->value }}
                                        </span>
                                    @elseif ($hold->payment_reference)
                                        <span class="font-mono text-[var(--muted)]">{{ $hold->payment_reference }}</span>
                                    @else
                                        <span class="text-[var(--muted)]">—</span>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 align-top">
                                    @php
                                        $badgeStyle = match ($hold->hold_status) {
                                            \App\Domains\Inventory\Enums\InventoryHoldStatus::Sold => 'bg-[#0e2238] text-white',
                                            \App\Domains\Inventory\Enums\InventoryHoldStatus::Reserved,
                                            \App\Domains\Inventory\Enums\InventoryHoldStatus::Occupied,
                                            \App\Domains\Inventory\Enums\InventoryHoldStatus::PaymentConfirmed => 'bg-[var(--accent-soft)] text-[var(--accent)]',
                                            \App\Domains\Inventory\Enums\InventoryHoldStatus::Held,
                                            \App\Domains\Inventory\Enums\InventoryHoldStatus::PaymentPending => 'bg-amber-100 dark:bg-amber-950/40 text-amber-900 dark:text-amber-300',
                                            default => 'bg-[var(--surface-2)] text-[var(--muted)]',
                                        };
                                    @endphp
                                    <span class="inline-flex rounded-full px-2.5 py-0.5 text-[11px] font-semibold {{ $badgeStyle }}">
                                        {{ $hold->hold_status->label() }}
                                    </span>
                                    @if ($hold->release_reason)
                                        <div class="mt-1 max-w-[200px] text-[10px] text-[var(--muted)] leading-snug">
                                            {{ $hold->release_reason }}
                                        </div>
                                    @endif
                                </td>
                                <td class="px-4 py-3.5 align-top text-right">
                                    @if ($hold->is_blocking && $hold->hold_status !== \App\Domains\Inventory\Enums\InventoryHoldStatus::Sold)
                                        <form action="{{ route('admin.inventory-holds.force-release', $hold->id) }}" method="POST" class="inline-flex flex-col items-end gap-1.5" onsubmit="return confirm('Force-release hold #{{ $hold->hold_code }}? This action is audited.')">
                                            @csrf
                                            <input type="text" name="reason" required minlength="5" placeholder="Audit reason to release..." class="haven-input text-[11px] px-2.5 py-1 w-44">
                                            <button type="submit" class="rounded-full border border-rose-300 dark:border-rose-800/60 bg-rose-50 dark:bg-rose-950/30 hover:bg-rose-600 hover:text-white px-3 py-1 text-[11px] font-semibold text-rose-800 dark:text-rose-300 transition cursor-pointer">
                                                {{ __('Force Release') }}
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-[11px] text-[var(--muted)]">{{ $hold->hold_status === \App\Domains\Inventory\Enums\InventoryHoldStatus::Sold ? 'Immutable Sold' : 'Closed' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-10 text-center text-sm text-[var(--muted)]">
                                    {{ __('No inventory holds matched the selected filters.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="p-4 border-t border-[var(--line)] bg-[var(--surface-2)]">
                {{ $holds->links() }}
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
