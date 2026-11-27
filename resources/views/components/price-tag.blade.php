@props([
    'price' => 0,
    'currency' => 'ETB',
    'period' => null,
    'size' => 'md',
    'showUsd' => false,
    'usdRate' => 125.0,
])

@php
    $numPrice = is_numeric($price) ? (float) $price : 0;
    $formattedPrice = number_format($numPrice, 0, '.', ',');

    $sizeClasses = match($size) {
        'xs' => 'text-xs',
        'sm' => 'text-sm font-semibold',
        'md' => 'text-base sm:text-lg font-bold',
        'lg' => 'text-xl sm:text-2xl font-bold',
        'xl' => 'text-2xl sm:text-3xl lg:text-4xl font-bold',
        default => 'text-base sm:text-lg font-bold',
    };

    $periodLabel = match($period) {
        'month', '/month', 'monthly' => '/mo',
        'night', '/night', 'nightly' => '/night',
        'year', '/year', 'yearly', 'annual' => '/yr',
        'sqm', '/sqm' => '/m²',
        default => $period ? "/{$period}" : '',
    };
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex flex-wrap items-baseline gap-1 text-ere-gold']) }}>
    <span class="font-serif tracking-tight {{ $sizeClasses }}">
        <span class="text-[0.7em] uppercase tracking-normal opacity-90 mr-0.5">{{ $currency }}</span>{{ $formattedPrice }}
    </span>

    @if($periodLabel)
        <span class="text-xs text-ere-muted font-normal lowercase tracking-normal">{{ $periodLabel }}</span>
    @endif

    @if($showUsd && $currency === 'ETB' && $numPrice > 0)
        @php
            $usdVal = round($numPrice / $usdRate);
        @endphp
        <span class="text-[11px] text-ere-muted font-sans font-normal ml-1">
            (~${{ number_format($usdVal) }})
        </span>
    @endif
</div>

