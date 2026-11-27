<x-app-layout>
    <div class="bg-[#f5f5f7] min-h-screen py-8 px-4 sm:px-6 lg:px-8 text-[#1d1d1f]">
        <div class="max-w-7xl mx-auto space-y-6">

            <!-- Breadcrumbs & Header -->
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex items-center gap-2 text-xs text-[#6e6e73] mb-1">
                        <a href="{{ route('admin.dashboard') }}" class="hover:text-[#315c50] transition">Admin</a>
                        <span>/</span>
                        <span>Geospatial Intelligence</span>
                        <span>/</span>
                        <span class="text-[#1d1d1f] font-semibold">PostGIS Heatmaps</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-semibold text-[#1d1d1f] tracking-tight">Neighborhood ETB/m² Asking-Price Heatmaps (Module 34.2)</h1>
                    <p class="text-xs text-[#6e6e73] mt-1">Spatial asking-price aggregations computed from platform listing inventory across Ethiopian sub-cities and neighborhoods.</p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <form method="POST" action="{{ route('admin.gis.heatmaps.recalculate') }}">
                        @csrf
                        <input type="hidden" name="transaction_mode" value="{{ $selectedMode }}">
                        <button
                            type="submit"
                            class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition flex items-center gap-1.5 cursor-pointer"
                        >
                            <span>⚡</span> Recalculate Aggregations
                        </button>
                    </form>
                </div>
            </div>

            @if(session('success'))
                <div class="p-4 rounded-2xl bg-[#dce8e2]/65 border border-[#315c50]/20 text-xs text-[#315c50] font-semibold">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Mandatory Attribution Disclosure Banner (SRS Sections 37 & 127) -->
            <div class="p-4 rounded-2xl bg-[#ece8df] border border-[#e7e7ea] text-xs text-[#1d1d1f] space-y-1">
                <div class="font-semibold flex items-center gap-1.5">
                    <span>⚠️</span> Mandatory Regulatory Attribution (SRS Module 34.2)
                </div>
                <div class="text-[#6e6e73]">
                    <strong class="text-[#1d1d1f]">Platform Asking Price Indicator:</strong> Values are derived exclusively from active platform listing asking prices and do not constitute certified government tax assessments or municipal land registry transaction valuations.
                </div>
            </div>

            <!-- Transaction Mode Tabs & Summary Stats -->
            <div class="ere-panel flex flex-wrap items-center justify-between gap-4 p-4">
                <div class="inline-flex flex-wrap rounded-full bg-[#f5f5f7] border border-[#e7e7ea] p-1">
                    @foreach(['BUY' => 'Sales (BUY)', 'RENT' => 'Rentals (RENT)', 'LEASE' => 'Commercial (LEASE)'] as $modeKey => $modeLabel)
                        <a
                            href="{{ route('admin.gis.heatmaps.index', ['transaction_mode' => $modeKey]) }}"
                            class="px-4 py-1.5 rounded-full text-xs font-semibold transition {{ $selectedMode === $modeKey ? 'bg-[#1d1d1f] text-white' : 'text-[#6e6e73] hover:text-[#1d1d1f]' }}"
                        >
                            {{ $modeLabel }}
                        </a>
                    @endforeach
                </div>

                <div class="text-xs text-[#6e6e73]">
                    Neighborhoods Covered: <strong class="text-[#1d1d1f] font-mono">{{ $totalLocationsCovered }}</strong>
                </div>
            </div>

            <!-- Heatmaps Aggregation Table -->
            <div class="ere-panel ere-table-shell overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-[#e7e7ea] bg-[#f5f5f7] text-[#6e6e73] uppercase text-[11px]">
                                <th class="p-3.5 pl-6 font-semibold">Neighborhood / Sub-City</th>
                                <th class="p-3.5 font-semibold text-center">Sample Size</th>
                                <th class="p-3.5 font-semibold text-right">Avg ETB/m²</th>
                                <th class="p-3.5 font-semibold text-right">Median ETB/m²</th>
                                <th class="p-3.5 font-semibold text-right">Min &ndash; Max ETB/m²</th>
                                <th class="p-3.5 font-semibold text-center">Price Tier</th>
                                <th class="p-3.5 pr-6 font-semibold text-right">Snapshot Date</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e7e7ea] text-[#1d1d1f]">
                            @forelse($heatmaps as $hm)
                                <tr class="hover:bg-[#f5f5f7]/70 transition">
                                    <td class="p-3.5 pl-6">
                                        <div class="font-semibold text-[#1d1d1f]">{{ $hm->location?->name_en ?? 'Location #' . $hm->location_id }}</div>
                                        @if($hm->location?->name_am)
                                            <div class="text-[11px] text-[#6e6e73] font-ethiopic">{{ $hm->location->name_am }}</div>
                                        @endif
                                        <div class="text-[10px] text-[#6e6e73] font-mono">
                                            Lat: {{ number_format((float) $hm->center_latitude, 4) }}, Lng: {{ number_format((float) $hm->center_longitude, 4) }}
                                        </div>
                                    </td>
                                    <td class="p-3.5 text-center font-mono font-semibold text-[#1d1d1f]">
                                        {{ $hm->sample_size }} listings
                                    </td>
                                    <td class="p-3.5 text-right font-mono font-semibold text-[#1d1d1f]">
                                        {{ number_format((float) $hm->avg_price_per_sqm_etb, 2) }}
                                    </td>
                                    <td class="p-3.5 text-right font-mono font-semibold text-[#315c50]">
                                        {{ number_format((float) $hm->median_price_per_sqm_etb, 2) }}
                                    </td>
                                    <td class="p-3.5 text-right font-mono text-[#6e6e73] text-[11px]">
                                        {{ number_format((float) $hm->min_price_per_sqm_etb, 0) }} &ndash; {{ number_format((float) $hm->max_price_per_sqm_etb, 0) }}
                                    </td>
                                    <td class="p-3.5 text-center">
                                        @php
                                            $tierColors = [
                                                1 => 'bg-[#dce8e2] text-[#315c50] border-[#315c50]/20',
                                                2 => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                                3 => 'bg-amber-100 text-amber-900 border-amber-300',
                                                4 => 'bg-orange-100 text-orange-900 border-orange-300',
                                                5 => 'bg-rose-100 text-rose-900 border-rose-300',
                                            ];
                                            $tierClass = $tierColors[$hm->price_tier] ?? 'bg-[#f5f5f7] text-[#1d1d1f] border-[#e7e7ea]';
                                        @endphp
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold border uppercase tracking-wider {{ $tierClass }}">
                                            Tier {{ $hm->price_tier }}
                                        </span>
                                    </td>
                                    <td class="p-3.5 pr-6 text-right font-mono text-[#6e6e73] text-[11px]">
                                        {{ $hm->snapshot_date?->format('Y-m-d') }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="p-8 text-center text-[#6e6e73]">
                                        No aggregated heatmap records computed for [{{ $selectedMode }}] yet.
                                        Click "Recalculate Aggregations" above to aggregate platform listing prices.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($heatmaps->hasPages())
                    <div class="p-4 border-t border-[#e7e7ea]">
                        {{ $heatmaps->links() }}
                    </div>
                @endif
            </div>

        </div>
    </div>
</x-app-layout>

