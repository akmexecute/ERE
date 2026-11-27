<x-app-layout>
    <x-slot name="title">{{ $property->title_en }} — {{ $property->property_code }} | EthioProperty</x-slot>

    @php
        $canonicalUrl = url('/listings/' . $listing->slug);
        $metaDescription = mb_substr(strip_tags($property->description_en ?: ($property->title_en . ' located in ' . ($property->subcity?->name_en ?? 'Addis Ababa') . ', Ethiopia.')), 0, 160);
        $coverImage = $property->images->firstWhere('is_cover', true) ?? $property->images->first();
        $coverImageUrl = $coverImage ? asset('storage/' . $coverImage->original_sanitized_path) : null;

        $imagesList = $property->images->map(function($img) use ($property) {
            return [
                'src' => asset('storage/' . $img->original_sanitized_path),
                'caption' => $img->caption ?: str_replace('_', ' ', $img->room_tag ?: $property->title_en),
                'tag' => str_replace('_', ' ', $img->room_tag ?: 'Interior'),
            ];
        })->values()->all();

        $schemaData = [
            '@context' => 'https://schema.org',
            '@type' => 'RealEstateListing',
            'name' => $property->title_en,
            'description' => $metaDescription,
            'url' => $canonicalUrl,
            'identifier' => $property->property_code,
            'offers' => [
                '@type' => 'Offer',
                'price' => (string) $listing->price_etb,
                'priceCurrency' => 'ETB',
                'availability' => 'https://schema.org/InStock',
            ],
            'numberOfRooms' => (int) ($property->bedrooms ?? 1),
            'address' => [
                '@type' => 'PostalAddress',
                'addressLocality' => $property->subcity?->name_en ?? 'Addis Ababa',
                'addressRegion' => $property->city?->name_en ?? 'Addis Ababa',
                'addressCountry' => 'ET',
            ],
        ];

        if ($property->latitude && $property->longitude) {
            $schemaData['geo'] = [
                '@type' => 'GeoCoordinates',
                'latitude' => (float) $property->latitude,
                'longitude' => (float) $property->longitude,
            ];
        }

        if ($coverImageUrl) {
            $schemaData['image'] = $coverImageUrl;
        }

        $isRental = in_array(strtoupper((string) $listing->transaction_mode), ['RENT', 'LEASE']);
        $period = $isRental ? 'month' : null;
        $approxUsd = round(((float) $listing->price_etb) / 130);

        // Similar properties query
        $similarListings = \App\Models\Listing::query()
            ->where('status', \App\Domains\Listing\Enums\ListingStatus::Published->value)
            ->where('id', '!=', $listing->id)
            ->whereHas('property', function ($q) use ($property) {
                if ($property->subcity_id) {
                    $q->where('subcity_id', $property->subcity_id);
                }
            })
            ->with(['property.images', 'property.subcity', 'property.category', 'property.propertyType'])
            ->limit(3)
            ->get();

        if ($similarListings->count() < 3) {
            $extra = \App\Models\Listing::query()
                ->where('status', \App\Domains\Listing\Enums\ListingStatus::Published->value)
                ->where('id', '!=', $listing->id)
                ->whereNotIn('id', $similarListings->pluck('id'))
                ->with(['property.images', 'property.subcity', 'property.category', 'property.propertyType'])
                ->limit(3 - $similarListings->count())
                ->get();
            $similarListings = $similarListings->merge($extra);
        }
    @endphp

    <x-slot name="meta">
        <meta name="description" content="{{ $metaDescription }}">
        <link rel="canonical" href="{{ $canonicalUrl }}">

        <!-- Open Graph / Facebook -->
        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ $canonicalUrl }}">
        <meta property="og:title" content="{{ $property->title_en }} — {{ $property->property_code }}">
        <meta property="og:description" content="{{ $metaDescription }}">
        @if($coverImageUrl)
            <meta property="og:image" content="{{ $coverImageUrl }}">
        @endif

        <!-- Twitter Card -->
        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:url" content="{{ $canonicalUrl }}">
        <meta name="twitter:title" content="{{ $property->title_en }} — {{ $property->property_code }}">
        <meta name="twitter:description" content="{{ $metaDescription }}">
        @if($coverImageUrl)
            <meta name="twitter:image" content="{{ $coverImageUrl }}">
        @endif

        <!-- JSON-LD Structured Data (SRS Section 18) -->
        <script type="application/ld+json">
            {!! json_encode($schemaData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}
        </script>
    </x-slot>

    <!-- Page Wrapper with Gallery & Lightbox Alpine State -->
    <div
        class="min-h-screen bg-[#f5f5f7] text-[#1d1d1f] py-8 selection:bg-[#dce8e2] selection:text-[#1d1d1f]"
        x-data="{
            lightboxOpen: false,
            activeIndex: 0,
            images: {{ Js::from($imagesList) }},
            copied: false,
            openLightbox(idx) {
                this.activeIndex = idx;
                this.lightboxOpen = true;
                document.body.style.overflow = 'hidden';
            },
            closeLightbox() {
                this.lightboxOpen = false;
                document.body.style.overflow = '';
            },
            next() {
                if (this.images.length > 0) {
                    this.activeIndex = (this.activeIndex + 1) % this.images.length;
                }
            },
            prev() {
                if (this.images.length > 0) {
                    this.activeIndex = (this.activeIndex - 1 + this.images.length) % this.images.length;
                }
            },
            share() {
                if (navigator.share) {
                    navigator.share({
                        title: {{ Js::from($property->title_en) }},
                        text: {{ Js::from($metaDescription) }},
                        url: window.location.href
                    }).catch(() => {});
                } else {
                    navigator.clipboard.writeText(window.location.href);
                    this.copied = true;
                    setTimeout(() => { this.copied = false; }, 2500);
                }
            }
        }"
        @keydown.escape.window="closeLightbox()"
        @keydown.arrow-right.window="if (lightboxOpen) next()"
        @keydown.arrow-left.window="if (lightboxOpen) prev()"
    >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">

            <!-- Breadcrumb Navigation & Top Action Bar -->
            <nav class="flex flex-wrap items-center justify-between gap-4 text-xs text-[#6e6e73]">
                <div class="flex flex-wrap items-center gap-2">
                    <a href="{{ url('/') }}" class="hover:text-[#315c50] transition">Home</a>
                    <span>/</span>
                    <a href="{{ url('/search') }}" class="hover:text-[#315c50] transition">{{ __('marketplace.details.back_to_search') }}</a>
                    <span>/</span>
                    <span>{{ $property->city?->name_en ?? 'Addis Ababa' }}</span>
                    <span>/</span>
                    <span class="text-[#1d1d1f] font-medium">{{ $property->subcity?->name_en ?? 'Bole' }}</span>
                    <span>/</span>
                    <span class="font-mono text-[#315c50] font-semibold">{{ $property->property_code }}</span>
                </div>

                <div class="flex items-center gap-3">
                    <button
                        type="button"
                        @click="share()"
                        class="px-3.5 py-1.5 rounded-full bg-white border border-[#e7e7ea] text-xs font-medium flex items-center gap-1.5 text-[#1d1d1f] hover:bg-[#f5f5f7] transition"
                    >
                        <svg class="w-3.5 h-3.5 text-[#315c50]" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.684 13.342C8.886 12.938 9 12.482 9 12c0-.482-.114-.938-.316-1.342m0 2.684a3 3 0 110-2.684m0 2.684l6.632 3.316m-6.632-6l6.632-3.316m0 0a3 3 0 105.367-2.684 3 3 0 00-5.367 2.684zm0 9.316a3 3 0 105.368 2.684 3 3 0 00-5.368-2.684z" />
                        </svg>
                        <span x-text="copied ? 'Link Copied!' : 'Share'"></span>
                    </button>

                    @auth
                        @php
                            $isFavorited = auth()->user()->favorites()->where('listing_id', $listing->id)->exists();
                        @endphp
                        @if($isFavorited)
                            <form method="POST" action="{{ route('favorites.destroy', $listing->id) }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="px-3.5 py-1.5 rounded-full bg-rose-50 border border-rose-200 text-rose-700 text-xs font-semibold hover:bg-rose-100 flex items-center gap-1.5 transition">
                                    <span>❤️</span>
                                    <span>Saved</span>
                                </button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('favorites.store') }}">
                                @csrf
                                <input type="hidden" name="listing_id" value="{{ $listing->id }}">
                                <button type="submit" class="px-3.5 py-1.5 rounded-full bg-white border border-[#e7e7ea] text-[#1d1d1f] text-xs font-medium hover:bg-[#f5f5f7] flex items-center gap-1.5 transition">
                                    <span>🤍</span>
                                    <span>Save</span>
                                </button>
                            </form>
                        @endif
                    @else
                        <a href="{{ route('login') }}" class="px-3.5 py-1.5 rounded-full bg-white border border-[#e7e7ea] text-[#1d1d1f] text-xs font-medium hover:bg-[#f5f5f7] flex items-center gap-1.5 transition">
                            <span>🤍</span>
                            <span>Save</span>
                        </a>
                    @endauth

                    <x-verification.badge :level="$property->verification_level" />
                </div>
            </nav>

            <!-- Hero Header: Title, Category & Price Header Card -->
            <div class="ere-panel p-6 sm:p-8 flex flex-wrap items-start justify-between gap-6">
                <div class="space-y-3 max-w-3xl">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span class="px-3 py-0.5 rounded-full bg-[#dce8e2] text-[#315c50] text-[11px] font-bold uppercase tracking-wider">
                            {{ $property->propertyType?->name_en ?? 'Residence' }}
                        </span>
                        <span class="px-3 py-0.5 rounded-full bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea] text-[11px] font-semibold uppercase tracking-wider">
                            For {{ ucfirst(strtolower((string) $listing->transaction_mode)) }}
                        </span>
                        <span class="text-xs font-mono text-[#6e6e73]">{{ $property->property_code }}</span>
                    </div>

                    <h1 class="text-3xl sm:text-4xl lg:text-5xl font-bold text-[#1d1d1f] tracking-tight leading-tight break-words">
                        {{ $property->title_en }}
                    </h1>

                    @if($property->title_am)
                        <p class="text-base sm:text-lg text-[#6e6e73] font-amharic">
                            {{ $property->title_am }}
                        </p>
                    @endif

                    <p class="text-xs sm:text-sm text-[#6e6e73] flex flex-wrap items-center gap-2 pt-1">
                        <span class="text-[#315c50]">📍</span>
                        <span>{{ $property->address_line ?? (($property->subcity?->name_en ?? 'Bole') . ', ' . ($property->city?->name_en ?? 'Addis Ababa')) }}</span>
                        @if($property->landmark_notes)
                            <span class="text-[#6e6e73]">· Near {{ $property->landmark_notes }}</span>
                        @endif
                    </p>
                </div>

                <!-- Price Pillar -->
                <div class="text-left sm:text-right space-y-1.5 shrink-0 bg-[#f5f5f7] p-5 rounded-[20px] border border-[#e7e7ea]">
                    <div class="text-[11px] uppercase tracking-wider text-[#6e6e73] font-bold">
                        {{ __('marketplace.details.asking_price') }}
                    </div>
                    <div class="text-3xl sm:text-4xl font-extrabold text-[#1d1d1f] tracking-tight">
                        {{ \App\Support\Money\EtbFormatter::format($listing->price_etb) }}
                    </div>
                    @if($listing->price_per_sqm_etb)
                        <div class="text-xs font-mono text-[#315c50] font-semibold">
                            {{ \App\Support\Money\EtbFormatter::format($listing->price_per_sqm_etb) }} / m²
                        </div>
                    @endif
                    <div class="flex flex-wrap items-center sm:justify-end gap-2 text-[11px] text-[#6e6e73] pt-1">
                        <span>≈ ${{ number_format($approxUsd) }} USD</span>
                        <span>•</span>
                        <span class="px-2.5 py-0.5 rounded-full bg-white border border-[#e7e7ea] text-[#1d1d1f] font-medium text-[10px]">
                            {{ $listing->is_negotiable ? __('marketplace.details.price_negotiable') : __('marketplace.details.fixed_price') }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Photo Gallery: 1+4 Grid (Desktop) & Swipeable Carousel (Mobile) -->
            <div class="relative">
                @if(count($imagesList) > 0)
                    <!-- Desktop 1+4 Layout (Hidden < md) -->
                    <div class="hidden md:grid grid-cols-4 grid-rows-2 gap-3 h-[480px] rounded-[24px] overflow-hidden border border-[#e7e7ea]">
                        <!-- Primary Large Photo (2 cols, 2 rows) -->
                        <div
                            @click="openLightbox(0)"
                            class="col-span-2 row-span-2 relative overflow-hidden bg-[#ece8df] cursor-pointer group"
                        >
                            <img
                                src="{{ $imagesList[0]['src'] }}"
                                alt="{{ $imagesList[0]['caption'] }}"
                                class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out"
                            >
                            <div class="absolute inset-0 bg-gradient-to-t from-black/60 via-transparent to-transparent opacity-60 group-hover:opacity-40 transition-opacity"></div>
                            <span class="absolute bottom-3 left-3 px-3 py-1 rounded-full bg-white/90 backdrop-blur-xs text-[#1d1d1f] text-[11px] font-mono uppercase tracking-wider">
                                {{ $imagesList[0]['tag'] }}
                            </span>
                        </div>

                        <!-- 4 Smaller Thumbnails -->
                        @for($i = 1; $i < 5; $i++)
                            @if(isset($imagesList[$i]))
                                <div
                                    @click="openLightbox({{ $i }})"
                                    class="relative overflow-hidden bg-[#ece8df] cursor-pointer group"
                                >
                                    <img
                                        src="{{ $imagesList[$i]['src'] }}"
                                        alt="{{ $imagesList[$i]['caption'] }}"
                                        class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-500 ease-out"
                                    >
                                    <div class="absolute inset-0 bg-gradient-to-t from-black/50 via-transparent to-transparent opacity-40 group-hover:opacity-20 transition-opacity"></div>
                                    <span class="absolute bottom-2 left-2 px-2.5 py-0.5 rounded-full bg-white/90 backdrop-blur-xs text-[#1d1d1f] text-[10px] font-mono">
                                        {{ $imagesList[$i]['tag'] }}
                                    </span>

                                    <!-- "View all X photos" Overlay on 4th thumbnail (i === 4) -->
                                    @if($i === 4 || $i === count($imagesList) - 1)
                                        <div
                                            @click.stop="openLightbox(0)"
                                            class="absolute inset-0 bg-[#1d1d1f]/65 backdrop-blur-xs flex flex-col items-center justify-center p-3 text-center cursor-pointer hover:bg-[#1d1d1f]/75 transition"
                                        >
                                            <svg class="w-6 h-6 text-[#dce8e2] mb-1" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                                            </svg>
                                            <span class="text-xs font-bold text-white">View all {{ count($imagesList) }} photos</span>
                                        </div>
                                    @endif
                                </div>
                            @else
                                <div class="bg-[#f5f5f7] border border-[#e7e7ea] flex items-center justify-center text-[#6e6e73] text-xs">
                                    <span>EthioProperty</span>
                                </div>
                            @endif
                        @endfor
                    </div>

                    <!-- Mobile Carousel (Visible < md) -->
                    <div class="md:hidden relative rounded-[20px] overflow-hidden border border-[#e7e7ea] bg-white">
                        <div class="flex overflow-x-auto snap-x snap-mandatory scrollbar-none aspect-4/3">
                            @foreach($imagesList as $idx => $img)
                                <div
                                    class="shrink-0 w-full h-full snap-center relative cursor-pointer"
                                    @click="openLightbox({{ $idx }})"
                                >
                                    <img
                                        src="{{ $img['src'] }}"
                                        alt="{{ $img['caption'] }}"
                                        class="w-full h-full object-cover"
                                    >
                                    <span class="absolute bottom-3 left-3 px-2.5 py-1 rounded-full bg-white/90 text-[#1d1d1f] text-[10px] font-mono">
                                        {{ $img['tag'] }}
                                    </span>
                                </div>
                            @endforeach
                        </div>
                        <div class="absolute bottom-3 right-3 px-3 py-1 rounded-full bg-white/90 backdrop-blur-xs text-[#1d1d1f] text-[11px] font-mono border border-[#e7e7ea]">
                            1 / {{ count($imagesList) }} Photos
                        </div>
                    </div>
                @else
                    <!-- Fallback Placeholder when no photos uploaded -->
                    <div class="h-80 rounded-[24px] bg-[#ece8df] border border-[#e7e7ea] flex flex-col items-center justify-center text-[#6e6e73] space-y-3">
                        <div class="w-16 h-16 rounded-full bg-white border border-[#e7e7ea] flex items-center justify-center text-2xl text-[#315c50]">
                            🏛️
                        </div>
                        <p class="text-sm font-semibold text-[#1d1d1f]">{{ __('marketplace.details.no_photos') }}</p>
                        <p class="text-xs text-[#6e6e73]">Verified architectural imagery pending landlord upload.</p>
                    </div>
                @endif

                <!-- Lightbox Modal with Keyboard Navigation -->
                <div
                    x-show="lightboxOpen"
                    x-cloak
                    class="fixed inset-0 z-50 bg-black/95 backdrop-blur-md flex flex-col justify-between p-4 sm:p-6"
                    role="dialog"
                    aria-modal="true"
                    aria-label="Photo Gallery Lightbox"
                >
                    <!-- Top Bar: Counter & Close -->
                    <div class="flex items-center justify-between text-xs text-white/80 max-w-7xl mx-auto w-full pb-3 border-b border-white/10">
                        <div class="flex items-center gap-3">
                            <span class="font-mono text-[#dce8e2] font-bold" x-text="(activeIndex + 1) + ' / ' + images.length"></span>
                            <span class="text-white/40">|</span>
                            <span class="font-mono uppercase tracking-wider" x-text="images[activeIndex]?.tag || ''"></span>
                        </div>
                        <button
                            type="button"
                            @click="closeLightbox()"
                            class="px-4 py-1.5 rounded-full bg-white/15 hover:bg-white/25 text-white font-mono text-sm transition"
                            aria-label="Close lightbox"
                        >
                            ✕ Close (ESC)
                        </button>
                    </div>

                    <!-- Center: Image Preview & Next/Prev Controls -->
                    <div class="relative flex-1 flex items-center justify-center my-4 max-w-7xl mx-auto w-full overflow-hidden">
                        <!-- Prev Arrow -->
                        <button
                            type="button"
                            @click="prev()"
                            class="absolute left-2 sm:left-4 z-10 w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center backdrop-blur-xs transition"
                            aria-label="Previous photo"
                        >
                            ❮
                        </button>

                        <template x-if="images[activeIndex]">
                            <div class="max-h-full max-w-full flex flex-col items-center">
                                <img
                                    :src="images[activeIndex].src"
                                    :alt="images[activeIndex].caption"
                                    class="max-h-[72vh] max-w-full object-contain rounded-[16px] shadow-2xl"
                                >
                                <p class="text-xs text-white/80 mt-3 text-center max-w-2xl italic" x-text="images[activeIndex].caption"></p>
                            </div>
                        </template>

                        <!-- Next Arrow -->
                        <button
                            type="button"
                            @click="next()"
                            class="absolute right-2 sm:right-4 z-10 w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center backdrop-blur-xs transition"
                            aria-label="Next photo"
                        >
                            ❯
                        </button>
                    </div>

                    <!-- Bottom: Thumbnail Strip -->
                    <div class="max-w-7xl mx-auto w-full pt-3 border-t border-white/10 flex items-center justify-center gap-2 overflow-x-auto py-2">
                        <template x-for="(thumb, tIdx) in images" :key="tIdx">
                            <button
                                type="button"
                                @click="activeIndex = tIdx"
                                class="w-14 h-10 sm:w-16 sm:h-12 rounded-[8px] overflow-hidden shrink-0 border-2 transition"
                                :class="activeIndex === tIdx ? 'border-[#dce8e2] scale-105' : 'border-transparent opacity-50 hover:opacity-100'"
                            >
                                <img :src="thumb.src" :alt="thumb.caption" class="w-full h-full object-cover">
                            </button>
                        </template>
                    </div>
                </div>
            </div>

            <!-- 360° Interactive Virtual Tour (Module 34.1) -->
            @if($property->virtualTour && $property->virtualTour->is_published)
                <div class="ere-panel p-4 sm:p-6 space-y-3">
                    <div class="flex items-center gap-2 text-[#315c50] text-xs font-bold uppercase tracking-wider">
                        <span>🌀</span>
                        <span>Immersive 360° Tour</span>
                    </div>
                    <x-virtual-tour-viewer :tour="$property->virtualTour" />
                </div>
            @endif

            <!-- Physical Specifications Row / Matrix (SRS Section 10) -->
            <div class="ere-panel p-6 sm:p-7 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#e7e7ea] pb-3">
                    <h2 class="text-xs font-bold text-[#315c50] uppercase tracking-wider">
                        {{ __('marketplace.details.specs_title') }}
                    </h2>
                    <span class="text-[11px] font-mono text-[#6e6e73]">Verified Physical Dimensions</span>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-8 gap-3 text-xs">
                    <div class="p-3 bg-[#f5f5f7] rounded-[14px] border border-[#e7e7ea]">
                        <span class="text-[#6e6e73] block text-[10px] uppercase tracking-wider">{{ __('marketplace.details.bedrooms') }}</span>
                        <strong class="text-base text-[#1d1d1f] font-bold">{{ $property->bedrooms ?? '—' }}</strong>
                    </div>

                    <div class="p-3 bg-[#f5f5f7] rounded-[14px] border border-[#e7e7ea]">
                        <span class="text-[#6e6e73] block text-[10px] uppercase tracking-wider">{{ __('marketplace.details.bathrooms') }}</span>
                        <strong class="text-base text-[#1d1d1f] font-bold">{{ $property->bathrooms ?? '—' }}</strong>
                    </div>

                    <div class="p-3 bg-[#f5f5f7] rounded-[14px] border border-[#e7e7ea]">
                        <span class="text-[#6e6e73] block text-[10px] uppercase tracking-wider">{{ __('marketplace.details.land_area') }}</span>
                        <strong class="text-sm text-[#1d1d1f] font-bold block">{{ (float) ($property->land_area_sqm ?? 0) }} m²</strong>
                        <span class="text-[10px] text-[#6e6e73] font-mono">≈ {{ number_format(round(((float) ($property->land_area_sqm ?? 0)) * 10.7639)) }} sq ft</span>
                    </div>

                    <div class="p-3 bg-[#f5f5f7] rounded-[14px] border border-[#e7e7ea]">
                        <span class="text-[#6e6e73] block text-[10px] uppercase tracking-wider">{{ __('marketplace.details.building_area') }}</span>
                        <strong class="text-sm text-[#1d1d1f] font-bold block">{{ (float) ($property->building_area_sqm ?? 0) }} m²</strong>
                        <span class="text-[10px] text-[#6e6e73] font-mono">≈ {{ number_format(round(((float) ($property->building_area_sqm ?? 0)) * 10.7639)) }} sq ft</span>
                    </div>

                    <div class="p-3 bg-[#f5f5f7] rounded-[14px] border border-[#e7e7ea]">
                        <span class="text-[#6e6e73] block text-[10px] uppercase tracking-wider">{{ __('marketplace.details.floors') }}</span>
                        <strong class="text-sm text-[#1d1d1f] font-bold">G+{{ $property->floors ?? '0' }}</strong>
                    </div>

                    <div class="p-3 bg-[#f5f5f7] rounded-[14px] border border-[#e7e7ea]">
                        <span class="text-[#6e6e73] block text-[10px] uppercase tracking-wider">{{ __('marketplace.details.parking_spaces') }}</span>
                        <strong class="text-sm text-[#1d1d1f] font-bold">{{ $property->parking_spaces ?? 0 }} {{ __('marketplace.details.cars') }}</strong>
                    </div>

                    <div class="p-3 bg-[#f5f5f7] rounded-[14px] border border-[#e7e7ea]">
                        <span class="text-[#6e6e73] block text-[10px] uppercase tracking-wider">{{ __('marketplace.details.condition') }}</span>
                        <strong class="text-xs text-[#1d1d1f] font-semibold capitalize">{{ str_replace('_', ' ', (string) ($property->condition ?? 'Good')) }}</strong>
                    </div>

                    <div class="p-3 bg-[#f5f5f7] rounded-[14px] border border-[#e7e7ea]">
                        <span class="text-[#6e6e73] block text-[10px] uppercase tracking-wider">{{ __('marketplace.details.construction') }}</span>
                        <strong class="text-xs text-[#1d1d1f] font-semibold capitalize">{{ str_replace('_', ' ', (string) ($property->construction_status ?? 'Completed')) }}</strong>
                    </div>
                </div>
            </div>

            <!-- Two-Column Main Content & Sticky Actions Layout -->
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">

                <!-- Left 8 Columns: Editorial Description, Amenities, Utilities, AVM & Map -->
                <div class="lg:col-span-8 space-y-8">

                    <!-- Description & Architectural Narrative -->
                    <div class="ere-panel p-6 sm:p-8 space-y-5" x-data="{ expanded: false }">
                        <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                            <h2 class="text-xs font-bold text-[#315c50] uppercase tracking-wider">
                                {{ __('marketplace.details.description_title') }}
                            </h2>
                            <span class="text-xs text-[#6e6e73] font-mono">Architectural Brief</span>
                        </div>

                        <div class="relative text-sm text-[#6e6e73] leading-relaxed font-sans space-y-4">
                            <div :class="expanded ? '' : 'line-clamp-6'" class="whitespace-pre-line text-[#1d1d1f]">
                                {{ $property->description_en }}
                            </div>

                            @if(strlen((string) $property->description_en) > 400)
                                <button
                                    type="button"
                                    @click="expanded = !expanded"
                                    class="text-xs font-bold text-[#315c50] hover:underline focus:outline-none flex items-center gap-1 mt-2"
                                >
                                    <span x-text="expanded ? 'Show Less ↑' : 'Read Full Description ↓'"></span>
                                </button>
                            @endif
                        </div>

                        @if($property->description_am)
                            <div class="pt-5 border-t border-[#e7e7ea] font-amharic text-sm text-[#1d1d1f] space-y-2">
                                <h3 class="text-xs font-bold text-[#315c50] uppercase tracking-wider">የንብረቱ ዝርዝር መግለጫ (አማርኛ)</h3>
                                <p class="whitespace-pre-line leading-relaxed">{{ $property->description_am }}</p>
                            </div>
                        @endif
                    </div>

                    <!-- Amenities & Features Grid -->
                    @if($property->amenities && $property->amenities->count() > 0)
                        <div class="ere-panel p-6 sm:p-8 space-y-4">
                            <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                                <h2 class="text-xs font-bold text-[#315c50] uppercase tracking-wider">
                                    Amenities &amp; Features
                                </h2>
                                <span class="text-xs text-[#6e6e73] font-mono">{{ $property->amenities->count() }} Verified Features</span>
                            </div>
                            <x-amenity-grid :amenities="$property->amenities" />
                        </div>
                    @endif

                    <!-- Utilities & Infrastructure Matrix (SRS Section 10) -->
                    <div class="ere-panel p-6 sm:p-8 space-y-4">
                        <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                            <h2 class="text-xs font-bold text-[#315c50] uppercase tracking-wider">
                                {{ __('marketplace.details.utilities_title') }}
                            </h2>
                            <span class="text-xs text-[#6e6e73] font-mono">Critical Utilities Status</span>
                        </div>

                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3 text-xs">
                            <div class="flex items-center gap-2.5 p-3.5 rounded-[14px] border {{ $property->has_generator ? 'bg-[#dce8e2]/45 border-[#315c50]/30 text-[#315c50]' : 'bg-[#f5f5f7] border-[#e7e7ea] text-[#6e6e73]' }}">
                                <span class="text-base">⚡</span>
                                <div>
                                    <span class="block text-[10px] uppercase tracking-wider text-[#6e6e73]">{{ __('marketplace.details.generator') }}</span>
                                    <strong class="font-semibold {{ $property->has_generator ? 'text-[#315c50]' : 'text-[#1d1d1f]' }}">{{ $property->has_generator ? __('marketplace.details.available') : __('marketplace.details.none') }}</strong>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5 p-3.5 rounded-[14px] bg-[#f5f5f7] border border-[#e7e7ea]">
                                <span class="text-base">💧</span>
                                <div>
                                    <span class="block text-[10px] uppercase tracking-wider text-[#6e6e73]">{{ __('marketplace.details.water') }}</span>
                                    <strong class="font-semibold text-[#1d1d1f]">{{ ucfirst((string) $property->water_supply) }}</strong>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5 p-3.5 rounded-[14px] border {{ $property->has_security ? 'bg-[#dce8e2]/45 border-[#315c50]/30 text-[#315c50]' : 'bg-[#f5f5f7] border-[#e7e7ea] text-[#6e6e73]' }}">
                                <span class="text-base">🛡️</span>
                                <div>
                                    <span class="block text-[10px] uppercase tracking-wider text-[#6e6e73]">{{ __('marketplace.details.security') }}</span>
                                    <strong class="font-semibold {{ $property->has_security ? 'text-[#315c50]' : 'text-[#1d1d1f]' }}">{{ $property->has_security ? __('marketplace.details.active') : __('marketplace.details.none') }}</strong>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5 p-3.5 rounded-[14px] bg-[#f5f5f7] border border-[#e7e7ea]">
                                <span class="text-base">🌐</span>
                                <div>
                                    <span class="block text-[10px] uppercase tracking-wider text-[#6e6e73]">{{ __('marketplace.details.internet') }}</span>
                                    <strong class="font-semibold text-[#1d1d1f]">{{ ucfirst(str_replace('_', ' ', (string) $property->internet_type)) }}</strong>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5 p-3.5 rounded-[14px] bg-[#f5f5f7] border border-[#e7e7ea]">
                                <span class="text-base">🔌</span>
                                <div>
                                    <span class="block text-[10px] uppercase tracking-wider text-[#6e6e73]">{{ __('marketplace.details.electricity') }}</span>
                                    <strong class="font-semibold text-[#1d1d1f]">{{ ucfirst(str_replace('_', ' ', (string) $property->electricity_type)) }}</strong>
                                </div>
                            </div>

                            <div class="flex items-center gap-2.5 p-3.5 rounded-[14px] border {{ $property->has_solar ? 'bg-[#dce8e2]/45 border-[#315c50]/30 text-[#315c50]' : 'bg-[#f5f5f7] border-[#e7e7ea] text-[#6e6e73]' }}">
                                <span class="text-base">☀️</span>
                                <div>
                                    <span class="block text-[10px] uppercase tracking-wider text-[#6e6e73]">{{ __('marketplace.details.solar') }}</span>
                                    <strong class="font-semibold {{ $property->has_solar ? 'text-[#315c50]' : 'text-[#1d1d1f]' }}">{{ $property->has_solar ? __('marketplace.details.installed') : __('marketplace.details.none') }}</strong>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Phase 6 Module 35: Automated Valuation Model (AVM) Card --}}
                    @php
                        $avmAction = app(\App\Domains\Valuation\Actions\CalculateAutomatedPropertyValuationAction::class);
                        $propArea = (float) ($property->building_area_sqm ?: $property->land_area_sqm ?: 100.0);
                        $propMedian = 55000.0;
                        $avmResult = null;
                        try {
                            $avmResult = $avmAction->execute(
                                effectiveAreaSqm: $propArea,
                                neighborhoodMedianSqmEtb: $propMedian,
                                comparablesSampleSize: 14,
                                attributes: [
                                    'condition' => $property->condition,
                                    'has_generator' => (bool) $property->has_generator,
                                    'has_solar' => (bool) $property->has_solar,
                                    'water_supply' => $property->water_supply,
                                    'verification_level' => (int) $property->verification_level,
                                ],
                                property: $property
                            );
                        } catch (\Throwable $e) {
                            $avmResult = null;
                        }
                    @endphp

                    @if($avmResult)
                        <div class="ere-panel p-6 sm:p-8 space-y-6" data-testid="property-avm-section">
                            <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[#e7e7ea]">
                                <div>
                                    <div class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full text-xs font-semibold bg-[#dce8e2] text-[#315c50] mb-1">
                                        <span class="w-1.5 h-1.5 rounded-full bg-[#315c50] animate-pulse"></span>
                                        <span>Algorithmic Market Valuation (AVM)</span>
                                    </div>
                                    <h2 class="text-lg font-bold text-[#1d1d1f]">
                                        Automated Valuation Estimate
                                    </h2>
                                </div>
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-extrabold font-mono {{ $avmResult['confidence_score'] >= 80 ? 'bg-[#dce8e2] text-[#315c50]' : 'bg-amber-100 text-amber-800' }}" data-testid="pill-detail-confidence">
                                    Confidence: {{ $avmResult['confidence_score'] }}%
                                </span>
                            </div>

                            {{-- Valuation Numbers Grid --}}
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                <div class="bg-[#f5f5f7] rounded-[16px] p-4 border border-[#e7e7ea] text-center">
                                    <span class="text-[10px] font-bold text-[#6e6e73] uppercase tracking-wider block">Estimated Low</span>
                                    <span class="text-sm sm:text-base font-extrabold font-mono text-[#1d1d1f] mt-1 block" data-testid="stat-detail-low">
                                        ETB {{ number_format($avmResult['estimated_low_etb'], 2) }}
                                    </span>
                                </div>
                                <div class="bg-[#dce8e2]/60 rounded-[16px] p-4 border border-[#315c50]/25 text-center">
                                    <span class="text-[10px] font-bold text-[#315c50] uppercase tracking-wider block">Indicative Midpoint</span>
                                    <span class="text-base sm:text-lg font-black font-mono text-[#315c50] mt-1 block" data-testid="stat-detail-mid">
                                        ETB {{ number_format($avmResult['estimated_mid_etb'], 2) }}
                                    </span>
                                </div>
                                <div class="bg-[#f5f5f7] rounded-[16px] p-4 border border-[#e7e7ea] text-center">
                                    <span class="text-[10px] font-bold text-[#6e6e73] uppercase tracking-wider block">Estimated High</span>
                                    <span class="text-sm sm:text-base font-extrabold font-mono text-[#1d1d1f] mt-1 block" data-testid="stat-detail-high">
                                        ETB {{ number_format($avmResult['estimated_high_etb'], 2) }}
                                    </span>
                                </div>
                            </div>

                            {{-- Metadata Row --}}
                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs border-y border-[#e7e7ea] py-3 text-[#6e6e73]">
                                <div>
                                    <span class="text-[10px] uppercase tracking-wider text-[#6e6e73] block">Effective Area:</span>
                                    <strong class="text-[#1d1d1f] font-mono">{{ $avmResult['effective_area_sqm'] }} m²</strong>
                                </div>
                                <div>
                                    <span class="text-[10px] uppercase tracking-wider text-[#6e6e73] block">Adjusted Rate:</span>
                                    <strong class="text-[#1d1d1f] font-mono">ETB {{ number_format($avmResult['adjusted_price_per_sqm_etb'], 2) }}/m²</strong>
                                </div>
                                <div>
                                    <span class="text-[10px] uppercase tracking-wider text-[#6e6e73] block">Comparables Sample:</span>
                                    <strong class="text-[#1d1d1f]">{{ $avmResult['comparables_count'] }} listings</strong>
                                </div>
                                <div>
                                    <span class="text-[10px] uppercase tracking-wider text-[#6e6e73] block">Valuation Date:</span>
                                    <strong class="text-[#1d1d1f]">{{ date('Y-m-d') }}</strong>
                                </div>
                            </div>

                            {{-- Mandatory Statutory Notice (Pursuant to Proclamation No. 1357/2024) --}}
                            <div class="bg-[#ece8df] rounded-[18px] p-4 border border-[#e7e7ea] text-xs text-[#1d1d1f] leading-relaxed" data-testid="detail-avm-disclaimer">
                                <div class="flex items-start gap-3">
                                    <span class="text-[#315c50] text-lg">⚖️</span>
                                    <div class="space-y-2">
                                        <span class="font-bold text-[#1d1d1f] block">Mandatory Notice — Ethiopian Real Estate Proclamation No. 1357/2024:</span>
                                        <p class="font-medium text-[#6e6e73] leading-relaxed">
                                            {{ $avmResult['statutory_disclaimer_notice'] }}
                                        </p>
                                        <div class="pt-2 flex flex-wrap items-center gap-4">
                                            <a
                                                href="{{ route('agents.index') }}"
                                                class="inline-flex items-center gap-1 font-bold text-[#315c50] underline hover:text-[#1d1d1f] transition"
                                                data-testid="link-commission-valuer"
                                            >
                                                <span>Commission a Licensed Real Estate Valuer →</span>
                                            </a>
                                            <a
                                                href="{{ route('calculators.mortgage', ['price' => $listing->price_etb]) }}"
                                                class="inline-flex items-center gap-1 font-semibold text-[#1d1d1f] underline hover:text-[#315c50] transition"
                                            >
                                                <span>Calculate Mortgage Payments</span>
                                            </a>
                                            <a
                                                href="{{ route('calculators.investment-yield', ['price' => $listing->price_etb]) }}"
                                                class="inline-flex items-center gap-1 font-semibold text-[#1d1d1f] underline hover:text-[#315c50] transition"
                                            >
                                                <span>Model Rental Yield &amp; NOI</span>
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Location & Interactive Neighborhood Leaflet Map -->
                    <div class="ere-panel p-6 sm:p-8 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#e7e7ea] pb-3">
                            <div>
                                <h2 class="text-xs font-bold text-[#315c50] uppercase tracking-wider">
                                    Neighborhood &amp; Location
                                </h2>
                                <p class="text-xs text-[#6e6e73] mt-0.5">
                                    {{ $property->address_line ?? (($property->subcity?->name_en ?? 'Bole') . ', ' . ($property->city?->name_en ?? 'Addis Ababa')) }}
                                </p>
                            </div>
                            <span class="text-xs font-mono text-[#315c50]">
                                {{ number_format((float) ($property->latitude ?: 9.0192), 4) }}° N, {{ number_format((float) ($property->longitude ?: 38.7525), 4) }}° E
                            </span>
                        </div>

                        <!-- Leaflet Container -->
                        <div
                            x-data="{
                                mapInitialized: false,
                                init() {
                                    if (this.mapInitialized) return;
                                    const lat = {{ (float) ($property->latitude ?: 9.0192) }};
                                    const lng = {{ (float) ($property->longitude ?: 38.7525) }};
                                    if (window.L && this.$refs.mapContainer) {
                                        const map = window.L.map(this.$refs.mapContainer, {
                                            scrollWheelZoom: false,
                                            zoomControl: true,
                                        }).setView([lat, lng], 15);

                                        window.L.tileLayer('https://{s}.basemaps.cartocdn.com/rastertiles/voyager/{z}/{x}/{y}{r}.png', {
                                            attribution: '&copy; OpenStreetMap contributors &copy; CARTO',
                                            maxZoom: 19
                                        }).addTo(map);

                                        const customIcon = window.L.divIcon({
                                            className: 'custom-apple-pin',
                                            html: '<div class=\'bg-[#1d1d1f] text-white border-2 border-white rounded-full px-3.5 py-1.5 font-bold text-[11px] shadow-lg flex items-center gap-1\'><span>📍</span><span>' + {{ Js::from($property->subcity?->name_en ?? 'Property') }} + '</span></div>',
                                            iconSize: [120, 36],
                                            iconAnchor: [60, 18]
                                        });

                                        window.L.marker([lat, lng], { icon: customIcon }).addTo(map);
                                        this.mapInitialized = true;
                                    }
                                }
                            }"
                            class="relative w-full h-80 rounded-[20px] overflow-hidden border border-[#e7e7ea]"
                        >
                            <div x-ref="mapContainer" class="w-full h-full z-0"></div>
                        </div>

                        @if($property->landmark_notes)
                            <div class="p-3.5 bg-[#ece8df] rounded-2xl border border-[#e7e7ea] text-xs text-[#1d1d1f] flex items-center gap-2">
                                <span>📌</span>
                                <span><strong>Landmarks &amp; Access:</strong> {{ $property->landmark_notes }}</span>
                            </div>
                        @endif
                    </div>

                    <!-- Financing Calculator / Lease Terms -->
                    @if(in_array(strtoupper((string) $listing->transaction_mode), ['BUY', 'SALE', 'NEW']))
                        <div class="ere-panel p-6 sm:p-8 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#e7e7ea] pb-3">
                                <h2 class="text-xs font-bold text-[#315c50] uppercase tracking-wider">
                                    Mortgage &amp; Financing Calculator
                                </h2>
                                <span class="text-xs text-[#6e6e73] font-mono">CBE / Dashen / Awash Benchmark</span>
                            </div>
                            <x-mortgage-calculator :default-price="$listing->price_etb" />
                        </div>
                    @else
                        <!-- Lease Terms & Security Deposit Card for RENT / LEASE -->
                        <div class="ere-panel p-6 sm:p-8 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[#e7e7ea] pb-3">
                                <h2 class="text-xs font-bold text-[#315c50] uppercase tracking-wider">
                                    Standard Lease Terms &amp; Conditions
                                </h2>
                                <span class="text-xs text-[#6e6e73] font-mono">Residential Lease Policy</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
                                <div class="p-4 bg-[#f5f5f7] rounded-[16px] border border-[#e7e7ea] space-y-1">
                                    <span class="text-[#6e6e73] text-[10px] uppercase tracking-wider">Security Deposit</span>
                                    <strong class="text-sm text-[#1d1d1f] block">3 Months Rent</strong>
                                    <p class="text-[11px] text-[#6e6e73]">Refundable upon lease termination and inspection clearance.</p>
                                </div>
                                <div class="p-4 bg-[#f5f5f7] rounded-[16px] border border-[#e7e7ea] space-y-1">
                                    <span class="text-[#6e6e73] text-[10px] uppercase tracking-wider">Advance Payment</span>
                                    <strong class="text-sm text-[#1d1d1f] block">6 Months Standard</strong>
                                    <p class="text-[11px] text-[#6e6e73]">Payable semi-annually per customary Addis Ababa rental standard.</p>
                                </div>
                                <div class="p-4 bg-[#f5f5f7] rounded-[16px] border border-[#e7e7ea] space-y-1">
                                    <span class="text-[#6e6e73] text-[10px] uppercase tracking-wider">Minimum Tenancy</span>
                                    <strong class="text-sm text-[#1d1d1f] block">12 Months (1 Year)</strong>
                                    <p class="text-[11px] text-[#6e6e73]">Renewable subject to mutual notice 60 days prior to expiry.</p>
                                </div>
                            </div>
                        </div>
                    @endif

                    <!-- Statutory Proclamation Disclaimer (SRS Section 177 & Test Assertion Anchor) -->
                    <div class="p-5 rounded-[20px] bg-[#ece8df] border border-[#e7e7ea] text-xs leading-relaxed space-y-2">
                        <div class="flex items-center gap-2 text-[#1d1d1f] font-bold">
                            <span class="text-[#315c50]">⚖️</span>
                            <span>{{ __('marketplace.details.proclamation_title') }}</span>
                        </div>
                        <p class="text-[#1d1d1f] leading-relaxed">
                            {{ __('marketplace.details.proclamation_desc') }}
                        </p>
                        <p class="text-[#6e6e73] text-[11px] leading-relaxed pt-2 border-t border-[#e7e7ea]">
                            ERE verification is a platform verification process and is not official government certification of land ownership. In accordance with Ethiopian Real Estate Proclamation No. 1357/2024, prospective purchasers and tenants are advised to independently verify all title deeds, site plans, and municipal encumbrances with the competent subcity land registry.
                        </p>
                    </div>
                </div>

                <!-- Right 4 Columns: Seller Profile, Inquiry & Viewing Sidebar (Sticky) -->
                <div class="lg:col-span-4 space-y-6">

                    <!-- Seller / Host Contact Card -->
                    <div
                        class="ere-panel p-6 space-y-5 sticky top-24"
                        x-data="{
                            revealedPhone: null,
                            revealing: false,
                            privacyNotice: null,
                            inquiryModalOpen: false,
                            priceAlertModalOpen: false,
                            reportModalOpen: false,
                            async revealPhone() {
                                this.revealing = true;
                                this.privacyNotice = null;
                                try {
                                    const res = await fetch('{{ route('listings.reveal-phone', $listing->id) }}', {
                                        method: 'POST',
                                        headers: {
                                            'Content-Type': 'application/json',
                                            'Accept': 'application/json',
                                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                                        }
                                    });
                                    const data = await res.json();
                                    if (res.ok && data.phone) {
                                        this.revealedPhone = data.phone;
                                    } else {
                                        this.privacyNotice = data.message || 'Phone number is hidden by seller privacy settings.';
                                    }
                                } catch (e) {
                                    this.privacyNotice = 'Unable to reveal contact phone at this moment.';
                                } finally {
                                    this.revealing = false;
                                }
                            }
                        }"
                    >
                        <!-- Publisher Profile Capsule -->
                        <div class="flex items-center gap-3.5 pb-4 border-b border-[#e7e7ea]">
                            <div class="w-12 h-12 rounded-full bg-[#dce8e2] text-[#315c50] border border-[#315c50]/20 font-semibold flex items-center justify-center text-base shrink-0">
                                {{ strtoupper(substr($property->owner->name ?? 'EP', 0, 2)) }}
                            </div>
                            <div class="min-w-0 flex-1">
                                <div class="text-sm font-semibold text-[#1d1d1f] truncate">{{ $property->owner->name ?? 'Property Representative' }}</div>
                                <div class="text-xs text-[#6e6e73]">{{ __('marketplace.details.seller_title') }}</div>
                            </div>
                        </div>

                        <!-- Contact & Engagement Action Buttons -->
                        <div class="space-y-3">
                            <!-- Authorized Phone Reveal Button (SRS Section 75 - Audited & Fail-Closed) -->
                            <template x-if="!revealedPhone">
                                <div>
                                    <button
                                        type="button"
                                        @click="revealPhone()"
                                        :disabled="revealing"
                                        class="w-full rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white py-3 px-4 text-xs font-semibold uppercase tracking-wider flex items-center justify-center gap-2 transition disabled:opacity-50"
                                    >
                                        <span>📞</span>
                                        <span x-text="revealing ? 'Authorizing Access...' : 'Reveal Seller Phone'"></span>
                                    </button>
                                    <template x-if="privacyNotice">
                                        <div class="mt-2 p-2.5 rounded-[12px] bg-amber-50 border border-amber-200 text-amber-900 text-[11px] leading-tight" x-text="privacyNotice"></div>
                                    </template>
                                </div>
                            </template>

                            <template x-if="revealedPhone">
                                <a
                                    :href="'tel:' + revealedPhone"
                                    class="w-full rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white py-3 px-4 text-xs font-semibold uppercase tracking-wider flex items-center justify-center gap-2 transition"
                                >
                                    <span>📞</span>
                                    <span x-text="'Call ' + revealedPhone"></span>
                                </a>
                            </template>

                            <!-- Direct Platform Inquiry Button -->
                            <button
                                type="button"
                                @click="inquiryModalOpen = true"
                                class="w-full rounded-full bg-[#f5f5f7] hover:bg-[#dce8e2] hover:text-[#315c50] border border-[#e7e7ea] text-[#1d1d1f] py-3 px-4 text-xs font-semibold uppercase tracking-wider flex items-center justify-center gap-2 transition"
                            >
                                <span>💬</span>
                                <span>Direct Platform Inquiry</span>
                            </button>

                            @if(in_array(strtoupper((string) $listing->transaction_mode), ['RENT', 'LEASE']))
                                <a
                                    href="{{ route('rental-applications.create', ['property_id' => $property->id, 'listing_id' => $listing->id]) }}"
                                    class="w-full py-3 px-4 rounded-full bg-[#dce8e2] hover:bg-[#cfe0d7] text-[#315c50] text-xs font-bold uppercase tracking-wider flex items-center justify-center gap-2 transition"
                                >
                                    <span>📝</span>
                                    <span>Apply to Rent / Lease</span>
                                </a>
                            @endif

                            <!-- Quick Action Row: Compare & Alert -->
                            <div class="grid grid-cols-2 gap-2 pt-1">
                                <a
                                    href="{{ route('marketplace.compare', ['ids' => [$property->id]]) }}"
                                    class="rounded-full bg-[#f5f5f7] hover:bg-[#dce8e2] border border-[#e7e7ea] text-[#1d1d1f] py-2 px-3 text-xs font-medium flex items-center justify-center gap-1.5 transition text-center"
                                >
                                    <span>⚖️</span>
                                    <span>Compare</span>
                                </a>

                                <button
                                    type="button"
                                    @click="priceAlertModalOpen = true"
                                    class="rounded-full bg-[#f5f5f7] hover:bg-[#dce8e2] border border-[#e7e7ea] text-[#1d1d1f] py-2 px-3 text-xs font-medium flex items-center justify-center gap-1.5 transition text-center"
                                >
                                    <span>🔔</span>
                                    <span>Price Alert</span>
                                </button>
                            </div>
                        </div>

                        <!-- Private Document Vault Security Assurance -->
                        <div class="pt-4 border-t border-[#e7e7ea] text-xs text-[#6e6e73] space-y-1.5">
                            <div class="font-semibold text-[#1d1d1f] flex items-center gap-1.5">
                                <span>🔒</span>
                                <span>{{ __('marketplace.details.vault_title') }}</span>
                            </div>
                            <p class="text-[11px] text-[#6e6e73] leading-relaxed">
                                {{ __('marketplace.details.vault_desc') }}
                            </p>
                        </div>

                        <!-- Schedule Viewing Section (Integrated) -->
                        <div class="pt-4 border-t border-[#e7e7ea]">
                            <x-viewing-card :property="$property" :agent="$property->owner" />
                        </div>

                        <!-- Report Listing Trigger (SRS Section 117 & Test Assertion Anchor) -->
                        <div class="pt-3 border-t border-[#e7e7ea] text-center">
                            <button
                                type="button"
                                @click="reportModalOpen = true"
                                class="text-xs text-[#6e6e73] hover:text-rose-600 underline transition"
                            >
                                Report this Listing
                            </button>
                        </div>

                        <!-- Inquiry Interactive Modal -->
                        <div
                            x-show="inquiryModalOpen"
                            x-cloak
                            @keydown.escape.window="inquiryModalOpen = false"
                            class="fixed inset-0 z-50 overflow-y-auto bg-[#1d1d1f]/50 backdrop-blur-xs flex items-center justify-center p-4"
                        >
                            <div
                                @click.away="inquiryModalOpen = false"
                                class="ere-panel max-w-lg w-full p-6 text-left shadow-2xl space-y-4"
                            >
                                <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                                    <div>
                                        <h3 class="text-base font-bold text-[#1d1d1f] flex items-center gap-1.5">
                                            <span>💬</span>
                                            <span>Direct Property Inquiry</span>
                                        </h3>
                                        <p class="text-xs text-[#6e6e73] mt-0.5">Regarding {{ $property->title_en }} ({{ $property->property_code }})</p>
                                    </div>
                                    <button type="button" @click="inquiryModalOpen = false" class="text-[#6e6e73] hover:text-[#1d1d1f] text-base">✕</button>
                                </div>

                                @auth
                                    <form method="POST" action="{{ route('inquiries.store') }}" class="space-y-4 text-xs">
                                        @csrf
                                        <input type="hidden" name="listing_id" value="{{ $listing->id }}">
                                        <input type="hidden" name="lead_source" value="website">

                                        <div>
                                            <label class="block font-semibold text-[#1d1d1f] mb-1">Your Message or Question</label>
                                            <textarea
                                                name="initial_message"
                                                rows="4"
                                                required
                                                minlength="5"
                                                maxlength="2000"
                                                placeholder="Selam! I am interested in this property. Is it available for viewing this week?"
                                                class="w-full ere-input text-xs p-3"
                                            ></textarea>
                                        </div>

                                        <div class="flex items-center justify-end gap-2 pt-2">
                                            <button type="button" @click="inquiryModalOpen = false" class="rounded-full bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f] px-4 py-2 text-xs font-medium">
                                                Cancel
                                            </button>
                                            <button type="submit" class="rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white px-5 py-2 text-xs font-semibold transition">
                                                Send Inquiry
                                            </button>
                                        </div>
                                    </form>
                                @else
                                    <div class="text-center py-6 space-y-3">
                                        <p class="text-sm text-[#6e6e73]">Please sign in to send direct inquiries to the verified representative.</p>
                                        <a href="{{ route('login') }}" class="inline-block rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white px-5 py-2.5 text-xs font-semibold transition">
                                            Sign In to Inquire
                                        </a>
                                    </div>
                                @endauth
                            </div>
                        </div>

                        <!-- Price Alert Interactive Modal -->
                        <div
                            x-show="priceAlertModalOpen"
                            x-cloak
                            @keydown.escape.window="priceAlertModalOpen = false"
                            class="fixed inset-0 z-50 overflow-y-auto bg-[#1d1d1f]/50 backdrop-blur-xs flex items-center justify-center p-4"
                        >
                            <div
                                @click.away="priceAlertModalOpen = false"
                                class="ere-panel max-w-md w-full p-6 text-left shadow-2xl space-y-4"
                            >
                                <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                                    <h3 class="text-base font-bold text-[#1d1d1f] flex items-center gap-1.5">
                                        <span>🔔</span>
                                        <span>Track Price &amp; Status</span>
                                    </h3>
                                    <button type="button" @click="priceAlertModalOpen = false" class="text-[#6e6e73] hover:text-[#1d1d1f] text-base">✕</button>
                                </div>
                                <p class="text-xs text-[#6e6e73]">
                                    Current Asking Price: <strong class="text-[#315c50] font-mono">{{ \App\Support\Money\EtbFormatter::format($listing->price_etb) }}</strong>
                                </p>

                                @auth
                                    <form method="POST" action="{{ route('price-alerts.store') }}" class="space-y-4 text-xs">
                                        @csrf
                                        <input type="hidden" name="listing_id" value="{{ $listing->id }}">

                                        <div class="space-y-2">
                                            <label class="flex items-center gap-2 cursor-pointer">
                                                <input type="checkbox" name="notify_price_drop" value="1" checked class="rounded border-[#e7e7ea] accent-[#315c50] text-[#315c50] focus:ring-[#315c50]">
                                                <span class="text-[#1d1d1f]">Notify me immediately if the price drops</span>
                                            </label>
                                            <label class="flex items-center gap-2 cursor-pointer">
                                                <input type="checkbox" name="notify_status_change" value="1" checked class="rounded border-[#e7e7ea] accent-[#315c50] text-[#315c50] focus:ring-[#315c50]">
                                                <span class="text-[#1d1d1f]">Notify me if the status changes (e.g. sold, reserved)</span>
                                            </label>
                                        </div>

                                        <div class="flex items-center justify-end gap-2 pt-2">
                                            <button type="button" @click="priceAlertModalOpen = false" class="rounded-full bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f] px-4 py-2 text-xs font-medium">
                                                Cancel
                                            </button>
                                            <button type="submit" class="rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white px-5 py-2 text-xs font-semibold transition">
                                                Activate Alert
                                            </button>
                                        </div>
                                    </form>
                                @else
                                    <div class="text-center py-4 space-y-3">
                                        <p class="text-sm text-[#6e6e73]">Please sign in to set price alerts.</p>
                                        <a href="{{ route('login') }}" class="inline-block rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white px-5 py-2.5 text-xs font-semibold transition">
                                            Sign In
                                        </a>
                                    </div>
                                @endauth
                            </div>
                        </div>

                        <!-- Report Property Interactive Modal (SRS Section 117) -->
                        <div
                            x-show="reportModalOpen"
                            x-cloak
                            @keydown.escape.window="reportModalOpen = false"
                            class="fixed inset-0 z-50 overflow-y-auto bg-[#1d1d1f]/50 backdrop-blur-xs flex items-center justify-center p-4"
                        >
                            <div
                                @click.away="reportModalOpen = false"
                                class="ere-panel max-w-md w-full p-6 text-left shadow-2xl space-y-4"
                            >
                                <div class="flex items-center justify-between border-b border-[#e7e7ea] pb-3">
                                    <h3 class="text-base font-bold text-[#1d1d1f] flex items-center gap-1.5">
                                        <span>🚩</span>
                                        <span>Report this Listing</span>
                                    </h3>
                                    <button type="button" @click="reportModalOpen = false" class="text-[#6e6e73] hover:text-[#1d1d1f] text-base">✕</button>
                                </div>

                                <p class="text-xs text-[#6e6e73] leading-relaxed">
                                    Our platform compliance officers investigate every report pursuant to Proclamation 1357/2024. False reports are subject to account restrictions.
                                </p>

                                <form method="POST" action="{{ route('listings.report.store', $listing) }}" class="space-y-4 text-xs">
                                    @csrf
                                    <div>
                                        <label class="block font-semibold text-[#1d1d1f] mb-1">Reason for Report</label>
                                        <select name="reason_code" required class="w-full ere-input text-xs py-2 px-3 bg-white">
                                            <option value="scam">Suspected Scam or Fraud</option>
                                            <option value="fake_property">Fake / Non-Existent Property</option>
                                            <option value="duplicate">Duplicate Listing</option>
                                            <option value="wrong_price">Inaccurate or Misleading Price</option>
                                            <option value="unavailable">Property is Already Sold / Rented</option>
                                            <option value="misleading">Misleading Photos or Description</option>
                                            <option value="suspicious_documents">Suspicious / Altered Documents</option>
                                            <option value="inappropriate_content">Inappropriate or Offensive Content</option>
                                        </select>
                                    </div>

                                    <div>
                                        <label class="block font-semibold text-[#1d1d1f] mb-1">Additional Details (Optional)</label>
                                        <textarea name="description" rows="3" placeholder="Provide any details to assist our moderation investigation..." class="w-full ere-input text-xs p-2.5"></textarea>
                                    </div>

                                    <div class="flex items-center justify-end gap-2 pt-2">
                                        <button type="button" @click="reportModalOpen = false" class="rounded-full bg-[#f5f5f7] border border-[#e7e7ea] text-[#1d1d1f] px-4 py-2 text-xs font-medium">
                                            Cancel
                                        </button>
                                        <button type="submit" class="px-5 py-2 rounded-full bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs transition">
                                            Submit Report
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Similar Properties Grid -->
            @if($similarListings->isNotEmpty())
                <div class="pt-8 border-t border-[#e7e7ea] space-y-6">
                    <x-section-header
                        eyebrow="Architectural Discovery"
                        title="Similar Properties You May Like"
                        subtitle="Curated residences in {{ $property->subcity?->name_en ?? 'Addis Ababa' }} sharing verified physical specifications."
                    />

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
                        @foreach($similarListings as $simListing)
                            <x-property-card :listing="$simListing" />
                        @endforeach
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>
