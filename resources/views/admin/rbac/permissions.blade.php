<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        @include('admin.rbac.header')

        <div class="space-y-6">
            <!-- Header & Search Bar -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight text-[#1d1d1f]">Granular Permission Catalog</h2>
                    <p class="text-xs text-[#6e6e73]">
                        {{ $totalPermissions }} permissions cataloged across {{ $totalModules }} business modules.
                    </p>
                </div>

                <form method="GET" action="{{ route('admin.rbac.permissions') }}" class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                    <input
                        type="text"
                        name="search"
                        value="{{ $search ?? '' }}"
                        placeholder="Search permission slug, module..."
                        class="ere-input flex-1 sm:w-64 min-w-0 text-xs"
                    />
                    <button
                        type="submit"
                        class="px-4 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition shrink-0"
                    >
                        Search
                    </button>
                    @if(!empty($search))
                        <a
                            href="{{ route('admin.rbac.permissions') }}"
                            class="px-3.5 py-2 rounded-full bg-[#f5f5f7] hover:bg-[#ece8df] text-[#1d1d1f] border border-[#e7e7ea] text-xs font-medium transition shrink-0"
                        >
                            Clear
                        </a>
                    @endif
                </form>
            </div>

            <!-- Permissions Grouped by Module -->
            <div class="space-y-6">
                @forelse($catalog as $module => $permissions)
                    <div class="ere-panel overflow-hidden">
                        <div class="px-6 py-3.5 bg-[#f5f5f7] border-b border-[#e7e7ea] flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2">
                                <span class="w-2.5 h-2.5 rounded-full bg-[#315c50]"></span>
                                <h3 class="text-xs font-semibold uppercase tracking-wider text-[#1d1d1f]">
                                    Module: {{ ucfirst($module) }}
                                </h3>
                            </div>
                            <span class="text-[11px] font-semibold text-[#6e6e73]">
                                {{ $permissions->count() }} permissions
                            </span>
                        </div>

                        <div class="divide-y divide-[#e7e7ea] text-xs">
                            @foreach($permissions as $p)
                                <div class="p-4 hover:bg-[#f5f5f7]/60 transition flex flex-col md:flex-row md:items-center justify-between gap-4">
                                    <div class="space-y-1 min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <a
                                                href="{{ route('admin.rbac.permissions.show', $p['id']) }}"
                                                class="font-mono font-semibold text-[#1d1d1f] hover:text-[#315c50] transition break-all"
                                            >
                                                {{ $p['slug'] }}
                                            </a>

                                            @if($p['is_protected'])
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-900 border border-rose-200">
                                                    🔒 Protected Root Permission
                                                </span>
                                            @endif
                                        </div>
                                        @if(!empty($p['description']))
                                            <p class="text-[#6e6e73] text-[11px]">{{ $p['description'] }}</p>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap items-center gap-4 shrink-0">
                                        <!-- Granting Roles -->
                                        <div class="text-left md:text-right">
                                            <div class="flex items-center gap-1 flex-wrap md:justify-end">
                                                @forelse($p['roles'] as $r)
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20">
                                                        {{ $r->name_en }}
                                                    </span>
                                                @empty
                                                    <span class="text-[10px] text-[#6e6e73]">Direct grant only</span>
                                                @endforelse
                                            </div>
                                        </div>

                                        <!-- Direct User Assignments -->
                                        <div class="border-l border-[#e7e7ea] pl-4 text-center min-w-[70px]">
                                            <span class="text-xs font-semibold text-[#1d1d1f] block">
                                                {{ $p['direct_users_count'] }}
                                            </span>
                                            <span class="text-[10px] text-[#6e6e73]">Direct users</span>
                                        </div>

                                        <a
                                            href="{{ route('admin.rbac.permissions.show', $p['id']) }}"
                                            class="px-3.5 py-1.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold transition text-[11px] whitespace-nowrap"
                                        >
                                            Inspect →
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @empty
                    <div class="ere-panel p-8 text-center text-[#6e6e73] text-xs">
                        No permissions found matching "{{ $search }}".
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-app-layout>
