<x-ere.dashboard-shell
    :title="__('Staff Access Directory')"
    :subtitle="__('Manage administrative role assignments and individual permissions for platform personnel.')"
    activeWorkspace="admin"
    activeNav="admin_rbac"
    :breadcrumbs="[
        ['label' => __('RBAC Workbench'), 'url' => route('admin.rbac.index')],
        ['label' => __('Staff Access Directory')]
    ]"
>
    <div class="space-y-8 text-[var(--ink)]">
        @include('admin.rbac.header')

        <div class="space-y-6">
            <!-- Header & Filters -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="font-display text-xl font-normal tracking-tight text-[var(--ink)]">Staff Access Directory</h2>
                    <p class="text-xs text-[var(--muted)]">
                        Manage administrative role assignments and individual permissions for platform personnel.
                    </p>
                </div>
            </div>

            <!-- Filter Controls Form -->
            <form method="GET" action="{{ route('admin.rbac.staff') }}" class="haven-card p-5 haven-reveal">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                    <!-- Search Input -->
                    <div class="lg:col-span-2 min-w-0">
                        <label class="block text-[11px] font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">Search Staff Member</label>
                        <input
                            type="text"
                            name="search"
                            value="{{ $currentSearch }}"
                            placeholder="Search name, phone (+251...), email..."
                            class="haven-input w-full text-xs"
                        />
                    </div>

                    <!-- Role Filter -->
                    <div class="min-w-0">
                        <label class="block text-[11px] font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">Staff Role</label>
                        <select
                            name="role"
                            class="haven-select w-full max-w-full min-w-0 truncate text-xs"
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
                        <label class="block text-[11px] font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">Account Status</label>
                        <select
                            name="status"
                            class="haven-select w-full max-w-full min-w-0 truncate text-xs"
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
                            <label class="block text-[11px] font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">Directory Scope</label>
                            <select
                                name="scope"
                                class="haven-select w-full max-w-full min-w-0 truncate text-xs"
                            >
                                <option value="staff" {{ $currentScope === 'staff' ? 'selected' : '' }}>Staff Personnel</option>
                                <option value="all" {{ $currentScope === 'all' ? 'selected' : '' }}>All Users (Onboard Staff)</option>
                            </select>
                        </div>

                        <button
                            type="submit"
                            class="btn btn-primary haven-btn-press text-xs shrink-0 cursor-pointer"
                        >
                            Filter
                        </button>
                    </div>
                </div>
            </form>

            <!-- Staff Table -->
            <div class="haven-table-wrap haven-reveal overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-[var(--surface-2)] text-[var(--muted)] border-b border-[var(--line)] uppercase tracking-wider text-[11px]">
                                <th class="py-3.5 px-6 font-semibold">Staff Member</th>
                                <th class="py-3.5 px-4 font-semibold">Phone Number</th>
                                <th class="py-3.5 px-4 font-semibold">Assigned Roles</th>
                                <th class="py-3.5 px-4 font-semibold text-center">Direct Grants</th>
                                <th class="py-3.5 px-4 font-semibold">Status</th>
                                <th class="py-3.5 px-6 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--line)] text-[var(--ink)] bg-[var(--surface)]">
                            @forelse($staffUsers as $usr)
                                <tr class="hover:bg-[var(--surface-2)]/60 transition-colors">
                                    <td class="py-3.5 px-6 font-semibold text-[var(--ink)]">
                                        <div>{{ $usr->name }}</div>
                                        @if(!empty($usr->email))
                                            <div class="text-[11px] font-normal text-[var(--muted)]">{{ $usr->email }}</div>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 font-mono text-[11px] text-[var(--muted)]">
                                        {{ $usr->phone }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="flex items-center gap-1.5 flex-wrap">
                                            @forelse($usr->roles as $r)
                                                @if($r->slug === 'super_admin')
                                                    <span class="haven-pill-neutral text-[10px]">
                                                        Super Admin
                                                    </span>
                                                @elseif($r->is_staff_role)
                                                    <span class="haven-pill text-[10px]">
                                                        {{ $r->name_en }}
                                                    </span>
                                                @else
                                                    <span class="haven-pill-neutral text-[10px]">
                                                        {{ $r->name_en }}
                                                    </span>
                                                @endif
                                            @empty
                                                <span class="text-[11px] text-[var(--muted)] italic">No roles assigned</span>
                                            @endforelse
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 text-center font-semibold">
                                        @if($usr->direct_permissions_count > 0)
                                            <span class="haven-pill-neutral text-[10px]">
                                                {{ $usr->direct_permissions_count }} direct
                                            </span>
                                        @else
                                            <span class="text-[var(--muted)] font-normal">0</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if($usr->status === 'active')
                                            <span class="haven-pill text-[10px]">Active</span>
                                        @elseif($usr->status === 'suspended')
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300">Suspended</span>
                                        @else
                                            <span class="haven-pill-neutral text-[10px]">{{ $usr->status }}</span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-6 text-right">
                                        <a
                                            href="{{ route('admin.rbac.staff.show', $usr) }}"
                                            class="btn btn-primary haven-btn-press px-3.5 py-1.5 text-xs inline-flex items-center gap-1 whitespace-nowrap"
                                        >
                                            <span>Manage Access</span>
                                            <span>→</span>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-[var(--muted)]">
                                        No staff accounts found matching the criteria.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($staffUsers->hasPages())
                    <div class="p-4 border-t border-[var(--line)] bg-[var(--surface-2)]">
                        {{ $staffUsers->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
