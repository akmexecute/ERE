@php
    $isCommercialLease = strtoupper((string) ($selectedListing?->transaction_mode ?? '')) === 'LEASE';
    $listingPriceEtb = (float) ($selectedListing?->price_etb ?? $property?->price_etb ?? 25000);
    $listingPeriod = (string) ($selectedListing?->price_period ?? ($isCommercialLease ? 'per_year' : 'per_month'));
    $defaultMonthlyProposal = $listingPeriod === 'per_year'
        ? round($listingPriceEtb / 12, 2)
        : $listingPriceEtb;
    $periodLabel = match ($listingPeriod) {
        'per_year' => 'year',
        'per_quarter' => 'quarter',
        default => 'month',
    };
@endphp
<x-app-layout>
    <div class="min-h-screen bg-[var(--bg)] pb-14 text-[var(--ink)] min-w-0">
        <!-- Dark Architectural Navy Hero Banner -->
        <section class="haven-page-hero mb-8">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 haven-fade">
                <nav class="haven-breadcrumb mb-2" aria-label="Breadcrumb">
                    <a href="{{ url('/dashboard') }}">Dashboard</a>
                    <span class="opacity-40">/</span>
                    <a href="{{ route('rental-applications.index') }}">Applications</a>
                    <span class="opacity-40">/</span>
                    <span class="font-semibold">{{ $isCommercialLease ? 'New Commercial Lease Application' : 'New Rental Application' }}</span>
                </nav>
                <h1 class="text-2xl sm:text-4xl font-extrabold text-white tracking-tight font-display">{{ $isCommercialLease ? 'Apply for Commercial Lease' : 'Apply for Tenancy' }}</h1>
                <p class="text-sm text-white/80 mt-1">
                    {{ $isCommercialLease
                        ? 'Submit your commercial lease proposal, desired lease term, advance terms, and payment schedule directly to the lessor.'
                        : 'Submit your rental proposal, desired lease duration, and payment frequency directly to the property owner.' }}
                </p>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 space-y-8 min-w-0">
            @if(!$property && (!isset($availableProperties) || $availableProperties->isEmpty()))
                <!-- Empty State when no properties exist -->
                <div class="haven-card haven-reveal border-dashed p-12 text-center space-y-4">
                    <div class="w-14 h-14 mx-auto rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] border border-[var(--line)] flex items-center justify-center text-2xl font-bold">
                        🏠
                    </div>
                    <div class="space-y-1">
                        <h2 class="text-lg font-bold text-[var(--ink)] font-display">No Rental Properties Available</h2>
                        <p class="text-xs text-[var(--muted)] max-w-md mx-auto">
                            There are currently no active rental properties listed in the system. Properties must be published before prospective tenants can apply.
                        </p>
                    </div>
                    <div class="pt-2 flex flex-wrap items-center justify-center gap-3">
                        <a href="{{ url('/dashboard') }}" class="btn haven-btn-press text-xs">
                            Return to Dashboard
                        </a>
                        <a href="{{ route('listings.create') }}" class="btn btn-primary haven-btn-press text-xs">
                            List a Property
                        </a>
                    </div>
                </div>
            @else
                <!-- Property Selector & Target Property Summary -->
                @if(isset($availableProperties) && $availableProperties->count() > 1)
                    <div class="haven-card haven-reveal p-5 space-y-2 min-w-0 overflow-hidden">
                        <label for="property_picker" class="block text-xs font-semibold text-[var(--muted)]">
                            Select Leased Property
                        </label>
                        <select
                            id="property_picker"
                            onchange="if(this.value) window.location.href = '{{ route('rental-applications.create') }}?property_id=' + this.value"
                            class="haven-select max-w-full min-w-0 truncate text-xs font-medium"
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
                    <div class="bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173454] text-white rounded-[24px] border border-white/10 p-6 sm:p-8 flex flex-col sm:flex-row justify-between gap-6 shadow-md haven-reveal">
                        <div class="space-y-2 min-w-0">
                            <span class="inline-block px-3 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-[#f15a24]/25 text-[#ff8e66] border border-[#f15a24]/35">
                                {{ $isCommercialLease ? 'Commercial Lease Target (FOR_LEASE)' : 'Target Rental Property (FOR_RENT)' }}
                            </span>
                            <h2 class="text-2xl font-bold break-words font-display text-white">{{ $property->title }}</h2>
                            <p class="text-xs text-white/75 break-words">
                                {{ $property->address ?? 'Addis Ababa, Ethiopia' }} • {{ $property->city?->name_en ?? 'Addis Ababa' }}
                            </p>
                            @if($listingPriceEtb > 0)
                                <p class="text-sm font-semibold text-[#ff8e66] mt-2 tabular-nums">
                                    {{ $isCommercialLease ? 'Listed Lease Rate' : 'Listed Rent' }}: {{ number_format($listingPriceEtb, 2) }} ETB / {{ $periodLabel }}
                                    @if($listingPeriod === 'per_year')
                                        <span class="text-xs font-normal text-white/75">(≈ {{ number_format($defaultMonthlyProposal, 2) }} ETB / month)</span>
                                    @endif
                                </p>
                            @endif
                        </div>

                        <div class="bg-white/10 rounded-2xl p-4 text-xs space-y-2 border border-white/15 max-w-xs shrink-0">
                            <div class="font-semibold text-white">{{ $isCommercialLease ? 'Commercial Lessor' : 'Landlord / Management' }}</div>
                            <div class="text-[#ff8e66] font-medium">{{ $property->owner?->name ?? 'Verified Property Owner' }}</div>
                            <p class="text-[11px] text-white/75">Your profile, occupation, and contact details will be shared with the {{ $isCommercialLease ? 'lessor' : 'owner' }} upon submission.</p>
                        </div>
                    </div>
                @endif

                <!-- Application Form -->
                <div class="haven-card haven-reveal p-6 sm:p-8 min-w-0">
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
                                <label for="desired_move_in_date" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                                    Desired Move-In Date *
                                </label>
                                <input
                                    type="date"
                                    id="desired_move_in_date"
                                    name="desired_move_in_date"
                                    min="{{ now()->toDateString() }}"
                                    value="{{ old('desired_move_in_date', now()->addDays(7)->toDateString()) }}"
                                    required
                                    class="haven-input min-w-0 text-sm"
                                >
                                @error('desired_move_in_date') <p class="text-rose-600 dark:text-rose-400 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div class="min-w-0">
                                <label for="lease_duration_months" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                                    Lease Duration (Months) *
                                </label>
                                <select
                                    id="lease_duration_months"
                                    name="lease_duration_months"
                                    required
                                    class="haven-select min-w-0 text-sm"
                                >
                                    <option value="6" {{ old('lease_duration_months') == '6' ? 'selected' : '' }}>6 Months</option>
                                    <option value="12" {{ old('lease_duration_months', '12') == '12' ? 'selected' : '' }}>12 Months (1 Year)</option>
                                    <option value="24" {{ old('lease_duration_months') == '24' ? 'selected' : '' }}>24 Months (2 Years)</option>
                                    <option value="36" {{ old('lease_duration_months') == '36' ? 'selected' : '' }}>36 Months (3 Years)</option>
                                </select>
                                @error('lease_duration_months') <p class="text-rose-600 dark:text-rose-400 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div class="min-w-0">
                                <label for="proposed_monthly_rent_etb" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                                    {{ $isCommercialLease ? 'Proposed Monthly Lease Equivalence (ETB) *' : 'Proposed Monthly Rent (ETB) *' }}
                                </label>
                                <div class="relative">
                                    <input
                                        type="number"
                                        step="0.01"
                                        min="1"
                                        id="proposed_monthly_rent_etb"
                                        name="proposed_monthly_rent_etb"
                                        value="{{ old('proposed_monthly_rent_etb', $defaultMonthlyProposal) }}"
                                        required
                                        class="haven-input min-w-0 pl-3.5 pr-14 text-sm"
                                    >
                                    <span class="absolute right-3.5 top-2.5 text-xs font-semibold text-[var(--muted)]">ETB</span>
                                </div>
                                @error('proposed_monthly_rent_etb') <p class="text-rose-600 dark:text-rose-400 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div class="min-w-0">
                                <label for="payment_frequency" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                                    Payment Frequency *
                                </label>
                                <select
                                    id="payment_frequency"
                                    name="payment_frequency"
                                    required
                                    class="haven-select min-w-0 text-sm"
                                >
                                    @php $defaultFreq = $isCommercialLease ? 'annual' : 'monthly'; @endphp
                                    <option value="monthly" {{ old('payment_frequency', $defaultFreq) == 'monthly' ? 'selected' : '' }}>Monthly</option>
                                    <option value="quarterly" {{ old('payment_frequency', $defaultFreq) == 'quarterly' ? 'selected' : '' }}>Quarterly (Every 3 Months)</option>
                                    <option value="semi_annual" {{ old('payment_frequency', $defaultFreq) == 'semi_annual' ? 'selected' : '' }}>Semi-Annual (Every 6 Months)</option>
                                    <option value="annual" {{ old('payment_frequency', $defaultFreq) == 'annual' ? 'selected' : '' }}>Annual (1 Payment / Year)</option>
                                </select>
                                @error('payment_frequency') <p class="text-rose-600 dark:text-rose-400 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm:col-span-2 min-w-0">
                                <label for="occupant_count" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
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
                                    class="haven-input sm:w-1/2 text-sm"
                                >
                                @error('occupant_count') <p class="text-rose-600 dark:text-rose-400 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm:col-span-2 min-w-0">
                                <label for="applicant_message" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                                    Message to Landlord (Optional)
                                </label>
                                <textarea
                                    id="applicant_message"
                                    name="applicant_message"
                                    rows="4"
                                    placeholder="Introduce yourself, describe your employment stability, or mention specific requests regarding move-in..."
                                    class="haven-textarea text-sm"
                                >{{ old('applicant_message') }}</textarea>
                                @error('applicant_message') <p class="text-rose-600 dark:text-rose-400 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="border-t border-[var(--line)] pt-6 flex flex-col sm:flex-row items-center justify-between gap-4">
                            <p class="text-xs text-[var(--muted)]">
                                By submitting, you agree to verified identity screening and reference verification.
                            </p>
                            <button
                                type="submit"
                                class="btn btn-primary haven-btn-press w-full sm:w-auto justify-center text-sm cursor-pointer"
                            >
                                {{ $isCommercialLease ? 'Submit Commercial Lease Application' : 'Submit Rental Application' }}
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
