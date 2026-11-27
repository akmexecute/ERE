@extends('layouts.app')

@section('content')
<div class="min-h-screen bg-[#f5f5f7] py-8">
<div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="mb-6">
        <a href="{{ route('company.branches.index', $company->id) }}" class="text-xs font-semibold text-[#315c50] hover:underline">&larr; Back to Branches</a>
        <div class="flex flex-wrap items-center justify-between gap-2 mt-2">
            <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-[#1d1d1f]">{{ $branch->name_en }} ({{ $branch->branch_code }})</h1>
            @if ($branch->is_head_office)
                <span class="px-3 py-1 bg-[#ece8df] text-[#1d1d1f] border border-[#e7e7ea] text-xs font-semibold rounded-full">Company Head Office</span>
            @endif
        </div>
        <p class="text-sm text-[#6e6e73] mt-1">{{ $company->legal_name }}</p>
    </div>

    @if (session('status'))
        <div class="mb-6 p-4 rounded-2xl bg-[#dce8e2] border border-[#315c50]/20 text-[#315c50] text-sm font-medium">
            {{ session('status') }}
        </div>
    @endif

    <div class="ere-panel p-6 sm:p-8 space-y-6 mb-8">
        <h2 class="text-base font-semibold text-[#1d1d1f] border-b border-[#e7e7ea] pb-3">Branch Information</h2>
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm">
            <div>
                <span class="text-[#6e6e73]">Branch Code:</span>
                <span class="font-semibold font-mono text-[#1d1d1f] ml-2">{{ $branch->branch_code }}</span>
            </div>
            <div>
                <span class="text-[#6e6e73]">Status:</span>
                <span class="font-semibold text-[#1d1d1f] ml-2">{{ $branch->is_active ? 'Active' : 'Inactive' }}</span>
            </div>
            <div>
                <span class="text-[#6e6e73]">Designated Manager:</span>
                <span class="font-semibold text-[#1d1d1f] ml-2">{{ $branch->manager ? $branch->manager->name : 'Unassigned' }}</span>
            </div>
            <div>
                <span class="text-[#6e6e73]">Phone:</span>
                <span class="font-semibold font-mono text-[#1d1d1f] ml-2">{{ $branch->phone ?: 'None' }}</span>
            </div>
            <div>
                <span class="text-[#6e6e73]">Email:</span>
                <span class="font-semibold text-[#1d1d1f] ml-2">{{ $branch->email ?: 'None' }}</span>
            </div>
            <div>
                <span class="text-[#6e6e73]">Address:</span>
                <span class="font-semibold text-[#1d1d1f] ml-2">{{ $branch->address_line ?: 'None' }}</span>
            </div>
        </div>

        <div class="pt-4 border-t border-[#e7e7ea]">
            <h3 class="text-sm font-semibold text-[#1d1d1f] mb-2">Assigned Staff Members</h3>
            <ul class="divide-y divide-[#e7e7ea]">
                @forelse ($branch->primaryMemberships as $membership)
                    <li class="py-2.5 flex flex-wrap items-center justify-between gap-2 text-sm">
                        <span class="font-medium text-[#1d1d1f]">{{ $membership->user->name }} ({{ $membership->user->phone }})</span>
                        <span class="px-2.5 py-0.5 text-xs bg-[#dce8e2] text-[#315c50] rounded-full font-semibold">{{ $membership->role->name_en ?? 'Member' }}</span>
                    </li>
                @empty
                    <li class="py-2 text-xs text-[#6e6e73]">No primary staff memberships assigned to this branch.</li>
                @endforelse
            </ul>
        </div>
    </div>
</div>
</div>
@endsection

