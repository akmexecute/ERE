<x-app-layout>
    <x-slot name="title">Create Portfolio — EthioProperty</x-slot>
    <div class="py-8 sm:py-12 bg-[#f5f5f7] min-h-screen">
        <div class="max-w-2xl mx-auto px-4 sm:px-6 lg:px-8">
            {{-- Breadcrumb --}}
            <nav class="flex flex-wrap items-center gap-2 text-xs text-[#6e6e73] mb-6">
                <a href="{{ route('home') }}" class="hover:text-[#315c50] transition">{{ \Illuminate\Support\Facades\Lang::has('app.nav.home') ? __('app.nav.home') : __('Home') }}</a>
                <span>/</span>
                <a href="{{ route('portfolio.investor.index') }}" class="hover:text-[#315c50] transition">{{ __('app.portfolio_investor.title') }}</a>
                <span>/</span>
                <span class="text-[#1d1d1f] font-medium">Create</span>
            </nav>

            <div class="ere-panel p-6 sm:p-8">
                <div class="mb-6">
                    <h1 class="text-2xl font-semibold text-[#1d1d1f] font-display">Create Investor Portfolio</h1>
                    <p class="text-xs text-[#6e6e73] mt-1">
                        Group properties by holding strategy and set an annual target yield benchmark.
                    </p>
                </div>

                @if($errors->any())
                    <div class="mb-6 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-700 text-xs">
                        @foreach($errors->all() as $err)
                            <div>• {{ $err }}</div>
                        @endforeach
                    </div>
                @endif

                <form action="{{ route('portfolio.investor.portfolios.store') }}" method="POST" class="space-y-5">
                    @csrf

                    <div>
                        <label for="name" class="block text-xs font-semibold text-[#1d1d1f] uppercase tracking-wider mb-1.5">
                            Portfolio Name
                        </label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            required
                            placeholder="e.g. Addis Luxury Residential Strategy"
                            value="{{ old('name') }}"
                            class="ere-input block w-full px-4 py-3 text-sm text-[#1d1d1f]"
                            data-testid="input-portfolio-name"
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
                                placeholder="10.5"
                                value="{{ old('target_annual_yield_pct') }}"
                                class="ere-input block w-full pl-4 pr-12 py-3 text-sm text-[#1d1d1f]"
                                data-testid="input-target-yield"
                            >
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                <span class="text-xs font-semibold text-[#6e6e73]">%</span>
                            </div>
                        </div>
                        <span class="text-[11px] text-[#6e6e73] mt-1.5 block">Optional KPI benchmark against actual net operating income.</span>
                    </div>

                    <div class="pt-4 flex flex-wrap items-center justify-end gap-3 border-t border-[#e7e7ea]">
                        <a
                            href="{{ route('portfolio.investor.index') }}"
                            class="px-5 py-2.5 rounded-full border border-[#e7e7ea] bg-white text-xs font-semibold text-[#1d1d1f] hover:bg-[#f5f5f7] transition"
                        >
                            Cancel
                        </a>
                        <button
                            type="submit"
                            class="px-6 py-2.5 rounded-full text-xs font-semibold bg-[#1d1d1f] hover:bg-[#315c50] text-white transition cursor-pointer"
                            data-testid="btn-save-portfolio"
                        >
                            Create Portfolio
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
