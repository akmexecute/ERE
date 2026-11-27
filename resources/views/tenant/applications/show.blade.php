<x-app-layout>
    @php
        $statusVal = is_object($application->status) ? $application->status->value : $application->status;
        $statusLbl = is_object($application->status) ? $application->status->label() : ucwords(str_replace('_', ' ', (string) $application->status));
    @endphp
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8" x-data="{ reviewModal: false, decision: 'approve' }">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#e7e7ea] pb-6">
            <div>
                <nav class="text-xs text-[#6e6e73] mb-1 flex flex-wrap items-center gap-2">
                    <a href="{{ url('/dashboard') }}" class="text-[#315c50] hover:underline font-medium">Dashboard</a>
                    <span>/</span>
                    <a href="{{ route('rental-applications.index') }}" class="text-[#315c50] hover:underline font-medium">Rental Applications</a>
                    <span>/</span>
                    <span class="text-[#1d1d1f] font-semibold">{{ $application->application_code }}</span>
                </nav>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-3xl font-semibold text-[#1d1d1f] tracking-tight">Application #{{ $application->application_code }}</h1>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold
                        @if($statusVal === 'approved') bg-[#dce8e2] text-[#315c50]
                        @elseif($statusVal === 'submitted') bg-sky-50 text-sky-800 border border-sky-200
                        @elseif($statusVal === 'document_review') bg-amber-50 text-amber-800 border border-amber-200
                        @elseif($statusVal === 'converted_to_lease') bg-[#ece8df] text-[#1d1d1f]
                        @elseif($statusVal === 'rejected') bg-rose-50 text-rose-800 border border-rose-200
                        @else bg-[#f5f5f7] text-[#6e6e73] @endif">
                        {{ $statusLbl }}
                    </span>
                </div>
                <p class="text-xs text-[#6e6e73] mt-1">Submitted on {{ $application->created_at?->format('M d, Y H:i') ?? 'Recent' }}</p>
            </div>

            <!-- Action Buttons -->
            <div class="flex flex-wrap items-center gap-3">
                @if($statusVal === 'approved' && !empty($isLandlordOrReviewer) && !$application->converted_lease_id)
                    <form method="POST" action="{{ route('rental-applications.convert', $application->uuid) }}">
                        @csrf
                        <button type="submit" class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold shadow-xs transition flex items-center gap-2 cursor-pointer">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Convert to Formal Lease
                        </button>
                    </form>
                @endif

                @if($application->convertedLease)
                    <a href="{{ route('leases.show', $application->convertedLease->uuid) }}" class="px-4 py-2.5 rounded-full bg-[#dce8e2] hover:bg-[#315c50] text-[#315c50] hover:text-white text-xs font-semibold transition">
                        View Generated Lease &rarr;
                    </a>
                @endif

                @if(!empty($isLandlordOrReviewer) && in_array($statusVal, ['submitted', 'document_review']))
                    <button
                        type="button"
                        @click="reviewModal = true; decision = 'approve'"
                        class="px-4 py-2 rounded-full bg-[#315c50] hover:bg-[#1d1d1f] text-white text-xs font-semibold shadow-xs transition cursor-pointer"
                    >
                        Approve
                    </button>
                    <button
                        type="button"
                        @click="reviewModal = true; decision = 'document_review'"
                        class="px-4 py-2 rounded-full bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-xs transition cursor-pointer"
                    >
                        Request Documents
                    </button>
                    <button
                        type="button"
                        @click="reviewModal = true; decision = 'reject'"
                        class="px-4 py-2 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-xs transition cursor-pointer"
                    >
                        Reject
                    </button>
                @endif

                @if(auth()->id() === $application->tenant_id && in_array($statusVal, ['submitted', 'document_review']))
                    <form method="POST" action="{{ route('rental-applications.review', $application->uuid) }}">
                        @csrf
                        <input type="hidden" name="decision" value="withdraw">
                        <button type="submit" onclick="return confirm('Are you sure you want to withdraw this application?')" class="px-4 py-2 rounded-full border border-[#e7e7ea] hover:bg-[#f5f5f7] text-[#1d1d1f] text-xs font-semibold transition cursor-pointer">
                            Withdraw Application
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <!-- Application Review Banner / Rejection Notice -->
        @if($statusVal === 'rejected' && $application->rejection_reason)
            <div class="rounded-2xl bg-rose-50 border border-rose-200 p-5 text-rose-900 text-sm space-y-1">
                <div class="font-semibold flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-rose-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                    Application Rejected
                </div>
                <p class="text-xs text-rose-800">Reason: {{ $application->rejection_reason }}</p>
                @if($application->reviewed_at)
                    <p class="text-[11px] text-rose-600">Reviewed on {{ $application->reviewed_at->format('M d, Y') }}</p>
                @endif
            </div>
        @elseif($statusVal === 'approved')
            <div class="rounded-2xl bg-[#dce8e2] border border-[#315c50]/20 p-5 text-[#315c50] text-sm space-y-1">
                <div class="font-semibold flex items-center gap-1.5">
                    <svg class="w-4 h-4 text-[#315c50]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                    Application Approved
                </div>
                <p class="text-xs text-[#315c50]">
                    The landlord has approved your rental proposal.
                    @if($application->converted_lease_id)
                        A formal lease contract has been generated.
                    @else
                        Next step: The landlord or manager will generate the official lease contract.
                    @endif
                </p>
            </div>
        @endif

        <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
            <!-- Left 2 Cols: Terms & Applicant Information -->
            <div class="md:col-span-2 space-y-8 min-w-0">
                <!-- Proposed Lease Terms -->
                <div class="ere-panel p-6 sm:p-8 space-y-6">
                    <h2 class="text-lg font-semibold text-[#1d1d1f]">Proposed Tenancy Terms</h2>

                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                        <div class="bg-[#f5f5f7] p-3.5 rounded-2xl border border-[#e7e7ea]">
                            <span class="text-[#6e6e73] block">Move-in Date</span>
                            <span class="font-semibold text-[#1d1d1f] text-sm mt-0.5 block">
                                <x-calendar-date :date="$application->desired_move_in_date" />
                            </span>
                        </div>
                        <div class="bg-[#f5f5f7] p-3.5 rounded-2xl border border-[#e7e7ea]">
                            <span class="text-[#6e6e73] block">Duration</span>
                            <span class="font-semibold text-[#1d1d1f] text-sm mt-0.5 block">{{ $application->lease_duration_months }} Months</span>
                        </div>
                        <div class="bg-[#dce8e2]/60 p-3.5 rounded-2xl border border-[#315c50]/20">
                            <span class="text-[#315c50] block">Offered Rent</span>
                            <span class="font-semibold text-[#315c50] text-sm mt-0.5 block">{{ number_format((float) $application->proposed_monthly_rent_etb, 2) }} ETB</span>
                        </div>
                        <div class="bg-[#f5f5f7] p-3.5 rounded-2xl border border-[#e7e7ea]">
                            <span class="text-[#6e6e73] block">Frequency</span>
                            <span class="font-semibold text-[#1d1d1f] text-sm mt-0.5 block capitalize">{{ is_object($application->payment_frequency) ? $application->payment_frequency->label() : ucwords(str_replace('_', ' ', (string) $application->payment_frequency)) }}</span>
                        </div>
                    </div>

                    <div class="text-xs text-[#6e6e73]">
                        <span class="font-medium text-[#1d1d1f]">Planned Occupants:</span>
                        <span class="ml-1 font-semibold text-[#1d1d1f]">{{ $application->occupant_count }} person(s)</span>
                    </div>

                    @if($application->applicant_message)
                        <div class="border-t border-[#e7e7ea] pt-4">
                            <h3 class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1">Message from Applicant</h3>
                            <p class="text-sm text-[#1d1d1f] bg-[#f5f5f7] p-4 rounded-2xl border border-[#e7e7ea] leading-relaxed italic">
                                "{{ $application->applicant_message }}"
                            </p>
                        </div>
                    @endif
                </div>

                <!-- Tenant Profile & Screening Details -->
                <div class="ere-panel p-6 sm:p-8 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 class="text-lg font-semibold text-[#1d1d1f]">Applicant Background</h2>
                        @if($application->tenantProfile?->identity_verified)
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-[#dce8e2] text-[#315c50]">
                                Verified Identity
                            </span>
                        @endif
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                        <div class="border border-[#e7e7ea] bg-[#f5f5f7] rounded-2xl p-3.5">
                            <span class="text-[#6e6e73] block">Applicant Name</span>
                            <span class="font-semibold text-[#1d1d1f] text-sm">{{ $application->tenant?->name ?? 'Applicant' }}</span>
                            <span class="text-[#6e6e73] block mt-0.5">{{ $application->tenant?->phone ?? 'No phone' }}</span>
                        </div>
                        <div class="border border-[#e7e7ea] bg-[#f5f5f7] rounded-2xl p-3.5">
                            <span class="text-[#6e6e73] block">Tenant Identifier</span>
                            <span class="font-mono font-semibold text-[#1d1d1f] text-sm">
                                {{ $application->tenantProfile?->tenant_code ?? 'Not yet assigned' }}
                            </span>
                        </div>
                        <div class="border border-[#e7e7ea] bg-[#f5f5f7] rounded-2xl p-3.5">
                            <span class="text-[#6e6e73] block">Occupation &amp; Employer</span>
                            <span class="font-semibold text-[#1d1d1f]">
                                {{ $application->tenantProfile?->occupation ?? 'Not provided' }}
                            </span>
                            <span class="text-[#6e6e73] block">
                                @ {{ $application->tenantProfile?->employer_name ?? 'Self-employed / Private' }}
                            </span>
                        </div>
                        <div class="border border-[#e7e7ea] bg-[#f5f5f7] rounded-2xl p-3.5">
                            <span class="text-[#6e6e73] block">Monthly Income</span>
                            <span class="font-semibold text-[#1d1d1f] text-sm">
                                @if($application->tenantProfile?->monthly_income_etb)
                                    {{ number_format((float) $application->tenantProfile->monthly_income_etb, 2) }} ETB
                                @else
                                    Undisclosed
                                @endif
                            </span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Col: Target Property Summary -->
            <div class="space-y-6 min-w-0">
                <div class="ere-panel p-6 space-y-4">
                    <h3 class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider">Property Details</h3>
                    <div>
                        <h4 class="font-semibold text-[#1d1d1f] text-base">{{ $application->property?->title ?? 'Target Property' }}</h4>
                        <p class="text-xs text-[#6e6e73] mt-1">{{ $application->property?->address ?? 'Addis Ababa, Ethiopia' }}</p>
                    </div>

                    @if($application->projectUnit)
                        <div class="p-3 rounded-2xl bg-[#f5f5f7] border border-[#e7e7ea] text-xs">
                            <span class="text-[#6e6e73] block">Project Unit</span>
                            <span class="font-semibold text-[#1d1d1f]">Unit {{ $application->projectUnit->unit_number ?? $application->projectUnit->id }}</span>
                        </div>
                    @endif

                    <div class="border-t border-[#e7e7ea] pt-3 text-xs space-y-2">
                        <div class="flex justify-between">
                            <span class="text-[#6e6e73]">Property Owner</span>
                            <span class="font-semibold text-[#1d1d1f]">{{ $application->landlord?->name ?? 'Verified Owner' }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span class="text-[#6e6e73]">Listed Price</span>
                            <span class="font-semibold text-[#1d1d1f]">{{ number_format((float) ($application->property?->price_etb ?? 0), 2) }} ETB</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Review Decision Modal (Alpine.js) -->
        <div
            x-show="reviewModal"
            class="fixed inset-0 z-50 overflow-y-auto bg-[#1d1d1f]/60 backdrop-blur-xs flex items-center justify-center p-4"
            x-cloak
        >
            <div class="ere-panel max-w-md w-full p-6 space-y-6 shadow-xl" @click.away="reviewModal = false">
                <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                    <h3 class="text-base font-semibold text-[#1d1d1f]">
                        Review Rental Application #{{ $application->application_code }}
                    </h3>
                    <button type="button" @click="reviewModal = false" class="text-[#6e6e73] hover:text-[#1d1d1f] text-lg cursor-pointer">&times;</button>
                </div>

                <form method="POST" action="{{ route('rental-applications.review', $application->uuid) }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="decision" :value="decision">

                    <div class="p-3.5 rounded-2xl text-xs font-semibold"
                        :class="decision === 'approve' ? 'bg-[#dce8e2] text-[#315c50]' : (decision === 'reject' ? 'bg-rose-50 text-rose-900 border border-rose-200' : 'bg-[#ece8df] text-[#1d1d1f] border border-[#e7e7ea]')">
                        Selected Action: <span class="capitalize" x-text="decision.replace('_', ' ')"></span>
                    </div>

                    <div x-show="decision === 'reject'">
                        <label for="rejection_reason" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1">
                            Rejection Reason *
                        </label>
                        <textarea
                            id="rejection_reason"
                            name="rejection_reason"
                            rows="2"
                            placeholder="State the reason (e.g. proposed rent below threshold, unit already leased)..."
                            class="ere-input w-full p-3 text-xs"
                        ></textarea>
                    </div>

                    <div>
                        <label for="notes" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1">
                            Review Notes (Optional)
                        </label>
                        <textarea
                            id="notes"
                            name="notes"
                            rows="3"
                            placeholder="Add internal review or applicant communication notes..."
                            class="ere-input w-full p-3 text-xs"
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="reviewModal = false" class="px-5 py-2 rounded-full border border-[#e7e7ea] text-[#1d1d1f] text-xs font-semibold cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-full text-white text-xs font-semibold shadow-xs cursor-pointer transition"
                            :class="decision === 'approve' ? 'bg-[#315c50] hover:bg-[#1d1d1f]' : (decision === 'reject' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-amber-600 hover:bg-amber-700')">
                            Confirm Decision
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
