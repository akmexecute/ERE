<x-ere.dashboard-shell
    :title="__('Create Tourism Experience')"
    :subtitle="__('Publish a cultural experience, historic tour, or coffee tasting for visitors.')"
    activeWorkspace="host"
    activeNav="host"
    :breadcrumbs="[
        ['label' => __('Experiences'), 'url' => route('host.experiences.index')],
        ['label' => __('Create')]
    ]"
>
    <x-slot:actions>
        <a href="{{ route('host.experiences.index') }}" class="btn haven-btn-press text-xs shrink-0 whitespace-nowrap">
            ← {{ __('Back to Manager') }}
        </a>
    </x-slot:actions>

    <div class="space-y-6 text-[var(--ink)]">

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
</x-ere.dashboard-shell>

