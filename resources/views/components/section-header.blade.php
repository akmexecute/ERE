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

<div {{ $attributes->merge(['class' => "flex flex-col md:flex-row md:items-end justify-between gap-4 mb-8 sm:mb-12"]) }}>
    <div class="space-y-2 max-w-2xl">
        @if($badge)
            <div class="eyebrow inline-flex items-center gap-1.5 select-none">
                <span>{{ $badge }}</span>
            </div>
        @endif

        <h2 class="text-2xl sm:text-3xl lg:text-4xl font-semibold tracking-[-0.04em] text-[#1d1d1f]">
            {{ $title }}
        </h2>

        @if($subtitle)
            <p class="text-xs sm:text-sm text-[#6e6e73] leading-relaxed">
                {{ $subtitle }}
            </p>
        @endif
    </div>

    @if($actionText && $actionUrl)
        <div class="shrink-0 pt-2 md:pt-0">
            <a
                href="{{ $actionUrl }}"
                class="text-xs font-bold text-[#315c50] hover:opacity-80 transition inline-flex items-center gap-1.5"
            >
                <span>{{ $actionText }}</span>
                <span>&#8599;</span>
            </a>
        </div>
    @endif
</div>

