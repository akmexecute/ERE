<x-ere.dashboard-shell
    :title="$company->legal_name . ' — ' . __('Operational Branches')"
    :subtitle="__('Manage regional branches, head office designation, and branch managers.')"
    activeWorkspace="company"
    activeNav="company_branches"
    :company="$company"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => $company->legal_name],
        ['label' => __('Branch Network')]
    ]"
>
    <x-slot:actions>
        <a href="{{ route('company.members.index', $company->id) }}" class="px-4 py-2 rounded-full border border-[#e7e7ea] bg-white text-xs font-semibold text-[#1d1d1f] hover:bg-[#f5f5f7] transition shadow-xs">
            👥 {{ __('Members Directory') }}
        </a>
    </x-slot:actions>

    <div class="space-y-6">
        <div class="ere-panel overflow-hidden mb-8">
            <div class="px-6 py-4 border-b border-[#e7e7ea] bg-[#f5f5f7] flex items-center justify-between">
                <h2 class="text-sm font-semibold text-[#1d1d1f]">{{ __('Branch Network') }}</h2>
            </div>
            <div class="divide-y divide-[#e7e7ea]">
                @forelse ($branches as $branch)
                    <div class="p-6 flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-[#f5f5f7]/60 transition">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-semibold text-[#1d1d1f]">{{ $branch->name_en }}</h3>
                                <x-ere.badge variant="neutral" size="xs">{{ $branch->branch_code }}</x-ere.badge>
                                @if ($branch->is_head_office)
                                    <x-ere.badge variant="gold" size="xs">Head Office</x-ere.badge>
                                @endif
                                @if ($branch->is_active)
                                    <x-ere.badge variant="success" size="xs" dot>Active</x-ere.badge>
                                @else
                                    <x-ere.badge variant="danger" size="xs" dot>Inactive</x-ere.badge>
                                @endif
                            </div>
                            <div class="mt-2 text-xs text-[#6e6e73] space-y-1">
                                @if ($branch->manager)
                                    <p>Manager: <span class="font-semibold text-[#1d1d1f]">{{ $branch->manager->name }} ({{ $branch->manager->phone }})</span></p>
                                @endif
                                <p>Assigned Staff: <span class="font-semibold text-[#1d1d1f]">{{ $branch->primary_memberships_count }}</span> &bull; Physical Properties: <span class="font-semibold text-[#1d1d1f]">{{ $branch->properties_count }}</span></p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('company.branches.show', [$company->id, $branch->id]) }}" class="px-4 py-1.5 text-xs font-semibold text-[#1d1d1f] bg-[#f5f5f7] border border-[#e7e7ea] hover:bg-[#dce8e2] hover:text-[#315c50] rounded-full transition">View Details</a>
                        </div>
                    </div>
                @empty
                    <div class="p-8 text-center text-[#6e6e73] text-xs">
                        No branches configured for this company yet.
                    </div>
                @endforelse
            </div>
            @if ($branches->hasPages())
                <div class="p-4 border-t border-[#e7e7ea]">
                    {{ $branches->links() }}
                </div>
            @endif
        </div>
    </div>
</x-ere.dashboard-shell>
