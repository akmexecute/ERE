<?php

declare(strict_types=1);

namespace App\Domains\AI\Services;

use App\Domains\AI\DTOs\AiGenerationResult;
use Illuminate\Support\Facades\Log;

final class AiListingCopyService
{
    public const array SUPPORTED_LOCALES = ['en', 'am', 'om'];

    public const string ENGINE_TYPE = 'deterministic_template';

    public function __construct(
        private ?AiProviderManager $providerManager = null
    ) {
        if ($this->providerManager === null && function_exists('app')) {
            try {
                $this->providerManager = app(AiProviderManager::class);
            } catch (\Throwable) {
                $this->providerManager = null;
            }
        }
    }

    public function getEngineType(): string
    {
        if ($this->providerManager && $this->providerManager->isAiEnabled()) {
            $activeId = $this->providerManager->getActiveProviderId();
            $config = $this->providerManager->getConfiguration($activeId);
            if ($config && $config->hasApiKey()) {
                return 'ai_provider';
            }
        }

        return self::ENGINE_TYPE;
    }

    public function getEngineDescription(): string
    {
        if ($this->providerManager && $this->providerManager->isAiEnabled()) {
            $activeId = $this->providerManager->getActiveProviderId();
            $config = $this->providerManager->getConfiguration($activeId);
            if ($config && $config->hasApiKey()) {
                return "Configured external AI Provider [{$activeId}] running model [{$config->selected_model}]. Automatically falls back to deterministic template upon failure.";
            }
        }

        return 'Deterministic rule-based multilingual copywriting engine (Classification B: Template/Rule-Based). Generates compliant real estate copy strictly from verified listing attributes without third-party LLM hallucinations or external API costs.';
    }

    private const array AMHARIC_LOCATIONS = [
        'addis ababa' => 'አዲስ አበባ',
        'bole' => 'ቦሌ',
        'yeka' => 'የካ',
        'kirkos' => 'ቂርቆስ',
        'arada' => 'አራዳ',
        'lideta' => 'ልደታ',
        'nifas silk' => 'ንፋስ ስልክ',
        'kolfe keranio' => 'ኮልፌ ቀራኒዮ',
        'gullele' => 'ጉለሌ',
        'akaky kaliti' => 'አቃቂ ቃሊቲ',
        'lemi kura' => 'ለሚ ኩራ',
        'hawassa' => 'ሀዋሳ',
        'adama' => 'አዳማ',
        'bahir dar' => 'ባሕር ዳር',
        'dire dawa' => 'ድሬዳዋ',
        'bishoftu' => 'ቢሾፍቱ',
    ];

    private const array OROMO_LOCATIONS = [
        'addis ababa' => 'Finfinnee',
        'bole' => 'Bolee',
        'yeka' => 'Yakkā',
        'adama' => 'Adaamaa',
        'hawassa' => 'Hawaasaa',
        'bishoftu' => 'Bishooftuu',
        'jimma' => 'Jimmaa',
    ];

    private const array AMHARIC_PROPERTY_TYPES = [
        'apartment' => 'አፓርታማ',
        'condominium' => 'ኮንዶሚኒየም',
        'villa' => 'ቪላ',
        'commercial' => 'የንግድ ሕንፃ',
        'house' => 'መኖሪያ ቤት',
        'townhouse' => 'ታውን ሃውስ',
        'land' => 'ባዶ ቦታ',
    ];

    private const array OROMO_PROPERTY_TYPES = [
        'apartment' => 'appaartamaa',
        'condominium' => 'kondominiyeemii',
        'villa' => 'viilaa',
        'commercial' => 'gamoo daldalaa',
        'house' => 'mana jireenyaa',
        'townhouse' => 'taawun haawus',
        'land' => 'lafa',
    ];

    public function generate(array $attributes, string $locale = 'en', ?int $userId = null, ?int $listingId = null): string
    {
        return $this->generateDetailed($attributes, $locale, $userId, $listingId)['description'];
    }

