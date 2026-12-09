<x-ere.dashboard-shell
    :title="__('Assignment Audit History')"
    :subtitle="__('Immutable append-only ledger of role and permission modifications across the platform.')"
    activeWorkspace="admin"
    activeNav="admin_rbac"
    :breadcrumbs="[
        ['label' => __('RBAC Workbench'), 'url' => route('admin.rbac.index')],
        ['label' => __('Audit History')]
    ]"
>
    <div class="space-y-8 text-[var(--ink)]">
        @include('admin.rbac.header')

        <div class="space-y-6">
            <!-- Header & Explainer -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="font-display text-xl font-normal tracking-tight text-[var(--ink)]">Assignment Audit History</h2>
                    <p class="text-xs text-[var(--muted)]">
                        Immutable append-only ledger of role and permission modifications across the platform.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="haven-pill-neutral text-[11px]">
                        {{ $auditLogs->total() }} Total Events
                    </span>
                </div>
            </div>

            <!-- Filter Controls Form -->
            <form method="GET" action="{{ route('admin.rbac.audit') }}" class="haven-card p-5 haven-reveal">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2 min-w-0">
                        <label class="block text-[11px] font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">Search Audit Events</label>
                        <input
                            type="text"
                            name="search"
                            value="{{ $currentSearch }}"
                            placeholder="Search administrator name, target user, reason..."
                            class="haven-input w-full text-xs"
                        />
                    </div>

                    <div class="flex flex-wrap sm:flex-nowrap items-end gap-2 min-w-0">
                        <div class="grow min-w-0">
                            <label class="block text-[11px] font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">Action Type</label>
                            <select
                                name="action_type"
                                class="haven-select w-full max-w-full min-w-0 truncate text-xs"
                            >
                                <option value="">All RBAC Actions</option>
                                <option value="rbac.staff_role_assigned" {{ $currentAction === 'rbac.staff_role_assigned' ? 'selected' : '' }}>Role Assigned</option>
                                <option value="rbac.staff_role_removed" {{ $currentAction === 'rbac.staff_role_removed' ? 'selected' : '' }}>Role Removed</option>
                                <option value="rbac.direct_permission_granted" {{ $currentAction === 'rbac.direct_permission_granted' ? 'selected' : '' }}>Direct Permission Granted</option>
                                <option value="rbac.direct_permission_revoked" {{ $currentAction === 'rbac.direct_permission_revoked' ? 'selected' : '' }}>Direct Permission Revoked</option>
                                <option value="rbac.unauthorized_assignment_denied" {{ $currentAction === 'rbac.unauthorized_assignment_denied' ? 'selected' : '' }}>Denied Unauthorized Attempts</option>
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

            <!-- Audit Table -->
            <div class="haven-table-wrap haven-reveal overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-[var(--surface-2)] text-[var(--muted)] border-b border-[var(--line)] uppercase tracking-wider text-[11px]">
                                <th class="py-3.5 px-6 font-semibold">Timestamp</th>
                                <th class="py-3.5 px-4 font-semibold">Acting Administrator</th>
                                <th class="py-3.5 px-4 font-semibold">Target User</th>
                                <th class="py-3.5 px-4 font-semibold">Action</th>
                                <th class="py-3.5 px-6 font-semibold">Documented Reason</th>
                                <th class="py-3.5 px-6 font-semibold">Changes / State Delta</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[var(--line)] text-[var(--ink)] bg-[var(--surface)]">
                            @forelse($auditLogs as $log)
                                <tr class="hover:bg-[var(--surface-2)]/60 transition-colors">
                                    <td class="py-3.5 px-6 font-mono text-[11px] text-[var(--muted)] whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($log->created_at)->format('Y-m-d H:i:s') }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-[var(--ink)]">{{ $log->actor_name ?? 'System' }}</div>
                                        <div class="text-[10px] text-[var(--muted)] font-mono">ID #{{ $log->user_id ?? 'N/A' }}</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-[var(--ink)]">{{ $log->target_name ?? 'Target #' . $log->auditable_id }}</div>
                                        <div class="text-[10px] text-[var(--muted)] font-mono">ID #{{ $log->auditable_id }}</div>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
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
                                    <td class="py-3.5 px-6 text-[var(--muted)] max-w-xs">
                                        {{ $log->reason ?? 'No reason recorded' }}
                                    </td>
                                    <td class="py-3.5 px-6 font-mono text-[10px] text-[var(--muted)] max-w-sm">
                                        @php
                                            $oldVal = is_string($log->old_values) ? json_decode($log->old_values, true) : $log->old_values;
                                            $newVal = is_string($log->new_values) ? json_decode($log->new_values, true) : $log->new_values;
                                        @endphp
                                        @if(!empty($oldVal))
                                            <div class="truncate text-[var(--muted)]">Previous: {{ json_encode($oldVal) }}</div>
                                        @endif
                                        @if(!empty($newVal))
                                            <div class="truncate text-[var(--accent)] font-semibold">New: {{ json_encode($newVal) }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-[var(--muted)]">
                                        No audit history entries found matching your query.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($auditLogs->hasPages())
                    <div class="p-4 border-t border-[var(--line)] bg-[var(--surface-2)]">
                        {{ $auditLogs->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
