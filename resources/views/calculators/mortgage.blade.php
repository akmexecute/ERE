<x-app-layout>
    <x-slot name="title">{{ __('app.calculators.mortgage_title') }}</x-slot>

    <section class="haven-page-hero">
        <div class="wrap space-y-3 haven-fade">
            <nav class="haven-breadcrumb">
                <a href="{{ route('home') }}">{{ \Illuminate\Support\Facades\Lang::has('app.nav.home') ? __('app.nav.home') : __('Home') }}</a>
                <span>/</span>
                <span class="text-[var(--ink)] font-semibold">{{ __('app.calculators.mortgage_title') }}</span>
            </nav>
            <div class="haven-pill">
                Module 36 · Ethiopian Financial Modeling
            </div>
            <h1 class="text-3xl sm:text-5xl font-extrabold text-[var(--ink)] tracking-[-0.04em]">
                {{ __('app.calculators.mortgage_title') }}
            </h1>
            <p class="text-sm sm:text-base text-[var(--muted)] max-w-3xl leading-relaxed">
                {{ __('app.calculators.mortgage_subtitle') }}
            </p>
        </div>
    </section>

    <div class="py-8 sm:py-12 bg-[var(--bg)] min-h-screen">
        <div class="wrap space-y-8 haven-fade">
            {{-- Main Interactive Calculator (Alpine.js) --}}
            <div
                x-data="{
                    price: {{ $initialPrice }},
                    downPayment: {{ $initialDownPayment }},
                    interestRate: {{ $initialInterest }},
                    termYears: {{ $initialTerm }},
                    monthlyPayment: {{ $calculation['monthly_payment_etb'] ?? 0 }},
                    totalPayment: {{ $calculation['total_payment_etb'] ?? 0 }},
                    totalInterest: {{ $calculation['total_interest_etb'] ?? 0 }},
                    loanAmount: {{ $calculation['loan_amount_etb'] ?? 0 }},
                    ltv: {{ $calculation['loan_to_value_pct'] ?? 0 }},
                    errorMessage: '',

                    calculate() {
                        const P = Math.max(0, this.price - this.downPayment);
                        this.loanAmount = P;

                        if (this.price <= 0 || this.downPayment < 0 || this.downPayment >= this.price || this.termYears <= 0 || this.interestRate < 0) {
                            if (this.downPayment >= this.price) {
                                this.errorMessage = 'Down payment must be less than the property purchase price.';
                            } else if (this.price <= 0) {
                                this.errorMessage = 'Property price must be greater than zero ETB.';
                            } else {
                                this.errorMessage = 'Please provide valid positive calculation parameters.';
                            }
                            return;
                        }

                        this.errorMessage = '';
                        this.ltv = Math.round((P / this.price) * 10000) / 100;
                        const n = this.termYears * 12;

                        if (this.interestRate === 0) {
                            this.monthlyPayment = Math.round((P / n) * 100) / 100;
                            this.totalPayment = Math.round(P * 100) / 100;
                            this.totalInterest = 0;
                        } else {
                            const r = (this.interestRate / 100) / 12;
                            const factor = Math.pow(1 + r, n);
                            const rawMonthly = P * ((r * factor) / (factor - 1));
                            this.monthlyPayment = Math.round(rawMonthly * 100) / 100;
                            this.totalPayment = Math.round((this.monthlyPayment * n) * 100) / 100;
                            this.totalInterest = Math.round((this.totalPayment - P) * 100) / 100;
                        }
                    },

                    formatEtb(val) {
                        return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    }
                }"
                class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start"
            >
                {{-- Left: Input Form Card --}}
                <div class="lg:col-span-7 haven-card haven-reveal p-6 sm:p-8">
                    <h2 class="text-lg font-bold text-[var(--ink)] mb-6 flex items-center justify-between">
                        <span>Financing Parameters</span>
                        <span class="haven-pill font-mono">ETB Currency</span>
                    </h2>

                    {{-- Error alert --}}
                    <div x-show="errorMessage" x-cloak class="mb-6 p-4 rounded-xl bg-rose-500/10 border border-rose-500/25 text-rose-700 dark:text-rose-300 text-sm">
                        <span class="font-bold">Validation notice: </span>
                        <span x-text="errorMessage"></span>
                    </div>

                    <div class="space-y-6">
                        {{-- Property Price --}}
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label for="property_price" class="text-sm font-semibold text-[var(--ink)]">
                                    {{ __('app.calculators.property_price') }}
                                </label>
                                <span class="text-xs font-medium text-[var(--accent)] font-mono font-bold" x-text="'ETB ' + formatEtb(price)"></span>
                            </div>
                            <div class="relative">
                                <input
                                    id="property_price"
                                    type="number"
                                    min="100000"
                                    step="50000"
                                    x-model.number="price"
                                    @input="calculate()"
                                    class="haven-input !pr-16"
                                    placeholder="20000000"
                                    data-testid="input-property-price"
                                >
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                    <span class="text-xs font-bold text-[var(--muted)]">ETB</span>
                                </div>
                            </div>
                        </div>

                        {{-- Down Payment --}}
                        <div>
                            <div class="flex items-center justify-between mb-2">
                                <label for="down_payment" class="text-sm font-semibold text-[var(--ink)]">
                                    {{ __('app.calculators.down_payment') }}
                                </label>
                                <span class="text-xs font-medium text-[var(--muted)] font-mono" x-text="'ETB ' + formatEtb(downPayment) + ' (' + (price > 0 ? Math.round((downPayment/price)*100) : 0) + '%)'"></span>
                            </div>
                            <div class="relative">
                                <input
                                    id="down_payment"
                                    type="number"
                                    min="0"
                                    step="50000"
                                    x-model.number="downPayment"
                                    @input="calculate()"
                                    class="haven-input !pr-16"
                                    placeholder="5000000"
                                    data-testid="input-down-payment"
                                >
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                    <span class="text-xs font-bold text-[var(--muted)]">ETB</span>
                                </div>
                            </div>
                        </div>

                        {{-- Annual Interest Rate & Term --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="interest_rate" class="block text-sm font-semibold text-[var(--ink)] mb-2">
                                    {{ __('app.calculators.interest_rate') }}
                                </label>
                                <div class="relative">
                                    <input
                                        id="interest_rate"
                                        type="number"
                                        min="0"
                                        max="40"
                                        step="0.25"
                                        x-model.number="interestRate"
                                        @input="calculate()"
                                        class="haven-input !pr-12"
                                        placeholder="12.0"
                                        data-testid="input-interest-rate"
                                    >
                                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                        <span class="text-xs font-bold text-[var(--muted)]">%</span>
                                    </div>
                                </div>
                                <p class="text-xs text-[var(--muted)] mt-1">Ethiopian banks typically range 11.5% - 16.5%</p>
                            </div>

                            <div>
                                <label for="term_years" class="block text-sm font-semibold text-[var(--ink)] mb-2">
                                    {{ __('app.calculators.loan_term') }}
                                </label>
                                <div class="relative">
                                    <input
                                        id="term_years"
                                        type="number"
                                        min="1"
                                        max="30"
                                        step="1"
                                        x-model.number="termYears"
                                        @input="calculate()"
                                        class="haven-input !pr-16"
                                        placeholder="10"
                                        data-testid="input-term-years"
                                    >
                                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                        <span class="text-xs font-bold text-[var(--muted)]">Yrs</span>
                                    </div>
                                </div>
                                <p class="text-xs text-[var(--muted)] mt-1" x-text="(termYears * 12) + ' monthly payments'"></p>
                            </div>
                        </div>

                        {{-- Quick Presets --}}
                        <div class="pt-3 border-t border-[var(--line)]">
                            <span class="text-xs font-bold text-[var(--muted)] block mb-2.5">Standard Bank Scenarios:</span>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    @click="price = 15000000; downPayment = 4500000; interestRate = 12.5; termYears = 15; calculate();"
                                    class="btn ghost small cursor-pointer"
                                >
                                    Commercial Bank (15y · 12.5%)
                                </button>
                                <button
                                    type="button"
                                    @click="price = 20000000; downPayment = 5000000; interestRate = 12.0; termYears = 10; calculate();"
                                    class="btn ghost small cursor-pointer"
                                >
                                    Standard 10y (Baseline)
                                </button>
                                <button
                                    type="button"
                                    @click="price = 8000000; downPayment = 1600000; interestRate = 0.0; termYears = 5; calculate();"
                                    class="btn ghost small cursor-pointer"
                                >
                                    Interest-Free / Developer Plan (0%)
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right: Results Hero & Breakdown Card --}}
                <div class="lg:col-span-5 space-y-6 sticky top-24">
                    <div class="bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173454] text-white rounded-[26px] p-6 sm:p-8 shadow-xl relative overflow-hidden border border-white/10">
                        <div class="flex items-center justify-between mb-4">
                            <span class="text-xs font-bold uppercase tracking-wider text-[#ff8e66]">Estimated Monthly Commitment</span>
                            <span
                                class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#f15a24] text-white"
                                x-text="'LTV: ' + ltv + '%'"
                                data-testid="pill-ltv"
                            ></span>
                        </div>

                        <div class="mb-6">
                            <div class="text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight font-mono" data-testid="stat-monthly-payment">
                                ETB <span x-text="formatEtb(monthlyPayment)"></span>
                            </div>
                            <span class="text-xs text-white/65 mt-1 block">per month for <strong x-text="termYears * 12" class="text-white"></strong> instalments</span>
                        </div>

                        <div class="border-t border-white/10 pt-5 space-y-3.5 text-sm">
                            <div class="flex justify-between items-center text-white/80">
                                <span>{{ __('app.calculators.loan_amount') }}:</span>
                                <span class="font-bold font-mono text-white" data-testid="stat-loan-amount" x-text="'ETB ' + formatEtb(loanAmount)"></span>
                            </div>
                            <div class="flex justify-between items-center text-white/80">
                                <span>{{ __('app.calculators.total_interest') }}:</span>
                                <span class="font-bold font-mono text-[#ff8e66]" data-testid="stat-total-interest" x-text="'ETB ' + formatEtb(totalInterest)"></span>
                            </div>
                            <div class="flex justify-between items-center text-white/80">
                                <span>{{ __('app.calculators.total_payment') }}:</span>
                                <span class="font-bold font-mono text-white text-base" data-testid="stat-total-payment" x-text="'ETB ' + formatEtb(totalPayment)"></span>
                            </div>
                        </div>

                        <div class="mt-6 pt-5 border-t border-white/10">
                            <div class="flex justify-between text-xs text-white/65 mb-1.5 font-medium">
                                <span>Principal (<span x-text="totalPayment > 0 ? Math.round((loanAmount/totalPayment)*100) : 100"></span>%)</span>
                                <span>Interest (<span x-text="totalPayment > 0 ? Math.round((totalInterest/totalPayment)*100) : 0"></span>%)</span>
                            </div>
                            <div class="h-2.5 w-full bg-white/15 rounded-full overflow-hidden flex">
                                <div class="bg-[#ff8e66] h-full transition-all duration-300" :style="'width: ' + (totalPayment > 0 ? (loanAmount/totalPayment)*100 : 100) + '%'"></div>
                                <div class="bg-[#f15a24] h-full transition-all duration-300" :style="'width: ' + (totalPayment > 0 ? (totalInterest/totalPayment)*100 : 0) + '%'"></div>
                            </div>
                        </div>
                    </div>

                    <div class="haven-card p-5 text-xs text-[var(--ink-2)] flex items-start gap-3">
                        <span class="text-[var(--accent)] shrink-0 mt-0.5"><x-ere.icon name="scale" /></span>
                        <div class="leading-relaxed">
                            <span class="font-bold text-[var(--ink)] block mb-1">Indicative Banking Estimate</span>
                            Amortization schedules and periodic payments computed herein are for preliminary budgeting. Official mortgage interest rates, down-payment thresholds (typically 20%–40%), and loan eligibility are subject to National Bank of Ethiopia directives and issuing bank underwriting.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
