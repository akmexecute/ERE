<x-app-layout>
    <x-slot name="title">Edit {{ $portfolio->name }} — EthioProperty</x-slot>
    <div class="bg-[var(--bg)] min-h-screen">
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 sm:py-10">
                <nav class="haven-breadcrumb mb-3 text-white/75">
                    <a href="{{ route('home') }}" class="hover:text-white transition-colors">{{ \Illuminate\Support\Facades\Lang::has('app.nav.home') ? __('app.nav.home') : __('Home') }}</a>
                    <span class="text-white/40">/</span>
                    <a href="{{ route('portfolio.investor.index') }}" class="hover:text-white transition-colors">{{ __('app.portfolio_investor.title') }}</a>
                    <span class="text-white/40">/</span>
                    <a href="{{ route('portfolio.investor.portfolios.show', $portfolio) }}" class="hover:text-white transition-colors">{{ $portfolio->name }}</a>
                    <span class="text-white/40">/</span>
                    <span class="text-white font-semibold">Settings</span>
                </nav>
                <div class="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <span class="haven-hero-eyebrow text-[#ff9c73] mb-2">Portfolio Settings</span>
                        <h1 class="text-2xl sm:text-3xl lg:text-4xl font-semibold text-white font-display tracking-tight">{{ $portfolio->name }}</h1>
                        <p class="text-sm text-white/75 mt-1.5">
                            Update portfolio details or delete this portfolio strategy.
                        </p>
                    </div>
                    <span class="inline-flex items-center rounded-full bg-white/10 border border-white/15 px-3.5 py-1.5 text-xs font-mono text-white">
                        {{ $portfolio->portfolio_code }}
                    </span>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-8 sm:py-10">
            <div class="haven-card haven-reveal p-6 sm:p-8 w-full">

                @if($errors->any())
                    <div class="haven-fade mb-6 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-700 dark:text-rose-300 text-xs">
                        @foreach($errors->all() as $err)
                            <div>• {{ $err }}</div>
                        @endforeach
                    </div>
                @endif

                <form action="{{ route('portfolio.investor.portfolios.update', $portfolio) }}" method="POST" class="space-y-5">
                    @csrf
                    @method('PUT')

                    <div>
                        <label for="name" class="block text-xs font-semibold text-[var(--ink)] uppercase tracking-wider mb-1.5">
                            Portfolio Name
                        </label>
                        <input
                            id="name"
                            type="text"
                            name="name"
                            required
                            value="{{ old('name', $portfolio->name) }}"
                            class="haven-input block w-full px-4 py-3 text-sm"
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
                                value="{{ old('target_annual_yield_pct', $portfolio->target_annual_yield_pct) }}"
                                class="haven-input block w-full pl-4 pr-12 py-3 text-sm"
                            >
                            <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center pr-4">
                                <span class="text-xs font-semibold text-[var(--muted)]">%</span>
                            </div>
                        </div>
                    </div>

                    <div class="pt-4 flex flex-wrap items-center justify-between gap-3 border-t border-[var(--line)]">
                        <button
                            type="submit"
                            class="btn btn-primary haven-btn-press text-xs cursor-pointer"
                        >
                            Save Changes
                        </button>

                        <a
                            href="{{ route('portfolio.investor.portfolios.show', $portfolio) }}"
                            class="btn haven-btn-press text-xs"
                        >
                            Back to Portfolio
                        </a>
                    </div>
                </form>

                {{-- Danger Zone: Delete Portfolio --}}
                <div class="mt-10 pt-6 border-t border-rose-200 dark:border-rose-800/50">
                    <div class="flex flex-wrap items-center justify-between gap-4">
                        <div>
                            <span class="text-xs font-semibold text-rose-800 dark:text-rose-300 block">Delete this Portfolio</span>
                            <span class="text-[11px] text-[var(--muted)]">Removes the portfolio grouping. Under-management properties remain intact.</span>
                        </div>
                        <form action="{{ route('portfolio.investor.portfolios.destroy', $portfolio) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this portfolio?');">
                            @csrf
                            @method('DELETE')
                            <button
                                type="submit"
                                class="px-5 py-2 rounded-full text-xs font-semibold bg-rose-50 dark:bg-rose-950/30 hover:bg-rose-100 dark:hover:bg-rose-900/40 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/50 transition cursor-pointer"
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
