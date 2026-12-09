@props([
    'brand' => null,
    'theme' => null,
])

@php
    $resolvedBrand = $brand ?? app(\App\Domains\CMA\Services\CmaThemeManager::class)->resolveBrand($theme);
@endphp

@if($resolvedBrand['has_image_logo'])
    <link rel="icon" href="{{ $resolvedBrand['logo_url'] }}">
    <link rel="apple-touch-icon" href="{{ $resolvedBrand['logo_url'] }}">
@else
    <link rel="icon" type="image/svg+xml" href="{{ $resolvedBrand['favicon_url'] }}">
@endif
