<x-app-layout>
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 space-y-8" x-data="{ tab: 'sent' }">
        <!-- Breadcrumb & Header -->
        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 border-b border-[#e7e7ea] pb-6">
            <div>
                <nav class="text-xs text-[#6e6e73] mb-1 flex flex-wrap items-center gap-2">
                    <a href="{{ url('/dashboard') }}" class="text-[#315c50] hover:underline font-medium">Dashboard</a>
                    <span>/</span>
                    <a href="{{ route('tenant.profile') }}" class="text-[#315c50] hover:underline font-medium">Tenant Management</a>
                    <span>/</span>
                    <span class="text-[#1d1d1f] font-semibold">Rental Applications</span>
                </nav>
                <h1 class="text-3xl font-semibold text-[#1d1d1f] tracking-tight">Rental Applications</h1>
                <p class="text-sm text-[#6e6e73] mt-1">Review applicant requests, manage background screenings, and convert approvals to formal leases.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('rental-applications.create') }}" class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition shadow-xs">
                    + Apply for Property
                </a>
                <a href="{{ url('/search?mode=RENT') }}" class="px-5 py-2.5 rounded-full border border-[#e7e7ea] bg-white text-[#1d1d1f] hover:bg-[#f5f5f7] text-xs font-semibold transition">
                    Browse Rentals
                </a>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <div class="flex items-center gap-4 border-b border-[#e7e7ea] overflow-x-auto">
            <button
                type="button"
                @click="tab = 'sent'"
                class="pb-3 text-sm font-semibold border-b-2 transition shrink-0 cursor-pointer"
                :class="tab === 'sent' ? 'border-[#315c50] text-[#315c50]' : 'border-transparent text-[#6e6e73] hover:text-[#1d1d1f]'"
            >
                My Submitted Applications ({{ $sentApplications->count() }})
            </button>
            <button
                type="button"
                @click="tab = 'received'"
                class="pb-3 text-sm font-semibold border-b-2 transition shrink-0 cursor-pointer"
                :class="tab === 'received' ? 'border-[#315c50] text-[#315c50]' : 'border-transparent text-[#6e6e73] hover:text-[#1d1d1f]'"
            >
                Received from Prospective Tenants ({{ $receivedApplications->count() }})
            </button>
        </div>

        <!-- Tab 1: Sent Applications -->
        <div x-show="tab === 'sent'" class="space-y-4">
            @if($sentApplications->count() > 0)
                <div class="grid grid-cols-1 gap-4">
                    @foreach($sentApplications as $app)
                        @php
                            $statusVal = is_object($app->status) ? $app->status->value : $app->status;
                            $statusLbl = is_object($app->status) ? $app->status->label() : ucwords(str_replace('_', ' ', (string) $app->status));
                        @endphp
                        <div class="ere-panel p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-6 hover:border-[#315c50] transition">
                            <div class="space-y-2 min-w-0">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-mono font-semibold bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea]">
                                        {{ $app->application_code }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold
                                        @if($statusVal === 'approved') bg-[#dce8e2] text-[#315c50]
                                        @elseif($statusVal === 'submitted') bg-sky-50 text-sky-800 border border-sky-200
                                        @elseif($statusVal === 'document_review') bg-amber-50 text-amber-800 border border-amber-200
                                        @elseif($statusVal === 'converted_to_lease') bg-[#ece8df] text-[#1d1d1f]
                                        @elseif($statusVal === 'rejected') bg-rose-50 text-rose-800 border border-rose-200
                                        @else bg-[#f5f5f7] text-[#6e6e73] @endif">
                                        {{ $statusLbl }}
                                    </span>
                                </div>
                                <h2 class="text-base font-semibold text-[#1d1d1f]">{{ $app->property?->title ?? 'Property #' . $app->property_id }}</h2>
                                <div class="flex flex-wrap items-center gap-3 text-xs text-[#6e6e73]">
                                    <span>Move-in: <x-calendar-date :date="$app->desired_move_in_date" /></span>
                                    <span>•</span>
                                    <span>Term: {{ $app->lease_duration_months }} months</span>
                                    <span>•</span>
                                    <span>Proposed: <strong class="text-[#1d1d1f]">{{ number_format((float) $app->proposed_monthly_rent_etb, 2) }} ETB/mo</strong></span>
                                    <span>•</span>
                                    <span>Landlord: {{ $app->landlord?->name ?? 'Verified Owner' }}</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-3 shrink-0">
                                <a href="{{ route('rental-applications.show', $app->uuid) }}" class="px-4 py-2 rounded-full bg-[#f5f5f7] border border-[#e7e7ea] hover:bg-[#dce8e2] hover:text-[#315c50] text-[#1d1d1f] text-xs font-semibold transition">
                                    View Application &rarr;
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="ere-panel border-dashed p-12 text-center space-y-3">
                    <div class="w-12 h-12 mx-auto rounded-full bg-[#dce8e2] text-[#315c50] flex items-center justify-center text-xl">📄</div>
                    <h3 class="text-sm font-semibold text-[#1d1d1f]">No rental applications submitted</h3>
                    <p class="text-xs text-[#6e6e73] max-w-sm mx-auto">Browse verified rental apartments, villas, and commercial spaces on the national marketplace and submit your application.</p>
                    <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                        <a href="{{ route('rental-applications.create') }}" class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition">
                            Apply for Tenancy
                        </a>
                        <a href="{{ url('/search?mode=RENT') }}" class="px-5 py-2 rounded-full border border-[#e7e7ea] text-[#1d1d1f] hover:bg-[#f5f5f7] text-xs font-semibold transition">
                            Browse Rentals
                        </a>
                    </div>
                </div>
            @endif
        </div>

        <!-- Tab 2: Received Applications -->
        <div x-show="tab === 'received'" class="space-y-4" x-cloak>
            @if($receivedApplications->count() > 0)
                <div class="grid grid-cols-1 gap-4">
                    @foreach($receivedApplications as $app)
                        @php
                            $statusVal = is_object($app->status) ? $app->status->value : $app->status;
                            $statusLbl = is_object($app->status) ? $app->status->label() : ucwords(str_replace('_', ' ', (string) $app->status));
                        @endphp
                        <div class="ere-panel p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-6 hover:border-[#315c50] transition">
                            <div class="space-y-2 min-w-0">
                                <div class="flex flex-wrap items-center gap-2.5">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-mono font-semibold bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea]">
                                        {{ $app->application_code }}
                                    </span>
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold
                                        @if($statusVal === 'approved') bg-[#dce8e2] text-[#315c50]
                                        @elseif($statusVal === 'submitted') bg-sky-50 text-sky-800 border border-sky-200
                                        @elseif($statusVal === 'document_review') bg-amber-50 text-amber-800 border border-amber-200
                                        @elseif($statusVal === 'converted_to_lease') bg-[#ece8df] text-[#1d1d1f]
                                        @elseif($statusVal === 'rejected') bg-rose-50 text-rose-800 border border-rose-200
                                        @else bg-[#f5f5f7] text-[#6e6e73] @endif">
                                        {{ $statusLbl }}
                                    </span>
                                </div>
                                <h2 class="text-base font-semibold text-[#1d1d1f]">{{ $app->property?->title ?? 'Property #' . $app->property_id }}</h2>
                                <div class="flex flex-wrap items-center gap-3 text-xs text-[#6e6e73]">
                                    <span>Applicant: <strong class="text-[#1d1d1f]">{{ $app->tenant?->name ?? 'Prospective Tenant' }}</strong></span>
                                    <span>•</span>
                                    <span>Move-in: <x-calendar-date :date="$app->desired_move_in_date" /></span>
                                    <span>•</span>
                                    <span>Offered: <strong class="text-[#1d1d1f]">{{ number_format((float) $app->proposed_monthly_rent_etb, 2) }} ETB/mo</strong></span>
                                    <span>•</span>
                                    <span>Occupants: {{ $app->occupant_count }}</span>
                                </div>
                            </div>

                            <div class="flex items-center gap-3 shrink-0">
                                <a href="{{ route('rental-applications.show', $app->uuid) }}" class="px-5 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold transition">
                                    Review Application &rarr;
                                </a>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="ere-panel border-dashed p-12 text-center space-y-3">
                    <div class="w-12 h-12 mx-auto rounded-full bg-[#dce8e2] text-[#315c50] flex items-center justify-center text-xl">📥</div>
                    <h3 class="text-sm font-semibold text-[#1d1d1f]">No applications received</h3>
                    <p class="text-xs text-[#6e6e73] max-w-sm mx-auto">When prospective tenants apply for your rental properties or development units, their applications will be listed here for screening.</p>
                </div>
            @endif
        </div>
    </div>
</x-app-layout>
