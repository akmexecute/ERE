<x-ere.dashboard-shell
    :title="$isStaff ? __('National Support & Inquiry Helpdesk') : __('Customer Support Tickets')"
    :subtitle="$isStaff ? __('Manage, assign, and resolve user inquiries, verification questions, and platform reports.') : __('Submit and track support inquiries for account, booking, verification, or technical assistance.')"
    :activeWorkspace="$isStaff ? 'admin' : 'personal'"
    activeNav="overview"
    :breadcrumbs="[
        ['label' => __('Account'), 'url' => route('dashboard')],
        ['label' => __('Support Desk')]
    ]"
>
    <x-slot:actions>
        <a
            href="{{ route('support.tickets.create') }}"
            class="btn btn-primary haven-btn-press flex items-center gap-1.5 whitespace-nowrap"
        >
            <x-ere.icon name="plus" />
            <span>{{ __('Submit New Ticket') }}</span>
        </a>
    </x-slot:actions>

    <div class="space-y-6 text-[var(--ink)]">

        @if (session('success'))
            <div class="p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/20 text-[var(--accent)] text-sm font-medium haven-fade">
                {{ session('success') }}
            </div>
        @endif

        @if($tickets->isEmpty())
            <div class="haven-card haven-reveal p-12 text-center max-w-md mx-auto space-y-4 my-8">
                <div class="w-16 h-16 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] flex items-center justify-center mx-auto">
                    <x-ere.icon name="ticket" />
                </div>
                <h2 class="font-display text-lg font-semibold text-[var(--ink)]">No Support Tickets</h2>
                <p class="text-xs text-[var(--muted)] leading-relaxed">
                    Have a question regarding listing verification, payments, or account settings? Our support officers are here to help.
                </p>
                <div class="pt-2">
                    <a
                        href="{{ route('support.tickets.create') }}"
                        class="btn btn-primary haven-btn-press inline-block"
                    >
                        Create Support Ticket
                    </a>
                </div>
            </div>
        @else
            <div class="haven-table-wrap haven-reveal">
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse text-xs">
                        <thead>
                            <tr class="bg-[var(--surface-2)] text-[var(--muted)] border-b border-[var(--line)] uppercase tracking-wider text-[11px]">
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
                        <tbody class="divide-y divide-[var(--line)] text-[var(--ink)]">
                            @foreach($tickets as $ticket)
                                <tr class="hover:bg-[var(--surface-2)]/70 transition">
                                    <td class="py-3.5 px-6 font-mono font-semibold text-[var(--ink)]">
                                        {{ $ticket->ticket_code }}
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <div class="font-semibold text-[var(--ink)] max-w-xs truncate">
                                            {{ $ticket->subject }}
                                        </div>
                                        <span class="haven-pill-neutral uppercase mt-1 text-[10px]">
                                            {{ $ticket->category }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ in_array($ticket->priority, ['high', 'urgent']) ? 'bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/40' : 'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]' }}">
                                            {{ $ticket->priority }}
                                        </span>
                                    </td>
                                    <td class="py-3.5 px-4">
                                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $ticket->status === 'resolved' || $ticket->status === 'closed' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : ($ticket->status === 'in_progress' ? 'bg-sky-50 dark:bg-sky-950/40 text-sky-800 dark:text-sky-300 border border-sky-200 dark:border-sky-800/40' : 'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]') }}">
                                            {{ str_replace('_', ' ', $ticket->status) }}
                                        </span>
                                    </td>
                                    @if($isStaff)
                                        <td class="py-3.5 px-4 text-[var(--muted)]">
                                            {{ $ticket->user?->name ?? 'User #' . $ticket->user_id }}
                                        </td>
                                        <td class="py-3.5 px-4 text-[var(--muted)]">
                                            {{ $ticket->assignedStaff?->name ?? 'Unassigned' }}
                                        </td>
                                    @endif
                                    <td class="py-3.5 px-4 text-[var(--muted)] text-[11px]">
                                        {{ $ticket->created_at->format('M d, Y') }}
                                    </td>
                                    <td class="py-3.5 px-6 text-right">
                                        <a
                                            href="{{ route('support.tickets.show', $ticket->uuid) }}"
                                            class="inline-flex items-center px-3.5 py-1.5 rounded-full bg-[var(--accent-soft)] hover:bg-[var(--accent)] text-[var(--accent)] hover:text-white font-semibold transition"
                                        >
                                            View →
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="p-4 border-t border-[var(--line)]">
                    {{ $tickets->links() }}
                </div>
            </div>
        @endif
    </div>
</x-ere.dashboard-shell>
