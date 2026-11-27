<x-app-layout>
    <x-slot name="title">{{ __('app.valuation.title') }} — EthioProperty</x-slot>
    <div class="py-10 bg-[#f5f5f7] min-h-screen">
        <div class="wrap space-y-8">
            <nav class="flex items-center gap-2 text-xs text-[#6e6e73]">
                <a href="{{ route('home') }}" class="font-semibold text-[#315c50] hover:underline transition">{{ \Illuminate\Support\Facades\Lang::has('app.nav.home') ? __('app.nav.home') : __('Home') }}</a>
                <span>/</span>
                <span class="text-[#1d1d1f] font-semibold">{{ __('app.valuation.title') }}</span>
            </nav>

            <div class="ere-panel p-6 sm:p-10">
                <div class="eyebrow mb-2">
                    Module 35 · Automated Valuation Engine (AVM)
                </div>
                <h1 class="text-3xl sm:text-5xl font-semibold text-[#1d1d1f] tracking-[-0.06em]">
                    {{ __('app.valuation.title') }}
                </h1>
                <p class="mt-2 text-sm sm:text-base text-[#6e6e73] max-w-3xl leading-relaxed">
                    {{ __('app.valuation.subtitle') }}
                </p>
            </div>

            {{-- AVM Alpine Engine --}}
            <div
                x-data="{
                    area: {{ $initialArea }},
                    medianSqm: {{ $initialMedianSqm }},
                    sampleSize: {{ $initialSampleSize }},
                    condition: '{{ $initialCondition }}',
                    hasGenerator: {{ $initialHasGenerator ? 'true' : 'false' }},
                    hasSolar: {{ $initialHasSolar ? 'true' : 'false' }},
                    hasReserveWater: {{ $initialHasReserveWater ? 'true' : 'false' }},
                    verificationLevel: {{ $initialVerificationLevel }},

                    estimatedMid: {{ $calculation['estimated_mid_etb'] ?? 0 }},
                    estimatedLow: {{ $calculation['estimated_low_etb'] ?? 0 }},
                    estimatedHigh: {{ $calculation['estimated_high_etb'] ?? 0 }},
                    confidenceScore: {{ $calculation['confidence_score'] ?? 50 }},
                    adjustedSqm: {{ $calculation['adjusted_price_per_sqm_etb'] ?? 0 }},
                    totalAdjustmentPct: {{ $calculation['total_adjustment_pct'] ?? 0 }},
                    errorMessage: '',

                    calculate() {
                        if (this.area <= 0 || this.medianSqm <= 0 || this.sampleSize < 0) {
                            this.errorMessage = 'Please provide a positive area, median price per m², and non-negative sample size.';
                            return;
                        }

                        this.errorMessage = '';
                        let adj = 0;

                        if (this.condition === 'brand_new') adj += 0.08;
                        else if (this.condition === 'excellent') adj += 0.04;
                        else if (this.condition === 'needs_renovation') adj -= 0.12;

                        if (this.hasGenerator) adj += 0.035;
                        if (this.hasSolar) adj += 0.025;
                        if (this.hasReserveWater) adj += 0.015;
                        if (Number(this.verificationLevel) >= 3) adj += 0.025;

                        this.totalAdjustmentPct = Math.round(adj * 10000) / 100;
                        this.adjustedSqm = Math.round(this.medianSqm * (1 + adj) * 100) / 100;
                        this.estimatedMid = Math.round(this.adjustedSqm * this.area * 100) / 100;

                        // Confidence: min(92, max(45, 50 + (sample_size * 2)))
                        this.confidenceScore = Math.min(92, Math.max(45, 50 + (Number(this.sampleSize) * 2)));

                        const rangePct = this.confidenceScore >= 80 ? 0.07 : 0.12;
                        this.estimatedLow = Math.round(this.estimatedMid * (1 - rangePct) * 100) / 100;
                        this.estimatedHigh = Math.round(this.estimatedMid * (1 + rangePct) * 100) / 100;
                    },

                    formatEtb(val) {
                        return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    }
                }"
                class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start"
            >
                {{-- Left: Inputs Card --}}
                <div class="lg:col-span-6 ere-panel p-6 sm:p-8 space-y-6">
                    <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-4">
                        <h2 class="text-xl font-bold text-[#1d1d1f]">
                            Property Valuation Inputs
                        </h2>
                        <span class="text-xs font-bold px-3 py-1 bg-[#dce8e2] text-[#315c50] rounded-full">ETB Basis</span>
                    </div>

                    <div x-show="errorMessage" x-cloak class="p-4 rounded-[16px] bg-rose-50 border border-rose-200 text-rose-700 text-xs font-medium">
                        <span x-text="errorMessage"></span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="effective_area" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1.5">
                                {{ __('app.valuation.effective_area') }}
                            </label>
                            <div class="relative">
                                <input
                                    id="effective_area"
                                    type="number"
                                    min="10"
                                    step="5"
                                    x-model.number="area"
                                    @input="calculate()"
                                    class="ere-input pr-12 font-bold"
                                    placeholder="150"
                                    data-testid="input-avm-area"
                                >
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                    <span class="text-xs font-bold text-[#6e6e73]">m²</span>
                                </div>
                            </div>
                        </div>

                        <div>
                            <label for="median_sqm" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1.5">
                                {{ __('app.valuation.median_price_sqm') }}
                            </label>
                            <div class="relative">
                                <input
                                    id="median_sqm"
                                    type="number"
                                    min="5000"
                                    step="1000"
                                    x-model.number="medianSqm"
                                    @input="calculate()"
                                    class="ere-input pr-16 font-bold"
                                    placeholder="55000"
                                    data-testid="input-avm-median"
                                >
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                    <span class="text-xs font-bold text-[#6e6e73]">ETB</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label for="sample_size" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1.5">
                                {{ __('app.valuation.comparables_sample') }}
                            </label>
                            <input
                                id="sample_size"
                                type="number"
                                min="0"
                                max="100"
                                x-model.number="sampleSize"
                                @input="calculate()"
                                class="ere-input font-bold"
                                placeholder="12"
                                data-testid="input-avm-sample"
                            >
                            <span class="text-[11px] text-[#6e6e73] mt-1 block">Higher samples boost confidence</span>
                        </div>

                        <div>
                            <label for="property_condition" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1.5">
                                {{ __('app.valuation.condition') }}
                            </label>
                            <select
                                id="property_condition"
                                x-model="condition"
                                @change="calculate()"
                                class="ere-input font-bold"
                                data-testid="select-avm-condition"
                            >
                                <option value="brand_new">Brand New (+8.0%)</option>
                                <option value="excellent">Excellent Condition (+4.0%)</option>
                                <option value="good">Good Condition (0.0%)</option>
                                <option value="needs_renovation">Needs Renovation (-12.0%)</option>
                            </select>
                        </div>
                    </div>

                    <div class="pt-3 border-t border-[#e7e7ea] space-y-3">
                        <span class="text-xs font-bold text-[#6e6e73] uppercase tracking-wider block mb-2">Value-Add Infrastructure Adjustments</span>
                        <div class="space-y-2.5 text-xs text-[#1d1d1f]">
                            <label class="flex items-center gap-3 cursor-pointer p-3 rounded-[14px] bg-[#f5f5f7] hover:bg-[#dce8e2]/40 transition">
                                <input type="checkbox" x-model="hasGenerator" @change="calculate()" class="h-4 w-4 rounded accent-[#315c50]" data-testid="check-avm-generator">
                                <span class="font-semibold">Standby Generator Infrastructure (+3.5%)</span>
                            </label>

                            <label class="flex items-center gap-3 cursor-pointer p-3 rounded-[14px] bg-[#f5f5f7] hover:bg-[#dce8e2]/40 transition">
                                <input type="checkbox" x-model="hasSolar" @change="calculate()" class="h-4 w-4 rounded accent-[#315c50]" data-testid="check-avm-solar">
                                <span class="font-semibold">Solar Inverter &amp; Energy System (+2.5%)</span>
                            </label>

                            <label class="flex items-center gap-3 cursor-pointer p-3 rounded-[14px] bg-[#f5f5f7] hover:bg-[#dce8e2]/40 transition">
                                <input type="checkbox" x-model="hasReserveWater" @change="calculate()" class="h-4 w-4 rounded accent-[#315c50]" data-testid="check-avm-water">
                                <span class="font-semibold">Dedicated Reserve Water Tanker (+1.5%)</span>
                            </label>

                            <label class="flex items-center gap-3 cursor-pointer p-3 rounded-[14px] bg-[#f5f5f7] hover:bg-[#dce8e2]/40 transition">
                                <input type="checkbox" :checked="Number(verificationLevel) >= 3" @change="verificationLevel = $event.target.checked ? 3 : 1; calculate();" class="h-4 w-4 rounded accent-[#315c50]" data-testid="check-avm-verified">
                                <span class="font-semibold">Platform Title &amp; On-Site Verified Level 3+ (+2.5%)</span>
                            </label>
                        </div>
                    </div>
                </div>

                {{-- Right: Valuation Results Card --}}
                <div class="lg:col-span-6 space-y-6">
                    <div class="bg-[#1d1d1f] text-white rounded-[28px] p-6 sm:p-8 shadow-xl relative overflow-hidden space-y-6">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-white/10 pb-4">
                            <span class="text-xs font-bold uppercase tracking-wider text-[#dce8e2]">
                                Indicative Automated Estimate
                            </span>
                            <span
                                class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold"
                                :class="confidenceScore >= 80 ? 'bg-[#315c50] text-[#dce8e2]' : 'bg-amber-950 text-amber-200 border border-amber-700'"
                                data-testid="pill-avm-confidence"
                                x-text="'Confidence: ' + confidenceScore + '% (' + (confidenceScore >= 80 ? '±7% Band' : '±12% Band') + ')'"
                            ></span>
                        </div>

                        <div>
                            <div class="text-3xl sm:text-4xl lg:text-5xl font-bold text-white tracking-tight font-mono" data-testid="stat-avm-midpoint">
                                ETB <span x-text="formatEtb(estimatedMid)"></span>
                            </div>
                            <span class="text-xs text-[#a1a1a6] mt-2 block font-medium">
                                Adjusted Rate: <strong class="text-white font-mono" x-text="'ETB ' + formatEtb(adjustedSqm) + ' / m²'"></strong>
                                (<span :class="totalAdjustmentPct >= 0 ? 'text-[#dce8e2]' : 'text-rose-300'" x-text="(totalAdjustmentPct >= 0 ? '+' : '') + totalAdjustmentPct + '% net adjustment'"></span>)
                            </span>
                        </div>

                        <div class="border-t border-white/10 pt-5">
                            <span class="text-xs font-bold text-[#a1a1a6] uppercase tracking-wider block mb-3">
                                Indicative Valuation Range (ETB)
                            </span>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 text-center">
                                <div class="bg-white/5 rounded-[18px] p-4 border border-white/10">
                                    <span class="text-[10px] font-bold text-[#a1a1a6] block uppercase">Low Estimate</span>
                                    <span class="text-sm sm:text-base font-bold font-mono text-white mt-1 block" data-testid="stat-avm-low" x-text="'ETB ' + formatEtb(estimatedLow)"></span>
                                </div>
                                <div class="bg-[#315c50] rounded-[18px] p-4">
                                    <span class="text-[10px] font-bold text-[#dce8e2] block uppercase">Midpoint</span>
                                    <span class="text-sm sm:text-base font-bold font-mono text-white mt-1 block" data-testid="stat-avm-mid" x-text="'ETB ' + formatEtb(estimatedMid)"></span>
                                </div>
                                <div class="bg-white/5 rounded-[18px] p-4 border border-white/10">
                                    <span class="text-[10px] font-bold text-[#a1a1a6] block uppercase">High Estimate</span>
                                    <span class="text-sm sm:text-base font-bold font-mono text-white mt-1 block" data-testid="stat-avm-high" x-text="'ETB ' + formatEtb(estimatedHigh)"></span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="ere-panel p-6 sm:p-7 relative" data-testid="avm-statutory-disclaimer">
                        <div class="flex items-start gap-4">
                            <div class="p-3 bg-[#ece8df] rounded-[14px] text-[#315c50] flex-shrink-0 text-xl">
                                ⚖️
                            </div>
                            <div class="space-y-2 text-xs text-[#6e6e73] leading-relaxed">
                                <h3 class="font-bold text-sm text-[#1d1d1f]">
                                    Mandatory Statutory Notice — Proclamation No. 1357/2024
                                </h3>
                                <p>
                                    {{ \App\Domains\Valuation\Models\PropertyValuation::STATUTORY_DISCLAIMER_NOTICE }}
                                </p>
                                <div class="pt-3 flex flex-wrap items-center gap-3">
                                    <a href="{{ route('agents.index') }}" class="btn small" data-testid="btn-commission-valuer">
                                        {{ __('app.valuation.find_valuer') }} ↗
                                    </a>
                                    <span class="text-[11px] font-medium">SRS Sections 128 &amp; 177 Compliant</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
