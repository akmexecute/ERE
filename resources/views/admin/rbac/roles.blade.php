<x-ere.dashboard-shell
    :title="__('Official Role Directory')"
    :subtitle="__('All 14 official system roles registered in the ERE RBAC schema.')"
    activeWorkspace="admin"
    activeNav="admin_rbac"
    :breadcrumbs="[
        ['label' => __('RBAC Workbench'), 'url' => route('admin.rbac.index')],
        ['label' => __('Roles')]
    ]"
>
    <div class="space-y-8 text-[var(--ink)]">
        @include('admin.rbac.header')

        <div class="space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="font-display text-xl font-normal tracking-tight text-[var(--ink)]">Official Role Directory</h2>
                    <p class="text-xs text-[var(--muted)]">All 14 official system roles registered in the ERE RBAC schema.</p>
                </div>
                <div class="flex flex-wrap items-center gap-2 text-xs">
                    <span class="haven-pill font-semibold">
                        8 Staff Roles
                    </span>
                    <span class="haven-pill-neutral font-semibold">
                        6 Customer Roles
                    </span>
                </div>
            </div>

            <div class="haven-table-wrap haven-reveal overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-[var(--surface-2)] text-[var(--muted)] border-b border-[var(--line)] uppercase tracking-wider text-[11px]">
                                <th class="py-3.5 px-6 font-semibold">Role Name</th>
                                <th class="py-3.5 px-4 font-semibold">Role Slug</th>
                                <th class="py-3.5 px-4 font-semibold">Classification</th>
                                <th class="py-3.5 px-4 font-semibold text-right">Permissions</th>
                                <th class="py-3.5 px-4 font-semibold text-right">Assigned Users</th>
                                <th class="py-3.5 px-6 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--line)] text-[var(--ink)] bg-[var(--surface)]">
                            @foreach($roles as $role)
                                <tr class="hover:bg-[var(--surface-2)]/60 transition-colors">
                                    <td class="py-3.5 px-6 font-semibold text-[var(--ink)]">
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span>{{ $role->name_en }}</span>
                                            @if(!empty($role->name_am))
                                                <span class="font-normal text-[var(--muted)] text-[11px]">({{ $role->name_am }})</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="py-3.5 px-4 font-mono text-[11px] text-[var(--muted)]">
                                        {{ $role->slug }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        @if($role->is_staff_role)
                                            <span class="haven-pill text-[10px]">
                                                Administrative Staff
                                            </span>
                                        @else
                                            <span class="haven-pill-neutral text-[10px]">
                                                Public Customer
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-semibold tabular-nums">
                                        @if($role->slug === 'super_admin')
                                            <span class="haven-pill text-[10px]">
                                                Global Wildcard (*)
                                            </span>
                                        @else
                                            {{ $role->permissions_count }}
                                        @endif
                                    </td>
                                    <td class="py-3.5 px-4 text-right font-medium tabular-nums">
                                        {{ $role->users_count }}
                                    </td>
                                    <td class="py-3.5 px-6 text-right">
                                        <a
                                            href="{{ route('admin.rbac.roles.show', $role) }}"
                                            class="btn btn-primary haven-btn-press px-3.5 py-1.5 text-xs inline-flex items-center gap-1 whitespace-nowrap"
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
</x-ere.dashboard-shell>
