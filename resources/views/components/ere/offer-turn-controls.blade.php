@props([
    'offer',
    'partyRole' => 'buyer', // 'buyer' or 'seller'
])

@php
    $isMyTurn = $offer->awaiting_response_from === $partyRole && in_array($offer->status, ['submitted', 'countered'], true);
    $isClosed = in_array($offer->status, ['accepted', 'rejected', 'withdrawn', 'expired'], true);
    $canWithdraw = ! $isClosed && $offer->awaiting_response_from !== null && $offer->awaiting_response_from !== $partyRole;
    $propStatusVal = $offer->property?->status instanceof \App\Domains\Property\Enums\PropertyStatus
        ? $offer->property->status->value
        : (string) ($offer->property?->status ?? '');
    $isExclusiveSaleMode = in_array(strtoupper((string) ($offer->listing?->transaction_mode ?? 'BUY')), ['BUY', 'SALE', 'FOR_SALE', 'INVESTMENT'], true);
    $lockedByAcceptedOrSold = $isExclusiveSaleMode && ! $isClosed && in_array($propStatusVal, ['under_offer', 'reserved', 'sold'], true);
    $statusColors = match ($offer->status) {
        'accepted' => 'bg-[var(--accent-soft)] text-[var(--accent)]',
        'rejected', 'withdrawn', 'expired' => 'bg-rose-500/10 text-rose-600 dark:text-rose-300 border border-rose-500/25',
        'countered' => 'bg-amber-500/10 text-amber-700 dark:text-amber-300 border border-amber-500/25',
        default => 'bg-sky-500/10 text-sky-700 dark:text-sky-300 border border-sky-500/25',
    };
@endphp

