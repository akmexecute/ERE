@extends('layouts.app')

@section('content')
<section class="haven-page-hero">
    <div class="wrap flex flex-col md:flex-row md:items-end justify-between gap-6">
        <div class="max-w-3xl space-y-3 haven-fade">
            <nav class="haven-breadcrumb mb-1">
                <a href="{{ url('/') }}">Home</a>
                <span>/</span>
                <span class="text-[var(--ink)] font-semibold">{{ __('Professionals') }}</span>
            </nav>
            <span class="haven-pill">
                {{ __('Verified Real Estate Professionals & Specialists') }}
            </span>
            <h1 class="text-3xl sm:text-5xl font-extrabold tracking-[-0.04em] text-[var(--ink)]">
                {{ __('Professional Services Marketplace') }}
            </h1>
            <p class="text-[var(--muted)] text-sm sm:text-base leading-relaxed">
                {{ __('Connect with licensed property valuers, real estate attorneys, structural engineers, land surveyors, inspectors, architects, and media specialists across Ethiopia.') }}
            </p>
        </div>
        <div class="shrink-0">
            <a href="{{ route('professionals.register') }}" class="btn btn-primary">
                + {{ __('Register as a Specialist') }} ↗
            </a>
        </div>
    </div>
</section>

<div class="bg-[var(--bg)] min-h-screen py-10">
    <div class="wrap space-y-8">
        <!-- Filter Bar -->
        <div class="haven-card haven-reveal p-6">
            <form action="{{ route('professionals.index') }}" method="GET" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Search by Name') }}</label>
                        <input
                            type="text"
                            name="q"
                            value="{{ $searchQuery }}"
                            placeholder="{{ __('e.g. Dawit, Bethlehem, Abebe...') }}"
                            class="haven-input text-xs"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Specialist Category') }}</label>
                        <select name="profession" class="haven-select text-xs">
                            <option value="">{{ __('All Professional Categories') }}</option>
                            <option value="licensed_valuer" {{ $selectedProfession === 'licensed_valuer' ? 'selected' : '' }}>{{ __('Licensed Real Estate Valuer') }}</option>
                            <option value="real_estate_lawyer" {{ $selectedProfession === 'real_estate_lawyer' ? 'selected' : '' }}>{{ __('Real Estate Lawyer') }}</option>
                            <option value="land_surveyor" {{ $selectedProfession === 'land_surveyor' ? 'selected' : '' }}>{{ __('Land Surveyor') }}</option>
                            <option value="structural_engineer" {{ $selectedProfession === 'structural_engineer' ? 'selected' : '' }}>{{ __('Structural Engineer') }}</option>
                            <option value="property_inspector" {{ $selectedProfession === 'property_inspector' ? 'selected' : '' }}>{{ __('Property Inspector') }}</option>
                            <option value="architect" {{ $selectedProfession === 'architect' ? 'selected' : '' }}>{{ __('Architect') }}</option>
                            <option value="photographer" {{ $selectedProfession === 'photographer' ? 'selected' : '' }}>{{ __('Professional Photographer') }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Primary City') }}</label>
                        <input
                            type="text"
                            name="city"
                            value="{{ $selectedCity }}"
                            placeholder="{{ __('e.g. Addis Ababa, Hawassa') }}"
                            class="haven-input text-xs"
                        />
                    </div>

                    <div class="flex flex-wrap items-end gap-3">
                        <label class="inline-flex items-center gap-2 cursor-pointer pb-2 text-xs font-semibold text-[var(--ink)]">
                            <input type="checkbox" name="verified_only" value="1" {{ $verifiedOnly ? 'checked' : '' }} class="rounded accent-[var(--accent)] h-4 w-4" />
                            <span>{{ __('Verified Licences Only') }}</span>
                        </label>

                        <button type="submit" class="btn btn-primary small flex-1 justify-center">
                            {{ __('Filter') }}
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Professionals Grid -->
        @if($professionals->isEmpty())
            <div class="haven-card haven-reveal p-12 text-center space-y-4 border-dashed">
                <div class="w-12 h-12 rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] flex items-center justify-center mx-auto">
                    <x-ere.icon name="clipboard-list" />
                </div>
                <h3 class="text-lg font-bold text-[var(--ink)]">{{ __('No professionals found') }}</h3>
                <p class="text-sm text-[var(--muted)] max-w-md mx-auto">
                    {{ __('No registered professionals match your filter criteria. Browse all professions or register as a certified professional.') }}
                </p>
                <div class="pt-2">
                    <a href="{{ route('professionals.register') }}" class="btn btn-primary small">
                        + {{ __('Register as a Verified Specialist') }}
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 haven-stagger">
                @foreach($professionals as $prof)
                    <article class="haven-card haven-card-hover overflow-hidden flex flex-col justify-between group">
                        <div class="p-6 space-y-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="h-12 w-12 rounded-[14px] bg-[var(--accent-soft)] text-[var(--accent)] font-bold flex items-center justify-center text-lg shrink-0">
                                        {{ substr($prof->user->name ?? 'P', 0, 1) }}
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-bold text-[var(--ink)] group-hover:text-[var(--accent)] transition">
                                            <a href="{{ route('professionals.show', $prof->professional_code) }}">
                                                {{ $prof->user->name ?? __('Certified Specialist') }}
                                            </a>
                                        </h3>
                                        <span class="text-xs font-semibold text-[var(--accent)] block">
                                            {{ $prof->getProfessionLabel() }}
                                        </span>
                                    </div>
                                </div>

                                @if($prof->isLicenseVerified())
                                    <span class="haven-pill inline-flex items-center gap-1 text-[10px] py-0.5 px-2.5 shrink-0" title="{{ __('Licence verified by platform verification officer') }}">
                                        <x-ere.icon name="check" />
                                        <span>{{ __('Verified') }}</span>
                                    </span>
                                @else
                                    <span class="haven-pill-neutral text-[10px] py-0.5 px-2.5 shrink-0">
                                        {{ __('Registered') }}
                                    </span>
                                @endif
                            </div>

                            <div class="grid grid-cols-2 gap-2 text-[11px] text-[var(--muted)] pt-3 border-t border-[var(--line)]">
                                <div>
                                    <span class="block">{{ __('Location') }}</span>
                                    <span class="font-semibold text-[var(--ink)] inline-flex items-center gap-1"><x-ere.icon name="map-pin" /> {{ $prof->primary_city }}</span>
                                </div>
                                <div>
                                    <span class="block">{{ __('Turnaround') }}</span>
                                    <span class="font-semibold text-[var(--ink)] inline-flex items-center gap-1"><x-ere.icon name="clock" /> ~{{ $prof->estimated_turnaround_days }} {{ __('days') }}</span>
                                </div>
                                <div>
                                    <span class="block">{{ __('Client Rating') }}</span>
                                    <span class="font-semibold text-[var(--accent)] inline-flex items-center gap-1"><x-ere.icon name="star" :filled="true" /> {{ number_format((float) $prof->average_rating, 1) }}</span>
                                </div>
                                <div>
                                    <span class="block">{{ __('Completed Jobs') }}</span>
                                    <span class="font-mono text-[var(--ink)]">{{ $prof->completed_jobs_count }}</span>
                                </div>
                            </div>

                            @if($prof->getLocalizedBio())
                                <p class="text-xs text-[var(--muted)] line-clamp-2 leading-relaxed">
                                    {{ $prof->getLocalizedBio() }}
                                </p>
                            @endif
                        </div>

                        <div class="p-4 bg-[var(--surface-2)] border-t border-[var(--line)] flex items-center justify-between gap-2">
                            <div>
                                <span class="text-[10px] text-[var(--muted)] uppercase font-bold tracking-wider block">{{ __('Starting from') }}</span>
                                <span class="text-base font-extrabold text-[var(--ink)] font-mono">
                                    {{ number_format((float) $prof->starting_fee_etb, 2) }} ETB
                                </span>
                            </div>

                            <a href="{{ route('professionals.show', $prof->professional_code) }}" class="btn btn-primary small">
                                {{ __('Request Service') }} ↗
                            </a>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="pt-4">
                {{ $professionals->links() }}
            </div>
        @endif

    </div>
</div>
@endsection

