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
        <a href="{{ route('company.members.index', $company->id) }}" class="btn haven-btn-press inline-flex items-center gap-1.5">
            <x-ere.icon name="users" />
            <span>{{ __('Members Directory') }}</span>
        </a>
    </x-slot:actions>

    <div class="space-y-6">
        <div class="haven-card overflow-hidden mb-8 haven-reveal">
            <div class="px-6 py-4 border-b border-[var(--line)] bg-[var(--surface-2)] flex items-center justify-between">
                <h2 class="font-display text-base font-normal text-[var(--ink)]">{{ __('Branch Network') }}</h2>
                <span class="haven-pill-neutral text-[11px]">{{ $branches->total() }} {{ __('Branches') }}</span>
            </div>
            <div class="divide-y divide-[var(--line)] haven-stagger">
                @forelse ($branches as $branch)
                    <div class="p-6 flex flex-col md:flex-row md:items-center justify-between gap-4 hover:bg-[var(--surface-2)]/70 transition-colors">
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h3 class="text-base font-semibold text-[var(--ink)]">{{ $branch->name_en }}</h3>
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
                            <div class="mt-2 text-xs text-[var(--muted)] space-y-1">
                                @if ($branch->manager)
                                    <p>Manager: <span class="font-semibold text-[var(--ink)]">{{ $branch->manager->name }} ({{ $branch->manager->phone }})</span></p>
                                @endif
                                <p>Assigned Staff: <span class="font-semibold text-[var(--ink)] tabular-nums">{{ $branch->primary_memberships_count }}</span> &bull; Physical Properties: <span class="font-semibold text-[var(--ink)] tabular-nums">{{ $branch->properties_count }}</span></p>
                            </div>
                        </div>
                        <div class="flex items-center gap-2 shrink-0">
                            <a href="{{ route('company.branches.show', [$company->id, $branch->id]) }}" class="btn haven-btn-press px-4 py-1.5 text-xs">View Details</a>
                        </div>
                    </div>
                @empty
                    <div class="p-10 text-center text-[var(--muted)] text-xs">
                        No branches configured for this company yet.
                    </div>
                @endforelse
            </div>
            @if ($branches->hasPages())
                <div class="p-4 border-t border-[var(--line)] bg-[var(--surface-2)]/40">
                    {{ $branches->links() }}
                </div>
            @endif
        </div>
    </div>
</x-ere.dashboard-shell>
