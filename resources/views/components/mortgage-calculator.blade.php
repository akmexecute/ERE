@props([
    'price' => 15000000, // Default 15M ETB
    'currency' => 'ETB',
    'defaultDownPaymentPercent' => 20,
    'defaultInterestRate' => 17.5, // Standard Ethiopian commercial bank mortgage rate
    'defaultTermYears' => 20,
])

<div {{ $attributes->merge(['class' => 'haven-side-card space-y-5']) }}
     x-data="{
        price: {{ (float) $price ?: 15000000 }},
        downPercent: {{ (float) $defaultDownPaymentPercent }},
        interestRate: {{ (float) $defaultInterestRate }},
        years: {{ (int) $defaultTermYears }},

        get downPaymentAmount() {
            return Math.round(this.price * (this.downPercent / 100));
        },
        get loanAmount() {
            return Math.max(0, this.price - this.downPaymentAmount);
        },
        get monthlyRate() {
            return (this.interestRate / 100) / 12;
        },
        get totalMonths() {
            return this.years * 12;
        },
        get monthlyPayment() {
            if (this.loanAmount <= 0) return 0;
            if (this.monthlyRate <= 0) return Math.round(this.loanAmount / this.totalMonths);
            var r = this.monthlyRate;
            var n = this.totalMonths;
            var payment = (this.loanAmount * r) / (1 - Math.pow(1 + r, -n));
            return Math.round(payment);
        },
        get totalPayment() {
            return this.monthlyPayment * this.totalMonths;
        },
        get totalInterest() {
            return Math.max(0, this.totalPayment - this.loanAmount);
        },
        formatEtb(val) {
            return new Intl.NumberFormat('en-US').format(Math.round(val));
        }
     }">

    <!-- Haven Side Card Header -->
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-2.5">
            <span class="w-9 h-9 rounded-xl bg-[var(--accent-soft)] text-[var(--accent)] grid place-items-center shrink-0">
                <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="4" y="2.5" width="16" height="19" rx="2.5"/><path d="M8 7h8M8 12h2M14 12h2M8 17h2M14 17h2"/>
                </svg>
            </span>
            <div>
                <span class="text-[10px] font-bold uppercase tracking-wider text-[var(--accent)] block">Financial Advisory</span>
                <h3 class="font-bold text-base text-[var(--ink)] tracking-tight">Mortgage &amp; Financing Calculator</h3>
            </div>
        </div>
    </div>

    <!-- Haven Monthly Estimate Highlight Card -->
    <div class="haven-calc-total">
        <small>Estimated Monthly Payment</small>
        <b x-text="'{{ $currency }} ' + formatEtb(monthlyPayment)"></b>
        <span class="block text-xs text-[var(--muted)] mt-1">
            Based on <span x-text="years"></span>-year schedule at <span x-text="interestRate"></span>% bank rate
        </span>
    </div>

    <!-- Haven Range Sliders & Inputs -->
    <div class="space-y-4">
        <div class="space-y-1.5">
            <div class="flex justify-between items-baseline text-xs">
                <label class="text-[var(--muted)] font-medium">Property Price ({{ $currency }})</label>
                <strong class="font-mono text-[var(--ink)] font-bold" x-text="'ETB ' + formatEtb(price)"></strong>
            </div>
            <input
                type="number"
                x-model.number="price"
                min="500000"
                step="100000"
                class="haven-input w-full py-2.5 text-sm font-semibold"
            >
        </div>

        <div class="space-y-1.5">
            <div class="flex justify-between items-baseline text-xs">
                <label class="text-[var(--muted)] font-medium">Down Payment (<span x-text="downPercent + '%'"></span>)</label>
                <strong class="font-mono text-[var(--ink)] font-bold" x-text="'ETB ' + formatEtb(downPaymentAmount)"></strong>
            </div>
            <input
                type="range"
                x-model.number="downPercent"
                min="10"
                max="80"
                step="5"
                class="haven-range cursor-pointer"
            >
            <div class="flex justify-between text-[10px] text-[var(--muted)]">
                <span>10% Min</span>
                <span>20% Std</span>
                <span>50%</span>
                <span>80%</span>
            </div>
        </div>

        <div class="space-y-1.5">
            <div class="flex justify-between items-baseline text-xs">
                <label class="text-[var(--muted)] font-medium">Annual Bank Interest Rate</label>
                <strong class="font-mono text-[var(--accent)] font-bold" x-text="interestRate + '%'"></strong>
            </div>
            <input
                type="range"
                x-model.number="interestRate"
                min="12.0"
                max="24.0"
                step="0.5"
                class="haven-range cursor-pointer"
            >
            <div class="flex justify-between text-[10px] text-[var(--muted)]">
                <span>12% Gov</span>
                <span>17.5% Commercial</span>
                <span>24%</span>
            </div>
        </div>

        <div class="space-y-1.5">
            <div class="flex justify-between items-baseline text-xs">
                <label class="text-[var(--muted)] font-medium">Loan Term</label>
                <strong class="font-mono text-[var(--ink)] font-bold" x-text="years + ' Years'"></strong>
            </div>
            <div class="grid grid-cols-5 gap-1.5">
                <template x-for="yr in [5, 10, 15, 20, 25]" :key="yr">
                    <button
                        type="button"
                        @click="years = yr"
                        :class="years === yr ? 'bg-[var(--accent)] text-[var(--on-accent)] font-bold shadow-xs' : 'bg-[var(--surface-2)] text-[var(--muted)] hover:text-[var(--ink)] border border-[var(--line)]'"
                        class="py-1.5 rounded-full text-xs font-semibold transition cursor-pointer"
                        x-text="yr + 'y'"
                    ></button>
                </template>
            </div>
        </div>
    </div>

    <!-- Breakdown Footer -->
    <div class="pt-4 border-t border-[var(--line)] space-y-2 text-xs">
        <div class="flex justify-between">
            <span class="text-[var(--muted)]">Loan Principal</span>
            <strong class="font-mono text-[var(--ink)]" x-text="'ETB ' + formatEtb(loanAmount)"></strong>
        </div>
        <div class="flex justify-between">
            <span class="text-[var(--muted)]">Total Interest</span>
            <strong class="font-mono text-[var(--ink)]" x-text="'ETB ' + formatEtb(totalInterest)"></strong>
        </div>
        <div class="flex justify-between">
            <span class="text-[var(--muted)]">Total Outlay</span>
            <strong class="font-mono text-[var(--accent)]" x-text="'ETB ' + formatEtb(totalPayment + downPaymentAmount)"></strong>
        </div>
    </div>

    <div class="text-[11px] text-[var(--muted)] leading-relaxed flex items-start gap-2 pt-3 border-t border-[var(--line)]">
        <span class="text-[var(--accent)]">ℹ️</span>
        <span>
            <strong>National Bank of Ethiopia Note:</strong> Down payments typically range between 20%–30% for primary residences and 40% for diaspora loans across CBE, Awash, Dashen, and Bank of Abyssinia.
        </span>
    </div>
</div>
