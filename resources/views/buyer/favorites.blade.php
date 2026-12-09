<x-app-layout>
    <x-slot name="title">My Saved Listings — Ethiopian Real Estate Marketplace</x-slot>

    <div class="ere-detail-theme min-h-screen bg-[var(--bg)] text-[var(--ink)] pb-14">
        <!-- Dark Architectural Navy Hero -->
        <section class="ere-workspace-hero relative overflow-hidden bg-gradient-to-r from-[#091829] via-[#0e2238] to-[#173352] text-white py-10 sm:py-12">
            <div aria-hidden="true" class="pointer-events-none absolute -right-12 -top-12 w-72 h-72 rounded-full bg-[#f15a24]/18 blur-3xl"></div>
            <div class="relative z-10 w-full px-4 sm:px-6 lg:px-8 xl:px-10 flex flex-wrap items-center justify-between gap-4">
                <div class="space-y-1.5">
                    <nav class="flex items-center gap-2 text-xs text-white/70 mb-1" aria-label="Breadcrumb">
                        <a href="{{ url('/search') }}" class="hover:text-[#ff8e66] transition">Marketplace</a>
                        <span class="opacity-40">/</span>
                        <span class="text-white font-semibold">Favorites</span>
                    </nav>
                    <h1 class="font-display text-2xl sm:text-4xl font-extrabold tracking-tight text-white">
                        Saved Listings &amp; Favorites
                    </h1>
                    <p class="text-xs sm:text-sm text-white/75">
                        Manage your bookmarked properties, monitor price updates, and build side-by-side comparisons.
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-2.5 ere-hero-actions">
                    <a
                        href="{{ route('collections.index') }}"
                        class="btn haven-btn-press text-xs"
                    >
                        📁 Private Collections
                    </a>
                    <a
                        href="{{ route('saved-searches.index') }}"
                        class="btn btn-primary haven-btn-press text-xs"
                    >
                        🔔 Saved Search Alerts
                    </a>
                </div>
            </div>
        </section>

        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-8 space-y-6">
            @if (session('success'))
                <div class="p-4 haven-card-muted bg-[var(--accent-soft)] border-[var(--accent)]/25 text-[var(--accent)] text-sm font-medium haven-fade">
                    {{ session('success') }}
                </div>
            @endif

            @if($favorites->isEmpty())
                <div class="haven-card haven-reveal p-12 text-center max-w-md mx-auto space-y-4 my-8">
                    <div class="w-16 h-16 rounded-2xl bg-rose-500/10 text-rose-600 dark:text-rose-400 border border-rose-500/20 flex items-center justify-center text-3xl mx-auto">
                        ❤️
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
                                            <div class="w-full h-full flex items-center justify-center text-3xl text-[var(--muted)]">
                                                🏢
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
                                            >
                                                ❤️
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

                                        <p class="text-xs text-[var(--muted)]">
                                            📍 {{ $property->subcity?->name_en ?? 'Bole' }}, {{ $property->city?->name_en ?? 'Addis Ababa' }}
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
                                        class="btn haven-btn-press justify-center text-xs py-2"
                                    >
                                        ⚖️ Compare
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
    </div>
</x-app-layout>
