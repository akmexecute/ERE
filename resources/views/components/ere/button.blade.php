@props([
    'variant' => 'primary', // primary, secondary, outline, dark, ghost, danger, destructive
    'size' => 'md',         // sm, md, lg, icon
    'type' => 'button',
    'href' => null,
    'disabled' => false,
    'loading' => false,
    'rolling' => true,
    'icon' => null,
    'iconPosition' => 'left',
])

@php
    $baseStyles = 'inline-flex items-center justify-center font-medium transition-all duration-200 cursor-pointer select-none focus:outline-none focus:ring-2 focus:ring-ere-gold focus:ring-offset-2 disabled:opacity-50 disabled:cursor-not-allowed disabled:pointer-events-none rounded-ere-sm';

    $variants = [
        'primary' => 'bg-ere-primary text-ere-black hover:bg-ere-primary-hover shadow-xs active:scale-[0.99]',
        'secondary' => 'bg-ere-canvas text-ere-black border border-ere-border hover:bg-ere-fill active:scale-[0.99]',
        'outline' => 'bg-transparent text-ere-black border border-ere-border hover:bg-ere-canvas active:scale-[0.99]',
        'dark' => 'bg-ere-black text-white hover:bg-[var(--accent)] shadow-xs active:scale-[0.99]',
        'ghost' => 'bg-transparent text-ere-black hover:bg-ere-canvas active:scale-[0.99]',
        'danger' => 'bg-ere-danger text-white hover:bg-red-600 shadow-xs active:scale-[0.99]',
        'destructive' => 'bg-ere-danger text-white hover:bg-red-600 shadow-xs active:scale-[0.99]',
    ];

    $sizes = [
        'sm' => 'text-xs px-3 py-1.5 gap-1.5',
        'md' => 'text-sm sm:text-base px-5 py-2.5 gap-2',
        'lg' => 'text-base sm:text-lg px-7 py-3.5 gap-2.5',
        'icon' => 'p-2.5 text-base',
    ];

    $classes = $baseStyles . ' ' . ($variants[$variant] ?? $variants['primary']) . ' ' . ($sizes[$size] ?? $sizes['md']) . ' ' . $attributes->get('class');
    $canRoll = $rolling && ! $loading && ! $disabled && $size !== 'icon';
@endphp

@if($href)
    <a
        href="{{ $disabled ? '#' : $href }}"
        {{ $attributes->merge(['class' => $classes]) }}
        @if($disabled) aria-disabled="true" tabindex="-1" @endif
    >
        @if($loading)
            <svg class="ere-icon animate-spin -ml-1 mr-2 h-4 w-4 text-current" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.75"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
        @elseif($icon && $iconPosition === 'left')
            <span class="inline-flex shrink-0">{{ $icon }}</span>
        @endif

        @if($canRoll)
            <span class="ere-btn-roll">
                <span class="ere-btn-roll-inner">
                    <span class="ere-btn-label">{{ $slot }}</span>
                    <span class="ere-btn-label" aria-hidden="true">{{ $slot }}</span>
                </span>
            </span>
        @else
            <span>{{ $slot }}</span>
        @endif

        @if($icon && $iconPosition === 'right' && ! $loading)
            <span class="inline-flex shrink-0">{{ $icon }}</span>
        @endif
    </a>
@else
    <button
        type="{{ $type }}"
        {{ $attributes->merge(['class' => $classes]) }}
        @if($disabled || $loading) disabled @endif
    >
        @if($loading)
            <svg class="ere-icon animate-spin -ml-1 mr-2 h-4 w-4 text-current" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="1.75"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
            </svg>
        @elseif($icon && $iconPosition === 'left')
            <span class="inline-flex shrink-0">{{ $icon }}</span>
        @endif

        @if($canRoll)
            <span class="ere-btn-roll">
                <span class="ere-btn-roll-inner">
                    <span class="ere-btn-label">{{ $slot }}</span>
                    <span class="ere-btn-label" aria-hidden="true">{{ $slot }}</span>
                </span>
            </span>
        @else
            <span>{{ $slot }}</span>
        @endif

        @if($icon && $iconPosition === 'right' && ! $loading)
            <span class="inline-flex shrink-0">{{ $icon }}</span>
        @endif
    </button>
@endif

