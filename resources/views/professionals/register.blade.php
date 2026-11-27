@extends('layouts.app')

@section('content')
<div class="bg-[#f5f5f7] min-h-screen py-10 sm:py-14">
    <div class="max-w-2xl mx-auto px-4 sm:px-6 space-y-6">

        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <span class="eyebrow">{{ __('Verified Specialists') }}</span>
                <h1 class="text-2xl sm:text-3xl font-bold tracking-[-0.04em] text-[#1d1d1f] mt-1">{{ __('Professional Registration') }}</h1>
                <p class="text-xs sm:text-sm text-[#6e6e73] mt-1">{{ __('Apply for an official specialist profile on the EthioProperty marketplace.') }}</p>
            </div>
            <a href="{{ route('professionals.index') }}" class="text-xs font-bold text-[#315c50] hover:underline">
                ← {{ __('Back to Directory') }}
            </a>
        </div>

        @if($errors->any())
            <div class="p-4 rounded-[18px] bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                @foreach($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('professionals.register.store') }}" method="POST" class="ere-panel p-6 sm:p-8 space-y-6">
            @csrf

            <div class="space-y-4">
                <h2 class="text-xs font-bold text-[#315c50] uppercase tracking-wider border-b border-[#e7e7ea] pb-2">
                    {{ __('1. Professional Credentials') }}
                </h2>

                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Specialist Category') }} *</label>
                    <select name="profession_type" class="ere-input" required>
                        <option value="licensed_valuer">{{ __('Licensed Real Estate Valuer') }}</option>
                        <option value="real_estate_lawyer">{{ __('Real Estate Lawyer') }}</option>
                        <option value="land_surveyor">{{ __('Land Surveyor') }}</option>
                        <option value="structural_engineer">{{ __('Structural Engineer') }}</option>
                        <option value="property_inspector">{{ __('Property Inspector') }}</option>
                        <option value="architect">{{ __('Architect') }}</option>
                        <option value="photographer">{{ __('Professional Photographer') }}</option>
                    </select>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Licence Number') }}</label>
                        <input type="text" name="license_number" placeholder="e.g. VAL-AA-2024-8891" class="ere-input font-mono" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Licensing Authority') }}</label>
                        <input type="text" name="licensing_authority" placeholder="e.g. Ministry of Urban Development" class="ere-input" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Primary City') }} *</label>
                        <input type="text" name="primary_city" placeholder="e.g. Addis Ababa" class="ere-input" required />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Licence Expiry Date') }}</label>
                        <input type="date" name="license_expiry_date" min="{{ date('Y-m-d') }}" class="ere-input" />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Starting Fee (ETB)') }}</label>
                        <input type="number" step="0.01" name="starting_fee_etb" placeholder="5000.00" class="ere-input font-mono" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Estimated Turnaround (Days)') }}</label>
                        <input type="number" name="estimated_turnaround_days" value="3" min="1" class="ere-input" />
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">{{ __('Professional Biography / Background') }}</label>
                    <textarea name="bio_en" rows="3" placeholder="Summary of certifications, years of experience, and past commercial projects..." class="ere-input"></textarea>
                </div>
            </div>

            <div class="p-4 bg-[#ece8df] rounded-[16px] border border-[#e7e7ea] text-[#1d1d1f] text-xs leading-relaxed">
                <span class="font-bold">Notice:</span> Profiles default to <em>pending verification</em> upon submission. Verified badges are granted after review of official credentials by a verification officer.
            </div>

            <div class="flex justify-end gap-3 pt-2">
                <button type="submit" class="btn">
                    {{ __('Submit Application') }} ↗
                </button>
            </div>
        </form>

    </div>
</div>
@endsection

