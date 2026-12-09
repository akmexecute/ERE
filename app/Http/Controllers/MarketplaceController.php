<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Agency\Models\AgentProfile;
use App\Domains\CMA\Models\CmaPage;
use App\Domains\Company\Models\Company;
use App\Domains\Developer\Models\DevelopmentProject;
use App\Domains\Inventory\Services\InventoryHoldService;
use App\Domains\Listing\Enums\ListingStatus;
use App\Domains\Listing\Models\Listing;
use App\Domains\Location\Models\Location;
use App\Domains\Marketplace\Actions\ParseNaturalPropertyQueryAction;
use App\Domains\Marketplace\Queries\SearchMarketplaceListingsQuery;
use App\Domains\Offer\Models\PropertyOffer;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\Review\Models\StayReview;
use App\Support\Money\EtbFormatter;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

final class MarketplaceController extends Controller
{
    /**
     * Display the ERE public marketplace homepage.
     */
    public function index(): View
    {
        $homeCmaPage = (Schema::hasTable('cma_pages') && Schema::hasTable('cma_sections'))
            ? CmaPage::query()
                ->where('slug', 'home')
                ->with(['sections' => fn ($q) => $q->orderBy('order_index'), 'sections.media'])
                ->first()
            : null;

        if (! Schema::hasTable('listings')) {
            return view('welcome', [
                'featuredListings' => collect(),
                'curatedListings' => collect(),
                'latestListings' => collect(),
                'stayListings' => collect(),
                'modeCounts' => ['ALL' => 0, 'BUY' => 0, 'RENT' => 0, 'LEASE' => 0, 'STAY' => 0],
                'landListingsCount' => 0,
                'projectsCount' => 0,
                'stats' => ['published_listings' => 0, 'verified_properties' => 0, 'active_locations' => 0, 'registered_companies' => 0],
                'locations' => collect(),
                'propertyTypes' => collect(),
                'propertyCategories' => collect(),
                'propertyTypeCounts' => [],
                'cityListingCounts' => [],
                'subcityListingCounts' => [],
                'agents' => collect(),
                'companies' => collect(),
                'projects' => collect(),
                'reviews' => collect(),
                'homeCmaPage' => $homeCmaPage,
            ]);
        }

        $featuredPool = Listing::query()
            ->publiclyAvailableCatalog()
            ->with([
                'property.images',
                'property.category',
                'property.propertyType',
                'property.city',
                'property.subcity',
                'property.owner',
                'property.activeInventoryHolds',
            ])
            ->orderByDesc('is_featured')
            ->orderByDesc('id')
            ->take(36)
            ->get();

        // Ensure balanced representation across all homepage category tabs (Houses, Villas, Apartments, Land, Stays)
        $categoryBuckets = [
            'house' => collect(),
            'villa' => collect(),
            'apartment' => collect(),
            'land' => collect(),
            'stay' => collect(),
        ];

        foreach ($featuredPool as $candidate) {
            $meta = strtolower(implode(' ', array_filter([
                $candidate->property?->propertyType?->slug,
                $candidate->property?->propertyType?->name_en,
                $candidate->property?->category?->slug,
                $candidate->property?->category?->name_en,
                $candidate->transaction_mode,
            ])));

            if (str_contains($meta, 'house') || str_contains($meta, 'townhouse') || str_contains($meta, 'duplex') || str_contains($meta, 'residence')) {
                $categoryBuckets['house']->push($candidate);
            }
            if (str_contains($meta, 'villa')) {
                $categoryBuckets['villa']->push($candidate);
            }
            if (str_contains($meta, 'apartment') || str_contains($meta, 'condo') || str_contains($meta, 'penthouse') || str_contains($meta, 'flat') || str_contains($meta, 'studio')) {
                $categoryBuckets['apartment']->push($candidate);
            }
            if (str_contains($meta, 'land') || ($candidate->property?->category?->code === 'LND')) {
                $categoryBuckets['land']->push($candidate);
            }
            if (strtoupper((string) $candidate->transaction_mode) === 'STAY' || str_contains($meta, 'guesthouse')) {
                $categoryBuckets['stay']->push($candidate);
            }
        }

        $seededDiverse = collect();
        foreach ($categoryBuckets as $bucket) {
            foreach ($bucket->take(3) as $item) {
                if (! $seededDiverse->contains('id', $item->id)) {
                    $seededDiverse->push($item);
                }
            }
        }

        // Preserve newest/featured items at the front while keeping diverse categories in the 20-card showcase pool
        $featuredListings = $featuredPool
            ->take(4)
            ->concat($seededDiverse)
            ->concat($featuredPool)
            ->unique('id')
            ->take(20)
            ->values();

        $curatedListings = Listing::query()
            ->publiclyAvailableCatalog()
            ->with([
                'property.images',
                'property.category',
                'property.propertyType',
                'property.city',
                'property.subcity',
            ])
            ->orderByDesc('is_featured')
            ->orderByDesc('id')
            ->take(4)
            ->get();

        $latestListings = $curatedListings;

        $landListingsCount = (int) DB::table('listings')
            ->join('properties', 'listings.property_id', '=', 'properties.id')
            ->join('property_categories', 'properties.category_id', '=', 'property_categories.id')
            ->where('listings.status', ListingStatus::Published->value)
            ->where('property_categories.code', 'LND')
            ->whereNull('listings.deleted_at')
            ->whereNull('properties.deleted_at')
            ->count();

        $projectsCount = Schema::hasTable('development_projects') ? DevelopmentProject::count() : 0;

        $stayListings = Listing::query()
            ->publiclyAvailableCatalog()
            ->where('transaction_mode', 'STAY')
            ->with([
                'property.images',
                'property.category',
                'property.propertyType',
                'property.city',
                'property.subcity',
            ])
            ->orderByDesc('id')
            ->take(4)
            ->get();

        $rawCounts = Listing::query()
            ->publiclyAvailableCatalog()
            ->select('transaction_mode', DB::raw('count(*) as count'))
            ->groupBy('transaction_mode')
            ->pluck('count', 'transaction_mode')
            ->all();

        $totalPublished = Listing::query()->publiclyAvailableCatalog()->count();

        $modeCounts = [
            'ALL' => $totalPublished,
            'BUY' => (int) ($rawCounts['BUY'] ?? 0),
            'RENT' => (int) ($rawCounts['RENT'] ?? 0),
            'LEASE' => (int) ($rawCounts['LEASE'] ?? 0),
            'STAY' => (int) ($rawCounts['STAY'] ?? 0),
        ];

        $stats = [
            'published_listings' => $totalPublished,
            'verified_properties' => Property::where('verification_level', '>=', 1)->count(),
            'active_locations' => Location::whereIn('level', ['city', 'subcity'])->count(),
            'registered_companies' => Schema::hasTable('companies') ? Company::count() : 0,
        ];

        $locations = Location::query()
            ->whereIn('level', ['city', 'subcity'])
            ->orderBy('name_en')
            ->get(['id', 'slug', 'name_en', 'name_am', 'name_om', 'level']);

        $propertyTypes = PropertyType::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->get(['id', 'slug', 'name_en', 'name_am', 'name_om', 'category_id']);

        $propertyCategories = PropertyCategory::query()
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->get(['id', 'slug', 'name_en', 'name_am', 'name_om', 'code']);

        $propertyTypeCounts = DB::table('listings')
            ->join('properties', 'listings.property_id', '=', 'properties.id')
            ->where('listings.status', ListingStatus::Published->value)
            ->whereNull('listings.deleted_at')
            ->whereNull('properties.deleted_at')
            ->groupBy('properties.property_type_id')
            ->select('properties.property_type_id', DB::raw('count(*) as count'))
            ->pluck('count', 'property_type_id')
            ->all();

        $cityListingCounts = DB::table('listings')
            ->join('properties', 'listings.property_id', '=', 'properties.id')
            ->where('listings.status', ListingStatus::Published->value)
            ->whereNull('listings.deleted_at')
            ->whereNull('properties.deleted_at')
            ->whereNotNull('properties.city_id')
            ->groupBy('properties.city_id')
            ->select('properties.city_id', DB::raw('count(*) as count'))
            ->pluck('count', 'city_id')
            ->all();

        $subcityListingCounts = DB::table('listings')
            ->join('properties', 'listings.property_id', '=', 'properties.id')
            ->where('listings.status', ListingStatus::Published->value)
            ->whereNull('listings.deleted_at')
            ->whereNull('properties.deleted_at')
            ->whereNotNull('properties.subcity_id')
            ->groupBy('properties.subcity_id')
            ->select('properties.subcity_id', DB::raw('count(*) as count'))
            ->pluck('count', 'subcity_id')
            ->all();

        $agents = Schema::hasTable('agent_profiles')
            ? AgentProfile::query()
                ->where('status', 'active')
                ->with(['user', 'company'])
                ->orderByDesc('is_verified_agent')
                ->orderByDesc('average_rating')
                ->orderBy('id')
                ->take(6)
                ->get()
            : collect();

        $companies = Schema::hasTable('companies')
            ? Company::query()
                ->whereIn('status', ['verified', 'active'])
                ->orderByDesc('verification_level')
                ->orderBy('id')
                ->take(6)
                ->get(['id', 'uuid', 'legal_name', 'trade_name', 'slug', 'company_type', 'logo_path', 'cover_image_path', 'headquarters_address', 'verification_level'])
            : collect();

        $projects = Schema::hasTable('development_projects')
            ? DevelopmentProject::query()
                ->with(['city', 'subcity'])
                ->orderByRaw("CASE WHEN title_en LIKE 'QA Manual%' THEN 1 ELSE 0 END ASC")
                ->orderByDesc('id')
                ->take(4)
                ->get()
            : collect();

        $reviews = Schema::hasTable('stay_reviews')
            ? StayReview::query()
                ->where('is_published', true)
                ->with(['reviewer', 'property.city'])
                ->orderByDesc('overall_rating')
                ->orderByDesc('id')
                ->take(4)
                ->get()
            : collect();

        return view('welcome', compact(
            'featuredListings',
            'curatedListings',
            'latestListings',
            'stayListings',
            'modeCounts',
            'landListingsCount',
            'projectsCount',
            'stats',
            'locations',
            'propertyTypes',
            'propertyCategories',
            'propertyTypeCounts',
            'cityListingCounts',
            'subcityListingCounts',
            'agents',
            'companies',
            'projects',
            'reviews',
            'homeCmaPage'
        ));
    }

