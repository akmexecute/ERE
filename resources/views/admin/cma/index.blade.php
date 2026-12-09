<x-ere.dashboard-shell
    :title="__('Content Management & Visual Theme Center')"
    :subtitle="__('Centralized visual builder, page manager, media library, and design token controller for public marketplace.')"
    activeNav="admin_cma"
>
    <x-slot name="actions">
        <div class="flex flex-wrap items-center gap-2">
            <a
                href="{{ route('admin.cma.theme.index') }}"
                class="btn btn-primary haven-btn-press inline-flex items-center gap-2 text-xs whitespace-nowrap"
            >
                <x-ere.icon name="palette" />
                <span>{{ __('Visual Theme Manager') }}</span>
            </a>
            <a
                href="{{ route('admin.cma.publishing.index') }}"
                class="btn haven-btn-press inline-flex items-center gap-2 text-xs whitespace-nowrap"
            >
                <x-ere.icon name="send" />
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
    <div class="flex flex-wrap items-center gap-2 border-b border-[var(--line)] pb-3.5 mb-6 text-xs font-semibold">
        <a href="{{ route('admin.cma.index') }}" class="px-4 py-2 rounded-full bg-[var(--ink)] text-[var(--surface)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="bar-chart-2" />
            <span>{{ __('CMA Overview') }}</span>
        </a>
        <a href="{{ route('admin.cma.pages.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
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

    <!-- Metrics Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-8 haven-stagger">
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
    <div class="haven-card bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173352] border-white/10! text-white p-6 mb-8 haven-reveal">
        <div class="flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
            <div class="space-y-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="px-2.5 py-0.5 rounded-full bg-[#f15a24]/20 text-[#ff8e66] border border-[#f15a24]/30 text-xs font-semibold">
                        ● {{ __('Active Global Theme') }}
                    </span>
                    <span class="text-xs font-mono text-white/70">v{{ $activeTheme->version }}</span>
                </div>
                <h3 class="font-display text-xl font-normal tracking-tight text-white">{{ $activeTheme->name }}</h3>
                <p class="text-xs text-white/70">
                    {{ __('Published on') }} {{ $activeTheme->published_at ? $activeTheme->published_at->format('M d, Y H:i') : 'System Initialized' }}
                    • Scope: <span class="uppercase font-semibold text-white">{{ $activeTheme->scope }}</span>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <a
                    href="{{ url('/') }}"
                    target="_blank"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white/10 hover:bg-white/20 text-white border border-white/15 text-xs font-semibold transition"
                >
                    <x-ere.icon name="eye" />
                    <span>{{ __('View Live Site') }}</span>
                    <x-ere.icon name="external-link" class="text-white/75" />
                </a>
                <a
                    href="{{ route('admin.cma.theme.index') }}"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#f15a24] hover:bg-[#d94d1a] text-white text-xs font-semibold transition shadow-sm"
                >
                    <x-ere.icon name="settings" />
                    <span>{{ __('Customize Theme') }}</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Two-Column Workspace: Quick Actions & Recent Activity -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
        <!-- Quick Action Panels -->
        <div class="lg:col-span-7 space-y-4">
            <h4 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('Visual Configuration Modules') }}</h4>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 haven-stagger">
                <a href="{{ route('admin.cma.pages.show', 'home') }}" class="haven-card-hover block p-5 hover:border-[var(--accent)] transition group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="w-9 h-9 rounded-xl bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center justify-center text-[var(--accent)]">
                            <x-ere.icon name="home" />
                        </span>
                        <x-ere.icon name="arrow-right" class="text-[var(--muted)] group-hover:text-[var(--accent)] transition" />
                    </div>
                    <div class="font-display text-base font-normal text-[var(--ink)]">{{ __('Homepage Builder') }}</div>
                    <p class="text-xs text-[var(--muted)] mt-1">Configure Hero, Search Capsule, Featured Properties, and CTA.</p>
                </a>

                <a href="{{ route('admin.cma.theme.index') }}" class="haven-card-hover block p-5 hover:border-[var(--accent)] transition group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="w-9 h-9 rounded-xl bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center justify-center text-[var(--accent)]">
                            <x-ere.icon name="palette" />
                        </span>
                        <x-ere.icon name="arrow-right" class="text-[var(--muted)] group-hover:text-[var(--accent)] transition" />
                    </div>
                    <div class="font-display text-base font-normal text-[var(--ink)]">{{ __('Theme & Tokens') }}</div>
                    <p class="text-xs text-[var(--muted)] mt-1">Customize Canvas Background, Card Colors, Buttons, and Typography.</p>
                </a>

                <a href="{{ route('admin.cma.media.index') }}" class="haven-card-hover block p-5 hover:border-[var(--accent)] transition group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="w-9 h-9 rounded-xl bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center justify-center text-[var(--accent)]">
                            <x-ere.icon name="image" />
                        </span>
                        <x-ere.icon name="arrow-right" class="text-[var(--muted)] group-hover:text-[var(--accent)] transition" />
                    </div>
                    <div class="font-display text-base font-normal text-[var(--ink)]">{{ __('Media Library') }}</div>
                    <p class="text-xs text-[var(--muted)] mt-1">Upload high-res images, GIFs, and timed short video backgrounds.</p>
                </a>

                <a href="{{ route('admin.cma.navigation.index') }}" class="haven-card-hover block p-5 hover:border-[var(--accent)] transition group">
                    <div class="flex items-center justify-between mb-2">
                        <span class="w-9 h-9 rounded-xl bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center justify-center text-[var(--accent)]">
                            <x-ere.icon name="compass" />
                        </span>
                        <x-ere.icon name="arrow-right" class="text-[var(--muted)] group-hover:text-[var(--accent)] transition" />
                    </div>
                    <div class="font-display text-base font-normal text-[var(--ink)]">{{ __('Navigation Menus') }}</div>
                    <p class="text-xs text-[var(--muted)] mt-1">Control header items, dropdowns, and multilingual footer links.</p>
                </a>
            </div>
        </div>

        <!-- Recent Audit History -->
        <div class="lg:col-span-5 space-y-4">
            <h4 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">{{ __('Recent Publishing Activity') }}</h4>

            <div class="haven-card divide-y divide-[var(--line)] overflow-hidden haven-reveal">
                @forelse($recentActivity as $act)
                    <div class="p-4 flex items-start gap-3 text-xs hover:bg-[var(--surface-2)]/60 transition-colors">
                        <div class="w-7 h-7 rounded-full bg-[#0e2238] text-[#ff8e66] flex items-center justify-center text-[10px] shrink-0 font-semibold">
                            {{ substr($act->user->name ?? 'System', 0, 1) }}
                        </div>
                        <div class="flex-1 min-w-0">
                            <div class="font-semibold text-[var(--ink)] truncate">{{ $act->action }}</div>
                            <div class="text-[var(--muted)] text-[11px] truncate">{{ $act->reason }}</div>
                            <div class="text-[10px] text-[var(--muted)] mt-0.5">{{ $act->created_at->diffForHumans() }} • {{ $act->user->name ?? 'System' }}</div>
                        </div>
                    </div>
                @empty
                    <div class="p-6 text-center text-xs text-[var(--muted)]">
                        {{ __('No recent publishing activity recorded.') }}
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
