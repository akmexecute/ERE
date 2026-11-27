<x-app-layout>
    <x-slot name="title">{{ __('app.calculators.investment_title') }} — EthioProperty</x-slot>
    <div class="py-8 sm:py-12 bg-[#f5f5f7] min-h-screen">
        <div class="wrap space-y-8">
            <nav class="flex items-center gap-2 text-xs text-[#6e6e73]">
                <a href="{{ route('home') }}" class="hover:text-[#315c50] transition">{{ \Illuminate\Support\Facades\Lang::has('app.nav.home') ? __('app.nav.home') : __('Home') }}</a>
                <span>/</span>
                <span class="text-[#1d1d1f] font-semibold">{{ __('app.calculators.investment_title') }}</span>
            </nav>

            <div class="ere-panel p-6 sm:p-10">
                <div class="eyebrow mb-2">
                    Module 36 · Commercial & Rental Yield Engine
                </div>
                <h1 class="text-3xl sm:text-5xl font-semibold text-[#1d1d1f] tracking-[-0.06em]">
                    {{ __('app.calculators.investment_title') }}
                </h1>
                <p class="mt-2 text-sm sm:text-base text-[#6e6e73] max-w-3xl">
                    {{ __('app.calculators.investment_subtitle') }}
                </p>
            </div>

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
                <div class="lg:col-span-6 bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-sm">
                    <h2 class="text-lg font-bold text-slate-900 mb-6 flex items-center justify-between">
                        <span>Property & Financial Assumptions</span>
                        <span class="text-xs font-semibold px-2.5 py-1 bg-slate-100 text-slate-700 rounded-md">ETB Currency</span>
                    </h2>

                    <div x-show="errorMessage" x-cloak class="mb-6 p-4 rounded-xl bg-red-50 border border-red-200 text-red-700 text-sm">
                        <span class="font-bold">Notice: </span>
                        <span x-text="errorMessage"></span>
                    </div>

                    <div class="space-y-5">
                        {{-- Purchase Price --}}
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="purchase_price" class="text-sm font-semibold text-slate-800">
                                    {{ __('app.calculators.property_price') }}
                                </label>
                                <span class="text-xs font-mono text-slate-500" x-text="'ETB ' + formatEtb(price)"></span>
                            </div>
                            <div class="relative rounded-xl shadow-sm">
                                <input
                                    id="purchase_price"
                                    type="number"
                                    min="10000"
                                    step="50000"
                                    x-model.number="price"
                                    @input="calculate()"
                                    class="block w-full rounded-xl border-slate-300 pl-4 pr-16 py-3 text-sm focus:border-blue-600 focus:ring-blue-600 text-slate-900"
                                    placeholder="20000000"
                                    data-testid="input-purchase-price"
                                >
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                    <span class="text-xs font-bold text-slate-400">ETB</span>
                                </div>
                            </div>
                        </div>

                        {{-- Monthly Gross Rent --}}
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="monthly_rent" class="text-sm font-semibold text-slate-800">
                                    {{ __('app.calculators.monthly_rent') }}
                                </label>
                                <span class="text-xs font-mono text-slate-500" x-text="'Annual: ETB ' + formatEtb(monthlyRent * 12)"></span>
                            </div>
                            <div class="relative rounded-xl shadow-sm">
                                <input
                                    id="monthly_rent"
                                    type="number"
                                    min="0"
                                    step="5000"
                                    x-model.number="monthlyRent"
                                    @input="calculate()"
                                    class="block w-full rounded-xl border-slate-300 pl-4 pr-16 py-3 text-sm focus:border-blue-600 focus:ring-blue-600 text-slate-900"
                                    placeholder="150000"
                                    data-testid="input-monthly-rent"
                                >
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                    <span class="text-xs font-bold text-slate-400">ETB</span>
                                </div>
                            </div>
                        </div>

                        {{-- Operating Expenses --}}
                        <div>
                            <div class="flex items-center justify-between mb-1.5">
                                <label for="annual_expenses" class="text-sm font-semibold text-slate-800">
                                    {{ __('app.calculators.annual_expenses') }}
                                </label>
                                <span class="text-xs text-slate-500">Maintenance, building insurance, management</span>
                            </div>
                            <div class="relative rounded-xl shadow-sm">
                                <input
                                    id="annual_expenses"
                                    type="number"
                                    min="0"
                                    step="10000"
                                    x-model.number="annualExpenses"
                                    @input="calculate()"
                                    class="block w-full rounded-xl border-slate-300 pl-4 pr-16 py-3 text-sm focus:border-blue-600 focus:ring-blue-600 text-slate-900"
                                    placeholder="200000"
                                    data-testid="input-annual-expenses"
                                >
                                <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                    <span class="text-xs font-bold text-slate-400">ETB</span>
                                </div>
                            </div>
                        </div>

                        {{-- Cash Invested & Debt Service --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 pt-2">
                            <div>
                                <label for="cash_invested" class="block text-sm font-semibold text-slate-800 mb-1.5">
                                    {{ __('app.calculators.cash_invested') }}
                                </label>
                                <div class="relative rounded-xl shadow-sm">
                                    <input
                                        id="cash_invested"
                                        type="number"
                                        min="0"
                                        step="50000"
                                        x-model.number="cashInvested"
                                        @input="calculate()"
                                        class="block w-full rounded-xl border-slate-300 pl-4 pr-14 py-3 text-sm focus:border-blue-600 focus:ring-blue-600 text-slate-900"
                                        placeholder="5000000"
                                        data-testid="input-cash-invested"
                                    >
                                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                        <span class="text-xs font-bold text-slate-400">ETB</span>
                                    </div>
                                </div>
                                <p class="text-xs text-slate-500 mt-1">Equity or down payment</p>
                            </div>

                            <div>
                                <label for="debt_service" class="block text-sm font-semibold text-slate-800 mb-1.5">
                                    {{ __('app.calculators.debt_service') }}
                                </label>
                                <div class="relative rounded-xl shadow-sm">
                                    <input
                                        id="debt_service"
                                        type="number"
                                        min="0"
                                        step="10000"
                                        x-model.number="annualDebtService"
                                        @input="calculate()"
                                        class="block w-full rounded-xl border-slate-300 pl-4 pr-14 py-3 text-sm focus:border-blue-600 focus:ring-blue-600 text-slate-900"
                                        placeholder="0"
                                        data-testid="input-debt-service"
                                    >
                                    <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-3">
                                        <span class="text-xs font-bold text-slate-400">ETB</span>
                                    </div>
                                </div>
                                <p class="text-xs text-slate-500 mt-1">Annual bank mortgage debt</p>
                            </div>
                        </div>

                        {{-- Presets --}}
                        <div class="pt-2 border-t border-slate-100">
                            <span class="text-xs font-bold text-slate-500 block mb-2">Preset Investment Scenarios:</span>
                            <div class="flex flex-wrap gap-2">
                                <button
                                    type="button"
                                    @click="price = 20000000; monthlyRent = 150000; annualExpenses = 200000; cashInvested = 5000000; annualDebtService = 0; calculate();"
                                    class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition"
                                >
                                    Codebook Baseline (9% Gross / 8% Cap)
                                </button>
                                <button
                                    type="button"
                                    @click="price = 12000000; monthlyRent = 95000; annualExpenses = 140000; cashInvested = 3600000; annualDebtService = 450000; calculate();"
                                    class="text-xs font-semibold px-3 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 transition"
                                >
                                    Leveraged Apartment (Bole)
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Right: Returns Dashboard Card --}}
                <div class="lg:col-span-6 space-y-6">
                    <div class="grid grid-cols-2 gap-4">
                        <div class="ere-panel p-5">
                            <span class="text-xs font-semibold text-[#6e6e73] block mb-1">{{ __('app.calculators.cap_rate') }}</span>
                            <div class="text-3xl font-bold text-[#1d1d1f] font-mono" data-testid="stat-cap-rate"><span x-text="capRate"></span>%</div>
                            <span class="text-xs text-[#6e6e73] mt-1 block">NOI ÷ Purchase Price</span>
                        </div>

                        <div class="ere-panel p-5">
                            <span class="text-xs font-semibold text-[#6e6e73] block mb-1">{{ __('app.calculators.gross_yield') }}</span>
                            <div class="text-3xl font-bold text-[#315c50] font-mono" data-testid="stat-gross-yield"><span x-text="grossYield"></span>%</div>
                            <span class="text-xs text-[#6e6e73] mt-1 block">Gross Rent ÷ Price</span>
                        </div>

                        <div class="ere-panel p-5">
                            <span class="text-xs font-semibold text-[#6e6e73] block mb-1">{{ __('app.calculators.cash_on_cash') }}</span>
                            <div class="text-3xl font-bold text-[#1d1d1f] font-mono" data-testid="stat-cash-on-cash"><span x-text="cashOnCash"></span>%</div>
                            <span class="text-xs text-[#6e6e73] mt-1 block">Cash Flow ÷ Equity Invested</span>
                        </div>

                        <div class="ere-panel p-5">
                            <span class="text-xs font-semibold text-[#6e6e73] block mb-1">{{ __('app.calculators.payback_period') }}</span>
                            <div class="text-3xl font-bold text-[#1d1d1f] font-mono" data-testid="stat-payback-years"><span x-text="paybackYears ? paybackYears + ' Yrs' : 'N/A'"></span></div>
                            <span class="text-xs text-[#6e6e73] mt-1 block">Price ÷ NOI</span>
                        </div>
                    </div>

                    <div class="bg-[#1d1d1f] text-white rounded-[28px] p-6 sm:p-7 shadow-lg">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-[#dce8e2] mb-4">
                            Annual Cash Flow Statement (ETB)
                        </h3>

                        <div class="space-y-3 text-sm">
                            <div class="flex justify-between items-center text-[#d2d2d7]">
                                <span>(+) {{ __('app.calculators.annual_gross_rent') }}:</span>
                                <span class="font-bold font-mono text-white" data-testid="stat-annual-gross-rent" x-text="'ETB ' + formatEtb(annualGrossRent)"></span>
                            </div>
                            <div class="flex justify-between items-center text-[#d2d2d7]">
                                <span>(-) {{ __('app.calculators.annual_expenses') }}:</span>
                                <span class="font-bold font-mono text-rose-300" x-text="'ETB ' + formatEtb(annualExpenses)"></span>
                            </div>
                            <div class="border-t border-white/10 pt-3 flex justify-between items-center text-white">
                                <span class="font-bold">(=) {{ __('app.calculators.noi') }}:</span>
                                <span class="font-bold font-mono text-[#dce8e2] text-base" data-testid="stat-noi" x-text="'ETB ' + formatEtb(noi)"></span>
                            </div>
                            <div class="flex justify-between items-center text-[#a1a1a6] text-xs">
                                <span>(-) {{ __('app.calculators.debt_service') }}:</span>
                                <span class="font-mono text-[#d2d2d7]" x-text="'ETB ' + formatEtb(annualDebtService)"></span>
                            </div>
                            <div class="border-t border-white/10 pt-2 flex justify-between items-center text-white text-xs font-semibold">
                                <span>Net Annual Cash Flow After Debt:</span>
                                <span class="font-mono text-[#dce8e2]" x-text="'ETB ' + formatEtb(noi - annualDebtService)"></span>
                            </div>
                        </div>
                    </div>

                    <div class="bg-[#ece8df] rounded-[22px] p-5 border border-[#e7e7ea] text-xs text-[#1d1d1f] flex items-start gap-3">
                        <span class="text-[#315c50] text-base shrink-0">✓</span>
                        <div class="leading-relaxed">
                            <span class="font-bold block mb-1">Financial Analysis Disclaimer</span>
                            Calculations are based on platform economic indicators and user-supplied revenue and expense parameters. Yields, cap rates, and payback horizons are indicative projections.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
