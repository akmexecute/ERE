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
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                <!-- Official Roles Metric -->
                <div class="ere-panel p-6 transition-all flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Official RBAC Roles</span>
                        <div class="text-3xl font-semibold tracking-tight text-[#1d1d1f] mt-2">{{ $total_roles }}</div>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 mt-4 text-xs font-medium">
                        <span class="px-2.5 py-0.5 rounded-full bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20 font-semibold">
                            {{ $staff_roles_count }} Staff
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full bg-[#f5f5f7] text-[#1d1d1f] font-semibold border border-[#e7e7ea]">
                            {{ $customer_roles_count }} Customer
                        </span>
                    </div>
                </div>

                <!-- Permissions Catalog Metric -->
                <div class="ere-panel p-6 transition-all flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Granular Permissions</span>
                        <div class="text-3xl font-semibold tracking-tight text-[#1d1d1f] mt-2">{{ $total_permissions }}</div>
                    </div>
                    <div class="flex items-center gap-2 mt-4 text-xs font-medium">
                        <span class="px-2.5 py-0.5 rounded-full bg-[#ece8df] text-[#1d1d1f] border border-[#e7e7ea] font-semibold">
                            {{ $modules_count }} Business Modules
                        </span>
                    </div>
                </div>

                <!-- Active Staff Members Metric -->
                <div class="ere-panel p-6 transition-all flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Active Staff Accounts</span>
                        <div class="text-3xl font-semibold tracking-tight text-[#315c50] mt-2">{{ $staff_users_count }}</div>
                    </div>
                    <div class="flex items-center gap-2 mt-4 text-xs font-medium">
                        <span class="text-[#6e6e73] text-xs font-medium">
                            {{ $staff_role_assignments_count }} Staff Role Grants
                        </span>
                    </div>
                </div>

                <!-- Direct Permissions Metric -->
                <div class="ere-panel p-6 transition-all flex flex-col justify-between">
                    <div>
                        <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Direct User Permissions</span>
                        <div class="text-3xl font-semibold tracking-tight text-amber-700 mt-2">{{ $direct_user_permissions_count }}</div>
                    </div>
                    <div class="flex items-center gap-2 mt-4 text-xs font-medium">
                        <span class="text-[#6e6e73] text-xs font-medium">
                            Individual User Grants
                        </span>
                    </div>
                </div>
            </div>

            <!-- Security Architecture & Safeguards Banner -->
            <div class="rounded-3xl border border-[#1d1d1f] bg-[#1d1d1f] text-white p-7 sm:p-9 shadow-xl flex flex-col md:flex-row md:items-center justify-between gap-6">
                <div class="space-y-2 max-w-2xl">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#dce8e2] text-[#315c50] uppercase tracking-wider">
                            Immutable Security Governance
                        </span>
                        <span class="text-xs text-white/70 font-medium">Phase 5 · Custom RBAC Engine</span>
                    </div>
                    <h2 class="text-xl font-semibold tracking-tight text-white mt-1">Relational Custom RBAC Architecture</h2>
                    <p class="text-xs text-white/80 leading-relaxed font-normal">
                        ERE enforces authorization via a custom relational database engine (<code class="bg-white/10 text-[#dce8e2] px-1.5 py-0.5 rounded font-mono">user_roles</code>, <code class="bg-white/10 text-[#dce8e2] px-1.5 py-0.5 rounded font-mono">role_permissions</code>, and <code class="bg-white/10 text-[#dce8e2] px-1.5 py-0.5 rounded font-mono">user_permissions</code>).
                        Active Super Administrators enjoy global wildcard authorization. Customer roles and staff roles are strictly partitioned, and all privilege modifications produce append-only audit records.
                    </p>
                </div>
                <div class="flex flex-col sm:flex-row gap-3 shrink-0">
                    <a
                        href="{{ route('admin.rbac.staff') }}"
                        class="px-6 py-3 rounded-full bg-[#dce8e2] hover:bg-white text-[#1d1d1f] text-xs font-semibold text-center transition-all"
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
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <!-- Workspace 1: Roles Directory -->
                <div class="ere-panel p-6 sm:p-7 transition-all flex flex-col justify-between space-y-5">
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-[#1d1d1f] text-[#dce8e2] flex items-center justify-center text-xl font-semibold">
                            🎭
                        </div>
                        <h3 class="text-base font-semibold tracking-tight text-[#1d1d1f]">Role Directory &amp; Matrix</h3>
                        <p class="text-xs text-[#6e6e73] leading-relaxed font-normal">
                            Inspect all official system roles, view granular permission mappings, and verify staff vs customer classification.
                        </p>
                    </div>
                    <a
                        href="{{ route('admin.rbac.roles') }}"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#1d1d1f] hover:text-[#315c50] transition"
                    >
                        <span>View Role Matrix</span>
                        <span>→</span>
                    </a>
                </div>

                <!-- Workspace 2: Staff Role Assignments -->
                <div class="ere-panel p-6 sm:p-7 transition-all flex flex-col justify-between space-y-5">
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-[#1d1d1f] text-[#dce8e2] flex items-center justify-center text-xl font-semibold">
                            👥
                        </div>
                        <h3 class="text-base font-semibold tracking-tight text-[#1d1d1f]">Staff Access Management</h3>
                        <p class="text-xs text-[#6e6e73] leading-relaxed font-normal">
                            Search staff accounts, assign approved staff roles (Moderator, Property Admin, Finance Officer, etc.), and inspect effective access.
                        </p>
                    </div>
                    <a
                        href="{{ route('admin.rbac.staff') }}"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#1d1d1f] hover:text-[#315c50] transition"
                    >
                        <span>Manage Staff Access</span>
                        <span>→</span>
                    </a>
                </div>

                <!-- Workspace 3: Assignment Audit Trail -->
                <div class="ere-panel p-6 sm:p-7 transition-all flex flex-col justify-between space-y-5">
                    <div class="space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-[#1d1d1f] text-[#dce8e2] flex items-center justify-center text-xl font-semibold">
                            🕵️
                        </div>
                        <h3 class="text-base font-semibold tracking-tight text-[#1d1d1f]">Assignment Audit History</h3>
                        <p class="text-xs text-[#6e6e73] leading-relaxed font-normal">
                            Review immutable audit logs recording every role assignment, role removal, direct permission grant, and denied unauthorized attempts.
                        </p>
                    </div>
                    <a
                        href="{{ route('admin.rbac.audit') }}"
                        class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#1d1d1f] hover:text-[#315c50] transition"
                    >
                        <span>View Audit Records</span>
                        <span>→</span>
                    </a>
                </div>
            </div>

            <!-- Recent RBAC Audit Activity Table -->
            <div class="ere-panel ere-table-shell overflow-hidden">
                <div class="px-6 sm:px-8 py-5 border-b border-[#e7e7ea] flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h3 class="text-lg font-semibold tracking-tight text-[#1d1d1f]">Recent Role &amp; Permission Modifications</h3>
                        <p class="text-xs text-[#6e6e73] mt-0.5">Live append-only audit activity log</p>
                    </div>
                    <a
                        href="{{ route('admin.rbac.audit') }}"
                        class="text-xs font-semibold text-[#1d1d1f] hover:text-[#315c50] transition"
                    >
                        View All Audit Records →
                    </a>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-[#f5f5f7] text-[#6e6e73] border-b border-[#e7e7ea] uppercase tracking-wider text-[10px] font-semibold">
                                <th class="py-4 px-6 sm:px-8">Timestamp</th>
                                <th class="py-4 px-4">Action</th>
                                <th class="py-4 px-4">Target User ID</th>
                                <th class="py-4 px-4">Admin ID</th>
                                <th class="py-4 px-6 sm:px-8">Documented Reason</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e7e7ea] text-[#1d1d1f]">
                            @forelse($recent_audit_logs as $log)
                                <tr class="hover:bg-[#f5f5f7]/60 transition">
                                    <td class="py-4 px-6 sm:px-8 font-mono text-[11px] text-[#6e6e73] whitespace-nowrap">
                                        {{ $log->created_at->format('Y-m-d H:i:s') }}
                                    </td>
                                    <td class="py-4 px-4 font-semibold">
                                        @if(str_contains($log->action, 'assigned') || str_contains($log->action, 'granted'))
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20">
                                                {{ str_replace('rbac.', '', $log->action) }}
                                            </span>
                                        @elseif(str_contains($log->action, 'removed') || str_contains($log->action, 'revoked'))
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                                                {{ str_replace('rbac.', '', $log->action) }}
                                            </span>
                                        @else
                                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-rose-100 text-rose-800 border border-rose-200">
                                                {{ str_replace('rbac.', '', $log->action) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-4 px-4 font-mono font-semibold text-[#1d1d1f]">
                                        #{{ $log->auditable_id }}
                                    </td>
                                    <td class="py-4 px-4 font-mono font-semibold text-[#1d1d1f]">
                                        #{{ $log->user_id ?? 'System' }}
                                    </td>
                                    <td class="py-4 px-6 sm:px-8 text-[#6e6e73] font-medium">
                                        {{ $log->reason ?? 'No explanation recorded' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-12 text-center text-[#6e6e73] font-medium">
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
