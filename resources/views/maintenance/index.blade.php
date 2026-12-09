<x-app-layout>
    <div class="ere-dashboard-theme min-h-screen bg-[var(--bg)] text-[var(--ink)] pb-14">
        <!-- Dark Architectural Navy Hero Banner -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div class="space-y-2">
                    <nav class="haven-breadcrumb mb-0">
                        <a href="{{ url('/dashboard') }}">Dashboard</a>
                        <span>/</span>
                        <span class="font-semibold">Maintenance &amp; Work Orders</span>
                    </nav>
                    <h1 class="font-display text-3xl sm:text-4xl font-extrabold text-white tracking-tight">Maintenance Requests &amp; Work Orders</h1>
                    <p class="text-sm text-white/80">Track work orders, dispatch technicians, log repairs, and record verified ETB costs.</p>
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <a href="{{ route('maintenance.create') }}" class="btn btn-primary haven-btn-press flex items-center gap-2">
                        <span>+</span>
                        <span>Report Maintenance Issue</span>
                    </a>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-8 space-y-8">

        <!-- Filter Bar -->
        <div class="haven-card haven-reveal p-4 sm:p-5">
            <form method="GET" action="{{ route('maintenance.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-[var(--muted)] mb-1.5">Status</label>
                    <select name="status" class="haven-select text-xs">
                        <option value="">All Statuses</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status->value }}" {{ request('status') === $status->value ? 'selected' : '' }}>
                                {{ $status->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[var(--muted)] mb-1.5">Category</label>
                    <select name="category" class="haven-select text-xs">
                        <option value="">All Categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->value }}" {{ request('category') === $category->value ? 'selected' : '' }}>
                                {{ $category->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[var(--muted)] mb-1.5">Priority</label>
                    <select name="priority" class="haven-select text-xs">
                        <option value="">All Priorities</option>
                        @foreach($priorities as $priority)
                            <option value="{{ $priority->value }}" {{ request('priority') === $priority->value ? 'selected' : '' }}>
                                {{ $priority->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="w-full btn btn-primary haven-btn-press text-xs cursor-pointer">
                        Apply Filters
                    </button>
                    @if(request()->hasAny(['status', 'category', 'priority']))
                        <a href="{{ route('maintenance.index') }}" class="btn haven-btn-press text-xs">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tickets Table -->
        <div class="haven-table-wrap haven-reveal">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-[var(--ink)]">
                    <thead class="bg-[var(--surface-2)] border-b border-[var(--line)] text-[var(--muted)] uppercase font-semibold">
                        <tr>
                            <th class="px-5 py-3.5">Ticket Code</th>
                            <th class="px-5 py-3.5">Property &amp; Location</th>
                            <th class="px-5 py-3.5">Category &amp; Title</th>
                            <th class="px-5 py-3.5">Priority</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5">Assigned To</th>
                            <th class="px-5 py-3.5">Cost (ETB)</th>
                            <th class="px-5 py-3.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)]">
                        @forelse($tickets as $ticket)
                            <tr class="hover:bg-[var(--surface-2)]/70 transition">
                                <td class="px-5 py-4 font-mono font-semibold text-[var(--accent)]">
                                    {{ $ticket->ticket_code }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="font-semibold text-[var(--ink)]">{{ $ticket->property?->title_en ?? 'Property #'.$ticket->property_id }}</div>
                                    <div class="text-[11px] text-[var(--muted)] font-mono">{{ $ticket->property?->property_code }}</div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="font-medium text-[var(--ink)]">{{ $ticket->title }}</div>
                                    <span class="haven-pill-neutral mt-1 text-[10px]">
                                        {{ $ticket->category->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    @php
                                        $priorityClass = match($ticket->priority->value) {
                                            'emergency' => 'bg-red-100 text-red-800 border-red-200 dark:bg-red-950/50 dark:text-red-300 dark:border-red-800/40',
                                            'high' => 'bg-amber-100 text-amber-800 border-amber-200 dark:bg-amber-950/50 dark:text-amber-300 dark:border-amber-800/40',
                                            'normal' => 'bg-blue-100 text-blue-800 border-blue-200 dark:bg-blue-950/50 dark:text-blue-300 dark:border-blue-800/40',
                                            default => 'bg-[var(--surface-2)] text-[var(--ink)] border-[var(--line)]',
                                        };
                                    @endphp
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $priorityClass }}">
                                        {{ $ticket->priority->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    @php
                                        $statusClass = match($ticket->status->value) {
                                            'open' => 'bg-emerald-50 text-emerald-800 border-emerald-200 dark:bg-emerald-950/40 dark:text-emerald-300 dark:border-emerald-800/40',
                                            'assigned' => 'bg-blue-50 text-blue-800 border-blue-200 dark:bg-blue-950/40 dark:text-blue-300 dark:border-blue-800/40',
                                            'in_progress' => 'bg-purple-50 text-purple-800 border-purple-200 dark:bg-purple-950/40 dark:text-purple-300 dark:border-purple-800/40',
                                            'waiting' => 'bg-amber-50 text-amber-800 border-amber-200 dark:bg-amber-950/40 dark:text-amber-300 dark:border-amber-800/40',
                                            'completed' => 'bg-[var(--accent-soft)] text-[var(--accent)] border-[var(--accent)]/20',
                                            'closed' => 'bg-[var(--surface-2)] text-[var(--muted)] border-[var(--line)]',
                                            default => 'bg-[var(--surface-2)] text-[var(--ink)] border-[var(--line)]',
                                        };
                                    @endphp
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $statusClass }}">
                                        {{ $ticket->status->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-[var(--muted)]">
                                    {{ $ticket->assignedTechnician?->name ?? ($ticket->contractor_name ? 'Contractor: '.$ticket->contractor_name : 'Unassigned') }}
                                </td>
                                <td class="px-5 py-4 font-mono font-medium text-[var(--ink)] tabular-nums">
                                    {{ number_format((float) ($ticket->actual_cost_etb > 0 ? $ticket->actual_cost_etb : $ticket->estimated_cost_etb), 2) }}
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('maintenance.show', $ticket->uuid) }}" class="inline-flex items-center px-3.5 py-1.5 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] hover:bg-[var(--accent)] hover:text-white font-semibold transition">
                                        View &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-12 text-center text-[var(--muted)]">
                                    <p class="text-sm">No maintenance requests found.</p>
                                    <a href="{{ route('maintenance.create') }}" class="inline-block mt-3 text-[var(--accent)] font-semibold hover:underline">
                                        + Submit a maintenance issue
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($tickets->hasPages())
                <div class="p-4 border-t border-[var(--line)]">
                    {{ $tickets->links() }}
                </div>
            @endif
        </div>
        </div>
    </div>
</x-app-layout>
