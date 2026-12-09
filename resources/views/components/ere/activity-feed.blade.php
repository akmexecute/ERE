@props([
    'title' => null,
    'badge' => null,
])

<div {{ $attributes->merge(['class' => 'haven-card p-6 space-y-4']) }}>
    @if($title || $badge)
        <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
            @if($title)
                <h3 class="text-sm font-bold text-[var(--ink)]">{{ $title }}</h3>
            @endif
            @if($badge)
                <span class="haven-pill-neutral text-[11px] font-mono px-2.5 py-0.5">{{ $badge }}</span>
            @endif
        </div>
    @endif

    <div class="space-y-3">
        {{ $slot }}
    </div>
</div>

