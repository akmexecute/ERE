<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (! Schema::hasTable('cma_pages') || ! Schema::hasTable('cma_sections')) {
            return;
        }

        $homePage = DB::table('cma_pages')->where('slug', 'home')->first();
        if (! $homePage) {
            return;
        }

        $newSections = [
            [
                'section_key' => 'about_split',
                'name' => 'Architectural Welcome & Trust Showcase',
                'order_index' => 4,
                'settings' => [
                    'eyebrow_en' => 'More than a listing · Diaspora Protected',
                    'title_en' => 'A Modern Real Estate Infrastructure Built for Ethiopia.',
                    'title_am' => 'ለኢትዮጵያ የተገነባ ዘመናዊ የሪል እስቴት መሰረተ ልማት።',
                    'title_om' => 'Bu\'uura Misooma Qabeenyaa Ammayyaa Itoophiyaaf Ijaarame.',
                    'subtitle_en' => 'Compare verified title deeds, inspect neighborhoods on PostGIS satellite maps, and transact with confidence in 100% ETB.',
                    'image_1_url' => 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=900&q=85',
                    'image_2_url' => 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=900&q=85',
                    'badge_rating' => '4.9 ★',
                    'badge_label_en' => 'Trusted Client Verification',
                    'cta_label_en' => 'Explore Properties',
                    'cta_url' => '/search',
                    'secondary_label_en' => 'Virtual Tours',
                    'secondary_url' => '/stays',
                ],
            ],
            [
                'section_key' => 'cities_showcase',
                'name' => 'Dark Navy District & Cities Showcase',
                'order_index' => 8,
                'settings' => [
                    'eyebrow_en' => 'Prime Hubs',
                    'title_en' => 'Addis Ababa District Guide',
                    'title_am' => 'የአዲስ አበባ ተመራጭ አካባቢዎች መመሪያ',
                    'title_om' => 'Qajeelcha Kutaalee Magaalaa Finfinnee',
                    'max_items' => 5,
                ],
            ],
            [
                'section_key' => 'marquee_banner',
                'name' => 'Animated Orange Ticker Marquee',
                'order_index' => 9,
                'settings' => [
                    'phrases_csv' => 'Verified Properties Across Ethiopia | 100% ETB Escrow Protection | Proclamation 1357/2024 Licensed Brokers | Ethiopian Calendar Sync',
                    'speed_seconds' => 32,
                ],
            ],
            [
                'section_key' => 'testimonials',
                'name' => 'Happy Homeowners Testimonials Card',
                'order_index' => 10,
                'settings' => [
                    'eyebrow_en' => 'Client Stories',
                    'title_en' => 'Our Happy Homeowners',
                    'title_am' => 'ደስተኛ የቤት ባለቤቶች',
                    'title_om' => 'Maamiltoota Gammadoo',
                    'side_image_url' => 'https://images.unsplash.com/photo-1600585154526-990dced4db0d?auto=format&fit=crop&w=900&q=85',
                ],
            ],
        ];

        $now = now();
        foreach ($newSections as $sec) {
            $exists = DB::table('cma_sections')
                ->where('page_id', $homePage->id)
                ->where('section_key', $sec['section_key'])
                ->exists();

            if (! $exists) {
                DB::table('cma_sections')->insert([
                    'uuid' => (string) Str::uuid(),
                    'page_id' => $homePage->id,
                    'section_key' => $sec['section_key'],
                    'name' => $sec['name'],
                    'order_index' => $sec['order_index'],
                    'is_enabled' => true,
                    'settings_json' => json_encode($sec['settings']),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasTable('cma_sections')) {
            return;
        }

        DB::table('cma_sections')
            ->whereIn('section_key', ['about_split', 'cities_showcase', 'marquee_banner', 'testimonials'])
            ->delete();
    }
};
