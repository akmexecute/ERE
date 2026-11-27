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
            class="px-4 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs flex items-center gap-2 transition whitespace-nowrap"
        >
            <span class="text-base leading-none">+</span>
            <span>{{ __('staff.invite_staff') }}</span>
        </a>
    </x-slot:actions>

    <div class="space-y-6">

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

        <!-- Operational KPI Metrics (Live Database Data) -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3.5">
            <div class="ere-panel p-4 sm:p-5 transition-all space-y-1">
                <span class="text-[11px] font-semibold text-[#6e6e73] uppercase tracking-wider block">{{ __('staff.kpi_total_staff') }}</span>
                <div class="text-2xl sm:text-3xl font-semibold tracking-tight text-[#1d1d1f] mt-0.5">
                    {{ number_format($kpis['total_staff']) }}
                </div>
                <span class="text-[11px] text-[#6e6e73] font-medium block">All Records</span>
            </div>

            <div class="ere-panel p-4 sm:p-5 transition-all space-y-1">
                <span class="text-[11px] font-semibold text-[#315c50] uppercase tracking-wider block">{{ __('staff.kpi_active_staff') }}</span>
                <div class="text-2xl sm:text-3xl font-semibold tracking-tight text-[#1d1d1f] mt-0.5">
                    {{ number_format($kpis['active_staff']) }}
                </div>
                <span class="text-[11px] text-[#315c50] font-medium block">In Duty</span>
            </div>

            <div class="ere-panel p-4 sm:p-5 transition-all space-y-1">
                <span class="text-[11px] font-semibold text-sky-700 uppercase tracking-wider block">{{ __('staff.kpi_invited_staff') }}</span>
                <div class="text-2xl sm:text-3xl font-semibold tracking-tight text-[#1d1d1f] mt-0.5">
                    {{ number_format($kpis['invited_staff']) }}
                </div>
                <span class="text-[11px] text-sky-700 font-medium block">Awaiting Activation</span>
            </div>

            <div class="ere-panel p-4 sm:p-5 transition-all space-y-1">
                <span class="text-[11px] font-semibold text-amber-700 uppercase tracking-wider block">{{ __('staff.kpi_pending_invitations') }}</span>
                <div class="text-2xl sm:text-3xl font-semibold tracking-tight text-[#1d1d1f] mt-0.5">
                    {{ number_format($kpis['pending_invitations']) }}
                </div>
                <span class="text-[11px] text-amber-700 font-medium block">Tokens Active (24h)</span>
            </div>

            <div class="ere-panel p-4 sm:p-5 transition-all space-y-1">
                <span class="text-[11px] font-semibold text-orange-700 uppercase tracking-wider block">{{ __('staff.kpi_suspended_staff') }}</span>
                <div class="text-2xl sm:text-3xl font-semibold tracking-tight text-[#1d1d1f] mt-0.5">
                    {{ number_format($kpis['suspended_staff']) }}
                </div>
                <span class="text-[11px] text-orange-700 font-medium block">Access Blocked</span>
            </div>

            <div class="ere-panel p-4 sm:p-5 transition-all space-y-1">
                <span class="text-[11px] font-semibold text-rose-700 uppercase tracking-wider block">{{ __('staff.kpi_terminated_staff') }}</span>
                <div class="text-2xl sm:text-3xl font-semibold tracking-tight text-[#1d1d1f] mt-0.5">
                    {{ number_format($kpis['terminated_staff']) }}
                </div>
                <span class="text-[11px] text-rose-700 font-medium block">Offboarded</span>
            </div>
        </div>

        <!-- Filter & Search Toolbar -->
        <div class="ere-panel p-5 space-y-4">
            <form method="GET" action="{{ route('admin.staff.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
                <div class="lg:col-span-2 min-w-0">
                    <label class="block text-[11px] font-semibold text-[#6e6e73] uppercase tracking-wider mb-1.5">{{ __('Search') }}</label>
                    <div class="relative">
                        <input
                            type="text"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="{{ __('staff.search_placeholder') }}"
                            class="ere-input w-full pl-9 text-xs"
                        >
                        <span class="absolute left-3 top-2.5 text-[#6e6e73]">🔍</span>
                    </div>
                </div>

                <div class="min-w-0">
                    <label class="block text-[11px] font-semibold text-[#6e6e73] uppercase tracking-wider mb-1.5">{{ __('staff.department') }}</label>
                    <select
                        name="department"
                        class="ere-input w-full max-w-full min-w-0 truncate text-xs"
                    >
                        <option value="">{{ __('staff.all_departments') }}</option>
                        @foreach($departments as $dept)
                            <option value="{{ $dept }}" {{ request('department') === $dept ? 'selected' : '' }}>{{ $dept }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block text-[11px] font-semibold text-[#6e6e73] uppercase tracking-wider mb-1.5">{{ __('staff.role') }}</label>
                    <select
                        name="role_id"
                        class="ere-input w-full max-w-full min-w-0 truncate text-xs"
                    >
                        <option value="">{{ __('staff.all_roles') }}</option>
                        @foreach($roles as $r)
                            <option value="{{ $r->id }}" {{ (string) request('role_id') === (string) $r->id ? 'selected' : '' }}>{{ $r->name_en }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="min-w-0">
                    <label class="block text-[11px] font-semibold text-[#6e6e73] uppercase tracking-wider mb-1.5">{{ __('staff.status') }}</label>
                    <select
                        name="status"
                        class="ere-input w-full max-w-full min-w-0 truncate text-xs"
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
                        class="flex-1 py-2.5 px-4 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs transition"
                    >
                        {{ __('staff.filter') }}
                    </button>
                    @if(request()->hasAny(['search', 'department', 'role_id', 'status', 'company_id']))
                        <a
                            href="{{ route('admin.staff.index') }}"
                            class="px-3.5 py-2.5 rounded-full bg-[#f5f5f7] hover:bg-[#ece8df] text-[#1d1d1f] font-medium text-xs transition"
                            title="{{ __('staff.reset') }}"
                        >
                            ✕
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Staff Members Table -->
        <div class="ere-panel ere-table-shell overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs">
                    <thead class="bg-[#f5f5f7] text-[#6e6e73] font-semibold uppercase tracking-wider text-[10px] border-b border-[#e7e7ea]">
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
                    <tbody class="divide-y divide-[#e7e7ea] font-medium text-[#1d1d1f]">
                        @forelse($staffMembers as $staff)
                            <tr class="hover:bg-[#f5f5f7]/60 transition">
                                <!-- Employee identity & contact -->
                                <td class="px-5 py-4">
                                    <div class="flex items-center gap-3">
                                        <div class="h-9 w-9 rounded-full bg-[#1d1d1f] text-white flex items-center justify-center font-semibold text-xs shrink-0">
                                            {{ strtoupper(substr($staff->first_name, 0, 1) . substr($staff->last_name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="font-semibold text-[#1d1d1f]">{{ $staff->full_name }}</div>
                                            <div class="text-[11px] text-[#6e6e73] font-normal">{{ $staff->work_email }}</div>
                                            @if($staff->phone)
                                                <div class="text-[11px] text-[#6e6e73] font-mono">{{ $staff->phone }}</div>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <!-- Staff ID -->
                                <td class="px-5 py-4 font-mono font-semibold text-[#1d1d1f] text-[11px] whitespace-nowrap">
                                    {{ $staff->staff_id }}
                                </td>

                                <!-- Department & Role -->
                                <td class="px-5 py-4">
                                    <div class="font-semibold text-[#1d1d1f]">{{ $staff->department }}</div>
                                    <div class="mt-0.5 inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#f5f5f7] border border-[#e7e7ea] text-[10px] font-semibold text-[#1d1d1f]">
                                        <span>🛡️</span>
                                        <span>{{ $staff->role?->name_en ?? 'No role assigned' }}</span>
                                    </div>
                                    @if($staff->job_title && $staff->job_title !== $staff->role?->name_en)
                                        <div class="text-[10px] text-[#6e6e73] mt-0.5">{{ $staff->job_title }}</div>
                                    @endif
                                </td>

                                <!-- Scope -->
                                <td class="px-5 py-4 text-[11px] text-[#6e6e73]">
                                    @if($staff->company)
                                        <div class="font-semibold text-[#1d1d1f]">{{ $staff->company->trade_name ?: $staff->company->legal_name }}</div>
                                        <div class="text-[10px] text-[#6e6e73]">{{ $staff->branch?->name_en ?? 'All Branches' }}</div>
                                    @else
                                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full bg-[#dce8e2] text-[#315c50] text-[10px] font-semibold border border-[#315c50]/20">
                                            🌐 National Platform
                                        </span>
                                    @endif
                                </td>

                                <!-- Status Badge -->
                                <td class="px-5 py-4">
                                    @if($staff->isActive())
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#dce8e2] text-[#315c50] font-semibold text-[10px] border border-[#315c50]/20">
                                            <span class="h-1.5 w-1.5 rounded-full bg-[#315c50]"></span>
                                            {{ __('staff.status_active') }}
                                        </span>
                                    @elseif($staff->isPendingActivation())
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#ece8df] text-[#1d1d1f] font-semibold text-[10px] border border-[#e7e7ea]">
                                            <span class="h-1.5 w-1.5 rounded-full bg-[#1d1d1f]"></span>
                                            {{ __('staff.status_pending_activation') }}
                                        </span>
                                    @elseif($staff->isInvited())
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-sky-50 text-sky-700 font-semibold text-[10px] border border-sky-200">
                                            <span class="h-1.5 w-1.5 rounded-full bg-sky-500"></span>
                                            {{ __('staff.status_invited') }}
                                        </span>
                                    @elseif($staff->isSuspended())
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-amber-50 text-amber-700 font-semibold text-[10px] border border-amber-200">
                                            <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                            {{ __('staff.status_suspended') }}
                                        </span>
                                    @elseif($staff->isTerminated())
                                        <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full bg-[#f5f5f7] text-[#6e6e73] font-semibold text-[10px] border border-[#e7e7ea]">
                                            <span class="h-1.5 w-1.5 rounded-full bg-[#6e6e73]"></span>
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
                                            <span class="text-[#315c50] font-semibold">✓ Accepted</span>
                                            <div class="text-[10px] text-[#6e6e73]">{{ $latestInvite->accepted_at?->diffForHumans() }}</div>
                                        @elseif($latestInvite->isValid())
                                            <span class="text-sky-700 font-semibold">⏳ Pending (Expires {{ $latestInvite->expires_at->diffForHumans() }})</span>
                                        @elseif($latestInvite->isExpired())
                                            <span class="text-rose-600 font-semibold">⌛ Expired</span>
                                        @elseif($latestInvite->isRevoked())
                                            <span class="text-[#6e6e73] font-semibold">🚫 Revoked</span>
                                        @endif
                                    @else
                                        <span class="text-[#6e6e73]">No invite</span>
                                    @endif
                                </td>

                                <!-- Actions -->
                                <td class="px-5 py-4 text-right">
                                    <div class="inline-flex items-center gap-2">
                                        <a
                                            href="{{ route('admin.staff.show', $staff->id) }}"
                                            class="px-3.5 py-1.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-[11px] transition whitespace-nowrap"
                                        >
                                            {{ __('staff.view_details') }}
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="px-5 py-12 text-center text-[#6e6e73]">
                                    <div class="max-w-xs mx-auto space-y-2">
                                        <div class="text-3xl">👥</div>
                                        <div class="font-semibold text-sm text-[#1d1d1f]">{{ __('No staff members found') }}</div>
                                        <p class="text-xs text-[#6e6e73]">{{ __('No staff profiles match the active search or filters. Click Invite Staff Member above to onboard a team member.') }}</p>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            @if($staffMembers->hasPages())
                <div class="p-4 border-t border-[#e7e7ea] bg-[#f5f5f7]">
                    {{ $staffMembers->links() }}
                </div>
            @endif
        </div>

    </div>
</x-ere.dashboard-shell>
