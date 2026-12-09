<x-app-layout>
    <div class="bg-[var(--bg)] min-h-screen text-[var(--ink)]">
        <!-- Full-Width Dark Navy Page Hero -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 sm:py-10">
                <div class="flex flex-wrap items-end justify-between gap-4 haven-reveal">
                    <div class="min-w-0">
                        <nav class="haven-breadcrumb mb-3 text-white/75">
                            <a href="{{ route('admin.dashboard') }}" class="hover:text-white transition-colors">Admin</a>
                            <span class="text-white/40">/</span>
                            <span>Geospatial Intelligence</span>
                            <span class="text-white/40">/</span>
                            <span class="text-white font-semibold">PostGIS Heatmaps</span>
                        </nav>
                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-semibold font-display text-white tracking-tight">Neighborhood ETB/m² Asking-Price Heatmaps (Module 34.2)</h1>
                        <p class="text-sm text-white/75 mt-1.5">Spatial asking-price aggregations computed from platform listing inventory across Ethiopian sub-cities and neighborhoods.</p>
                    </div>

                    <div class="flex items-center gap-2 shrink-0">
                        <form method="POST" action="{{ route('admin.gis.heatmaps.recalculate') }}">
                            @csrf
                            <input type="hidden" name="transaction_mode" value="{{ $selectedMode }}">
                            <button
                                type="submit"
                                class="btn btn-primary haven-btn-press inline-flex items-center gap-1.5 text-xs cursor-pointer"
                            >
                                <span>⚡</span> Recalculate Aggregations
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 space-y-6">

            @if(session('success'))
                <div class="p-4 rounded-2xl bg-[var(--accent-soft)]/65 border border-[var(--accent)]/20 text-xs text-[var(--accent)] font-semibold haven-fade">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Mandatory Attribution Disclosure Banner (SRS Sections 37 & 127) -->
            <div class="haven-card-muted p-4 text-xs text-[var(--ink)] space-y-1 haven-reveal">
                <div class="font-semibold flex items-center gap-1.5">
                    <span>⚠️</span> Mandatory Regulatory Attribution (SRS Module 34.2)
                </div>
                <div class="text-[var(--muted)]">
                    <strong class="text-[var(--ink)]">Platform Asking Price Indicator:</strong> Values are derived exclusively from active platform listing asking prices and do not constitute certified government tax assessments or municipal land registry transaction valuations.
                </div>
            </div>

            <!-- Transaction Mode Tabs & Summary Stats -->
            <div class="haven-card flex flex-wrap items-center justify-between gap-4 p-4 haven-reveal">
                <div class="inline-flex flex-wrap rounded-full bg-[var(--surface-2)] border border-[var(--line)] p-1">
                    @foreach(['BUY' => 'Sales (BUY)', 'RENT' => 'Rentals (RENT)', 'LEASE' => 'Commercial (LEASE)'] as $modeKey => $modeLabel)
                        <a
                            href="{{ route('admin.gis.heatmaps.index', ['transaction_mode' => $modeKey]) }}"
                            class="px-4 py-1.5 rounded-full text-xs font-semibold transition {{ $selectedMode === $modeKey ? 'bg-[var(--ink)] text-[var(--surface)]' : 'text-[var(--muted)] hover:text-[var(--ink)]' }}"
                        >
                            {{ $modeLabel }}
                        </a>
                    @endforeach
                </div>

                <div class="text-xs text-[var(--muted)]">
                    Neighborhoods Covered: <strong class="text-[var(--ink)] font-mono">{{ $totalLocationsCovered }}</strong>
                </div>
            </div>

            <!-- Heatmaps Aggregation Table -->
            <div class="haven-table-wrap haven-reveal">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-[var(--line)] bg-[var(--surface-2)] text-[var(--muted)] uppercase text-[11px]">
                                <th class="p-3.5 pl-6 font-semibold">Neighborhood / Sub-City</th>
                                <th class="p-3.5 font-semibold text-center">Sample Size</th>
                                <th class="p-3.5 font-semibold text-right">Avg ETB/m²</th>
                                <th class="p-3.5 font-semibold text-right">Median ETB/m²</th>
                                <th class="p-3.5 font-semibold text-right">Min &ndash; Max ETB/m²</th>
                                <th class="p-3.5 font-semibold text-center">Price Tier</th>
                                <th class="p-3.5 pr-6 font-semibold text-right">Snapshot Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--line)] text-[var(--ink)]">
                            @forelse($heatmaps as $hm)
                                <tr class="hover:bg-[var(--surface-2)]/70 transition">
                                    <td class="p-3.5 pl-6">
                                        <div class="font-semibold text-[var(--ink)]">{{ $hm->location?->name_en ?? 'Location #' . $hm->location_id }}</div>
                                        @if($hm->location?->name_am)
                                            <div class="text-[11px] text-[var(--muted)] font-ethiopic">{{ $hm->location->name_am }}</div>
                                        @endif
                                        <div class="text-[10px] text-[var(--muted)] font-mono">
                                            Lat: {{ number_format((float) $hm->center_latitude, 4) }}, Lng: {{ number_format((float) $hm->center_longitude, 4) }}
                                        </div>
                                    </td>
                                    <td class="p-3.5 text-center font-mono font-semibold text-[var(--ink)]">
                                        {{ $hm->sample_size }} listings
                                    </td>
                                    <td class="p-3.5 text-right font-mono font-semibold text-[var(--ink)]">
                                        {{ number_format((float) $hm->avg_price_per_sqm_etb, 2) }}
                                    </td>
                                    <td class="p-3.5 text-right font-mono font-semibold text-[var(--accent)]">
                                        {{ number_format((float) $hm->median_price_per_sqm_etb, 2) }}
                                    </td>
                                    <td class="p-3.5 text-right font-mono text-[var(--muted)] text-[11px]">
                                        {{ number_format((float) $hm->min_price_per_sqm_etb, 0) }} &ndash; {{ number_format((float) $hm->max_price_per_sqm_etb, 0) }}
                                    </td>
                                    <td class="p-3.5 text-center">
                                        @php
                                            $tierColors = [
                                                1 => 'bg-[var(--accent-soft)] text-[var(--accent)] border-[var(--accent)]/20',
                                                2 => 'bg-emerald-50 dark:bg-emerald-950/30 text-emerald-800 dark:text-emerald-300 border-emerald-200 dark:border-emerald-800/50',
                                                3 => 'bg-amber-100 dark:bg-amber-950/40 text-amber-900 dark:text-amber-300 border-amber-300 dark:border-amber-800/50',
                                                4 => 'bg-orange-100 dark:bg-orange-950/40 text-orange-900 dark:text-orange-300 border-orange-300 dark:border-orange-800/50',
                                                5 => 'bg-rose-100 dark:bg-rose-950/40 text-rose-900 dark:text-rose-300 border-rose-300 dark:border-rose-800/50',
                                            ];
                                            $tierClass = $tierColors[$hm->price_tier] ?? 'bg-[var(--surface-2)] text-[var(--ink)] border-[var(--line)]';
                                        @endphp
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold border uppercase tracking-wider {{ $tierClass }}">
                                            Tier {{ $hm->price_tier }}
                                        </span>
                                    </td>
                                    <td class="p-3.5 pr-6 text-right font-mono text-[var(--muted)] text-[11px]">
                                        {{ $hm->snapshot_date?->format('Y-m-d') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="p-8 text-center text-[var(--muted)]">
                                        No aggregated heatmap records computed for [{{ $selectedMode }}] yet.
                                        Click "Recalculate Aggregations" above to aggregate platform listing prices.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($heatmaps->hasPages())
                    <div class="p-4 border-t border-[var(--line)]">
                        {{ $heatmaps->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>