    /**
     * Generate property copy with full engine metadata, telemetry and automatic fallback.
     *
     * @param  array<string, mixed>  $attributes
     * @return array{
     *     description: string,
     *     locale: string,
     *     engine: string,
     *     provider: ?string,
     *     model: ?string,
     *     is_fallback: bool,
     *     fallback_reason: ?string,
     *     total_tokens: int,
     *     duration_ms: int
     * }
     */
    public function generateDetailed(array $attributes, string $locale = 'en', ?int $userId = null, ?int $listingId = null): array
    {
        $locale = strtolower(trim($locale));
        if (! in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $locale = 'en';
        }

        // Check if live AI generation is active and configured
        if ($this->providerManager && $this->providerManager->isAiEnabled()) {
            $activeId = $this->providerManager->getActiveProviderId();
            $config = $this->providerManager->getConfiguration($activeId);

            if ($config && $config->hasApiKey()) {
                try {
                    $provider = $this->providerManager->getActiveProvider();
                    if ($provider) {
                        $model = $config->selected_model ?: $provider->getDefaultModel();
                        $result = $provider->generateCopy($config->getApiKey(), $model, $attributes, $locale);

                        if ($result->success && ! empty($result->text)) {
                            $this->providerManager->recordUsage($result, $userId, $listingId);

                            return [
                                'description' => $result->text,
                                'locale' => $locale,
                                'engine' => 'ai_provider',
                                'provider' => $activeId,
                                'model' => $result->model,
                                'is_fallback' => false,
                                'fallback_reason' => null,
                                'total_tokens' => $result->totalTokens,
                                'duration_ms' => $result->durationMs,
                            ];
                        }

                        // Generation call reported failure, record fallback telemetry
                        $fallbackTelemetry = new AiGenerationResult(
                            success: false,
                            providerId: $activeId,
                            model: $model,
                            content: '',
                            promptTokens: $result->promptTokens,
                            completionTokens: $result->completionTokens,
                            totalTokens: $result->totalTokens,
                            durationMs: $result->durationMs,
                            errorType: $result->errorType ?? 'provider_failure',
                            errorMessage: $result->errorMessage,
                            isFallback: true,
                        );
                        $this->providerManager->recordUsage($fallbackTelemetry, $userId, $listingId);

                        // Fallback to deterministic template
                        $templateText = $this->generateDeterministic($attributes, $locale);

                        return [
                            'description' => $templateText,
                            'locale' => $locale,
                            'engine' => 'deterministic_template_fallback',
                            'provider' => $activeId,
                            'model' => $model,
                            'is_fallback' => true,
                            'fallback_reason' => $result->errorMessage ?? 'Provider generation call returned unsuccessful status.',
                            'total_tokens' => $result->totalTokens,
                            'duration_ms' => $result->durationMs,
                        ];
                    }
                } catch (\Throwable $e) {
                    Log::warning("AI Provider [{$activeId}] failed, falling back to deterministic template: {$e->getMessage()}");

                    $fallbackResult = new AiGenerationResult(
                        success: false,
                        providerId: $activeId,
                        model: $config->selected_model ?? 'unknown',
                        text: '',
                        isFallback: true,
                        errorType: 'exception',
                        errorMessage: $e->getMessage()
                    );
                    $this->providerManager->recordUsage($fallbackResult, $userId, $listingId);

                    $templateText = $this->generateDeterministic($attributes, $locale);

                    return [
                        'description' => $templateText,
                        'locale' => $locale,
                        'engine' => 'deterministic_template_fallback',
                        'provider' => $activeId,
                        'model' => $config->selected_model ?? 'unknown',
                        'is_fallback' => true,
                        'fallback_reason' => $e->getMessage(),
                        'total_tokens' => 0,
                        'duration_ms' => 0,
                    ];
                }
            }
        }

        // Deterministic template engine (AI disabled or provider not configured)
        $description = $this->generateDeterministic($attributes, $locale);

        return [
            'description' => $description,
            'locale' => $locale,
            'engine' => self::ENGINE_TYPE,
            'provider' => null,
            'model' => null,
            'is_fallback' => false,
            'fallback_reason' => null,
            'total_tokens' => 0,
            'duration_ms' => 0,
        ];
    }

