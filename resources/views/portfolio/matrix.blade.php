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
        <a href="{{ route('portfolio.dashboard') }}" class="btn haven-btn-press text-xs">
            &larr; {{ __('Back to KPI Dashboard') }}
        </a>
    </x-slot:actions>

    <div class="space-y-8">
        <!-- Buildings & Units Matrix -->
        <div class="space-y-8 haven-stagger">
            @forelse($properties as $property)
                <div class="haven-table-wrap overflow-hidden">
                    <!-- Property / Building Header -->
                    <div class="bg-[var(--surface-2)] px-6 sm:px-8 py-5 border-b border-[var(--line)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="min-w-0">
                            <div class="flex flex-wrap items-center gap-3">
                                <span class="font-display text-xl font-normal text-[var(--ink)] break-words">{{ $property->title_en }}</span>
                                <span class="haven-pill-neutral font-mono text-xs">
                                    {{ $property->property_code }}
                                </span>
                            </div>
                            <div class="text-xs text-[var(--muted)] mt-1 font-medium">
                                {{ $property->city?->name_en ?? 'Addis Ababa' }} • Owner: <strong class="text-[var(--ink)]">{{ $property->owner?->name }}</strong>
                            </div>
                        </div>

                        <div class="flex items-center gap-2 shrink-0">
                            <span class="haven-pill-neutral text-xs tabular-nums">
                                {{ $property->projectUnits->count() + $property->accommodationUnits->count() }} Sub-Units
                            </span>
                        </div>
                    </div>

                    <!-- Units Grid / Table -->
                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs text-[var(--ink)]">
                            <thead class="bg-[var(--surface-2)]/70 border-b border-[var(--line)] text-[var(--muted)] uppercase font-semibold tracking-wider text-[10px]">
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
                            <tbody class="divide-y divide-[var(--line)] bg-[var(--surface)]">
                                @php
                                    $activeLeases = $property->leases;
                                @endphp

                                @if($property->projectUnits->isNotEmpty())
                                    @foreach($property->projectUnits as $unit)
                                        @php
                                            $unitLease = $activeLeases->firstWhere('project_unit_id', $unit->id);
                                            $isOccupied = $unitLease !== null || $unit->status === 'contracted' || $unit->status === 'sold';
                                        @endphp
                                        <tr class="hover:bg-[var(--surface-2)]/70 transition-colors">
                                            <td class="px-6 sm:px-8 py-4 font-mono font-bold text-[var(--ink)]">
                                                {{ $unit->unit_number }}
                                            </td>
                                            <td class="px-6 py-4 font-medium text-[var(--muted)]">
                                                Floor {{ $unit->floor_number }}
                                            </td>
                                            <td class="px-6 py-4 font-medium text-[var(--muted)]">
                                                {{ $unit->bedrooms }} Bed • {{ $unit->bathrooms }} Bath
                                            </td>
                                            <td class="px-6 py-4 font-mono font-medium text-[var(--ink)]">
                                                {{ $unit->area_sqm }} m²
                                            </td>
                                            <td class="px-6 py-4">
                                                @if($isOccupied)
                                                    <span class="haven-pill text-[11px]">
                                                        ● Occupied
                                                    </span>
                                                @else
                                                    <span class="haven-pill-neutral text-[11px]">
                                                        ○ Vacant
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="px-6 py-4">
                                                @if($unitLease && $unitLease->tenant)
                                                    <span class="font-semibold text-[var(--ink)]">{{ $unitLease->tenant->name }}</span>
                                                    <span class="block text-[11px] text-[var(--muted)]">Expires @ethDate($unitLease->end_date)</span>
                                                @else
                                                    <span class="text-[var(--muted)] italic">None</span>
                                                @endif
                                            </td>
                                            <td class="px-6 sm:px-8 py-4 text-right font-mono font-semibold text-[var(--ink)] text-sm tabular-nums">
                                                ETB {{ number_format((float) ($unitLease?->monthly_rent_etb ?? $unit->price_etb), 2) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                @elseif($property->accommodationUnits->isNotEmpty())
                                    @foreach($property->accommodationUnits as $stayUnit)
                                        <tr class="hover:bg-[var(--surface-2)]/70 transition-colors">
                                            <td class="px-6 sm:px-8 py-4 font-mono font-bold text-[var(--accent)]">
                                                {{ $stayUnit->unit_number_or_code }}
                                            </td>
                                            <td class="px-6 py-4 text-[var(--muted)]">—</td>
                                            <td class="px-6 py-4 text-[var(--muted)] font-medium">Short Stay Unit</td>
                                            <td class="px-6 py-4 text-[var(--muted)]">—</td>
                                            <td class="px-6 py-4">
                                                <span class="haven-pill-neutral text-[11px] capitalize">
                                                    {{ $stayUnit->status }}
                                                </span>
                                            </td>
                                            <td class="px-6 py-4 text-[var(--muted)] italic">Guest Turn-over</td>
                                            <td class="px-6 sm:px-8 py-4 text-right font-mono text-[var(--ink)] font-semibold">Nightly Managed</td>
                                        </tr>
                                    @endforeach
                                @else
                                    {{-- Standalone Single-Unit Property --}}
                                    @php
                                        $wholeLease = $activeLeases->first();
                                    @endphp
                                    <tr class="hover:bg-[var(--surface-2)]/70 transition-colors">
                                        <td class="px-6 sm:px-8 py-4 font-mono font-bold text-[var(--ink)]">WHOLE-PROPERTY</td>
                                        <td class="px-6 py-4 font-medium text-[var(--muted)]">Standalone</td>
                                        <td class="px-6 py-4 font-medium text-[var(--muted)]">{{ $property->bedrooms ?? 1 }} Bed • {{ $property->bathrooms ?? 1 }} Bath</td>
                                        <td class="px-6 py-4 font-mono font-medium text-[var(--ink)]">{{ $property->built_up_area_sqm ?? $property->plot_area_sqm ?? '—' }} m²</td>
                                        <td class="px-6 py-4">
                                            @if($wholeLease)
                                                <span class="haven-pill text-[11px]">
                                                    ● Occupied
                                                </span>
                                            @else
                                                <span class="haven-pill-neutral text-[11px]">
                                                    ○ Vacant
                                                </span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4">
                                            @if($wholeLease && $wholeLease->tenant)
                                                <span class="font-semibold text-[var(--ink)]">{{ $wholeLease->tenant->name }}</span>
                                                <span class="block text-[11px] text-[var(--muted)]">Lease to @ethDate($wholeLease->end_date)</span>
                                            @else
                                                <span class="text-[var(--muted)] italic">None</span>
                                            @endif
                                        </td>
                                        <td class="px-6 sm:px-8 py-4 text-right font-mono font-semibold text-[var(--ink)] text-sm tabular-nums">
                                            ETB {{ number_format((float) ($wholeLease?->monthly_rent_etb ?? 0), 2) }}
                                        </td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div class="haven-card-muted border-dashed border-[var(--line)] p-12 text-center text-[var(--muted)] font-medium">
                    No managed buildings or multi-unit properties in portfolio.
                </div>
            @endforelse

            @if($properties->hasPages())
                <div class="p-4 border-t border-[var(--line)]">
                    {{ $properties->links() }}
                </div>
            @endif
        </div>
    </div>
</x-ere.dashboard-shell>
