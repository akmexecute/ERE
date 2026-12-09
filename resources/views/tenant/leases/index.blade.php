<x-app-layout>
    <div class="min-h-screen bg-[var(--bg)] pb-14 text-[var(--ink)]" x-data="{ tab: 'tenant' }">
        <!-- Haven Page Hero -->
        <section class="haven-page-hero mb-8">
            <div class="wrap flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <div class="haven-fade">
                    <nav class="haven-breadcrumb mb-2" aria-label="Breadcrumb">
                        <a href="{{ url('/dashboard') }}">Dashboard</a>
                        <span class="opacity-40">/</span>
                        <a href="{{ route('tenant.profile') }}">Tenant Management</a>
                        <span class="opacity-40">/</span>
                        <span class="text-[var(--ink)] font-semibold">Lease Contracts</span>
                    </nav>
                    <h1 class="text-2xl sm:text-4xl font-bold text-[var(--ink)] tracking-tight font-display">Lease Contracts</h1>
                    <p class="text-sm text-[var(--muted)] mt-1">Legally binding tenancy agreements, bilateral digital signatures, and inspection records.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a href="{{ route('rental-applications.index') }}" class="btn haven-btn-press text-xs">
                        Rental Applications
                    </a>
                </div>
            </div>
        </section>

        <div class="wrap space-y-6">
            <!-- Navigation Tabs -->
            <div class="flex items-center gap-6 border-b border-[var(--line)] overflow-x-auto">
                <button
                    type="button"
                    @click="tab = 'tenant'"
                    class="pb-3.5 text-sm font-semibold border-b-2 transition shrink-0 cursor-pointer"
                    :class="tab === 'tenant' ? 'border-[var(--accent)] text-[var(--accent)]' : 'border-transparent text-[var(--muted)] hover:text-[var(--ink)]'"
                >
                    As Tenant ({{ $tenantLeases->count() }})
                </button>
                <button
                    type="button"
                    @click="tab = 'landlord'"
                    class="pb-3.5 text-sm font-semibold border-b-2 transition shrink-0 cursor-pointer"
                    :class="tab === 'landlord' ? 'border-[var(--accent)] text-[var(--accent)]' : 'border-transparent text-[var(--muted)] hover:text-[var(--ink)]'"
                >
                    As Landlord / Owner ({{ $landlordLeases->count() }})
                </button>
            </div>

            <!-- Tab 1: Tenant Leases -->
            <div x-show="tab === 'tenant'" class="space-y-4 haven-tab-panel">
                @if($tenantLeases->count() > 0)
                    <div class="grid grid-cols-1 gap-4 haven-stagger">
                        @foreach($tenantLeases as $lease)
                            @php
                                $statusVal = is_object($lease->status) ? $lease->status->value : $lease->status;
                                $statusLbl = is_object($lease->status) ? $lease->status->label() : ucwords(str_replace('_', ' ', (string) $lease->status));
                            @endphp
                            <div class="haven-card haven-card-hover p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-6">
                                <div class="space-y-2 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <span class="haven-pill-neutral font-mono text-xs">
                                            {{ $lease->lease_code }}
                                        </span>
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold
                                            @if($statusVal === 'active') bg-[var(--accent-soft)] text-[var(--accent)]
                                            @elseif($statusVal === 'pending_signatures') bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/25
                                            @elseif($statusVal === 'draft') bg-[var(--surface-2)] text-[var(--muted)]
                                            @elseif($statusVal === 'completed') bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/25
                                            @else bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/25 @endif">
                                            {{ $statusLbl }}
                                        </span>
                                    </div>
                                    <h2 class="text-base font-bold text-[var(--ink)]">{{ $lease->property?->title ?? 'Contract Property' }}</h2>
                                    <div class="flex flex-wrap items-center gap-3 text-xs text-[var(--muted)]">
                                        <span>Term: <x-calendar-date :date="$lease->start_date" /> – <x-calendar-date :date="$lease->end_date" /></span>
                                        <span>•</span>
                                        <span>Rent: <strong class="text-[var(--accent)] tabular-nums">{{ number_format((float) $lease->monthly_rent_etb, 2) }} ETB/mo</strong></span>
                                        <span>•</span>
                                        <span>Landlord: {{ $lease->landlord?->name ?? 'Verified Landlord' }}</span>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-3 shrink-0">
                                    <a href="{{ route('rent.schedule', $lease->uuid) }}" class="btn haven-btn-press text-xs py-2 px-4">
                                        Rent Schedule
                                    </a>
                                    <a href="{{ route('leases.show', $lease->uuid) }}" class="btn btn-primary haven-btn-press text-xs py-2 px-5">
                                        View Contract &rarr;
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="haven-card border-dashed p-12 text-center space-y-3">
                        <div class="w-12 h-12 mx-auto rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] border border-[var(--line)] flex items-center justify-center text-xl">📜</div>
                        <h3 class="text-sm font-bold text-[var(--ink)]">No active or past lease contracts</h3>
                        <p class="text-xs text-[var(--muted)] max-w-sm mx-auto">When your rental application is approved by a landlord and converted, your formal lease agreement will appear here.</p>
                    </div>
                @endif
            </div>

            <!-- Tab 2: Landlord Leases -->
            <div x-show="tab === 'landlord'" class="space-y-4 haven-tab-panel" x-cloak>
                @if($landlordLeases->count() > 0)
                    <div class="grid grid-cols-1 gap-4 haven-stagger">
                        @foreach($landlordLeases as $lease)
                            @php
                                $statusVal = is_object($lease->status) ? $lease->status->value : $lease->status;
                                $statusLbl = is_object($lease->status) ? $lease->status->label() : ucwords(str_replace('_', ' ', (string) $lease->status));
                            @endphp
                            <div class="haven-card haven-card-hover p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-6">
                                <div class="space-y-2 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <span class="haven-pill-neutral font-mono text-xs">
                                            {{ $lease->lease_code }}
                                        </span>
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold
                                            @if($statusVal === 'active') bg-[var(--accent-soft)] text-[var(--accent)]
                                            @elseif($statusVal === 'pending_signatures') bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/25
                                            @elseif($statusVal === 'draft') bg-[var(--surface-2)] text-[var(--muted)]
                                            @elseif($statusVal === 'completed') bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/25
                                            @else bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/25 @endif">
                                            {{ $statusLbl }}
                                        </span>
                                    </div>
                                    <h2 class="text-base font-bold text-[var(--ink)]">{{ $lease->property?->title ?? 'Contract Property' }}</h2>
                                    <div class="flex flex-wrap items-center gap-3 text-xs text-[var(--muted)]">
                                        <span>Tenant: <strong class="text-[var(--ink)]">{{ $lease->tenant?->name ?? 'Registered Tenant' }}</strong></span>
                                        <span>•</span>
                                        <span>Term: <x-calendar-date :date="$lease->start_date" /> – <x-calendar-date :date="$lease->end_date" /></span>
                                        <span>•</span>
                                        <span>Rent: <strong class="text-[var(--accent)] tabular-nums">{{ number_format((float) $lease->monthly_rent_etb, 2) }} ETB/mo</strong></span>
                                    </div>
                                </div>

                                <div class="flex flex-wrap items-center gap-3 shrink-0">
                                    <a href="{{ route('rent.schedule', $lease->uuid) }}" class="btn haven-btn-press text-xs py-2 px-4">
                                        Rent Schedule &amp; Ledger
                                    </a>
                                    <a href="{{ route('leases.show', $lease->uuid) }}" class="btn btn-primary haven-btn-press text-xs py-2 px-5">
                                        View Contract &rarr;
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="haven-card border-dashed p-12 text-center space-y-3">
                        <div class="w-12 h-12 mx-auto rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] border border-[var(--line)] flex items-center justify-center text-xl">🏢</div>
                        <h3 class="text-sm font-bold text-[var(--ink)]">No managed leases</h3>
                        <p class="text-xs text-[var(--muted)] max-w-sm mx-auto">Convert approved tenant applications into lease contracts to track rentals and collect payments.</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
