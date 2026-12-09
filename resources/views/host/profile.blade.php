<x-ere.dashboard-shell
    title="{{ __('Host Profile') }}"
    subtitle="{{ __('Short-stay host credentials, payout preferences, and active curated stays') }}"
    activeWorkspace="host"
    activeNav="host"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => __('Host Operations'), 'url' => route('host.dashboard')],
        ['label' => __('Host Profile')],
    ]"
>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Profile Identity Card -->
        <div class="haven-card haven-reveal p-6 sm:p-7 space-y-5 lg:col-span-1">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-full bg-[#0e2238] text-[#ff8e66] font-bold text-lg flex items-center justify-center shrink-0 border border-white/10">
                    {{ strtoupper(substr($host->display_name ?? $host->user?->name ?? 'HS', 0, 2)) }}
                </div>
                <div class="min-w-0">
                    <h2 class="font-display text-lg font-bold text-[var(--ink)] truncate">
                        {{ $host->display_name ?? $host->user?->name ?? 'ERE Verified Host' }}
                    </h2>
                    <p class="text-xs text-[var(--muted)] font-mono">{{ $host->uuid }}</p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <span class="haven-pill">
                    {{ ucwords(str_replace('_', ' ', $host->host_type ?? 'individual_owner')) }}
                </span>
                @if($host->is_superhost)
                    <span class="px-3 py-1 rounded-full bg-[#0e2238] text-[#ff8e66] text-xs font-semibold border border-[#f15a24]/30 inline-flex items-center gap-1">
                        <x-ere.icon name="star" :filled="true" />
                        <span>Superhost</span>
                    </span>
                @endif
            </div>

            @if($host->bio)
                <p class="text-xs sm:text-sm text-[var(--muted)] leading-relaxed border-t border-[var(--line)] pt-4">
                    {{ $host->bio }}
                </p>
            @endif

            <dl class="space-y-3 text-xs border-t border-[var(--line)] pt-4">
                <div class="flex items-center justify-between gap-2">
                    <dt class="text-[var(--muted)]">{{ __('Payout Schedule') }}</dt>
                    <dd class="font-semibold text-[var(--ink)]">{{ ucwords(str_replace('_', ' ', $host->payout_schedule ?? 'after_checkout')) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <dt class="text-[var(--muted)]">{{ __('Contact Email') }}</dt>
                    <dd class="font-medium text-[var(--ink)] truncate">{{ $host->user?->email ?? '—' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <dt class="text-[var(--muted)]">{{ __('Active Stays') }}</dt>
                    <dd class="font-bold text-[var(--accent)]">{{ $host->stayProfiles?->count() ?? 0 }}</dd>
                </div>
            </dl>

            <div class="pt-2 flex flex-col gap-2">
                <a href="{{ route('host.dashboard') }}" class="btn btn-primary haven-btn-press small w-full justify-center">
                    {{ __('Open Host Operations') }}
                </a>
                <a href="{{ route('host.experiences.index') }}" class="btn ghost small w-full justify-center">
                    {{ __('Manage Local Experiences') }}
                </a>
            </div>
        </div>

        <!-- Active Stay Listings -->
        <div class="haven-card haven-reveal p-6 sm:p-7 space-y-5 lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[var(--line)] pb-4">
                <div>
                    <p class="eyebrow">{{ __('Managed Stays') }}</p>
                    <h3 class="font-display text-lg font-bold text-[var(--ink)] mt-1">{{ __('Published Short-Stay Inventory') }}</h3>
                </div>
                <a href="{{ route('listings.create') }}" class="btn btn-primary haven-btn-press small">
                    + {{ __('Add Stay Property') }}
                </a>
            </div>

            @if($host->stayProfiles && $host->stayProfiles->isNotEmpty())
                <div class="haven-stagger grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($host->stayProfiles as $stayProfile)
                        @php $stayListing = $stayProfile->listing; @endphp
                        <div class="haven-card-hover bg-[var(--surface-2)] p-4 flex flex-col justify-between gap-3">
                            <div>
                                <span class="text-[11px] font-semibold text-[var(--accent)] uppercase tracking-wider">
                                    {{ ucwords(str_replace('_', ' ', $stayProfile->accommodation_model ?? 'entire_place')) }}
                                </span>
                                <h4 class="font-display text-sm font-bold text-[var(--ink)] mt-1">
                                    {{ $stayListing?->property?->title_en ?? $stayListing?->slug ?? __('Curated Stay') }}
                                </h4>
                                <p class="text-xs text-[var(--muted)] mt-1 tabular-nums">
                                    {{ __('ETB') }} {{ number_format((float) ($stayProfile->base_nightly_rate_etb ?? 0), 0) }} / {{ __('night') }}
                                </p>
                            </div>
                            @if($stayListing?->slug && \Illuminate\Support\Facades\Route::has('stays.show'))
                                <a href="{{ route('stays.show', $stayListing->slug) }}" class="text-xs font-bold text-[var(--accent)] hover:underline inline-flex items-center gap-1">
                                    <span>{{ __('View Public Stay') }}</span>
                                    <span>↗</span>
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="haven-card-muted border-dashed p-8 text-center space-y-2">
                    <p class="text-sm font-bold text-[var(--ink)]">{{ __('No active stay units linked yet') }}</p>
                    <p class="text-xs text-[var(--muted)]">{{ __('Publish a short-term stay listing to manage calendar availability, deposits, and housekeeping tasks here.') }}</p>
                </div>
            @endif
        </div>
    </div>
</x-ere.dashboard-shell>
