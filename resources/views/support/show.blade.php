<x-ere.dashboard-shell
    :title="$ticket->subject"
    :subtitle="__('Ticket :code support thread', ['code' => $ticket->ticket_code])"
    :activeWorkspace="($isStaff ?? false) ? 'admin' : 'personal'"
    activeNav="overview"
    :breadcrumbs="[
        ['label' => __('Support Desk'), 'url' => route('support.tickets.index')],
        ['label' => $ticket->ticket_code]
    ]"
>
    <x-slot:actions>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ in_array($ticket->priority, ['high', 'urgent']) ? 'bg-rose-500/20 text-rose-200 border border-rose-400/35' : 'bg-white/10 text-white border border-white/20' }}">
                {{ $ticket->priority }} {{ __('Priority') }}
            </span>
            <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ $ticket->status === 'resolved' || $ticket->status === 'closed' ? 'bg-[#f15a24]/25 text-[#ff9c73] border border-[#f15a24]/40' : ($ticket->status === 'in_progress' ? 'bg-sky-500/20 text-sky-200 border border-sky-400/35' : 'bg-white/10 text-white border border-white/20') }}">
                {{ str_replace('_', ' ', $ticket->status) }}
            </span>
        </div>
    </x-slot:actions>

    <div class="space-y-6 text-[var(--ink)]">
    <x-slot name="title">Ticket {{ $ticket->ticket_code }} — Support Desk | Ethiopian Real Estate Marketplace</x-slot>

    <div class="ere-dashboard-theme min-h-screen bg-[var(--bg)] pb-14 text-[var(--ink)]">
        <!-- Dark Architectural Navy Hero Banner -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 flex flex-wrap items-end justify-between gap-4">
                <div class="space-y-2">
                    <nav class="haven-breadcrumb mb-0">
                        <a href="{{ route('support.tickets.index') }}">Support Desk</a>
                        <span>/</span>
                        <span class="font-mono font-semibold">{{ $ticket->ticket_code }}</span>
                    </nav>
                    <div class="flex items-center gap-3">
                        <h1 class="font-display text-2xl sm:text-4xl font-extrabold tracking-tight text-white">
                            {{ $ticket->subject }}
                        </h1>
                    </div>
                    <p class="text-xs text-white/75">
                        Submitted by <strong class="text-white">{{ $ticket->user?->name ?? 'User' }}</strong> on {{ $ticket->created_at->format('M d, Y • H:i') }}
                    </p>
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ in_array($ticket->priority, ['high', 'urgent']) ? 'bg-rose-500/20 text-rose-200 border border-rose-400/35' : 'bg-white/10 text-white border border-white/20' }}">
                        {{ $ticket->priority }} Priority
                    </span>
                    <span class="px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider {{ $ticket->status === 'resolved' || $ticket->status === 'closed' ? 'bg-[#f15a24]/25 text-[#ff9c73] border border-[#f15a24]/40' : ($ticket->status === 'in_progress' ? 'bg-sky-500/20 text-sky-200 border border-sky-400/35' : 'bg-white/10 text-white border border-white/20') }}">
                        {{ str_replace('_', ' ', $ticket->status) }}
                    </span>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-8 space-y-6">

        @if (session('success'))
            <div class="p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/20 text-[var(--accent)] text-sm font-medium haven-fade">
                {{ session('success') }}
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- Left 8 Cols: Ticket Details -->
            <div class="lg:col-span-8 haven-card haven-reveal p-6 sm:p-8 space-y-6">
                <div>
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)] mb-2">
                        Ticket Description
                    </h3>
                    <div class="haven-card-muted p-4 text-xs text-[var(--ink)] leading-relaxed whitespace-pre-line">
                        {{ $ticket->description }}
                    </div>
                </div>

                <div class="pt-4 border-t border-[var(--line)] grid grid-cols-2 sm:grid-cols-3 gap-4 text-xs">
                    <div>
                        <span class="text-[var(--muted)] block text-[11px]">Category</span>
                        <span class="font-semibold text-[var(--ink)] uppercase">{{ $ticket->category }}</span>
                    </div>
                    <div>
                        <span class="text-[var(--muted)] block text-[11px]">Ticket Code</span>
                        <span class="font-mono font-semibold text-[var(--ink)]">{{ $ticket->ticket_code }}</span>
                    </div>
                    <div>
                        <span class="text-[var(--muted)] block text-[11px]">Assigned Staff</span>
                        <span class="font-semibold text-[var(--ink)]">{{ $ticket->assignedStaff?->name ?? 'Unassigned' }}</span>
                    </div>
                </div>
            </div>

            <!-- Right 4 Cols: Staff Controls or Help Info -->
            <div class="lg:col-span-4 space-y-4">
                @if($isStaff)
                    <!-- Staff Workflow Actions -->
                    <div class="haven-card haven-reveal p-5 sm:p-6 space-y-4">
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-[var(--accent)]">
                            Staff Resolution Controls
                        </h3>

                        <form method="POST" action="{{ route('support.tickets.status.update', $ticket->uuid) }}" class="space-y-4 text-xs">
                            @csrf
                            <div>
                                <label class="block font-semibold text-[var(--ink)] mb-1.5">Update Status</label>
                                <select
                                    name="status"
                                    class="haven-select text-xs font-semibold"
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
                                class="w-full btn btn-primary haven-btn-press cursor-pointer"
                            >
                                Update Ticket Status
                            </button>
                        </form>

                        <p class="text-[11px] text-[var(--muted)] leading-relaxed">
                            Status changes are recorded in the audit trail per platform governance policies.
                        </p>
                    </div>
                @else
                    <div class="haven-card-muted haven-reveal p-5 sm:p-6 space-y-2 text-xs">
                        <h3 class="font-semibold text-[var(--ink)]">Ticket Resolution SLA</h3>
                        <p class="text-[var(--muted)] leading-relaxed">
                            Our support desk handles urgent priority tickets within 4 hours, and standard inquiries within 24 business hours.
                        </p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