    /**
     * Display the public property listings directory with faceted filters.
     */
    public function listings(
        Request $request,
        SearchMarketplaceListingsQuery $searchQuery
    ): View {
        $rawMode = $request->input('mode') ?? $request->input('transaction_mode');
        $transactionMode = $rawMode ? strtoupper((string) $rawMode) : null;

        $filters = [
            'transaction_mode' => $transactionMode,
            'category_id' => $request->input('category_id'),
            'property_type_id' => $request->input('property_type_id'),
            'min_bedrooms' => $request->input('bedrooms'),
            'min_price_etb' => $request->input('min_price'),
            'max_price_etb' => $request->input('max_price'),
            'city_id' => $request->input('city_id'),
            'subcity_id' => $request->input('subcity_id'),
            'sort' => $request->input('sort', 'newest'),
        ];

        $paginator = $searchQuery->execute($filters, 12);

        $propertyCategories = PropertyCategory::query()
            ->orderBy('name_en')
            ->get(['id', 'slug', 'name_en', 'name_am', 'name_om', 'code']);

        $propertyTypes = PropertyType::query()
            ->orderBy('name_en')
            ->get(['id', 'slug', 'name_en', 'name_am', 'name_om', 'category_id']);

        $locations = Location::query()
            ->whereIn('level', ['city', 'subcity'])
            ->orderBy('name_en')
            ->get(['id', 'slug', 'name_en', 'name_am', 'name_om', 'level']);

        $totalListings = $paginator->total();

        return view('marketplace.listings', compact(
            'paginator',
            'filters',
            'propertyCategories',
            'propertyTypes',
            'locations',
            'totalListings'
        ));
    }

