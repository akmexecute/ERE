@extends('layouts.app', ['title' => 'Developer Management — ' . $project->title_en])

@section('content')
<section class="haven-page-hero">
    <div class="wrap">
        <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
            <div>
                <div class="flex flex-wrap items-center gap-2.5 mb-2.5">
                    <span class="haven-pill-neutral">
                        Developer Operations
                    </span>
                    <span class="text-xs text-[var(--muted)] font-mono">{{ $project->project_code }}</span>
                </div>
                <h1 class="text-2xl sm:text-3xl font-bold text-[var(--ink)] font-display tracking-tight">{{ $project->title_en }}</h1>
                <p class="text-sm text-[var(--muted)] mt-1">
                    {{ $project->developer->company->legal_name ?? 'Developer' }} · {{ $project->address_line ?? 'Addis Ababa' }}
                </p>
            </div>
            <div class="flex items-center gap-3 shrink-0">
                <a href="{{ route('projects.show', $project->slug) }}" class="btn btn-primary haven-btn-press inline-flex items-center gap-2">
                    <svg class="w-4 h-4 opacity-80" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                    Public Showcase &amp; Matrix
                </a>
            </div>
        </div>
    </div>
</section>

<div class="bg-[var(--bg)] min-h-screen">
<div class="wrap py-10"
     x-data="developerProjectManager({
        projectId: {{ $project->id }},
        initialMilestones: {{ json_encode($project->milestones->map(fn($m) => [
            'id' => $m->id,
            'stage_code' => $m->stage_code,
            'name_en' => $m->name_en,
            'name_am' => $m->name_am,
            'progress_weight' => (float) $m->progress_weight,
            'completion_percentage' => (float) $m->completion_percentage,
            'is_verified' => (bool) $m->is_verified,
        ])->values()) }},
        initialOverallProgress: {{ (float) $project->overall_progress_pct }}
     })">

    @if(session('success'))
        <div class="mb-6 p-4 haven-card-muted bg-[var(--accent-soft)] border-[var(--accent)]/25 text-[var(--accent)] text-sm font-medium haven-fade">
            {{ session('success') }}
        </div>
    @endif

    <!-- Flash feedback messages -->
    <div x-show="feedbackMessage" x-transition class="mb-6 p-4 haven-card-muted bg-[var(--accent-soft)] border-[var(--accent)]/25 text-[var(--accent)] text-sm font-medium flex items-center justify-between">
        <span x-text="feedbackMessage"></span>
        <button type="button" @click="feedbackMessage = null" class="text-[var(--accent)] hover:text-[var(--ink)] font-bold">&times;</button>
    </div>
    <div x-show="errorMessage" x-transition class="mb-6 p-4 haven-card-muted bg-rose-500/10 border-rose-500/25 text-rose-700 dark:text-rose-300 text-sm font-medium flex items-center justify-between">
        <span x-text="errorMessage"></span>
        <button type="button" @click="errorMessage = null" class="text-rose-600 dark:text-rose-300 hover:text-[var(--ink)] font-bold">&times;</button>
    </div>

    <!-- Top Management Tabs -->
    <div class="flex overflow-x-auto border-b border-[var(--line)] mb-8 gap-6 sm:gap-8">
        <button type="button" @click="activeTab = 'stages'"
                :class="activeTab === 'stages' ? 'border-[var(--accent)] text-[var(--accent)] font-bold' : 'border-transparent text-[var(--muted)] hover:text-[var(--ink)] font-medium'"
                class="pb-4 text-sm border-b-2 transition whitespace-nowrap cursor-pointer">
            1. Construction Stages &amp; Progress
        </button>
        <button type="button" @click="activeTab = 'plans'"
                :class="activeTab === 'plans' ? 'border-[var(--accent)] text-[var(--accent)] font-bold' : 'border-transparent text-[var(--muted)] hover:text-[var(--ink)] font-medium'"
                class="pb-4 text-sm border-b-2 transition whitespace-nowrap cursor-pointer">
            2. Milestone Payment Plans
        </button>
        <button type="button" @click="activeTab = 'accounts'"
                :class="activeTab === 'accounts' ? 'border-[var(--accent)] text-[var(--accent)] font-bold' : 'border-transparent text-[var(--muted)] hover:text-[var(--ink)] font-medium'"
                class="pb-4 text-sm border-b-2 transition whitespace-nowrap cursor-pointer">
            3. Developer Payment Accounts
        </button>
        <button type="button" @click="activeTab = 'contracts'"
                :class="activeTab === 'contracts' ? 'border-[var(--accent)] text-[var(--accent)] font-bold' : 'border-transparent text-[var(--muted)] hover:text-[var(--ink)] font-medium'"
                class="pb-4 text-sm border-b-2 transition whitespace-nowrap cursor-pointer">
            4. Sales Contracts &amp; Amendments
        </button>
        <button type="button" @click="activeTab = 'units'"
                :class="activeTab === 'units' ? 'border-[var(--accent)] text-[var(--accent)] font-bold' : 'border-transparent text-[var(--muted)] hover:text-[var(--ink)] font-medium'"
                class="pb-4 text-sm border-b-2 transition whitespace-nowrap cursor-pointer">
            5. Unit Inventory Management
        </button>
    </div>

    <!-- TAB 1: Construction Stages & Progress Engine -->
    <div x-show="activeTab === 'stages'" class="space-y-6 haven-tab-panel">
        <div class="haven-card p-6 sm:p-7">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-[var(--line)]">
                <div>
                    <h2 class="text-lg font-bold text-[var(--ink)] font-display">Configurable Construction Stages</h2>
                    <p class="text-xs text-[var(--muted)] mt-0.5">Custom stages, progress weights, and weighted-completion recalculation</p>
                </div>
                <div class="flex items-center gap-4">
                    <div class="text-right">
                        <span class="text-[11px] text-[var(--muted)] font-semibold">Total Configured Weight</span>
                        <div class="text-base font-mono font-bold tabular-nums"
                             :class="isTotalWeightValid ? 'text-[var(--accent)]' : 'text-rose-600'"
                             x-text="totalWeight.toFixed(2) + '%' "></div>
                    </div>
                    <div class="text-right pl-4 border-l border-[var(--line)]">
                        <span class="text-[11px] text-[var(--muted)] font-semibold">Weighted Progress</span>
                        <div class="text-xl font-bold text-[var(--ink)] tabular-nums" x-text="calculatedProgress.toFixed(2) + '%'"></div>
                    </div>
                </div>
            </div>

            <!-- Stage List Table -->
            <div class="haven-table-wrap mt-6">
                <table class="w-full text-left text-xs">
                    <thead>
                        <tr class="border-b border-[var(--line)] bg-[var(--surface-2)] text-[var(--muted)] font-semibold text-[11px]">
                            <th class="py-3 px-4">Code</th>
                            <th class="py-3 px-4">Stage Name (English)</th>
                            <th class="py-3 px-4">Stage Name (Amharic)</th>
                            <th class="py-3 px-4 w-28">Weight (%)</th>
                            <th class="py-3 px-4 w-32">Completion (%)</th>
                            <th class="py-3 px-4 text-center">Audited</th>
                            <th class="py-3 px-4 text-right">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)]">
                        <template x-for="(stage, idx) in stages" :key="stage.stage_code">
                            <tr>
                                <td class="py-3 px-4 font-mono font-semibold text-[var(--ink)]" x-text="stage.stage_code"></td>
                                <td class="py-3 px-4">
                                    <input type="text" x-model="stage.name_en" class="haven-input text-xs py-1.5 px-2.5">
                                </td>
                                <td class="py-3 px-4">
                                    <input type="text" x-model="stage.name_am" class="haven-input text-xs py-1.5 px-2.5 font-['Noto_Sans_Ethiopic']">
                                </td>
                                <td class="py-3 px-4">
                                    <input type="number" step="0.5" min="0" max="100" @input="recomputeProgress()" x-model.number="stage.progress_weight" class="haven-input w-24 text-xs py-1.5 px-2.5 font-mono">
                                </td>
                                <td class="py-3 px-4">
                                    <div class="flex items-center gap-2">
                                        <input type="number" step="1" min="0" max="100" @input="recomputeProgress()" x-model.number="stage.completion_percentage" class="haven-input w-20 text-xs py-1.5 px-2.5 font-mono font-bold">
                                        <span class="text-[var(--muted)]">%</span>
                                    </div>
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[10px] font-semibold"
                                          :class="stage.is_verified ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-[var(--surface-2)] text-[var(--muted)]'"
                                          x-text="stage.is_verified ? 'Verified' : 'Reported'"></span>
                                </td>
                                <td class="py-3 px-4 text-right">
                                    <button type="button" @click="removeStage(idx)" class="text-rose-600 dark:text-rose-400 hover:underline text-xs font-semibold cursor-pointer">
                                        Delete
                                    </button>
                                </td>
                            </tr>
                        </template>
                    </tbody>
                </table>
            </div>

            <!-- Add Custom Stage Inline Form -->
            <div class="mt-6 p-4 sm:p-5 haven-card-muted">
                <h4 class="text-xs font-bold text-[var(--ink)] mb-3">+ Add New Construction Stage</h4>
                <div class="grid grid-cols-1 sm:grid-cols-5 gap-3">
                    <input type="text" x-model="newStage.stage_code" placeholder="Code (e.g. excavation)" class="haven-input text-xs py-2 px-3 bg-[var(--surface)]">
                    <input type="text" x-model="newStage.name_en" placeholder="English Name" class="haven-input text-xs py-2 px-3 bg-[var(--surface)]">
                    <input type="text" x-model="newStage.name_am" placeholder="Amharic Name" class="haven-input text-xs py-2 px-3 bg-[var(--surface)] font-['Noto_Sans_Ethiopic']">
                    <input type="number" step="0.5" x-model.number="newStage.progress_weight" placeholder="Weight %" class="haven-input text-xs py-2 px-3 bg-[var(--surface)]">
                    <button type="button" @click="addStage()" class="btn btn-primary haven-btn-press justify-center text-xs">
                        Add Stage
                    </button>
                </div>
            </div>

            <div class="mt-6 flex justify-end">
                <button type="button" @click="saveStages()" :disabled="savingStages || !isTotalWeightValid"
                        :class="savingStages || !isTotalWeightValid ? 'opacity-50 cursor-not-allowed' : ''"
                        class="btn btn-primary haven-btn-press flex items-center gap-2">
                    <span x-text="savingStages ? 'Recalculating...' : 'Save Stages & Recalculate Progress'"></span>
                </button>
            </div>
        </div>

        <!-- Audit History of Progress Logs -->
        <div class="haven-card haven-reveal p-6">
            <h3 class="text-sm font-bold text-[var(--ink)] mb-4">Construction Progress Audit Logs</h3>
            <div class="space-y-2">
                @forelse($project->milestones->flatMap->logs->sortByDesc('created_at')->take(6) as $log)
                    <div class="flex flex-wrap items-center justify-between gap-2 text-xs py-2.5 border-b border-[var(--line)] last:border-0">
                        <div>
                            <span class="font-bold text-[var(--ink)]">{{ $log->milestone->name_en ?? 'Milestone' }}</span>
                            <span class="text-[var(--muted)]">· {{ $log->notes }}</span>
                        </div>
                        <div class="text-right text-[var(--muted)] text-[11px]">
                            <span>{{ $log->created_at?->diffForHumans() }} by {{ $log->updater->name ?? 'Engineer' }}</span>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-[var(--muted)]">No milestone progress updates recorded yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- TAB 2: Milestone Payment Plans -->
    <div x-show="activeTab === 'plans'" class="space-y-6 haven-tab-panel">
        <div class="haven-card p-6 sm:p-7">
            <h2 class="text-lg font-bold text-[var(--ink)] font-display mb-1">Create Custom Payment Plan (100% Total)</h2>
            <p class="text-xs text-[var(--muted)] mb-6">Configure custom milestone sequences linked to construction progress triggers</p>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-6">
                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Plan Name (English)</label>
                    <input type="text" x-model="newPlan.name_en" placeholder="e.g. Standard 6-Stage Construction Plan" class="haven-input text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Plan Name (Amharic)</label>
                    <input type="text" x-model="newPlan.name_am" placeholder="የክፍያ እቅድ ስም" class="haven-input text-xs font-['Noto_Sans_Ethiopic']">
                </div>
            </div>

            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <h4 class="text-xs font-bold text-[var(--ink)]">Milestone Tranches</h4>
                <div class="text-xs font-mono font-bold"
                     :class="newPlanTotalPct === 100 ? 'text-[var(--accent)]' : 'text-rose-600'"
                     x-text="'Total: ' + newPlanTotalPct.toFixed(2) + '% (Must be exactly 100%)'"></div>
            </div>

            <div class="space-y-2.5 mb-6">
                <template x-for="(inst, idx) in newPlan.installments" :key="idx">
                    <div class="grid grid-cols-1 sm:grid-cols-6 gap-2.5 items-center p-3 haven-card-muted text-xs">
                        <span class="font-bold text-[var(--muted)] pl-1" x-text="'#' + (idx + 1)"></span>
                        <input type="text" x-model="inst.milestone_label_en" placeholder="Milestone label" class="sm:col-span-2 haven-input text-xs py-1.5 px-2.5 bg-[var(--surface)]">
                        <div class="flex items-center gap-1">
                            <input type="number" step="0.5" min="1" max="100" x-model.number="inst.percentage" placeholder="%" class="haven-input text-xs py-1.5 px-2.5 bg-[var(--surface)] font-bold">
                            <span class="text-[var(--muted)]">%</span>
                        </div>
                        <input type="text" x-model="inst.trigger_milestone_code" placeholder="Stage code trigger" class="haven-input text-xs py-1.5 px-2.5 bg-[var(--surface)]">
                        <button type="button" @click="removePlanInstallment(idx)" class="text-rose-600 dark:text-rose-400 hover:underline font-semibold text-right pr-2 cursor-pointer">
                            Delete
                        </button>
                    </div>
                </template>
            </div>

            <div class="flex flex-wrap items-center justify-between gap-4 pt-4 border-t border-[var(--line)]">
                <button type="button" @click="addPlanInstallment()" class="btn haven-btn-press text-xs">
                    + Add Installment
                </button>
                <div class="flex flex-wrap items-center gap-3">
                    <label class="flex items-center gap-2 text-xs text-[var(--muted)] cursor-pointer">
                        <input type="checkbox" x-model="newPlan.is_default" class="rounded border-[var(--line)] accent-[var(--accent)]">
                        <span>Set as default plan for new buyers</span>
                    </label>
                    <button type="button" @click="savePlan()" :disabled="savingPlan || newPlanTotalPct !== 100"
                            :class="savingPlan || newPlanTotalPct !== 100 ? 'opacity-50 cursor-not-allowed' : ''"
                            class="btn btn-primary haven-btn-press text-xs">
                        Save Payment Plan
                    </button>
                </div>
            </div>
        </div>

        <!-- Existing Payment Plans List -->
        <div class="haven-card p-6 sm:p-7">
            <h3 class="text-sm font-bold text-[var(--ink)] mb-4">Configured Project Plans</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 haven-stagger">
                @foreach($project->paymentPlans as $plan)
                    <div class="p-4 sm:p-5 haven-card-muted">
                        <div class="flex justify-between items-center mb-3">
                            <h4 class="font-bold text-[var(--ink)] text-sm">{{ $plan->name_en }}</h4>
                            @if($plan->is_default)
                                <span class="haven-pill text-[10px]">Default</span>
                            @endif
                        </div>
                        <div class="space-y-1.5 text-xs text-[var(--muted)]">
                            @foreach($plan->installments as $inst)
                                <div class="flex justify-between py-1 border-b border-[var(--line)] last:border-0">
                                    <span>{{ $inst->sequence_number }}. {{ $inst->milestone_label_en }}</span>
                                    <strong class="font-mono text-[var(--ink)]">{{ $inst->percentage }}%</strong>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- TAB 3: Developer Payment Accounts -->
    <div x-show="activeTab === 'accounts'" class="space-y-6 haven-tab-panel">
        <div class="haven-card p-6 sm:p-7">
            <h2 class="text-lg font-bold text-[var(--ink)] font-display mb-1">Developer Manual Payment Accounts</h2>
            <p class="text-xs text-[var(--muted)] mb-6">Enter official bank accounts for direct manual transfer settlements (Option B)</p>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-4">
                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Account Label</label>
                    <input type="text" x-model="newAccount.account_label" placeholder="e.g. CBE Primary Operations" class="haven-input text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Bank / Institution</label>
                    <input type="text" x-model="newAccount.institution_name" placeholder="e.g. Commercial Bank of Ethiopia" class="haven-input text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Account Holder Name</label>
                    <input type="text" x-model="newAccount.account_holder_name" placeholder="Legal registered company name" class="haven-input text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Account Number</label>
                    <input type="text" x-model="newAccount.account_number" placeholder="e.g. 1000123456789" class="haven-input text-xs font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Branch Name</label>
                    <input type="text" x-model="newAccount.branch_name" placeholder="e.g. Bole Medhanialem Branch" class="haven-input text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Currency</label>
                    <select x-model="newAccount.currency" class="haven-select text-xs">
                        <option value="ETB">ETB (Ethiopian Birr)</option>
                        <option value="USD">USD (US Dollar)</option>
                    </select>
                </div>
            </div>

            <div class="mb-5">
                <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Transfer Instructions for Buyer</label>
                <textarea x-model="newAccount.transfer_instructions" rows="2" placeholder="e.g. Specify Unit Number and Reservation Code in the transaction narrative." class="haven-textarea text-xs"></textarea>
            </div>

            <button type="button" @click="saveAccount()" :disabled="savingAccount"
                    class="btn btn-primary haven-btn-press">
                <span x-text="savingAccount ? 'Saving...' : 'Register Payment Destination Account'"></span>
            </button>
        </div>

        <!-- Active Accounts Display -->
        <div class="haven-card p-6 sm:p-7">
            <h3 class="text-sm font-bold text-[var(--ink)] mb-4">Registered Destination Accounts</h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 haven-stagger">
                @forelse($paymentAccounts as $acc)
                    <div class="p-4 sm:p-5 haven-card-muted">
                        <div class="flex justify-between items-center mb-1.5">
                            <span class="font-bold text-[var(--ink)] text-sm">{{ $acc->account_label }}</span>
                            <span class="haven-pill text-[10px]">{{ $acc->currency }}</span>
                        </div>
                        <div class="text-xs text-[var(--muted)] font-medium">{{ $acc->institution_name }}</div>
                        <div class="text-xs font-mono font-bold text-[var(--ink)] mt-1.5">Account: {{ $acc->account_number }}</div>
                        <div class="text-[11px] text-[var(--muted)] mt-1">Holder: {{ $acc->account_holder_name }}</div>
                    </div>
                @empty
                    <p class="text-xs text-[var(--muted)]">No destination bank accounts registered yet.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- TAB 4: Contracts, Amendments & Payments -->
    <div x-show="activeTab === 'contracts'" class="space-y-6 haven-tab-panel">
        <div class="haven-card p-6 sm:p-7">
            <h2 class="text-lg font-bold text-[var(--ink)] font-display mb-1">Active Developer Sales Contracts</h2>
            <p class="text-xs text-[var(--muted)] mb-6">Manage contracts, propose authorized price amendments, and verify buyer transfer claims</p>

            <div class="space-y-4 haven-stagger">
                @forelse($contracts as $contract)
                    <div class="p-5 haven-card-muted text-xs">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3.5 border-b border-[var(--line)]">
                            <div>
                                <span class="font-bold text-[var(--ink)] text-sm font-mono">{{ $contract->contract_code }}</span>
                                <span class="text-[var(--muted)] ml-2">Buyer: <strong class="text-[var(--ink)]">{{ $contract->buyer->name ?? 'Buyer' }}</strong></span>
                            </div>
                            <div class="flex items-center gap-2.5">
                                <span class="haven-pill uppercase text-[10px]">{{ $contract->status->value }}</span>
                                <span class="font-mono font-bold text-[var(--ink)] tabular-nums">{{ number_format((float) $contract->contract_price_etb, 2) }} ETB</span>
                            </div>
                        </div>

                        <!-- Installments & Verification Strip -->
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 my-3.5">
                            <div>
                                <span class="text-[var(--muted)] text-[11px] block">Paid to Date</span>
                                <div class="font-bold text-[var(--accent)] tabular-nums">{{ number_format((float) $contract->deposit_paid_etb, 2) }} ETB</div>
                            </div>
                            <div>
                                <span class="text-[var(--muted)] text-[11px] block">Balance Payable</span>
                                <div class="font-bold text-[var(--ink)] tabular-nums">{{ number_format((float) $contract->balance_payable_etb, 2) }} ETB</div>
                            </div>
                            <div>
                                <span class="text-[var(--muted)] text-[11px] block">Statutory Disclosure</span>
                                <div class="font-bold text-[var(--ink)]">{{ $contract->disclosure_accepted_by_buyer ? 'Consent Recorded' : 'Pending' }}</div>
                            </div>
                            <div>
                                <span class="text-[var(--muted)] text-[11px] block">Amendments</span>
                                <div class="font-bold text-[var(--ink)]">{{ $contract->amendments->count() }} Amendments</div>
                            </div>
                        </div>

                        <!-- Pending Transactions to Verify -->
                        @if($contract->transactions->where('status', 'pending_verification')->isNotEmpty())
                            <div class="mt-4 p-3.5 rounded-2xl bg-[var(--surface)] border border-[var(--line)] text-xs text-[var(--ink)]">
                                <span class="font-bold">Pending Manual Transfer Claims to Verify:</span>
                                @foreach($contract->transactions->where('status', 'pending_verification') as $txn)
                                    <div class="flex flex-wrap items-center justify-between gap-2 mt-2.5 pt-2.5 border-t border-[var(--line)]">
                                        <div>
                                            <span>Ref: <strong class="font-mono">{{ $txn->transfer_reference }}</strong> ({{ number_format((float) $txn->amount_etb, 2) }} ETB)</span>
                                            <span class="text-[11px] text-[var(--muted)] block">Bank: {{ $txn->paymentAccount->institution_name ?? 'Bank' }}</span>
                                        </div>
                                        <div class="flex gap-2">
                                            <button type="button" @click="verifyClaim({{ $txn->id }}, true)" class="px-3.5 py-1.5 rounded-full bg-[var(--accent)] hover:opacity-90 text-white font-semibold text-[11px] transition cursor-pointer haven-btn-press">
                                                Approve
                                            </button>
                                            <button type="button" @click="verifyClaim({{ $txn->id }}, false)" class="px-3.5 py-1.5 rounded-full bg-rose-600 hover:bg-rose-700 text-white font-semibold text-[11px] transition cursor-pointer haven-btn-press">
                                                Reject
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        <!-- Amendments History & Audit Trail -->
                        @if($contract->amendments->isNotEmpty())
                            <div class="mt-4 p-3.5 rounded-2xl bg-[var(--surface)] border border-[var(--line)] text-xs">
                                <span class="font-bold text-[var(--ink)]">Contract Amendments History ({{ $contract->amendments->count() }}):</span>
                                <div class="mt-2.5 space-y-2">
                                    @foreach($contract->amendments as $amendment)
                                        <div class="p-3 haven-card-muted flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                                            <div>
                                                <span class="font-mono font-semibold text-[var(--ink)]">{{ $amendment->amendment_code }}</span>:
                                                <span class="text-[var(--muted)] line-through">{{ number_format((float) $amendment->previous_price_etb, 2) }} ETB</span>
                                                <span class="mx-1 font-bold text-[var(--ink)]">&rarr;</span>
                                                <span class="font-bold text-[var(--accent)]">{{ number_format((float) $amendment->revised_price_etb, 2) }} ETB</span>
                                                <span class="text-[var(--muted)] block text-[11px] mt-0.5">{{ $amendment->reason }}</span>
                                                @if($amendment->status === 'rejected' && $amendment->rejection_reason)
                                                    <span class="text-rose-600 dark:text-rose-400 block text-[11px] font-medium">Rejection Reason: {{ $amendment->rejection_reason }}</span>
                                                @endif
                                            </div>
                                            <div class="flex items-center gap-2 shrink-0">
                                                @if($amendment->status === 'accepted' || $amendment->accepted_by_buyer)
                                                    <span class="haven-pill text-[10px] uppercase">Accepted</span>
                                                @elseif($amendment->status === 'rejected')
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-rose-500/15 text-rose-700 dark:text-rose-300">Rejected</span>
                                                @else
                                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase bg-amber-500/15 text-amber-700 dark:text-amber-300">Pending Buyer Consent</span>
                                                @endif
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <!-- Propose Contract Amendment -->
                        <div class="mt-4 pt-3.5 border-t border-[var(--line)] flex flex-wrap items-center justify-between gap-3">
                            <span class="text-[var(--muted)] text-[11px]">Propose agreed contractual price revision:</span>
                            <div class="flex flex-wrap items-center gap-2">
                                <input type="number" step="1000" x-model.number="amendmentPrices[{{ $contract->id }}]" placeholder="Revised Price (ETB)" class="haven-input w-40 text-xs py-1.5 px-3 bg-[var(--surface)] font-mono">
                                <input type="text" x-model="amendmentReasons[{{ $contract->id }}]" placeholder="Reason (e.g. upgraded finishing)" class="haven-input w-52 text-xs py-1.5 px-3 bg-[var(--surface)]">
                                <button type="button" @click="proposeAmendment({{ $contract->id }})" class="btn btn-primary py-1.5 px-4 text-xs haven-btn-press">
                                    Propose Amendment
                                </button>
                            </div>
                        </div>
                    </div>
                @empty
                    <p class="text-xs text-[var(--muted)]">No active contracts for this project.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- TAB 5: Unit Inventory Management -->
    <div x-show="activeTab === 'units'" class="space-y-6 haven-tab-panel">
        <div class="haven-card p-6 sm:p-7">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pb-6 border-b border-[var(--line)]">
                <div>
                    <h2 class="text-lg font-bold text-[var(--ink)] font-display">Project Unit Inventory</h2>
                    <p class="text-xs text-[var(--muted)] mt-0.5">Manage individual apartment and commercial units, prices, and availability</p>
                </div>
            </div>

            <!-- Unit List Table -->
            <div class="haven-table-wrap mt-5">
                <table class="w-full text-left text-xs text-[var(--muted)]">
                    <thead class="bg-[var(--surface-2)] text-[var(--ink)] font-bold border-b border-[var(--line)]">
                        <tr>
                            <th class="p-3.5">Unit Number</th>
                            <th class="p-3.5">Type</th>
                            <th class="p-3.5">Floor</th>
                            <th class="p-3.5">Area (m²)</th>
                            <th class="p-3.5">Beds / Baths</th>
                            <th class="p-3.5">Price (ETB)</th>
                            <th class="p-3.5">Price / m²</th>
                            <th class="p-3.5">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[var(--line)]">
                        @php
                            $allUnits = $project->buildings->flatMap->floors->flatMap->units;
                        @endphp
                        @forelse($allUnits as $unit)
                            <tr>
                                <td class="p-3.5 font-mono font-bold text-[var(--ink)]">{{ $unit->unit_number }}</td>
                                <td class="p-3.5 uppercase font-medium text-[var(--ink)]">{{ $unit->unit_type }}</td>
                                <td class="p-3.5">Floor {{ $unit->floor_number }}</td>
                                <td class="p-3.5">{{ number_format((float) $unit->area_sqm, 1) }} m²</td>
                                <td class="p-3.5">{{ $unit->bedrooms }} Bed / {{ $unit->bathrooms }} Bath</td>
                                <td class="p-3.5 font-bold text-[var(--ink)] tabular-nums">{{ number_format((float) $unit->price_etb, 2) }} ETB</td>
                                <td class="p-3.5 text-[var(--muted)] tabular-nums">{{ number_format((float) $unit->price_per_sqm_etb, 2) }} ETB</td>
                                <td class="p-3.5">
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase
                                        {{ $unit->status->value === 'available' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : '' }}
                                        {{ $unit->status->value === 'reserved' ? 'bg-amber-500/15 text-amber-700 dark:text-amber-300' : '' }}
                                        {{ $unit->status->value === 'contracted' ? 'bg-blue-500/15 text-blue-700 dark:text-blue-300' : '' }}
                                        {{ $unit->status->value === 'sold' ? 'bg-[var(--surface-2)] text-[var(--muted)]' : '' }}
                                    ">
                                        {{ $unit->status->value }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="p-6 text-center text-[var(--muted)]">No units registered for this development project yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Add Unit Form -->
            <div class="mt-8 pt-6 border-t border-[var(--line)]">
                <h3 class="text-sm font-bold text-[var(--ink)] mb-4 flex items-center gap-2">
                    <span>+</span> Add New Unit to Development
                </h3>

                <form method="POST" action="{{ route('projects.units.store', $project->slug) }}" class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    @csrf
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Unit Number <span class="text-rose-500">*</span></label>
                        <input type="text" name="unit_number" placeholder="e.g. B-103 or A-201" required class="haven-input text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Unit Type <span class="text-rose-500">*</span></label>
                        <select name="unit_type" class="haven-select text-xs" required>
                            <option value="studio">Studio</option>
                            <option value="1br">1 Bedroom</option>
                            <option value="2br" selected>2 Bedrooms</option>
                            <option value="3br">3 Bedrooms</option>
                            <option value="4br">4 Bedrooms</option>
                            <option value="penthouse">Penthouse</option>
                            <option value="commercial">Commercial / Retail</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Floor Number <span class="text-rose-500">*</span></label>
                        <input type="number" name="floor_number" value="1" min="0" max="100" required class="haven-input text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Unit Area (m²) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.1" name="area_sqm" value="110" min="10" required class="haven-input text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Bedrooms</label>
                        <input type="number" name="bedrooms" value="2" min="0" max="10" required class="haven-input text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Bathrooms</label>
                        <input type="number" name="bathrooms" value="2" min="0" max="10" required class="haven-input text-xs">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Price in ETB (ብር) <span class="text-rose-500">*</span></label>
                        <input type="number" step="0.01" name="price_etb" value="8800000" min="1" required class="haven-input text-xs font-bold text-[var(--accent)]">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Orientation</label>
                        <select name="orientation" class="haven-select text-xs">
                            <option value="north_east">North-East</option>
                            <option value="south_west">South-West</option>
                            <option value="north_west">North-West</option>
                            <option value="south_east">South-East</option>
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Availability Status <span class="text-rose-500">*</span></label>
                        <select name="status" class="haven-select text-xs" required>
                            <option value="available" selected>Available for Reservation</option>
                            <option value="reserved">Reserved (Temporary Hold)</option>
                            <option value="contracted">Contract Signed</option>
                            <option value="sold">Sold</option>
                        </select>
                    </div>
                    <div class="sm:col-span-3 flex justify-end pt-2">
                        <button type="submit" class="btn btn-primary haven-btn-press">
                            + Add Unit to Inventory
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
</div>

<script>
function developerProjectManager(config) {
    return {
        projectId: config.projectId,
        activeTab: (new URLSearchParams(window.location.search)).get('tab') || 'stages',
        stages: config.initialMilestones || [],
        calculatedProgress: config.initialOverallProgress || 0.0,
        savingStages: false,
        savingPlan: false,
        savingAccount: false,
        feedbackMessage: null,
        errorMessage: null,
        amendmentPrices: {},
        amendmentReasons: {},

        newStage: {
            stage_code: '',
            name_en: '',
            name_am: '',
            progress_weight: 10.0,
            completion_percentage: 0.0
        },

        newPlan: {
            name_en: '',
            name_am: '',
            is_default: true,
            installments: [
                { sequence_number: 1, milestone_label_en: 'Reservation Deposit', percentage: 10.0, trigger_milestone_code: '' },
                { sequence_number: 2, milestone_label_en: 'Foundation', percentage: 30.0, trigger_milestone_code: 'foundation' },
                { sequence_number: 3, milestone_label_en: 'Structure', percentage: 30.0, trigger_milestone_code: 'structure' },
                { sequence_number: 4, milestone_label_en: 'Handover', percentage: 30.0, trigger_milestone_code: 'handover' }
            ]
        },

        newAccount: {
            account_label: '',
            institution_name: '',
            account_holder_name: '',
            account_number: '',
            branch_name: '',
            currency: 'ETB',
            transfer_instructions: ''
        },

        get totalWeight() {
            return this.stages.reduce((acc, s) => acc + (parseFloat(s.progress_weight) || 0), 0);
        },

        get isTotalWeightValid() {
            return Math.abs(this.totalWeight - 100.0) <= 0.01;
        },

        get newPlanTotalPct() {
            return this.newPlan.installments.reduce((acc, i) => acc + (parseFloat(i.percentage) || 0), 0);
        },

        addStage() {
            if (!this.newStage.stage_code || !this.newStage.name_en) {
                this.errorMessage = 'Stage code and English name are required.';
                return;
            }
            this.stages.push({
                stage_code: this.newStage.stage_code.toLowerCase().trim().replace(/\\s+/g, '_'),
                name_en: this.newStage.name_en,
                name_am: this.newStage.name_am || null,
                progress_weight: parseFloat(this.newStage.progress_weight) || 10.0,
                completion_percentage: 0.0,
                is_verified: false
            });
            this.newStage.stage_code = '';
            this.newStage.name_en = '';
            this.newStage.name_am = '';
            this.recomputeProgress();
        },

        removeStage(idx) {
            this.stages.splice(idx, 1);
            this.recomputeProgress();
        },

        recomputeProgress() {
            const sumWeights = this.totalWeight;
            if (sumWeights <= 0) {
                this.calculatedProgress = 0.0;
                return;
            }
            const weightedSum = this.stages.reduce((acc, s) => acc + ((parseFloat(s.completion_percentage) || 0) * (parseFloat(s.progress_weight) || 0)), 0);
            this.calculatedProgress = Math.min(100, Math.max(0, weightedSum / sumWeights));
        },

        async saveStages() {
            if (!this.isTotalWeightValid) {
                this.errorMessage = `Milestone weights must total 100.00%. Current sum: ${this.totalWeight.toFixed(2)}%`;
                return;
            }
            this.savingStages = true;
            this.errorMessage = null;

            try {
                const response = await fetch(`/api/v1/projects/${this.projectId}/milestones`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({
                        milestones: this.stages,
                        notes: 'Updated via Developer Project Management interface.'
                    })
                });

                const data = await response.json();
                if (!response.ok) {
                    this.errorMessage = data.message || 'Failed to update construction stages.';
                    return;
                }

                this.calculatedProgress = data.overall_progress_pct;
                this.feedbackMessage = 'Construction stages saved and weighted progress recalculated.';
            } catch (err) {
                this.errorMessage = 'Network error while saving construction stages.';
            } finally {
                this.savingStages = false;
            }
        },

        addPlanInstallment() {
            this.newPlan.installments.push({
                sequence_number: this.newPlan.installments.length + 1,
                milestone_label_en: '',
                percentage: 10.0,
                trigger_milestone_code: ''
            });
        },

        removePlanInstallment(idx) {
            this.newPlan.installments.splice(idx, 1);
            this.newPlan.installments.forEach((inst, i) => inst.sequence_number = i + 1);
        },

        async savePlan() {
            if (this.newPlanTotalPct !== 100.0) {
                this.errorMessage = `Payment plan percentages must total exactly 100.00%. Current: ${this.newPlanTotalPct.toFixed(2)}%`;
                return;
            }
            this.savingPlan = true;
            this.errorMessage = null;

            try {
                const response = await fetch(`/api/v1/projects/${this.projectId}/payment-plans`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify(this.newPlan)
                });

                const data = await response.json();
                if (!response.ok) {
                    this.errorMessage = data.message || 'Failed to create payment plan.';
                    return;
                }

                this.feedbackMessage = 'Custom 100% payment plan saved successfully.';
                setTimeout(() => window.location.reload(), 1000);
            } catch (err) {
                this.errorMessage = 'Network error while saving payment plan.';
            } finally {
                this.savingPlan = false;
            }
        },

        async saveAccount() {
            if (!this.newAccount.institution_name || !this.newAccount.account_number || !this.newAccount.account_holder_name) {
                this.errorMessage = 'Institution name, account holder, and account number are required.';
                return;
            }
            this.savingAccount = true;
            this.errorMessage = null;

            try {
                const response = await fetch('/api/v1/developer/payment-accounts', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({
                        developer_id: {{ $project->developer_id }},
                        project_id: this.projectId,
                        ...this.newAccount
                    })
                });

                const data = await response.json();
                if (!response.ok) {
                    this.errorMessage = data.message || 'Failed to save payment account.';
                    return;
                }

                this.feedbackMessage = 'Developer manual payment account registered successfully.';
                setTimeout(() => window.location.reload(), 1000);
            } catch (err) {
                this.errorMessage = 'Network error while saving payment account.';
            } finally {
                this.savingAccount = false;
            }
        },

        async proposeAmendment(contractId) {
            const price = this.amendmentPrices[contractId];
            const reason = this.amendmentReasons[contractId] || 'Agreed specification revision';

            if (!price || price <= 0) {
                this.errorMessage = 'Please enter a valid revised contract price in ETB.';
                return;
            }

            try {
                const response = await fetch(`/api/v1/contracts/${contractId}/amend`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({
                        revised_price_etb: price,
                        reason: reason
                    })
                });

                const data = await response.json();
                if (!response.ok) {
                    this.errorMessage = data.message || 'Failed to amend contract price.';
                    return;
                }

                this.feedbackMessage = `Contract price amendment proposed (${data.contract_code}).`;
                setTimeout(() => window.location.reload(), 1000);
            } catch (err) {
                this.errorMessage = 'Network error while proposing amendment.';
            }
        },

        async verifyClaim(paymentId, approved) {
            let reason = null;
            if (!approved) {
                reason = prompt('Please enter the rejection reason:');
                if (!reason) return;
            }

            try {
                const response = await fetch(`/api/v1/payments/${paymentId}/verify`, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                    },
                    body: JSON.stringify({
                        approved: approved,
                        decision_notes: approved ? 'Verified via developer bank account ledger.' : null,
                        rejection_reason: reason
                    })
                });

                const data = await response.json();
                if (!response.ok) {
                    this.errorMessage = data.message || 'Failed to verify payment claim.';
                    return;
                }

                this.feedbackMessage = approved ? 'Payment verified and installment settled.' : 'Payment claim rejected.';
                setTimeout(() => window.location.reload(), 1000);
            } catch (err) {
                this.errorMessage = 'Network error while verifying payment.';
            }
        }
    };
}
</script>
@endsection

