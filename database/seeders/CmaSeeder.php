<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\CMA\Models\CmaNavigation;
use App\Domains\CMA\Models\CmaPage;
use App\Domains\CMA\Models\CmaSection;
use App\Domains\CMA\Models\CmaTheme;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class CmaSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Seed Granular CMA Permissions
        $permissions = [
            ['slug' => 'cma.view', 'module' => 'cma', 'description' => 'View CMA dashboard and contents'],
            ['slug' => 'cma.pages.manage', 'module' => 'cma', 'description' => 'Manage pages and sections'],
            ['slug' => 'cma.sections.manage', 'module' => 'cma', 'description' => 'Configure individual section contents'],
            ['slug' => 'cma.content.manage', 'module' => 'cma', 'description' => 'Edit text, titles and descriptions'],
            ['slug' => 'cma.media.manage', 'module' => 'cma', 'description' => 'Upload and manage media assets'],
            ['slug' => 'cma.theme.view', 'module' => 'cma', 'description' => 'View visual theme configurations'],
            ['slug' => 'cma.theme.manage', 'module' => 'cma', 'description' => 'Modify visual themes, cards, buttons and canvas'],
            ['slug' => 'cma.navigation.manage', 'module' => 'cma', 'description' => 'Manage header and footer navigation menus'],
            ['slug' => 'cma.preview', 'module' => 'cma', 'description' => 'Preview drafts with live frontend renderer'],
            ['slug' => 'cma.publish.submit', 'module' => 'cma', 'description' => 'Submit changes for publishing approval'],
            ['slug' => 'cma.publish.approve', 'module' => 'cma', 'description' => 'Approve pending content and theme publishing submissions'],
            ['slug' => 'cma.publish.execute', 'module' => 'cma', 'description' => 'Publish approved changes live'],
            ['slug' => 'company.branding.manage', 'module' => 'company', 'description' => 'Manage company logo, cover and accent branding'],
        ];

        foreach ($permissions as $perm) {
            DB::table('permissions')->updateOrInsert(
                ['slug' => $perm['slug']],
                array_merge($perm, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }

        // Attach permissions to platform_admin and super_admin
        $adminRoles = ['platform_admin', 'super_admin'];
        foreach ($adminRoles as $roleSlug) {
            $role = DB::table('roles')->where('slug', $roleSlug)->first();
            if ($role) {
                foreach ($permissions as $perm) {
                    $pRecord = DB::table('permissions')->where('slug', $perm['slug'])->first();
                    if ($pRecord) {
                        DB::table('role_permissions')->updateOrInsert([
                            'role_id' => $role->id,
                            'permission_id' => $pRecord->id,
                        ], []);
                    }
                }
            }
        }

        // Attach company.branding.manage to company_admin
        $companyAdminRole = DB::table('roles')->where('slug', 'company_admin')->first();
        $brandingPerm = DB::table('permissions')->where('slug', 'company.branding.manage')->first();
        if ($companyAdminRole && $brandingPerm) {
            DB::table('role_permissions')->updateOrInsert([
                'role_id' => $companyAdminRole->id,
                'permission_id' => $brandingPerm->id,
            ], []);
        }

        // 2. Seed Default Managed Pages
        $pages = [
            [
                'slug' => 'home',
                'name_en' => 'Homepage',
                'name_am' => 'መነሻ ገጽ',
                'name_om' => 'Fuula Duraa',
                'title_en' => 'EthioProperty — National Real Estate Marketplace & Stays',
                'title_am' => 'የኢትዮጵያ ንብረት መገበያያ እና የካርታ መፈለጊያ ስርዓት',
                'title_om' => 'Wiirtuu Qabeenya Biyyoolessa Itoophiyaa',
                'meta_description_en' => 'The National Ethiopian Real Estate Marketplace and Enterprise Property Management Platform.',
                'meta_description_am' => 'የኢትዮጵያ ብሔራዊ የሪል እስቴት መድረክ እና የንግድ ንብረት አስተዳደር ስርዓት።',
                'meta_description_om' => 'Waltajjii Gabaa Qabeenya Dhaabbataa Biyyoolessaa Itoophiyaa.',
                'status' => 'published',
                'is_system' => true,
                'published_at' => now(),
            ],
            [
                'slug' => 'listings',
                'name_en' => 'Property Listings',
                'name_am' => 'የንብረት ዝርዝር',
                'name_om' => 'Tarree Qabeenyaa',
                'title_en' => 'Browse Verified Properties in Ethiopia',
                'title_am' => 'የተረጋገጡ ንብረቶችን በኢትዮጵያ ይፈልጉ',
                'title_om' => 'Qabeenya Mirkanaaʼe Barbaadaa',
                'meta_description_en' => 'Explore verified residential, commercial, land, and short-stay listings across Ethiopia.',
                'status' => 'published',
                'is_system' => true,
                'published_at' => now(),
            ],
            [
                'slug' => 'agents',
                'name_en' => 'Certified Agents',
                'name_am' => 'የተመሰከረላቸው ወኪሎች',
                'name_om' => 'Bakka Buʼoota Mirkanaaʼan',
                'title_en' => 'Licensed Real Estate Agents & Brokers',
                'title_am' => 'ፈቃድ ያላቸው የሪል እስቴት ወኪሎች እና ደላሎች',
                'title_om' => 'Bakka Buʼoota Heeyyama Qaban',
                'meta_description_en' => 'Connect with certified, licensed real estate agents compliant with Proclamation 1357/2024.',
                'status' => 'published',
                'is_system' => true,
                'published_at' => now(),
            ],
            [
                'slug' => 'companies',
                'name_en' => 'Companies & Developers',
                'name_am' => 'ኩባንያዎች እና አልሚዎች',
                'name_om' => 'Dhaabbilee fi Misoomsitoota',
                'title_en' => 'Real Estate Companies & Verified Developers Directory',
                'title_am' => 'የሪል እስቴት ኩባንያዎች እና የተረጋገጡ አልሚዎች ማውጫ',
                'title_om' => 'Galmee Dhaabbilee fi Misoomsitoota Qabeenyaa',
                'meta_description_en' => 'Discover verified property development companies, commercial brokerages, and corporate portfolios in Ethiopia.',
                'status' => 'published',
                'is_system' => true,
                'published_at' => now(),
            ],
        ];

        foreach ($pages as $pData) {
            CmaPage::query()->updateOrCreate(
                ['slug' => $pData['slug']],
                array_merge($pData, [
                    'uuid' => (string) Str::uuid(),
                ])
            );
        }

        $homePage = CmaPage::query()->where('slug', 'home')->first();

        // 3. Seed Default Homepage Sections
        if ($homePage) {
            $sections = [
                [
                    'section_key' => 'hero',
                    'name' => 'Hero & Editorial Headline',
                    'order_index' => 1,
                    'is_enabled' => true,
                    'settings_json' => [
                        'headline_en' => 'Find Your Place in Ethiopia.',
                        'headline_am' => 'በኢትዮጵያ ውስጥ የእርስዎን ምርጥ ንብረት ያግኙ።',
                        'headline_om' => 'Ityoophiyaa Keessatti Manaafi Qabeenya Filatamaa Argadhaa.',
                        'subtitle_en' => 'Discover verified residential, commercial, and investment properties with clear pricing in Ethiopian Birr across Addis Ababa and premier cities.',
                        'subtitle_am' => 'የኢትዮጵያ ብሔራዊ የሪል እስቴት መድረክ እና የንግድ ንብረት አስተዳደር ስርዓት።',
                        'subtitle_om' => 'Waltajjii Gabaa Qabeenya Dhaabbataa Biyyoolessaa Itoophiyaa.',
                        'hero_image_url' => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=1600&q=85',
                        'cta_label_en' => 'Post Property',
                        'cta_url' => '/listings/create',
                        'show_trust_pills' => true,
                        'bg_type' => 'image',
                        'overlay_opacity' => 0.62,
                    ],
                ],
                [
                    'section_key' => 'search_capsule',
                    'name' => 'Floating Multi-Filter Search Capsule',
                    'order_index' => 2,
                    'is_enabled' => true,
                    'settings_json' => [
                        'show_buy_tab' => true,
                        'show_rent_tab' => true,
                        'show_lease_tab' => true,
                        'show_stay_tab' => true,
                        'search_btn_label_en' => 'Search Properties',
                    ],
                ],
                [
                    'section_key' => 'categories',
                    'name' => 'Property Types & Categories Grid',
                    'order_index' => 3,
                    'is_enabled' => true,
                    'settings_json' => [
                        'eyebrow_en' => 'Property Types',
                        'title_en' => 'Search By Property Requirement',
                        'title_am' => 'በንብረት ምድብ ይፈልጉ',
                        'title_om' => 'Gosa Qabeenyaan Barbaadaa',
                        'columns' => 6,
                        'show_service_cards' => true,
                    ],
                ],
                [
                    'section_key' => 'about_split',
                    'name' => 'Architectural Welcome & Trust Showcase',
                    'order_index' => 4,
                    'is_enabled' => true,
                    'settings_json' => [
                        'eyebrow_en' => 'More than a listing · Diaspora Protected',
                        'title_en' => 'A Modern Real Estate Infrastructure Built for Ethiopia.',
                        'title_am' => 'ለኢትዮጵያ የተገነባ ዘመናዊ የሪል እስቴት መሰረተ ልማት።',
                        'title_om' => 'Bu\'uura Misooma Qabeenyaa Ammayyaa Itoophiyaaf Ijaarame.',
                        'subtitle_en' => 'Compare verified title deeds, inspect neighborhoods on PostGIS satellite maps, and transact with confidence in 100% ETB.',
                        'image_1_url' => 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=900&q=85',
                        'image_2_url' => 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=900&q=85',
                        'badge_rating' => '4.9',
                        'badge_label_en' => 'Trusted Client Verification',
                        'cta_label_en' => 'Explore Properties',
                        'cta_url' => '/search',
                        'secondary_label_en' => 'Virtual Tours',
                        'secondary_url' => '/stays',
                    ],
                ],
                [
                    'section_key' => 'featured_listings',
                    'name' => 'Featured Prime Listings',
                    'order_index' => 5,
                    'is_enabled' => true,
                    'settings_json' => [
                        'eyebrow_en' => 'Live Category Preview',
                        'title_en' => 'Featured Properties',
                        'title_am' => 'ተለይተው የቀረቡ ንብረቶች',
                        'title_om' => 'Qabeenya Filataman',
                        'subtitle_en' => 'Switch by property structure to preview verified houses, villas, apartments, land plots, and short-term stays without leaving the page.',
                        'show_category_tabs' => true,
                        'max_items' => 16,
                    ],
                ],
                [
                    'section_key' => 'latest_listings',
                    'name' => 'Curated Prime Listings & Spatial Map',
                    'order_index' => 6,
                    'is_enabled' => true,
                    'settings_json' => [
                        'eyebrow_en' => 'Curated Selection',
                        'title_en' => 'Featured Prime Listings',
                        'title_am' => 'ተለይተው የቀረቡ ንብረቶች',
                        'title_om' => 'Qabeenya Filataman',
                        'subtitle_en' => 'Handpicked verified properties across prime Ethiopian residential and commercial districts.',
                        'show_map' => true,
                        'map_badge_title' => 'Curated Prime Listing',
                        'max_items' => 4,
                    ],
                ],
                [
                    'section_key' => 'statistics',
                    'name' => 'National Marketplace Intelligence Metrics',
                    'order_index' => 7,
                    'is_enabled' => true,
                    'settings_json' => [
                        'show_active_listings' => true,
                        'show_verified_agents' => true,
                        'show_sub_cities' => true,
                        'show_institutions' => true,
                    ],
                ],
                [
                    'section_key' => 'cities_showcase',
                    'name' => 'Dark Navy District & Cities Showcase',
                    'order_index' => 8,
                    'is_enabled' => true,
                    'settings_json' => [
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
                    'is_enabled' => true,
                    'settings_json' => [
                        'phrases_csv' => 'Verified Properties Across Ethiopia | 100% ETB Escrow Protection | Proclamation 1357/2024 Licensed Brokers | Ethiopian Calendar Sync',
                        'speed_seconds' => 32,
                    ],
                ],
                [
                    'section_key' => 'testimonials',
                    'name' => 'Happy Homeowners Testimonials Card',
                    'order_index' => 10,
                    'is_enabled' => true,
                    'settings_json' => [
                        'eyebrow_en' => 'Client Stories',
                        'title_en' => 'Our Happy Homeowners',
                        'title_am' => 'ደስተኛ የቤት ባለቤቶች',
                        'title_om' => 'Maamiltoota Gammadoo',
                        'side_image_url' => 'https://images.unsplash.com/photo-1600585154526-990dced4db0d?auto=format&fit=crop&w=900&q=85',
                    ],
                ],
                [
                    'section_key' => 'agents_directory',
                    'name' => 'Licensed Certified Agents Network',
                    'order_index' => 11,
                    'is_enabled' => true,
                    'settings_json' => [
                        'eyebrow_en' => 'Expert Guidance',
                        'title_en' => 'Meet Our Real Estate Team',
                        'title_am' => 'ፈቃድ ካላቸው የተመሰከረላቸው ወኪሎች ጋር ይገናኙ',
                        'title_om' => 'Bakka Buʼoota Heeyyama Qaban Waliin Wal-qunnamaa',
                        'max_items' => 6,
                    ],
                ],
                [
                    'section_key' => 'commercial_stays',
                    'name' => 'Insights, Developments & Short Stays Grid',
                    'order_index' => 12,
                    'is_enabled' => true,
                    'settings_json' => [
                        'eyebrow_en' => 'Market Insights',
                        'title_en' => 'Developments & Short-Stay Highlights',
                        'title_am' => 'የልማት ፕሮጀክቶች እና የአጭር ጊዜ ቆይታዎች',
                        'title_om' => 'Pirojektoota Misoomaa fi Turtii Gabaabaa',
                        'featured_tag_en' => 'New Development',
                        'max_items' => 4,
                    ],
                ],
                [
                    'section_key' => 'companies_directory',
                    'name' => 'Verified Brokerages & Partner Logos Strip',
                    'order_index' => 13,
                    'is_enabled' => true,
                    'settings_json' => [
                        'title_en' => 'Accredited Real Estate Partners',
                        'title_am' => 'ቀዳሚ የሪል እስቴት ኩባንያዎች እና አልሚዎች',
                        'title_om' => 'Dhaabbilee fi Misoomsitoota Qabeenyaa Ool-aanoo',
                        'max_items' => 7,
                    ],
                ],
                [
                    'section_key' => 'cta_footer',
                    'name' => 'Platform Call to Action',
                    'order_index' => 14,
                    'is_enabled' => true,
                    'settings_json' => [
                        'heading_en' => 'Ready to Find or List Your Property?',
                        'heading_am' => 'ንብረትዎን በኢትዮጵያ ብሔራዊ መረብ ላይ ይዘርዝሩ',
                        'heading_om' => 'Qabeenya Keessan Marsariitii Biyyoolessaa Irratti Galmeessaa',
                        'cta_label_en' => 'Browse All Properties',
                        'cta_label_am' => 'ንብረት ይለጥፉ',
                        'cta_label_om' => 'Qabeenya Galmeessi',
                        'cta_url' => '/search',
                        'show_newsletter' => true,
                    ],
                ],
            ];

            foreach ($sections as $sData) {
                CmaSection::query()->updateOrCreate(
                    [
                        'page_id' => $homePage->id,
                        'section_key' => $sData['section_key'],
                    ],
                    array_merge($sData, [
                        'uuid' => (string) Str::uuid(),
                    ])
                );
            }
        }

        // 4. Seed Default Active Theme (Global Scope — Apple Editorial Reference)
        $defaultThemeTokens = [
            'canvas' => [
                'target' => 'main_wrapper', // 'main_wrapper', 'whole_app', or 'body'
                'bg_type' => 'color',       // 'color', 'gradient', 'image', 'video'
                'bg_color' => '#f5f5f7',
                'gradient_from' => '#ffffff',
                'gradient_to' => '#ece8df',
                'overlay_color' => '#1d1d1f',
                'overlay_opacity' => 0.0,
                'media_url' => null,
                'media_type' => null,
                'video_duration_seconds' => 5,
                'video_loop' => true,
                'video_muted' => true,
            ],
            'cards' => [
                'property' => [
                    'bg_color' => '#ffffff',
                    'title_color' => '#1d1d1f',
                    'text_color' => '#6e6e73',
                    'price_color' => '#1d1d1f',
                    'border_color' => '#e7e7ea',
                    'border_radius' => '24px',
                    'shadow' => 'sm',
                    'hover_shadow' => 'md',
                    'media_mode' => 'image', // 'image', 'gif', 'video'
                ],
                'agent' => [
                    'bg_color' => '#ffffff',
                    'title_color' => '#1d1d1f',
                    'text_color' => '#6e6e73',
                    'badge_color' => '#315c50',
                    'border_color' => '#e7e7ea',
                    'border_radius' => '24px',
                    'shadow' => 'sm',
                    'hover_shadow' => 'md',
                ],
                'company' => [
                    'bg_color' => '#ffffff',
                    'title_color' => '#1d1d1f',
                    'text_color' => '#6e6e73',
                    'accent_color' => '#315c50',
                    'border_color' => '#e7e7ea',
                    'border_radius' => '24px',
                    'shadow' => 'sm',
                    'hover_shadow' => 'md',
                ],
            ],
            'buttons' => [
                'primary' => [
                    'bg_color' => '#dce8e2',
                    'text_color' => '#1d1d1f',
                    'hover_bg' => '#c7dbd1',
                    'hover_text' => '#1d1d1f',
                    'border_radius' => '9999px',
                    'font_weight' => '700',
                ],
                'secondary' => [
                    'bg_color' => '#ffffff',
                    'text_color' => '#1d1d1f',
                    'hover_bg' => '#f5f5f7',
                    'hover_text' => '#1d1d1f',
                    'border_radius' => '9999px',
                    'font_weight' => '600',
                ],
                'dark' => [
                    'bg_color' => '#1d1d1f',
                    'text_color' => '#ffffff',
                    'hover_bg' => '#3c3c40',
                    'hover_text' => '#ffffff',
                    'border_radius' => '9999px',
                    'font_weight' => '600',
                ],
            ],
            'typography' => [
                'font_sans' => '-apple-system, BlinkMacSystemFont, "SF Pro Display", "SF Pro Text", "DM Sans", "Noto Sans Ethiopic", "Helvetica Neue", Arial, sans-serif',
                'font_display' => '-apple-system, BlinkMacSystemFont, "SF Pro Display", "SF Pro Text", "DM Sans", "Noto Sans Ethiopic", "Helvetica Neue", Arial, sans-serif',
                'heading_color' => '#1d1d1f',
                'body_color' => '#6e6e73',
                'line_height' => '1.6',
            ],
        ];

        CmaTheme::query()->updateOrCreate(
            [
                'scope' => 'global',
                'name' => 'ERE Canonical Default Theme',
            ],
            [
                'uuid' => (string) Str::uuid(),
                'status' => 'published',
                'version' => 1,
                'is_active' => true,
                'tokens_json' => $defaultThemeTokens,
                'published_at' => now(),
            ]
        );

        // 5. Seed Default Navigation
        $navs = [
            ['location' => 'header', 'label_en' => 'Buy', 'label_am' => 'ግዛ', 'label_om' => 'Biti', 'url' => '/search?mode=BUY', 'order_index' => 1],
            ['location' => 'header', 'label_en' => 'Rent', 'label_am' => 'ተከራይ', 'label_om' => 'Kireessi', 'url' => '/search?mode=RENT', 'order_index' => 2],
            ['location' => 'header', 'label_en' => 'Lease', 'label_am' => 'ሊዝ', 'label_om' => 'Liizii', 'url' => '/search?mode=LEASE', 'order_index' => 3],
            ['location' => 'header', 'label_en' => 'Land', 'label_am' => 'መሬት', 'label_om' => 'Lafa', 'url' => '/search?category=land', 'order_index' => 4],
            ['location' => 'header', 'label_en' => 'Stays', 'label_am' => 'ቆይታዎች', 'label_om' => 'Turtii', 'url' => '/stays', 'order_index' => 5, 'badge_text' => 'Stays', 'badge_variant' => 'slate'],
            ['location' => 'header', 'label_en' => 'Projects', 'label_am' => 'ፕሮጀክቶች', 'label_om' => 'Pirojektii', 'url' => '/projects/bole-tower-residences', 'order_index' => 6, 'badge_text' => 'Projects', 'badge_variant' => 'amber'],
            ['location' => 'header', 'label_en' => 'Plans', 'label_am' => 'ዕቅዶች', 'label_om' => 'Karoora', 'url' => '/subscriptions', 'order_index' => 7, 'badge_text' => 'Pro', 'badge_variant' => 'gold'],
            ['location' => 'header', 'label_en' => 'About Us', 'label_am' => 'ስለ እኛ', 'label_om' => "Waa'ee Keenya", 'url' => '/about', 'order_index' => 8],
        ];

        foreach ($navs as $nData) {
            CmaNavigation::query()->updateOrInsert(
                [
                    'location' => $nData['location'],
                    'url' => $nData['url'],
                ],
                array_merge($nData, [
                    'uuid' => (string) Str::uuid(),
                    'is_enabled' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }
    }
}
