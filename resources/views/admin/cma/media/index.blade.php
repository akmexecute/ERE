<x-ere.dashboard-shell
    :title="__('Centralized Media Library')"
    :subtitle="__('Manage high-resolution images, GIFs, and timed short video background assets for the marketplace.')"
    activeNav="admin_cma"
>
    <!-- CMA Navigation Tabs -->
    <div class="flex flex-wrap items-center gap-2 border-b border-[var(--line)] pb-3.5 mb-6 text-xs font-semibold">
        <a href="{{ route('admin.cma.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="bar-chart-2" />
            <span>{{ __('CMA Overview') }}</span>
        </a>
        <a href="{{ route('admin.cma.pages.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="file-text" />
            <span>{{ __('Pages & Sections') }}</span>
        </a>
        <a href="{{ route('admin.cma.theme.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="palette" />
            <span>{{ __('Visual Theme & Tokens') }}</span>
        </a>
        <a href="{{ route('admin.cma.media.index') }}" class="px-4 py-2 rounded-full bg-[var(--ink)] text-[var(--surface)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="image" />
            <span>{{ __('Media Library') }}</span>
        </a>
        <a href="{{ route('admin.cma.navigation.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="compass" />
            <span>{{ __('Navigation & Footers') }}</span>
        </a>
        <a href="{{ route('admin.cma.publishing.index') }}" class="px-4 py-2 rounded-full bg-[var(--surface)] text-[var(--muted)] hover:text-[var(--ink)] hover:bg-[var(--surface-2)] border border-[var(--line)] inline-flex items-center gap-1.5 transition whitespace-nowrap">
            <x-ere.icon name="send" />
            <span>{{ __('Publishing & Approvals') }}</span>
        </a>
    </div>

    @if(session('status'))
        <div class="haven-fade mb-6 p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/25 text-[var(--ink)] text-xs font-medium">
            {{ session('status') }}
        </div>
    @endif
    @if($errors->any())
        <div class="haven-fade mb-6 p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/50 text-rose-800 dark:text-rose-200 text-xs font-medium">
            <ul class="list-disc pl-4 space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start" x-data="{ uploadOpen: false }">
        <!-- Media Assets Grid (Col 8) -->
        <div class="lg:col-span-8 space-y-6">
            <!-- Filter Bar & Search -->
            <div class="haven-card p-4 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3 haven-reveal">
                <div class="inline-flex flex-wrap rounded-full bg-[var(--surface-2)] border border-[var(--line)] p-1 text-xs font-semibold">
                    <a href="{{ route('admin.cma.media.index') }}" class="px-3.5 py-1 rounded-full transition {{ !request('type') ? 'bg-[var(--surface)] shadow-xs text-[var(--ink)]' : 'text-[var(--muted)] hover:text-[var(--ink)]' }}">All</a>
                    <a href="{{ route('admin.cma.media.index', ['type' => 'image']) }}" class="px-3.5 py-1 rounded-full transition {{ request('type') === 'image' ? 'bg-[var(--surface)] shadow-xs text-[var(--ink)]' : 'text-[var(--muted)] hover:text-[var(--ink)]' }}">Images</a>
                    <a href="{{ route('admin.cma.media.index', ['type' => 'gif']) }}" class="px-3.5 py-1 rounded-full transition {{ request('type') === 'gif' ? 'bg-[var(--surface)] shadow-xs text-[var(--ink)]' : 'text-[var(--muted)] hover:text-[var(--ink)]' }}">GIFs</a>
                    <a href="{{ route('admin.cma.media.index', ['type' => 'video']) }}" class="px-3.5 py-1 rounded-full transition {{ request('type') === 'video' ? 'bg-[var(--surface)] shadow-xs text-[var(--ink)]' : 'text-[var(--muted)] hover:text-[var(--ink)]' }}">Videos</a>
                </div>

                <form method="GET" action="{{ route('admin.cma.media.index') }}" class="flex items-center gap-2 w-full sm:w-auto">
                    @if(request('type'))
                        <input type="hidden" name="type" value="{{ request('type') }}">
                    @endif
                    <input
                        type="text"
                        name="search"
                        value="{{ request('search') }}"
                        placeholder="Search media..."
                        class="haven-input text-xs flex-1 sm:w-48 min-w-0"
                    >
                    <button type="submit" class="btn btn-primary haven-btn-press text-xs shrink-0 cursor-pointer">Search</button>
                </form>
            </div>

            <!-- Assets Grid -->
            <div class="grid grid-cols-1 sm:grid-cols-3 md:grid-cols-4 gap-4 haven-stagger">
                @forelse($mediaItems as $media)
                    <div class="haven-card-hover overflow-hidden group flex flex-col">
                        <div class="h-32 bg-[var(--surface-2)] relative overflow-hidden flex items-center justify-center">
                            @if($media->isVideo())
                                <div class="w-full h-full flex items-center justify-center bg-[#0e2238] text-white text-xs">
                                    <span class="inline-flex items-center gap-1.5"><x-ere.icon name="film" /> <span>Video ({{ $media->duration_seconds ?? 5 }}s)</span></span>
                                </div>
                            @elseif($media->isGif())
                                <img src="{{ $media->url() }}" alt="{{ $media->alt_text_en }}" class="w-full h-full object-cover">
                                <span class="absolute top-2 left-2 px-2 py-0.5 rounded-full bg-[#0e2238] text-[#ff8e66] text-[9px] font-semibold">GIF</span>
                            @else
                                <img src="{{ $media->url() }}" alt="{{ $media->alt_text_en }}" class="w-full h-full object-cover">
                            @endif

                            @if($media->usage_count > 0)
                                <span class="absolute top-2 right-2 px-2 py-0.5 rounded-full bg-[var(--accent)] text-white text-[9px] font-semibold">
                                    {{ $media->usage_count }} in use
                                </span>
                            @endif
                        </div>

                        <div class="p-3.5 space-y-1.5 flex-1 flex flex-col justify-between text-xs">
                            <div class="min-w-0">
                                <div class="font-semibold text-[var(--ink)] truncate" title="{{ $media->original_name }}">
                                    {{ $media->original_name }}
                                </div>
                                <div class="text-[10px] text-[var(--muted)] font-mono">
                                    {{ round($media->size_bytes / 1024) }} KB
                                    @if($media->width) • {{ $media->width }}x{{ $media->height }} @endif
                                </div>
                            </div>

                            <div class="pt-2 flex items-center justify-between border-t border-[var(--line)]">
                                <a
                                    href="{{ $media->url() }}"
                                    target="_blank"
                                    class="text-[11px] text-[var(--accent)] hover:text-[var(--ink)] hover:underline font-semibold"
                                >
                                    View ↗
                                </a>

                                <form method="POST" action="{{ route('admin.cma.media.destroy', $media->uuid) }}">
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        onclick="return confirm('Safely delete this media asset?')"
                                        class="text-[11px] text-rose-600 dark:text-rose-400 hover:text-rose-800 dark:hover:text-rose-300 transition cursor-pointer font-semibold {{ $media->usage_count > 0 ? 'opacity-40 cursor-not-allowed' : '' }}"
                                        {{ $media->usage_count > 0 ? 'disabled' : '' }}
                                        title="{{ $media->usage_count > 0 ? 'Cannot delete: asset is in active use' : 'Delete asset' }}"
                                    >
                                        Delete
                                    </button>
                                </form>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-span-full haven-card-muted p-12 text-center space-y-3">
                        <div class="w-12 h-12 rounded-2xl bg-[var(--surface)] border border-[var(--line)] text-[var(--muted)] flex items-center justify-center mx-auto">
                            <x-ere.icon name="image" />
                        </div>
                        <div class="text-xs font-semibold text-[var(--ink)]">{{ __('No media assets found in library.') }}</div>
                        <p class="text-xs text-[var(--muted)] max-w-sm mx-auto">
                            Upload high-res photography, promotional GIFs, or short video backgrounds using the upload form.
                        </p>
                    </div>
                @endforelse
            </div>

            <div class="mt-4">
                {{ $mediaItems->links() }}
            </div>
        </div>

        <!-- Upload Form Panel (Col 4) -->
        <div class="lg:col-span-4 space-y-6">
            <div class="haven-card p-6 haven-reveal">
                <div class="flex items-center gap-2 border-b border-[var(--line)] pb-3 mb-4">
                    <span class="text-[var(--accent)] inline-flex"><x-ere.icon name="upload" /></span>
                    <h3 class="font-display text-sm font-normal uppercase tracking-wider text-[var(--ink)]">{{ __('Upload Media Asset') }}</h3>
                </div>

                <form method="POST" action="{{ route('admin.cma.media.store') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                            {{ __('Media File (Images, GIFs, MP4/WebM)') }}
                        </label>
                        <input
                            type="file"
                            name="media_file"
                            accept="image/*,video/mp4,video/webm"
                            class="haven-input w-full text-xs"
                            required
                        >
                        <span class="text-[10px] text-[var(--muted)] mt-1 block">Max size: 8MB for images/GIFs, 25MB for videos.</span>
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                            {{ __('Alt Text (English Description)') }}
                        </label>
                        <input
                            type="text"
                            name="alt_text_en"
                            placeholder="Descriptive text for accessibility..."
                            class="haven-input w-full text-xs"
                        >
                    </div>

                    <div>
                        <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">
                            {{ __('Alt Text (Amharic)') }}
                        </label>
                        <input
                            type="text"
                            name="alt_text_am"
                            placeholder="የምስል ማብራሪያ..."
                            class="haven-input w-full text-xs"
                        >
                    </div>

                    <!-- Video Specific Config -->
                    <div class="haven-card-muted p-3.5 space-y-3">
                        <div class="text-[11px] font-semibold text-[var(--ink)] uppercase inline-flex items-center gap-1.5">
                            <x-ere.icon name="film" class="text-[var(--accent)]" />
                            <span>Video Settings (If Video)</span>
                        </div>

                        <div>
                            <label class="block text-[10px] text-[var(--ink)] font-semibold mb-1">
                                {{ __('Playback Duration (Seconds)') }}
                            </label>
                            <input
                                type="number"
                                name="duration_seconds"
                                min="1"
                                max="60"
                                value="5"
                                class="haven-input w-full text-xs"
                            >
                            <span class="text-[10px] text-[var(--muted)] mt-1 block">Display duration before fallback occurs.</span>
                        </div>

                        <div>
                            <label class="block text-[10px] text-[var(--ink)] font-semibold mb-1">
                                {{ __('Poster / Mobile Fallback Image') }}
                            </label>
                            <input
                                type="file"
                                name="poster_file"
                                accept="image/*"
                                class="haven-input w-full text-xs"
                            >
                        </div>
                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary haven-btn-press w-full text-xs cursor-pointer inline-flex items-center justify-center gap-1.5"
                    >
                        <x-ere.icon name="upload" />
                        <span>{{ __('Upload & Register Asset') }}</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
