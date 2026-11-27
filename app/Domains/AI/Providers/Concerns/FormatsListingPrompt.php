<?php

declare(strict_types=1);

namespace App\Domains\AI\Providers\Concerns;

trait FormatsListingPrompt
{
    protected function buildSystemInstruction(string $locale): string
    {
        $langName = match ($locale) {
            'am' => 'Amharic (አማርኛ)',
            'om' => 'Afaan Oromo',
            default => 'English',
        };

        return "You are a specialized real estate copywriting assistant for the Ethiopian Real Estate Marketplace (EthioProperty / ERE).\n"
            ."CRITICAL ACCURACY INSTRUCTIONS:\n"
            ."1. Generate an authentic, professional marketing description strictly using the verified property details supplied.\n"
            ."2. DO NOT invent room counts, facilities, nearby landmarks, or legal claims not provided in the input.\n"
            ."3. Generation is strictly constrained to the supplied property attributes. Output must be factual and truthful.\n"
            ."4. Write the description entirely in {$langName}.\n"
            ."5. Keep the tone refined, welcoming, and concise (under 250 words).\n"
            ."6. Comply with Ethiopian Real Estate Proclamation No. 1357/2024 by avoiding misleading investment guarantees.\n"
            .'NOTE: AI output is an initial marketing draft and must be reviewed by the listing creator before publication.';
    }

    protected function buildUserPrompt(array $attributes, string $locale): string
    {
        $lines = ['Property attributes for listing copy:'];
        if (! empty($attributes['property_type'])) {
            $lines[] = '- Type: '.$attributes['property_type'];
        }
        if (! empty($attributes['transaction_mode'])) {
            $lines[] = '- Mode: '.($attributes['transaction_mode'] === 'rent' ? 'For Rent' : 'For Sale');
        }
        if (! empty($attributes['city'])) {
            $lines[] = '- City: '.$attributes['city'];
        }
        if (! empty($attributes['subcity'])) {
            $lines[] = '- Sub-city: '.$attributes['subcity'];
        }
        if (! empty($attributes['bedrooms'])) {
            $lines[] = '- Bedrooms: '.$attributes['bedrooms'];
        }
        if (! empty($attributes['bathrooms'])) {
            $lines[] = '- Bathrooms: '.$attributes['bathrooms'];
        }
        if (! empty($attributes['area_sqm'])) {
            $lines[] = '- Area: '.$attributes['area_sqm'].' m²';
        }
        if (! empty($attributes['price_etb'])) {
            $lines[] = '- Price: ETB '.number_format((float) $attributes['price_etb'], 2);
        }
        if (! empty($attributes['condition'])) {
            $lines[] = '- Condition: '.str_replace('_', ' ', (string) $attributes['condition']);
        }

        $amenities = [];
        if (! empty($attributes['has_generator'])) {
            $amenities[] = 'Standby Generator Infrastructure';
        }
        if (! empty($attributes['has_solar'])) {
            $amenities[] = 'Solar Energy Backup System';
        }
        if (! empty($attributes['has_reserve_water']) || ! empty($attributes['reserve_water_tanker'])) {
            $amenities[] = 'Dedicated Reserve Water Tanker';
        }
        if (! empty($attributes['has_security'])) {
            $amenities[] = '24/7 Security Arrangement';
        }
        if (! empty($attributes['parking_spaces'])) {
            $amenities[] = $attributes['parking_spaces'].' Dedicated Parking Space(s)';
        }

        if (! empty($amenities)) {
            $lines[] = '- Verified Amenities: '.implode(', ', $amenities);
        }

        $lines[] = "\nGenerate the listing description now in plain text without markdown headings.";

        return implode("\n", $lines);
    }
}
