@extends('layouts.app')

@section('content')
<div class="bg-[#f5f5f7] min-h-screen py-10">
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- Top Navigation / Breadcrumb -->
        <div class="flex flex-wrap items-center justify-between gap-2">
            <a href="{{ route('professionals.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-[#6e6e73] hover:text-[#1d1d1f] transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                <span>{{ __('Back to Professional Directory') }}</span>
            </a>
            <span class="text-xs text-[#6e6e73] font-mono">
                {{ __('Booking') }} #{{ $booking->booking_code }}
            </span>
        </div>

        <!-- Success/Error Flash Alerts -->
        @if(session('success'))
            <div class="bg-[#dce8e2] border border-[#315c50]/20 text-[#315c50] p-4 rounded-[18px] text-sm flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="font-bold">✓</span>
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif
        @if(session('error'))
            <div class="bg-rose-50 border border-rose-200 text-rose-800 p-4 rounded-[18px] text-sm flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="text-rose-500 font-bold">✕</span>
                    <span>{{ session('error') }}</span>
                </div>
            </div>
        @endif

        <!-- Booking Header Card -->
        <div class="ere-panel p-6 sm:p-8">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-6 border-b border-[#e7e7ea]">
                <div>
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[#dce8e2] text-[#315c50] mb-2">
                        {{ ucwords(str_replace('_', ' ', $booking->service_category)) }}
                    </span>
                    <h1 class="text-2xl font-bold tracking-tight text-[#1d1d1f]">
                        {{ __('Professional Service Booking') }} #{{ $booking->booking_code }}
                    </h1>
                    <p class="text-xs text-[#6e6e73] mt-1">
                        {{ __('Created on') }} {{ $booking->created_at->format('M d, Y · H:i') }}
                    </p>
                </div>

                <div class="flex flex-col sm:items-end gap-1">
                    @php
                        $statusColors = [
                            'requested' => 'bg-amber-50 text-amber-800 border-amber-200',
                            'accepted' => 'bg-blue-50 text-blue-800 border-blue-200',
                            'scheduled' => 'bg-[#ece8df] text-[#1d1d1f] border-[#e7e7ea]',
                            'report_uploaded' => 'bg-[#dce8e2] text-[#315c50] border-[#315c50]/20',
                            'completed' => 'bg-[#dce8e2] text-[#315c50] border-[#315c50]/20',
                            'cancelled' => 'bg-[#f5f5f7] text-[#6e6e73] border-[#e7e7ea]',
                        ];
                    @endphp
                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider border {{ $statusColors[$booking->status] ?? 'bg-[#f5f5f7] text-[#1d1d1f] border-[#e7e7ea]' }}">
                        {{ str_replace('_', ' ', $booking->status) }}
                    </span>
                    @if($booking->scheduled_site_visit_at)
                        <span class="text-xs text-[#6e6e73]">
                            {{ __('Site Visit:') }} <strong class="text-[#1d1d1f]">{{ \Carbon\Carbon::parse($booking->scheduled_site_visit_at)->format('M d, Y · H:i') }}</strong>
                        </span>
                    @endif
                </div>
            </div>

            <!-- Booking Parties Grid -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-6">
                <!-- Professional Info -->
                <div class="bg-[#f5f5f7] rounded-[18px] p-4 border border-[#e7e7ea]">
                    <h2 class="text-xs font-bold text-[#6e6e73] uppercase tracking-wider mb-2">{{ __('Assigned Professional') }}</h2>
                    <p class="text-sm font-semibold text-[#1d1d1f]">{{ $booking->professionalProfile?->user?->name ?? __('Verified Specialist') }}</p>
                    <p class="text-xs text-[#315c50] font-semibold">{{ ucwords(str_replace('_', ' ', $booking->professionalProfile?->category ?? '')) }}</p>
                    <p class="text-xs text-[#6e6e73] mt-1">{{ __('Licence:') }} <span class="font-mono text-[#1d1d1f]">{{ $booking->professionalProfile?->licence_number ?? 'N/A' }}</span></p>
                    <p class="text-xs text-[#6e6e73] mt-0.5">{{ $booking->professionalProfile?->jurisdiction_region ?? 'National' }}</p>
                </div>

                <!-- Client Info -->
                <div class="bg-[#f5f5f7] rounded-2xl p-4 border border-[#e7e7ea]">
                    <h2 class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-2">{{ __('Client / Requester') }}</h2>
                    <p class="text-sm font-semibold text-[#1d1d1f]">{{ $booking->client?->name ?? __('Platform Client') }}</p>
                    <p class="text-xs text-[#6e6e73]">{{ $booking->client?->email ?? $booking->client?->phone_number }}</p>
                    <p class="text-xs text-[#6e6e73] mt-2">{{ __('Service Delivery Mode:') }} <span class="font-semibold text-[#1d1d1f] capitalize">{{ $booking->service_mode ?? 'On-Site Inspection' }}</span></p>
                </div>

                <!-- Property Reference -->
                <div class="bg-[#f5f5f7] rounded-2xl p-4 border border-[#e7e7ea]">
                    <h2 class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-2">{{ __('Target Property') }}</h2>
                    @if($booking->property)
                        <p class="text-sm font-bold text-[#1d1d1f] truncate">{{ $booking->property->title_en ?? $booking->property->title }}</p>
                        <p class="text-xs text-[#6e6e73]">{{ $booking->property->city?->name_en ?? 'Addis Ababa' }}{{ $booking->property->subcity?->name_en ? ', ' . $booking->property->subcity->name_en : '' }}</p>
                        @php
                            $propertyUrl = ($booking->property->activeListing?->slug && \Illuminate\Support\Facades\Route::has('listings.show'))
                                ? route('listings.show', $booking->property->activeListing->slug)
                                : url('/search');
                        @endphp
                        <a href="{{ $propertyUrl }}" class="text-xs font-semibold text-[#315c50] hover:underline mt-2 inline-block" target="_blank">
                            {{ __('View Property Record') }} ↗
                        </a>
                    @else
                        <p class="text-xs text-slate-500 italic">{{ __('General consultation — No specific property linked.') }}</p>
                    @endif
                </div>
            </div>

            <!-- Scope of Work & Pricing Breakdown -->
            <div class="mt-6 pt-6 border-t border-slate-100 grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <h3 class="text-xs font-bold text-[#6e6e73] uppercase tracking-wider mb-2">{{ __('Scope of Work / Instructions') }}</h3>
                    <div class="bg-[#f5f5f7] p-4 rounded-[16px] border border-[#e7e7ea] text-xs text-[#1d1d1f] leading-relaxed min-h-[80px]">
                        {{ $booking->scope_of_work ?? __('Standard technical inspection and condition assessment.') }}
                    </div>
                </div>

                <div>
                    <h3 class="text-xs font-bold text-[#6e6e73] uppercase tracking-wider mb-2">{{ __('Financial Breakdown') }}</h3>
                    <div class="bg-[#f5f5f7] p-4 rounded-[16px] border border-[#e7e7ea] space-y-1.5 text-xs text-[#1d1d1f]">
                        <div class="flex justify-between">
                            <span>{{ __('Agreed Base Fee:') }}</span>
                            <span class="font-mono">{{ number_format($booking->agreed_price_etb, 2) }} ETB</span>
                        </div>
                        <div class="flex justify-between text-[#6e6e73]">
                            <span>{{ __('ERE Platform Fee (5%):') }}</span>
                            <span class="font-mono">{{ number_format($booking->platform_fee_etb ?? ($booking->agreed_price_etb * 0.05), 2) }} ETB</span>
                        </div>
                        <div class="flex justify-between text-[#6e6e73]">
                            <span>{{ __('Statutory VAT (15%):') }}</span>
                            <span class="font-mono">{{ number_format($booking->vat_fee_etb ?? ($booking->agreed_price_etb * 0.15), 2) }} ETB</span>
                        </div>
                        <div class="border-t border-[#e7e7ea] pt-1.5 flex justify-between font-bold text-[#1d1d1f] text-sm">
                            <span>{{ __('Total Estimated ETB:') }}</span>
                            <span class="font-mono text-[#315c50]">
                                {{ number_format($booking->agreed_price_etb + ($booking->platform_fee_etb ?? ($booking->agreed_price_etb * 0.05)) + ($booking->vat_fee_etb ?? ($booking->agreed_price_etb * 0.15)), 2) }} ETB
                            </span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Inspection Report & Deliverables Section -->
        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
            
            <!-- Structured Inspection Report Card -->
            <div class="ere-panel p-6 flex flex-col justify-between">
                <div>
                    <div class="flex items-center justify-between mb-3">
                        <h2 class="text-base font-bold text-[#1d1d1f] flex items-center gap-2">
                            <span>📋</span>
                            <span>{{ __('Property Inspection Certificate') }}</span>
                        </h2>
                        @if($booking->inspectionReport)
                            <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase
                                {{ $booking->inspectionReport->verdict === 'pass' ? 'bg-[#dce8e2] text-[#315c50]' : ($booking->inspectionReport->verdict === 'conditional_pass' ? 'bg-amber-100 text-amber-800' : 'bg-rose-100 text-rose-800') }}">
                                {{ str_replace('_', ' ', $booking->inspectionReport->verdict) }}
                            </span>
                        @endif
                    </div>

                    @if($booking->inspectionReport)
                        <div class="space-y-3 text-xs text-[#1d1d1f]">
                            <p>{{ __('Report Reference:') }} <span class="font-mono font-bold">{{ $booking->inspectionReport->report_code }}</span></p>
                            <div class="flex items-center gap-3">
                                <div class="p-3 bg-[#dce8e2] rounded-[16px] text-center">
                                    <span class="block text-xl font-extrabold text-[#315c50]">{{ number_format($booking->inspectionReport->overall_score, 1) }}</span>
                                    <span class="text-[10px] text-[#315c50] uppercase">{{ __('Score / 100') }}</span>
                                </div>
                                <div class="text-xs space-y-0.5 text-[#6e6e73]">
                                    <p>{{ __('Structural (35%):') }} <strong class="text-[#1d1d1f]">{{ $booking->inspectionReport->structural_score }}</strong></p>
                                    <p>{{ __('Electrical (25%):') }} <strong class="text-[#1d1d1f]">{{ $booking->inspectionReport->electrical_score }}</strong></p>
                                    <p>{{ __('Plumbing (20%):') }} <strong class="text-[#1d1d1f]">{{ $booking->inspectionReport->plumbing_score }}</strong></p>
                                    <p>{{ __('Roof (20%):') }} <strong class="text-[#1d1d1f]">{{ $booking->inspectionReport->roof_score }}</strong></p>
                                </div>
                            </div>
                            @if($booking->inspectionReport->vl4_eligible)
                                <p class="text-[#315c50] font-semibold flex items-center gap-1">
                                    <span>🛡️</span> {{ __('Eligible for Verification Level 4 (VL4 Inspection Badge)') }}
                                </p>
                            @endif
                        </div>
                    @else
                        <p class="text-xs text-[#6e6e73] py-3">
                            {{ __('No structured inspection report filed yet for this engagement.') }}
                        </p>
                    @endif
                </div>

                <div class="mt-4 pt-4 border-t border-[#e7e7ea] flex items-center gap-2">
                    @if($booking->inspectionReport)
                        <a href="{{ route('services.inspections.show', $booking->inspectionReport->report_code) }}" class="inline-flex items-center justify-center w-full px-4 py-2.5 bg-[#1d1d1f] hover:bg-[#315c50] text-white rounded-full text-xs font-semibold transition-colors">
                            {{ __('View Signed Certificate') }} ↗
                        </a>
                    @elseif($isProfessional && in_array($booking->status, ['accepted', 'scheduled', 'report_uploaded']) && in_array($booking->service_category, ['property_inspector', 'structural_engineer']))
                        <a href="{{ route('services.inspections.create', $booking->booking_code) }}" class="inline-flex items-center justify-center w-full px-4 py-2.5 bg-[#1d1d1f] hover:bg-[#315c50] text-white rounded-full text-xs font-semibold transition-colors">
                            {{ __('Perform Inspection & File Report') }}
                        </a>
                    @else
                        <span class="text-xs text-[#6e6e73] italic">{{ __('Report creation available to assigned inspectors upon schedule.') }}</span>
                    @endif
                </div>
            </div>

            <!-- Deliverable Document Vault Card -->
            <div class="ere-panel p-6 flex flex-col justify-between">
                <div>
                    <h2 class="text-base font-bold text-[#1d1d1f] flex items-center gap-2 mb-3">
                        <span>🔒</span>
                        <span>{{ __('Module 05 Private Document Vault') }}</span>
                    </h2>

                    @if($booking->deliverableDocument)
                        <div class="space-y-2 text-xs text-[#1d1d1f]">
                            <p class="font-bold text-[#1d1d1f]">{{ $booking->deliverableDocument->title }}</p>
                            <p class="text-[#6e6e73]">{{ __('Document Type:') }} {{ $booking->deliverableDocument->document_type }}</p>
                            <p class="text-[#6e6e73] font-mono text-[11px] truncate">{{ __('Vault Hash:') }} {{ $booking->deliverableDocument->versions?->first()?->checksum_sha256 ?? 'Verified' }}</p>
                            <p class="text-[#315c50] font-medium">✓ {{ __('Secured in Private Storage with 5-Minute Temporary Signed URLs') }}</p>
                        </div>
                    @else
                        <p class="text-xs text-[#6e6e73] py-3">
                            {{ __('Final signed deliverables, survey charts, or legal documents will be securely archived here.') }}
                        </p>
                    @endif
                </div>

                <div class="mt-4 pt-4 border-t border-[#e7e7ea] text-xs text-[#6e6e73]">
                    @if($booking->deliverableDocument)
                        <span class="text-xs text-[#1d1d1f] font-semibold">{{ __('Access restricted to authenticated booking parties.') }}</span>
                    @else
                        <span class="italic">{{ __('Deliverable upload unlocked once service work is completed.') }}</span>
                    @endif
                </div>
            </div>
        </div>

        <!-- Workflow Action Buttons -->
        @if($isProfessional || $isClient)
            <div class="ere-panel p-6 sm:p-8">
                <h2 class="text-sm font-semibold text-[#1d1d1f] mb-4">{{ __('Booking Lifecycle Actions') }}</h2>

                <div class="flex flex-wrap items-center gap-3">
                    @if($isProfessional && $booking->status === 'requested')
                        <form action="{{ route('services.bookings.status', $booking->booking_code) }}" method="POST">
                            @csrf
                            <input type="hidden" name="status" value="accepted">
                            <button type="submit" class="px-5 py-2.5 bg-[#315c50] hover:bg-[#1d1d1f] text-white rounded-full text-xs font-semibold transition">
                                {{ __('Accept Booking Request') }}
                            </button>
                        </form>
                    @endif

                    @if($isProfessional && in_array($booking->status, ['accepted', 'scheduled']))
                        <div x-data="{ openScheduleModal: false }">
                            <button @click="openScheduleModal = true" class="px-5 py-2.5 bg-[#1d1d1f] hover:bg-[#315c50] text-white rounded-full text-xs font-semibold transition">
                                {{ __('Schedule Site Visit Date') }}
                            </button>

                            <div x-show="openScheduleModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-[#1d1d1f]/50 backdrop-blur-xs flex items-center justify-center p-4">
                                <div class="ere-panel p-6 sm:p-8 max-w-md w-full space-y-4">
                                    <h4 class="text-sm font-semibold text-[#1d1d1f]">{{ __('Set Scheduled Site Visit') }}</h4>
                                    <form action="{{ route('services.bookings.status', $booking->booking_code) }}" method="POST" class="space-y-4">
                                        @csrf
                                        <input type="hidden" name="status" value="scheduled">
                                        <div>
                                            <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Date & Time') }}</label>
                                            <input type="datetime-local" name="scheduled_site_visit_at" required class="ere-input w-full text-xs px-3 py-2">
                                        </div>
                                        <div class="flex justify-end gap-2">
                                            <button type="button" @click="openScheduleModal = false" class="px-4 py-2 bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f] text-xs font-semibold rounded-full transition">{{ __('Cancel') }}</button>
                                            <button type="submit" class="px-4 py-2 bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold rounded-full transition">{{ __('Confirm Date') }}</button>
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
                            <button type="submit" class="px-5 py-2.5 bg-[#315c50] hover:bg-[#1d1d1f] text-white rounded-full text-xs font-semibold transition">
                                {{ __('Complete Engagement & Release Fees') }}
                            </button>
                        </form>
                    @endif

                    @if(!in_array($booking->status, ['completed', 'cancelled']))
                        <div x-data="{ openCancelModal: false }">
                            <button @click="openCancelModal = true" class="px-5 py-2.5 bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 rounded-full text-xs font-semibold transition">
                                {{ __('Cancel Booking') }}
                            </button>

                            <div x-show="openCancelModal" x-cloak class="fixed inset-0 z-50 overflow-y-auto bg-[#1d1d1f]/50 backdrop-blur-xs flex items-center justify-center p-4">
                                <div class="ere-panel p-6 sm:p-8 max-w-md w-full space-y-4">
                                    <h4 class="text-sm font-semibold text-[#1d1d1f]">{{ __('Confirm Cancellation') }}</h4>
                                    <form action="{{ route('services.bookings.status', $booking->booking_code) }}" method="POST" class="space-y-4">
                                        @csrf
                                        <input type="hidden" name="status" value="cancelled">
                                        <div>
                                            <label class="block text-xs font-semibold text-[#1d1d1f] mb-1">{{ __('Cancellation Reason') }}</label>
                                            <textarea name="cancellation_reason" required rows="3" class="ere-input w-full text-xs p-3" placeholder="{{ __('State the reason for cancellation...') }}"></textarea>
                                        </div>
                                        <div class="flex justify-end gap-2">
                                            <button type="button" @click="openCancelModal = false" class="px-4 py-2 bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f] text-xs font-semibold rounded-full transition">{{ __('Close') }}</button>
                                            <button type="submit" class="px-4 py-2 bg-rose-700 hover:bg-rose-800 text-white text-xs font-semibold rounded-full transition">{{ __('Confirm Cancellation') }}</button>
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
</div>
@endsection

