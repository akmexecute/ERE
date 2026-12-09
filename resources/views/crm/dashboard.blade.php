<x-ere.dashboard-shell
    :title="__('Agent CRM & Negotiation Room')"
    :subtitle="__('Manage client inquiries, viewing schedules, CRM pipeline velocity, and multi-round offer negotiations.')"
    activeWorkspace="agent"
    activeNav="crm"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => __('Agent CRM')]
    ]"
>
    <x-slot:actions>
        <a
            href="{{ route('listings.create') }}"
            class="btn btn-primary haven-btn-press text-xs flex items-center gap-1.5"
        >
            <span>+</span>
            <span>{{ __('Add Listing') }}</span>
        </a>
    </x-slot:actions>

    <div
        x-data="{
            selectedBranch: @js($selectedBranch ?? 'ALL'),
            askingPriceEtb: @js($askingPriceEtb ?? 25000000),
            counterAmountEtb: 23500000,
            customCounterInput: 23600000,
            commissionSalePrice: 20000000,
            commissionRatePct: 2.0,
            agentSplitPct: 60.0,
            awaitingParty: @js($awaitingParty ?? 'buyer'),
            offerStatus: @js($offerStatus ?? 'countered'),
            negotiationMessage: '',

            // Branch dataset (SRS Section 100 Multi-Branch Hierarchy)
            branches: @js($branches ?? []),

            // SRS Section 77 Exact Negotiation History Chain: 25M -> 22M -> 24M -> 23M -> 23.5M
            negotiationHistory: @js(!empty($negotiationHistory) ? $negotiationHistory : [
                ['round' => 1, 'party' => 'buyer', 'label' => 'Buyer Initial Offer', 'amount' => 22000000, 'time' => '14:20', 'note' => 'Based on recent Bole comps'],
                ['round' => 2, 'party' => 'seller', 'label' => 'Seller Counteroffer', 'amount' => 24000000, 'time' => '17:05', 'note' => 'Includes premium Italian finishes & generator'],
                ['round' => 3, 'party' => 'buyer', 'label' => 'Buyer Counteroffer', 'amount' => 23000000, 'time' => '09:30', 'note' => 'Willing to expedite cash transfer via CBE'],
                ['round' => 4, 'party' => 'seller', 'label' => 'Seller Counteroffer', 'amount' => 23500000, 'time' => '11:45', 'note' => 'Final seller bottom line with transfer tax split']
            ]),

            // SRS Section 97 & 98 CRM Pipeline Leads
            leads: @js(!empty($leads) ? $leads : []),

            // SRS Section 71 & 72 Property Viewings
            viewings: @js(!empty($viewings) ? $viewings : []),

            get filteredLeads() {
                if (this.selectedBranch === 'ALL') return this.leads;
                return this.leads.filter(l => l.branch === this.selectedBranch);
            },

            get currentOfferAmount() {
                if (this.negotiationHistory.length === 0) return 0;
                return this.negotiationHistory[this.negotiationHistory.length - 1].amount;
            },

            get currentDiscountEtb() {
                return Math.max(0, this.askingPriceEtb - this.currentOfferAmount);
            },

            get currentDiscountPct() {
                if (this.askingPriceEtb <= 0) return 0;
                return ((this.currentDiscountEtb / this.askingPriceEtb) * 100).toFixed(1);
            },

            get computedCommissionTotal() {
                return (this.commissionSalePrice * (this.commissionRatePct / 100));
            },

            get computedAgentShare() {
                return (this.computedCommissionTotal * (this.agentSplitPct / 100));
            },

            get computedCompanyShare() {
                return (this.computedCommissionTotal - this.computedAgentShare);
            },

            submitCounterturn(actor, action) {
                if (this.offerStatus === 'accepted' || this.offerStatus === 'rejected') {
                    alert('This negotiation session is already closed.');
                    return;
                }

                if (actor === this.awaitingParty && action === 'accept') {
                    this.offerStatus = 'accepted';
                    this.negotiationHistory.push({
                        round: this.negotiationHistory.length + 1,
                        party: actor,
                        label: (actor === 'buyer' ? 'Buyer Accepted Deal' : 'Seller Accepted Deal'),
                        amount: this.currentOfferAmount,
                        time: 'Just now • ' + new Date().toLocaleTimeString(),
                        note: 'Contract execution initiated at ETB ' + this.currentOfferAmount.toLocaleString()
                    });
                    this.awaitingParty = 'closed';
                    return;
                }

                if (action === 'reject') {
                    this.offerStatus = 'rejected';
                    this.negotiationHistory.push({
                        round: this.negotiationHistory.length + 1,
                        party: actor,
                        label: (actor === 'buyer' ? 'Buyer Rejected' : 'Seller Rejected'),
                        amount: this.currentOfferAmount,
                        time: 'Just now • ' + new Date().toLocaleTimeString(),
                        note: 'Negotiation terminated without agreement'
                    });
                    this.awaitingParty = 'closed';
                    return;
                }

                // Counteroffer turn
                const amt = parseFloat(this.customCounterInput);
                if (!amt || amt <= 0) {
                    alert('Please enter a valid positive ETB amount.');
                    return;
                }

                const nextRound = this.negotiationHistory.length + 1;
                this.negotiationHistory.push({
                    round: nextRound,
                    party: actor,
                    label: (actor === 'buyer' ? 'Buyer Counteroffer' : 'Seller Counteroffer'),
                    amount: amt,
                    time: 'Just now • ' + new Date().toLocaleTimeString(),
                    note: this.negotiationMessage || ('Round ' + nextRound + ' counterturn')
                });

                this.negotiationMessage = '';
                this.offerStatus = 'countered';
                this.awaitingParty = (actor === 'buyer' ? 'seller' : 'buyer');
                this.customCounterInput = actor === 'buyer' ? (amt + 250000) : (amt - 250000);
            },

            advanceLead(leadCode) {
                const lead = this.leads.find(l => l.code === leadCode);
                if (!lead) return;

                const stages = ['new_lead', 'contacted', 'qualified', 'viewing', 'negotiation', 'offer', 'closed'];
                const currentIndex = stages.indexOf(lead.stage);
                if (currentIndex >= 0 && currentIndex < stages.length - 1) {
                    lead.stage = stages[currentIndex + 1];
                }
            }
        }"
        class="space-y-6"
    >
        <!-- Multi-Branch Oversight & Selector Bar (SRS Section 100) -->
        <div class="haven-card p-5 flex flex-col md:flex-row md:items-center justify-between gap-4 haven-fade">
            <div class="space-y-1">
                <div class="haven-pill text-[11px]">
                    <span class="w-1.5 h-1.5 rounded-full bg-[var(--accent)]"></span>
                    <span>Phase 3 • Agency Network &amp; CRM</span>
                </div>
                <p class="text-xs sm:text-sm text-[var(--muted)] max-w-3xl leading-relaxed">
                    Multi-branch oversight for Addis Ababa, Harar, Jijiga, and Dire Dawa across lead acquisition sources, viewing schedules, and the immutable offer negotiation ladder.
                </p>
            </div>

            <!-- SRS Section 100: Branch Switcher -->
            <div class="rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] p-3.5 flex flex-col gap-1.5 w-full md:w-auto md:min-w-[280px] shrink-0">
                <div class="flex items-center justify-between">
                    <label class="text-[11px] font-semibold text-[var(--muted)] uppercase tracking-wider">Operational Branch</label>
                    <span class="w-2 h-2 rounded-full bg-[var(--accent)]"></span>
                </div>
                <select
                    x-model="selectedBranch"
                    class="haven-select text-xs font-semibold"
                >
                    <template x-for="b in branches" :key="b.code">
                        <option :value="b.code" x-text="b.name"></option>
                    </template>
                </select>
                <span class="text-[11px] text-[var(--muted)] font-medium" x-show="selectedBranch !== 'ALL'">
                    Filtering activity for <strong class="text-[var(--ink)]" x-text="selectedBranch"></strong>
                </span>
                <span class="text-[11px] text-[var(--muted)] font-medium" x-show="selectedBranch === 'ALL'">
                    Showing consolidated Ethiopian network activity
                </span>
            </div>
        </div>

        <!-- SRS Section 96 Exact Agent CRM Dashboard KPI Strip -->
        <div class="haven-stagger grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
            <div class="haven-card-hover p-6">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Total Leads</span>
                <div class="font-display text-3xl font-semibold text-[var(--ink)] mt-2 tabular-nums">{{ number_format($stats['kpis']['total_leads']) }}</div>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-1.5 text-xs">
                    <span class="haven-pill whitespace-nowrap">10 Channels</span>
                    <span class="text-[var(--muted)] font-mono text-[11px] whitespace-nowrap">SRS §97</span>
                </div>
            </div>

            <div class="haven-card-hover p-6">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">New Leads</span>
                <div class="font-display text-3xl font-semibold text-[var(--ink)] mt-2 tabular-nums">{{ number_format($stats['kpis']['new_leads']) }}</div>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-1.5 text-xs">
                    <span class="text-sky-800 dark:text-sky-300 font-semibold bg-sky-50 dark:bg-sky-950/40 border border-sky-200 dark:border-sky-800/40 px-2.5 py-0.5 rounded-full whitespace-nowrap">Awaiting Contact</span>
                    <span class="text-[var(--muted)] font-mono text-[11px] whitespace-nowrap">SRS §98</span>
                </div>
            </div>

            <div class="haven-card-hover p-6">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Viewings</span>
                <div class="font-display text-3xl font-semibold text-[var(--ink)] mt-2 tabular-nums">{{ number_format($stats['kpis']['viewings_count']) }}</div>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-1.5 text-xs">
                    <span class="haven-pill-neutral whitespace-nowrap">Confirmed Visits</span>
                    <span class="text-[var(--muted)] font-mono text-[11px] whitespace-nowrap">SRS §72</span>
                </div>
            </div>

            <div class="haven-card-hover p-6">
                <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider">Active Offers</span>
                <div class="font-display text-3xl font-semibold text-[var(--ink)] mt-2 tabular-nums">{{ number_format($stats['kpis']['active_offers_count']) }}</div>
                <div class="mt-3 flex flex-wrap items-center justify-between gap-1.5 text-xs">
                    <span class="haven-pill whitespace-nowrap">In Ladder</span>
                    <span class="text-[var(--muted)] font-mono text-[11px] whitespace-nowrap">SRS §77</span>
                </div>
            </div>

            <div class="bg-gradient-to-br from-[#0e2238] to-[#173454] text-white rounded-[20px] p-6 shadow-md col-span-2 sm:col-span-1 border border-white/10">
                <span class="text-xs font-semibold text-white/70 uppercase tracking-wider">Closed Deals</span>
                <div class="font-display text-3xl font-extrabold text-[#ff8e66] mt-2 tabular-nums">{{ number_format($stats['kpis']['closed_deals_count']) }}</div>
                <div class="mt-3 flex items-center justify-between text-xs">
                    <span class="text-white/80 font-mono text-[11px]">ETB {{ number_format($stats['kpis']['recorded_commission_etb'] > 0 ? $stats['kpis']['recorded_commission_etb'] : $stats['kpis']['estimated_commission_etb']) }}</span>
                    <span class="text-[#ff8e66] font-semibold text-[11px]">{{ $stats['kpis']['recorded_commission_etb'] > 0 ? 'Recorded' : 'Estimated' }}</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Left 7 Cols: SRS Section 98 CRM Pipeline & Lead Source Tracker -->
            <div class="lg:col-span-7 space-y-6 min-w-0">
                <!-- Lead Pipeline Board -->
                <div class="haven-card haven-reveal p-6 sm:p-7 space-y-6">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] pb-5">
                        <div>
                            <h2 class="font-display text-xl font-semibold text-[var(--ink)]">CRM Lead Pipeline</h2>
                            <p class="text-xs text-[var(--muted)] mt-1">
                                Sequential progression: New Lead → Contacted → Qualified → Viewing → Negotiation → Offer → Closed
                            </p>
                        </div>
                        <span class="haven-pill-neutral" x-text="filteredLeads.length + ' Active Leads'"></span>
                    </div>

                    <!-- Pipeline Stage Ribbon Guide -->
                    <div class="overflow-x-auto">
                        <div class="min-w-[420px] grid grid-cols-7 text-center text-[10px] font-semibold text-[var(--muted)] bg-[var(--surface-2)] rounded-full p-1.5 border border-[var(--line)]">
                            <span class="py-1">New</span>
                            <span class="py-1">Contact</span>
                            <span class="py-1">Qual</span>
                            <span class="py-1">Viewing</span>
                            <span class="py-1">Negot.</span>
                            <span class="py-1">Offer</span>
                            <span class="py-1 text-[var(--accent)] font-bold">Closed</span>
                        </div>
                    </div>

                    <!-- Lead Cards -->
                    <div class="space-y-3">
                        <template x-for="lead in filteredLeads" :key="lead.code">
                            <div class="p-4 sm:p-5 rounded-2xl border border-[var(--line)] bg-[var(--surface-2)]/60 hover:bg-[var(--surface)] hover:border-[var(--accent)]/30 shadow-xs transition-all flex flex-col md:flex-row md:items-center justify-between gap-4">
                                <div class="space-y-1.5 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs font-semibold text-[var(--muted)]" x-text="lead.code"></span>
                                        <strong class="text-sm font-semibold text-[var(--ink)]" x-text="lead.client"></strong>
                                        <span
                                            :class="{
                                                'bg-sky-100 text-sky-800 dark:bg-sky-950/50 dark:text-sky-300': lead.source === 'telegram',
                                                'bg-[var(--accent-soft)] text-[var(--accent)]': lead.source === 'whatsapp' || lead.source === 'website',
                                                'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300': lead.source === 'walk_in',
                                                'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]': lead.source === 'portal_referral'
                                            }"
                                            class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider"
                                            x-text="lead.source"
                                        ></span>
                                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-[var(--surface)] text-[var(--muted)] font-mono border border-[var(--line)]" x-text="lead.branch"></span>
                                    </div>
                                    <p class="text-xs text-[var(--muted)] font-medium" x-text="lead.property"></p>
                                    <div class="flex flex-wrap items-center gap-3 text-xs text-[var(--muted)]">
                                        <span>Target: <strong class="text-[var(--ink)]" x-text="lead.budget"></strong></span>
                                        <span>•</span>
                                        <span>Next: <span class="font-medium text-[var(--ink)]" x-text="lead.followUp"></span></span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 self-start md:self-center shrink-0">
                                    <span
                                        :class="{
                                            'bg-[var(--surface)] text-[var(--ink)] border border-[var(--line)]': lead.stage === 'new_lead',
                                            'bg-sky-100 text-sky-800 dark:bg-sky-950/50 dark:text-sky-300': lead.stage === 'contacted' || lead.stage === 'qualified',
                                            'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300': lead.stage === 'viewing',
                                            'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]': lead.stage === 'negotiation' || lead.stage === 'offer',
                                            'bg-[var(--accent-soft)] text-[var(--accent)]': lead.stage === 'closed'
                                        }"
                                        class="px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wide"
                                        x-text="lead.stage.replace('_', ' ')"
                                    ></span>

                                    <button
                                        type="button"
                                        @click="advanceLead(lead.code)"
                                        x-show="lead.stage !== 'closed'"
                                        class="btn btn-primary haven-btn-press px-3.5 py-1.5 text-xs cursor-pointer"
                                        title="Advance to next SRS Section 98 stage"
                                    >
                                        Advance →
                                    </button>
                                </div>
                            </div>
                        </template>

                        <div x-show="filteredLeads.length === 0" class="p-8 text-center haven-card-muted border-dashed text-xs text-[var(--muted)]">
                            <p class="font-semibold text-[var(--ink)]">No CRM leads found for this branch selection.</p>
                            <p class="mt-1">Inbound inquiries and new client leads will appear here.</p>
                        </div>
                    </div>
                </div>

                <!-- SRS Section 71 & 72 Viewing Scheduler Strip -->
                <div class="haven-card haven-reveal p-6 sm:p-7 space-y-5">
                    <div class="flex items-center justify-between border-b border-[var(--line)] pb-4">
                        <div>
                            <h3 class="font-display text-lg font-semibold text-[var(--ink)]">Property Viewing Appointments</h3>
                            <p class="text-xs text-[var(--muted)] mt-0.5">Scheduled in-person and live video inspections across branches</p>
                        </div>
                        <span class="haven-pill">3 Today</span>
                    </div>

                    <div class="space-y-3">
                        <template x-for="v in viewings" :key="v.id">
                            <div class="p-4 rounded-2xl border border-[var(--line)] bg-[var(--surface-2)]/60 hover:bg-[var(--surface)] transition-all flex flex-wrap items-center justify-between gap-3 text-xs">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <strong class="text-[var(--ink)] text-sm font-semibold" x-text="v.client"></strong>
                                        <span class="px-2.5 py-0.5 rounded-full bg-[var(--surface)] text-[var(--ink)] text-[10px] font-semibold uppercase border border-[var(--line)]" x-text="v.type"></span>
                                        <span class="text-[var(--muted)] font-medium" x-text="'• ' + v.location"></span>
                                    </div>
                                    <p class="text-[var(--muted)] mt-1" x-text="v.property + ' (Assigned: ' + v.agent + ')'"></p>
                                </div>
                                <div class="text-right">
                                    <span class="font-semibold text-[var(--ink)] block text-sm" x-text="v.timeSlot"></span>
                                    <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-[var(--accent-soft)] text-[var(--accent)]" x-text="v.status"></span>
                                </div>
                            </div>
                        </template>

                        <div x-show="viewings.length === 0" class="p-6 text-center haven-card-muted border-dashed text-xs text-[var(--muted)]">
                            No viewing appointments scheduled for this selection.
                        </div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-5 space-y-6 min-w-0">
                <!-- SRS Section 76 & 77 Live Negotiation Room -->
                <div class="haven-card haven-reveal p-6 sm:p-7 space-y-5">
                    <div class="flex flex-wrap items-start justify-between gap-2 border-b border-[var(--line)] pb-4">
                        <div>
                            <span class="haven-pill font-mono text-[11px]">OFR-2026-000089</span>
                            <h3 class="font-display text-lg font-semibold text-[var(--ink)] mt-2">Live Offer Negotiation Room</h3>
                            <span class="text-xs text-[var(--muted)]">Bole Villa • Listed Asking Price</span>
                        </div>
                        <div class="text-right">
                            <div class="font-display text-xl font-semibold text-[var(--ink)] tabular-nums">
                                ETB <span x-text="askingPriceEtb.toLocaleString()"></span>
                            </div>
                            <span
                                :class="{
                                    'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300': offerStatus === 'countered' || offerStatus === 'submitted',
                                    'bg-[var(--accent-soft)] text-[var(--accent)]': offerStatus === 'accepted',
                                    'bg-rose-100 text-rose-800 dark:bg-rose-950/50 dark:text-rose-300': offerStatus === 'rejected'
                                }"
                                class="inline-block px-3 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider mt-1"
                                x-text="offerStatus"
                            ></span>
                        </div>
                    </div>

                    <!-- Current Negotiation Standing / Discount -->
                    <div class="haven-card-muted grid grid-cols-2 gap-3 p-4 text-xs">
                        <div>
                            <span class="text-[var(--muted)] block text-[11px] font-medium">Latest Offer Amount</span>
                            <strong class="font-display text-base font-semibold text-[var(--ink)] mt-0.5 block tabular-nums" x-text="'ETB ' + currentOfferAmount.toLocaleString()"></strong>
                        </div>
                        <div class="text-right">
                            <span class="text-[var(--muted)] block text-[11px] font-medium">Discount from Asking</span>
                            <strong class="font-display text-base font-semibold text-[var(--accent)] mt-0.5 block tabular-nums" x-text="'ETB ' + currentDiscountEtb.toLocaleString() + ' (' + currentDiscountPct + '%)'"></strong>
                        </div>
                    </div>

                    <!-- Immutable Ladder History List -->
                    <div class="space-y-2.5 max-h-[300px] overflow-y-auto pr-1">
                        <template x-for="step in negotiationHistory" :key="step.round">
                            <div
                                :class="step.party === 'buyer' ? 'bg-sky-50/70 dark:bg-sky-950/25 border-sky-200/70 dark:border-sky-800/40' : 'bg-[var(--accent-soft)]/40 border-[var(--accent)]/20'"
                                class="p-3.5 rounded-2xl border text-xs space-y-1.5 transition"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-1.5">
                                        <span
                                            :class="step.party === 'buyer' ? 'bg-sky-600' : 'bg-[var(--accent)]'"
                                            class="w-2 h-2 rounded-full inline-block"
                                        ></span>
                                        <strong class="text-[var(--ink)] font-semibold" x-text="'Round ' + step.round + ': ' + step.label"></strong>
                                    </div>
                                    <span class="text-xs font-mono font-semibold text-[var(--ink)]" x-text="'ETB ' + step.amount.toLocaleString()"></span>
                                </div>
                                <p class="text-[11px] text-[var(--muted)] italic" x-text="step.note"></p>
                                <span class="text-[10px] text-[var(--muted)] block" x-text="step.time"></span>
                            </div>
                        </template>
                    </div>

                    <!-- Interactive Turn Submission (Simulating Alternating Turns) -->
                    <div class="border-t border-[var(--line)] pt-4 space-y-3" x-show="offerStatus !== 'accepted' && offerStatus !== 'rejected'">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-[var(--muted)] font-medium">Turn to Respond:</span>
                            <span
                                :class="awaitingParty === 'buyer' ? 'bg-sky-100 text-sky-800 dark:bg-sky-950/50 dark:text-sky-300' : 'bg-[var(--accent-soft)] text-[var(--accent)]'"
                                class="px-3 py-0.5 rounded-full text-[11px] font-bold uppercase"
                                x-text="awaitingParty === 'buyer' ? 'Buyer Turn' : 'Seller Turn'"
                            ></span>
                        </div>

                        <div class="space-y-2">
                            <label class="text-[11px] font-semibold text-[var(--muted)] uppercase tracking-wider block">
                                Propose Counteroffer (ETB)
                            </label>
                            <div class="flex gap-2">
                                <input
                                    type="number"
                                    x-model="customCounterInput"
                                    step="50000"
                                    class="haven-input text-xs font-mono font-semibold"
                                />
                                <button
                                    type="button"
                                    @click="submitCounterturn(awaitingParty, 'counteroffer')"
                                    class="btn btn-primary haven-btn-press px-4 py-2.5 text-xs whitespace-nowrap cursor-pointer"
                                >
                                    Counter →
                                </button>
                            </div>
                        </div>

                        <div class="flex gap-2 pt-1">
                            <button
                                type="button"
                                @click="submitCounterturn(awaitingParty, 'accept')"
                                class="flex-1 btn btn-primary haven-btn-press inline-flex items-center justify-center gap-1.5 py-2.5 text-xs cursor-pointer"
                            >
                                <x-ere.icon name="check" />
                                <span>Accept (ETB <span x-text="currentOfferAmount.toLocaleString()"></span>)</span>
                            </button>
                            <button
                                type="button"
                                @click="submitCounterturn(awaitingParty, 'reject')"
                                class="btn haven-btn-press hover:bg-rose-50 dark:hover:bg-rose-950/40 hover:text-rose-700 text-xs cursor-pointer"
                            >
                                Reject
                            </button>
                        </div>
                    </div>

                    <div x-show="offerStatus === 'accepted'" class="p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/20 text-center space-y-1">
                        <span class="text-sm font-semibold text-[var(--accent)] inline-flex items-center justify-center gap-1.5"><x-ere.icon name="check" /> Deal Agreement Finalized</span>
                        <p class="text-xs text-[var(--accent)]">All 5 rounds immutably preserved in the ledger for legal signing.</p>
                    </div>
                </div>

                <!-- SRS Section 99 Configurable Commission Engine Widget -->
                <div class="haven-card haven-reveal p-6 sm:p-7 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--line)] pb-3">
                        <div>
                            <span class="haven-pill font-mono text-[11px]">SRS Section 99</span>
                            <h3 class="font-display text-lg font-semibold text-[var(--ink)] mt-1.5">Commission Calculator</h3>
                        </div>
                        <span class="haven-pill-neutral text-xs">20M ETB × 2% = 400k</span>
                    </div>

                    <div class="space-y-3.5 text-xs">
                        <div>
                            <label class="text-[11px] text-[var(--muted)] font-semibold uppercase tracking-wider block mb-1.5">Transaction Value (ETB)</label>
                            <input
                                type="number"
                                x-model.number="commissionSalePrice"
                                step="500000"
                                class="haven-input text-xs font-mono font-semibold"
                            />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="text-[11px] text-[var(--muted)] font-semibold uppercase tracking-wider block mb-1.5">Platform Rate (%)</label>
                                <input
                                    type="number"
                                    x-model.number="commissionRatePct"
                                    step="0.1"
                                    class="haven-input text-xs font-mono"
                                />
                            </div>
                            <div>
                                <label class="text-[11px] text-[var(--muted)] font-semibold uppercase tracking-wider block mb-1.5">Agent Split (%)</label>
                                <input
                                    type="number"
                                    x-model.number="agentSplitPct"
                                    step="5"
                                    class="haven-input text-xs font-mono"
                                />
                            </div>
                        </div>

                        <!-- Results Breakdown -->
                        <div class="p-5 rounded-2xl bg-gradient-to-br from-[#0e2238] to-[#173454] text-white space-y-3 mt-3 border border-white/10 shadow-md">
                            <div class="flex items-center justify-between">
                                <span class="text-white/70 font-medium">Total Gross Commission</span>
                                <strong class="text-[#ff8e66] text-base font-mono font-bold tabular-nums">
                                    ETB <span x-text="computedCommissionTotal.toLocaleString()"></span>
                                </strong>
                            </div>
                            <div class="flex items-center justify-between text-xs border-t border-white/10 pt-2.5 text-white/80">
                                <span>Agent Payout (<span x-text="agentSplitPct"></span>%)</span>
                                <span class="font-mono font-semibold tabular-nums">ETB <span x-text="computedAgentShare.toLocaleString()"></span></span>
                            </div>
                            <div class="flex items-center justify-between text-xs text-white/80">
                                <span>Company Retained (<span x-text="100 - agentSplitPct"></span>%)</span>
                                <span class="font-mono font-semibold tabular-nums">ETB <span x-text="computedCompanyShare.toLocaleString()"></span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
