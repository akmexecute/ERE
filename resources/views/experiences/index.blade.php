@extends('layouts.app')

@section('content')
<section class="haven-page-hero">
    <div class="wrap flex flex-col md:flex-row md:items-end justify-between gap-6">
        <div class="max-w-3xl space-y-3 haven-fade">
            <nav class="haven-breadcrumb mb-1">
                <a href="{{ url('/') }}">Home</a>
                <span>/</span>
                <span class="text-[var(--ink)] font-semibold">{{ __('Experiences') }}</span>
            </nav>
            <span class="haven-pill">
                <span class="w-1.5 h-1.5 rounded-full bg-[var(--accent)]"></span>
                {{ __('app.experiences.title') }}
            </span>
            <h1 class="text-3xl sm:text-5xl font-extrabold tracking-[-0.04em] text-[var(--ink)]">
                {{ __('Cultural Experiences & Tours.') }}
            </h1>
            <p class="text-[var(--muted)] text-sm sm:text-base leading-relaxed">
                {{ __('Book curated coffee ceremonies, historic walking tours, culinary journeys, and guided nature treks hosted by verified local guides and hosts across Ethiopia.') }}
            </p>
        </div>
        <div class="shrink-0">
            <a href="{{ route('host.experiences.create') }}" class="btn btn-primary">
                + {{ __('Host an Experience') }} ↗
            </a>
        </div>
    </div>
</section>

