<x-app-layout>
    @php
        $statusVal = is_object($lease->status) ? $lease->status->value : $lease->status;
        $statusLbl = is_object($lease->status) ? $lease->status->label() : ucwords(str_replace('_', ' ', (string) $lease->status));
    @endphp
    <div class="min-h-screen bg-[var(--bg)] pb-14 text-[var(--ink)]" x-data="{ inspectionModal: false, inspectionType: 'move_in' }">
        <!-- Haven Page Hero -->
        <section class="haven-page-hero mb-8">
            <div class="wrap flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="haven-fade">
                    <nav class="haven-breadcrumb mb-2" aria-label="Breadcrumb">
                        <a href="{{ url('/dashboard') }}">Dashboard</a>
                        <span class="opacity-40">/</span>
                        <a href="{{ route('leases.index') }}">Lease Contracts</a>
                        <span class="opacity-40">/</span>
                        <span class="text-[var(--ink)] font-semibold">{{ $lease->lease_code }}</span>
                    </nav>
                    <div class="flex flex-wrap items-center gap-3">
                        <h1 class="text-2xl sm:text-4xl font-bold text-[var(--ink)] tracking-tight font-display">Contract #{{ $lease->lease_code }}</h1>
                        <span class="px-3 py-1 rounded-full text-xs font-semibold
                            @if($statusVal === 'active') bg-[var(--accent-soft)] text-[var(--accent)]
                            @elseif($statusVal === 'pending_signatures') bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/25
                            @elseif($statusVal === 'draft') bg-[var(--surface-2)] text-[var(--muted)]
                            @elseif($statusVal === 'completed') bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/25
                            @else bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/25 @endif">
                            {{ $statusLbl }}
                        </span>
                    </div>
                </div>

                <!-- Header Quick Actions -->
                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a href="{{ route('rent.schedule', $lease->uuid) }}" class="btn btn-primary haven-btn-press flex items-center gap-2 text-xs">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                        Rent Schedule &amp; Payments
                    </a>
                </div>
            </div>
        </section>

        <div class="wrap space-y-8">
            <!-- Bilateral Signatures Alert / Status Card -->
            <div class="haven-card haven-reveal p-6 sm:p-8 space-y-6">
                <h2 class="text-lg font-bold text-[var(--ink)] font-display">Bilateral Execution &amp; Signatures</h2>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-6 haven-stagger">
                    <!-- Tenant Signature -->
                    <div class="border rounded-2xl p-5 space-y-3 {{ $lease->tenant_signed_at ? 'border-[var(--accent)]/30 bg-[var(--accent-soft)]/35' : 'border-amber-500/30 bg-amber-500/10' }}">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-[var(--muted)]">Tenant Signature</span>
                            @if($lease->tenant_signed_at)
                                <span class="haven-pill text-[10px]">SIGNED</span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-700 dark:text-amber-300">PENDING</span>
                            @endif
                        </div>
                        <div>
                            <div class="font-bold text-[var(--ink)]">{{ $lease->tenant?->name ?? 'Tenant' }}</div>
                            <div class="text-xs text-[var(--muted)] mt-0.5">
                                @if($lease->tenant_signed_at)
                                    Signed on <x-calendar-date :date="$lease->tenant_signed_at" />
                                @else
                                    Awaiting digital signature
                                @endif
                            </div>
                        </div>
                        @if(!$lease->tenant_signed_at && !empty($isTenant))
                            <form method="POST" action="{{ route('leases.sign', $lease->uuid) }}">
                                @csrf
                                <button type="submit" class="btn btn-primary haven-btn-press w-full justify-center text-xs cursor-pointer">
                                    Sign as Tenant
                                </button>
                            </form>
                        @endif
                    </div>

                    <!-- Landlord Signature -->
                    <div class="border rounded-2xl p-5 space-y-3 {{ $lease->landlord_signed_at ? 'border-[var(--accent)]/30 bg-[var(--accent-soft)]/35' : 'border-amber-500/30 bg-amber-500/10' }}">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-semibold text-[var(--muted)]">Landlord Signature</span>
                            @if($lease->landlord_signed_at)
                                <span class="haven-pill text-[10px]">SIGNED</span>
                            @else
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-500/20 text-amber-700 dark:text-amber-300">PENDING</span>
                            @endif
                        </div>
                        <div>
                            <div class="font-bold text-[var(--ink)]">{{ $lease->landlord?->name ?? 'Landlord' }}</div>
                            <div class="text-xs text-[var(--muted)] mt-0.5">
                                @if($lease->landlord_signed_at)
                                    Signed on <x-calendar-date :date="$lease->landlord_signed_at" />
                                @else
                                    Awaiting digital signature
                                @endif
                            </div>
                        </div>
                        @if(!$lease->landlord_signed_at && (!empty($isLandlord) || !empty($isStaff)))
                            <form method="POST" action="{{ route('leases.sign', $lease->uuid) }}">
                                @csrf
                                <button type="submit" class="btn btn-primary haven-btn-press w-full justify-center text-xs cursor-pointer">
                                    Sign as Landlord
                                </button>
                            </form>
                        @endif
                    </div>
                </div>

                <p class="text-[11px] text-[var(--muted)]">
                    Notice: Bilateral digital signature confirms contract terms. Upon completion of both signatures, the lease is automatically activated, automated rent schedules are generated, and resource occupancy is locked in PostgreSQL.
                </p>
            </div>

            <!-- Lease Terms & Key Metadata -->
            <div class="haven-card haven-reveal p-6 sm:p-8 space-y-6">
                <h2 class="text-lg font-bold text-[var(--ink)] font-display">Contractual Terms</h2>

                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs haven-stagger">
                    <div class="haven-card-muted p-4">
                        <span class="text-[var(--muted)] block">Start Date</span>
                        <span class="font-semibold text-[var(--ink)] text-sm mt-0.5 block">
                            <x-calendar-date :date="$lease->start_date" />
                        </span>
                    </div>
                    <div class="haven-card-muted p-4">
                        <span class="text-[var(--muted)] block">End Date</span>
                        <span class="font-semibold text-[var(--ink)] text-sm mt-0.5 block">
                            <x-calendar-date :date="$lease->end_date" />
                        </span>
                    </div>
                    <div class="bg-[var(--accent-soft)]/50 p-4 rounded-2xl border border-[var(--accent)]/25">
                        <span class="text-[var(--accent)] block">Monthly Rent</span>
                        <span class="font-bold text-[var(--accent)] text-sm mt-0.5 block tabular-nums">
                            {{ number_format((float) $lease->monthly_rent_etb, 2) }} ETB
                        </span>
                    </div>
                    <div class="haven-card-muted p-4">
                        <span class="text-[var(--muted)] block">Security Deposit</span>
                        <span class="font-semibold text-[var(--ink)] text-sm mt-0.5 block tabular-nums">
                            {{ number_format((float) $lease->security_deposit_etb, 2) }} ETB
                        </span>
                    </div>
                    <div class="haven-card-muted p-4">
                        <span class="text-[var(--muted)] block">Payment Frequency</span>
                        <span class="font-semibold text-[var(--ink)] text-sm mt-0.5 block capitalize">
                            {{ is_object($lease->payment_frequency) ? $lease->payment_frequency->label() : ucwords(str_replace('_', ' ', (string) $lease->payment_frequency)) }}
                        </span>
                    </div>
                    <div class="haven-card-muted p-4">
                        <span class="text-[var(--muted)] block">Due Day</span>
                        <span class="font-semibold text-[var(--ink)] text-sm mt-0.5 block">Day {{ $lease->due_day_of_month }}</span>
                    </div>
                    <div class="haven-card-muted p-4 col-span-2">
                        <span class="text-[var(--muted)] block">Leased Property / Unit</span>
                        <span class="font-semibold text-[var(--ink)] text-sm mt-0.5 block truncate">
                            {{ $lease->property?->title ?? 'Target Property' }}
                            @if($lease->projectUnit)
                                (Unit #{{ $lease->projectUnit->unit_number ?? $lease->projectUnit->id }})
                            @else
                                (Whole Property)
                            @endif
                        </span>
                    </div>
                </div>

                @if(!empty($lease->contract_terms))
                    <div class="border-t border-[var(--line)] pt-4">
                        <h3 class="text-xs font-semibold text-[var(--muted)] mb-2">Terms &amp; Conditions</h3>
                        <div class="haven-card-muted p-4 text-xs text-[var(--ink)] font-mono whitespace-pre-wrap leading-relaxed max-h-48 overflow-y-auto">
                            {{ is_array($lease->contract_terms) ? json_encode($lease->contract_terms, JSON_PRETTY_PRINT) : $lease->contract_terms }}
                        </div>
                    </div>
                @endif

                @if((!empty($isLandlord) || !empty($isStaff)) && in_array($lease->status->value, ['active', 'pending_signatures', 'move_out_pending'], true))
                    <div class="border-t border-[var(--line)] pt-4">
                        <form method="POST" action="{{ route('leases.terminate', $lease->uuid) }}" class="flex flex-wrap items-center justify-between gap-3 haven-card-muted p-4" onsubmit="return confirm('Terminate this lease early and release property occupancy?')">
                            @csrf
                            <div class="flex-1 min-w-[200px]">
                                <label class="block text-[11px] font-semibold text-[var(--ink)] mb-1">Early Termination / Release Occupancy</label>
                                <input type="text" name="termination_reason" required minlength="5" placeholder="Document termination reason to release dates..." class="haven-input text-xs bg-[var(--surface)]">
                            </div>
                            <button type="submit" class="rounded-full border border-rose-500/30 bg-[var(--surface)] hover:bg-rose-600 hover:text-white px-4 py-2 text-xs font-semibold text-rose-700 dark:text-rose-300 transition cursor-pointer shrink-0 haven-btn-press">
                                Terminate Lease &amp; Release Dates
                            </button>
                        </form>
                    </div>
                @endif
            </div>

            <!-- Module 26: Move-In & Move-Out Property Inspections -->
            <div class="haven-card haven-reveal p-6 sm:p-8 space-y-6">
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                    <div>
                        <h2 class="text-lg font-bold text-[var(--ink)] font-display">Property Condition &amp; Inspections</h2>
                        <p class="text-xs text-[var(--muted)] mt-0.5">Persistent records of utility meters, room conditions, and bilateral evidence acknowledgement.</p>
                    </div>

                    @if(!empty($isLandlord) || !empty($isStaff))
                        <div class="flex flex-wrap items-center gap-2">
                            <button
                                type="button"
                                @click="inspectionModal = true; inspectionType = 'move_in'"
                                class="btn haven-btn-press text-xs py-2 px-4 cursor-pointer"
                            >
                                + Move-In Inspection
                            </button>
                            <button
                                type="button"
                                @click="inspectionModal = true; inspectionType = 'move_out'"
                                class="btn haven-btn-press text-xs py-2 px-4 cursor-pointer"
                            >
                                + Move-Out Inspection
                            </button>
                        </div>
                    @endif
                </div>

                @if($lease->inspections && $lease->inspections->count() > 0)
                    <div class="space-y-4">
                        @foreach($lease->inspections as $inspection)
                            @php
                                $inspTypeVal = is_object($inspection->inspection_type) ? $inspection->inspection_type->value : $inspection->inspection_type;
                                $inspTypeLbl = is_object($inspection->inspection_type) ? $inspection->inspection_type->label() : ucwords(str_replace('_', ' ', (string) $inspection->inspection_type));
                            @endphp
                            <div class="haven-card-muted p-5 space-y-4">
                                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-[var(--line)] pb-3">
                                    <div class="flex flex-wrap items-center gap-2">
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider
                                            {{ $inspTypeVal === 'move_in' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-[var(--surface)] text-[var(--ink)] border border-[var(--line)]' }}">
                                            {{ $inspTypeLbl }}
                                        </span>
                                        <span class="text-xs text-[var(--muted)]">Date: <x-calendar-date :date="$inspection->inspection_date" /></span>
                                        <span class="text-xs text-[var(--muted)]">• Inspector: {{ $inspection->inspector?->name ?? 'Inspector' }}</span>
                                    </div>

                                    <div class="flex items-center gap-2 text-xs">
                                        @if($inspection->isFullyAcknowledged())
                                            <span class="haven-pill">
                                                <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                                Bilaterally Acknowledged
                                            </span>
                                        @else
                                            @if(!$inspection->acknowledged_by_tenant_at && !empty($isTenant))
                                                <form method="POST" action="{{ route('inspections.acknowledge', $inspection->uuid) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-primary haven-btn-press py-1.5 px-3.5 text-xs cursor-pointer">
                                                        Acknowledge Inspection
                                                    </button>
                                                </form>
                                            @elseif(!$inspection->acknowledged_by_landlord_at && (!empty($isLandlord) || !empty($isStaff)))
                                                <form method="POST" action="{{ route('inspections.acknowledge', $inspection->uuid) }}">
                                                    @csrf
                                                    <button type="submit" class="btn btn-primary haven-btn-press py-1.5 px-3.5 text-xs cursor-pointer">
                                                        Acknowledge Inspection
                                                    </button>
                                                </form>
                                            @else
                                                <span class="text-amber-600 dark:text-amber-400 font-semibold">Pending Party Acknowledgement</span>
                                            @endif
                                        @endif
                                    </div>
                                </div>

                                <!-- Meter Readings -->
                                <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                                    <div class="bg-[var(--surface)] p-3 rounded-2xl border border-[var(--line)]">
                                        <span class="text-[var(--muted)] block">Electricity Meter</span>
                                        <span class="font-semibold text-[var(--ink)] text-sm mt-0.5 block tabular-nums">
                                            {{ $inspection->electricity_meter_reading !== null ? number_format((float) $inspection->electricity_meter_reading, 2) . ' kWh' : 'N/A' }}
                                        </span>
                                    </div>
                                    <div class="bg-[var(--surface)] p-3 rounded-2xl border border-[var(--line)]">
                                        <span class="text-[var(--muted)] block">Water Meter</span>
                                        <span class="font-semibold text-[var(--ink)] text-sm mt-0.5 block tabular-nums">
                                            {{ $inspection->water_meter_reading !== null ? number_format((float) $inspection->water_meter_reading, 2) . ' m³' : 'N/A' }}
                                        </span>
                                    </div>
                                    <div class="bg-[var(--surface)] p-3 rounded-2xl border border-[var(--line)]">
                                        <span class="text-[var(--muted)] block">Tenant Ack</span>
                                        <span class="font-semibold text-[var(--ink)] text-xs mt-0.5 block">
                                            {{ $inspection->acknowledged_by_tenant_at ? 'Confirmed' : 'Pending' }}
                                        </span>
                                    </div>
                                    <div class="bg-[var(--surface)] p-3 rounded-2xl border border-[var(--line)]">
                                        <span class="text-[var(--muted)] block">Landlord Ack</span>
                                        <span class="font-semibold text-[var(--ink)] text-xs mt-0.5 block">
                                            {{ $inspection->acknowledged_by_landlord_at ? 'Confirmed' : 'Pending' }}
                                        </span>
                                    </div>
                                </div>

                                @if($inspection->notes)
                                    <div class="text-xs text-[var(--ink)] bg-[var(--surface)] p-3.5 rounded-2xl border border-[var(--line)]">
                                        <span class="font-semibold block mb-0.5">Notes:</span>
                                        {{ $inspection->notes }}
                                    </div>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="haven-card-muted border-dashed p-6 text-center text-xs text-[var(--muted)]">
                        No inspection records entered yet. Record move-in utility meters and condition before tenant occupancy.
                    </div>
                @endif
            </div>
        </div>

        <!-- Inspection Recording Modal (Alpine.js) -->
        <div
            x-show="inspectionModal"
            class="fixed inset-0 z-50 overflow-y-auto bg-black/60 backdrop-blur-xs flex items-center justify-center p-4"
            x-cloak
        >
            <div class="haven-card haven-modal-in max-w-lg w-full p-6 space-y-6 shadow-xl" @click.away="inspectionModal = false">
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h3 class="text-base font-bold text-[var(--ink)] font-display">
                        Record <span class="capitalize" x-text="inspectionType.replace('_', ' ')"></span> Inspection
                    </h3>
                    <button type="button" @click="inspectionModal = false" class="text-[var(--muted)] hover:text-[var(--ink)] text-lg cursor-pointer">&times;</button>
                </div>

                <form method="POST" action="{{ route('leases.inspections.store', $lease->uuid) }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="inspection_type" :value="inspectionType">

                    <div>
                        <label for="inspection_date" class="block text-xs font-semibold text-[var(--muted)] mb-1.5">
                            Inspection Date *
                        </label>
                        <input
                            type="date"
                            id="inspection_date"
                            name="inspection_date"
                            value="{{ now()->toDateString() }}"
                            required
                            class="haven-input text-xs"
                        >
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="electricity_meter_reading" class="block text-xs font-semibold text-[var(--muted)] mb-1.5">
                                Electricity (kWh)
                            </label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                id="electricity_meter_reading"
                                name="electricity_meter_reading"
                                placeholder="e.g. 14250.5"
                                class="haven-input text-xs"
                            >
                        </div>
                        <div>
                            <label for="water_meter_reading" class="block text-xs font-semibold text-[var(--muted)] mb-1.5">
                                Water (m³)
                            </label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                id="water_meter_reading"
                                name="water_meter_reading"
                                placeholder="e.g. 340.2"
                                class="haven-input text-xs"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="inspection_notes" class="block text-xs font-semibold text-[var(--muted)] mb-1.5">
                            Condition Remarks / Notes
                        </label>
                        <textarea
                            id="inspection_notes"
                            name="notes"
                            rows="3"
                            placeholder="Walls painted fresh, 2 door keys delivered, bathroom fixtures operational..."
                            class="haven-textarea text-xs"
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="inspectionModal = false" class="btn haven-btn-press text-xs py-2 px-4 cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="btn btn-primary haven-btn-press text-xs py-2 px-5 cursor-pointer">
                            Save Inspection
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
