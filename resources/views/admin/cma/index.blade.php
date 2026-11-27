<x-ere.dashboard-shell
    :title="__('Content Management & Visual Theme Center')"
    :subtitle="__('Centralized visual builder, page manager, media library, and design token controller for public marketplace.')"
    activeNav="admin_cma"
>
    <x-slot name="actions">
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('admin.cma.theme.index') }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition whitespace-nowrap"
            >
                <span>🎨</span>
                <span>{{ __('Visual Theme Manager') }}</span>
            </a>
            <a
                href="{{ route('admin.cma.publishing.index') }}"
                class="inline-flex items-center gap-2 px-4 py-2 rounded-full bg-white hover:bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea] text-xs font-semibold transition whitespace-nowrap"
            >
                <span>🚀</span>
                <span>{{ __('Publishing Queue') }}</span>
                @if($metrics['pending_approvals'] > 0)
                    <span class="px-2 py-0.5 rounded-full bg-amber-500 text-white text-[10px] font-semibold">
                        {{ $metrics['pending_approvals'] }}
                    </span>
                @endif
            </a>
        </div>
    </x-slot>

    <!-- CMA Navigation Tabs -->
    <div class="flex flex-wrap items-center gap-2 border-b border-[#e7e7ea] pb-3.5 mb-6 text-xs font-semibold">
        <a href="{{ route('admin.cma.index') }}" class="px-4 py-2 rounded-full bg-[#1d1d1f] text-white transition whitespace-nowrap">
            📊 {{ __('CMA Overview') }}
        </a>
        <a href="{{ route('admin.cma.pages.index') }}" class="px-4 py-2 rounded-full bg-white text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7] border border-[#e7e7ea] transition whitespace-nowrap">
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

    <!-- Metrics Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8">
        <x-ere.stat-card
            title="{{ __('Managed Pages') }}"
            value="{{ $metrics['total_pages'] }}"
            subtext="{{ $metrics['published_pages'] }} published • {{ $metrics['draft_pages'] }} draft"
            badge="Live"
            badgeVariant="success"
        />
        <x-ere.stat-card
            title="{{ __('Configured Sections') }}"
            value="{{ $metrics['total_sections'] }}"
            subtext="{{ $metrics['enabled_sections'] }} active on homepage"
            badge="Modular"
            badgeVariant="primary"
        />
        <x-ere.stat-card
            title="{{ __('Media Library Assets') }}"
            value="{{ $metrics['total_media'] }}"
            subtext="{{ $metrics['media_size_mb'] }} MB total storage"
            badge="Assets"
            badgeVariant="default"
        />
        <x-ere.stat-card
            title="{{ __('Pending 4-Eyes Approvals') }}"
            value="{{ $metrics['pending_approvals'] }}"
            subtext="{{ __('Maker-checker governance') }}"
            badge="{{ $metrics['pending_approvals'] > 0 ? 'Action Required' : 'Cleared' }}"
            badgeVariant="{{ $metrics['pending_approvals'] > 0 ? 'warning' : 'success' }}"
        />
    </div>

    <!-- Active Global Theme Banner -->
    <div class="ere-panel p-6 mb-8">
        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20 text-xs font-semibold">
                        ● {{ __('Active Global Theme') }}
                    </span>
                    <span class="text-xs font-mono text-[#6e6e73]">v{{ $activeTheme->version }}</span>
                </div>
                <h3 class="text-lg font-semibold tracking-tight text-[#1d1d1f]">{{ $activeTheme->name }}</h3>
                <p class="text-xs text-[#6e6e73]">
                    {{ __('Published on') }} {{ $activeTheme->published_at ? $activeTheme->published_at->format('M d, Y H:i') : 'System Initialized' }}
                    • Scope: <span class="uppercase font-semibold text-[#1d1d1f]">{{ $activeTheme->scope }}</span>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a
                    href="{{ url('/') }}"
                    target="_blank"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#f5f5f7] hover:bg-[#ece8df] text-[#1d1d1f] border border-[#e7e7ea] text-xs font-semibold transition"
                >
                    <span>👁️</span>
                    <span>{{ __('View Live Site') }}</span>
                    <span>↗</span>
                </a>
                <a
                    href="{{ route('admin.cma.theme.index') }}"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition"
                >
                    <span>⚙️</span>
                    <span>{{ __('Customize Theme') }}</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Two-Column Workspace: Quick Actions & Recent Activity -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Quick Action Panels -->
        <div class="lg:col-span-7 space-y-4">
            <h4 class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">{{ __('Visual Configuration Modules') }}</h4>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <a href="{{ route('admin.cma.pages.show', 'home') }}" class="ere-panel block p-5 hover:border-[#315c50] transition group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xl">🏠</span>
                        <span class="text-xs text-[#6e6e73] group-hover:text-[#315c50] transition">→</span>
                    </div>
                    <div class="font-semibold text-sm text-[#1d1d1f]">{{ __('Homepage Builder') }}</div>
                    <p class="text-xs text-[#6e6e73] mt-1">Configure Hero, Search Capsule, Featured Properties, and CTA.</p>
                </a>

                <a href="{{ route('admin.cma.theme.index') }}" class="ere-panel block p-5 hover:border-[#315c50] transition group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xl">🎨</span>
                        <span class="text-xs text-[#6e6e73] group-hover:text-[#315c50] transition">→</span>
                    </div>
                    <div class="font-semibold text-sm text-[#1d1d1f]">{{ __('Theme & Tokens') }}</div>
                    <p class="text-xs text-[#6e6e73] mt-1">Customize Canvas Background, Card Colors, Buttons, and Typography.</p>
                </a>

                <a href="{{ route('admin.cma.media.index') }}" class="ere-panel block p-5 hover:border-[#315c50] transition group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xl">🖼️</span>
                        <span class="text-xs text-[#6e6e73] group-hover:text-[#315c50] transition">→</span>
                    </div>
                    <div class="font-semibold text-sm text-[#1d1d1f]">{{ __('Media Library') }}</div>
                    <p class="text-xs text-[#6e6e73] mt-1">Upload high-res images, GIFs, and timed short video backgrounds.</p>
                </a>

                <a href="{{ route('admin.cma.navigation.index') }}" class="ere-panel block p-5 hover:border-[#315c50] transition group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="text-xl">🧭</span>
                        <span class="text-xs text-[#6e6e73] group-hover:text-[#315c50] transition">→</span>
                    </div>
                    <div class="font-semibold text-sm text-[#1d1d1f]">{{ __('Navigation Menus') }}</div>
                    <p class="text-xs text-[#6e6e73] mt-1">Control header items, dropdowns, and multilingual footer links.</p>
                </a>
            </div>
        </div>

        <!-- Recent Audit History -->
        <div class="lg:col-span-5 space-y-4">
            <h4 class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">{{ __('Recent Publishing Activity') }}</h4>

            <div class="ere-panel divide-y divide-[#e7e7ea] overflow-hidden">
                @forelse($recentActivity as $act)
                    <div class="p-4 flex items-start gap-3 text-xs">
                        <div class="w-7 h-7 rounded-full bg-[#1d1d1f] text-white flex items-center justify-center text-[10px] shrink-0 font-semibold">
                            {{ substr($act->user->name ?? 'System', 0, 1) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="font-semibold text-[#1d1d1f] truncate">{{ $act->action }}</div>
                            <div class="text-[#6e6e73] text-[11px] truncate">{{ $act->reason }}</div>
                            <div class="text-[10px] text-[#6e6e73] mt-0.5">{{ $act->created_at->diffForHumans() }} • {{ $act->user->name ?? 'System' }}</div>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-[#6e6e73]">
                        {{ __('No recent publishing activity recorded.') }}
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
