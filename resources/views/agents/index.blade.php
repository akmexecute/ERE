<x-app-layout>
    <x-slot name="title">{{ __('Licensed Real Estate Agents & Brokers | ERE Marketplace') }}</x-slot>

    <div class="bg-ere-canvas min-h-screen py-8 lg:py-12">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
            <!-- Breadcrumbs -->
            <x-ere.breadcrumb :items="[
                ['label' => __('Home'), 'url' => route('home')],
                ['label' => __('Licensed Agents'), 'url' => null],
            ]" />

            <!-- Page Header -->
            <div class="ere-panel p-6 sm:p-10 flex flex-col md:flex-row md:items-end justify-between gap-6">
                <div class="space-y-2 max-w-2xl">
                    <div class="eyebrow inline-flex items-center gap-2">
                        <span>🏛️</span>
                        <span>{{ __('Regulated under Ethiopian Proclamation No. 1357/2024') }}</span>
                    </div>
                    <h1 class="text-3xl sm:text-5xl font-semibold text-[#1d1d1f] tracking-[-0.06em]">
                        {{ __('Find Licensed Real Estate Agents') }}
                    </h1>
                    <p class="text-sm sm:text-base text-[#6e6e73] leading-relaxed">
                        {{ __('Connect with verified, government-licensed real estate agents and professional brokers across Addis Ababa and regional commercial centers.') }}
                    </p>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <span class="px-3.5 py-1.5 rounded-full bg-[#dce8e2] text-[#315c50] text-xs font-bold">
                        {{ __('Showing :count certified professionals', ['count' => $agents->total()]) }}
                    </span>
                </div>
            </div>

            <!-- Filter Controls Bar -->
            <form method="GET" action="{{ route('agents.index') }}" class="ere-panel p-5 sm:p-6 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div>
                        <label for="search" class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Search Agent or Code') }}</label>
                        <input type="text" id="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Name, AGT-ETH-..., or Reg. No') }}" class="ere-input text-xs sm:text-sm" />
                    </div>

                    <div>
                        <label for="specialization" class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Specialization') }}</label>
                        <select id="specialization" name="specialization" class="ere-input text-xs sm:text-sm">
                            <option value="">{{ __('All Specializations') }}</option>
                            @foreach($specializations as $val => $label)
                                <option value="{{ $val }}" @selected($filters['specialization'] === $val)>{{ __($label) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="sort" class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Sort By') }}</label>
                        <select id="sort" name="sort" class="ere-input text-xs sm:text-sm">
                            <option value="rating" @selected($filters['sort'] === 'rating')>{{ __('Highest Client Rating') }}</option>
                            <option value="experience" @selected($filters['sort'] === 'experience')>{{ __('Years of Experience') }}</option>
                            <option value="listings" @selected($filters['sort'] === 'listings')>{{ __('Most Active Listings') }}</option>
                            <option value="deals" @selected($filters['sort'] === 'deals')>{{ __('Most Closed Deals') }}</option>
                            <option value="newest" @selected($filters['sort'] === 'newest')>{{ __('Recently Joined') }}</option>
                        </select>
                    </div>

                    <div class="flex flex-col justify-end gap-2">
                        <label class="inline-flex items-center gap-2 cursor-pointer pb-1">
                            <input type="checkbox" name="verified_only" value="1" @checked($filters['verified_only']) class="rounded accent-[#315c50]" />
                            <span class="text-xs font-medium text-[#1d1d1f]">{{ __('Only Procl. 1357 Verified') }}</span>
                        </label>

                        <div class="flex items-center gap-2">
                            <button type="submit" class="btn small flex-1 justify-center">{{ __('Apply Filters') }}</button>
                            @if($filters['search'] || $filters['specialization'] || $filters['verified_only'])
                                <a href="{{ route('agents.index') }}" class="btn ghost small px-3" title="{{ __('Reset filters') }}">✕</a>
                            @endif
                        </div>
                    </div>
                </div>
            </form>

            <!-- Agent Grid or Empty State -->
            @if($agents->isEmpty())
                <x-ere.empty-state
                    title="No Licensed Agents Found"
                    description="We couldn't find any real estate professionals matching your criteria. Try adjusting your search term or filters."
                    action-text="Reset All Filters"
                    :action-url="route('agents.index')"
                />
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6">
                    @foreach($agents as $agent)
                        <x-ere.agent-card :agent="$agent" />
                    @endforeach
                </div>

                <!-- Pagination -->
                <div class="pt-4">
                    <x-ere.pagination :paginator="$agents" />
                </div>
            @endif

            <!-- Regulatory Advisory Footer Note -->
            <div class="rounded-ere-lg bg-slate-50 border border-slate-200 p-6 flex flex-col md:flex-row items-start md:items-center justify-between gap-4">
                <div class="space-y-1 max-w-3xl">
                    <div class="flex items-center gap-2 text-xs font-bold text-slate-800 uppercase tracking-wider">
                        <span>🛡️</span>
                        <span>{{ __('Consumer Protection & Licensing Notice') }}</span>
                    </div>
                    <p class="text-xs text-slate-600 leading-relaxed">
                        {{ __('Under Ethiopian Real Estate Proclamation No. 1357/2024, practicing real estate agents are required to hold government certification and maintain professional indemnity registration. Verified agents on ERE display verified badge metadata issued upon legal credential review.') }}
                    </p>
                </div>
                <div class="shrink-0">
                    <a href="{{ route('home') }}" class="text-xs font-semibold text-slate-800 hover:text-amber-700 underline transition">
                        {{ __('Learn about consumer protections →') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

