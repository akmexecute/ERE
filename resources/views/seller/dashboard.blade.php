<x-ere.dashboard-shell
    :title="__('Seller Operations & Pipeline')"
    :subtitle="__('Track your active marketplace listings, buyer inquiry pipeline, and viewing appointments.')"
    activeWorkspace="seller"
    activeNav="seller"
    :breadcrumbs="[
        ['label' => __('Dashboard'), 'url' => route('dashboard')],
        ['label' => __('Seller Operations')]
    ]"
>
    <x-slot:actions>
        <a
            href="{{ route('messages.inbox') }}"
            class="px-4 py-2 rounded-full bg-white border border-[#e7e7ea] text-[#1d1d1f] text-xs font-semibold hover:bg-[#f5f5f7] shadow-xs transition flex items-center gap-2"
        >
            <span>💬</span>
            <span>{{ __('Inbox') }}</span>
            @if($unreadMessagesCount > 0)
                <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white font-bold text-[10px]">
                    {{ $unreadMessagesCount }}
                </span>
            @endif
        </a>

        <a
            href="{{ route('listings.create') }}"
            class="px-5 py-2.5 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold shadow-xs transition flex items-center gap-1.5"
        >
            <span>+</span>
            <span>{{ __('Publish Listing') }}</span>
        </a>
    </x-slot:actions>

    <div class="space-y-6">

        <!-- Action Required Notice (SRS Section 134) -->
        @if($actionRequiredListings->isNotEmpty())
            <div class="p-5 rounded-3xl bg-[#ece8df] border border-[#e7e7ea] text-xs text-[#1d1d1f] flex flex-wrap items-start justify-between gap-4 shadow-xs">
                <div class="space-y-1">
                    <strong class="font-semibold flex items-center gap-2 text-[#1d1d1f]">
                        <span>⚠️</span>
                        <span>Action Required on {{ $actionRequiredListings->count() }} {{ Str::plural('Listing', $actionRequiredListings->count()) }}</span>
                    </strong>
                    <p class="text-[#6e6e73] font-medium">
                        Some listings are awaiting compliance review or have moderator notes requiring your attention before going live.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @foreach($actionRequiredListings->take(2) as $reqListing)
                        <span class="px-3 py-1 rounded-full bg-white border border-[#e7e7ea] font-mono text-[11px] font-semibold text-[#1d1d1f]">
                            {{ $reqListing->property?->property_code ?? $reqListing->slug }}
                        </span>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Real Database-Backed Seller KPI Cards -->
        <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            <div class="ere-panel p-5 hover:shadow-md transition-all">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">Active Listings</span>
                <div class="text-2xl sm:text-3xl font-semibold text-[#1d1d1f] mt-1 tabular-nums">
                    {{ number_format($activeListingsCount) }}
                </div>
                <span class="text-[11px] text-[#315c50] font-semibold">Published Live</span>
            </div>

            <div class="ere-panel p-5 hover:shadow-md transition-all">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">Draft / Inactive</span>
                <div class="text-2xl sm:text-3xl font-semibold text-[#1d1d1f] mt-1 tabular-nums">
                    {{ number_format($inactiveListingsCount) }}
                </div>
                <span class="text-[11px] text-[#6e6e73] font-medium">Pending Review</span>
            </div>

            <div class="ere-panel p-5 hover:shadow-md transition-all">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">Total Inquiries</span>
                <div class="text-2xl sm:text-3xl font-semibold text-[#1d1d1f] mt-1 tabular-nums">
                    {{ number_format($totalInquiries) }}
                </div>
                <span class="text-[11px] text-[#315c50] font-semibold">Buyer Leads</span>
            </div>

            <div class="ere-panel p-5 hover:shadow-md transition-all">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">Unread Messages</span>
                <div class="text-2xl sm:text-3xl font-semibold {{ $unreadMessagesCount > 0 ? 'text-rose-600' : 'text-[#1d1d1f]' }} mt-1 tabular-nums">
                    {{ number_format($unreadMessagesCount) }}
                </div>
                <span class="text-[11px] {{ $unreadMessagesCount > 0 ? 'text-rose-600 font-semibold' : 'text-[#6e6e73] font-medium' }}">
                    {{ $unreadMessagesCount > 0 ? 'Requires Reply' : 'Up to date' }}
                </span>
            </div>

            <div class="ere-panel p-5 hover:shadow-md transition-all">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">Listing Views</span>
                <div class="text-2xl sm:text-3xl font-semibold text-[#1d1d1f] mt-1 tabular-nums">
                    {{ number_format($totalViews) }}
                </div>
                <span class="text-[11px] text-[#6e6e73] font-medium">Impressions</span>
            </div>

            <div class="ere-panel p-5 hover:shadow-md transition-all">
                <span class="text-xs font-semibold uppercase tracking-wider text-[#6e6e73]">Saved Favorites</span>
                <div class="text-2xl sm:text-3xl font-semibold text-[#1d1d1f] mt-1 tabular-nums">
                    {{ number_format($totalFavorites) }}
                </div>
                <span class="text-[11px] text-[#6e6e73] font-medium">Bookmarks</span>
            </div>
        </div>

        <!-- SRS Section 73: Inquiry Pipeline Distribution -->
        <div class="ere-panel p-6 sm:p-8 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base sm:text-lg font-semibold text-[#1d1d1f]">Inquiry Pipeline Funnel (SRS Section 73)</h2>
                    <p class="text-xs text-[#6e6e73] mt-0.5">Live lead distribution across negotiation and deal stages</p>
                </div>
                <span class="text-xs font-semibold px-3 py-1 rounded-full bg-[#dce8e2] text-[#315c50]">
                    {{ $totalInquiries }} Total Leads
                </span>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3 pt-2">
                @php
                    $stages = [
                        'new' => ['label' => '1. New', 'bg' => 'bg-sky-50 border-sky-200', 'text' => 'text-sky-900'],
                        'contacted' => ['label' => '2. Contacted', 'bg' => 'bg-[#f5f5f7] border-[#e7e7ea]', 'text' => 'text-[#1d1d1f]'],
                        'viewing' => ['label' => '3. Viewing', 'bg' => 'bg-[#ece8df] border-[#e7e7ea]', 'text' => 'text-[#1d1d1f]'],
                        'negotiating' => ['label' => '4. Negotiating', 'bg' => 'bg-amber-50 border-amber-200', 'text' => 'text-amber-900'],
                        'offer' => ['label' => '5. Offer', 'bg' => 'bg-[#dce8e2]/60 border-[#315c50]/20', 'text' => 'text-[#315c50]'],
                        'closed' => ['label' => '6. Closed Deal', 'bg' => 'bg-[#dce8e2] border-[#315c50]/30', 'text' => 'text-[#315c50]'],
                        'lost' => ['label' => '7. Lost', 'bg' => 'bg-[#f5f5f7] border-[#e7e7ea]', 'text' => 'text-[#6e6e73]'],
                    ];
                @endphp
                @foreach($stages as $key => $meta)
                    <div class="p-4 rounded-2xl border {{ $meta['bg'] }} space-y-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider {{ $meta['text'] }} block">
                            {{ $meta['label'] }}
                        </span>
                        <div class="text-xl font-semibold text-[#1d1d1f] tabular-nums">
                            {{ $pipelineDistribution[$key] ?? 0 }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Left 7 Cols: Recent Inquiries -->
            <div class="lg:col-span-7 ere-panel overflow-hidden min-w-0">
                <div class="px-6 sm:px-8 py-5 border-b border-[#e7e7ea] flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-[#1d1d1f]">Recent Buyer Inquiries</h2>
                        <p class="text-xs text-[#6e6e73] mt-0.5">Latest inquiries for your properties</p>
                    </div>
                    <a href="{{ route('messages.inbox') }}" class="text-xs font-semibold text-[#315c50] hover:underline">
                        View All in Inbox →
                    </a>
                </div>

                <div class="divide-y divide-[#e7e7ea]">
                    @forelse($recentInquiries as $inq)
                        <div class="p-5 flex items-center justify-between gap-4 hover:bg-[#f5f5f7]/70 transition">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="font-mono font-semibold text-[#1d1d1f]">{{ $inq->inquiry_code }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $inq->status->value === 'closed' ? 'bg-[#dce8e2] text-[#315c50]' : 'bg-[#ece8df] text-[#1d1d1f]' }}">
                                        {{ $inq->status->value }}
                                    </span>
                                    @if($inq->unread_seller_count > 0)
                                        <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white font-bold text-[10px]">
                                            {{ $inq->unread_seller_count }} New
                                        </span>
                                    @endif
                                </div>
                                <h4 class="text-xs font-semibold text-[#1d1d1f] truncate">
                                    {{ $inq->property?->title_en ?? 'Property Inquiry' }}
                                </h4>
                                <p class="text-[11px] text-[#6e6e73]">
                                    From: <strong class="text-[#1d1d1f]">{{ $inq->buyer?->name ?? 'Buyer' }}</strong> •
                                    {{ $inq->last_message_at ? $inq->last_message_at->diffForHumans(null, true) : 'New' }}
                                </p>
                            </div>

                            <a
                                href="{{ route('messages.inbox', $inq->uuid) }}"
                                class="px-4 py-2 rounded-full bg-[#1d1d1f] hover:bg-[#315c50] text-white text-xs font-semibold shrink-0 transition shadow-xs"
                            >
                                Reply
                            </a>
                        </div>
                    @empty
                        <div class="p-10 text-center text-[#6e6e73] text-xs">
                            No inquiries received yet. Inquiries will appear here when prospective buyers reach out.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Right 5 Cols: Your Listings -->
            <div class="lg:col-span-5 ere-panel overflow-hidden min-w-0">
                <div class="px-6 sm:px-8 py-5 border-b border-[#e7e7ea] flex items-center justify-between">
                    <div>
                        <h2 class="text-base font-semibold text-[#1d1d1f]">Your Listings</h2>
                        <p class="text-xs text-[#6e6e73] mt-0.5">{{ $activeListingsCount }} Active published</p>
                    </div>
                    <a href="{{ route('listings.create') }}" class="text-xs font-semibold text-[#315c50] hover:underline">
                        + New
                    </a>
                </div>

                <div class="divide-y divide-[#e7e7ea]">
                    @forelse($recentListings as $listing)
                        @php
                            $prop = $listing->property;
                            $thumb = $prop?->images?->first();
                        @endphp
                        <div class="p-5 flex items-center justify-between gap-3 hover:bg-[#f5f5f7]/70 transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-14 h-14 rounded-2xl overflow-hidden bg-[#f5f5f7] border border-[#e7e7ea] shrink-0">
                                    @if($thumb)
                                        <img src="{{ asset('storage/' . $thumb->original_sanitized_path) }}" alt="" class="w-full h-full object-cover">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-[#6e6e73]">🏢</div>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <h4 class="text-xs font-semibold text-[#1d1d1f] truncate">
                                        {{ $prop?->title_en ?? $listing->slug }}
                                    </h4>
                                    <p class="text-xs text-[#1d1d1f] font-semibold">
                                        {{ \App\Support\Money\EtbFormatter::format($listing->price_etb) }}
                                    </p>
                                    <span class="text-[10px] text-[#6e6e73] font-mono">
                                        {{ $prop?->property_code }}
                                    </span>
                                </div>
                            </div>

                            <a
                                href="{{ url('/listings/' . $listing->slug) }}"
                                class="px-3.5 py-1.5 rounded-full bg-[#f5f5f7] hover:bg-[#dce8e2] border border-[#e7e7ea] text-[#1d1d1f] hover:text-[#315c50] text-xs font-semibold shrink-0 transition"
                            >
                                View
                            </a>
                        </div>
                    @empty
                        <div class="p-10 text-center text-[#6e6e73] text-xs">
                            No listings published yet. Click "Publish New Listing" to create your first property offer.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</x-ere.dashboard-shell>
