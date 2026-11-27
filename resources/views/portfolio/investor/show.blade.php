<x-app-layout>
    <x-slot name="title">{{ $portfolio->name }} — Investor Portfolio</x-slot>
    <div class="py-8 sm:py-12 bg-[#f5f5f7] min-h-screen" x-data="{ addAssetOpen: false, editAssetModalOpen: false, selectedAsset: null }">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            {{-- Breadcrumb --}}
            <nav class="flex flex-wrap items-center gap-2 text-xs text-[#6e6e73] mb-6">
                <a href="{{ route('home') }}" class="hover:text-[#315c50] transition">{{ \Illuminate\Support\Facades\Lang::has('app.nav.home') ? __('app.nav.home') : __('Home') }}</a>
                <span>/</span>
                <a href="{{ route('portfolio.investor.index') }}" class="hover:text-[#315c50] transition">{{ __('app.portfolio_investor.title') }}</a>
                <span>/</span>
                <span class="text-[#1d1d1f] font-medium">{{ $portfolio->name }}</span>
            </nav>

            {{-- Header --}}
            <div class="mb-8 flex flex-col md:flex-row md:items-end md:justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-2 mb-2">
                        <span class="text-xs font-mono font-semibold px-3 py-1 rounded-full bg-white text-[#1d1d1f] border border-[#e7e7ea]">
                            {{ $portfolio->portfolio_code }}
                        </span>
                        @if($portfolio->target_annual_yield_pct)
                            <span class="text-xs font-semibold text-[#315c50] bg-[#dce8e2] px-3 py-1 rounded-full">
                                Target Yield: {{ $portfolio->target_annual_yield_pct }}%
                            </span>
                        @endif
                    </div>
                    <h1 class="text-2xl sm:text-3xl lg:text-4xl font-semibold text-[#1d1d1f] tracking-tight font-display break-words" data-testid="portfolio-title">
                        {{ $portfolio->name }}
                    </h1>
                </div>

                {{-- Action Buttons --}}
                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <button
                        type="button"
                        @click="addAssetOpen = true"
                        class="inline-flex items-center gap-2 px-5 py-2.5 rounded-full text-xs font-semibold bg-[#1d1d1f] hover:bg-[#315c50] text-white transition cursor-pointer"
                        data-testid="btn-add-asset"
                    >
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                        </svg>
                        <span>{{ __('app.portfolio_investor.add_property') }}</span>
                    </button>

                    <a
                        href="{{ route('portfolio.investor.portfolios.edit', $portfolio) }}"
                        class="px-5 py-2.5 rounded-full border border-[#e7e7ea] text-xs font-semibold text-[#1d1d1f] bg-white hover:bg-[#f5f5f7] transition"
                    >
                        Edit Settings
                    </a>
                </div>
            </div>

            @if(session('status'))
                <div class="mb-6 p-4 rounded-2xl bg-[#dce8e2]/65 border border-[#315c50]/20 text-[#315c50] text-sm font-semibold">
                    {{ session('status') }}
                </div>
            @endif

            @if($errors->any())
                <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-sm">
                    @foreach($errors->all() as $err)
                        <div>• {{ $err }}</div>
                    @endforeach
                </div>
            @endif

            {{-- Summary Stats Grid --}}
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-4 mb-8">
                <div class="ere-panel p-5">
                    <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block mb-1">Total Assets</span>
                    <div class="text-2xl font-semibold text-[#1d1d1f] font-mono" data-testid="stat-portfolio-assets-count">
                        {{ $summary['total_properties'] }}
                    </div>
                    <span class="text-xs text-[#6e6e73] mt-1 block">Properties in strategy</span>
                </div>

                <div class="ere-panel p-5">
                    <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block mb-1">Acquisition Cost</span>
                    <div class="text-lg sm:text-xl font-semibold text-[#1d1d1f] font-mono" data-testid="stat-portfolio-acquisition">
                        ETB {{ number_format($summary['total_acquisition_price_etb'], 2) }}
                    </div>
                    <span class="text-xs text-[#6e6e73] mt-1 block">Current: ETB {{ number_format($summary['total_current_estimated_value_etb'], 2) }}</span>
                </div>

                {{-- Unrealized Capital Appreciation --}}
                <div class="ere-panel p-5">
                    <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block mb-1">Unrealized Appreciation</span>
                    @php
                        $portGainEtb = $summary['total_unrealized_appreciation_etb'];
                        $portGainPct = $summary['total_appreciation_pct'];
                        $isPortPositive = $portGainEtb >= 0;
                    @endphp
                    <div class="text-lg sm:text-xl font-semibold font-mono {{ $isPortPositive ? 'text-[#315c50]' : 'text-rose-600' }}" data-testid="stat-portfolio-appreciation">
                        {{ $isPortPositive ? '+' : '' }}ETB {{ number_format($portGainEtb, 2) }}
                    </div>
                    <div class="flex flex-wrap items-center gap-1.5 mt-1">
                        <span class="text-xs font-semibold px-2 py-0.5 rounded-full {{ $isPortPositive ? 'bg-[#dce8e2] text-[#315c50]' : 'bg-rose-50 text-rose-700' }}" data-testid="stat-portfolio-appreciation-pct">
                            {{ $isPortPositive ? '+' : '' }}{{ $portGainPct }}%
                        </span>
                        <span class="text-[11px] text-[#6e6e73]">({{ $summary['appreciating_assets_count'] }}↑ {{ $summary['depreciating_assets_count'] }}↓)</span>
                    </div>
                </div>

                <div class="ere-panel p-5">
                    <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block mb-1">Net Operating Income</span>
                    <div class="text-lg sm:text-xl font-semibold text-[#1d1d1f] font-mono" data-testid="stat-portfolio-noi">
                        ETB {{ number_format($summary['net_operating_income_etb'], 2) }}
                    </div>
                    <span class="text-xs text-[#6e6e73] mt-1 block">Rent: ETB {{ number_format($summary['monthly_gross_rent_etb'], 2) }}/mo</span>
                </div>

                <div class="ere-panel p-5 col-span-2 md:col-span-1">
                    <span class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider block mb-1">Portfolio Cap Rate</span>
                    <div class="text-2xl font-semibold text-[#315c50] font-mono" data-testid="stat-portfolio-cap-rate">
                        {{ $summary['cap_rate_pct'] }}%
                    </div>
                    <span class="text-xs text-[#6e6e73] mt-1 block">Cash-on-Cash: {{ $summary['cash_on_cash_return_pct'] }}%</span>
                </div>
            </div>

            {{-- Assets Table Card --}}
            <div class="ere-panel ere-table-shell overflow-hidden">
                <div class="p-6 border-b border-[#e7e7ea] flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-semibold text-[#1d1d1f]">Portfolio Assets</h2>
                        <span class="text-xs text-[#6e6e73]">Individual property financial performances</span>
                    </div>
                    <span class="text-xs font-semibold text-[#6e6e73] bg-[#f5f5f7] px-3 py-1 rounded-full border border-[#e7e7ea]">{{ $portfolio->assets->count() }} Properties</span>
                </div>

                @if($portfolio->assets->isEmpty())
                    <div class="p-12 text-center text-[#6e6e73]">
                        <div class="w-12 h-12 bg-[#f5f5f7] rounded-full flex items-center justify-center mx-auto mb-3 text-[#6e6e73]">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                            </svg>
                        </div>
                        <h3 class="text-sm font-semibold text-[#1d1d1f]">No properties in this portfolio yet</h3>
                        <p class="text-xs text-[#6e6e73] mt-1 mb-4">Click "Add Property Asset" above to include eligible properties.</p>
                        <button
                            type="button"
                            @click="addAssetOpen = true"
                            class="inline-flex items-center gap-1.5 px-5 py-2.5 rounded-full text-xs font-semibold bg-[#1d1d1f] hover:bg-[#315c50] text-white transition cursor-pointer"
                        >
                            <span>Add First Property Asset</span>
                        </button>
                    </div>
                @else
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-[#e7e7ea] text-xs text-left" data-testid="portfolio-assets-table">
                            <thead class="bg-[#f5f5f7] text-[#6e6e73] font-semibold uppercase tracking-wider">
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
                            <tbody class="divide-y divide-[#e7e7ea] font-medium text-[#1d1d1f]">
                                @foreach($portfolio->assets as $asset)
                                    @php
                                        $assetGainEtb = $asset->capital_appreciation_etb;
                                        $assetGainPct = $asset->capital_appreciation_pct;
                                        $isAssetPositive = $assetGainEtb >= 0;
                                        $annualizedPct = $asset->annualized_capital_appreciation_pct;
                                        $holdingYrs = $asset->holding_period_years;
                                    @endphp
                                    <tr class="hover:bg-[#f5f5f7]/70 transition" data-testid="asset-row">
                                        <td class="px-6 py-4">
                                            <div class="font-semibold text-[#1d1d1f] text-sm">
                                                {{ $asset->property?->title_en ?: 'Property #' . $asset->property_id }}
                                            </div>
                                            <div class="text-[11px] text-[#6e6e73] font-mono">
                                                {{ $asset->property?->property_code }} · {{ $asset->acquisition_date?->format('Y-m-d') ?: 'N/A' }}
                                            </div>
                                        </td>
                                        <td class="px-6 py-4 font-mono font-semibold text-[#1d1d1f]">
                                            ETB {{ number_format((float) $asset->acquisition_price_etb, 2) }}
                                        </td>
                                        <td class="px-6 py-4 font-mono font-semibold text-[#315c50]">
                                            ETB {{ number_format((float) $asset->current_estimated_value_etb, 2) }}
                                        </td>
                                        <td class="px-6 py-4 font-mono font-semibold {{ $isAssetPositive ? 'text-[#315c50]' : 'text-rose-600' }}" data-testid="asset-appreciation">
                                            <div>{{ $isAssetPositive ? '+' : '' }}ETB {{ number_format($assetGainEtb, 2) }}</div>
                                            <span class="inline-block text-[11px] px-2 py-0.5 rounded-full {{ $isAssetPositive ? 'bg-[#dce8e2] text-[#315c50]' : 'bg-rose-50 text-rose-700' }}" data-testid="asset-appreciation-pct">
                                                {{ $isAssetPositive ? '+' : '' }}{{ $assetGainPct }}%
                                            </span>
                                        </td>
                                        <td class="px-6 py-4 font-mono text-[#1d1d1f]" data-testid="asset-annualized">
                                            @if($annualizedPct !== null)
                                                <span class="font-semibold {{ $annualizedPct >= 0 ? 'text-[#315c50]' : 'text-rose-600' }}">{{ $annualizedPct >= 0 ? '+' : '' }}{{ $annualizedPct }}% p.a.</span>
                                                <div class="text-[10px] text-[#6e6e73]">({{ $holdingYrs }} yrs)</div>
                                            @else
                                                <span class="text-[#6e6e73] text-[11px]">N/A (&lt;90d)</span>
                                            @endif
                                        </td>
                                        <td class="px-6 py-4 font-mono">
                                            ETB {{ number_format((float) $asset->monthly_gross_rent_etb, 2) }}
                                        </td>
                                        <td class="px-6 py-4 font-mono text-[#6e6e73]">
                                            ETB {{ number_format((float) $asset->annual_operating_expenses_etb, 2) }}
                                        </td>
                                        <td class="px-6 py-4 font-mono font-semibold text-[#1d1d1f]">
                                            ETB {{ number_format($asset->net_operating_income, 2) }}
                                        </td>
                                        <td class="px-6 py-4 font-mono font-semibold text-[#315c50]">
                                            {{ $asset->cap_rate_pct }}%
                                        </td>
                                        <td class="px-6 py-4 text-right">
                                            <form action="{{ route('portfolio.investor.assets.destroy', [$portfolio, $asset]) }}" method="POST" onsubmit="return confirm('Remove property asset from portfolio?');">
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="text-xs font-semibold text-rose-600 hover:text-rose-800 transition cursor-pointer"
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
                class="fixed inset-0 z-50 overflow-y-auto bg-[#1d1d1f]/60 backdrop-blur-sm flex items-center justify-center p-4"
            >
                <div
                    @click.away="addAssetOpen = false"
                    class="ere-panel max-w-xl w-full p-6 sm:p-8 shadow-2xl"
                >
                    <div class="flex items-center justify-between pb-4 border-b border-[#e7e7ea] mb-6">
                        <h3 class="text-lg font-semibold text-[#1d1d1f]">Add Property to Portfolio</h3>
                        <button type="button" @click="addAssetOpen = false" class="text-[#6e6e73] hover:text-[#1d1d1f] text-lg font-bold">✕</button>
                    </div>

                    <form action="{{ route('portfolio.investor.assets.store', $portfolio) }}" method="POST" class="space-y-4">
                        @csrf
                        {{-- Select Property --}}
                        <div class="min-w-0">
                            <label class="block text-xs font-semibold text-[#1d1d1f] uppercase tracking-wider mb-1">Select Property</label>
                            <select name="property_id" required class="ere-input block w-full max-w-full min-w-0 truncate text-sm" data-testid="select-portfolio-property">
                                <option value="">Choose an eligible property...</option>
                                @foreach($availableProperties as $p)
                                    <option value="{{ $p->id }}">{{ \Illuminate\Support\Str::limit($p->title_en, 55) }} ({{ $p->property_code }})</option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Acquisition Price & Date --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-[#1d1d1f] uppercase tracking-wider mb-1">Acquisition Price (ETB)</label>
                                <input
                                    type="number"
                                    name="acquisition_price_etb"
                                    required
                                    min="0"
                                    step="any"
                                    placeholder="10000000"
                                    class="ere-input block w-full text-sm"
                                    data-testid="input-asset-acquisition-price"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-[#1d1d1f] uppercase tracking-wider mb-1">Acquisition Date</label>
                                <input
                                    type="date"
                                    name="acquisition_date"
                                    value="{{ date('Y-m-d') }}"
                                    class="ere-input block w-full text-sm"
                                >
                            </div>
                        </div>

                        {{-- Current Value & Down Payment --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-[#1d1d1f] uppercase tracking-wider mb-1">Current Estimated Value (ETB)</label>
                                <input
                                    type="number"
                                    name="current_estimated_value_etb"
                                    required
                                    min="0"
                                    step="any"
                                    placeholder="12000000"
                                    class="ere-input block w-full text-sm"
                                    data-testid="input-asset-current-value"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-[#1d1d1f] uppercase tracking-wider mb-1">Down Payment / Equity (ETB)</label>
                                <input
                                    type="number"
                                    name="down_payment_etb"
                                    min="0"
                                    step="any"
                                    placeholder="3000000"
                                    class="ere-input block w-full text-sm"
                                >
                            </div>
                        </div>

                        {{-- Monthly Rent & Annual Expenses --}}
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label class="block text-xs font-semibold text-[#1d1d1f] uppercase tracking-wider mb-1">Monthly Gross Rent (ETB)</label>
                                <input
                                    type="number"
                                    name="monthly_gross_rent_etb"
                                    min="0"
                                    step="any"
                                    placeholder="80000"
                                    class="ere-input block w-full text-sm"
                                    data-testid="input-asset-monthly-rent"
                                >
                            </div>

                            <div>
                                <label class="block text-xs font-semibold text-[#1d1d1f] uppercase tracking-wider mb-1">Annual Operating Expenses (ETB)</label>
                                <input
                                    type="number"
                                    name="annual_operating_expenses_etb"
                                    min="0"
                                    step="any"
                                    placeholder="100000"
                                    class="ere-input block w-full text-sm"
                                    data-testid="input-asset-expenses"
                                >
                            </div>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[#1d1d1f] uppercase tracking-wider mb-1">Annual Debt Service (ETB)</label>
                            <input
                                type="number"
                                name="annual_debt_service_etb"
                                min="0"
                                step="any"
                                placeholder="600000"
                                class="ere-input block w-full text-sm"
                            >
                        </div>

                        <div class="pt-4 flex flex-wrap items-center justify-end gap-3 border-t border-[#e7e7ea]">
                            <button
                                type="button"
                                @click="addAssetOpen = false"
                                class="px-5 py-2.5 rounded-full border border-[#e7e7ea] bg-white text-xs font-semibold text-[#1d1d1f] hover:bg-[#f5f5f7] transition"
                            >
                                Cancel
                            </button>
                            <button
                                type="submit"
                                class="px-6 py-2.5 rounded-full text-xs font-semibold bg-[#1d1d1f] hover:bg-[#315c50] text-white transition cursor-pointer"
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