<div class="bg-[var(--bg)] min-h-screen py-10">
    <div class="wrap space-y-8">

        <!-- Filter & Search Controls -->
        <div class="haven-card haven-reveal p-6">
            <form action="{{ route('experiences.index') }}" method="GET" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Search Experiences') }}</label>
                        <input
                            type="text"
                            name="q"
                            value="{{ $searchQuery }}"
                            placeholder="{{ __('e.g. Traditional Coffee Ceremony, Entoto Hike...') }}"
                            class="haven-input text-xs"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Category') }}</label>
                        <select name="category" class="haven-select text-xs">
                            <option value="">{{ __('All Categories') }}</option>
                            <option value="cultural_heritage" {{ $selectedCategory === 'cultural_heritage' ? 'selected' : '' }}>{{ __('app.experiences.categories.cultural_heritage') }}</option>
                            <option value="coffee_ceremony" {{ $selectedCategory === 'coffee_ceremony' ? 'selected' : '' }}>{{ __('app.experiences.categories.coffee_ceremony') }}</option>
                            <option value="historical_tour" {{ $selectedCategory === 'historical_tour' ? 'selected' : '' }}>{{ __('app.experiences.categories.historical_tour') }}</option>
                            <option value="culinary_tour" {{ $selectedCategory === 'culinary_tour' ? 'selected' : '' }}>{{ __('app.experiences.categories.culinary_tour') }}</option>
                            <option value="nature_trek" {{ $selectedCategory === 'nature_trek' ? 'selected' : '' }}>{{ __('app.experiences.categories.nature_trek') }}</option>
                            <option value="city_walk" {{ $selectedCategory === 'city_walk' ? 'selected' : '' }}>{{ __('app.experiences.categories.city_walk') }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('City / Region') }}</label>
                        <input
                            type="text"
                            name="city"
                            value="{{ $selectedCity }}"
                            placeholder="{{ __('e.g. Addis Ababa, Lalibela, Hawassa') }}"
                            class="haven-input text-xs"
                        />
                    </div>

                    <div class="flex items-end gap-2">
                        <button type="submit" class="btn btn-primary small flex-1 justify-center">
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
            <div class="haven-card haven-reveal p-12 text-center space-y-4 border-dashed">
                <div class="w-12 h-12 rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] flex items-center justify-center mx-auto">
                    <x-ere.icon name="coffee" />
                </div>
                <h3 class="text-lg font-bold text-[var(--ink)]">{{ __('No published experiences found') }}</h3>
                <p class="text-sm text-[var(--muted)] max-w-md mx-auto">
                    {{ __('There are currently no published tourism experiences matching your search criteria. Check back soon or broaden your search parameters.') }}
                </p>
                <div class="pt-2">
                    <a href="{{ route('host.experiences.create') }}" class="btn btn-primary small">
                        + {{ __('Become a Host & Create an Experience') }}
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 haven-stagger">
                @foreach($experiences as $exp)
                    <article class="haven-card haven-card-hover overflow-hidden flex flex-col justify-between group">
                        <div>
                            <div class="h-52 bg-[var(--surface-2)] relative overflow-hidden">
                                @if($exp->featured_image_path)
                                    <img src="{{ $exp->featured_image_path }}" alt="{{ $exp->getLocalizedTitle() }}" class="w-full h-full object-cover group-hover:scale-105 transition duration-500" />
                                @else
                                    <div class="relative flex h-full w-full items-center justify-center overflow-hidden bg-gradient-to-br from-[var(--accent-soft)] via-[var(--surface)] to-[var(--surface-2)]">
                                        <span aria-hidden="true" class="absolute -right-8 -top-12 h-40 w-40 rounded-full border-[24px] border-[var(--surface)]/60"></span>
                                        <span aria-hidden="true" class="absolute -bottom-20 -left-12 h-48 w-48 rounded-full border border-[var(--line)]"></span>
                                        <div class="relative flex items-center justify-center">
                                            <span aria-hidden="true" class="flex h-16 w-16 items-center justify-center rounded-2xl border border-[var(--line)] bg-[var(--surface)] text-[var(--accent)] shadow-sm">
                                                @if($exp->category === 'coffee_ceremony') <x-ere.icon name="coffee" />
                                                @elseif($exp->category === 'nature_trek') <x-ere.icon name="footprints" />
                                                @elseif($exp->category === 'culinary_tour') <x-ere.icon name="utensils" />
                                                @elseif($exp->category === 'historical_tour') <x-ere.icon name="landmark" />
                                                @elseif($exp->category === 'city_walk') <x-ere.icon name="building-2" />
                                                @else <x-ere.icon name="globe" />
                                                @endif
                                            </span>
                                        </div>
                                    </div>
                                @endif
                                <span class="absolute top-3.5 left-3.5 px-3 py-1 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[var(--surface)]/95 text-[var(--ink)] border border-[var(--line)] shadow-xs">
                                    {{ __('app.experiences.categories.' . $exp->category) }}
                                </span>
                            </div>

                            <div class="p-5 space-y-3">
                                <div class="flex items-center justify-between text-xs text-[var(--muted)]">
                                    <span class="inline-flex items-center gap-1 font-medium text-[var(--ink)]">
                                        <x-ere.icon name="map-pin" class="text-[var(--accent)]" />
                                        <span>{{ $exp->city }}{{ $exp->subcity ? ', ' . $exp->subcity : '' }}</span>
                                    </span>
                                    @if((int) $exp->review_count > 0)
                                        <span class="inline-flex items-center gap-1 font-semibold text-[var(--accent)]">
                                            <x-ere.icon name="star" :filled="true" />
                                            <span>{{ number_format((float) $exp->average_rating, 1) }}</span>
                                            <span class="text-[var(--muted)]">({{ $exp->review_count }})</span>
                                        </span>
                                    @endif
                                </div>

                                <h3 class="text-base font-bold text-[var(--ink)] group-hover:text-[var(--accent)] transition line-clamp-1">
                                    <a href="{{ route('experiences.show', $exp->slug) }}">
                                        {{ $exp->getLocalizedTitle() }}
                                    </a>
                                </h3>

                                <p class="text-xs text-[var(--muted)] line-clamp-2 leading-relaxed">
                                    {{ $exp->getLocalizedDescription() }}
                                </p>

                                <div class="flex items-center gap-3 text-[11px] text-[var(--muted)] pt-1">
                                    <span class="inline-flex items-center gap-1" title="{{ __('Duration') }}"><x-ere.icon name="clock" /> {{ $exp->duration_hours }}h</span>
                                    <span class="inline-flex items-center gap-1" title="{{ __('Max Capacity') }}"><x-ere.icon name="users" /> Max {{ $exp->max_participants_per_slot }}</span>
                                    @if(!empty($exp->languages_offered))
                                        <span class="inline-flex items-center gap-1" title="{{ __('Languages') }}"><x-ere.icon name="languages" /> {{ strtoupper(implode(', ', (array) $exp->languages_offered)) }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="p-4 bg-[var(--surface-2)] border-t border-[var(--line)] flex items-center justify-between gap-2">
                            <div>
                                <span class="text-[10px] text-[var(--muted)] uppercase font-bold tracking-wider block">{{ __('Price from') }}</span>
                                <span class="text-base font-extrabold text-[var(--ink)] font-mono">
                                    {{ number_format((float) $exp->price_per_person_etb, 2) }} ETB
                                </span>
                                <span class="text-[10px] text-[var(--muted)]">/ {{ __('person') }}</span>
                            </div>

                            <a href="{{ route('experiences.show', $exp->slug) }}" class="btn btn-primary small">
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