    /**
     * Deterministic template rule-based generator.
     *
     * @param  array<string, mixed>  $attributes
     */
    public function generateDeterministic(array $attributes, string $locale = 'en'): string
    {
        $locale = strtolower(trim($locale));
        if (! in_array($locale, self::SUPPORTED_LOCALES, true)) {
            $locale = 'en';
        }

        $propertyType = $attributes['property_type'] ?? 'Property';
        $transactionMode = strtolower((string) ($attributes['transaction_mode'] ?? 'sale'));
        $city = (string) ($attributes['city'] ?? 'Addis Ababa');
        $subcity = (string) ($attributes['subcity'] ?? '');

        $bedrooms = isset($attributes['bedrooms']) && (int) $attributes['bedrooms'] > 0
            ? (int) $attributes['bedrooms']
            : null;
        $bathrooms = isset($attributes['bathrooms']) && (int) $attributes['bathrooms'] > 0
            ? (int) $attributes['bathrooms']
            : null;
        $areaSqm = isset($attributes['area_sqm']) && (float) $attributes['area_sqm'] > 0
            ? (float) $attributes['area_sqm']
            : null;
        $priceEtb = isset($attributes['price_etb']) && (float) $attributes['price_etb'] > 0
            ? (float) $attributes['price_etb']
            : null;
        $condition = strtolower((string) ($attributes['condition'] ?? 'good'));

        $features = [];
        if (! empty($attributes['has_generator'])) {
            $features[] = 'generator';
        }
        if (! empty($attributes['has_solar'])) {
            $features[] = 'solar';
        }
        if (! empty($attributes['reserve_water_tanker']) || ! empty($attributes['has_reserve_water']) || str_contains(strtolower((string) ($attributes['water_supply'] ?? '')), 'tanker')) {
            $features[] = 'water';
        }
        if (! empty($attributes['has_security'])) {
            $features[] = 'security';
        }
        if (! empty($attributes['parking_spaces']) && (int) $attributes['parking_spaces'] > 0) {
            $features[] = 'parking';
        }

        return match ($locale) {
            'am' => $this->generateAmharic($propertyType, $transactionMode, $city, $subcity, $bedrooms, $bathrooms, $areaSqm, $priceEtb, $condition, $features),
            'om' => $this->generateOromo($propertyType, $transactionMode, $city, $subcity, $bedrooms, $bathrooms, $areaSqm, $priceEtb, $condition, $features),
            default => $this->generateEnglish($propertyType, $transactionMode, $city, $subcity, $bedrooms, $bathrooms, $areaSqm, $priceEtb, $condition, $features),
        };
    }

    private function generateEnglish(
        string $propertyType,
        string $mode,
        string $city,
        string $subcity,
        ?int $bedrooms,
        ?int $bathrooms,
        ?float $areaSqm,
        ?float $priceEtb,
        string $condition,
        array $features
    ): string {
        $location = $subcity !== '' ? "{$subcity}, {$city}" : $city;
        $modeStr = $mode === 'rent' ? 'for rent' : 'for sale';
        $bedBath = [];
        if ($bedrooms) {
            $bedBath[] = "{$bedrooms}-bedroom";
        }
        if ($bathrooms) {
            $bedBath[] = "{$bathrooms}-bathroom";
        }
        $roomDesc = ! empty($bedBath) ? implode(', ', $bedBath).' ' : '';

        $conditionMap = [
            'brand_new' => 'brand new condition',
            'excellent' => 'excellent condition',
            'needs_renovation' => 'renovation potential',
            'good' => 'well-maintained condition',
        ];
        $condStr = $conditionMap[$condition] ?? 'good condition';

        $parts = [];
        $parts[] = "Presenting this {$roomDesc}{$propertyType} {$modeStr} situated in {$location}.";

        if ($areaSqm) {
            $parts[] = "The residence spans approximately {$areaSqm} m² of functional space in {$condStr}.";
        }

        $featureLabels = [];
        foreach ($features as $f) {
            $featureLabels[] = match ($f) {
                'generator' => 'standby generator',
                'solar' => 'solar energy backup',
                'water' => 'dedicated water storage reservoir',
                'security' => '24/7 security arrangement',
                'parking' => 'dedicated vehicular parking',
                default => null,
            };
        }
        $featureLabels = array_filter($featureLabels);
        if (! empty($featureLabels)) {
            $parts[] = 'Key amenities include '.implode(', ', $featureLabels).'.';
        }

        if ($priceEtb) {
            $formattedPrice = number_format($priceEtb, 2);
            $parts[] = "Listed at ETB {$formattedPrice}. Inquiries and viewings are welcome.";
        }

        return implode(' ', $parts);
    }

