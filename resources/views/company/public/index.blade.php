<x-app-layout>
    <x-slot name="title">{{ __('Real Estate Companies, Developers & Agencies | ERE Marketplace') }}</x-slot>

    <div class="ere-detail-theme bg-[var(--bg)] min-h-screen pb-12 haven-fade">
        <!-- Dark Architectural Navy Hero Banner -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 space-y-4">
                <x-ere.breadcrumb :items="[
                    ['label' => __('Home'), 'url' => route('home')],
                    ['label' => __('Companies & Agencies'), 'url' => null],
                ]" />

                <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                    <div class="space-y-2 max-w-3xl">
                        <div class="haven-pill inline-flex items-center gap-2">
                            <x-ere.icon name="building-2" />
                            <span>{{ __('Corporate Real Estate Organizations') }}</span>
                        </div>
                        <h1 class="text-3xl sm:text-5xl font-extrabold text-white tracking-tight font-display">
                            {{ __('Real Estate Companies & Developers') }}
                        </h1>
                        <p class="text-sm sm:text-base text-white/80 leading-relaxed">
                            {{ __('Discover leading Ethiopian real estate developers, certified agencies, and institutional asset managers delivering residential, commercial, and investment projects.') }}
                        </p>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <span class="haven-pill font-bold">
                            {{ __('Showing :count organizations', ['count' => $companies->total()]) }}
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-8 space-y-8">

            <!-- Filter Controls Bar -->
            <form method="GET" action="{{ route('companies.index') }}" class="haven-card haven-reveal p-5 sm:p-6 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div>
                        <label for="search" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Search Company') }}</label>
                        <input type="text" id="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Trade name, legal entity, city...') }}" class="haven-input text-xs sm:text-sm" />
                    </div>

                    <div>
                        <label for="type" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Organization Type') }}</label>
                        <select id="type" name="type" class="haven-select text-xs sm:text-sm">
                            <option value="">{{ __('All Organization Types') }}</option>
                            @foreach($companyTypes as $val => $label)
                                <option value="{{ $val }}" @selected($filters['type'] === $val)>{{ __($label) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="sort" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Sort By') }}</label>
                        <select id="sort" name="sort" class="haven-select text-xs sm:text-sm">
                            <option value="featured" @selected($filters['sort'] === 'featured')>{{ __('Featured & Verified') }}</option>
                            <option value="name" @selected($filters['sort'] === 'name')>{{ __('Alphabetical (A–Z)') }}</option>
                            <option value="listings" @selected($filters['sort'] === 'listings')>{{ __('Most Published Listings') }}</option>
                            <option value="agents" @selected($filters['sort'] === 'agents')>{{ __('Most Licensed Agents') }}</option>
                            <option value="newest" @selected($filters['sort'] === 'newest')>{{ __('Recently Joined') }}</option>
                        </select>
                    </div>

                    <div class="flex flex-col justify-end gap-2">
                        <label class="inline-flex items-center gap-2 cursor-pointer pb-1">
                            <input type="checkbox" name="verified_only" value="1" @checked($filters['verified_only']) class="rounded accent-[var(--accent)]" />
                            <span class="text-xs font-medium text-[var(--ink)]">{{ __('Only Platform Verified') }}</span>
                        </label>

                        <div class="flex items-center gap-2">
                            <button type="submit" class="btn btn-primary small flex-1 justify-center">{{ __('Apply Filters') }}</button>
                            @if($filters['search'] || $filters['type'] || $filters['verified_only'])
                                <a href="{{ route('companies.index') }}" class="btn ghost small px-3 inline-flex items-center justify-center" title="{{ __('Reset filters') }}" aria-label="{{ __('Reset filters') }}">
                                    <x-ere.icon name="x" />
                                </a>
                            @endif
                        </div>
                    </div>
                </div>
            </form>

            <!-- Companies Grid or Empty State -->
            @if($companies->isEmpty())
                <x-ere.empty-state
                    title="No Companies Found"
                    description="We couldn't find any real estate companies matching your current filters. Try resetting the criteria."
                    action-text="Reset All Filters"
                    :action-url="route('companies.index')"
                />
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 haven-stagger">
                    @foreach($companies as $company)
                        <x-ere.company-card :company="$company" />
                    @endforeach
                </div>

                <!-- Pagination -->
                <div class="pt-4">
                    <x-ere.pagination :paginator="$companies" />
                </div>
            @endif

            <!-- Institutional Information Banner -->
            <div class="haven-card-muted p-6 flex flex-col md:flex-row items-start md:items-center justify-between gap-4 haven-reveal">
                <div class="space-y-1 max-w-3xl">
                    <div class="flex items-center gap-2 text-xs font-bold text-[var(--ink)] uppercase tracking-wider">
                        <x-ere.icon name="clipboard-list" class="text-[var(--accent)]" />
                        <span>{{ __('Corporate Verification & Due Diligence') }}</span>
                    </div>
                    <p class="text-xs text-[var(--muted)] leading-relaxed">
                        {{ __('Companies listed with the Verified badge have undergone rigorous business license, TIN, commercial registration, and escrow account verification. Ensure contracts and transactions are executed with certified entities.') }}
                    </p>
                </div>
                <div class="shrink-0">
                    <a href="{{ route('home') }}" class="text-xs font-semibold text-[var(--accent)] hover:underline transition">
                        {{ __('Corporate verification standards →') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

