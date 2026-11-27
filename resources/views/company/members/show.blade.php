<x-app-layout>
    <div
        class="min-h-screen bg-[#f5f5f7] py-8"
        x-data="{
            roleModalOpen: false,
            branchModalOpen: false,
            suspendModalOpen: false,
            reinstateModalOpen: false,
            revokeModalOpen: false
        }"
    >
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        {{-- Breadcrumb Navigation --}}
        <nav class="flex flex-wrap items-center text-xs sm:text-sm text-[#6e6e73] mb-6 gap-y-1">
            <a href="{{ route('dashboard') }}" class="hover:text-[#315c50] transition">Dashboard</a>
            <svg class="h-4 w-4 mx-2 text-[#6e6e73]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
            <a href="{{ route('company.members.index', $company->id) }}" class="hover:text-[#315c50] transition">{{ $company->legal_name }}</a>
            <svg class="h-4 w-4 mx-2 text-[#6e6e73]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7" />
            </svg>
            <span class="text-[#315c50] font-semibold">{{ $member->user->name }}</span>
        </nav>

        {{-- Alerts --}}
        @if(session('status'))
            <div class="mb-6 rounded-2xl bg-[#dce8e2] border border-[#315c50]/20 p-4">
                <div class="flex items-center">
                    <svg class="h-5 w-5 text-[#315c50] mr-3" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span class="text-sm font-medium text-[#315c50]">{{ session('status') }}</span>
                </div>
            </div>
        @endif

        @if($errors->any())
            <div class="mb-6 rounded-2xl bg-rose-50 border border-rose-200 p-4">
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

        {{-- Member Profile Summary Card --}}
        <div class="ere-panel p-6 sm:p-8 mb-8">
            <div class="sm:flex sm:items-center sm:justify-between gap-4">
                <div class="flex items-center gap-4 min-w-0">
                    <div class="h-16 w-16 rounded-2xl bg-[#1d1d1f] text-white font-semibold flex items-center justify-center text-2xl shadow-xs shrink-0">
                        {{ strtoupper(substr($member->user->name ?? 'U', 0, 1)) }}
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h1 class="text-2xl font-semibold text-[#1d1d1f] tracking-tight truncate">{{ $member->user->name }}</h1>
                            @if((int) $company->owner_user_id === (int) $member->user_id)
                                <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#ece8df] text-[#1d1d1f]">Company Owner</span>
                            @endif
                        </div>
                        <div class="mt-1 flex flex-wrap gap-x-4 gap-y-1 text-xs text-[#6e6e73]">
                            <span>Phone: <strong class="text-[#1d1d1f]">{{ $member->user->phone }}</strong></span>
                            <span>Email: <strong class="text-[#1d1d1f]">{{ $member->user->email ?? 'Not provided' }}</strong></span>
                            <span>Joined: @ethDate($member->created_at)</span>
                        </div>
                    </div>
                </div>

                <div class="mt-4 sm:mt-0 flex flex-wrap items-center gap-2 shrink-0">
                    @if($member->status === 'active')
                        <button
                            type="button"
                            @click="suspendModalOpen = true"
                            class="px-4 py-2 rounded-full border border-amber-300 text-amber-800 text-xs font-semibold bg-amber-50 hover:bg-amber-100 transition cursor-pointer"
                        >
                            Suspend access
                        </button>
                    @elseif($member->status === 'suspended')
                        <button
                            type="button"
                            @click="reinstateModalOpen = true"
                            class="px-4 py-2 rounded-full border border-[#315c50]/30 text-[#315c50] text-xs font-semibold bg-[#dce8e2] hover:bg-[#315c50] hover:text-white transition cursor-pointer"
                        >
                            Reinstate access
                        </button>
                    @endif

                    @if($member->status !== 'revoked' && (int) $company->owner_user_id !== (int) $member->user_id)
                        <button
                            type="button"
                            @click="revokeModalOpen = true"
                            class="px-4 py-2 rounded-full border border-rose-300 text-rose-800 text-xs font-semibold bg-rose-50 hover:bg-rose-100 transition cursor-pointer"
                        >
                            Revoke membership
                        </button>
                    @endif
                </div>
            </div>

            {{-- Role and Branch Meta Grid --}}
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6 pt-6 border-t border-[#e7e7ea]">
                <div class="bg-[#f5f5f7] rounded-2xl p-4 border border-[#e7e7ea]">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Company Role</span>
                        <button
                            type="button"
                            @click="roleModalOpen = true"
                            class="text-xs font-semibold text-[#315c50] hover:underline cursor-pointer"
                        >
                            Change role
                        </button>
                    </div>
                    <div class="mt-2 text-base font-semibold text-[#1d1d1f]">{{ $member->role->name_en ?? 'None' }}</div>
                    <div class="text-xs text-[#6e6e73] mt-0.5">{{ $member->role->name_am ?? '' }}</div>
                </div>

                <div class="bg-[#f5f5f7] rounded-2xl p-4 border border-[#e7e7ea]">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Branch Scope</span>
                        <button
                            type="button"
                            @click="branchModalOpen = true"
                            class="text-xs font-semibold text-[#315c50] hover:underline cursor-pointer"
                        >
                            Edit scope
                        </button>
                    </div>
                    <div class="mt-2 text-base font-semibold text-[#1d1d1f]">
                        @if($member->isCompanyWide())
                            Company-Wide (All Branches)
                        @else
                            {{ $member->primaryBranch->name_en ?? 'Branch Scope' }}
                        @endif
                    </div>
                    <div class="text-xs text-[#6e6e73] mt-0.5">
                        @if($member->branches->count() > 0)
                            Authorized for {{ $member->branches->count() }} specific branch(es)
                        @else
                            No secondary branch restrictions
                        @endif
                    </div>
                </div>

                <div class="bg-[#f5f5f7] rounded-2xl p-4 border border-[#e7e7ea]">
                    <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Membership Status</span>
                    <div class="mt-2 flex items-center gap-2">
                        @if($member->status === 'active')
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-[#dce8e2] text-[#315c50]">Active</span>
                            <span class="text-xs text-[#6e6e73]">Fully authorized</span>
                        @elseif($member->status === 'suspended')
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-amber-100 text-amber-800">Suspended</span>
                            <span class="text-xs text-[#6e6e73]">Since @ethDate($member->suspended_at)</span>
                        @else
                            <span class="px-2.5 py-1 rounded-full text-xs font-semibold bg-rose-100 text-rose-800">Revoked</span>
                            <span class="text-xs text-[#6e6e73]">Since @ethDate($member->revoked_at)</span>
                        @endif
                    </div>
                    @if($member->suspension_reason)
                        <div class="mt-1 text-xs text-amber-800 italic">"{{ $member->suspension_reason }}"</div>
                    @elseif($member->revocation_reason)
                        <div class="mt-1 text-xs text-rose-800 italic">"{{ $member->revocation_reason }}"</div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Effective Company Permissions Inspector --}}
        <div class="ere-panel overflow-hidden mb-8">
            <div class="px-6 py-5 border-b border-[#e7e7ea] bg-[#f5f5f7]">
                <h2 class="text-lg font-semibold text-[#1d1d1f]">Effective Company Permissions Inspector</h2>
                <p class="text-xs text-[#6e6e73] mt-0.5">
                    Live authorization matrix evaluating all catalog permissions for this user specifically inside <strong class="text-[#1d1d1f]">{{ $company->legal_name }}</strong>.
                </p>
            </div>

            <div class="divide-y divide-[#e7e7ea]">
                @foreach($effectivePermissions as $module => $perms)
                    <div class="p-6">
                        <div class="flex items-center gap-2 mb-3">
                            <h3 class="text-sm font-semibold text-[#1d1d1f] uppercase tracking-wider">{{ ucfirst($module) }} Module</h3>
                            <span class="text-xs text-[#6e6e73]">({{ $perms->count() }} permissions)</span>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                            @foreach($perms as $p)
                                <div class="p-3 rounded-2xl border {{ $p['is_effective'] ? 'border-[#315c50]/25 bg-[#dce8e2]/40' : 'border-[#e7e7ea] bg-[#f5f5f7]' }}">
                                    <div class="flex items-start justify-between gap-2">
                                        <div class="font-mono text-xs font-semibold {{ $p['is_effective'] ? 'text-[#315c50]' : 'text-[#6e6e73]' }} break-all">
                                            {{ $p['slug'] }}
                                        </div>
                                        @if($p['is_effective'])
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-bold bg-[#dce8e2] text-[#315c50] shrink-0">
                                                Granted
                                            </span>
                                        @else
                                            <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[10px] font-semibold bg-[#e7e7ea] text-[#6e6e73] shrink-0">
                                                Denied
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-[11px] text-[#6e6e73] mt-1">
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
                <div x-show="roleModalOpen" class="fixed inset-0 bg-[#1d1d1f]/60 backdrop-blur-xs transition-opacity" @click="roleModalOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
                <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full border border-[#e7e7ea]">
                    <form method="POST" action="{{ route('company.members.role.update', [$company->id, $member->id]) }}">
                        @csrf
                        @method('PUT')
                        <div class="bg-white px-6 pt-6 pb-4">
                            <h3 class="text-lg font-semibold text-[#1d1d1f] pb-2 border-b border-[#e7e7ea]">Update Company Role</h3>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label for="role_slug" class="block text-xs font-semibold text-[#1d1d1f]">New Role *</label>
                                    <select name="role_slug" id="role_slug" required class="ere-input mt-1 block w-full text-sm">
                                        @foreach($companyRoles as $r)
                                            <option value="{{ $r->slug }}" @selected(($member->role->slug ?? '') === $r->slug)>
                                                {{ $r->name_en }} ({{ $r->name_am }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label for="role_reason" class="block text-xs font-semibold text-[#1d1d1f]">Administrative Reason *</label>
                                    <textarea name="reason" id="role_reason" rows="3" required minlength="5" maxlength="1000" placeholder="State reason for role change..." class="ere-input mt-1 block w-full text-sm"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="bg-[#f5f5f7] px-6 py-4 flex justify-end gap-3 border-t border-[#e7e7ea]">
                            <button type="button" @click="roleModalOpen = false" class="px-4 py-2 border border-[#e7e7ea] rounded-full text-sm font-semibold text-[#1d1d1f] hover:bg-white transition cursor-pointer">Cancel</button>
                            <button type="submit" class="px-5 py-2 rounded-full text-sm font-semibold text-white bg-[#1d1d1f] hover:bg-[#315c50] transition cursor-pointer">Update role</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Change Branches Modal --}}
        <div x-show="branchModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="branchModalOpen" class="fixed inset-0 bg-[#1d1d1f]/60 backdrop-blur-xs transition-opacity" @click="branchModalOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
                <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full border border-[#e7e7ea]">
                    <form method="POST" action="{{ route('company.members.branches.update', [$company->id, $member->id]) }}">
                        @csrf
                        @method('PUT')
                        <div class="bg-white px-6 pt-6 pb-4">
                            <h3 class="text-lg font-semibold text-[#1d1d1f] pb-2 border-b border-[#e7e7ea]">Update Branch Scope</h3>
                            <div class="mt-4 space-y-4">
                                <div>
                                    <label for="primary_branch_id" class="block text-xs font-semibold text-[#1d1d1f]">Primary Branch</label>
                                    <select name="branch_id" id="primary_branch_id" class="ere-input mt-1 block w-full text-sm">
                                        <option value="">None (Company-Wide / Head Office)</option>
                                        @foreach($branches as $b)
                                            <option value="{{ $b->id }}" @selected($member->branch_id == $b->id)>
                                                {{ $b->name_en }} ({{ $b->branch_code }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">Additional Assigned Branches</label>
                                    <div class="space-y-1.5 max-h-40 overflow-y-auto border border-[#e7e7ea] rounded-2xl p-2.5 bg-[#f5f5f7]">
                                        @php $assignedBranchIds = $member->branches->pluck('id')->all(); @endphp
                                        @foreach($branches as $b)
                                            <label class="flex items-center gap-2 text-xs text-[#1d1d1f]">
                                                <input type="checkbox" name="branches[]" value="{{ $b->id }}" @checked(in_array($b->id, $assignedBranchIds, true)) class="rounded border-[#e7e7ea] text-[#315c50] focus:ring-[#315c50]">
                                                <span>{{ $b->name_en }} ({{ $b->branch_code }})</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                                <div>
                                    <label for="branch_reason" class="block text-xs font-semibold text-[#1d1d1f]">Administrative Reason *</label>
                                    <textarea name="reason" id="branch_reason" rows="3" required minlength="5" maxlength="1000" placeholder="State reason for branch scope update..." class="ere-input mt-1 block w-full text-sm"></textarea>
                                </div>
                            </div>
                        </div>
                        <div class="bg-[#f5f5f7] px-6 py-4 flex justify-end gap-3 border-t border-[#e7e7ea]">
                            <button type="button" @click="branchModalOpen = false" class="px-4 py-2 border border-[#e7e7ea] rounded-full text-sm font-semibold text-[#1d1d1f] hover:bg-white transition cursor-pointer">Cancel</button>
                            <button type="submit" class="px-5 py-2 rounded-full text-sm font-semibold text-white bg-[#1d1d1f] hover:bg-[#315c50] transition cursor-pointer">Save scope</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Suspend Modal --}}
        <div x-show="suspendModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="suspendModalOpen" class="fixed inset-0 bg-[#1d1d1f]/60 backdrop-blur-xs transition-opacity" @click="suspendModalOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
                <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full border border-[#e7e7ea]">
                    <form method="POST" action="{{ route('company.members.suspend', [$company->id, $member->id]) }}">
                        @csrf
                        <div class="bg-white px-6 pt-6 pb-4">
                            <h3 class="text-lg font-semibold text-amber-900 pb-2 border-b border-amber-100">Suspend Member Access</h3>
                            <p class="text-xs text-[#6e6e73] mt-2">
                                Suspending membership will immediately deny all company operations and branch resources for this user.
                            </p>
                            <div class="mt-4">
                                <label for="suspend_reason" class="block text-xs font-semibold text-[#1d1d1f]">Reason for Suspension *</label>
                                <textarea name="reason" id="suspend_reason" rows="3" required minlength="5" maxlength="1000" placeholder="State reason for suspension..." class="ere-input mt-1 block w-full text-sm"></textarea>
                            </div>
                        </div>
                        <div class="bg-[#f5f5f7] px-6 py-4 flex justify-end gap-3 border-t border-[#e7e7ea]">
                            <button type="button" @click="suspendModalOpen = false" class="px-4 py-2 border border-[#e7e7ea] rounded-full text-sm font-semibold text-[#1d1d1f] hover:bg-white transition cursor-pointer">Cancel</button>
                            <button type="submit" class="px-5 py-2 rounded-full text-sm font-semibold text-white bg-amber-600 hover:bg-amber-700 transition cursor-pointer">Confirm suspension</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Reinstate Modal --}}
        <div x-show="reinstateModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="reinstateModalOpen" class="fixed inset-0 bg-[#1d1d1f]/60 backdrop-blur-xs transition-opacity" @click="reinstateModalOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
                <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full border border-[#e7e7ea]">
                    <form method="POST" action="{{ route('company.members.reinstate', [$company->id, $member->id]) }}">
                        @csrf
                        <div class="bg-white px-6 pt-6 pb-4">
                            <h3 class="text-lg font-semibold text-[#315c50] pb-2 border-b border-[#e7e7ea]">Reinstate Member Access</h3>
                            <p class="text-xs text-[#6e6e73] mt-2">
                                Reinstating will restore active permissions and branch access according to the assigned role.
                            </p>
                            <div class="mt-4">
                                <label for="reinstate_reason" class="block text-xs font-semibold text-[#1d1d1f]">Reason for Reinstatement *</label>
                                <textarea name="reason" id="reinstate_reason" rows="3" required minlength="5" maxlength="1000" placeholder="State reason for reinstatement..." class="ere-input mt-1 block w-full text-sm"></textarea>
                            </div>
                        </div>
                        <div class="bg-[#f5f5f7] px-6 py-4 flex justify-end gap-3 border-t border-[#e7e7ea]">
                            <button type="button" @click="reinstateModalOpen = false" class="px-4 py-2 border border-[#e7e7ea] rounded-full text-sm font-semibold text-[#1d1d1f] hover:bg-white transition cursor-pointer">Cancel</button>
                            <button type="submit" class="px-5 py-2 rounded-full text-sm font-semibold text-white bg-[#1d1d1f] hover:bg-[#315c50] transition cursor-pointer">Reinstate access</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        {{-- Revoke Modal --}}
        <div x-show="revokeModalOpen" x-cloak class="fixed inset-0 z-50 overflow-y-auto" role="dialog" aria-modal="true">
            <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
                <div x-show="revokeModalOpen" class="fixed inset-0 bg-[#1d1d1f]/60 backdrop-blur-xs transition-opacity" @click="revokeModalOpen = false"></div>
                <span class="hidden sm:inline-block sm:align-middle sm:h-screen">&#8203;</span>
                <div class="inline-block align-bottom bg-white rounded-3xl text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-md sm:w-full border border-[#e7e7ea]">
                    <form method="POST" action="{{ route('company.members.destroy', [$company->id, $member->id]) }}">
                        @csrf
                        @method('DELETE')
                        <div class="bg-white px-6 pt-6 pb-4">
                            <h3 class="text-lg font-semibold text-rose-900 pb-2 border-b border-rose-100">Revoke Membership Permanently</h3>
                            <p class="text-xs text-rose-600 mt-2 font-medium">
                                Warning: Revoking membership will permanently strip all company roles and branch access from this user.
                            </p>
                            <div class="mt-4">
                                <label for="revoke_reason" class="block text-xs font-semibold text-[#1d1d1f]">Reason for Revocation *</label>
                                <textarea name="reason" id="revoke_reason" rows="3" required minlength="5" maxlength="1000" placeholder="State reason for permanent revocation..." class="ere-input mt-1 block w-full text-sm"></textarea>
                            </div>
                        </div>
                        <div class="bg-[#f5f5f7] px-6 py-4 flex justify-end gap-3 border-t border-[#e7e7ea]">
                            <button type="button" @click="revokeModalOpen = false" class="px-4 py-2 border border-[#e7e7ea] rounded-full text-sm font-semibold text-[#1d1d1f] hover:bg-white transition cursor-pointer">Cancel</button>
                            <button type="submit" class="px-5 py-2 rounded-full text-sm font-semibold text-white bg-rose-700 hover:bg-rose-800 transition cursor-pointer">Revoke permanently</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </div>
    </div>
</x-app-layout>

