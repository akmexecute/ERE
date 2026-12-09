<x-app-layout>
    <x-slot name="title">{{ $property->title_en }} — {{ $property->property_code }}</x-slot>

    @php
        $canonicalUrl = url('/listings/' . $listing->slug);
        $metaDescription = mb_substr(strip_tags($property->description_en ?: ($property->title_en . ' located in ' . ($property->subcity?->name_en ?? 'Addis Ababa') . ', Ethiopia.')), 0, 160);
        $coverImage = $property->images->firstWhere('is_cover', true) ?? $property->images->first();
        $coverImageUrl = $coverImage ? asset('storage/' . $coverImage->original_sanitized_path) : null;
        $fallbackHeroImg = 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1600&q=80';
        $bannerImgUrl = $coverImageUrl ?: $fallbackHeroImg;

        $imagesList = $property->images->map(function ($img) use ($property) {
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

        $approxUsd = round(((float) $listing->price_etb) / 130);
        $similarListings = $similarListings ?? collect();

        $normalizedMode = strtoupper((string) $listing->transaction_mode);
        $isBuy = in_array($normalizedMode, ['BUY', 'SALE', 'FOR_SALE', 'INVESTMENT'], true);
        $isLease = $normalizedMode === 'LEASE';
        $isRent = $normalizedMode === 'RENT';
        $isStay = $normalizedMode === 'STAY';
        $isLand = strtoupper((string) ($property->category?->code ?? '')) === 'LND';
        $isListingOwner = $isListingOwner ?? (\Illuminate\Support\Facades\Auth::check() && (int) \Illuminate\Support\Facades\Auth::id() === (int) $property->owner_id);
        $existingOffer = $existingOffer ?? null;
        $modeBadgeLabel = match ($normalizedMode) {
            'BUY', 'SALE', 'FOR_SALE' => 'For Sale',
            'INVESTMENT' => 'Investment',
            'RENT' => 'For Rent',
            'LEASE' => 'For Lease',
            'STAY' => 'Short Stay',
            default => 'For ' . ucfirst(strtolower((string) $listing->transaction_mode)),
        };

        $invStatus = $availability['status'] ?? 'available';
        $invAvailable = (bool) ($availability['is_available_for_viewer'] ?? true);
        $isExclusiveUnavailable = ! $invAvailable && in_array($invStatus, ['sold', 'reserved', 'held', 'payment_pending', 'payment_confirmed'], true);
        $isOccupiedUnavailable = ! $invAvailable && $invStatus === 'occupied';

        $cmaBrandTitle = app(\App\Domains\CMA\Services\CmaThemeManager::class)->resolveBrand()['site_title'];
        $primaryAreaSqm = (float) ($property->building_area_sqm ?: $property->land_area_sqm ?: 0);
        $isFavorited = auth()->check() ? auth()->user()->favorites()->where('listing_id', $listing->id)->exists() : false;

        $utilityCards = [
            [
                'num' => '01',
                'label' => __('marketplace.details.generator'),
                'value' => $property->has_generator ? __('marketplace.details.available') : __('marketplace.details.none'),
                'desc' => $property->has_generator ? 'Dedicated automatic backup power system installed on-site.' : 'Connected directly to municipal utility power grid.',
                'active' => (bool) $property->has_generator,
                'icon' => 'M13 2L3 14h9l-1 8 10-12h-9l1-8z',
            ],
            [
                'num' => '02',
                'label' => __('marketplace.details.water'),
                'value' => ucfirst((string) ($property->water_supply ?: 'Municipal')),
                'desc' => 'Pressurized water reserve with municipal distribution access.',
                'active' => true,
                'icon' => 'M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z',
            ],
            [
                'num' => '03',
                'label' => __('marketplace.details.security'),
                'value' => $property->has_security ? __('marketplace.details.active') : __('marketplace.details.none'),
                'desc' => $property->has_security ? 'Gated compound access control and 24/7 security perimeter.' : 'Standard neighborhood residential compound access.',
                'active' => (bool) $property->has_security,
                'icon' => 'M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z',
            ],
            [
                'num' => '04',
                'label' => __('marketplace.details.internet'),
                'value' => ucfirst(str_replace('_', ' ', (string) ($property->internet_type ?: 'Broadband Ready'))),
                'desc' => 'Prepared for Ethio Telecom fiber optics & broadband routing.',
                'active' => ! empty($property->internet_type),
                'icon' => 'M5 12.55a11 11 0 0 1 14.08 0M1.42 9a16 16 0 0 1 21.16 0M8.53 16.11a6 6 0 0 1 6.95 0M12 20h.01',
            ],
            [
                'num' => '05',
                'label' => __('marketplace.details.electricity'),
                'value' => ucfirst(str_replace('_', ' ', (string) ($property->electricity_type ?: 'Three Phase / Standard'))),
                'desc' => 'Dedicated metering calibrated for Ethiopian residential & commercial loads.',
                'active' => ! empty($property->electricity_type),
                'icon' => 'M18 10h-1.26A8 8 0 1 0 9 20h9a5 5 0 0 0 0-10z',
            ],
            [
                'num' => '06',
                'label' => __('marketplace.details.solar'),
                'value' => $property->has_solar ? __('marketplace.details.installed') : __('marketplace.details.none'),
                'desc' => $property->has_solar ? 'Supplementary rooftop photovoltaic panels & inverter system.' : 'Roof area suitable for auxiliary solar panel mounting.',
                'active' => (bool) $property->has_solar,
                'icon' => 'M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8z',
            ],
        ];
    @endphp

    <x-slot name="meta">
        <meta name="description" content="{{ $metaDescription }}">
        <link rel="canonical" href="{{ $canonicalUrl }}">

        <meta property="og:type" content="website">
        <meta property="og:url" content="{{ $canonicalUrl }}">
        <meta property="og:title" content="{{ $property->title_en }} — {{ $property->property_code }}">
        <meta property="og:description" content="{{ $metaDescription }}">
        @if($coverImageUrl)
            <meta property="og:image" content="{{ $coverImageUrl }}">
        @endif

        <meta name="twitter:card" content="summary_large_image">
        <meta name="twitter:url" content="{{ $canonicalUrl }}">
        <meta name="twitter:title" content="{{ $property->title_en }} — {{ $property->property_code }}">
        <meta name="twitter:description" content="{{ $metaDescription }}">
        @if($coverImageUrl)
            <meta name="twitter:image" content="{{ $coverImageUrl }}">
        @endif

        <script type="application/ld+json">
            {!! json_encode($schemaData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) !!}
        </script>
    </x-slot>

    <div
        class="ere-detail-theme bg-[var(--bg)] text-[var(--ink)] pb-20"
        x-data="{
            previewIndex: 0,
            lightboxOpen: false,
            activeIndex: 0,
            images: {{ Js::from($imagesList) }},
            copied: false,
            revealedPhone: null,
            revealing: false,
            privacyNotice: null,
            inquiryModalOpen: false,
            quickInquiryNote: '',
            offerModalOpen: false,
            offerIntent: 'apply',
            offerAmount: {{ (float) $listing->price_etb }},
            priceAlertModalOpen: false,
            reportModalOpen: false,
            setPreview(idx) {
                this.previewIndex = idx;
            },
            openInquiryWithDraft(prefill = '') {
                const text = (prefill || this.quickInquiryNote || '').trim();
                this.inquiryModalOpen = true;
                this.$nextTick(() => {
                    const ta = document.querySelector('#inquiry-modal-form textarea[name=\'initial_message\']');
                    if (ta) {
                        if (text) ta.value = text;
                        ta.focus();
                    }
                });
            },
            scrollToSection(id) {
                const el = document.getElementById(id);
                if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
            },
            openLightbox(idx) {
                if (this.images.length === 0) return;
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
                } else if (navigator.clipboard) {
                    navigator.clipboard.writeText(window.location.href);
                    this.copied = true;
                    if (window.toast) window.toast('Link copied to clipboard');
                    setTimeout(() => { this.copied = false; }, 2500);
                }
            },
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
        @keydown.escape.window="closeLightbox()"
        @keydown.arrow-right.window="if (lightboxOpen) next()"
        @keydown.arrow-left.window="if (lightboxOpen) prev()"
    >
        <!-- BAND 1: DARK ARCHITECTURAL HERO HEADER (From Reference Image + ERE Verification & Breadcrumbs) -->
        <section class="relative overflow-hidden bg-[#0e2238] text-white pt-7 pb-16 sm:pt-8 sm:pb-20">
            <img
                src="{{ $bannerImgUrl }}"
                alt=""
                aria-hidden="true"
                class="pointer-events-none select-none absolute inset-0 w-full h-full object-cover object-center opacity-30"
                loading="eager"
            >
            <div class="pointer-events-none absolute inset-0 bg-gradient-to-r from-[#091829]/95 via-[#0e2238]/86 to-[#0e2238]/74"></div>

            <div class="relative z-10 w-full px-4 sm:px-6 lg:px-8 xl:px-10 flex flex-col lg:flex-row lg:items-end justify-between gap-5">
                <div class="space-y-2.5 max-w-5xl">
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <span class="px-3 py-1 rounded-full bg-[#f15a24] text-white font-bold shadow-sm">
                            {{ $modeBadgeLabel }}
                        </span>
                        <span class="px-3 py-1 rounded-full bg-white/12 text-white/90 font-semibold border border-white/15">
                            {{ $property->propertyType?->name_en ?? 'Residence' }}
                        </span>
                        <span class="px-3 py-1 rounded-full bg-white/12 text-white/90 font-mono font-semibold border border-white/15">
                            {{ $property->property_code }}
                        </span>
                    </div>

                    <h1 class="font-display text-2xl sm:text-4xl lg:text-[2.65rem] font-extrabold tracking-tight text-white leading-[1.12] break-words">
                        {{ $property->title_en }}
                    </h1>

                    @if($property->title_am)
                        <p class="text-sm sm:text-base text-white/75 font-amharic">
                            {{ $property->title_am }}
                        </p>
                    @endif

                    <nav aria-label="Breadcrumb" class="flex items-center flex-wrap gap-2 text-xs text-white/75 font-medium pt-0.5">
                        <a href="{{ url('/') }}" class="hover:text-[#ff8e66] transition">Home</a>
                        <span aria-hidden="true" class="text-white/40">&rsaquo;</span>
                        <a href="{{ url('/search') }}" class="hover:text-[#ff8e66] transition">{{ __('marketplace.details.back_to_search') }}</a>
                        <span aria-hidden="true" class="text-white/40">&rsaquo;</span>
                        <span>{{ $property->city?->name_en ?? 'Addis Ababa' }}</span>
                        <span aria-hidden="true" class="text-white/40">&rsaquo;</span>
                        <span class="text-white font-semibold">{{ $property->subcity?->name_en ?? 'Bole' }}</span>
                    </nav>
                </div>

                <div class="shrink-0 flex flex-wrap items-center gap-3">
                    <span class="inline-flex rounded-full bg-white/95 p-0.5 shadow-md">
                        <x-verification.badge :level="$property->verification_level" />
                    </span>
                    <div class="px-4 py-2 rounded-2xl bg-white/10 backdrop-blur-md border border-white/15 text-right">
                        <span class="block text-[10px] uppercase tracking-wider text-white/70 font-semibold">Asking Price</span>
                        <strong class="font-display text-lg sm:text-xl font-extrabold text-white tracking-tight">
                            {{ \App\Support\Money\EtbFormatter::format($listing->price_etb) }}
                        </strong>
                    </div>
                </div>
            </div>
        </section>

        <!-- HERO SHOWCASE PHOTO + OVERLAPPING FROSTED DARK NAVY 5-SPEC PILL BAR -->
        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 -mt-10 sm:-mt-12 relative z-20 space-y-6">
            <!-- Status Flash Alerts -->
            @if(session('status') || session('success'))
                <div class="p-4 rounded-[18px] bg-[var(--accent-soft)] border border-[var(--accent)]/25 text-[var(--accent)] text-sm font-medium shadow-sm">
                    {{ session('status') ?? session('success') }}
                </div>
            @endif
            @if(session('error'))
                <div class="p-4 rounded-[18px] bg-rose-500/10 border border-rose-500/30 text-rose-500 text-sm font-medium shadow-sm">
                    {{ session('error') }}
                </div>
            @endif

            <section class="relative" aria-label="Property showcase photo">
                <div
                    class="relative rounded-[24px] sm:rounded-[28px] overflow-hidden shadow-2xl border-4 border-[var(--surface)] bg-[#0e2238] aspect-[16/9] sm:aspect-[21/9] max-h-[480px] w-full group {{ count($imagesList) > 0 ? 'cursor-pointer' : '' }}"
                    @if(count($imagesList) > 0) @click="openLightbox(previewIndex)" @endif
                >
                    @if(count($imagesList) > 0)
                        <img
                            :src="images[previewIndex]?.src || '{{ $imagesList[0]['src'] }}'"
                            :alt="images[previewIndex]?.caption || '{{ $imagesList[0]['caption'] }}'"
                            class="w-full h-full object-cover transition-transform duration-700 group-hover:scale-[1.025]"
                        >
                    @else
                        <img
                            src="{{ $fallbackHeroImg }}"
                            alt="{{ $property->title_en }}"
                            class="w-full h-full object-cover opacity-80"
                        >
                        <div class="absolute inset-0 bg-gradient-to-t from-[#091829]/85 via-[#091829]/25 to-transparent"></div>
                        <div class="absolute bottom-14 sm:bottom-16 left-4 sm:left-6 inline-flex items-center gap-2 px-3.5 py-2 rounded-full bg-black/55 backdrop-blur-md text-white text-xs border border-white/15">
                            <span>🏛️</span>
                            <span>{{ __('marketplace.details.no_photos') }} — Verified architectural photography pending upload</span>
                        </div>
                    @endif

                    <!-- Subtle dark scrim at bottom for smooth transition into glass bar -->
                    <div class="pointer-events-none absolute inset-x-0 bottom-0 h-28 bg-gradient-to-t from-[#091829]/70 to-transparent"></div>

                    <!-- Top Bar Overlay: Left Verification/Count Pills + Right Share & Save Actions -->
                    <div class="absolute top-3.5 inset-x-3.5 sm:top-4 sm:inset-x-4 flex items-start justify-between gap-2 z-10 pointer-events-none">
                        <div class="pointer-events-auto flex flex-wrap items-center gap-1.5 sm:gap-2 min-w-0">
                            <span class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 py-1 sm:py-1.5 rounded-full bg-white/92 backdrop-blur text-[#0e2238] text-[11px] sm:text-xs font-bold shadow-md whitespace-nowrap">
                                <svg class="w-3.5 h-3.5 text-[#f15a24] shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="9"/></svg>
                                Verified listing · Lvl {{ (int) ($property->verification_level ?? 1) }}
                            </span>
                            @if(count($imagesList) > 0)
                                <span class="hidden sm:inline-flex px-3 py-1.5 rounded-full bg-black/55 backdrop-blur text-white text-xs font-semibold border border-white/15 whitespace-nowrap">
                                    <span x-text="(previewIndex + 1) + ' / ' + images.length"></span> Photos
                                </span>
                            @endif
                        </div>

                        <!-- Circular Top-Right Share & Save Overlay (Single unique favorite form for DOM clarity) -->
                        <div class="pointer-events-auto flex items-center gap-1.5 sm:gap-2 shrink-0" @click.stop>
                            @if(count($imagesList) > 0)
                                <button
                                    type="button"
                                    @click="openLightbox(previewIndex)"
                                    class="hidden sm:inline-flex items-center gap-1.5 px-3.5 py-2 rounded-full bg-white/95 hover:bg-white text-[#0e2238] text-xs font-bold shadow-md transition cursor-pointer"
                                >
                                    Expand Gallery
                                </button>
                            @endif

                            <button
                                type="button"
                                @click="share()"
                                class="icon-btn bg-white/95! border-transparent! text-[#0e2238]! shadow-md"
                                aria-label="Share listing"
                                title="Share link"
                            >
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/>
                                    <path d="m8.6 13.5 6.8 4M15.4 6.5l-6.8 4"/>
                                </svg>
                            </button>

                            @auth
                                @if($isFavorited)
                                    <form method="POST" action="{{ route('favorites.destroy', $listing->id) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="icon-btn bg-[#e8543f]! border-transparent! text-white! shadow-md" aria-label="Saved to favorites" title="Remove from saved">
                                            <svg viewBox="0 0 24 24" fill="#ffffff" stroke="#ffffff" stroke-width="1.9" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 1 0-7.8 7.8l1 1.1L12 21.2l7.8-7.7 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
                                        </button>
                                    </form>
                                @else
                                    <form method="POST" action="{{ route('favorites.store') }}">
                                        @csrf
                                        <input type="hidden" name="listing_id" value="{{ $listing->id }}">
                                        <button type="submit" class="icon-btn bg-white/95! border-transparent! text-[#0e2238]! shadow-md" aria-label="Save property" title="Save property">
                                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 1 0-7.8 7.8l1 1.1L12 21.2l7.8-7.7 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
                                        </button>
                                    </form>
                                @endif
                            @else
                                <a href="{{ route('login') }}" class="icon-btn bg-white/95! border-transparent! text-[#0e2238]! shadow-md" aria-label="Sign in to save" title="Sign in to save">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linejoin="round"><path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1-1.1a5.5 5.5 0 1 0-7.8 7.8l1 1.1L12 21.2l7.8-7.7 1-1.1a5.5 5.5 0 0 0 0-7.8z"/></svg>
                                </a>
                            @endauth
                        </div>
                    </div>
                </div>

                <!-- FLOATING DARK NAVY FROSTED GLASS 5-SPEC PILL BAR (Directly Inspired by Reference Image) -->
                <div class="-mt-5 sm:-mt-11 relative z-20 mx-3 sm:mx-auto max-w-5xl rounded-[20px] bg-[#16273b]/95 backdrop-blur-md text-white border border-white/15 shadow-2xl px-4 py-4 sm:px-8 sm:py-5">
                    <div class="grid grid-cols-2 sm:grid-cols-5 gap-4 sm:gap-2 divide-y sm:divide-y-0 sm:divide-x divide-white/12 text-center">
                        <div class="pt-1 sm:pt-0 sm:px-2">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-white/10 text-[#ff8e66] mb-1">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 9.5 12 3l9 6.5V20a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V9.5z"/></svg>
                            </span>
                            <span class="block text-[10px] uppercase tracking-wider text-white/60">Property Type</span>
                            <strong class="block text-sm sm:text-base font-extrabold text-white truncate mt-0.5">{{ $property->propertyType?->name_en ?? 'Residence' }}</strong>
                        </div>

                        <div class="pt-2 sm:pt-0 sm:px-2">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-white/10 text-[#ff8e66] mb-1">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v6H3M15 21v-6h6"/></svg>
                            </span>
                            <span class="block text-[10px] uppercase tracking-wider text-white/60">{{ $property->building_area_sqm ? __('marketplace.details.building_area') : __('marketplace.details.land_area') }}</span>
                            <strong class="block text-sm sm:text-base font-extrabold text-white mt-0.5">{{ number_format($primaryAreaSqm) }} m²</strong>
                        </div>

                        <div class="pt-2 sm:pt-0 sm:px-2">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-white/10 text-[#ff8e66] mb-1">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 18v-6a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2v6M3 18h18M7 10V7a1 1 0 0 1 1-1h3.5a1 1 0 0 1 1 1v3"/></svg>
                            </span>
                            <span class="block text-[10px] uppercase tracking-wider text-white/60">{{ __('marketplace.details.bedrooms') }}</span>
                            <strong class="block text-sm sm:text-base font-extrabold text-white mt-0.5">{{ $property->bedrooms ?? '—' }} {{ ($property->bedrooms ?? null) === 1 ? 'Bed' : 'Beds' }}</strong>
                        </div>

                        <div class="pt-2 sm:pt-0 sm:px-2">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-white/10 text-[#ff8e66] mb-1">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M5 17h14M6 17V9l6-4 6 4v8"/><path d="M9 17v-4h6v4"/></svg>
                            </span>
                            <span class="block text-[10px] uppercase tracking-wider text-white/60">{{ __('Floors & Parking') }}</span>
                            <strong class="block text-sm sm:text-base font-extrabold text-white mt-0.5">G+{{ $property->floors ?? 0 }} · {{ $property->parking_spaces ?? 0 }}</strong>
                        </div>

                        <div class="col-span-2 sm:col-span-1 pt-2 sm:pt-0 sm:px-2">
                            <span class="inline-flex items-center justify-center w-6 h-6 rounded-lg bg-white/10 text-[#ff8e66] mb-1">
                                <svg class="w-3.5 h-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 12h16v3a4 4 0 0 1-4 4H8a4 4 0 0 1-4-4v-3z"/><path d="M7 12V6.5A2.5 2.5 0 0 1 12 6"/></svg>
                            </span>
                            <span class="block text-[10px] uppercase tracking-wider text-white/60">{{ __('marketplace.details.bathrooms') }}</span>
                            <strong class="block text-sm sm:text-base font-extrabold text-white mt-0.5">{{ $property->bathrooms ?? '—' }} {{ ($property->bathrooms ?? null) === 1 ? 'Bath' : 'Baths' }}</strong>
                        </div>
                    </div>
                </div>
            </section>
        </div>

        <!-- LIGHTBOX MODAL (Preserved Fullscreen Keyboard Gallery) -->
        <div
            x-show="lightboxOpen"
            x-cloak
            class="fixed inset-0 z-50 bg-black/95 backdrop-blur-md flex flex-col justify-between p-4 sm:p-6"
            role="dialog"
            aria-modal="true"
            aria-label="Photo Gallery Lightbox"
        >
            <div class="flex items-center justify-between text-xs text-white/80 max-w-7xl mx-auto w-full pb-3 border-b border-white/10">
                <div class="flex items-center gap-3">
                    <span class="font-mono text-[#ff8e66] font-bold" x-text="(activeIndex + 1) + ' / ' + images.length"></span>
                    <span class="text-white/40">|</span>
                    <span class="font-mono uppercase tracking-wider" x-text="images[activeIndex]?.tag || ''"></span>
                </div>
                <button type="button" @click="closeLightbox()" class="px-4 py-1.5 rounded-full bg-white/15 hover:bg-white/25 text-white font-mono text-sm transition cursor-pointer">
                    ✕ Close (ESC)
                </button>
            </div>

            <div class="relative flex-1 flex items-center justify-center my-4 max-w-7xl mx-auto w-full overflow-hidden">
                <button type="button" @click="prev()" class="absolute left-2 sm:left-4 z-10 w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer" aria-label="Previous photo">
                    ❮
                </button>

                <template x-if="images[activeIndex]">
                    <div class="max-h-full max-w-full flex flex-col items-center">
                        <img :src="images[activeIndex].src" :alt="images[activeIndex].caption" class="max-h-[72vh] max-w-full object-contain rounded-[16px] shadow-2xl">
                        <p class="text-xs text-white/80 mt-3 text-center max-w-2xl italic" x-text="images[activeIndex].caption"></p>
                    </div>
                </template>

                <button type="button" @click="next()" class="absolute right-2 sm:right-4 z-10 w-11 h-11 rounded-full bg-white/15 hover:bg-white/25 text-white flex items-center justify-center transition cursor-pointer" aria-label="Next photo">
                    ❯
                </button>
            </div>

            <div class="max-w-7xl mx-auto w-full pt-3 border-t border-white/10 flex items-center justify-center gap-2 overflow-x-auto py-2">
                <template x-for="(thumb, tIdx) in images" :key="tIdx">
                    <button
                        type="button"
                        @click="activeIndex = tIdx"
                        class="w-14 h-10 sm:w-16 sm:h-12 rounded-[8px] overflow-hidden shrink-0 border-2 transition cursor-pointer"
                        :class="activeIndex === tIdx ? 'border-[#f15a24] scale-105' : 'border-transparent opacity-50 hover:opacity-100'"
                    >
                        <img :src="thumb.src" :alt="thumb.caption" class="w-full h-full object-cover">
                    </button>
                </template>
            </div>
        </div>

        <!-- BAND 2: MAIN TWO-COLUMN SHOWCASE (LEFT NARRATIVE + THUMB STRIP + FLOOR SPECS & LEGAL | RIGHT 400px STICKY ACTION SIDEBAR) -->
        <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 pt-10 pb-8">
            <div class="haven-detail-grid">
                <!-- LEFT EDITORIAL COLUMN -->
                <div class="min-w-0 space-y-8">
                    <!-- Quick Section Jump Anchor Bar -->
                    <div class="flex flex-wrap items-center gap-2 pb-4 border-b border-[var(--line)]">
                        <button type="button" @click="scrollToSection('section-overview')" class="px-3.5 py-1.5 rounded-full bg-[#0e2238] text-white text-xs font-semibold cursor-pointer">Overview &amp; Specs</button>
                        <button type="button" @click="scrollToSection('section-amenities')" class="px-3.5 py-1.5 rounded-full bg-[var(--surface)] border border-[var(--line)] text-[var(--ink-2)] hover:border-[#f15a24] text-xs font-semibold transition cursor-pointer">Amenities &amp; Utilities</button>
                        <button type="button" @click="scrollToSection('section-location')" class="px-3.5 py-1.5 rounded-full bg-[var(--surface)] border border-[var(--line)] text-[var(--ink-2)] hover:border-[#f15a24] text-xs font-semibold transition cursor-pointer">Location &amp; Map</button>
                        <button type="button" @click="scrollToSection('section-avm')" class="px-3.5 py-1.5 rounded-full bg-[var(--surface)] border border-[var(--line)] text-[var(--ink-2)] hover:border-[#f15a24] text-xs font-semibold transition cursor-pointer">Valuation &amp; Financing</button>
                        @if($property->virtualTour && $property->virtualTour->is_published)
                            <button type="button" @click="scrollToSection('section-tour')" class="px-3.5 py-1.5 rounded-full bg-[#f15a24]/12 text-[#f15a24] text-xs font-bold transition cursor-pointer">
                                360° Virtual Tour
                            </button>
                        @endif
                    </div>

                    <!-- Overview Split: Narrative & Valuation Left + Thumbnail Strip Right (Image UI Blend) -->
                    <section id="section-overview" class="space-y-6">
                        <div class="grid grid-cols-1 xl:grid-cols-12 gap-6 items-start">
                            <div class="xl:col-span-7 space-y-4">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#0e2238] text-white">
                                        {{ $listing->is_negotiable ? __('marketplace.details.price_negotiable') : __('marketplace.details.fixed_price') }}
                                    </span>
                                    @if($listing->price_per_sqm_etb)
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-semibold bg-[var(--accent-soft)] text-[var(--accent)]">
                                            {{ \App\Support\Money\EtbFormatter::format($listing->price_per_sqm_etb) }} / m²
                                        </span>
                                    @endif
                                    <span class="text-xs text-[var(--muted)] font-medium">
                                        ≈ ${{ number_format($approxUsd) }} USD
                                    </span>
                                </div>

                                <h2 class="font-display text-2xl sm:text-3xl font-extrabold text-[var(--ink)] tracking-tight leading-snug">
                                    {{ __('marketplace.details.description_title') }}
                                </h2>

                                <p class="flex flex-wrap items-center gap-2 text-[var(--muted)] text-sm">
                                    <svg class="w-4 h-4 shrink-0 text-[#f15a24]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0z"/><circle cx="12" cy="10" r="3"/></svg>
                                    <span>{{ $property->address_line ?? (($property->subcity?->name_en ?? 'Bole') . ', ' . ($property->city?->name_en ?? 'Addis Ababa')) }}</span>
                                    @if($property->landmark_notes)
                                        <span>&middot; Near {{ $property->landmark_notes }}</span>
                                    @endif
                                </p>

                                <div class="text-sm sm:text-[15px] text-[var(--ink-2)] leading-[1.75] whitespace-pre-line">
                                    {{ $property->description_en }}
                                </div>

                                @if($property->description_am)
                                    <div class="pt-4 border-t border-[var(--line)] font-amharic text-sm text-[var(--ink)] space-y-2">
                                        <h4 class="text-xs font-bold uppercase tracking-wider text-[var(--accent)]">የንብረቱ ዝርዝር መግለጫ (አማርኛ)</h4>
                                        <p class="whitespace-pre-line leading-relaxed">{{ $property->description_am }}</p>
                                    </div>
                                @endif
                            </div>

                            <!-- Right-Side Gallery Thumbnail Strip matching Reference Image Overview Row -->
                            <div class="xl:col-span-5 space-y-3">
                                @if(count($imagesList) > 0)
                                    <div class="grid grid-cols-2 gap-3">
                                        @foreach(array_slice($imagesList, 0, 4) as $idx => $imgItem)
                                            <button
                                                type="button"
                                                @click="{{ ($idx === 3 && count($imagesList) > 4) ? 'openLightbox(3)' : 'setPreview(' . $idx . ')' }}"
                                                :class="previewIndex === {{ $idx }} ? 'ring-2 ring-[#f15a24]' : 'border border-[var(--line)]'"
                                                class="relative aspect-[4/3] rounded-[16px] overflow-hidden bg-[var(--surface-2)] shadow-sm group cursor-pointer"
                                                aria-label="Preview photo {{ $idx + 1 }}"
                                            >
                                                <img src="{{ $imgItem['src'] }}" alt="{{ $imgItem['caption'] }}" class="w-full h-full object-cover transition duration-500 group-hover:scale-105" loading="lazy">
                                                @if($idx === 3 && count($imagesList) > 4)
                                                    <span class="absolute inset-0 grid place-items-center bg-[#091829]/65 backdrop-blur-[2px] text-white font-bold text-xs">
                                                        +{{ count($imagesList) - 4 }} More Photos
                                                    </span>
                                                @endif
                                            </button>
                                        @endforeach
                                    </div>
                                    <button
                                        type="button"
                                        @click="openLightbox(previewIndex)"
                                        class="w-full py-2.5 rounded-full bg-[var(--surface)] border border-[var(--line)] hover:border-[#f15a24] text-xs font-semibold text-[var(--ink)] transition cursor-pointer"
                                    >
                                        Open Fullscreen Gallery ({{ count($imagesList) }} Photos)
                                    </button>
                                @else
                                    <div class="rounded-[20px] bg-[var(--surface)] border border-[var(--line)] p-5 text-center space-y-2.5 shadow-sm">
                                        <div class="w-12 h-12 rounded-2xl bg-[var(--accent-soft)] text-[var(--accent)] mx-auto grid place-items-center text-xl">
                                            🏛️
                                        </div>
                                        <p class="text-sm font-bold text-[var(--ink)]">{{ __('marketplace.details.no_photos') }}</p>
                                        <p class="text-xs text-[var(--muted)] leading-relaxed">
                                            Owner photography gallery will populate here once uploaded and verified.
                                        </p>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- Physical & Architectural Matrix (Inspired by Image's Boxed Floor Spec Cards) -->
                        <div data-haven-immediate="true" class="haven-card p-5 sm:p-6 space-y-4">
                            <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--line)] pb-3">
                                <div>
                                    <span class="text-[10px] font-bold uppercase tracking-wider text-[#f15a24] block">Architectural Specifications</span>
                                    <h3 class="text-base font-bold text-[var(--ink)]">{{ __('marketplace.details.specs_title') }}</h3>
                                </div>
                                <span class="text-[11px] font-mono text-[var(--muted)] px-3 py-1 rounded-full bg-[var(--surface-2)] border border-[var(--line)]">{{ $property->property_code }}</span>
                            </div>

                            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                                <div class="p-3.5 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)]">
                                    <span class="block text-[10px] uppercase tracking-wider text-[var(--muted)]">{{ __('marketplace.details.land_area') }}</span>
                                    <strong class="text-sm text-[var(--ink)] font-extrabold mt-0.5 block">{{ (float) ($property->land_area_sqm ?? 0) }} m²</strong>
                                </div>
                                <div class="p-3.5 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)]">
                                    <span class="block text-[10px] uppercase tracking-wider text-[var(--muted)]">{{ __('marketplace.details.building_area') }}</span>
                                    <strong class="text-sm text-[var(--ink)] font-extrabold mt-0.5 block">{{ (float) ($property->building_area_sqm ?? 0) }} m²</strong>
                                </div>
                                <div class="p-3.5 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)]">
                                    <span class="block text-[10px] uppercase tracking-wider text-[var(--muted)]">{{ __('marketplace.details.condition') }}</span>
                                    <strong class="text-sm text-[var(--ink)] font-bold capitalize mt-0.5 block">{{ str_replace('_', ' ', (string) ($property->condition ?? 'Good')) }}</strong>
                                </div>
                                <div class="p-3.5 rounded-2xl bg-[var(--surface-2)] border border-[var(--line)]">
                                    <span class="block text-[10px] uppercase tracking-wider text-[var(--muted)]">{{ __('marketplace.details.construction') }}</span>
                                    <strong class="text-sm text-[var(--ink)] font-bold capitalize mt-0.5 block">{{ str_replace('_', ' ', (string) ($property->construction_status ?? 'Completed')) }}</strong>
                                </div>
                            </div>
                        </div>

                        <!-- Statutory Proclamation Disclosure -->
                        <div class="p-5 rounded-[20px] bg-[var(--surface-2)] border border-[var(--line)] text-xs leading-relaxed space-y-2">
                            <div class="flex items-center gap-2 text-[var(--ink)] font-bold">
                                <span class="text-[#f15a24]">⚖️</span>
                                <span>{{ __('marketplace.details.proclamation_title') }}</span>
                            </div>
                            <p class="text-[var(--ink-2)] leading-relaxed">{{ __('marketplace.details.proclamation_desc') }}</p>
                            <p class="text-[var(--muted)] text-[11px] leading-relaxed pt-2 border-t border-[var(--line)]">
                                ERE verification is a platform verification process and is not official government certification of land ownership. In accordance with Ethiopian Real Estate Proclamation No. 1357/2024, prospective purchasers and tenants are advised to independently verify all title deeds, site plans, and municipal encumbrances with the competent subcity land registry.
                            </p>
                        </div>

                        <!-- 360° VIRTUAL TOUR -->
                        @if($property->virtualTour && $property->virtualTour->is_published)
                            <div id="section-tour" data-haven-immediate="true" class="haven-card p-5 sm:p-6 space-y-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <span class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#f15a24] block">Interactive Walkthrough</span>
                                        <h2 class="font-display text-lg sm:text-xl font-extrabold text-[var(--ink)]">Immersive 360° Virtual Tour</h2>
                                    </div>
                                    <span class="px-3 py-1 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] text-xs font-bold">Panorama Ready</span>
                                </div>
                                <x-virtual-tour-viewer :tour="$property->virtualTour" />
                            </div>
                        @endif

                        <!-- AUTOMATED MARKET VALUATION (AVM) & LEASE TERMS (Balanced beside Sticky Sidebar) -->
                        <div id="section-avm" class="space-y-6">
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
                                <div data-haven-immediate="true" class="haven-card p-5 sm:p-6 space-y-5" data-testid="property-avm-section">
                                    <div class="flex flex-wrap items-center justify-between gap-3 pb-4 border-b border-[var(--line)]">
                                        <div>
                                            <span class="text-xs font-bold uppercase tracking-wider text-[#f15a24]">Algorithmic Market Valuation (AVM)</span>
                                            <h2 class="font-display text-lg sm:text-xl font-extrabold text-[var(--ink)] mt-0.5">Automated Valuation Estimate</h2>
                                        </div>
                                        <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold font-mono {{ $avmResult['confidence_score'] >= 80 ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-amber-500/15 text-amber-500' }}" data-testid="pill-detail-confidence">
                                            Confidence: {{ $avmResult['confidence_score'] }}%
                                        </span>
                                    </div>

                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                                        <div class="bg-[var(--surface-2)] rounded-2xl p-3.5 border border-[var(--line)] text-center">
                                            <span class="text-[10px] font-bold text-[var(--muted)] uppercase tracking-wider block">Estimated Low</span>
                                            <span class="text-sm font-extrabold font-mono text-[var(--ink)] mt-1 block" data-testid="stat-detail-low">
                                                ETB {{ number_format($avmResult['estimated_low_etb'], 2) }}
                                            </span>
                                        </div>
                                        <div class="bg-[#0e2238] text-white rounded-2xl p-3.5 border border-[#0e2238] text-center shadow-md">
                                            <span class="text-[10px] font-bold text-[#ff8e66] uppercase tracking-wider block">Indicative Midpoint</span>
                                            <span class="text-sm sm:text-base font-black font-mono text-white mt-1 block" data-testid="stat-detail-mid">
                                                ETB {{ number_format($avmResult['estimated_mid_etb'], 2) }}
                                            </span>
                                        </div>
                                        <div class="bg-[var(--surface-2)] rounded-2xl p-3.5 border border-[var(--line)] text-center">
                                            <span class="text-[10px] font-bold text-[var(--muted)] uppercase tracking-wider block">Estimated High</span>
                                            <span class="text-sm font-extrabold font-mono text-[var(--ink)] mt-1 block" data-testid="stat-detail-high">
                                                ETB {{ number_format($avmResult['estimated_high_etb'], 2) }}
                                            </span>
                                        </div>
                                    </div>

                                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs border-y border-[var(--line)] py-3 text-[var(--muted)]">
                                        <div>
                                            <span class="text-[10px] uppercase tracking-wider block">Effective Area</span>
                                            <strong class="text-[var(--ink)] font-mono">{{ $avmResult['effective_area_sqm'] }} m²</strong>
                                        </div>
                                        <div>
                                            <span class="text-[10px] uppercase tracking-wider block">Adjusted Rate</span>
                                            <strong class="text-[var(--ink)] font-mono">ETB {{ number_format($avmResult['adjusted_price_per_sqm_etb'], 2) }}/m²</strong>
                                        </div>
                                        <div>
                                            <span class="text-[10px] uppercase tracking-wider block">Comparables</span>
                                            <strong class="text-[var(--ink)]">{{ $avmResult['comparables_count'] }} listings</strong>
                                        </div>
                                        <div>
                                            <span class="text-[10px] uppercase tracking-wider block">Valuation Date</span>
                                            <strong class="text-[var(--ink)]">{{ date('Y-m-d') }}</strong>
                                        </div>
                                    </div>

                                    <div class="bg-[var(--surface-2)] rounded-2xl p-4 border border-[var(--line)] text-xs text-[var(--ink)] leading-relaxed" data-testid="detail-avm-disclaimer">
                                        <div class="flex items-start gap-3">
                                            <span class="text-[#f15a24] text-lg">⚖️</span>
                                            <div class="space-y-2">
                                                <span class="font-bold text-[var(--ink)] block">Mandatory Notice — Ethiopian Real Estate Proclamation No. 1357/2024:</span>
                                                <p class="text-[var(--muted)] leading-relaxed">{{ $avmResult['statutory_disclaimer_notice'] }}</p>
                                                <div class="pt-1 flex flex-wrap items-center gap-4">
                                                    <a href="{{ route('agents.index') }}" class="font-bold text-[#f15a24] underline hover:opacity-80" data-testid="link-commission-valuer">
                                                        Commission a Licensed Real Estate Valuer →
                                                    </a>
                                                    <a href="{{ route('calculators.mortgage', ['price' => $listing->price_etb]) }}" class="font-semibold text-[var(--ink)] underline hover:text-[#f15a24]">
                                                        Full Mortgage Calculator
                                                    </a>
                                                    <a href="{{ route('calculators.investment-yield', ['price' => $listing->price_etb]) }}" class="font-semibold text-[var(--ink)] underline hover:text-[#f15a24]">
                                                        Model Rental Yield &amp; NOI
                                                    </a>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            @endif

                            @if(! $isBuy && $normalizedMode !== 'NEW')
                                <div data-haven-immediate="true" class="haven-card p-5 sm:p-6 space-y-4">
                                    <h3 class="text-base font-bold text-[var(--ink)]">Standard Lease Terms &amp; Conditions</h3>
                                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 text-xs">
                                        <div class="p-3.5 bg-[var(--surface-2)] rounded-2xl border border-[var(--line)] space-y-1">
                                            <span class="text-[var(--muted)] text-[10px] uppercase tracking-wider">Security Deposit</span>
                                            <strong class="text-sm text-[var(--ink)] block">3 Months Rent</strong>
                                            <p class="text-[11px] text-[var(--muted)]">Refundable upon lease termination and inspection clearance.</p>
                                        </div>
                                        <div class="p-3.5 bg-[var(--surface-2)] rounded-2xl border border-[var(--line)] space-y-1">
                                            <span class="text-[var(--muted)] text-[10px] uppercase tracking-wider">Advance Payment</span>
                                            <strong class="text-sm text-[var(--ink)] block">6 Months Standard</strong>
                                            <p class="text-[11px] text-[var(--muted)]">Payable semi-annually per customary Addis Ababa rental standard.</p>
                                        </div>
                                        <div class="p-3.5 bg-[var(--surface-2)] rounded-2xl border border-[var(--line)] space-y-1">
                                            <span class="text-[var(--muted)] text-[10px] uppercase tracking-wider">Minimum Tenancy</span>
                                            <strong class="text-sm text-[var(--ink)] block">12 Months (1 Year)</strong>
                                            <p class="text-[11px] text-[var(--muted)]">Renewable subject to mutual notice 60 days prior to expiry.</p>
                                        </div>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </section>
                </div>

                <!-- RIGHT STICKY SIDEBAR (380px Acquisition & Financing Hub — Full Functionality Retained) -->
                <aside class="haven-sidebar" id="listing-actions">
                    <!-- CARD 1: VERIFIED REPRESENTATIVE / AGENT -->
                    <div class="haven-side-card space-y-5">
                        <div class="flex items-center gap-3">
                            <span class="w-14 h-14 rounded-full grid place-items-center shrink-0 text-white font-display font-extrabold text-base" style="background:linear-gradient(145deg,#0e2238,#f15a24)">
                                {{ strtoupper(substr($property->owner->name ?? 'EP', 0, 2)) }}
                            </span>
                            <div class="min-w-0 flex-1">
                                <b class="block text-sm font-bold text-[var(--ink)] truncate">{{ $property->owner->name ?? 'Property Representative' }}</b>
                                <span class="text-xs text-[var(--muted)] block truncate">{{ __('marketplace.details.seller_title') }}</span>
                                <div class="flex items-center gap-2 font-semibold text-[var(--ink-2)] mt-1">
                                    <svg class="w-3 h-3 fill-[#f0b429]" viewBox="0 0 24 24"><path d="m12 2 3 6.6 7 .9-5.2 4.9 1.4 7-6.2-3.5L5.8 21.4l1.4-7L2 9.5l7-.9L12 2z"/></svg>
                                    <span class="text-[11px]">4.9 ★</span>
                                    <span class="text-[11px] text-[var(--muted)]">· <span class="text-[var(--ink-2)]">128 reviews</span></span>
                                </div>
                                <div class="flex items-center gap-1 text-xs font-semibold text-[var(--ink-2)] mt-1">
                                    <svg class="w-3 h-3 fill-[#f15a24]" viewBox="0 0 24 24"><path d="m12 2 3 6.6 7 .9-5.2 4.9 1.4 7-6.2-3.5L5.8 21.4l1.4-7L2 9.5l7-.9L12 2z"/></svg>
                                    <span class="text-[11px]">Level {{ (int) ($property->verification_level ?? 1) }} Verified</span>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-2 gap-2">
                            <template x-if="!revealedPhone">
                                <button
                                    type="button"
                                    @click="revealPhone()"
                                    :disabled="revealing"
                                    class="btn btn-primary small w-full"
                                >
                                    <span x-text="revealing ? 'Checking...' : 'Reveal Phone'"></span>
                                </button>
                            </template>

                            <template x-if="revealedPhone">
                                <a :href="'tel:' + revealedPhone" class="btn btn-primary small w-full" x-text="'Call ' + revealedPhone"></a>
                            </template>

                            @if($isListingOwner)
                                <a href="{{ route('dashboard', ['tab' => 'listings']) }}" class="btn ghost small w-full">
                                    Manage
                                </a>
                            @else
                                <button type="button" @click="inquiryModalOpen = true" class="btn ghost small w-full">
                                    Direct Platform Inquiry
                                </button>
                            @endif
                        </div>

                        <template x-if="privacyNotice">
                            <div class="p-2.5 rounded-xl bg-amber-500/10 border border-amber-500/30 text-amber-600 text-[11px]" x-text="privacyNotice"></div>
                        </template>
                    </div>

                    <!-- CARD 2: ACQUISITION / LEASE / RENTAL WORKFLOW & VIEWING TOUR -->
                    <div class="haven-side-card space-y-4">
                        @if($isListingOwner)
                            <div class="rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] p-4 space-y-2.5">
                                <p class="text-xs font-bold text-[var(--ink)]">You own this listing</p>
                                <p class="text-[11px] text-[var(--muted)] leading-relaxed">
                                    Manage pricing, negotiation requests, and contracts from your seller workspace.
                                </p>
                                <a href="{{ route('dashboard', ['tab' => 'listings']) }}" class="btn btn-primary small w-full">
                                    Manage in Seller Dashboard &rarr;
                                </a>
                            </div>
                        @else
                            @if(! $invAvailable && ! ($availability['is_viewer_hold_owner'] ?? false))
                                <div id="property-availability-alert" class="rounded-2xl border p-4 space-y-1 {{ $isOccupiedUnavailable ? 'border-amber-500/30 bg-amber-500/10' : 'border-[var(--line)] bg-[var(--surface-2)]' }}">
                                    <div class="text-xs font-bold uppercase tracking-wider text-[var(--ink)]">
                                        {{ $availability['public_badge'] ?? 'Currently Unavailable' }}
                                    </div>
                                    <p class="text-xs text-[var(--muted)] leading-relaxed">{{ $availability['public_message'] }}</p>
                                </div>
                            @endif

                            @if($existingOffer)
                                <div class="rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/25 p-4 space-y-2.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <span class="text-[11px] font-bold uppercase tracking-wider text-[var(--accent)]">
                                            {{ ($invStatus === 'sold' && ($availability['is_viewer_hold_owner'] ?? false)) ? 'Sold to You · Purchase Completed' : ($existingOffer->status === 'accepted' ? 'Purchase Offer Accepted' : 'Active Purchase Offer') }}
                                        </span>
                                        <span class="font-mono text-[10px] font-semibold px-2 py-0.5 rounded-full bg-[var(--surface)] text-[var(--ink)] border border-[var(--line)]">
                                            {{ $existingOffer->offer_code }}
                                        </span>
                                    </div>
                                    <p class="text-xs text-[var(--ink)] font-bold">
                                        ETB {{ number_format((float) $existingOffer->latest_amount_etb, 2) }}
                                        <span class="font-normal text-[var(--muted)]">&middot; {{ ucfirst((string) $existingOffer->status) }}</span>
                                    </p>
                                    @if($existingOffer->status === 'accepted')
                                        <a href="{{ route('buyer.contracts.show', $existingOffer->offer_code) }}" class="btn btn-primary small w-full">
                                            Open Sales Contract &amp; Seller ID &rarr;
                                        </a>
                                        @if(! $existingOffer->isFullyPaid() && ! ($isExclusiveUnavailable && ! ($availability['is_viewer_hold_owner'] ?? false)))
                                            <a href="{{ route('payments.checkout', ['payable_type' => \App\Domains\Offer\Models\PropertyOffer::class, 'payable_id' => $existingOffer->id]) }}" class="btn btn-soft small w-full">
                                                Pay &amp; Settle Purchase &rarr;
                                            </a>
                                        @endif
                                    @else
                                        <a href="{{ route('dashboard', ['tab' => 'purchases']) }}" class="btn btn-primary small w-full">
                                            View Offer &amp; Negotiation &rarr;
                                        </a>
                                    @endif
                                </div>
                            @endif

                            @if($isExclusiveUnavailable && ! ($existingOffer && ($availability['is_viewer_hold_owner'] ?? false)))
                                <div class="rounded-full bg-[var(--surface-2)] border border-[var(--line)] text-[var(--muted)] py-3 px-4 text-xs font-semibold text-center cursor-not-allowed">
                                    {{ $availability['public_badge'] ?? 'Acquisitions Temporarily Locked' }}
                                </div>
                            @elseif($isBuy && ! $existingOffer)
                                <div class="space-y-2.5">
                                    <button
                                        type="button"
                                        @click="offerIntent = 'apply'; offerAmount = {{ (float) $listing->price_etb }}; offerModalOpen = true"
                                        class="viva-btn-orange w-full rounded-full text-xs font-bold cursor-pointer"
                                    >
                                        <span>
                                            @if(! $listing->is_negotiable)
                                                {{ $isLand ? 'Buy Land at Asking Price' : 'Buy at Asking Price' }}
                                            @else
                                                {{ $isLand ? 'Apply to Buy Land' : 'Apply to Buy Property' }}
                                            @endif
                                        </span>
                                    </button>
                                    <button
                                        type="button"
                                        @click="offerIntent = 'offer'; offerAmount = {{ (float) $listing->price_etb }}; offerModalOpen = true"
                                        class="btn btn-soft w-full text-xs"
                                    >
                                        Submit Formal Offer
                                    </button>
                                </div>
                            @elseif($isLease && ! $existingOffer)
                                <div class="space-y-2.5">
                                    <button type="button" @click="offerIntent = 'offer'; offerAmount = {{ (float) $listing->price_etb }}; offerModalOpen = true" class="viva-btn-orange w-full rounded-full text-xs font-bold cursor-pointer">
                                        Propose Lease Terms / Offer
                                    </button>
                                    <a href="{{ route('rental-applications.create', ['property_id' => $property->id, 'listing_id' => $listing->id]) }}" class="btn btn-soft w-full text-xs">
                                        Apply for Commercial Lease
                                    </a>
                                </div>
                            @elseif($isRent)
                                <a href="{{ route('rental-applications.create', ['property_id' => $property->id, 'listing_id' => $listing->id]) }}" class="viva-btn-orange w-full rounded-full text-xs font-bold">
                                    {{ $isOccupiedUnavailable ? 'Apply for Future Dates' : 'Apply to Rent' }} &rarr;
                                </a>
                            @elseif($isStay)
                                <a href="{{ route('stays.index', ['q' => $property->subcity?->name_en ?? $property->city?->name_en]) }}" class="viva-btn-orange w-full rounded-full text-xs font-bold">
                                    Check Stay Availability &rarr;
                                </a>
                            @endif
                        @endif

                        <!-- Integrated Schedule Viewing / Book a Tour Component -->
                        <x-viewing-card :property="$property" :listing="$listing" :agent="$property->owner" />

                        <!-- Compare, Price Alert & Report Triggers -->
                        <div class="grid grid-cols-2 gap-2 pt-2">
                            <a href="{{ route('marketplace.compare', ['ids' => [$property->id]]) }}" class="btn ghost small text-xs">
                                ⚖️ Compare
                            </a>
                            <button type="button" @click="priceAlertModalOpen = true" class="btn ghost small text-xs">
                                🔔 Price Alert
                            </button>
                        </div>

                        <div class="pt-3 border-t border-[var(--line)] text-xs text-[var(--muted)] space-y-1">
                            <div class="font-semibold text-[var(--ink)] flex items-center gap-1.5">
                                <span>🔒</span>
                                <span>{{ __('marketplace.details.vault_title') }}</span>
                            </div>
                            <p class="text-[11px] leading-relaxed">{{ __('marketplace.details.vault_desc') }}</p>
                        </div>

                        <div class="pt-2 text-center">
                            <button type="button" @click="reportModalOpen = true" class="text-xs text-[var(--muted)] hover:text-rose-500 underline transition cursor-pointer">
                                Report this Listing
                            </button>
                        </div>
                    </div>

                    <!-- CARD 3: MORTGAGE ESTIMATE -->
                    <div class="haven-side-card space-y-0">
                        <x-mortgage-calculator :price="$listing->price_etb" currency="ETB" />
                    </div>
                </aside>
            </div>
        </div>

        <!-- BAND 3: COOL SLATE INFRASTRUCTURE & AMENITIES MATRIX (From Reference Image Section 2) -->
        <section id="section-amenities" class="viva-band-slate py-14 sm:py-16 border-y border-[var(--line)]">
            <div class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 space-y-10">
                <div class="text-center max-w-2xl mx-auto space-y-2">
                    <span class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#f15a24]">Amenities &amp; Infrastructure</span>
                    <h2 class="font-display text-2xl sm:text-3xl font-extrabold text-[var(--ink)] tracking-tight">
                        {{ __('Amenities & Utilities') }}
                    </h2>
                    <p class="text-sm text-[var(--muted)]">
                        {{ __('marketplace.details.utilities_title') }} and verified on-site building systems.
                    </p>
                </div>

                <!-- 6 Numbered White Elevation Cards Matching Reference Image Grid -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                    @foreach($utilityCards as $uCard)
                        <div class="relative overflow-hidden rounded-[22px] bg-[var(--surface)] border border-[var(--line)] p-6 shadow-sm hover:shadow-md transition flex items-center justify-between gap-4">
                            <span aria-hidden="true" class="pointer-events-none select-none font-display text-5xl font-black text-[var(--ink)]/5 leading-none tracking-tighter shrink-0">
                                {{ $uCard['num'] }}
                            </span>
                            <div class="min-w-0 flex-1 space-y-1">
                                <span class="block text-[10px] font-bold uppercase tracking-wider {{ $uCard['active'] ? 'text-[#f15a24]' : 'text-[var(--muted)]' }}">
                                    {{ $uCard['value'] }}
                                </span>
                                <h3 class="text-base font-bold text-[var(--ink)] truncate">{{ $uCard['label'] }}</h3>
                                <p class="text-xs text-[var(--muted)] leading-relaxed">{{ $uCard['desc'] }}</p>
                            </div>
                            <span class="w-12 h-12 rounded-2xl shrink-0 grid place-items-center {{ $uCard['active'] ? 'bg-[#f15a24]/12 text-[#f15a24]' : 'bg-[var(--surface-2)] text-[var(--muted)]' }} border border-[var(--line)]">
                                <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="{{ $uCard['icon'] }}" />
                                </svg>
                            </span>
                        </div>
                    @endforeach
                </div>

                @if($property->amenities && $property->amenities->count() > 0)
                    <div class="rounded-[24px] bg-[var(--surface)] border border-[var(--line)] p-6 sm:p-7 space-y-4 shadow-sm">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--line)] pb-3">
                            <h3 class="text-lg font-bold text-[var(--ink)]">What's Included</h3>
                            <span class="text-xs font-mono text-[var(--accent)] font-semibold">{{ $property->amenities->count() }} Verified Features</span>
                        </div>
                        <x-amenity-grid :amenities="$property->amenities" />
                    </div>
                @endif
            </div>
        </section>

        <!-- BAND 4: FULL-BLEED ARCHITECTURAL SHOWCASE STRIP + TERRACOTTA MARQUEE BAR (From Reference Image) -->
        <section class="relative overflow-hidden">
            <div class="relative h-56 sm:h-72 bg-[#0e2238] flex items-center justify-center overflow-hidden">
                <img
                    src="{{ count($imagesList) > 1 ? $imagesList[1]['src'] : $bannerImgUrl }}"
                    alt="{{ $property->title_en }}"
                    class="viva-hero-bg-img absolute inset-0 w-full h-full object-cover opacity-50"
                    loading="lazy"
                >
                <div class="absolute inset-0 bg-gradient-to-t from-[#091829]/85 via-[#0e2238]/55 to-[#091829]/70"></div>
                <div class="relative z-10 max-w-2xl mx-4 text-center px-6 py-5 rounded-[24px] bg-[#0e2238]/80 backdrop-blur-md border border-white/15 text-white shadow-2xl space-y-2.5">
                    <span class="text-[10px] font-bold uppercase tracking-[0.2em] text-[#ff8e66] block">{{ $cmaBrandTitle }} Verified Listing</span>
                    <h3 class="font-display text-xl sm:text-2xl font-extrabold leading-tight">
                        {{ $property->title_en }}
                    </h3>
                    <div class="flex flex-wrap items-center justify-center gap-3 pt-1">
                        @if(count($imagesList) > 0)
                            <button type="button" @click="openLightbox(0)" class="viva-btn-orange px-5 py-2 rounded-full text-xs font-bold cursor-pointer">
                                Explore Full Gallery ({{ count($imagesList) }})
                            </button>
                        @endif
                        @if($property->virtualTour && $property->virtualTour->is_published)
                            <button type="button" @click="scrollToSection('section-tour')" class="px-5 py-2 rounded-full bg-white/15 hover:bg-white/25 text-white text-xs font-semibold border border-white/20 transition cursor-pointer">
                                Launch 360° Virtual Tour
                            </button>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Vibrant Terracotta Marquee Ribbon -->
            <div class="viva-marquee-wrap py-3 text-xs sm:text-sm font-bold tracking-wide border-y border-white/15">
                <div class="viva-marquee-track flex items-center gap-8 whitespace-nowrap">
                    <span>✦ 100% ETB Escrow &amp; Proclamation No. 1357/2024 Compliance</span>
                    <span>✦ Verified Property Code: {{ $property->property_code }}</span>
                    <span>✦ PostGIS Neighborhood Location &amp; Automated Valuation</span>
                    <span>✦ Ethiopian &amp; Gregorian Dual Calendar Viewings</span>
                    <span>✦ Direct Owner &amp; Certified Broker Negotiation</span>
                    <span>✦ 100% ETB Escrow &amp; Proclamation No. 1357/2024 Compliance</span>
                    <span>✦ Verified Property Code: {{ $property->property_code }}</span>
                    <span>✦ PostGIS Neighborhood Location &amp; Automated Valuation</span>
                </div>
            </div>
        </section>

        <!-- BAND 5: NEIGHBORHOOD LOCATION MAP + EDITORIAL COLLAGE + QUICK INQUIRY & SIMILAR HOMES -->
        <section class="w-full px-4 sm:px-6 lg:px-8 xl:px-10 py-14 space-y-12">
            <!-- Neighborhood Location & Interactive Map -->
            <div id="section-location" class="grid grid-cols-1 {{ count($imagesList) >= 2 ? 'lg:grid-cols-12' : '' }} gap-8 items-center">
                <div class="{{ count($imagesList) >= 2 ? 'lg:col-span-7' : '' }} space-y-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#f15a24]">Spatial Intelligence</span>
                            <h2 class="font-display text-2xl font-extrabold text-[var(--ink)] tracking-tight">Neighborhood &amp; Interactive Map</h2>
                            <p class="text-sm text-[var(--muted)] mt-0.5">
                                {{ $property->address_line ?? (($property->subcity?->name_en ?? 'Bole') . ', ' . ($property->city?->name_en ?? 'Addis Ababa')) }}
                            </p>
                        </div>
                        <span class="px-3.5 py-1.5 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] text-xs font-mono font-semibold">
                            {{ number_format((float) ($property->latitude ?: 9.0192), 4) }}° N, {{ number_format((float) ($property->longitude ?: 38.7525), 4) }}° E
                        </span>
                    </div>

                    <div
                        x-data="{
                            mapInitialized: false,
                            init() {
                                if (this.mapInitialized) return;
                                const mount = () => {
                                    if (this.mapInitialized || !window.L || !window.EreMapLayers || !this.$refs.mapContainer) return false;
                                    const lat = {{ (float) ($property->latitude ?: 9.0192) }};
                                    const lng = {{ (float) ($property->longitude ?: 38.7525) }};
                                    const map = window.L.map(this.$refs.mapContainer, window.EreMapLayers.createMapConfig({
                                        center: [lat, lng],
                                        zoom: 15,
                                    }));

                                    window.L.control.zoom({ position: 'bottomright' }).addTo(map);
                                    window.EreMapLayers.attachBaseLayerControl(window.L, map, {
                                        position: 'topright',
                                        initialMode: 'roadmap',
                                    });
                                    window.EreMapLayers.observeMapResize(this.$refs.mapContainer, map);
                                    window.EreMapLayers.installTrackpadZoom(map, this.$refs.mapContainer, { mode: 'pinch_only' });

                                    const safeSubcity = window.EreMapLayers.escapeMapHtml({{ Js::from($property->subcity?->name_en ?? 'Property') }});
                                    const customIcon = window.L.divIcon({
                                        className: 'custom-apple-pin',
                                        html: '<div class=\'ere-pin-center\'><div style=\'background:#0e2238;color:#fff;\' class=\'border-2 border-white rounded-full px-3.5 py-1.5 font-bold text-[11px] shadow-lg whitespace-nowrap inline-flex items-center gap-1\'><span>📍</span><span>' + safeSubcity + '</span></div></div>',
                                        iconSize: [0, 0],
                                        iconAnchor: [0, 0]
                                    });

                                    window.L.marker([lat, lng], { icon: customIcon }).addTo(map);
                                    this.mapInitialized = true;
                                    return true;
                                };

                                if (!mount()) {
                                    let attempts = 0;
                                    const timer = setInterval(() => {
                                        attempts += 1;
                                        if (mount() || attempts > 60) {
                                            clearInterval(timer);
                                        }
                                    }, 50);
                                }
                            }
                        }"
                        class="relative w-full h-80 sm:h-96 rounded-[24px] overflow-hidden border border-[var(--line)] shadow-lg"
                    >
                        <div x-ref="mapContainer" class="w-full h-full z-0"></div>
                    </div>

                    @if($property->landmark_notes)
                        <div class="p-4 rounded-[16px] bg-[var(--surface)] border border-[var(--line)] text-xs text-[var(--ink)] flex items-center gap-2.5 shadow-xs">
                            <span class="text-[#f15a24]">📌</span>
                            <span><strong>Landmarks &amp; Access:</strong> {{ $property->landmark_notes }}</span>
                        </div>
                    @endif
                </div>

                @if(count($imagesList) >= 2)
                    <!-- Stacked Editorial Visual Collage inspired by Reference Image's Exhibition Collage -->
                    <div class="lg:col-span-5 space-y-5">
                        <div class="viva-collage mt-6">
                            <div class="viva-collage-main aspect-[4/3] cursor-pointer" @click="openLightbox(0)">
                                <img src="{{ $imagesList[0]['src'] }}" alt="{{ $imagesList[0]['caption'] }}" class="w-full h-full object-cover" loading="lazy">
                            </div>
                            <div class="viva-collage-inset aspect-[4/3] cursor-pointer" @click="openLightbox(1)">
                                <img src="{{ $imagesList[1]['src'] }}" alt="{{ $imagesList[1]['caption'] }}" class="w-full h-full object-cover" loading="lazy">
                            </div>
                        </div>
                        <div class="rounded-[20px] bg-[var(--surface)] border border-[var(--line)] p-5 space-y-2 shadow-sm">
                            <span class="text-[10px] font-bold uppercase tracking-wider text-[#f15a24]">Visual Highlights</span>
                            <h3 class="font-display text-lg font-extrabold text-[var(--ink)]">Architectural &amp; Spatial Showcase</h3>
                            <p class="text-xs text-[var(--muted)] leading-relaxed">
                                Inspect full-resolution interior and exterior frames or switch seamlessly between Roadmap and Satellite imagery above.
                            </p>
                            <button type="button" @click="openLightbox(0)" class="viva-btn-orange px-5 py-2 rounded-full text-xs font-bold mt-1 cursor-pointer">
                                View All Photos &rarr;
                            </button>
                        </div>
                    </div>
                @endif
            </div>

            <!-- BOTTOM INQUIRY PROMPT CARD (Matching Reference Image Bottom Form Box without breaking strict-mode modal selectors) -->
            @if(! $isListingOwner)
                <div class="rounded-[24px] bg-[var(--surface)] border border-[var(--line)] shadow-lg p-6 sm:p-8 space-y-5">
                    <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[var(--line)] pb-4">
                        <div>
                            <span class="text-[11px] font-bold uppercase tracking-[0.18em] text-[#f15a24]">Have a Question?</span>
                            <h2 class="font-display text-xl sm:text-2xl font-extrabold text-[var(--ink)] mt-0.5">
                                Message {{ $property->owner->name ?? 'the Property Representative' }}
                            </h2>
                            <p class="text-xs text-[var(--muted)] mt-1">
                                Ask about title deeds, utility meters, inspection hours, or custom payment terms for {{ $property->property_code }}.
                            </p>
                        </div>
                        <span class="px-3.5 py-1.5 rounded-full bg-[var(--accent-soft)] text-[var(--accent)] text-xs font-bold">
                            Avg. response &lt; 2 hours
                        </span>
                    </div>

                    <div class="flex flex-wrap gap-2">
                        <button type="button" @click="quickInquiryNote = 'Selam! Is this property available for an in-person inspection this week?'" class="px-3 py-1.5 rounded-full bg-[var(--surface-2)] border border-[var(--line)] hover:border-[#f15a24] text-xs font-medium text-[var(--ink-2)] transition cursor-pointer">
                            Is this available for viewing this week?
                        </button>
                        <button type="button" @click="quickInquiryNote = 'Could you share the current title deed verification and municipal clearance details?'" class="px-3 py-1.5 rounded-full bg-[var(--surface-2)] border border-[var(--line)] hover:border-[#f15a24] text-xs font-medium text-[var(--ink-2)] transition cursor-pointer">
                            Ask about title deed status
                        </button>
                        <button type="button" @click="quickInquiryNote = 'Can we discuss the closing payment schedule and negotiability for this property?'" class="px-3 py-1.5 rounded-full bg-[var(--surface-2)] border border-[var(--line)] hover:border-[#f15a24] text-xs font-medium text-[var(--ink-2)] transition cursor-pointer">
                            Discuss payment terms
                        </button>
                    </div>

                    <div class="space-y-3">
                        <textarea
                            x-model="quickInquiryNote"
                            rows="3"
                            placeholder="Write your question for the representative..."
                            class="w-full haven-textarea text-xs sm:text-sm"
                        ></textarea>
                        <div class="flex flex-wrap items-center justify-end gap-3">
                            <button
                                type="button"
                                @click="openInquiryWithDraft()"
                                class="viva-btn-orange px-6 py-2.5 rounded-full text-xs font-bold cursor-pointer"
                            >
                                Ask Representative &rarr;
                            </button>
                        </div>
                    </div>
                </div>
            @endif

            <!-- SIMILAR HOMES NEARBY -->
            @if($similarListings->isNotEmpty())
                <section class="pt-10 border-t border-[var(--line)] space-y-6">
                    <div class="section-head mb-4">
                        <div>
                            <span class="sec-tag">You might also like</span>
                            <h2>Similar homes nearby</h2>
                            <p>Verified properties in {{ $property->subcity?->name_en ?? 'Addis Ababa' }} matching your criteria.</p>
                        </div>
                        <a href="{{ url('/search') }}" class="link-arrow">
                            <span>Browse all</span>
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M5 12h14M13 6l6 6-6 6"/></svg>
                        </a>
                    </div>

                    <div class="property-grid">
                        @foreach($similarListings as $simListing)
                            <x-property-card :listing="$simListing" />
                        @endforeach
                    </div>
                </section>
            @endif
        </section>

        <!-- MODALS (OFFER, INQUIRY, PRICE ALERT, REPORT) -->
        @if(! $isListingOwner && ! $existingOffer && ($isBuy || $isLease) && ! $isExclusiveUnavailable)
            <div
                x-show="offerModalOpen"
                x-cloak
                @keydown.escape.window="offerModalOpen = false"
                class="fixed inset-0 z-50 overflow-y-auto bg-black/55 backdrop-blur-xs flex items-center justify-center p-4"
            >
                <div @click.away="offerModalOpen = false" data-haven-immediate="true" class="haven-card max-w-lg w-full p-6 text-left shadow-2xl space-y-4 haven-modal-in">
                    <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                        <div>
                            <h3 class="text-base font-bold text-[var(--ink)] flex items-center gap-1.5">
                                <span>🤝</span>
                                <span>
                                    @if($isLease)
                                        Submit Commercial Lease Proposal
                                    @else
                                        <span x-text="offerIntent === 'apply' ? {{ \Illuminate\Support\Js::from($isLand ? ($listing->is_negotiable ? 'Apply to Buy Land Plot' : 'Buy Land at Asking Price') : ($listing->is_negotiable ? 'Apply to Buy Property' : 'Buy at Asking Price')) }} : {{ \Illuminate\Support\Js::from($isLand ? 'Submit Formal Land Purchase Offer' : 'Submit Formal Purchase Offer') }}">
                                            Submit Formal Purchase Offer
                                        </span>
                                    @endif
                                </span>
                            </h3>
                            <p class="text-xs text-[var(--muted)] mt-0.5">Asking Price: {{ \App\Support\Money\EtbFormatter::format($listing->price_etb) }}</p>
                        </div>
                        <button type="button" @click="offerModalOpen = false" class="text-[var(--muted)] hover:text-[var(--ink)] text-base cursor-pointer">✕</button>
                    </div>

                    @auth
                        @if($isBuy)
                            <div class="inline-flex rounded-full bg-[var(--surface-2)] p-1 border border-[var(--line)] text-[11px] font-semibold">
                                <button type="button" @click="offerIntent = 'apply'; offerAmount = {{ (float) $listing->price_etb }}" :class="offerIntent === 'apply' ? 'bg-[var(--surface)] text-[var(--accent)] shadow-xs' : 'text-[var(--muted)] hover:text-[var(--ink)]'" class="px-3 py-1 rounded-full transition cursor-pointer">
                                    {{ $isLand ? 'Apply / Asking Price' : 'Apply at Asking Price' }}
                                </button>
                                <button type="button" @click="offerIntent = 'offer'" :class="offerIntent === 'offer' ? 'bg-[var(--surface)] text-[var(--ink)] shadow-xs' : 'text-[var(--muted)] hover:text-[var(--ink)]'" class="px-3 py-1 rounded-full transition cursor-pointer">
                                    Custom Offer
                                </button>
                            </div>
                        @endif

                        <form
                            method="POST"
                            action="{{ route('listings.offers.store', $listing) }}"
                            class="space-y-4 text-xs"
                            @submit="if (offerIntent === 'apply' && $refs.offerMsg && !$refs.offerMsg.value.trim()) { $refs.offerMsg.value = 'Formal purchase application submitted at listed asking price (ETB ' + Number(offerAmount).toLocaleString() + ').'; }"
                        >
                            @csrf
                            <div>
                                <label for="offered_amount_etb" class="block font-semibold text-[var(--ink)] mb-1">
                                    <span x-text="offerIntent === 'apply' ? 'Purchase Application Price (ETB)' : 'Proposed Offer Amount (ETB)'">Proposed Offer Amount (ETB)</span>
                                </label>
                                <input
                                    id="offered_amount_etb"
                                    type="number"
                                    name="offered_amount_etb"
                                    x-model="offerAmount"
                                    step="0.01"
                                    min="1"
                                    required
                                    :readonly="offerIntent === 'apply' && ! {{ $listing->is_negotiable ? 'true' : 'false' }}"
                                    class="w-full haven-input text-sm font-mono font-semibold"
                                >
                            </div>

                            <div>
                                <label for="offer_message" class="block font-semibold text-[var(--ink)] mb-1">
                                    <span x-text="offerIntent === 'apply' ? 'Purchase &amp; Closing Notes (Optional)' : 'Offer Conditions / Financing Notes'">Offer Conditions / Financing Notes</span>
                                </label>
                                <textarea
                                    id="offer_message"
                                    x-ref="offerMsg"
                                    name="message"
                                    rows="3"
                                    maxlength="2000"
                                    placeholder="Specify proposed closing schedule, advance terms, or inspection contingencies..."
                                    class="w-full haven-textarea text-xs"
                                ></textarea>
                            </div>

                            <div class="p-3 rounded-xl bg-[var(--surface-2)] border border-[var(--line)] text-[11px] text-[var(--muted)]">
                                Requires verified Ethiopian phone &amp; National ID / Fayda verification before submission.
                            </div>

                            <div class="flex items-center justify-end gap-2 pt-2">
                                <button type="button" @click="offerModalOpen = false" class="btn ghost small">Cancel</button>
                                <button type="submit" class="btn btn-primary small">
                                    <span x-text="offerIntent === 'apply' ? 'Submit Purchase Application' : 'Submit Binding Offer'">Submit Binding Offer</span>
                                </button>
                            </div>
                        </form>
                    @else
                        <div class="text-center py-6 space-y-3">
                            <p class="text-sm text-[var(--muted)]">Please sign in with your verified account to apply to buy or submit a formal offer.</p>
                            <a href="{{ route('login') }}" class="btn btn-primary small">Sign In to Apply / Submit Offer</a>
                        </div>
                    @endauth
                </div>
            </div>
        @endif

        <!-- Inquiry Interactive Modal -->
        <div x-show="inquiryModalOpen" x-cloak @keydown.escape.window="inquiryModalOpen = false" class="fixed inset-0 z-50 overflow-y-auto bg-black/55 backdrop-blur-xs flex items-center justify-center p-4">
            <div id="inquiry-modal-form" @click.away="inquiryModalOpen = false" data-haven-immediate="true" class="haven-card max-w-lg w-full p-6 text-left shadow-2xl space-y-4 haven-modal-in">
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <div>
                        <h3 class="text-base font-bold font-display text-[var(--ink)]">💬 Direct Property Inquiry</h3>
                        <p class="text-xs text-[var(--muted)] mt-0.5">Regarding {{ $property->title_en }} ({{ $property->property_code }})</p>
                    </div>
                    <button type="button" @click="inquiryModalOpen = false" class="text-[var(--muted)] hover:text-[var(--ink)] cursor-pointer">✕</button>
                </div>

                @auth
                    <form method="POST" action="{{ route('inquiries.store') }}" class="space-y-4 text-xs">
                        @csrf
                        <input type="hidden" name="listing_id" value="{{ $listing->id }}">
                        <input type="hidden" name="lead_source" value="website">
                        <div>
                            <label class="block font-semibold text-[var(--ink)] mb-1">Your Message or Question</label>
                            <textarea name="initial_message" rows="4" required minlength="5" maxlength="2000" placeholder="Selam! I am interested in this property. Is it available for viewing this week?" class="w-full haven-textarea text-xs"></textarea>
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" @click="inquiryModalOpen = false" class="btn ghost small">Cancel</button>
                            <button type="submit" class="btn btn-primary small">Send Inquiry</button>
                        </div>
                    </form>
                @else
                    <div class="text-center py-6 space-y-3">
                        <p class="text-sm text-[var(--muted)]">Please sign in to send direct inquiries to the verified representative.</p>
                        <a href="{{ route('login') }}" class="btn btn-primary small">Sign In to Inquire</a>
                    </div>
                @endauth
            </div>
        </div>

        <!-- Price Alert Modal -->
        <div x-show="priceAlertModalOpen" x-cloak @keydown.escape.window="priceAlertModalOpen = false" class="fixed inset-0 z-50 overflow-y-auto bg-black/55 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.away="priceAlertModalOpen = false" data-haven-immediate="true" class="haven-card max-w-md w-full p-6 text-left shadow-2xl space-y-4 haven-modal-in">
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h3 class="text-base font-bold text-[var(--ink)]">🔔 Track Price &amp; Status</h3>
                    <button type="button" @click="priceAlertModalOpen = false" class="text-[var(--muted)] hover:text-[var(--ink)] cursor-pointer">✕</button>
                </div>
                <p class="text-xs text-[var(--muted)]">
                    Current Asking Price: <strong class="text-[var(--accent)] font-mono">{{ \App\Support\Money\EtbFormatter::format($listing->price_etb) }}</strong>
                </p>
                @auth
                    <form method="POST" action="{{ route('price-alerts.store') }}" class="space-y-4 text-xs">
                        @csrf
                        <input type="hidden" name="listing_id" value="{{ $listing->id }}">
                        <div class="space-y-2">
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="notify_price_drop" value="1" checked class="rounded border-[var(--line)] accent-[var(--accent)]">
                                <span class="text-[var(--ink)]">Notify me immediately if the price drops</span>
                            </label>
                            <label class="flex items-center gap-2 cursor-pointer">
                                <input type="checkbox" name="notify_status_change" value="1" checked class="rounded border-[var(--line)] accent-[var(--accent)]">
                                <span class="text-[var(--ink)]">Notify me if the status changes (e.g. sold, reserved)</span>
                            </label>
                        </div>
                        <div class="flex items-center justify-end gap-2 pt-2">
                            <button type="button" @click="priceAlertModalOpen = false" class="btn ghost small">Cancel</button>
                            <button type="submit" class="btn btn-primary small">Activate Alert</button>
                        </div>
                    </form>
                @else
                    <div class="text-center py-4 space-y-3">
                        <p class="text-sm text-[var(--muted)]">Please sign in to set price alerts.</p>
                        <a href="{{ route('login') }}" class="btn btn-primary small">Sign In</a>
                    </div>
                @endauth
            </div>
        </div>

        <!-- Report Property Modal -->
        <div x-show="reportModalOpen" x-cloak @keydown.escape.window="reportModalOpen = false" class="fixed inset-0 z-50 overflow-y-auto bg-black/55 backdrop-blur-xs flex items-center justify-center p-4">
            <div @click.away="reportModalOpen = false" data-haven-immediate="true" class="haven-card max-w-md w-full p-6 text-left shadow-2xl space-y-4 haven-modal-in">
                <div class="flex items-center justify-between border-b border-[var(--line)] pb-3">
                    <h3 class="text-base font-bold font-display text-[var(--ink)]">🚩 Report this Listing</h3>
                    <button type="button" @click="reportModalOpen = false" class="text-[var(--muted)] hover:text-[var(--ink)] cursor-pointer">✕</button>
                </div>
                <p class="text-xs text-[var(--muted)] leading-relaxed">
                    Our platform compliance officers investigate every report pursuant to Proclamation 1357/2024. False reports are subject to account restrictions.
                </p>
                <form method="POST" action="{{ route('listings.report.store', $listing) }}" class="space-y-4 text-xs">
                    @csrf
                    <div>
                        <label class="block font-semibold text-[var(--ink)] mb-1">Reason for Report</label>
                        <select name="reason_code" required class="haven-select w-full text-xs">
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
                        <label class="block font-semibold text-[var(--ink)] mb-1">Additional Details (Optional)</label>
                        <textarea name="description" rows="3" placeholder="Provide any details to assist our moderation investigation..." class="haven-textarea w-full text-xs"></textarea>
                    </div>
                    <div class="flex items-center justify-end gap-2 pt-2">
                        <button type="button" @click="reportModalOpen = false" class="btn ghost small">Cancel</button>
                        <button type="submit" class="px-5 py-2 rounded-full bg-rose-600 hover:bg-rose-700 text-white font-semibold text-xs transition cursor-pointer">Submit Report</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
