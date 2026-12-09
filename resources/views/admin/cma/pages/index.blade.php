<x-ere.dashboard-shell
    :title="__('Page & Section Manager')"
    :subtitle="__('Manage supported public marketplace pages, configure sections, and control layout composition.')"
    activeNav="admin_cma"
>
    <!-- CMA Navigation Tabs -->
    <div class="flex flex-wrap items-center gap-2 border-b border-[var(--line)] pb-3.5 mb-6 text-xs font-semibold">
        <a href="{{ route('admin.cma.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="bar-chart-2" />
            <span>{{ __('CMA Overview') }}</span>
        </a>
        <a href="{{ route('admin.cma.pages.index') }}" class="px-4 py-2 rounded-full bg-[var(--ink)] text-[var(--surface)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="file-text" />
            <span>{{ __('Pages & Sections') }}</span>
        </a>
        <a href="{{ route('admin.cma.theme.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="palette" />
            <span>{{ __('Visual Theme & Tokens') }}</span>
        </a>
        <a href="{{ route('admin.cma.media.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="image" />
            <span>{{ __('Media Library') }}</span>
        </a>
        <a href="{{ route('admin.cma.navigation.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="compass" />
            <span>{{ __('Navigation & Footers') }}</span>
        </a>
        <a href="{{ route('admin.cma.publishing.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="send" />
            <span>{{ __('Publishing & Approvals') }}</span>
        </a>
    </div>

    @if(session('status'))
        <div class="haven-fade mb-6 p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/25 text-[var(--ink)] text-xs font-medium">
            {{ session('status') }}
        </div>
    @endif

    <div class="haven-card overflow-hidden haven-reveal">
        <div class="p-4 border-b border-[var(--line)] bg-[var(--surface-2)] flex flex-wrap items-center justify-between gap-2">
            <h3 class="font-display text-sm font-normal uppercase tracking-wider text-[var(--ink)]">{{ __('Public Marketplace Pages') }}</h3>
            <span class="haven-pill-neutral text-xs font-mono">{{ $pages->count() }} registered pages</span>
        </div>

        <div class="divide-y divide-[var(--line)] haven-stagger">
            @foreach($pages as $page)
                <div class="p-5 flex flex-col md:flex-row items-start md:items-center justify-between gap-4 hover:bg-[var(--surface-2)]/60 transition-colors">
                    <div class="space-y-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h4 class="text-sm font-semibold text-[var(--ink)]">{{ $page->localizedName() }}</h4>
                            <span class="haven-pill-neutral font-mono text-[11px]">
                                /{{ $page->slug === 'home' ? '' : $page->slug }}
                            </span>
                            @if($page->status === 'published')
                                <span class="haven-pill text-[10px]">
                                    {{ __('Published') }}
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 dark:bg-amber-950/30 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/50">
                                    {{ __('Draft') }}
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-[var(--muted)]">{{ $page->localizedTitle() }}</p>
                        <div class="text-[11px] text-[var(--muted)]">
                            {{ $page->sections_count }} configured sections •
                            Last published: {{ $page->published_at ? $page->published_at->format('M d, Y') : 'Never' }}
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        @if($page->slug === 'home')
                            <a
                                href="{{ url('/') }}"
                                target="_blank"
                                class="btn haven-btn-press text-xs inline-flex items-center gap-1.5"
                            >
                                <x-ere.icon name="eye" />
                                <span>{{ __('View') }}</span>
                                <x-ere.icon name="external-link" />
                            </a>
                        @endif
                        <a
                            href="{{ route('admin.cma.pages.show', $page->slug) }}"
                            class="btn btn-primary haven-btn-press text-xs inline-flex items-center gap-1.5"
                        >
                            <x-ere.icon name="settings" />
                            <span>{{ __('Manage Sections') }}</span>
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-ere.dashboard-shell>
