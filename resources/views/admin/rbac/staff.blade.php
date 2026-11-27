<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        @include('admin.rbac.header')

        <div class="space-y-6">
            <!-- Header & Filters -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight text-[#1d1d1f]">Staff Access Directory</h2>
                    <p class="text-xs text-[#6e6e73]">
                        Manage administrative role assignments and individual permissions for platform personnel.
                    </p>
                </div>
            </div>

            <!-- Filter Controls Form -->
            <form method="GET" action="{{ route('admin.rbac.staff') }}" class="ere-panel p-5">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <!-- Search Input -->
                    <div class="lg:col-span-2 min-w-0">
                        <label class="block text-[11px] font-semibold text-[#6e6e73] uppercase tracking-wider mb-1.5">Search Staff Member</label>
                        <input
                            type="text"
                            name="search"
                            value="{{ $currentSearch }}"
                            placeholder="Search name, phone (+251...), email..."
                            class="ere-input w-full text-xs"
                        />
                    </div>

                    <!-- Role Filter -->
                    <div class="min-w-0">
                        <label class="block text-[11px] font-semibold text-[#6e6e73] uppercase tracking-wider mb-1.5">Staff Role</label>
                        <select
                            name="role"
                            class="ere-input w-full max-w-full min-w-0 truncate text-xs"
                        >
                            <option value="">All Staff Roles</option>
                            @foreach($availableStaffRoles as $r)
                                <option value="{{ $r->slug }}" {{ $currentRole === $r->slug ? 'selected' : '' }}>
                                    {{ $r->name_en }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Status Filter -->
                    <div class="min-w-0">
                        <label class="block text-[11px] font-semibold text-[#6e6e73] uppercase tracking-wider mb-1.5">Account Status</label>
                        <select
                            name="status"
                            class="ere-input w-full max-w-full min-w-0 truncate text-xs"
                        >
                            <option value="">All Statuses</option>
                            <option value="active" {{ $currentStatus === 'active' ? 'selected' : '' }}>Active</option>
                            <option value="suspended" {{ $currentStatus === 'suspended' ? 'selected' : '' }}>Suspended</option>
                            <option value="banned" {{ $currentStatus === 'banned' ? 'selected' : '' }}>Banned</option>
                        </select>
                    </div>

                    <!-- Scope Filter & Actions -->
                    <div class="flex flex-wrap sm:flex-nowrap items-end gap-2 min-w-0">
                        <div class="grow min-w-0">
                            <label class="block text-[11px] font-semibold text-[#6e6e73] uppercase tracking-wider mb-1.5">Directory Scope</label>
                            <select
                                name="scope"
                                class="ere-input w-full max-w-full min-w-0 truncate text-xs"
                            >
                                <option value="staff" {{ $currentScope === 'staff' ? 'selected' : '' }}>Staff Personnel</option>
                                <option value="all" {{ $currentScope === 'all' ? 'selected' : '' }}>All Users (Onboard Staff)</option>
                            </select>
                        </div>

                        <button
                            type="submit"
                            class="px-4 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs transition shrink-0"
                        >
                            Filter
                        </button>
                    </div>
                </div>
            </form>

            <!-- Staff Table -->
            <div class="ere-panel ere-table-shell overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-[#f5f5f7] text-[#6e6e73] border-b border-[#e7e7ea] uppercase tracking-wider text-[11px]">
                                <th class="py-3.5 px-6 font-semibold">Staff Member</th>
                                <th class="py-3.5 px-4 font-semibold">Phone Number</th>
                                <th class="py-3.5 px-4 font-semibold">Assigned Roles</th>
                                <th class="py-3.5 px-4 font-semibold text-center">Direct Grants</th>
                                <th class="py-3.5 px-4 font-semibold">Status</th>
                                <th class="py-3.5 px-6 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e7e7ea] text-[#1d1d1f]">
                            @forelse($staffUsers as $usr)
                                <tr class="hover:bg-[#f5f5f7]/60 transition">
                                    <td class="py-3.5 px-6 font-semibold text-[#1d1d1f]">
                                        <div>{{ $usr->name }}</div>
                                        @if(!empty($usr->email))
                                            <div class="text-[11px] font-normal text-[#6e6e73]">{{ $usr->email }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 font-mono text-[11px] text-[#6e6e73]">
                                        {{ $usr->phone }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            @forelse($usr->roles as $r)
                                                @if($r->slug === 'super_admin')
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#ece8df] text-[#1d1d1f] border border-[#e7e7ea]">
                                                        Super Admin
                                                    </span>
                                                @elseif($r->is_staff_role)
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20">
                                                        {{ $r->name_en }}
                                                    </span>
                                                @else
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-medium bg-[#f5f5f7] text-[#6e6e73] border border-[#e7e7ea]">
                                                        {{ $r->name_en }}
                                                    </span>
                                                @endif
                                            @empty
                                                <span class="text-[11px] text-[#6e6e73] italic">No roles assigned</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-center font-semibold">
                                        @if($usr->direct_permissions_count > 0)
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#ece8df] text-[#1d1d1f] border border-[#e7e7ea]">
                                                {{ $usr->direct_permissions_count }} direct
                                            </span>
                                        @else
                                            <span class="text-[#6e6e73] font-normal">0</span>
                                        @endif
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
                                    <td class="py-3.5 px-6 text-right">
                                        <a
                                            href="{{ route('admin.rbac.staff.show', $usr) }}"
                                            class="px-3.5 py-1.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold transition text-xs inline-flex items-center gap-1 whitespace-nowrap"
                                        >
                                            <span>Manage Access</span>
                                            <span>→</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-[#6e6e73]">
                                        No staff accounts found matching the criteria.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($staffUsers->hasPages())
                    <div class="p-4 border-t border-[#e7e7ea] bg-[#f5f5f7]">
                        {{ $staffUsers->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
