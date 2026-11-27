<x-ere.dashboard-shell
    :title="$staff->full_name"
    :subtitle="__('Staff Employment Record: ') . $staff->staff_id . ' — ' . $staff->department"
    activeWorkspace="admin"
    activeNav="admin_staff"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => __('staff.staff_management'), 'url' => route('admin.staff.index')],
        ['label' => $staff->full_name]
    ]"
>
    <x-slot:actions>
        <div class="flex items-center gap-2 flex-wrap">
            @if($staff->isInvited())
                <form method="POST" action="{{ route('admin.staff.resend', $staff->id) }}" class="inline">
                    @csrf
                    <button
                        type="submit"
                        class="px-4 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs flex items-center gap-1.5 transition"
                    >
                        <span>🔄</span>
                        <span>{{ __('staff.resend_invitation') }}</span>
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.staff.revoke', $staff->id) }}" class="inline" onsubmit="return confirm('Revoke this pending invitation?');">
                    @csrf
                    <button
                        type="submit"
                        class="px-4 py-2 rounded-full bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold text-xs border border-rose-200 transition"
                    >
                        <span>✕</span>
                        <span>{{ __('staff.revoke_invitation') }}</span>
                    </button>
                </form>
            @endif

            @if($staff->isActive())
                <button
                    type="button"
                    @click="$dispatch('open-suspend-modal')"
                    class="px-4 py-2 rounded-full bg-[#ece8df] hover:bg-amber-100 text-[#1d1d1f] font-semibold text-xs border border-[#e7e7ea] transition"
                >
                    <span>⏸️</span>
                    <span>{{ __('staff.suspend_staff') }}</span>
                </button>
            @elseif($staff->isSuspended())
                <form method="POST" action="{{ route('admin.staff.reinstate', $staff->id) }}" class="inline">
                    @csrf
                    <button
                        type="submit"
                        class="px-4 py-2 rounded-full bg-[#dce8e2] hover:bg-[#315c50] text-[#315c50] hover:text-white font-semibold text-xs border border-[#315c50]/20 transition"
                    >
                        <span>▶️</span>
                        <span>{{ __('staff.reinstate_staff') }}</span>
                    </button>
                </form>
            @endif

            @if(!$staff->isTerminated())
                <button
                    type="button"
                    @click="$dispatch('open-terminate-modal')"
                    class="px-4 py-2 rounded-full bg-rose-700 hover:bg-rose-800 text-white font-semibold text-xs transition"
                >
                    <span>🚪</span>
                    <span>{{ __('staff.terminate_staff') }}</span>
                </button>
            @endif
        </div>
    </x-slot:actions>

    <div class="space-y-6" x-data="{
        suspendModal: false,
        terminateModal: false,
        reassignModal: false,
        replacementModal: false
    }"
    @open-suspend-modal.window="suspendModal = true"
    @open-terminate-modal.window="terminateModal = true"
    @open-reassign-modal.window="reassignModal = true"
    >

        @if(session('status'))
            <div class="p-4 rounded-2xl bg-[#dce8e2] border border-[#315c50]/20 text-[#1d1d1f] text-xs font-medium flex items-center gap-3">
                <span class="text-base text-[#315c50] font-semibold">✓</span>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if(session('info'))
            <div class="p-4 rounded-2xl bg-[#ece8df] border border-[#e7e7ea] text-[#1d1d1f] text-xs font-medium flex items-center gap-3">
                <span class="text-base text-[#315c50]">ℹ</span>
                <span>{{ session('info') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                <div class="font-semibold flex items-center gap-1.5">
                    <span>⚠️</span>
                    <span>{{ __('Error:') }}</span>
                </div>
                <ul class="list-disc pl-5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <!-- Staff Header Card -->
        <div class="ere-panel p-6 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex items-center gap-4 min-w-0">
                <div class="h-16 w-16 rounded-2xl bg-[#1d1d1f] text-[#dce8e2] flex items-center justify-center font-semibold tracking-tight text-2xl shrink-0">
                    {{ strtoupper(substr($staff->first_name, 0, 1) . substr($staff->last_name, 0, 1)) }}
                </div>
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center gap-3 flex-wrap">
                        <h2 class="text-xl font-semibold tracking-tight text-[#1d1d1f]">{{ $staff->full_name }}</h2>
                        <span class="font-mono text-xs px-2.5 py-0.5 rounded-full bg-[#f5f5f7] border border-[#e7e7ea] font-semibold text-[#1d1d1f]">
                            {{ $staff->staff_id }}
                        </span>
                        @if($staff->isActive())
                            <span class="px-2.5 py-0.5 rounded-full bg-[#dce8e2] text-[#315c50] font-semibold text-[11px] border border-[#315c50]/20">
                                ● {{ __('staff.status_active') }}
                            </span>
                        @elseif($staff->isPendingActivation())
                            <span class="px-2.5 py-0.5 rounded-full bg-[#ece8df] text-[#1d1d1f] font-semibold text-[11px] border border-[#e7e7ea]">
                                ⏳ {{ __('staff.status_pending_activation') }}
                            </span>
                        @elseif($staff->isInvited())
                            <span class="px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 font-semibold text-[11px] border border-sky-200">
                                ⏳ {{ __('staff.status_invited') }}
                            </span>
                        @elseif($staff->isSuspended())
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-50 text-amber-700 font-semibold text-[11px] border border-amber-200">
                                ⏸ {{ __('staff.status_suspended') }}
                            </span>
                        @elseif($staff->isTerminated())
                            <span class="px-2.5 py-0.5 rounded-full bg-[#f5f5f7] text-[#6e6e73] font-semibold text-[11px] border border-[#e7e7ea]">
                                ✕ {{ __('staff.status_terminated') }}
                            </span>
                        @endif
                    </div>
                    <div class="flex items-center gap-2.5 text-xs text-[#6e6e73] flex-wrap">
                        <span>{{ $staff->department }}</span>
                        <span>•</span>
                        <span class="font-semibold text-[#1d1d1f]">{{ $staff->job_title ?: $staff->role?->name_en }}</span>
                        <span>•</span>
                        <span class="break-all">{{ $staff->work_email }}</span>
                    </div>
                </div>
            </div>

            <!-- Quick stats pills -->
            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <div class="p-3.5 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] text-center min-w-[96px]">
                    <div class="text-[10px] font-semibold text-[#6e6e73] uppercase tracking-wider">Active Sessions</div>
                    <div class="text-lg font-semibold tracking-tight text-[#1d1d1f] mt-0.5">{{ $activeSessionsCount }}</div>
                </div>
                <div class="p-3.5 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] text-center min-w-[96px]">
                    <div class="text-[10px] font-semibold text-[#6e6e73] uppercase tracking-wider">Pending Work</div>
                    <div class="text-lg font-semibold tracking-tight text-[#1d1d1f] mt-0.5">{{ $pendingVerificationsCount + $pendingTicketsCount }}</div>
                </div>
            </div>
        </div>

        <!-- 3-Column Overview Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">

            <!-- Card 1: Employment Details -->
            <div class="ere-panel p-6 space-y-4">
                <div class="border-b border-[#e7e7ea] pb-3">
                    <h3 class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Employment Details</h3>
                </div>
                <div class="space-y-3 text-xs">
                    <div>
                        <span class="text-[#6e6e73] block text-[11px]">Department:</span>
                        <span class="font-semibold text-[#1d1d1f]">{{ $staff->department }}</span>
                    </div>
                    <div>
                        <span class="text-[#6e6e73] block text-[11px]">Canonical RBAC Role:</span>
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#f5f5f7] border border-[#e7e7ea] text-xs font-semibold text-[#1d1d1f] mt-0.5">
                            🛡️ {{ $staff->role?->name_en }}
                        </span>
                    </div>
                    <div>
                        <span class="text-[#6e6e73] block text-[11px]">Scope:</span>
                        @if($staff->company)
                            <span class="font-semibold text-[#1d1d1f]">{{ $staff->company->trade_name ?: $staff->company->legal_name }}</span>
                            <span class="text-[#6e6e73] block text-[11px]">{{ $staff->branch?->name_en ?? 'All Branches' }}</span>
                        @else
                            <span class="font-semibold text-[#315c50]">🌐 National Platform Scope</span>
                        @endif
                    </div>
                    <div>
                        <span class="text-[#6e6e73] block text-[11px]">Invited By:</span>
                        <span class="font-medium text-[#1d1d1f]">{{ $staff->creator?->name ?? 'System Admin' }}</span>
                    </div>
                    <div>
                        <span class="text-[#6e6e73] block text-[11px]">Invited Date:</span>
                        <span class="font-medium text-[#1d1d1f]">{{ $staff->invited_at ? $staff->invited_at->format('M d, Y H:i T') : 'N/A' }}</span>
                    </div>
                    <div>
                        <span class="text-[#6e6e73] block text-[11px]">Joined Date:</span>
                        <span class="font-medium text-[#1d1d1f]">{{ $staff->joined_at ? $staff->joined_at->format('M d, Y H:i T') : 'Pending acceptance' }}</span>
                    </div>
                    @if($staff->isSuspended())
                        <div class="p-3 rounded-2xl bg-amber-50 border border-amber-200 text-amber-800 space-y-1">
                            <span class="font-semibold block">Suspension Reason:</span>
                            <p class="text-[11px]">{{ $staff->suspension_reason }}</p>
                        </div>
                    @endif
                    @if($staff->isTerminated())
                        <div class="p-3 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 space-y-1">
                            <span class="font-semibold block">Termination Reason:</span>
                            <p class="text-[11px]">{{ $staff->termination_reason }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Card 2: Security & Credentials Management -->
            <div class="ere-panel p-6 space-y-4">
                <div class="border-b border-[#e7e7ea] pb-3">
                    <h3 class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Credentials & Access Control</h3>
                </div>
                <div class="space-y-3 text-xs">
                    <div>
                        <span class="text-[#6e6e73] block text-[11px]">Unified User Identity:</span>
                        @if($staff->user)
                            <div class="font-semibold text-[#1d1d1f] flex items-center gap-1.5 mt-0.5">
                                <span>Linked to User #{{ $staff->user->id }}</span>
                                <span class="text-[#315c50]">✓</span>
                            </div>
                            <span class="text-[11px] text-[#6e6e73]">Account Status: {{ ucfirst($staff->user->status) }}</span>
                        @else
                            <span class="text-[#6e6e73] font-medium italic">No User account linked yet</span>
                        @endif
                    </div>

                    <div class="p-3.5 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] space-y-2">
                        <span class="font-semibold text-[#1d1d1f] block text-[11px]">Session Control:</span>
                        <div class="text-[11px] text-[#6e6e73]">{{ $activeSessionsCount }} active session(s) detected in database.</div>
                        @if($activeSessionsCount > 0)
                            <form method="POST" action="{{ route('admin.staff.revoke_sessions', $staff->id) }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="w-full py-2 px-4 rounded-full bg-white border border-[#e7e7ea] hover:bg-rose-50 text-rose-700 font-semibold text-[11px] transition"
                                >
                                    {{ __('staff.revoke_sessions') }}
                                </button>
                            </form>
                        @endif
                    </div>

                    <div class="p-3.5 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] space-y-2">
                        <span class="font-semibold text-[#1d1d1f] block text-[11px]">Self-Service Password Recovery:</span>
                        <p class="text-[11px] text-[#6e6e73]">Admins never set permanent passwords. Dispatches a self-service recovery link to {{ $staff->work_email }}.</p>
                        @if(!$staff->isTerminated())
                            <form method="POST" action="{{ route('admin.staff.password_reset', $staff->id) }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="w-full py-2 px-4 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-[11px] transition"
                                >
                                    {{ __('staff.initiate_reset') }}
                                </button>
                            </form>
                        @endif
                    </div>

                    @if(!$staff->isTerminated())
                        <div class="p-3.5 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] space-y-2">
                            <span class="font-semibold text-[#1d1d1f] block text-[11px]">{{ __('staff.generate_replacement_password') }}:</span>
                            <p class="text-[11px] text-[#6e6e73]">Generates a fresh 24-hour cryptographically secure temporary password for direct handover. Re-arms mandatory first-login password change.</p>
                            <button
                                type="button"
                                @click="replacementModal = true"
                                class="w-full py-2 px-4 rounded-full bg-[#dce8e2] hover:bg-[#315c50] text-[#315c50] hover:text-white font-semibold text-[11px] transition border border-[#315c50]/20 flex items-center justify-center gap-1.5"
                            >
                                <span>🔑</span>
                                <span>{{ __('staff.generate_replacement_password') }}</span>
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Card 3: Operational Workload & Handover -->
            <div class="ere-panel p-6 space-y-4">
                <div class="border-b border-[#e7e7ea] pb-3">
                    <h3 class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Operational Workload & Handover</h3>
                </div>
                <div class="space-y-3 text-xs">
                    <div class="flex items-center justify-between py-2 border-b border-[#e7e7ea]">
                        <div>
                            <span class="font-semibold text-[#1d1d1f] block">Pending Verifications</span>
                            <span class="text-[11px] text-[#6e6e73]">Assigned property & host reviews</span>
                        </div>
                        <span class="font-mono font-semibold text-sm px-2.5 py-1 rounded-full {{ $pendingVerificationsCount > 0 ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-[#f5f5f7] text-[#6e6e73]' }}">
                            {{ $pendingVerificationsCount }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between py-2 border-b border-[#e7e7ea]">
                        <div>
                            <span class="font-semibold text-[#1d1d1f] block">Open Support Tickets</span>
                            <span class="text-[11px] text-[#6e6e73]">Assigned customer disputes & tickets</span>
                        </div>
                        <span class="font-mono font-semibold text-sm px-2.5 py-1 rounded-full {{ $pendingTicketsCount > 0 ? 'bg-amber-50 text-amber-700 border border-amber-200' : 'bg-[#f5f5f7] text-[#6e6e73]' }}">
                            {{ $pendingTicketsCount }}
                        </span>
                    </div>

                    @if($pendingVerificationsCount > 0 || $pendingTicketsCount > 0)
                        <div class="pt-2">
                            <button
                                type="button"
                                @click="reassignModal = true"
                                class="w-full py-2.5 px-4 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs transition flex items-center justify-center gap-2"
                            >
                                <span>🤝</span>
                                <span>{{ __('staff.reassign_work') }}</span>
                            </button>
                        </div>
                    @else
                        <div class="p-3 rounded-2xl bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20 text-[11px] flex items-center gap-2">
                            <span>✓</span>
                            <span>No outstanding operational backlog assigned to this staff member.</span>
                        </div>
                    @endif
                </div>
            </div>

        </div>

        <!-- Invitation Token Lifecycle History -->
        <div class="ere-panel ere-table-shell overflow-hidden">
            <div class="p-5 border-b border-[#e7e7ea] bg-[#f5f5f7]">
                <h3 class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider flex items-center gap-2">
                    <span>✉️</span>
                    <span>Invitation Token History (Cryptographically Hashed)</span>
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#f5f5f7] text-[#6e6e73] font-semibold uppercase tracking-wider text-[10px] border-b border-[#e7e7ea]">
                        <tr>
                            <th class="px-5 py-3">Token Hash (SHA-256)</th>
                            <th class="px-5 py-3">Invited By</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Expires At</th>
                            <th class="px-5 py-3">Accepted At</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e7e7ea] font-medium text-[#1d1d1f]">
                        @forelse($staff->invitations as $inv)
                            <tr>
                                <td class="px-5 py-3 font-mono text-[10px] text-[#6e6e73]">
                                    {{ substr($inv->token_hash, 0, 16) }}...{{ substr($inv->token_hash, -8) }}
                                </td>
                                <td class="px-5 py-3 text-[11px]">{{ $inv->inviter?->name ?? 'Admin' }}</td>
                                <td class="px-5 py-3">
                                    @if($inv->isAccepted())
                                        <span class="px-2.5 py-0.5 rounded-full bg-[#dce8e2] text-[#315c50] font-semibold text-[10px] border border-[#315c50]/20">Accepted</span>
                                    @elseif($inv->isValid())
                                        <span class="px-2.5 py-0.5 rounded-full bg-sky-50 text-sky-700 font-semibold text-[10px] border border-sky-200">Pending</span>
                                    @elseif($inv->isExpired())
                                        <span class="px-2.5 py-0.5 rounded-full bg-rose-50 text-rose-700 font-semibold text-[10px] border border-rose-200">Expired</span>
                                    @elseif($inv->isRevoked())
                                        <span class="px-2.5 py-0.5 rounded-full bg-[#f5f5f7] text-[#6e6e73] font-semibold text-[10px] border border-[#e7e7ea]">Revoked</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-[11px] text-[#6e6e73]">{{ $inv->expires_at->format('M d, Y H:i') }}</td>
                                <td class="px-5 py-3 text-[11px] text-[#6e6e73]">{{ $inv->accepted_at ? $inv->accepted_at->format('M d, Y H:i') : '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-4 text-center text-[#6e6e73]">No invitation records found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Immutable Audit Trail -->
        <div class="ere-panel ere-table-shell overflow-hidden">
            <div class="p-5 border-b border-[#e7e7ea] bg-[#f5f5f7]">
                <h3 class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider flex items-center gap-2">
                    <span>📜</span>
                    <span>{{ __('staff.audit_trail') }}</span>
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#f5f5f7] text-[#6e6e73] font-semibold uppercase tracking-wider text-[10px] border-b border-[#e7e7ea]">
                        <tr>
                            <th class="px-5 py-3">Timestamp</th>
                            <th class="px-5 py-3">Action</th>
                            <th class="px-5 py-3">Actor</th>
                            <th class="px-5 py-3">Reason / Details</th>
                            <th class="px-5 py-3">IP Address</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e7e7ea] font-medium text-[#1d1d1f]">
                        @forelse($auditLogs as $log)
                            <tr>
                                <td class="px-5 py-3 text-[11px] text-[#6e6e73] font-mono whitespace-nowrap">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                                <td class="px-5 py-3">
                                    <span class="font-mono text-[10px] font-semibold px-2.5 py-0.5 rounded-full bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f]">
                                        {{ $log->action }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-[11px]">{{ $log->user?->name ?? 'System' }}</td>
                                <td class="px-5 py-3 text-[11px] text-[#6e6e73] max-w-xs truncate">{{ $log->reason ?? '—' }}</td>
                                <td class="px-5 py-3 text-[10px] text-[#6e6e73] font-mono">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-4 text-center text-[#6e6e73]">No audit events recorded yet for this staff profile.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- MODAL: Suspend Staff -->
        <div
            x-show="suspendModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#1d1d1f]/60 backdrop-blur-xs"
            x-transition
        >
            <div @click.away="suspendModal = false" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-[#e7e7ea] space-y-4">
                <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                    <h4 class="text-sm font-semibold tracking-tight text-[#1d1d1f] flex items-center gap-2">
                        <span>⏸️</span>
                        <span>Suspend Staff Access</span>
                    </h4>
                    <button type="button" @click="suspendModal = false" class="text-[#6e6e73] hover:text-[#1d1d1f]">✕</button>
                </div>
                <form method="POST" action="{{ route('admin.staff.suspend', $staff->id) }}" class="space-y-4">
                    @csrf
                    <p class="text-xs text-[#6e6e73]">
                        Suspending will revoke staff RBAC permissions and invalidate all active sessions immediately. Personal marketplace account remains intact.
                    </p>
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Documented Reason <span class="text-rose-500">*</span></label>
                        <textarea
                            name="reason"
                            required
                            minlength="5"
                            maxlength="1000"
                            rows="3"
                            placeholder="State administrative or operational reason for suspension..."
                            class="ere-input w-full text-xs"
                        ></textarea>
                    </div>
                    <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                        <button type="button" @click="suspendModal = false" class="px-4 py-2 rounded-full bg-[#f5f5f7] hover:bg-[#ece8df] text-[#1d1d1f] font-medium text-xs transition">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-full bg-amber-600 hover:bg-amber-700 text-white font-semibold text-xs transition">Confirm Suspension</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL: Terminate Staff -->
        <div
            x-show="terminateModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#1d1d1f]/60 backdrop-blur-xs"
            x-transition
        >
            <div @click.away="terminateModal = false" class="bg-white rounded-3xl max-w-lg w-full p-6 shadow-2xl border border-[#e7e7ea] space-y-4">
                <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                    <h4 class="text-sm font-semibold tracking-tight text-rose-700 flex items-center gap-2">
                        <span>🚪</span>
                        <span>Terminate Employment Lifecycle</span>
                    </h4>
                    <button type="button" @click="terminateModal = false" class="text-[#6e6e73] hover:text-[#1d1d1f]">✕</button>
                </div>
                <form method="POST" action="{{ route('admin.staff.terminate', $staff->id) }}" class="space-y-4">
                    @csrf
                    <div class="p-3.5 rounded-2xl bg-rose-50 border border-rose-200 text-rose-900 text-xs space-y-1">
                        <span class="font-semibold block">Account Preservation Notice:</span>
                        <span>Terminating employment revokes all staff roles and active sessions. The user's personal marketplace account, property listings, and bookings will NOT be deleted.</span>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Documented Reason <span class="text-rose-500">*</span></label>
                        <textarea
                            name="reason"
                            required
                            minlength="5"
                            maxlength="1000"
                            rows="3"
                            placeholder="State documented reason for employment termination..."
                            class="ere-input w-full text-xs"
                        ></textarea>
                    </div>

                    @if($pendingVerificationsCount > 0 || $pendingTicketsCount > 0)
                        <div class="min-w-0">
                            <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Reassign Outstanding Work To:</label>
                            <select
                                name="replacement_staff_id"
                                class="ere-input w-full max-w-full min-w-0 truncate text-xs"
                            >
                                <option value="">Do not reassign automatically</option>
                                @foreach($eligibleReplacements as $rep)
                                    <option value="{{ $rep->id }}">{{ $rep->full_name }} ({{ $rep->department }} — {{ $rep->role?->name_en }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                        <button type="button" @click="terminateModal = false" class="px-4 py-2 rounded-full bg-[#f5f5f7] hover:bg-[#ece8df] text-[#1d1d1f] font-medium text-xs transition">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-full bg-rose-700 hover:bg-rose-800 text-white font-semibold text-xs transition">Confirm Termination</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL: Reassign Work -->
        <div
            x-show="reassignModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#1d1d1f]/60 backdrop-blur-xs"
            x-transition
        >
            <div @click.away="reassignModal = false" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-[#e7e7ea] space-y-4">
                <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                    <h4 class="text-sm font-semibold tracking-tight text-[#1d1d1f] flex items-center gap-2">
                        <span>🤝</span>
                        <span>Reassign Pending Operational Work</span>
                    </h4>
                    <button type="button" @click="reassignModal = false" class="text-[#6e6e73] hover:text-[#1d1d1f]">✕</button>
                </div>
                <form method="POST" action="{{ route('admin.staff.reassign_work', $staff->id) }}" class="space-y-4">
                    @csrf
                    <p class="text-xs text-[#6e6e73]">
                        Transfer {{ $pendingVerificationsCount }} pending verification(s) and {{ $pendingTicketsCount }} open support ticket(s) to another active staff member. Historical completed work remains attributed to {{ $staff->full_name }}.
                    </p>

                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Select Replacement Staff <span class="text-rose-500">*</span></label>
                        <select
                            name="replacement_staff_id"
                            required
                            class="ere-input w-full max-w-full min-w-0 truncate text-xs"
                        >
                            <option value="">Choose an active staff member...</option>
                            @foreach($eligibleReplacements as $rep)
                                <option value="{{ $rep->id }}">{{ $rep->full_name }} ({{ $rep->department }} — {{ $rep->role?->name_en }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Handover Notes</label>
                        <textarea
                            name="handover_notes"
                            rows="2"
                            placeholder="Optional instructions or handover context..."
                            class="ere-input w-full text-xs"
                        ></textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                        <button type="button" @click="reassignModal = false" class="px-4 py-2 rounded-full bg-[#f5f5f7] hover:bg-[#ece8df] text-[#1d1d1f] font-medium text-xs transition">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs transition">Transfer Assignments</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL: Generate Replacement Temporary Password -->
        <div
            x-show="replacementModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#1d1d1f]/60 backdrop-blur-xs"
            x-transition
        >
            <div @click.away="replacementModal = false" class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl border border-[#e7e7ea] space-y-4">
                <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                    <h4 class="text-sm font-semibold tracking-tight text-[#1d1d1f] flex items-center gap-2">
                        <span>🔑</span>
                        <span>Generate Replacement Password</span>
                    </h4>
                    <button type="button" @click="replacementModal = false" class="text-[#6e6e73] hover:text-[#1d1d1f] font-semibold">✕</button>
                </div>
                <form method="POST" action="{{ route('admin.staff.replacement_password', $staff->id) }}" class="space-y-4">
                    @csrf
                    <p class="text-xs text-[#6e6e73] leading-relaxed">
                        {{ __('staff.replacement_password_confirm') }}
                    </p>
                    <div class="p-3 rounded-2xl bg-[#ece8df] border border-[#e7e7ea] text-[#1d1d1f] text-xs space-y-1">
                        <span class="font-semibold block">One-Time Handover Notice:</span>
                        <span>The new temporary password will be presented to you once on the next screen. Please be prepared to convey it securely to {{ $staff->full_name }}.</span>
                    </div>
                    <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                        <button type="button" @click="replacementModal = false" class="px-4 py-2 rounded-full bg-[#f5f5f7] hover:bg-[#ece8df] text-[#1d1d1f] font-medium text-xs transition">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs flex items-center gap-1.5 transition">
                            <span>✓</span>
                            <span>Generate Password</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL: One-Time Temporary Credential Handover -->
        @if(session('one_time_handover'))
            @php $handover = session('one_time_handover'); @endphp
            <div
                x-data="{
                    handoverModal: true,
                    copied: false,
                    copyPassword() {
                        navigator.clipboard.writeText('{{ $handover['temporary_password'] }}');
                        this.copied = true;
                        setTimeout(() => this.copied = false, 3000);
                    }
                }"
                x-show="handoverModal"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#1d1d1f]/75 backdrop-blur-sm"
                x-transition
            >
                <div class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-8 shadow-2xl border border-[#e7e7ea] space-y-6">
                    <div class="flex items-start justify-between gap-4 border-b border-[#e7e7ea] pb-4">
                        <div class="flex items-center gap-3">
                            <span class="text-3xl p-2.5 rounded-2xl bg-[#ece8df] border border-[#e7e7ea]">🔐</span>
                            <div>
                                <h4 class="text-base font-semibold tracking-tight text-[#1d1d1f]">{{ __('staff.one_time_handover_title') }}</h4>
                                <p class="text-xs text-amber-700 font-semibold mt-0.5">⚠️ Displayed ONCE for secure direct handover</p>
                            </div>
                        </div>
                        <button type="button" @click="handoverModal = false" class="text-[#6e6e73] hover:text-[#1d1d1f] font-semibold text-lg p-1">✕</button>
                    </div>

                    <div class="p-4 rounded-2xl bg-[#ece8df] border border-[#e7e7ea] text-xs text-[#1d1d1f] space-y-1">
                        <span class="font-semibold flex items-center gap-1.5 text-[#1d1d1f]">
                            <span>🛡️</span>
                            <span>Fintech-Grade One-Time Display Security:</span>
                        </span>
                        <p class="text-[#6e6e73]">{{ __('staff.one_time_handover_warning') }} ERE stores only salted cryptographic hashes; administrators cannot retrieve this password later.</p>
                    </div>

                    <div class="space-y-3 text-xs bg-[#f5f5f7] p-4 rounded-2xl border border-[#e7e7ea]">
                        <div class="flex justify-between gap-3 py-1 border-b border-[#e7e7ea]">
                            <span class="text-[#6e6e73]">Employee:</span>
                            <span class="font-semibold text-[#1d1d1f] text-right">{{ $handover['name'] }} ({{ $handover['staff_id'] }})</span>
                        </div>
                        <div class="flex justify-between gap-3 py-1 border-b border-[#e7e7ea]">
                            <span class="text-[#6e6e73]">Work Email:</span>
                            <span class="font-semibold text-[#1d1d1f] text-right break-all">{{ $handover['email'] }}</span>
                        </div>
                        <div class="flex justify-between gap-3 py-1 border-b border-[#e7e7ea]">
                            <span class="text-[#6e6e73]">Department / Role:</span>
                            <span class="font-semibold text-[#1d1d1f] text-right">{{ $handover['department'] }} — {{ $handover['role'] }}</span>
                        </div>
                        <div class="flex justify-between gap-3 py-1 border-b border-[#e7e7ea]">
                            <span class="text-[#6e6e73]">Validity:</span>
                            <span class="font-semibold text-rose-700 text-right">Valid for 24 Hours (Expires {{ $handover['expires_at'] }})</span>
                        </div>
                        <div class="flex justify-between gap-3 py-1">
                            <span class="text-[#6e6e73]">First Login Policy:</span>
                            <span class="font-semibold text-[#315c50] text-right">Mandatory Password Change Enforced</span>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-semibold text-[#1d1d1f]">{{ __('staff.current_temporary_password') }}:</label>
                        <div class="p-4 rounded-2xl bg-[#1d1d1f] text-[#dce8e2] flex flex-wrap items-center justify-between gap-4 border border-[#1d1d1f]">
                            <span class="font-mono text-base font-semibold tracking-widest select-all break-all" id="tempPasswordText">{{ $handover['temporary_password'] }}</span>
                            <button
                                type="button"
                                @click="copyPassword()"
                                class="shrink-0 px-4 py-2 rounded-full bg-[#dce8e2] hover:bg-white text-[#1d1d1f] font-semibold text-xs flex items-center gap-1.5 transition"
                            >
                                <span x-text="copied ? '✓' : '📋'"></span>
                                <span x-text="copied ? '{{ __('staff.copied') }}' : '{{ __('staff.copy_password') }}'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button
                            type="button"
                            @click="handoverModal = false"
                            class="w-full py-3 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs transition"
                        >
                            I Have Securely Copied & Handed Over These Credentials
                        </button>
                    </div>
                </div>
            </div>
        @endif

    </div>
</x-ere.dashboard-shell>
