<x-app-layout>
    <div class="bg-[var(--bg)] min-h-screen" x-data="{ newMandateModal: false }">
        <!-- Dark Architectural Navy Hero Banner -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10">
                <nav class="haven-breadcrumb mb-3">
                    <a href="{{ route('portfolio.dashboard') }}">Portfolio Dashboard</a>
                    <span>/</span>
                    <span class="font-semibold">Management Mandates</span>
                </nav>
                <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                    <div>
                        <h1 class="font-display text-3xl sm:text-4xl font-extrabold text-white tracking-tight">Property Management Mandates</h1>
                        <p class="text-sm text-white/80 mt-1.5 max-w-2xl">Legally binding management agreements connecting property owners, management firms, and fee structures.</p>
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <button
                            type="button"
                            @click="newMandateModal = true"
                            class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                        >
                            + Register Management Mandate
                        </button>
                    </div>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 space-y-8">
        @if ($errors->any())
            <div class="haven-fade p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-800 dark:text-rose-200 text-xs space-y-1">
                <div class="font-bold">Mandate validation error:</div>
                <ul class="list-disc list-inside">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Mandates Table -->
        <div class="haven-table-wrap haven-reveal overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-[var(--ink)]">
                    <thead class="bg-[var(--surface-2)] border-b border-[var(--line)] text-[var(--muted)] uppercase font-semibold">
                        <tr>
                            <th class="px-6 py-3.5">Mandate Code</th>
                            <th class="px-6 py-3.5">Property & Location</th>
                            <th class="px-6 py-3.5">Property Owner</th>
                            <th class="px-6 py-3.5">Management Firm / Branch</th>
                            <th class="px-6 py-3.5">Commission / Fee</th>
                            <th class="px-6 py-3.5">Term Dates</th>
                            <th class="px-6 py-3.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)] bg-[var(--surface)]">
                        @forelse($mandates as $mandate)
                            <tr class="hover:bg-[var(--surface-2)]/70 transition-colors">
                                <td class="px-6 py-4 font-mono font-bold text-[var(--accent)]">
                                    {{ $mandate->mandate_code }}
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-[var(--ink)]">{{ $mandate->property?->title_en ?? 'Property #'.$mandate->property_id }}</div>
                                    <div class="text-[11px] text-[var(--muted)] font-mono">{{ $mandate->property?->property_code }}</div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="font-medium text-[var(--ink)]">{{ $mandate->owner?->name }}</span>
                                    <span class="block text-[11px] text-[var(--muted)] font-mono">{{ $mandate->owner?->phone }}</span>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="font-semibold text-[var(--ink)]">{{ $mandate->company?->legal_name }}</div>
                                    <span class="text-[11px] text-[var(--muted)]">{{ $mandate->branch?->name_en ?? 'Head Office' }}</span>
                                </td>
                                <td class="px-6 py-4 font-mono font-bold text-[var(--accent)] tabular-nums">
                                    {{ $mandate->management_fee_pct }}%
                                </td>
                                <td class="px-6 py-4">
                                    <div>@ethDate($mandate->start_date)</div>
                                    <span class="text-[11px] text-[var(--muted)]">
                                        @if($mandate->end_date)
                                            to @ethDate($mandate->end_date)
                                        @else
                                            to Ongoing
                                        @endif
                                    </span>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="haven-pill text-[11px]">
                                        {{ $mandate->status->label() }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-6 py-12 text-center text-[var(--muted)]">
                                    No property management mandates found. Click "+ Register Management Mandate" to create one.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($mandates->hasPages())
                <div class="p-4 border-t border-[var(--line)] bg-[var(--surface-2)]/40">
                    {{ $mandates->links() }}
                </div>
            @endif
        </div>

        <!-- New Mandate Modal -->
        <div
            x-show="newMandateModal"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div
                @click.outside="newMandateModal = false"
                class="haven-modal-in haven-card shadow-xl max-w-lg w-full p-6 space-y-5"
            >
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h3 class="font-display text-lg font-normal text-[var(--ink)]">Appoint Property Management Mandate</h3>
                    <button type="button" @click="newMandateModal = false" class="text-[var(--muted)] hover:text-[var(--ink)] font-bold text-lg cursor-pointer">&times;</button>
                </div>

                <form method="POST" action="{{ route('portfolio.mandates.store') }}" class="space-y-4">
                    @csrf

                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1">Select Property <span class="text-rose-600">*</span></label>
                        <select name="property_id" required class="haven-select w-full max-w-full min-w-0 truncate text-xs">
                            @foreach($properties as $prop)
                                <option value="{{ $prop->id }}">{{ \Illuminate\Support\Str::limit($prop->title_en, 55) }} ({{ $prop->property_code }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1">Management Company <span class="text-rose-600">*</span></label>
                        <select name="company_id" required class="haven-select w-full max-w-full min-w-0 truncate text-xs">
                            @foreach($companies as $comp)
                                <option value="{{ $comp->id }}">{{ $comp->legal_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1">Management Fee Percentage (0–100%) <span class="text-rose-600">*</span></label>
                        <div class="relative">
                            <input type="number" step="0.01" min="0" max="100" name="management_fee_pct" value="10.00" required class="haven-input w-full text-xs pl-3 pr-8 font-mono">
                            <span class="absolute inset-y-0 right-0 pr-3 flex items-center text-xs text-[var(--muted)]">%</span>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1">Start Date <span class="text-rose-600">*</span></label>
                            <input type="date" name="start_date" required value="{{ date('Y-m-d') }}" class="haven-input w-full text-xs">
                        </div>
                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1">End Date (Optional)</label>
                            <input type="date" name="end_date" class="haven-input w-full text-xs">
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1">Mandate Terms & Covenants</label>
                        <textarea name="terms" rows="3" placeholder="Full service management including tenant vetting, rent collection, and maintenance dispatch..." class="haven-textarea w-full text-xs"></textarea>
                    </div>

                    <div class="pt-3 border-t border-[var(--line)] flex items-center justify-end gap-2">
                        <button type="button" @click="newMandateModal = false" class="btn haven-btn-press text-xs cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-primary haven-btn-press text-xs cursor-pointer">
                            Save Mandate
                        </button>
                    </div>
                </form>
            </div>
        </div>
        </div>
    </div>
</x-app-layout>
