<x-app-layout>
    <div class="ere-dashboard-theme min-h-screen bg-[var(--bg)] text-[var(--ink)] pb-14">
        <!-- Dark Architectural Navy Hero Banner -->
        <section class="haven-page-hero">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 flex flex-col sm:flex-row sm:items-end justify-between gap-4">
                <div class="space-y-2">
                    <nav class="haven-breadcrumb mb-0">
                        <a href="{{ url('/dashboard') }}">Dashboard</a>
                        <span>/</span>
                        <span class="font-semibold">Tenant Management</span>
                    </nav>
                    <h1 class="font-display text-3xl sm:text-4xl font-extrabold text-white tracking-tight">Tenant Profile &amp; Rental History</h1>
                    <p class="text-sm text-white/80">Manage employment information, emergency contacts, verified identity, and past tenancies.</p>
                </div>
                <div class="flex flex-wrap items-center gap-3 shrink-0">
                    <a href="{{ route('rental-applications.index') }}" class="btn haven-btn-press">
                        Rental Applications
                    </a>
                    <a href="{{ route('leases.index') }}" class="btn btn-primary haven-btn-press">
                        My Leases
                    </a>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-8 space-y-8">

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Left Column: Summary & Identification Card -->
            <div class="space-y-6">
                <div class="haven-card haven-reveal p-6 space-y-6">
                    <div class="flex items-center gap-4">
                        <div class="w-14 h-14 rounded-2xl bg-[#0e2238] text-[#ff8e66] font-display font-bold text-xl flex items-center justify-center shrink-0 border border-white/10">
                            {{ strtoupper(substr($user->name, 0, 2)) }}
                        </div>
                        <div class="min-w-0">
                            <h2 class="text-lg font-semibold text-[var(--ink)] truncate">{{ $user->name }}</h2>
                            <p class="text-xs text-[var(--muted)] font-mono">{{ $user->phone }}</p>
                            @if($profile?->tenant_code)
                                <div class="mt-1">
                                    <span class="haven-pill-neutral font-mono">
                                        {{ $profile->tenant_code }}
                                    </span>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="border-t border-[var(--line)] pt-4 space-y-3">
                        <div class="flex justify-between items-center text-sm gap-2">
                            <span class="text-[var(--muted)]">Identity Status</span>
                            @if($profile && ($profile->is_identity_verified ?? false))
                                <span class="haven-pill flex items-center gap-1">
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    Fayda / NID Verified
                                </span>
                            @else
                                <span class="haven-pill-neutral">
                                    Standard Verification (Level {{ $user->verification_level ?? 1 }})
                                </span>
                            @endif
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-[var(--muted)]">Status</span>
                            <span class="capitalize text-[var(--ink)] font-semibold">{{ is_object($profile?->status) ? $profile->status->label() : ($profile?->status ?? 'Pending setup') }}</span>
                        </div>
                        <div class="flex justify-between items-center text-sm">
                            <span class="text-[var(--muted)]">Active Leases</span>
                            <span class="text-[var(--ink)] font-semibold">{{ $profile ? $profile->leases->filter(fn($l) => (is_object($l->status) ? $l->status->value : $l->status) === 'active')->count() : 0 }}</span>
                        </div>
                    </div>

                    <div class="haven-card-muted p-4 text-xs text-[var(--muted)] space-y-2">
                        <div class="font-semibold text-[var(--ink)] flex items-center gap-1.5">
                            <svg class="w-4 h-4 text-[var(--accent)]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                            Privacy &amp; Sensitive Data
                        </div>
                        <p class="leading-relaxed">National identification, income, and emergency contact details are encrypted and masked in ordinary administrative views per platform compliance rules.</p>
                    </div>
                </div>
            </div>

            <!-- Right Column: Profile Form & History -->
            <div class="lg:col-span-2 space-y-8 min-w-0">
                <!-- Profile Form -->
                <div class="haven-card haven-reveal p-6 sm:p-8">
                    <h2 class="font-display text-xl font-semibold text-[var(--ink)] mb-1">Employment &amp; Personal Details</h2>
                    <p class="text-xs text-[var(--muted)] mb-6">These details will be referenced during rental application reviews by prospective landlords.</p>

                    <form method="POST" action="{{ route('tenant.profile.update') }}" class="space-y-6">
                        @csrf
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                            <div>
                                <label for="occupation" class="block text-xs font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">Occupation / Profession</label>
                                <input type="text" id="occupation" name="occupation" value="{{ old('occupation', $profile?->occupation) }}" placeholder="e.g. Software Engineer, Civil Servant" class="haven-input">
                                @error('occupation') <p class="text-rose-600 dark:text-rose-400 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div>
                                <label for="employer_name" class="block text-xs font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">Employer / Organization</label>
                                <input type="text" id="employer_name" name="employer_name" value="{{ old('employer_name', $profile?->employer_name) }}" placeholder="e.g. Commercial Bank of Ethiopia" class="haven-input">
                                @error('employer_name') <p class="text-rose-600 dark:text-rose-400 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>

                            <div class="sm:col-span-2">
                                <label for="monthly_income_etb" class="block text-xs font-semibold text-[var(--muted)] uppercase tracking-wider mb-1.5">Monthly Income (ETB)</label>
                                <div class="relative">
                                    <input type="number" step="0.01" min="0" id="monthly_income_etb" name="monthly_income_etb" value="{{ old('monthly_income_etb', $profile?->monthly_income_etb) }}" placeholder="50000.00" class="haven-input pr-14">
                                    <span class="absolute right-3.5 top-2.5 text-xs font-semibold text-[var(--muted)]">ETB</span>
                                </div>
                                @error('monthly_income_etb') <p class="text-rose-600 dark:text-rose-400 text-xs mt-1">{{ $message }}</p> @enderror
                            </div>
                        </div>

                        <div class="border-t border-[var(--line)] pt-6">
                            <h3 class="text-sm font-semibold text-[var(--ink)] mb-1">Emergency Contact</h3>
                            <p class="text-xs text-[var(--muted)] mb-4">A trusted contact reachable in case of lease emergencies or property safety incidents.</p>

                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                                <div>
                                    <label for="emergency_contact_name" class="block text-xs font-medium text-[var(--ink)] mb-1.5">Contact Name</label>
                                    <input type="text" id="emergency_contact_name" name="emergency_contact_name" value="{{ old('emergency_contact_name', $profile?->emergency_contact_name) }}" placeholder="Full Name" class="haven-input">
                                </div>
                                <div>
                                    <label for="emergency_contact_phone" class="block text-xs font-medium text-[var(--ink)] mb-1.5">
                                        Phone Number 
                                        @if($profile?->emergency_contact_phone)
                                            <span class="text-[10px] text-[var(--muted)] font-normal">({{ $profile->maskedEmergencyPhone() }})</span>
                                        @endif
                                    </label>
                                    <input type="text" id="emergency_contact_phone" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $profile?->emergency_contact_phone) }}" placeholder="+251911..." class="haven-input">
                                </div>
                                <div>
                                    <label for="emergency_contact_relationship" class="block text-xs font-medium text-[var(--ink)] mb-1.5">Relationship</label>
                                    <input type="text" id="emergency_contact_relationship" name="emergency_contact_relationship" value="{{ old('emergency_contact_relationship', $profile?->emergency_contact_relationship) }}" placeholder="e.g. Sibling, Spouse" class="haven-input">
                                </div>
                            </div>
                        </div>

                        <div class="flex justify-end pt-2">
                            <button type="submit" class="btn btn-primary haven-btn-press cursor-pointer">
                                Save Profile Changes
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Structured Rental History (Distinguishing Verified Leases vs Self-Reported) -->
                <div class="haven-card haven-reveal p-6 sm:p-8 space-y-6">
                    <div>
                        <h2 class="font-display text-xl font-semibold text-[var(--ink)]">Verified Platform Tenancies</h2>
                        <p class="text-xs text-[var(--muted)] mt-0.5">Lease contracts completed and audited directly within the GTP Real Estate platform.</p>
                    </div>

                    @if($profile && $profile->leases->count() > 0)
                        <div class="haven-stagger divide-y divide-[var(--line)]">
                            @foreach($profile->leases as $lease)
                                <div class="py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                                    <div>
                                        <div class="flex flex-wrap items-center gap-2">
                                            <span class="font-semibold text-[var(--ink)] text-sm">{{ $lease->property->title }}</span>
                                            <span class="haven-pill font-mono text-[10px]">
                                                Verified Lease
                                            </span>
                                        </div>
                                        <div class="text-xs text-[var(--muted)] mt-1 flex flex-wrap items-center gap-2">
                                            <span>Term: {{ $lease->start_date->format('M Y') }} – {{ $lease->end_date->format('M Y') }}</span>
                                            <span>•</span>
                                            <span>{{ number_format((float) $lease->monthly_rent_etb, 2) }} ETB/mo</span>
                                        </div>
                                    </div>
                                    <div class="shrink-0">
                                        <a href="{{ route('leases.show', $lease->uuid) }}" class="text-xs font-semibold text-[var(--accent)] hover:underline">
                                            View Lease Details &rarr;
                                        </a>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <div class="haven-card-muted border-dashed p-6 text-center text-xs text-[var(--muted)]">
                            No completed platform lease records yet. Active leases will automatically appear here once signed.
                        </div>
                    @endif

                    <!-- Self-Reported Rental History -->
                    @if($profile && $profile->rentalHistories->count() > 0)
                        <div class="border-t border-[var(--line)] pt-6 space-y-3">
                            <h3 class="text-sm font-semibold text-[var(--ink)]">Self-Reported Prior Landlords</h3>
                            <p class="text-xs text-[var(--muted)]">External rental history reported by the tenant for evaluation.</p>
                            <div class="haven-stagger space-y-3">
                                @foreach($profile->rentalHistories as $history)
                                    <div class="p-4 rounded-2xl border border-[var(--line)] bg-[var(--surface-2)] flex flex-col sm:flex-row justify-between gap-2 text-xs">
                                        <div>
                                            <span class="font-semibold text-[var(--ink)]">{{ $history->property_address }}</span>
                                            <p class="text-[var(--muted)] mt-0.5">Landlord: {{ $history->landlord_name }} ({{ $history->landlord_contact }})</p>
                                        </div>
                                        <div class="sm:text-right text-[var(--muted)]">
                                            <span>{{ $history->start_date?->format('M Y') }} – {{ $history->end_date?->format('M Y') ?? 'Present' }}</span>
                                            <p class="font-semibold text-[var(--ink)]">{{ number_format((float) $history->monthly_rent_etb, 2) }} ETB/mo</p>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
        </div>
    </div>
</x-app-layout>
