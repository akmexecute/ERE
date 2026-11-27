<x-ere.dashboard-shell
    :title="__('Page & Section Manager')"
    :subtitle="__('Manage supported public marketplace pages, configure sections, and control layout composition.')"
    activeNav="admin_cma"
>
    <!-- CMA Navigation Tabs -->
    <div class="flex flex-wrap items-center gap-2 border-b border-[#e7e7ea] pb-3.5 mb-6 text-xs font-semibold">
        <a href="{{ route('admin.cma.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
            📊 {{ __('CMA Overview') }}
        </a>
        <a href="{{ route('admin.cma.pages.index') }}" class="px-4 py-2 rounded-full bg-[#1d1d1f] text-white transition whitespace-nowrap">
            📄 {{ __('Pages & Sections') }}
        </a>
        <a href="{{ route('admin.cma.theme.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
            🎨 {{ __('Visual Theme & Tokens') }}
        </a>
        <a href="{{ route('admin.cma.media.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
            🖼️ {{ __('Media Library') }}
        </a>
        <a href="{{ route('admin.cma.navigation.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
            🧭 {{ __('Navigation & Footers') }}
        </a>
        <a href="{{ route('admin.cma.publishing.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
            🚀 {{ __('Publishing & Approvals') }}
        </a>
    </div>

    @if(session('status'))
        <div class="mb-6 p-4 rounded-2xl bg-[#dce8e2] border border-[#315c50]/20 text-[#1d1d1f] text-xs font-medium">
            {{ session('status') }}
        </div>
    @endif

    <div class="ere-panel overflow-hidden">
        <div class="p-4 border-b border-[#e7e7ea] bg-[#f5f5f7] flex flex-wrap items-center justify-between gap-2">
            <h3 class="text-xs font-semibold uppercase tracking-wider text-[#1d1d1f]">{{ __('Public Marketplace Pages') }}</h3>
            <span class="text-xs text-[#6e6e73] font-mono">{{ $pages->count() }} registered pages</span>
        </div>

        <div class="divide-y divide-[#e7e7ea]">
            @foreach($pages as $page)
                <div class="p-5 flex flex-col md:flex-row items-start md:items-center justify-between gap-4 hover:bg-[#f5f5f7]/60 transition">
                    <div class="space-y-1 min-w-0">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h4 class="text-sm font-semibold text-[#1d1d1f]">{{ $page->localizedName() }}</h4>
                            <span class="px-2.5 py-0.5 rounded-full font-mono text-[11px] bg-[#f5f5f7] text-[#6e6e73] border border-[#e7e7ea]">
                                /{{ $page->slug === 'home' ? '' : $page->slug }}
                            </span>
                            @if($page->status === 'published')
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20">
                                    {{ __('Published') }}
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 text-amber-700 border border-amber-200">
                                    {{ __('Draft') }}
                                </span>
                            @endif
                        </div>
                        <p class="text-xs text-[#6e6e73]">{{ $page->localizedTitle() }}</p>
                        <div class="text-[11px] text-[#6e6e73]">
                            {{ $page->sections_count }} configured sections •
                            Last published: {{ $page->published_at ? $page->published_at->format('M d, Y') : 'Never' }}
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 shrink-0">
                        @if($page->slug === 'home')
                            <a
                                href="{{ url('/') }}"
                                target="_blank"
                                class="px-3.5 py-2 rounded-full bg-[#f5f5f7] hover:bg-[#ece8df] text-[#1d1d1f] border border-[#e7e7ea] text-xs font-medium transition"
                            >
                                👁️ {{ __('View') }} ↗
                            </a>
                        @endif
                        <a
                            href="{{ route('admin.cma.pages.show', $page->slug) }}"
                            class="px-4 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition"
                        >
                            ⚙️ {{ __('Manage Sections') }}
                        </a>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-ere.dashboard-shell>
