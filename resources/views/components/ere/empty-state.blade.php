@props([
    'title' => 'No Results Found',
    'description' => 'Try adjusting your search criteria or removing filters.',
    'icon' => 'search',
    'actionText' => null,
    'actionUrl' => null,
])

<div {{ $attributes->merge(['class' => 'haven-fade bg-[var(--surface)] rounded-[24px] border border-dashed border-[var(--line-strong)] p-10 sm:p-14 text-center flex flex-col items-center justify-center space-y-4 shadow-sm']) }}>
    <div class="w-14 h-14 rounded-2xl bg-[var(--accent-soft)] border border-[var(--line)] flex items-center justify-center select-none text-[var(--accent)]">
        <x-ere.icon :name="$icon" />
    </div>

    <div class="space-y-1.5 max-w-md">
        <h3 class="ere-h3 text-lg sm:text-xl font-extrabold text-[var(--ink)] font-display">
            {{ __($title) }}
        </h3>
        <p class="text-xs sm:text-sm text-[var(--muted)] leading-relaxed">
            {{ __($description) }}
        </p>
    </div>

    @if($actionText && $actionUrl)
        <div class="pt-2">
            <x-ere.button :href="$actionUrl" variant="primary" size="sm">
                {{ __($actionText) }}
            </x-ere.button>
        </div>
    @endif

    {{ $slot }}
</div>

