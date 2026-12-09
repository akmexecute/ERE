<x-app-layout>
    <x-slot name="title">{{ __('app.portfolio_investor.title') }} — EthioProperty</x-slot>
    <div class="bg-[var(--bg)] min-h-screen">
        <!-- Dark Architectural Navy Hero Banner -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10">
                {{-- Breadcrumb --}}
                <nav class="haven-breadcrumb mb-3">
                    <a href="{{ route('home') }}">{{ \Illuminate\Support\Facades\Lang::has('app.nav.home') ? __('app.nav.home') : __('Home') }}</a>
                    <span>/</span>
                    <span class="font-semibold">{{ __('app.portfolio_investor.title') }}</span>
                </nav>

                {{-- Header --}}
                <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-6">
                    <div>
                        <div class="haven-pill mb-3">
                            <span class="w-2 h-2 rounded-full bg-[#ff8e66]"></span>
                            <span>Phase 6 · Investor Intelligence & Analytics</span>
                        </div>
                        <h1 class="font-display text-3xl sm:text-4xl lg:text-5xl font-extrabold text-white tracking-tight">
                            {{ __('app.portfolio_investor.title') }}
                        </h1>
                        <p class="mt-2 text-sm sm:text-base text-white/80 max-w-2xl leading-relaxed">
                            {{ __('app.portfolio_investor.subtitle') }}
                        </p>
                    </div>

                    {{-- Primary Action --}}
                    <div class="flex items-center gap-3 shrink-0">
                        <a
                            href="{{ route('portfolio.investor.portfolios.create') }}"
                            class="btn btn-primary haven-btn-press inline-flex items-center gap-2 text-xs cursor-pointer"
                            data-testid="btn-create-portfolio"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            <span>{{ __('app.portfolio_investor.create_portfolio') }}</span>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 space-y-8">
            @if(session('status'))
                <div class="haven-fade p-5 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/25 text-[var(--accent)] text-sm font-semibold flex items-center justify-between">
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            {{-- Aggregate KPI Rollups (Real Records) --}}
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 haven-stagger">
                {{-- Portfolio Asset Count --}}
                <div class="haven-card p-6 space-y-1">
                    <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider block">Properties Held</span>
                    <div class="text-3xl font-normal text-[var(--ink)] font-display mt-1 tabular-nums" data-testid="kpi-total-properties">
                        {{ $kpis['total_properties'] }}
                    </div>
                    <span class="text-xs text-[var(--muted)] mt-1 block font-medium">across {{ $kpis['total_portfolios'] }} portfolios</span>
                </div>

                {{-- Total Estimated Value --}}
                <div class="haven-card bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173454]! border-white/10! text-white p-6 space-y-1">
                    <span class="text-xs font-semibold text-[#ff8e66] uppercase tracking-wider block">Portfolio Value</span>
                    <div class="text-xl font-normal text-white font-display mt-1 break-words tabular-nums" data-testid="kpi-total-current-value">
                        ETB {{ number_format($kpis['total_current_estimated_value_etb'], 2) }}
                    </div>
                    <span class="text-xs text-white/70 mt-1 block font-medium">Acquisition: ETB {{ number_format($kpis['total_acquisition_price_etb'], 2) }}</span>
                </div>

                {{-- Unrealized Capital Appreciation (Gain/Loss) --}}
                <div class="haven-card p-6 space-y-1">
                    <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider block">Appreciation</span>
                    @php
                        $gainEtb = $kpis['total_unrealized_appreciation_etb'];
                        $gainPct = $kpis['total_appreciation_pct'];
                        $isPositive = $gainEtb >= 0;
                    @endphp
                    <div class="text-xl font-normal font-display mt-1 tabular-nums {{ $isPositive ? 'text-[var(--accent)]' : 'text-rose-600 dark:text-rose-400' }}" data-testid="kpi-total-appreciation">
                        {{ $isPositive ? '+' : '' }}ETB {{ number_format($gainEtb, 2) }}
                    </div>
                    <span class="inline-flex items-center gap-1 text-xs font-semibold mt-1 px-2.5 py-0.5 rounded-full {{ $isPositive ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300' }}" data-testid="kpi-total-appreciation-pct">
                        {{ $isPositive ? '+' : '' }}{{ $gainPct }}% Weighted
                    </span>
                </div>

                {{-- Net Operating Income (NOI) --}}
                <div class="haven-card p-6 space-y-1">
                    <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider block">Net Operating Income</span>
                    <div class="text-xl font-normal text-[var(--ink)] font-display mt-1 tabular-nums" data-testid="kpi-total-noi">
                        ETB {{ number_format($kpis['net_operating_income_etb'], 2) }}
                    </div>
                    <span class="text-xs text-[var(--muted)] mt-1 block font-medium">Gross: ETB {{ number_format($kpis['annual_gross_rent_etb'], 2) }}/yr</span>
                </div>

                {{-- Portfolio Cap Rate --}}
                <div class="haven-card p-6 space-y-1 col-span-2 md:col-span-1">
                    <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider block">Portfolio Cap Rate</span>
                    <div class="text-3xl font-normal text-[var(--accent)] font-display mt-1 tabular-nums" data-testid="kpi-total-cap-rate">
                        {{ $kpis['cap_rate_pct'] }}%
                    </div>
                    <span class="text-xs text-[var(--muted)] mt-1 block font-medium">Cash-on-Cash: {{ $kpis['cash_on_cash_return_pct'] }}%</span>
                </div>
            </div>

            {{-- Portfolios Section --}}
            <div class="space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <h2 class="text-2xl font-normal text-[var(--ink)] font-display">Your Investment Portfolios</h2>
                    <span class="haven-pill-neutral text-xs">{{ $portfolios->count() }} Managed</span>
                </div>

                @if($portfolios->isEmpty())
                    <div class="haven-card-muted p-12 text-center border-dashed border-[var(--line)] haven-reveal">
                        <div class="w-14 h-14 bg-[var(--surface)] border border-[var(--line)] rounded-full flex items-center justify-center mx-auto mb-3 text-[var(--muted)]">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                            </svg>
                        </div>
                        <h3 class="text-lg font-normal text-[var(--ink)] mb-1 font-display">{{ __('app.portfolio_investor.no_portfolios') }}</h3>
                        <p class="text-xs text-[var(--muted)] max-w-md mx-auto mb-6 leading-relaxed">
                            Organize multiple properties into custom strategies (e.g. Addis Luxury Residential, Commercial Leases, Student Housing) and track collective yields.
                        </p>
                        <a
                            href="{{ route('portfolio.investor.portfolios.create') }}"
                            class="btn btn-primary haven-btn-press inline-flex items-center gap-2 text-xs"
                        >
                            <span>{{ __('app.portfolio_investor.create_portfolio') }}</span>
                        </a>
                    </div>
                @else
                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 haven-stagger" data-testid="portfolios-grid">
                        @foreach($portfolios as $portfolio)
                            @php
                                $summary = $portfolioSummaries[$portfolio->id] ?? $portfolio->calculateSummary();
                            @endphp
                            <div class="haven-card-hover p-6 sm:p-7 flex flex-col justify-between space-y-6" data-testid="portfolio-card">
                                <div>
                                    <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                                        <span class="haven-pill-neutral text-xs font-mono">
                                            {{ $portfolio->portfolio_code }}
                                        </span>
                                        @if($portfolio->target_annual_yield_pct)
                                            <span class="haven-pill text-xs">
                                                Target: {{ $portfolio->target_annual_yield_pct }}%
                                            </span>
                                        @endif
                                    </div>

                                    <h3 class="text-xl font-normal text-[var(--ink)] mb-3 font-display">
                                        <a href="{{ route('portfolio.investor.portfolios.show', $portfolio) }}" class="hover:text-[var(--accent)] transition">
                                            {{ $portfolio->name }}
                                        </a>
                                    </h3>

                                    <div class="space-y-2.5 py-4 border-y border-[var(--line)] text-xs">
                                        <div class="flex justify-between text-[var(--muted)] font-medium">
                                            <span>Properties:</span>
                                            <span class="font-semibold text-[var(--ink)] tabular-nums">{{ $summary['total_properties'] }}</span>
                                        </div>
                                        <div class="flex justify-between text-[var(--muted)] font-medium">
                                            <span>Acquisition Value:</span>
                                            <span class="font-mono font-semibold text-[var(--ink)] tabular-nums">ETB {{ number_format($summary['total_acquisition_price_etb'], 2) }}</span>
                                        </div>
                                        <div class="flex justify-between text-[var(--muted)] font-medium">
                                            <span>Current Value:</span>
                                            <span class="font-mono font-semibold text-[var(--accent)] tabular-nums">ETB {{ number_format($summary['total_current_estimated_value_etb'], 2) }}</span>
                                        </div>
                                        <div class="flex justify-between text-[var(--muted)] font-medium">
                                            <span>Cap Rate:</span>
                                            <span class="font-mono font-semibold text-[var(--accent)] tabular-nums">{{ $summary['cap_rate_pct'] }}%</span>
                                        </div>
                                        <div class="flex justify-between text-[var(--muted)] font-medium">
                                            <span>Cash-on-Cash:</span>
                                            <span class="font-mono font-semibold text-[var(--ink)] tabular-nums">{{ $summary['cash_on_cash_return_pct'] }}%</span>
                                        </div>
                                    </div>
                                </div>

                                <div class="pt-2 flex items-center justify-between">
                                    <a
                                        href="{{ route('portfolio.investor.portfolios.show', $portfolio) }}"
                                        class="text-xs font-semibold text-[var(--ink)] hover:text-[var(--accent)] transition flex items-center gap-1.5"
                                    >
                                        <span>Manage Portfolio</span>
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                        </svg>
                                    </a>

                                    <a
                                        href="{{ route('portfolio.investor.portfolios.edit', $portfolio) }}"
                                        class="text-xs font-semibold text-[var(--muted)] hover:text-[var(--ink)] transition"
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
