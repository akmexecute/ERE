@extends('layouts.app')

@section('content')
<div class="bg-[#f5f5f7] min-h-screen py-10">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 space-y-6">

        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-2xl sm:text-3xl font-semibold tracking-tight text-[#1d1d1f]">{{ __('Create Tourism Experience') }}</h1>
                <p class="text-xs text-[#6e6e73] mt-1">{{ __('Publish a cultural experience, historic tour, or coffee tasting for visitors.') }}</p>
            </div>
            <a href="{{ route('host.experiences.index') }}" class="text-xs font-semibold text-[#315c50] hover:underline">
                ← {{ __('Back to Manager') }}
            </a>
        </div>

        @if($errors->any())
            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 text-xs space-y-1">
                @foreach($errors->all() as $error)
                    <p>• {{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form action="{{ route('host.experiences.store') }}" method="POST" class="ere-panel p-6 sm:p-8 space-y-6">
            @csrf

            <!-- Basic Info -->
            <div class="space-y-4">
                <h2 class="text-sm font-semibold text-[#1d1d1f] uppercase tracking-wider border-b border-[#e7e7ea] pb-2">
                    {{ __('1. Basic Experience Details') }}
                </h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Category') }} *</label>
                        <select name="category" class="ere-input w-full text-xs px-3 py-2" required>
                            <option value="cultural_heritage">{{ __('Cultural Heritage') }}</option>
                            <option value="coffee_ceremony">{{ __('Coffee Ceremony') }}</option>
                            <option value="historical_tour">{{ __('Historical Tour') }}</option>
                            <option value="culinary_tour">{{ __('Culinary Tour') }}</option>
                            <option value="nature_trek">{{ __('Nature Trek') }}</option>
                            <option value="city_walk">{{ __('City Walk') }}</option>
                        </select>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('City') }} *</label>
                        <input type="text" name="city" placeholder="e.g. Addis Ababa" class="ere-input w-full text-xs px-3 py-2" required />
                    </div>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Duration (Hours)') }} *</label>
                        <input type="number" step="0.5" name="duration_hours" value="3.0" min="0.5" class="ere-input w-full text-xs px-3 py-2" required />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Max Guests / Slot') }} *</label>
                        <input type="number" name="max_participants_per_slot" value="10" min="1" class="ere-input w-full text-xs px-3 py-2" required />
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Price / Person (ETB)') }} *</label>
                        <input type="number" step="0.01" name="price_per_person_etb" placeholder="e.g. 1500.00" class="ere-input w-full text-xs px-3 py-2" required />
                    </div>
                </div>
            </div>

            <!-- Multilingual Titles & Descriptions -->
            <div class="space-y-4 pt-4 border-t border-[#e7e7ea]">
                <h2 class="text-sm font-semibold text-[#1d1d1f] uppercase tracking-wider border-b border-[#e7e7ea] pb-2">
                    {{ __('2. Multilingual Content (EN, AM, OM)') }}
                </h2>

                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Title (English)') }} *</label>
                    <input type="text" name="title_en" placeholder="e.g. Traditional Ethiopian Coffee Ceremony & Roasting" class="ere-input w-full text-xs px-3 py-2" required />
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Description (English)') }} *</label>
                    <textarea name="description_en" rows="3" placeholder="Describe the itinerary, experience, and cultural context..." class="ere-input w-full text-xs px-3 py-2" required></textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Title (Amharic)') }}</label>
                        <input type="text" name="title_am" placeholder="የባህላዊ የቡና ማፍላት ስነ-ስርዓት" class="ere-input w-full text-xs px-3 py-2" />
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Title (Afaan Oromo)') }}</label>
                        <input type="text" name="title_om" placeholder="Sirna Buna Qopheessuu fi Dhuguu Aadaa" class="ere-input w-full text-xs px-3 py-2" />
                    </div>
                </div>
            </div>

            <div class="pt-4 flex flex-wrap items-center justify-end gap-3 border-t border-[#e7e7ea]">
                <a href="{{ route('host.experiences.index') }}" class="px-5 py-2.5 bg-[#f5f5f7] hover:bg-[#e7e7ea] border border-[#e7e7ea] text-[#1d1d1f] text-xs font-semibold rounded-full transition">
                    {{ __('Cancel') }}
                </a>
                <button type="submit" class="px-6 py-2.5 bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold rounded-full transition shadow-xs cursor-pointer">
                    {{ __('Save as Draft') }}
                </button>
            </div>
        </form>

    </div>
</div>
@endsection

