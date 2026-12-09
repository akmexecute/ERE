@extends('layouts.app', ['title' => 'Development Projects & New Communities — Ethiopia National Property Platform'])

@push('scripts')
    @vite(['resources/js/listings-map.js'])
@endpush

@section('content')
@php
    $projectFallbackPhotos = [
        'https://images.unsplash.com/photo-1545324418-cc1a3fa10c00?auto=format&fit=crop&w=900&q=80',
        'https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=900&q=80',
        'https://images.unsplash.com/photo-1600585154526-990dced4db0d?auto=format&fit=crop&w=900&q=80',
        'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=900&q=80',
    ];
@endphp

<div
    class="min-h-screen viva-band-slate pb-16"
    x-data="{
        ...(window.ereSplitPaneMixin ? window.ereSplitPaneMixin('ere-projects-map', 'ere_projects_split') : { showMap: true, mapWidthPct: 34, isResizing: false, isDesktop: true, initSplitPane() {}, toggleMapPanel() { this.showMap = !this.showMap; }, setMapPreset(p) { this.mapWidthPct = p; }, startMapResize() {} }),
        mobileView: 'list',
        projectQuery: @js($filters['q'] ?? request('q', '')),
        init() {
            this.initSplitPane();
        },
        toggleMap() {
            this.toggleMapPanel();
        }
    }"
