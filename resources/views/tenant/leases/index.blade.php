<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8" x-data="{ tab: 'tenant' }">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#e7e7ea] pb-6">
            <div>
                <nav class="text-xs text-[#6e6e73] mb-1 flex flex-wrap items-center gap-2">
                    <a href="{{ url('/dashboard') }}" class="text-[#315c50] hover:underline font-medium">Dashboard</a>
                    <span>/</span>
                    <a href="{{ route('tenant.profile') }}" class="text-[#315c50] hover:underline font-medium">Tenant Management</a>
                    <span>/</span>
                    <span class="text-[#1d1d1f] font-semibold">Lease Contracts</span>
                </nav>
                <h1 class="text-3xl font-semibold text-[#1d1d1f] tracking-tight">Lease Contracts</h1>
                <p class="text-sm text-[#6e6e73] mt-1">Legally binding tenancy agreements, bilateral digital signatures, and inspection records.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('rental-applications.index') }}" class="px-5 py-2.5 rounded-full border border-[#e7e7ea] bg-white text-[#1d1d1f] hover:bg-[#f5f5f7] text-xs font-semibold transition">
                    Rental Applications
                </a>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="flex items-center gap-4 border-b border-[#e7e7ea] overflow-x-auto">
            <button
                type="button"
                @click="tab = 'tenant'"
                class="pb-3 text-sm font-semibold border-b-2 transition shrink-0 cursor-pointer"
                :class="tab === 'tenant' ? 'border-[#315c50] text-[#315c50]' : 'border-transparent text-[#6e6e73] hover:text-[#1d1d1f]'"
            >
                As Tenant ({{ $tenantLeases->count() }})
            </button>
            <button
                type="button"
                @click="tab = 'landlord'"
                class="pb-3 text-sm font-semibold border-b-2 transition shrink-0 cursor-pointer"
                :class="tab === 'landlord' ? 'border-[#315c50] text-[#315c50]' : 'border-transparent text-[#6e6e73] hover:text-[#1d1d1f]'"
            >
                As Landlord / Owner ({{ $landlordLeases->count() }})
            </button>
        </div>

        <!-- Tab 1: Tenant Leases -->
        <div x-show="tab === 'tenant'" class="space-y-4">
            @if($tenantLeases->count() > 0)
                <div class="grid grid-cols-1 gap-4">
                    @foreach($tenantLeases as $lease)
                        @php
                            $statusVal = is_object($lease->status) ? $lease->status->value : $lease->status;
                            $statusLbl = is_object($lease->status) ? $lease->status->label() : ucwords(str_replace('_', ' ', (string) $lease->status));
                        @endphp
                        <div class="ere-panel p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-6 hover:border-[#315c50] transition">
                            <div class="space-y-2 min-w-0">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-mono font-semibold bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea]">
                                        {{ $lease->lease_code }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold
                                        @if($statusVal === 'active') bg-[#dce8e2] text-[#315c50]
                                        @elseif($statusVal === 'pending_signatures') bg-amber-50 text-amber-800 border border-amber-200
                                        @elseif($statusVal === 'draft') bg-[#f5f5f7] text-[#6e6e73]
                                        @elseif($statusVal === 'completed') bg-sky-50 text-sky-800 border border-sky-200
                                        @else bg-rose-50 text-rose-800 border border-rose-200 @endif">
                                        {{ $statusLbl }}
                                    </span>
                                </div>
                                <h2 class="text-base font-semibold text-[#1d1d1f]">{{ $lease->property?->title ?? 'Contract Property' }}</h2>
                                <div class="flex flex-wrap items-center gap-3 text-xs text-[#6e6e73]">
                                    <span>Term: <x-calendar-date :date="$lease->start_date" /> – <x-calendar-date :date="$lease->end_date" /></span>
                                    <span>•</span>
                                    <span>Rent: <strong class="text-[#315c50]">{{ number_format((float) $lease->monthly_rent_etb, 2) }} ETB/mo</strong></span>
                                    <span>•</span>
                                    <span>Landlord: {{ $lease->landlord?->name ?? 'Verified Landlord' }}</span>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-3 shrink-0">
                                <a href="{{ route('rent.schedule', $lease->uuid) }}" class="px-4 py-2 rounded-full border border-[#e7e7ea] text-[#1d1d1f] hover:bg-[#f5f5f7] text-xs font-semibold transition">
                                    Rent Schedule
                                </a>
                                <a href="{{ route('leases.show', $lease->uuid) }}" class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition">
                                    View Contract &rarr;
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="ere-panel border-dashed p-12 text-center space-y-3">
                    <div class="w-12 h-12 mx-auto rounded-full bg-[#dce8e2] text-[#315c50] flex items-center justify-center text-xl">📜</div>
                    <h3 class="text-sm font-semibold text-[#1d1d1f]">No active or past lease contracts</h3>
                    <p class="text-xs text-[#6e6e73] max-w-sm mx-auto">When your rental application is approved by a landlord and converted, your formal lease agreement will appear here.</p>
                </div>
            @endif
        </div>

        <!-- Tab 2: Landlord Leases -->
        <div x-show="tab === 'landlord'" class="space-y-4" x-cloak>
            @if($landlordLeases->count() > 0)
                <div class="grid grid-cols-1 gap-4">
                    @foreach($landlordLeases as $lease)
                        @php
                            $statusVal = is_object($lease->status) ? $lease->status->value : $lease->status;
                            $statusLbl = is_object($lease->status) ? $lease->status->label() : ucwords(str_replace('_', ' ', (string) $lease->status));
                        @endphp
                        <div class="ere-panel p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-6 hover:border-[#315c50] transition">
                            <div class="space-y-2 min-w-0">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-mono font-semibold bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea]">
                                        {{ $lease->lease_code }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold
                                        @if($statusVal === 'active') bg-[#dce8e2] text-[#315c50]
                                        @elseif($statusVal === 'pending_signatures') bg-amber-50 text-amber-800 border border-amber-200
                                        @elseif($statusVal === 'draft') bg-[#f5f5f7] text-[#6e6e73]
                                        @elseif($statusVal === 'completed') bg-sky-50 text-sky-800 border border-sky-200
                                        @else bg-rose-50 text-rose-800 border border-rose-200 @endif">
                                        {{ $statusLbl }}
                                    </span>
                                </div>
                                <h2 class="text-base font-semibold text-[#1d1d1f]">{{ $lease->property?->title ?? 'Contract Property' }}</h2>
                                <div class="flex flex-wrap items-center gap-3 text-xs text-[#6e6e73]">
                                    <span>Tenant: <strong class="text-[#1d1d1f]">{{ $lease->tenant?->name ?? 'Registered Tenant' }}</strong></span>
                                    <span>•</span>
                                    <span>Term: <x-calendar-date :date="$lease->start_date" /> – <x-calendar-date :date="$lease->end_date" /></span>
                                    <span>•</span>
                                    <span>Rent: <strong class="text-[#315c50]">{{ number_format((float) $lease->monthly_rent_etb, 2) }} ETB/mo</strong></span>
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-3 shrink-0">
                                <a href="{{ route('rent.schedule', $lease->uuid) }}" class="px-4 py-2 rounded-full border border-[#e7e7ea] text-[#1d1d1f] hover:bg-[#f5f5f7] text-xs font-semibold transition">
                                    Rent Schedule &amp; Ledger
                                </a>
                                <a href="{{ route('leases.show', $lease->uuid) }}" class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition">
                                    View Contract &rarr;
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="ere-panel border-dashed p-12 text-center space-y-3">
                    <div class="w-12 h-12 mx-auto rounded-full bg-[#dce8e2] text-[#315c50] flex items-center justify-center text-xl">🏢</div>
                    <h3 class="text-sm font-semibold text-[#1d1d1f]">No managed leases</h3>
                    <p class="text-xs text-[#6e6e73] max-w-sm mx-auto">Convert approved tenant applications into lease contracts to track rentals and collect payments.</p>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
