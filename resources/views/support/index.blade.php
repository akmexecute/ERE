<x-app-layout>
    <x-slot name="title">Customer Support Tickets — Ethiopian Real Estate Marketplace</x-slot>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-6">
        <!-- Header -->
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <nav class="flex items-center gap-2 text-xs text-[#6e6e73] mb-1">
                    <a href="{{ route('dashboard') }}" class="text-[#315c50] hover:underline font-medium">Account</a>
                    <span>/</span>
                    <span class="text-[#1d1d1f] font-semibold">Support Desk</span>
                </nav>
                <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-[#1d1d1f]">
                    {{ $isStaff ? 'National Support & Inquiry Helpdesk' : 'Customer Support Tickets' }}
                </h1>
                <p class="text-xs text-[#6e6e73] mt-1">
                    {{ $isStaff ? 'Manage, assign, and resolve user inquiries, verification questions, and platform reports.' : 'Submit and track support inquiries for account, booking, verification, or technical assistance.' }}
                </p>
            </div>

            <div class="flex items-center gap-2">
                <a
                    href="{{ route('support.tickets.create') }}"
                    class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold shadow-xs transition flex items-center gap-1.5"
                >
                    <span>➕</span>
                    <span>Submit New Ticket</span>
                </a>
            </div>
        </div>

        @if (session('success'))
            <div class="p-4 rounded-xl bg-emerald-50 border border-emerald-200 text-emerald-800 text-sm font-medium">
                {{ session('success') }}
            </div>
        @endif

        @if($tickets->isEmpty())
            <div class="ere-panel p-12 text-center max-w-md mx-auto space-y-4 my-8">
                <div class="w-16 h-16 rounded-full bg-[#dce8e2] text-[#315c50] flex items-center justify-center text-3xl mx-auto">
                    🎫
                </div>
                <h2 class="text-lg font-semibold text-[#1d1d1f]">No Support Tickets</h2>
                <p class="text-xs text-[#6e6e73] leading-relaxed">
                    Have a question regarding listing verification, payments, or account settings? Our support officers are here to help.
                </p>
                <div class="pt-2">
                    <a
                        href="{{ route('support.tickets.create') }}"
                        class="inline-block px-5 py-2.5 rounded-full bg-[#1d1d1f] text-white text-xs font-semibold hover:bg-[#315c50] transition shadow-xs"
                    >
                        Create Support Ticket
                    </a>
                </div>
            </div>
        @else
            <div class="ere-table-shell">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-[#f5f5f7] text-[#6e6e73] border-b border-[#e7e7ea] uppercase tracking-wider text-[11px]">
                                <th class="py-3.5 px-6 font-bold">Ticket Code</th>
                                <th class="py-3.5 px-4 font-bold">Subject &amp; Category</th>
                                <th class="py-3.5 px-4 font-bold">Priority</th>
                                <th class="py-3.5 px-4 font-bold">Status</th>
                                @if($isStaff)
                                    <th class="py-3.5 px-4 font-bold">User</th>
                                    <th class="py-3.5 px-4 font-bold">Assigned Staff</th>
                                @endif
                                <th class="py-3.5 px-4 font-bold">Created</th>
                                <th class="py-3.5 px-6 font-bold text-right">Action</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#e7e7ea] text-[#1d1d1f]">
                            @foreach($tickets as $ticket)
                                <tr class="hover:bg-[#f5f5f7]/70 transition">
                                    <td class="py-3.5 px-6 font-mono font-semibold text-[#1d1d1f]">
                                        {{ $ticket->ticket_code }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-[#1d1d1f] max-w-xs truncate">
                                            {{ $ticket->subject }}
                                        </div>
                                        <span class="inline-block px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#f5f5f7] border border-[#e7e7ea] text-[#6e6e73] uppercase mt-1">
                                            {{ $ticket->category }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ in_array($ticket->priority, ['high', 'urgent']) ? 'bg-rose-50 text-rose-700 border border-rose-200' : 'bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea]' }}">
                                            {{ $ticket->priority }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $ticket->status === 'resolved' || $ticket->status === 'closed' ? 'bg-[#dce8e2] text-[#315c50]' : ($ticket->status === 'in_progress' ? 'bg-sky-50 text-sky-800 border border-sky-200' : 'bg-[#ece8df] text-[#1d1d1f]') }}">
                                            {{ str_replace('_', ' ', $ticket->status) }}
                                        </span>
                                    </td>
                                    @if($isStaff)
                                        <td class="py-3.5 px-4 text-[#6e6e73]">
                                            {{ $ticket->user?->name ?? 'User #' . $ticket->user_id }}
                                        </td>
                                        <td class="py-3.5 px-4 text-[#6e6e73]">
                                            {{ $ticket->assignedStaff?->name ?? 'Unassigned' }}
                                        </td>
                                    @endif
                                    <td class="py-3.5 px-4 text-[#6e6e73] text-[11px]">
                                        {{ $ticket->created_at->format('M d, Y') }}
                                    </td>
                                    <td class="py-3.5 px-6 text-right">
                                        <a
                                            href="{{ route('support.tickets.show', $ticket->uuid) }}"
                                            class="inline-flex items-center px-3.5 py-1.5 rounded-full bg-[#dce8e2] hover:bg-[#315c50] text-[#315c50] hover:text-white font-semibold transition"
                                        >
                                            View →
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-[#e7e7ea]">
                    {{ $tickets->links() }}
                </div>
            </div>
        @endif
    </div>
</x-app-layout>
