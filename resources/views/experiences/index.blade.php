@extends('layouts.app')

@section('content')
<div class="bg-[#f5f5f7] min-h-screen py-10">
    <div class="wrap space-y-8">
        
        <!-- Header Banner -->
        <div class="ere-panel p-6 sm:p-10 flex flex-col md:flex-row md:items-end justify-between gap-6">
            <div class="max-w-3xl space-y-3">
                <span class="eyebrow">
                    {{ __('Authentic Ethiopian Experiences & Tours') }}
                </span>
                <h1 class="text-3xl sm:text-5xl font-semibold tracking-[-0.06em] text-[#1d1d1f]">
                    {{ __('Cultural Experiences & Tours.') }}
                </h1>
                <p class="text-[#6e6e73] text-sm sm:text-base leading-relaxed">
                    {{ __('Book curated coffee ceremonies, historic walking tours, culinary journeys, and guided nature treks hosted by verified local guides and hosts across Ethiopia.') }}
                </p>
            </div>
            <div class="shrink-0">
                <a href="{{ route('host.experiences.create') }}" class="btn">
                    + {{ __('Host an Experience') }} ↗
                </a>
            </div>
        </div>

        <!-- Filter & Search Controls -->
        <div class="ere-panel p-6">
            <form action="{{ route('experiences.index') }}" method="GET" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Search Experiences') }}</label>
                        <input
                            type="text"
                            name="q"
                            value="{{ $searchQuery }}"
                            placeholder="{{ __('e.g. Traditional Coffee Ceremony, Entoto Hike...') }}"
                            class="ere-input text-xs"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Category') }}</label>
                        <select name="category" class="ere-input text-xs">
                            <option value="">{{ __('All Categories') }}</option>
                            <option value="cultural_heritage" {{ $selectedCategory === 'cultural_heritage' ? 'selected' : '' }}>{{ __('Cultural Heritage') }}</option>
                            <option value="coffee_ceremony" {{ $selectedCategory === 'coffee_ceremony' ? 'selected' : '' }}>{{ __('Coffee Ceremony') }}</option>
                            <option value="historical_tour" {{ $selectedCategory === 'historical_tour' ? 'selected' : '' }}>{{ __('Historical Tour') }}</option>
                            <option value="culinary_tour" {{ $selectedCategory === 'culinary_tour' ? 'selected' : '' }}>{{ __('Culinary & Food Tour') }}</option>
                            <option value="nature_trek" {{ $selectedCategory === 'nature_trek' ? 'selected' : '' }}>{{ __('Nature Trek & Hiking') }}</option>
                            <option value="city_walk" {{ $selectedCategory === 'city_walk' ? 'selected' : '' }}>{{ __('City Walk & Architecture') }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('City / Region') }}</label>
                        <input
                            type="text"
                            name="city"
                            value="{{ $selectedCity }}"
                            placeholder="{{ __('e.g. Addis Ababa, Lalibela, Hawassa') }}"
                            class="ere-input text-xs"
                        />
                    </div>

                    <div class="flex items-end gap-2">
                        <button type="submit" class="btn small flex-1 justify-center">
                            {{ __('Filter Results') }}
                        </button>
                        <a href="{{ route('experiences.index') }}" class="btn ghost small">
                            {{ __('Reset') }}
                        </a>
                    </div>
                </div>
            </form>
        </div>

        <!-- Experiences Grid -->
        @if($experiences->isEmpty())
            <div class="ere-panel p-12 text-center space-y-4 border-dashed">
                <div class="text-4xl">☕</div>
                <h3 class="text-lg font-bold text-[#1d1d1f]">{{ __('No published experiences found') }}</h3>
                <p class="text-sm text-[#6e6e73] max-w-md mx-auto">
                    {{ __('There are currently no published tourism experiences matching your search criteria. Check back soon or broaden your search parameters.') }}
                </p>
                <div class="pt-2">
                    <a href="{{ route('host.experiences.create') }}" class="btn small">
                        + {{ __('Become a Host & Create an Experience') }}
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($experiences as $exp)
                    <article class="ere-panel overflow-hidden hover:-translate-y-1 hover:shadow-xl transition flex flex-col justify-between group">
                        <div>
                            <div class="h-48 bg-[#f5f5f7] relative overflow-hidden">
                                @if($exp->featured_image_path)
                                    <img src="{{ $exp->featured_image_path }}" alt="{{ $exp->getLocalizedTitle() }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-500" />
                                @else
                                    <div class="w-full h-full flex items-center justify-center bg-[#dce8e2] text-[#315c50] text-4xl font-bold">
                                        @if($exp->category === 'coffee_ceremony') ☕
                                        @elseif($exp->category === 'nature_trek') 🥾
                                        @elseif($exp->category === 'culinary_tour') 🍲
                                        @elseif($exp->category === 'historical_tour') 🏛️
                                        @else 🌍
                                        @endif
                                    </div>
                                @endif
                                <span class="absolute top-3 left-3 px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-white/95 text-[#1d1d1f] shadow-xs">
                                    {{ str_replace('_', ' ', $exp->category) }}
                                </span>
                            </div>

                            <div class="p-5 space-y-3">
                                <div class="flex items-center justify-between text-xs text-[#6e6e73]">
                                    <span class="inline-flex items-center gap-1 font-medium text-[#1d1d1f]">
                                        <span>⌖</span>
                                        <span>{{ $exp->city }}{{ $exp->subcity ? ', ' . $exp->subcity : '' }}</span>
                                    </span>
                                    <span class="inline-flex items-center gap-1 font-semibold text-[#315c50]">
                                        <span>★</span>
                                        <span>{{ number_format((float) $exp->average_rating, 1) }}</span>
                                        <span class="text-[#6e6e73]">({{ $exp->review_count }})</span>
                                    </span>
                                </div>

                                <h3 class="text-base font-bold text-[#1d1d1f] group-hover:text-[#315c50] transition line-clamp-1">
                                    <a href="{{ route('experiences.show', $exp->slug) }}">
                                        {{ $exp->getLocalizedTitle() }}
                                    </a>
                                </h3>

                                <p class="text-xs text-[#6e6e73] line-clamp-2 leading-relaxed">
                                    {{ $exp->getLocalizedDescription() }}
                                </p>

                                <div class="flex items-center gap-3 text-[11px] text-[#6e6e73] pt-1">
                                    <span title="{{ __('Duration') }}">⏱️ {{ $exp->duration_hours }}h</span>
                                    <span title="{{ __('Max Capacity') }}">👥 Max {{ $exp->max_participants_per_slot }}</span>
                                    @if(!empty($exp->languages_offered))
                                        <span title="{{ __('Languages') }}">🗣️ {{ strtoupper(implode(', ', (array) $exp->languages_offered)) }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="p-4 bg-[#f5f5f7] border-t border-[#e7e7ea] flex items-center justify-between gap-2">
                            <div>
                                <span class="text-[10px] text-[#6e6e73] uppercase font-bold tracking-wider block">{{ __('Price from') }}</span>
                                <span class="text-base font-bold text-[#1d1d1f] font-mono">
                                    {{ number_format((float) $exp->price_per_person_etb, 2) }} ETB
                                </span>
                                <span class="text-[10px] text-[#6e6e73]">/ {{ __('person') }}</span>
                            </div>

                            <a href="{{ route('experiences.show', $exp->slug) }}" class="btn small">
                                {{ __('View Slots') }} ↗
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="pt-4">
                {{ $experiences->links() }}
            </div>
        @endif

    </div>
</div>
@endsection

