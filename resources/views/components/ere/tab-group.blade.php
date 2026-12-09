@props([
    'tabs' => [],
    'active' => null,
    'model' => null, // Alpine.js property name if reactive
    'size' => 'md',
])

@php
    $sizes = [
        'sm' => 'text-xs px-3 py-1',
        'md' => 'text-xs sm:text-sm px-4 py-1.5',
        'lg' => 'text-sm sm:text-base px-5 py-2',
    ];
    $tabSize = $sizes[$size] ?? $sizes['md'];
@endphp

<div {{ $attributes->merge(['class' => 'inline-flex items-center bg-ere-canvas p-1.5 rounded-full rounded-ere-pill border border-[var(--line)]']) }}>
    @foreach($tabs as $key => $label)
        @if($model)
            <button
                type="button"
                @click="{{ $model }} = '{{ $key }}'"
                :class="{{ $model }} === '{{ $key }}' ? 'bg-[var(--ink)] text-[var(--surface)] shadow-xs font-bold' : 'text-[var(--muted)] hover:text-[var(--ink)] font-semibold'"
                class="{{ $tabSize }} rounded-full transition-all duration-200 cursor-pointer select-none focus:outline-none focus:ring-2 focus:ring-[var(--accent)]"
            >
                {{ $label }}
            </button>
        @else
            <button
                type="button"
                class="{{ $tabSize }} rounded-full transition-all duration-200 cursor-pointer select-none {{ (string) $active === (string) $key ? 'bg-[var(--ink)] text-[var(--surface)] shadow-xs font-bold' : 'text-[var(--muted)] hover:text-[var(--ink)] font-semibold' }} focus:outline-none focus:ring-2 focus:ring-[var(--accent)]"
            >
                {{ $label }}
            </button>
        @endif
    @endforeach
</div>

