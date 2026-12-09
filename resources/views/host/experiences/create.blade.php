@extends('layouts.app')

@section('content')
<div class="ere-dashboard-theme bg-[var(--bg)] min-h-screen pb-12 text-[var(--ink)]">
    <section class="haven-page-hero">
        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 flex flex-wrap items-end justify-between gap-3">
            <div class="space-y-1.5">
                <nav class="haven-breadcrumb mb-0">
                    <a href="{{ route('host.experiences.index') }}">{{ __('Experiences') }}</a>
                    <span>/</span>
                    <span class="font-semibold">{{ __('Create') }}</span>
                </nav>
                <h1 class="font-display text-3xl font-extrabold tracking-tight text-white">{{ __('Create Tourism Experience') }}</h1>
                <p class="text-xs sm:text-sm text-white/80">{{ __('Publish a cultural experience, historic tour, or coffee tasting for visitors.') }}</p>
            </div>
            <a href="{{ route('host.experiences.index') }}" class="btn haven-btn-press text-xs shrink-0">
                ← {{ __('Back to Manager') }}
            </a>
        </div>
    </section>

    <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-8 space-y-6">

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/40 text-rose-800 dark:text-rose-200 text-xs space-y-1">
                @foreach($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('host.experiences.store') }}" method="POST" class="haven-card haven-reveal p-6 sm:p-8 space-y-6">
            @csrf

            <!-- Basic Info -->
            <div class="space-y-4">
                <h2 class="text-sm font-semibold text-[var(--ink)] uppercase tracking-wider border-b border-[var(--line)] pb-2">
                    {{ __('1. Basic Experience Details') }}
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Category') }} *</label>
                        <select name="category" class="haven-select text-xs" required>
                            <option value="cultural_heritage">{{ __('Cultural Heritage') }}</option>
                            <option value="coffee_ceremony">{{ __('Coffee Ceremony') }}</option>
                            <option value="historical_tour">{{ __('Historical Tour') }}</option>
                            <option value="culinary_tour">{{ __('Culinary Tour') }}</option>
                            <option value="nature_trek">{{ __('Nature Trek') }}</option>
                            <option value="city_walk">{{ __('City Walk') }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('City') }} *</label>
                        <input type="text" name="city" placeholder="e.g. Addis Ababa" class="haven-input text-xs" required />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Duration (Hours)') }} *</label>
                        <input type="number" step="0.5" name="duration_hours" value="3.0" min="0.5" class="haven-input text-xs" required />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Max Guests / Slot') }} *</label>
                        <input type="number" name="max_participants_per_slot" value="10" min="1" class="haven-input text-xs" required />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Price / Person (ETB)') }} *</label>
                        <input type="number" step="0.01" name="price_per_person_etb" placeholder="e.g. 1500.00" class="haven-input text-xs" required />
                    </div>
                </div>
            </div>

            <!-- Multilingual Titles & Descriptions -->
            <div class="space-y-4 pt-4 border-t border-[var(--line)]">
                <h2 class="text-sm font-semibold text-[var(--ink)] uppercase tracking-wider border-b border-[var(--line)] pb-2">
                    {{ __('2. Multilingual Content (EN, AM, OM)') }}
                </h2>

                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Title (English)') }} *</label>
                    <input type="text" name="title_en" placeholder="e.g. Traditional Ethiopian Coffee Ceremony & Roasting" class="haven-input text-xs" required />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Description (English)') }} *</label>
                    <textarea name="description_en" rows="3" placeholder="Describe the itinerary, experience, and cultural context..." class="haven-textarea text-xs" required></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Title (Amharic)') }}</label>
                        <input type="text" name="title_am" placeholder="የባህላዊ የቡና ማፍላት ስነ-ስርዓት" class="haven-input text-xs" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Title (Afaan Oromo)') }}</label>
                        <input type="text" name="title_om" placeholder="Sirna Buna Qopheessuu fi Dhuguu Aadaa" class="haven-input text-xs" />
                    </div>
                </div>
            </div>

            <div class="pt-4 flex flex-wrap items-center justify-end gap-3 border-t border-[var(--line)]">
                <a href="{{ route('host.experiences.index') }}" class="btn haven-btn-press text-xs">
                    {{ __('Cancel') }}
                </a>
                <button type="submit" class="btn btn-primary haven-btn-press text-xs cursor-pointer">
                    {{ __('Save as Draft') }}
                </button>
            </div>
        </form>

    </div>
</div>
@endsection

