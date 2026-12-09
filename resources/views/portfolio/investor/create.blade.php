<x-ere.dashboard-shell
    :title="__('Create Investor Portfolio')"
    :subtitle="__('Group properties by holding strategy and set an annual target yield benchmark.')"
    activeWorkspace="portfolio"
    activeNav="portfolio"
    :breadcrumbs="[
        ['label' => \Illuminate\Support\Facades\Lang::has('app.nav.home') ? __('app.nav.home') : __('Home'), 'url' => route('home')],
        ['label' => __('app.portfolio_investor.title'), 'url' => route('portfolio.investor.index')],
        ['label' => __('Create')]
    ]"
>
    <x-slot:actions>
        <a href="{{ route('portfolio.investor.index') }}" class="btn haven-btn-press bg-white/10 hover:bg-white/20 text-white border-white/20 text-xs whitespace-nowrap">
            &larr; {{ __('Back to Portfolios') }}
        </a>
    </x-slot:actions>

    <div class="space-y-6 text-[var(--ink)]">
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
</x-ere.dashboard-shell>
