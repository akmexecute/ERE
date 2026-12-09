<x-ere.dashboard-shell
    :title="$role->name_en"
    :subtitle="__('Official Role Definition #:id permissions and assigned user audit.', ['id' => $role->id])"
    activeWorkspace="admin"
    activeNav="admin_rbac"
    :breadcrumbs="[
        ['label' => __('Role Directory'), 'url' => route('admin.rbac.roles')],
        ['label' => $role->slug]
    ]"
>
    <div class="space-y-8 text-[var(--ink)]">
        @include('admin.rbac.header')

        <div class="space-y-6">
            <!-- Back Link & Header -->
            <div class="flex flex-wrap items-center justify-between gap-2">
                <a
                    href="{{ route('admin.rbac.roles') }}"
                    class="text-xs font-semibold text-[var(--muted)] hover:text-[var(--ink)] transition flex items-center gap-1"
                >
                    <span>← Back to Role Directory</span>
                </a>
                <span class="text-xs text-[var(--muted)]">Official Role Definition #{{ $role->id }}</span>
            </div>

            <!-- Role Overview Card -->
            <div class="haven-card haven-reveal p-6 space-y-5">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <div class="flex flex-wrap items-center gap-3">
                            <h2 class="font-display text-2xl font-normal tracking-tight text-[var(--ink)]">{{ $role->name_en }}</h2>
                            <span class="haven-pill-neutral font-mono text-xs">
                                {{ $role->slug }}
                            </span>
                            @if($role->is_staff_role)
                                <span class="haven-pill text-[11px]">
                                    Administrative Staff Role
                                </span>
                            @else
                                <span class="haven-pill-neutral text-[11px]">
                                    Public Customer Role
                                </span>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-4 text-xs text-[var(--muted)] mt-2">
                            @if(!empty($role->name_am))
                                <span>አማርኛ: <strong class="text-[var(--ink)]">{{ $role->name_am }}</strong></span>
                            @endif
                            @if(!empty($role->name_om))
                                <span>Afaan Oromo: <strong class="text-[var(--ink)]">{{ $role->name_om }}</strong></span>
                            @endif
                        </div>
                    </div>

                    <div class="flex items-center gap-4 text-right shrink-0">
                        <div>
                            <div class="font-display text-2xl font-normal tracking-tight text-[var(--ink)] tabular-nums">
                                @if($role->slug === 'super_admin')
                                    <span class="text-[var(--accent)]">All (Wildcard)</span>
                                @else
                                    {{ $total_permissions }}
                                @endif
                            </div>
                            <div class="text-[11px] text-[var(--muted)] uppercase tracking-wider font-semibold">Permissions</div>
                        </div>
                        <div class="border-l border-[var(--line)] pl-4">
                            <div class="font-display text-2xl font-normal tracking-tight text-[var(--ink)] tabular-nums">{{ $total_users }}</div>
                            <div class="text-[11px] text-[var(--muted)] uppercase tracking-wider font-semibold">Assigned Users</div>
                        </div>
                    </div>
                </div>

                @if($role->slug === 'super_admin')
                    <div class="p-4 rounded-2xl border border-[var(--accent)]/25 bg-[var(--accent-soft)] text-[var(--ink)] text-xs flex items-start gap-3">
                        <span class="mt-0.5 shrink-0 inline-flex text-[var(--accent)]"><x-ere.icon name="shield-check" /></span>
                        <div>
                            <strong class="font-semibold">Wildcard Permission Authorization:</strong>
                            <p class="mt-0.5 text-[11px] text-[var(--muted)] leading-relaxed">
                                Under the ERE authorization architecture, an active Super Administrator possesses global wildcard permissions (<code class="font-mono bg-[var(--surface)]/80 text-[var(--accent)] px-1.5 py-0.5 rounded">*</code>) evaluated inside <code class="font-mono bg-[var(--surface)]/80 text-[var(--accent)] px-1.5 py-0.5 rounded">User::hasPermission()</code>. Individual database permissions do not constrain Super Admin execution.
                            </p>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Role Permissions Grouped by Business Module -->
            <div class="haven-card haven-reveal overflow-hidden">
                <div class="px-6 py-4 border-b border-[var(--line)] bg-[var(--surface-2)] flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="font-display text-base font-normal tracking-tight text-[var(--ink)]">Assigned Module Permissions</h3>
                        <p class="text-xs text-[var(--muted)]">Official permission mappings seeded for this role</p>
                    </div>
                    <span class="haven-pill-neutral text-xs">
                        {{ $permissions_by_module->count() }} Modules Covered
                    </span>
                </div>

                <div class="p-6 space-y-6 haven-stagger">
                    @forelse($permissions_by_module as $module => $perms)
                        <div class="border border-[var(--line)] rounded-2xl p-4 bg-[var(--surface-2)]">
                            <div class="flex items-center justify-between border-b border-[var(--line)] pb-2 mb-3">
                                <h4 class="text-xs font-semibold uppercase tracking-wider text-[var(--accent)]">
                                    Module: {{ ucfirst($module) }}
                                </h4>
                                <span class="text-[11px] text-[var(--muted)] font-medium">{{ $perms->count() }} permissions</span>
                            </div>
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-2">
                                @foreach($perms as $p)
                                    <div class="bg-[var(--surface)] border border-[var(--line)] rounded-xl p-3 flex flex-col justify-between">
                                        <div class="font-mono text-[11px] font-semibold text-[var(--ink)] break-all">
                                            {{ $p->slug }}
                                        </div>
                                        @if(!empty($p->description))
                                            <div class="text-[11px] text-[var(--muted)] mt-1 line-clamp-1">
                                                {{ $p->description }}
                                            </div>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @empty
                        <div class="py-8 text-center text-[var(--muted)] text-xs">
                            No granular permissions explicitly mapped to this role.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Assigned Users Table -->
            <div class="haven-table-wrap haven-reveal overflow-hidden">
                <div class="px-6 py-4 border-b border-[var(--line)] bg-[var(--surface-2)] flex items-center justify-between">
                    <div>
                        <h3 class="font-display text-base font-normal tracking-tight text-[var(--ink)]">Assigned Users</h3>
                        <p class="text-xs text-[var(--muted)]">Accounts currently holding this role</p>
                    </div>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-[var(--surface-2)] text-[var(--muted)] border-b border-[var(--line)] uppercase tracking-wider text-[11px]">
                                <th class="py-3 px-6 font-semibold">User</th>
                                <th class="py-3 px-4 font-semibold">Phone Number</th>
                                <th class="py-3 px-4 font-semibold">Status</th>
                                <th class="py-3 px-4 font-semibold">Verification Level</th>
                                <th class="py-3 px-6 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--line)] text-[var(--ink)] bg-[var(--surface)]">
                            @forelse($assigned_users as $usr)
                                <tr class="hover:bg-[var(--surface-2)]/60 transition-colors">
                                    <td class="py-3.5 px-6 font-semibold text-[var(--ink)]">
                                        {{ $usr->name }}
                                    </td>
                                    <td class="py-3.5 px-4 font-mono text-[11px] text-[var(--muted)]">
                                        {{ $usr->phone }}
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
                                    <td class="py-3.5 px-4 font-semibold text-[var(--ink)]">
                                        Level {{ $usr->verification_level }}
                                    </td>
                                    <td class="py-3.5 px-6 text-right">
                                        <a
                                            href="{{ route('admin.rbac.staff.show', $usr) }}"
                                            class="btn btn-primary haven-btn-press px-3.5 py-1.5 text-xs inline-flex items-center whitespace-nowrap"
                                        >
                                            Inspect Access →
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-8 text-center text-[var(--muted)]">
                                        No accounts currently assigned to this role.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($assigned_users->hasPages())
                    <div class="p-4 border-t border-[var(--line)] bg-[var(--surface-2)]">
                        {{ $assigned_users->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
