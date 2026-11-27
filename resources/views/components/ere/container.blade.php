@props([
    'fluid' => false,
    'size' => 'default', // default (1320px), sm, md, lg, full
])

@php
    $widths = [
        'sm' => 'max-w-3xl',
        'md' => 'max-w-5xl',
        'default' => 'max-w-[1320px]',
        'lg' => 'max-w-7xl',
        'full' => 'w-full',
    ];

    $classes = ($fluid ? 'w-full' : ($widths[$size] ?? $widths['default']) . ' mx-auto') . ' px-4 sm:px-6 lg:px-8 ' . $attributes->get('class');
@endphp

<div {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</div>

