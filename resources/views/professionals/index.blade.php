@extends('layouts.app')

@section('content')
<div class="bg-[#f5f5f7] min-h-screen py-10">
    <div class="wrap space-y-8">

        <!-- Header -->
        <div class="ere-panel p-6 sm:p-10 flex flex-col md:flex-row md:items-end justify-between gap-6">
            <div class="max-w-3xl space-y-3">
                <span class="eyebrow">
                    {{ __('Verified Real Estate Professionals & Specialists') }}
                </span>
                <h1 class="text-3xl sm:text-5xl font-semibold tracking-[-0.06em] text-[#1d1d1f]">
                    {{ __('Professional Services Marketplace') }}
                </h1>
                <p class="text-[#6e6e73] text-sm sm:text-base leading-relaxed">
                    {{ __('Connect with licensed property valuers, real estate attorneys, structural engineers, land surveyors, inspectors, architects, and media specialists across Ethiopia.') }}
                </p>
            </div>
            <div class="shrink-0">
                <a href="{{ route('professionals.register') }}" class="btn">
                    + {{ __('Register as a Specialist') }} ↗
                </a>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="ere-panel p-6">
            <form action="{{ route('professionals.index') }}" method="GET" class="space-y-4">
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Search by Name') }}</label>
                        <input
                            type="text"
                            name="q"
                            value="{{ $searchQuery }}"
                            placeholder="{{ __('e.g. Dawit, Bethlehem, Abebe...') }}"
                            class="ere-input text-xs"
                        />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Specialist Category') }}</label>
                        <select name="profession" class="ere-input text-xs">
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
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Primary City') }}</label>
                        <input
                            type="text"
                            name="city"
                            value="{{ $selectedCity }}"
                            placeholder="{{ __('e.g. Addis Ababa, Hawassa') }}"
                            class="ere-input text-xs"
                        />
                    </div>

                    <div class="flex flex-wrap items-end gap-3">
                        <label class="inline-flex items-center gap-2 cursor-pointer pb-2 text-xs font-semibold text-[#1d1d1f]">
                            <input type="checkbox" name="verified_only" value="1" {{ $verifiedOnly ? 'checked' : '' }} class="rounded accent-[#315c50] h-4 w-4" />
                            <span>{{ __('Verified Licences Only') }}</span>
                        </label>

                        <button type="submit" class="btn small flex-1">
                            {{ __('Filter') }}
                        </button>
                    </div>
                </div>
            </form>
        </div>

        <!-- Professionals Grid -->
        @if($professionals->isEmpty())
            <div class="ere-panel p-12 text-center space-y-4 border-dashed">
                <div class="text-4xl">📋</div>
                <h3 class="text-lg font-bold text-[#1d1d1f]">{{ __('No professionals found') }}</h3>
                <p class="text-sm text-[#6e6e73] max-w-md mx-auto">
                    {{ __('No registered professionals match your filter criteria. Browse all professions or register as a certified professional.') }}
                </p>
                <div class="pt-2">
                    <a href="{{ route('professionals.register') }}" class="btn small">
                        + {{ __('Register as a Verified Specialist') }}
                    </a>
                </div>
            </div>
        @else
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach($professionals as $prof)
                    <article class="ere-panel overflow-hidden hover:-translate-y-1 hover:shadow-xl transition flex flex-col justify-between group">
                        <div class="p-6 space-y-4">
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-3">
                                    <div class="h-12 w-12 rounded-[14px] bg-[#dce8e2] text-[#315c50] font-bold flex items-center justify-center text-lg shrink-0">
                                        {{ substr($prof->user->name ?? 'P', 0, 1) }}
                                    </div>
                                    <div>
                                        <h3 class="text-sm font-bold text-[#1d1d1f] group-hover:text-[#315c50] transition">
                                            <a href="{{ route('professionals.show', $prof->professional_code) }}">
                                                {{ $prof->user->name ?? __('Certified Specialist') }}
                                            </a>
                                        </h3>
                                        <span class="text-xs font-semibold text-[#315c50] block">
                                            {{ $prof->getProfessionLabel() }}
                                        </span>
                                    </div>
                                </div>

                                @if($prof->isLicenseVerified())
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#dce8e2] text-[#315c50] inline-flex items-center gap-1 shrink-0" title="{{ __('Licence verified by platform verification officer') }}">
                                        <span>✓</span>
                                        <span>{{ __('Verified') }}</span>
                                    </span>
                                @else
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold bg-[#f5f5f7] text-[#6e6e73] border border-[#e7e7ea] shrink-0">
                                        {{ __('Registered') }}
                                    </span>
                                @endif
                            </div>

                            <div class="grid grid-cols-2 gap-2 text-[11px] text-[#6e6e73] pt-3 border-t border-[#e7e7ea]">
                                <div>
                                    <span class="block">{{ __('Location') }}</span>
                                    <span class="font-semibold text-[#1d1d1f]">⌖ {{ $prof->primary_city }}</span>
                                </div>
                                <div>
                                    <span class="block">{{ __('Turnaround') }}</span>
                                    <span class="font-semibold text-[#1d1d1f]">⏱️ ~{{ $prof->estimated_turnaround_days }} {{ __('days') }}</span>
                                </div>
                                <div>
                                    <span class="block">{{ __('Client Rating') }}</span>
                                    <span class="font-semibold text-[#315c50]">★ {{ number_format((float) $prof->average_rating, 1) }}</span>
                                </div>
                                <div>
                                    <span class="block">{{ __('Completed Jobs') }}</span>
                                    <span class="font-mono text-[#1d1d1f]">{{ $prof->completed_jobs_count }}</span>
                                </div>
                            </div>

                            @if($prof->bio_en)
                                <p class="text-xs text-[#6e6e73] line-clamp-2 leading-relaxed">
                                    {{ $prof->bio_en }}
                                </p>
                            @endif
                        </div>

                        <div class="p-4 bg-[#f5f5f7] border-t border-[#e7e7ea] flex items-center justify-between gap-2">
                            <div>
                                <span class="text-[10px] text-[#6e6e73] uppercase font-bold tracking-wider block">{{ __('Starting from') }}</span>
                                <span class="text-base font-bold text-[#1d1d1f] font-mono">
                                    {{ number_format((float) $prof->starting_fee_etb, 2) }} ETB
                                </span>
                            </div>

                            <a href="{{ route('professionals.show', $prof->professional_code) }}" class="btn small">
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

