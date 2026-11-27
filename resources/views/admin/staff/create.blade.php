<x-ere.dashboard-shell
    :title="__('staff.invite_staff')"
    :subtitle="__('staff.invite_staff_description')"
    activeWorkspace="admin"
    activeNav="admin_staff"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => __('staff.staff_management'), 'url' => route('admin.staff.index')],
        ['label' => __('staff.invite_staff')]
    ]"
>
    <div class="max-w-4xl mx-auto space-y-6" x-data="{
        confirmModal: false,
        firstName: '{{ old('first_name') }}',
        middleName: '{{ old('middle_name') }}',
        lastName: '{{ old('last_name') }}',
        workEmail: '{{ old('work_email') }}',
        phone: '{{ old('phone') }}',
        department: '{{ old('department', 'Verification') }}',
        jobTitle: '{{ old('job_title') }}',
        roleId: '{{ old('role_id', $roles->first()?->id) }}',
        companyId: '{{ old('company_id') }}',
        branchId: '{{ old('branch_id') }}',
        staffId: '{{ old('staff_id') }}',
        provisionMethod: '{{ old('provision_method', 'temporary_password') }}',
        rolesData: {{ json_encode($roles->mapWithKeys(fn($r) => [$r->id => ['name' => $r->name_en, 'slug' => $r->slug, 'is_staff' => (bool)$r->is_staff_role, 'is_company' => (bool)$r->is_company_role]])) }},
        get selectedRoleName() {
            return this.rolesData[this.roleId]?.name || 'Select a role';
        },
        get fullName() {
            return [this.firstName, this.middleName, this.lastName].filter(Boolean).join(' ');
        }
    }">

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                <div class="font-semibold flex items-center gap-1.5">
                    <span>⚠️</span>
                    <span>{{ __('Please correct the following errors:') }}</span>
                </div>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.staff.store') }}" id="staffInviteForm" class="space-y-6">
            @csrf

            <!-- Section 1: Personal Identity -->
            <div class="ere-panel p-6 sm:p-7 space-y-5">
                <div class="border-b border-[#e7e7ea] pb-3.5">
                    <h3 class="text-sm font-semibold tracking-tight text-[#1d1d1f] flex items-center gap-2">
                        <span>👤</span>
                        <span>{{ __('staff.personal_info') }}</span>
                    </h3>
                    <p class="text-xs text-[#6e6e73] mt-0.5">Basic identity details required to establish the employment record.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('staff.first_name') }} <span class="text-rose-500">*</span></label>
                        <input
                            type="text"
                            name="first_name"
                            x-model="firstName"
                            required
                            placeholder="Abebe"
                            class="ere-input w-full text-xs"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('staff.middle_name') }}</label>
                        <input
                            type="text"
                            name="middle_name"
                            x-model="middleName"
                            placeholder="Kebede"
                            class="ere-input w-full text-xs"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('staff.last_name') }} <span class="text-rose-500">*</span></label>
                        <input
                            type="text"
                            name="last_name"
                            x-model="lastName"
                            required
                            placeholder="Tadesse"
                            class="ere-input w-full text-xs"
                        >
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('staff.work_email') }} <span class="text-rose-500">*</span></label>
                        <input
                            type="email"
                            name="work_email"
                            x-model="workEmail"
                            required
                            placeholder="employee@ethioclick.et"
                            class="ere-input w-full text-xs"
                        >
                        <span class="text-[11px] text-[#6e6e73] mt-1 block">The cryptographically secure 24-hour invitation link will be dispatched here.</span>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('staff.phone') }}</label>
                        <input
                            type="text"
                            name="phone"
                            x-model="phone"
                            placeholder="0911223344 or +251911223344"
                            class="ere-input w-full text-xs"
                        >
                        <span class="text-[11px] text-[#6e6e73] mt-1 block">Ethiopian mobile number normalized to E.164 standard.</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('staff.staff_id') }} (Optional)</label>
                    <input
                        type="text"
                        name="staff_id"
                        x-model="staffId"
                        placeholder="Leave blank to auto-generate (e.g. STF-2026-0005)"
                        class="ere-input w-full sm:w-1/2 text-xs font-mono"
                    >
                </div>
            </div>

            <!-- Section 2: Department & Canonical RBAC Role -->
            <div class="ere-panel p-6 sm:p-7 space-y-5">
                <div class="border-b border-[#e7e7ea] pb-3.5">
                    <h3 class="text-sm font-semibold tracking-tight text-[#1d1d1f] flex items-center gap-2">
                        <span>🛡️</span>
                        <span>{{ __('staff.department') }} & {{ __('staff.role') }}</span>
                    </h3>
                    <p class="text-xs text-[#6e6e73] mt-0.5">Departments organize internal teams; canonical RBAC roles dictate cryptographic permissions.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('staff.department') }} <span class="text-rose-500">*</span></label>
                        <select
                            name="department"
                            x-model="department"
                            required
                            class="ere-input w-full max-w-full min-w-0 truncate text-xs"
                        >
                            @foreach($departments as $dept)
                                <option value="{{ $dept }}">{{ $dept }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('staff.role') }} <span class="text-rose-500">*</span></label>
                        <select
                            name="role_id"
                            x-model="roleId"
                            required
                            class="ere-input w-full max-w-full min-w-0 truncate text-xs"
                        >
                            @foreach($roles as $r)
                                <option value="{{ $r->id }}">{{ $r->name_en }} ({{ $r->slug }})</option>
                            @endforeach
                        </select>
                        <span class="text-[11px] text-[#6e6e73] mt-1 block">Privilege escalation protection active: Only Super Admins may invite platform administrative roles.</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('staff.job_title') }}</label>
                    <input
                        type="text"
                        name="job_title"
                        x-model="jobTitle"
                        placeholder="e.g. Senior Verification Officer"
                        class="ere-input w-full sm:w-1/2 text-xs"
                    >
                </div>
            </div>

            <!-- Section 3: Organizational Scope -->
            <div class="ere-panel p-6 sm:p-7 space-y-5">
                <div class="border-b border-[#e7e7ea] pb-3.5">
                    <h3 class="text-sm font-semibold tracking-tight text-[#1d1d1f] flex items-center gap-2">
                        <span>🏢</span>
                        <span>{{ __('staff.scope') }}</span>
                    </h3>
                    <p class="text-xs text-[#6e6e73] mt-0.5">Restrict staff authority to a specific company or branch, or leave empty for national platform scope.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('staff.company_scope') }}</label>
                        <select
                            name="company_id"
                            x-model="companyId"
                            class="ere-input w-full max-w-full min-w-0 truncate text-xs"
                        >
                            <option value="">{{ __('staff.platform_wide') }}</option>
                            @foreach($companies as $comp)
                                <option value="{{ $comp->id }}">{{ $comp->trade_name ?: $comp->legal_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('staff.branch_scope') }}</label>
                        <select
                            name="branch_id"
                            x-model="branchId"
                            class="ere-input w-full max-w-full min-w-0 truncate text-xs"
                        >
                            <option value="">All Branches / Main Office</option>
                            @foreach($branches as $b)
                                <option value="{{ $b->id }}">{{ $b->name_en }} ({{ $b->company?->legal_name }})</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <!-- Section 4: Provisioning Method -->
            <div class="ere-panel p-6 sm:p-7 space-y-5">
                <div class="border-b border-[#e7e7ea] pb-3.5">
                    <h3 class="text-sm font-semibold tracking-tight text-[#1d1d1f] flex items-center gap-2">
                        <span>🔑</span>
                        <span>{{ __('staff.provision_method') }}</span>
                    </h3>
                    <p class="text-xs text-[#6e6e73] mt-0.5">Select how initial credentials will be provisioned and delivered to the employee.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Option 1: Temporary Password Handover -->
                    <label
                        class="relative rounded-2xl p-5 border-2 cursor-pointer transition flex flex-col justify-between"
                        :class="provisionMethod === 'temporary_password' ? 'border-[#315c50] bg-[#dce8e2]/35' : 'border-[#e7e7ea] bg-[#f5f5f7] hover:border-[#1d1d1f]/20'"
                    >
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <input
                                        type="radio"
                                        name="provision_method"
                                        value="temporary_password"
                                        x-model="provisionMethod"
                                        class="h-4 w-4 accent-[#315c50] focus:ring-[#315c50]"
                                    >
                                    <span class="text-xs font-semibold text-[#1d1d1f]">{{ __('staff.method_temporary_password') }}</span>
                                </div>
                                <span class="px-2.5 py-0.5 rounded-full bg-[#dce8e2] text-[#315c50] font-semibold text-[10px]">Recommended</span>
                            </div>
                            <p class="text-[11px] text-[#6e6e73] pl-6 leading-relaxed">
                                ERE automatically generates a cryptographically secure 16-character temporary password displayed <strong>once</strong> to you after creation for in-person or direct operational handover.
                            </p>
                            <ul class="text-[10px] text-[#6e6e73] pl-6 list-disc space-y-1">
                                <li>Valid for 24 hours</li>
                                <li>Mandatory password change enforced on first login</li>
                                <li>Administrators never view or pick permanent passwords</li>
                            </ul>
                        </div>
                    </label>

                    <!-- Option 2: Email Self-Service Invitation -->
                    <label
                        class="relative rounded-2xl p-5 border-2 cursor-pointer transition flex flex-col justify-between"
                        :class="provisionMethod === 'invitation' ? 'border-[#315c50] bg-[#dce8e2]/35' : 'border-[#e7e7ea] bg-[#f5f5f7] hover:border-[#1d1d1f]/20'"
                    >
                        <div class="space-y-2">
                            <div class="flex items-center gap-2">
                                <input
                                    type="radio"
                                    name="provision_method"
                                    value="invitation"
                                    x-model="provisionMethod"
                                    class="h-4 w-4 accent-[#315c50] focus:ring-[#315c50]"
                                >
                                <span class="text-xs font-semibold text-[#1d1d1f]">{{ __('staff.method_invitation') }}</span>
                            </div>
                            <p class="text-[11px] text-[#6e6e73] pl-6 leading-relaxed">
                                Dispatches an email with a cryptographically hashed, single-use activation link where the employee creates their own password.
                            </p>
                            <ul class="text-[10px] text-[#6e6e73] pl-6 list-disc space-y-1">
                                <li>Valid for 24 hours</li>
                                <li>Requires active employee email inbox access</li>
                                <li>Token invalidates immediately upon redemption</li>
                            </ul>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Security Assurance Callout -->
            <div class="p-5 rounded-2xl bg-[#ece8df] border border-[#e7e7ea] text-xs text-[#6e6e73] flex items-start gap-3.5">
                <span class="text-2xl shrink-0">🔐</span>
                <div class="space-y-1">
                    <strong class="text-[#1d1d1f] block font-semibold">Fintech-Grade Password Protection:</strong>
                    <span>Administrators manage staff access, but <strong>never</strong> know, choose, or view an employee's permanent password. When using direct handover, ERE generates a temporary password displayed once, and the employee must set their permanent password on first sign-in.</span>
                </div>
            </div>

            <!-- Actions Bar -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <a
                    href="{{ route('admin.staff.index') }}"
                    class="px-5 py-2.5 rounded-full bg-white border border-[#e7e7ea] text-[#1d1d1f] hover:bg-[#f5f5f7] font-medium text-xs transition"
                >
                    Cancel
                </a>

                <button
                    type="button"
                    @click="confirmModal = true"
                    class="px-6 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs flex items-center gap-2 transition"
                >
                    <span x-text="provisionMethod === 'temporary_password' ? '🔑' : '✉️'"></span>
                    <span x-text="provisionMethod === 'temporary_password' ? 'Review & Provision Account' : 'Review & Send Invitation'"></span>
                </button>
            </div>

            <!-- Section 5.4 Mandatory Confirmation Summary Modal -->
            <div
                x-show="confirmModal"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-[#1d1d1f]/60 backdrop-blur-xs"
                x-transition
            >
                <div
                    @click.away="confirmModal = false"
                    class="bg-white rounded-3xl max-w-lg w-full p-6 sm:p-7 shadow-2xl border border-[#e7e7ea] space-y-5"
                >
                    <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3.5">
                        <div class="flex items-center gap-2">
                            <span class="text-xl">📋</span>
                            <h4 class="text-sm font-semibold tracking-tight text-[#1d1d1f]" x-text="provisionMethod === 'temporary_password' ? 'Confirm Staff Account Provisioning' : 'Confirm Staff Invitation'"></h4>
                        </div>
                        <button type="button" @click="confirmModal = false" class="text-[#6e6e73] hover:text-[#1d1d1f] font-semibold text-sm">✕</button>
                    </div>

                    <div class="space-y-2.5 text-xs">
                        <div class="flex justify-between gap-3 py-1.5 border-b border-[#e7e7ea]">
                            <span class="text-[#6e6e73]">Employee:</span>
                            <span class="font-semibold text-[#1d1d1f] text-right" x-text="fullName || 'Not provided'"></span>
                        </div>
                        <div class="flex justify-between gap-3 py-1.5 border-b border-[#e7e7ea]">
                            <span class="text-[#6e6e73]">Work Email:</span>
                            <span class="font-semibold text-[#1d1d1f] text-right break-all" x-text="workEmail || 'Not provided'"></span>
                        </div>
                        <div class="flex justify-between gap-3 py-1.5 border-b border-[#e7e7ea]">
                            <span class="text-[#6e6e73]">Department:</span>
                            <span class="font-semibold text-[#1d1d1f]" x-text="department"></span>
                        </div>
                        <div class="flex justify-between gap-3 py-1.5 border-b border-[#e7e7ea]">
                            <span class="text-[#6e6e73]">Assigned Role:</span>
                            <span class="font-semibold text-[#315c50]" x-text="selectedRoleName"></span>
                        </div>
                        <div class="flex justify-between gap-3 py-1.5 border-b border-[#e7e7ea]">
                            <span class="text-[#6e6e73]">Provision Method:</span>
                            <span class="font-semibold text-[#1d1d1f] text-right" x-text="provisionMethod === 'temporary_password' ? 'Direct Temporary Password Handover' : 'Email Invitation Link'"></span>
                        </div>
                        <div class="flex justify-between gap-3 py-1.5 border-b border-[#e7e7ea]">
                            <span class="text-[#6e6e73]">Credential Validity:</span>
                            <span class="font-semibold text-right" :class="provisionMethod === 'temporary_password' ? 'text-amber-700' : 'text-[#1d1d1f]'" x-text="provisionMethod === 'temporary_password' ? '24 Hours (Mandatory 1st-login password change)' : '24 Hours (Single Use Token)'"></span>
                        </div>
                        <div class="flex justify-between gap-3 py-1.5">
                            <span class="text-[#6e6e73]">Provisioned By:</span>
                            <span class="font-semibold text-[#1d1d1f] text-right">{{ auth()->user()->name }} ({{ auth()->user()->roles->pluck('name_en')->first() }})</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2.5 pt-3 border-t border-[#e7e7ea]">
                        <button
                            type="button"
                            @click="confirmModal = false"
                            class="px-4 py-2 rounded-full bg-[#f5f5f7] hover:bg-[#ece8df] text-[#1d1d1f] font-medium text-xs transition"
                        >
                            Back & Edit
                        </button>
                        <button
                            type="submit"
                            class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold text-xs flex items-center gap-1.5 transition"
                        >
                            <span>✓</span>
                            <span x-text="provisionMethod === 'temporary_password' ? 'Confirm & Generate Credentials' : 'Confirm & Dispatch Invitation'"></span>
                        </button>
                    </div>
                </div>
            </div>

        </form>

    </div>
</x-ere.dashboard-shell>
