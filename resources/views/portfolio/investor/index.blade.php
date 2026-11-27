<x-app-layout>
    <x-slot name="title">{{ __('app.portfolio_investor.title') }} — EthioProperty</x-slot>
    <div class="py-10 bg-[#f5f5f7] min-h-screen">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            {{-- Breadcrumb --}}
            <nav class="flex flex-wrap items-center gap-2 text-xs text-[#6e6e73]">
                <a href="{{ route('home') }}" class="font-semibold text-[#1d1d1f] hover:text-[#315c50] transition">{{ \Illuminate\Support\Facades\Lang::has('app.nav.home') ? __('app.nav.home') : __('Home') }}</a>
                <span>/</span>
                <span class="text-[#6e6e73] font-medium">{{ __('app.portfolio_investor.title') }}</span>
            </nav>

            {{-- Header --}}
            <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6 pb-2">
                <div>
                    <div class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-semibold bg-[#dce8e2] text-[#315c50] mb-3">
                        <span class="w-2 h-2 rounded-full bg-[#315c50]"></span>
                        <span>Phase 6 · Investor Intelligence & Analytics</span>
                    </div>
                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-semibold text-[#1d1d1f] tracking-tight font-display">
                        {{ __('app.portfolio_investor.title') }}
                    </h1>
                    <p class="mt-2 text-sm sm:text-base text-[#6e6e73] max-w-2xl leading-relaxed">
                        {{ __('app.portfolio_investor.subtitle') }}
                    </p>
                </div>

                {{-- Primary Action --}}
                <div class="flex items-center gap-3 shrink-0">
                    <a
                        href="{{ route('portfolio.investor.portfolios.create') }}"
                        class="inline-flex items-center gap-2 px-6 py-3 rounded-full text-xs font-semibold bg-[#1d1d1f] hover:bg-[#315c50] text-white transition cursor-pointer"
                        data-testid="btn-create-portfolio"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span>{{ __('app.portfolio_investor.create_portfolio') }}</span>
                    </a>
                </div>
            </div>

            @if(session('status'))
                <div class="p-5 rounded-2xl bg-[#dce8e2]/65 border border-[#315c50]/20 text-[#315c50] text-sm font-semibold flex items-center justify-between">
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            {{-- Aggregate KPI Rollups (Real Records) --}}
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4">
                {{-- Portfolio Asset Count --}}
                <div class="ere-panel p-6 hover:shadow-sm transition-all space-y-1">
                    <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block">Properties Held</span>
                    <div class="text-3xl font-semibold text-[#1d1d1f] font-display mt-1" data-testid="kpi-total-properties">
                        {{ $kpis['total_properties'] }}
                    </div>
                    <span class="text-xs text-[#6e6e73] mt-1 block font-medium">across {{ $kpis['total_portfolios'] }} portfolios</span>
                </div>

                {{-- Total Estimated Value --}}
                <div class="ere-panel p-6 hover:shadow-sm transition-all space-y-1">
                    <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block">Portfolio Value</span>
                    <div class="text-xl font-semibold text-[#1d1d1f] font-display mt-1 break-words" data-testid="kpi-total-current-value">
                        ETB {{ number_format($kpis['total_current_estimated_value_etb'], 2) }}
                    </div>
                    <span class="text-xs text-[#6e6e73] mt-1 block font-medium">Acquisition: ETB {{ number_format($kpis['total_acquisition_price_etb'], 2) }}</span>
                </div>

                {{-- Unrealized Capital Appreciation (Gain/Loss) --}}
                <div class="ere-panel p-6 hover:shadow-sm transition-all space-y-1">
                    <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block">Appreciation</span>
                    @php
                        $gainEtb = $kpis['total_unrealized_appreciation_etb'];
                        $gainPct = $kpis['total_appreciation_pct'];
                        $isPositive = $gainEtb >= 0;
                    @endphp
                    <div class="text-xl font-semibold font-display mt-1 {{ $isPositive ? 'text-[#315c50]' : 'text-rose-600' }}" data-testid="kpi-total-appreciation">
                        {{ $isPositive ? '+' : '' }}ETB {{ number_format($gainEtb, 2) }}
                    </div>
                    <span class="inline-flex items-center gap-1 text-xs font-semibold mt-1 px-2.5 py-0.5 rounded-full {{ $isPositive ? 'bg-[#dce8e2] text-[#315c50]' : 'bg-rose-50 text-rose-700' }}" data-testid="kpi-total-appreciation-pct">
                        {{ $isPositive ? '+' : '' }}{{ $gainPct }}% Weighted
                    </span>
                </div>

                {{-- Net Operating Income (NOI) --}}
                <div class="ere-panel p-6 hover:shadow-sm transition-all space-y-1">
                    <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block">Net Operating Income</span>
                    <div class="text-xl font-semibold text-[#1d1d1f] font-display mt-1" data-testid="kpi-total-noi">
                        ETB {{ number_format($kpis['net_operating_income_etb'], 2) }}
                    </div>
                    <span class="text-xs text-[#6e6e73] mt-1 block font-medium">Gross: ETB {{ number_format($kpis['annual_gross_rent_etb'], 2) }}/yr</span>
                </div>

                {{-- Portfolio Cap Rate --}}
                <div class="ere-panel p-6 hover:shadow-sm transition-all space-y-1 col-span-2 md:col-span-1">
                    <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block">Portfolio Cap Rate</span>
                    <div class="text-3xl font-semibold text-[#315c50] font-display mt-1" data-testid="kpi-total-cap-rate">
                        {{ $kpis['cap_rate_pct'] }}%
                    </div>
                    <span class="text-xs text-[#6e6e73] mt-1 block font-medium">Cash-on-Cash: {{ $kpis['cash_on_cash_return_pct'] }}%</span>
                </div>
            </div>

            {{-- Portfolios Section --}}
            <div class="space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-xl font-semibold text-[#1d1d1f] font-display">Your Investment Portfolios</h2>
                    <span class="text-xs font-semibold text-[#6e6e73] bg-white px-3 py-1 rounded-full border border-[#e7e7ea]">{{ $portfolios->count() }} Managed</span>
                </div>

                @if($portfolios->isEmpty())
                    <div class="ere-panel p-12 text-center border-dashed border-[#e7e7ea]">
                        <div class="w-14 h-14 bg-[#f5f5f7] rounded-full flex items-center justify-center mx-auto mb-3 text-[#6e6e73]">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                            </svg>
                        </div>
                        <h3 class="text-lg font-semibold text-[#1d1d1f] mb-1 font-display">{{ __('app.portfolio_investor.no_portfolios') }}</h3>
                        <p class="text-xs text-[#6e6e73] max-w-md mx-auto mb-6 leading-relaxed">
                            Organize multiple properties into custom strategies (e.g. Addis Luxury Residential, Commercial Leases, Student Housing) and track collective yields.
                        </p>
                        <a
                            href="{{ route('portfolio.investor.portfolios.create') }}"
                            class="inline-flex items-center gap-2 px-6 py-3 rounded-full text-xs font-semibold bg-[#1d1d1f] hover:bg-[#315c50] text-white transition"
                        >
                            <span>{{ __('app.portfolio_investor.create_portfolio') }}</span>
                        </a>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6" data-testid="portfolios-grid">
                        @foreach($portfolios as $portfolio)
                            @php
                                $summary = $portfolioSummaries[$portfolio->id] ?? $portfolio->calculateSummary();
                            @endphp
                            <div class="ere-panel p-6 sm:p-7 hover:shadow-sm transition-all flex flex-col justify-between space-y-6" data-testid="portfolio-card">
                                <div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                                        <span class="text-xs font-semibold font-mono px-3 py-1 rounded-full bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea]">
                                            {{ $portfolio->portfolio_code }}
                                        </span>
                                        @if($portfolio->target_annual_yield_pct)
                                            <span class="text-xs font-semibold text-[#315c50] bg-[#dce8e2] px-3 py-1 rounded-full">
                                                Target: {{ $portfolio->target_annual_yield_pct }}%
                                            </span>
                                        @endif
                                    </div>

                                    <h3 class="text-xl font-semibold text-[#1d1d1f] mb-3 font-display">
                                        <a href="{{ route('portfolio.investor.portfolios.show', $portfolio) }}" class="hover:text-[#315c50] transition">
                                            {{ $portfolio->name }}
                                        </a>
                                    </h3>

                                    <div class="space-y-2.5 py-4 border-y border-[#e7e7ea] text-xs">
                                        <div class="flex justify-between text-[#6e6e73] font-medium">
                                            <span>Properties:</span>
                                            <span class="font-semibold text-[#1d1d1f]">{{ $summary['total_properties'] }}</span>
                                        </div>
                                        <div class="flex justify-between text-[#6e6e73] font-medium">
                                            <span>Acquisition Value:</span>
                                            <span class="font-mono font-semibold text-[#1d1d1f]">ETB {{ number_format($summary['total_acquisition_price_etb'], 2) }}</span>
                                        </div>
                                        <div class="flex justify-between text-[#6e6e73] font-medium">
                                            <span>Current Value:</span>
                                            <span class="font-mono font-semibold text-[#315c50]">ETB {{ number_format($summary['total_current_estimated_value_etb'], 2) }}</span>
                                        </div>
                                        <div class="flex justify-between text-[#6e6e73] font-medium">
                                            <span>Cap Rate:</span>
                                            <span class="font-mono font-semibold text-[#315c50]">{{ $summary['cap_rate_pct'] }}%</span>
                                        </div>
                                        <div class="flex justify-between text-[#6e6e73] font-medium">
                                            <span>Cash-on-Cash:</span>
                                            <span class="font-mono font-semibold text-[#1d1d1f]">{{ $summary['cash_on_cash_return_pct'] }}%</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="pt-2 flex items-center justify-between">
                                    <a
                                        href="{{ route('portfolio.investor.portfolios.show', $portfolio) }}"
                                        class="text-xs font-semibold text-[#1d1d1f] hover:text-[#315c50] transition flex items-center gap-1.5"
                                    >
                                        <span>Manage Portfolio</span>
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                        </svg>
                                    </a>

                                    <a
                                        href="{{ route('portfolio.investor.portfolios.edit', $portfolio) }}"
                                        class="text-xs font-semibold text-[#6e6e73] hover:text-[#1d1d1f] transition"
                                    >
                                        Settings
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
