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
                        class="btn btn-primary haven-btn-press text-xs flex items-center gap-1.5 cursor-pointer"
                    >
                        <x-ere.icon name="refresh-cw" />
                        <span>{{ __('staff.resend_invitation') }}</span>
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.staff.revoke', $staff->id) }}" class="inline" onsubmit="return confirm('Revoke this pending invitation?');">
                    @csrf
                    <button
                        type="submit"
                        class="px-4 py-2 rounded-full bg-rose-50 dark:bg-rose-950/30 hover:bg-rose-100 dark:hover:bg-rose-900/40 text-rose-700 dark:text-rose-300 font-semibold text-xs border border-rose-200 dark:border-rose-800/50 inline-flex items-center gap-1.5 transition cursor-pointer"
                    >
                        <x-ere.icon name="x" />
                        <span>{{ __('staff.revoke_invitation') }}</span>
                    </button>
                </form>
            @endif

            @if($staff->isActive())
                <button
                    type="button"
                    @click="$dispatch('open-suspend-modal')"
                    class="btn haven-btn-press hover:bg-amber-100 dark:hover:bg-amber-950/40 text-xs inline-flex items-center gap-1.5 cursor-pointer"
                >
                    <x-ere.icon name="pause" />
                    <span>{{ __('staff.suspend_staff') }}</span>
                </button>
            @elseif($staff->isSuspended())
                <form method="POST" action="{{ route('admin.staff.reinstate', $staff->id) }}" class="inline">
                    @csrf
                    <button
                        type="submit"
                        class="px-4 py-2 rounded-full bg-[var(--accent-soft)] hover:bg-[var(--accent)] text-[var(--accent)] hover:text-white font-semibold text-xs border border-[var(--accent)]/25 inline-flex items-center gap-1.5 transition cursor-pointer"
                    >
                        <x-ere.icon name="play" />
                        <span>{{ __('staff.reinstate_staff') }}</span>
                    </button>
                </form>
            @endif

            @if(!$staff->isTerminated())
                <button
                    type="button"
                    @click="$dispatch('open-terminate-modal')"
                    class="px-4 py-2 rounded-full bg-rose-700 hover:bg-rose-800 text-white font-semibold text-xs inline-flex items-center gap-1.5 transition cursor-pointer"
                >
                    <x-ere.icon name="log-out" />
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
            <div class="haven-fade p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/25 text-[var(--ink)] text-xs font-medium flex items-center gap-3">
                <x-ere.icon name="check" class="text-[var(--accent)]" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if(session('info'))
            <div class="haven-fade haven-card-muted p-4 text-[var(--ink)] text-xs font-medium flex items-center gap-3">
                <x-ere.icon name="info" class="text-[var(--accent)]" />
                <span>{{ session('info') }}</span>
            </div>
        @endif

        @if($errors->any())
            <div class="haven-fade p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-800 dark:text-rose-200 text-xs space-y-1">
                <div class="font-semibold flex items-center gap-1.5">
                    <x-ere.icon name="alert-triangle" />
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
        <div class="haven-card haven-reveal p-6 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex items-center gap-4 min-w-0">
                <div class="h-16 w-16 rounded-2xl bg-[#0e2238] text-[#ff8e66] flex items-center justify-center font-semibold tracking-tight text-2xl shrink-0">
                    {{ strtoupper(substr($staff->first_name, 0, 1) . substr($staff->last_name, 0, 1)) }}
                </div>
                <div class="space-y-1 min-w-0">
                    <div class="flex items-center gap-3 flex-wrap">
                        <h2 class="font-display text-2xl font-normal tracking-tight text-[var(--ink)]">{{ $staff->full_name }}</h2>
                        <span class="haven-pill-neutral font-mono text-xs">
                            {{ $staff->staff_id }}
                        </span>
                        @if($staff->isActive())
                            <span class="haven-pill text-[11px]">
                                ● {{ __('staff.status_active') }}
                            </span>
                        @elseif($staff->isPendingActivation())
                            <span class="haven-pill-neutral text-[11px] inline-flex items-center gap-1">
                                <x-ere.icon name="clock" />
                                <span>{{ __('staff.status_pending_activation') }}</span>
                            </span>
                        @elseif($staff->isInvited())
                            <span class="px-2.5 py-0.5 rounded-full bg-sky-50 dark:bg-sky-950/30 text-sky-700 dark:text-sky-300 font-semibold text-[11px] border border-sky-200 dark:border-sky-800/50 inline-flex items-center gap-1">
                                <x-ere.icon name="clock" />
                                <span>{{ __('staff.status_invited') }}</span>
                            </span>
                        @elseif($staff->isSuspended())
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-50 dark:bg-amber-950/30 text-amber-700 dark:text-amber-300 font-semibold text-[11px] border border-amber-200 dark:border-amber-800/50 inline-flex items-center gap-1">
                                <x-ere.icon name="pause" />
                                <span>{{ __('staff.status_suspended') }}</span>
                            </span>
                        @elseif($staff->isTerminated())
                            <span class="haven-pill-neutral text-[11px] inline-flex items-center gap-1">
                                <x-ere.icon name="x" />
                                <span>{{ __('staff.status_terminated') }}</span>
                            </span>
                        @endif
                    </div>
                    <div class="flex items-center gap-2.5 text-xs text-[var(--muted)] flex-wrap">
                        <span>{{ $staff->department }}</span>
                        <span>•</span>
                        <span class="font-semibold text-[var(--ink)]">{{ $staff->job_title ?: $staff->role?->name_en }}</span>
                        <span>•</span>
                        <span class="break-all">{{ $staff->work_email }}</span>
                    </div>
                </div>
            </div>

            <!-- Quick stats pills -->
            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <div class="p-3.5 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] text-center min-w-[96px]">
                    <div class="text-[10px] font-semibold text-[var(--muted)] uppercase tracking-wider">Active Sessions</div>
                    <div class="font-display text-xl font-normal tracking-tight text-[var(--ink)] mt-0.5 tabular-nums">{{ $activeSessionsCount }}</div>
                </div>
                <div class="p-3.5 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] text-center min-w-[96px]">
                    <div class="text-[10px] font-semibold text-[var(--muted)] uppercase tracking-wider">Pending Work</div>
                    <div class="font-display text-xl font-normal tracking-tight text-[var(--ink)] mt-0.5 tabular-nums">{{ $pendingVerificationsCount + $pendingTicketsCount }}</div>
                </div>
            </div>
        </div>

        <!-- 3-Column Overview Grid -->
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 haven-stagger">

            <!-- Card 1: Employment Details -->
            <div class="haven-card p-6 space-y-4">
                <div class="border-b border-[var(--line)] pb-3">
                    <h3 class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Employment Details</h3>
                </div>
                <div class="space-y-3 text-xs">
                    <div>
                        <span class="text-[var(--muted)] block text-[11px]">Department:</span>
                        <span class="font-semibold text-[var(--ink)]">{{ $staff->department }}</span>
                    </div>
                    <div>
                        <span class="text-[var(--muted)] block text-[11px]">Canonical RBAC Role:</span>
                        <span class="haven-pill-neutral inline-flex items-center gap-1 text-xs mt-0.5">
                            <x-ere.icon name="shield-check" />
                            <span>{{ $staff->role?->name_en }}</span>
                        </span>
                    </div>
                    <div>
                        <span class="text-[var(--muted)] block text-[11px]">Scope:</span>
                        @if($staff->company)
                            <span class="font-semibold text-[var(--ink)]">{{ $staff->company->trade_name ?: $staff->company->legal_name }}</span>
                            <span class="text-[var(--muted)] block text-[11px]">{{ $staff->branch?->name_en ?? 'All Branches' }}</span>
                        @else
                            <span class="font-semibold text-[var(--accent)] inline-flex items-center gap-1">
                                <x-ere.icon name="globe" />
                                <span>National Platform Scope</span>
                            </span>
                        @endif
                    </div>
                    <div>
                        <span class="text-[var(--muted)] block text-[11px]">Invited By:</span>
                        <span class="font-medium text-[var(--ink)]">{{ $staff->creator?->name ?? 'System Admin' }}</span>
                    </div>
                    <div>
                        <span class="text-[var(--muted)] block text-[11px]">Invited Date:</span>
                        <span class="font-medium text-[var(--ink)]">{{ $staff->invited_at ? $staff->invited_at->format('M d, Y H:i T') : 'N/A' }}</span>
                    </div>
                    <div>
                        <span class="text-[var(--muted)] block text-[11px]">Joined Date:</span>
                        <span class="font-medium text-[var(--ink)]">{{ $staff->joined_at ? $staff->joined_at->format('M d, Y H:i T') : 'Pending acceptance' }}</span>
                    </div>
                    @if($staff->isSuspended())
                        <div class="p-3 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800/50 text-amber-800 dark:text-amber-300 space-y-1">
                            <span class="font-semibold block">Suspension Reason:</span>
                            <p class="text-[11px]">{{ $staff->suspension_reason }}</p>
                        </div>
                    @endif
                    @if($staff->isTerminated())
                        <div class="p-3 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-800 dark:text-rose-200 space-y-1">
                            <span class="font-semibold block">Termination Reason:</span>
                            <p class="text-[11px]">{{ $staff->termination_reason }}</p>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Card 2: Security & Credentials Management -->
            <div class="haven-card p-6 space-y-4">
                <div class="border-b border-[var(--line)] pb-3">
                    <h3 class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Credentials & Access Control</h3>
                </div>
                <div class="space-y-3 text-xs">
                    <div>
                        <span class="text-[var(--muted)] block text-[11px]">Unified User Identity:</span>
                        @if($staff->user)
                            <div class="font-semibold text-[var(--ink)] flex items-center gap-1.5 mt-0.5">
                                <span>Linked to User #{{ $staff->user->id }}</span>
                                <x-ere.icon name="check" class="text-[var(--accent)]" />
                            </div>
                            <span class="text-[11px] text-[var(--muted)]">Account Status: {{ ucfirst($staff->user->status) }}</span>
                        @else
                            <span class="text-[var(--muted)] font-medium italic">No User account linked yet</span>
                        @endif
                    </div>

                    <div class="p-3.5 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] space-y-2">
                        <span class="font-semibold text-[var(--ink)] block text-[11px]">Session Control:</span>
                        <div class="text-[11px] text-[var(--muted)]">{{ $activeSessionsCount }} active session(s) detected in database.</div>
                        @if($activeSessionsCount > 0)
                            <form method="POST" action="{{ route('admin.staff.revoke_sessions', $staff->id) }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="w-full py-2 px-4 rounded-full bg-[var(--surface)] border border-[var(--line)] hover:bg-rose-50 dark:hover:bg-rose-950/30 text-rose-700 dark:text-rose-300 font-semibold text-[11px] transition cursor-pointer"
                                >
                                    {{ __('staff.revoke_sessions') }}
                                </button>
                            </form>
                        @endif
                    </div>

                    <div class="p-3.5 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] space-y-2">
                        <span class="font-semibold text-[var(--ink)] block text-[11px]">Self-Service Password Recovery:</span>
                        <p class="text-[11px] text-[var(--muted)]">Admins never set permanent passwords. Dispatches a self-service recovery link to {{ $staff->work_email }}.</p>
                        @if(!$staff->isTerminated())
                            <form method="POST" action="{{ route('admin.staff.password_reset', $staff->id) }}">
                                @csrf
                                <button
                                    type="submit"
                                    class="btn btn-primary haven-btn-press w-full text-[11px] cursor-pointer"
                                >
                                    {{ __('staff.initiate_reset') }}
                                </button>
                            </form>
                        @endif
                    </div>

                    @if(!$staff->isTerminated())
                        <div class="p-3.5 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] space-y-2">
                            <span class="font-semibold text-[var(--ink)] block text-[11px]">{{ __('staff.generate_replacement_password') }}:</span>
                            <p class="text-[11px] text-[var(--muted)]">Generates a fresh 24-hour cryptographically secure temporary password for direct handover. Re-arms mandatory first-login password change.</p>
                            <button
                                type="button"
                                @click="replacementModal = true"
                                class="w-full py-2 px-4 rounded-full bg-[var(--accent-soft)] hover:bg-[var(--accent)] text-[var(--accent)] hover:text-white font-semibold text-[11px] transition border border-[var(--accent)]/25 flex items-center justify-center gap-1.5 cursor-pointer"
                            >
                                <x-ere.icon name="key" />
                                <span>{{ __('staff.generate_replacement_password') }}</span>
                            </button>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Card 3: Operational Workload & Handover -->
            <div class="haven-card p-6 space-y-4">
                <div class="border-b border-[var(--line)] pb-3">
                    <h3 class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Operational Workload & Handover</h3>
                </div>
                <div class="space-y-3 text-xs">
                    <div class="flex items-center justify-between py-2 border-b border-[var(--line)]">
                        <div>
                            <span class="font-semibold text-[var(--ink)] block">Pending Verifications</span>
                            <span class="text-[11px] text-[var(--muted)]">Assigned property & host reviews</span>
                        </div>
                        <span class="font-mono font-semibold text-sm px-2.5 py-1 rounded-full tabular-nums {{ $pendingVerificationsCount > 0 ? 'bg-amber-50 dark:bg-amber-950/30 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/50' : 'bg-[var(--surface-2)] text-[var(--muted)]' }}">
                            {{ $pendingVerificationsCount }}
                        </span>
                    </div>

                    <div class="flex items-center justify-between py-2 border-b border-[var(--line)]">
                        <div>
                            <span class="font-semibold text-[var(--ink)] block">Open Support Tickets</span>
                            <span class="text-[11px] text-[var(--muted)]">Assigned customer disputes & tickets</span>
                        </div>
                        <span class="font-mono font-semibold text-sm px-2.5 py-1 rounded-full tabular-nums {{ $pendingTicketsCount > 0 ? 'bg-amber-50 dark:bg-amber-950/30 text-amber-700 dark:text-amber-300 border border-amber-200 dark:border-amber-800/50' : 'bg-[var(--surface-2)] text-[var(--muted)]' }}">
                            {{ $pendingTicketsCount }}
                        </span>
                    </div>

                    @if($pendingVerificationsCount > 0 || $pendingTicketsCount > 0)
                        <div class="pt-2">
                            <button
                                type="button"
                                @click="reassignModal = true"
                                class="btn btn-primary haven-btn-press w-full text-xs flex items-center justify-center gap-2 cursor-pointer"
                            >
                                <x-ere.icon name="handshake" />
                                <span>{{ __('staff.reassign_work') }}</span>
                            </button>
                        </div>
                    @else
                        <div class="p-3 rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] border border-[var(--accent)]/25 text-[11px] flex items-center gap-2">
                            <x-ere.icon name="check" />
                            <span>No outstanding operational backlog assigned to this staff member.</span>
                        </div>
                    @endif
                </div>
            </div>

        </div>

        <!-- Invitation Token Lifecycle History -->
        <div class="haven-table-wrap haven-reveal overflow-hidden">
            <div class="p-5 border-b border-[var(--line)] bg-[var(--surface-2)]">
                <h3 class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider flex items-center gap-2">
                    <x-ere.icon name="mail" />
                    <span>Invitation Token History (Cryptographically Hashed)</span>
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[var(--surface-2)] text-[var(--muted)] font-semibold uppercase tracking-wider text-[10px] border-b border-[var(--line)]">
                        <tr>
                            <th class="px-5 py-3">Token Hash (SHA-256)</th>
                            <th class="px-5 py-3">Invited By</th>
                            <th class="px-5 py-3">Status</th>
                            <th class="px-5 py-3">Expires At</th>
                            <th class="px-5 py-3">Accepted At</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)] font-medium text-[var(--ink)] bg-[var(--surface)]">
                        @forelse($staff->invitations as $inv)
                            <tr class="hover:bg-[var(--surface-2)]/60 transition-colors">
                                <td class="px-5 py-3 font-mono text-[10px] text-[var(--muted)]">
                                    {{ substr($inv->token_hash, 0, 16) }}...{{ substr($inv->token_hash, -8) }}
                                </td>
                                <td class="px-5 py-3 text-[11px]">{{ $inv->inviter?->name ?? 'Admin' }}</td>
                                <td class="px-5 py-3">
                                    @if($inv->isAccepted())
                                        <span class="haven-pill text-[10px]">Accepted</span>
                                    @elseif($inv->isValid())
                                        <span class="px-2.5 py-0.5 rounded-full bg-sky-50 dark:bg-sky-950/30 text-sky-700 dark:text-sky-300 font-semibold text-[10px] border border-sky-200 dark:border-sky-800/50">Pending</span>
                                    @elseif($inv->isExpired())
                                        <span class="px-2.5 py-0.5 rounded-full bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300 font-semibold text-[10px] border border-rose-200 dark:border-rose-800/50">Expired</span>
                                    @elseif($inv->isRevoked())
                                        <span class="haven-pill-neutral text-[10px]">Revoked</span>
                                    @endif
                                </td>
                                <td class="px-5 py-3 text-[11px] text-[var(--muted)]">{{ $inv->expires_at->format('M d, Y H:i') }}</td>
                                <td class="px-5 py-3 text-[11px] text-[var(--muted)]">{{ $inv->accepted_at ? $inv->accepted_at->format('M d, Y H:i') : '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-4 text-center text-[var(--muted)]">No invitation records found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Immutable Audit Trail -->
        <div class="haven-table-wrap haven-reveal overflow-hidden">
            <div class="p-5 border-b border-[var(--line)] bg-[var(--surface-2)]">
                <h3 class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider flex items-center gap-2">
                    <x-ere.icon name="scroll-text" />
                    <span>{{ __('staff.audit_trail') }}</span>
                </h3>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[var(--surface-2)] text-[var(--muted)] font-semibold uppercase tracking-wider text-[10px] border-b border-[var(--line)]">
                        <tr>
                            <th class="px-5 py-3">Timestamp</th>
                            <th class="px-5 py-3">Action</th>
                            <th class="px-5 py-3">Actor</th>
                            <th class="px-5 py-3">Reason / Details</th>
                            <th class="px-5 py-3">IP Address</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)] font-medium text-[var(--ink)] bg-[var(--surface)]">
                        @forelse($auditLogs as $log)
                            <tr class="hover:bg-[var(--surface-2)]/60 transition-colors">
                                <td class="px-5 py-3 text-[11px] text-[var(--muted)] font-mono whitespace-nowrap">{{ $log->created_at->format('Y-m-d H:i:s') }}</td>
                                <td class="px-5 py-3">
                                    <span class="haven-pill-neutral font-mono text-[10px]">
                                        {{ $log->action }}
                                    </span>
                                </td>
                                <td class="px-5 py-3 text-[11px]">{{ $log->user?->name ?? 'System' }}</td>
                                <td class="px-5 py-3 text-[11px] text-[var(--muted)] max-w-xs truncate">{{ $log->reason ?? '—' }}</td>
                                <td class="px-5 py-3 text-[10px] text-[var(--muted)] font-mono">{{ $log->ip_address ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-5 py-4 text-center text-[var(--muted)]">No audit events recorded yet for this staff profile.</td>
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
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs"
            x-transition
        >
            <div @click.away="suspendModal = false" class="haven-modal-in haven-card max-w-md w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h4 class="font-display text-base font-normal tracking-tight text-[var(--ink)] flex items-center gap-2">
                        <x-ere.icon name="pause" class="text-amber-600 dark:text-amber-400" />
                        <span>Suspend Staff Access</span>
                    </h4>
                    <button type="button" @click="suspendModal = false" aria-label="Close" class="text-[var(--muted)] hover:text-[var(--ink)] inline-flex items-center justify-center p-1 cursor-pointer"><x-ere.icon name="x" /></button>
                </div>
                <form method="POST" action="{{ route('admin.staff.suspend', $staff->id) }}" class="space-y-4">
                    @csrf
                    <p class="text-xs text-[var(--muted)]">
                        Suspending will revoke staff RBAC permissions and invalidate all active sessions immediately. Personal marketplace account remains intact.
                    </p>
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Documented Reason <span class="text-rose-500">*</span></label>
                        <textarea
                            name="reason"
                            required
                            minlength="5"
                            maxlength="1000"
                            rows="3"
                            placeholder="State administrative or operational reason for suspension..."
                            class="haven-textarea w-full text-xs"
                        ></textarea>
                    </div>
                    <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                        <button type="button" @click="suspendModal = false" class="btn haven-btn-press text-xs cursor-pointer">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-full bg-amber-600 hover:bg-amber-700 text-white font-semibold text-xs transition cursor-pointer">Confirm Suspension</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL: Terminate Staff -->
        <div
            x-show="terminateModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs"
            x-transition
        >
            <div @click.away="terminateModal = false" class="haven-modal-in haven-card max-w-lg w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h4 class="font-display text-base font-normal tracking-tight text-rose-700 dark:text-rose-400 flex items-center gap-2">
                        <x-ere.icon name="log-out" />
                        <span>Terminate Employment Lifecycle</span>
                    </h4>
                    <button type="button" @click="terminateModal = false" aria-label="Close" class="text-[var(--muted)] hover:text-[var(--ink)] inline-flex items-center justify-center p-1 cursor-pointer"><x-ere.icon name="x" /></button>
                </div>
                <form method="POST" action="{{ route('admin.staff.terminate', $staff->id) }}" class="space-y-4">
                    @csrf
                    <div class="p-3.5 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-900 dark:text-rose-200 text-xs space-y-1">
                        <span class="font-semibold block">Account Preservation Notice:</span>
                        <span>Terminating employment revokes all staff roles and active sessions. The user's personal marketplace account, property listings, and bookings will NOT be deleted.</span>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Documented Reason <span class="text-rose-500">*</span></label>
                        <textarea
                            name="reason"
                            required
                            minlength="5"
                            maxlength="1000"
                            rows="3"
                            placeholder="State documented reason for employment termination..."
                            class="haven-textarea w-full text-xs"
                        ></textarea>
                    </div>

                    @if($pendingVerificationsCount > 0 || $pendingTicketsCount > 0)
                        <div class="min-w-0">
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Reassign Outstanding Work To:</label>
                            <select
                                name="replacement_staff_id"
                                class="haven-select w-full max-w-full min-w-0 truncate text-xs"
                            >
                                <option value="">Do not reassign automatically</option>
                                @foreach($eligibleReplacements as $rep)
                                    <option value="{{ $rep->id }}">{{ $rep->full_name }} ({{ $rep->department }} — {{ $rep->role?->name_en }})</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                        <button type="button" @click="terminateModal = false" class="btn haven-btn-press text-xs cursor-pointer">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-full bg-rose-700 hover:bg-rose-800 text-white font-semibold text-xs transition cursor-pointer">Confirm Termination</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL: Reassign Work -->
        <div
            x-show="reassignModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs"
            x-transition
        >
            <div @click.away="reassignModal = false" class="haven-modal-in haven-card max-w-md w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h4 class="font-display text-base font-normal tracking-tight text-[var(--ink)] flex items-center gap-2">
                        <x-ere.icon name="handshake" class="text-[var(--accent)]" />
                        <span>Reassign Pending Operational Work</span>
                    </h4>
                    <button type="button" @click="reassignModal = false" aria-label="Close" class="text-[var(--muted)] hover:text-[var(--ink)] inline-flex items-center justify-center p-1 cursor-pointer"><x-ere.icon name="x" /></button>
                </div>
                <form method="POST" action="{{ route('admin.staff.reassign_work', $staff->id) }}" class="space-y-4">
                    @csrf
                    <p class="text-xs text-[var(--muted)]">
                        Transfer {{ $pendingVerificationsCount }} pending verification(s) and {{ $pendingTicketsCount }} open support ticket(s) to another active staff member. Historical completed work remains attributed to {{ $staff->full_name }}.
                    </p>

                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Select Replacement Staff <span class="text-rose-500">*</span></label>
                        <select
                            name="replacement_staff_id"
                            required
                            class="haven-select w-full max-w-full min-w-0 truncate text-xs"
                        >
                            <option value="">Choose an active staff member...</option>
                            @foreach($eligibleReplacements as $rep)
                                <option value="{{ $rep->id }}">{{ $rep->full_name }} ({{ $rep->department }} — {{ $rep->role?->name_en }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Handover Notes</label>
                        <textarea
                            name="handover_notes"
                            rows="2"
                            placeholder="Optional instructions or handover context..."
                            class="haven-textarea w-full text-xs"
                        ></textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                        <button type="button" @click="reassignModal = false" class="btn haven-btn-press text-xs cursor-pointer">Cancel</button>
                        <button type="submit" class="btn btn-primary haven-btn-press text-xs cursor-pointer">Transfer Assignments</button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL: Generate Replacement Temporary Password -->
        <div
            x-show="replacementModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs"
            x-transition
        >
            <div @click.away="replacementModal = false" class="haven-modal-in haven-card max-w-md w-full p-6 shadow-2xl space-y-4">
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h4 class="font-display text-base font-normal tracking-tight text-[var(--ink)] flex items-center gap-2">
                        <x-ere.icon name="key" class="text-[var(--accent)]" />
                        <span>Generate Replacement Password</span>
                    </h4>
                    <button type="button" @click="replacementModal = false" aria-label="Close" class="text-[var(--muted)] hover:text-[var(--ink)] font-semibold inline-flex items-center justify-center p-1 cursor-pointer"><x-ere.icon name="x" /></button>
                </div>
                <form method="POST" action="{{ route('admin.staff.replacement_password', $staff->id) }}" class="space-y-4">
                    @csrf
                    <p class="text-xs text-[var(--muted)] leading-relaxed">
                        {{ __('staff.replacement_password_confirm') }}
                    </p>
                    <div class="haven-card-muted p-3 text-[var(--ink)] text-xs space-y-1">
                        <span class="font-semibold block">One-Time Handover Notice:</span>
                        <span>The new temporary password will be presented to you once on the next screen. Please be prepared to convey it securely to {{ $staff->full_name }}.</span>
                    </div>
                    <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                        <button type="button" @click="replacementModal = false" class="btn haven-btn-press text-xs cursor-pointer">Cancel</button>
                        <button type="submit" class="btn btn-primary haven-btn-press text-xs flex items-center gap-1.5 cursor-pointer">
                            <x-ere.icon name="check" />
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
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/75 backdrop-blur-sm"
                x-transition
            >
                <div class="haven-modal-in haven-card max-w-lg w-full p-6 sm:p-8 shadow-2xl space-y-6">
                    <div class="flex items-start justify-between gap-4 border-b border-[var(--line)] pb-4">
                        <div class="flex items-center gap-3">
                            <span class="w-11 h-11 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] text-[var(--accent)] flex items-center justify-center shrink-0">
                                <x-ere.icon name="lock-keyhole" />
                            </span>
                            <div>
                                <h4 class="font-display text-lg font-normal tracking-tight text-[var(--ink)]">{{ __('staff.one_time_handover_title') }}</h4>
                                <p class="text-xs text-amber-700 dark:text-amber-400 font-semibold mt-0.5 inline-flex items-center gap-1">
                                    <x-ere.icon name="alert-triangle" />
                                    <span>Displayed ONCE for secure direct handover</span>
                                </p>
                            </div>
                        </div>
                        <button type="button" @click="handoverModal = false" aria-label="Close" class="text-[var(--muted)] hover:text-[var(--ink)] font-semibold p-1 inline-flex items-center justify-center cursor-pointer"><x-ere.icon name="x" /></button>
                    </div>

                    <div class="haven-card-muted p-4 text-xs text-[var(--ink)] space-y-1">
                        <span class="font-semibold flex items-center gap-1.5 text-[var(--ink)]">
                            <x-ere.icon name="shield-check" class="text-[var(--accent)]" />
                            <span>Fintech-Grade One-Time Display Security:</span>
                        </span>
                        <p class="text-[var(--muted)]">{{ __('staff.one_time_handover_warning') }} ERE stores only salted cryptographic hashes; administrators cannot retrieve this password later.</p>
                    </div>

                    <div class="space-y-3 text-xs bg-[var(--surface-2)] p-4 rounded-2xl border border-[var(--line)]">
                        <div class="flex justify-between gap-3 py-1 border-b border-[var(--line)]">
                            <span class="text-[var(--muted)]">Employee:</span>
                            <span class="font-semibold text-[var(--ink)] text-right">{{ $handover['name'] }} ({{ $handover['staff_id'] }})</span>
                        </div>
                        <div class="flex justify-between gap-3 py-1 border-b border-[var(--line)]">
                            <span class="text-[var(--muted)]">Work Email:</span>
                            <span class="font-semibold text-[var(--ink)] text-right break-all">{{ $handover['email'] }}</span>
                        </div>
                        <div class="flex justify-between gap-3 py-1 border-b border-[var(--line)]">
                            <span class="text-[var(--muted)]">Department / Role:</span>
                            <span class="font-semibold text-[var(--ink)] text-right">{{ $handover['department'] }} — {{ $handover['role'] }}</span>
                        </div>
                        <div class="flex justify-between gap-3 py-1 border-b border-[var(--line)]">
                            <span class="text-[var(--muted)]">Validity:</span>
                            <span class="font-semibold text-rose-700 dark:text-rose-400 text-right">Valid for 24 Hours (Expires {{ $handover['expires_at'] }})</span>
                        </div>
                        <div class="flex justify-between gap-3 py-1">
                            <span class="text-[var(--muted)]">First Login Policy:</span>
                            <span class="font-semibold text-[var(--accent)] text-right">Mandatory Password Change Enforced</span>
                        </div>
                    </div>

                    <div class="space-y-2">
                        <label class="block text-xs font-semibold text-[var(--ink)]">{{ __('staff.current_temporary_password') }}:</label>
                        <div class="p-4 rounded-2xl bg-[#0e2238] text-white flex flex-wrap items-center justify-between gap-4 border border-white/10">
                            <span class="font-mono text-base font-semibold tracking-widest select-all break-all text-[#ff9c73]" id="tempPasswordText">{{ $handover['temporary_password'] }}</span>
                            <button
                                type="button"
                                @click="copyPassword()"
                                class="shrink-0 px-4 py-2 rounded-full bg-[#f15a24] hover:bg-[#d94d1a] text-white font-semibold text-xs flex items-center gap-1.5 transition cursor-pointer"
                            >
                                <span x-show="copied" x-cloak class="inline-flex"><x-ere.icon name="check" /></span>
                                <span x-show="!copied" class="inline-flex"><x-ere.icon name="copy" /></span>
                                <span x-text="copied ? '{{ __('staff.copied') }}' : '{{ __('staff.copy_password') }}'"></span>
                            </button>
                        </div>
                    </div>

                    <div class="pt-2">
                        <button
                            type="button"
                            @click="handoverModal = false"
                            class="btn btn-primary haven-btn-press w-full py-3 text-xs cursor-pointer"
                        >
                            I Have Securely Copied & Handed Over These Credentials
                        </button>
                    </div>
                </div>
            </div>
        @endif

    </div>
</x-ere.dashboard-shell>
