<x-ere.dashboard-shell
    :title="__('Professional Service Booking') . ' #' . $booking->booking_code"
    :subtitle="__('Created on') . ' ' . $booking->created_at->format('M d, Y · H:i')"
    activeWorkspace="personal"
    activeNav="overview"
    :breadcrumbs="[
        ['label' => __('Professional Directory'), 'url' => route('professionals.index')],
        ['label' => __('Booking') . ' #' . $booking->booking_code]
    ]"
>
    <x-slot:actions>
        <a href="{{ route('professionals.index') }}" class="btn haven-btn-press text-xs whitespace-nowrap">
            &larr; {{ __('Back to Professional Directory') }}
        </a>
    </x-slot:actions>

    <div class="space-y-8 text-[var(--ink)]">

        <!-- Success/Error Flash Alerts -->
        @if(session('success'))
            <div role="status" aria-live="polite" class="haven-card-muted bg-[var(--accent-soft)] border-[var(--accent)]/25 text-[var(--accent)] p-4 text-sm flex items-center gap-2.5 haven-fade">
                <x-ere.icon name="check" />
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div role="alert" class="haven-card-muted bg-rose-500/10 border-rose-500/25 text-rose-700 dark:text-rose-300 p-4 text-sm flex items-center gap-2.5 haven-fade">
                <x-ere.icon name="x" />
                <span>{{ session('error') }}</span>
            </div>
        @endif
        @if($errors->any())
            <div role="alert" class="haven-card-muted bg-rose-500/10 border-rose-500/25 text-rose-700 dark:text-rose-300 p-4 text-sm space-y-1 haven-fade">
                @foreach($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <!-- Booking Header Card -->
        <div class="haven-card haven-reveal p-6 sm:p-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-[var(--line)]">
                <div>
                    <span class="haven-pill mb-2.5">
                        {{ ucwords(str_replace('_', ' ', $booking->service_category)) }}
                    </span>
                    <h1 class="text-2xl sm:text-3xl font-bold tracking-tight text-[var(--ink)] font-display">
                        {{ __('Professional Service Booking') }} #{{ $booking->booking_code }}
                    </h1>
                    <p class="text-xs text-[var(--muted)] mt-1">
                        {{ __('Created on') }} {{ $booking->created_at->format('M d, Y · H:i') }}
                    </p>
                </div>

                <div class="flex flex-col sm:items-end gap-1.5">
                    @php
                        $statusColors = [
                            'requested' => 'bg-amber-500/15 text-amber-700 dark:text-amber-300 border-amber-500/25',
                            'accepted' => 'bg-blue-500/15 text-blue-700 dark:text-blue-300 border-blue-500/25',
                            'scheduled' => 'bg-[var(--surface-2)] text-[var(--ink)] border-[var(--line)]',
                            'report_uploaded' => 'bg-[var(--accent-soft)] text-[var(--accent)] border-[var(--accent)]/25',
                            'completed' => 'bg-[var(--accent-soft)] text-[var(--accent)] border-[var(--accent)]/25',
                            'cancelled' => 'bg-[var(--surface-2)] text-[var(--muted)] border-[var(--line)]',
                        ];
                    @endphp
                    <span class="inline-flex items-center px-3.5 py-1 rounded-full text-xs font-bold uppercase tracking-wider border {{ $statusColors[$booking->status] ?? 'bg-[var(--surface-2)] text-[var(--ink)] border-[var(--line)]' }}">
                        {{ str_replace('_', ' ', $booking->status) }}
                    </span>
                    @if($booking->scheduled_site_visit_at)
                        <span class="text-xs text-[var(--muted)]">
                            {{ __('Site Visit:') }} <strong class="text-[var(--ink)]">{{ \Carbon\Carbon::parse($booking->scheduled_site_visit_at)->format('M d, Y · H:i') }}</strong>
                        </span>
                    @endif
                </div>
            </div>

            <!-- Booking Parties Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5 pt-6 haven-stagger">
                <!-- Professional Info -->
                <div class="haven-card-muted p-4 space-y-1">
                    <h2 class="text-xs font-semibold text-[var(--muted)] mb-2">{{ __('Assigned Professional') }}</h2>
                    <p class="text-sm font-bold text-[var(--ink)]">{{ $booking->professionalProfile?->user?->name ?? __('Verified Specialist') }}</p>
                    <p class="text-xs text-[var(--accent)] font-semibold">{{ ucwords(str_replace('_', ' ', $booking->professionalProfile?->category ?? '')) }}</p>
                    <p class="text-xs text-[var(--muted)] pt-1">{{ __('Licence:') }} <span class="font-mono text-[var(--ink)]">{{ $booking->professionalProfile?->licence_number ?? 'N/A' }}</span></p>
                    <p class="text-xs text-[var(--muted)]">{{ $booking->professionalProfile?->jurisdiction_region ?? 'National' }}</p>
                </div>

                <!-- Client Info -->
                <div class="haven-card-muted p-4 space-y-1">
                    <h2 class="text-xs font-semibold text-[var(--muted)] mb-2">{{ __('Client / Requester') }}</h2>
                    <p class="text-sm font-bold text-[var(--ink)]">{{ $booking->client?->name ?? __('Platform Client') }}</p>
                    <p class="text-xs text-[var(--muted)]">{{ $booking->client?->email ?? $booking->client?->phone_number }}</p>
                    <p class="text-xs text-[var(--muted)] pt-2">{{ __('Service Delivery Mode:') }} <span class="font-semibold text-[var(--ink)] capitalize">{{ $booking->service_mode ?? 'On-Site Inspection' }}</span></p>
                </div>

                <!-- Property Reference -->
                <div class="haven-card-muted p-4 space-y-1">
                    <h2 class="text-xs font-semibold text-[var(--muted)] mb-2">{{ __('Target Property') }}</h2>
                    @if($booking->property)
                        <p class="text-sm font-bold text-[var(--ink)] truncate">{{ $booking->property->title_en ?? $booking->property->title }}</p>
                        <p class="text-xs text-[var(--muted)]">{{ $booking->property->city?->name_en ?? 'Addis Ababa' }}{{ $booking->property->subcity?->name_en ? ', ' . $booking->property->subcity->name_en : '' }}</p>
                        @php
                            $propertyUrl = ($booking->property->activeListing?->slug && \Illuminate\Support\Facades\Route::has('listings.show'))
                                ? route('listings.show', $booking->property->activeListing->slug)
                                : url('/search');
                        @endphp
                        <a href="{{ $propertyUrl }}" class="text-xs font-semibold text-[var(--accent)] hover:underline pt-2 inline-block" target="_blank">
                            {{ __('View Property Record') }} ↗
                        </a>
                    @else
                        <p class="text-xs text-[var(--muted)] italic">{{ __('General consultation — No specific property linked.') }}</p>
                    @endif
                </div>
            </div>

            <!-- Scope of Work & Pricing Breakdown -->
            <div class="mt-6 pt-6 border-t border-[var(--line)] grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h3 class="text-xs font-semibold text-[var(--muted)] mb-2.5">{{ __('Scope of Work / Instructions') }}</h3>
                    <div class="haven-card-muted p-4 text-xs text-[var(--ink-2)] leading-relaxed min-h-[96px]">
                        {{ $booking->scope_of_work ?? __('Standard technical inspection and condition assessment.') }}
                    </div>
                </div>

                <div>
                    <h3 class="text-xs font-semibold text-[var(--muted)] mb-2.5">{{ __('Financial Breakdown') }}</h3>
                    <div class="haven-card-muted p-4 space-y-2 text-xs text-[var(--ink)]">
                        <div class="flex justify-between">
                            <span>{{ __('Agreed Base Fee:') }}</span>
                            <span class="font-mono tabular-nums">{{ number_format($booking->agreed_price_etb, 2) }} ETB</span>
                        </div>
                        <div class="flex justify-between text-[var(--muted)]">
                            <span>{{ __('ERE Platform Fee (5%):') }}</span>
                            <span class="font-mono tabular-nums">{{ number_format($booking->platform_fee_etb ?? ($booking->agreed_price_etb * 0.05), 2) }} ETB</span>
                        </div>
                        <div class="flex justify-between text-[var(--muted)]">
                            <span>{{ __('Statutory VAT (15%):') }}</span>
                            <span class="font-mono tabular-nums">{{ number_format($booking->vat_fee_etb ?? ($booking->agreed_price_etb * 0.15), 2) }} ETB</span>
                        </div>
                        <div class="border-t border-[var(--line)] pt-2 flex justify-between font-bold text-[var(--ink)] text-sm">
                            <span>{{ __('Total Estimated ETB:') }}</span>
                            <span class="font-mono text-[var(--accent)] tabular-nums">
                                {{ number_format($booking->agreed_price_etb + ($booking->platform_fee_etb ?? ($booking->agreed_price_etb * 0.05)) + ($booking->vat_fee_etb ?? ($booking->agreed_price_etb * 0.15)), 2) }} ETB
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Inspection Report & Deliverables Section -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6 haven-stagger">
            
            <!-- Structured Inspection Report Card -->
            <div class="haven-card p-6 sm:p-7 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-base font-bold text-[var(--ink)] flex items-center gap-2">
                            <x-ere.icon name="clipboard-list" class="text-[var(--accent)]" />
                            <span>{{ __('Property Inspection Certificate') }}</span>
                        </h2>
                        @if($booking->inspectionReport)
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase
                                {{ $booking->inspectionReport->verdict === 'pass' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : ($booking->inspectionReport->verdict === 'conditional_pass' ? 'bg-amber-500/15 text-amber-700 dark:text-amber-300' : 'bg-rose-500/15 text-rose-700 dark:text-rose-300') }}">
                                {{ str_replace('_', ' ', $booking->inspectionReport->verdict) }}
                            </span>
                        @endif
                    </div>

                    @if($booking->inspectionReport)
                        <div class="space-y-3 text-xs text-[var(--ink)]">
                            <p>{{ __('Report Reference:') }} <span class="font-mono font-bold">{{ $booking->inspectionReport->report_code }}</span></p>
                            <div class="flex items-center gap-4">
                                <div class="p-3.5 bg-[var(--accent-soft)] border border-[var(--accent)]/20 rounded-2xl text-center">
                                    <span class="block text-xl font-extrabold text-[var(--accent)] tabular-nums">{{ number_format($booking->inspectionReport->overall_score, 1) }}</span>
                                    <span class="text-[10px] text-[var(--accent)] font-medium">{{ __('Score / 100') }}</span>
                                </div>
                                <div class="text-xs space-y-0.5 text-[var(--muted)]">
                                    <p>{{ __('Structural (35%):') }} <strong class="text-[var(--ink)]">{{ $booking->inspectionReport->structural_score }}</strong></p>
                                    <p>{{ __('Electrical (25%):') }} <strong class="text-[var(--ink)]">{{ $booking->inspectionReport->electrical_score }}</strong></p>
                                    <p>{{ __('Plumbing (20%):') }} <strong class="text-[var(--ink)]">{{ $booking->inspectionReport->plumbing_score }}</strong></p>
                                    <p>{{ __('Roof (20%):') }} <strong class="text-[var(--ink)]">{{ $booking->inspectionReport->roof_score }}</strong></p>
                                </div>
                            </div>
                            @if($booking->inspectionReport->vl4_eligible)
                                <p class="text-[var(--accent)] font-semibold flex items-center gap-1.5">
                                    <x-ere.icon name="shield-check" /> {{ __('Eligible for Verification Level 4 (VL4 Inspection Badge)') }}
                                </p>
                            @endif
                        </div>
                    @else
                        <p class="text-xs text-[var(--muted)] py-3">
                            {{ __('No structured inspection report filed yet for this engagement.') }}
                        </p>
                    @endif
                </div>

                <div class="mt-5 pt-4 border-t border-[var(--line)] flex items-center gap-2">
                    @if($booking->inspectionReport)
                        <a href="{{ route('services.inspections.show', $booking->inspectionReport->report_code) }}" class="btn btn-primary w-full justify-center haven-btn-press">
                            {{ __('View Signed Certificate') }} ↗
                        </a>
                    @elseif($isProfessional && in_array($booking->status, ['accepted', 'scheduled', 'report_uploaded']) && in_array($booking->service_category, ['property_inspector', 'structural_engineer']))
                        <a href="{{ route('services.inspections.create', $booking->booking_code) }}" class="btn btn-primary w-full justify-center haven-btn-press">
                            {{ __('Perform Inspection & File Report') }}
                        </a>
                    @else
                        <span class="text-xs text-[var(--muted)] italic">{{ __('Report creation available to assigned inspectors upon schedule.') }}</span>
                    @endif
                </div>
            </div>

            <!-- Deliverable Document Vault Card -->
            <div class="haven-card p-6 sm:p-7 flex flex-col justify-between">
                <div>
                    <h2 class="text-base font-bold text-[var(--ink)] flex items-center gap-2 mb-4">
                        <x-ere.icon name="lock" class="text-[var(--accent)]" />
                        <span>{{ __('Module 05 Private Document Vault') }}</span>
                    </h2>

                    @if($booking->deliverableDocument)
                        <div class="space-y-2 text-xs text-[var(--ink)]">
                            <p class="font-bold text-[var(--ink)]">{{ $booking->deliverableDocument->title }}</p>
                            <p class="text-[var(--muted)]">{{ __('Document Type:') }} {{ $booking->deliverableDocument->document_type }}</p>
                            <p class="text-[var(--muted)] font-mono text-[11px] truncate">{{ __('Vault Hash:') }} {{ $booking->deliverableDocument->versions?->first()?->checksum_sha256 ?? 'Verified' }}</p>
                            <p class="text-[var(--accent)] font-medium inline-flex items-center gap-1.5"><x-ere.icon name="check" /> {{ __('Secured in Private Storage with 5-Minute Temporary Signed URLs') }}</p>
                        </div>
                    @else
                        <p class="text-xs text-[var(--muted)] py-3">
                            {{ __('Final signed deliverables, survey charts, or legal documents will be securely archived here.') }}
                        </p>
                    @endif
                </div>

                <div class="mt-5 pt-4 border-t border-[var(--line)] text-xs text-[var(--muted)]">
                    @if($booking->deliverableDocument)
                        <span class="text-xs text-[var(--ink)] font-semibold">{{ __('Access restricted to authenticated booking parties.') }}</span>
                    @else
                        <span class="italic">{{ __('Deliverable upload unlocked once service work is completed.') }}</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Workflow Action Buttons -->
        @if($isProfessional || $isClient)
            <div class="haven-card haven-reveal p-6 sm:p-7">
                <h2 class="text-sm font-bold text-[var(--ink)] mb-4">{{ __('Booking Lifecycle Actions') }}</h2>

                <div class="flex flex-wrap items-center gap-3">
                    @if($isProfessional && $booking->status === 'requested')
                        <form action="{{ route('services.bookings.status', $booking->booking_code) }}" method="POST">
                            @csrf
                            <input type="hidden" name="status" value="accepted">
                            <button type="submit" class="btn btn-primary haven-btn-press">
                                {{ __('Accept Booking Request') }}
                            </button>
                        </form>
                    @endif

                    @if($isProfessional && in_array($booking->status, ['accepted', 'scheduled']))
                        <div x-data="{ openScheduleModal: @js(old('status') === 'scheduled') }">
                            <button @click="openScheduleModal = true" class="btn btn-primary haven-btn-press">
                                {{ __('Schedule Site Visit Date') }}
                            </button>

                            <div x-show="openScheduleModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
                                <div class="haven-card haven-modal-in p-6 sm:p-8 max-w-md w-full space-y-4">
                                    <h4 class="text-base font-bold text-[var(--ink)] font-display">{{ __('Set Scheduled Site Visit') }}</h4>
                                    <form action="{{ route('services.bookings.status', $booking->booking_code) }}" method="POST" class="space-y-4">
                                        @csrf
                                        <input type="hidden" name="status" value="scheduled">
                                        <div>
                                            <label for="scheduled_site_visit_at" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Date & Time') }}</label>
                                            <input id="scheduled_site_visit_at" type="datetime-local" name="scheduled_site_visit_at" value="{{ old('scheduled_site_visit_at') }}" required class="haven-input text-xs">
                                        </div>
                                        <div class="flex justify-end gap-2">
                                            <button type="button" @click="openScheduleModal = false" class="btn haven-btn-press">{{ __('Cancel') }}</button>
                                            <button type="submit" class="btn btn-primary haven-btn-press">{{ __('Confirm Date') }}</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if($isProfessional && $booking->status === 'report_uploaded')
                        <form action="{{ route('services.bookings.status', $booking->booking_code) }}" method="POST">
                            @csrf
                            <input type="hidden" name="status" value="completed">
                            <button type="submit" class="btn btn-primary haven-btn-press">
                                {{ __('Complete Engagement & Release Fees') }}
                            </button>
                        </form>
                    @endif

                    @if(!in_array($booking->status, ['completed', 'cancelled']))
                        <div x-data="{ openCancelModal: @js(old('status') === 'cancelled') }">
                            <button @click="openCancelModal = true" class="px-5 py-2.5 bg-rose-500/10 hover:bg-rose-500/20 text-rose-700 dark:text-rose-300 border border-rose-500/25 rounded-full text-xs font-semibold transition haven-btn-press">
                                {{ __('Cancel Booking') }}
                            </button>

                            <div x-show="openCancelModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-black/50 backdrop-blur-xs flex items-center justify-center p-4">
                                <div class="haven-card haven-modal-in p-6 sm:p-8 max-w-md w-full space-y-4">
                                    <h4 class="text-base font-bold text-[var(--ink)] font-display">{{ __('Confirm Cancellation') }}</h4>
                                    <form action="{{ route('services.bookings.status', $booking->booking_code) }}" method="POST" class="space-y-4">
                                        @csrf
                                        <input type="hidden" name="status" value="cancelled">
                                        <div>
                                            <label for="cancellation_reason" class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Cancellation Reason') }}</label>
                                            <textarea id="cancellation_reason" name="cancellation_reason" required rows="3" class="haven-textarea text-xs" placeholder="{{ __('State the reason for cancellation...') }}">{{ old('cancellation_reason') }}</textarea>
                                        </div>
                                        <div class="flex justify-end gap-2">
                                            <button type="button" @click="openCancelModal = false" class="btn haven-btn-press">{{ __('Close') }}</button>
                                            <button type="submit" class="px-5 py-2.5 bg-rose-700 hover:bg-rose-800 text-white text-xs font-semibold rounded-full transition haven-btn-press">{{ __('Confirm Cancellation') }}</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        @endif

    </div>
</x-ere.dashboard-shell>

