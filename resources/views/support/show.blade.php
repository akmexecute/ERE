<x-app-layout>
    <x-slot name="title">Ticket {{ $ticket->ticket_code }} — Support Desk | Ethiopian Real Estate Marketplace</x-slot>

    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs text-[#6e6e73] mb-1">
                    <a href="{{ route('support.tickets.index') }}" class="text-[#315c50] hover:underline font-medium">Support Desk</a>
                    <span>/</span>
                    <span class="font-mono text-[#1d1d1f] font-semibold">{{ $ticket->ticket_code }}</span>
                </nav>
                <div class="flex items-center gap-3">
                    <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-[#1d1d1f]">
                        {{ $ticket->subject }}
                    </h1>
                </div>
                <p class="text-xs text-[#6e6e73] mt-1">
                    Submitted by <strong>{{ $ticket->user?->name ?? 'User' }}</strong> on {{ $ticket->created_at->format('M d, Y • H:i') }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ in_array($ticket->priority, ['high', 'urgent']) ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea]' }}">
                    {{ $ticket->priority }} Priority
                </span>
                <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ $ticket->status === 'resolved' || $ticket->status === 'closed' ? 'bg-[#dce8e2] text-[#315c50]' : ($ticket->status === 'in_progress' ? 'bg-sky-50 text-sky-800 border border-sky-200' : 'bg-[#ece8df] text-[#1d1d1f]') }}">
                    {{ str_replace('_', ' ', $ticket->status) }}
                </span>
            </div>
        </div>

        @if (session('success'))
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Left 8 Cols: Ticket Details -->
            <div class="lg:col-span-8 ere-panel p-6 sm:p-8 space-y-6">
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73] mb-2">
                        Ticket Description
                    </h3>
                    <div class="p-4 rounded-2xl bg-[#f5f5f7] text-xs text-[#1d1d1f] leading-relaxed whitespace-pre-line border border-[#e7e7ea]">
                        {{ $ticket->description }}
                    </div>
                </div>

                <div class="pt-4 border-t border-[#e7e7ea] grid grid-cols-2 sm:grid-cols-3 gap-4 text-xs">
                    <div>
                        <span class="text-[#6e6e73] block text-[11px]">Category</span>
                        <span class="font-semibold text-[#1d1d1f] uppercase">{{ $ticket->category }}</span>
                    </div>
                    <div>
                        <span class="text-[#6e6e73] block text-[11px]">Ticket Code</span>
                        <span class="font-mono font-semibold text-[#1d1d1f]">{{ $ticket->ticket_code }}</span>
                    </div>
                    <div>
                        <span class="text-[#6e6e73] block text-[11px]">Assigned Staff</span>
                        <span class="font-semibold text-[#1d1d1f]">{{ $ticket->assignedStaff?->name ?? 'Unassigned' }}</span>
                    </div>
                </div>
            </div>

            <!-- Right 4 Cols: Staff Controls or Help Info -->
            <div class="lg:col-span-4 space-y-4">
                @if($isStaff)
                    <!-- Staff Workflow Actions -->
                    <div class="ere-panel p-5 sm:p-6 space-y-4">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-[#315c50]">
                            Staff Resolution Controls
                        </h3>

                        <form method="POST" action="{{ route('support.tickets.status.update', $ticket->uuid) }}" class="space-y-4 text-xs">
                            @csrf
                            <div>
                                <label class="block font-semibold text-[#1d1d1f] mb-1">Update Status</label>
                                <select
                                    name="status"
                                    class="ere-input w-full text-xs font-semibold py-2"
                                >
                                    @foreach($validStatuses as $st)
                                        <option value="{{ $st }}" {{ $ticket->status === $st ? 'selected' : '' }}>
                                            {{ ucfirst(str_replace('_', ' ', $st)) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <button
                                type="submit"
                                class="w-full py-2.5 px-5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold shadow-xs transition"
                            >
                                Update Ticket Status
                            </button>
                        </form>

                        <p class="text-[11px] text-[#6e6e73] leading-relaxed">
                            Status changes are recorded in the audit trail per platform governance policies.
                        </p>
                    </div>
                @else
                    <div class="ere-panel p-5 sm:p-6 space-y-2 text-xs bg-[#ece8df] border-[#e7e7ea]">
                        <h3 class="font-semibold text-[#1d1d1f]">Ticket Resolution SLA</h3>
                        <p class="text-[#6e6e73] leading-relaxed">
                            Our support desk handles urgent priority tickets within 4 hours, and standard inquiries within 24 business hours.
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
