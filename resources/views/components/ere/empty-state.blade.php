@props([
    'title' => 'No Results Found',
    'description' => 'Try adjusting your search criteria or removing filters.',
    'icon' => '🔍',
    'actionText' => null,
    'actionUrl' => null,
])

<div {{ $attributes->merge(['class' => 'bg-white rounded-[28px] border border-dashed border-black/15 p-10 sm:p-14 text-center flex flex-col items-center justify-center space-y-4 shadow-sm']) }}>
    <div class="w-16 h-16 rounded-full bg-[#F6F7F9] border border-black/5 flex items-center justify-center text-2xl select-none text-slate-400">
        {{ $icon }}
    </div>

    <div class="space-y-1.5 max-w-md">
        <h3 class="ere-h3 text-lg sm:text-xl font-extrabold text-ere-black font-display">
            {{ __($title) }}
        </h3>
        <p class="text-xs sm:text-sm text-slate-500 leading-relaxed">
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

