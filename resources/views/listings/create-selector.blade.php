<x-ere.dashboard-shell
    :title="__('What would you like to publish?')"
    :subtitle="__('Select the commercial model for your property. Each pathway configures the appropriate pricing terms, documentation vault, real-time Listing Quality Score, Auto-Calculated Price per m², and regulatory screening.')"
    activeWorkspace="seller"
    activeNav="my_listings"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => __('Step 1 of 2: Listing Selection')]
    ]"
>
    <x-slot:actions>
        <div class="flex items-center gap-2 shrink-0">
            <span class="inline-flex items-center rounded-full bg-white/10 border border-white/15 px-3 py-1 text-xs font-semibold text-white">
                {{ __('Step 1 of 2: Listing Selection') }}
            </span>
        </div>
    </x-slot:actions>

    <div class="space-y-8 text-[var(--ink)]">
            <!-- 6 Guided Choices Grid -->
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 haven-stagger">

                <!-- 1. Property for Sale -->
                <a
                    href="{{ route('listings.wizard', ['type' => 'sale']) }}"
                    class="group relative haven-card haven-card-hover p-6 flex flex-col justify-between"
                >
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="w-10 h-10 rounded-xl bg-[var(--accent-soft)] text-[var(--accent)] flex items-center justify-center"><x-ere.icon name="home" /></span>
                            <span class="haven-pill text-[10px] font-bold uppercase tracking-wider">
                                BUY Mode
                            </span>
                        </div>
                        <h3 class="text-lg font-bold text-[var(--ink)] group-hover:text-[var(--accent)] transition font-display">Property for Sale</h3>
                        <p class="text-xs text-[var(--muted)] leading-relaxed">
                            Residential villas, townhouses, luxury apartments, or commercial premises for outright purchase.
                        </p>
                        <ul class="text-[11px] text-[var(--muted)] space-y-1.5 pt-3 border-t border-[var(--line)]">
                            <li class="flex items-center gap-1.5">
                                <x-ere.icon name="check" class="text-[var(--accent)]" /> Total asking price in ETB
                            </li>
                            <li class="flex items-center gap-1.5">
                                <x-ere.icon name="check" class="text-[var(--accent)]" /> Title deed vault &amp; ownership verification
                            </li>
                            <li class="flex items-center gap-1.5">
                                <x-ere.icon name="check" class="text-[var(--accent)]" /> Multi-round buyer negotiation engine
                            </li>
                        </ul>
                    </div>
                    <div class="mt-6 pt-4 border-t border-[var(--line)] flex items-center justify-between text-xs font-semibold text-[var(--accent)] group-hover:translate-x-0.5 transition">
                        <span>Publish for sale</span>
                        <span>&rarr;</span>
                    </div>
                </a>

                <!-- 2. Property for Rent -->
                <a
                    href="{{ route('listings.wizard', ['type' => 'rent']) }}"
                    class="group relative haven-card haven-card-hover p-6 flex flex-col justify-between"
                >
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="w-10 h-10 rounded-xl bg-sky-500/10 text-sky-600 dark:text-sky-300 flex items-center justify-center"><x-ere.icon name="key" /></span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-sky-500/15 text-sky-700 dark:text-sky-300 border border-sky-500/25">
                                RENT Mode
                            </span>
                        </div>
                        <h3 class="text-lg font-bold text-[var(--ink)] group-hover:text-[var(--accent)] transition font-display">Property for Rent</h3>
                        <p class="text-xs text-[var(--muted)] leading-relaxed">
                            Monthly residential apartments, furnished villas, or long-term family homes.
                        </p>
                        <ul class="text-[11px] text-[var(--muted)] space-y-1.5 pt-3 border-t border-[var(--line)]">
                            <li class="flex items-center gap-1.5">
                                <x-ere.icon name="check" class="text-[var(--accent)]" /> Monthly &amp; quarterly rent schedules
                            </li>
                            <li class="flex items-center gap-1.5">
                                <x-ere.icon name="check" class="text-[var(--accent)]" /> Security deposit &amp; utility agreements
                            </li>
                            <li class="flex items-center gap-1.5">
                                <x-ere.icon name="check" class="text-[var(--accent)]" /> Verified tenant screening applications
                            </li>
                        </ul>
                    </div>
                    <div class="mt-6 pt-4 border-t border-[var(--line)] flex items-center justify-between text-xs font-semibold text-[var(--accent)] group-hover:translate-x-0.5 transition">
                        <span>Publish for rent</span>
                        <span>&rarr;</span>
                    </div>
                </a>

                <!-- 3. Commercial or Residential Lease -->
                <a
                    href="{{ route('listings.wizard', ['type' => 'lease']) }}"
                    class="group relative haven-card haven-card-hover p-6 flex flex-col justify-between"
                >
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="w-10 h-10 rounded-xl bg-[var(--accent-soft)] text-[var(--accent)] flex items-center justify-center"><x-ere.icon name="file-text" /></span>
                            <span class="haven-pill-neutral text-[10px] font-bold uppercase tracking-wider">
                                LEASE Mode
                            </span>
                        </div>
                        <h3 class="text-lg font-bold text-[var(--ink)] group-hover:text-[var(--accent)] transition font-display">Commercial / Long Lease</h3>
                        <p class="text-xs text-[var(--muted)] leading-relaxed">
                            Multi-year corporate office floors, retail bank branches, industrial warehouses, or long-term ground leases.
                        </p>
                        <ul class="text-[11px] text-[var(--muted)] space-y-1.5 pt-3 border-t border-[var(--line)]">
                            <li class="flex items-center gap-1.5">
                                <x-ere.icon name="check" class="text-[var(--accent)]" /> Multi-year term &amp; annual escalations
                            </li>
                            <li class="flex items-center gap-1.5">
                                <x-ere.icon name="check" class="text-[var(--accent)]" /> VAT &amp; ERCA sequential tax invoices
                            </li>
                            <li class="flex items-center gap-1.5">
                                <x-ere.icon name="check" class="text-[var(--accent)]" /> Commercial zoning &amp; mandate rules
                            </li>
                        </ul>
                    </div>
                    <div class="mt-6 pt-4 border-t border-[var(--line)] flex items-center justify-between text-xs font-semibold text-[var(--accent)] group-hover:translate-x-0.5 transition">
                        <span>Publish commercial lease</span>
                        <span>&rarr;</span>
                    </div>
                </a>

                <!-- 4. Land / Plot -->
                <a
                    href="{{ route('listings.wizard', ['type' => 'land']) }}"
                    class="group relative haven-card haven-card-hover p-6 flex flex-col justify-between"
                >
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="w-10 h-10 rounded-xl bg-[var(--accent-soft)] text-[var(--accent)] flex items-center justify-center"><x-ere.icon name="map-pin" /></span>
                            <span class="haven-pill-neutral text-[10px] font-bold uppercase tracking-wider">
                                Land (LND)
                            </span>
                        </div>
                        <h3 class="text-lg font-bold text-[var(--ink)] group-hover:text-[var(--accent)] transition font-display">Land / Plot</h3>
                        <p class="text-xs text-[var(--muted)] leading-relaxed">
                            Residential villa plots, commercial development acreage, or industrial land parcels.
                        </p>
                        <ul class="text-[11px] text-[var(--muted)] space-y-1.5 pt-3 border-t border-[var(--line)]">
                            <li class="flex items-center gap-1.5">
                                <x-ere.icon name="check" class="text-[var(--accent)]" /> Land area (m²) basis &amp; price/m² calculation
                            </li>
                            <li class="flex items-center gap-1.5">
                                <x-ere.icon name="check" class="text-[var(--accent)]" /> Topography, soil, &amp; road frontage specs
                            </li>
                            <li class="flex items-center gap-1.5">
                                <x-ere.icon name="check" class="text-[var(--accent)]" /> No bedroom or bathroom requirements
                            </li>
                        </ul>
                    </div>
                    <div class="mt-6 pt-4 border-t border-[var(--line)] flex items-center justify-between text-xs font-semibold text-[var(--accent)] group-hover:translate-x-0.5 transition">
                        <span>Publish land listing</span>
                        <span>&rarr;</span>
                    </div>
                </a>

                <!-- 5. Short-Stay Accommodation -->
                <a
                    href="{{ route('listings.wizard', ['type' => 'stay']) }}"
                    class="group relative haven-card haven-card-hover p-6 flex flex-col justify-between"
                >
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="w-10 h-10 rounded-xl bg-amber-500/10 text-amber-600 dark:text-amber-300 flex items-center justify-center"><x-ere.icon name="hotel" /></span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-amber-500/15 text-amber-700 dark:text-amber-300 border border-amber-500/25">
                                STAY Mode
                            </span>
                        </div>
                        <h3 class="text-lg font-bold text-[var(--ink)] group-hover:text-[var(--accent)] transition font-display">Short-Stay Accommodation</h3>
                        <p class="text-xs text-[var(--muted)] leading-relaxed">
                            Furnished serviced apartments, holiday villas, or guesthouses with nightly and weekend bookings.
                        </p>
                        <ul class="text-[11px] text-[var(--muted)] space-y-1.5 pt-3 border-t border-[var(--line)]">
                            <li class="flex items-center gap-1.5">
                                <x-ere.icon name="check" class="text-[var(--accent)]" /> Nightly rates &amp; weekend pricing in ETB
                            </li>
                            <li class="flex items-center gap-1.5">
                                <x-ere.icon name="check" class="text-[var(--accent)]" /> Guest capacity &amp; bed configurations
                            </li>
                            <li class="flex items-center gap-1.5">
                                <x-ere.icon name="check" class="text-[var(--accent)]" /> House rules &amp; secure private house manual
                            </li>
                        </ul>
                    </div>
                    <div class="mt-6 pt-4 border-t border-[var(--line)] flex items-center justify-between text-xs font-semibold text-[var(--accent)] group-hover:translate-x-0.5 transition">
                        <span>Configure stay listing</span>
                        <span>&rarr;</span>
                    </div>
                </a>

                <!-- 6. Development Project -->
                <a
                    href="{{ route('projects.index') }}"
                    class="group relative haven-card haven-card-hover p-6 flex flex-col justify-between"
                >
                    <div class="space-y-3">
                        <div class="flex items-center justify-between">
                            <span class="w-10 h-10 rounded-xl bg-rose-500/10 text-rose-600 dark:text-rose-300 flex items-center justify-center"><x-ere.icon name="hard-hat" /></span>
                            <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-rose-500/15 text-rose-700 dark:text-rose-300 border border-rose-500/25">
                                NEW_PROJECTS
                            </span>
                        </div>
                        <h3 class="text-lg font-bold text-[var(--ink)] group-hover:text-[var(--accent)] transition font-display">Development Project</h3>
                        <p class="text-xs text-[var(--muted)] leading-relaxed">
                            Multi-unit off-plan apartment towers, residential estates, or commercial development complexes.
                        </p>
                        <ul class="text-[11px] text-[var(--muted)] space-y-1.5 pt-3 border-t border-[var(--line)]">
                            <li class="flex items-center gap-1.5">
                                <x-ere.icon name="check" class="text-[var(--accent)]" /> Construction milestones &amp; progress tracking
                            </li>
                            <li class="flex items-center gap-1.5">
                                <x-ere.icon name="check" class="text-[var(--accent)]" /> Unit stacking matrix &amp; off-plan inventory
                            </li>
                            <li class="flex items-center gap-1.5">
                                <x-ere.icon name="check" class="text-[var(--accent)]" /> Proclamation No. 1357/2024 developer contracts
                            </li>
                        </ul>
                    </div>
                    <div class="mt-6 pt-4 border-t border-[var(--line)] flex items-center justify-between text-xs font-semibold text-[var(--accent)] group-hover:translate-x-0.5 transition">
                        <span>Project explorer</span>
                        <span>&rarr;</span>
                    </div>
                </a>

            </div>

            <!-- Asset Decoupling Callout -->
            <div class="haven-card-muted haven-reveal p-6 sm:p-7 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                <div class="flex items-start gap-3.5">
                    <span class="inline-flex h-10 w-10 shrink-0 items-center justify-center rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)]"><x-ere.icon name="lightbulb" /></span>
                    <div>
                        <h4 class="text-sm font-bold text-[var(--ink)]">Reusing an already registered physical property?</h4>
                        <p class="text-xs text-[var(--muted)] mt-1 leading-relaxed">
                            If you already registered a physical property on ERE, you can create a new commercial offer (for example, offering an existing villa for rent after it was previously listed for sale) without re-entering structural specs or GPS coordinates.
                        </p>
                    </div>
                </div>
                <a
                    href="{{ route('listings.wizard', ['use_existing_property' => 1]) }}"
                    class="btn haven-btn-press text-xs shrink-0"
                >
                    Select registered property
                </a>
            </div>

        </div>
</x-ere.dashboard-shell>