    public function search(
        Request $request,
        ParseNaturalPropertyQueryAction $naturalParser,
        SearchMarketplaceListingsQuery $searchQuery
    ): View {
        $rawQuery = trim((string) $request->input('q', ''));
        $isExactCodeQuery = $rawQuery !== '' && (bool) preg_match('/^[A-Za-z0-9]+(?:-[A-Za-z0-9]+){2,}$/', $rawQuery);
        $parsed = ($rawQuery !== '' && ! $isExactCodeQuery) ? $naturalParser->execute($rawQuery) : [];

        $categoryParam = $request->input('category');
        $categoryId = $request->input('category_id');
        $categoryCode = $request->input('category_code', $parsed['category_code'] ?? null);

        if ($categoryParam) {
            $cat = PropertyCategory::query()
                ->where('slug', strtolower((string) $categoryParam))
                ->orWhere('code', strtoupper((string) $categoryParam))
                ->first();
            if ($cat) {
                $categoryId = $cat->id;
            }
        }

        $hasExplicitMode = $request->filled('transaction_mode') || $request->filled('mode');
        $rawMode = $request->input('transaction_mode') ?? $request->input('mode') ?? ($parsed['transaction_mode'] ?? null);
        $transactionMode = $rawMode ? strtoupper((string) $rawMode) : null;

        $filters = [
            'transaction_mode' => $transactionMode,
            'category_id' => $categoryId,
            'category_code' => $categoryCode,
            'property_type_id' => $request->input('property_type_id'),
            'amenities' => $request->input('amenities', ! empty($parsed['amenities']) ? $parsed['amenities'] : null),
            'sort' => $request->input('sort', 'relevance'),
            'min_price_etb' => $request->input('min_price', $parsed['min_price_etb'] ?? null),
            'max_price_etb' => $request->input('max_price', $parsed['max_price_etb'] ?? null),
            'min_bedrooms' => $request->input('bedrooms', $parsed['min_bedrooms'] ?? null),
            'min_verification_level' => $request->boolean('verified_only') ? 1 : ($request->filled('min_verification_level') ? (int) $request->input('min_verification_level') : null),
            'ne_lat' => $request->input('ne_lat'),
            'ne_lng' => $request->input('ne_lng'),
            'sw_lat' => $request->input('sw_lat'),
            'sw_lng' => $request->input('sw_lng'),
            'center_lat' => $request->input('center_lat'),
            'center_lng' => $request->input('center_lng'),
            'radius_meters' => $request->input('radius_meters'),
        ];

        // Extract keyword terms not already fully explained by the natural-language parser (titles, codes, streets)
        $keywordTerms = $this->extractResidualSearchTerms($rawQuery, $parsed, $hasExplicitMode);
        if ($keywordTerms !== []) {
            $filters['keyword_terms'] = $keywordTerms;
        }

        // Match location keyword against dynamic location hierarchy (with title/address fallback)
        $locationKeyword = $request->input('location', $parsed['location_keyword'] ?? null);
        if ($locationKeyword) {
            $matchedLoc = Location::query()
                ->where('slug', $locationKeyword)
                ->orWhere('name_en', 'like', "%{$locationKeyword}%")
                ->orWhere('name_am', 'like', "%{$locationKeyword}%")
                ->orWhere('name_om', 'like', "%{$locationKeyword}%")
                ->first();

            if ($matchedLoc) {
                $filters['location_fallback_keyword'] = $matchedLoc->name_en ?: $locationKeyword;
                if ($matchedLoc->level === 'city') {
                    $filters['city_id'] = $matchedLoc->id;
                } elseif ($matchedLoc->level === 'subcity') {
                    $filters['subcity_id'] = $matchedLoc->id;
                } elseif ($matchedLoc->level === 'region') {
                    $filters['region_id'] = $matchedLoc->id;
                } elseif ($matchedLoc->level === 'woreda') {
                    $filters['woreda_id'] = $matchedLoc->id;
                } elseif ($matchedLoc->level === 'kebele') {
                    $filters['kebele_id'] = $matchedLoc->id;
                } else {
                    $filters['neighborhood_id'] = $matchedLoc->id;
                }
            } else {
                $filters['keyword_terms'] = array_values(array_unique(array_merge(
                    $filters['keyword_terms'] ?? [],
                    [trim((string) $locationKeyword)]
                )));
            }
        }

        // Match property type against configurable taxonomy
        $typeSlug = $request->input('property_type', $parsed['property_type_slug'] ?? null);
        if ($typeSlug) {
            $matchedType = PropertyType::query()->where('slug', $typeSlug)->first();
            if ($matchedType) {
                $filters['property_type_id'] = $matchedType->id;
            }
        }

        $propertyTypes = PropertyType::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('name_en')
            ->get(['id', 'slug', 'name_en', 'name_am', 'name_om']);

        $paginator = $searchQuery->execute($filters);
        $holdService = app(InventoryHoldService::class);
        $viewerId = Auth::id();

        $listingsData = $paginator->getCollection()->map(function (Listing $listing) use ($holdService, $viewerId): array {
            $prop = $listing->property;
            $area = (float) ($prop->land_area_sqm ?: $prop->building_area_sqm ?: 0);
            $cover = $prop->images->firstWhere('is_cover', true) ?? $prop->images->first();

            $locationName = $prop->subcity?->name_en
                ? "{$prop->subcity->name_en}, ".($prop->city?->name_en ?? 'Addis Ababa')
                : ($prop->city?->name_en ?? 'Addis Ababa, Ethiopia');

            $isExclusiveMode = in_array(strtoupper((string) $listing->transaction_mode), ['BUY', 'SALE', 'FOR_SALE', 'INVESTMENT'], true);
            $availability = $holdService->getPropertyAvailability(
                property: $prop,
                viewerUserId: $viewerId,
                startDate: null,
                endDate: null,
                accommodationUnitId: null,
                isExclusiveIntent: $isExclusiveMode,
            );

            return [
                'id' => $listing->id,
                'code' => $prop->property_code,
                'title' => $prop->title_en,
                'subcity' => $locationName,
                'price_formatted' => EtbFormatter::format($listing->price_etb),
                'compact_price' => EtbFormatter::compact($listing->price_etb),
                'price_per_sqm' => $listing->price_per_sqm_etb ? EtbFormatter::format($listing->price_per_sqm_etb).' / m²' : '—',
                'bedrooms' => (int) ($prop->bedrooms ?? 0),
                'bathrooms' => (int) ($prop->bathrooms ?? 0),
                'area_sqm' => (int) $area,
                'verification_level' => (int) ($prop->verification_level ?? 0),
                'lat' => $prop->latitude ? (float) $prop->latitude : 9.0192,
                'lng' => $prop->longitude ? (float) $prop->longitude : 38.7525,
                'transaction_mode' => strtoupper((string) $listing->transaction_mode),
                'category_code' => strtoupper((string) ($prop->category?->code ?? '')),
                'is_negotiable' => (bool) $listing->is_negotiable,
                'availability_status' => $availability['status'],
                'availability_badge' => $availability['public_badge'],
                'availability_message' => $availability['public_message'],
                'is_available' => $availability['is_available_for_viewer'],
                'url' => url("/listings/{$listing->slug}"),
                'action_url' => url("/listings/{$listing->slug}#listing-actions"),
                'image_url' => $cover ? asset('storage/'.$cover->original_sanitized_path) : null,
            ];
        })->values()->all();

        return view('marketplace.search-split-view', [
            'paginator' => $paginator,
            'listingsJson' => $listingsData,
            'filters' => $filters,
            'rawQuery' => $rawQuery,
            'propertyTypes' => $propertyTypes,
        ]);
    }

