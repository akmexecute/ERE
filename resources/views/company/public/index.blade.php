<x-app-layout>
    <x-slot name="title">{{ __('Real Estate Companies, Developers & Agencies | ERE Marketplace') }}</x-slot>

    <div class="bg-ere-canvas min-h-screen py-8 lg:py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <!-- Breadcrumbs -->
            <x-ere.breadcrumb :items="[
                ['label' => __('Home'), 'url' => route('home')],
                ['label' => __('Companies & Agencies'), 'url' => null],
            ]" />

            <!-- Page Header -->
            <div class="ere-panel p-6 sm:p-10 flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div class="space-y-2 max-w-2xl">
                    <div class="eyebrow inline-flex items-center gap-2">
                        <span>🏢</span>
                        <span>{{ __('Corporate Real Estate Organizations') }}</span>
                    </div>
                    <h1 class="text-3xl sm:text-5xl font-semibold text-[#1d1d1f] tracking-[-0.06em]">
                        {{ __('Real Estate Companies & Developers') }}
                    </h1>
                    <p class="text-sm sm:text-base text-[#6e6e73] leading-relaxed">
                        {{ __('Discover leading Ethiopian real estate developers, certified agencies, and institutional asset managers delivering residential, commercial, and investment projects.') }}
                    </p>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <span class="px-3.5 py-1.5 rounded-full bg-[#dce8e2] text-[#315c50] text-xs font-bold">
                        {{ __('Showing :count organizations', ['count' => $companies->total()]) }}
                    </span>
                </div>
            </div>

            <!-- Filter Controls Bar -->
            <form method="GET" action="{{ route('companies.index') }}" class="ere-panel p-5 sm:p-6 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div>
                        <label for="search" class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Search Company') }}</label>
                        <input type="text" id="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Trade name, legal entity, city...') }}" class="ere-input text-xs sm:text-sm" />
                    </div>

                    <div>
                        <label for="type" class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Organization Type') }}</label>
                        <select id="type" name="type" class="ere-input text-xs sm:text-sm">
                            <option value="">{{ __('All Organization Types') }}</option>
                            @foreach($companyTypes as $val => $label)
                                <option value="{{ $val }}" @selected($filters['type'] === $val)>{{ __($label) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="sort" class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Sort By') }}</label>
                        <select id="sort" name="sort" class="ere-input text-xs sm:text-sm">
                            <option value="featured" @selected($filters['sort'] === 'featured')>{{ __('Featured & Verified') }}</option>
                            <option value="name" @selected($filters['sort'] === 'name')>{{ __('Alphabetical (A–Z)') }}</option>
                            <option value="listings" @selected($filters['sort'] === 'listings')>{{ __('Most Published Listings') }}</option>
                            <option value="agents" @selected($filters['sort'] === 'agents')>{{ __('Most Licensed Agents') }}</option>
                            <option value="newest" @selected($filters['sort'] === 'newest')>{{ __('Recently Joined') }}</option>
                        </select>
                    </div>

                    <div class="flex flex-col justify-end gap-2">
                        <label class="inline-flex items-center gap-2 cursor-pointer pb-1">
                            <input type="checkbox" name="verified_only" value="1" @checked($filters['verified_only']) class="rounded accent-[#315c50]" />
                            <span class="text-xs font-medium text-[#1d1d1f]">{{ __('Only Platform Verified') }}</span>
                        </label>

                        <div class="flex items-center gap-2">
                            <button type="submit" class="btn small flex-1 justify-center">{{ __('Apply Filters') }}</button>
                            @if($filters['search'] || $filters['type'] || $filters['verified_only'])
                                <a href="{{ route('companies.index') }}" class="btn ghost small px-3" title="{{ __('Reset filters') }}">✕</a>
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
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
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
            <div class="rounded-ere-lg bg-slate-50 border border-slate-200 p-6 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                <div class="space-y-1 max-w-3xl">
                    <div class="flex items-center gap-2 text-xs font-bold text-slate-800 uppercase tracking-wider">
                        <span>📋</span>
                        <span>{{ __('Corporate Verification & Due Diligence') }}</span>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        {{ __('Companies listed with the Verified badge have undergone rigorous business license, TIN, commercial registration, and escrow account verification. Ensure contracts and transactions are executed with certified entities.') }}
                    </p>
                </div>
                <div class="shrink-0">
                    <a href="{{ route('home') }}" class="text-xs font-semibold text-slate-800 hover:text-amber-700 underline transition">
                        {{ __('Corporate verification standards →') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

