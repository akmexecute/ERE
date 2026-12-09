<x-app-layout>
    <x-slot name="title">Property Comparison Matrix — Ethiopian Real Estate Marketplace</x-slot>

    <section class="haven-page-hero">
        <div class="wrap flex flex-wrap items-end justify-between gap-5">
            <div class="space-y-2 max-w-2xl haven-fade">
                <nav class="haven-breadcrumb mb-1">
                    <a href="{{ url('/') }}">Home</a>
                    <span>/</span>
                    <a href="{{ url('/search') }}">Marketplace</a>
                    <span>/</span>
                    <span class="text-[var(--ink)] font-semibold">Side-by-Side Comparison</span>
                </nav>
                <span class="haven-pill">Decision Matrix</span>
                <h1 class="text-2xl sm:text-4xl font-extrabold text-[var(--ink)] tracking-[-0.035em]">
                    Property Comparison Matrix
                </h1>
                <p class="text-xs sm:text-sm text-[var(--muted)] leading-relaxed">
                    Compare up to 4 verified residential or commercial properties side-by-side across price, cost per square meter, verification level, and layout specifications.
                </p>
            </div>

            <div class="flex items-center gap-2.5 shrink-0">
                <a href="{{ url('/search') }}" class="btn btn-primary small">
                    Browse More Listings ↗
                </a>
            </div>
        </div>
    </section>

    <div class="py-10 bg-[var(--bg)] min-h-[60vh]">
        <div class="wrap space-y-6">
        @if(count($items) === 0)
            <div class="haven-card haven-reveal p-12 text-center max-w-md mx-auto space-y-4 my-8">
                <div class="w-16 h-16 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] flex items-center justify-center mx-auto"><x-ere.icon name="scale" /></div>
                <h2 class="text-lg font-bold text-[var(--ink)]">No Properties Selected</h2>
                <p class="text-xs text-[var(--muted)] leading-relaxed">
                    You have not added any properties to the matrix yet. Browse our marketplace listings and click "Compare" to evaluate up to 4 properties side-by-side.
                </p>
                <div class="pt-2">
                    <a href="{{ url('/search') }}" class="btn btn-primary small">Explore Marketplace Listings ↗</a>
                </div>
            </div>
        @else
            <div class="haven-table-wrap haven-reveal">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="border-b border-[var(--line)] bg-[var(--surface-2)]">
                                <th class="py-4 px-6 font-bold text-[var(--muted)] uppercase tracking-wider text-[11px] w-48 shrink-0">
                                    Metric / Spec
                                </th>
                                @foreach($items as $item)
                                    @php
                                        $remainingIds = array_filter(array_column($items, 'id'), fn($id) => $id !== $item['id']);
                                        $removeUrl = route('marketplace.compare', ['ids' => $remainingIds]);
                                    @endphp
                                    <th class="py-4 px-6 text-left align-top min-w-[240px] max-w-[280px]">
                                        <div class="space-y-2.5">
                                            @if(!empty($item['primary_image']))
                                                <div class="h-36 rounded-[16px] overflow-hidden bg-[var(--surface)] border border-[var(--line)]">
                                                    <img
                                                        src="{{ asset('storage/' . $item['primary_image']) }}"
                                                        alt="{{ $item['title'] }}"
                                                        class="w-full h-full object-cover transition-transform duration-500 hover:scale-105"
                                                    >
                                                </div>
                                            @else
                                                <div class="h-36 rounded-[16px] bg-[var(--surface)] border border-[var(--line)] flex items-center justify-center text-[var(--muted)]">
                                                    <x-ere.icon name="building-2" />
                                                </div>
                                            @endif

                                            <div class="flex items-start justify-between gap-2">
                                                <div>
                                                    <span class="font-mono text-[10px] text-[var(--muted)]">{{ $item['property_code'] }}</span>
                                                    <h3 class="text-xs font-bold text-[var(--ink)] leading-tight mt-0.5">
                                                        {{ $item['title'] }}
                                                    </h3>
                                                    <p class="text-[11px] text-[var(--muted)] mt-0.5 inline-flex items-center gap-1"><x-ere.icon name="map-pin" /> <span>{{ $item['location_label'] }}</span></p>
                                                </div>
                                                <a
                                                    href="{{ $removeUrl }}"
                                                    class="icon-btn !w-7 !h-7 text-xs hover:text-rose-500"
                                                    title="Remove from comparison"
                                                    aria-label="Remove from comparison"
                                                >
                                                    <x-ere.icon name="x" />
                                                </a>
                                            </div>
                                        </div>
                                    </th>
                                @endforeach

                                @for($i = count($items); $i < 4; $i++)
                                    <th class="py-4 px-6 text-center align-middle min-w-[200px] border-l border-dashed border-[var(--line)] text-[var(--muted)]">
                                        <div class="space-y-2 py-6">
                                            <span class="w-10 h-10 rounded-full bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center justify-center mx-auto"><x-ere.icon name="plus" /></span>
                                            <p class="text-[11px] font-medium text-[var(--muted)]">Slot {{ $i + 1 }} Empty</p>
                                            <a href="{{ url('/search') }}" class="text-[11px] font-semibold text-[var(--accent)] hover:underline">
                                                Add Listing →
                                            </a>
                                        </div>
                                    </th>
                                @endfor
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-[var(--line)]">
                            <!-- Asking Price Row -->
                            <tr>
                                <td class="py-3.5 px-6 font-semibold text-[var(--ink-2)] bg-[var(--surface-2)]">
                                    Asking Price (ETB)
                                </td>
                                @foreach($items as $item)
                                    @php $isLowest = ($highlights['lowest_price_id'] === $item['id']); @endphp
                                    <td class="py-3.5 px-6 {{ $isLowest ? 'bg-[var(--accent-soft)]/50' : '' }}">
                                        <div class="text-sm font-extrabold text-[var(--ink)]">
                                            {{ \App\Support\Money\EtbFormatter::format($item['price_etb']) }}
                                        </div>
                                        @if($isLowest)
                                            <span class="haven-pill inline-flex items-center gap-1 mt-1 py-0.5 px-2.5 text-[10px]">
                                                <x-ere.icon name="star" :filled="true" />
                                                <span>Lowest Price</span>
                                            </span>
                                        @endif
                                    </td>
                                @endforeach
                                @for($i = count($items); $i < 4; $i++)
                                    <td class="border-l border-dashed border-[var(--line)]"></td>
                                @endfor
                            </tr>

                            <!-- Price per m² Row -->
                            <tr>
                                <td class="py-3.5 px-6 font-semibold text-[var(--ink-2)] bg-[var(--surface-2)]">
                                    Price / m²
                                </td>
                                @foreach($items as $item)
                                    @php $isLowestSqm = ($highlights['lowest_price_per_sqm_id'] === $item['id']); @endphp
                                    <td class="py-3.5 px-6 {{ $isLowestSqm ? 'bg-[var(--accent-soft)]/50' : '' }}">
                                        @if($item['price_per_sqm_etb'])
                                            <div class="font-semibold text-[var(--accent)]">
                                                {{ \App\Support\Money\EtbFormatter::format($item['price_per_sqm_etb']) }}/m²
                                            </div>
                                            @if($isLowestSqm)
                                                <span class="haven-pill inline-flex items-center gap-1 mt-1 py-0.5 px-2.5 text-[10px]">
                                                    <x-ere.icon name="star" :filled="true" />
                                                    <span>Best Value / m²</span>
                                                </span>
                                            @endif
                                        @else
                                            <span class="text-[var(--muted)]">N/A</span>
                                        @endif
                                    </td>
                                @endforeach
                                @for($i = count($items); $i < 4; $i++)
                                    <td class="border-l border-dashed border-[var(--line)]"></td>
                                @endfor
                            </tr>

                            <!-- Area Row -->
                            <tr>
                                <td class="py-3.5 px-6 font-semibold text-[var(--ink-2)] bg-[var(--surface-2)]">
                                    Area (m²)
                                </td>
                                @foreach($items as $item)
                                    @php $isLargest = ($highlights['largest_area_id'] === $item['id']); @endphp
                                    <td class="py-3.5 px-6 {{ $isLargest ? 'bg-[var(--accent-soft)]/50' : '' }}">
                                        @if($item['area_sqm'])
                                            <div class="font-bold text-[var(--ink)]">
                                                {{ number_format((float)$item['area_sqm'], 1) }} m²
                                            </div>
                                            @if($isLargest)
                                                <span class="haven-pill inline-flex items-center gap-1 mt-1 py-0.5 px-2.5 text-[10px]">
                                                    <x-ere.icon name="star" :filled="true" />
                                                    <span>Largest Area</span>
                                                </span>
                                            @endif
                                        @else
                                            <span class="text-[var(--muted)]">Not specified</span>
                                        @endif
                                    </td>
                                @endforeach
                                @for($i = count($items); $i < 4; $i++)
                                    <td class="border-l border-dashed border-[var(--line)]"></td>
                                @endfor
                            </tr>

                            <!-- Verification Level Row -->
                            <tr>
                                <td class="py-3.5 px-6 font-semibold text-[var(--ink-2)] bg-[var(--surface-2)]">
                                    Verification Level
                                </td>
                                @foreach($items as $item)
                                    @php $isHighestVerif = ($highlights['highest_verification_id'] === $item['id']); @endphp
                                    <td class="py-3.5 px-6 {{ $isHighestVerif ? 'bg-[var(--accent-soft)]/50' : '' }}">
                                        <x-verification.badge :level="$item['verification_level']" />
                                        @if($isHighestVerif && $item['verification_level'] > 0)
                                            <span class="haven-pill inline-flex items-center gap-1 mt-1 py-0.5 px-2.5 text-[10px]">
                                                <x-ere.icon name="star" :filled="true" />
                                                <span>Highest Verified</span>
                                            </span>
                                        @endif
                                    </td>
                                @endforeach
                                @for($i = count($items); $i < 4; $i++)
                                    <td class="border-l border-dashed border-[var(--line)]"></td>
                                @endfor
                            </tr>

                            <!-- Bedrooms & Bathrooms Row -->
                            <tr>
                                <td class="py-3.5 px-6 font-semibold text-[var(--ink-2)] bg-[var(--surface-2)]">
                                    Bedrooms &amp; Bathrooms
                                </td>
                                @foreach($items as $item)
                                    <td class="py-3.5 px-6 text-[var(--ink)]">
                                        <span class="inline-flex items-center gap-1.5"><x-ere.icon name="bed" /> {{ $item['bedrooms'] ?? 0 }} Beds</span>
                                        <span class="mx-1">•</span>
                                        <span class="inline-flex items-center gap-1.5"><x-ere.icon name="bath" /> {{ $item['bathrooms'] ?? 0 }} Baths</span>
                                    </td>
                                @endforeach
                                @for($i = count($items); $i < 4; $i++)
                                    <td class="border-l border-dashed border-[var(--line)]"></td>
                                @endfor
                            </tr>

                            <!-- Parking Spaces Row -->
                            <tr>
                                <td class="py-3.5 px-6 font-semibold text-[var(--ink-2)] bg-[var(--surface-2)]">
                                    Parking Spaces
                                </td>
                                @foreach($items as $item)
                                    <td class="py-3.5 px-6 text-[var(--ink)]">
                                        <span class="inline-flex items-center gap-1.5"><x-ere.icon name="car" /> {{ $item['parking_spaces'] ?? 0 }} Spaces</span>
                                    </td>
                                @endforeach
                                @for($i = count($items); $i < 4; $i++)
                                    <td class="border-l border-dashed border-[var(--line)]"></td>
                                @endfor
                            </tr>

                            <!-- Amenities Row -->
                            <tr>
                                <td class="py-3.5 px-6 font-semibold text-[var(--ink-2)] bg-[var(--surface-2)]">
                                    Amenities
                                </td>
                                @foreach($items as $item)
                                    <td class="py-3.5 px-6">
                                        @if(!empty($item['amenities']))
                                            <div class="flex flex-wrap gap-1.5">
                                                @foreach($item['amenities'] as $amenity)
                                                    <span class="haven-pill-neutral py-0.5 px-2 text-[10px]">
                                                        {{ $amenity }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @else
                                            <span class="text-[var(--muted)]">None listed</span>
                                        @endif
                                    </td>
                                @endforeach
                                @for($i = count($items); $i < 4; $i++)
                                    <td class="border-l border-dashed border-[var(--line)]"></td>
                                @endfor
                            </tr>

                            <!-- Action Row -->
                            <tr>
                                <td class="py-4 px-6 font-semibold text-[var(--ink-2)] bg-[var(--surface-2)]"></td>
                                @foreach($items as $item)
                                    <td class="py-4 px-6">
                                        <a
                                            href="{{ url('/listings/' . ($item['property_code'] ?? $item['id'])) }}"
                                            class="btn btn-primary small w-full justify-center"
                                        >
                                            View Property Details ↗
                                        </a>
                                    </td>
                                @endforeach
                                @for($i = count($items); $i < 4; $i++)
                                    <td class="border-l border-dashed border-[var(--line)]"></td>
                                @endfor
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
        </div>
    </div>
</x-app-layout>
