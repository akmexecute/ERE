@extends('layouts.app')

@section('content')
<div class="bg-[var(--bg)] min-h-screen py-8 sm:py-12">
    <div class="wrap space-y-8">

        <!-- Breadcrumb -->
        <nav class="haven-breadcrumb" aria-label="Breadcrumb">
            <a href="{{ route('home') }}">{{ __('Home') }}</a>
            <span class="opacity-40">/</span>
            <a href="{{ route('professionals.index') }}">{{ __('Professionals') }}</a>
            <span class="opacity-40">/</span>
            <span class="text-[var(--ink)] font-semibold">{{ $profile->user->name ?? __('Specialist Profile') }}</span>
        </nav>

        @if($errors->any())
            <div role="alert" class="p-4 rounded-[18px] bg-rose-500/10 border border-rose-500/25 text-rose-700 dark:text-rose-300 text-xs space-y-1">
                @foreach($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8 items-start">
            <div class="lg:col-span-2 space-y-6">
                <div class="haven-card haven-reveal p-6 sm:p-8 space-y-6">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="h-16 w-16 rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] border border-[var(--line)] font-bold flex items-center justify-center text-2xl shrink-0">
                                {{ substr($profile->user->name ?? 'P', 0, 1) }}
                            </div>
                            <div>
                                <span class="text-xs text-[var(--muted)] font-mono">{{ $profile->professional_code }}</span>
                                <h1 class="text-2xl sm:text-3xl font-bold text-[var(--ink)] tracking-tight font-display">{{ $profile->user->name ?? __('Certified Specialist') }}</h1>
                                <span class="text-sm font-semibold text-[var(--accent)] block mt-0.5">{{ $profile->getProfessionLabel() }}</span>
                            </div>
                        </div>

                        @if($profile->isLicenseVerified())
                            <span class="haven-pill">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/></svg>
                                {{ __('Verified Licence') }}
                            </span>
                        @else
                            <span class="haven-pill-neutral">
                                {{ __('Licence Unverified') }}
                            </span>
                        @endif
                    </div>

                    <div class="haven-card-muted p-4 grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                        <div>
                            <span class="text-[var(--muted)] text-[11px] font-medium block mb-1">{{ __('Licence Number') }}</span>
                            <span class="font-mono font-semibold text-[var(--ink)]">{{ $profile->license_number ?: __('On file with officer') }}</span>
                        </div>
                        <div>
                            <span class="text-[var(--muted)] text-[11px] font-medium block mb-1">{{ __('Licensing Authority') }}</span>
                            <span class="font-medium text-[var(--ink)]">{{ $profile->licensing_authority ?: __('Official Registry') }}</span>
                        </div>
                        <div>
                            <span class="text-[var(--muted)] text-[11px] font-medium block mb-1">{{ __('Turnaround Estimate') }}</span>
                            <span class="font-medium text-[var(--ink)]">~{{ $profile->estimated_turnaround_days }} {{ __('business days') }}</span>
                        </div>
                    </div>

                    @if($profile->getLocalizedBio())
                        <div class="space-y-2 pt-2 border-t border-[var(--line)]">
                            <h2 class="text-xs font-semibold text-[var(--accent)] tracking-wide">{{ __('Professional Biography') }}</h2>
                            <p class="text-sm text-[var(--ink-2)] leading-relaxed">
                                {{ $profile->getLocalizedBio() }}
                            </p>
                        </div>
                    @endif
                </div>

                <div class="haven-card-muted haven-reveal p-5 sm:p-6 space-y-2">
                    <div class="flex items-center gap-2 font-semibold text-sm text-[var(--ink)]">
                        <span class="inline-flex h-7 w-7 items-center justify-center rounded-full bg-[var(--accent-soft)] text-[var(--accent)] text-xs">🛡️</span>
                        <span>{{ __('Regulated Practice & Signed Deliverables') }}</span>
                    </div>
                    <p class="text-[var(--muted)] leading-relaxed text-xs">
                        {{ __('Under Ethiopian Proclamation No. 1357/2024 and municipal cadastral regulations, professional inspection, valuation, and legal reports generated on EthioProperty are signed by verified specialists and securely archived in the Private Document Vault with cryptographic integrity.') }}
                    </p>
                </div>
            </div>

            <div class="space-y-6">
                <div class="haven-card haven-reveal p-6 sm:p-7 sticky top-24 space-y-5">
                    <div class="border-b border-[var(--line)] pb-4">
                        <span class="text-xs text-[var(--muted)] font-medium block">{{ __('Starting Rate') }}</span>
                        <div class="flex items-baseline gap-1.5 mt-1">
                            <span class="text-2xl font-bold text-[var(--ink)] tabular-nums">
                                {{ number_format((float) $profile->starting_fee_etb, 2) }} ETB
                            </span>
                            <span class="text-xs text-[var(--muted)]">/ {{ __('service') }}</span>
                        </div>
                    </div>

                    <form action="{{ route('professionals.book', $profile) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label for="service_scope" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Service Scope') }} *</label>
                            <select id="service_scope" name="service_scope" class="haven-select text-xs" required>
                                <option value="statutory_valuation" @selected(old('service_scope', 'statutory_valuation') === 'statutory_valuation')>{{ __('Statutory Property Valuation') }}</option>
                                <option value="structural_inspection" @selected(old('service_scope') === 'structural_inspection')>{{ __('Structural Property Inspection') }}</option>
                                <option value="pre_purchase_inspection" @selected(old('service_scope') === 'pre_purchase_inspection')>{{ __('Pre-Purchase Due Diligence Inspection') }}</option>
                                <option value="boundary_survey" @selected(old('service_scope') === 'boundary_survey')>{{ __('Cadastral & Boundary Survey') }}</option>
                                <option value="legal_contract_review" @selected(old('service_scope') === 'legal_contract_review')>{{ __('Real Estate Contract & Title Review') }}</option>
                                <option value="photography_360" @selected(old('service_scope') === 'photography_360')>{{ __('360° Virtual Tour & Media Capture') }}</option>
                            </select>
                        </div>

                        <div>
                            <label for="requested_date" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Preferred Date') }} *</label>
                            <input id="requested_date" type="date" name="requested_date" min="{{ date('Y-m-d') }}" value="{{ old('requested_date', date('Y-m-d', strtotime('+2 days'))) }}" class="haven-input text-xs" required />
                        </div>

                        <div>
                            <label for="property_id" class="block text-xs font-medium text-[var(--muted)] mb-1.5">{{ __('Related Property ID (Optional)') }}</label>
                            <input id="property_id" type="number" min="1" name="property_id" value="{{ old('property_id') }}" placeholder="{{ __('Enter Property ID') }}" class="haven-input text-xs" />
                        </div>

                        <div>
                            <label for="client_instructions" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Instructions & Requirements') }}</label>
                            <textarea id="client_instructions" name="client_instructions" rows="3" placeholder="{{ __('Describe property location, urgency, and specific scope needed...') }}" class="haven-textarea text-xs">{{ old('client_instructions') }}</textarea>
                        </div>

                        <button type="submit" class="btn btn-primary w-full justify-center haven-btn-press">
                            {{ __('Submit Service Request') }}
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

