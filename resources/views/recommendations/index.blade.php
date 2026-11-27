<x-app-layout>
    <x-slot name="title">Personalized Property Recommendations — EthioProperty</x-slot>
    <div class="py-8 sm:py-12 bg-[#f5f5f7] min-h-screen">
        <div class="wrap space-y-6">
            {{-- Breadcrumb --}}
            <nav class="flex items-center gap-2 text-xs text-[#6e6e73]">
                <a href="{{ route('home') }}" class="hover:text-[#315c50] transition">{{ \Illuminate\Support\Facades\Lang::has('app.nav.home') ? __('app.nav.home') : __('Home') }}</a>
                <span>/</span>
                <span class="text-[#1d1d1f] font-semibold">Personalized Recommendations</span>
            </nav>

            {{-- Header --}}
            <div class="ere-panel p-6 sm:p-10 flex flex-col md:flex-row md:items-end md:justify-between gap-4">
                <div>
                    <div class="eyebrow mb-2">
                        Module 35 · AI Recommendation Engine
                    </div>
                    <h1 class="text-3xl sm:text-5xl font-semibold text-[#1d1d1f] tracking-[-0.06em]">
                        Personalized Recommendations.
                    </h1>
                    <p class="mt-2 text-sm sm:text-base text-[#6e6e73] max-w-2xl">
                        AI-ranked properties matched to your budget, desired subcity, and transaction profile using the 100-point scoring model.
                    </p>
                </div>

                <div class="flex items-center gap-3 shrink-0">
                    <a href="{{ route('listings.index') }}" class="btn ghost small">
                        Browse All Listings ↗
                    </a>
                </div>
            </div>

            {{-- Main Layout: Preference Sidebar & Recommendations Grid --}}
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-start">
                {{-- Left: User Preferences Filter Form --}}
                <div class="lg:col-span-4 ere-panel p-6 space-y-5">
                    <h2 class="text-base font-bold text-[#1d1d1f] border-b border-[#e7e7ea] pb-3">
                        Your Search Preferences
                    </h2>

                    <form action="{{ route('recommendations.index') }}" method="GET" class="space-y-4">
                        <div>
                            <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Transaction Mode</label>
                            <select name="mode" class="ere-input">
                                <option value="sale" @selected(($preferences['preferred_transaction_mode'] ?? '') === 'sale')>Purchase / Sale (25 pts)</option>
                                <option value="rent" @selected(($preferences['preferred_transaction_mode'] ?? '') === 'rent')>Rent / Lease (25 pts)</option>
                            </select>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Preferred City</label>
                            <input type="text" name="city" value="{{ $preferences['preferred_city'] ?? 'Addis Ababa' }}" placeholder="Addis Ababa" class="ere-input">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Preferred Subcity</label>
                            <input type="text" name="subcity" value="{{ $preferences['preferred_subcity'] ?? 'Bole' }}" placeholder="Bole, Yeka, etc." class="ere-input">
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Target Budget (ETB)</label>
                            <input type="number" name="budget" value="{{ $preferences['target_budget_etb'] ?? 10000000 }}" step="100000" placeholder="10000000" class="ere-input">
                            <span class="text-[11px] text-[#6e6e73] mt-1 block">Full 20 pts for ±15% match</span>
                        </div>

                        <div>
                            <label class="block text-xs font-semibold text-[#1d1d1f] mb-1.5">Min Bedrooms</label>
                            <select name="bedrooms" class="ere-input">
                                <option value="">Any</option>
                                <option value="1" @selected(($preferences['min_bedrooms'] ?? '') == 1)>1+ Bedroom</option>
                                <option value="2" @selected(($preferences['min_bedrooms'] ?? '') == 2)>2+ Bedrooms</option>
                                <option value="3" @selected(($preferences['min_bedrooms'] ?? '') == 3)>3+ Bedrooms</option>
                                <option value="4" @selected(($preferences['min_bedrooms'] ?? '') == 4)>4+ Bedrooms</option>
                            </select>
                        </div>

                        <button type="submit" class="btn w-full justify-center mt-2">
                            Update Recommendations
                        </button>
                    </form>
                </div>

                {{-- Right: Recommendations Grid --}}
                <div class="lg:col-span-8 space-y-6">
                    @if(empty($recommendations))
                        <div class="ere-panel p-12 text-center border-dashed">
                            <div class="w-12 h-12 bg-[#f5f5f7] rounded-full flex items-center justify-center mx-auto mb-3 text-[#6e6e73]">
                                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path>
                                </svg>
                            </div>
                            <h3 class="text-base font-bold text-[#1d1d1f]">No matching recommendations found</h3>
                            <p class="text-xs text-[#6e6e73] mt-1 max-w-md mx-auto">
                                Try adjusting your budget range or expanding to neighboring subcities in Addis Ababa.
                            </p>
                        </div>
                    @else
                        <div class="space-y-4" data-testid="recommendations-container">
                            @foreach($recommendations as $index => $item)
                                <div class="ere-panel p-6 hover:border-[#c2d2c9] hover:shadow-lg transition-all flex flex-col sm:flex-row items-start sm:items-center justify-between gap-6" data-testid="recommendation-item">
                                    <div class="space-y-2 flex-1">
                                        <div class="flex items-center gap-2 flex-wrap">
                                            <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold font-mono {{ $item['match_score'] >= 80 ? 'bg-[#dce8e2] text-[#315c50]' : ($item['match_score'] >= 50 ? 'bg-[#ece8df] text-[#1d1d1f]' : 'bg-[#f5f5f7] text-[#6e6e73]') }}" data-testid="pill-match-score">
                                                {{ $item['match_score'] }}% Match
                                            </span>

                                            @if(($item['verification_level'] ?? 0) >= 3)
                                                <span class="inline-flex items-center gap-1 text-[11px] font-semibold text-[#315c50] bg-[#dce8e2]/60 px-2.5 py-0.5 rounded-full">
                                                    ✓ Verified L{{ $item['verification_level'] }}
                                                </span>
                                            @endif
                                        </div>

                                        <h3 class="text-lg font-bold text-[#1d1d1f]">
                                            <a href="{{ route('listings.show', $item['slug'] ?? ($item['listing_id'] ?? 1)) }}" class="hover:text-[#315c50] transition">
                                                {{ $item['title'] }}
                                            </a>
                                        </h3>

                                        <div class="text-xs text-[#6e6e73] flex flex-wrap items-center gap-3">
                                            <span>⌖ {{ $item['subcity'] ?? 'Bole' }}, {{ $item['city'] ?? 'Addis Ababa' }}</span>
                                            <span>•</span>
                                            <span>🛏️ {{ $item['bedrooms'] ?? 0 }} Beds</span>
                                            <span>•</span>
                                            <span>📐 {{ $item['area_sqm'] ?? 0 }} m²</span>
                                            <span>•</span>
                                            <span class="capitalize">{{ $item['transaction_mode'] ?? 'Sale' }}</span>
                                        </div>

                                        @if(! empty($item['match_reasons']))
                                            <div class="flex flex-wrap gap-1.5 pt-1">
                                                @foreach($item['match_reasons'] as $reason)
                                                    <span class="text-[11px] font-medium px-2.5 py-0.5 rounded-full bg-[#f5f5f7] text-[#1d1d1f] border border-[#e7e7ea]">
                                                        ✓ {{ $reason }}
                                                    </span>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>

                                    <div class="sm:text-right flex-shrink-0">
                                        <div class="text-xl font-bold text-[#1d1d1f] font-mono">
                                            ETB {{ number_format($item['price_etb'] ?? 0, 2) }}
                                        </div>
                                        <div class="mt-3">
                                            <a href="{{ route('listings.show', $item['slug'] ?? ($item['listing_id'] ?? 1)) }}" class="btn small">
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
