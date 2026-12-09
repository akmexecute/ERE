<x-ere.dashboard-shell
    :title="__('staff.staff_management')"
    :subtitle="__('Oversee organizational employment, assign canonical RBAC roles, issue secure invitations, and enforce access lifecycles.')"
    activeWorkspace="admin"
    activeNav="admin_staff"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => __('staff.staff_management')]
    ]"
>
    <x-slot:actions>
        <a
            href="{{ route('admin.staff.create') }}"
            class="btn btn-primary haven-btn-press text-xs flex items-center gap-2 whitespace-nowrap"
        >
            <span class="text-base leading-none">+</span>
            <span>{{ __('staff.invite_staff') }}</span>
        </a>
    </x-slot:actions>

    <div class="space-y-6">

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

        <!-- Operational KPI Metrics (Live Database Data) -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5 haven-stagger">
            <div class="haven-card p-4 sm:p-5 space-y-1">
                <span class="text-[11px] font-semibold text-[var(--muted)] uppercase tracking-wider block">{{ __('staff.kpi_total_staff') }}</span>
                <div class="font-display text-2xl sm:text-3xl font-normal tracking-tight text-[var(--ink)] mt-0.5 tabular-nums">
                    {{ number_format($kpis['total_staff']) }}
                </div>
                <span class="text-[11px] text-[var(--muted)] font-medium block">All Records</span>
            </div>

            <div class="haven-card bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173352] border-white/10! text-white p-4 sm:p-5 space-y-1">
                <span class="text-[11px] font-semibold text-[#ff8e66] uppercase tracking-wider block">{{ __('staff.kpi_active_staff') }}</span>
                <div class="font-display text-2xl sm:text-3xl font-normal tracking-tight text-white mt-0.5 tabular-nums">
                    {{ number_format($kpis['active_staff']) }}
                </div>
                <span class="text-[11px] text-white/75 font-medium block">In Duty</span>
            </div>

            <div class="haven-card p-4 sm:p-5 space-y-1">
                <span class="text-[11px] font-semibold text-sky-700 dark:text-sky-400 uppercase tracking-wider block">{{ __('staff.kpi_invited_staff') }}</span>
                <div class="font-display text-2xl sm:text-3xl font-normal tracking-tight text-[var(--ink)] mt-0.5 tabular-nums">
                    {{ number_format($kpis['invited_staff']) }}
                </div>
                <span class="text-[11px] text-sky-700 dark:text-sky-400 font-medium block">Awaiting Activation</span>
            </div>

            <div class="haven-card p-4 sm:p-5 space-y-1">
                <span class="text-[11px] font-semibold text-amber-700 dark:text-amber-400 uppercase tracking-wider block">{{ __('staff.kpi_pending_invitations') }}</span>
                <div class="font-display text-2xl sm:text-3xl font-normal tracking-tight text-[var(--ink)] mt-0.5 tabular-nums">
                    {{ number_format($kpis['pending_invitations']) }}
                </div>
                <span class="text-[11px] text-amber-700 dark:text-amber-400 font-medium block">Tokens Active (24h)</span>
            </div>

            <div class="haven-card p-4 sm:p-5 space-y-1">
                <span class="text-[11px] font-semibold text-orange-700 dark:text-orange-400 uppercase tracking-wider block">{{ __('staff.kpi_suspended_staff') }}</span>
                <div class="font-display text-2xl sm:text-3xl font-normal tracking-tight text-[var(--ink)] mt-0.5 tabular-nums">
                    {{ number_format($kpis['suspended_staff']) }}
                </div>
                <span class="text-[11px] text-orange-700 dark:text-orange-400 font-medium block">Access Blocked</span>
            </div>

            <div class="haven-card p-4 sm:p-5 space-y-1">
                <span class="text-[11px] font-semibold text-rose-700 dark:text-rose-400 uppercase tracking-wider block">{{ __('staff.kpi_terminated_staff') }}</span>
                <div class="font-display text-2xl sm:text-3xl font-normal tracking-tight text-[var(--ink)] mt-0.5 tabular-nums">
                    {{ number_format($kpis['terminated_staff']) }}
                </div>
                <span class="text-[11px] text-rose-700 dark:text-rose-400 font-medium block">Offboarded</span>
            </div>
        </div>

        <!-- Filter & Search Toolbar -->
        <div class="haven-card haven-reveal p-5 space-y-4">
            <form method="GET" action="{{ route('admin.staff.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <div class="lg:col-span-2 min-w-0">
                    <label class="block text-[11px] font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">{{ __('Search') }}</label>
                    <div class="relative">
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="{{ __('staff.search_placeholder') }}"
                            class="haven-input w-full pl-9 text-xs"
                        >
                        <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--muted)] pointer-events-none inline-flex">
                            <x-ere.icon name="search" />
                        </span>
                    </div>
                </div>

                <div class="min-w-0">
                    <label class="block text-[11px] font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">{{ __('staff.department') }}</label>
                    <select
                        name="department"
                        class="haven-select w-full max-w-full min-w-0 truncate text-xs"
                    >
                        <option value="">{{ __('staff.all_departments') }}</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept }}" {{ request('department') === $dept ? 'selected' : '' }}>{{ $dept }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block text-[11px] font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">{{ __('staff.role') }}</label>
                    <select
                        name="role_id"
                        class="haven-select w-full max-w-full min-w-0 truncate text-xs"
                    >
                        <option value="">{{ __('staff.all_roles') }}</option>
                        @foreach($roles as $r)
                            <option value="{{ $r->id }}" {{ (string) request('role_id') === (string) $r->id ? 'selected' : '' }}>{{ $r->name_en }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block text-[11px] font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">{{ __('staff.status') }}</label>
                    <select
                        name="status"
                        class="haven-select w-full max-w-full min-w-0 truncate text-xs"
                    >
                        <option value="">{{ __('staff.all_statuses') }}</option>
                        <option value="invited" {{ request('status') === 'invited' ? 'selected' : '' }}>{{ __('staff.status_invited') }}</option>
                        <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>{{ __('staff.status_active') }}</option>
                        <option value="suspended" {{ request('status') === 'suspended' ? 'selected' : '' }}>{{ __('staff.status_suspended') }}</option>
                        <option value="terminated" {{ request('status') === 'terminated' ? 'selected' : '' }}>{{ __('staff.status_terminated') }}</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button
                        type="submit"
                        class="btn btn-primary haven-btn-press flex-1 text-xs cursor-pointer"
                    >
                        {{ __('staff.filter') }}
                    </button>
                    @if(request()->hasAny(['search', 'department', 'role_id', 'status', 'company_id']))
                        <a
                            href="{{ route('admin.staff.index') }}"
                            class="btn haven-btn-press px-3.5 text-xs inline-flex items-center justify-center"
                            aria-label="{{ __('staff.reset') }}"
                            title="{{ __('staff.reset') }}"
                        >
                            <x-ere.icon name="x" />
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Staff Members Table -->
        <div class="haven-table-wrap haven-reveal overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[var(--surface-2)] text-[var(--muted)] font-semibold uppercase tracking-wider text-[10px] border-b border-[var(--line)]">
                        <tr>
                            <th class="px-5 py-3.5">{{ __('staff.employee') }}</th>
                            <th class="px-5 py-3.5">{{ __('staff.staff_id') }}</th>
                            <th class="px-5 py-3.5">{{ __('staff.department') }} & {{ __('staff.role') }}</th>
                            <th class="px-5 py-3.5">{{ __('staff.scope') }}</th>
                            <th class="px-5 py-3.5">{{ __('staff.status') }}</th>
                            <th class="px-5 py-3.5">{{ __('staff.invitation') }}</th>
                            <th class="px-5 py-3.5 text-right">{{ __('staff.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)] font-medium text-[var(--ink)] bg-[var(--surface)]">
                        @forelse($staffMembers as $staff)
                            <tr class="hover:bg-[var(--surface-2)]/60 transition-colors">
                                <!-- Employee identity & contact -->
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="h-9 w-9 rounded-full bg-[#0e2238] text-[#ff8e66] flex items-center justify-center font-semibold text-xs shrink-0">
                                            {{ strtoupper(substr($staff->first_name, 0, 1) . substr($staff->last_name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="font-semibold text-[var(--ink)]">{{ $staff->full_name }}</div>
                                            <div class="text-[11px] text-[var(--muted)] font-normal">{{ $staff->work_email }}</div>
                                            @if($staff->phone)
                                                <div class="text-[11px] text-[var(--muted)] font-mono">{{ $staff->phone }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <!-- Staff ID -->
                                <td class="px-5 py-4 font-mono font-semibold text-[var(--ink)] text-[11px] whitespace-nowrap">
                                    {{ $staff->staff_id }}
                                </td>

                                <!-- Department & Role -->
                                <td class="px-5 py-4">
                                    <div class="font-semibold text-[var(--ink)]">{{ $staff->department }}</div>
                                    <div class="haven-pill-neutral mt-0.5 inline-flex items-center gap-1 text-[10px]">
                                        <x-ere.icon name="shield-check" />
                                        <span>{{ $staff->role?->name_en ?? 'No role assigned' }}</span>
                                    </div>
                                    @if($staff->job_title && $staff->job_title !== $staff->role?->name_en)
                                        <div class="text-[10px] text-[var(--muted)] mt-0.5">{{ $staff->job_title }}</div>
                                    @endif
                                </td>

                                <!-- Scope -->
                                <td class="px-5 py-4 text-[11px] text-[var(--muted)]">
                                    @if($staff->company)
                                        <div class="font-semibold text-[var(--ink)]">{{ $staff->company->trade_name ?: $staff->company->legal_name }}</div>
                                        <div class="text-[10px] text-[var(--muted)]">{{ $staff->branch?->name_en ?? 'All Branches' }}</div>
                                    @else
                                        <span class="haven-pill inline-flex items-center gap-1 text-[10px]">
                                            <x-ere.icon name="globe" />
                                            <span>National Platform</span>
                                        </span>
                                    @endif
                                </td>

                                <!-- Status Badge -->
                                <td class="px-5 py-4">
                                    @if($staff->isActive())
                                        <span class="haven-pill inline-flex items-center gap-1 text-[10px]">
                                            <span class="h-1.5 w-1.5 rounded-full bg-[var(--accent)]"></span>
                                            {{ __('staff.status_active') }}
                                        </span>
                                    @elseif($staff->isPendingActivation())
                                        <span class="haven-pill-neutral inline-flex items-center gap-1 text-[10px]">
                                            <span class="h-1.5 w-1.5 rounded-full bg-[var(--ink)]"></span>
                                            {{ __('staff.status_pending_activation') }}
                                        </span>
                                    @elseif($staff->isInvited())
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-sky-50 dark:bg-sky-950/30 text-sky-700 dark:text-sky-300 font-semibold text-[10px] border border-sky-200 dark:border-sky-800/50">
                                            <span class="h-1.5 w-1.5 rounded-full bg-sky-500"></span>
                                            {{ __('staff.status_invited') }}
                                        </span>
                                    @elseif($staff->isSuspended())
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-amber-50 dark:bg-amber-950/30 text-amber-700 dark:text-amber-300 font-semibold text-[10px] border border-amber-200 dark:border-amber-800/50">
                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                            {{ __('staff.status_suspended') }}
                                        </span>
                                    @elseif($staff->isTerminated())
                                        <span class="haven-pill-neutral inline-flex items-center gap-1 text-[10px]">
                                            <span class="h-1.5 w-1.5 rounded-full bg-[var(--muted)]"></span>
                                            {{ __('staff.status_terminated') }}
                                        </span>
                                    @endif
                                </td>

                                <!-- Invitation Status -->
                                <td class="px-5 py-4 text-[11px]">
                                    @php
                                        $latestInvite = $staff->latestInvitation;
                                    @endphp
                                    @if($latestInvite)
                                        @if($latestInvite->isAccepted())
                                            <span class="text-[var(--accent)] font-semibold inline-flex items-center gap-1"><x-ere.icon name="check" /> <span>Accepted</span></span>
                                            <div class="text-[10px] text-[var(--muted)]">{{ $latestInvite->accepted_at?->diffForHumans() }}</div>
                                        @elseif($latestInvite->isValid())
                                            <span class="text-sky-700 dark:text-sky-400 font-semibold inline-flex items-center gap-1"><x-ere.icon name="clock" /> <span>Pending (Expires {{ $latestInvite->expires_at->diffForHumans() }})</span></span>
                                        @elseif($latestInvite->isExpired())
                                            <span class="text-rose-600 dark:text-rose-400 font-semibold inline-flex items-center gap-1"><x-ere.icon name="hourglass" /> <span>Expired</span></span>
                                        @elseif($latestInvite->isRevoked())
                                            <span class="text-[var(--muted)] font-semibold inline-flex items-center gap-1"><x-ere.icon name="ban" /> <span>Revoked</span></span>
                                        @endif
                                    @else
                                        <span class="text-[var(--muted)]">No invite</span>
                                    @endif
                                </td>

                                <!-- Actions -->
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a
                                            href="{{ route('admin.staff.show', $staff->id) }}"
                                            class="btn btn-primary haven-btn-press px-3.5 py-1.5 text-[11px] whitespace-nowrap"
                                        >
                                            {{ __('staff.view_details') }}
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center text-[var(--muted)]">
                                    <div class="max-w-xs mx-auto space-y-2">
                                        <div class="w-12 h-12 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] text-[var(--muted)] flex items-center justify-center mx-auto">
                                            <x-ere.icon name="users" />
                                        </div>
                                        <div class="font-semibold text-sm text-[var(--ink)]">{{ __('No staff members found') }}</div>
                                        <p class="text-xs text-[var(--muted)]">{{ __('No staff profiles match the active search or filters. Click Invite Staff Member above to onboard a team member.') }}</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($staffMembers->hasPages())
                <div class="p-4 border-t border-[var(--line)] bg-[var(--surface-2)]">
                    {{ $staffMembers->links() }}
                </div>
            @endif
        </div>

    </div>
</x-ere.dashboard-shell>
