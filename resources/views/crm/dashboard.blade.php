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
            class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold shadow-xs transition flex items-center gap-1.5"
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
        class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8 space-y-8"
    >
        <!-- Header & SRS Section 100 Multi-Branch Hierarchy Selector -->
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-6 pb-2">
            <div>
                <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full bg-[#dce8e2] text-[#315c50] text-xs font-semibold mb-3">
                    <span class="w-2 h-2 rounded-full bg-[#315c50]"></span>
                    <span>Phase 3 • Agency Network &amp; CRM</span>
                </div>
                <h1 class="text-3xl sm:text-4xl font-semibold tracking-tight text-[#1d1d1f]">
                    Agent CRM &amp; Offer Negotiation
                </h1>
                <p class="text-sm text-[#6e6e73] mt-2 max-w-3xl leading-relaxed">
                    Multi-branch oversight for Addis Ababa, Harar, Jijiga, and Dire Dawa. Tracks 10 lead acquisition sources, the 7-stage CRM pipeline, property viewing appointments, and the immutable multi-round offer ladder per SRS Sections 71–77 &amp; 96–101.
                </p>
            </div>

            <!-- SRS Section 100: Branch Switcher -->
            <div class="ere-panel p-4 flex flex-col gap-2 w-full sm:w-auto sm:min-w-[280px]">
                <div class="flex items-center justify-between">
                    <label class="text-[11px] font-semibold text-[#6e6e73] uppercase tracking-wider">Operational Branch</label>
                    <span class="w-2 h-2 rounded-full bg-[#315c50]"></span>
                </div>
                <select
                    x-model="selectedBranch"
                    class="ere-input block w-full text-xs font-semibold text-[#1d1d1f] py-2.5 px-3"
                >
                    <template x-for="b in branches" :key="b.code">
                        <option :value="b.code" x-text="b.name"></option>
                    </template>
                </select>
                <span class="text-[11px] text-[#6e6e73] font-medium" x-show="selectedBranch !== 'ALL'">
                    Filtering activity for <strong class="text-[#1d1d1f]" x-text="selectedBranch"></strong>
                </span>
                <span class="text-[11px] text-[#6e6e73] font-medium" x-show="selectedBranch === 'ALL'">
                    Showing consolidated Ethiopian network activity
                </span>
            </div>
        </div>

        <!-- SRS Section 96 Exact Agent CRM Dashboard KPI Strip -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-4">
            <div class="ere-panel p-6 hover:shadow-md transition-all">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Total Leads</span>
                <div class="text-3xl font-semibold text-[#1d1d1f] mt-2 tabular-nums">{{ number_format($stats['kpis']['total_leads']) }}</div>
                <div class="mt-3 flex items-center justify-between text-xs">
                    <span class="text-[#315c50] font-semibold bg-[#dce8e2] px-2.5 py-0.5 rounded-full">10 Channels</span>
                    <span class="text-[#6e6e73] font-mono text-[11px]">SRS §97</span>
                </div>
            </div>

            <div class="ere-panel p-6 hover:shadow-md transition-all">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">New Leads</span>
                <div class="text-3xl font-semibold text-[#1d1d1f] mt-2 tabular-nums">{{ number_format($stats['kpis']['new_leads']) }}</div>
                <div class="mt-3 flex items-center justify-between text-xs">
                    <span class="text-sky-800 font-semibold bg-sky-50 border border-sky-200 px-2.5 py-0.5 rounded-full">Awaiting Contact</span>
                    <span class="text-[#6e6e73] font-mono text-[11px]">SRS §98</span>
                </div>
            </div>

            <div class="ere-panel p-6 hover:shadow-md transition-all">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Viewings</span>
                <div class="text-3xl font-semibold text-[#1d1d1f] mt-2 tabular-nums">{{ number_format($stats['kpis']['viewings_count']) }}</div>
                <div class="mt-3 flex items-center justify-between text-xs">
                    <span class="text-[#1d1d1f] font-semibold bg-[#ece8df] px-2.5 py-0.5 rounded-full">Confirmed Visits</span>
                    <span class="text-[#6e6e73] font-mono text-[11px]">SRS §72</span>
                </div>
            </div>

            <div class="ere-panel p-6 hover:shadow-md transition-all">
                <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Active Offers</span>
                <div class="text-3xl font-semibold text-[#1d1d1f] mt-2 tabular-nums">{{ number_format($stats['kpis']['active_offers_count']) }}</div>
                <div class="mt-3 flex items-center justify-between text-xs">
                    <span class="text-[#315c50] font-semibold bg-[#dce8e2] px-2.5 py-0.5 rounded-full">In Ladder</span>
                    <span class="text-[#6e6e73] font-mono text-[11px]">SRS §77</span>
                </div>
            </div>

            <div class="bg-[#1d1d1f] text-white rounded-3xl p-6 shadow-md col-span-2 sm:col-span-1 border border-white/10">
                <span class="text-xs font-semibold text-white/60 uppercase tracking-wider">Closed Deals</span>
                <div class="text-3xl font-semibold text-[#dce8e2] mt-2 tabular-nums">{{ number_format($stats['kpis']['closed_deals_count']) }}</div>
                <div class="mt-3 flex items-center justify-between text-xs">
                    <span class="text-white/80 font-mono text-[11px]">ETB {{ number_format($stats['kpis']['recorded_commission_etb'] > 0 ? $stats['kpis']['recorded_commission_etb'] : $stats['kpis']['estimated_commission_etb']) }}</span>
                    <span class="text-[#dce8e2] font-semibold text-[11px]">{{ $stats['kpis']['recorded_commission_etb'] > 0 ? 'Recorded' : 'Estimated' }}</span>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
            <!-- Left 7 Cols: SRS Section 98 CRM Pipeline & Lead Source Tracker -->
            <div class="lg:col-span-7 space-y-6 min-w-0">
                <!-- Lead Pipeline Board -->
                <div class="ere-panel p-6 sm:p-7 space-y-6">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#e7e7ea] pb-5">
                        <div>
                            <h2 class="text-xl font-semibold text-[#1d1d1f]">CRM Lead Pipeline</h2>
                            <p class="text-xs text-[#6e6e73] mt-1">
                                Sequential progression: New Lead → Contacted → Qualified → Viewing → Negotiation → Offer → Closed
                            </p>
                        </div>
                        <span class="text-xs font-semibold px-3 py-1 rounded-full bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea]" x-text="filteredLeads.length + ' Active Leads'"></span>
                    </div>

                    <!-- Pipeline Stage Ribbon Guide -->
                    <div class="overflow-x-auto">
                        <div class="min-w-[420px] grid grid-cols-7 text-center text-[10px] font-semibold text-[#6e6e73] bg-[#f5f5f7] rounded-full p-1.5 border border-[#e7e7ea]">
                            <span class="py-1">New</span>
                            <span class="py-1">Contact</span>
                            <span class="py-1">Qual</span>
                            <span class="py-1">Viewing</span>
                            <span class="py-1">Negot.</span>
                            <span class="py-1">Offer</span>
                            <span class="py-1 text-[#315c50] font-bold">Closed</span>
                        </div>
                    </div>

                    <!-- Lead Cards -->
                    <div class="space-y-3">
                        <template x-for="lead in filteredLeads" :key="lead.code">
                            <div class="p-4 sm:p-5 rounded-2xl border border-[#e7e7ea] bg-[#f5f5f7]/60 hover:bg-white hover:border-[#315c50]/30 shadow-xs transition-all flex flex-col md:flex-row md:items-center justify-between gap-4">
                                <div class="space-y-1.5 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="font-mono text-xs font-semibold text-[#6e6e73]" x-text="lead.code"></span>
                                        <strong class="text-sm font-semibold text-[#1d1d1f]" x-text="lead.client"></strong>
                                        <span
                                            :class="{
                                                'bg-sky-100 text-sky-800': lead.source === 'telegram',
                                                'bg-[#dce8e2] text-[#315c50]': lead.source === 'whatsapp' || lead.source === 'website',
                                                'bg-amber-100 text-amber-800': lead.source === 'walk_in',
                                                'bg-[#ece8df] text-[#1d1d1f]': lead.source === 'portal_referral'
                                            }"
                                            class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider"
                                            x-text="lead.source"
                                        ></span>
                                        <span class="text-[10px] px-2 py-0.5 rounded-full bg-white text-[#6e6e73] font-mono border border-[#e7e7ea]" x-text="lead.branch"></span>
                                    </div>
                                    <p class="text-xs text-[#6e6e73] font-medium" x-text="lead.property"></p>
                                    <div class="flex flex-wrap items-center gap-3 text-xs text-[#6e6e73]">
                                        <span>Target: <strong class="text-[#1d1d1f]" x-text="lead.budget"></strong></span>
                                        <span>•</span>
                                        <span>Next: <span class="font-medium text-[#1d1d1f]" x-text="lead.followUp"></span></span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-2 self-start md:self-center shrink-0">
                                    <span
                                        :class="{
                                            'bg-white text-[#1d1d1f] border border-[#e7e7ea]': lead.stage === 'new_lead',
                                            'bg-sky-100 text-sky-800': lead.stage === 'contacted' || lead.stage === 'qualified',
                                            'bg-amber-100 text-amber-800': lead.stage === 'viewing',
                                            'bg-[#ece8df] text-[#1d1d1f]': lead.stage === 'negotiation' || lead.stage === 'offer',
                                            'bg-[#dce8e2] text-[#315c50]': lead.stage === 'closed'
                                        }"
                                        class="px-3 py-1 rounded-full text-xs font-semibold uppercase tracking-wide"
                                        x-text="lead.stage.replace('_', ' ')"
                                    ></span>

                                    <button
                                        type="button"
                                        @click="advanceLead(lead.code)"
                                        x-show="lead.stage !== 'closed'"
                                        class="px-3.5 py-1.5 text-xs font-semibold rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white transition-all cursor-pointer shadow-xs"
                                        title="Advance to next SRS Section 98 stage"
                                    >
                                        Advance →
                                    </button>
                                </div>
                            </div>
                        </template>

                        <div x-show="filteredLeads.length === 0" class="p-8 text-center bg-[#f5f5f7] rounded-3xl border border-dashed border-[#e7e7ea] text-xs text-[#6e6e73]">
                            <p class="font-semibold text-[#1d1d1f]">No CRM leads found for this branch selection.</p>
                            <p class="mt-1">Inbound inquiries and new client leads will appear here.</p>
                        </div>
                    </div>
                </div>

                <!-- SRS Section 71 & 72 Viewing Scheduler Strip -->
                <div class="ere-panel p-6 sm:p-7 space-y-5">
                    <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-4">
                        <div>
                            <h3 class="text-lg font-semibold text-[#1d1d1f]">Property Viewing Appointments</h3>
                            <p class="text-xs text-[#6e6e73] mt-0.5">Scheduled in-person and live video inspections across branches</p>
                        </div>
                        <span class="text-xs font-semibold text-[#315c50] bg-[#dce8e2] px-3 py-1 rounded-full">3 Today</span>
                    </div>

                    <div class="space-y-3">
                        <template x-for="v in viewings" :key="v.id">
                            <div class="p-4 rounded-2xl border border-[#e7e7ea] bg-[#f5f5f7]/60 hover:bg-white transition-all flex flex-wrap items-center justify-between gap-3 text-xs">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <strong class="text-[#1d1d1f] text-sm font-semibold" x-text="v.client"></strong>
                                        <span class="px-2.5 py-0.5 rounded-full bg-white text-[#1d1d1f] text-[10px] font-semibold uppercase border border-[#e7e7ea]" x-text="v.type"></span>
                                        <span class="text-[#6e6e73] font-medium" x-text="'• ' + v.location"></span>
                                    </div>
                                    <p class="text-[#6e6e73] mt-1" x-text="v.property + ' (Assigned: ' + v.agent + ')'"></p>
                                </div>
                                <div class="text-right">
                                    <span class="font-semibold text-[#1d1d1f] block text-sm" x-text="v.timeSlot"></span>
                                    <span class="inline-block mt-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-[#dce8e2] text-[#315c50]" x-text="v.status"></span>
                                </div>
                            </div>
                        </template>

                        <div x-show="viewings.length === 0" class="p-6 text-center bg-[#f5f5f7] rounded-2xl border border-dashed border-[#e7e7ea] text-xs text-[#6e6e73]">
                            No viewing appointments scheduled for this selection.
                        </div>
                    </div>
                </div>
            </div>

            <div class="lg:col-span-5 space-y-6 min-w-0">
                <!-- SRS Section 76 & 77 Live Negotiation Room -->
                <div class="ere-panel p-6 sm:p-7 space-y-5">
                    <div class="flex flex-wrap items-start justify-between gap-2 border-b border-[#e7e7ea] pb-4">
                        <div>
                            <span class="text-[11px] font-mono text-[#315c50] font-semibold bg-[#dce8e2] px-2.5 py-0.5 rounded-full">OFR-2026-000089</span>
                            <h3 class="text-lg font-semibold text-[#1d1d1f] mt-2">Live Offer Negotiation Room</h3>
                            <span class="text-xs text-[#6e6e73]">Bole Villa • Listed Asking Price</span>
                        </div>
                        <div class="text-right">
                            <div class="text-xl font-semibold text-[#1d1d1f] tabular-nums">
                                ETB <span x-text="askingPriceEtb.toLocaleString()"></span>
                            </div>
                            <span
                                :class="{
                                    'bg-amber-100 text-amber-800': offerStatus === 'countered' || offerStatus === 'submitted',
                                    'bg-[#dce8e2] text-[#315c50]': offerStatus === 'accepted',
                                    'bg-rose-100 text-rose-800': offerStatus === 'rejected'
                                }"
                                class="inline-block px-3 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider mt-1"
                                x-text="offerStatus"
                            ></span>
                        </div>
                    </div>

                    <!-- Current Negotiation Standing / Discount -->
                    <div class="grid grid-cols-2 gap-3 p-4 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] text-xs">
                        <div>
                            <span class="text-[#6e6e73] block text-[11px] font-medium">Latest Offer Amount</span>
                            <strong class="text-base font-semibold text-[#1d1d1f] mt-0.5 block tabular-nums" x-text="'ETB ' + currentOfferAmount.toLocaleString()"></strong>
                        </div>
                        <div class="text-right">
                            <span class="text-[#6e6e73] block text-[11px] font-medium">Discount from Asking</span>
                            <strong class="text-base font-semibold text-[#315c50] mt-0.5 block tabular-nums" x-text="'ETB ' + currentDiscountEtb.toLocaleString() + ' (' + currentDiscountPct + '%)'"></strong>
                        </div>
                    </div>

                    <!-- Immutable Ladder History List -->
                    <div class="space-y-2.5 max-h-[300px] overflow-y-auto pr-1">
                        <template x-for="step in negotiationHistory" :key="step.round">
                            <div
                                :class="step.party === 'buyer' ? 'bg-sky-50/70 border-sky-100' : 'bg-[#dce8e2]/40 border-[#315c50]/15'"
                                class="p-3.5 rounded-2xl border text-xs space-y-1.5 transition"
                            >
                                <div class="flex items-center justify-between gap-2">
                                    <div class="flex items-center gap-1.5">
                                        <span
                                            :class="step.party === 'buyer' ? 'bg-sky-600' : 'bg-[#315c50]'"
                                            class="w-2 h-2 rounded-full inline-block"
                                        ></span>
                                        <strong class="text-[#1d1d1f] font-semibold" x-text="'Round ' + step.round + ': ' + step.label"></strong>
                                    </div>
                                    <span class="text-xs font-mono font-semibold text-[#1d1d1f]" x-text="'ETB ' + step.amount.toLocaleString()"></span>
                                </div>
                                <p class="text-[11px] text-[#6e6e73] italic" x-text="step.note"></p>
                                <span class="text-[10px] text-[#6e6e73] block" x-text="step.time"></span>
                            </div>
                        </template>
                    </div>

                    <!-- Interactive Turn Submission (Simulating Alternating Turns) -->
                    <div class="border-t border-[#e7e7ea] pt-4 space-y-3" x-show="offerStatus !== 'accepted' && offerStatus !== 'rejected'">
                        <div class="flex items-center justify-between text-xs">
                            <span class="text-[#6e6e73] font-medium">Turn to Respond:</span>
                            <span
                                :class="awaitingParty === 'buyer' ? 'bg-sky-100 text-sky-800' : 'bg-[#dce8e2] text-[#315c50]'"
                                class="px-3 py-0.5 rounded-full text-[11px] font-bold uppercase"
                                x-text="awaitingParty === 'buyer' ? 'Buyer Turn' : 'Seller Turn'"
                            ></span>
                        </div>

                        <div class="space-y-2">
                            <label class="text-[11px] font-semibold text-[#6e6e73] uppercase tracking-wider block">
                                Propose Counteroffer (ETB)
                            </label>
                            <div class="flex gap-2">
                                <input
                                    type="number"
                                    x-model="customCounterInput"
                                    step="50000"
                                    class="ere-input w-full text-xs font-mono font-semibold px-3.5 py-2.5"
                                />
                                <button
                                    type="button"
                                    @click="submitCounterturn(awaitingParty, 'counteroffer')"
                                    class="px-4 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition-all whitespace-nowrap cursor-pointer shadow-xs"
                                >
                                    Counter →
                                </button>
                            </div>
                        </div>

                        <div class="flex gap-2 pt-1">
                            <button
                                type="button"
                                @click="submitCounterturn(awaitingParty, 'accept')"
                                class="flex-1 py-2.5 rounded-full bg-[#315c50] hover:bg-[#1d1d1f] text-white text-xs font-semibold transition cursor-pointer shadow-xs"
                            >
                                ✓ Accept (ETB <span x-text="currentOfferAmount.toLocaleString()"></span>)
                            </button>
                            <button
                                type="button"
                                @click="submitCounterturn(awaitingParty, 'reject')"
                                class="py-2.5 px-4 rounded-full bg-[#f5f5f7] hover:bg-rose-50 hover:text-rose-700 text-[#1d1d1f] border border-[#e7e7ea] text-xs font-semibold transition cursor-pointer"
                            >
                                Reject
                            </button>
                        </div>
                    </div>

                    <div x-show="offerStatus === 'accepted'" class="p-4 rounded-2xl bg-[#dce8e2] border border-[#315c50]/20 text-center space-y-1">
                        <span class="text-sm font-semibold text-[#315c50] block">✓ Deal Agreement Finalized</span>
                        <p class="text-xs text-[#315c50]">All 5 rounds immutably preserved in the ledger for legal signing.</p>
                    </div>
                </div>

                <!-- SRS Section 99 Configurable Commission Engine Widget -->
                <div class="ere-panel p-6 sm:p-7 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#e7e7ea] pb-3">
                        <div>
                            <span class="text-[11px] font-mono text-[#315c50] font-semibold bg-[#dce8e2] px-2.5 py-0.5 rounded-full">SRS Section 99</span>
                            <h3 class="text-lg font-semibold text-[#1d1d1f] mt-1.5">Commission Calculator</h3>
                        </div>
                        <span class="text-xs font-semibold text-[#6e6e73] bg-[#f5f5f7] border border-[#e7e7ea] px-2.5 py-1 rounded-full">20M ETB × 2% = 400k</span>
                    </div>

                    <div class="space-y-3.5 text-xs">
                        <div>
                            <label class="text-[11px] text-[#6e6e73] font-semibold uppercase tracking-wider block mb-1">Transaction Value (ETB)</label>
                            <input
                                type="number"
                                x-model.number="commissionSalePrice"
                                step="500000"
                                class="ere-input w-full text-xs font-mono font-semibold px-3.5 py-2.5"
                            />
                        </div>

                        <div class="grid grid-cols-2 gap-3">
                            <div>
                                <label class="text-[11px] text-[#6e6e73] font-semibold uppercase tracking-wider block mb-1">Platform Rate (%)</label>
                                <input
                                    type="number"
                                    x-model.number="commissionRatePct"
                                    step="0.1"
                                    class="ere-input w-full text-xs font-mono px-3.5 py-2.5"
                                />
                            </div>
                            <div>
                                <label class="text-[11px] text-[#6e6e73] font-semibold uppercase tracking-wider block mb-1">Agent Split (%)</label>
                                <input
                                    type="number"
                                    x-model.number="agentSplitPct"
                                    step="5"
                                    class="ere-input w-full text-xs font-mono px-3.5 py-2.5"
                                />
                            </div>
                        </div>

                        <!-- Results Breakdown -->
                        <div class="p-5 rounded-2xl bg-[#1d1d1f] text-white space-y-3 mt-3 border border-white/10">
                            <div class="flex items-center justify-between">
                                <span class="text-white/60 font-medium">Total Gross Commission</span>
                                <strong class="text-[#dce8e2] text-base font-mono font-semibold">
                                    ETB <span x-text="computedCommissionTotal.toLocaleString()"></span>
                                </strong>
                            </div>
                            <div class="flex items-center justify-between text-xs border-t border-white/10 pt-2.5 text-white/80">
                                <span>Agent Payout (<span x-text="agentSplitPct"></span>%)</span>
                                <span class="font-mono font-semibold">ETB <span x-text="computedAgentShare.toLocaleString()"></span></span>
                            </div>
                            <div class="flex items-center justify-between text-xs text-white/80">
                                <span>Company Retained (<span x-text="100 - agentSplitPct"></span>%)</span>
                                <span class="font-mono font-semibold">ETB <span x-text="computedCompanyShare.toLocaleString()"></span></span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
