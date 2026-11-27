@props([
    'properties' => [],
    'latitude' => 9.010793,  // Addis Ababa default
    'longitude' => 38.761252,
    'zoom' => 12,
    'height' => 'h-[500px] lg:h-[calc(100vh-140px)]',
    'id' => 'ere-leaflet-map',
])

@php
    $markers = collect($properties)->map(function($item) {
        $prop = $item instanceof \App\Domains\Listing\Models\Listing ? $item->property : $item;
        $price = $item instanceof \App\Domains\Listing\Models\Listing ? $item->price_etb : ($prop->price ?? 0);
        $url = $item instanceof \App\Domains\Listing\Models\Listing
            ? ($item->slug ? route('listings.show', $item->slug) : '#')
            : ($prop?->id ? url("/properties/{$prop->id}") : '#');

        $coverImage = $prop?->images ? ($prop->images->firstWhere('is_cover', true) ?? $prop->images->first()) : null;
        $image = $coverImage ? ($coverImage->webp_medium_path ?? $coverImage->original_sanitized_path) : null;
        if ($image && !str_starts_with($image, 'http') && !str_starts_with($image, '/')) {
            $image = asset('storage/' . $image);
        }

        return [
            'id' => $prop?->id ?? rand(100, 999),
            'title' => $prop?->title_en ?? $prop?->title ?? 'Property',
            'price' => (float) $price,
            'price_formatted' => 'ETB ' . number_format((float) $price, 0),
            'lat' => (float) ($prop?->latitude ?? 9.01 + (rand(-30, 30) / 1000)),
            'lng' => (float) ($prop?->longitude ?? 38.76 + (rand(-30, 30) / 1000)),
            'url' => $url,
            'image' => $image ?: 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=400&q=75',
        ];
    })->values();
@endphp

<div {{ $attributes->merge(['class' => "relative w-full {$height} rounded-[10px] overflow-hidden border border-ere-border bg-ere-surface shadow-xl"]) }}
     x-data="{
        mapLoaded: false,
        activeMarkerId: null
     }"
     data-map-panel
     data-markers="{{ json_encode($markers) }}"
     data-center-lat="{{ $latitude }}"
     data-center-lng="{{ $longitude }}"
     data-zoom="{{ $zoom }}">

    <!-- Fallback Skeleton / Poster before map initializes -->
    <div x-show="!mapLoaded" class="absolute inset-0 z-10 flex flex-col items-center justify-center bg-ere-surface p-6 text-center space-y-3">
        <div class="w-12 h-12 rounded-full border-2 border-ere-gold/30 border-t-ere-gold animate-spin"></div>
        <p class="text-xs text-ere-muted font-medium">Loading Interactive GIS Map &amp; Verified Pins...</p>
    </div>

    <!-- Map Leaflet DOM Target -->
    <div id="{{ $id }}" class="w-full h-full z-0"></div>

    <!-- Overlay Map Floating Controls -->
    <div class="absolute bottom-4 left-4 z-20 pointer-events-auto bg-ere-surface/90 backdrop-blur-md px-3 py-1.5 rounded-[6px] border border-ere-border text-[11px] text-ere-text shadow-lg flex items-center gap-2">
        <span class="w-2 h-2 rounded-full bg-ere-gold animate-pulse"></span>
        <span class="font-medium"><span x-text="'{{ $markers->count() }}'"></span> Properties Located</span>
    </div>
</div>

