<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Inventory\Exceptions\InventoryConflictException;
use App\Domains\Inventory\Services\InventoryHoldService;
use App\Domains\Listing\Models\Listing;
use App\Domains\Offer\Actions\RecordNegotiationTurnAction;
use App\Domains\Offer\Models\PropertyOffer;
use App\Models\NegotiationOffer;
use DomainException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

final class OfferController extends Controller
{
    /**
     * Submit an initial purchase/lease offer from the web property detail modal.
     */
    public function store(Listing $listing, Request $request, RecordNegotiationTurnAction $turnAction): RedirectResponse
    {
        $user = $request->user();
        $validated = $request->validate([
            'offered_amount_etb' => ['required', 'numeric', 'min:1'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        $property = $listing->property;
        $sellerId = (int) ($listing->published_by_user_id ?: $property?->owner_id ?: 0);

        if ((int) $user->id === $sellerId || ($property && (int) $property->owner_id === (int) $user->id)) {
            return back()->with('error', 'Sellers and property owners cannot submit offers on their own listings.');
        }

        if ($property) {
            try {
                app(InventoryHoldService::class)->assertPropertyEligibleForAcquisition($property, (int) $user->id);
            } catch (InventoryConflictException $e) {
                return back()->with('error', $e->getMessage());
            }
        }

        $activeOffer = PropertyOffer::query()
            ->where('listing_id', $listing->id)
            ->where('buyer_user_id', $user->id)
            ->whereIn('status', ['submitted', 'countered'])
            ->first();

        if ($activeOffer) {
            return redirect()->route('dashboard', ['tab' => 'purchases'])
                ->with('error', "You already have an active negotiation (#{$activeOffer->offer_code}) for this listing. Respond to it from your purchases panel.");
        }

        $offer = DB::transaction(function () use ($listing, $user, $sellerId, $validated, $turnAction): PropertyOffer {
            $amount = round((float) $validated['offered_amount_etb'], 2);

            $propertyOffer = PropertyOffer::query()->create([
                'uuid' => (string) Str::uuid(),
                'offer_code' => 'OFR-'.date('Y').'-'.str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT),
                'listing_id' => $listing->id,
                'property_id' => $listing->property_id,
                'buyer_user_id' => $user->id,
                'seller_user_id' => $sellerId,
                'agent_user_id' => $listing->company_id ? $listing->published_by_user_id : null,
                'listed_asking_price_etb' => (float) $listing->price_etb,
                'initial_offer_amount_etb' => $amount,
                'latest_amount_etb' => $amount,
                'awaiting_response_from' => 'seller',
                'status' => 'submitted',
                'expires_at' => now()->addDays(7),
            ]);

            $turnAction->executeDatabaseTurn(
                actor: $user,
                offer: $propertyOffer,
                action: 'offer',
                proposedAmountEtb: $amount,
                message: (string) ($validated['message'] ?? 'Initial formal offer submitted.')
            );

            NegotiationOffer::query()->firstOrCreate(
                [
                    'listing_id' => $listing->id,
                    'buyer_id' => $user->id,
                    'round_number' => 1,
                ],
                [
                    'seller_id' => $sellerId,
                    'agent_id' => $listing->company_id ? $listing->published_by_user_id : null,
                    'offered_amount' => $amount,
                    'offered_by' => 'buyer',
                    'status' => 'pending',
                    'notes' => $validated['message'] ?? null,
                ]
            );

            return $propertyOffer->fresh();
        });

        return redirect()->route('dashboard', ['tab' => 'purchases'])
            ->with('status', "Offer #{$offer->offer_code} submitted for ETB ".number_format((float) $offer->latest_amount_etb, 2).'. Awaiting seller response.');
    }

    /**
     * Execute a multi-round response turn (counteroffer, accept, reject, withdraw) on a PropertyOffer.
     */
    public function respond(PropertyOffer $offer, Request $request, RecordNegotiationTurnAction $turnAction): RedirectResponse
    {
        $validated = $request->validate([
            'decision' => ['required', 'string', 'in:counteroffer,accept,reject,withdraw'],
            'proposed_amount_etb' => ['nullable', 'numeric', 'min:1'],
            'message' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $updated = $turnAction->executeDatabaseTurn(
                actor: $request->user(),
                offer: $offer,
                action: (string) $validated['decision'],
                proposedAmountEtb: isset($validated['proposed_amount_etb']) ? (float) $validated['proposed_amount_etb'] : null,
                message: (string) ($validated['message'] ?? '')
            );
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first() ?: $e->getMessage());
        } catch (DomainException|InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        if ($updated->status === 'accepted') {
            $msg = "Offer #{$updated->offer_code} accepted at ETB ".number_format((float) $updated->latest_amount_etb, 2).'. Formal purchase agreement generated.';
            if ((int) $request->user()->id === (int) $updated->buyer_user_id) {
                return redirect()->route('buyer.contracts.show', $updated->offer_code)->with('status', $msg);
            }

            return back()->with('status', $msg);
        }

        return back()->with('status', "Negotiation update recorded for #{$updated->offer_code} (Status: ".ucfirst($updated->status).').');
    }
}
