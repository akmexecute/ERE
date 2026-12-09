<x-app-layout>
    <x-slot name="title">{{ $portfolio->name }} — Investor Portfolio</x-slot>
    <div class="bg-[var(--bg)] min-h-screen" x-data="{ addAssetOpen: false, editAssetModalOpen: false, selectedAsset: null }">
        <!-- Dark Architectural Navy Hero Banner -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10">
                {{-- Breadcrumb --}}
                <nav class="haven-breadcrumb mb-3">
                    <a href="{{ route('home') }}">{{ \Illuminate\Support\Facades\Lang::has('app.nav.home') ? __('app.nav.home') : __('Home') }}</a>
                    <span>/</span>
                    <a href="{{ route('portfolio.investor.index') }}">{{ __('app.portfolio_investor.title') }}</a>
                    <span>/</span>
                    <span class="font-semibold">{{ $portfolio->name }}</span>
                </nav>

                {{-- Header --}}
                <div class="flex flex-col md:flex-row md:items-end md:justify-between gap-4">
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2 mb-2">
                            <span class="haven-pill-neutral text-xs font-mono">
                                {{ $portfolio->portfolio_code }}
                            </span>
                            @if($portfolio->target_annual_yield_pct)
                                <span class="haven-pill text-xs">
                                    Target Yield: {{ $portfolio->target_annual_yield_pct }}%
                                </span>
                            @endif
                        </div>
                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-extrabold text-white tracking-tight font-display break-words" data-testid="portfolio-title">
                            {{ $portfolio->name }}
                        </h1>
                    </div>

                    {{-- Action Buttons --}}
                    <div class="flex flex-wrap items-center gap-3 shrink-0">
                        <button
                            type="button"
                            @click="addAssetOpen = true"
                            class="btn btn-primary haven-btn-press inline-flex items-center gap-2 text-xs cursor-pointer"
                            data-testid="btn-add-asset"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                            </svg>
                            <span>{{ __('app.portfolio_investor.add_property') }}</span>
                        </button>

                        <a
                            href="{{ route('portfolio.investor.portfolios.edit', $portfolio) }}"
                            class="btn haven-btn-press text-xs"
                        >
                            Edit Settings
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8">
            @if(session('status'))
                <div class="haven-fade mb-6 p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/25 text-[var(--accent)] text-sm font-semibold">
                    {{ session('status') }}
                </div>
            @endif

            @if($errors->any())
                <div class="haven-fade mb-6 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-700 dark:text-rose-300 text-sm">
                    @foreach($errors->all() as $err)
                        <div>• {{ $err }}</div>
                    @endforeach
                </div>
            @endif

            {{-- Summary Stats Grid --}}
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-8 haven-stagger">
                <div class="haven-card p-5">
                    <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider block mb-1">Total Assets</span>
                    <div class="text-2xl font-semibold text-[var(--ink)] font-mono tabular-nums" data-testid="stat-portfolio-assets-count">
                        {{ $summary['total_properties'] }}
                    </div>
                    <span class="text-xs text-[var(--muted)] mt-1 block">Properties in strategy</span>
                </div>

                <div class="haven-card bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173454]! border-white/10! text-white p-5">
                    <span class="text-xs font-semibold text-[#ff8e66] uppercase tracking-wider block mb-1">Acquisition Cost</span>
                    <div class="text-lg sm:text-xl font-semibold text-white font-mono tabular-nums" data-testid="stat-portfolio-acquisition">
                        ETB {{ number_format($summary['total_acquisition_price_etb'], 2) }}
                    </div>
                    <span class="text-xs text-white/70 mt-1 block">Current: ETB {{ number_format($summary['total_current_estimated_value_etb'], 2) }}</span>
                </div>

                {{-- Unrealized Capital Appreciation --}}
                <div class="haven-card p-5">
                    <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider block mb-1">Unrealized Appreciation</span>
                    @php
                        $portGainEtb = $summary['total_unrealized_appreciation_etb'];
                        $portGainPct = $summary['total_appreciation_pct'];
                        $isPortPositive = $portGainEtb >= 0;
                    @endphp
                    <div class="text-lg sm:text-xl font-semibold font-mono tabular-nums {{ $isPortPositive ? 'text-[var(--accent)]' : 'text-rose-600 dark:text-rose-400' }}" data-testid="stat-portfolio-appreciation">
                        {{ $isPortPositive ? '+' : '' }}ETB {{ number_format($portGainEtb, 2) }}
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 mt-1">
                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $isPortPositive ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300' }}" data-testid="stat-portfolio-appreciation-pct">
                            {{ $isPortPositive ? '+' : '' }}{{ $portGainPct }}%
                        </span>
                        <span class="text-[11px] text-[var(--muted)]">({{ $summary['appreciating_assets_count'] }}↑ {{ $summary['depreciating_assets_count'] }}↓)</span>
                    </div>
                </div>

                <div class="haven-card p-5">
                    <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider block mb-1">Net Operating Income</span>
                    <div class="text-lg sm:text-xl font-semibold text-[var(--ink)] font-mono tabular-nums" data-testid="stat-portfolio-noi">
                        ETB {{ number_format($summary['net_operating_income_etb'], 2) }}
                    </div>
                    <span class="text-xs text-[var(--muted)] mt-1 block">Rent: ETB {{ number_format($summary['monthly_gross_rent_etb'], 2) }}/mo</span>
                </div>

                <div class="haven-card p-5 col-span-2 md:col-span-1">
                    <span class="text-xs font-semibold text-[var(--muted)] uppercase tracking-wider block mb-1">Portfolio Cap Rate</span>
                    <div class="text-2xl font-semibold text-[var(--accent)] font-mono tabular-nums" data-testid="stat-portfolio-cap-rate">
                        {{ $summary['cap_rate_pct'] }}%
                    </div>
                    <span class="text-xs text-[var(--muted)] mt-1 block">Cash-on-Cash: {{ $summary['cash_on_cash_return_pct'] }}%</span>
                </div>
            </div>

            {{-- Assets Table Card --}}
            <div class="haven-table-wrap haven-reveal overflow-hidden">
                <div class="p-6 border-b border-[var(--line)] bg-[var(--surface-2)] flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-display text-lg font-normal text-[var(--ink)]">Portfolio Assets</h2>
                        <span class="text-xs text-[var(--muted)]">Individual property financial performances</span>
                    </div>
                    <span class="haven-pill-neutral text-xs">{{ $portfolio->assets->count() }} Properties</span>
                </div>

                @if($portfolio->assets->isEmpty())
                    <div class="p-12 text-center text-[var(--muted)]">
                        <div class="w-12 h-12 bg-[var(--surface-2)] border border-[var(--line)] rounded-full flex items-center justify-center mx-auto mb-3 text-[var(--muted)]">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                        </div>
                        <h3 class="font-display text-base font-normal text-[var(--ink)]">No properties in this portfolio yet</h3>
                        <p class="text-xs text-[var(--muted)] mt-1 mb-4">Click "Add Property Asset" above to include eligible properties.</p>
                        <button
                            type="button"
                            @click="addAssetOpen = true"
                            class="btn btn-primary haven-btn-press inline-flex items-center gap-1.5 text-xs cursor-pointer"
                        >
                            <span>Add First Property Asset</span>
                        </button>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[var(--line)] text-xs text-left" data-testid="portfolio-assets-table">
                            <thead class="bg-[var(--surface-2)] text-[var(--muted)] font-semibold uppercase tracking-wider">
                                <tr>
                                    <th class="px-6 py-3.5">Property</th>
                                    <th class="px-6 py-3.5">Acquisition Price</th>
                                    <th class="px-6 py-3.5">Current Value</th>
                                    <th class="px-6 py-3.5">Appreciation (Gain/Loss)</th>
                                    <th class="px-6 py-3.5">Annualized</th>
                                    <th class="px-6 py-3.5">Gross Rent / Mo</th>
                                    <th class="px-6 py-3.5">Annual Expenses</th>
                                    <th class="px-6 py-3.5">Asset NOI</th>
                                    <th class="px-6 py-3.5">Cap Rate</th>
                                    <th class="px-6 py-3.5 text-right">Actions</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-[var(--line)] font-medium text-[var(--ink)] bg-[var(--surface)]">
                                @foreach($portfolio->assets as $asset)
                                    @php
                                        $assetGainEtb = $asset->capital_appreciation_etb;
                                        $assetGainPct = $asset->capital_appreciation_pct;
                                        $isAssetPositive = $assetGainEtb >= 0;
                                        $annualizedPct = $asset->annualized_capital_appreciation_pct;
                                        $holdingYrs = $asset->holding_period_years;
                                    @endphp
                                    <tr class="hover:bg-[var(--surface-2)]/70 transition-colors" data-testid="asset-row">
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-[var(--ink)] text-sm">
                                                {{ $asset->property?->title_en ?: 'Property #' . $asset->property_id }}
                                            </div>
                                            <div class="text-[11px] text-[var(--muted)] font-mono">
                                                {{ $asset->property?->property_code }} · {{ $asset->acquisition_date?->format('Y-m-d') ?: 'N/A' }}
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 font-mono font-semibold text-[var(--ink)] tabular-nums">
                                            ETB {{ number_format((float) $asset->acquisition_price_etb, 2) }}
                                        </td>
                                        <td class="px-6 py-4 font-mono font-semibold text-[var(--accent)] tabular-nums">
                                            ETB {{ number_format((float) $asset->current_estimated_value_etb, 2) }}
                                        </td>
                                        <td class="px-6 py-4 font-mono font-semibold tabular-nums {{ $isAssetPositive ? 'text-[var(--accent)]' : 'text-rose-600 dark:text-rose-400' }}" data-testid="asset-appreciation">
                                            <div>{{ $isAssetPositive ? '+' : '' }}ETB {{ number_format($assetGainEtb, 2) }}</div>
                                            <span class="inline-block text-[11px] px-2 py-0.5 rounded-full {{ $isAssetPositive ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300' }}" data-testid="asset-appreciation-pct">
                                                {{ $isAssetPositive ? '+' : '' }}{{ $assetGainPct }}%
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 font-mono text-[var(--ink)] tabular-nums" data-testid="asset-annualized">
                                            @if($annualizedPct !== null)
                                                <span class="font-semibold {{ $annualizedPct >= 0 ? 'text-[var(--accent)]' : 'text-rose-600 dark:text-rose-400' }}">{{ $annualizedPct >= 0 ? '+' : '' }}{{ $annualizedPct }}% p.a.</span>
                                                <div class="text-[10px] text-[var(--muted)]">({{ $holdingYrs }} yrs)</div>
                                            @else
                                                <span class="text-[var(--muted)] text-[11px]">N/A (&lt;90d)</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 font-mono tabular-nums">
                                            ETB {{ number_format((float) $asset->monthly_gross_rent_etb, 2) }}
                                        </td>
                                        <td class="px-6 py-4 font-mono text-[var(--muted)] tabular-nums">
                                            ETB {{ number_format((float) $asset->annual_operating_expenses_etb, 2) }}
                                        </td>
                                        <td class="px-6 py-4 font-mono font-semibold text-[var(--ink)] tabular-nums">
                                            ETB {{ number_format($asset->net_operating_income, 2) }}
                                        </td>
                                        <td class="px-6 py-4 font-mono font-semibold text-[var(--accent)] tabular-nums">
                                            {{ $asset->cap_rate_pct }}%
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <form action="{{ route('portfolio.investor.assets.destroy', [$portfolio, $asset]) }}" method="POST" onsubmit="return confirm('Remove property asset from portfolio?');">
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="text-xs font-semibold text-rose-600 dark:text-rose-400 hover:text-rose-800 dark:hover:text-rose-300 transition cursor-pointer"
                                                    data-testid="btn-remove-asset"
                                                >
                                                    Remove
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            {{-- Modal: Add Property Asset --}}
            <div
                x-show="addAssetOpen"
                x-cloak
                class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-sm flex items-center justify-center p-4"
            >
                <div
                    @click.away="addAssetOpen = false"
                    class="haven-modal-in haven-card max-w-xl w-full p-6 sm:p-8 shadow-2xl"
                >
                    <div class="flex items-center justify-between pb-4 border-b border-[var(--line)] mb-6">
                        <h3 class="font-display text-xl font-normal text-[var(--ink)]">Add Property to Portfolio</h3>
                        <button type="button" @click="addAssetOpen = false" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg font-bold cursor-pointer">✕</button>
                    </div>

                    <form action="{{ route('portfolio.investor.assets.store', $portfolio) }}" method="POST" class="space-y-4">
                        @csrf
                        {{-- Select Property --}}
                        <div class="min-w-0">
                            <label class="block text-xs font-semibold text-[var(--ink)] uppercase tracking-wider mb-1">Select Property</label>
                            <select name="property_id" required class="haven-select block w-full max-w-full min-w-0 truncate text-sm" data-testid="select-portfolio-property">
                                <option value="">Choose an eligible property...</option>
                                @foreach($availableProperties as $p)
                                    <option value="{{ $p->id }}">{{ \Illuminate\Support\Str::limit($p->title_en, 55) }} ({{ $p->property_code }})</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Acquisition Price & Date --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] uppercase tracking-wider mb-1">Acquisition Price (ETB)</label>
                                <input
                                    type="number"
                                    name="acquisition_price_etb"
                                    required
                                    min="0"
                                    step="any"
                                    placeholder="10000000"
                                    class="haven-input block w-full text-sm"
                                    data-testid="input-asset-acquisition-price"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] uppercase tracking-wider mb-1">Acquisition Date</label>
                                <input
                                    type="date"
                                    name="acquisition_date"
                                    value="{{ date('Y-m-d') }}"
                                    class="haven-input block w-full text-sm"
                                >
                            </div>
                        </div>

                        {{-- Current Value & Down Payment --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] uppercase tracking-wider mb-1">Current Estimated Value (ETB)</label>
                                <input
                                    type="number"
                                    name="current_estimated_value_etb"
                                    required
                                    min="0"
                                    step="any"
                                    placeholder="12000000"
                                    class="haven-input block w-full text-sm"
                                    data-testid="input-asset-current-value"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] uppercase tracking-wider mb-1">Down Payment / Equity (ETB)</label>
                                <input
                                    type="number"
                                    name="down_payment_etb"
                                    min="0"
                                    step="any"
                                    placeholder="3000000"
                                    class="haven-input block w-full text-sm"
                                >
                            </div>
                        </div>

                        {{-- Monthly Rent & Annual Expenses --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] uppercase tracking-wider mb-1">Monthly Gross Rent (ETB)</label>
                                <input
                                    type="number"
                                    name="monthly_gross_rent_etb"
                                    min="0"
                                    step="any"
                                    placeholder="80000"
                                    class="haven-input block w-full text-sm"
                                    data-testid="input-asset-monthly-rent"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-[var(--ink)] uppercase tracking-wider mb-1">Annual Operating Expenses (ETB)</label>
                                <input
                                    type="number"
                                    name="annual_operating_expenses_etb"
                                    min="0"
                                    step="any"
                                    placeholder="100000"
                                    class="haven-input block w-full text-sm"
                                    data-testid="input-asset-expenses"
                                >
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] uppercase tracking-wider mb-1">Annual Debt Service (ETB)</label>
                            <input
                                type="number"
                                name="annual_debt_service_etb"
                                min="0"
                                step="any"
                                placeholder="600000"
                                class="haven-input block w-full text-sm"
                            >
                        </div>

                        <div class="pt-4 flex flex-wrap items-center justify-end gap-3 border-t border-[var(--line)]">
                            <button
                                type="button"
                                @click="addAssetOpen = false"
                                class="btn haven-btn-press text-xs cursor-pointer"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                                data-testid="btn-save-asset"
                            >
                                Save Asset
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
