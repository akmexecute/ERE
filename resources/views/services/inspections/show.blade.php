<x-ere.dashboard-shell
    :title="__('OFFICIAL PROPERTY INSPECTION CERTIFICATE')"
    :subtitle="__('Standard Technical Audit & Condition Verification under Ethiopian Proclamation Guidelines')"
    activeWorkspace="agent"
    activeNav="overview"
    :breadcrumbs="[
        $report->serviceBooking
            ? ['label' => __('Booking') . ' #' . $report->serviceBooking->booking_code, 'url' => route('services.bookings.show', $report->serviceBooking->booking_code)]
            : ['label' => __('Directory'), 'url' => route('professionals.index')],
        ['label' => $report->report_code]
    ]"
>
    <x-slot:actions>
        <div class="flex items-center gap-2 shrink-0">
            @if($report->serviceBooking)
                <a href="{{ route('services.bookings.show', $report->serviceBooking->booking_code) }}" class="btn haven-btn-press text-xs whitespace-nowrap">
                    &larr; {{ __('Back to Service Booking') }} #{{ $report->serviceBooking->booking_code }}
                </a>
            @else
                <a href="{{ route('professionals.index') }}" class="btn haven-btn-press text-xs whitespace-nowrap">
                    &larr; {{ __('Back to Directory') }}
                </a>
            @endif
        </div>
    </x-slot:actions>

    <div class="space-y-8 haven-fade text-[var(--ink)]">

        <!-- Success Flash -->
        @if(session('success'))
            <div class="bg-[var(--accent-soft)] border border-[var(--accent)]/25 text-[var(--accent)] p-4 rounded-[18px] text-sm flex items-center justify-between">
                <div class="flex items-center gap-2">
                    <x-ere.icon name="check" />
                    <span>{{ session('success') }}</span>
                </div>
            </div>
        @endif

        <!-- Official Certificate Box -->
        <div class="haven-card p-8 sm:p-12 relative overflow-hidden">
            <div class="absolute -right-12 -bottom-12 w-64 h-64 border-8 border-[var(--line)] rounded-full flex items-center justify-center opacity-30 pointer-events-none">
                <span class="text-6xl font-black text-[var(--muted)]">ERE</span>
            </div>

            <!-- Certificate Header -->
            <div class="border-b border-[var(--line)] pb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <div class="flex items-center gap-2 mb-1">
                        <x-ere.icon name="shield-check" class="text-[var(--accent)]" />
                        <span class="text-xs font-bold uppercase tracking-widest text-[var(--muted)]">{{ __('Ethiopian Real Estate Platform') }}</span>
                    </div>
                    <h1 class="text-2xl sm:text-3xl font-extrabold text-[var(--ink)] tracking-tight">
                        {{ __('OFFICIAL PROPERTY INSPECTION CERTIFICATE') }}
                    </h1>
                    <p class="text-xs text-[var(--muted)] mt-1">
                        {{ __('Standard Technical Audit & Condition Verification under Ethiopian Proclamation Guidelines') }}
                    </p>
                </div>

                <div class="sm:text-right">
                    <span class="text-[11px] uppercase font-bold text-[var(--muted)] block">{{ __('Certificate No.') }}</span>
                    <span class="font-mono text-base font-extrabold text-[var(--ink)]">{{ $report->report_code }}</span>
                    <span class="text-[11px] text-[var(--muted)] block mt-1">
                        {{ __('Issued:') }} {{ $report->signed_at ? \Carbon\Carbon::parse($report->signed_at)->format('d M Y · H:i') : $report->created_at->format('d M Y') }}
                    </span>
                </div>
            </div>

            <!-- Verdict & Overall Score Hero -->
            <div class="py-8 border-b border-[var(--line)] grid grid-cols-1 md:grid-cols-3 gap-6 items-center haven-stagger">
                
                <!-- Score Display -->
                <div class="p-6 rounded-[20px] bg-[var(--surface-2)] border border-[var(--line)] text-center">
                    <span class="text-xs font-bold text-[var(--muted)] uppercase tracking-wider block mb-1">{{ __('Composite Score') }}</span>
                    <div class="text-5xl font-black font-mono text-[var(--accent)]">
                        {{ number_format($report->overall_score, 1) }}
                    </div>
                    <span class="text-xs text-[var(--muted)] font-medium">/ 100 {{ __('Total Points') }}</span>
                </div>

                <!-- Verdict Badge -->
                <div class="p-6 rounded-[20px] border text-center flex flex-col items-center justify-center
                    {{ $report->verdict === 'pass' ? 'bg-[var(--accent-soft)] border-[var(--accent)]/30 text-[var(--accent)]' : ($report->verdict === 'conditional_pass' ? 'bg-amber-500/10 border-amber-500/30 text-amber-800 dark:text-amber-300' : 'bg-rose-500/10 border-rose-500/30 text-rose-800 dark:text-rose-300') }}">
                    <span class="text-xs font-bold uppercase tracking-wider block mb-1 opacity-75">{{ __('Inspection Verdict') }}</span>
                    <span class="text-2xl font-black uppercase tracking-wide">
                        {{ str_replace('_', ' ', $report->verdict) }}
                    </span>
                    <span class="text-xs mt-2 font-medium">
                        {{ $report->verdict === 'pass' ? __('Approved for habitation and standard transactions.') : ($report->verdict === 'conditional_pass' ? __('Minor remediations recommended prior to closing.') : __('Critical defects detected. Remediation required.')) }}
                    </span>
                </div>

                <!-- VL4 Badge & Status -->
                <div class="p-6 rounded-[20px] bg-[var(--surface-2)] border border-[var(--line)] text-center flex flex-col items-center justify-center">
                    <span class="text-xs font-bold text-[var(--muted)] uppercase tracking-wider block mb-1">{{ __('ERE Verification Level') }}</span>
                    @if($report->vl4_eligible)
                        <div class="haven-pill inline-flex items-center gap-1 my-1">
                            <x-ere.icon name="shield-check" />
                            <span>{{ __('VL4 Inspected') }}</span>
                        </div>
                        <span class="text-[11px] text-emerald-700 font-semibold mt-1">{{ __('Eligible for Premier Listing Trust Badge') }}</span>
                    @else
                        <span class="text-xs text-[var(--muted)] font-medium my-1">{{ __('Standard Technical Tier') }}</span>
                        <span class="text-[11px] text-[var(--muted)]">{{ __('Requires ≥85 score & ≥70 subscore for VL4') }}</span>
                    @endif
                </div>
            </div>

            <!-- Subsystems Breakdown (4 categories) -->
            <div class="py-8 border-b border-[var(--line)] space-y-4">
                <h3 class="text-xs font-semibold text-[var(--muted)] tracking-wide">{{ __('Technical Subsystem Scores Breakdown') }}</h3>

                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 haven-stagger">
                    <!-- Structural -->
                    <div class="haven-card-muted p-4 space-y-2.5">
                        <div class="flex justify-between items-center text-xs">
                            <span class="font-semibold text-[var(--ink)] inline-flex items-center gap-1.5"><x-ere.icon name="landmark" class="text-[var(--accent)]" /> {{ __('Structural') }}</span>
                            <span class="text-[var(--muted)] font-mono">35%</span>
                        </div>
                        <div class="text-2xl font-extrabold font-mono text-[var(--ink)] tabular-nums">{{ number_format($report->structural_score, 1) }}</div>
                        <div class="w-full bg-[var(--surface)] border border-[var(--line)] rounded-full h-2 overflow-hidden">
                            <div class="bg-[var(--accent)] h-full rounded-full haven-progress-fill" style="width: {{ min(100, $report->structural_score) }}%"></div>
                        </div>
                    </div>

                    <!-- Electrical -->
                    <div class="haven-card-muted p-4 space-y-2.5">
                        <div class="flex justify-between items-center text-xs">
                            <span class="font-semibold text-[var(--ink)] inline-flex items-center gap-1.5"><x-ere.icon name="zap" class="text-[var(--accent)]" /> {{ __('Electrical') }}</span>
                            <span class="text-[var(--muted)] font-mono">25%</span>
                        </div>
                        <div class="text-2xl font-extrabold font-mono text-[var(--ink)] tabular-nums">{{ number_format($report->electrical_score, 1) }}</div>
                        <div class="w-full bg-[var(--surface)] border border-[var(--line)] rounded-full h-2 overflow-hidden">
                            <div class="bg-[var(--accent)] h-full rounded-full haven-progress-fill" style="width: {{ min(100, $report->electrical_score) }}%"></div>
                        </div>
                    </div>

                    <!-- Plumbing -->
                    <div class="haven-card-muted p-4 space-y-2.5">
                        <div class="flex justify-between items-center text-xs">
                            <span class="font-semibold text-[var(--ink)] inline-flex items-center gap-1.5"><x-ere.icon name="droplet" class="text-[var(--accent)]" /> {{ __('Plumbing') }}</span>
                            <span class="text-[var(--muted)] font-mono">20%</span>
                        </div>
                        <div class="text-2xl font-extrabold font-mono text-[var(--ink)] tabular-nums">{{ number_format($report->plumbing_score, 1) }}</div>
                        <div class="w-full bg-[var(--surface)] border border-[var(--line)] rounded-full h-2 overflow-hidden">
                            <div class="bg-[var(--accent)] h-full rounded-full haven-progress-fill" style="width: {{ min(100, $report->plumbing_score) }}%"></div>
                        </div>
                    </div>

                    <!-- Roof -->
                    <div class="haven-card-muted p-4 space-y-2.5">
                        <div class="flex justify-between items-center text-xs">
                            <span class="font-semibold text-[var(--ink)] inline-flex items-center gap-1.5"><x-ere.icon name="home" class="text-[var(--accent)]" /> {{ __('Roof') }}</span>
                            <span class="text-[var(--muted)] font-mono">20%</span>
                        </div>
                        <div class="text-2xl font-extrabold font-mono text-[var(--ink)] tabular-nums">{{ number_format($report->roof_score, 1) }}</div>
                        <div class="w-full bg-[var(--surface)] border border-[var(--line)] rounded-full h-2 overflow-hidden">
                            <div class="bg-[var(--accent)] h-full rounded-full haven-progress-fill" style="width: {{ min(100, $report->roof_score) }}%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Property & Parties Meta -->
            <div class="py-8 border-b border-[var(--line)] grid grid-cols-1 md:grid-cols-2 gap-8 text-xs text-[var(--ink)]">
                <div class="space-y-2.5">
                    <h3 class="font-semibold text-[var(--muted)] tracking-wide">{{ __('Property Audited') }}</h3>
                    <p class="text-sm font-bold text-[var(--ink)]">{{ $report->property?->title_en ?? $report->property?->title ?? __('Unspecified Property') }}</p>
                    <p class="text-[var(--muted)]">{{ $report->property?->city?->name_en ?? $report->property?->city ?? 'Addis Ababa' }} · {{ $report->property?->subcity?->name_en ?? $report->property?->subcity ?? '' }}</p>
                    <p class="text-[var(--muted)]">{{ __('Property Ref:') }} <span class="font-mono text-[var(--ink)]">{{ $report->property?->id }}</span></p>
                    
                    @if($report->estimated_repair_cost_etb > 0)
                        <div class="pt-2">
                            <span class="text-[var(--muted)] block">{{ __('Estimated Repair / Remediation Cost:') }}</span>
                            <span class="font-bold font-mono text-base text-amber-600 dark:text-amber-400">{{ number_format($report->estimated_repair_cost_etb, 2) }} ETB</span>
                        </div>
                    @else
                        <div class="pt-2 text-[var(--accent)] font-semibold inline-flex items-center gap-1.5">
                            <x-ere.icon name="check" />
                            <span>{{ __('No major corrective repairs required.') }}</span>
                        </div>
                    @endif
                </div>

                <div class="space-y-2.5">
                    <h3 class="font-semibold text-[var(--muted)] tracking-wide">{{ __('Certified Inspector') }}</h3>
                    <p class="text-sm font-bold text-[var(--ink)]">{{ $report->inspector?->name ?? __('Registered Engineer') }}</p>
                    <p class="text-[var(--muted)]">{{ __('Licence:') }} <span class="font-mono font-semibold text-[var(--ink)]">{{ $report->serviceBooking?->professionalProfile?->licence_number ?? __('Verified Official') }}</span></p>
                    <p class="text-[var(--muted)]">{{ __('Specialization:') }} {{ ucwords(str_replace('_', ' ', $report->serviceBooking?->professionalProfile?->category ?? 'Property Inspector')) }}</p>
                </div>
            </div>

            <!-- Notes & Findings -->
            @if($report->professional_notes)
                <div class="py-6 border-b border-[var(--line)]">
                    <h3 class="text-xs font-semibold text-[var(--muted)] tracking-wide mb-2.5">{{ __('Inspector Findings & Recommendations') }}</h3>
                    <p class="text-sm text-[var(--ink-2)] leading-relaxed haven-card-muted p-4 sm:p-5">
                        {{ $report->professional_notes }}
                    </p>
                </div>
            @endif

            <!-- Cryptographic Signature Block -->
            <div class="pt-8">
                <div class="bg-gradient-to-br from-[#091829] via-[#0e2238] to-[#173454] text-white rounded-[24px] border border-white/10 p-6 sm:p-7 space-y-5 shadow-md">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2.5">
                            <span class="inline-flex h-8 w-8 items-center justify-center rounded-full bg-white/10 text-[#ff8e66]"><x-ere.icon name="lock-keyhole" /></span>
                            <span class="text-xs font-bold tracking-wide text-white">{{ __('Cryptographic Attestation & Tamper-Evident Seal') }}</span>
                        </div>
                        <span class="text-[11px] bg-white/10 text-white border border-white/15 px-3 py-0.5 rounded-full font-mono">SHA-256 HMAC</span>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-xs font-mono">
                        <div class="space-y-1.5">
                            <span class="text-white/65 text-[11px] block font-sans">{{ __('Electronic Signature Hash') }}</span>
                            <p class="break-all text-[11px] text-[#ff8e66] bg-black/30 p-3 rounded-xl border border-white/10">
                                {{ $report->electronic_signature_hash ?? 'N/A' }}
                            </p>
                        </div>
                        <div class="space-y-1.5">
                            <span class="text-white/65 text-[11px] block font-sans">{{ __('Module 05 Document Vault Archival') }}</span>
                            <p class="break-all text-[11px] text-white bg-black/30 p-3 rounded-xl border border-white/10">
                                {{ __('Vault ID:') }} {{ $report->signed_document_id ?? 'SEC-DOC-VAULT' }} · {{ __('Status: Tamper-Evident Immutable') }}
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 pt-3 border-t border-white/10">
                        <span class="text-xs text-white/65">
                            {{ __('Signed electronically by authorized professional inspector on') }} {{ $report->signed_at ?? $report->created_at }}
                        </span>

                        @if($signedUrl)
                            <a href="{{ $signedUrl }}" target="_blank" class="btn btn-primary haven-btn-press inline-flex items-center justify-center gap-2">
                                <x-ere.icon name="download" />
                                <span>{{ __('Download Vault Certificate (5-Min Signed Link)') }}</span>
                            </a>
                        @endif
                    </div>
                </div>
            </div>

        </div>

    </div>
</x-ere.dashboard-shell>

