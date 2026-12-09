@props([
    'properties' => [],
    'markers' => null,
    'latitude' => 9.010793,
    'longitude' => 38.761252,
    'zoom' => 12,
    'height' => 'h-[500px] lg:h-[calc(100vh-140px)]',
    'id' => 'ere-leaflet-map',
    'entityLabel' => 'Properties Located',
    'defaultLayer' => 'roadmap',
])

@php
    $formatCompactPrice = static function (float $amount): string {
        if ($amount <= 0) {
            return 'Contact';
        }
        if ($amount >= 1_000_000) {
            return 'ETB ' . rtrim(rtrim(number_format($amount / 1_000_000, 1), '0'), '.') . 'M';
        }
        if ($amount >= 1_000) {
            return 'ETB ' . number_format($amount / 1_000, 0) . 'K';
        }
        return 'ETB ' . number_format($amount, 0);
    };

    $fallbackImages = [
        'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=480&q=75',
        'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=480&q=75',
        'https://images.unsplash.com/photo-1600210492486-724fe5c67fb0?auto=format&fit=crop&w=480&q=75',
        'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=480&q=75',
    ];

    if ($markers !== null) {
        $resolvedMarkers = collect($markers)
            ->map(function ($item, $index) use ($formatCompactPrice, $fallbackImages) {
                $arr = is_array($item) ? $item : (array) $item;
                $id = $arr['id'] ?? ($index + 1);
                $price = (float) ($arr['price'] ?? 0);
                $lat = isset($arr['lat']) && $arr['lat'] !== '' ? (float) $arr['lat'] : null;
                $lng = isset($arr['lng']) && $arr['lng'] !== '' ? (float) $arr['lng'] : null;

                return [
                    'id' => $id,
                    'title' => (string) ($arr['title'] ?? 'Property'),
                    'subtitle' => (string) ($arr['subtitle'] ?? ''),
                    'price' => $price,
                    'price_formatted' => (string) ($arr['price_formatted'] ?? ($price > 0 ? 'ETB ' . number_format($price, 0) : 'Price on request')),
                    'compact_price' => (string) ($arr['compact_price'] ?? $formatCompactPrice($price)),
                    'lat' => $lat,
                    'lng' => $lng,
                    'url' => (string) ($arr['url'] ?? '#'),
                    'image' => (string) ($arr['image'] ?? $fallbackImages[abs(crc32((string) $id)) % count($fallbackImages)]),
                ];
            })
            ->filter(fn (array $m) => $m['lat'] !== null && $m['lng'] !== null && ($m['lat'] !== 0.0 || $m['lng'] !== 0.0))
            ->values();
    } else {
        $resolvedMarkers = collect($properties)
            ->map(function ($item, $index) use ($formatCompactPrice, $fallbackImages) {
                $isListing = $item instanceof \App\Domains\Listing\Models\Listing;
                $prop = $isListing ? $item->property : $item;
                $price = $isListing ? ($item->price_etb ?? 0) : ($prop->price ?? $prop->price_etb ?? 0);
                $url = $isListing
                    ? ($item->slug ? route('listings.show', $item->slug) : url("/listings/{$item->id}"))
                    : ($prop?->id ? url("/properties/{$prop->id}") : '#');

                $coverImage = $prop?->images ? ($prop->images->firstWhere('is_cover', true) ?? $prop->images->first()) : null;
                $image = $coverImage ? ($coverImage->webp_medium_path ?? $coverImage->original_sanitized_path) : null;
                if ($image && ! str_starts_with($image, 'http') && ! str_starts_with($image, '/')) {
                    $image = asset('storage/' . $image);
                }

                $id = $prop?->id ?? ($index + 100);
                $seedOffset = (abs(crc32((string) $id)) % 60 - 30) / 1000;
                $rawLat = $prop?->latitude;
                $rawLng = $prop?->longitude;
                $lat = ($rawLat !== null && (float) $rawLat !== 0.0) ? (float) $rawLat : (9.010793 + $seedOffset);
                $lng = ($rawLng !== null && (float) $rawLng !== 0.0) ? (float) $rawLng : (38.761252 - $seedOffset);

                $subtitleParts = array_filter([
                    $prop?->subcity?->name_en ?? null,
                    $prop?->city?->name_en ?? null,
                ]);

                return [
                    'id' => $id,
                    'title' => (string) ($prop?->title_en ?? $prop?->title ?? 'Property'),
                    'subtitle' => implode(', ', $subtitleParts),
                    'price' => (float) $price,
                    'price_formatted' => (float) $price > 0 ? 'ETB ' . number_format((float) $price, 0) : 'Price on request',
                    'compact_price' => $formatCompactPrice((float) $price),
                    'lat' => $lat,
                    'lng' => $lng,
                    'url' => $url,
                    'image' => $image ?: $fallbackImages[abs(crc32((string) $id)) % count($fallbackImages)],
                ];
            })
            ->values();
    }
@endphp

<div {{ $attributes->merge(['class' => "relative w-full {$height} rounded-[22px] overflow-hidden border border-[var(--line)] bg-[var(--surface-2)] shadow-xl haven-reveal"]) }}
     x-data="{
        mapLoaded: false,
        activeMarkerId: null,
        markerCount: {{ $resolvedMarkers->count() }}
     }"
     @ere-map-loaded.window="if ($event.detail?.id === '{{ $id }}') mapLoaded = true"
     data-map-panel
     data-map-target="{{ $id }}"
     data-default-layer="{{ $defaultLayer }}"
     data-markers="{{ json_encode($resolvedMarkers) }}"
     data-center-lat="{{ $latitude }}"
     data-center-lng="{{ $longitude }}"
     data-zoom="{{ $zoom }}">

    <!-- Loading Indicator (dismissed via JS & ere-map-loaded event) -->
    <div data-map-loading x-show="!mapLoaded" class="absolute inset-0 z-10 flex flex-col items-center justify-center bg-[var(--bg)] p-6 text-center space-y-3">
        <div class="w-10 h-10 rounded-full border-2 border-[var(--accent)]/25 border-t-[var(--accent)] animate-spin"></div>
        <p class="text-xs text-[var(--muted)] font-medium">Loading Interactive GIS Map &amp; Pins...</p>
    </div>

    <!-- Leaflet Map Canvas -->
    <div id="{{ $id }}" class="w-full h-full z-0" style="min-height: 360px;"></div>

    <!-- Located Count Pill -->
    <div class="absolute bottom-4 left-4 z-20 pointer-events-auto bg-[var(--surface)]/95 backdrop-blur-md px-3.5 py-1.5 rounded-full border border-[var(--line)] text-[11px] text-[var(--ink)] shadow-md flex items-center gap-2">
        <span class="w-2 h-2 rounded-full bg-[var(--accent)]"></span>
        <span class="font-semibold"><span x-text="markerCount">{{ $resolvedMarkers->count() }}</span> {{ $entityLabel }}</span>
    </div>
</div>
