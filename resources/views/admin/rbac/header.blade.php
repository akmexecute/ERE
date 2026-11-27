<!-- Breadcrumb & Administration Navigation Header -->
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 border-b border-[#e7e7ea] pb-5">
    <div class="min-w-0">
        <nav class="flex flex-wrap items-center gap-2 text-xs text-[#6e6e73] mb-1.5">
            <a href="{{ route('admin.dashboard') }}" class="hover:text-[#315c50] transition">Administration</a>
            <span>/</span>
            <a href="{{ route('admin.security') }}" class="hover:text-[#315c50] transition">Security &amp; Access</a>
            <span>/</span>
            <span class="text-[#1d1d1f] font-medium">Role &amp; Permission Workbench</span>
        </nav>
        <div class="flex flex-wrap items-center gap-3">
            <h1 class="text-2xl font-semibold tracking-tight text-[#1d1d1f]">
                Role &amp; Permission Management Workbench
            </h1>
            <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#ece8df] text-[#1d1d1f] border border-[#e7e7ea]">
                <span>🛡️</span> Super Admin Only
            </span>
        </div>
        <p class="text-sm text-[#6e6e73] mt-1">
            Inspect official roles, permission catalogs, manage staff role assignments, grant direct permissions, and audit privilege changes.
        </p>
    </div>

    <div class="flex items-center gap-2 flex-wrap shrink-0">
        <a
            href="{{ route('admin.security') }}"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-white hover:bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea] text-xs font-semibold transition"
        >
            <span>🔒</span>
            <span>Security Center</span>
        </a>
        <a
            href="{{ route('admin.dashboard') }}"
            class="inline-flex items-center gap-1.5 px-4 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition"
        >
            <span>🏛️</span>
            <span>Admin Dashboard</span>
        </a>
    </div>
</div>

<!-- Global Status Messages -->
@if (session('status'))
    <div class="rounded-2xl border border-[#315c50]/20 bg-[#dce8e2] p-4 text-sm text-[#1d1d1f] flex items-start gap-3">
        <span class="text-lg text-[#315c50] font-semibold">✓</span>
        <div>
            <strong class="font-semibold">Update Successful:</strong>
            <span>{{ session('status') }}</span>
        </div>
    </div>
@endif

@if ($errors->any())
    <div class="rounded-2xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900 flex items-start gap-3">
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
<div class="flex items-center gap-2 border-b border-[#e7e7ea] overflow-x-auto pb-3 text-xs font-semibold">
    <a
        href="{{ route('admin.rbac.index') }}"
        class="px-4 py-2 rounded-full transition flex items-center gap-2 whitespace-nowrap {{ $currentRoute === 'admin.rbac.index' ? 'bg-[#1d1d1f] text-white' : 'bg-white border border-[#e7e7ea] text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7]' }}"
    >
        <span>📊</span>
        <span>Overview</span>
    </a>
    <a
        href="{{ route('admin.rbac.roles') }}"
        class="px-4 py-2 rounded-full transition flex items-center gap-2 whitespace-nowrap {{ str_starts_with($currentRoute, 'admin.rbac.roles') ? 'bg-[#1d1d1f] text-white' : 'bg-white border border-[#e7e7ea] text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7]' }}"
    >
        <span>🎭</span>
        <span>Role Directory (14)</span>
    </a>
    <a
        href="{{ route('admin.rbac.permissions') }}"
        class="px-4 py-2 rounded-full transition flex items-center gap-2 whitespace-nowrap {{ str_starts_with($currentRoute, 'admin.rbac.permissions') ? 'bg-[#1d1d1f] text-white' : 'bg-white border border-[#e7e7ea] text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7]' }}"
    >
        <span>📜</span>
        <span>Permission Catalog (64)</span>
    </a>
    <a
        href="{{ route('admin.rbac.staff') }}"
        class="px-4 py-2 rounded-full transition flex items-center gap-2 whitespace-nowrap {{ str_starts_with($currentRoute, 'admin.rbac.staff') ? 'bg-[#1d1d1f] text-white' : 'bg-white border border-[#e7e7ea] text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7]' }}"
    >
        <span>👥</span>
        <span>Staff Access &amp; Assignments</span>
    </a>
    <a
        href="{{ route('admin.rbac.audit') }}"
        class="px-4 py-2 rounded-full transition flex items-center gap-2 whitespace-nowrap {{ $currentRoute === 'admin.rbac.audit' ? 'bg-[#1d1d1f] text-white' : 'bg-white border border-[#e7e7ea] text-[#6e6e73] hover:text-[#1d1d1f] hover:bg-[#f5f5f7]' }}"
    >
        <span>🕵️</span>
        <span>Assignment Audit History</span>
    </a>
</div>
