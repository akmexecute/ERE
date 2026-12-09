@props([
    'beds' => null,
    'baths' => null,
    'sqm' => null,
    'parking' => null,
    'type' => null,
    'compact' => false,
])

@php
    $numSqm = is_numeric($sqm) ? (float) $sqm : null;
    $sqft = $numSqm ? round($numSqm * 10.7639) : null;
@endphp

<div {{ $attributes->merge(['class' => 'flex flex-wrap items-center gap-x-4 gap-y-2 text-xs text-[var(--muted)]']) }}>
    @if($beds !== null && $beds !== '')
        <div class="flex items-center gap-1.5" title="{{ $beds }} Bedrooms">
            <x-ere.icon name="bed" class="text-[var(--accent)]" />
            <strong class="font-semibold text-[var(--ink)]">{{ $beds }}</strong> Beds
        </div>
    @endif

    @if($baths !== null && $baths !== '')
        <div class="flex items-center gap-1.5" title="{{ $baths }} Bathrooms">
            <x-ere.icon name="bath" class="text-[var(--accent)]" />
            <strong class="font-semibold text-[var(--ink)]">{{ $baths }}</strong> Baths
        </div>
    @endif

    @if($numSqm)
        <div class="flex items-center gap-1.5" title="{{ number_format($numSqm) }} Square Meters ({{ number_format($sqft) }} Sq Ft)">
            <x-ere.icon name="maximize-2" class="text-[var(--accent)]" />
            <strong class="font-semibold text-[var(--ink)]">{{ number_format($numSqm) }}</strong> m²
            @if(!$compact && $sqft)
                <span class="text-[11px] text-[var(--muted)] opacity-80">({{ number_format($sqft) }} sqft)</span>
            @endif
        </div>
    @endif

    @if($parking !== null && $parking > 0)
        <div class="flex items-center gap-1.5" title="{{ $parking }} Parking Spaces">
            <x-ere.icon name="car" class="text-[var(--accent)]" />
            <span class="font-medium text-[var(--ink)]">{{ $parking }}</span>
            <span class="text-[var(--muted)]">{{ $compact ? 'prk' : 'Parking' }}</span>
        </div>
    @endif

    @if($type)
        <div class="hidden sm:inline-flex items-center px-2.5 py-0.5 rounded-full bg-[var(--surface-2)] text-[11px] text-[var(--muted)] border border-[var(--line)]">
            {{ $type }}
        </div>
    @endif
</div>
