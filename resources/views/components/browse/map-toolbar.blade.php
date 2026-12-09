@props([
    'summary' => '',
    'badge' => null,
])

<div class="flex flex-wrap items-center justify-between gap-3 py-1">
    <div class="flex flex-wrap items-center gap-2.5 text-xs text-[var(--viva-muted)]">
        @if($summary !== '')
            <span>{!! $summary !!}</span>
        @elseif(isset($left))
            {{ $left }}
        @endif

        @if($badge)
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white dark:bg-[#152d47] border border-[var(--viva-border)] text-[11px] font-semibold text-[var(--viva-ink)] shadow-2xs">
                <span class="w-1.5 h-1.5 rounded-full bg-[#f15a24]"></span>
                <span>{{ $badge }}</span>
            </span>
        @endif
    </div>

    <div class="flex flex-wrap items-center gap-2 shrink-0">
        <!-- Desktop Split-Width Presets (when Map is Shown) -->
        <div
            x-show="showMap"
            x-cloak
            class="hidden lg:inline-flex items-center gap-1 p-1 rounded-full bg-white dark:bg-[#152d47] border border-[var(--viva-border)] text-[11px] font-bold shadow-2xs"
            role="group"
            aria-label="Map panel width presets"
        >
            <button
                type="button"
                @click="setMapPreset(26)"
                :class="mapWidthPct <= 30 ? 'bg-[#0e2238] text-white dark:bg-[#f15a24]' : 'text-[var(--viva-muted)] hover:text-[var(--viva-ink)]'"
                class="px-3 py-1 rounded-full transition cursor-pointer"
                title="Maximum space for property list"
            >
                List Max
            </button>
            <button
                type="button"
                @click="setMapPreset(34)"
                :class="mapWidthPct > 30 && mapWidthPct < 46 ? 'bg-[#0e2238] text-white dark:bg-[#f15a24]' : 'text-[var(--viva-muted)] hover:text-[var(--viva-ink)]'"
                class="px-3 py-1 rounded-full transition cursor-pointer"
                title="Large property list beside map"
            >
                List 66%
            </button>
            <button
                type="button"
                @click="setMapPreset(50)"
                :class="mapWidthPct >= 46 ? 'bg-[#0e2238] text-white dark:bg-[#f15a24]' : 'text-[var(--viva-muted)] hover:text-[var(--viva-ink)]'"
                class="px-3 py-1 rounded-full transition cursor-pointer"
                title="Balanced or map-focused view"
            >
                50 / 50
            </button>
        </div>

        <!-- Primary Right Map Show / Hide Toggle Button -->
        <button
            type="button"
            @click="toggleMapPanel()"
            :class="showMap
                ? 'bg-[#f15a24] text-white border-[#f15a24] shadow-[0_8px_18px_-6px_rgba(241,90,36,0.5)]'
                : 'bg-white dark:bg-[#152d47] text-[var(--viva-ink)] border-[var(--viva-border)] hover:border-[#f15a24]'"
            class="inline-flex items-center gap-2 px-4 py-2 rounded-full border text-xs font-bold transition cursor-pointer"
        >
            <x-ere.icon name="map" />
            <span x-text="showMap ? 'Hide Map' : 'Show Map'">Hide Map</span>
        </button>
    </div>
</div>
