@props([
    'title',
    'value',
    'subtext' => null,
    'badge' => null,
    'badgeVariant' => 'neutral',
    'icon' => null,
    'href' => null,
])

@php
    $cardTag = $href ? 'a' : 'div';
    $cardAttrs = $href ? 'href="' . e($href) . '"' : '';
@endphp

<{{ $cardTag }} {!! $cardAttrs !!} {{ $attributes->merge(['class' => 'bg-[var(--surface)] rounded-[22px] border border-[var(--line)] p-6 shadow-xs hover:shadow-md hover:border-[var(--line-strong)] transition-all group block relative']) }}>
    <div class="flex items-start justify-between gap-3">
        <span class="text-xs font-semibold text-[var(--muted)] tracking-tight truncate">{{ $title }}</span>
        @if($icon)
            <span class="text-base leading-none shrink-0 text-[var(--muted)] group-hover:text-[var(--accent)] transition">{{ $icon }}</span>
        @endif
    </div>

    <div class="mt-2 flex items-baseline gap-2">
        <span class="text-2xl sm:text-3xl font-extrabold tracking-tight text-[var(--ink)] font-display">{{ $value }}</span>
        @if($badge)
            <x-ere.badge :variant="$badgeVariant" size="xs">{{ $badge }}</x-ere.badge>
        @endif
    </div>

    @if($subtext)
        <p class="mt-1 text-xs text-[var(--muted)] font-normal leading-relaxed truncate">{{ $subtext }}</p>
    @endif
</{{ $cardTag }}>