    /**
     * Extract non-structured residual keyword terms (titles, property codes, addresses) from natural queries.
     *
     * @param  array<string, mixed>  $parsed
     * @return list<string>
     */
    private function extractResidualSearchTerms(string $rawQuery, array $parsed, bool $hasExplicitMode = false): array
    {
        $trimmed = trim($rawQuery);
        if ($trimmed === '') {
            return [];
        }

        // Preserve property / listing codes verbatim (e.g. ETH-AA-BOLE-RES-00002004 or LST-2026-0001)
        if (preg_match('/^[A-Za-z0-9]+(?:-[A-Za-z0-9]+){2,}$/', $trimmed)) {
            return [$trimmed];
        }

        $hasOtherStructuredSignal = ! empty($parsed['property_type_slug'])
            || ! empty($parsed['category_code'])
            || ! empty($parsed['location_keyword'])
            || ! empty($parsed['min_bedrooms'])
            || ! empty($parsed['min_price_etb'])
            || ! empty($parsed['max_price_etb'])
            || ! empty($parsed['amenities']);

        $hasStructuredSignal = $hasOtherStructuredSignal || (! $hasExplicitMode && ! empty($parsed['transaction_mode']));

        $tokens = preg_split('/[\s,]+/u', mb_strtolower($trimmed)) ?: [];
        if (! $hasStructuredSignal) {
            return array_values(array_filter(array_unique($tokens), static fn (string $t): bool => $t !== ''));
        }

        $stopWords = [
            'in', 'at', 'on', 'with', 'for', 'of', 'the', 'a', 'an', 'to', 'by', 'from', 'near',
            'and', 'or', 'under', 'below', 'less', 'than', 'above', 'over', 'more', 'max', 'min',
            'up', 'etb', 'birr', 'million', 'm', 'thousand', 'k', 'billion', 'b',
            'bedroom', 'bedrooms', 'bed', 'beds', 'br',
            'commercial', 'residential', 'for-sale', 'ለሽያጭ', 'ለኪራይ', 'ኪራይ', 'ሽያጭ', 'ለሊዝ',
            'ሊዝ', 'በ', 'ከ', 'እስከ', 'በላይ', 'በታች', 'መኝታ', 'ሚሊዮን', 'ሺህ', 'ሺ',
        ];
        if (! $hasExplicitMode) {
            array_push($stopWords, 'buy', 'sale', 'rent', 'rental', 'lease');
        }

        $matchedPhrases = array_filter([
            str_replace('-', ' ', (string) ($parsed['property_type_slug'] ?? '')),
            str_replace('-', ' ', (string) ($parsed['location_keyword'] ?? '')),
            ...array_map(static fn (string $a): string => str_replace('-', ' ', $a), (array) ($parsed['amenities'] ?? [])),
        ]);

        foreach ($matchedPhrases as $phrase) {
            foreach (explode(' ', $phrase) as $word) {
                $w = trim($word);
                if ($w !== '') {
                    $stopWords[] = $w;
                    $stopWords[] = $w.'s';
                }
            }
        }

        // Common English/Amharic synonyms already mapped by parser (backup-generator -> generator, etc.)
        if (! empty($parsed['amenities'])) {
            $stopWords = array_merge($stopWords, ['generator', 'backup', 'parking', 'wifi', 'internet', 'fiber', 'water', 'security', 'balcony', 'garden', 'elevator']);
        }

        $residual = [];
        foreach ($tokens as $tok) {
            $clean = trim($tok, ".,!?;:\"'()[]{}");
            if ($clean === '' || in_array($clean, $stopWords, true)) {
                continue;
            }
            if (! empty($parsed['min_bedrooms']) && preg_match('/^'.(int) $parsed['min_bedrooms'].'(?:-?(?:bedrooms?|beds?|br|መኝታ))?$/ui', $clean)) {
                continue;
            }
            if ((! empty($parsed['min_price_etb']) || ! empty($parsed['max_price_etb'])) && preg_match('/^[\d,]+(?:\.\d+)?(?:m|k|b|million|thousand|billion)?$/i', $clean)) {
                continue;
            }
            // Strip "be-" Amharic prefix if matched location
            if (! empty($parsed['location_keyword']) && str_starts_with($clean, 'በ') && mb_strlen($clean) > 2) {
                continue;
            }
            $residual[] = $clean;
        }

        return array_values(array_unique($residual));
    }

