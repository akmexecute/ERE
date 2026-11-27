@extends('layouts.app')

@section('content')
<div class="bg-[#f5f5f7] min-h-screen py-10" x-data="{
    structural: 90,
    electrical: 85,
    plumbing: 80,
    roof: 85,
    repairCost: 0,
    get overallScore() {
        let s = (parseFloat(this.structural) || 0) * 0.35;
        let e = (parseFloat(this.electrical) || 0) * 0.25;
        let p = (parseFloat(this.plumbing) || 0) * 0.20;
        let r = (parseFloat(this.roof) || 0) * 0.20;
        return (Math.round((s + e + p + r) * 100) / 100).toFixed(2);
    },
    get minScore() {
        return Math.min(
            parseFloat(this.structural) || 0,
            parseFloat(this.electrical) || 0,
            parseFloat(this.plumbing) || 0,
            parseFloat(this.roof) || 0
        );
    },
    get verdict() {
        let score = parseFloat(this.overallScore);
        let min = this.minScore;
        if (score >= 85.0 && min >= 70.0) return 'pass';
        if (score >= 65.0 && min >= 50.0) return 'conditional_pass';
        return 'fail_major_defects';
    },
    get isVl4() {
        return this.verdict === 'pass';
    }
}">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- Top Breadcrumb -->
        <div class="flex items-center justify-between">
            <a href="{{ route('services.bookings.show', $booking->booking_code) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>{{ __('Back to Booking') }} #{{ $booking->booking_code }}</span>
            </a>
            <span class="text-xs text-slate-400 font-mono">{{ __('Module 37 Structured Inspection Form') }}</span>
        </div>

        <!-- Header Card -->
        <div class="ere-panel p-6 sm:p-8">
            <div class="flex items-center gap-2 mb-2">
                <span class="px-3 py-1 rounded-full text-xs font-semibold bg-[#dce8e2] text-[#315c50]">
                    {{ __('Official Property Inspection') }}
                </span>
                <span class="text-xs text-slate-400 font-mono">ISO/IEC 17020 Compliant Standard</span>
            </div>
            <h1 class="text-2xl font-bold font-display text-slate-900">
                {{ __('Structured Property Inspection & Scoring') }}
            </h1>
            <p class="text-xs text-[#6e6e73] mt-1">
                {{ __('Assigned to property:') }} <strong class="text-[#1d1d1f]">{{ $property->title_en ?? $property->title }}</strong> · {{ $property->city?->name_en ?? 'Addis Ababa' }}
            </p>
        </div>

        <!-- Form & Live Calculator -->
        <form action="{{ route('services.inspections.store', $booking->booking_code) }}" method="POST" class="space-y-6">
            @csrf

            <!-- Live Scoring Preview Bar -->
            <div class="bg-white rounded-ere-xl border border-ere-border p-6 shadow-xs sticky top-4 z-20">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1">{{ __('Weighted Composite Score') }}</span>
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl font-extrabold text-slate-900 font-mono" x-text="overallScore">90.00</span>
                            <span class="text-xs text-slate-500">/ 100</span>
                        </div>
                        <span class="text-[11px] text-slate-500">
                            {{ __('Formula: Structural (35%) + Electrical (25%) + Plumbing (20%) + Roof (20%)') }}
                        </span>
                    </div>

                    <div class="flex items-center gap-4">
                        <div>
                            <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1">{{ __('Computed Verdict') }}</span>
                            <template x-if="verdict === 'pass'">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                    <span>✓</span> <span>PASS</span>
                                </span>
                            </template>
                            <template x-if="verdict === 'conditional_pass'">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-300">
                                    <span>⚠️</span> <span>CONDITIONAL PASS</span>
                                </span>
                            </template>
                            <template x-if="verdict === 'fail_major_defects'">
                                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-100 text-rose-800 border border-rose-300">
                                    <span>✕</span> <span>FAIL / MAJOR DEFECTS</span>
                                </span>
                            </template>
                        </div>

                        <div class="hidden sm:block pl-4 border-l border-slate-200">
                            <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1">{{ __('VL4 Badge') }}</span>
                            <template x-if="isVl4">
                                <span class="text-xs font-bold text-emerald-700 flex items-center gap-1">
                                    <span>🛡️</span> {{ __('Eligible') }}
                                </span>
                            </template>
                            <template x-if="!isVl4">
                                <span class="text-xs text-slate-400 italic">{{ __('Requires ≥85 score & ≥70 min') }}</span>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4 Subsystems Input Section -->
            <div class="bg-white rounded-ere-xl border border-ere-border p-6 shadow-xs space-y-6">
                <h3 class="text-sm font-bold text-slate-900 border-b border-slate-100 pb-3 flex items-center justify-between">
                    <span>{{ __('Subsystem Technical Assessments (0 to 100)') }}</span>
                    <span class="text-xs text-[#6e6e73] font-normal">{{ __('All four disciplines required') }}</span>
                </h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <!-- 1. Structural -->
                    <div class="bg-[#f5f5f7] p-4 rounded-[18px] border border-[#e7e7ea] space-y-3">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-[#1d1d1f] flex items-center gap-1.5">
                                <span>🏛️</span>
                                <span>{{ __('1. Structural Integrity') }}</span>
                            </label>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#dce8e2] text-[#315c50]">{{ __('Weight: 35%') }}</span>
                        </div>
                        <p class="text-xs text-[#6e6e73]">{{ __('Columns, beams, foundations, shear walls, load-bearing masonry, settlement cracks.') }}</p>
                        <div class="flex items-center gap-3">
                            <input type="range" min="0" max="100" step="1" x-model="structural" class="w-full accent-[#315c50]">
                            <input type="number" name="structural_score" min="0" max="100" step="0.1" x-model="structural" required class="w-20 text-center text-sm font-mono font-bold px-2 py-1.5 border border-[#e7e7ea] rounded-[12px] bg-white text-[#1d1d1f]">
                        </div>
                    </div>

                    <!-- 2. Electrical -->
                    <div class="bg-[#f5f5f7] p-4 rounded-[18px] border border-[#e7e7ea] space-y-3">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-[#1d1d1f] flex items-center gap-1.5">
                                <span>⚡</span>
                                <span>{{ __('2. Electrical Systems') }}</span>
                            </label>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#dce8e2] text-[#315c50]">{{ __('Weight: 25%') }}</span>
                        </div>
                        <p class="text-xs text-[#6e6e73]">{{ __('Distribution boards, circuit breakers, earth grounding, copper conductors, switchgear.') }}</p>
                        <div class="flex items-center gap-3">
                            <input type="range" min="0" max="100" step="1" x-model="electrical" class="w-full accent-[#315c50]">
                            <input type="number" name="electrical_score" min="0" max="100" step="0.1" x-model="electrical" required class="w-20 text-center text-sm font-mono font-bold px-2 py-1.5 border border-[#e7e7ea] rounded-[12px] bg-white text-[#1d1d1f]">
                        </div>
                    </div>

                    <!-- 3. Plumbing -->
                    <div class="bg-[#f5f5f7] p-4 rounded-[18px] border border-[#e7e7ea] space-y-3">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-[#1d1d1f] flex items-center gap-1.5">
                                <span>🚰</span>
                                <span>{{ __('3. Plumbing & Drainage') }}</span>
                            </label>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#dce8e2] text-[#315c50]">{{ __('Weight: 20%') }}</span>
                        </div>
                        <p class="text-xs text-[#6e6e73]">{{ __('Supply pipes, pressure tests, waste drainage, sewer trap venting, water reservoirs.') }}</p>
                        <div class="flex items-center gap-3">
                            <input type="range" min="0" max="100" step="1" x-model="plumbing" class="w-full accent-[#315c50]">
                            <input type="number" name="plumbing_score" min="0" max="100" step="0.1" x-model="plumbing" required class="w-20 text-center text-sm font-mono font-bold px-2 py-1.5 border border-[#e7e7ea] rounded-[12px] bg-white text-[#1d1d1f]">
                        </div>
                    </div>

                    <!-- 4. Roof -->
                    <div class="bg-[#f5f5f7] p-4 rounded-[18px] border border-[#e7e7ea] space-y-3">
                        <div class="flex items-center justify-between">
                            <label class="text-xs font-bold text-[#1d1d1f] flex items-center gap-1.5">
                                <span>🏠</span>
                                <span>{{ __('4. Roof & Waterproofing') }}</span>
                            </label>
                            <span class="px-2.5 py-0.5 rounded-full text-[11px] font-semibold bg-[#dce8e2] text-[#315c50]">{{ __('Weight: 20%') }}</span>
                        </div>
                        <p class="text-xs text-[#6e6e73]">{{ __('Roof trusses, decking, membranes, gutters, downspouts, flashing, water ponding.') }}</p>
                        <div class="flex items-center gap-3">
                            <input type="range" min="0" max="100" step="1" x-model="roof" class="w-full accent-[#315c50]">
                            <input type="number" name="roof_score" min="0" max="100" step="0.1" x-model="roof" required class="w-20 text-center text-sm font-mono font-bold px-2 py-1.5 border border-[#e7e7ea] rounded-[12px] bg-white text-[#1d1d1f]">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Repair Estimates & Findings Checklist -->
            <div class="ere-panel p-6 space-y-6">
                <h3 class="text-sm font-bold text-[#1d1d1f] border-b border-[#e7e7ea] pb-3">{{ __('Findings & Estimated Remediation') }}</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">
                            {{ __('Estimated Remediation / Repair Cost (ETB)') }}
                        </label>
                        <div class="relative">
                            <input
                                type="number"
                                name="estimated_repair_cost_etb"
                                min="0"
                                step="100"
                                x-model="repairCost"
                                placeholder="0.00"
                                class="w-full ere-input text-xs pl-3 pr-12 py-2 font-mono"
                            />
                            <span class="absolute right-3 top-2 text-xs font-bold text-[#6e6e73]">ETB</span>
                        </div>
                        <p class="text-[11px] text-[#6e6e73] mt-1">{{ __('Enter 0 if no corrective repairs are needed.') }}</p>
                    </div>

                    <!-- Checklist -->
                    <div class="space-y-2">
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Mandatory Inspection Checklist Items') }}</label>
                        <label class="flex items-center gap-2 text-xs text-[#1d1d1f]">
                            <input type="checkbox" name="checklist_findings[foundation_verified]" value="1" checked class="rounded accent-[#315c50]">
                            <span>{{ __('Foundation and sub-structure surveyed') }}</span>
                        </label>
                        <label class="flex items-center gap-2 text-xs text-[#1d1d1f]">
                            <input type="checkbox" name="checklist_findings[grounding_tested]" value="1" checked class="rounded accent-[#315c50]">
                            <span>{{ __('Electrical earth grounding tested and within safety limits') }}</span>
                        </label>
                        <label class="flex items-center gap-2 text-xs text-[#1d1d1f]">
                            <input type="checkbox" name="checklist_findings[plumbing_pressure_tested]" value="1" checked class="rounded accent-[#315c50]">
                            <span>{{ __('Water supply static pressure verified without active leaks') }}</span>
                        </label>
                        <label class="flex items-center gap-2 text-xs text-[#1d1d1f]">
                            <input type="checkbox" name="checklist_findings[moisture_intrusion_checked]" value="1" checked class="rounded accent-[#315c50]">
                            <span>{{ __('Roof deck and ceiling inspected for moisture intrusion') }}</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Professional Notes & Recommendations') }}</label>
                    <textarea
                        name="professional_notes"
                        rows="4"
                        placeholder="{{ __('Detail key observations, structural recommendations, or required repairs before occupancy...') }}"
                        class="w-full ere-input text-xs p-3"
                    ></textarea>
                </div>
            </div>

            <!-- Legal Attestation & Vault Notice -->
            <div class="bg-[#ece8df] rounded-[24px] border border-[#e7e7ea] p-6 space-y-4">
                <div class="flex items-start gap-3">
                    <span class="text-[#315c50] text-lg">🛡️</span>
                    <div class="text-xs text-[#1d1d1f] space-y-1">
                        <p class="font-bold">{{ __('Electronic Attestation & Private Document Vault Archival') }}</p>
                        <p class="leading-relaxed text-[#6e6e73]">
                            {{ __('By signing and submitting this inspection report, you certify under your registered professional licence that the physical inspection was conducted in accordance with Ethiopian building codes and ERE quality guidelines. The final certificate will be cryptographically signed with a SHA-256 hash, sealed, and permanently archived in the Module 05 Private Document Vault.') }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 pt-4">
                <a href="{{ route('services.bookings.show', $booking->booking_code) }}" class="px-5 py-2.5 bg-white hover:bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea] rounded-full text-xs font-semibold transition">
                    {{ __('Cancel') }}
                </a>
                <button type="submit" class="px-6 py-2.5 bg-[#1d1d1f] hover:bg-[#315c50] text-white rounded-full text-xs font-semibold flex items-center gap-2 transition">
                    <span>🔏</span>
                    <span>{{ __('Sign, Issue Certificate & Store in Vault') }}</span>
                </button>
            </div>
        </form>

    </div>
</div>
@endsection

