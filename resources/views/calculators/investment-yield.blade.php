<x-app-layout>
    <x-slot name="title">{{ __('app.calculators.investment_title') }}</x-slot>

    <section class="haven-page-hero">
        <div class="wrap space-y-3 haven-fade">
            <nav class="haven-breadcrumb">
                <a href="{{ route('home') }}">{{ \Illuminate\Support\Facades\Lang::has('app.nav.home') ? __('app.nav.home') : __('Home') }}</a>
                <span>/</span>
                <span class="text-[var(--ink)] font-semibold">{{ __('app.calculators.investment_title') }}</span>
            </nav>
            <div class="haven-pill">
                Module 36 · Commercial &amp; Rental Yield Engine
            </div>
            <h1 class="text-3xl sm:text-5xl font-extrabold text-[var(--ink)] tracking-[-0.04em]">
                {{ __('app.calculators.investment_title') }}
            </h1>
            <p class="text-sm sm:text-base text-[var(--muted)] max-w-3xl leading-relaxed">
                {{ __('app.calculators.investment_subtitle') }}
            </p>
        </div>
    </section>

    <div class="py-8 sm:py-12 bg-[var(--bg)] min-h-screen">
        <div class="wrap space-y-8 haven-fade">
            {{-- Main Interactive Yield Engine (Alpine.js) --}}
            <div
                x-data="{
                    price: {{ $initialPrice }},
                    monthlyRent: {{ $initialRent }},
                    annualExpenses: {{ $initialExpenses }},
                    cashInvested: {{ $initialDownPayment }},
                    annualDebtService: {{ $initialDebtService }},

                    annualGrossRent: {{ $calculation['annual_gross_rent_etb'] ?? 0 }},
                    noi: {{ $calculation['net_operating_income_etb'] ?? 0 }},
                    grossYield: {{ $calculation['gross_rental_yield_pct'] ?? 0 }},
                    capRate: {{ $calculation['cap_rate_pct'] ?? 0 }},
                    cashOnCash: {{ $calculation['cash_on_cash_return_pct'] ?? 0 }},
                    paybackYears: {{ $calculation['payback_period_years'] ?? 'null' }},
                    errorMessage: '',

                    calculate() {
                        if (this.price <= 0 || this.monthlyRent < 0 || this.annualExpenses < 0 || this.annualDebtService < 0) {
                            this.errorMessage = 'Please provide valid non-negative values and a positive purchase price.';
                            return;
                        }

                        this.errorMessage = '';
                        this.annualGrossRent = Math.round(this.monthlyRent * 12 * 100) / 100;
                        this.noi = Math.round((this.annualGrossRent - this.annualExpenses) * 100) / 100;

                        this.grossYield = Math.round((this.annualGrossRent / this.price) * 10000) / 100;
                        this.capRate = Math.round((this.noi / this.price) * 10000) / 100;

                        const effectiveInvested = (this.cashInvested && this.cashInvested > 0) ? this.cashInvested : this.price;
                        const cashFlow = this.noi - (this.annualDebtService || 0);
                        this.cashOnCash = Math.round((cashFlow / effectiveInvested) * 10000) / 100;

                        if (this.noi > 0) {
                            this.paybackYears = Math.round((this.price / this.noi) * 100) / 100;
                        } else {
                            this.paybackYears = null;
                        }
                    },

                    formatEtb(val) {
                        return Number(val || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                    }
                }"
                class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start"
            >
                {{-- Left: Inputs Card --}}
                <div class="lg:col-span-6 haven-card haven-reveal p-6 sm:p-8">
                    <h2 class="text-lg font-bold text-[var(--ink)] mb-6 flex items-center justify-between">
                        <span>Property &amp; Financial Assumptions</span>
                        <span class="haven-pill font-mono">ETB Currency</span>
                    </h2>

                    <div x-show="errorMessage" x-cloak class="mb-6 p-4 rounded-xl bg-rose-500/10 border border-rose-500/25 text-rose-700 dark:text-rose-300 text-sm">
                        <span class="font-bold">Notice: </span>
                        <span x-text="errorMessage"></span>
                    </div>

                    <div class="space-y-5">
                        {{-- Purchase Price --}}
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="purchase_price" class="text-sm font-semibold text-[var(--ink)]">
                                    {{ __('app.calculators.property_price') }}
                                </label>
                                <span class="text-xs font-mono font-bold text-[var(--accent)]" x-text="'ETB ' + formatEtb(price)"></span>
                            </div>
                            <div class="relative">
                                <input
                                    id="purchase_price"
                                    type="number"
                                    min="10000"
                                    step="50000"
                                    x-model.number="price"
                                    @input="calculate()"
                                    class="haven-input !pr-16"
                                    placeholder="20000000"
                                    data-testid="input-purchase-price"
                                >
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                    <span class="text-xs font-bold text-[var(--muted)]">ETB</span>
                                </div>
                            </div>
                        </div>

                        {{-- Monthly Gross Rent --}}
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="monthly_rent" class="text-sm font-semibold text-[var(--ink)]">
                                    {{ __('app.calculators.monthly_rent') }}
                                </label>
                                <span class="text-xs font-mono text-[var(--muted)]" x-text="'Annual: ETB ' + formatEtb(monthlyRent * 12)"></span>
                            </div>
                            <div class="relative">
                                <input
                                    id="monthly_rent"
                                    type="number"
                                    min="0"
                                    step="5000"
                                    x-model.number="monthlyRent"
                                    @input="calculate()"
                                    class="haven-input !pr-16"
                                    placeholder="150000"
                                    data-testid="input-monthly-rent"
                                >
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                    <span class="text-xs font-bold text-[var(--muted)]">ETB</span>
                                </div>
                            </div>
                        </div>

                        {{-- Operating Expenses --}}
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="annual_expenses" class="text-sm font-semibold text-[var(--ink)]">
                                    {{ __('app.calculators.annual_expenses') }}
                                </label>
                                <span class="text-xs text-[var(--muted)]">Maintenance, building insurance, management</span>
                            </div>
                            <div class="relative">
                                <input
                                    id="annual_expenses"
                                    type="number"
                                    min="0"
                                    step="10000"
                                    x-model.number="annualExpenses"
                                    @input="calculate()"
                                    class="haven-input !pr-16"
                                    placeholder="200000"
                                    data-testid="input-annual-expenses"
                                >
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                    <span class="text-xs font-bold text-[var(--muted)]">ETB</span>
                                </div>
                            </div>
                        </div>

                        {{-- Cash Invested & Debt Service --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                            <div>
                                <label for="cash_invested" class="block text-sm font-semibold text-[var(--ink)] mb-1.5">
                                    {{ __('app.calculators.cash_invested') }}
                                </label>
                                <div class="relative">
                                    <input
                                        id="cash_invested"
                                        type="number"
                                        min="0"
                                        step="50000"
                                        x-model.number="cashInvested"
                                        @input="calculate()"
                                        class="haven-input !pr-14"
                                        placeholder="5000000"
                                        data-testid="input-cash-invested"
                                    >
                                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                        <span class="text-xs font-bold text-[var(--muted)]">ETB</span>
                                    </div>
                                </div>
                                <p class="text-xs text-[var(--muted)] mt-1">Equity or down payment</p>
                            </div>

                            <div>
                                <label for="debt_service" class="block text-sm font-semibold text-[var(--ink)] mb-1.5">
                                    {{ __('app.calculators.debt_service') }}
                                </label>
                                <div class="relative">
                                    <input
                                        id="debt_service"
                                        type="number"
                                        min="0"
                                        step="10000"
                                        x-model.number="annualDebtService"
                                        @input="calculate()"
                                        class="haven-input !pr-14"
                                        placeholder="0"
                                        data-testid="input-debt-service"
                                    >
                                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                        <span class="text-xs font-bold text-[var(--muted)]">ETB</span>
                                    </div>
                                </div>
                                <p class="text-xs text-[var(--muted)] mt-1">Annual bank mortgage debt</p>
                            </div>
                        </div>

                        {{-- Presets --}}
                        <div class="pt-3 border-t border-[var(--line)]">
                            <span class="text-xs font-bold text-[var(--muted)] block mb-2.5">Preset Investment Scenarios:</span>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    @click="price = 20000000; monthlyRent = 150000; annualExpenses = 200000; cashInvested = 5000000; annualDebtService = 0; calculate();"
                                    class="btn ghost small cursor-pointer"
                                >
                                    Codebook Baseline (9% Gross / 8% Cap)
                                </button>
                                <button
                                    type="button"
                                    @click="price = 12000000; monthlyRent = 95000; annualExpenses = 140000; cashInvested = 3600000; annualDebtService = 450000; calculate();"
                                    class="btn ghost small cursor-pointer"
                                >
                                    Leveraged Apartment (Bole)
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right: Returns Dashboard Card --}}
                <div class="lg:col-span-6 space-y-6">
                    <div class="grid grid-cols-2 gap-4 haven-stagger">
                        <div class="haven-card p-5">
                            <span class="text-xs font-semibold text-[var(--muted)] block mb-1">{{ __('app.calculators.cap_rate') }}</span>
                            <div class="text-3xl font-extrabold text-[var(--ink)] font-mono" data-testid="stat-cap-rate"><span x-text="capRate"></span>%</div>
                            <span class="text-xs text-[var(--muted)] mt-1 block">NOI ÷ Purchase Price</span>
                        </div>

                        <div class="haven-card p-5">
                            <span class="text-xs font-semibold text-[var(--muted)] block mb-1">{{ __('app.calculators.gross_yield') }}</span>
                            <div class="text-3xl font-extrabold text-[var(--accent)] font-mono" data-testid="stat-gross-yield"><span x-text="grossYield"></span>%</div>
                            <span class="text-xs text-[var(--muted)] mt-1 block">Gross Rent ÷ Price</span>
                        </div>

                        <div class="haven-card p-5">
                            <span class="text-xs font-semibold text-[var(--muted)] block mb-1">{{ __('app.calculators.cash_on_cash') }}</span>
                            <div class="text-3xl font-extrabold text-[var(--ink)] font-mono" data-testid="stat-cash-on-cash"><span x-text="cashOnCash"></span>%</div>
                            <span class="text-xs text-[var(--muted)] mt-1 block">Cash Flow ÷ Equity Invested</span>
                        </div>

                        <div class="haven-card p-5">
                            <span class="text-xs font-semibold text-[var(--muted)] block mb-1">{{ __('app.calculators.payback_period') }}</span>
                            <div class="text-3xl font-extrabold text-[var(--ink)] font-mono" data-testid="stat-payback-years"><span x-text="paybackYears ? paybackYears + ' Yrs' : 'N/A'"></span></div>
                            <span class="text-xs text-[var(--muted)] mt-1 block">Price ÷ NOI</span>
                        </div>
                    </div>

                    <div class="bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173454] text-white rounded-[26px] p-6 sm:p-7 shadow-xl border border-white/10">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#ff8e66] mb-4">
                            Annual Cash Flow Statement (ETB)
                        </h3>

                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between items-center text-white/80">
                                <span>(+) {{ __('app.calculators.annual_gross_rent') }}:</span>
                                <span class="font-bold font-mono text-white" data-testid="stat-annual-gross-rent" x-text="'ETB ' + formatEtb(annualGrossRent)"></span>
                            </div>
                            <div class="flex justify-between items-center text-white/80">
                                <span>(-) {{ __('app.calculators.annual_expenses') }}:</span>
                                <span class="font-bold font-mono text-rose-300" x-text="'ETB ' + formatEtb(annualExpenses)"></span>
                            </div>
                            <div class="border-t border-white/10 pt-3 flex justify-between items-center text-white">
                                <span class="font-bold">(=) {{ __('app.calculators.noi') }}:</span>
                                <span class="font-bold font-mono text-[#ff8e66] text-base" data-testid="stat-noi" x-text="'ETB ' + formatEtb(noi)"></span>
                            </div>
                            <div class="flex justify-between items-center text-white/60 text-xs">
                                <span>(-) {{ __('app.calculators.debt_service') }}:</span>
                                <span class="font-mono text-white/80" x-text="'ETB ' + formatEtb(annualDebtService)"></span>
                            </div>
                            <div class="border-t border-white/10 pt-2 flex justify-between items-center text-white text-xs font-semibold">
                                <span>Net Annual Cash Flow After Debt:</span>
                                <span class="font-mono text-[#ff8e66]" x-text="'ETB ' + formatEtb(noi - annualDebtService)"></span>
                            </div>
                        </div>
                    </div>

                    <div class="haven-card p-5 text-xs text-[var(--ink-2)] flex items-start gap-3">
                        <span class="text-[var(--accent)] shrink-0 mt-0.5"><x-ere.icon name="check" /></span>
                        <div class="leading-relaxed">
                            <span class="font-bold text-[var(--ink)] block mb-1">Financial Analysis Disclaimer</span>
                            Calculations are based on platform economic indicators and user-supplied revenue and expense parameters. Yields, cap rates, and payback horizons are indicative projections.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
