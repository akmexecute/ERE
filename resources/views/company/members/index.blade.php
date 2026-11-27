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
            class="inline-flex items-center px-4 py-2 rounded-full text-xs font-semibold text-white bg-[#1d1d1f] hover:bg-[#315c50] transition shadow-xs cursor-pointer"
        >
            <span class="mr-1 text-sm font-bold leading-none">+</span>
            {{ __('Add Member') }}
        </button>
    </x-slot:actions>

    <div class="space-y-6" x-data="{ addModalOpen: false }">

        {{-- Alerts --}}
        @if(session('status'))
            <div class="mt-6 rounded-2xl bg-[#dce8e2] border border-[#315c50]/20 p-4">
                <div class="flex items-center">
                    <svg class="h-5 w-5 text-[#315c50] mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="text-sm font-medium text-[#315c50]">{{ session('status') }}</span>
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="mt-6 rounded-2xl bg-rose-50 border border-rose-200 p-4">
                <div class="flex items-start">
                    <svg class="h-5 w-5 text-rose-600 mr-3 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <div>
                        <h3 class="text-sm font-semibold text-rose-900">Please correct the following errors:</h3>
                        <ul class="mt-2 list-disc list-inside text-sm text-rose-700">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        {{-- Metric Overview Cards --}}
        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4 mt-6">
            <div class="ere-panel overflow-hidden p-5">
                <div class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Total Members</div>
                <div class="mt-2 text-2xl font-semibold text-[#1d1d1f] tabular-nums">{{ number_format($stats['total']) }}</div>
                <div class="mt-1 text-xs text-[#6e6e73]">Personnel assigned to this company</div>
            </div>

            <div class="ere-panel overflow-hidden p-5">
                <div class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Active Members</div>
                <div class="mt-2 text-2xl font-semibold text-[#315c50] tabular-nums">{{ number_format($stats['active']) }}</div>
                <div class="mt-1 text-xs text-[#6e6e73]">Authorized for operations</div>
            </div>

            <div class="ere-panel overflow-hidden p-5">
                <div class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Suspended</div>
                <div class="mt-2 text-2xl font-semibold text-amber-700 tabular-nums">{{ number_format($stats['suspended']) }}</div>
                <div class="mt-1 text-xs text-[#6e6e73]">Access temporarily halted</div>
            </div>

            <div class="ere-panel overflow-hidden p-5">
                <div class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Active Branches</div>
                <div class="mt-2 text-2xl font-semibold text-[#1d1d1f] tabular-nums">{{ number_format($branches->count()) }}</div>
                <div class="mt-1 text-xs text-[#6e6e73]">Regional &amp; city locations</div>
            </div>
        </div>

        {{-- Filter & Search Form --}}
        <div class="mt-6 ere-panel p-5">
            <form method="GET" action="{{ route('company.members.index', $company->id) }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3">
                <div>
                    <label for="search" class="block text-xs font-semibold text-[#6e6e73]">Search</label>
                    <input
                        type="text"
                        name="search"
                        id="search"
                        value="{{ request('search') }}"
                        placeholder="Name, phone, or email"
                        class="ere-input mt-1 block w-full text-sm"
                    >
                </div>

                <div>
                    <label for="role" class="block text-xs font-semibold text-[#6e6e73]">Role</label>
                    <select
                        name="role"
                        id="role"
                        class="ere-input mt-1 block w-full text-sm"
                    >
                        <option value="">All Roles</option>
                        @foreach($companyRoles as $r)
                            <option value="{{ $r->slug }}" @selected(request('role') === $r->slug)>{{ $r->name_en }}</option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label for="branch" class="block text-xs font-semibold text-[#6e6e73]">Branch</label>
                    <select
                        name="branch"
                        id="branch"
                        class="ere-input mt-1 block w-full text-sm"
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
                    <label for="status" class="block text-xs font-semibold text-[#6e6e73]">Status</label>
                    <select
                        name="status"
                        id="status"
                        class="ere-input mt-1 block w-full text-sm"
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
                        class="flex-1 px-4 py-2.5 bg-[#1d1d1f] text-white text-sm font-semibold rounded-full hover:bg-[#315c50] transition cursor-pointer"
                    >
                        Filter
                    </button>
                    @if(request()->hasAny(['search', 'role', 'branch', 'status']))
                        <a
                            href="{{ route('company.members.index', $company->id) }}"
                            class="px-4 py-2.5 bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f] text-sm font-semibold rounded-full hover:bg-[#e7e7ea] transition"
                        >
                            Clear
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Members Table --}}
        <div class="mt-6 ere-table-shell">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-[#e7e7ea]">
                    <thead class="bg-[#f5f5f7]">
                        <tr>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Member</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Company Role</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Branch Scope</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Status</th>
                            <th scope="col" class="px-6 py-3.5 text-left text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Assigned</th>
                            <th scope="col" class="px-6 py-3.5 text-right text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Actions</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e7e7ea] bg-white">
                        @forelse($members as $m)
                            <tr class="hover:bg-[#f5f5f7]/60 transition">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center">
                                        <div class="h-9 w-9 rounded-full bg-[#dce8e2] text-[#315c50] font-semibold flex items-center justify-center text-sm shrink-0">
                                            {{ strtoupper(substr($m->user->name ?? 'U', 0, 1)) }}
                                        </div>
                                        <div class="ml-3">
                                            <div class="text-sm font-semibold text-[#1d1d1f] flex items-center gap-2">
                                                <span>{{ $m->user->name }}</span>
                                                @if((int) $company->owner_user_id === (int) $m->user_id)
                                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#ece8df] text-[#1d1d1f]">Owner</span>
                                                @endif
                                            </div>
                                            <div class="text-xs text-[#6e6e73]">{{ $m->user->phone }} &bull; {{ $m->user->email ?? 'No email' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @php
                                        $roleSlug = $m->role->slug ?? 'none';
                                        $badgeClass = match($roleSlug) {
                                            'company_admin' => 'bg-purple-50 text-purple-800 border-purple-200',
                                            'branch_manager' => 'bg-sky-50 text-sky-800 border-sky-200',
                                            'company_agent' => 'bg-[#dce8e2] text-[#315c50] border-[#315c50]/20',
                                            'company_accountant' => 'bg-amber-50 text-amber-800 border-amber-200',
                                            'maintenance_staff' => 'bg-[#ece8df] text-[#1d1d1f] border-[#e7e7ea]',
                                            default => 'bg-[#f5f5f7] text-[#1d1d1f] border-[#e7e7ea]',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $badgeClass }}">
                                        {{ $m->role->name_en ?? 'Unassigned' }}
                                    </span>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($m->isCompanyWide())
                                        <span class="inline-flex items-center text-xs font-medium text-[#1d1d1f] bg-[#f5f5f7] border border-[#e7e7ea] px-2.5 py-0.5 rounded-full">
                                            Company-Wide (All Branches)
                                        </span>
                                    @else
                                        <div class="text-xs text-[#1d1d1f] font-semibold">
                                            {{ $m->primaryBranch->name_en ?? 'Branch Scope' }}
                                        </div>
                                        @if($m->branches->count() > 1)
                                            <div class="text-[11px] text-[#6e6e73]">
                                                +{{ $m->branches->count() - 1 }} additional branch(es)
                                            </div>
                                        @endif
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap">
                                    @if($m->status === 'active')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#dce8e2] text-[#315c50]">Active</span>
                                    @elseif($m->status === 'suspended')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">Suspended</span>
                                    @else
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">Revoked</span>
                                    @endif
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-xs text-[#6e6e73]">
                                    @ethDate($m->created_at)
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                    <a
                                        href="{{ route('company.members.show', [$company->id, $m->id]) }}"
                                        class="px-3 py-1 rounded-full bg-[#dce8e2] text-[#315c50] hover:bg-[#315c50] hover:text-white text-xs font-semibold transition"
                                    >
                                        Inspect
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-6 py-12 text-center text-[#6e6e73] text-sm">
                                    No company members found matching your filter criteria.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($members->hasPages())
                <div class="px-6 py-4 border-t border-[#e7e7ea]">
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
                    class="fixed inset-0 bg-[#1d1d1f]/60 backdrop-blur-xs transition-opacity"
                    @click="addModalOpen = false"
                ></div>

                <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

                <div
                    x-show="addModalOpen"
                    x-transition:enter="ease-out duration-300"
                    x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-200"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
                    class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-lg sm:w-full border border-[#e7e7ea]"
                >
                    <form method="POST" action="{{ route('company.members.store', $company->id) }}">
                        @csrf
                        <div class="bg-white px-6 pt-6 pb-4">
                            <div class="flex items-center justify-between pb-3 border-b border-[#e7e7ea]">
                                <h3 class="text-lg font-semibold text-[#1d1d1f]" id="modal-title">Add Member to {{ $company->legal_name }}</h3>
                                <button type="button" @click="addModalOpen = false" class="text-[#6e6e73] hover:text-[#1d1d1f]">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                                    </svg>
                                </button>
                            </div>

                            <div class="mt-4 space-y-4">
                                <div>
                                    <label for="user_identifier" class="block text-xs font-semibold text-[#1d1d1f]">User Phone, Email, or ID *</label>
                                    <input
                                        type="text"
                                        name="user_identifier"
                                        id="user_identifier"
                                        required
                                        placeholder="+2519... or user@example.com"
                                        class="ere-input mt-1 block w-full text-sm"
                                    >
                                    <p class="mt-1 text-xs text-[#6e6e73]">User must already have an active account on the platform.</p>
                                </div>

                                <div>
                                    <label for="role_slug" class="block text-xs font-semibold text-[#1d1d1f]">Company Membership Role *</label>
                                    <select
                                        name="role_slug"
                                        id="role_slug"
                                        required
                                        class="ere-input mt-1 block w-full text-sm"
                                    >
                                        <option value="">Select a company role</option>
                                        @foreach($companyRoles as $r)
                                            <option value="{{ $r->slug }}">{{ $r->name_en }} ({{ $r->name_am }})</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="branch_id" class="block text-xs font-semibold text-[#1d1d1f]">Primary Branch Scope (Optional)</label>
                                    <select
                                        name="branch_id"
                                        id="branch_id"
                                        class="ere-input mt-1 block w-full text-sm"
                                    >
                                        <option value="">None (Company-Wide / Head Office)</option>
                                        @foreach($branches as $b)
                                            <option value="{{ $b->id }}">{{ $b->name_en }} ({{ $b->branch_code }})</option>
                                        @endforeach
                                    </select>
                                    <p class="mt-1 text-xs text-[#6e6e73]">Leave blank for company-wide administrators or accountants.</p>
                                </div>

                                <div>
                                    <label for="reason" class="block text-xs font-semibold text-[#1d1d1f]">Administrative Reason * (5-1000 characters)</label>
                                    <textarea
                                        name="reason"
                                        id="reason"
                                        rows="3"
                                        required
                                        minlength="5"
                                        maxlength="1000"
                                        placeholder="Document why this member is being added and what duties they will perform..."
                                        class="ere-input mt-1 block w-full text-sm"
                                    ></textarea>
                                </div>
                            </div>
                        </div>

                        <div class="bg-[#f5f5f7] px-6 py-4 flex items-center justify-end gap-3 border-t border-[#e7e7ea]">
                            <button
                                type="button"
                                @click="addModalOpen = false"
                                class="px-5 py-2 border border-[#e7e7ea] rounded-full text-sm font-semibold text-[#1d1d1f] hover:bg-white transition cursor-pointer"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="px-5 py-2 border border-transparent rounded-full shadow-xs text-sm font-semibold text-white bg-[#1d1d1f] hover:bg-[#315c50] transition cursor-pointer"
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

