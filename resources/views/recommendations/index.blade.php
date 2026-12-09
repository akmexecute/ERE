<x-app-layout>
    <x-slot name="title">Personalized Property Recommendations</x-slot>

    <section class="haven-page-hero">
        <div class="wrap flex flex-col md:flex-row md:items-end md:justify-between gap-5">
            <div class="space-y-2 haven-fade">
                <nav class="haven-breadcrumb">
                    <a href="{{ route('home') }}">{{ \Illuminate\Support\Facades\Lang::has('app.nav.home') ? __('app.nav.home') : __('Home') }}</a>
                    <span>/</span>
                    <span class="text-[var(--ink)] font-semibold">Personalized Recommendations</span>
                </nav>
                <div class="haven-pill">
                    Module 35 · AI Recommendation Engine
                </div>
                <h1 class="text-3xl sm:text-5xl font-extrabold text-[var(--ink)] tracking-[-0.04em]">
                    Personalized Recommendations.
                </h1>
                <p class="text-sm sm:text-base text-[var(--muted)] max-w-2xl leading-relaxed">
                    AI-ranked properties matched to your budget, desired subcity, and transaction profile using the 100-point scoring model.
                </p>
            </div>

            <div class="flex items-center gap-3 shrink-0">
                <a href="{{ route('listings.index') }}" class="btn btn-primary small">
                    Browse All Listings ↗
                </a>
            </div>
        </div>
    </section>

    <div class="py-8 sm:py-12 bg-[var(--bg)] min-h-screen">
        <div class="wrap space-y-6 haven-fade">
            {{-- Main Layout: Preference Sidebar & Recommendations Grid --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                {{-- Left: User Preferences Filter Form --}}
                <div class="lg:col-span-4 haven-side-card sticky top-24 space-y-5">
                    <h2 class="text-base font-bold text-[var(--ink)] border-b border-[var(--line)] pb-3">
                        Your Search Preferences
                    </h2>

                    <form action="{{ route('recommendations.index') }}" method="GET" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Transaction Mode</label>
                            <select name="mode" class="haven-select">
                                <option value="sale" @selected(($preferences['preferred_transaction_mode'] ?? '') === 'sale')>Purchase / Sale (25 pts)</option>
                                <option value="rent" @selected(($preferences['preferred_transaction_mode'] ?? '') === 'rent')>Rent / Lease (25 pts)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Preferred City</label>
                            <input type="text" name="city" value="{{ $preferences['preferred_city'] ?? 'Addis Ababa' }}" placeholder="Addis Ababa" class="haven-input">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Preferred Subcity</label>
                            <input type="text" name="subcity" value="{{ $preferences['preferred_subcity'] ?? 'Bole' }}" placeholder="Bole, Yeka, etc." class="haven-input">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Target Budget (ETB)</label>
                            <input type="number" name="budget" value="{{ $preferences['target_budget_etb'] ?? 10000000 }}" step="100000" placeholder="10000000" class="haven-input">
                            <span class="text-[11px] text-[var(--muted)] mt-1 block">Full 20 pts for ±15% match</span>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[var(--ink)] mb-1.5">Min Bedrooms</label>
                            <select name="bedrooms" class="haven-select">
                                <option value="">Any</option>
                                <option value="1" @selected(($preferences['min_bedrooms'] ?? '') == 1)>1+ Bedroom</option>
                                <option value="2" @selected(($preferences['min_bedrooms'] ?? '') == 2)>2+ Bedrooms</option>
                                <option value="3" @selected(($preferences['min_bedrooms'] ?? '') == 3)>3+ Bedrooms</option>
                                <option value="4" @selected(($preferences['min_bedrooms'] ?? '') == 4)>4+ Bedrooms</option>
                            </select>
                        </div>

                        <button type="submit" class="btn btn-primary w-full justify-center mt-2">
                            Update Recommendations
                        </button>
                    </form>
                </div>

                {{-- Right: Recommendations Grid --}}
                <div class="lg:col-span-8 space-y-6">
                    @if(empty($recommendations))
                        <div class="haven-card haven-reveal p-12 text-center border-dashed">
                            <div class="w-12 h-12 bg-[var(--accent-soft)] rounded-full flex items-center justify-center mx-auto mb-3 text-[var(--accent)]">
                                <x-ere.icon name="layers" />
                            </div>
                            <h3 class="text-base font-bold text-[var(--ink)]">No matching recommendations found</h3>
                            <p class="text-xs text-[var(--muted)] mt-1 max-w-md mx-auto">
                                Try adjusting your budget range or expanding to neighboring subcities in Addis Ababa.
                            </p>
                        </div>
                    @else
                        <div class="space-y-4 haven-stagger" data-testid="recommendations-container">
                            @foreach($recommendations as $index => $item)
                                <div class="haven-card haven-card-hover p-6 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6" data-testid="recommendation-item">
                                    <div class="space-y-2 flex-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold font-mono {{ $item['match_score'] >= 80 ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : ($item['match_score'] >= 50 ? 'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]' : 'bg-[var(--surface-2)] text-[var(--muted)]') }}" data-testid="pill-match-score">
                                                {{ $item['match_score'] }}% Match
                                            </span>

                                            @if(($item['verification_level'] ?? 0) >= 3)
                                                <span class="haven-pill inline-flex items-center gap-1 text-[11px] py-0.5 px-2.5">
                                                    <x-ere.icon name="check" />
                                                    Verified L{{ $item['verification_level'] }}
                                                </span>
                                            @endif
                                        </div>

                                        <h3 class="text-lg font-bold text-[var(--ink)]">
                                            <a href="{{ route('listings.show', $item['slug'] ?? ($item['listing_id'] ?? 1)) }}" class="hover:text-[var(--accent)] transition">
                                                {{ $item['title'] }}
                                            </a>
                                        </h3>

                                        <div class="text-xs text-[var(--muted)] flex flex-wrap items-center gap-3">
                                            <span class="inline-flex items-center gap-1"><x-ere.icon name="map-pin" /> {{ $item['subcity'] ?? 'Bole' }}, {{ $item['city'] ?? 'Addis Ababa' }}</span>
                                            <span>•</span>
                                            <span class="inline-flex items-center gap-1"><x-ere.icon name="bed" /> {{ $item['bedrooms'] ?? 0 }} Beds</span>
                                            <span>•</span>
                                            <span class="inline-flex items-center gap-1"><x-ere.icon name="ruler" /> {{ $item['area_sqm'] ?? 0 }} m²</span>
                                            <span>•</span>
                                            <span class="capitalize">{{ $item['transaction_mode'] ?? 'Sale' }}</span>
                                        </div>

                                        @if(! empty($item['match_reasons']))
                                            <div class="flex flex-wrap gap-1.5 pt-1">
                                                @foreach($item['match_reasons'] as $reason)
                                                    <span class="haven-pill-neutral inline-flex items-center gap-1 text-[11px] py-0.5 px-2.5">
                                                        <x-ere.icon name="check" />
                                                        <span>{{ $reason }}</span>
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>

                                    <div class="sm:text-right shrink-0">
                                        <div class="text-xl font-extrabold text-[var(--ink)] font-mono">
                                            ETB {{ number_format($item['price_etb'] ?? 0, 2) }}
                                        </div>
                                        <div class="mt-3">
                                            <a href="{{ route('listings.show', $item['slug'] ?? ($item['listing_id'] ?? 1)) }}" class="btn btn-primary small">
                                                View Listing ↗
                                            </a>
                                        </div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
