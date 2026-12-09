@props([
    'title',
    'subtitle' => null,
    'badge' => null,
    'actionText' => null,
    'actionUrl' => null,
    'align' => 'left',
])

@php
    $alignClasses = match($align) {
        'center' => 'text-center mx-auto items-center',
        'right' => 'text-right ml-auto items-end',
        default => 'text-left items-start',
    };
@endphp

<div {{ $attributes->merge(['class' => "flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8 sm:mb-10 haven-reveal"]) }}>
    <div class="space-y-2 max-w-2xl">
        @if($badge)
            <div class="haven-pill select-none">
                <span>{{ $badge }}</span>
            </div>
        @endif

        <h2 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold tracking-[-0.03em] text-[var(--ink)]">
            {{ $title }}
        </h2>

        @if($subtitle)
            <p class="text-xs sm:text-sm text-[var(--muted)] leading-relaxed">
                {{ $subtitle }}
            </p>
        @endif
    </div>

    @if($actionText && $actionUrl)
        <div class="shrink-0 pt-2 md:pt-0">
            <a
                href="{{ $actionUrl }}"
                class="btn ghost small"
            >
                <span>{{ $actionText }}</span>
                <x-ere.icon name="external-link" />
            </a>
        </div>
    @endif
</div>

