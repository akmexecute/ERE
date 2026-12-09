<x-ere.dashboard-shell
    :title="$ticket->title"
    :subtitle="__('Submitted on :date by :name', ['date' => $ticket->created_at->format('M d, Y H:i'), 'name' => $ticket->reporter->name])"
    activeWorkspace="company"
    activeNav="maintenance"
    :breadcrumbs="[
        ['label' => __('Maintenance Requests'), 'url' => route('maintenance.index')],
        ['label' => $ticket->ticket_code]
    ]"
>
    <x-slot:actions>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @php
                $statusClass = match($ticket->status->value) {
                    'open' => 'bg-emerald-500/20 text-emerald-200 border-emerald-400/35',
                    'assigned' => 'bg-sky-500/20 text-sky-200 border-sky-400/35',
                    'in_progress' => 'bg-purple-500/20 text-purple-200 border-purple-400/35',
                    'waiting' => 'bg-amber-500/20 text-amber-200 border-amber-400/35',
                    'completed' => 'bg-[#f15a24]/25 text-[#ff9c73] border-[#f15a24]/40',
                    'closed' => 'bg-white/10 text-white/80 border-white/20',
                    default => 'bg-white/10 text-white border-white/20',
                };
            @endphp
            <span class="px-3 py-1 rounded-full text-xs font-semibold border {{ $statusClass }}">
                {{ $ticket->status->label() }}
            </span>
            @if($ticket->status->value === 'open')
                <button
                    type="button"
                    @click="window.dispatchEvent(new CustomEvent('open-maintenance-transition', { detail: { targetStatus: 'assigned', modalTitle: 'Assign Technician or Contractor', requiresContractor: true, requiresCompletion: false, requiresClosure: false } }))"
                    class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                >
                    Assign Work Order
                </button>
                <button
                    type="button"
                    @click="window.dispatchEvent(new CustomEvent('open-maintenance-transition', { detail: { targetStatus: 'in_progress', modalTitle: 'Start Repair Directly', requiresContractor: false, requiresCompletion: false, requiresClosure: false } }))"
                    class="btn haven-btn-press text-xs cursor-pointer"
                >
                    Start Work
                </button>
                <button
                    type="button"
                    @click="window.dispatchEvent(new CustomEvent('open-maintenance-transition', { detail: { targetStatus: 'closed', modalTitle: 'Cancel / Reject Ticket', requiresContractor: false, requiresCompletion: false, requiresClosure: true } }))"
                    class="px-4 py-2 rounded-full border border-rose-200 dark:border-rose-800/40 bg-rose-50/70 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 hover:bg-rose-100 text-xs font-semibold transition cursor-pointer"
                >
                    Cancel Ticket
                </button>
            @elseif($ticket->status->value === 'assigned')
                <button
                    type="button"
                    @click="window.dispatchEvent(new CustomEvent('open-maintenance-transition', { detail: { targetStatus: 'in_progress', modalTitle: 'Commence Work on Ticket', requiresContractor: false, requiresCompletion: false, requiresClosure: false } }))"
                    class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                >
                    Mark In Progress
                </button>
                <button
                    type="button"
                    @click="window.dispatchEvent(new CustomEvent('open-maintenance-transition', { detail: { targetStatus: 'waiting', modalTitle: 'Hold for Parts or Tenant Access', requiresContractor: false, requiresCompletion: false, requiresClosure: false } }))"
                    class="px-4 py-2 rounded-full border border-amber-300 dark:border-amber-700 bg-amber-50/60 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 hover:bg-amber-100 text-xs font-semibold transition cursor-pointer"
                >
                    Place on Hold
                </button>
                <button
                    type="button"
                    @click="window.dispatchEvent(new CustomEvent('open-maintenance-transition', { detail: { targetStatus: 'completed', modalTitle: 'Record Resolution & Costs', requiresContractor: false, requiresCompletion: true, requiresClosure: false } }))"
                    class="btn haven-btn-press text-xs cursor-pointer"
                >
                    Mark Completed
                </button>
            @elseif($ticket->status->value === 'in_progress')
                <button
                    type="button"
                    @click="window.dispatchEvent(new CustomEvent('open-maintenance-transition', { detail: { targetStatus: 'waiting', modalTitle: 'Pause / Place on Hold', requiresContractor: false, requiresCompletion: false, requiresClosure: false } }))"
                    class="px-4 py-2 rounded-full border border-amber-300 dark:border-amber-700 bg-amber-50/60 dark:bg-amber-950/40 text-amber-800 dark:text-amber-300 hover:bg-amber-100 text-xs font-semibold transition cursor-pointer"
                >
                    Wait on Parts
                </button>
                <button
                    type="button"
                    @click="window.dispatchEvent(new CustomEvent('open-maintenance-transition', { detail: { targetStatus: 'completed', modalTitle: 'Record Resolution & Actual Cost', requiresContractor: false, requiresCompletion: true, requiresClosure: false } }))"
                    class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                >
                    Complete Work Order
                </button>
            @elseif($ticket->status->value === 'waiting')
                <button
                    type="button"
                    @click="window.dispatchEvent(new CustomEvent('open-maintenance-transition', { detail: { targetStatus: 'in_progress', modalTitle: 'Resume Work', requiresContractor: false, requiresCompletion: false, requiresClosure: false } }))"
                    class="btn haven-btn-press text-xs cursor-pointer"
                >
                    Resume Work
                </button>
                <button
                    type="button"
                    @click="window.dispatchEvent(new CustomEvent('open-maintenance-transition', { detail: { targetStatus: 'completed', modalTitle: 'Record Resolution & Cost', requiresContractor: false, requiresCompletion: true, requiresClosure: false } }))"
                    class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                >
                    Complete
                </button>
            @elseif($ticket->status->value === 'completed')
                <button
                    type="button"
                    @click="window.dispatchEvent(new CustomEvent('open-maintenance-transition', { detail: { targetStatus: 'closed', modalTitle: 'Sign Off & Close Ticket', requiresContractor: false, requiresCompletion: false, requiresClosure: true } }))"
                    class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                >
                    Sign Off &amp; Close
                </button>
                <button
                    type="button"
                    @click="window.dispatchEvent(new CustomEvent('open-maintenance-transition', { detail: { targetStatus: 'in_progress', modalTitle: 'Reopen Ticket for Incomplete Work', requiresContractor: false, requiresCompletion: false, requiresClosure: false } }))"
                    class="btn haven-btn-press text-xs cursor-pointer"
                >
                    Reopen Ticket
                </button>
            @elseif($ticket->status->value === 'closed')
                <span class="haven-pill-neutral inline-flex items-center gap-1.5">
                    <x-ere.icon name="lock" />
                    <span>Ticket Permanently Closed</span>
                </span>
            @endif
        </div>
    </x-slot:actions>

    <div
        class="space-y-8 text-[var(--ink)]"
        x-data="{
            transitionModal: false,
            targetStatus: '',
            modalTitle: '',
            requiresContractor: false,
            requiresCompletion: false,
            requiresClosure: false,
            openTransition(detail) {
                this.targetStatus = detail.targetStatus;
                this.modalTitle = detail.modalTitle;
                this.requiresContractor = Boolean(detail.requiresContractor);
                this.requiresCompletion = Boolean(detail.requiresCompletion);
                this.requiresClosure = Boolean(detail.requiresClosure);
                this.transitionModal = true;
            }
        }"
        @open-maintenance-transition.window="openTransition($event.detail)"
    >

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left 2 Cols: Details, Property, Costs, Resolution -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Main Request Card -->
                <div class="haven-card haven-reveal p-6 space-y-6">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--line)] pb-4">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Category:</span>
                            <span class="haven-pill-neutral">
                                {{ $ticket->category->label() }}
                            </span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Priority:</span>
                            <span class="text-xs font-semibold text-[var(--ink)]">
                                {{ $ticket->priority->label() }}
                            </span>
                        </div>
                    </div>

                    <div>
                        <h3 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)] mb-2">Description</h3>
                        <p class="text-sm text-[var(--ink)] leading-relaxed whitespace-pre-line">{{ $ticket->description }}</p>
                    </div>

                    @if($ticket->resolution_notes)
                        <div class="p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/20 space-y-1">
                            <h4 class="text-xs font-bold text-[var(--accent)] uppercase">Work Resolution Notes</h4>
                            <p class="text-xs text-[var(--ink)] leading-relaxed">{{ $ticket->resolution_notes }}</p>
                        </div>
                    @endif
                </div>

                <!-- Financial Breakdown & Costs -->
                <div class="haven-card haven-reveal p-6 space-y-4">
                    <h3 class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Maintenance Financials</h3>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                        <div class="haven-card-muted p-4">
                            <span class="text-[11px] text-[var(--muted)] block mb-1">Estimated Cost</span>
                            <span class="font-display text-lg font-bold text-[var(--ink)] tabular-nums">ETB {{ number_format((float) $ticket->estimated_cost_etb, 2) }}</span>
                        </div>
                        <div class="rounded-2xl bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173454] text-white p-4 border border-white/10">
                            <span class="text-[11px] text-white/65 block mb-1">Actual Cost</span>
                            <span class="font-display text-lg font-bold text-[#ff8e66] tabular-nums">ETB {{ number_format((float) $ticket->actual_cost_etb, 2) }}</span>
                        </div>
                        <div class="haven-card-muted p-4">
                            <span class="text-[11px] text-[var(--muted)] block mb-1">Billable Responsibility</span>
                            <span class="text-sm font-semibold text-[var(--ink)] capitalize">{{ $ticket->billable_party }}</span>
                        </div>
                    </div>
                </div>

                <!-- Operational History Timeline -->
                <div class="haven-card haven-reveal p-6 space-y-6">
                    <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                        <h3 class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Status History &amp; Audit Trail</h3>
                        <span class="text-xs font-mono text-[var(--muted)]">{{ $ticket->histories->count() }} events</span>
                    </div>

                    <div class="relative pl-6 space-y-6 before:absolute before:left-2 before:top-2 before:bottom-2 before:w-0.5 before:bg-[var(--line)]">
                        @foreach($ticket->histories as $history)
                            <div class="relative">
                                <div class="absolute -left-6 top-1 w-2.5 h-2.5 rounded-full bg-[var(--accent)] ring-4 ring-[var(--surface)]"></div>
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-1 text-xs">
                                    <div class="font-semibold text-[var(--ink)]">
                                        Status changed: <span class="capitalize text-[var(--muted)]">{{ str_replace('_', ' ', $history->from_status) }}</span> &rarr;
                                        <span class="capitalize text-[var(--accent)] font-bold">{{ str_replace('_', ' ', $history->to_status) }}</span>
                                    </div>
                                    <span class="text-[11px] text-[var(--muted)] font-mono">@ethDate($history->created_at) {{ $history->created_at->format('H:i') }}</span>
                                </div>
                                <p class="text-xs text-[var(--muted)] mt-1">{{ $history->notes }}</p>
                                <span class="text-[11px] text-[var(--muted)] block mt-0.5">By: {{ $history->actor?->name ?? 'System' }}</span>
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>

            <!-- Right Column: Property & Assignment Card -->
            <div class="space-y-6">
                <!-- Property Card -->
                <div class="haven-card haven-reveal p-6 space-y-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Property Details</h3>
                    <div>
                        <div class="font-display text-base font-semibold text-[var(--ink)]">{{ $ticket->property->title_en }}</div>
                        <div class="text-xs font-mono text-[var(--muted)] mt-0.5">{{ $ticket->property->property_code }}</div>
                    </div>
                    <div class="text-xs text-[var(--muted)] space-y-1.5 pt-2 border-t border-[var(--line)]">
                        <div><strong class="text-[var(--ink)]">City:</strong> {{ $ticket->property->city?->name_en ?? 'Addis Ababa' }}</div>
                        <div><strong class="text-[var(--ink)]">Owner:</strong> {{ $ticket->property->owner->name }} ({{ $ticket->property->owner->phone }})</div>
                    </div>
                </div>

                <!-- Assignment Card -->
                <div class="haven-card haven-reveal p-6 space-y-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Assigned Dispatch</h3>
                    @if($ticket->assignedTechnician)
                        <div class="flex items-center gap-3">
                            <div class="w-10 h-10 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] font-bold flex items-center justify-center text-sm shrink-0">
                                {{ strtoupper(substr($ticket->assignedTechnician->name, 0, 2)) }}
                            </div>
                            <div class="min-w-0">
                                <div class="text-sm font-semibold text-[var(--ink)]">{{ $ticket->assignedTechnician->name }}</div>
                                <div class="text-xs text-[var(--muted)]">Staff Technician • {{ $ticket->assignedTechnician->phone }}</div>
                            </div>
                        </div>
                    @elseif($ticket->contractor_name)
                        <div class="space-y-1 text-xs">
                            <div class="font-semibold text-[var(--ink)] text-sm">{{ $ticket->contractor_name }}</div>
                            <div class="text-[var(--muted)]">External Contractor</div>
                            @if($ticket->contractor_phone)
                                <div class="font-mono text-[var(--ink)] flex items-center gap-1.5"><x-ere.icon name="phone" class="text-[var(--accent)]" /> <span>{{ $ticket->contractor_phone }}</span></div>
                            @endif
                        </div>
                    @else
                        <div class="text-xs text-[var(--muted)] italic">No technician assigned yet.</div>
                    @endif
                </div>
            </div>
        </div>

        <!-- State Transition Modal -->
        <div
            x-show="transitionModal"
            x-cloak
            class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4"
        >
            <div
                @click.outside="transitionModal = false"
                class="haven-card haven-modal-in shadow-xl max-w-lg w-full p-6 space-y-5"
            >
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h3 class="font-display text-lg font-semibold text-[var(--ink)]" x-text="modalTitle"></h3>
                    <button type="button" @click="transitionModal = false" class="text-[var(--muted)] hover:text-[var(--ink)] font-bold text-lg cursor-pointer">&times;</button>
                </div>

                <form method="POST" action="{{ route('maintenance.transition', $ticket->uuid) }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="target_status" :value="targetStatus">

                    <!-- Contractor Assignment fields -->
                    <template x-if="requiresContractor">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Staff Technician (Optional)</label>
                                <select name="assigned_to_user_id" class="haven-select text-xs">
                                    <option value="">-- Choose internal technician --</option>
                                    @foreach($technicians as $tech)
                                        <option value="{{ $tech->id }}">{{ $tech->name }} ({{ $tech->phone }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">OR External Contractor Name</label>
                                <input type="text" name="contractor_name" placeholder="e.g. Addis Electrical Solutions" class="haven-input text-xs">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Contractor Phone</label>
                                <input type="text" name="contractor_phone" placeholder="+251 9..." class="haven-input text-xs">
                            </div>
                        </div>
                    </template>

                    <!-- Completion fields -->
                    <template x-if="requiresCompletion">
                        <div class="space-y-4">
                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Actual Incurred Cost (ETB) <span class="text-rose-600">*</span></label>
                                <input type="number" step="0.01" name="actual_cost_etb" required value="{{ $ticket->estimated_cost_etb > 0 ? $ticket->estimated_cost_etb : '0.00' }}" class="haven-input text-xs font-mono">
                            </div>
                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Resolution Summary <span class="text-rose-600">*</span></label>
                                <textarea name="resolution_notes" required rows="3" placeholder="Describe the parts replaced and verified repair..." class="haven-textarea text-xs"></textarea>
                            </div>
                        </div>
                    </template>

                    <!-- Notes -->
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Action Notes / Reason</label>
                        <textarea name="notes" rows="2" placeholder="Provide operational notes for this transition..." class="haven-textarea text-xs"></textarea>
                    </div>

                    <div class="pt-3 border-t border-[var(--line)] flex items-center justify-end gap-2">
                        <button type="button" @click="transitionModal = false" class="btn haven-btn-press text-xs cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-primary haven-btn-press text-xs cursor-pointer">
                            Confirm Transition
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
