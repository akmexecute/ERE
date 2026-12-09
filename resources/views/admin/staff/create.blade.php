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
    <div class="w-full space-y-6" x-data="{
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
            <div class="haven-fade p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-800 dark:text-rose-200 text-xs space-y-1">
                <div class="font-semibold flex items-center gap-1.5">
                    <x-ere.icon name="alert-triangle" />
                    <span>{{ __('Please correct the following errors:') }}</span>
                </div>
                <ul class="list-disc pl-5 space-y-0.5">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.staff.store') }}" id="staffInviteForm" class="space-y-6 haven-stagger">
            @csrf

            <!-- Section 1: Personal Identity -->
            <div class="haven-card p-6 sm:p-7 space-y-5">
                <div class="border-b border-[var(--line)] pb-3.5">
                    <h3 class="font-display text-base font-normal tracking-tight text-[var(--ink)] flex items-center gap-2">
                        <x-ere.icon name="user" class="text-[var(--accent)]" />
                        <span>{{ __('staff.personal_info') }}</span>
                    </h3>
                    <p class="text-xs text-[var(--muted)] mt-0.5">Basic identity details required to establish the employment record.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('staff.first_name') }} <span class="text-rose-500">*</span></label>
                        <input
                            type="text"
                            name="first_name"
                            x-model="firstName"
                            required
                            placeholder="Abebe"
                            class="haven-input w-full text-xs"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('staff.middle_name') }}</label>
                        <input
                            type="text"
                            name="middle_name"
                            x-model="middleName"
                            placeholder="Kebede"
                            class="haven-input w-full text-xs"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('staff.last_name') }} <span class="text-rose-500">*</span></label>
                        <input
                            type="text"
                            name="last_name"
                            x-model="lastName"
                            required
                            placeholder="Tadesse"
                            class="haven-input w-full text-xs"
                        >
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('staff.work_email') }} <span class="text-rose-500">*</span></label>
                        <input
                            type="email"
                            name="work_email"
                            x-model="workEmail"
                            required
                            placeholder="employee@ethioclick.et"
                            class="haven-input w-full text-xs"
                        >
                        <span class="text-[11px] text-[var(--muted)] mt-1 block">The cryptographically secure 24-hour invitation link will be dispatched here.</span>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('staff.phone') }}</label>
                        <input
                            type="text"
                            name="phone"
                            x-model="phone"
                            placeholder="0911223344 or +251911223344"
                            class="haven-input w-full text-xs"
                        >
                        <span class="text-[11px] text-[var(--muted)] mt-1 block">Ethiopian mobile number normalized to E.164 standard.</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('staff.staff_id') }} (Optional)</label>
                    <input
                        type="text"
                        name="staff_id"
                        x-model="staffId"
                        placeholder="Leave blank to auto-generate (e.g. STF-2026-0005)"
                        class="haven-input w-full sm:w-1/2 text-xs font-mono"
                    >
                </div>
            </div>

            <!-- Section 2: Department & Canonical RBAC Role -->
            <div class="haven-card p-6 sm:p-7 space-y-5">
                <div class="border-b border-[var(--line)] pb-3.5">
                    <h3 class="font-display text-base font-normal tracking-tight text-[var(--ink)] flex items-center gap-2">
                        <x-ere.icon name="shield-check" class="text-[var(--accent)]" />
                        <span>{{ __('staff.department') }} & {{ __('staff.role') }}</span>
                    </h3>
                    <p class="text-xs text-[var(--muted)] mt-0.5">Departments organize internal teams; canonical RBAC roles dictate cryptographic permissions.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('staff.department') }} <span class="text-rose-500">*</span></label>
                        <select
                            name="department"
                            x-model="department"
                            required
                            class="haven-select w-full max-w-full min-w-0 truncate text-xs"
                        >
                            @foreach($departments as $dept)
                                <option value="{{ $dept }}">{{ $dept }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('staff.role') }} <span class="text-rose-500">*</span></label>
                        <select
                            name="role_id"
                            x-model="roleId"
                            required
                            class="haven-select w-full max-w-full min-w-0 truncate text-xs"
                        >
                            @foreach($roles as $r)
                                <option value="{{ $r->id }}">{{ $r->name_en }} ({{ $r->slug }})</option>
                            @endforeach
                        </select>
                        <span class="text-[11px] text-[var(--muted)] mt-1 block">Privilege escalation protection active: Only Super Admins may invite platform administrative roles.</span>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('staff.job_title') }}</label>
                    <input
                        type="text"
                        name="job_title"
                        x-model="jobTitle"
                        placeholder="e.g. Senior Verification Officer"
                        class="haven-input w-full sm:w-1/2 text-xs"
                    >
                </div>
            </div>

            <!-- Section 3: Organizational Scope -->
            <div class="haven-card p-6 sm:p-7 space-y-5">
                <div class="border-b border-[var(--line)] pb-3.5">
                    <h3 class="font-display text-base font-normal tracking-tight text-[var(--ink)] flex items-center gap-2">
                        <x-ere.icon name="building-2" class="text-[var(--accent)]" />
                        <span>{{ __('staff.scope') }}</span>
                    </h3>
                    <p class="text-xs text-[var(--muted)] mt-0.5">Restrict staff authority to a specific company or branch, or leave empty for national platform scope.</p>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('staff.company_scope') }}</label>
                        <select
                            name="company_id"
                            x-model="companyId"
                            class="haven-select w-full max-w-full min-w-0 truncate text-xs"
                        >
                            <option value="">{{ __('staff.platform_wide') }}</option>
                            @foreach($companies as $comp)
                                <option value="{{ $comp->id }}">{{ $comp->trade_name ?: $comp->legal_name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('staff.branch_scope') }}</label>
                        <select
                            name="branch_id"
                            x-model="branchId"
                            class="haven-select w-full max-w-full min-w-0 truncate text-xs"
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
            <div class="haven-card p-6 sm:p-7 space-y-5">
                <div class="border-b border-[var(--line)] pb-3.5">
                    <h3 class="font-display text-base font-normal tracking-tight text-[var(--ink)] flex items-center gap-2">
                        <x-ere.icon name="key" class="text-[var(--accent)]" />
                        <span>{{ __('staff.provision_method') }}</span>
                    </h3>
                    <p class="text-xs text-[var(--muted)] mt-0.5">Select how initial credentials will be provisioned and delivered to the employee.</p>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <!-- Option 1: Temporary Password Handover -->
                    <label
                        class="relative rounded-2xl p-5 border-2 cursor-pointer transition flex flex-col justify-between"
                        :class="provisionMethod === 'temporary_password' ? 'border-[var(--accent)] bg-[var(--accent-soft)]/50' : 'border-[var(--line)] bg-[var(--surface-2)] hover:border-[var(--ink)]/25'"
                    >
                        <div class="space-y-2">
                            <div class="flex items-center justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <input
                                        type="radio"
                                        name="provision_method"
                                        value="temporary_password"
                                        x-model="provisionMethod"
                                        class="h-4 w-4 accent-[var(--accent)] focus:ring-[var(--accent)]"
                                    >
                                    <span class="text-xs font-semibold text-[var(--ink)]">{{ __('staff.method_temporary_password') }}</span>
                                </div>
                                <span class="haven-pill text-[10px]">Recommended</span>
                            </div>
                            <p class="text-[11px] text-[var(--muted)] pl-6 leading-relaxed">
                                ERE automatically generates a cryptographically secure 16-character temporary password displayed <strong>once</strong> to you after creation for in-person or direct operational handover.
                            </p>
                            <ul class="text-[10px] text-[var(--muted)] pl-6 list-disc space-y-1">
                                <li>Valid for 24 hours</li>
                                <li>Mandatory password change enforced on first login</li>
                                <li>Administrators never view or pick permanent passwords</li>
                            </ul>
                        </div>
                    </label>

                    <!-- Option 2: Email Self-Service Invitation -->
                    <label
                        class="relative rounded-2xl p-5 border-2 cursor-pointer transition flex flex-col justify-between"
                        :class="provisionMethod === 'invitation' ? 'border-[var(--accent)] bg-[var(--accent-soft)]/50' : 'border-[var(--line)] bg-[var(--surface-2)] hover:border-[var(--ink)]/25'"
                    >
                        <div class="space-y-2">
                            <div class="flex items-center gap-2">
                                <input
                                    type="radio"
                                    name="provision_method"
                                    value="invitation"
                                    x-model="provisionMethod"
                                    class="h-4 w-4 accent-[var(--accent)] focus:ring-[var(--accent)]"
                                >
                                <span class="text-xs font-semibold text-[var(--ink)]">{{ __('staff.method_invitation') }}</span>
                            </div>
                            <p class="text-[11px] text-[var(--muted)] pl-6 leading-relaxed">
                                Dispatches an email with a cryptographically hashed, single-use activation link where the employee creates their own password.
                            </p>
                            <ul class="text-[10px] text-[var(--muted)] pl-6 list-disc space-y-1">
                                <li>Valid for 24 hours</li>
                                <li>Requires active employee email inbox access</li>
                                <li>Token invalidates immediately upon redemption</li>
                            </ul>
                        </div>
                    </label>
                </div>
            </div>

            <!-- Security Assurance Callout -->
            <div class="haven-card-muted p-5 text-xs text-[var(--muted)] flex items-start gap-3.5">
                <span class="w-10 h-10 rounded-xl bg-[var(--surface)] border border-[var(--line)] text-[var(--accent)] flex items-center justify-center shrink-0">
                    <x-ere.icon name="lock-keyhole" />
                </span>
                <div class="space-y-1">
                    <strong class="text-[var(--ink)] block font-semibold">Fintech-Grade Password Protection:</strong>
                    <span>Administrators manage staff access, but <strong>never</strong> know, choose, or view an employee's permanent password. When using direct handover, ERE generates a temporary password displayed once, and the employee must set their permanent password on first sign-in.</span>
                </div>
            </div>

            <!-- Actions Bar -->
            <div class="flex flex-wrap items-center justify-between gap-3 pt-2">
                <a
                    href="{{ route('admin.staff.index') }}"
                    class="btn haven-btn-press text-xs"
                >
                    Cancel
                </a>

                <button
                    type="button"
                    @click="confirmModal = true"
                    class="btn btn-primary haven-btn-press text-xs flex items-center gap-2 cursor-pointer"
                >
                    <span x-show="provisionMethod === 'temporary_password'" class="inline-flex"><x-ere.icon name="key" /></span>
                    <span x-show="provisionMethod !== 'temporary_password'" x-cloak class="inline-flex"><x-ere.icon name="mail" /></span>
                    <span x-text="provisionMethod === 'temporary_password' ? 'Review & Provision Account' : 'Review & Send Invitation'"></span>
                </button>
            </div>

            <!-- Section 5.4 Mandatory Confirmation Summary Modal -->
            <div
                x-show="confirmModal"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/60 backdrop-blur-xs"
                x-transition
            >
                <div
                    @click.away="confirmModal = false"
                    class="haven-modal-in haven-card max-w-lg w-full p-6 sm:p-7 shadow-2xl space-y-5"
                >
                    <div class="flex items-center justify-between border-b border-[var(--line)] pb-3.5">
                        <div class="flex items-center gap-2">
                            <x-ere.icon name="clipboard-list" class="text-[var(--accent)]" />
                            <h4 class="font-display text-base font-normal tracking-tight text-[var(--ink)]" x-text="provisionMethod === 'temporary_password' ? 'Confirm Staff Account Provisioning' : 'Confirm Staff Invitation'"></h4>
                        </div>
                        <button type="button" @click="confirmModal = false" aria-label="Close" class="text-[var(--muted)] hover:text-[var(--ink)] inline-flex items-center justify-center p-1 cursor-pointer"><x-ere.icon name="x" /></button>
                    </div>

                    <div class="space-y-2.5 text-xs">
                        <div class="flex justify-between gap-3 py-1.5 border-b border-[var(--line)]">
                            <span class="text-[var(--muted)]">Employee:</span>
                            <span class="font-semibold text-[var(--ink)] text-right" x-text="fullName || 'Not provided'"></span>
                        </div>
                        <div class="flex justify-between gap-3 py-1.5 border-b border-[var(--line)]">
                            <span class="text-[var(--muted)]">Work Email:</span>
                            <span class="font-semibold text-[var(--ink)] text-right break-all" x-text="workEmail || 'Not provided'"></span>
                        </div>
                        <div class="flex justify-between gap-3 py-1.5 border-b border-[var(--line)]">
                            <span class="text-[var(--muted)]">Department:</span>
                            <span class="font-semibold text-[var(--ink)]" x-text="department"></span>
                        </div>
                        <div class="flex justify-between gap-3 py-1.5 border-b border-[var(--line)]">
                            <span class="text-[var(--muted)]">Assigned Role:</span>
                            <span class="font-semibold text-[var(--accent)]" x-text="selectedRoleName"></span>
                        </div>
                        <div class="flex justify-between gap-3 py-1.5 border-b border-[var(--line)]">
                            <span class="text-[var(--muted)]">Provision Method:</span>
                            <span class="font-semibold text-[var(--ink)] text-right" x-text="provisionMethod === 'temporary_password' ? 'Direct Temporary Password Handover' : 'Email Invitation Link'"></span>
                        </div>
                        <div class="flex justify-between gap-3 py-1.5 border-b border-[var(--line)]">
                            <span class="text-[var(--muted)]">Credential Validity:</span>
                            <span class="font-semibold text-right" :class="provisionMethod === 'temporary_password' ? 'text-amber-700 dark:text-amber-400' : 'text-[var(--ink)]'" x-text="provisionMethod === 'temporary_password' ? '24 Hours (Mandatory 1st-login password change)' : '24 Hours (Single Use Token)'"></span>
                        </div>
                        <div class="flex justify-between gap-3 py-1.5">
                            <span class="text-[var(--muted)]">Provisioned By:</span>
                            <span class="font-semibold text-[var(--ink)] text-right">{{ auth()->user()->name }} ({{ auth()->user()->roles->pluck('name_en')->first() }})</span>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2.5 pt-3 border-t border-[var(--line)]">
                        <button
                            type="button"
                            @click="confirmModal = false"
                            class="btn haven-btn-press text-xs cursor-pointer"
                        >
                            Back & Edit
                        </button>
                        <button
                            type="submit"
                            class="btn btn-primary haven-btn-press text-xs flex items-center gap-1.5 cursor-pointer"
                        >
                            <x-ere.icon name="check" />
                            <span x-text="provisionMethod === 'temporary_password' ? 'Confirm & Generate Credentials' : 'Confirm & Dispatch Invitation'"></span>
                        </button>
                    </div>
                </div>
            </div>

        </form>

    </div>
</x-ere.dashboard-shell>
