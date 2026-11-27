<x-app-layout>
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8 min-w-0">
        <!-- Breadcrumb & Header -->
        <div>
            <nav class="text-xs text-[#6e6e73] mb-1 flex flex-wrap items-center gap-2">
                <a href="{{ url('/dashboard') }}" class="text-[#315c50] hover:underline font-medium">Dashboard</a>
                <span>/</span>
                <a href="{{ route('rental-applications.index') }}" class="text-[#315c50] hover:underline font-medium">Applications</a>
                <span>/</span>
                <span class="text-[#1d1d1f] font-semibold">New Rental Application</span>
            </nav>
            <h1 class="text-3xl font-semibold text-[#1d1d1f] tracking-tight">Apply for Tenancy</h1>
            <p class="text-sm text-[#6e6e73] mt-1">Submit your rental proposal, desired lease duration, and payment frequency directly to the property owner.</p>
        </div>

        @if(!$property && (!isset($availableProperties) || $availableProperties->isEmpty()))
            <!-- Empty State when no properties exist -->
            <div class="ere-panel border-dashed p-12 text-center space-y-4">
                <div class="w-14 h-14 mx-auto rounded-2xl bg-[#dce8e2] text-[#315c50] flex items-center justify-center text-2xl font-bold">
                    🏠
                </div>
                <div class="space-y-1">
                    <h2 class="text-lg font-semibold text-[#1d1d1f]">No Rental Properties Available</h2>
                    <p class="text-xs text-[#6e6e73] max-w-md mx-auto">
                        There are currently no active rental properties listed in the system. Properties must be published before prospective tenants can apply.
                    </p>
                </div>
                <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
                    <a href="{{ url('/dashboard') }}" class="px-5 py-2.5 rounded-full border border-[#e7e7ea] text-[#1d1d1f] text-xs font-semibold hover:bg-[#f5f5f7] transition">
                        Return to Dashboard
                    </a>
                    <a href="{{ route('listings.create') }}" class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition shadow-xs">
                        List a Property
                    </a>
                </div>
            </div>
        @else
            <!-- Property Selector & Target Property Summary -->
            @if(isset($availableProperties) && $availableProperties->count() > 1)
                <div class="ere-panel p-5 space-y-2 min-w-0 overflow-hidden">
                    <label for="property_picker" class="block text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">
                        Select Leased Property
                    </label>
                    <select
                        id="property_picker"
                        onchange="if(this.value) window.location.href = '{{ route('rental-applications.create') }}?property_id=' + this.value"
                        class="ere-input w-full max-w-full min-w-0 truncate px-3.5 py-2.5 text-xs font-medium"
                    >
                        @foreach($availableProperties as $avail)
                            <option value="{{ $avail->id }}" {{ ($property?->id == $avail->id) ? 'selected' : '' }}>
                                {{ Str::limit($avail->title . ' — ' . number_format((float) ($avail->price_etb ?? 0), 2) . ' ETB/mo (' . ($avail->address ?? 'Addis Ababa') . ')', 85) }}
                            </option>
                        @endforeach
                    </select>
                </div>
            @endif

            @if($property)
                <div class="bg-[#1d1d1f] text-white rounded-3xl p-6 sm:p-8 flex flex-col sm:flex-row justify-between gap-6 shadow-md">
                    <div class="space-y-2 min-w-0">
                        <span class="inline-block px-3 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-white/10 text-[#dce8e2] border border-white/15">
                            Target Property
                        </span>
                        <h2 class="text-2xl font-semibold break-words">{{ $property->title }}</h2>
                        <p class="text-xs text-white/75 break-words">
                            {{ $property->address ?? 'Addis Ababa, Ethiopia' }} • {{ $property->city?->name_en ?? 'Addis Ababa' }}
                        </p>
                        @if($property->price_etb)
                            <p class="text-sm font-semibold text-[#dce8e2] mt-2">
                                Listed Rent: {{ number_format((float) $property->price_etb, 2) }} ETB / month
                            </p>
                        @endif
                    </div>

                    <div class="bg-white/10 rounded-2xl p-4 text-xs space-y-2 border border-white/15 max-w-xs shrink-0">
                        <div class="font-semibold text-white">Landlord / Management</div>
                        <div class="text-[#dce8e2] font-medium">{{ $property->owner?->name ?? 'Verified Property Owner' }}</div>
                        <p class="text-[11px] text-white/75">Your profile, occupation, and contact details will be shared with the owner upon submission.</p>
                    </div>
                </div>
            @endif

            <!-- Application Form -->
            <div class="ere-panel p-6 sm:p-8 min-w-0">
                <form method="POST" action="{{ route('rental-applications.store') }}" class="space-y-6">
                    @csrf
                    <input type="hidden" name="property_id" value="{{ old('property_id', $property?->id) }}">
                    @if(isset($listingId) && $listingId)
                        <input type="hidden" name="listing_id" value="{{ $listingId }}">
                    @endif
                    @if(isset($unitId) && $unitId)
                        <input type="hidden" name="project_unit_id" value="{{ $unitId }}">
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                        <div class="min-w-0">
                            <label for="desired_move_in_date" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1">
                                Desired Move-In Date *
                            </label>
                            <input
                                type="date"
                                id="desired_move_in_date"
                                name="desired_move_in_date"
                                min="{{ now()->toDateString() }}"
                                value="{{ old('desired_move_in_date', now()->addDays(7)->toDateString()) }}"
                                required
                                class="ere-input w-full min-w-0 px-3.5 py-2.5 text-sm"
                            >
                            @error('desired_move_in_date') <p class="text-rose-600 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="min-w-0">
                            <label for="lease_duration_months" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1">
                                Lease Duration (Months) *
                            </label>
                            <select
                                id="lease_duration_months"
                                name="lease_duration_months"
                                required
                                class="ere-input w-full min-w-0 px-3.5 py-2.5 text-sm"
                            >
                                <option value="6" {{ old('lease_duration_months') == '6' ? 'selected' : '' }}>6 Months</option>
                                <option value="12" {{ old('lease_duration_months', '12') == '12' ? 'selected' : '' }}>12 Months (1 Year)</option>
                                <option value="24" {{ old('lease_duration_months') == '24' ? 'selected' : '' }}>24 Months (2 Years)</option>
                                <option value="36" {{ old('lease_duration_months') == '36' ? 'selected' : '' }}>36 Months (3 Years)</option>
                            </select>
                            @error('lease_duration_months') <p class="text-rose-600 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="min-w-0">
                            <label for="proposed_monthly_rent_etb" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1">
                                Proposed Monthly Rent (ETB) *
                            </label>
                            <div class="relative">
                                <input
                                    type="number"
                                    step="0.01"
                                    min="1"
                                    id="proposed_monthly_rent_etb"
                                    name="proposed_monthly_rent_etb"
                                    value="{{ old('proposed_monthly_rent_etb', $property?->price_etb ?? 25000) }}"
                                    required
                                    class="ere-input w-full min-w-0 pl-3.5 pr-14 py-2.5 text-sm"
                                >
                                <span class="absolute right-3.5 top-2.5 text-xs font-semibold text-[#6e6e73]">ETB</span>
                            </div>
                            @error('proposed_monthly_rent_etb') <p class="text-rose-600 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="min-w-0">
                            <label for="payment_frequency" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1">
                                Payment Frequency *
                            </label>
                            <select
                                id="payment_frequency"
                                name="payment_frequency"
                                required
                                class="ere-input w-full min-w-0 px-3.5 py-2.5 text-sm"
                            >
                                <option value="monthly" {{ old('payment_frequency', 'monthly') == 'monthly' ? 'selected' : '' }}>Monthly</option>
                                <option value="quarterly" {{ old('payment_frequency') == 'quarterly' ? 'selected' : '' }}>Quarterly (Every 3 Months)</option>
                                <option value="semi_annual" {{ old('payment_frequency') == 'semi_annual' ? 'selected' : '' }}>Semi-Annual (Every 6 Months)</option>
                                <option value="annual" {{ old('payment_frequency') == 'annual' ? 'selected' : '' }}>Annual (1 Payment / Year)</option>
                            </select>
                            @error('payment_frequency') <p class="text-rose-600 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2 min-w-0">
                            <label for="occupant_count" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1">
                                Number of Occupants *
                            </label>
                            <input
                                type="number"
                                id="occupant_count"
                                name="occupant_count"
                                min="1"
                                max="20"
                                value="{{ old('occupant_count', 1) }}"
                                required
                                class="ere-input w-full sm:w-1/2 px-3.5 py-2.5 text-sm"
                            >
                            @error('occupant_count') <p class="text-rose-600 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>

                        <div class="sm:col-span-2 min-w-0">
                            <label for="applicant_message" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1">
                                Message to Landlord (Optional)
                            </label>
                            <textarea
                                id="applicant_message"
                                name="applicant_message"
                                rows="4"
                                placeholder="Introduce yourself, describe your employment stability, or mention specific requests regarding move-in..."
                                class="ere-input w-full p-3.5 text-sm"
                            >{{ old('applicant_message') }}</textarea>
                            @error('applicant_message') <p class="text-rose-600 text-xs mt-1">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="border-t border-[#e7e7ea] pt-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                        <p class="text-xs text-[#6e6e73]">
                            By submitting, you agree to verified identity screening and reference verification.
                        </p>
                        <button
                            type="submit"
                            class="w-full sm:w-auto px-6 py-3 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-sm font-semibold shadow-xs transition cursor-pointer"
                        >
                            Submit Rental Application
                        </button>
                    </div>
                </form>
            </div>
        @endif
    </div>
</x-app-layout>
