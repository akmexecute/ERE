@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex gap-2 items-center justify-between">

        @if ($paginator->onFirstPage())
            <span class="inline-flex items-center px-4 py-2 text-xs font-semibold text-[#aeaeb2] bg-white border border-[#e7e7ea] cursor-not-allowed leading-5 rounded-full">
                {!! __('pagination.previous') !!}
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center px-4 py-2 text-xs font-semibold text-[#1d1d1f] bg-white border border-[#e7e7ea] leading-5 rounded-full hover:bg-[#f5f5f7] hover:border-[#d8d8dc] focus:outline-none focus:ring-2 focus:ring-[#315c50]/20 transition">
                {!! __('pagination.previous') !!}
            </a>
        @endif

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center px-4 py-2 text-xs font-semibold text-[#1d1d1f] bg-white border border-[#e7e7ea] leading-5 rounded-full hover:bg-[#f5f5f7] hover:border-[#d8d8dc] focus:outline-none focus:ring-2 focus:ring-[#315c50]/20 transition">
                {!! __('pagination.next') !!}
            </a>
        @else
            <span class="inline-flex items-center px-4 py-2 text-xs font-semibold text-[#aeaeb2] bg-white border border-[#e7e7ea] cursor-not-allowed leading-5 rounded-full">
                {!! __('pagination.next') !!}
            </span>
        @endif

    </nav>
@endif
