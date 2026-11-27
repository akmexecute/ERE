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
        <div class="ere-panel p-6 sm:p-7 space-y-5 lg:col-span-1">
            <div class="flex items-center gap-4">
                <div class="w-14 h-14 rounded-full bg-[#dce8e2] text-[#315c50] font-bold text-lg flex items-center justify-center shrink-0">
                    {{ strtoupper(substr($host->display_name ?? $host->user?->name ?? 'HS', 0, 2)) }}
                </div>
                <div class="min-w-0">
                    <h2 class="text-lg font-bold text-[#1d1d1f] truncate">
                        {{ $host->display_name ?? $host->user?->name ?? 'ERE Verified Host' }}
                    </h2>
                    <p class="text-xs text-[#6e6e73] font-mono">{{ $host->uuid }}</p>
                </div>
            </div>

            <div class="flex flex-wrap gap-2">
                <span class="px-3 py-1 rounded-full bg-[#dce8e2] text-[#315c50] text-xs font-semibold">
                    {{ ucwords(str_replace('_', ' ', $host->host_type ?? 'individual_owner')) }}
                </span>
                @if($host->is_superhost)
                    <span class="px-3 py-1 rounded-full bg-[#1d1d1f] text-white text-xs font-semibold">
                        ★ Superhost
                    </span>
                @endif
            </div>

            @if($host->bio)
                <p class="text-xs sm:text-sm text-[#6e6e73] leading-relaxed border-t border-[#e7e7ea] pt-4">
                    {{ $host->bio }}
                </p>
            @endif

            <dl class="space-y-3 text-xs border-t border-[#e7e7ea] pt-4">
                <div class="flex items-center justify-between gap-2">
                    <dt class="text-[#6e6e73]">{{ __('Payout Schedule') }}</dt>
                    <dd class="font-semibold text-[#1d1d1f]">{{ ucwords(str_replace('_', ' ', $host->payout_schedule ?? 'after_checkout')) }}</dd>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <dt class="text-[#6e6e73]">{{ __('Contact Email') }}</dt>
                    <dd class="font-medium text-[#1d1d1f] truncate">{{ $host->user?->email ?? '—' }}</dd>
                </div>
                <div class="flex items-center justify-between gap-2">
                    <dt class="text-[#6e6e73]">{{ __('Active Stays') }}</dt>
                    <dd class="font-bold text-[#315c50]">{{ $host->stayProfiles?->count() ?? 0 }}</dd>
                </div>
            </dl>

            <div class="pt-2 flex flex-col gap-2">
                <a href="{{ route('host.dashboard') }}" class="btn small w-full justify-center">
                    {{ __('Open Host Operations') }}
                </a>
                <a href="{{ route('host.experiences.index') }}" class="btn ghost small w-full justify-center">
                    {{ __('Manage Local Experiences') }}
                </a>
            </div>
        </div>

        <!-- Active Stay Listings -->
        <div class="ere-panel p-6 sm:p-7 space-y-5 lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#e7e7ea] pb-4">
                <div>
                    <p class="eyebrow">{{ __('Managed Stays') }}</p>
                    <h3 class="text-lg font-bold text-[#1d1d1f] mt-1">{{ __('Published Short-Stay Inventory') }}</h3>
                </div>
                <a href="{{ route('listings.create') }}" class="btn small">
                    + {{ __('Add Stay Property') }}
                </a>
            </div>

            @if($host->stayProfiles && $host->stayProfiles->isNotEmpty())
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    @foreach($host->stayProfiles as $stayProfile)
                        @php $stayListing = $stayProfile->listing; @endphp
                        <div class="rounded-[20px] border border-[#e7e7ea] bg-[#f5f5f7] p-4 flex flex-col justify-between gap-3">
                            <div>
                                <span class="text-[11px] font-semibold text-[#315c50] uppercase tracking-wider">
                                    {{ ucwords(str_replace('_', ' ', $stayProfile->accommodation_model ?? 'entire_place')) }}
                                </span>
                                <h4 class="text-sm font-bold text-[#1d1d1f] mt-1">
                                    {{ $stayListing?->property?->title_en ?? $stayListing?->slug ?? __('Curated Stay') }}
                                </h4>
                                <p class="text-xs text-[#6e6e73] mt-1">
                                    {{ __('ETB') }} {{ number_format((float) ($stayProfile->base_nightly_rate_etb ?? 0), 0) }} / {{ __('night') }}
                                </p>
                            </div>
                            @if($stayListing?->slug && \Illuminate\Support\Facades\Route::has('stays.show'))
                                <a href="{{ route('stays.show', $stayListing->slug) }}" class="text-xs font-bold text-[#315c50] hover:underline inline-flex items-center gap-1">
                                    <span>{{ __('View Public Stay') }}</span>
                                    <span>↗</span>
                                </a>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="rounded-[20px] border border-dashed border-[#d0d0d5] bg-[#f5f5f7] p-8 text-center space-y-2">
                    <p class="text-sm font-bold text-[#1d1d1f]">{{ __('No active stay units linked yet') }}</p>
                    <p class="text-xs text-[#6e6e73]">{{ __('Publish a short-term stay listing to manage calendar availability, deposits, and housekeeping tasks here.') }}</p>
                </div>
            @endif
        </div>
    </div>
</x-ere.dashboard-shell>
