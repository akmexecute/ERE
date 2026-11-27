@props(['tour'])

@if($tour && $tour->is_published)
    <div class="rounded-[24px] border border-[#e7e7ea] overflow-hidden bg-[#1d1d1f] shadow-sm">
        <div class="px-5 py-3.5 bg-white text-[#1d1d1f] border-b border-[#e7e7ea] flex items-center justify-between gap-3">
            <div class="flex items-center gap-2">
                <span class="text-[#315c50] text-base">🌐</span>
                <span class="font-bold text-xs">360° Interactive Virtual Tour</span>
                <span class="text-[10px] px-2.5 py-0.5 rounded-full bg-[#dce8e2] text-[#315c50] font-semibold">Published</span>
            </div>

            <a
                href="{{ route('virtual-tours.show', $tour->uuid) }}"
                target="_blank"
                class="px-3.5 py-1.5 rounded-full bg-[#1d1d1f] hover:bg-[#3c3c40] text-white text-xs font-semibold transition flex items-center gap-1"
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

