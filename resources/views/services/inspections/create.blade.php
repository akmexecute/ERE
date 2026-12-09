<x-ere.dashboard-shell
    :title="__('Structured Property Inspection & Scoring')"
    :subtitle="__('Assigned to property:') . ' ' . ($property->title_en ?? $property->title) . ' · ' . ($property->city?->name_en ?? 'Addis Ababa')"
    activeWorkspace="agent"
    activeNav="overview"
    :breadcrumbs="[
        ['label' => __('Booking') . ' #' . $booking->booking_code, 'url' => route('services.bookings.show', $booking->booking_code)],
        ['label' => __('Module 37 Structured Inspection Form')]
    ]"
>
    <x-slot:actions>
        <a href="{{ route('services.bookings.show', $booking->booking_code) }}" class="btn haven-btn-press text-xs whitespace-nowrap">
            &larr; {{ __('Back to Booking') }} #{{ $booking->booking_code }}
        </a>
    </x-slot:actions>

    <div class="space-y-7 text-[var(--ink)]" x-data="{
        structural: 90,
        electrical: 85,
        plumbing: 80,
        roof: 85,
        repairCost: 0,
        get overallScore() {
            let s = (parseFloat(this.structural) || 0) * 0.35;
            let e = (parseFloat(this.electrical) || 0) * 0.25;
            let p = (parseFloat(this.plumbing) || 0) * 0.20;
            let r = (parseFloat(this.roof) || 0) * 0.20;
            return (Math.round((s + e + p + r) * 100) / 100).toFixed(2);
        },
        get minScore() {
            return Math.min(
                parseFloat(this.structural) || 0,
                parseFloat(this.electrical) || 0,
                parseFloat(this.plumbing) || 0,
                parseFloat(this.roof) || 0
            );
        },
        get verdict() {
            let score = parseFloat(this.overallScore);
            let min = this.minScore;
            if (score >= 85.0 && min >= 70.0) return 'pass';
            if (score >= 65.0 && min >= 50.0) return 'conditional_pass';
            return 'fail_major_defects';
        },
        get isVl4() {
            return this.verdict === 'pass';
        }
    }">

        <!-- Header Card -->
        <div class="haven-card haven-reveal p-6 sm:p-8 space-y-3">
            <div class="flex flex-wrap items-center gap-2.5">
                <span class="haven-pill">
                    {{ __('Official Property Inspection') }}
                </span>
                <span class="text-xs text-[var(--muted)] font-mono">ISO/IEC 17020 Compliant Standard</span>
            </div>
            <h1 class="text-2xl sm:text-3xl font-bold font-display text-[var(--ink)] tracking-tight">
                {{ __('Structured Property Inspection & Scoring') }}
            </h1>
            <p class="text-xs sm:text-sm text-[var(--muted)]">
                {{ __('Assigned to property:') }} <strong class="text-[var(--ink)]">{{ $property->title_en ?? $property->title }}</strong> · {{ $property->city?->name_en ?? 'Addis Ababa' }}
            </p>
        </div>

        <!-- Form & Live Calculator -->
        <form action="{{ route('services.inspections.store', $booking->booking_code) }}" method="POST" class="space-y-6">
            @csrf

            <!-- Live Scoring Preview Bar (Navy Architectural Summary) -->
            <div class="bg-gradient-to-r from-[#091829] via-[#0e2238] to-[#173454] text-white rounded-[24px] border border-white/10 p-6 shadow-md sticky top-20 z-20 transition-all">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <span class="text-xs font-medium text-white/70 block mb-1">{{ __('Weighted Composite Score') }}</span>
                        <div class="flex items-baseline gap-2">
                            <span class="text-3xl sm:text-4xl font-extrabold text-[#ff8e66] font-mono tabular-nums" x-text="overallScore">90.00</span>
                            <span class="text-xs text-white/60">/ 100</span>
                        </div>
                        <span class="text-[11px] text-white/60">
                            {{ __('Formula: Structural (35%) + Electrical (25%) + Plumbing (20%) + Roof (20%)') }}
                        </span>
                    </div>

                    <div class="flex flex-wrap items-center gap-5">
                        <div>
                            <span class="text-xs font-medium text-white/65 block mb-1.5">{{ __('Computed Verdict') }}</span>
                            <template x-if="verdict === 'pass'">
                                <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-400/30">
                                    <x-ere.icon name="check" /> <span>PASS</span>
                                </span>
                            </template>
                            <template x-if="verdict === 'conditional_pass'">
                                <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-bold bg-amber-500/20 text-amber-300 border border-amber-400/30">
                                    <x-ere.icon name="alert-triangle" /> <span>CONDITIONAL PASS</span>
                                </span>
                            </template>
                            <template x-if="verdict === 'fail_major_defects'">
                                <span class="inline-flex items-center gap-1.5 px-3.5 py-1 rounded-full text-xs font-bold bg-rose-500/20 text-rose-300 border border-rose-400/30">
                                    <x-ere.icon name="x" /> <span>FAIL / MAJOR DEFECTS</span>
                                </span>
                            </template>
                        </div>

                        <div class="hidden sm:block pl-5 border-l border-white/15">
                            <span class="text-xs font-medium text-white/65 block mb-1.5">{{ __('VL4 Badge') }}</span>
                            <template x-if="isVl4">
                                <span class="text-xs font-bold text-[#ff8e66] flex items-center gap-1">
                                    <x-ere.icon name="shield-check" /> {{ __('Eligible') }}
                                </span>
                            </template>
                            <template x-if="!isVl4">
                                <span class="text-xs text-white/55 italic">{{ __('Requires ≥85 score & ≥70 min') }}</span>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4 Subsystems Input Section -->
            <div class="haven-card haven-reveal p-6 sm:p-7 space-y-6">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--line)] pb-3.5">
                    <h3 class="text-base font-bold text-[var(--ink)]">{{ __('Subsystem Technical Assessments (0 to 100)') }}</h3>
                    <span class="text-xs text-[var(--muted)]">{{ __('All four disciplines required') }}</span>
                </div>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 haven-stagger">
                    <!-- 1. Structural -->
                    <div class="haven-card-muted p-4 sm:p-5 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <label class="text-xs font-bold text-[var(--ink)] flex items-center gap-1.5">
                                <x-ere.icon name="landmark" class="text-[var(--accent)]" />
                                <span>{{ __('1. Structural Integrity') }}</span>
                            </label>
                            <span class="haven-pill">{{ __('Weight: 35%') }}</span>
                        </div>
                        <p class="text-xs text-[var(--muted)]">{{ __('Columns, beams, foundations, shear walls, load-bearing masonry, settlement cracks.') }}</p>
                        <div class="flex items-center gap-3">
                            <input type="range" min="0" max="100" step="1" x-model="structural" class="w-full accent-[var(--accent)]">
                            <input type="number" name="structural_score" min="0" max="100" step="0.1" x-model="structural" required class="haven-input w-20 text-center text-sm font-mono font-bold px-2 py-1.5">
                        </div>
                    </div>

                    <!-- 2. Electrical -->
                    <div class="haven-card-muted p-4 sm:p-5 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <label class="text-xs font-bold text-[var(--ink)] flex items-center gap-1.5">
                                <x-ere.icon name="zap" class="text-[var(--accent)]" />
                                <span>{{ __('2. Electrical Systems') }}</span>
                            </label>
                            <span class="haven-pill">{{ __('Weight: 25%') }}</span>
                        </div>
                        <p class="text-xs text-[var(--muted)]">{{ __('Distribution boards, circuit breakers, earth grounding, copper conductors, switchgear.') }}</p>
                        <div class="flex items-center gap-3">
                            <input type="range" min="0" max="100" step="1" x-model="electrical" class="w-full accent-[var(--accent)]">
                            <input type="number" name="electrical_score" min="0" max="100" step="0.1" x-model="electrical" required class="haven-input w-20 text-center text-sm font-mono font-bold px-2 py-1.5">
                        </div>
                    </div>

                    <!-- 3. Plumbing -->
                    <div class="haven-card-muted p-4 sm:p-5 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <label class="text-xs font-bold text-[var(--ink)] flex items-center gap-1.5">
                                <x-ere.icon name="droplet" class="text-[var(--accent)]" />
                                <span>{{ __('3. Plumbing & Drainage') }}</span>
                            </label>
                            <span class="haven-pill">{{ __('Weight: 20%') }}</span>
                        </div>
                        <p class="text-xs text-[var(--muted)]">{{ __('Supply pipes, pressure tests, waste drainage, sewer trap venting, water reservoirs.') }}</p>
                        <div class="flex items-center gap-3">
                            <input type="range" min="0" max="100" step="1" x-model="plumbing" class="w-full accent-[var(--accent)]">
                            <input type="number" name="plumbing_score" min="0" max="100" step="0.1" x-model="plumbing" required class="haven-input w-20 text-center text-sm font-mono font-bold px-2 py-1.5">
                        </div>
                    </div>

                    <!-- 4. Roof -->
                    <div class="haven-card-muted p-4 sm:p-5 space-y-3">
                        <div class="flex items-center justify-between gap-2">
                            <label class="text-xs font-bold text-[var(--ink)] flex items-center gap-1.5">
                                <x-ere.icon name="home" class="text-[var(--accent)]" />
                                <span>{{ __('4. Roof & Waterproofing') }}</span>
                            </label>
                            <span class="haven-pill">{{ __('Weight: 20%') }}</span>
                        </div>
                        <p class="text-xs text-[var(--muted)]">{{ __('Roof trusses, decking, membranes, gutters, downspouts, flashing, water ponding.') }}</p>
                        <div class="flex items-center gap-3">
                            <input type="range" min="0" max="100" step="1" x-model="roof" class="w-full accent-[var(--accent)]">
                            <input type="number" name="roof_score" min="0" max="100" step="0.1" x-model="roof" required class="haven-input w-20 text-center text-sm font-mono font-bold px-2 py-1.5">
                        </div>
                    </div>
                </div>
            </div>

            <!-- Repair Estimates & Findings Checklist -->
            <div class="haven-card haven-reveal p-6 sm:p-7 space-y-6">
                <h3 class="text-base font-bold text-[var(--ink)] border-b border-[var(--line)] pb-3">{{ __('Findings & Estimated Remediation') }}</h3>

                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                            {{ __('Estimated Remediation / Repair Cost (ETB)') }}
                        </label>
                        <div class="relative">
                            <input
                                type="number"
                                name="estimated_repair_cost_etb"
                                min="0"
                                step="100"
                                x-model="repairCost"
                                placeholder="0.00"
                                class="haven-input text-xs pl-3.5 pr-12 py-2.5 font-mono"
                            />
                            <span class="absolute right-3.5 top-2.5 text-xs font-bold text-[var(--muted)]">ETB</span>
                        </div>
                        <p class="text-[11px] text-[var(--muted)] mt-1.5">{{ __('Enter 0 if no corrective repairs are needed.') }}</p>
                    </div>

                    <!-- Checklist -->
                    <div class="space-y-2.5">
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1">{{ __('Mandatory Inspection Checklist Items') }}</label>
                        <label class="flex items-center gap-2.5 text-xs text-[var(--ink)] cursor-pointer">
                            <input type="checkbox" name="checklist_findings[foundation_verified]" value="1" checked class="rounded accent-[var(--accent)]">
                            <span>{{ __('Foundation and sub-structure surveyed') }}</span>
                        </label>
                        <label class="flex items-center gap-2.5 text-xs text-[var(--ink)] cursor-pointer">
                            <input type="checkbox" name="checklist_findings[grounding_tested]" value="1" checked class="rounded accent-[var(--accent)]">
                            <span>{{ __('Electrical earth grounding tested and within safety limits') }}</span>
                        </label>
                        <label class="flex items-center gap-2.5 text-xs text-[var(--ink)] cursor-pointer">
                            <input type="checkbox" name="checklist_findings[plumbing_pressure_tested]" value="1" checked class="rounded accent-[var(--accent)]">
                            <span>{{ __('Water supply static pressure verified without active leaks') }}</span>
                        </label>
                        <label class="flex items-center gap-2.5 text-xs text-[var(--ink)] cursor-pointer">
                            <input type="checkbox" name="checklist_findings[moisture_intrusion_checked]" value="1" checked class="rounded accent-[var(--accent)]">
                            <span>{{ __('Roof deck and ceiling inspected for moisture intrusion') }}</span>
                        </label>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">{{ __('Professional Notes & Recommendations') }}</label>
                    <textarea
                        name="professional_notes"
                        rows="4"
                        placeholder="{{ __('Detail key observations, structural recommendations, or required repairs before occupancy...') }}"
                        class="haven-textarea text-xs"
                    ></textarea>
                </div>
            </div>

            <!-- Legal Attestation & Vault Notice -->
            <div class="haven-card-muted haven-reveal p-6 space-y-3">
                <div class="flex items-start gap-3">
                    <span class="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[var(--accent-soft)] text-[var(--accent)]"><x-ere.icon name="shield-check" /></span>
                    <div class="text-xs text-[var(--ink)] space-y-1">
                        <p class="font-bold">{{ __('Electronic Attestation & Private Document Vault Archival') }}</p>
                        <p class="leading-relaxed text-[var(--muted)]">
                            {{ __('By signing and submitting this inspection report, you certify under your registered professional licence that the physical inspection was conducted in accordance with Ethiopian building codes and ERE quality guidelines. The final certificate will be cryptographically signed with a SHA-256 hash, sealed, and permanently archived in the Module 05 Private Document Vault.') }}
                        </p>
                    </div>
                </div>
            </div>

            <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                <a href="{{ route('services.bookings.show', $booking->booking_code) }}" class="btn haven-btn-press">
                    {{ __('Cancel') }}
                </a>
                <button type="submit" class="btn btn-primary haven-btn-press flex items-center gap-2 cursor-pointer">
                    <x-ere.icon name="lock-keyhole" />
                    <span>{{ __('Sign, Issue Certificate & Store in Vault') }}</span>
                </button>
            </div>
        </form>

    </div>
</x-ere.dashboard-shell>

