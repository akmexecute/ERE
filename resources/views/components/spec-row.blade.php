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
            <svg class="w-4 h-4 text-[var(--accent)] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
            </svg>
            <strong class="font-semibold text-[var(--ink)]">{{ $beds }}</strong> Beds
        </div>
    @endif

    @if($baths !== null && $baths !== '')
        <div class="flex items-center gap-1.5" title="{{ $baths }} Bathrooms">
            <svg class="w-4 h-4 text-[var(--accent)] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
            </svg>
            <strong class="font-semibold text-[var(--ink)]">{{ $baths }}</strong> Baths
        </div>
    @endif

    @if($numSqm)
        <div class="flex items-center gap-1.5" title="{{ number_format($numSqm) }} Square Meters ({{ number_format($sqft) }} Sq Ft)">
            <svg class="w-4 h-4 text-[var(--accent)] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
            </svg>
            <strong class="font-semibold text-[var(--ink)]">{{ number_format($numSqm) }}</strong> m²
            @if(!$compact && $sqft)
                <span class="text-[11px] text-[var(--muted)] opacity-80">({{ number_format($sqft) }} sqft)</span>
            @endif
        </div>
    @endif

    @if($parking !== null && $parking > 0)
        <div class="flex items-center gap-1.5" title="{{ $parking }} Parking Spaces">
            <svg class="w-4 h-4 text-[var(--accent)] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 17a2 2 0 11-4 0 2 2 0 014 0zM19 17a2 2 0 11-4 0 2 2 0 014 0z"/>
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M13 16V6a1 1 0 00-1-1H4"/>
            </svg>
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
