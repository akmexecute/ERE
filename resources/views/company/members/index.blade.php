<x-ere.dashboard-shell
    :title="$company->legal_name . ' — ' . __('Staff & Members')"
    :subtitle="__('Manage organization personnel, company-scoped role assignments, and branch access scopes.')"
    activeWorkspace="company"
    activeNav="company_members"
    :company="$company"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => $company->legal_name],
        ['label' => __('Company Members')]
    ]"
>
    <x-slot:actions>
        <button
            type="button"
            @click="addModalOpen = true"
            class="btn btn-primary haven-btn-press inline-flex items-center text-xs cursor-pointer"
        >
            <span class="mr-1 text-sm font-bold leading-none">+</span>
            {{ __('Add Member') }}
        </button>
    </x-slot:actions>

    <div class="space-y-6" x-data="{ addModalOpen: false }">

        {{-- Alerts --}}
        @if(session('status'))
            <div class="haven-fade mt-6 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/25 p-4">
                <div class="flex items-center">
                    <svg class="h-5 w-5 text-[var(--accent)] mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="text-sm font-medium text-[var(--accent)]">{{ session('status') }}</span>
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="haven-fade mt-6 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 p-4">
                <div class="flex items-start">
                    <svg class="h-5 w-5 text-rose-600 dark:text-rose-400 mr-3 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <div>
                        <h3 class="text-sm font-semibold text-rose-900 dark:text-rose-200">Please correct the following errors:</h3>
                        <ul class="mt-2 list-disc list-inside text-sm text-rose-700 dark:text-rose-300">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        {{-- Metric Overview Cards --}}
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mt-6 haven-stagger">
            <div class="haven-card p-5">
                <div class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Total Members</div>
                <div class="mt-2 font-display text-3xl font-normal text-[var(--ink)] tabular-nums">{{ number_format($stats['total']) }}</div>
                <div class="mt-1 text-xs text-[var(--muted)]">Personnel assigned to this company</div>
            </div>

            <div class="haven-card bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173454]! border-white/10! text-white p-5">
                <div class="text-xs font-semibold text-[#ff8e66] uppercase tracking-wider">Active Members</div>
                <div class="mt-2 font-display text-3xl font-normal text-white tabular-nums">{{ number_format($stats['active']) }}</div>
                <div class="mt-1 text-xs text-white/70">Authorized for operations</div>
            </div>

            <div class="haven-card p-5">
                <div class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Suspended</div>
                <div class="mt-2 font-display text-3xl font-normal text-amber-600 dark:text-amber-400 tabular-nums">{{ number_format($stats['suspended']) }}</div>
                <div class="mt-1 text-xs text-[var(--muted)]">Access temporarily halted</div>
            </div>

            <div class="haven-card p-5">
                <div class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Active Branches</div>
                <div class="mt-2 font-display text-3xl font-normal text-[var(--ink)] tabular-nums">{{ number_format($branches->count()) }}</div>
                <div class="mt-1 text-xs text-[var(--muted)]">Regional &amp; city locations</div>
            </div>
        </div>

        {{-- Filter & Search Form --}}
        <div class="mt-6 haven-card p-5 haven-reveal">
            <form method="GET" action="{{ route('company.members.index', $company->id) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div>
                    <label for="search" class="block text-xs font-semibold text-[var(--muted)]">Search</label>
                    <input
                        type="text"
                        name="search"
                        id="search"
                        value="{{ request('search') }}"
                        placeholder="Name, phone, or email"
                        class="haven-input mt-1 block w-full text-sm"
                    >
                </div>

                <div>
                    <label for="role" class="block text-xs font-semibold text-[var(--muted)]">Role</label>
                    <select
                        name="role"
                        id="role"
                        class="haven-select mt-1 block w-full text-sm"
                    >
                        <option value="">All Roles</option>
                        @foreach($companyRoles as $r)
                            <option value="{{ $r->slug }}" @selected(request('role') === $r->slug)>{{ $r->name_en }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="branch" class="block text-xs font-semibold text-[var(--muted)]">Branch</label>
                    <select
                        name="branch"
                        id="branch"
                        class="haven-select mt-1 block w-full text-sm"
                    >
                        <option value="">All Branches</option>
                        @foreach($branches as $b)
                            <option value="{{ $b->id }}" @selected(request('branch') == $b->id)>
                                {{ $b->name_en }} ({{ $b->branch_code }})
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="status" class="block text-xs font-semibold text-[var(--muted)]">Status</label>
                    <select
                        name="status"
                        id="status"
                        class="haven-select mt-1 block w-full text-sm"
                    >
                        <option value="">All Statuses</option>
                        <option value="active" @selected(request('status') === 'active')>Active</option>
                        <option value="suspended" @selected(request('status') === 'suspended')>Suspended</option>
                        <option value="revoked" @selected(request('status') === 'revoked')>Revoked</option>
                    </select>
                </div>

                <div class="flex items-end gap-2">
                    <button
                        type="submit"
                        class="btn btn-primary haven-btn-press flex-1 text-sm cursor-pointer"
                    >
                        Filter
                    </button>
                    @if(request()->hasAny(['search', 'role', 'branch', 'status']))
                        <a
                            href="{{ route('company.members.index', $company->id) }}"
                            class="btn haven-btn-press text-sm"
                        >
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Members Table --}}
        <div class="mt-6 haven-table-wrap haven-reveal">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[var(--line)]">
                    <thead class="bg-[var(--surface-2)]">
                        <tr>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Member</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Company Role</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Branch Scope</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Status</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Assigned</th>
                            <th scope="col" class="px-6 py-3.5 text-right text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)] bg-[var(--surface)]">
                        @forelse($members as $m)
                            <tr class="hover:bg-[var(--surface-2)]/70 transition-colors">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="h-9 w-9 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] font-semibold flex items-center justify-center text-sm shrink-0">
                                            {{ strtoupper(substr($m->user->name ?? 'U', 0, 1)) }}
                                        </div>
                                        <div class="ml-3">
                                            <div class="text-sm font-semibold text-[var(--ink)] flex items-center gap-2">
                                                <span>{{ $m->user->name }}</span>
                                                @if((int) $company->owner_user_id === (int) $m->user_id)
                                                    <span class="haven-pill-neutral text-[10px]">Owner</span>
                                                @endif
                                            </div>
                                            <div class="text-xs text-[var(--muted)]">{{ $m->user->phone }} &bull; {{ $m->user->email ?? 'No email' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @php
                                        $roleSlug = $m->role->slug ?? 'none';
                                        $badgeClass = match($roleSlug) {
                                            'company_admin' => 'bg-purple-50 dark:bg-purple-950/30 text-purple-800 dark:text-purple-300 border-purple-200 dark:border-purple-800/50',
                                            'branch_manager' => 'bg-sky-50 dark:bg-sky-950/30 text-sky-800 dark:text-sky-300 border-sky-200 dark:border-sky-800/50',
                                            'company_agent' => 'bg-[var(--accent-soft)] text-[var(--accent)] border-[var(--accent)]/20',
                                            'company_accountant' => 'bg-amber-50 dark:bg-amber-950/30 text-amber-800 dark:text-amber-300 border-amber-200 dark:border-amber-800/50',
                                            'maintenance_staff' => 'bg-[var(--surface-2)] text-[var(--ink)] border-[var(--line)]',
                                            default => 'bg-[var(--surface-2)] text-[var(--ink)] border-[var(--line)]',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $badgeClass }}">
                                        {{ $m->role->name_en ?? 'Unassigned' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($m->isCompanyWide())
                                        <span class="haven-pill-neutral text-xs font-medium">
                                            Company-Wide (All Branches)
                                        </span>
                                    @else
                                        <div class="text-xs text-[var(--ink)] font-semibold">
                                            {{ $m->primaryBranch->name_en ?? 'Branch Scope' }}
                                        </div>
                                        @if($m->branches->count() > 1)
                                            <div class="text-[11px] text-[var(--muted)]">
                                                +{{ $m->branches->count() - 1 }} additional branch(es)
                                            </div>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($m->status === 'active')
                                        <span class="haven-pill text-xs">Active</span>
                                    @elseif($m->status === 'suspended')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300">Suspended</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300">Revoked</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-[var(--muted)]">
                                    @ethDate($m->created_at)
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <a
                                        href="{{ route('company.members.show', [$company->id, $m->id]) }}"
                                        class="px-3 py-1 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] hover:bg-[var(--accent)] hover:text-white text-xs font-semibold transition"
                                    >
                                        Inspect
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-[var(--muted)] text-sm">
                                    No company members found matching your filter criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($members->hasPages())
                <div class="px-6 py-4 border-t border-[var(--line)] bg-[var(--surface-2)]/40">
                    {{ $members->links() }}
                </div>
            @endif
        </div>

        {{-- Add Member Modal --}}
        <div
            x-show="addModalOpen"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto"
            aria-labelledby="modal-title"
            role="dialog"
            aria-modal="true"
        >
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div
                    x-show="addModalOpen"
                    x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="fixed inset-0 bg-black/60 backdrop-blur-xs transition-opacity"
                    @click="addModalOpen = false"
                ></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div
                    x-show="addModalOpen"
                    class="haven-modal-in haven-card inline-block align-bottom text-left overflow-hidden shadow-xl transform sm:my-8 sm:align-middle sm:max-w-lg sm:w-full"
                >
                    <form method="POST" action="{{ route('company.members.store', $company->id) }}">
                        @csrf
                        <div class="bg-[var(--surface)] px-6 pt-6 pb-4">
                            <div class="flex items-center justify-between pb-3 border-b border-[var(--line)]">
                                <h3 class="font-display text-lg font-normal text-[var(--ink)]" id="modal-title">Add Member to {{ $company->legal_name }}</h3>
                                <button type="button" @click="addModalOpen = false" class="text-[var(--muted)] hover:text-[var(--ink)] cursor-pointer">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>

                            <div class="mt-4 space-y-4">
                                <div>
                                    <label for="user_identifier" class="block text-xs font-semibold text-[var(--ink)]">User Phone, Email, or ID *</label>
                                    <input
                                        type="text"
                                        name="user_identifier"
                                        id="user_identifier"
                                        required
                                        placeholder="+2519... or user@example.com"
                                        class="haven-input mt-1 block w-full text-sm"
                                    >
                                    <p class="mt-1 text-xs text-[var(--muted)]">User must already have an active account on the platform.</p>
                                </div>

                                <div>
                                    <label for="role_slug" class="block text-xs font-semibold text-[var(--ink)]">Company Membership Role *</label>
                                    <select
                                        name="role_slug"
                                        id="role_slug"
                                        required
                                        class="haven-select mt-1 block w-full text-sm"
                                    >
                                        <option value="">Select a company role</option>
                                        @foreach($companyRoles as $r)
                                            <option value="{{ $r->slug }}">{{ $r->name_en }} ({{ $r->name_am }})</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="branch_id" class="block text-xs font-semibold text-[var(--ink)]">Primary Branch Scope (Optional)</label>
                                    <select
                                        name="branch_id"
                                        id="branch_id"
                                        class="haven-select mt-1 block w-full text-sm"
                                    >
                                        <option value="">None (Company-Wide / Head Office)</option>
                                        @foreach($branches as $b)
                                            <option value="{{ $b->id }}">{{ $b->name_en }} ({{ $b->branch_code }})</option>
                                        @endforeach
                                    </select>
                                    <p class="mt-1 text-xs text-[var(--muted)]">Leave blank for company-wide administrators or accountants.</p>
                                </div>

                                <div>
                                    <label for="reason" class="block text-xs font-semibold text-[var(--ink)]">Administrative Reason * (5-1000 characters)</label>
                                    <textarea
                                        name="reason"
                                        id="reason"
                                        rows="3"
                                        required
                                        minlength="5"
                                        maxlength="1000"
                                        placeholder="Document why this member is being added and what duties they will perform..."
                                        class="haven-textarea mt-1 block w-full text-sm"
                                    ></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="bg-[var(--surface-2)] px-6 py-4 flex items-center justify-end gap-3 border-t border-[var(--line)]">
                            <button
                                type="button"
                                @click="addModalOpen = false"
                                class="btn haven-btn-press text-sm cursor-pointer"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="btn btn-primary haven-btn-press text-sm cursor-pointer"
                            >
                                Add member
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
</x-ere.dashboard-shell>

