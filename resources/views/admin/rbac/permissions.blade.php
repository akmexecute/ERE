<x-ere.dashboard-shell
    :title="__('Granular Permission Catalog')"
    :subtitle="__(':perms permissions cataloged across :mods business modules.', ['perms' => $totalPermissions, 'mods' => $totalModules])"
    activeWorkspace="admin"
    activeNav="admin_rbac"
    :breadcrumbs="[
        ['label' => __('RBAC Workbench'), 'url' => route('admin.rbac.index')],
        ['label' => __('Permissions Catalog')]
    ]"
>
    <div class="space-y-8 text-[var(--ink)]">
        @include('admin.rbac.header')

        <div class="space-y-6">
            <!-- Header & Search Bar -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="font-display text-xl font-normal tracking-tight text-[var(--ink)]">Granular Permission Catalog</h2>
                    <p class="text-xs text-[var(--muted)]">
                        {{ $totalPermissions }} permissions cataloged across {{ $totalModules }} business modules.
                    </p>
                </div>

                <form method="GET" action="{{ route('admin.rbac.permissions') }}" class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    <input
                        type="text"
                        name="search"
                        value="{{ $search ?? '' }}"
                        placeholder="Search permission slug, module..."
                        class="haven-input flex-1 sm:w-64 min-w-0 text-xs"
                    />
                    <button
                        type="submit"
                        class="btn btn-primary haven-btn-press text-xs shrink-0 cursor-pointer"
                    >
                        Search
                    </button>
                    @if(!empty($search))
                        <a
                            href="{{ route('admin.rbac.permissions') }}"
                            class="btn haven-btn-press text-xs shrink-0"
                        >
                            Clear
                        </a>
                    @endif
                </form>
            </div>

            <!-- Permissions Grouped by Module -->
            <div class="space-y-6 haven-stagger">
                @forelse($catalog as $module => $permissions)
                    <div class="haven-card overflow-hidden">
                        <div class="px-6 py-3.5 bg-[var(--surface-2)] border-b border-[var(--line)] flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-[var(--accent)]"></span>
                                <h3 class="text-xs font-semibold uppercase tracking-wider text-[var(--ink)]">
                                    Module: {{ ucfirst($module) }}
                                </h3>
                            </div>
                            <span class="text-[11px] font-semibold text-[var(--muted)]">
                                {{ $permissions->count() }} permissions
                            </span>
                        </div>

                        <div class="divide-y divide-[var(--line)] text-xs bg-[var(--surface)]">
                            @foreach($permissions as $p)
                                <div class="p-4 hover:bg-[var(--surface-2)]/60 transition-colors flex flex-col md:flex-row md:items-center justify-between gap-4">
                                    <div class="space-y-1 min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <a
                                                href="{{ route('admin.rbac.permissions.show', $p['id']) }}"
                                                class="font-mono font-semibold text-[var(--ink)] hover:text-[var(--accent)] transition break-all"
                                            >
                                                {{ $p['slug'] }}
                                            </a>

                                            @if($p['is_protected'])
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 dark:bg-rose-950/40 text-rose-900 dark:text-rose-300 border border-rose-200 dark:border-rose-800/50 inline-flex items-center gap-1">
                                                    <x-ere.icon name="lock" />
                                                    <span>Protected Root Permission</span>
                                                </span>
                                            @endif
                                        </div>
                                        @if(!empty($p['description']))
                                            <p class="text-[var(--muted)] text-[11px]">{{ $p['description'] }}</p>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap items-center gap-4 shrink-0">
                                        <!-- Granting Roles -->
                                        <div class="text-left md:text-right">
                                            <div class="flex items-center gap-1 flex-wrap md:justify-end">
                                                @forelse($p['roles'] as $r)
                                                    <span class="haven-pill text-[10px]">
                                                        {{ $r->name_en }}
                                                    </span>
                                                @empty
                                                    <span class="text-[10px] text-[var(--muted)]">Direct grant only</span>
                                                @endforelse
                                            </div>
                                        </div>

                                        <!-- Direct User Assignments -->
                                        <div class="border-l border-[var(--line)] pl-4 text-center min-w-[70px]">
                                            <span class="text-xs font-semibold text-[var(--ink)] block tabular-nums">
                                                {{ $p['direct_users_count'] }}
                                            </span>
                                            <span class="text-[10px] text-[var(--muted)]">Direct users</span>
                                        </div>

                                        <a
                                            href="{{ route('admin.rbac.permissions.show', $p['id']) }}"
                                            class="btn btn-primary haven-btn-press px-3.5 py-1.5 text-[11px] whitespace-nowrap"
                                        >
                                            Inspect →
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="haven-card-muted p-8 text-center text-[var(--muted)] text-xs">
                        No permissions found matching "{{ $search }}".
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
