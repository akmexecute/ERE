@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex gap-2 items-center justify-between">

        @if ($paginator->onFirstPage())
            <span class="inline-flex items-center px-4 py-2 text-xs font-semibold text-[var(--muted)]/60 bg-[var(--surface)] border border-[var(--line)] cursor-not-allowed leading-5 rounded-full">
                {!! __('pagination.previous') !!}
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="inline-flex items-center px-4 py-2 text-xs font-semibold text-[var(--ink)] bg-[var(--surface)] border border-[var(--line)] leading-5 rounded-full hover:bg-[var(--surface-2)] hover:border-[var(--line-strong)] focus:outline-none focus:ring-2 focus:ring-[var(--accent)]/25 transition">
                {!! __('pagination.previous') !!}
            </a>
        @endif

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="inline-flex items-center px-4 py-2 text-xs font-semibold text-[var(--ink)] bg-[var(--surface)] border border-[var(--line)] leading-5 rounded-full hover:bg-[var(--surface-2)] hover:border-[var(--line-strong)] focus:outline-none focus:ring-2 focus:ring-[var(--accent)]/25 transition">
                {!! __('pagination.next') !!}
            </a>
        @else
            <span class="inline-flex items-center px-4 py-2 text-xs font-semibold text-[var(--muted)]/60 bg-[var(--surface)] border border-[var(--line)] cursor-not-allowed leading-5 rounded-full">
                {!! __('pagination.next') !!}
            </span>
        @endif

    </nav>
@endif
