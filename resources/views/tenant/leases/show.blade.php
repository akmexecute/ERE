<x-app-layout>
    @php
        $statusVal = is_object($lease->status) ? $lease->status->value : $lease->status;
        $statusLbl = is_object($lease->status) ? $lease->status->label() : ucwords(str_replace('_', ' ', (string) $lease->status));
    @endphp
    <div class="max-w-5xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8" x-data="{ inspectionModal: false, inspectionType: 'move_in' }">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#e7e7ea] pb-6">
            <div>
                <nav class="text-xs text-[#6e6e73] mb-1 flex flex-wrap items-center gap-2">
                    <a href="{{ url('/dashboard') }}" class="text-[#315c50] hover:underline font-medium">Dashboard</a>
                    <span>/</span>
                    <a href="{{ route('leases.index') }}" class="text-[#315c50] hover:underline font-medium">Lease Contracts</a>
                    <span>/</span>
                    <span class="text-[#1d1d1f] font-semibold">{{ $lease->lease_code }}</span>
                </nav>
                <div class="flex flex-wrap items-center gap-3">
                    <h1 class="text-3xl font-semibold text-[#1d1d1f] tracking-tight">Contract #{{ $lease->lease_code }}</h1>
                    <span class="px-3 py-1 rounded-full text-xs font-semibold
                        @if($statusVal === 'active') bg-[#dce8e2] text-[#315c50]
                        @elseif($statusVal === 'pending_signatures') bg-amber-50 text-amber-800 border border-amber-200
                        @elseif($statusVal === 'draft') bg-[#f5f5f7] text-[#6e6e73]
                        @elseif($statusVal === 'completed') bg-sky-50 text-sky-800 border border-sky-200
                        @else bg-rose-50 text-rose-800 border border-rose-200 @endif">
                        {{ $statusLbl }}
                    </span>
                </div>
            </div>

            <!-- Header Quick Actions -->
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('rent.schedule', $lease->uuid) }}" class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold shadow-xs transition flex items-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 7h6m0 10v-3m-3 3h.01M9 17h.01M9 14h.01M12 14h.01M15 11h.01M12 11h.01M9 11h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>
                    Rent Schedule &amp; Payments
                </a>
            </div>
        </div>

        <!-- Bilateral Signatures Alert / Status Card -->
        <div class="ere-panel p-6 sm:p-8 space-y-6">
            <h2 class="text-lg font-semibold text-[#1d1d1f]">Bilateral Execution &amp; Signatures</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                <!-- Tenant Signature -->
                <div class="border rounded-2xl p-5 space-y-3 {{ $lease->tenant_signed_at ? 'border-[#315c50]/25 bg-[#dce8e2]/40' : 'border-amber-200 bg-amber-50/40' }}">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">Tenant Signature</span>
                        @if($lease->tenant_signed_at)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#dce8e2] text-[#315c50]">SIGNED</span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">PENDING</span>
                        @endif
                    </div>
                    <div>
                        <div class="font-semibold text-[#1d1d1f]">{{ $lease->tenant?->name ?? 'Tenant' }}</div>
                        <div class="text-xs text-[#6e6e73] mt-0.5">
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
                            <button type="submit" class="w-full py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold shadow-xs transition cursor-pointer">
                                Sign as Tenant
                            </button>
                        </form>
                    @endif
                </div>

                <!-- Landlord Signature -->
                <div class="border rounded-2xl p-5 space-y-3 {{ $lease->landlord_signed_at ? 'border-[#315c50]/25 bg-[#dce8e2]/40' : 'border-amber-200 bg-amber-50/40' }}">
                    <div class="flex items-center justify-between">
                        <span class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">Landlord Signature</span>
                        @if($lease->landlord_signed_at)
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[#dce8e2] text-[#315c50]">SIGNED</span>
                        @else
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">PENDING</span>
                        @endif
                    </div>
                    <div>
                        <div class="font-semibold text-[#1d1d1f]">{{ $lease->landlord?->name ?? 'Landlord' }}</div>
                        <div class="text-xs text-[#6e6e73] mt-0.5">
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
                            <button type="submit" class="w-full py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold shadow-xs transition cursor-pointer">
                                Sign as Landlord
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <p class="text-[11px] text-[#6e6e73]">
                Notice: Bilateral digital signature confirms contract terms. Upon completion of both signatures, the lease is automatically activated, automated rent schedules are generated, and resource occupancy is locked in PostgreSQL.
            </p>
        </div>

        <!-- Lease Terms & Key Metadata -->
        <div class="ere-panel p-6 sm:p-8 space-y-6">
            <h2 class="text-lg font-semibold text-[#1d1d1f]">Contractual Terms</h2>

            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                <div class="bg-[#f5f5f7] p-4 rounded-2xl border border-[#e7e7ea]">
                    <span class="text-[#6e6e73] block">Start Date</span>
                    <span class="font-semibold text-[#1d1d1f] text-sm mt-0.5 block">
                        <x-calendar-date :date="$lease->start_date" />
                    </span>
                </div>
                <div class="bg-[#f5f5f7] p-4 rounded-2xl border border-[#e7e7ea]">
                    <span class="text-[#6e6e73] block">End Date</span>
                    <span class="font-semibold text-[#1d1d1f] text-sm mt-0.5 block">
                        <x-calendar-date :date="$lease->end_date" />
                    </span>
                </div>
                <div class="bg-[#dce8e2]/60 p-4 rounded-2xl border border-[#315c50]/20">
                    <span class="text-[#315c50] block">Monthly Rent</span>
                    <span class="font-semibold text-[#315c50] text-sm mt-0.5 block">
                        {{ number_format((float) $lease->monthly_rent_etb, 2) }} ETB
                    </span>
                </div>
                <div class="bg-[#f5f5f7] p-4 rounded-2xl border border-[#e7e7ea]">
                    <span class="text-[#6e6e73] block">Security Deposit</span>
                    <span class="font-semibold text-[#1d1d1f] text-sm mt-0.5 block">
                        {{ number_format((float) $lease->security_deposit_etb, 2) }} ETB
                    </span>
                </div>
                <div class="bg-[#f5f5f7] p-4 rounded-2xl border border-[#e7e7ea]">
                    <span class="text-[#6e6e73] block">Payment Frequency</span>
                    <span class="font-semibold text-[#1d1d1f] text-sm mt-0.5 block capitalize">
                        {{ is_object($lease->payment_frequency) ? $lease->payment_frequency->label() : ucwords(str_replace('_', ' ', (string) $lease->payment_frequency)) }}
                    </span>
                </div>
                <div class="bg-[#f5f5f7] p-4 rounded-2xl border border-[#e7e7ea]">
                    <span class="text-[#6e6e73] block">Due Day</span>
                    <span class="font-semibold text-[#1d1d1f] text-sm mt-0.5 block">Day {{ $lease->due_day_of_month }}</span>
                </div>
                <div class="bg-[#f5f5f7] p-4 rounded-2xl border border-[#e7e7ea] col-span-2">
                    <span class="text-[#6e6e73] block">Leased Property / Unit</span>
                    <span class="font-semibold text-[#1d1d1f] text-sm mt-0.5 block truncate">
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
                <div class="border-t border-[#e7e7ea] pt-4">
                    <h3 class="text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-2">Terms &amp; Conditions</h3>
                    <div class="bg-[#f5f5f7] rounded-2xl p-4 text-xs text-[#1d1d1f] font-mono whitespace-pre-wrap leading-relaxed max-h-48 overflow-y-auto border border-[#e7e7ea]">
                        {{ is_array($lease->contract_terms) ? json_encode($lease->contract_terms, JSON_PRETTY_PRINT) : $lease->contract_terms }}
                    </div>
                </div>
            @endif
        </div>

        <!-- Module 26: Move-In & Move-Out Property Inspections -->
        <div class="ere-panel p-6 sm:p-8 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div>
                    <h2 class="text-lg font-semibold text-[#1d1d1f]">Property Condition &amp; Inspections</h2>
                    <p class="text-xs text-[#6e6e73] mt-0.5">Persistent records of utility meters, room conditions, and bilateral evidence acknowledgement.</p>
                </div>

                @if(!empty($isLandlord) || !empty($isStaff))
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            @click="inspectionModal = true; inspectionType = 'move_in'"
                            class="px-4 py-2 rounded-full bg-[#f5f5f7] border border-[#e7e7ea] hover:bg-[#dce8e2] text-[#1d1d1f] hover:text-[#315c50] text-xs font-semibold transition cursor-pointer"
                        >
                            + Move-In Inspection
                        </button>
                        <button
                            type="button"
                            @click="inspectionModal = true; inspectionType = 'move_out'"
                            class="px-4 py-2 rounded-full bg-[#f5f5f7] border border-[#e7e7ea] hover:bg-[#dce8e2] text-[#1d1d1f] hover:text-[#315c50] text-xs font-semibold transition cursor-pointer"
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
                        <div class="rounded-2xl border border-[#e7e7ea] p-5 space-y-4 bg-[#f5f5f7]/60">
                            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2 border-b border-[#e7e7ea] pb-3">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-bold uppercase tracking-wider
                                        {{ $inspTypeVal === 'move_in' ? 'bg-[#dce8e2] text-[#315c50]' : 'bg-[#ece8df] text-[#1d1d1f]' }}">
                                        {{ $inspTypeLbl }}
                                    </span>
                                    <span class="text-xs text-[#6e6e73]">Date: <x-calendar-date :date="$inspection->inspection_date" /></span>
                                    <span class="text-xs text-[#6e6e73]">• Inspector: {{ $inspection->inspector?->name ?? 'Inspector' }}</span>
                                </div>

                                <div class="flex items-center gap-2 text-xs">
                                    @if($inspection->isFullyAcknowledged())
                                        <span class="px-2.5 py-0.5 rounded-full bg-[#dce8e2] text-[#315c50] font-semibold flex items-center gap-1">
                                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                            Bilaterally Acknowledged
                                        </span>
                                    @else
                                        @if(!$inspection->acknowledged_by_tenant_at && !empty($isTenant))
                                            <form method="POST" action="{{ route('inspections.acknowledge', $inspection->uuid) }}">
                                                @csrf
                                                <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold transition text-xs cursor-pointer">
                                                    Acknowledge Inspection
                                                </button>
                                            </form>
                                        @elseif(!$inspection->acknowledged_by_landlord_at && (!empty($isLandlord) || !empty($isStaff)))
                                            <form method="POST" action="{{ route('inspections.acknowledge', $inspection->uuid) }}">
                                                @csrf
                                                <button type="submit" class="px-3.5 py-1.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white font-semibold transition text-xs cursor-pointer">
                                                    Acknowledge Inspection
                                                </button>
                                            </form>
                                        @else
                                            <span class="text-amber-700 font-semibold">Pending Party Acknowledgement</span>
                                        @endif
                                    @endif
                                </div>
                            </div>

                            <!-- Meter Readings -->
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-4 text-xs">
                                <div class="bg-white p-3 rounded-2xl border border-[#e7e7ea]">
                                    <span class="text-[#6e6e73] block">Electricity Meter</span>
                                    <span class="font-semibold text-[#1d1d1f] text-sm mt-0.5 block">
                                        {{ $inspection->electricity_meter_reading !== null ? number_format((float) $inspection->electricity_meter_reading, 2) . ' kWh' : 'N/A' }}
                                    </span>
                                </div>
                                <div class="bg-white p-3 rounded-2xl border border-[#e7e7ea]">
                                    <span class="text-[#6e6e73] block">Water Meter</span>
                                    <span class="font-semibold text-[#1d1d1f] text-sm mt-0.5 block">
                                        {{ $inspection->water_meter_reading !== null ? number_format((float) $inspection->water_meter_reading, 2) . ' m³' : 'N/A' }}
                                    </span>
                                </div>
                                <div class="bg-white p-3 rounded-2xl border border-[#e7e7ea]">
                                    <span class="text-[#6e6e73] block">Tenant Ack</span>
                                    <span class="font-semibold text-[#1d1d1f] text-xs mt-0.5 block">
                                        {{ $inspection->acknowledged_by_tenant_at ? 'Confirmed' : 'Pending' }}
                                    </span>
                                </div>
                                <div class="bg-white p-3 rounded-2xl border border-[#e7e7ea]">
                                    <span class="text-[#6e6e73] block">Landlord Ack</span>
                                    <span class="font-semibold text-[#1d1d1f] text-xs mt-0.5 block">
                                        {{ $inspection->acknowledged_by_landlord_at ? 'Confirmed' : 'Pending' }}
                                    </span>
                                </div>
                            </div>

                            @if($inspection->notes)
                                <div class="text-xs text-[#1d1d1f] bg-white p-3 rounded-2xl border border-[#e7e7ea]">
                                    <span class="font-semibold text-[#1d1d1f] block mb-0.5">Notes:</span>
                                    {{ $inspection->notes }}
                                </div>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rounded-2xl bg-[#f5f5f7] border border-dashed border-[#e7e7ea] p-6 text-center text-xs text-[#6e6e73]">
                    No inspection records entered yet. Record move-in utility meters and condition before tenant occupancy.
                </div>
            @endif
        </div>

        <!-- Inspection Recording Modal (Alpine.js) -->
        <div
            x-show="inspectionModal"
            class="fixed inset-0 z-50 overflow-y-auto bg-[#1d1d1f]/60 backdrop-blur-xs flex items-center justify-center p-4"
            x-cloak
        >
            <div class="ere-panel max-w-lg w-full p-6 space-y-6 shadow-xl" @click.away="inspectionModal = false">
                <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                    <h3 class="text-base font-semibold text-[#1d1d1f]">
                        Record <span class="capitalize" x-text="inspectionType.replace('_', ' ')"></span> Inspection
                    </h3>
                    <button type="button" @click="inspectionModal = false" class="text-[#6e6e73] hover:text-[#1d1d1f] text-lg cursor-pointer">&times;</button>
                </div>

                <form method="POST" action="{{ route('leases.inspections.store', $lease->uuid) }}" class="space-y-4">
                    @csrf
                    <input type="hidden" name="inspection_type" :value="inspectionType">

                    <div>
                        <label for="inspection_date" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1">
                            Inspection Date *
                        </label>
                        <input
                            type="date"
                            id="inspection_date"
                            name="inspection_date"
                            value="{{ now()->toDateString() }}"
                            required
                            class="ere-input w-full px-3.5 py-2 text-xs"
                        >
                    </div>

                    <div class="grid grid-cols-2 gap-4">
                        <div>
                            <label for="electricity_meter_reading" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1">
                                Electricity (kWh)
                            </label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                id="electricity_meter_reading"
                                name="electricity_meter_reading"
                                placeholder="e.g. 14250.5"
                                class="ere-input w-full px-3.5 py-2 text-xs"
                            >
                        </div>
                        <div>
                            <label for="water_meter_reading" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1">
                                Water (m³)
                            </label>
                            <input
                                type="number"
                                step="0.01"
                                min="0"
                                id="water_meter_reading"
                                name="water_meter_reading"
                                placeholder="e.g. 340.2"
                                class="ere-input w-full px-3.5 py-2 text-xs"
                            >
                        </div>
                    </div>

                    <div>
                        <label for="inspection_notes" class="block text-xs font-semibold text-[#6e6e73] uppercase tracking-wider mb-1">
                            Condition Remarks / Notes
                        </label>
                        <textarea
                            id="inspection_notes"
                            name="notes"
                            rows="3"
                            placeholder="Walls painted fresh, 2 door keys delivered, bathroom fixtures operational..."
                            class="ere-input w-full p-3 text-xs"
                        ></textarea>
                    </div>

                    <div class="flex justify-end gap-3 pt-2">
                        <button type="button" @click="inspectionModal = false" class="px-5 py-2 rounded-full border border-[#e7e7ea] text-[#1d1d1f] text-xs font-semibold cursor-pointer">
                            Cancel
                        </button>
                        <button type="submit" class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold shadow-xs transition cursor-pointer">
                            Save Inspection
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
