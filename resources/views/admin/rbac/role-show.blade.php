<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        @include('admin.rbac.header')

        <div class="space-y-6">
            <!-- Back Link & Header -->
            <div class="flex flex-wrap items-center justify-between gap-2">
                <a
                    href="{{ route('admin.rbac.roles') }}"
                    class="text-xs font-semibold text-[#6e6e73] hover:text-[#1d1d1f] transition flex items-center gap-1"
                >
                    <span>← Back to Role Directory</span>
                </a>
                <span class="text-xs text-[#6e6e73]">Official Role Definition #{{ $role->id }}</span>
            </div>

            <!-- Role Overview Card -->
            <div class="ere-panel p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-3">
                            <h2 class="text-2xl font-semibold tracking-tight text-[#1d1d1f]">{{ $role->name_en }}</h2>
                            <span class="font-mono text-xs px-2.5 py-0.5 rounded-full bg-[#f5f5f7] border border-[#e7e7ea] text-[#6e6e73]">
                                {{ $role->slug }}
                            </span>
                            @if($role->is_staff_role)
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20">
                                    Administrative Staff Role
                                </span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#f5f5f7] text-[#6e6e73] border border-[#e7e7ea]">
                                    Public Customer Role
                                </span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-4 text-xs text-[#6e6e73] mt-2">
                            @if(!empty($role->name_am))
                                <span>አማርኛ: <strong class="text-[#1d1d1f]">{{ $role->name_am }}</strong></span>
                            @endif
                            @if(!empty($role->name_om))
                                <span>Afaan Oromo: <strong class="text-[#1d1d1f]">{{ $role->name_om }}</strong></span>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-4 text-right shrink-0">
                        <div>
                            <div class="text-xl font-semibold tracking-tight text-[#1d1d1f]">
                                @if($role->slug === 'super_admin')
                                    <span class="text-[#315c50]">All (Wildcard)</span>
                                @else
                                    {{ $total_permissions }}
                                @endif
                            </div>
                            <div class="text-[11px] text-[#6e6e73] uppercase tracking-wider font-semibold">Permissions</div>
                        </div>
                        <div class="border-l border-[#e7e7ea] pl-4">
                            <div class="text-xl font-semibold tracking-tight text-[#1d1d1f]">{{ $total_users }}</div>
                            <div class="text-[11px] text-[#6e6e73] uppercase tracking-wider font-semibold">Assigned Users</div>
                        </div>
                    </div>
                </div>

                @if($role->slug === 'super_admin')
                    <div class="p-4 rounded-2xl border border-[#315c50]/20 bg-[#dce8e2] text-[#1d1d1f] text-xs flex items-start gap-3">
                        <span class="text-base">🛡️</span>
                        <div>
                            <strong class="font-semibold">Wildcard Permission Authorization:</strong>
                            <p class="mt-0.5 text-[11px] text-[#6e6e73] leading-relaxed">
                                Under the ERE authorization architecture, an active Super Administrator possesses global wildcard permissions (<code class="font-mono bg-white/80 text-[#315c50] px-1.5 py-0.5 rounded">*</code>) evaluated inside <code class="font-mono bg-white/80 text-[#315c50] px-1.5 py-0.5 rounded">User::hasPermission()</code>. Individual database permissions do not constrain Super Admin execution.
                            </p>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Role Permissions Grouped by Business Module -->
            <div class="ere-panel overflow-hidden">
                <div class="px-6 py-4 border-b border-[#e7e7ea] flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-base font-semibold tracking-tight text-[#1d1d1f]">Assigned Module Permissions</h3>
                        <p class="text-xs text-[#6e6e73]">Official permission mappings seeded for this role</p>
                    </div>
                    <span class="text-xs font-semibold px-3 py-1 rounded-full bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f]">
                        {{ $permissions_by_module->count() }} Modules Covered
                    </span>
                </div>

                <div class="p-6 space-y-6">
                    @forelse($permissions_by_module as $module => $perms)
                        <div class="border border-[#e7e7ea] rounded-2xl p-4 bg-[#f5f5f7]">
                            <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-2 mb-3">
                                <h4 class="text-xs font-semibold uppercase tracking-wider text-[#315c50]">
                                    Module: {{ ucfirst($module) }}
                                </h4>
                                <span class="text-[11px] text-[#6e6e73] font-medium">{{ $perms->count() }} permissions</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                                @foreach($perms as $p)
                                    <div class="bg-white border border-[#e7e7ea] rounded-xl p-3 flex flex-col justify-between">
                                        <div class="font-mono text-[11px] font-semibold text-[#1d1d1f] break-all">
                                            {{ $p->slug }}
                                        </div>
                                        @if(!empty($p->description))
                                            <div class="text-[11px] text-[#6e6e73] mt-1 line-clamp-1">
                                                {{ $p->description }}
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-[#6e6e73] text-xs">
                            No granular permissions explicitly mapped to this role.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Assigned Users Table -->
            <div class="ere-panel ere-table-shell overflow-hidden">
                <div class="px-6 py-4 border-b border-[#e7e7ea] flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-semibold tracking-tight text-[#1d1d1f]">Assigned Users</h3>
                        <p class="text-xs text-[#6e6e73]">Accounts currently holding this role</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-[#f5f5f7] text-[#6e6e73] border-b border-[#e7e7ea] uppercase tracking-wider text-[11px]">
                                <th class="py-3 px-6 font-semibold">User</th>
                                <th class="py-3 px-4 font-semibold">Phone Number</th>
                                <th class="py-3 px-4 font-semibold">Status</th>
                                <th class="py-3 px-4 font-semibold">Verification Level</th>
                                <th class="py-3 px-6 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e7e7ea] text-[#1d1d1f]">
                            @forelse($assigned_users as $usr)
                                <tr class="hover:bg-[#f5f5f7]/60 transition">
                                    <td class="py-3.5 px-6 font-semibold text-[#1d1d1f]">
                                        {{ $usr->name }}
                                    </td>
                                    <td class="py-3.5 px-4 font-mono text-[11px] text-[#6e6e73]">
                                        {{ $usr->phone }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if($usr->status === 'active')
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20">Active</span>
                                        @elseif($usr->status === 'suspended')
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-800">Suspended</span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#f5f5f7] text-[#6e6e73] border border-[#e7e7ea]">{{ $usr->status }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 font-semibold text-[#1d1d1f]">
                                        Level {{ $usr->verification_level }}
                                    </td>
                                    <td class="py-3.5 px-6 text-right">
                                        <a
                                            href="{{ route('admin.rbac.staff.show', $usr) }}"
                                            class="px-3.5 py-1.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold transition inline-flex items-center whitespace-nowrap"
                                        >
                                            Inspect Access →
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-[#6e6e73]">
                                        No accounts currently assigned to this role.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($assigned_users->hasPages())
                    <div class="p-4 border-t border-[#e7e7ea] bg-[#f5f5f7]">
                        {{ $assigned_users->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
