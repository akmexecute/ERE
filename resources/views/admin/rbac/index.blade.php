<x-ere.dashboard-shell
    :title="__('Role & Permission Management Workbench')"
    :subtitle="__('Inspect official roles, permission catalogs, manage staff role assignments, and audit privilege changes.')"
    activeWorkspace="admin"
    activeNav="admin_rbac"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => __('Admin Intelligence'), 'url' => route('admin.dashboard')],
        ['label' => __('RBAC Workbench')]
    ]"
>
    <div class="space-y-8">
        @include('admin.rbac.header')

        <div class="space-y-8">
            <!-- Live System Metric Cards -->
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 haven-stagger">
                <!-- Official Roles Metric -->
                <div class="haven-card p-6 transition-all flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Official RBAC Roles</span>
                        <div class="font-display text-3xl font-normal tracking-tight text-[var(--ink)] mt-2 tabular-nums">{{ $total_roles }}</div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 mt-4 text-xs font-medium">
                        <span class="haven-pill">
                            {{ $staff_roles_count }} Staff
                        </span>
                        <span class="haven-pill-neutral">
                            {{ $customer_roles_count }} Customer
                        </span>
                    </div>
                </div>

                <!-- Permissions Catalog Metric -->
                <div class="haven-card p-6 transition-all flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Granular Permissions</span>
                        <div class="font-display text-3xl font-normal tracking-tight text-[var(--ink)] mt-2 tabular-nums">{{ $total_permissions }}</div>
                    </div>
                    <div class="flex items-center gap-2 mt-4 text-xs font-medium">
                        <span class="haven-pill-neutral">
                            {{ $modules_count }} Business Modules
                        </span>
                    </div>
                </div>

                <!-- Active Staff Members Metric -->
                <div class="haven-card p-6 transition-all flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Active Staff Accounts</span>
                        <div class="font-display text-3xl font-normal tracking-tight text-[var(--accent)] mt-2 tabular-nums">{{ $staff_users_count }}</div>
                    </div>
                    <div class="flex items-center gap-2 mt-4 text-xs font-medium">
                        <span class="text-[var(--muted)] text-xs font-medium">
                            {{ $staff_role_assignments_count }} Staff Role Grants
                        </span>
                    </div>
                </div>

                <!-- Direct Permissions Metric -->
                <div class="haven-card p-6 transition-all flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Direct User Permissions</span>
                        <div class="font-display text-3xl font-normal tracking-tight text-amber-600 dark:text-amber-400 mt-2 tabular-nums">{{ $direct_user_permissions_count }}</div>
                    </div>
                    <div class="flex items-center gap-2 mt-4 text-xs font-medium">
                        <span class="text-[var(--muted)] text-xs font-medium">
                            Individual User Grants
                        </span>
                    </div>
                </div>
            </div>

            <!-- Security Architecture & Safeguards Banner -->
            <div class="rounded-3xl border border-white/10 bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173352] text-white p-7 sm:p-9 shadow-xl flex flex-col md:flex-row md:items-center justify-between gap-6 haven-reveal">
                <div class="space-y-2 max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#f15a24]/20 text-[#ff8e66] border border-[#f15a24]/30 uppercase tracking-wider">
                            Immutable Security Governance
                        </span>
                        <span class="text-xs text-white/70 font-medium">Phase 5 · Custom RBAC Engine</span>
                    </div>
                    <h2 class="font-display text-2xl font-normal tracking-tight text-white mt-1">Relational Custom RBAC Architecture</h2>
                    <p class="text-xs text-white/80 leading-relaxed font-normal">
                        ERE enforces authorization via a custom relational database engine (<code class="bg-white/10 text-[#ff9c73] px-1.5 py-0.5 rounded font-mono">user_roles</code>, <code class="bg-white/10 text-[#ff9c73] px-1.5 py-0.5 rounded font-mono">role_permissions</code>, and <code class="bg-white/10 text-[#ff9c73] px-1.5 py-0.5 rounded font-mono">user_permissions</code>).
                        Active Super Administrators enjoy global wildcard authorization. Customer roles and staff roles are strictly partitioned, and all privilege modifications produce append-only audit records.
                    </p>
                </div>
                <div class="flex flex-col sm:flex-row gap-3 shrink-0">
                    <a
                        href="{{ route('admin.rbac.staff') }}"
                        class="px-6 py-3 rounded-full bg-[#f15a24] hover:bg-[#d94d1a] text-white text-xs font-semibold text-center transition-all shadow-md"
                    >
                        Manage Staff Assignments →
                    </a>
                    <a
                        href="{{ route('admin.rbac.permissions') }}"
                        class="px-5 py-3 rounded-full bg-white/10 hover:bg-white/20 text-white text-xs font-semibold text-center transition-all border border-white/15"
                    >
                        Explore Permissions Catalog
                    </a>
                </div>
            </div>

            <!-- Quick Access Workspaces -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 haven-stagger">
                <!-- Workspace 1: Roles Directory -->
                <div class="haven-card-hover p-6 sm:p-7 flex flex-col justify-between space-y-5">
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-[#0e2238] text-[#ff8e66] flex items-center justify-center font-semibold">
                            <x-ere.icon name="award" />
                        </div>
                        <h3 class="font-display text-lg font-normal tracking-tight text-[var(--ink)]">Role Directory &amp; Matrix</h3>
                        <p class="text-xs text-[var(--muted)] leading-relaxed font-normal">
                            Inspect all official system roles, view granular permission mappings, and verify staff vs customer classification.
                        </p>
                    </div>
                    <a
                        href="{{ route('admin.rbac.roles') }}"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-[var(--ink)] hover:text-[var(--accent)] transition"
                    >
                        <span>View Role Matrix</span>
                        <x-ere.icon name="arrow-right" />
                    </a>
                </div>

                <!-- Workspace 2: Staff Role Assignments -->
                <div class="haven-card-hover p-6 sm:p-7 flex flex-col justify-between space-y-5">
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-[#0e2238] text-[#ff8e66] flex items-center justify-center font-semibold">
                            <x-ere.icon name="users" />
                        </div>
                        <h3 class="font-display text-lg font-normal tracking-tight text-[var(--ink)]">Staff Access Management</h3>
                        <p class="text-xs text-[var(--muted)] leading-relaxed font-normal">
                            Search staff accounts, assign approved staff roles (Moderator, Property Admin, Finance Officer, etc.), and inspect effective access.
                        </p>
                    </div>
                    <a
                        href="{{ route('admin.rbac.staff') }}"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-[var(--ink)] hover:text-[var(--accent)] transition"
                    >
                        <span>Manage Staff Access</span>
                        <x-ere.icon name="arrow-right" />
                    </a>
                </div>

                <!-- Workspace 3: Assignment Audit Trail -->
                <div class="haven-card-hover p-6 sm:p-7 flex flex-col justify-between space-y-5">
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-[#0e2238] text-[#ff8e66] flex items-center justify-center font-semibold">
                            <x-ere.icon name="clipboard-list" />
                        </div>
                        <h3 class="font-display text-lg font-normal tracking-tight text-[var(--ink)]">Assignment Audit History</h3>
                        <p class="text-xs text-[var(--muted)] leading-relaxed font-normal">
                            Review immutable audit logs recording every role assignment, role removal, direct permission grant, and denied unauthorized attempts.
                        </p>
                    </div>
                    <a
                        href="{{ route('admin.rbac.audit') }}"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-[var(--ink)] hover:text-[var(--accent)] transition"
                    >
                        <span>View Audit Records</span>
                        <x-ere.icon name="arrow-right" />
                    </a>
                </div>
            </div>

            <!-- Recent RBAC Audit Activity Table -->
            <div class="haven-table-wrap haven-reveal overflow-hidden">
                <div class="px-6 sm:px-8 py-5 border-b border-[var(--line)] bg-[var(--surface-2)] flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="font-display text-lg font-normal tracking-tight text-[var(--ink)]">Recent Role &amp; Permission Modifications</h3>
                        <p class="text-xs text-[var(--muted)] mt-0.5">Live append-only audit activity log</p>
                    </div>
                    <a
                        href="{{ route('admin.rbac.audit') }}"
                        class="text-xs font-semibold text-[var(--ink)] hover:text-[var(--accent)] transition"
                    >
                        View All Audit Records →
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-[var(--surface-2)] text-[var(--muted)] border-b border-[var(--line)] uppercase tracking-wider text-[10px] font-semibold">
                                <th class="py-4 px-6 sm:px-8">Timestamp</th>
                                <th class="py-4 px-4">Action</th>
                                <th class="py-4 px-4">Target User ID</th>
                                <th class="py-4 px-4">Admin ID</th>
                                <th class="py-4 px-6 sm:px-8">Documented Reason</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--line)] text-[var(--ink)] bg-[var(--surface)]">
                            @forelse($recent_audit_logs as $log)
                                <tr class="hover:bg-[var(--surface-2)]/60 transition-colors">
                                    <td class="py-4 px-6 sm:px-8 font-mono text-[11px] text-[var(--muted)] whitespace-nowrap">
                                        {{ $log->created_at->format('Y-m-d H:i:s') }}
                                    </td>
                                    <td class="py-4 px-4 font-semibold">
                                        @if(str_contains($log->action, 'assigned') || str_contains($log->action, 'granted'))
                                            <span class="haven-pill text-[10px]">
                                                {{ str_replace('rbac.', '', $log->action) }}
                                            </span>
                                        @elseif(str_contains($log->action, 'removed') || str_contains($log->action, 'revoked'))
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/50">
                                                {{ str_replace('rbac.', '', $log->action) }}
                                            </span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300 border border-rose-200 dark:border-rose-800/50">
                                                {{ str_replace('rbac.', '', $log->action) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4 font-mono font-semibold text-[var(--ink)]">
                                        #{{ $log->auditable_id }}
                                    </td>
                                    <td class="py-4 px-4 font-mono font-semibold text-[var(--ink)]">
                                        #{{ $log->user_id ?? 'System' }}
                                    </td>
                                    <td class="py-4 px-6 sm:px-8 text-[var(--muted)] font-medium">
                                        {{ $log->reason ?? 'No explanation recorded' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12 text-center text-[var(--muted)] font-medium">
                                        No RBAC administrative changes recorded yet.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
