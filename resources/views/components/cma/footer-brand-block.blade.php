@props([
    'variant' => 'side', // top, side
    'compact' => false,
    'dark' => false,
])

@php
    $brand = app(\App\Domains\CMA\Services\CmaThemeManager::class)->resolveBrand();
    $borderClass = $dark ? 'border-white/15' : 'border-[var(--line)]';
    $textMutedClass = $dark ? 'text-slate-300' : 'text-[var(--muted)]';
    $accentBadgeClass = $dark ? 'text-[#ff8e66]' : 'text-[var(--accent)]';
    $dotBgClass = $dark ? 'bg-[#ff8e66]' : 'bg-[var(--accent)]';
@endphp

@if($variant === 'top')
    <div {{ $attributes->merge(['class' => ($compact ? 'pb-3 mb-3 border-b flex flex-wrap items-center justify-between gap-3 ' : 'pb-8 mb-8 border-b flex flex-col md:flex-row md:items-center justify-between gap-4 ') . $borderClass]) }}>
        <div class="flex flex-wrap items-center gap-3 max-w-2xl">
            <a href="{{ url('/') }}" class="brand inline-flex shrink-0" title="{{ $brand['site_title'] }}">
                <x-cma.brand-logo :size="$compact ? 'sm' : 'md'" labelMode="wordmark" :dark="$dark" />
            </a>
            <p class="{{ $compact ? 'text-[11px]' : 'text-xs' }} {{ $textMutedClass }} leading-relaxed">
                {{ __('The National Ethiopian Real Estate Marketplace and Enterprise Property Management Platform. Built for certified brokerages, institutional owners, diaspora investors, and residents.') }}
            </p>
        </div>
        <div class="flex items-center gap-2 {{ $compact ? 'text-[10px]' : 'text-[11px]' }} {{ $accentBadgeClass }} font-semibold shrink-0">
            <span class="w-1.5 h-1.5 rounded-full {{ $dotBgClass }}"></span>
            <span>PostGIS &amp; Ethiopian Geocoding Engine</span>
        </div>
    </div>
@else
    <div {{ $attributes->merge(['class' => 'space-y-3']) }}>
        <a href="{{ url('/') }}" class="brand inline-flex" title="{{ $brand['site_title'] }}">
            <x-cma.brand-logo :size="$compact ? 'sm' : 'md'" labelMode="wordmark" :dark="$dark" />
        </a>
        <p class="{{ $compact ? 'text-[11px]' : 'text-xs' }} {{ $textMutedClass }} leading-relaxed">
            {{ __('The National Ethiopian Real Estate Marketplace and Enterprise Property Management Platform. Built for certified brokerages, institutional owners, diaspora investors, and residents.') }}
        </p>
        <div class="flex items-center gap-2 {{ $compact ? 'text-[10px]' : 'text-[11px]' }} {{ $accentBadgeClass }} font-semibold">
            <span class="w-1.5 h-1.5 rounded-full {{ $dotBgClass }}"></span>
            <span>PostGIS &amp; Ethiopian Geocoding Engine</span>
        </div>
    </div>
@endif
