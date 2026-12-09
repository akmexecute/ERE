<x-app-layout>
    <div class="bg-[var(--bg)] min-h-screen">
        <!-- Haven Page Hero -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 sm:py-10">
                <nav class="haven-breadcrumb mb-3 text-white/75">
                    <a href="{{ route('admin.dashboard') }}" class="hover:text-white transition-colors">Admin Center</a>
                    <span class="text-white/40">/</span>
                    <span class="text-white font-semibold">Listing Moderation Workbench</span>
                </nav>
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 class="font-display text-2xl sm:text-3xl lg:text-4xl font-normal text-white tracking-tight">Listing Moderation & Fraud Intelligence</h1>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 border border-white/15 px-3.5 py-1.5 text-xs font-semibold text-white">
                            🛡️ SRS Section 134 Compliant
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 space-y-8">
        <!-- Filter Status Tabs -->
        <div class="flex items-center gap-2 border-b border-[var(--line)] pb-3 overflow-x-auto">
            @foreach([
                'pending_review' => 'Pending Review',
                'published' => 'Published',
                'suspended' => 'Suspended',
                'rejected' => 'Rejected',
                'all' => 'All Listings'
            ] as $stKey => $stLabel)
                <a
                    href="{{ route('admin.moderation.index', ['status' => $stKey]) }}"
                    class="px-4 py-1.5 rounded-full text-xs font-semibold transition whitespace-nowrap {{ $currentStatus === $stKey ? 'bg-[var(--ink)] text-[var(--surface)]' : 'bg-[var(--surface)] text-[var(--ink)] border border-[var(--line)] hover:bg-[var(--surface-2)]' }}"
                >
                    {{ $stLabel }}
                </a>
            @endforeach
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Left 8 Columns: Listings Table -->
            <div class="lg:col-span-8 space-y-4 min-w-0">
                <div class="haven-table-wrap haven-reveal overflow-hidden">
                    <div class="p-5 border-b border-[var(--line)] bg-[var(--surface-2)] flex items-center justify-between">
                        <h2 class="font-display text-base font-normal text-[var(--ink)]">
                            Listings in Queue ({{ $listings->total() }})
                        </h2>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-[var(--surface-2)] text-[var(--muted)] border-b border-[var(--line)] uppercase font-semibold">
                                <tr>
                                    <th class="p-3.5">Listing</th>
                                    <th class="p-3.5">Seller</th>
                                    <th class="p-3.5">Price</th>
                                    <th class="p-3.5">Signals</th>
                                    <th class="p-3.5">Status</th>
                                    <th class="p-3.5 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--line)] bg-[var(--surface)]">
                                @forelse($listings as $item)
                                    <tr class="hover:bg-[var(--surface-2)]/70 transition-colors">
                                        <td class="p-3.5">
                                            <a href="{{ route('admin.moderation.show', $item) }}" class="font-semibold text-[var(--accent)] hover:underline">
                                                {{ $item->property->title_en }}
                                            </a>
                                            <div class="text-[11px] text-[var(--muted)] font-mono">{{ $item->listing_code }}</div>
                                        </td>
                                        <td class="p-3.5">
                                            <span class="text-[var(--ink)]">{{ $item->property->owner->name }}</span>
                                        </td>
                                        <td class="p-3.5 font-semibold text-[var(--ink)] tabular-nums">
                                            {{ \App\Support\Money\EtbFormatter::compact($item->price_etb) }}
                                        </td>
                                        <td class="p-3.5">
                                            @if($item->open_signals_count > 0)
                                                <span class="px-2.5 py-0.5 rounded-full bg-rose-100 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300 text-[10px] font-bold">
                                                    ⚠️ {{ $item->open_signals_count }} signal(s)
                                                </span>
                                            @else
                                                <span class="text-[var(--muted)] text-[11px]">Clear</span>
                                            @endif
                                        </td>
                                        <td class="p-3.5">
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] uppercase font-semibold
                                                {{ ($item->status->value ?? (string) $item->status) === 'published' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : '' }}
                                                {{ ($item->status->value ?? (string) $item->status) === 'pending_review' ? 'bg-amber-100 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300' : '' }}
                                                {{ ($item->status->value ?? (string) $item->status) === 'suspended' ? 'bg-rose-100 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300' : '' }}
                                                {{ ($item->status->value ?? (string) $item->status) === 'rejected' ? 'bg-[var(--surface-2)] text-[var(--muted)] border border-[var(--line)]' : '' }}
                                            ">
                                                {{ $item->status instanceof \BackedEnum ? $item->status->value : $item->status }}
                                            </span>
                                        </td>
                                        <td class="p-3.5 text-right whitespace-nowrap">
                                            <a
                                                href="{{ route('admin.moderation.show', $item) }}"
                                                class="px-3 py-1 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] hover:bg-[var(--accent)] hover:text-white font-semibold transition"
                                            >
                                                Inspect
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="p-6 text-center text-[var(--muted)]">
                                            No listings found matching this filter.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($listings->hasPages())
                        <div class="p-4 border-t border-[var(--line)] bg-[var(--surface-2)]/40">
                            {{ $listings->links() }}
                        </div>
                    @endif
                </div>
            </div>

            <!-- Right 4 Columns: Open Fraud Signals & Public Reports Feed -->
            <div class="lg:col-span-4 space-y-6 min-w-0">
                <!-- Open Fraud Signals Feed -->
                <div class="haven-card p-5 space-y-3 haven-reveal">
                    <div class="flex items-center justify-between">
                        <h3 class="font-display text-base font-normal text-[var(--ink)] flex items-center gap-1.5">
                            <span>🚨</span>
                            <span>Active Fraud Signals ({{ $openFraudSignals->count() }})</span>
                        </h3>
                    </div>

                    <div class="space-y-2.5">
                        @forelse($openFraudSignals as $sig)
                            <div class="p-3 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] text-xs space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-[var(--ink)] uppercase tracking-tight text-[11px]">
                                        {{ str_replace('_', ' ', $sig->signal_type) }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                        {{ $sig->severity === 'critical' ? 'bg-rose-100 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300' : 'bg-amber-100 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300' }}
                                    ">
                                        {{ $sig->severity }}
                                    </span>
                                </div>
                                <p class="text-[var(--muted)] line-clamp-1">
                                    Property: <a href="{{ route('admin.moderation.show', $sig->listing_id) }}" class="text-[var(--accent)] underline font-semibold">{{ $sig->listing?->property?->title_en ?? "Listing #{$sig->listing_id}" }}</a>
                                </p>
                                <div class="text-[11px] text-[var(--muted)]">
                                    Confidence: {{ $sig->confidence_score }}% • {{ $sig->created_at->diffForHumans() }}
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-[var(--muted)] py-2">No open automated fraud signals.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Open Public Reports Feed -->
                <div class="haven-card p-5 space-y-3 haven-reveal">
                    <div class="flex items-center justify-between">
                        <h3 class="font-display text-base font-normal text-[var(--ink)] flex items-center gap-1.5">
                            <span>🚩</span>
                            <span>User Reports ({{ $openReports->count() }})</span>
                        </h3>
                    </div>

                    <div class="space-y-2.5">
                        @forelse($openReports as $rep)
                            <div class="p-3 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] text-xs space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-rose-600 dark:text-rose-400 uppercase tracking-tight text-[11px]">
                                        {{ str_replace('_', ' ', $rep->reason_code) }}
                                    </span>
                                    <span class="text-[10px] text-[var(--muted)]">{{ $rep->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="text-[var(--muted)] line-clamp-2">{{ $rep->description ?? 'No description provided.' }}</p>
                                <div class="pt-1 flex items-center justify-between">
                                    <span class="text-[11px] text-[var(--muted)]">Listing #{{ $rep->listing_id }}</span>
                                    <a href="{{ route('admin.moderation.show', $rep->listing_id) }}" class="text-[var(--accent)] font-semibold hover:underline">Inspect</a>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-[var(--muted)] py-2">No open user property reports.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
        </div>
    </div>
</x-app-layout>