<div class="py-4 space-y-3 text-xs haven-fade">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="space-y-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
                <span class="font-semibold text-[var(--ink)]">{{ $offer->property?->title_en ?? 'Property Offer' }}</span>
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-semibold {{ $statusColors }}">
                    {{ ucfirst($offer->status) }}
                </span>
                @if($isMyTurn && ! $lockedByAcceptedOrSold)
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-[var(--accent)] text-[var(--on-accent)]">
                        Action Needed: Your Turn
                    </span>
                @elseif(! $isClosed && ! $lockedByAcceptedOrSold)
                    <span class="px-2.5 py-0.5 rounded-full text-[10px] font-medium bg-[var(--surface-2)] text-[var(--muted)] border border-[var(--line)]">
                        Awaiting {{ ucfirst((string) $offer->awaiting_response_from) }}
                    </span>
                @endif
            </div>
            <p class="text-[var(--muted)]">
                Offer Code: <span class="font-mono font-semibold text-[var(--ink)]">{{ $offer->offer_code }}</span>
                • Current: <strong class="text-[var(--ink)]">ETB {{ number_format((float) $offer->latest_amount_etb, 2) }}</strong>
                • Asking: ETB {{ number_format((float) $offer->listed_asking_price_etb, 2) }}
                @if($partyRole === 'seller' && $offer->buyer)
                    • Buyer: <strong class="text-[var(--ink)]">{{ $offer->buyer->name }}</strong>
                @elseif($partyRole === 'buyer' && $offer->seller)
                    • Seller: <strong class="text-[var(--ink)]">{{ $offer->seller->name }}</strong>
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if($offer->listing && $offer->listing->slug)
                <a href="{{ route('listings.show', $offer->listing->slug) }}" class="btn ghost small">
                    Listing
                </a>
            @endif

            @if($offer->status === 'accepted' && $partyRole === 'buyer')
                <a href="{{ route('buyer.contracts.show', $offer->offer_code) }}" class="btn small">
                    Contract &amp; Seller ID
                </a>
                @if(! $offer->isFullyPaid())
                    <a href="{{ route('payments.checkout', ['payable_type' => \App\Domains\Offer\Models\PropertyOffer::class, 'payable_id' => $offer->id]) }}" class="btn btn-primary small">
                        Pay &amp; Settle &rarr;
                    </a>
                @endif
            @endif
        </div>
    </div>

    @if($offer->events && $offer->events->isNotEmpty())
        <div class="rounded-2xl bg-[var(--surface-2)] border border-[var(--line)] p-3 space-y-1.5">
            <div class="text-[10px] font-bold uppercase tracking-wider text-[var(--muted)]">Negotiation Timeline ({{ $offer->events->count() }} {{ Str::plural('Round', $offer->events->count()) }})</div>
            @foreach($offer->events as $ev)
                <div class="flex flex-wrap items-center justify-between gap-2 text-[11px] text-[var(--ink)]">
                    <span>
                        <strong class="font-mono">R{{ $ev->round_number }}</strong>
                        ({{ ucfirst($ev->actor_party) }} &bull; {{ str_replace('_', ' ', $ev->event_type) }}):
                        <span class="font-semibold text-[var(--accent)]">ETB {{ number_format((float) $ev->proposed_amount_etb, 2) }}</span>
                        @if($ev->message) <span class="text-[var(--muted)]">— {{ Str::limit($ev->message, 80) }}</span> @endif
                    </span>
                    <span class="text-[10px] text-[var(--muted)]">{{ $ev->created_at?->format('M d, H:i') }}</span>
                </div>
            @endforeach
        </div>
    @endif

    @if($lockedByAcceptedOrSold)
        <div class="flex flex-wrap items-center gap-2 pt-1">
            <span class="px-3 py-1 rounded-full bg-[var(--surface-2)] border border-[var(--line)] text-[var(--ink)] font-semibold">
                {{ $propStatusVal === 'sold' ? 'Property Already Sold' : 'Another Offer Already Accepted' }}
            </span>

            @if($isMyTurn && $partyRole === 'seller')
                <form method="POST" action="{{ route('offers.respond', $offer) }}" class="inline">
                    @csrf
                    <input type="hidden" name="decision" value="reject">
                    <button type="submit" class="px-3.5 py-1.5 rounded-full border border-rose-500/30 text-rose-600 dark:text-rose-300 hover:bg-rose-500/10 font-semibold transition cursor-pointer">
                        Reject Superseded Offer
                    </button>
                </form>
            @elseif($canWithdraw)
                <form method="POST" action="{{ route('offers.respond', $offer) }}" class="inline">
                    @csrf
                    <input type="hidden" name="decision" value="withdraw">
                    <button type="submit" class="px-3 py-1 rounded-full border border-[var(--line)] text-[var(--muted)] hover:text-rose-600 hover:border-rose-500/30 text-[11px] font-semibold transition cursor-pointer">
                        Withdraw Offer
                    </button>
                </form>
            @endif
        </div>
    @elseif($isMyTurn)
        <div class="flex flex-wrap items-center gap-2 pt-1">
            <form method="POST" action="{{ route('offers.respond', $offer) }}" class="inline">
                @csrf
                <input type="hidden" name="decision" value="accept">
                <input type="hidden" name="message" value="Accepted terms at ETB {{ number_format((float) $offer->latest_amount_etb, 2) }}">
                <button type="submit" class="btn btn-primary small inline-flex items-center gap-1.5">
                    <x-ere.icon name="check" />
                    <span>Accept ETB {{ number_format((float) $offer->latest_amount_etb) }}</span>
                </button>
            </form>

            <form method="POST" action="{{ route('offers.respond', $offer) }}" class="inline-flex flex-wrap items-center gap-1.5">
                @csrf
                <input type="hidden" name="decision" value="counteroffer">
                <input type="number" name="proposed_amount_etb" step="0.01" min="1" value="{{ (float) $offer->latest_amount_etb }}" required class="haven-input !py-1.5 !px-3 text-xs font-mono !w-36" aria-label="Counteroffer Amount (ETB)">
                <input type="text" name="message" placeholder="Counter note (optional)" class="haven-input !py-1.5 !px-3 text-xs !w-40">
                <button type="submit" class="btn small">
                    Send Counteroffer
                </button>
            </form>

            <form method="POST" action="{{ route('offers.respond', $offer) }}" class="inline">
                @csrf
                <input type="hidden" name="decision" value="reject">
                <button type="submit" class="px-3.5 py-1.5 rounded-full border border-rose-500/30 text-rose-600 dark:text-rose-300 hover:bg-rose-500/10 font-semibold transition cursor-pointer">
                    Reject
                </button>
            </form>
        </div>
    @elseif($canWithdraw)
        <div class="pt-1">
            <form method="POST" action="{{ route('offers.respond', $offer) }}" class="inline">
                @csrf
                <input type="hidden" name="decision" value="withdraw">
                <button type="submit" class="px-3 py-1 rounded-full border border-[var(--line)] text-[var(--muted)] hover:text-rose-600 hover:border-rose-500/30 text-[11px] font-semibold transition cursor-pointer">
                    Withdraw Pending Turn
                </button>
            </form>
        </div>
    @endif
</div>
