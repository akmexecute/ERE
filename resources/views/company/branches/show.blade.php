@extends('layouts.app')

@section('content')
<div class="ere-dashboard-theme min-h-screen bg-[var(--bg)] pb-12 haven-fade">
    <section class="haven-page-hero">
        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2.5">
                    @if ($branch->is_head_office)
                        <span class="haven-pill">Company Head Office</span>
                    @endif
                    <span class="haven-pill-neutral font-mono">{{ $branch->branch_code }}</span>
                </div>
                <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-white font-display">{{ $branch->name_en }} ({{ $branch->branch_code }})</h1>
                <p class="text-sm text-white/80">{{ $company->legal_name }}</p>
            </div>
            <a href="{{ route('company.branches.index', $company->id) }}" class="btn small shrink-0">&larr; Back to Branches</a>
        </div>
    </section>

    <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-8 space-y-6">

    @if (session('status'))
        <div class="mb-6 p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/20 text-[var(--accent)] text-sm font-medium">
            {{ session('status') }}
        </div>
    @endif

    <div class="haven-card haven-reveal p-6 sm:p-8 space-y-6 mb-8">
        <h2 class="text-base font-bold text-[var(--ink)] border-b border-[var(--line)] pb-3">Branch Information</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div>
                <span class="text-[var(--muted)]">Branch Code:</span>
                <span class="font-semibold font-mono text-[var(--ink)] ml-2">{{ $branch->branch_code }}</span>
            </div>
            <div>
                <span class="text-[var(--muted)]">Status:</span>
                <span class="font-semibold text-[var(--ink)] ml-2">{{ $branch->is_active ? 'Active' : 'Inactive' }}</span>
            </div>
            <div>
                <span class="text-[var(--muted)]">Designated Manager:</span>
                <span class="font-semibold text-[var(--ink)] ml-2">{{ $branch->manager ? $branch->manager->name : 'Unassigned' }}</span>
            </div>
            <div>
                <span class="text-[var(--muted)]">Phone:</span>
                <span class="font-semibold font-mono text-[var(--ink)] ml-2">{{ $branch->phone ?: 'None' }}</span>
            </div>
            <div>
                <span class="text-[var(--muted)]">Email:</span>
                <span class="font-semibold text-[var(--ink)] ml-2">{{ $branch->email ?: 'None' }}</span>
            </div>
            <div>
                <span class="text-[var(--muted)]">Address:</span>
                <span class="font-semibold text-[var(--ink)] ml-2">{{ $branch->address_line ?: 'None' }}</span>
            </div>
        </div>

        <div class="pt-4 border-t border-[var(--line)]">
            <h3 class="text-sm font-bold text-[var(--ink)] mb-2">Assigned Staff Members</h3>
            <ul class="divide-y divide-[var(--line)]">
                @forelse ($branch->primaryMemberships as $membership)
                    <li class="py-2.5 flex flex-wrap items-center justify-between gap-2 text-sm">
                        <span class="font-medium text-[var(--ink)]">{{ $membership->user->name }} ({{ $membership->user->phone }})</span>
                        <span class="haven-pill text-xs py-0.5 px-2.5">{{ $membership->role->name_en ?? 'Member' }}</span>
                    </li>
                @empty
                    <li class="py-2 text-xs text-[var(--muted)]">No primary staff memberships assigned to this branch.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
</div>
@endsection

