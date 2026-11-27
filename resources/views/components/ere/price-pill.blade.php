@props([
    'amount',
    'currency' => 'ETB',
    'period' => null,     // e.g. 'month', 'mo', 'night', 'year'
    'variant' => 'canvas', // canvas, white, dark, gold, outline
    'size' => 'md',        // sm, md, lg
])

@php
    $formattedAmount = is_numeric($amount) ? number_format((float) $amount, 0) : (string) $amount;

    $variants = [
        'canvas' => 'bg-ere-canvas text-ere-black border border-ere-fill',
        'white' => 'bg-white text-ere-black border border-ere-border shadow-xs',
        'dark' => 'bg-ere-black text-ere-primary',
        'gold' => 'bg-ere-primary text-ere-black font-semibold',
        'outline' => 'bg-transparent text-ere-black border border-ere-border',
    ];

    $sizes = [
        'sm' => 'px-3 py-0.5 text-xs font-semibold',
        'md' => 'px-4 py-1.5 text-sm sm:text-base font-bold',
        'lg' => 'px-6 py-2 text-lg sm:text-xl font-bold',
    ];

    $periodSizes = [
        'sm' => 'text-[10px] font-normal opacity-75',
        'md' => 'text-xs font-medium opacity-75',
        'lg' => 'text-sm font-medium opacity-80',
    ];

    $classes = 'inline-flex items-baseline gap-1 rounded-ere-pill transition-colors ' . ($variants[$variant] ?? $variants['canvas']) . ' ' . ($sizes[$size] ?? $sizes['md']) . ' ' . $attributes->get('class');
@endphp

<div {{ $attributes->merge(['class' => $classes]) }}>
    <span class="tracking-tight">{{ $formattedAmount }}</span>
    @if($currency)
        <span class="{{ $periodSizes[$size] ?? 'text-xs' }} font-normal">{{ $currency }}</span>
    @endif
    @if($period)
        <span class="{{ $periodSizes[$size] ?? 'text-xs' }} font-normal">/ {{ $period }}</span>
    @endif
</div>

