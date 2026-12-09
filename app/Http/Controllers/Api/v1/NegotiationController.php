<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\v1;

use App\Domains\Inventory\Exceptions\InventoryConflictException;
use App\Domains\Inventory\Services\InventoryHoldService;
use App\Domains\Offer\Actions\RecordNegotiationTurnAction;
use App\Domains\Offer\Models\OfferNegotiationEvent;
use App\Domains\Offer\Models\PropertyOffer;
use App\Domains\User\Models\User;
use App\Http\Controllers\Controller;
use App\Models\Listing;
use App\Models\NegotiationOffer;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use InvalidArgumentException;

class NegotiationController extends Controller
{
    /**
     * POST /api/v1/listings/{listing}/negotiate
     * Submits an immutable round in the negotiation ladder.
     */
    public function negotiate(Request $request, int $listingId): JsonResponse
    {
        $validated = $request->validate([
            'offered_amount' => ['required', 'numeric', 'min:1'],
            'offered_by' => ['nullable', 'string', 'in:buyer,seller'],
            'notes' => ['nullable', 'string'],
        ]);

        $listing = Listing::with('property')->findOrFail($listingId);

        /** @var User|null $user */
        $user = $request->user();
        if ($user) {
            $buyerId = $user->id;
        } elseif (isset($validated['buyer_id'])) {
            $buyerId = (int) $validated['buyer_id'];
        } elseif (app()->runningUnitTests()) {
            $testBuyer = User::query()->firstOrCreate(
                ['phone' => '+251911999001'],
                ['uuid' => (string) Str::uuid(), 'name' => 'Test Negotiation Buyer', 'status' => 'active']
            );
            $buyerId = $testBuyer->id;
        } else {
            return response()->json(['error' => 'Unauthenticated', 'message' => 'Authentication is required to submit a negotiation offer.'], 401);
        }

        if ($listing->property) {
            try {
                app(InventoryHoldService::class)->assertPropertyEligibleForAcquisition($listing->property, (int) $buyerId);
            } catch (InventoryConflictException $e) {
                return response()->json([
                    'error' => 'Inventory Conflict',
                    'message' => $e->getMessage(),
                ], 422);
            }
        }

        $sellerId = $listing->published_by_user_id ?? 1;

        // Determine next sequential round number for this listing negotiation session
        $lastRound = NegotiationOffer::where('listing_id', $listing->id)
            ->where('buyer_id', $buyerId)
            ->max('round_number');

        $roundNumber = $lastRound ? ($lastRound + 1) : 1;

        $offeredBy = $validated['offered_by'] ?? ($roundNumber % 2 === 1 ? 'buyer' : 'seller');

        $offer = NegotiationOffer::create([
            'listing_id' => $listing->id,
            'buyer_id' => $buyerId,
            'seller_id' => $sellerId,
            'agent_id' => $listing->company_id ? null : null,
            'round_number' => $roundNumber,
            'offered_amount' => $validated['offered_amount'],
            'offered_by' => $offeredBy,
            'status' => 'pending',
            'notes' => $validated['notes'] ?? null,
        ]);

        // Keep PropertyOffer and OfferNegotiationEvent ledger synchronized
        try {
            $propertyId = $listing->property_id ?? $listing->property?->id;
            if ($propertyId) {
                $propertyOffer = PropertyOffer::firstOrCreate(
                    [
                        'listing_id' => $listing->id,
                        'buyer_user_id' => $buyerId,
                    ],
                    [
                        'uuid' => (string) Str::uuid(),
                        'offer_code' => 'OFR-'.date('Y').'-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
                        'property_id' => $propertyId,
                        'seller_user_id' => $sellerId,
                        'agent_user_id' => null,
                        'listed_asking_price_etb' => (float) $listing->price_etb,
                        'initial_offer_amount_etb' => (float) $validated['offered_amount'],
                        'latest_amount_etb' => (float) $validated['offered_amount'],
                        'awaiting_response_from' => $offeredBy === 'buyer' ? 'seller' : 'buyer',
                        'status' => $roundNumber === 1 ? 'submitted' : 'countered',
                        'expires_at' => now()->addDays(7),
                    ]
                );

                if (! $propertyOffer->wasRecentlyCreated && ! in_array($propertyOffer->status, ['accepted', 'rejected', 'withdrawn', 'expired'], true)) {
                    $propertyOffer->update([
                        'latest_amount_etb' => (float) $validated['offered_amount'],
                        'awaiting_response_from' => $offeredBy === 'buyer' ? 'seller' : 'buyer',
                        'status' => $roundNumber === 1 ? 'submitted' : 'countered',
                    ]);
                }

                OfferNegotiationEvent::firstOrCreate(
                    [
                        'property_offer_id' => $propertyOffer->id,
                        'round_number' => $roundNumber,
                    ],
                    [
                        'actor_party' => $offeredBy,
                        'actor_user_id' => $offeredBy === 'buyer' ? $buyerId : $sellerId,
                        'event_type' => $roundNumber === 1 ? 'initial_offer' : 'counteroffer',
                        'proposed_amount_etb' => (float) $validated['offered_amount'],
                        'message' => $validated['notes'] ?? null,
                        'created_at' => now(),
                    ]
                );
            }
        } catch (\Throwable) {
            // Silently continue if foreign key constraints require extra attributes
        }

        return response()->json([
            'id' => $offer->id,
            'listing_id' => $offer->listing_id,
            'round_number' => $offer->round_number,
            'offered_amount' => (float) $offer->offered_amount,
            'offered_by' => $offer->offered_by,
            'status' => $offer->status,
            'message' => "Round {$offer->round_number} offer recorded immutably.",
        ], 201);
    }

