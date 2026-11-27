<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        @include('admin.rbac.header')

        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight text-[#1d1d1f]">Official Role Directory</h2>
                    <p class="text-xs text-[#6e6e73]">All 14 official system roles registered in the ERE RBAC schema.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="px-3 py-1 rounded-full bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20 font-semibold">
                        8 Staff Roles
                    </span>
                    <span class="px-3 py-1 rounded-full bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea] font-semibold">
                        6 Customer Roles
                    </span>
                </div>
            </div>

            <div class="ere-panel ere-table-shell overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-[#f5f5f7] text-[#6e6e73] border-b border-[#e7e7ea] uppercase tracking-wider text-[11px]">
                                <th class="py-3.5 px-6 font-semibold">Role Name</th>
                                <th class="py-3.5 px-4 font-semibold">Role Slug</th>
                                <th class="py-3.5 px-4 font-semibold">Classification</th>
                                <th class="py-3.5 px-4 font-semibold text-right">Permissions</th>
                                <th class="py-3.5 px-4 font-semibold text-right">Assigned Users</th>
                                <th class="py-3.5 px-6 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e7e7ea] text-[#1d1d1f]">
                            @foreach($roles as $role)
                                <tr class="hover:bg-[#f5f5f7]/60 transition">
                                    <td class="py-3.5 px-6 font-semibold text-[#1d1d1f]">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span>{{ $role->name_en }}</span>
                                            @if(!empty($role->name_am))
                                                <span class="font-normal text-[#6e6e73] text-[11px]">({{ $role->name_am }})</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 font-mono text-[11px] text-[#6e6e73]">
                                        {{ $role->slug }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if($role->is_staff_role)
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20">
                                                Administrative Staff
                                            </span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#f5f5f7] text-[#6e6e73] border border-[#e7e7ea]">
                                                Public Customer
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-semibold">
                                        @if($role->slug === 'super_admin')
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20">
                                                Global Wildcard (*)
                                            </span>
                                        @else
                                            {{ $role->permissions_count }}
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-medium">
                                        {{ $role->users_count }}
                                    </td>
                                    <td class="py-3.5 px-6 text-right">
                                        <a
                                            href="{{ route('admin.rbac.roles.show', $role) }}"
                                            class="px-3.5 py-1.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold transition inline-flex items-center gap-1 whitespace-nowrap"
                                        >
                                            <span>Inspect</span>
                                            <span>→</span>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
