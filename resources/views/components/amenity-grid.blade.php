@props([
    'amenities' => [],
    'columns' => 3,
    'grouped' => false,
])

@php
    $items = collect($amenities);
@endphp

<div {{ $attributes->merge(['class' => 'space-y-4']) }} x-data="{ selectedAmenity: null }">
    @if($items->isEmpty())
        <p class="text-xs text-[var(--muted)] italic">No specific amenities listed for this property.</p>
    @else
        <div class="haven-amen-grid">
            @foreach($items as $amenity)
                @php
                    $name = is_string($amenity) ? $amenity : ($amenity->name_en ?? $amenity->name ?? $amenity->title ?? 'Amenity');
                    $slug = is_string($amenity) ? \Illuminate\Support\Str::slug($amenity) : ($amenity->slug ?? \Illuminate\Support\Str::slug($name));
                    $group = is_object($amenity) ? ($amenity->group_key ?? 'General') : 'General';
                @endphp

                <div
                    @click="selectedAmenity = selectedAmenity === '{{ $slug }}' ? null : '{{ $slug }}'"
                    class="haven-amen cursor-pointer select-none"
                    :class="selectedAmenity === '{{ $slug }}' ? 'border-[var(--accent)] ring-1 ring-[var(--accent)]/30' : ''"
                    role="button"
                    tabindex="0"
                    @keydown.enter="selectedAmenity = selectedAmenity === '{{ $slug }}' ? null : '{{ $slug }}'"
                >
                    <span class="chk">
                        <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
                            <path d="m5 13 4 4L19 7"/>
                        </svg>
                    </span>

                    <div class="min-w-0 flex-1">
                        <span class="block text-sm font-medium text-[var(--ink)] truncate">
                            {{ $name }}
                        </span>
                        <span class="block text-[10px] uppercase tracking-wider text-[var(--muted)]">
                            {{ ucfirst(str_replace('_', ' ', $group)) }}
                        </span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
</div>
