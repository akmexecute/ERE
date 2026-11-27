<x-app-layout>
    <x-slot name="title">Edit {{ $portfolio->name }} — EthioProperty</x-slot>
    <div class="py-8 sm:py-12 bg-[#f5f5f7] min-h-screen">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            {{-- Breadcrumb --}}
            <nav class="flex flex-wrap items-center gap-2 text-xs text-[#6e6e73] mb-6">
                <a href="{{ route('home') }}" class="hover:text-[#315c50] transition">{{ \Illuminate\Support\Facades\Lang::has('app.nav.home') ? __('app.nav.home') : __('Home') }}</a>
                <span>/</span>
                <a href="{{ route('portfolio.investor.index') }}" class="hover:text-[#315c50] transition">{{ __('app.portfolio_investor.title') }}</a>
                <span>/</span>
                <a href="{{ route('portfolio.investor.portfolios.show', $portfolio) }}" class="hover:text-[#315c50] transition">{{ $portfolio->name }}</a>
                <span>/</span>
                <span class="text-[#1d1d1f] font-medium">Settings</span>
            </nav>

            <div class="ere-panel p-6 sm:p-8">
                <div class="mb-6 flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h1 class="text-2xl font-semibold text-[#1d1d1f] font-display">Portfolio Settings</h1>
                        <p class="text-xs text-[#6e6e73] mt-1">
                            Update portfolio details or delete this portfolio strategy.
                        </p>
                    </div>
                    <span class="text-xs font-mono font-semibold px-3 py-1 rounded-full bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea]">
                        {{ $portfolio->portfolio_code }}
                    </span>
                </div>

                @if($errors->any())
                    <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
                        @foreach($errors->all() as $err)
                            <div>• {{ $err }}</div>
                        @endforeach
                    </div>
                @endif

                <form action="{{ route('portfolio.investor.portfolios.update', $portfolio) }}" method="POST" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="name" class="block text-xs font-semibold text-[#1d1d1f] uppercase tracking-wider mb-1.5">
                            Portfolio Name
                        </label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            required
                            value="{{ old('name', $portfolio->name) }}"
                            class="ere-input block w-full px-4 py-3 text-sm text-[#1d1d1f]"
                        >
                    </div>

                    <div>
                        <label for="target_annual_yield_pct" class="block text-xs font-semibold text-[#1d1d1f] uppercase tracking-wider mb-1.5">
                            Target Annual Yield Percentage (%)
                        </label>
                        <div class="relative">
                            <input
                                id="target_annual_yield_pct"
                                type="number"
                                name="target_annual_yield_pct"
                                step="0.25"
                                min="0"
                                max="100"
                                value="{{ old('target_annual_yield_pct', $portfolio->target_annual_yield_pct) }}"
                                class="ere-input block w-full pl-4 pr-12 py-3 text-sm text-[#1d1d1f]"
                            >
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                <span class="text-xs font-semibold text-[#6e6e73]">%</span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 flex flex-wrap items-center justify-between gap-3 border-t border-[#e7e7ea]">
                        <button
                            type="submit"
                            class="px-6 py-2.5 rounded-full text-xs font-semibold bg-[#1d1d1f] hover:bg-[#315c50] text-white transition cursor-pointer"
                        >
                            Save Changes
                        </button>

                        <a
                            href="{{ route('portfolio.investor.portfolios.show', $portfolio) }}"
                            class="px-5 py-2.5 rounded-full border border-[#e7e7ea] bg-white text-xs font-semibold text-[#1d1d1f] hover:bg-[#f5f5f7] transition"
                        >
                            Back to Portfolio
                        </a>
                    </div>
                </form>

                {{-- Danger Zone: Delete Portfolio --}}
                <div class="mt-10 pt-6 border-t border-rose-200">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <span class="text-xs font-semibold text-rose-800 block">Delete this Portfolio</span>
                            <span class="text-[11px] text-[#6e6e73]">Removes the portfolio grouping. Under-management properties remain intact.</span>
                        </div>
                        <form action="{{ route('portfolio.investor.portfolios.destroy', $portfolio) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this portfolio?');">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="px-5 py-2 rounded-full text-xs font-semibold bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 transition cursor-pointer"
                                data-testid="btn-delete-portfolio"
                            >
                                Delete Portfolio
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
