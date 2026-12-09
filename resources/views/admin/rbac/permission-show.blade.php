<x-ere.dashboard-shell
    :title="$permission->slug"
    :subtitle="__('Module: :module • Permission Definition #:id', ['module' => ucfirst($permission->module), 'id' => $permission->id])"
    activeWorkspace="admin"
    activeNav="admin_rbac"
    :breadcrumbs="[
        ['label' => __('Permission Catalog'), 'url' => route('admin.rbac.permissions')],
        ['label' => $permission->slug]
    ]"
>
    <div class="space-y-8 text-[var(--ink)]">
        @include('admin.rbac.header')

        <div class="space-y-6">
            <!-- Back Link & Header -->
            <div class="flex flex-wrap items-center justify-between gap-2">
                <a
                    href="{{ route('admin.rbac.permissions') }}"
                    class="text-xs font-semibold text-[var(--muted)] hover:text-[var(--ink)] transition flex items-center gap-1"
                >
                    <span>← Back to Permission Catalog</span>
                </a>
                <span class="text-xs text-[var(--muted)]">Permission Definition #{{ $permission->id }}</span>
            </div>

            <!-- Permission Overview Card -->
            <div class="haven-card haven-reveal p-6 space-y-4">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="haven-pill-neutral text-[10px] font-semibold uppercase tracking-wider">
                                Module: {{ ucfirst($permission->module) }}
                            </span>
                            @if($is_protected)
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 dark:bg-rose-950/40 text-rose-900 dark:text-rose-300 border border-rose-200 dark:border-rose-800/50 inline-flex items-center gap-1">
                                    <x-ere.icon name="lock" />
                                    <span>Protected Administrative Permission</span>
                                </span>
                            @endif
                        </div>
                        <h2 class="text-2xl font-mono font-semibold tracking-tight text-[var(--ink)] mt-1.5 break-all">
                            {{ $permission->slug }}
                        </h2>
                        @if(!empty($permission->description))
                            <p class="text-xs text-[var(--muted)] mt-1">{{ $permission->description }}</p>
                        @endif
                    </div>

                    <div class="flex items-center gap-6 shrink-0">
                        <div class="text-center">
                            <div class="font-display text-2xl font-normal tracking-tight text-[var(--ink)] tabular-nums">{{ $granting_roles->count() }}</div>
                            <div class="text-[11px] text-[var(--muted)] uppercase tracking-wider font-semibold">Roles</div>
                        </div>
                        <div class="border-l border-[var(--line)] pl-6 text-center">
                            <div class="font-display text-2xl font-normal tracking-tight text-[var(--ink)] tabular-nums">{{ $direct_users->total() }}</div>
                            <div class="text-[11px] text-[var(--muted)] uppercase tracking-wider font-semibold">Direct Users</div>
                        </div>
                    </div>
                </div>

                @if($is_protected)
                    <div class="p-4 rounded-2xl border border-rose-200 dark:border-rose-800/50 bg-rose-50 dark:bg-rose-950/30 text-rose-900 dark:text-rose-200 text-xs flex items-start gap-3">
                        <span class="mt-0.5 shrink-0 inline-flex text-rose-600 dark:text-rose-400"><x-ere.icon name="shield-alert" /></span>
                        <div>
                            <strong class="font-semibold">Protected Capability Limitation:</strong>
                            <p class="mt-0.5 text-[11px] leading-relaxed">
                                This permission controls sensitive platform operations (<code class="font-mono bg-rose-100 dark:bg-rose-900/50 px-1 py-0.5 rounded">{{ $permission->slug }}</code>). To prevent privilege escalation, it is reserved for authorized system roles and cannot be granted to staff accounts through standard individual user overrides.
                            </p>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Granting Roles Section -->
            <div class="haven-card haven-reveal overflow-hidden">
                <div class="px-6 py-4 border-b border-[var(--line)] bg-[var(--surface-2)]">
                    <h3 class="font-display text-base font-normal tracking-tight text-[var(--ink)]">Roles Granting this Permission</h3>
                    <p class="text-xs text-[var(--muted)]">Users with any of these assigned roles automatically inherit this permission</p>
                </div>

                <div class="p-6">
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 haven-stagger">
                        @forelse($granting_roles as $r)
                            <div class="border border-[var(--line)] rounded-2xl p-3.5 bg-[var(--surface-2)] flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <h4 class="font-semibold text-[var(--ink)] text-xs truncate">{{ $r->name_en }}</h4>
                                    <span class="font-mono text-[10px] text-[var(--muted)]">{{ $r->slug }}</span>
                                </div>
                                @if($r->is_staff_role)
                                    <span class="haven-pill text-[10px] shrink-0">Staff</span>
                                @else
                                    <span class="haven-pill-neutral text-[10px] shrink-0">Customer</span>
                                @endif
                            </div>
                        @empty
                            <div class="col-span-3 py-6 text-center text-[var(--muted)] text-xs">
                                No roles currently grant this permission by default.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>

            <!-- Directly Assigned Users Table -->
            <div class="haven-table-wrap haven-reveal overflow-hidden">
                <div class="px-6 py-4 border-b border-[var(--line)] bg-[var(--surface-2)]">
                    <h3 class="font-display text-base font-normal tracking-tight text-[var(--ink)]">Direct User Grants</h3>
                    <p class="text-xs text-[var(--muted)]">Users who possess an explicit individual user-permission grant for this capability</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-[var(--surface-2)] text-[var(--muted)] border-b border-[var(--line)] uppercase tracking-wider text-[11px]">
                                <th class="py-3 px-6 font-semibold">User</th>
                                <th class="py-3 px-4 font-semibold">Phone Number</th>
                                <th class="py-3 px-4 font-semibold">Account Status</th>
                                <th class="py-3 px-6 font-semibold text-right">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--line)] text-[var(--ink)] bg-[var(--surface)]">
                            @forelse($direct_users as $usr)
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
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300">{{ $usr->status }}</span>
                                        @endif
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
                                    <td colspan="4" class="py-8 text-center text-[var(--muted)]">
                                        No individual direct user grants recorded for this permission.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($direct_users->hasPages())
                    <div class="p-4 border-t border-[var(--line)] bg-[var(--surface-2)]">
                        {{ $direct_users->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
