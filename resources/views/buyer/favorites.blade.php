<x-ere.dashboard-shell
    :title="__('Saved Listings & Favorites')"
    :subtitle="__('Manage your bookmarked properties, monitor price updates, and build side-by-side comparisons.')"
    activeWorkspace="personal"
    activeNav="overview"
    :breadcrumbs="[
        ['label' => 'Marketplace', 'url' => url('/search')],
        ['label' => __('Favorites')]
    ]"
>
    <x-slot:actions>
        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <a
                href="{{ route('collections.index') }}"
                class="btn haven-btn-press inline-flex items-center gap-1.5 text-xs whitespace-nowrap"
            >
                <x-ere.icon name="folder" />
                <span>{{ __('Private Collections') }}</span>
            </a>
            <a
                href="{{ route('saved-searches.index') }}"
                class="btn btn-primary haven-btn-press inline-flex items-center gap-1.5 text-xs whitespace-nowrap"
            >
                <x-ere.icon name="bell" />
                <span>{{ __('Saved Search Alerts') }}</span>
            </a>
        </div>
    </x-slot:actions>

    <div class="space-y-6 text-[var(--ink)]">
            @if (session('success'))
                <div class="p-4 haven-card-muted bg-[var(--accent-soft)] border-[var(--accent)]/25 text-[var(--accent)] text-sm font-medium haven-fade">
                    {{ session('success') }}
                </div>
            @endif

            @if($favorites->isEmpty())
                <div class="haven-card haven-reveal p-12 text-center max-w-md mx-auto space-y-4 my-8">
                    <div class="w-16 h-16 rounded-2xl bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20 flex items-center justify-center mx-auto">
                        <x-ere.icon name="heart" :filled="true" />
                    </div>
                    <h2 class="text-lg font-bold text-[var(--ink)] font-display">No Favorites Yet</h2>
                    <p class="text-xs text-[var(--muted)] leading-relaxed">
                        Click the favorite button on any marketplace listing to save properties for future review and tracking.
                    </p>
                    <div class="pt-2">
                        <a
                            href="{{ url('/search') }}"
                            class="btn btn-primary haven-btn-press inline-flex"
                        >
                            Browse Verified Listings
                        </a>
                    </div>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 haven-stagger">
                    @foreach($favorites as $fav)
                        @php
                            $listing = $fav->listing;
                            $property = $listing?->property;
                            $coverImage = $property?->images?->first();
                        @endphp
                        @if($listing && $property)
                            <div class="haven-card haven-card-hover overflow-hidden flex flex-col justify-between">
                                <div>
                                    <!-- Image Thumbnail -->
                                    <div class="h-48 relative bg-[var(--surface-2)] overflow-hidden group">
                                        @if($coverImage)
                                            <img
                                                src="{{ asset('storage/' . $coverImage->original_sanitized_path) }}"
                                                alt="{{ $property->title_en }}"
                                                class="w-full h-full object-cover group-hover:scale-105 transition duration-500 ease-out"
                                            >
                                        @else
                                            <div class="w-full h-full flex items-center justify-center text-[var(--muted)]">
                                                <x-ere.icon name="building-2" />
                                            </div>
                                        @endif

                                        <div class="absolute top-3 left-3">
                                            <span class="inline-flex rounded-full bg-white/95 p-0.5 shadow-sm">
                                                <x-verification.badge :level="$property->verification_level" />
                                            </span>
                                        </div>

                                        <!-- Remove Favorite Form -->
                                        <form method="POST" action="{{ route('favorites.destroy', $listing->id) }}" class="absolute top-3 right-3">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="w-8 h-8 rounded-full bg-[var(--surface)]/90 hover:bg-[var(--surface)] text-rose-600 flex items-center justify-center shadow-xs transition cursor-pointer"
                                                title="Remove from favorites"
                                                aria-label="Remove from favorites"
                                            >
                                                <x-ere.icon name="heart" :filled="true" />
                                            </button>
                                        </form>
                                    </div>

                                    <!-- Card Body -->
                                    <div class="p-5 space-y-2">
                                        <div class="flex items-center justify-between text-xs text-[var(--muted)] font-mono">
                                            <span>{{ $property->property_code }}</span>
                                            <span class="haven-pill uppercase font-sans text-[10px]">
                                                {{ $listing->transaction_mode }}
                                            </span>
                                        </div>

                                        <h3 class="text-sm font-bold text-[var(--ink)] leading-snug line-clamp-1">
                                            {{ $property->title_en }}
                                        </h3>

                                        <p class="text-xs text-[var(--muted)] flex items-center gap-1">
                                            <x-ere.icon name="map-pin" class="text-[var(--accent)]" />
                                            <span>{{ $property->subcity?->name_en ?? 'Bole' }}, {{ $property->city?->name_en ?? 'Addis Ababa' }}</span>
                                        </p>

                                        <div class="pt-2">
                                            <div class="text-base font-extrabold text-[var(--ink)] tabular-nums">
                                                {{ \App\Support\Money\EtbFormatter::format($listing->price_etb) }}
                                            </div>
                                            @if($listing->price_per_sqm_etb)
                                                <div class="text-[11px] text-[var(--accent)] font-semibold tabular-nums">
                                                    {{ \App\Support\Money\EtbFormatter::format($listing->price_per_sqm_etb) }} / m²
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>

                                <!-- Card Footer Actions -->
                                <div class="p-4 border-t border-[var(--line)] grid grid-cols-2 gap-2.5 bg-[var(--surface-2)]">
                                    <a
                                        href="{{ route('marketplace.compare', ['ids' => [$property->id]]) }}"
                                        class="btn haven-btn-press inline-flex items-center justify-center gap-1.5 text-xs py-2"
                                    >
                                        <x-ere.icon name="scale" />
                                        <span>Compare</span>
                                    </a>
                                    <a
                                        href="{{ url('/listings/' . $listing->slug) }}"
                                        class="btn btn-primary haven-btn-press justify-center text-xs py-2"
                                    >
                                        View Details
                                    </a>
                                </div>
                            </div>
                        @endif
                    @endforeach
                </div>

                <div class="pt-4">
                    {{ $favorites->links() }}
                </div>
            @endif
    </div>
</x-ere.dashboard-shell>
