<x-ere.dashboard-shell
    :title="$user->name"
    :subtitle="__('Administrative RBAC role assignments and direct privilege management for User #:id', ['id' => $user->id])"
    activeWorkspace="admin"
    activeNav="admin_rbac"
    :breadcrumbs="[
        ['label' => __('Staff Directory'), 'url' => route('admin.rbac.staff')],
        ['label' => $user->name]
    ]"
>
    <div class="space-y-8 text-[var(--ink)]" x-data="{
        assignRoleModal: false,
        removeRoleModal: false,
        grantPermModal: false,
        revokePermModal: false,
        targetRole: { id: '', name: '', slug: '' },
        targetPerm: { id: '', slug: '', hasRoleCoverage: false }
    }">
        @include('admin.rbac.header')

        <!-- Back Link & Header -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <a
                href="{{ route('admin.rbac.staff') }}"
                class="text-xs font-semibold text-[var(--muted)] hover:text-[var(--ink)] transition flex items-center gap-1"
            >
                <span>← Back to Staff Directory</span>
            </a>
            <span class="text-xs text-[var(--muted)] break-all">User ID #{{ $user->id }} • UUID: {{ $user->uuid }}</span>
        </div>

        <!-- Account Profile Overview -->
        <div class="haven-card haven-reveal p-6 flex flex-col md:flex-row md:items-center justify-between gap-6">
            <div class="flex items-center gap-4 min-w-0">
                <div class="w-14 h-14 rounded-2xl bg-[#0e2238] text-[#ff8e66] font-semibold text-xl flex items-center justify-center shrink-0">
                    {{ strtoupper(substr($user->name, 0, 2)) }}
                </div>
                <div class="min-w-0">
                    <div class="flex items-center gap-3 flex-wrap">
                        <h2 class="font-display text-2xl font-normal tracking-tight text-[var(--ink)]">{{ $user->name }}</h2>
                        @if($is_super_admin)
                            <span class="haven-pill-neutral text-[11px] inline-flex items-center gap-1">
                                <x-ere.icon name="crown" />
                                <span>Super Administrator</span>
                            </span>
                        @endif
                        @if($is_active)
                            <span class="haven-pill text-[11px]">
                                Active Account
                            </span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-rose-100 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300 border border-rose-200 dark:border-rose-800/50">
                                {{ ucfirst($user->status) }} Account
                            </span>
                        @endif
                    </div>
                    <div class="flex items-center gap-4 text-xs text-[var(--muted)] mt-1 flex-wrap">
                        <span>Phone: <strong class="text-[var(--ink)] font-mono">{{ $user->phone }}</strong></span>
                        @if(!empty($user->email))
                            <span class="break-all">Email: <strong class="text-[var(--ink)]">{{ $user->email }}</strong></span>
                        @endif
                        <span>Verification: <strong class="text-[var(--ink)]">Level {{ $user->verification_level }}</strong></span>
                    </div>
                </div>
            </div>

            <!-- Privilege Actions Header -->
            <div class="flex items-center gap-2 flex-wrap shrink-0">
                @if(!$is_super_admin)
                    <button
                        type="button"
                        @click="assignRoleModal = true"
                        class="btn btn-primary haven-btn-press flex items-center gap-1.5 text-xs cursor-pointer"
                    >
                        <x-ere.icon name="plus" />
                        <span>Assign Staff Role</span>
                    </button>
                    <button
                        type="button"
                        @click="grantPermModal = true"
                        class="px-4 py-2 rounded-full bg-[var(--accent-soft)] hover:bg-[var(--accent)] text-[var(--accent)] hover:text-white border border-[var(--accent)]/25 font-semibold text-xs transition flex items-center gap-1.5 cursor-pointer"
                    >
                        <x-ere.icon name="key" />
                        <span>Grant Direct Permission</span>
                    </button>
                @else
                    <span class="text-xs text-[var(--muted)] italic">
                        Super Admin account (managed via controlled bootstrap process)
                    </span>
                @endif
            </div>
        </div>

        @if(!$is_active)
            <div class="haven-fade p-4 rounded-2xl border border-rose-200 dark:border-rose-800/50 bg-rose-50 dark:bg-rose-950/30 text-rose-900 dark:text-rose-200 text-xs flex items-start gap-3">
                <span class="mt-0.5 shrink-0 inline-flex text-rose-600 dark:text-rose-400"><x-ere.icon name="alert-triangle" /></span>
                <div>
                    <strong class="font-semibold">Access Strictly Inactive:</strong>
                    <p class="mt-0.5 text-[11px] leading-relaxed">
                        This user account status is <code class="font-mono bg-rose-100 dark:bg-rose-900/50 px-1 py-0.5 rounded">{{ $user->status }}</code>. The ERE authorization engine strictly denies all permissions for suspended or inactive accounts in <code class="font-mono bg-rose-100 dark:bg-rose-900/50 px-1 py-0.5 rounded">User::hasPermission()</code>.
                    </p>
                </div>
            </div>
        @endif

        <!-- Active Roles & Direct Permissions Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 haven-stagger">
            <!-- 1. Assigned Roles Card -->
            <div class="haven-card p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between border-b border-[var(--line)] pb-3 mb-4">
                        <div>
                            <h3 class="font-display text-base font-normal tracking-tight text-[var(--ink)]">Assigned Roles</h3>
                            <p class="text-[11px] text-[var(--muted)]">Roles currently granting access to this user</p>
                        </div>
                        <span class="text-xs font-semibold text-[var(--ink)] tabular-nums">
                            {{ $assigned_roles->count() }} Roles
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        @forelse($assigned_roles as $r)
                            <div class="p-3.5 rounded-2xl border border-[var(--line)] bg-[var(--surface-2)] flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <h4 class="font-semibold text-xs text-[var(--ink)]">{{ $r->name_en }}</h4>
                                        <span class="font-mono text-[10px] text-[var(--muted)]">{{ $r->slug }}</span>
                                    </div>
                                    <div class="text-[10px] text-[var(--muted)] mt-0.5">
                                        Assigned {{ $r->pivot->assigned_at ?? 'system' }}
                                    </div>
                                </div>

                                <div class="shrink-0">
                                    @if($r->slug === 'super_admin')
                                        <span class="text-[11px] text-[var(--muted)] font-semibold italic">Protected</span>
                                    @else
                                        <button
                                            type="button"
                                            @click="targetRole = { id: '{{ $r->id }}', name: '{{ $r->name_en }}', slug: '{{ $r->slug }}' }; removeRoleModal = true;"
                                            class="px-3 py-1 rounded-full bg-rose-50 dark:bg-rose-950/30 hover:bg-rose-100 dark:hover:bg-rose-900/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/50 text-[11px] font-semibold transition cursor-pointer"
                                        >
                                            Remove
                                        </button>
                                    @endif
                                </div>
                            </div>
                        @empty
                            <div class="py-6 text-center text-[var(--muted)] text-xs">
                                No roles currently assigned.
                            </div>
                        @endforelse
                    </div>
                </div>

                @if(!$is_super_admin && $assignable_staff_roles->isNotEmpty())
                    <div class="mt-4 pt-3 border-t border-[var(--line)]">
                        <button
                            type="button"
                            @click="assignRoleModal = true"
                            class="text-xs font-semibold text-[var(--accent)] hover:text-[var(--ink)] flex items-center gap-1 transition cursor-pointer"
                        >
                            <span>+ Assign another staff role</span>
                        </button>
                    </div>
                @endif
            </div>

            <!-- 2. Direct User Permissions Card -->
            <div class="haven-card p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between border-b border-[var(--line)] pb-3 mb-4">
                        <div>
                            <h3 class="font-display text-base font-normal tracking-tight text-[var(--ink)]">Direct User Permissions</h3>
                            <p class="text-[11px] text-[var(--muted)]">Individual permissions granted directly to this user</p>
                        </div>
                        <span class="text-xs font-semibold text-[var(--ink)] tabular-nums">
                            {{ $direct_permissions->count() }} Grants
                        </span>
                    </div>

                    <div class="space-y-2.5">
                        @forelse($direct_permissions as $dp)
                            <div class="p-3.5 rounded-2xl border border-[var(--line)] bg-[var(--surface-2)] flex items-center justify-between gap-3">
                                <div class="min-w-0">
                                    <div class="font-mono text-xs font-semibold text-[var(--ink)] break-all">
                                        {{ $dp->slug }}
                                    </div>
                                    <div class="text-[10px] text-[var(--muted)] mt-0.5">
                                        Module: {{ ucfirst($dp->module) }}
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    @click="targetPerm = { id: '{{ $dp->id }}', slug: '{{ $dp->slug }}', hasRoleCoverage: false }; revokePermModal = true;"
                                    class="btn haven-btn-press px-3 py-1 text-[11px] hover:bg-amber-50 dark:hover:bg-amber-950/30 text-amber-800 dark:text-amber-300 shrink-0 cursor-pointer"
                                >
                                    Revoke
                                </button>
                            </div>
                        @empty
                            <div class="py-6 text-center text-[var(--muted)] text-xs">
                                No individual direct permissions granted to this user.
                            </div>
                        @endforelse
                    </div>
                </div>

                @if(!$is_super_admin && $assignable_permissions->isNotEmpty())
                    <div class="mt-4 pt-3 border-t border-[var(--line)]">
                        <button
                            type="button"
                            @click="grantPermModal = true"
                            class="text-xs font-semibold text-[var(--accent)] hover:text-[var(--ink)] flex items-center gap-1 transition cursor-pointer"
                        >
                            <span>+ Grant an individual permission</span>
                        </button>
                    </div>
                @endif
            </div>
        </div>

        <!-- Effective Permissions Inspector Section -->
        <div class="haven-card haven-reveal overflow-hidden">
            <div class="px-6 py-4 border-b border-[var(--line)] bg-[var(--surface-2)] flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                <div>
                    <h3 class="font-display text-base font-normal tracking-tight text-[var(--ink)]">Effective Permission Inspector</h3>
                    <p class="text-xs text-[var(--muted)]">Live evaluation of effective permissions and their exact authorization sources</p>
                </div>
                <div class="text-[11px] text-[var(--muted)] font-medium">
                    Status: <span class="font-semibold text-[var(--ink)]">{{ $is_active ? 'Active' : 'Inactive (Access Blocked)' }}</span>
                </div>
            </div>

            <!-- Important Explanation on Direct Permission Revocation -->
            <div class="px-6 py-3 bg-[var(--surface-2)]/70 border-b border-[var(--line)] text-[11px] text-[var(--ink)] flex items-start gap-2">
                <span class="text-sm">ℹ️</span>
                <span>
                    <strong>Direct Permission Revocation Limitation:</strong> Removing a direct individual permission grant removes that specific override, but will <em>not</em> revoke effective access if an assigned role continues to grant the permission. ERE evaluates permissions additively.
                </span>
            </div>

            <div class="p-6 space-y-6 haven-stagger">
                @foreach($effective_permissions as $module => $perms)
                    <div class="border border-[var(--line)] rounded-2xl p-4 bg-[var(--surface-2)]">
                        <div class="flex items-center justify-between border-b border-[var(--line)] pb-2 mb-3">
                            <h4 class="text-xs font-semibold uppercase tracking-wider text-[var(--accent)]">
                                Module: {{ ucfirst($module) }}
                            </h4>
                            <span class="text-[11px] text-[var(--muted)] font-medium">{{ $perms->count() }} permissions</span>
                        </div>

                        <div class="divide-y divide-[var(--line)] text-xs">
                            @foreach($perms as $ep)
                                <div class="py-2.5 flex flex-col md:flex-row md:items-center justify-between gap-2">
                                    <div class="space-y-0.5 min-w-0">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="font-mono font-semibold text-[var(--ink)] break-all">
                                                {{ $ep['slug'] }}
                                            </span>
                                            @if($ep['is_protected'])
                                                <span class="px-2 py-0.5 rounded-full text-[9px] font-semibold bg-rose-100 dark:bg-rose-950/40 text-rose-800 dark:text-rose-300">Protected</span>
                                            @endif
                                        </div>
                                        @if(!empty($ep['description']))
                                            <div class="text-[11px] text-[var(--muted)] line-clamp-1">{{ $ep['description'] }}</div>
                                        @endif
                                    </div>

                                    <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                                        <!-- Effective Status Badge -->
                                        @if($ep['is_effective'])
                                            <span class="haven-pill text-[10px] inline-flex items-center gap-1">
                                                <x-ere.icon name="check" />
                                                <span>Granted</span>
                                            </span>
                                        @else
                                            <span class="haven-pill-neutral text-[10px] font-medium inline-flex items-center gap-1">
                                                <x-ere.icon name="x" />
                                                <span>Denied</span>
                                            </span>
                                        @endif

                                        <!-- Sources Badges -->
                                        <div class="flex items-center gap-1 flex-wrap">
                                            @forelse($ep['sources'] as $src)
                                                @if(str_contains($src, 'Wildcard'))
                                                    <span class="haven-pill text-[10px]">
                                                        {{ $src }}
                                                    </span>
                                                @elseif(str_contains($src, 'Direct Grant'))
                                                    <span class="haven-pill-neutral text-[10px]">
                                                        {{ $src }}
                                                    </span>
                                                @else
                                                    <span class="haven-pill-neutral text-[10px] font-medium">
                                                        {{ $src }}
                                                    </span>
                                                @endif
                                            @empty
                                                <span class="text-[10px] text-[var(--muted)] italic">No grant</span>
                                            @endforelse
                                        </div>

                                        <!-- Direct Revoke Action (if directly granted) -->
                                        @if($ep['can_revoke_direct'])
                                            <button
                                                type="button"
                                                @click="targetPerm = { id: '{{ $ep['id'] }}', slug: '{{ $ep['slug'] }}', hasRoleCoverage: {{ $ep['has_role_coverage'] ? 'true' : 'false' }} }; revokePermModal = true;"
                                                class="px-2.5 py-0.5 rounded-full bg-rose-50 dark:bg-rose-950/30 hover:bg-rose-100 dark:hover:bg-rose-900/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/50 text-[10px] font-semibold transition cursor-pointer"
                                            >
                                                Revoke Direct
                                            </button>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <!-- ========================================================================= -->
        <!-- MODALS WITH MANDATORY AUDIT REASONS -->
        <!-- ========================================================================= -->

        <!-- 1. Assign Staff Role Modal -->
        <div
            x-show="assignRoleModal"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div
                @click.away="assignRoleModal = false"
                class="haven-modal-in haven-card max-w-md w-full p-6 shadow-2xl space-y-4"
            >
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h3 class="font-display tracking-tight text-lg font-normal text-[var(--ink)]">Assign Staff Role</h3>
                    <button type="button" @click="assignRoleModal = false" aria-label="Close" class="text-[var(--muted)] hover:text-[var(--ink)] inline-flex items-center justify-center p-1 cursor-pointer"><x-ere.icon name="x" /></button>
                </div>

                <form method="POST" action="{{ route('admin.rbac.staff.roles.assign', $user) }}" class="space-y-4">
                    @csrf
                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Select Staff Role</label>
                        <select
                            name="role_id"
                            required
                            class="haven-select w-full max-w-full min-w-0 truncate text-xs"
                        >
                            <option value="">Choose an approved staff role...</option>
                            @foreach($assignable_staff_roles as $sr)
                                <option value="{{ $sr->id }}">{{ $sr->name_en }} ({{ $sr->slug }})</option>
                            @endforeach
                        </select>
                        <p class="text-[10px] text-[var(--muted)] mt-1">Super Admin cannot be assigned via UI.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                            Documented Administrative Reason <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            name="reason"
                            required
                            minlength="5"
                            maxlength="1000"
                            rows="3"
                            placeholder="State the official administrative justification for assigning this role (min 5 characters)..."
                            class="haven-textarea w-full text-xs"
                        ></textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-[var(--line)]">
                        <button
                            type="button"
                            @click="assignRoleModal = false"
                            class="btn haven-btn-press text-xs cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                        >
                            Confirm Assignment
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 2. Remove Staff Role Confirmation Modal -->
        <div
            x-show="removeRoleModal"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div
                @click.away="removeRoleModal = false"
                class="haven-modal-in haven-card max-w-md w-full p-6 shadow-2xl space-y-4"
            >
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h3 class="font-display tracking-tight text-lg font-normal text-rose-600 dark:text-rose-400">Confirm Role Removal</h3>
                    <button type="button" @click="removeRoleModal = false" aria-label="Close" class="text-[var(--muted)] hover:text-[var(--ink)] inline-flex items-center justify-center p-1 cursor-pointer"><x-ere.icon name="x" /></button>
                </div>

                <p class="text-xs text-[var(--muted)]">
                    Are you sure you want to remove the staff role <strong class="text-[var(--ink)]" x-text="targetRole.name"></strong> from <strong class="text-[var(--ink)]">{{ $user->name }}</strong>?
                    This will remove all associated role-based permissions immediately.
                </p>

                <form
                    method="POST"
                    :action="'{{ url('admin/rbac/staff/' . $user->id . '/roles') }}/' + targetRole.id + '/remove'"
                    class="space-y-4"
                >
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                            Documented Administrative Reason <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            name="reason"
                            required
                            minlength="5"
                            maxlength="1000"
                            rows="3"
                            placeholder="State the official administrative justification for removing this role (min 5 characters)..."
                            class="haven-textarea w-full text-xs"
                        ></textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-[var(--line)]">
                        <button
                            type="button"
                            @click="removeRoleModal = false"
                            class="btn haven-btn-press text-xs cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="px-5 py-2 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold transition cursor-pointer"
                        >
                            Confirm Removal
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 3. Grant Direct Permission Modal -->
        <div
            x-show="grantPermModal"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div
                @click.away="grantPermModal = false"
                class="haven-modal-in haven-card max-w-md w-full p-6 shadow-2xl space-y-4"
            >
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h3 class="font-display tracking-tight text-lg font-normal text-[var(--ink)]">Grant Direct Individual Permission</h3>
                    <button type="button" @click="grantPermModal = false" aria-label="Close" class="text-[var(--muted)] hover:text-[var(--ink)] inline-flex items-center justify-center p-1 cursor-pointer"><x-ere.icon name="x" /></button>
                </div>

                <form method="POST" action="{{ route('admin.rbac.staff.permissions.grant', $user) }}" class="space-y-4">
                    @csrf
                    <div class="min-w-0">
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Select Permission</label>
                        <select
                            name="permission_id"
                            required
                            class="haven-select w-full max-w-full min-w-0 truncate text-xs"
                        >
                            <option value="">Choose a permission from catalog...</option>
                            @foreach($assignable_permissions as $ap)
                                <option value="{{ $ap->id }}">
                                    [{{ ucfirst($ap->module) }}] {{ $ap->slug }}
                                </option>
                            @endforeach
                        </select>
                        <p class="text-[10px] text-[var(--muted)] mt-1">Protected administrative permissions cannot be granted directly.</p>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                            Documented Administrative Reason <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            name="reason"
                            required
                            minlength="5"
                            maxlength="1000"
                            rows="3"
                            placeholder="State the official justification for this individual permission grant (min 5 characters)..."
                            class="haven-textarea w-full text-xs"
                        ></textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-[var(--line)]">
                        <button
                            type="button"
                            @click="grantPermModal = false"
                            class="btn haven-btn-press text-xs cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                        >
                            Grant Permission
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- 4. Revoke Direct Permission Modal -->
        <div
            x-show="revokePermModal"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div
                @click.away="revokePermModal = false"
                class="haven-modal-in haven-card max-w-md w-full p-6 shadow-2xl space-y-4"
            >
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h3 class="font-display tracking-tight text-lg font-normal text-amber-700 dark:text-amber-400">Revoke Direct User Permission</h3>
                    <button type="button" @click="revokePermModal = false" aria-label="Close" class="text-[var(--muted)] hover:text-[var(--ink)] inline-flex items-center justify-center p-1 cursor-pointer"><x-ere.icon name="x" /></button>
                </div>

                <div class="space-y-2 text-xs text-[var(--muted)]">
                    <p>
                        Are you sure you want to revoke the direct permission grant for <strong class="font-mono text-[var(--ink)]" x-text="targetPerm.slug"></strong>?
                    </p>
                    <template x-if="targetPerm.hasRoleCoverage">
                        <div class="p-3 rounded-2xl border border-amber-200 dark:border-amber-800/50 bg-amber-50 dark:bg-amber-950/30 text-amber-900 dark:text-amber-200 text-[11px]">
                            <strong>Notice:</strong> One of this user's assigned roles also grants this permission. Revoking this direct grant will remove the individual override record, but effective access will remain active through their role.
                        </div>
                    </template>
                </div>

                <form
                    method="POST"
                    :action="'{{ url('admin/rbac/staff/' . $user->id . '/permissions') }}/' + targetPerm.id + '/revoke'"
                    class="space-y-4"
                >
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                            Documented Administrative Reason <span class="text-rose-500">*</span>
                        </label>
                        <textarea
                            name="reason"
                            required
                            minlength="5"
                            maxlength="1000"
                            rows="3"
                            placeholder="State the official administrative justification for revoking this direct permission (min 5 characters)..."
                            class="haven-textarea w-full text-xs"
                        ></textarea>
                    </div>

                    <div class="flex flex-wrap items-center justify-end gap-2 pt-3 border-t border-[var(--line)]">
                        <button
                            type="button"
                            @click="revokePermModal = false"
                            class="btn haven-btn-press text-xs cursor-pointer"
                        >
                            Cancel
                        </button>
                        <button
                            type="submit"
                            class="px-5 py-2 rounded-full bg-amber-700 hover:bg-amber-800 text-white text-xs font-semibold transition cursor-pointer"
                        >
                            Confirm Revocation
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
