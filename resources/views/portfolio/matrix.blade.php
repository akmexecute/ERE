<x-ere.dashboard-shell
    :title="__('Multi-Unit Portfolio Matrix')"
    :subtitle="__('Real-time occupancy status, unit specifications, tenant contracts, and rental values.')"
    activeWorkspace="portfolio"
    activeNav="portfolio"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => __('Portfolio Dashboard'), 'url' => route('portfolio.dashboard')],
        ['label' => __('Unit Matrix')]
    ]"
>
    <x-slot:actions>
        <a href="{{ route('portfolio.dashboard') }}" class="px-5 py-2.5 rounded-full border border-[#e7e7ea] bg-white hover:bg-[#f5f5f7] text-[#1d1d1f] text-xs font-semibold transition">
            &larr; {{ __('Back to KPI Dashboard') }}
        </a>
    </x-slot:actions>

    <div class="space-y-8">
        <!-- Buildings & Units Matrix -->
        <div class="space-y-8">
            @forelse($properties as $property)
                <div class="ere-panel ere-table-shell overflow-hidden">
                    <!-- Property / Building Header -->
                    <div class="bg-[#f5f5f7] px-6 sm:px-8 py-5 border-b border-[#e7e7ea] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="text-xl font-semibold text-[#1d1d1f] font-display break-words">{{ $property->title_en }}</span>
                                <span class="font-mono text-xs font-semibold text-[#6e6e73] bg-white px-2.5 py-0.5 rounded-full border border-[#e7e7ea]">
                                    {{ $property->property_code }}
                                </span>
                            </div>
                            <div class="text-xs text-[#6e6e73] mt-1 font-medium">
                                {{ $property->city?->name_en ?? 'Addis Ababa' }} • Owner: <strong class="text-[#1d1d1f]">{{ $property->owner?->name }}</strong>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <span class="text-xs font-semibold px-3 py-1 rounded-full bg-white text-[#1d1d1f] border border-[#e7e7ea]">
                                {{ $property->projectUnits->count() + $property->accommodationUnits->count() }} Sub-Units
                            </span>
                        </div>
                    </div>

                    <!-- Units Grid / Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-[#1d1d1f]">
                            <thead class="bg-[#f5f5f7]/70 border-b border-[#e7e7ea] text-[#6e6e73] uppercase font-semibold tracking-wider text-[10px]">
                                <tr>
                                    <th class="px-6 sm:px-8 py-3.5">Unit Code</th>
                                    <th class="px-6 py-3.5">Floor</th>
                                    <th class="px-6 py-3.5">Beds / Baths</th>
                                    <th class="px-6 py-3.5">Area (m²)</th>
                                    <th class="px-6 py-3.5">Occupancy Status</th>
                                    <th class="px-6 py-3.5">Current Occupant / Tenant</th>
                                    <th class="px-6 sm:px-8 py-3.5 text-right">Rent / Month (ETB)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[#e7e7ea]">
                                @php
                                    $activeLeases = $property->leases;
                                @endphp

                                @if($property->projectUnits->isNotEmpty())
                                    @foreach($property->projectUnits as $unit)
                                        @php
                                            $unitLease = $activeLeases->firstWhere('project_unit_id', $unit->id);
                                            $isOccupied = $unitLease !== null || $unit->status === 'contracted' || $unit->status === 'sold';
                                        @endphp
                                        <tr class="hover:bg-[#f5f5f7]/70 transition">
                                            <td class="px-6 sm:px-8 py-4 font-mono font-bold text-[#1d1d1f]">
                                                {{ $unit->unit_number }}
                                            </td>
                                            <td class="px-6 py-4 font-medium text-[#6e6e73]">
                                                Floor {{ $unit->floor_number }}
                                            </td>
                                            <td class="px-6 py-4 font-medium text-[#6e6e73]">
                                                {{ $unit->bedrooms }} Bed • {{ $unit->bathrooms }} Bath
                                            </td>
                                            <td class="px-6 py-4 font-mono font-medium text-[#1d1d1f]">
                                                {{ $unit->area_sqm }} m²
                                            </td>
                                            <td class="px-6 py-4">
                                                @if($isOccupied)
                                                    <span class="px-3 py-1 rounded-full text-[11px] font-semibold bg-[#dce8e2] text-[#315c50]">
                                                        ● Occupied
                                                    </span>
                                                @else
                                                    <span class="px-3 py-1 rounded-full text-[11px] font-semibold bg-[#f5f5f7] text-[#6e6e73] border border-[#e7e7ea]">
                                                        ○ Vacant
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4">
                                                @if($unitLease && $unitLease->tenant)
                                                    <span class="font-semibold text-[#1d1d1f]">{{ $unitLease->tenant->name }}</span>
                                                    <span class="block text-[11px] text-[#6e6e73]">Expires @ethDate($unitLease->end_date)</span>
                                                @else
                                                    <span class="text-[#6e6e73] italic">None</span>
                                                @endif
                                            </td>
                                            <td class="px-6 sm:px-8 py-4 text-right font-mono font-semibold text-[#1d1d1f] text-sm">
                                                ETB {{ number_format((float) ($unitLease?->monthly_rent_etb ?? $unit->price_etb), 2) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                @elseif($property->accommodationUnits->isNotEmpty())
                                    @foreach($property->accommodationUnits as $stayUnit)
                                        <tr class="hover:bg-[#f5f5f7]/70 transition">
                                            <td class="px-6 sm:px-8 py-4 font-mono font-bold text-[#315c50]">
                                                {{ $stayUnit->unit_number_or_code }}
                                            </td>
                                            <td class="px-6 py-4 text-[#6e6e73]">—</td>
                                            <td class="px-6 py-4 text-[#6e6e73] font-medium">Short Stay Unit</td>
                                            <td class="px-6 py-4 text-[#6e6e73]">—</td>
                                            <td class="px-6 py-4">
                                                <span class="px-3 py-1 rounded-full text-[11px] font-semibold bg-[#ece8df] text-[#1d1d1f] border border-[#e7e7ea] capitalize">
                                                    {{ $stayUnit->status }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-[#6e6e73] italic">Guest Turn-over</td>
                                            <td class="px-6 sm:px-8 py-4 text-right font-mono text-[#1d1d1f] font-semibold">Nightly Managed</td>
                                        </tr>
                                    @endforeach
                                @else
                                    {{-- Standalone Single-Unit Property --}}
                                    @php
                                        $wholeLease = $activeLeases->first();
                                    @endphp
                                    <tr class="hover:bg-[#f5f5f7]/70 transition">
                                        <td class="px-6 sm:px-8 py-4 font-mono font-bold text-[#1d1d1f]">WHOLE-PROPERTY</td>
                                        <td class="px-6 py-4 font-medium text-[#6e6e73]">Standalone</td>
                                        <td class="px-6 py-4 font-medium text-[#6e6e73]">{{ $property->bedrooms ?? 1 }} Bed • {{ $property->bathrooms ?? 1 }} Bath</td>
                                        <td class="px-6 py-4 font-mono font-medium text-[#1d1d1f]">{{ $property->built_up_area_sqm ?? $property->plot_area_sqm ?? '—' }} m²</td>
                                        <td class="px-6 py-4">
                                            @if($wholeLease)
                                                <span class="px-3 py-1 rounded-full text-[11px] font-semibold bg-[#dce8e2] text-[#315c50]">
                                                    ● Occupied
                                                </span>
                                            @else
                                                <span class="px-3 py-1 rounded-full text-[11px] font-semibold bg-[#f5f5f7] text-[#6e6e73] border border-[#e7e7ea]">
                                                    ○ Vacant
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4">
                                            @if($wholeLease && $wholeLease->tenant)
                                                <span class="font-semibold text-[#1d1d1f]">{{ $wholeLease->tenant->name }}</span>
                                                <span class="block text-[11px] text-[#6e6e73]">Lease to @ethDate($wholeLease->end_date)</span>
                                            @else
                                                <span class="text-[#6e6e73] italic">None</span>
                                            @endif
                                        </td>
                                        <td class="px-6 sm:px-8 py-4 text-right font-mono font-semibold text-[#1d1d1f] text-sm">
                                            ETB {{ number_format((float) ($wholeLease?->monthly_rent_etb ?? 0), 2) }}
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div class="ere-panel border-dashed border-[#e7e7ea] p-12 text-center text-[#6e6e73] font-medium">
                    No managed buildings or multi-unit properties in portfolio.
                </div>
            @endforelse

            @if($properties->hasPages())
                <div class="p-4 border-t border-[#e7e7ea]">
                    {{ $properties->links() }}
                </div>
            @endif
        </div>
    </div>
</x-ere.dashboard-shell>
