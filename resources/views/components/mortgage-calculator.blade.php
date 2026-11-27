@props([
    'price' => 15000000, // Default 15M ETB
    'currency' => 'ETB',
    'defaultDownPaymentPercent' => 20,
    'defaultInterestRate' => 17.5, // Standard Ethiopian commercial bank mortgage rate
    'defaultTermYears' => 20,
])

<div {{ $attributes->merge(['class' => 'bg-ere-surface border border-ere-border rounded-[10px] p-5 sm:p-7 shadow-xl space-y-6']) }}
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

    <!-- Card Header -->
    <div class="flex items-center justify-between border-b border-ere-border pb-4">
        <div>
            <span class="text-[11px] font-bold uppercase tracking-wider text-ere-gold">Financial Advisory</span>
            <h3 class="font-serif text-xl sm:text-2xl font-bold text-ere-text tracking-tight">Mortgage & Financing Calculator</h3>
        </div>
        <div class="w-10 h-10 rounded-[6px] bg-ere-bg border border-ere-border flex items-center justify-center text-ere-gold text-lg">
            🏦
        </div>
    </div>

    <!-- Inputs & Sliders -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
        <!-- Property Price -->
        <div class="space-y-2">
            <div class="flex justify-between items-center text-xs">
                <label class="font-semibold text-ere-text">Property Price ({{ $currency }})</label>
                <span class="font-mono text-ere-gold font-bold" x-text="'ETB ' + formatEtb(price)"></span>
            </div>
            <input
                type="number"
                x-model.number="price"
                min="500000"
                step="100000"
                class="w-full px-3 py-2 rounded-[6px] bg-ere-bg border border-ere-border text-ere-text text-sm focus:border-ere-gold focus:outline-none"
            >
        </div>

        <!-- Down Payment (%) -->
        <div class="space-y-2">
            <div class="flex justify-between items-center text-xs">
                <label class="font-semibold text-ere-text">Down Payment (<span x-text="downPercent + '%'"></span>)</label>
                <span class="font-mono text-ere-muted" x-text="'ETB ' + formatEtb(downPaymentAmount)"></span>
            </div>
            <input
                type="range"
                x-model.number="downPercent"
                min="10"
                max="80"
                step="5"
                class="w-full accent-ere-gold cursor-pointer"
            >
            <div class="flex justify-between text-[10px] text-ere-muted">
                <span>10% (Min)</span>
                <span>20% (Standard)</span>
                <span>50%</span>
                <span>80%</span>
            </div>
        </div>

        <!-- Loan Term (Years) -->
        <div class="space-y-2">
            <div class="flex justify-between items-center text-xs">
                <label class="font-semibold text-ere-text">Loan Term</label>
                <span class="font-mono text-ere-gold font-bold" x-text="years + ' Years (' + totalMonths + ' mo)'"></span>
            </div>
            <div class="grid grid-cols-5 gap-1.5">
                <template x-for="yr in [5, 10, 15, 20, 25]" :key="yr">
                    <button
                        type="button"
                        @click="years = yr"
                        :class="years === yr ? 'bg-[#dce8e2] text-[#315c50] font-bold shadow-xs' : 'bg-[#f5f5f7] text-[#6e6e73] hover:text-[#1d1d1f] border border-[#e7e7ea]'"
                        class="py-1.5 rounded-full text-xs font-semibold transition cursor-pointer"
                        x-text="yr + 'y'"
                    ></button>
                </template>
            </div>
        </div>

        <!-- Interest Rate (%) -->
        <div class="space-y-2">
            <div class="flex justify-between items-center text-xs">
                <label class="font-semibold text-ere-text">Annual Interest Rate (Bank)</label>
                <span class="font-mono text-ere-gold font-bold" x-text="interestRate + '%'"></span>
            </div>
            <input
                type="range"
                x-model.number="interestRate"
                min="12.0"
                max="24.0"
                step="0.5"
                class="w-full accent-ere-gold cursor-pointer"
            >
            <div class="flex justify-between text-[10px] text-ere-muted">
                <span>12% (Gov)</span>
                <span>17.5% (Avg Commercial)</span>
                <span>24%</span>
            </div>
        </div>
    </div>

    <!-- Monthly Payment Hero Summary -->
    <div class="p-5 rounded-[8px] bg-ere-bg border border-ere-border flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <span class="text-xs text-ere-muted uppercase tracking-wider block">Estimated Monthly Payment</span>
            <div class="flex items-baseline gap-2 mt-1">
                <span class="font-serif text-3xl sm:text-4xl font-bold text-ere-gold tracking-tight" x-text="'ETB ' + formatEtb(monthlyPayment)"></span>
                <span class="text-xs text-ere-muted">/ month</span>
            </div>
            <p class="text-[11px] text-ere-muted mt-1">
                Based on <span x-text="years"></span>-year amortized schedule at <span x-text="interestRate"></span>% annual bank rate.
            </p>
        </div>

        <div class="sm:text-right space-y-1 text-xs border-t sm:border-t-0 pt-3 sm:pt-0 border-ere-border">
            <div>
                <span class="text-ere-muted">Loan Principal: </span>
                <span class="font-mono text-ere-text font-bold" x-text="'ETB ' + formatEtb(loanAmount)"></span>
            </div>
            <div>
                <span class="text-ere-muted">Total Interest: </span>
                <span class="font-mono text-ere-text font-bold" x-text="'ETB ' + formatEtb(totalInterest)"></span>
            </div>
            <div>
                <span class="text-ere-muted">Total Outlay: </span>
                <span class="font-mono text-ere-gold font-bold" x-text="'ETB ' + formatEtb(totalPayment + downPaymentAmount)"></span>
            </div>
        </div>
    </div>

    <!-- Ethiopian Banking Context Note -->
    <div class="text-[11px] text-ere-muted leading-relaxed flex items-start gap-2 pt-2 border-t border-ere-border">
        <span class="text-ere-gold">ℹ️</span>
        <span>
            <strong>National Bank of Ethiopia Note:</strong> Down payments typically range between 20%–30% for primary residences and 40% for diaspora loans. Actual bank terms, approval conditions, and fees vary across CBE, Awash, Dashen, and Bank of Abyssinia.
        </span>
    </div>
</div>

