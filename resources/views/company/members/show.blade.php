<x-app-layout>
    <div
        class="min-h-screen bg-[var(--bg)] py-8 sm:py-10"
        x-data="{
            roleModalOpen: false,
            branchModalOpen: false,
            suspendModalOpen: false,
            reinstateModalOpen: false,
            revokeModalOpen: false
        }"
    >
    <div class="wrap">
        {{-- Breadcrumb Navigation --}}
        <nav class="haven-breadcrumb mb-6" aria-label="Breadcrumb">
            <a href="{{ route('dashboard') }}">Dashboard</a>
            <span class="opacity-40">/</span>
            <a href="{{ route('company.members.index', $company->id) }}">{{ $company->legal_name }}</a>
            <span class="opacity-40">/</span>
            <span class="text-[var(--ink)] font-semibold">{{ $member->user->name }}</span>
        </nav>

        {{-- Alerts --}}
        @if(session('status'))
            <div class="mb-6 haven-card-muted bg-[var(--accent-soft)] border-[var(--accent)]/25 p-4 haven-fade">
                <div class="flex items-center gap-3">
                    <svg class="h-5 w-5 text-[var(--accent)] shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="text-sm font-medium text-[var(--accent)]">{{ session('status') }}</span>
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 haven-card-muted bg-rose-500/10 border-rose-500/25 p-4 haven-fade">
                <div class="flex items-start gap-3">
                    <svg class="h-5 w-5 text-rose-600 dark:text-rose-400 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
                    </svg>
                    <div>
                        <h3 class="text-sm font-semibold text-rose-800 dark:text-rose-200">Please correct the following errors:</h3>
                        <ul class="mt-2 list-disc list-inside text-sm text-rose-700 dark:text-rose-300">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            </div>
        @endif

        {{-- Member Profile Summary Card --}}
        <div class="haven-card haven-reveal p-6 sm:p-8 mb-8">
            <div class="sm:flex sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-4 min-w-0">
                    <div class="h-16 w-16 rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] border border-[var(--line)] font-semibold flex items-center justify-center text-2xl shrink-0">
                        {{ strtoupper(substr($member->user->name ?? 'U', 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2.5">
                            <h1 class="text-2xl sm:text-3xl font-bold text-[var(--ink)] tracking-tight truncate font-display">{{ $member->user->name }}</h1>
                            @if((int) $company->owner_user_id === (int) $member->user_id)
                                <span class="haven-pill-neutral">Company Owner</span>
                            @endif
                        </div>
                        <div class="mt-1.5 flex flex-wrap gap-x-4 gap-y-1 text-xs text-[var(--muted)]">
                            <span>Phone: <strong class="text-[var(--ink)]">{{ $member->user->phone }}</strong></span>
                            <span>Email: <strong class="text-[var(--ink)]">{{ $member->user->email ?? 'Not provided' }}</strong></span>
                            <span>Joined: @ethDate($member->created_at)</span>
                        </div>
                    </div>
                </div>

                <div class="mt-4 sm:mt-0 flex flex-wrap items-center gap-2 shrink-0">
                    @if($member->status === 'active')
                        <button
                            type="button"
                            @click="suspendModalOpen = true"
                            class="px-4 py-2 rounded-full border border-amber-500/30 text-amber-700 dark:text-amber-300 text-xs font-semibold bg-amber-500/10 hover:bg-amber-500/20 transition cursor-pointer haven-btn-press"
                        >
                            Suspend access
                        </button>
                    @elseif($member->status === 'suspended')
                        <button
                            type="button"
                            @click="reinstateModalOpen = true"
                            class="px-4 py-2 rounded-full border border-[var(--accent)]/30 text-[var(--accent)] text-xs font-semibold bg-[var(--accent-soft)] hover:bg-[var(--accent)] hover:text-white transition cursor-pointer haven-btn-press"
                        >
                            Reinstate access
                        </button>
                    @endif

                    @if($member->status !== 'revoked' && (int) $company->owner_user_id !== (int) $member->user_id)
                        <button
                            type="button"
                            @click="revokeModalOpen = true"
                            class="px-4 py-2 rounded-full border border-rose-500/30 text-rose-700 dark:text-rose-300 text-xs font-semibold bg-rose-500/10 hover:bg-rose-500/20 transition cursor-pointer haven-btn-press"
                        >
                            Revoke membership
                        </button>
                    @endif
                </div>
            </div>

            {{-- Role and Branch Meta Grid --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6 pt-6 border-t border-[var(--line)] haven-stagger">
                <div class="haven-card-muted p-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[var(--muted)]">Company Role</span>
                        <button
                            type="button"
                            @click="roleModalOpen = true"
                            class="text-xs font-semibold text-[var(--accent)] hover:underline cursor-pointer"
                        >
                            Change role
                        </button>
                    </div>
                    <div class="mt-2 text-base font-bold text-[var(--ink)]">{{ $member->role->name_en ?? 'None' }}</div>
                    <div class="text-xs text-[var(--muted)] mt-0.5">{{ $member->role->name_am ?? '' }}</div>
                </div>

                <div class="haven-card-muted p-4">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[var(--muted)]">Branch Scope</span>
                        <button
                            type="button"
                            @click="branchModalOpen = true"
                            class="text-xs font-semibold text-[var(--accent)] hover:underline cursor-pointer"
                        >
                            Edit scope
                        </button>
                    </div>
                    <div class="mt-2 text-base font-bold text-[var(--ink)]">
                        @if($member->isCompanyWide())
                            Company-Wide (All Branches)
                        @else
                            {{ $member->primaryBranch->name_en ?? 'Branch Scope' }}
                        @endif
                    </div>
                    <div class="text-xs text-[var(--muted)] mt-0.5">
                        @if($member->branches->count() > 0)
                            Authorized for {{ $member->branches->count() }} specific branch(es)
                        @else
                            No secondary branch restrictions
                        @endif
                    </div>
                </div>

                <div class="haven-card-muted p-4">
                    <span class="text-xs font-semibold text-[var(--muted)]">Membership Status</span>
                    <div class="mt-2 flex items-center gap-2">
                        @if($member->status === 'active')
                            <span class="haven-pill">Active</span>
                            <span class="text-xs text-[var(--muted)]">Fully authorized</span>
                        @elseif($member->status === 'suspended')
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-500/15 text-amber-700 dark:text-amber-300">Suspended</span>
                            <span class="text-xs text-[var(--muted)]">Since @ethDate($member->suspended_at)</span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-500/15 text-rose-700 dark:text-rose-300">Revoked</span>
                            <span class="text-xs text-[var(--muted)]">Since @ethDate($member->revoked_at)</span>
                        @endif
                    </div>
                    @if($member->suspension_reason)
                        <div class="mt-1.5 text-xs text-amber-700 dark:text-amber-300 italic">"{{ $member->suspension_reason }}"</div>
                    @elseif($member->revocation_reason)
                        <div class="mt-1.5 text-xs text-rose-700 dark:text-rose-300 italic">"{{ $member->revocation_reason }}"</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Effective Company Permissions Inspector --}}
        <div class="haven-card haven-reveal overflow-hidden mb-8">
            <div class="px-6 py-5 border-b border-white/10 bg-gradient-to-r from-[#091829] via-[#0e2238] to-[#173454] text-white">
                <h2 class="text-lg font-bold font-display">Effective Company Permissions Inspector</h2>
                <p class="text-xs text-white/70 mt-1">
                    Live authorization matrix evaluating all catalog permissions for this user specifically inside <strong class="text-white">{{ $company->legal_name }}</strong>.
                </p>
            </div>

            <div class="divide-y divide-[var(--line)]">
                @foreach($effectivePermissions as $module => $perms)
                    <div class="p-6">
                        <div class="flex items-center gap-2.5 mb-3.5">
                            <h3 class="text-sm font-bold text-[var(--ink)] tracking-wide">{{ ucfirst($module) }} Module</h3>
                            <span class="haven-pill-neutral text-[11px]">{{ $perms->count() }} permissions</span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3 haven-stagger">
                            @foreach($perms as $p)
                                <div class="p-3.5 rounded-2xl border transition {{ $p['is_effective'] ? 'border-[var(--accent)]/30 bg-[var(--accent-soft)]/35' : 'border-[var(--line)] bg-[var(--surface-2)]' }}">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="font-mono text-xs font-semibold {{ $p['is_effective'] ? 'text-[var(--accent)]' : 'text-[var(--muted)]' }} break-all">
                                            {{ $p['slug'] }}
                                        </div>
                                        @if($p['is_effective'])
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-[var(--accent-soft)] text-[var(--accent)] shrink-0">
                                                Granted
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[var(--surface)] border border-[var(--line)] text-[var(--muted)] shrink-0">
                                                Denied
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-[var(--muted)] mt-1.5">
                                        Source: {{ $p['source'] }}
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Change Role Modal --}}
        <div x-show="roleModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="roleModalOpen" class="fixed inset-0 bg-black/60 backdrop-blur-xs transition-opacity" @click="roleModalOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
                <div class="inline-block align-bottom haven-card haven-modal-in text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full">
                    <form method="POST" action="{{ route('company.members.role.update', [$company->id, $member->id]) }}">
                        @csrf
                        @method('PUT')
                        <div class="px-6 pt-6 pb-4">
                            <h3 class="text-lg font-bold text-[var(--ink)] font-display pb-2.5 border-b border-[var(--line)]">Update Company Role</h3>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label for="role_slug" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">New Role *</label>
                                    <select name="role_slug" id="role_slug" required class="haven-select text-sm">
                                        @foreach($companyRoles as $r)
                                            <option value="{{ $r->slug }}" @selected(($member->role->slug ?? '') === $r->slug)>
                                                {{ $r->name_en }} ({{ $r->name_am }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="role_reason" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Administrative Reason *</label>
                                    <textarea name="reason" id="role_reason" rows="3" required minlength="5" maxlength="1000" placeholder="State reason for role change..." class="haven-textarea text-sm"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="bg-[var(--surface-2)] px-6 py-4 flex justify-end gap-3 border-t border-[var(--line)]">
                            <button type="button" @click="roleModalOpen = false" class="btn haven-btn-press">Cancel</button>
                            <button type="submit" class="btn btn-primary haven-btn-press">Update role</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Change Branches Modal --}}
        <div x-show="branchModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="branchModalOpen" class="fixed inset-0 bg-black/60 backdrop-blur-xs transition-opacity" @click="branchModalOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
                <div class="inline-block align-bottom haven-card haven-modal-in text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full">
                    <form method="POST" action="{{ route('company.members.branches.update', [$company->id, $member->id]) }}">
                        @csrf
                        @method('PUT')
                        <div class="px-6 pt-6 pb-4">
                            <h3 class="text-lg font-bold text-[var(--ink)] font-display pb-2.5 border-b border-[var(--line)]">Update Branch Scope</h3>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label for="primary_branch_id" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Primary Branch</label>
                                    <select name="branch_id" id="primary_branch_id" class="haven-select text-sm">
                                        <option value="">None (Company-Wide / Head Office)</option>
                                        @foreach($branches as $b)
                                            <option value="{{ $b->id }}" @selected($member->branch_id == $b->id)>
                                                {{ $b->name_en }} ({{ $b->branch_code }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Additional Assigned Branches</label>
                                    <div class="space-y-2 max-h-40 overflow-y-auto border border-[var(--line)] rounded-2xl p-3 bg-[var(--surface-2)]">
                                        @php $assignedBranchIds = $member->branches->pluck('id')->all(); @endphp
                                        @foreach($branches as $b)
                                            <label class="flex items-center gap-2 text-xs text-[var(--ink)] cursor-pointer">
                                                <input type="checkbox" name="branches[]" value="{{ $b->id }}" @checked(in_array($b->id, $assignedBranchIds, true)) class="rounded border-[var(--line)] accent-[var(--accent)]">
                                                <span>{{ $b->name_en }} ({{ $b->branch_code }})</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                                <div>
                                    <label for="branch_reason" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Administrative Reason *</label>
                                    <textarea name="reason" id="branch_reason" rows="3" required minlength="5" maxlength="1000" placeholder="State reason for branch scope update..." class="haven-textarea text-sm"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="bg-[var(--surface-2)] px-6 py-4 flex justify-end gap-3 border-t border-[var(--line)]">
                            <button type="button" @click="branchModalOpen = false" class="btn haven-btn-press">Cancel</button>
                            <button type="submit" class="btn btn-primary haven-btn-press">Save scope</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Suspend Modal --}}
        <div x-show="suspendModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="suspendModalOpen" class="fixed inset-0 bg-black/60 backdrop-blur-xs transition-opacity" @click="suspendModalOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
                <div class="inline-block align-bottom haven-card haven-modal-in text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full">
                    <form method="POST" action="{{ route('company.members.suspend', [$company->id, $member->id]) }}">
                        @csrf
                        <div class="px-6 pt-6 pb-4">
                            <h3 class="text-lg font-bold text-amber-700 dark:text-amber-300 font-display pb-2.5 border-b border-[var(--line)]">Suspend Member Access</h3>
                            <p class="text-xs text-[var(--muted)] mt-2.5">
                                Suspending membership will immediately deny all company operations and branch resources for this user.
                            </p>
                            <div class="mt-4">
                                <label for="suspend_reason" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Reason for Suspension *</label>
                                <textarea name="reason" id="suspend_reason" rows="3" required minlength="5" maxlength="1000" placeholder="State reason for suspension..." class="haven-textarea text-sm"></textarea>
                            </div>
                        </div>
                        <div class="bg-[var(--surface-2)] px-6 py-4 flex justify-end gap-3 border-t border-[var(--line)]">
                            <button type="button" @click="suspendModalOpen = false" class="btn haven-btn-press">Cancel</button>
                            <button type="submit" class="px-5 py-2.5 rounded-full text-xs font-semibold text-white bg-amber-600 hover:bg-amber-700 transition cursor-pointer haven-btn-press">Confirm suspension</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Reinstate Modal --}}
        <div x-show="reinstateModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="reinstateModalOpen" class="fixed inset-0 bg-black/60 backdrop-blur-xs transition-opacity" @click="reinstateModalOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
                <div class="inline-block align-bottom haven-card haven-modal-in text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full">
                    <form method="POST" action="{{ route('company.members.reinstate', [$company->id, $member->id]) }}">
                        @csrf
                        <div class="px-6 pt-6 pb-4">
                            <h3 class="text-lg font-bold text-[var(--accent)] font-display pb-2.5 border-b border-[var(--line)]">Reinstate Member Access</h3>
                            <p class="text-xs text-[var(--muted)] mt-2.5">
                                Reinstating will restore active permissions and branch access according to the assigned role.
                            </p>
                            <div class="mt-4">
                                <label for="reinstate_reason" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Reason for Reinstatement *</label>
                                <textarea name="reason" id="reinstate_reason" rows="3" required minlength="5" maxlength="1000" placeholder="State reason for reinstatement..." class="haven-textarea text-sm"></textarea>
                            </div>
                        </div>
                        <div class="bg-[var(--surface-2)] px-6 py-4 flex justify-end gap-3 border-t border-[var(--line)]">
                            <button type="button" @click="reinstateModalOpen = false" class="btn haven-btn-press">Cancel</button>
                            <button type="submit" class="btn btn-primary haven-btn-press">Reinstate access</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Revoke Modal --}}
        <div x-show="revokeModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="revokeModalOpen" class="fixed inset-0 bg-black/60 backdrop-blur-xs transition-opacity" @click="revokeModalOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
                <div class="inline-block align-bottom haven-card haven-modal-in text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full">
                    <form method="POST" action="{{ route('company.members.destroy', [$company->id, $member->id]) }}">
                        @csrf
                        @method('DELETE')
                        <div class="px-6 pt-6 pb-4">
                            <h3 class="text-lg font-bold text-rose-700 dark:text-rose-300 font-display pb-2.5 border-b border-[var(--line)]">Revoke Membership Permanently</h3>
                            <p class="text-xs text-rose-600 dark:text-rose-400 mt-2.5 font-medium">
                                Warning: Revoking membership will permanently strip all company roles and branch access from this user.
                            </p>
                            <div class="mt-4">
                                <label for="revoke_reason" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Reason for Revocation *</label>
                                <textarea name="reason" id="revoke_reason" rows="3" required minlength="5" maxlength="1000" placeholder="State reason for permanent revocation..." class="haven-textarea text-sm"></textarea>
                            </div>
                        </div>
                        <div class="bg-[var(--surface-2)] px-6 py-4 flex justify-end gap-3 border-t border-[var(--line)]">
                            <button type="button" @click="revokeModalOpen = false" class="btn haven-btn-press">Cancel</button>
                            <button type="submit" class="px-5 py-2.5 rounded-full text-xs font-semibold text-white bg-rose-700 hover:bg-rose-800 transition cursor-pointer haven-btn-press">Revoke permanently</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
    </div>
</x-app-layout>

