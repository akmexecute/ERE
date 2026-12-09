<x-app-layout>
    @php
        $statusVal = is_object($application->status) ? $application->status->value : $application->status;
        $statusLbl = is_object($application->status) ? $application->status->label() : ucwords(str_replace('_', ' ', (string) $application->status));
    @endphp
    <div class="min-h-screen bg-[var(--bg)] pb-14 text-[var(--ink)]" x-data="{ reviewModal: false, decision: 'approve' }">
        <!-- Haven Page Hero -->
        <section class="haven-page-hero mb-8">
            <div class="wrap flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="haven-fade">
                    <nav class="haven-breadcrumb mb-2" aria-label="Breadcrumb">
                        <a href="{{ url('/dashboard') }}">Dashboard</a>
                        <span class="opacity-40">/</span>
                        <a href="{{ route('rental-applications.index') }}">Rental Applications</a>
                        <span class="opacity-40">/</span>
                        <span class="text-[var(--ink)] font-semibold">{{ $application->application_code }}</span>
                    </nav>
                    <div class="flex flex-wrap items-center gap-3">
                        <h1 class="text-2xl sm:text-4xl font-bold text-[var(--ink)] tracking-tight font-display">Application #{{ $application->application_code }}</h1>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold
                            @if($statusVal === 'approved') bg-[var(--accent-soft)] text-[var(--accent)]
                            @elseif($statusVal === 'submitted') bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/25
                            @elseif($statusVal === 'document_review') bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/25
                            @elseif($statusVal === 'converted_to_lease') bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]
                            @elseif($statusVal === 'rejected') bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/25
                            @else bg-[var(--surface-2)] text-[var(--muted)] @endif">
                            {{ $statusLbl }}
                        </span>
                    </div>
                    <p class="text-xs text-[var(--muted)] mt-1">Submitted on {{ $application->created_at?->format('M d, Y H:i') ?? 'Recent' }}</p>
                </div>

                <!-- Action Buttons -->
                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    @if($statusVal === 'approved' && !empty($isLandlordOrReviewer) && !$application->converted_lease_id)
                        <form method="POST" action="{{ route('rental-applications.convert', $application->uuid) }}">
                            @csrf
                            <button type="submit" class="btn btn-primary haven-btn-press flex items-center gap-2 text-xs cursor-pointer">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                Convert to Formal Lease
                            </button>
                        </form>
                    @endif

                    @if($application->convertedLease)
                        <a href="{{ route('leases.show', $application->convertedLease->uuid) }}" class="px-4 py-2.5 rounded-full bg-[var(--accent-soft)] hover:bg-[var(--accent)] text-[var(--accent)] hover:text-white text-xs font-semibold transition haven-btn-press">
                            View Generated Lease &rarr;
                        </a>
                    @endif

                    @if(!empty($isLandlordOrReviewer) && in_array($statusVal, ['submitted', 'document_review']))
                        <button
                            type="button"
                            @click="reviewModal = true; decision = 'approve'"
                            class="btn btn-primary haven-btn-press text-xs py-2 px-4 cursor-pointer"
                        >
                            Approve
                        </button>
                        <button
                            type="button"
                            @click="reviewModal = true; decision = 'document_review'"
                            class="px-4 py-2 rounded-full bg-amber-600 hover:bg-amber-700 text-white text-xs font-semibold shadow-xs transition cursor-pointer haven-btn-press"
                        >
                            Request Documents
                        </button>
                        <button
                            type="button"
                            @click="reviewModal = true; decision = 'reject'"
                            class="px-4 py-2 rounded-full bg-rose-600 hover:bg-rose-700 text-white text-xs font-semibold shadow-xs transition cursor-pointer haven-btn-press"
                        >
                            Reject
                        </button>
                    @endif

                    @if(auth()->id() === $application->tenant_id && in_array($statusVal, ['submitted', 'document_review']))
                        <form method="POST" action="{{ route('rental-applications.review', $application->uuid) }}">
                            @csrf
                            <input type="hidden" name="decision" value="withdraw">
                            <button type="submit" onclick="return confirm('Are you sure you want to withdraw this application?')" class="btn haven-btn-press text-xs py-2 px-4 cursor-pointer">
                                Withdraw Application
                            </button>
                        </form>
                    @endif
                </div>
            </div>
        </section>

        <div class="wrap space-y-8">
            <!-- Application Review Banner / Rejection Notice -->
            @if($statusVal === 'rejected' && $application->rejection_reason)
                <div class="haven-card-muted bg-rose-500/10 border-rose-500/25 p-5 text-rose-700 dark:text-rose-300 text-sm space-y-1 haven-fade">
                    <div class="font-semibold flex items-center gap-1.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        Application Rejected
                    </div>
                    <p class="text-xs">Reason: {{ $application->rejection_reason }}</p>
                    @if($application->reviewed_at)
                        <p class="text-[11px] opacity-80">Reviewed on {{ $application->reviewed_at->format('M d, Y') }}</p>
                    @endif
                </div>
            @elseif($statusVal === 'approved')
                <div class="haven-card-muted bg-[var(--accent-soft)] border-[var(--accent)]/25 p-5 text-[var(--accent)] text-sm space-y-1 haven-fade">
                    <div class="font-semibold flex items-center gap-1.5">
                        <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        Application Approved
                    </div>
                    <p class="text-xs text-[var(--ink-2)]">
                        The landlord has approved your rental proposal.
                        @if($application->converted_lease_id)
                            A formal lease contract has been generated.
                        @else
                            Next step: The landlord or manager will generate the official lease contract.
                        @endif
                    </p>
                </div>
            @endif

            <div class="grid grid-cols-1 md:grid-cols-3 gap-8 items-start">
                <!-- Left 2 Cols: Terms & Applicant Information -->
                <div class="md:col-span-2 space-y-8 min-w-0">
                    <!-- Proposed Lease Terms -->
                    <div class="haven-card haven-reveal p-6 sm:p-8 space-y-6">
                        <h2 class="text-lg font-bold text-[var(--ink)] font-display">Proposed Tenancy Terms</h2>

                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs haven-stagger">
                            <div class="haven-card-muted p-3.5">
                                <span class="text-[var(--muted)] block">Move-in Date</span>
                                <span class="font-semibold text-[var(--ink)] text-sm mt-0.5 block">
                                    <x-calendar-date :date="$application->desired_move_in_date" />
                                </span>
                            </div>
                            <div class="haven-card-muted p-3.5">
                                <span class="text-[var(--muted)] block">Duration</span>
                                <span class="font-semibold text-[var(--ink)] text-sm mt-0.5 block">{{ $application->lease_duration_months }} Months</span>
                            </div>
                            <div class="bg-[var(--accent-soft)]/50 p-3.5 rounded-2xl border border-[var(--accent)]/25">
                                <span class="text-[var(--accent)] block">Offered Rent</span>
                                <span class="font-bold text-[var(--accent)] text-sm mt-0.5 block tabular-nums">{{ number_format((float) $application->proposed_monthly_rent_etb, 2) }} ETB</span>
                            </div>
                            <div class="haven-card-muted p-3.5">
                                <span class="text-[var(--muted)] block">Frequency</span>
                                <span class="font-semibold text-[var(--ink)] text-sm mt-0.5 block capitalize">{{ is_object($application->payment_frequency) ? $application->payment_frequency->label() : ucwords(str_replace('_', ' ', (string) $application->payment_frequency)) }}</span>
                            </div>
                        </div>

                        <div class="text-xs text-[var(--muted)]">
                            <span class="font-medium text-[var(--ink)]">Planned Occupants:</span>
                            <span class="ml-1 font-semibold text-[var(--ink)]">{{ $application->occupant_count }} person(s)</span>
                        </div>

                        @if($application->applicant_message)
                            <div class="border-t border-[var(--line)] pt-4">
                                <h3 class="text-xs font-semibold text-[var(--muted)] mb-1.5">Message from Applicant</h3>
                                <p class="text-sm text-[var(--ink)] haven-card-muted p-4 leading-relaxed italic">
                                    "{{ $application->applicant_message }}"
                                </p>
                            </div>
                        @endif
                    </div>

                    <!-- Tenant Profile & Screening Details -->
                    <div class="haven-card haven-reveal p-6 sm:p-8 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h2 class="text-lg font-bold text-[var(--ink)] font-display">Applicant Background</h2>
                            @if($application->tenantProfile?->identity_verified)
                                <span class="haven-pill">
                                    Verified Identity
                                </span>
                            @endif
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs haven-stagger">
                            <div class="haven-card-muted p-4">
                                <span class="text-[var(--muted)] block">Applicant Name</span>
                                <span class="font-semibold text-[var(--ink)] text-sm">{{ $application->tenant?->name ?? 'Applicant' }}</span>
                                <span class="text-[var(--muted)] block mt-0.5">{{ $application->tenant?->phone ?? 'No phone' }}</span>
                            </div>
                            <div class="haven-card-muted p-4">
                                <span class="text-[var(--muted)] block">Tenant Identifier</span>
                                <span class="font-mono font-semibold text-[var(--ink)] text-sm">
                                    {{ $application->tenantProfile?->tenant_code ?? 'Not yet assigned' }}
                                </span>
                            </div>
                            <div class="haven-card-muted p-4">
                                <span class="text-[var(--muted)] block">Occupation &amp; Employer</span>
                                <span class="font-semibold text-[var(--ink)]">
                                    {{ $application->tenantProfile?->occupation ?? 'Not provided' }}
                                </span>
                                <span class="text-[var(--muted)] block">
                                    @ {{ $application->tenantProfile?->employer_name ?? 'Self-employed / Private' }}
                                </span>
                            </div>
                            <div class="haven-card-muted p-4">
                                <span class="text-[var(--muted)] block">Monthly Income</span>
                                <span class="font-semibold text-[var(--ink)] text-sm tabular-nums">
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
                    <div class="haven-card haven-reveal p-6 space-y-4">
                        <h3 class="text-xs font-semibold text-[var(--muted)]">Property Details</h3>
                        <div>
                            <h4 class="font-bold text-[var(--ink)] text-base">{{ $application->property?->title ?? 'Target Property' }}</h4>
                            <p class="text-xs text-[var(--muted)] mt-1">{{ $application->property?->address ?? 'Addis Ababa, Ethiopia' }}</p>
                        </div>

                        @if($application->projectUnit)
                            <div class="p-3 haven-card-muted text-xs">
                                <span class="text-[var(--muted)] block">Project Unit</span>
                                <span class="font-semibold text-[var(--ink)]">Unit {{ $application->projectUnit->unit_number ?? $application->projectUnit->id }}</span>
                            </div>
                        @endif

                        <div class="border-t border-[var(--line)] pt-3 text-xs space-y-2">
                            <div class="flex justify-between">
                                <span class="text-[var(--muted)]">Property Owner</span>
                                <span class="font-semibold text-[var(--ink)]">{{ $application->landlord?->name ?? 'Verified Owner' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-[var(--muted)]">Listed Price</span>
                                <span class="font-semibold text-[var(--ink)] tabular-nums">{{ number_format((float) ($application->property?->price_etb ?? 0), 2) }} ETB</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Review Decision Modal (Alpine.js) -->
        <div
            x-show="reviewModal"
            class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4"
            x-cloak
        >
            <div class="haven-card haven-modal-in max-w-md w-full p-6 space-y-6 shadow-xl" @click.away="reviewModal = false">
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h3 class="text-base font-bold text-[var(--ink)] font-display">
                        Review Rental Application #{{ $application->application_code }}
                    </h3>
                    <button type="button" @click="reviewModal = false" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg cursor-pointer">&times;</button>
                </div>

                <form method="POST" action="{{ route('rental-applications.review', $application->uuid) }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="decision" :value="decision">

                    <div class="p-3.5 rounded-2xl text-xs font-semibold"
                        :class="decision === 'approve' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : (decision === 'reject' ? 'bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/25' : 'haven-card-muted text-[var(--ink)]')">
                        Selected Action: <span class="capitalize" x-text="decision.replace('_', ' ')"></span>
                    </div>

                    <div x-show="decision === 'reject'">
                        <label for="rejection_reason" class="block text-xs font-semibold text-[var(--muted)] mb-1.5">
                            Rejection Reason *
                        </label>
                        <textarea
                            id="rejection_reason"
                            name="rejection_reason"
                            rows="2"
                            placeholder="State the reason (e.g. proposed rent below threshold, unit already leased)..."
                            class="haven-textarea text-xs"
                        ></textarea>
                    </div>

                    <div>
                        <label for="notes" class="block text-xs font-semibold text-[var(--muted)] mb-1.5">
                            Review Notes (Optional)
                        </label>
                        <textarea
                            id="notes"
                            name="notes"
                            rows="3"
                            placeholder="Add internal review or applicant communication notes..."
                            class="haven-textarea text-xs"
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="reviewModal = false" class="btn haven-btn-press text-xs py-2 px-4 cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2.5 rounded-full text-white text-xs font-semibold shadow-xs cursor-pointer transition haven-btn-press"
                            :class="decision === 'approve' ? 'bg-[var(--accent)] hover:opacity-90' : (decision === 'reject' ? 'bg-rose-600 hover:bg-rose-700' : 'bg-amber-600 hover:bg-amber-700')">
                            Confirm Decision
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
