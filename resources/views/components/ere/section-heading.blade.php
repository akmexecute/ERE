@props([
    'title',
    'subtitle' => null,
    'description' => null,
    'align' => 'left', // left, center
    'actionText' => null,
    'actionUrl' => null,
    'actionVariant' => 'outline',
    'dark' => false,
])

@php
    $isCenter = $align === 'center';
    $titleClasses = $dark ? 'text-white' : 'text-ere-black';
    $descClasses = $dark ? 'text-slate-300' : 'text-ere-muted';
    $subtitleClasses = $dark ? 'text-ere-primary' : 'text-ere-muted';
@endphp

<div {{ $attributes->merge(['class' => 'w-full mb-8 sm:mb-12 ' . ($isCenter ? 'text-center' : '')]) }}>
    <div class="flex flex-col md:flex-row {{ $isCenter ? 'items-center justify-center' : 'items-start md:items-end justify-between' }} gap-4">
        <div class="{{ $isCenter ? 'max-w-2xl mx-auto' : 'max-w-3xl' }}">
            @if($subtitle)
                <div class="inline-flex items-center gap-2 mb-2">
                    <span class="text-xs uppercase tracking-widest font-semibold {{ $subtitleClasses }}">
                        {{ $subtitle }}
                    </span>
                </div>
            @endif

            <h2 class="ere-h2 {{ $titleClasses }} tracking-tight">
                {{ $title }}
            </h2>

            @if($description)
                <p class="mt-3 text-sm sm:text-base md:text-lg leading-relaxed {{ $descClasses }}">
                    {{ $description }}
                </p>
            @endif
        </div>

        @if($actionText && $actionUrl)
            <div class="shrink-0 {{ $isCenter ? 'mt-4' : 'mt-4 md:mt-0' }}">
                <x-ere.button :variant="$actionVariant" :href="$actionUrl">
                    {{ $actionText }}
                </x-ere.button>
            </div>
        @endif
    </div>
</div>

