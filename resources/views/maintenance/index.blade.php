<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8">
        <!-- Header & Breadcrumbs -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#e7e7ea] pb-6">
            <div>
                <nav class="text-xs text-[#6e6e73] mb-1 flex items-center gap-2">
                    <a href="{{ url('/dashboard') }}" class="hover:text-[#315c50] transition">Dashboard</a>
                    <span>/</span>
                    <span class="text-[#1d1d1f] font-medium">Maintenance & Work Orders</span>
                </nav>
                <h1 class="text-3xl font-semibold text-[#1d1d1f] tracking-tight">Maintenance Requests & Work Orders</h1>
                <p class="text-sm text-[#6e6e73] mt-1">Track work orders, dispatch technicians, log repairs, and record verified ETB costs.</p>
            </div>
            <div class="flex items-center gap-3">
                <a href="{{ route('maintenance.create') }}" class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-sm font-semibold transition flex items-center gap-2">
                    <span>+</span>
                    <span>Report Maintenance Issue</span>
                </a>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="ere-panel p-4">
            <form method="GET" action="{{ route('maintenance.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                <div>
                    <label class="block text-xs font-semibold text-[#6e6e73] mb-1">Status</label>
                    <select name="status" class="ere-input w-full text-xs">
                        <option value="">All Statuses</option>
                        @foreach($statuses as $status)
                            <option value="{{ $status->value }}" {{ request('status') === $status->value ? 'selected' : '' }}>
                                {{ $status->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#6e6e73] mb-1">Category</label>
                    <select name="category" class="ere-input w-full text-xs">
                        <option value="">All Categories</option>
                        @foreach($categories as $category)
                            <option value="{{ $category->value }}" {{ request('category') === $category->value ? 'selected' : '' }}>
                                {{ $category->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[#6e6e73] mb-1">Priority</label>
                    <select name="priority" class="ere-input w-full text-xs">
                        <option value="">All Priorities</option>
                        @foreach($priorities as $priority)
                            <option value="{{ $priority->value }}" {{ request('priority') === $priority->value ? 'selected' : '' }}>
                                {{ $priority->label() }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="flex items-end gap-2">
                    <button type="submit" class="w-full py-2.5 px-4 rounded-full bg-[#1d1d1f] text-white text-xs font-semibold hover:bg-[#315c50] transition cursor-pointer">
                        Apply Filters
                    </button>
                    @if(request()->hasAny(['status', 'category', 'priority']))
                        <a href="{{ route('maintenance.index') }}" class="py-2.5 px-4 rounded-full border border-[#e7e7ea] bg-white text-[#1d1d1f] text-xs font-semibold hover:bg-[#f5f5f7] transition">
                            Reset
                        </a>
                    @endif
                </div>
            </form>
        </div>

        <!-- Tickets Table -->
        <div class="ere-panel ere-table-shell overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-xs text-[#1d1d1f]">
                    <thead class="bg-[#f5f5f7] border-b border-[#e7e7ea] text-[#6e6e73] uppercase font-semibold">
                        <tr>
                            <th class="px-5 py-3.5">Ticket Code</th>
                            <th class="px-5 py-3.5">Property & Location</th>
                            <th class="px-5 py-3.5">Category & Title</th>
                            <th class="px-5 py-3.5">Priority</th>
                            <th class="px-5 py-3.5">Status</th>
                            <th class="px-5 py-3.5">Assigned To</th>
                            <th class="px-5 py-3.5">Cost (ETB)</th>
                            <th class="px-5 py-3.5 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#e7e7ea]">
                        @forelse($tickets as $ticket)
                            <tr class="hover:bg-[#f5f5f7]/70 transition">
                                <td class="px-5 py-4 font-mono font-semibold text-[#315c50]">
                                    {{ $ticket->ticket_code }}
                                </td>
                                <td class="px-5 py-4">
                                    <div class="font-semibold text-[#1d1d1f]">{{ $ticket->property?->title_en ?? 'Property #'.$ticket->property_id }}</div>
                                    <div class="text-[11px] text-[#6e6e73] font-mono">{{ $ticket->property?->property_code }}</div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="font-medium text-[#1d1d1f]">{{ $ticket->title }}</div>
                                    <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea]">
                                        {{ $ticket->category->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    @php
                                        $priorityClass = match($ticket->priority->value) {
                                            'emergency' => 'bg-red-100 text-red-800 border-red-200',
                                            'high' => 'bg-amber-100 text-amber-800 border-amber-200',
                                            'normal' => 'bg-blue-100 text-blue-800 border-blue-200',
                                            default => 'bg-[#f5f5f7] text-[#1d1d1f] border-[#e7e7ea]',
                                        };
                                    @endphp
                                    <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold border {{ $priorityClass }}">
                                        {{ $ticket->priority->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-4">
                                    @php
                                        $statusClass = match($ticket->status->value) {
                                            'open' => 'bg-emerald-50 text-emerald-800 border-emerald-200',
                                            'assigned' => 'bg-blue-50 text-blue-800 border-blue-200',
                                            'in_progress' => 'bg-purple-50 text-purple-800 border-purple-200',
                                            'waiting' => 'bg-amber-50 text-amber-800 border-amber-200',
                                            'completed' => 'bg-[#dce8e2] text-[#315c50] border-[#315c50]/20',
                                            'closed' => 'bg-[#f5f5f7] text-[#6e6e73] border-[#e7e7ea]',
                                            default => 'bg-[#f5f5f7] text-[#1d1d1f] border-[#e7e7ea]',
                                        };
                                    @endphp
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold border {{ $statusClass }}">
                                        {{ $ticket->status->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 text-[#6e6e73]">
                                    {{ $ticket->assignedTechnician?->name ?? ($ticket->contractor_name ? 'Contractor: '.$ticket->contractor_name : 'Unassigned') }}
                                </td>
                                <td class="px-5 py-4 font-mono font-medium text-[#1d1d1f]">
                                    {{ number_format((float) ($ticket->actual_cost_etb > 0 ? $ticket->actual_cost_etb : $ticket->estimated_cost_etb), 2) }}
                                </td>
                                <td class="px-5 py-4 text-right">
                                    <a href="{{ route('maintenance.show', $ticket->uuid) }}" class="inline-flex items-center px-3.5 py-1.5 rounded-full bg-[#dce8e2] text-[#315c50] hover:bg-[#315c50] hover:text-white font-semibold transition">
                                        View &rarr;
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-5 py-12 text-center text-[#6e6e73]">
                                    <p class="text-sm">No maintenance requests found.</p>
                                    <a href="{{ route('maintenance.create') }}" class="inline-block mt-3 text-[#315c50] font-semibold hover:underline">
                                        + Submit a maintenance issue
                                    </a>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($tickets->hasPages())
                <div class="p-4 border-t border-[#e7e7ea]">
                    {{ $tickets->links() }}
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
