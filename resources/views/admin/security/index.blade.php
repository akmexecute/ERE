<x-app-layout>
    <div
        x-data="{
            showStatusModal: false,
            selectedUserId: null,
            selectedUserName: '',
            selectedCurrentStatus: '',
            targetStatus: 'active',
            statusReason: '',
            openStatusModal(id, name, status) {
                this.selectedUserId = id;
                this.selectedUserName = name;
                this.selectedCurrentStatus = status;
                this.targetStatus = status === 'active' ? 'suspended' : 'active';
                this.statusReason = '';
                this.showStatusModal = true;
            }
        }"
        class="bg-[var(--bg)] min-h-screen"
    >
        <!-- Full-Width Dark Navy Page Hero -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 sm:py-10">
                <div class="flex flex-wrap items-end justify-between gap-6 haven-reveal">
                    <div class="min-w-0">
                        <nav class="haven-breadcrumb mb-3 text-white/75">
                            <a href="{{ url('/admin/dashboard') }}" class="hover:text-white transition-colors">Admin Operations</a>
                            <span class="text-white/40">/</span>
                            <span class="text-white font-semibold">Module 01: Identity, Auth &amp; RBAC</span>
                        </nav>
                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-semibold font-display tracking-tight text-white">
                            Account Security &amp; Access Intelligence
                        </h1>
                        <p class="text-sm text-white/75 mt-1.5 max-w-3xl">
                            Real-time audit of OTP verifications, sign-in activity, failed authentication patterns, and account suspension enforcement.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-white/10 border border-white/15 px-3.5 py-1.5 text-xs font-semibold text-white">
                            <span class="w-2 h-2 rounded-full bg-[#ff8e66] animate-pulse"></span>
                            <span>Audit Watchdog Active</span>
                        </span>
                        <a
                            href="{{ url('/admin/dashboard') }}"
                            class="btn btn-primary haven-btn-press text-xs"
                        >
                            National Admin Center
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 space-y-6">

        @if(session('status'))
            <div class="p-4 rounded-2xl bg-[var(--accent-soft)]/65 border border-[var(--accent)]/20 text-[var(--accent)] text-xs font-semibold flex items-center gap-2 haven-fade">
                <span class="text-sm">✓</span>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        <!-- Security Intelligence KPI Metric Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 haven-stagger">
            <div class="bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173352] border border-white/10 rounded-[24px] p-5 text-white">
                <span class="text-xs font-semibold text-white/70">Sign-in Attempts (30d)</span>
                <div class="text-2xl font-semibold text-white mt-1">{{ number_format($totalAttempts) }}</div>
                <div class="flex items-center gap-1 mt-1 text-[11px] text-[#ff8e66] font-medium">
                    <span>Verified via Phone OTP</span>
                </div>
            </div>

            <div class="haven-card p-5">
                <span class="text-xs font-semibold text-[var(--muted)]">Successful Logins</span>
                <div class="text-2xl font-semibold text-[var(--accent)] mt-1">{{ number_format($successfulAttempts) }}</div>
                <div class="flex items-center gap-1 mt-1 text-[11px] text-[var(--muted)]">
                    <span>Authenticated sessions</span>
                </div>
            </div>

            <div class="haven-card p-5">
                <span class="text-xs font-semibold text-[var(--muted)]">Failed / Rejected Codes</span>
                <div class="text-2xl font-semibold text-amber-700 dark:text-amber-400 mt-1">{{ number_format($failedAttempts) }}</div>
                <div class="flex items-center gap-1 mt-1 text-[11px] text-amber-800 dark:text-amber-300 font-semibold">
                    <span>{{ $failureRate }}% Failure Rate</span>
                </div>
            </div>

            <div class="haven-card p-5">
                <span class="text-xs font-semibold text-[var(--muted)]">Suspicious Signals</span>
                <div class="text-2xl font-semibold text-rose-700 dark:text-rose-400 mt-1">{{ number_format($suspiciousAttempts) }}</div>
                <div class="flex items-center gap-1 mt-1 text-[11px] text-[var(--muted)]">
                    <span>Throttled / Flagged IPs</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left: Sign-in History & OTP Events Table (2 Cols) -->
            <div class="lg:col-span-2 space-y-4 min-w-0">
                <!-- Filter Bar -->
                <div class="haven-card p-4 space-y-3 haven-reveal">
                    <form method="GET" action="{{ route('admin.security') }}" class="flex flex-col sm:flex-row items-center justify-between gap-3 text-xs">
                        <!-- Search Input -->
                        <div class="relative w-full sm:w-72">
                            <input
                                type="text"
                                name="search"
                                value="{{ $currentSearch }}"
                                placeholder="Search phone, name or IP..."
                                class="haven-input w-full pl-9 pr-4 py-2 text-xs"
                            >
                            <span class="absolute left-3 top-2.5 text-[var(--muted)]">🔍</span>
                        </div>

                        <!-- Status & Time Controls -->
                        <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto">
                            <select name="status" class="haven-select px-3 py-2 text-xs">
                                <option value="all" {{ $currentStatus === 'all' ? 'selected' : '' }}>All Statuses</option>
                                <option value="success" {{ $currentStatus === 'success' ? 'selected' : '' }}>Success Only</option>
                                <option value="failed" {{ $currentStatus === 'failed' ? 'selected' : '' }}>Failed Only</option>
                                <option value="suspicious" {{ $currentStatus === 'suspicious' ? 'selected' : '' }}>Suspicious Only</option>
                            </select>

                            <select name="time_range" class="haven-select px-3 py-2 text-xs">
                                <option value="24h" {{ $currentTimeRange === '24h' ? 'selected' : '' }}>Past 24 Hours</option>
                                <option value="7d" {{ $currentTimeRange === '7d' ? 'selected' : '' }}>Past 7 Days</option>
                                <option value="30d" {{ $currentTimeRange === '30d' ? 'selected' : '' }}>Past 30 Days</option>
                            </select>

                            <button type="submit" class="btn btn-primary haven-btn-press">
                                Filter
                            </button>
                        </div>
                    </form>
                </div>

                <!-- History Table -->
                <div class="haven-table-wrap haven-reveal">
                    <div class="px-6 py-4 border-b border-[var(--line)] flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-sm font-semibold font-display text-[var(--ink)]">Authentication &amp; Sign-In History</h2>
                        <span class="text-xs text-[var(--muted)] font-mono">{{ $histories->total() }} total recorded attempts</span>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left text-xs border-collapse">
                            <thead>
                                <tr class="bg-[var(--surface-2)] border-b border-[var(--line)] text-[var(--muted)] uppercase font-semibold text-[11px]">
                                    <th class="py-3 px-4">Identifier / User</th>
                                    <th class="py-3 px-3">Method</th>
                                    <th class="py-3 px-3">Status</th>
                                    <th class="py-3 px-3">IP &amp; Device</th>
                                    <th class="py-3 px-4 text-right">Timestamp</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--line)]">
                                @forelse($histories as $h)
                                    @php
                                        // Privacy masking for phone numbers in administrative view: show +251 9... and last 4 digits
                                        $phoneStr = (string) $h->phone_or_email;
                                        $maskedPhone = strlen($phoneStr) >= 10
                                            ? substr($phoneStr, 0, 5) . '•••' . substr($phoneStr, -4)
                                            : $phoneStr;
                                    @endphp
                                    <tr class="hover:bg-[var(--surface-2)]/70 transition">
                                        <td class="py-3 px-4">
                                            <div class="font-mono font-semibold text-[var(--ink)]">{{ $maskedPhone }}</div>
                                            @if($h->user_name)
                                                <div class="text-[11px] text-[var(--muted)]">{{ $h->user_name }}</div>
                                            @endif
                                        </td>
                                        <td class="py-3 px-3">
                                            <span class="haven-pill-neutral text-[10px] uppercase">
                                                {{ $h->auth_method }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3">
                                            @if($h->is_suspicious)
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300 border border-rose-200 dark:border-rose-800/50">
                                                    Suspicious
                                                </span>
                                            @elseif($h->succeeded)
                                                <span class="haven-pill text-[10px]">
                                                    Success
                                                </span>
                                            @else
                                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-amber-50 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 border border-amber-200 dark:border-amber-800/50">
                                                    Failed Code
                                                </span>
                                            @endif
                                        </td>
                                        <td class="py-3 px-3 text-[var(--muted)] font-mono text-[11px]">
                                            <div>{{ $h->ip_address ?? '127.0.0.1' }}</div>
                                            <div class="text-[10px] text-[var(--muted)] font-sans truncate max-w-[150px]">
                                                {{ $h->user_agent ?? 'Browser' }}
                                            </div>
                                        </td>
                                        <td class="py-3 px-4 text-right text-[var(--muted)] whitespace-nowrap">
                                            <div>{{ \Carbon\Carbon::parse($h->created_at)->format('M d, H:i:s') }}</div>
                                            <div class="text-[10px] text-[var(--muted)]">@ethDate(\Carbon\Carbon::parse($h->created_at))</div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="py-8 text-center text-[var(--muted)]">
                                            No login events matching the criteria found.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if($histories->hasPages())
                        <div class="px-6 py-3 border-t border-[var(--line)] bg-[var(--surface-2)]/60">
                            {{ $histories->links() }}
                        </div>
                    @endif
                </div>
            </div>

            <!-- Right: Suspended Accounts & Security Audit Trails (1 Col) -->
            <div class="space-y-6 min-w-0">
                <!-- Suspended Accounts Card -->
                <div class="haven-card p-5 space-y-4 haven-reveal">
                    <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                        <h2 class="text-sm font-semibold font-display text-[var(--ink)]">Restricted &amp; Suspended Accounts</h2>
                        <span class="text-xs px-2.5 py-0.5 rounded-full font-semibold bg-rose-50 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300">
                            {{ count($suspendedUsers) }} accounts
                        </span>
                    </div>

                    <div class="space-y-3">
                        @forelse($suspendedUsers as $susUser)
                            <div class="p-3 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] flex items-center justify-between gap-2 text-xs">
                                <div class="min-w-0">
                                    <div class="font-semibold text-[var(--ink)]">{{ $susUser->name }}</div>
                                    <div class="font-mono text-[var(--muted)] text-[11px]">{{ $susUser->phone }}</div>
                                    <span class="inline-block mt-1 text-[10px] font-bold uppercase px-2 py-0.5 rounded-full bg-rose-100 dark:bg-rose-950/40 text-rose-900 dark:text-rose-300">
                                        {{ $susUser->status }}
                                    </span>
                                </div>

                                <button
                                    type="button"
                                    @click="openStatusModal({{ $susUser->id }}, '{{ addslashes($susUser->name) }}', '{{ $susUser->status }}')"
                                    class="btn haven-btn-press py-1.5 px-3 text-[11px] shrink-0"
                                >
                                    Modify
                                </button>
                            </div>
                        @empty
                            <div class="text-center py-6 text-xs text-[var(--muted)]">
                                No suspended or banned accounts on file.
                            </div>
                        @endforelse
                    </div>
                </div>

                <!-- Recent Administrative Security Actions (Audit Trail) -->
                <div class="haven-card p-5 space-y-3 haven-reveal">
                    <div class="border-b border-[var(--line)] pb-3">
                        <h2 class="text-sm font-semibold font-display text-[var(--ink)]">Immutable Security Audit Trail</h2>
                        <p class="text-[11px] text-[var(--muted)]">Append-only administrative event log (SRS Section 142)</p>
                    </div>

                    <div class="space-y-2.5">
                        @forelse($securityLogs as $log)
                            <div class="text-xs p-2.5 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] space-y-1">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="font-mono font-semibold text-[var(--ink)] text-[11px]">{{ $log->action }}</span>
                                    <span class="text-[10px] text-[var(--muted)] font-mono">{{ $log->created_at->diffForHumans() }}</span>
                                </div>
                                @if($log->reason)
                                    <div class="text-[var(--muted)] text-[11px]">Reason: {{ $log->reason }}</div>
                                @endif
                            </div>
                        @empty
                            <div class="text-center py-4 text-xs text-[var(--muted)]">
                                No security actions logged yet.
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <!-- Modify Account Status Modal -->
        <div
            x-show="showStatusModal"
            x-cloak
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/60 backdrop-blur-xs p-4"
        >
            <div
                @click.away="showStatusModal = false"
                class="haven-card max-w-md w-full p-6 space-y-4 shadow-2xl haven-modal-in"
            >
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h3 class="text-base font-semibold font-display text-[var(--ink)]">Modify Account Access</h3>
                    <button type="button" @click="showStatusModal = false" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg cursor-pointer">&times;</button>
                </div>

                <form
                    method="POST"
                    :action="'/admin/security/users/' + selectedUserId + '/status'"
                    class="space-y-3.5 text-xs"
                >
                    @csrf

                    <div>
                        <span class="text-[var(--muted)]">Target User:</span>
                        <div class="text-sm font-semibold text-[var(--ink)]" x-text="selectedUserName"></div>
                    </div>

                    <div>
                        <label class="block font-semibold text-[var(--ink)] mb-1">New Account Status</label>
                        <select name="status" x-model="targetStatus" class="haven-select w-full px-3 py-2 text-xs">
                            <option value="active">Active (Permit Authentication &amp; System Access)</option>
                            <option value="suspended">Suspended (Temporarily Revoke All Permissions)</option>
                            <option value="banned">Banned (Permanently Block Phone &amp; Identity)</option>
                        </select>
                    </div>

                    <div>
                        <label class="block font-semibold text-[var(--ink)] mb-1">Mandatory Administrative Audit Reason</label>
                        <textarea
                            name="reason"
                            x-model="statusReason"
                            required
                            rows="3"
                            placeholder="State administrative justification for compliance and audit trail..."
                            class="haven-textarea w-full px-3 py-2 text-xs"
                        ></textarea>
                    </div>

                    <div class="flex items-center justify-end gap-2 pt-3 border-t border-[var(--line)]">
                        <button
                            type="button"
                            @click="showStatusModal = false"
                            class="btn haven-btn-press"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            :disabled="!statusReason"
                            class="btn btn-primary haven-btn-press disabled:opacity-50"
                        >
                            Save Status Change
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    </div>
</x-app-layout>