    private function generateAmharic(
        string $propertyType,
        string $mode,
        string $city,
        string $subcity,
        ?int $bedrooms,
        ?int $bathrooms,
        ?float $areaSqm,
        ?float $priceEtb,
        string $condition,
        array $features
    ): string {
        $cityAm = self::AMHARIC_LOCATIONS[strtolower($city)] ?? $city;
        $subcityAm = self::AMHARIC_LOCATIONS[strtolower($subcity)] ?? $subcity;
        $location = $subcityAm !== '' ? "{$subcityAm}፣ {$cityAm}" : $cityAm;

        $typeAm = self::AMHARIC_PROPERTY_TYPES[strtolower($propertyType)] ?? $propertyType;
        $modeStr = $mode === 'rent' ? 'ለኪራይ' : 'ለሽያጭ';

        $bedBath = [];
        if ($bedrooms) {
            $bedBath[] = "{$bedrooms} መኝታ";
        }
        if ($bathrooms) {
            $bedBath[] = "{$bathrooms} መታጠቢያ";
        }
        $roomDesc = ! empty($bedBath) ? implode(' እና ', $bedBath).' ያለው ' : '';

        $condMap = [
            'brand_new' => 'በአዲስ ሁኔታ ላይ የሚገኝ',
            'excellent' => 'በጣም ምርጥ ቁመና ላይ ያለ',
            'needs_renovation' => 'ማሻሻያ የሚፈልግ',
            'good' => 'በጥሩ ሁኔታ የተያዘ',
        ];
        $condStr = $condMap[$condition] ?? 'በጥሩ ይዞታ ላይ ያለ';

        $parts = [];
        $parts[] = "በ{$location} የሚገኝ {$roomDesc}{$typeAm} {$modeStr} ቀርቧል።";

        if ($areaSqm) {
            $parts[] = "ጠቅላላ ስፋቱ {$areaSqm} ካሬ ሜትር ሲሆን {$condStr} ነው።";
        }

        $featureLabels = [];
        foreach ($features as $f) {
            $featureLabels[] = match ($f) {
                'generator' => 'የመጠባበቂያ ጀነሬተር',
                'solar' => 'የፀሐይ ብርሃን ኃይል ሥርዓት',
                'water' => 'የውሃ ማጠራቀሚያ ታንከር',
                'security' => 'የጥበቃ አገልግሎት',
                'parking' => 'የመኪና ማቆሚያ ስፍራ',
                default => null,
            };
        }
        $featureLabels = array_filter($featureLabels);
        if (! empty($featureLabels)) {
            $parts[] = 'ከተካተቱት አገልግሎቶች ውስጥ '.implode('፣ ', $featureLabels).' ይገኙበታል።';
        }

        if ($priceEtb) {
            $formattedPrice = number_format($priceEtb, 2);
            $parts[] = "የተጠየቀው ዋጋ {$formattedPrice} የኢትዮጵያ ብር ነው። ለተጨማሪ መረጃ እና ጉብኝት ይደውሉ።";
        }

        return implode(' ', $parts);
    }

    private function generateOromo(
        string $propertyType,
        string $mode,
        string $city,
        string $subcity,
        ?int $bedrooms,
        ?int $bathrooms,
        ?float $areaSqm,
        ?float $priceEtb,
        string $condition,
        array $features
    ): string {
        $cityOm = self::OROMO_LOCATIONS[strtolower($city)] ?? $city;
        $subcityOm = self::OROMO_LOCATIONS[strtolower($subcity)] ?? $subcity;
        $location = $subcityOm !== '' ? "{$subcityOm}, {$cityOm}" : $cityOm;

        $typeOm = self::OROMO_PROPERTY_TYPES[strtolower($propertyType)] ?? $propertyType;
        $modeStr = $mode === 'rent' ? 'kireeffachuuf' : 'gurgurtaaf';

        $bedBath = [];
        if ($bedrooms) {
            $bedBath[] = "kutaa ciisichaa {$bedrooms}";
        }
        if ($bathrooms) {
            $bedBath[] = "kutaa dhiqannaa {$bathrooms}";
        }
        $roomDesc = ! empty($bedBath) ? implode(' fi ', $bedBath).' kan qabu ' : '';

        $condMap = [
            'brand_new' => 'haaraa haala gaarii irra jiru',
            'excellent' => 'haala baayʼee gaarii keessa kan jiru',
            'needs_renovation' => 'haaromsa kan barbaadu',
            'good' => 'sirriitti kan eegame',
        ];
        $condStr = $condMap[$condition] ?? 'haala gaariin kan jiru';

        $parts = [];
        $parts[] = "Bakka {$location} keessatti kan argamu {$roomDesc}{$typeOm} {$modeStr} dhiyaateera.";

        if ($areaSqm) {
            $parts[] = "Balʼinni isaa gara {$areaSqm} m² taʼa, akkasumas {$condStr}.";
        }

        $featureLabels = [];
        foreach ($features as $f) {
            $featureLabels[] = match ($f) {
                'generator' => 'jenereetara ifaa',
                'solar' => 'soolaara humna aduu',
                'water' => 'taankii bishaanii',
                'security' => 'eegumsa nagaa',
                'parking' => 'bakka dhaabbata konkolaataa',
                default => null,
            };
        }
        $featureLabels = array_filter($featureLabels);
        if (! empty($featureLabels)) {
            $parts[] = 'Tajaajiloota keessatti '.implode(', ', $featureLabels).' ni argamu.';
        }

        if ($priceEtb) {
            $formattedPrice = number_format($priceEtb, 2);
            $parts[] = "Gatiin dhiyaate ETB {$formattedPrice}. Odeeffannoo dabalataaf nu qunnamaa.";
        }

        return implode(' ', $parts);
    }
}
