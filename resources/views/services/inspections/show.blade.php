@extends('layouts.app')

@section('content')
<div class="bg-[#f5f5f7] min-h-screen py-10">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

        <!-- Top Breadcrumbs -->
        <div class="flex items-center justify-between">
            @if($report->serviceBooking)
                <a href="{{ route('services.bookings.show', $report->serviceBooking->booking_code) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>{{ __('Back to Service Booking') }} #{{ $report->serviceBooking->booking_code }}</span>
                </a>
            @else
                <a href="{{ route('professionals.index') }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-slate-600 hover:text-slate-900 transition-colors">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                    </svg>
                    <span>{{ __('Back to Directory') }}</span>
                </a>
            @endif

            <span class="text-xs text-slate-400 font-mono">{{ $report->report_code }}</span>
        </div>

        <!-- Success Flash -->
        @if(session('success'))
            <div class="bg-emerald-50 border border-emerald-200 text-emerald-800 p-4 rounded-ere-md text-sm flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <span class="text-emerald-500 font-bold">✓</span>
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif

        <!-- Official Certificate Box -->
        <div class="ere-panel p-8 sm:p-12 relative overflow-hidden">
            <!-- Background seal watermark -->
            <div class="absolute -right-12 -bottom-12 w-64 h-64 border-8 border-slate-100 rounded-full flex items-center justify-center opacity-40 pointer-events-none">
                <span class="text-6xl font-black text-slate-300">ERE</span>
            </div>

            <!-- Certificate Header -->
            <div class="border-b border-[#e7e7ea] pb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <span class="text-lg">🇪🇹</span>
                        <span class="text-xs font-bold uppercase tracking-widest text-slate-500">{{ __('Ethiopian Real Estate Platform') }}</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold font-display text-slate-900">
                        {{ __('OFFICIAL PROPERTY INSPECTION CERTIFICATE') }}
                    </h1>
                    <p class="text-xs text-slate-500 mt-1">
                        {{ __('Standard Technical Audit & Condition Verification under Ethiopian Proclamation Guidelines') }}
                    </p>
                </div>

                <div class="sm:text-right">
                    <span class="text-[11px] uppercase font-bold text-slate-400 block">{{ __('Certificate No.') }}</span>
                    <span class="font-mono text-base font-extrabold text-slate-900">{{ $report->report_code }}</span>
                    <span class="text-[11px] text-slate-500 block mt-1">
                        {{ __('Issued:') }} {{ $report->signed_at ? \Carbon\Carbon::parse($report->signed_at)->format('d M Y · H:i') : $report->created_at->format('d M Y') }}
                    </span>
                </div>
            </div>

            <!-- Verdict & Overall Score Hero -->
            <div class="py-8 border-b border-slate-100 grid grid-cols-1 md:grid-cols-3 gap-6 items-center">
                
                <!-- Score Display -->
                <div class="p-6 rounded-ere-lg bg-slate-50 border border-slate-200 text-center">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1">{{ __('Composite Score') }}</span>
                    <div class="text-5xl font-black font-mono text-emerald-800">
                        {{ number_format($report->overall_score, 1) }}
                    </div>
                    <span class="text-xs text-slate-500 font-medium">/ 100 {{ __('Total Points') }}</span>
                </div>

                <!-- Verdict Badge -->
                <div class="p-6 rounded-ere-lg border text-center flex flex-col items-center justify-center
                    {{ $report->verdict === 'pass' ? 'bg-emerald-50 border-emerald-300 text-emerald-900' : ($report->verdict === 'conditional_pass' ? 'bg-amber-50 border-amber-300 text-amber-900' : 'bg-rose-50 border-rose-300 text-rose-900') }}">
                    <span class="text-xs font-bold uppercase tracking-wider block mb-1 opacity-75">{{ __('Inspection Verdict') }}</span>
                    <span class="text-2xl font-black uppercase tracking-wide">
                        {{ str_replace('_', ' ', $report->verdict) }}
                    </span>
                    <span class="text-xs mt-2 font-medium">
                        {{ $report->verdict === 'pass' ? __('Approved for habitation and standard transactions.') : ($report->verdict === 'conditional_pass' ? __('Minor remediations recommended prior to closing.') : __('Critical defects detected. Remediation required.')) }}
                    </span>
                </div>

                <!-- VL4 Badge & Status -->
                <div class="p-6 rounded-ere-lg bg-slate-50 border border-slate-200 text-center flex flex-col items-center justify-center">
                    <span class="text-xs font-bold text-slate-500 uppercase tracking-wider block mb-1">{{ __('ERE Verification Level') }}</span>
                    @if($report->vl4_eligible)
                        <div class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-indigo-100 text-indigo-900 border border-indigo-300 my-1">
                            <span>🛡️</span>
                            <span>{{ __('VL4 Inspected') }}</span>
                        </div>
                        <span class="text-[11px] text-emerald-700 font-semibold mt-1">{{ __('Eligible for Premier Listing Trust Badge') }}</span>
                    @else
                        <span class="text-xs text-slate-500 font-medium my-1">{{ __('Standard Technical Tier') }}</span>
                        <span class="text-[11px] text-slate-400">{{ __('Requires ≥85 score & ≥70 subscore for VL4') }}</span>
                    @endif
                </div>
            </div>

            <!-- Subsystems Breakdown (4 categories) -->
            <div class="py-8 border-b border-slate-100 space-y-4">
                <h3 class="text-xs font-bold text-slate-500 uppercase tracking-wider">{{ __('Technical Subsystem Scores Breakdown') }}</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                    <!-- Structural -->
                    <div class="p-4 rounded-ere-md border border-slate-200 bg-white space-y-2">
                        <div class="flex justify-between items-center text-xs">
                            <span class="font-bold text-slate-700">🏛️ {{ __('Structural') }}</span>
                            <span class="text-slate-400 font-mono">35%</span>
                        </div>
                        <div class="text-2xl font-extrabold font-mono text-slate-900">{{ number_format($report->structural_score, 1) }}</div>
                        <div class="w-full bg-[#f5f5f7] rounded-full h-1.5">
                            <div class="bg-[#315c50] h-1.5 rounded-full" style="width: {{ min(100, $report->structural_score) }}%"></div>
                        </div>
                    </div>

                    <!-- Electrical -->
                    <div class="p-4 rounded-[18px] border border-[#e7e7ea] bg-white space-y-2">
                        <div class="flex justify-between items-center text-xs">
                            <span class="font-semibold text-[#1d1d1f]">⚡ {{ __('Electrical') }}</span>
                            <span class="text-[#6e6e73] font-mono">25%</span>
                        </div>
                        <div class="text-2xl font-extrabold font-mono text-[#1d1d1f]">{{ number_format($report->electrical_score, 1) }}</div>
                        <div class="w-full bg-[#f5f5f7] rounded-full h-1.5">
                            <div class="bg-[#315c50] h-1.5 rounded-full" style="width: {{ min(100, $report->electrical_score) }}%"></div>
                        </div>
                    </div>

                    <!-- Plumbing -->
                    <div class="p-4 rounded-[18px] border border-[#e7e7ea] bg-white space-y-2">
                        <div class="flex justify-between items-center text-xs">
                            <span class="font-semibold text-[#1d1d1f]">🚰 {{ __('Plumbing') }}</span>
                            <span class="text-[#6e6e73] font-mono">20%</span>
                        </div>
                        <div class="text-2xl font-extrabold font-mono text-[#1d1d1f]">{{ number_format($report->plumbing_score, 1) }}</div>
                        <div class="w-full bg-[#f5f5f7] rounded-full h-1.5">
                            <div class="bg-[#315c50] h-1.5 rounded-full" style="width: {{ min(100, $report->plumbing_score) }}%"></div>
                        </div>
                    </div>

                    <!-- Roof -->
                    <div class="p-4 rounded-[18px] border border-[#e7e7ea] bg-white space-y-2">
                        <div class="flex justify-between items-center text-xs">
                            <span class="font-semibold text-[#1d1d1f]">🏠 {{ __('Roof') }}</span>
                            <span class="text-[#6e6e73] font-mono">20%</span>
                        </div>
                        <div class="text-2xl font-extrabold font-mono text-[#1d1d1f]">{{ number_format($report->roof_score, 1) }}</div>
                        <div class="w-full bg-[#f5f5f7] rounded-full h-1.5">
                            <div class="bg-[#315c50] h-1.5 rounded-full" style="width: {{ min(100, $report->roof_score) }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Property & Parties Meta -->
            <div class="py-8 border-b border-[#e7e7ea] grid grid-cols-1 md:grid-cols-2 gap-8 text-xs text-[#1d1d1f]">
                <div class="space-y-3">
                    <h3 class="font-bold text-[#6e6e73] uppercase tracking-wider">{{ __('Property Audited') }}</h3>
                    <p class="text-sm font-bold text-[#1d1d1f]">{{ $report->property?->title_en ?? $report->property?->title ?? __('Unspecified Property') }}</p>
                    <p class="text-[#6e6e73]">{{ $report->property?->city?->name_en ?? $report->property?->city ?? 'Addis Ababa' }} · {{ $report->property?->subcity?->name_en ?? $report->property?->subcity ?? '' }}</p>
                    <p class="text-[#6e6e73]">{{ __('Property Ref:') }} <span class="font-mono text-[#1d1d1f]">{{ $report->property?->id }}</span></p>
                    
                    @if($report->estimated_repair_cost_etb > 0)
                        <div class="pt-2">
                            <span class="text-[#6e6e73] block">{{ __('Estimated Repair / Remediation Cost:') }}</span>
                            <span class="font-bold font-mono text-base text-amber-700">{{ number_format($report->estimated_repair_cost_etb, 2) }} ETB</span>
                        </div>
                    @else
                        <div class="pt-2 text-[#315c50] font-semibold">
                            ✓ {{ __('No major corrective repairs required.') }}
                        </div>
                    @endif
                </div>

                <div class="space-y-3">
                    <h3 class="font-bold text-[#6e6e73] uppercase tracking-wider">{{ __('Certified Inspector') }}</h3>
                    <p class="text-sm font-bold text-[#1d1d1f]">{{ $report->inspector?->name ?? __('Registered Engineer') }}</p>
                    <p class="text-[#6e6e73]">{{ __('Licence:') }} <span class="font-mono font-bold text-[#1d1d1f]">{{ $report->serviceBooking?->professionalProfile?->licence_number ?? __('Verified Official') }}</span></p>
                    <p class="text-[#6e6e73]">{{ __('Specialization:') }} {{ ucwords(str_replace('_', ' ', $report->serviceBooking?->professionalProfile?->category ?? 'Property Inspector')) }}</p>
                </div>
            </div>

            <!-- Notes & Findings -->
            @if($report->professional_notes)
                <div class="py-6 border-b border-[#e7e7ea]">
                    <h3 class="text-xs font-bold text-[#6e6e73] uppercase tracking-wider mb-2">{{ __('Inspector Findings & Recommendations') }}</h3>
                    <p class="text-xs text-[#1d1d1f] leading-relaxed bg-[#f5f5f7] p-4 rounded-[18px] border border-[#e7e7ea]">
                        {{ $report->professional_notes }}
                    </p>
                </div>
            @endif

            <!-- Cryptographic Signature Block -->
            <div class="pt-8">
                <div class="bg-[#ece8df] text-[#1d1d1f] rounded-[24px] border border-[#e7e7ea] p-6 space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="text-[#315c50]">🔏</span>
                            <span class="text-xs font-bold uppercase tracking-wider text-[#1d1d1f]">{{ __('Cryptographic Attestation & Tamper-Evident Seal') }}</span>
                        </div>
                        <span class="text-[10px] bg-white text-[#1d1d1f] border border-[#e7e7ea] px-2.5 py-0.5 rounded-full font-mono">SHA-256 HMAC</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs font-mono text-[#1d1d1f]">
                        <div class="space-y-1">
                            <span class="text-[#6e6e73] text-[11px] block">{{ __('Electronic Signature Hash') }}</span>
                            <p class="break-all text-[11px] text-[#315c50] bg-white p-2.5 rounded-[12px] border border-[#e7e7ea]">
                                {{ $report->electronic_signature_hash ?? 'N/A' }}
                            </p>
                        </div>
                        <div class="space-y-1">
                            <span class="text-[#6e6e73] text-[11px] block">{{ __('Module 05 Document Vault Archival') }}</span>
                            <p class="break-all text-[11px] text-[#1d1d1f] bg-white p-2.5 rounded-[12px] border border-[#e7e7ea]">
                                {{ __('Vault ID:') }} {{ $report->signed_document_id ?? 'SEC-DOC-VAULT' }} · {{ __('Status: Tamper-Evident Immutable') }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-3 border-t border-[#e7e7ea]">
                        <span class="text-[11px] text-[#6e6e73]">
                            {{ __('Signed electronically by authorized professional inspector on') }} {{ $report->signed_at ?? $report->created_at }}
                        </span>

                        @if($signedUrl)
                            <a href="{{ $signedUrl }}" target="_blank" class="inline-flex items-center justify-center gap-1.5 px-5 py-2 bg-[#1d1d1f] hover:bg-[#315c50] text-white rounded-full text-xs font-semibold transition-colors">
                                <span>📥</span>
                                <span>{{ __('Download Vault Certificate (5-Min Signed Link)') }}</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>

        </div>

    </div>
</div>
@endsection

