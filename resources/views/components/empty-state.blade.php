@props([
    'title' => 'No properties found',
    'description' => 'Try expanding your price range, clearing filters, or searching a nearby sub-city.',
    'actionText' => 'Clear All Filters',
    'actionUrl' => null,
    'icon' => 'search',
])

<div {{ $attributes->merge(['class' => 'haven-fade flex flex-col items-center justify-center p-8 sm:p-14 text-center rounded-[24px] bg-[var(--surface)] border border-dashed border-[var(--line-strong)] max-w-lg mx-auto space-y-4 shadow-sm']) }}>
    <div class="w-14 h-14 rounded-[18px] bg-[var(--accent-soft)] border border-[var(--line)] flex items-center justify-center text-[var(--accent)]">
        <x-ere.icon :name="$icon" />
    </div>

    <div class="space-y-1.5">
        <h3 class="text-lg font-bold text-[var(--ink)] tracking-tight">
            {{ $title }}
        </h3>
        <p class="text-xs sm:text-sm text-[var(--muted)] leading-relaxed">
            {{ $description }}
        </p>
    </div>

    @if($actionText)
        <div class="pt-2">
            @if($actionUrl)
                <a
                    href="{{ $actionUrl }}"
                    class="btn btn-primary small inline-flex items-center gap-2"
                >
                    <span>{{ $actionText }}</span>
                    <span>&rarr;</span>
                </a>
            @else
                <button
                    type="button"
                    @click="window.location.href = window.location.pathname"
                    class="btn btn-primary small inline-flex items-center gap-2 cursor-pointer"
                >
                    <span>{{ $actionText }}</span>
                    <span>&rarr;</span>
                </button>
            @endif
        </div>
    @endif
</div>