>
    <!-- Dark Architectural Hero Banner + Breadcrumb (Reference Browse Header) -->
    <x-browse.hero
        title="Masterplanned Developments"
        breadcrumb-label="Projects"
        subtitle="Verified developer projects across Addis Ababa and federal administrative hubs, featuring independent civil engineer construction milestones and direct unit inventory matrices."
        bg-image="https://images.unsplash.com/photo-1486406146926-c627a92ad1ab?auto=format&fit=crop&w=1600&q=80"
    >
        <x-slot:actions>
            <a href="{{ route('projects.create') }}" class="viva-btn-orange px-5 py-2.5 rounded-full text-xs font-bold inline-flex items-center gap-1.5">
                <span>+ Create New Project</span>
                <span>&nearr;</span>
            </a>
        </x-slot:actions>
    </x-browse.hero>

    <!-- Floating White Multi-Filter Search Capsule Straddling Hero Bottom Edge (Full Width, /search Style) -->
    <div class="relative z-20 w-full px-4 sm:px-6 lg:px-8 xl:px-10 -mt-9">
        <div class="rounded-2xl bg-white dark:bg-[#152d47] border border-[var(--viva-border)] shadow-[0_18px_46px_-18px_rgba(14,34,56,0.18)] p-4 sm:p-5">
            <form method="GET" action="{{ route('projects.index') }}" class="flex flex-col lg:flex-row lg:items-center gap-3">
                <!-- Keyword / Project / Location / Developer Search Input -->
                <div class="relative flex-1 min-w-[220px]">
                    <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-[var(--viva-muted)]">
                        <x-ere.icon name="search" />
                    </span>
                    <input
                        type="text"
                        name="q"
                        x-model="projectQuery"
                        placeholder="{{ __('Search project name, developer, sub-city, or permit code...') }}"
                        aria-label="{{ __('Search development projects') }}"
                        class="w-full rounded-xl border border-[var(--viva-border)] bg-[#f8fafc] dark:bg-[#0e2238] text-[var(--viva-ink)] pl-10 pr-9 py-3 text-xs sm:text-sm focus:bg-white dark:focus:bg-[#0e2238] focus:border-[#f15a24] focus:outline-none focus:ring-2 focus:ring-[#f15a24]/20 transition"
                    >
                    <button
                        type="button"
                        x-show="projectQuery && projectQuery.length > 0"
                        x-cloak
                        @click="projectQuery = ''; $nextTick(() => $el.form.submit())"
                        aria-label="Clear search"
                        class="absolute inset-y-0 right-2.5 flex items-center text-[var(--viva-muted)] hover:text-[#f15a24] transition cursor-pointer"
                    >
                        <x-ere.icon name="x" />
                    </button>
                </div>

                <!-- Project Classification Type Filter -->
                <div class="shrink-0">
                    <select
                        name="project_type"
                        onchange="this.form.submit()"
                        aria-label="{{ __('Project Type') }}"
                        class="w-full lg:w-48 rounded-xl border border-[var(--viva-border)] bg-[#f8fafc] dark:bg-[#0e2238] text-[var(--viva-ink)] text-xs sm:text-sm font-semibold py-3 px-3.5 focus:border-[#f15a24] focus:outline-none cursor-pointer"
                    >
                        <option value="">{{ __('All Project Types') }}</option>
                        @foreach($projectTypes as $typeKey => $typeLabel)
                            <option value="{{ $typeKey }}" @selected(($filters['project_type'] ?? '') === $typeKey)>
                                {{ $typeLabel }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Construction Phase Filter + Permit Verified + Sort + Search CTA -->
                <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                    <select
                        name="status"
                        onchange="this.form.submit()"
                        aria-label="{{ __('Construction Status') }}"
                        class="rounded-xl border border-[var(--viva-border)] bg-[#f8fafc] dark:bg-[#0e2238] text-[var(--viva-ink)] text-xs sm:text-sm font-semibold py-3 px-3.5 focus:border-[#f15a24] focus:outline-none cursor-pointer"
                    >
                        <option value="">{{ __('All Phases') }}</option>
                        @foreach($projectStatuses as $statusKey => $statusLabel)
                            <option value="{{ $statusKey }}" @selected(($filters['status'] ?? '') === $statusKey)>
                                {{ $statusLabel }}
                            </option>
                        @endforeach
                    </select>

                    <label class="inline-flex items-center gap-2 px-3.5 py-3 rounded-xl border border-[var(--viva-border)] bg-[#f8fafc] dark:bg-[#0e2238] text-xs font-semibold text-[var(--viva-ink)] cursor-pointer hover:border-[#f15a24]/50 transition">
                        <input
                            type="checkbox"
                            name="verified_only"
                            value="1"
                            @checked(!empty($filters['verified_only']))
                            onchange="this.form.submit()"
                            class="rounded border-[var(--viva-border)] text-[#f15a24] focus:ring-[#f15a24] accent-[#f15a24] cursor-pointer"
                        >
                        <span>{{ __('Verified Permit') }}</span>
                    </label>

                    <select
                        name="sort"
                        onchange="this.form.submit()"
                        aria-label="{{ __('Sort Projects') }}"
                        class="rounded-xl border border-[var(--viva-border)] bg-[#f8fafc] dark:bg-[#0e2238] text-[var(--viva-ink)] text-xs sm:text-sm font-semibold py-3 px-3.5 focus:border-[#f15a24] focus:outline-none cursor-pointer"
                    >
                        <option value="newest" @selected(($filters['sort'] ?? 'newest') === 'newest')>{{ __('Newest First') }}</option>
                        <option value="progress_desc" @selected(($filters['sort'] ?? '') === 'progress_desc')>{{ __('Most Built (%)') }}</option>
                        <option value="delivery_asc" @selected(($filters['sort'] ?? '') === 'delivery_asc')>{{ __('Earliest Delivery') }}</option>
                    </select>

                    <button
                        type="submit"
                        class="viva-btn-orange px-7 py-3 rounded-xl text-xs sm:text-sm font-bold cursor-pointer shrink-0"
                    >
                        {{ __('Search') }}
                    </button>

                    @if(request()->anyFilled(['q', 'project_type', 'status', 'verified_only', 'sort']) && (($filters['sort'] ?? 'newest') !== 'newest' || request()->anyFilled(['q', 'project_type', 'status', 'verified_only'])))
                        <a
                            href="{{ route('projects.index') }}"
                            class="px-3.5 py-3 rounded-xl border border-[var(--viva-border)] bg-[#f8fafc] dark:bg-[#0e2238] text-xs font-bold text-[var(--viva-ink)] hover:border-[#f15a24] transition"
                            title="{{ __('Reset all search filters') }}"
                        >
                            {{ __('Reset') }}
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Workspace Body: Toolbar + Full Width Type 6 Project Cards Left | Drag Splitter | Resizable Hide/Show Map Right -->
    <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-6 space-y-5">
        <x-browse.map-toolbar badge="Off-Plan Developments · Verified Permits">
            <x-slot:left>
                <span>
                    Showing <strong class="text-[var(--viva-ink)]">{{ $projects->total() }}</strong>
                    {{ \Illuminate\Support\Str::plural('Development Project', $projects->total()) }}
                </span>
            </x-slot:left>
        </x-browse.map-toolbar>

        @if($projects->isEmpty())
            @if(request()->anyFilled(['q', 'project_type', 'status', 'verified_only']))
                <div class="p-10 text-center bg-white dark:bg-[#152d47] rounded-2xl border border-[var(--viva-border)] shadow-sm space-y-3 haven-fade">
                    <div class="w-12 h-12 rounded-full bg-[#f15a24]/10 text-[#f15a24] grid place-items-center mx-auto">
                        <x-ere.icon name="search" />
                    </div>
                    <h3 class="text-base font-bold text-[var(--viva-ink)]">{{ __('No development projects found') }}</h3>
                    <p class="text-xs text-[var(--viva-muted)] max-w-md mx-auto">
                        {{ __('No active development projects match your current filters. Try clearing your keyword, switching project type, or viewing all construction phases.') }}
                    </p>
                    <div class="pt-1">
                        <a href="{{ route('projects.index') }}" class="viva-btn-orange inline-flex px-5 py-2.5 rounded-full text-xs font-bold">
                            {{ __('Reset All Filters') }}
                        </a>
                    </div>
                </div>
            @else
                <div class="bg-white dark:bg-[#152d47] rounded-2xl border border-dashed border-[var(--viva-border)] text-center py-16 px-6 shadow-sm space-y-3">
                    <h3 class="text-base font-bold text-[var(--viva-ink)]">Featured Development Project</h3>
                    <p class="text-xs text-[var(--viva-muted)] max-w-md mx-auto">
                        Explore our flagship Bole luxury residential development and unit matrix.
                    </p>
                    <div class="pt-1">
                        <a href="{{ url('/projects/bole-tower-residences') }}" class="viva-btn-orange inline-flex px-6 py-2.5 rounded-full text-xs font-bold">
                            View Bole Horizon Residences Matrix &nearr;
                        </a>
                    </div>
                </div>
            @endif
        @else
            @php
                $projectMarkers = $projects->map(function ($project): array {
                    $seedOffset = ((abs(crc32((string) $project->id)) % 60) - 30) / 1000;
                    $rawLat = $project->latitude;
                    $rawLng = $project->longitude;
                    $lat = ($rawLat !== null && (float) $rawLat !== 0.0) ? (float) $rawLat : (9.010793 + $seedOffset);
                    $lng = ($rawLng !== null && (float) $rawLng !== 0.0) ? (float) $rawLng : (38.761252 - $seedOffset);
                    $progressLabel = number_format((float) $project->overall_progress_pct, 0) . '% Built';
                    $locationLabel = trim(implode(', ', array_filter([
                        $project->subcity?->name_en,
                        $project->city?->name_en,
                    ]))) ?: ($project->address_line ?? 'Addis Ababa');

                    return [
                        'id' => $project->id,
                        'title' => $project->title_en,
                        'subtitle' => $locationLabel,
                        'price' => 0,
                        'price_formatted' => $progressLabel,
                        'compact_price' => $progressLabel,
                        'lat' => $lat,
                        'lng' => $lng,
                        'url' => url('/projects/' . $project->slug),
                    ];
                })->values()->all();
            @endphp

            <div x-ref="splitContainer" class="flex flex-col lg:flex-row lg:items-start gap-0 relative">
                <!-- Left Column: Type 6 Project Cards + Centered Pagination -->
                <div
                    :style="isDesktop && showMap ? 'width: calc(' + (100 - mapWidthPct) + '% - 16px)' : 'width: 100%'"
                    :class="mobileView === 'map' && !isDesktop ? 'hidden' : 'block'"
                    class="min-w-0 transition-[width] duration-150 ease-out"
                >
                    <div
                        :class="!showMap
                            ? 'grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4'
                            : (mapWidthPct >= 50
                                ? 'grid-cols-1 xl:grid-cols-2'
                                : (mapWidthPct <= 29
                                    ? 'grid-cols-1 md:grid-cols-2 2xl:grid-cols-3'
                                    : 'grid-cols-1 md:grid-cols-2'))"
                        class="grid gap-6 haven-stagger"
                    >
                        @foreach($projects as $pIdx => $project)
                            @php
                                $companyCover = $project->developer?->company?->cover_image_path ?? null;
                                $rawSiteImg = $project->site_plan_url;
                                $isImageUrl = $rawSiteImg && preg_match('/\.(jpe?g|png|webp|avif)(\?|$)/i', $rawSiteImg);
                                $coverUrl = $isImageUrl
                                    ? (str_starts_with($rawSiteImg, 'http') || str_starts_with($rawSiteImg, '/') ? $rawSiteImg : asset('storage/' . $rawSiteImg))
                                    : ($companyCover
                                        ? (str_starts_with($companyCover, 'http') || str_starts_with($companyCover, '/') ? $companyCover : asset('storage/' . $companyCover))
                                        : $projectFallbackPhotos[$pIdx % count($projectFallbackPhotos)]);
                                $locationStr = trim(implode(', ', array_filter([
                                    $project->subcity?->name_en,
                                    $project->city?->name_en,
                                ]))) ?: ($project->address_line ?? 'Addis Ababa');
                            @endphp
                            <article
                                data-property-card
                                data-property-id="{{ $project->id }}"
                                class="viva-type6-card h-[350px] sm:h-[370px] flex flex-col justify-between group"
                            >
                                <!-- Full-Bleed Project Architectural Backdrop Clipped Cleanly Inside Card Radius -->
                                <div class="viva-type6-media">
                                    <a href="{{ url('/projects/' . $project->slug) }}" class="absolute inset-0 block" tabindex="-1" aria-hidden="true">
                                        <img
                                            src="{{ $coverUrl }}"
                                            alt="{{ $project->title_en }}"
                                            class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500"
                                            loading="lazy"
                                        >
                                    </a>
                                    <div class="pointer-events-none absolute inset-0 viva-type6-scrim"></div>
                                </div>

                                <!-- Top Badges -->
                                <div class="relative z-10 p-4 sm:p-5 flex items-start justify-between gap-2 pointer-events-none">
                                    <span class="px-3 py-1 rounded-full bg-[#0e2238]/85 backdrop-blur-xs text-white text-[11px] font-bold border border-white/15">
                                        {{ ucfirst(str_replace('_', ' ', $project->project_type)) }}
                                    </span>
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full bg-white/95 dark:bg-[#0e2238]/90 text-[#0e2238] dark:text-white border border-transparent dark:border-white/15 text-[11px] font-extrabold shadow-xs">
                                        <span class="h-1.5 w-1.5 rounded-full bg-[#f15a24]"></span>
                                        <span>{{ number_format((float) $project->overall_progress_pct, 1) }}% Built</span>
                                    </span>
                                </div>

                                <!-- Bottom White Overlaid Block (Enlarged Type 6 Signature Style) -->
                                <div class="relative z-10 p-4 sm:p-5 space-y-2 text-white">
                                    <h3 class="font-extrabold text-base sm:text-lg text-white leading-snug line-clamp-1 group-hover:text-[#ff9c73] transition">
                                        <a href="{{ url('/projects/' . $project->slug) }}">{{ $project->title_en }}</a>
                                    </h3>

                                    @if($project->title_am)
                                        <p class="text-xs font-['Noto_Sans_Ethiopic'] text-[#ff9c73] font-medium line-clamp-1">
                                            {{ $project->title_am }}
                                        </p>
                                    @endif

                                    <div class="flex items-baseline justify-between gap-2">
                                        <span class="text-base sm:text-lg font-black text-white">
                                            Delivery {{ \Carbon\Carbon::parse($project->expected_completion_date ?? '2027-12-31')->format('M Y') }}
                                        </span>
                                        <span class="text-[11px] font-mono text-white/80 shrink-0">
                                            {{ $project->building_permit_number ?? 'Verified Permit' }}
                                        </span>
                                    </div>

                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-white/90 pt-0.5">
                                        <span class="inline-flex items-center gap-1.5 min-w-0">
                                            <x-ere.icon name="map-pin" class="text-[#ff8a5c]" />
                                            <span class="truncate max-w-[180px]">{{ $locationStr }}</span>
                                        </span>
                                        <span class="opacity-45">&bull;</span>
                                        <span class="truncate max-w-[200px]">{{ $project->developer->company->legal_name ?? 'Licensed Developer' }}</span>
                                    </div>

                                    <div class="pt-2.5 flex items-center justify-between gap-3">
                                        <span class="text-[11px] text-white/75 line-clamp-1 flex-1">
                                            {{ $project->description_en }}
                                        </span>
                                        <a
                                            href="{{ url('/projects/' . $project->slug) }}"
                                            class="inline-flex items-center gap-1 px-4 py-2 rounded-full bg-[#f15a24] hover:bg-[#d94a18] text-white text-xs font-bold shadow-md transition shrink-0 whitespace-nowrap"
                                        >
                                            <span>Explore Units</span>
                                            <span>&nearr;</span>
                                        </a>
                                    </div>
                                </div>
                            </article>
                        @endforeach
                    </div>

                    @if($projects->hasPages())
                        <div class="pt-8 flex justify-center">
                            {{ $projects->links() }}
                        </div>
                    @endif
                </div>

                <!-- Interactive Drag Resizer Divider -->
                <div
                    x-show="showMap"
                    x-cloak
                    @pointerdown="startMapResize($event)"
                    role="separator"
                    aria-orientation="vertical"
                    aria-label="Drag to resize projects grid and interactive map"
                    title="Drag horizontally to resize map"
                    class="hidden lg:flex ere-split-resizer self-stretch min-h-[540px]"
                >
                    <div class="ere-split-grabber">
                        <span></span><span></span><span></span>
                    </div>
                </div>

                <!-- Right Sticky Hideable & Resizable Map Panel -->
                <div
                    x-show="isDesktop ? showMap : mobileView === 'map'"
                    x-cloak
                    :style="isDesktop && showMap ? 'width: ' + mapWidthPct + '%' : 'width: 100%'"
                    class="relative rounded-2xl overflow-hidden lg:sticky lg:top-[84px] lg:h-[calc(100vh-116px)] lg:min-h-[540px] shrink-0"
                >
                    <x-map-panel
                        id="ere-projects-map"
                        :markers="$projectMarkers"
                        entityLabel="Projects Located"
                        height="h-[440px] lg:h-full"
                    />
                </div>
            </div>

            <!-- Mobile Bottom Map / List Switcher Pill -->
            <div class="lg:hidden fixed bottom-6 inset-x-0 flex justify-center z-30 pointer-events-none">
                <div class="pointer-events-auto inline-flex rounded-full bg-[var(--surface)]/95 backdrop-blur text-[var(--ink)] p-1 shadow-xl border border-[var(--line)]">
                    <button
                        type="button"
                        @click="mobileView = 'list'"
                        :class="mobileView === 'list' ? 'bg-[#f15a24] text-white' : 'text-[var(--muted)]'"
                        class="px-4 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer"
                    >
                        List View
                    </button>
                    <button
                        type="button"
                        @click="mobileView = 'map'; $nextTick(() => window.dispatchEvent(new CustomEvent('ere-map-invalidate', { detail: { id: 'ere-projects-map' } })))"
                        :class="mobileView === 'map' ? 'bg-[#f15a24] text-white' : 'text-[var(--muted)]'"
                        class="px-4 py-1.5 rounded-full text-xs font-semibold transition cursor-pointer"
                    >
                        Map View
                    </button>
                </div>
            </div>
        @endif
    </div>
</div>
@endsection
