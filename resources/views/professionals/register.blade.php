@extends('layouts.app')

@section('content')
<div class="ere-detail-theme bg-[var(--bg)] min-h-screen pb-14 haven-fade">
    <section class="haven-page-hero">
        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 flex flex-wrap items-end justify-between gap-4">
            <div class="space-y-2 max-w-3xl">
                <span class="haven-pill">{{ __('Verified Specialists') }}</span>
                <h1 class="text-2xl sm:text-4xl font-extrabold tracking-tight text-white font-display">{{ __('Professional Registration') }}</h1>
                <p class="text-xs sm:text-sm text-white/80">{{ __('Apply for an official specialist profile on the marketplace.') }}</p>
            </div>
            <a href="{{ route('professionals.index') }}" class="btn small shrink-0">
                ← {{ __('Back to Directory') }}
            </a>
        </div>
    </section>

    <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-8 space-y-6">

        @if($errors->any())
            <div role="alert" class="p-4 rounded-[18px] bg-rose-500/10 border border-rose-500/25 text-rose-700 dark:text-rose-300 text-xs space-y-1">
                @foreach($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('professionals.register.store') }}" method="POST" class="haven-card haven-reveal p-6 sm:p-8 space-y-6">
            @csrf

            <div class="space-y-4">
                <h2 class="text-xs font-bold text-[var(--accent)] uppercase tracking-wider border-b border-[var(--line)] pb-2">
                    {{ __('1. Professional Credentials') }}
                </h2>

                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Specialist Category') }} *</label>
                    <label for="profession_type" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Specialist Category') }} *</label>
                    <select id="profession_type" name="profession_type" class="haven-select" required>
                        <option value="licensed_valuer" @selected(old('profession_type', 'licensed_valuer') === 'licensed_valuer')>{{ __('Licensed Real Estate Valuer') }}</option>
                        <option value="real_estate_lawyer" @selected(old('profession_type') === 'real_estate_lawyer')>{{ __('Real Estate Lawyer') }}</option>
                        <option value="land_surveyor" @selected(old('profession_type') === 'land_surveyor')>{{ __('Land Surveyor') }}</option>
                        <option value="structural_engineer" @selected(old('profession_type') === 'structural_engineer')>{{ __('Structural Engineer') }}</option>
                        <option value="property_inspector" @selected(old('profession_type') === 'property_inspector')>{{ __('Property Inspector') }}</option>
                        <option value="architect" @selected(old('profession_type') === 'architect')>{{ __('Architect') }}</option>
                        <option value="photographer" @selected(old('profession_type') === 'photographer')>{{ __('Professional Photographer') }}</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="license_number" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Licence Number') }}</label>
                        <input id="license_number" type="text" name="license_number" value="{{ old('license_number') }}" placeholder="e.g. VAL-AA-2024-8891" class="haven-input font-mono" />
                    </div>
                    <div>
                        <label for="licensing_authority" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Licensing Authority') }}</label>
                        <input id="licensing_authority" type="text" name="licensing_authority" value="{{ old('licensing_authority') }}" placeholder="e.g. Ministry of Urban Development" class="haven-input" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="primary_city" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Primary City') }} *</label>
                        <input id="primary_city" type="text" name="primary_city" value="{{ old('primary_city') }}" placeholder="e.g. Addis Ababa" class="haven-input" required />
                    </div>
                    <div>
                        <label for="license_issue_date" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Licence Issue Date') }}</label>
                        <input id="license_issue_date" type="date" name="license_issue_date" value="{{ old('license_issue_date') }}" class="haven-input" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="license_expiry_date" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Licence Expiry Date') }}</label>
                        <input id="license_expiry_date" type="date" name="license_expiry_date" min="{{ date('Y-m-d') }}" value="{{ old('license_expiry_date') }}" class="haven-input" />
                    </div>
                    <div>
                        <label for="starting_fee_etb" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Starting Fee (ETB)') }}</label>
                        <input id="starting_fee_etb" type="number" step="0.01" min="0" name="starting_fee_etb" value="{{ old('starting_fee_etb') }}" placeholder="5000.00" class="haven-input font-mono" />
                    </div>
                </div>

                <div>
                    <label for="estimated_turnaround_days" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Estimated Turnaround (Days)') }}</label>
                    <input id="estimated_turnaround_days" type="number" name="estimated_turnaround_days" value="{{ old('estimated_turnaround_days', 3) }}" min="1" class="haven-input" />
                </div>
            </div>

            <div class="space-y-4">
                <h2 class="text-xs font-bold text-[var(--accent)] uppercase tracking-wider border-b border-[var(--line)] pb-2">
                    {{ __('2. Public Profile') }}
                </h2>
                <p class="text-xs text-[var(--muted)]">{{ __('Add a biography in any languages you can support. English is optional if you provide a localized biography.') }}</p>

                <div>
                    <label for="bio_en" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Professional Biography / Background (English)') }}</label>
                    <textarea id="bio_en" name="bio_en" rows="3" placeholder="Summary of certifications, years of experience, and past commercial projects..." class="haven-textarea">{{ old('bio_en') }}</textarea>
                </div>
                <div>
                    <label for="bio_am" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Professional Biography (Amharic)') }}</label>
                    <textarea id="bio_am" name="bio_am" rows="3" class="haven-textarea">{{ old('bio_am') }}</textarea>
                </div>
                <div>
                    <label for="bio_om" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Professional Biography (Afaan Oromo)') }}</label>
                    <textarea id="bio_om" name="bio_om" rows="3" class="haven-textarea">{{ old('bio_om') }}</textarea>
                </div>
            </div>

            <div class="p-4 bg-[var(--accent-soft)] rounded-[16px] border border-[var(--accent)]/20 text-[var(--ink)] text-xs leading-relaxed">
                <span class="font-bold text-[var(--accent)]">{{ __('Notice:') }}</span> {{ __('Submitted profiles remain unverified until a verification officer reviews the professional credentials. A verified badge is shown only after approval.') }}
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <button type="submit" class="btn btn-primary">
                    {{ __('Submit Application') }} ↗
                </button>
            </div>
        </form>

    </div>
</div>
@endsection

