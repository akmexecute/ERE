@props([
    'title' => 'No properties found',
    'description' => 'Try expanding your price range, clearing filters, or searching a nearby sub-city.',
    'actionText' => 'Clear All Filters',
    'actionUrl' => null,
    'icon' => '🔍',
])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center justify-center p-8 sm:p-14 text-center rounded-[24px] bg-white border border-dashed border-[#d0d0d5] max-w-lg mx-auto space-y-4']) }}>
    <div class="w-14 h-14 rounded-[16px] bg-[#f5f5f7] border border-[#e7e7ea] flex items-center justify-center text-2xl text-[#315c50]">
        <span>{{ $icon }}</span>
    </div>

    <div class="space-y-1.5">
        <h3 class="text-lg font-bold text-[#1d1d1f] tracking-tight">
            {{ $title }}
        </h3>
        <p class="text-xs sm:text-sm text-[#6e6e73] leading-relaxed">
            {{ $description }}
        </p>
    </div>

    @if($actionText)
        <div class="pt-2">
            @if($actionUrl)
                <a
                    href="{{ $actionUrl }}"
                    class="ere-btn-primary text-xs !py-2.5 !px-5 inline-flex items-center gap-2"
                >
                    <span>{{ $actionText }}</span>
                    <span>&rarr;</span>
                </a>
            @else
                <button
                    type="button"
                    @click="window.location.href = window.location.pathname"
                    class="ere-btn-primary text-xs !py-2.5 !px-5 inline-flex items-center gap-2 cursor-pointer"
                >
                    <span>{{ $actionText }}</span>
                    <span>&rarr;</span>
                </button>
            @endif
        </div>
    @endif
</div>

