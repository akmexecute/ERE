<x-ere.dashboard-shell
    :title="__('Rental Applications')"
    :subtitle="__('Review applicant requests, manage background screenings, and convert approvals to formal leases.')"
    activeWorkspace="personal"
    activeNav="purchases"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => url('/dashboard')],
        ['label' => __('Tenant Management'), 'url' => route('tenant.profile')],
        ['label' => __('Rental Applications')]
    ]"
>
    <x-slot:actions>
        <div class="flex flex-wrap items-center gap-3 shrink-0">
            <a href="{{ route('rental-applications.create') }}" class="btn btn-primary haven-btn-press text-xs whitespace-nowrap">
                + {{ __('Apply for Property') }}
            </a>
            <a href="{{ url('/search?mode=RENT') }}" class="btn haven-btn-press text-xs whitespace-nowrap">
                {{ __('Browse Rentals') }}
            </a>
        </div>
    </x-slot:actions>

    <div class="space-y-6 text-[var(--ink)]" x-data="{ tab: 'sent' }">
            <!-- Navigation Tabs -->
            <div class="flex items-center gap-6 border-b border-[var(--line)] overflow-x-auto">
                <button
                    type="button"
                    @click="tab = 'sent'"
                    class="pb-3.5 text-sm font-semibold border-b-2 transition shrink-0 cursor-pointer"
                    :class="tab === 'sent' ? 'border-[var(--accent)] text-[var(--accent)]' : 'border-transparent text-[var(--muted)] hover:text-[var(--ink)]'"
                >
                    My Submitted Applications ({{ $sentApplications->count() }})
                </button>
                <button
                    type="button"
                    @click="tab = 'received'"
                    class="pb-3.5 text-sm font-semibold border-b-2 transition shrink-0 cursor-pointer"
                    :class="tab === 'received' ? 'border-[var(--accent)] text-[var(--accent)]' : 'border-transparent text-[var(--muted)] hover:text-[var(--ink)]'"
                >
                    Received from Prospective Tenants ({{ $receivedApplications->count() }})
                </button>
            </div>

            <!-- Tab 1: Sent Applications -->
            <div x-show="tab === 'sent'" class="space-y-4 haven-tab-panel">
                @if($sentApplications->count() > 0)
                    <div class="grid grid-cols-1 gap-4 haven-stagger">
                        @foreach($sentApplications as $app)
                            @php
                                $statusVal = is_object($app->status) ? $app->status->value : $app->status;
                                $statusLbl = is_object($app->status) ? $app->status->label() : ucwords(str_replace('_', ' ', (string) $app->status));
                            @endphp
                            <div class="haven-card haven-card-hover p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-6">
                                <div class="space-y-2 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <span class="haven-pill-neutral font-mono text-xs">
                                            {{ $app->application_code }}
                                        </span>
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold
                                            @if($statusVal === 'approved') bg-[var(--accent-soft)] text-[var(--accent)]
                                            @elseif($statusVal === 'submitted') bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/25
                                            @elseif($statusVal === 'document_review') bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/25
                                            @elseif($statusVal === 'converted_to_lease') bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]
                                            @elseif($statusVal === 'rejected') bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/25
                                            @else bg-[var(--surface-2)] text-[var(--muted)] @endif">
                                            {{ $statusLbl }}
                                        </span>
                                    </div>
                                    <h2 class="text-base font-bold text-[var(--ink)]">{{ $app->property?->title ?? 'Property #' . $app->property_id }}</h2>
                                    <div class="flex flex-wrap items-center gap-3 text-xs text-[var(--muted)]">
                                        <span>Move-in: <x-calendar-date :date="$app->desired_move_in_date" /></span>
                                        <span>•</span>
                                        <span>Term: {{ $app->lease_duration_months }} months</span>
                                        <span>•</span>
                                        <span>Proposed: <strong class="text-[var(--ink)] tabular-nums">{{ number_format((float) $app->proposed_monthly_rent_etb, 2) }} ETB/mo</strong></span>
                                        <span>•</span>
                                        <span>Landlord: {{ $app->landlord?->name ?? 'Verified Owner' }}</span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-3 shrink-0">
                                    <a href="{{ route('rental-applications.show', $app->uuid) }}" class="btn haven-btn-press text-xs py-2 px-4">
                                        View Application &rarr;
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="haven-card border-dashed p-12 text-center space-y-3">
                        <div class="w-12 h-12 mx-auto rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] border border-[var(--line)] flex items-center justify-center"><x-ere.icon name="file-text" /></div>
                        <h3 class="text-sm font-bold text-[var(--ink)]">No rental applications submitted</h3>
                        <p class="text-xs text-[var(--muted)] max-w-sm mx-auto">Browse verified rental apartments, villas, and commercial spaces on the national marketplace and submit your application.</p>
                        <div class="flex flex-wrap items-center justify-center gap-3 pt-2">
                            <a href="{{ route('rental-applications.create') }}" class="btn btn-primary haven-btn-press text-xs">
                                Apply for Tenancy
                            </a>
                            <a href="{{ url('/search?mode=RENT') }}" class="btn haven-btn-press text-xs">
                                Browse Rentals
                            </a>
                        </div>
                    </div>
                @endif
            </div>

            <!-- Tab 2: Received Applications -->
            <div x-show="tab === 'received'" class="space-y-4 haven-tab-panel" x-cloak>
                @if($receivedApplications->count() > 0)
                    <div class="grid grid-cols-1 gap-4 haven-stagger">
                        @foreach($receivedApplications as $app)
                            @php
                                $statusVal = is_object($app->status) ? $app->status->value : $app->status;
                                $statusLbl = is_object($app->status) ? $app->status->label() : ucwords(str_replace('_', ' ', (string) $app->status));
                            @endphp
                            <div class="haven-card haven-card-hover p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-6">
                                <div class="space-y-2 min-w-0">
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <span class="haven-pill-neutral font-mono text-xs">
                                            {{ $app->application_code }}
                                        </span>
                                        <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold
                                            @if($statusVal === 'approved') bg-[var(--accent-soft)] text-[var(--accent)]
                                            @elseif($statusVal === 'submitted') bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/25
                                            @elseif($statusVal === 'document_review') bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/25
                                            @elseif($statusVal === 'converted_to_lease') bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]
                                            @elseif($statusVal === 'rejected') bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/25
                                            @else bg-[var(--surface-2)] text-[var(--muted)] @endif">
                                            {{ $statusLbl }}
                                        </span>
                                    </div>
                                    <h2 class="text-base font-bold text-[var(--ink)]">{{ $app->property?->title ?? 'Property #' . $app->property_id }}</h2>
                                    <div class="flex flex-wrap items-center gap-3 text-xs text-[var(--muted)]">
                                        <span>Applicant: <strong class="text-[var(--ink)]">{{ $app->tenant?->name ?? 'Prospective Tenant' }}</strong></span>
                                        <span>•</span>
                                        <span>Move-in: <x-calendar-date :date="$app->desired_move_in_date" /></span>
                                        <span>•</span>
                                        <span>Offered: <strong class="text-[var(--ink)] tabular-nums">{{ number_format((float) $app->proposed_monthly_rent_etb, 2) }} ETB/mo</strong></span>
                                        <span>•</span>
                                        <span>Occupants: {{ $app->occupant_count }}</span>
                                    </div>
                                </div>

                                <div class="flex items-center gap-3 shrink-0">
                                    <a href="{{ route('rental-applications.show', $app->uuid) }}" class="btn btn-primary haven-btn-press text-xs py-2 px-5">
                                        Review Application &rarr;
                                    </a>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="haven-card border-dashed p-12 text-center space-y-3">
                        <div class="w-12 h-12 mx-auto rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] border border-[var(--line)] flex items-center justify-center"><x-ere.icon name="inbox" /></div>
                        <h3 class="text-sm font-bold text-[var(--ink)]">No applications received</h3>
                        <p class="text-xs text-[var(--muted)] max-w-sm mx-auto">When prospective tenants apply for your rental properties or development units, their applications will be listed here for screening.</p>
                    </div>
                @endif
        </div>
    </div>
</x-ere.dashboard-shell>
