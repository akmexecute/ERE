<x-app-layout>
    <x-slot name="title">{{ __('Licensed Real Estate Agents & Brokers | ERE Marketplace') }}</x-slot>

    <div class="ere-detail-theme bg-[var(--bg)] min-h-screen pb-12 haven-fade">
        <!-- Dark Architectural Navy Hero Banner -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 space-y-4">
                <x-ere.breadcrumb :items="[
                    ['label' => __('Home'), 'url' => route('home')],
                    ['label' => __('Licensed Agents'), 'url' => null],
                ]" />

                <div class="flex flex-col md:flex-row md:items-end justify-between gap-6">
                    <div class="space-y-2 max-w-3xl">
                        <div class="haven-pill inline-flex items-center gap-2">
                            <x-ere.icon name="landmark" />
                            <span>{{ __('Regulated under Ethiopian Proclamation No. 1357/2024') }}</span>
                        </div>
                        <h1 class="text-3xl sm:text-5xl font-extrabold text-white tracking-tight font-display">
                            {{ __('Find Licensed Real Estate Agents') }}
                        </h1>
                        <p class="text-sm sm:text-base text-white/80 leading-relaxed">
                            {{ __('Connect with verified, government-licensed real estate agents and professional brokers across Addis Ababa and regional commercial centers.') }}
                        </p>
                    </div>

                    <div class="flex items-center gap-3 shrink-0">
                        <span class="haven-pill font-bold">
                            {{ __('Showing :count certified professionals', ['count' => $agents->total()]) }}
                        </span>
                    </div>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-8 space-y-8">

            <!-- Filter Controls Bar -->
            <form method="GET" action="{{ route('agents.index') }}" class="haven-card haven-reveal p-5 sm:p-6 space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
                    <div>
                        <label for="search" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Search Agent or Code') }}</label>
                        <input type="text" id="search" name="search" value="{{ $filters['search'] }}" placeholder="{{ __('Name, AGT-ETH-..., or Reg. No') }}" class="haven-input text-xs sm:text-sm" />
                    </div>

                    <div>
                        <label for="specialization" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Specialization') }}</label>
                        <select id="specialization" name="specialization" class="haven-select text-xs sm:text-sm">
                            <option value="">{{ __('All Specializations') }}</option>
                            @foreach($specializations as $val => $label)
                                <option value="{{ $val }}" @selected($filters['specialization'] === $val)>{{ __($label) }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="sort" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Sort By') }}</label>
                        <select id="sort" name="sort" class="haven-select text-xs sm:text-sm">
                            <option value="rating" @selected($filters['sort'] === 'rating')>{{ __('Highest Client Rating') }}</option>
                            <option value="experience" @selected($filters['sort'] === 'experience')>{{ __('Years of Experience') }}</option>
                            <option value="listings" @selected($filters['sort'] === 'listings')>{{ __('Most Active Listings') }}</option>
                            <option value="deals" @selected($filters['sort'] === 'deals')>{{ __('Most Closed Deals') }}</option>
                            <option value="newest" @selected($filters['sort'] === 'newest')>{{ __('Recently Joined') }}</option>
                        </select>
                    </div>

                    <div class="flex flex-col justify-end gap-2">
                        <label class="inline-flex items-center gap-2 cursor-pointer pb-1">
                            <input type="checkbox" name="verified_only" value="1" @checked($filters['verified_only']) class="rounded accent-[var(--accent)]" />
                            <span class="text-xs font-medium text-[var(--ink)]">{{ __('Only Procl. 1357 Verified') }}</span>
                        </label>

                        <div class="flex items-center gap-2">
                            <button type="submit" class="btn btn-primary small flex-1 justify-center">{{ __('Apply Filters') }}</button>
                            @if($filters['search'] || $filters['specialization'] || $filters['verified_only'])
                                <a href="{{ route('agents.index') }}" class="btn ghost small px-3 inline-flex items-center justify-center" title="{{ __('Reset filters') }}" aria-label="{{ __('Reset filters') }}">
                                    <x-ere.icon name="x" />
                                </a>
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
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-6 haven-stagger">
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
            <div class="haven-card-muted p-6 flex flex-col md:flex-row items-start md:items-center justify-between gap-4 haven-reveal">
                <div class="space-y-1 max-w-3xl">
                    <div class="flex items-center gap-2 text-xs font-bold text-[var(--ink)] uppercase tracking-wider">
                        <x-ere.icon name="shield-check" class="text-[var(--accent)]" />
                        <span>{{ __('Consumer Protection & Licensing Notice') }}</span>
                    </div>
                    <p class="text-xs text-[var(--muted)] leading-relaxed">
                        {{ __('Under Ethiopian Real Estate Proclamation No. 1357/2024, practicing real estate agents are required to hold government certification and maintain professional indemnity registration. Verified agents on ERE display verified badge metadata issued upon legal credential review.') }}
                    </p>
                </div>
                <div class="shrink-0">
                    <a href="{{ route('home') }}" class="text-xs font-semibold text-[var(--accent)] hover:underline transition">
                        {{ __('Learn about consumer protections →') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>