    public function show(string $slug): View
    {
        $listing = Listing::query()
            ->where('slug', $slug)
            ->where('status', ListingStatus::Published->value)
            ->with(['property.images', 'property.owner', 'property.amenities', 'property.category', 'property.propertyType', 'property.city', 'property.subcity'])
            ->firstOrFail();

        $listing->increment('views_count');

        $viewer = Auth::user();
        $isListingOwner = $viewer !== null && (int) $viewer->id === (int) $listing->property?->owner_id;
        $existingOffer = ($viewer !== null && ! $isListingOwner)
            ? PropertyOffer::query()
                ->where('listing_id', $listing->id)
                ->where('buyer_user_id', $viewer->id)
                ->whereIn('status', ['submitted', 'countered', 'accepted'])
                ->latest('id')
                ->first()
            : null;

        $isExclusiveMode = in_array(strtoupper((string) $listing->transaction_mode), ['BUY', 'SALE', 'FOR_SALE', 'INVESTMENT'], true);
        $availability = app(InventoryHoldService::class)->getPropertyAvailability(
            property: $listing->property,
            viewerUserId: $viewer?->id,
            startDate: null,
            endDate: null,
            accommodationUnitId: null,
            isExclusiveIntent: $isExclusiveMode,
        );

        $similarListings = Listing::query()
            ->publiclyAvailableCatalog()
            ->where('listings.id', '!=', $listing->id)
            ->whereHas('property', function ($q) use ($listing): void {
                if ($listing->property?->subcity_id) {
                    $q->where('subcity_id', $listing->property->subcity_id);
                }
            })
            ->with(['property.images', 'property.subcity', 'property.category', 'property.propertyType'])
            ->limit(3)
            ->get();

        if ($similarListings->count() < 3) {
            $extra = Listing::query()
                ->publiclyAvailableCatalog()
                ->where('listings.id', '!=', $listing->id)
                ->whereNotIn('listings.id', $similarListings->pluck('id'))
                ->with(['property.images', 'property.subcity', 'property.category', 'property.propertyType'])
                ->limit(3 - $similarListings->count())
                ->get();
            $similarListings = $similarListings->merge($extra);
        }

        return view('marketplace.property-detail', [
            'listing' => $listing,
            'property' => $listing->property,
            'isListingOwner' => $isListingOwner,
            'existingOffer' => $existingOffer,
            'availability' => $availability,
            'similarListings' => $similarListings,
        ]);
    }
}