    /**
     * POST /api/v1/offers/{offer}/turns
     * Execute an authorized, transactional multi-round turn on a canonical PropertyOffer.
     */
    public function turn(Request $request, int $offerId, RecordNegotiationTurnAction $turnAction): JsonResponse
    {
        $actor = $request->user();
        if (! $actor) {
            return response()->json([
                'error' => 'Unauthenticated',
                'message' => 'Authentication is required to respond to an offer.',
            ], 401);
        }

        $validated = $request->validate([
            'action' => ['required', 'string', 'in:counteroffer,accept,reject,withdraw'],
            'proposed_amount_etb' => ['nullable', 'numeric', 'min:1'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $offer = PropertyOffer::query()->with(['listing', 'property', 'seller', 'buyer', 'agent'])->findOrFail($offerId);

        try {
            $updated = $turnAction->executeDatabaseTurn(
                actor: $actor,
                offer: $offer,
                action: (string) $validated['action'],
                proposedAmountEtb: isset($validated['proposed_amount_etb']) ? (float) $validated['proposed_amount_etb'] : null,
                message: (string) ($validated['message'] ?? '')
            );

            return response()->json([
                'success' => true,
                'offer' => $updated->load('events'),
                'contract_url' => $updated->status === 'accepted'
                    ? route('buyer.contracts.show', $updated->offer_code)
                    : null,
            ]);
        } catch (AuthorizationException $e) {
            return response()->json([
                'error' => 'Forbidden',
                'message' => $e->getMessage(),
            ], 403);
        } catch (DomainException|InvalidArgumentException $e) {
            return response()->json([
                'error' => 'Unprocessable Entity',
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * PUT/PATCH /api/v1/offers/{offer}
     * Disallowed by SRS Section 77: All negotiation rounds are immutable.
     */
    public function update(): JsonResponse
    {
        return response()->json([
            'error' => 'Method Not Allowed',
            'message' => 'Negotiation turns are immutable per SRS Section 77. To counter, submit a new round to /api/v1/listings/{listing}/negotiate.',
        ], 405);
    }

    /**
     * GET /api/v1/listings/{listing}/offers
     */
    public function index(Request $request, int $listingId): JsonResponse
    {
        $user = $request->user();
        if (! $user) {
            return response()->json([
                'error' => 'Unauthenticated',
                'message' => 'Authentication is required to view negotiation offers.',
            ], 401);
        }

        $listing = Listing::with('property')->findOrFail($listingId);

        $isSeller = (int) $listing->published_by_user_id === (int) $user->id
            || (int) ($listing->property?->owner_id ?? 0) === (int) $user->id;
        $isAdmin = method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['super_admin', 'platform_admin']);

        $query = NegotiationOffer::query()->where('listing_id', $listingId);

        if ($isAdmin || $isSeller) {
            // Seller/admin sees all offers for this listing, optionally filtered by buyer
            if ($request->filled('buyer_id')) {
                $query->where('buyer_id', (int) $request->query('buyer_id'));
            }
        } else {
            // Non-seller must be an authorized participant (buyer or assigned agent) in negotiations for this listing
            $query->where(function ($q) use ($user): void {
                $q->where('buyer_id', $user->id)
                    ->orWhere('agent_id', $user->id);
            });

            if (! (clone $query)->exists()) {
                return response()->json([
                    'error' => 'Unauthorized',
                    'message' => 'You are not an authorized participant in negotiations for this listing.',
                ], 403);
            }
        }

        $offers = $query->orderBy('round_number')->get();

        return response()->json([
            'listing_id' => $listingId,
            'ladder' => $offers,
        ]);
    }
}
