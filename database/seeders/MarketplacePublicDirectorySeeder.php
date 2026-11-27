<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Domains\Agency\Models\AgentProfile;
use App\Domains\Company\Models\Company;
use App\Domains\Company\Models\CompanyBranch;
use App\Domains\Listing\Models\Listing;
use App\Domains\Location\Models\Location;
use App\Domains\Property\Models\Property;
use App\Domains\Property\Models\PropertyCategory;
use App\Domains\Property\Models\PropertyType;
use App\Domains\User\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

final class MarketplacePublicDirectorySeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::first() ?? User::query()->create([
            'uuid' => (string) Str::uuid(),
            'name' => 'ERE System Admin',
            'phone' => '+251911000000',
            'status' => 'active',
        ]);

        $addis = Location::where('slug', 'addis-ababa')->first();
        $bole = Location::where('slug', 'bole')->first();
        $kirkos = Location::where('slug', 'kirkos')->first();

        // 1. Abyssinia Premier Brokerage PLC (Agency)
        $agency = Company::query()->firstOrCreate(
            ['trade_name' => 'Abyssinia Premier Brokerage'],
            [
                'uuid' => (string) Str::uuid(),
                'owner_user_id' => $admin->id,
                'legal_name' => 'Abyssinia Premier Real Estate Brokerage PLC',
                'slug' => 'abyssinia-premier-brokerage',
                'company_type' => 'agency',
                'tin_number' => '0049281723',
                'trade_registration_number' => 'AA/BOL/14/2016/9821',
                'license_number' => 'RE-BRK-AA-2024-0012',
                'verification_level' => 3,
                'status' => 'verified',
                'is_verified' => true,
                'brand_accent_color' => '#0F766E', // Deep Teal
                'description_en' => 'Full-service certified Ethiopian real estate brokerage specializing in diaspora acquisitions, corporate relocations, and verified title conveyancing.',
                'description_am' => 'በዲያስፖራ ግዢዎች፣ በድርጅቶች ዝውውር እና በተረጋገጡ የባለቤትነት ማረጋገጫዎች ላይ የተካነ ሙሉ አገልግሎት የሚሰጥ የተረጋገጠ የኢትዮጵያ ሪል እስቴት ደላላ።',
                'description_om' => 'Bittaa qabeenyaa diyaaspooraa, jijjiirraa korporeetii fi mirkaneessa ragaa abbaa qabeenyummaa irratti kan xiyyeeffate tajaajila guutuu kan kennu.',
                'email' => 'contact@abyssiniaproperties.et',
                'phone' => '+251116634567',
                'website' => 'https://abyssiniaproperties.et',
                'headquarters_address' => 'Africa Avenue, Bole Medhanialem, Addis Ababa',
            ]
        );

        // 2. Sheger Asset & Property Management (Property Management)
        $propMgmt = Company::query()->firstOrCreate(
            ['trade_name' => 'Sheger Asset & Property Management'],
            [
                'uuid' => (string) Str::uuid(),
                'owner_user_id' => $admin->id,
                'legal_name' => 'Sheger Asset & Property Management Services PLC',
                'slug' => 'sheger-asset-management',
                'company_type' => 'property_management',
                'tin_number' => '0081294821',
                'trade_registration_number' => 'AA/KRK/08/2023/1109',
                'license_number' => 'RE-MGT-AA-2024-0089',
                'verification_level' => 2,
                'status' => 'verified',
                'is_verified' => true,
                'brand_accent_color' => '#1E3A8A', // Deep Blue
                'description_en' => 'Institutional portfolio management, commercial leasing, and automated rent collection for residential towers across Addis Ababa and Hawassa.',
                'description_am' => 'በአዲስ አበባ እና በሀዋሳ ላሉ የመኖሪያ ህንፃዎች ተቋማዊ የፖርትፎሊዮ አስተዳደር፣ የንግድ ኪራይ እና አውቶማቲክ የኪራይ አሰባሰብ አገልግሎት።',
                'description_om' => 'Finfinnee fi Hawaasaatti bulchiinsa qabeenyaa, kireessa daldalaa fi sassaabbii kaffaltii kireeffamaa ammayyeessuu.',
                'email' => 'info@shegerassets.et',
                'phone' => '+251115509876',
                'website' => 'https://shegerassets.et',
                'headquarters_address' => 'Kazanchis Business District, Kirkos Subcity, Addis Ababa',
            ]
        );

        // 3. Entoto Heights Developments (Developer)
        $developer = Company::query()->firstOrCreate(
            ['trade_name' => 'Entoto Heights Luxury Developments'],
            [
                'uuid' => (string) Str::uuid(),
                'owner_user_id' => $admin->id,
                'legal_name' => 'Entoto Heights Real Estate Developers S.C.',
                'slug' => 'entoto-heights-developments',
                'company_type' => 'developer',
                'tin_number' => '0039182371',
                'trade_registration_number' => 'AA/ENT/02/2021/4412',
                'license_number' => 'RE-DEV-FED-2023-0004',
                'verification_level' => 3,
                'status' => 'verified',
                'is_verified' => true,
                'brand_accent_color' => '#9333EA', // Luxury Purple
                'description_en' => 'Pioneering sustainable luxury residential estates, gated communities, and ecological hill-view villas overlooking Addis Ababa.',
                'description_am' => 'አዲስ አበባን የሚመለከቱ ዘላቂ የቅንጦት መኖሪያ ቤቶችን፣ የተከለሉ መንደሮችን እና የተፈጥሮ ተራራማ ቪላዎችን የሚያለማ ግንባር ቀደም አልሚ።',
                'description_om' => 'Gamoo qananii fi viillaa ammayyaa eegumsa qabu Finfinnee irratti kan ijaaru dhaabbata misoomaa beekamaa.',
                'email' => 'sales@entotoheights.et',
                'phone' => '+251111567890',
                'website' => 'https://entotoheights.et',
                'headquarters_address' => 'Entoto Road, Gulele Subcity, Addis Ababa',
            ]
        );

        // 4. Branches
        $hqBranch = CompanyBranch::query()->firstOrCreate(
            ['branch_code' => 'APB-HQ-AA'],
            [
                'uuid' => (string) Str::uuid(),
                'company_id' => $agency->id,
                'name_en' => 'Bole Medhanialem Head Office',
                'name_am' => 'ቦሌ መድኃኔዓለም ዋና ቢሮ',
                'name_om' => 'Waajjira Guddaa Boolee Medhaanialam',
                'is_head_office' => true,
                'city_id' => $addis?->id,
                'subcity_id' => $bole?->id,
                'phone' => '+251116634567',
                'email' => 'hq@abyssiniaproperties.et',
                'address_line' => 'Bole Medhanialem, Behind Edna Mall',
                'is_active' => true,
            ]
        );

        $shegerHq = CompanyBranch::query()->firstOrCreate(
            ['branch_code' => 'SAPM-HQ-KZ'],
            [
                'uuid' => (string) Str::uuid(),
                'company_id' => $propMgmt->id,
                'name_en' => 'Kazanchis Executive Branch',
                'name_am' => 'ካዛንቺስ ዋና ቢሮ',
                'name_om' => 'Waajjira Kaazaanchiis',
                'is_head_office' => true,
                'city_id' => $addis?->id,
                'subcity_id' => $kirkos?->id,
                'phone' => '+251115509876',
                'email' => 'kazanchis@shegerassets.et',
                'address_line' => 'UN Economic Commission Avenue, Kazanchis',
                'is_active' => true,
            ]
        );

        // 5. Licensed Real Estate Agents (Proclamation No. 1357/2024 Compliance)
        $agentsData = [
            [
                'name' => 'Tewodros Kassahun',
                'phone' => '+251911881122',
                'code' => 'AGT-ETH-000186',
                'license' => 'LIC-MOU-2024-9903',
                'specialization' => 'luxury_residential',
                'years_experience' => 8,
                'company_id' => $agency->id,
                'branch_id' => $hqBranch->id,
                'average_rating' => 4.90,
                'reviews_count' => 38,
                'active_listings_count' => 12,
                'closed_deals_count' => 47,
                'bio_en' => 'Senior Broker specializing in premium villas, penthouses, and gated compounds in Bole, Old Airport, and CMC.',
                'bio_am' => 'በቦሌ፣ በድሮ አውሮፕላን ማረፊያ እና በሲኤምሲ በሚገኙ ቪላዎች እና የቅንጦት አፓርታማዎች ላይ የተካነ ከፍተኛ የሪል እስቴት ደላላ።',
                'bio_om' => 'Boolee, Daandii Xiyyaaraa Dullachaafi CMC keessatti viillaafi gamoo qananii irratti bakka bu\'aa olaanaa.',
            ],
            [
                'name' => 'Hiwot Mengistu',
                'phone' => '+251912334455',
                'code' => 'AGT-ETH-000210',
                'license' => 'LIC-MOU-2024-8841',
                'specialization' => 'commercial_and_offices',
                'years_experience' => 6,
                'company_id' => $agency->id,
                'branch_id' => $hqBranch->id,
                'average_rating' => 4.85,
                'reviews_count' => 24,
                'active_listings_count' => 9,
                'closed_deals_count' => 31,
                'bio_en' => 'Corporate commercial advisor focused on grade-A office spaces, bank branches, and retail hubs along Churchill and Bole Road.',
                'bio_am' => 'በቸርችል እና በቦሌ መንገድ ላይ ባሉ የቢሮ ቦታዎች፣ የባንክ ቅርንጫፎች እና የንግድ ማዕከላት ላይ የሚያማክር የንግድ ሪል እስቴት አማካሪ።',
                'bio_om' => 'Gamoo daldalaa, waajjiraalee baankii fi suuqiiwwan gurguddoo irratti gorsituu seera qabeettii.',
            ],
            [
                'name' => 'Dawit Girma',
                'phone' => '+251913778899',
                'code' => 'AGT-ETH-000305',
                'license' => 'LIC-MOU-2025-1022',
                'specialization' => 'land_and_development',
                'years_experience' => 11,
                'company_id' => $developer->id,
                'branch_id' => $hqBranch->id,
                'average_rating' => 4.95,
                'reviews_count' => 52,
                'active_listings_count' => 15,
                'closed_deals_count' => 64,
                'bio_en' => 'Land transaction specialist and legal title analyst with expertise in leasehold conveyancing and master-planned plots in Sheger and Lebu.',
                'bio_am' => 'በሊዝ ይዞታ ዝውውር እና በሸገርና ለቡ ዋና የፕሎት ቦታዎች ላይ ልምድ ያለው የመሬት ግብይት ባለሙያ እና የባለቤትነት ሰነድ ተንታኝ።',
                'bio_om' => 'Lafaa fi ragaa qabeenyaa irratti ogeessa ol\'aanaa daldala lafaa fi misooma Shegger keessatti qabu.',
            ],
            [
                'name' => 'Bethlehem Haile',
                'phone' => '+251914226677',
                'code' => 'AGT-ETH-000412',
                'license' => 'LIC-MOU-2024-7719',
                'specialization' => 'short_stays_and_rentals',
                'years_experience' => 4,
                'company_id' => $propMgmt->id,
                'branch_id' => $shegerHq->id,
                'average_rating' => 4.78,
                'reviews_count' => 19,
                'active_listings_count' => 7,
                'closed_deals_count' => 22,
                'bio_en' => 'Short-stay operations supervisor and property manager managing serviced apartments in Kazanchis diplomatic quarter.',
                'bio_am' => 'በካዛንቺስ የዲፕሎማቲክ ሰፈር ውስጥ የሚገኙ አገልግሎት የተሟላላቸውን አፓርታማዎች የሚያስተዳድር የአጭር ጊዜ ማረፊያ ሱፐርቫይዘር።',
                'bio_om' => 'Kaazaanchiis naannoo dippilomaatotaatti tajaajila boqonnaa gabaabaa fi bulchiinsa manneenii kan to\'attu.',
            ],
        ];

        foreach ($agentsData as $agentItem) {
            $agentUser = User::query()->firstOrCreate(
                ['phone' => $agentItem['phone']],
                [
                    'uuid' => (string) Str::uuid(),
                    'name' => $agentItem['name'],
                    'status' => 'active',
                    'verification_level' => 2,
                ]
            );

            $profile = AgentProfile::query()->firstOrCreate(
                ['agent_code' => $agentItem['code']],
                [
                    'uuid' => (string) Str::uuid(),
                    'user_id' => $agentUser->id,
                    'company_id' => $agentItem['company_id'],
                    'branch_id' => $agentItem['branch_id'],
                    'license_number' => $agentItem['license'],
                    'specialization' => $agentItem['specialization'],
                    'years_experience' => $agentItem['years_experience'],
                    'average_rating' => $agentItem['average_rating'],
                    'reviews_count' => $agentItem['reviews_count'],
                    'active_listings_count' => $agentItem['active_listings_count'],
                    'closed_deals_count' => $agentItem['closed_deals_count'],
                    'is_verified_agent' => true,
                    'status' => 'verified',
                    'bio_en' => $agentItem['bio_en'],
                    'bio_am' => $agentItem['bio_am'],
                    'bio_om' => $agentItem['bio_om'],
                ]
            );

            // Assign existing published listings to agent if available
            $unassignedListings = Listing::query()->whereNull('published_by_user_id')->take(3)->get();
            foreach ($unassignedListings as $listing) {
                $listing->update([
                    'published_by_user_id' => $agentUser->id,
                    'company_id' => $agentItem['company_id'],
                ]);
            }

            // Ensure every agent has at least one published listing
            if ($profile->listings()->where('status', 'published')->count() === 0) {
                $category = PropertyCategory::first();
                $type = PropertyType::first();

                $propIndex = (int) $profile->id;
                $mode = ($propIndex % 2 === 0) ? 'RENT' : 'BUY';
                $price = ($mode === 'RENT') ? 75000 : 18500000;

                $property = Property::query()->create([
                    'uuid' => (string) Str::uuid(),
                    'property_code' => 'PRP-ETH-'.str_pad((string) (100 + $propIndex), 6, '0', STR_PAD_LEFT),
                    'owner_id' => $agentUser->id,
                    'company_id' => $agentItem['company_id'],
                    'branch_id' => $agentItem['branch_id'],
                    'category_id' => $category?->id ?? 1,
                    'property_type_id' => $type?->id ?? 1,
                    'city_id' => $addis?->id,
                    'subcity_id' => $bole?->id,
                    'title_en' => "Luxury {$agentItem['specialization']} in Bole",
                    'title_am' => 'በቦሌ የሚገኝ ዘመናዊ መኖሪያ ቤት',
                    'title_om' => 'Mana Qananii Boolee Keessatti Argamu',
                    'description_en' => "Spacious prime property marketed by {$agentItem['name']}.",
                    'description_am' => 'በተረጋገጠ ወኪል የሚሸጥ ወይም የሚከራይ ምርጥ ቤት።',
                    'description_om' => "Mana qananii fi mijataa bakka bu'aa seera qabeessaan dhiyaate.",
                    'status' => 'available',
                    'verification_level' => 3,
                    'bedrooms' => 3,
                    'bathrooms' => 2,
                    'building_area_sqm' => 220,
                    'latitude' => 9.0025 + ($propIndex * 0.005),
                    'longitude' => 38.7845 + ($propIndex * 0.005),
                ]);

                Listing::query()->create([
                    'uuid' => (string) Str::uuid(),
                    'listing_code' => 'LST-ETH-'.str_pad((string) (500 + $propIndex), 6, '0', STR_PAD_LEFT),
                    'slug' => 'luxury-property-bole-'.$propIndex,
                    'property_id' => $property->id,
                    'published_by_user_id' => $agentUser->id,
                    'company_id' => $agentItem['company_id'],
                    'listing_type_id' => ($mode === 'RENT' ? 2 : 1),
                    'transaction_mode' => $mode,
                    'price_etb' => $price,
                    'currency' => 'ETB',
                    'status' => 'published',
                    'quality_score' => 95,
                    'is_featured' => true,
                    'published_at' => now(),
                ]);
            }
        }
    }
}
