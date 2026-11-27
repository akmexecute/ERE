<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8">
        @include('admin.rbac.header')

        <div class="space-y-6">
            <!-- Header & Explainer -->
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold tracking-tight text-[#1d1d1f]">Assignment Audit History</h2>
                    <p class="text-xs text-[#6e6e73]">
                        Immutable append-only ledger of role and permission modifications across the platform.
                    </p>
                </div>
                <div class="flex items-center gap-2">
                    <span class="px-3 py-1 rounded-full text-[11px] font-semibold bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f]">
                        {{ $auditLogs->total() }} Total Events
                    </span>
                </div>
            </div>

            <!-- Filter Controls Form -->
            <form method="GET" action="{{ route('admin.rbac.audit') }}" class="ere-panel p-5">
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div class="sm:col-span-2 min-w-0">
                        <label class="block text-[11px] font-semibold text-[#6e6e73] uppercase tracking-wider mb-1.5">Search Audit Events</label>
                        <input
                            type="text"
                            name="search"
                            value="{{ $currentSearch }}"
                            placeholder="Search administrator name, target user, reason..."
                            class="ere-input w-full text-xs"
                        />
                    </div>

                    <div class="flex flex-wrap sm:flex-nowrap items-end gap-2 min-w-0">
                        <div class="grow min-w-0">
                            <label class="block text-[11px] font-semibold text-[#6e6e73] uppercase tracking-wider mb-1.5">Action Type</label>
                            <select
                                name="action_type"
                                class="ere-input w-full max-w-full min-w-0 truncate text-xs"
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
                            class="px-4 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs transition shrink-0"
                        >
                            Filter
                        </button>
                    </div>
                </div>
            </form>

            <!-- Audit Table -->
            <div class="ere-panel ere-table-shell overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-[#f5f5f7] text-[#6e6e73] border-b border-[#e7e7ea] uppercase tracking-wider text-[11px]">
                                <th class="py-3.5 px-6 font-semibold">Timestamp</th>
                                <th class="py-3.5 px-4 font-semibold">Acting Administrator</th>
                                <th class="py-3.5 px-4 font-semibold">Target User</th>
                                <th class="py-3.5 px-4 font-semibold">Action</th>
                                <th class="py-3.5 px-6 font-semibold">Documented Reason</th>
                                <th class="py-3.5 px-6 font-semibold">Changes / State Delta</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e7e7ea] text-[#1d1d1f]">
                            @forelse($auditLogs as $log)
                                <tr class="hover:bg-[#f5f5f7]/60 transition">
                                    <td class="py-3.5 px-6 font-mono text-[11px] text-[#6e6e73] whitespace-nowrap">
                                        {{ \Carbon\Carbon::parse($log->created_at)->format('Y-m-d H:i:s') }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-[#1d1d1f]">{{ $log->actor_name ?? 'System' }}</div>
                                        <div class="text-[10px] text-[#6e6e73] font-mono">ID #{{ $log->user_id ?? 'N/A' }}</div>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-[#1d1d1f]">{{ $log->target_name ?? 'Target #' . $log->auditable_id }}</div>
                                        <div class="text-[10px] text-[#6e6e73] font-mono">ID #{{ $log->auditable_id }}</div>
                                    </td>
                                    <td class="py-3.5 px-4 whitespace-nowrap">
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
                                    <td class="py-3.5 px-6 text-[#6e6e73] max-w-xs">
                                        {{ $log->reason ?? 'No reason recorded' }}
                                    </td>
                                    <td class="py-3.5 px-6 font-mono text-[10px] text-[#6e6e73] max-w-sm">
                                        @php
                                            $oldVal = is_string($log->old_values) ? json_decode($log->old_values, true) : $log->old_values;
                                            $newVal = is_string($log->new_values) ? json_decode($log->new_values, true) : $log->new_values;
                                        @endphp
                                        @if(!empty($oldVal))
                                            <div class="truncate text-[#6e6e73]">Previous: {{ json_encode($oldVal) }}</div>
                                        @endif
                                        @if(!empty($newVal))
                                            <div class="truncate text-[#315c50] font-semibold">New: {{ json_encode($newVal) }}</div>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="py-8 text-center text-[#6e6e73]">
                                        No audit history entries found matching your query.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if($auditLogs->hasPages())
                    <div class="p-4 border-t border-[#e7e7ea] bg-[#f5f5f7]">
                        {{ $auditLogs->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
