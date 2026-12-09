@props([
    'labelMode' => 'wordmark', // wordmark, title, both, none
    'size' => 'md', // sm, md, lg
    'dark' => false,
    'theme' => null,
])

@php
    $brand = app(\App\Domains\CMA\Services\CmaThemeManager::class)->resolveBrand($theme);

    $markSizeClass = match ($size) {
        'sm' => 'h-6 w-6 rounded-[7px] text-[11px]',
        'lg' => 'h-10 w-10 rounded-[14px] text-xl',
        default => 'h-[31px] w-[31px] rounded-[10px] text-[15px]',
    };

    $imgHeightClass = match ($size) {
        'sm' => 'h-6 max-w-[110px]',
        'lg' => 'h-10 max-w-[160px]',
        default => 'h-8 max-w-[135px]',
    };

    $textClass = $dark ? 'text-white' : 'text-[#1d1d1f]';
    $mutedClass = $dark ? 'text-white/70' : 'text-[#6e6e73]';
@endphp

<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 shrink-0']) }}>
    @if($brand['has_image_logo'])
        <img
            src="{{ $brand['logo_url'] }}"
            alt="{{ $brand['site_title'] }}"
            class="{{ $imgHeightClass }} w-auto object-contain rounded-[8px] shrink-0"
        >
    @else
        <span
            class="brand-mark inline-grid place-items-center font-bold tracking-[-0.04em] shrink-0 {{ $markSizeClass }}"
            style="background: {{ $brand['logo_bg_color'] }}; color: {{ $brand['logo_text_color'] }};"
        >
            {{ $brand['monogram_text'] }}
        </span>
    @endif

    @if($labelMode === 'wordmark')
        <span class="font-bold tracking-tight {{ $textClass }}">{{ $brand['brand_wordmark'] }}</span>
    @elseif($labelMode === 'title')
        <span class="font-bold tracking-tight {{ $textClass }}">{{ $brand['site_title'] }}</span>
    @elseif($labelMode === 'both')
        <span class="font-bold tracking-[-0.03em] {{ $textClass }}">
            {{ $brand['brand_wordmark'] }}
            <span class="font-normal text-sm {{ $mutedClass }}">· {{ $brand['site_title'] }}</span>
        </span>
    @endif
</span>
