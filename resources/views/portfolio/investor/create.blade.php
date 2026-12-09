<x-app-layout>
    <x-slot name="title">Create Portfolio — EthioProperty</x-slot>
    <div class="bg-[var(--bg)] min-h-screen">
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 sm:py-10">
                <nav class="haven-breadcrumb mb-3 text-white/75">
                    <a href="{{ route('home') }}" class="hover:text-white transition-colors">{{ \Illuminate\Support\Facades\Lang::has('app.nav.home') ? __('app.nav.home') : __('Home') }}</a>
                    <span class="text-white/40">/</span>
                    <a href="{{ route('portfolio.investor.index') }}" class="hover:text-white transition-colors">{{ __('app.portfolio_investor.title') }}</a>
                    <span class="text-white/40">/</span>
                    <span class="text-white font-semibold">Create</span>
                </nav>
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <span class="haven-hero-eyebrow text-[#ff9c73] mb-2">Portfolio Strategy</span>
                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-semibold text-white font-display tracking-tight">Create Investor Portfolio</h1>
                        <p class="text-sm text-white/75 mt-1.5">
                            Group properties by holding strategy and set an annual target yield benchmark.
                        </p>
                    </div>
                    <a href="{{ route('portfolio.investor.index') }}" class="btn haven-btn-press bg-white/10 hover:bg-white/20 text-white border-white/20 text-xs">
                        &larr; Back to Portfolios
                    </a>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 sm:py-10">
            <div class="haven-card haven-reveal p-6 sm:p-8 w-full">

                @if($errors->any())
                    <div class="mb-6 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/40 text-rose-700 dark:text-rose-200 text-xs">
                        @foreach($errors->all() as $err)
                            <div>• {{ $err }}</div>
                        @endforeach
                    </div>
                @endif

                <form action="{{ route('portfolio.investor.portfolios.store') }}" method="POST" class="space-y-5">
                    @csrf

                    <div>
                        <label for="name" class="block text-xs font-semibold text-[var(--ink)] uppercase tracking-wider mb-1.5">
                            Portfolio Name
                        </label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            required
                            placeholder="e.g. Addis Luxury Residential Strategy"
                            value="{{ old('name') }}"
                            class="haven-input px-4 py-3 text-sm"
                            data-testid="input-portfolio-name"
                        >
                    </div>

                    <div>
                        <label for="target_annual_yield_pct" class="block text-xs font-semibold text-[var(--ink)] uppercase tracking-wider mb-1.5">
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
                                class="haven-input pl-4 pr-12 py-3 text-sm"
                                data-testid="input-target-yield"
                            >
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                <span class="text-xs font-semibold text-[var(--muted)]">%</span>
                            </div>
                        </div>
                        <span class="text-[11px] text-[var(--muted)] mt-1.5 block">Optional KPI benchmark against actual net operating income.</span>
                    </div>

                    <div class="pt-4 flex flex-wrap items-center justify-end gap-3 border-t border-[var(--line)]">
                        <a
                            href="{{ route('portfolio.investor.index') }}"
                            class="btn haven-btn-press text-xs"
                        >
                            Cancel
                        </a>
                        <button
                            type="submit"
                            class="btn btn-primary haven-btn-press text-xs cursor-pointer"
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
