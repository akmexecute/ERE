@props([
    'amenities' => [],
    'columns' => 3,
    'grouped' => false,
])

@php
    $items = collect($amenities);

    // Default icon lookup for common amenity names/slugs
    $iconMap = [
        'wifi' => '📶',
        'internet' => '📶',
        'generator' => '⚡',
        'power' => '⚡',
        'solar' => '☀️',
        'water' => '💧',
        'water_tank' => '💧',
        'security' => '🛡️',
        'guard' => '🛡️',
        'cctv' => '📹',
        'parking' => '🚗',
        'garage' => '🚗',
        'gym' => '🏋️',
        'fitness' => '🏋️',
        'pool' => '🏊',
        'swimming_pool' => '🏊',
        'elevator' => '🛗',
        'lift' => '🛗',
        'balcony' => '🌅',
        'terrace' => '🌅',
        'garden' => '🌳',
        'air_conditioning' => '❄️',
        'ac' => '❄️',
        'heating' => '🔥',
        'furnished' => '🛋️',
        'laundry' => '🧺',
    ];

    $gridCols = match($columns) {
        2 => 'grid-cols-1 sm:grid-cols-2',
        4 => 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-4',
        default => 'grid-cols-2 sm:grid-cols-3',
    };
@endphp

<div {{ $attributes->merge(['class' => 'space-y-6']) }} x-data="{ selectedAmenity: null }">
    @if($items->isEmpty())
        <p class="text-xs text-ere-muted italic">No specific amenities listed for this property.</p>
    @else
        <div class="grid {{ $gridCols }} gap-3 sm:gap-4">
            @foreach($items as $amenity)
                @php
                    $name = is_string($amenity) ? $amenity : ($amenity->name_en ?? $amenity->name ?? $amenity->title ?? 'Amenity');
                    $slug = is_string($amenity) ? \Illuminate\Support\Str::slug($amenity) : ($amenity->slug ?? \Illuminate\Support\Str::slug($name));
                    $icon = is_object($amenity) && !empty($amenity->icon) ? $amenity->icon : ($iconMap[$slug] ?? '✦');
                    $group = is_object($amenity) ? ($amenity->group_key ?? 'General') : 'General';
                @endphp

                <div
                    @click="selectedAmenity = selectedAmenity === '{{ $slug }}' ? null : '{{ $slug }}'"
                    class="group relative flex items-center gap-3 p-3 sm:p-3.5 rounded-[8px] bg-ere-surface border border-ere-border hover:border-ere-gold transition-all duration-200 cursor-pointer select-none"
                    role="button"
                    tabindex="0"
                    @keydown.enter="selectedAmenity = selectedAmenity === '{{ $slug }}' ? null : '{{ $slug }}'"
                >
                    <div class="w-8 h-8 rounded-[6px] bg-ere-bg border border-ere-border flex items-center justify-center text-ere-gold text-sm group-hover:border-ere-gold transition-colors shrink-0">
                        <span>{{ $icon }}</span>
                    </div>

                    <div class="min-w-0 flex-1">
                        <span class="block text-xs sm:text-sm font-medium text-ere-text truncate group-hover:text-ere-gold transition-colors">
                            {{ $name }}
                        </span>
                        <span class="block text-[10px] uppercase tracking-wider text-ere-muted">
                            {{ ucfirst(str_replace('_', ' ', $group)) }}
                        </span>
                    </div>

                    <!-- Subtle Indicator -->
                    <span class="text-xs text-ere-muted group-hover:text-ere-gold transition-colors">
                        &rsaquo;
                    </span>
                </div>
            @endforeach
        </div>
    @endif
</div>

