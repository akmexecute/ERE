<x-app-layout>
    <x-slot name="title">{{ $collection->name }} — Collection | Ethiopian Real Estate Marketplace</x-slot>

    <div class="min-h-screen bg-[var(--bg)] text-[var(--ink)] pb-14">
        <section class="haven-page-hero mb-8">
            <div class="wrap flex flex-wrap items-center justify-between gap-4">
                <div class="haven-fade">
                    <nav class="haven-breadcrumb mb-2" aria-label="Breadcrumb">
                        <a href="{{ route('collections.index') }}">Collections</a>
                        <span class="opacity-40">/</span>
                        <span class="text-[var(--ink)] font-semibold">{{ $collection->name }}</span>
                    </nav>
                    <div class="flex flex-wrap items-center gap-3">
                        <h1 class="text-2xl sm:text-4xl font-bold tracking-tight text-[var(--ink)] font-display">
                            {{ $collection->name }}
                        </h1>
                        <span class="px-3 py-0.5 rounded-full text-xs font-semibold {{ $collection->is_private ? 'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]' : 'bg-[var(--accent-soft)] text-[var(--accent)]' }}">
                            {{ $collection->is_private ? '🔒 Private' : '🌐 Public' }}
                        </span>
                    </div>
                    @if($collection->description)
                        <p class="text-xs sm:text-sm text-[var(--muted)] mt-1 max-w-2xl">
                            {{ $collection->description }}
                        </p>
                    @endif
                </div>

                <div class="flex flex-wrap items-center gap-2.5">
                    @if($collection->items->isNotEmpty())
                        @php
                            $itemPropertyIds = $collection->items->pluck('listing.property_id')->filter()->unique()->take(4)->all();
                        @endphp
                        <a
                            href="{{ route('marketplace.compare', ['ids' => $itemPropertyIds]) }}"
                            class="btn btn-primary haven-btn-press inline-flex items-center gap-1.5 text-xs"
                        >
                            <span>⚖️</span>
                            <span>Compare All in Matrix</span>
                        </a>
                    @endif
                    <a
                        href="{{ url('/search') }}"
                        class="btn haven-btn-press text-xs"
                    >
                        🔍 Find More Properties
                    </a>
                </div>
            </div>
        </section>

        <div class="wrap space-y-6">
            @if (session('success'))
                <div class="p-4 haven-card-muted bg-[var(--accent-soft)] border-[var(--accent)]/25 text-[var(--accent)] text-sm font-medium haven-fade">
                    {{ session('success') }}
                </div>
            @endif

            @if($collection->items->isEmpty())
                <div class="haven-card haven-reveal p-12 text-center max-w-md mx-auto space-y-4 my-8">
                    <div class="w-16 h-16 rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] border border-[var(--line)] flex items-center justify-center text-3xl mx-auto">
                        📂
                    </div>
                    <h2 class="text-lg font-bold text-[var(--ink)] font-display">No Properties in Collection</h2>
                    <p class="text-xs text-[var(--muted)] leading-relaxed">
                        Browse verified marketplace listings to add properties and personal evaluation notes to this collection.
                    </p>
                    <div class="pt-2">
                        <a
                            href="{{ url('/search') }}"
                            class="btn btn-primary haven-btn-press inline-flex"
                        >
                            Explore Listings
                        </a>
                    </div>
                </div>
            @else
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6 haven-stagger">
                    @foreach($collection->items as $item)
                        @php
                            $listing = $item->listing;
                            $property = $listing?->property;
                            $coverImage = $property?->images?->first();
                        @endphp
                        @if($listing && $property)
                            <div class="haven-card haven-card-hover overflow-hidden flex flex-col justify-between">
                                <div>
                                    <!-- Image Thumbnail -->
                                    <div class="h-44 relative bg-[var(--surface-2)] overflow-hidden group">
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
                                            <x-verification.badge :level="$property->verification_level" />
                                        </div>

                                        <!-- Remove Item Form -->
                                        <form method="POST" action="{{ route('collections.items.destroy', ['uuid' => $collection->uuid, 'itemId' => $item->id]) }}" class="absolute top-3 right-3">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="w-8 h-8 rounded-full bg-[var(--surface)]/90 hover:bg-[var(--surface)] text-[var(--muted)] hover:text-rose-600 flex items-center justify-center shadow-xs transition cursor-pointer"
                                                title="Remove from collection"
                                            >
                                                ✕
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

                                        <!-- Personal Note up to 300 characters -->
                                        @if($item->personal_note)
                                            <div class="mt-3 p-3 haven-card-muted text-[11px] text-[var(--ink-2)] leading-relaxed">
                                                <strong>Note:</strong> {{ $item->personal_note }}
                                            </div>
                                        @endif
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
            @endif
        </div>
    </div>
</x-app-layout>
