<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        <!-- Top Breadcrumb & Header -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <nav class="text-xs text-[#6e6e73] mb-1">
                    <a href="{{ route('admin.dashboard') }}" class="hover:text-[#315c50] transition">Admin Center</a> /
                    <span class="text-[#1d1d1f] font-semibold">Listing Moderation Workbench</span>
                </nav>
                <h1 class="text-2xl sm:text-3xl font-semibold text-[#1d1d1f] tracking-tight">Listing Moderation & Fraud Intelligence</h1>
            </div>

            <div class="flex items-center gap-2">
                <span class="px-3.5 py-1.5 rounded-full bg-[#ece8df] border border-[#e7e7ea] text-[#1d1d1f] text-xs font-semibold">
                    🛡️ SRS Section 134 Compliant
                </span>
            </div>
        </div>

        <!-- Filter Status Tabs -->
        <div class="flex items-center gap-2 border-b border-[#e7e7ea] pb-3 overflow-x-auto">
            @foreach([
                'pending_review' => 'Pending Review',
                'published' => 'Published',
                'suspended' => 'Suspended',
                'rejected' => 'Rejected',
                'all' => 'All Listings'
            ] as $stKey => $stLabel)
                <a
                    href="{{ route('admin.moderation.index', ['status' => $stKey]) }}"
                    class="px-4 py-1.5 rounded-full text-xs font-semibold transition whitespace-nowrap {{ $currentStatus === $stKey ? 'bg-[#1d1d1f] text-white' : 'bg-white text-[#1d1d1f] border border-[#e7e7ea] hover:bg-[#f5f5f7]' }}"
                >
                    {{ $stLabel }}
                </a>
            @endforeach
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Left 8 Columns: Listings Table -->
            <div class="lg:col-span-8 space-y-4 min-w-0">
                <div class="ere-panel ere-table-shell overflow-hidden">
                    <div class="p-5 border-b border-[#e7e7ea] flex items-center justify-between">
                        <h2 class="text-sm font-semibold text-[#1d1d1f]">
                            Listings in Queue ({{ $listings->total() }})
                        </h2>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs">
                            <thead class="bg-[#f5f5f7] text-[#6e6e73] border-b border-[#e7e7ea] uppercase font-semibold">
                                <tr>
                                    <th class="p-3.5">Listing</th>
                                    <th class="p-3.5">Seller</th>
                                    <th class="p-3.5">Price</th>
                                    <th class="p-3.5">Signals</th>
                                    <th class="p-3.5">Status</th>
                                    <th class="p-3.5 text-right">Action</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#e7e7ea]">
                                @forelse($listings as $item)
                                    <tr class="hover:bg-[#f5f5f7]/70 transition">
                                        <td class="p-3.5">
                                            <a href="{{ route('admin.moderation.show', $item) }}" class="font-semibold text-[#315c50] hover:underline">
                                                {{ $item->property->title_en }}
                                            </a>
                                            <div class="text-[11px] text-[#6e6e73] font-mono">{{ $item->listing_code }}</div>
                                        </td>
                                        <td class="p-3.5">
                                            <span class="text-[#1d1d1f]">{{ $item->property->owner->name }}</span>
                                        </td>
                                        <td class="p-3.5 font-semibold text-[#1d1d1f]">
                                            {{ \App\Support\Money\EtbFormatter::compact($item->price_etb) }}
                                        </td>
                                        <td class="p-3.5">
                                            @if($item->open_signals_count > 0)
                                                <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-800 text-[10px] font-bold">
                                                    ⚠️ {{ $item->open_signals_count }} signal(s)
                                                </span>
                                            @else
                                                <span class="text-[#6e6e73] text-[11px]">Clear</span>
                                            @endif
                                        </td>
                                        <td class="p-3.5">
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] uppercase font-semibold
                                                {{ ($item->status->value ?? (string) $item->status) === 'published' ? 'bg-[#dce8e2] text-[#315c50]' : '' }}
                                                {{ ($item->status->value ?? (string) $item->status) === 'pending_review' ? 'bg-amber-100 text-amber-800' : '' }}
                                                {{ ($item->status->value ?? (string) $item->status) === 'suspended' ? 'bg-rose-100 text-rose-800' : '' }}
                                                {{ ($item->status->value ?? (string) $item->status) === 'rejected' ? 'bg-[#f5f5f7] text-[#6e6e73] border border-[#e7e7ea]' : '' }}
                                            ">
                                                {{ $item->status instanceof \BackedEnum ? $item->status->value : $item->status }}
                                            </span>
                                        </td>
                                        <td class="p-3.5 text-right whitespace-nowrap">
                                            <a
                                                href="{{ route('admin.moderation.show', $item) }}"
                                                class="px-3 py-1 rounded-full bg-[#dce8e2] text-[#315c50] hover:bg-[#315c50] hover:text-white font-semibold transition"
                                            >
                                                Inspect
                                            </a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="p-6 text-center text-[#6e6e73]">
                                            No listings found matching this filter.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($listings->hasPages())
                        <div class="p-4 border-t border-[#e7e7ea]">
                            {{ $listings->links() }}
                        </div>
                    @endif
                </div>
            </div>

            <!-- Right 4 Columns: Open Fraud Signals & Public Reports Feed -->
            <div class="lg:col-span-4 space-y-6 min-w-0">
                <!-- Open Fraud Signals Feed -->
                <div class="ere-panel p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-[#1d1d1f] flex items-center gap-1.5">
                            <span>🚨</span>
                            <span>Active Fraud Signals ({{ $openFraudSignals->count() }})</span>
                        </h3>
                    </div>

                    <div class="space-y-2.5">
                        @forelse($openFraudSignals as $sig)
                            <div class="p-3 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] text-xs space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-[#1d1d1f] uppercase tracking-tight text-[11px]">
                                        {{ str_replace('_', ' ', $sig->signal_type) }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase
                                        {{ $sig->severity === 'critical' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' }}
                                    ">
                                        {{ $sig->severity }}
                                    </span>
                                </div>
                                <p class="text-[#6e6e73] line-clamp-1">
                                    Property: <a href="{{ route('admin.moderation.show', $sig->listing_id) }}" class="text-[#315c50] underline font-semibold">{{ $sig->listing?->property?->title_en ?? "Listing #{$sig->listing_id}" }}</a>
                                </p>
                                <div class="text-[11px] text-[#6e6e73]">
                                    Confidence: {{ $sig->confidence_score }}% • {{ $sig->created_at->diffForHumans() }}
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-[#6e6e73] py-2">No open automated fraud signals.</p>
                        @endforelse
                    </div>
                </div>

                <!-- Open Public Reports Feed -->
                <div class="ere-panel p-5 space-y-3">
                    <div class="flex items-center justify-between">
                        <h3 class="text-sm font-semibold text-[#1d1d1f] flex items-center gap-1.5">
                            <span>🚩</span>
                            <span>User Reports ({{ $openReports->count() }})</span>
                        </h3>
                    </div>

                    <div class="space-y-2.5">
                        @forelse($openReports as $rep)
                            <div class="p-3 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] text-xs space-y-1.5">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-semibold text-rose-700 uppercase tracking-tight text-[11px]">
                                        {{ str_replace('_', ' ', $rep->reason_code) }}
                                    </span>
                                    <span class="text-[10px] text-[#6e6e73]">{{ $rep->created_at->diffForHumans() }}</span>
                                </div>
                                <p class="text-[#6e6e73] line-clamp-2">{{ $rep->description ?? 'No description provided.' }}</p>
                                <div class="pt-1 flex items-center justify-between">
                                    <span class="text-[11px] text-[#6e6e73]">Listing #{{ $rep->listing_id }}</span>
                                    <a href="{{ route('admin.moderation.show', $rep->listing_id) }}" class="text-[#315c50] font-semibold hover:underline">Inspect</a>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-[#6e6e73] py-2">No open user property reports.</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
