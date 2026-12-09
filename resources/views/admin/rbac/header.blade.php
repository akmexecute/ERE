<!-- Breadcrumb & Administration Navigation Header -->
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-[var(--line)] pb-5">
    <div class="min-w-0">
        <nav class="haven-breadcrumb mb-1.5">
            <a href="{{ route('admin.dashboard') }}">Administration</a>
            <span>/</span>
            <a href="{{ route('admin.security') }}">Security &amp; Access</a>
            <span>/</span>
            <span class="text-[var(--ink)] font-medium">Role &amp; Permission Workbench</span>
        </nav>
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="font-display text-2xl sm:text-3xl font-normal tracking-tight text-[var(--ink)]">
                Role &amp; Permission Management Workbench
            </h1>
            <span class="haven-pill-neutral inline-flex items-center gap-1 text-[11px] font-semibold">
                <span>🛡️</span> Super Admin Only
            </span>
        </div>
        <p class="text-sm text-[var(--muted)] mt-1">
            Inspect official roles, permission catalogs, manage staff role assignments, grant direct permissions, and audit privilege changes.
        </p>
    </div>

    <div class="flex items-center gap-2 flex-wrap shrink-0">
        <a
            href="{{ route('admin.security') }}"
            class="btn haven-btn-press inline-flex items-center gap-1.5 text-xs"
        >
            <span>🔒</span>
            <span>Security Center</span>
        </a>
        <a
            href="{{ route('admin.dashboard') }}"
            class="btn btn-primary haven-btn-press inline-flex items-center gap-1.5 text-xs"
        >
            <span>🏛️</span>
            <span>Admin Dashboard</span>
        </a>
    </div>
</div>

<!-- Global Status Messages -->
@if (session('status'))
    <div class="haven-fade rounded-2xl border border-[var(--accent)]/25 bg-[var(--accent-soft)] p-4 text-sm text-[var(--ink)] flex items-start gap-3">
        <span class="text-lg text-[var(--accent)] font-semibold">✓</span>
        <div>
            <strong class="font-semibold">Update Successful:</strong>
            <span>{{ session('status') }}</span>
        </div>
    </div>
@endif

@if ($errors->any())
    <div class="haven-fade rounded-2xl border border-rose-200 dark:border-rose-800/50 bg-rose-50 dark:bg-rose-950/30 p-4 text-sm text-rose-900 dark:text-rose-200 flex items-start gap-3">
        <span class="text-lg">⚠️</span>
        <div>
            <strong class="font-semibold">Action Blocked:</strong>
            <ul class="list-disc list-inside mt-1 space-y-0.5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    </div>
@endif

<!-- Workbench Tab Navigation -->
@php
    $currentRoute = request()->route()->getName();
@endphp
<div class="flex items-center gap-2 border-b border-[var(--line)] overflow-x-auto pb-3 text-xs font-semibold">
    <a
        href="{{ route('admin.rbac.index') }}"
        class="px-4 py-2 rounded-full transition flex items-center gap-2 whitespace-nowrap {{ $currentRoute === 'admin.rbac.index' ? 'bg-[var(--ink)] text-[var(--surface)]' : 'bg-[var(--surface)] border border-[var(--line)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)]' }}"
    >
        <span>📊</span>
        <span>Overview</span>
    </a>
    <a
        href="{{ route('admin.rbac.roles') }}"
        class="px-4 py-2 rounded-full transition flex items-center gap-2 whitespace-nowrap {{ str_starts_with($currentRoute, 'admin.rbac.roles') ? 'bg-[var(--ink)] text-[var(--surface)]' : 'bg-[var(--surface)] border border-[var(--line)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)]' }}"
    >
        <span>🎭</span>
        <span>Role Directory (14)</span>
    </a>
    <a
        href="{{ route('admin.rbac.permissions') }}"
        class="px-4 py-2 rounded-full transition flex items-center gap-2 whitespace-nowrap {{ str_starts_with($currentRoute, 'admin.rbac.permissions') ? 'bg-[var(--ink)] text-[var(--surface)]' : 'bg-[var(--surface)] border border-[var(--line)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)]' }}"
    >
        <span>📜</span>
        <span>Permission Catalog (64)</span>
    </a>
    <a
        href="{{ route('admin.rbac.staff') }}"
        class="px-4 py-2 rounded-full transition flex items-center gap-2 whitespace-nowrap {{ str_starts_with($currentRoute, 'admin.rbac.staff') ? 'bg-[var(--ink)] text-[var(--surface)]' : 'bg-[var(--surface)] border border-[var(--line)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)]' }}"
    >
        <span>👥</span>
        <span>Staff Access &amp; Assignments</span>
    </a>
    <a
        href="{{ route('admin.rbac.audit') }}"
        class="px-4 py-2 rounded-full transition flex items-center gap-2 whitespace-nowrap {{ $currentRoute === 'admin.rbac.audit' ? 'bg-[var(--ink)] text-[var(--surface)]' : 'bg-[var(--surface)] border border-[var(--line)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)]' }}"
    >
        <span>🕵️</span>
        <span>Assignment Audit History</span>
    </a>
</div>
