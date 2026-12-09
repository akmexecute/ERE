@props(['tour'])

@if($tour && $tour->is_published)
    <div class="haven-card overflow-hidden bg-[var(--ink)] haven-reveal">
        <div class="px-5 py-3.5 bg-[var(--surface)] text-[var(--ink)] border-b border-[var(--line)] flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <x-ere.icon name="globe" class="text-[var(--accent)]" />
                <span class="font-bold text-xs">360° Interactive Virtual Tour</span>
                <span class="haven-pill text-[10px] py-0.5 px-2.5">Published</span>
            </div>

            <a
                href="{{ route('virtual-tours.show', $tour->uuid) }}"
                target="_blank"
                class="btn btn-primary small"
            >
                <span>Full Screen &rarr;</span>
            </a>
        </div>

        <div class="relative h-80 sm:h-96 w-full bg-[#1d1d1f]">
            <iframe
                src="{{ route('virtual-tours.show', $tour->uuid) }}"
                class="w-full h-full border-0"
                allow="fullscreen; accelerometer; gyroscope; magnetometer"
                loading="lazy"
            ></iframe>
        </div>
    </div>
@endif

