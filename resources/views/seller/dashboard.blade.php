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
            class="btn haven-btn-press text-xs flex items-center gap-2"
        >
            <x-ere.icon name="message-circle" />
            <span>{{ __('Inbox') }}</span>
            @if($unreadMessagesCount > 0)
                <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white font-bold text-[10px]">
                    {{ $unreadMessagesCount }}
                </span>
            @endif
        </a>

        <a
            href="{{ route('listings.create') }}"
            class="btn btn-primary haven-btn-press text-xs flex items-center gap-1.5"
        >
            <span>+</span>
            <span>{{ __('Publish Listing') }}</span>
        </a>
    </x-slot:actions>

    <div class="space-y-6">
        @if(session('status') || session('success'))
            <div class="p-4 rounded-2xl bg-[var(--accent-soft)] border border-[var(--accent)]/20 text-[var(--accent)] text-sm font-medium haven-fade">
                {{ session('status') ?? session('success') }}
            </div>
        @endif
        @if(session('error'))
            <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800/40 text-rose-800 dark:text-rose-200 text-sm font-medium haven-fade">
                {{ session('error') }}
            </div>
        @endif

        <!-- Action Required Notice (SRS Section 134) -->
        @if($actionRequiredListings->isNotEmpty())
            <div class="haven-card-muted haven-fade p-5 text-xs text-[var(--ink)] flex flex-wrap items-start justify-between gap-4 shadow-xs">
                <div class="space-y-1">
                    <strong class="font-semibold flex items-center gap-2 text-[var(--ink)]">
                        <x-ere.icon name="alert-triangle" class="text-[var(--accent)]" />
                        <span>Action Required on {{ $actionRequiredListings->count() }} {{ Str::plural('Listing', $actionRequiredListings->count()) }}</span>
                    </strong>
                    <p class="text-[var(--muted)] font-medium">
                        Some listings are awaiting compliance review or have moderator notes requiring your attention before going live.
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @foreach($actionRequiredListings->take(2) as $reqListing)
                        <span class="haven-pill-neutral font-mono text-[11px]">
                            {{ $reqListing->property?->property_code ?? $reqListing->slug }}
                        </span>
                    @endforeach
                </div>
            </div>
        @endif

        <!-- Real Database-Backed Seller KPI Cards -->
        <div class="haven-stagger grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
            <div class="rounded-[20px] bg-gradient-to-br from-[#0e2238] to-[#173454] text-white p-5 border border-white/10 shadow-md transition-all">
                <span class="text-xs font-semibold uppercase tracking-wider text-white/70">Active Listings</span>
                <div class="font-display text-2xl sm:text-3xl font-extrabold text-[#ff8e66] mt-1 tabular-nums">
                    {{ number_format($activeListingsCount) }}
                </div>
                <span class="text-[11px] text-[#ff8e66] font-semibold">Published Live</span>
            </div>

            <div class="haven-card-hover p-5">
                <span class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Draft / Inactive</span>
                <div class="font-display text-2xl sm:text-3xl font-semibold text-[var(--ink)] mt-1 tabular-nums">
                    {{ number_format($inactiveListingsCount) }}
                </div>
                <span class="text-[11px] text-[var(--muted)] font-medium">Pending Review</span>
            </div>

            <div class="haven-card-hover p-5">
                <span class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Total Inquiries</span>
                <div class="font-display text-2xl sm:text-3xl font-semibold text-[var(--ink)] mt-1 tabular-nums">
                    {{ number_format($totalInquiries) }}
                </div>
                <span class="text-[11px] text-[var(--accent)] font-semibold">Buyer Leads</span>
            </div>

            <div class="haven-card-hover p-5">
                <span class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Unread Messages</span>
                <div class="font-display text-2xl sm:text-3xl font-semibold {{ $unreadMessagesCount > 0 ? 'text-rose-600 dark:text-rose-400' : 'text-[var(--ink)]' }} mt-1 tabular-nums">
                    {{ number_format($unreadMessagesCount) }}
                </div>
                <span class="text-[11px] {{ $unreadMessagesCount > 0 ? 'text-rose-600 dark:text-rose-400 font-semibold' : 'text-[var(--muted)] font-medium' }}">
                    {{ $unreadMessagesCount > 0 ? 'Requires Reply' : 'Up to date' }}
                </span>
            </div>

            <div class="haven-card-hover p-5">
                <span class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Listing Views</span>
                <div class="font-display text-2xl sm:text-3xl font-semibold text-[var(--ink)] mt-1 tabular-nums">
                    {{ number_format($totalViews) }}
                </div>
                <span class="text-[11px] text-[var(--muted)] font-medium">Impressions</span>
            </div>

            <div class="haven-card-hover p-5">
                <span class="text-xs font-semibold uppercase tracking-wider text-[var(--muted)]">Saved Favorites</span>
                <div class="font-display text-2xl sm:text-3xl font-semibold text-[var(--ink)] mt-1 tabular-nums">
                    {{ number_format($totalFavorites) }}
                </div>
                <span class="text-[11px] text-[var(--muted)] font-medium">Bookmarks</span>
            </div>
        </div>

        <!-- SRS Section 73: Inquiry Pipeline Distribution -->
        <div class="haven-card haven-reveal p-6 sm:p-8 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="font-display text-base sm:text-lg font-semibold text-[var(--ink)]">Inquiry Pipeline Funnel (SRS Section 73)</h2>
                    <p class="text-xs text-[var(--muted)] mt-0.5">Live lead distribution across negotiation and deal stages</p>
                </div>
                <span class="haven-pill">
                    {{ $totalInquiries }} Total Leads
                </span>
            </div>

            <div class="haven-stagger grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-7 gap-3 pt-2">
                @php
                    $stages = [
                        'new' => ['label' => '1. New', 'bg' => 'bg-sky-50 border-sky-200 dark:bg-sky-950/30 dark:border-sky-800/40', 'text' => 'text-sky-900 dark:text-sky-200'],
                        'contacted' => ['label' => '2. Contacted', 'bg' => 'bg-[var(--surface-2)] border-[var(--line)]', 'text' => 'text-[var(--ink)]'],
                        'viewing' => ['label' => '3. Viewing', 'bg' => 'bg-[var(--surface-2)] border-[var(--line)]', 'text' => 'text-[var(--ink)]'],
                        'negotiating' => ['label' => '4. Negotiating', 'bg' => 'bg-amber-50 border-amber-200 dark:bg-amber-950/30 dark:border-amber-800/40', 'text' => 'text-amber-900 dark:text-amber-200'],
                        'offer' => ['label' => '5. Offer', 'bg' => 'bg-[var(--accent-soft)]/70 border-[var(--accent)]/20', 'text' => 'text-[var(--accent)]'],
                        'closed' => ['label' => '6. Closed Deal', 'bg' => 'bg-[var(--accent-soft)] border-[var(--accent)]/30', 'text' => 'text-[var(--accent)]'],
                        'lost' => ['label' => '7. Lost', 'bg' => 'bg-[var(--surface-2)] border-[var(--line)]', 'text' => 'text-[var(--muted)]'],
                    ];
                @endphp
                @foreach($stages as $key => $meta)
                    <div class="p-4 rounded-2xl border {{ $meta['bg'] }} space-y-1">
                        <span class="text-[10px] font-bold uppercase tracking-wider {{ $meta['text'] }} block">
                            {{ $meta['label'] }}
                        </span>
                        <div class="font-display text-xl font-semibold text-[var(--ink)] tabular-nums">
                            {{ $pipelineDistribution[$key] ?? 0 }}
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8">
            <!-- Left 7 Cols: Recent Inquiries -->
            <div class="lg:col-span-7 haven-card haven-reveal overflow-hidden min-w-0">
                <div class="px-6 sm:px-8 py-5 border-b border-[var(--line)] flex items-center justify-between">
                    <div>
                        <h2 class="font-display text-base font-semibold text-[var(--ink)]">Recent Buyer Inquiries</h2>
                        <p class="text-xs text-[var(--muted)] mt-0.5">Latest inquiries for your properties</p>
                    </div>
                    <a href="{{ route('messages.inbox') }}" class="text-xs font-semibold text-[var(--accent)] hover:underline">
                        View All in Inbox →
                    </a>
                </div>

                <div class="haven-stagger divide-y divide-[var(--line)]">
                    @forelse($recentInquiries as $inq)
                        <div class="p-5 flex items-center justify-between gap-4 hover:bg-[var(--surface-2)]/70 transition">
                            <div class="space-y-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2 text-xs">
                                    <span class="font-mono font-semibold text-[var(--ink)]">{{ $inq->inquiry_code }}</span>
                                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider {{ $inq->status->value === 'closed' ? 'bg-[var(--accent-soft)] text-[var(--accent)]' : 'bg-[var(--surface-2)] text-[var(--ink)] border border-[var(--line)]' }}">
                                        {{ $inq->status->value }}
                                    </span>
                                    @if($inq->unread_seller_count > 0)
                                        <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white font-bold text-[10px]">
                                            {{ $inq->unread_seller_count }} New
                                        </span>
                                    @endif
                                </div>
                                <h4 class="text-xs font-semibold text-[var(--ink)] truncate">
                                    {{ $inq->property?->title_en ?? 'Property Inquiry' }}
                                </h4>
                                <p class="text-[11px] text-[var(--muted)]">
                                    From: <strong class="text-[var(--ink)]">{{ $inq->buyer?->name ?? 'Buyer' }}</strong> •
                                    {{ $inq->last_message_at ? $inq->last_message_at->diffForHumans(null, true) : 'New' }}
                                </p>
                            </div>

                            <a
                                href="{{ route('messages.inbox', $inq->uuid) }}"
                                class="btn btn-primary haven-btn-press px-4 py-2 text-xs shrink-0"
                            >
                                Reply
                            </a>
                        </div>
                    @empty
                        <div class="p-10 text-center text-[var(--muted)] text-xs">
                            No inquiries received yet. Inquiries will appear here when prospective buyers reach out.
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Right 5 Cols: Your Listings -->
            <div class="lg:col-span-5 haven-card haven-reveal overflow-hidden min-w-0">
                <div class="px-6 sm:px-8 py-5 border-b border-[var(--line)] flex items-center justify-between">
                    <div>
                        <h2 class="font-display text-base font-semibold text-[var(--ink)]">Your Listings</h2>
                        <p class="text-xs text-[var(--muted)] mt-0.5">{{ $activeListingsCount }} Active published</p>
                    </div>
                    <a href="{{ route('listings.create') }}" class="text-xs font-semibold text-[var(--accent)] hover:underline">
                        + New
                    </a>
                </div>

                <div class="haven-stagger divide-y divide-[var(--line)]">
                    @forelse($recentListings as $listing)
                        @php
                            $prop = $listing->property;
                            $thumb = $prop?->images?->first();
                        @endphp
                        <div class="p-5 flex items-center justify-between gap-3 hover:bg-[var(--surface-2)]/70 transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="w-14 h-14 rounded-2xl overflow-hidden bg-[var(--surface-2)] border border-[var(--line)] shrink-0">
                                    @if($thumb)
                                        <img src="{{ asset('storage/' . $thumb->original_sanitized_path) }}" alt="" class="w-full h-full object-cover">
                                    @else
                                        <div class="w-full h-full flex items-center justify-center text-[var(--muted)]"><x-ere.icon name="building-2" /></div>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <h4 class="text-xs font-semibold text-[var(--ink)] truncate">
                                        {{ $prop?->title_en ?? $listing->slug }}
                                    </h4>
                                    <p class="text-xs text-[var(--ink)] font-semibold tabular-nums">
                                        {{ \App\Support\Money\EtbFormatter::format($listing->price_etb) }}
                                    </p>
                                    <span class="text-[10px] text-[var(--muted)] font-mono">
                                        {{ $prop?->property_code }}
                                    </span>
                                </div>
                            </div>

                            <a
                                href="{{ url('/listings/' . $listing->slug) }}"
                                class="btn haven-btn-press px-3.5 py-1.5 text-xs shrink-0"
                            >
                                View
                            </a>
                        </div>
                    @empty
                        <div class="p-10 text-center text-[var(--muted)] text-xs">
                            No listings published yet. Click "Publish New Listing" to create your first property offer.
                        </div>
                    @endforelse
                </div>
            </div>
        </div>

        <!-- Received Offers & Viewing Appointments -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
            <div class="haven-card haven-reveal overflow-hidden min-w-0">
                <div class="px-6 sm:px-8 py-5 border-b border-[var(--line)] flex items-center justify-between">
                    <div>
                        <h2 class="font-display text-base font-semibold text-[var(--ink)]">Received Purchase &amp; Lease Offers</h2>
                        <p class="text-xs text-[var(--muted)] mt-0.5">Respond with acceptance, counteroffer, or rejection</p>
                    </div>
                    <span class="haven-pill">{{ ($receivedOffers ?? collect())->count() }}</span>
                </div>
                <div class="px-6 sm:px-8 divide-y divide-[var(--line)]">
                    @forelse($receivedOffers ?? [] as $recOffer)
                        <x-ere.offer-turn-controls :offer="$recOffer" partyRole="seller" />
                    @empty
                        <div class="py-10 text-center text-[var(--muted)] text-xs">No offers received yet on your active listings.</div>
                    @endforelse
                </div>
            </div>

            <div class="haven-card haven-reveal overflow-hidden min-w-0">
                <div class="px-6 sm:px-8 py-5 border-b border-[var(--line)] flex items-center justify-between">
                    <div>
                        <h2 class="font-display text-base font-semibold text-[var(--ink)]">Viewing Appointments</h2>
                        <p class="text-xs text-[var(--muted)] mt-0.5">Confirm or complete incoming inspection requests</p>
                    </div>
                    <span class="haven-pill-neutral">{{ ($scheduledViewings ?? collect())->count() }}</span>
                </div>
                <div class="px-6 sm:px-8 divide-y divide-[var(--line)]">
                    @forelse($scheduledViewings ?? [] as $sv)
                        <x-ere.viewing-list-item :viewing="$sv" role="seller" />
                    @empty
                        <div class="py-10 text-center text-[var(--muted)] text-xs">No viewing requests scheduled yet.</div>
                    @endforelse
                </div>
            </div>
        </div>

        @if(($incomingBankSlips ?? collect())->isNotEmpty())
            <div class="haven-card haven-reveal p-6 sm:p-8 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="font-display text-base font-semibold text-[var(--ink)]">{{ __('Incoming Buyer Deposit Slips') }}</h2>
                        <p class="text-xs text-[var(--muted)] mt-0.5">{{ __('Read-only settlement status for bank deposit proofs reviewed by ERE Finance Desk') }}</p>
                    </div>
                    <span class="haven-pill-neutral">
                        {{ $incomingBankSlips->count() }}
                    </span>
                </div>
                <x-ere.incoming-bank-slips-panel :slips="$incomingBankSlips" :can-review="false" :can-preview-file="false" />
            </div>
        @endif
    </div>
</x-ere.dashboard-shell>
