@extends('layouts.app')

@section('content')
<div class="bg-[#f5f5f7] min-h-screen py-10">
    <div class="wrap space-y-8">

        <!-- Breadcrumb -->
        <nav class="flex items-center gap-2 text-xs text-[#6e6e73]">
            <a href="{{ route('home') }}" class="hover:text-[#315c50]">{{ __('Home') }}</a>
            <span>/</span>
            <a href="{{ route('professionals.index') }}" class="hover:text-[#315c50]">{{ __('Professionals') }}</a>
            <span>/</span>
            <span class="text-[#1d1d1f] font-semibold">{{ $profile->user->name ?? __('Specialist Profile') }}</span>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <div class="lg:col-span-2 space-y-6">
                <div class="ere-panel p-6 sm:p-8 space-y-5">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <div class="flex items-center gap-4">
                            <div class="h-16 w-16 rounded-[18px] bg-[#dce8e2] text-[#315c50] font-bold flex items-center justify-center text-2xl shrink-0">
                                {{ substr($profile->user->name ?? 'P', 0, 1) }}
                            </div>
                            <div>
                                <span class="text-[11px] text-[#6e6e73] font-mono">{{ $profile->professional_code }}</span>
                                <h1 class="text-2xl sm:text-3xl font-bold text-[#1d1d1f] tracking-tight">{{ $profile->user->name ?? __('Certified Specialist') }}</h1>
                                <span class="text-sm font-semibold text-[#315c50] block mt-0.5">{{ $profile->getProfessionLabel() }}</span>
                            </div>
                        </div>

                        @if($profile->isLicenseVerified())
                            <span class="px-3.5 py-1 rounded-full text-xs font-bold bg-[#dce8e2] text-[#315c50] inline-flex items-center gap-1.5">
                                ✓ {{ __('Verified Licence') }}
                            </span>
                        @else
                            <span class="px-3.5 py-1 rounded-full text-xs font-semibold bg-[#f5f5f7] text-[#6e6e73] border border-[#e7e7ea]">
                                {{ __('Licence Unverified') }}
                            </span>
                        @endif
                    </div>

                    <div class="bg-[#f5f5f7] rounded-[18px] p-4 border border-[#e7e7ea] grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                        <div>
                            <span class="text-[#6e6e73] text-[10px] uppercase font-bold tracking-wider block">{{ __('Licence Number') }}</span>
                            <span class="font-mono font-bold text-[#1d1d1f]">{{ $profile->license_number ?: __('On file with officer') }}</span>
                        </div>
                        <div>
                            <span class="text-[#6e6e73] text-[10px] uppercase font-bold tracking-wider block">{{ __('Licensing Authority') }}</span>
                            <span class="font-medium text-[#1d1d1f]">{{ $profile->licensing_authority ?: __('Official Registry') }}</span>
                        </div>
                        <div>
                            <span class="text-[#6e6e73] text-[10px] uppercase font-bold tracking-wider block">{{ __('Turnaround Estimate') }}</span>
                            <span class="font-medium text-[#1d1d1f]">⏱️ ~{{ $profile->estimated_turnaround_days }} {{ __('business days') }}</span>
                        </div>
                    </div>

                    @if($profile->bio_en)
                        <div class="space-y-2 pt-2">
                            <h2 class="text-xs font-bold text-[#315c50] uppercase tracking-wider">{{ __('Professional Biography') }}</h2>
                            <p class="text-xs sm:text-sm text-[#6e6e73] leading-relaxed">
                                {{ $profile->bio_en }}
                            </p>
                        </div>
                    @endif
                </div>

                <div class="bg-[#ece8df] rounded-[22px] border border-[#e7e7ea] p-5 text-[#1d1d1f] text-xs space-y-2">
                    <div class="flex items-center gap-2 font-bold">
                        <span>🛡️</span>
                        <span>{{ __('Regulated Practice & Signed Deliverables') }}</span>
                    </div>
                    <p class="text-[#515156] leading-relaxed text-[11px]">
                        {{ __('Under Ethiopian Proclamation No. 1357/2024 and municipal cadastral regulations, professional inspection, valuation, and legal reports generated on EthioProperty are signed by verified specialists and securely archived in the Private Document Vault with cryptographic integrity.') }}
                    </p>
                </div>
            </div>

            <div class="space-y-6">
                <div class="ere-panel p-6 sticky top-24 space-y-5">
                    <div class="border-b border-[#e7e7ea] pb-3">
                        <span class="text-[10px] text-[#6e6e73] uppercase font-bold tracking-wider block">{{ __('Starting Rate') }}</span>
                        <div class="flex items-baseline gap-1 mt-1">
                            <span class="text-2xl font-bold text-[#1d1d1f] font-mono">
                                {{ number_format((float) $profile->starting_fee_etb, 2) }} ETB
                            </span>
                            <span class="text-xs text-[#6e6e73]">/ {{ __('service') }}</span>
                        </div>
                    </div>

                    <form action="{{ route('professionals.book', $profile) }}" method="POST" class="space-y-4">
                        @csrf
                        <div>
                            <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Service Scope') }} *</label>
                            <select name="service_scope" class="ere-input text-xs" required>
                                <option value="statutory_valuation">{{ __('Statutory Property Valuation') }}</option>
                                <option value="structural_inspection">{{ __('Structural Property Inspection') }}</option>
                                <option value="pre_purchase_inspection">{{ __('Pre-Purchase Due Diligence Inspection') }}</option>
                                <option value="boundary_survey">{{ __('Cadastral & Boundary Survey') }}</option>
                                <option value="legal_contract_review">{{ __('Real Estate Contract & Title Review') }}</option>
                                <option value="photography_360">{{ __('360° Virtual Tour & Media Capture') }}</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Preferred Date') }} *</label>
                            <input type="date" name="requested_date" min="{{ date('Y-m-d') }}" value="{{ date('Y-m-d', strtotime('+2 days')) }}" class="ere-input text-xs" required />
                        </div>

                        <div>
                            <label class="block text-xs font-medium text-[#6e6e73] mb-1.5">{{ __('Related Property ID (Optional)') }}</label>
                            <input type="number" name="property_id" placeholder="{{ __('Enter Property ID') }}" class="ere-input text-xs" />
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Instructions & Requirements') }}</label>
                            <textarea name="client_instructions" rows="3" placeholder="{{ __('Describe property location, urgency, and specific scope needed...') }}" class="ere-input text-xs"></textarea>
                        </div>

                        <button type="submit" class="btn w-full justify-center">
                            {{ __('Submit Service Request') }} ↗
                        </button>
                    </form>
                </div>
            </div>
        </div>

    </div>
</div>
@endsection

