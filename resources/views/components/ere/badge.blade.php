@props([
    'variant' => 'neutral', // gold, dark, white, neutral, success, warning, danger, info, glass
    'size' => 'sm',         // xs, sm, md
    'rounded' => 'pill',    // pill (80px), sm (8px)
    'dot' => false,
])

@php
    $baseStyles = 'inline-flex items-center font-medium tracking-tight select-none transition-colors';

    $variants = [
        'gold' => 'bg-ere-primary text-ere-black font-semibold',
        'primary' => 'bg-ere-primary text-ere-black font-semibold',
        'dark' => 'bg-ere-black text-white',
        'white' => 'bg-white text-ere-black border border-ere-border shadow-xs',
        'neutral' => 'bg-ere-canvas text-ere-muted border border-ere-fill',
        'success' => 'bg-emerald-50 text-emerald-800 border border-emerald-200',
        'warning' => 'bg-amber-50 text-amber-800 border border-amber-200',
        'danger' => 'bg-red-50 text-red-800 border border-red-200',
        'info' => 'bg-sky-50 text-sky-800 border border-sky-200',
        'glass' => 'bg-[#1d1d1f]/80 dark:bg-[#0f1512]/85 backdrop-blur-xs text-white border border-white/10',
    ];

    $sizes = [
        'xs' => 'text-[11px] px-2 py-0.5 gap-1',
        'sm' => 'text-xs px-2.5 py-1 gap-1.5',
        'md' => 'text-sm px-3.5 py-1.5 gap-2',
    ];

    $radiusClass = $rounded === 'sm' ? 'rounded-ere-sm' : 'rounded-ere-pill';

    $dotColors = [
        'gold' => 'bg-ere-black',
        'primary' => 'bg-ere-black',
        'dark' => 'bg-ere-primary',
        'white' => 'bg-emerald-500',
        'neutral' => 'bg-[var(--muted)]',
        'success' => 'bg-emerald-500',
        'warning' => 'bg-amber-500',
        'danger' => 'bg-red-500',
        'info' => 'bg-sky-500',
        'glass' => 'bg-ere-primary',
    ];

    $variantClass = $variants[$variant] ?? $variants['neutral'];
    $sizeClass = $sizes[$size] ?? $sizes['sm'];
    $classes = "{$baseStyles} {$variantClass} {$sizeClass} {$radiusClass} " . $attributes->get('class');
@endphp

<span {{ $attributes->merge(['class' => $classes]) }}>
    @if($dot)
        <span class="h-1.5 w-1.5 rounded-full {{ $dotColors[$variant] ?? 'bg-current' }} shrink-0"></span>
    @endif
    <span>{{ $slot }}</span>
</span>

