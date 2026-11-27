<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\AI\Actions\RankPropertyRecommendationsAction;
use App\Domains\AI\Models\UserRecommendationSignal;
use App\Domains\Listing\Enums\ListingStatus;
use App\Domains\Listing\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class RecommendationController extends Controller
{
    public function index(Request $request, RankPropertyRecommendationsAction $rankAction): View|JsonResponse
    {
        $user = $request->user();

        // Infer preferences from query or recent signals if authenticated
        $preferredCity = $request->query('city');
        $preferredSubcity = $request->query('subcity');
        $preferredMode = $request->query('mode', 'sale');
        $budget = $request->query('budget') ? (float) $request->query('budget') : null;
        $minBedrooms = $request->query('bedrooms') ? (int) $request->query('bedrooms') : null;

        if ($user && ! $preferredCity) {
            $latestSignal = UserRecommendationSignal::query()
                ->where('user_id', $user->id)
                ->whereNotNull('city')
                ->latest('id')
                ->first();

            if ($latestSignal) {
                $preferredCity = $latestSignal->city;
                $preferredSubcity = $latestSignal->subcity;
                $preferredMode = $latestSignal->transaction_mode ?: 'sale';
                if (! $budget && $latestSignal->observed_price_etb) {
                    $budget = (float) $latestSignal->observed_price_etb;
                }
            }
        }

        $preferences = [
            'preferred_city' => $preferredCity,
            'preferred_subcity' => $preferredSubcity,
            'preferred_transaction_mode' => $preferredMode,
            'target_budget_etb' => $budget,
            'min_bedrooms' => $minBedrooms,
        ];

        // Fetch candidate active, published listings with valid properties
        $listings = Listing::query()
            ->with(['property.city', 'property.subcity'])
            ->whereIn('status', [ListingStatus::Published, ListingStatus::Approved])
            ->whereHas('property', function ($q) {
                $q->whereNull('deleted_at');
            })
            ->limit(30)
            ->get();

        $candidates = [];
        foreach ($listings as $listing) {
            $property = $listing->property;
            if (! $property) {
                continue;
            }

            $candidates[] = [
                'listing_id' => $listing->id,
                'uuid' => $listing->uuid,
                'slug' => $listing->slug,
                'title' => $property->title_en ?: 'Property Listing',
                'city' => $property->city?->name_en ?? 'Addis Ababa',
                'subcity' => $property->subcity?->name_en ?? 'Bole',
                'transaction_mode' => $listing->transaction_mode ?: 'sale',
                'price_etb' => (float) $listing->price_etb,
                'bedrooms' => (int) $property->bedrooms,
                'bathrooms' => (int) $property->bathrooms,
                'area_sqm' => (float) ($property->building_area_sqm ?: $property->land_area_sqm ?: 0),
                'verification_level' => (int) $property->verification_level,
            ];
        }

        $ranked = $rankAction->execute($preferences, $candidates);

        if ($request->wantsJson() || $request->query('format') === 'json') {
            return response()->json([
                'success' => true,
                'preferences' => $preferences,
                'data' => $ranked,
            ]);
        }

        return view('recommendations.index', [
            'preferences' => $preferences,
            'recommendations' => $ranked,
        ]);
    }

    public function recordSignal(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'signal_type' => ['required', 'string', 'in:view,favorite,collection_add,comparison,inquiry,viewing_request,offer'],
            'property_id' => ['nullable', 'exists:properties,id'],
            'listing_id' => ['nullable', 'exists:listings,id'],
            'city' => ['nullable', 'string', 'max:100'],
            'subcity' => ['nullable', 'string', 'max:100'],
            'property_type' => ['nullable', 'string', 'max:64'],
            'transaction_mode' => ['nullable', 'string', 'max:32'],
            'observed_price_etb' => ['nullable', 'numeric', 'min:0'],
        ]);

        $userId = $request->user()?->id;
        if (! $userId) {
            return response()->json(['success' => false, 'message' => 'Unauthenticated'], 401);
        }

        if (! empty($validated['listing_id'])) {
            $listingExists = Listing::query()
                ->where('id', $validated['listing_id'])
                ->whereIn('status', [ListingStatus::Published, ListingStatus::Approved])
                ->whereNull('deleted_at')
                ->exists();

            if (! $listingExists) {
                return response()->json(['success' => false, 'message' => 'Listing is unavailable or not published.'], 422);
            }
        }

        $signalWeightMap = [
            'view' => 1.0,
            'favorite' => 3.0,
            'collection_add' => 4.0,
            'comparison' => 2.5,
            'inquiry' => 5.0,
            'viewing_request' => 7.0,
            'offer' => 10.0,
        ];

        $signalType = $validated['signal_type'];
        $weight = $signalWeightMap[$signalType] ?? 1.0;

        $signal = UserRecommendationSignal::create([
            'user_id' => $userId,
            'property_id' => $validated['property_id'] ?? null,
            'listing_id' => $validated['listing_id'] ?? null,
            'signal_type' => $signalType,
            'signal_weight' => $weight,
            'city' => $validated['city'] ?? null,
            'subcity' => $validated['subcity'] ?? null,
            'property_type' => $validated['property_type'] ?? null,
            'transaction_mode' => $validated['transaction_mode'] ?? null,
            'observed_price_etb' => $validated['observed_price_etb'] ?? null,
            'created_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'signal_id' => $signal->id,
        ]);
    }
}
