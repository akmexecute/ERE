<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\AI\Services\AiListingCopyService;
use App\Domains\Listing\Models\Listing;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class AiListingCopyController extends Controller
{
    public function generateForListing(
        Request $request,
        Listing $listing,
        AiListingCopyService $copyService
    ): JsonResponse {
        $user = $request->user();

        // Authorization check
        $property = $listing->property;
        $isPublisher = $listing->published_by_user_id === $user->id;
        $isOwner = $property && $property->owner_id === $user->id;
        $isAdmin = $user->hasRole('super_admin') || $user->hasRole('platform_admin') || $user->hasRole('property_admin');

        if (! $isPublisher && ! $isOwner && ! $isAdmin) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. You do not have permission to manage this listing.',
            ], 403);
        }

        $validated = $request->validate([
            'locale' => ['nullable', 'string', 'in:en,am,om'],
        ]);

        $locale = $validated['locale'] ?? 'en';

        $attributes = [
            'property_type' => $property?->propertyType?->name_en ?? 'Residential',
            'transaction_mode' => $listing->transaction_mode ?? 'sale',
            'city' => $property?->city?->name_en ?? 'Addis Ababa',
            'subcity' => $property?->subcity?->name_en ?? 'Bole',
            'bedrooms' => $property?->bedrooms,
            'bathrooms' => $property?->bathrooms,
            'area_sqm' => (float) ($property?->building_area_sqm ?: $property?->land_area_sqm ?: 0),
            'price_etb' => (float) $listing->price_etb,
            'condition' => $property?->condition ?? 'good',
            'has_generator' => (bool) $property?->has_generator,
            'has_solar' => (bool) $property?->has_solar,
            'water_supply' => $property?->water_supply,
            'parking_spaces' => $property?->parking_spaces,
        ];

        $attributes['listing_id'] = $listing->id;
        $detailed = $copyService->generateDetailed($attributes, $locale, $user->id, $listing->id);

        $isAi = $detailed['engine'] === 'ai_provider';

        return response()->json([
            'success' => true,
            'locale' => $locale,
            'description' => $detailed['description'],
            'attributes' => $attributes,
            'engine' => $detailed['engine'],
            'provider' => $detailed['provider'],
            'model' => $detailed['model'],
            'is_fallback' => $detailed['is_fallback'],
            'fallback_reason' => $detailed['fallback_reason'],
            'engine_classification' => $isAi ? 'llm_provider' : 'template_based',
            'editable' => true,
            'auto_published' => false,
            'disclaimer' => $isAi
                ? 'Generated using verified property AI model. Please review and edit before publishing.'
                : 'Generated using deterministic template rules based strictly on verified property attributes. Please review and edit before publishing.',
        ]);
    }

    public function generateStandalone(
        Request $request,
        AiListingCopyService $copyService
    ): JsonResponse {
        $validated = $request->validate([
            'locale' => ['nullable', 'string', 'in:en,am,om'],
            'property_type' => ['nullable', 'string', 'max:100'],
            'transaction_mode' => ['nullable', 'string', 'in:sale,rent'],
            'city' => ['nullable', 'string', 'max:100'],
            'subcity' => ['nullable', 'string', 'max:100'],
            'bedrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'bathrooms' => ['nullable', 'integer', 'min:0', 'max:50'],
            'area_sqm' => ['nullable', 'numeric', 'min:0'],
            'price_etb' => ['nullable', 'numeric', 'min:0'],
            'condition' => ['nullable', 'string'],
            'has_generator' => ['nullable', 'boolean'],
            'has_solar' => ['nullable', 'boolean'],
            'reserve_water_tanker' => ['nullable', 'boolean'],
            'has_security' => ['nullable', 'boolean'],
            'parking_spaces' => ['nullable', 'integer', 'min:0'],
        ]);

        $locale = $validated['locale'] ?? 'en';
        $detailed = $copyService->generateDetailed($validated, $locale, $request->user()?->id);
        $isAi = $detailed['engine'] === 'ai_provider';

        return response()->json([
            'success' => true,
            'locale' => $locale,
            'description' => $detailed['description'],
            'engine' => $detailed['engine'],
            'provider' => $detailed['provider'],
            'model' => $detailed['model'],
            'is_fallback' => $detailed['is_fallback'],
            'fallback_reason' => $detailed['fallback_reason'],
            'engine_classification' => $isAi ? 'llm_provider' : 'template_based',
            'editable' => true,
            'auto_published' => false,
            'disclaimer' => $isAi
                ? 'Generated using verified property AI model.'
                : 'Generated using deterministic template rules based strictly on verified property attributes.',
        ]);
    }
}
