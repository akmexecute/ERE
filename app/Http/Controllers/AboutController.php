<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Agency\Models\AgentProfile;
use App\Domains\Company\Models\Company;
use App\Domains\Developer\Models\DevelopmentProject;
use App\Domains\Listing\Enums\ListingStatus;
use App\Domains\Listing\Models\Listing;
use App\Domains\Location\Models\Location;
use App\Domains\Property\Models\Property;
use App\Domains\Review\Models\StayReview;
use App\Domains\Support\Models\ContactInquiry;
use App\Domains\User\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Serves the unified About Us, Contact Us, and FAQ showcase hub backed by live platform metrics.
 */
final class AboutController extends Controller
{
    /**
     * Display the public About Us page containing About Us, Contact Us, and FAQ sticky chapters.
     */
    public function show(): View
    {
        $hasListings = Schema::hasTable('listings') && Schema::hasTable('properties');

        $modeCounts = ['BUY' => 0, 'RENT' => 0, 'LEASE' => 0, 'STAY' => 0];
        $landListingsCount = 0;
        $projectsCount = Schema::hasTable('development_projects') ? DevelopmentProject::query()->count() : 0;
        $totalPublished = 0;

        if ($hasListings) {
            $rawCounts = Listing::query()
                ->publiclyAvailableCatalog()
                ->select('transaction_mode', DB::raw('count(*) as count'))
                ->groupBy('transaction_mode')
                ->pluck('count', 'transaction_mode')
                ->all();

            $modeCounts = [
                'BUY' => (int) ($rawCounts['BUY'] ?? 0),
                'RENT' => (int) ($rawCounts['RENT'] ?? 0),
                'LEASE' => (int) ($rawCounts['LEASE'] ?? 0),
                'STAY' => (int) ($rawCounts['STAY'] ?? 0),
            ];

            $totalPublished = Listing::query()->publiclyAvailableCatalog()->count();

            $landListingsCount = (int) DB::table('listings')
                ->join('properties', 'listings.property_id', '=', 'properties.id')
                ->join('property_categories', 'properties.category_id', '=', 'property_categories.id')
                ->where('listings.status', ListingStatus::Published->value)
                ->where('property_categories.code', 'LND')
                ->whereNull('listings.deleted_at')
                ->whereNull('properties.deleted_at')
                ->count();
        }

        $stats = [
            'published_listings' => $totalPublished,
            'verified_properties' => Schema::hasTable('properties')
                ? Property::query()->where('verification_level', '>=', 1)->count()
                : 0,
            'active_locations' => Schema::hasTable('locations')
                ? Location::query()->whereIn('level', ['city', 'subcity'])->count()
                : 0,
            'registered_companies' => Schema::hasTable('companies') ? Company::query()->count() : 0,
            'verified_agents' => Schema::hasTable('agent_profiles')
                ? AgentProfile::query()->where('status', 'active')->count()
                : 0,
            'development_projects' => $projectsCount,
            'registered_users' => Schema::hasTable('users') ? User::query()->where('status', 'active')->count() : 0,
        ];

        $fallbackGallery = [
            [
                'url' => 'https://images.unsplash.com/photo-1600585154340-be6161a56a0c?auto=format&fit=crop&w=900&q=85',
                'title' => 'Bole Luxury Villa Corridor',
                'link' => route('marketplace.search', ['mode' => 'BUY']),
            ],
            [
                'url' => 'https://images.unsplash.com/photo-1600607687939-ce8a6c25118c?auto=format&fit=crop&w=900&q=85',
                'title' => 'Kazanchis Executive Interior',
                'link' => route('marketplace.search', ['mode' => 'RENT']),
            ],
            [
                'url' => 'https://images.unsplash.com/photo-1600596542815-ffad4c1539a9?auto=format&fit=crop&w=900&q=85',
                'title' => 'Sarbet Contemporary Residence',
                'link' => route('marketplace.search'),
            ],
            [
                'url' => 'https://images.unsplash.com/photo-1600566753086-00f18fb6b3ea?auto=format&fit=crop&w=900&q=85',
                'title' => 'Old Airport Architectural Villa',
                'link' => route('marketplace.search'),
            ],
            [
                'url' => 'https://images.unsplash.com/photo-1600585154526-990dced4db0d?auto=format&fit=crop&w=900&q=85',
                'title' => 'Summit Commercial Atrium',
                'link' => route('marketplace.search', ['mode' => 'LEASE']),
            ],
            [
                'url' => 'https://images.unsplash.com/photo-1512917774080-9991f1c4c750?auto=format&fit=crop&w=900&q=85',
                'title' => 'CMC Modern Estate Showcase',
                'link' => route('projects.index'),
            ],
        ];

        $exhibitionGallery = collect();
        if ($hasListings) {
            $sampleListings = Listing::query()
                ->publiclyAvailableCatalog()
                ->with(['property.images', 'property.subcity', 'property.city'])
                ->orderByDesc('is_featured')
                ->orderByDesc('id')
                ->take(12)
                ->get();

            foreach ($sampleListings as $listing) {
                $prop = $listing->property;
                $cover = $prop?->images?->firstWhere('is_cover', true) ?? $prop?->images?->first();
                $rawPath = $cover?->webp_medium_path ?? $cover?->webp_large_path ?? $cover?->original_sanitized_path ?? null;
                if (! empty($rawPath)) {
                    $resolvedUrl = (str_starts_with($rawPath, 'http') || str_starts_with($rawPath, '/'))
                        ? $rawPath
                        : asset('storage/'.ltrim($rawPath, '/'));

                    $exhibitionGallery->push([
                        'url' => $resolvedUrl,
                        'title' => $prop?->title_en ?? 'Verified Residence',
                        'link' => $listing->slug ? route('listings.show', $listing->slug) : route('marketplace.search'),
                    ]);
                }

                if ($exhibitionGallery->count() >= 6) {
                    break;
                }
            }
        }

        foreach ($fallbackGallery as $fallbackItem) {
            if ($exhibitionGallery->count() >= 6) {
                break;
            }
            $exhibitionGallery->push($fallbackItem);
        }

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

        $reviews = Schema::hasTable('stay_reviews')
            ? StayReview::query()
                ->where('is_published', true)
                ->with(['reviewer', 'property.city'])
                ->orderByDesc('overall_rating')
                ->orderByDesc('id')
                ->take(4)
                ->get()
            : collect();

        $testimonialSlides = $reviews->map(function ($review, int $index) use ($fallbackGallery): array {
            $name = $review->reviewer?->name ?? 'Verified Homeowner';
            $initials = collect(explode(' ', $name))->map(fn ($w) => strtoupper(substr($w, 0, 1)))->take(2)->implode('');

            return [
                'quote' => (string) ($review->public_comment ?: 'Verified documentation, PostGIS spatial precision, and transparent ETB settlement made our transaction seamless.'),
                'author' => $name,
                'role' => ($review->property?->city?->name_en ?? 'Addis Ababa').' · Verified Client',
                'initials' => $initials !== '' ? $initials : 'ET',
                'img' => $fallbackGallery[$index % count($fallbackGallery)]['url'],
            ];
        })->values();

        if ($testimonialSlides->isEmpty()) {
            $testimonialSlides = collect([
                [
                    'quote' => 'Every title deed milestone and ETB payment stage was crystal clear. Inspecting exact Bole coordinates before flying home gave our diaspora family complete peace of mind.',
                    'author' => 'Dawit Mekonnen',
                    'role' => 'Verified Villa Buyer · Bole Sub-City',
                    'initials' => 'DM',
                    'img' => $fallbackGallery[0]['url'],
                ],
                [
                    'quote' => 'Our brokerage uses the unified CRM, verified agent licensing, and 4-eyes escrow console daily. Clients immediately recognize the trust difference.',
                    'author' => 'Tigist Hailemariam',
                    'role' => 'Managing Broker · Kazanchis Estates',
                    'initials' => 'TH',
                    'img' => $fallbackGallery[1]['url'],
                ],
                [
                    'quote' => 'Short-term stay credentials unlock strictly ahead of arrival, and manual Telebirr or bank transfers reconcile cleanly in minutes.',
                    'author' => 'Yohannes Kebede',
                    'role' => 'Hospitality Host · Sarbet',
                    'initials' => 'YK',
                    'img' => $fallbackGallery[2]['url'],
                ],
            ]);
        }

        $requirements = [
            [
                'label' => $this->safeText('Buy'),
                'url' => route('marketplace.search', ['mode' => 'BUY']),
                'count' => number_format($modeCounts['BUY']).' '.$this->safeText('Properties'),
                'icon' => 'home',
            ],
            [
                'label' => $this->safeText('Rent'),
                'url' => route('marketplace.search', ['mode' => 'RENT']),
                'count' => number_format($modeCounts['RENT']).' '.$this->safeText('Properties'),
                'icon' => 'key',
            ],
            [
                'label' => $this->safeText('Lease'),
                'url' => route('marketplace.search', ['mode' => 'LEASE']),
                'count' => number_format($modeCounts['LEASE']).' '.$this->safeText('Properties'),
                'icon' => 'briefcase',
            ],
            [
                'label' => $this->safeText('Land'),
                'url' => route('marketplace.search', ['category' => 'land']),
                'count' => number_format($landListingsCount).' '.$this->safeText('Properties'),
                'icon' => 'map-pin',
            ],
            [
                'label' => $this->safeText('app.nav.stay', 'Stays'),
                'url' => route('stays.index'),
                'count' => number_format($modeCounts['STAY']).' '.$this->safeText('app.nav.stay', 'Stays'),
                'icon' => 'bed',
            ],
            [
                'label' => $this->safeText('app.nav.developments', 'Projects'),
                'url' => route('projects.index'),
                'count' => number_format($projectsCount).' '.$this->safeText('app.nav.developments', 'Projects'),
                'icon' => 'building-2',
            ],
        ];

        $craftsmanshipPillars = [
            [
                'step' => '01',
                'title' => '+251 OTP & Fayda Verification',
                'description' => 'Progressive Levels 0–3 verify Ethiopian mobile numbers (09/07), National ID / Fayda KYC, and Trade Licenses before publishing.',
                'icon' => 'shield-check',
            ],
            [
                'step' => '02',
                'title' => '8-Level PostGIS Spatial Hierarchy',
                'description' => 'Drill from Region down to Sub-City, Woreda, and Kebele with exact WGS-84 pin accuracy and asking-price heatmaps per m².',
                'icon' => 'map',
            ],
            [
                'step' => '03',
                'title' => '100% ETB Escrow & 4-Eyes Payouts',
                'description' => 'Dual-approval Maker-Checker governance protects reservation holds, lease deposits, and milestone developer escrow in ETB.',
                'icon' => 'landmark',
            ],
            [
                'step' => '04',
                'title' => 'Proclamation No. 1357 Compliance',
                'description' => 'Every licensed agent profile, company branch, and agency mandate tracks official TIN credentials and audit trails.',
                'icon' => 'scale',
            ],
            [
                'step' => '05',
                'title' => 'Local Payment & Slip Reconciliation',
                'description' => 'Supports Telebirr, Chapa, CBE Birr gateways alongside audited bank transfer slips with ERCA-ready tax invoices.',
                'icon' => 'credit-card',
            ],
            [
                'step' => '06',
                'title' => 'Trilingual & Ethiopian Calendar Sync',
                'description' => 'Real-time switching across English, Amharic (አማርኛ), and Afaan Oromo with synchronized Ethiopian & Gregorian calendars.',
                'icon' => 'languages',
            ],
        ];

        $milestones = [
            [
                'tag' => 'Foundation',
                'label' => 'National Spatial Core',
                'summary' => 'Launched our PostGIS spatial catalog covering 8 Ethiopian administrative tiers from Addis Ababa to regional hubs.',
                'icon' => 'compass',
            ],
            [
                'tag' => 'Compliance',
                'label' => 'Procl. 1357 Licensing',
                'summary' => 'Integrated mandatory officer reviews, TIN validation, and tiered seller & agent verification badges.',
                'icon' => 'award',
            ],
            [
                'tag' => 'Payments',
                'label' => '4-Eyes ETB Escrow',
                'summary' => 'Introduced unified Telebirr/Chapa checkout, official escrow receiving accounts, and dual-control payout approval.',
                'icon' => 'lock-keyhole',
            ],
            [
                'tag' => 'Hospitality',
                'label' => 'Stays & Off-Plan Projects',
                'summary' => 'Expanded into verified nightly stays with 24h arrival credential gates and multi-unit off-plan development matrices.',
                'icon' => 'building',
            ],
            [
                'tag' => 'Intelligence',
                'label' => 'AI & Market Calculators',
                'summary' => 'Deployed Automated Valuation (AVM), mortgage amortization, NOI yield models, and bilingual AI listing generators.',
                'icon' => 'cpu',
            ],
        ];

        $contactInfo = [
            'hq_title' => 'EthioProperty Addis Ababa HQ',
            'address' => 'Bole Medhanialem Corridor, Bole Sub-City, Woreda 03, Addis Ababa, Ethiopia',
            'short_address' => 'Bole Sub-City, Addis Ababa',
            'phone_primary' => '+251 11 667 8900',
            'phone_mobile' => '+251 91 100 4500',
            'email_primary' => 'support@ethioproperty.et',
            'email_compliance' => 'compliance@ethioproperty.et',
            'hours_weekday' => 'Mon – Fri: 08:30 AM – 06:00 PM EAT',
            'hours_weekend' => 'Saturday: 09:00 AM – 04:00 PM EAT',
            'latitude' => 9.005401,
            'longitude' => 38.786712,
        ];

        $hqMarkers = [
            [
                'id' => 'ere-hq-addis',
                'title' => $contactInfo['hq_title'],
                'subtitle' => $contactInfo['address'],
                'price' => 0,
                'price_formatted' => 'Headquarters · Bole',
                'compact_price' => 'ERE HQ',
                'lat' => $contactInfo['latitude'],
                'lng' => $contactInfo['longitude'],
                'url' => '#contact-form',
                'image' => $fallbackGallery[0]['url'],
            ],
        ];

        $faqCategories = [
            'buying_renting' => [
                'label' => 'Buying & Renting',
                'icon' => 'home',
                'items' => [
                    [
                        'q' => 'How do buyers find and compare verified properties on the platform?',
                        'a' => 'Use the interactive split-map search to filter across Buy, Rent, Lease, Land, Stays, and Development Projects by 8-level Ethiopian administrative areas, price in ETB, verification level, and m². You can bookmark favorites, organize collections, and compare multiple properties side by side.',
                    ],
                    [
                        'q' => 'What do the Verification Badges (Level 0 through Level 3) indicate?',
                        'a' => 'Level 0 indicates an unverified starter account. Level 1 confirms Ethiopian mobile (+251) OTP verification. Level 2 verifies Government National ID or Fayda KYC credentials. Level 3 designates officer-audited Trade Licenses, TIN registration, and corporate or agency standing.',
                    ],
                    [
                        'q' => 'How do viewing requests and formal property offers work?',
                        'a' => 'On any published listing detail page, you can request a scheduled inspection directly with the seller or licensed agent, or submit a formal ETB offer. Our negotiation engine supports structured counter-offers, full turn history, and reservation holds.',
                    ],
                    [
                        'q' => 'How does the ETB/m² Neighborhood Heatmap and AVM valuation estimate work?',
                        'a' => 'Our PostGIS spatial engine aggregates active asking prices per square meter across sub-cities and neighborhoods to visualize market asking indicators. Pairing those metrics with property specs powers our Automated Valuation Model (AVM), mortgage planner, and yield calculators.',
                    ],
                    [
                        'q' => 'Can diaspora buyers search and reserve units remotely from abroad?',
                        'a' => 'Yes. All timestamps operate seamlessly alongside Ethiopian Calendar sync, virtual 360-degree tours and high-res inspections help evaluate interiors remotely, and time-bounded unit reservation holds protect availability while funds clear.',
                    ],
                ],
            ],
            'payments_escrow' => [
                'label' => 'Payments & Escrow',
                'icon' => 'credit-card',
                'items' => [
                    [
                        'q' => 'Which currency and local Ethiopian payment channels are supported?',
                        'a' => 'Every listing price, rent schedule, tax invoice, and escrow ledger settles strictly in Ethiopian Birr (ETB). Supported channels include Telebirr, Chapa, CBE Birr, and audited Manual Bank Slip uploads into official verified escrow accounts.',
                    ],
                    [
                        'q' => 'What is 4-Eyes Payout Governance and why does it matter?',
                        'a' => 'Our financial security architecture requires two independent authorized officers (Maker and Checker) before payout funds are released from escrow, preventing unauthorized single-user disbursements and ensuring verifiable audit trails.',
                    ],
                    [
                        'q' => 'How are manual bank transfer slips verified?',
                        'a' => 'When paying via bank transfer to a platform-verified receiving account, you upload your reference number and bank slip receipt in Unified Checkout. Verification officers reconcile the transaction against bank records before marking invoices settled.',
                    ],
                    [
                        'q' => 'Are ERCA-compliant VAT/TOT invoices and official receipts generated?',
                        'a' => 'Yes. Confirmed lease payments, stay bookings, and platform fees automatically generate itemized invoices and printable receipts displaying ETB breakdowns, transaction references, and dual Gregorian/Ethiopian dates.',
                    ],
                    [
                        'q' => 'How can I open a payment dispute or refund ticket?',
                        'a' => 'Logged-in users can file a dedicated Support Ticket tied directly to a contract, offer, or transaction reference at any time, ensuring moderators and finance officers review evidence chronologically.',
                    ],
                ],
            ],
            'verification_legal' => [
                'label' => 'Verification & Legal',
                'icon' => 'shield-check',
                'items' => [
                    [
                        'q' => 'How does EthioProperty align with Proclamation No. 1357/2024?',
                        'a' => 'Licensed brokers and real estate companies must submit valid Ethiopian Trade Licenses, TIN numbers, and signed owner representation mandates before acting on client properties. License status and audit logs are tracked continuously.',
                    ],
                    [
                        'q' => 'How are phone numbers, OTP codes, and National IDs protected?',
                        'a' => 'All Ethiopian Safaricom (07) and Ethio Telecom (09) numbers normalize to +251 E.164 format with rate-limited cryptographic HMAC OTP checks. Sensitive KYC documents are stored in private encrypted storage accessible only via signed audit-logged URLs.',
                    ],
                    [
                        'q' => 'What prevents duplicate listings or misleading property prices?',
                        'a' => 'Before listings go live, automated fraud-detection signals inspect anomalies and potential duplicates for human moderation review. Public users can also flag suspicious listings directly for moderator action.',
                    ],
                    [
                        'q' => 'How does the bilingual and Ethiopian Calendar system handle legal dates?',
                        'a' => 'The platform performs deterministic Julian Day Number conversions so lease start/end schedules and official receipts display accurate Ethiopian Calendar (EC) and Gregorian (GC) dates without altering underlying UTC timestamps.',
                    ],
                ],
            ],
            'stays_projects' => [
                'label' => 'Stays & Projects',
                'icon' => 'building-2',
                'items' => [
                    [
                        'q' => 'When are exact check-in codes and Wi-Fi details revealed for Short-Term Stays?',
                        'a' => 'For host and guest security, sensitive arrival credentials (door/lockbox instructions and Wi-Fi login details) remain hidden until full booking confirmation and automatically unlock within the 24-hour pre-arrival check-in window.',
                    ],
                    [
                        'q' => 'How do Development Projects and off-plan unit matrices work?',
                        'a' => 'Verified developers publish master residential or commercial projects with interactive floor-by-floor unit availability matrices (Available, Reserved, Sold), milestone construction progress percentages, and custom ETB installment plans.',
                    ],
                    [
                        'q' => 'Can property owners manage both long-term tenants and maintenance requests?',
                        'a' => 'Yes. Landlords and companies can manage tenant applications, active lease schedules, rent receipts, maintenance work orders, and contractor assignments from one unified dashboard.',
                    ],
                    [
                        'q' => 'How quickly does support respond to Contact Us and FAQ inquiries?',
                        'a' => 'Every inquiry submitted on this page receives an instant tracking reference code (CNT-...) and routes directly to our Addis Ababa specialist desk during working hours (Mon–Sat, 08:30 AM – 06:00 PM EAT).',
                    ],
                ],
            ],
        ];

        return view('about.index', compact(
            'stats',
            'requirements',
            'craftsmanshipPillars',
            'milestones',
            'exhibitionGallery',
            'testimonialSlides',
            'agents',
            'contactInfo',
            'hqMarkers',
            'faqCategories'
        ));
    }

    /**
     * Persist a consultation schedule request or FAQ quick question submitted from the About Us hub.
     */
    public function submitContact(Request $request): RedirectResponse
    {
        $source = $request->input('source') === 'faq_quick_form' ? 'faq_quick_form' : 'contact_form';
        $fragment = $source === 'faq_quick_form' ? '#faq' : '#contact-us';
        $bagName = $source === 'faq_quick_form' ? 'faqContact' : 'contactForm';

        $rules = [
            'source' => ['nullable', 'string', 'in:contact_form,faq_quick_form'],
            'name' => [$source === 'faq_quick_form' ? 'nullable' : 'required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:160'],
            'phone' => [$source === 'faq_quick_form' ? 'required' : 'nullable', 'string', 'max:32'],
            'topic' => ['nullable', 'string', 'max:64'],
            'desired_date' => ['nullable', 'date'],
            'desired_time' => ['nullable', 'string', 'max:32'],
            'message' => ['required', 'string', 'min:5', 'max:3000'],
        ];

        $validated = $request->validateWithBag($bagName, $rules);

        $inquiry = DB::transaction(function () use ($request, $validated, $source): ContactInquiry {
            $nextNumber = (int) ContactInquiry::query()->max('id') + 1;
            $code = sprintf('CNT-%s-%06d', now()->format('Y'), $nextNumber);

            $created = ContactInquiry::query()->create([
                'uuid' => (string) Str::uuid(),
                'inquiry_code' => $code,
                'user_id' => $request->user()?->id,
                'source' => $source,
                'name' => trim((string) ($validated['name'] ?? '')) ?: 'FAQ Visitor',
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'topic' => $validated['topic'] ?? ($source === 'faq_quick_form' ? 'faq_question' : 'property_consultation'),
                'desired_date' => $validated['desired_date'] ?? null,
                'desired_time' => $validated['desired_time'] ?? null,
                'message' => $validated['message'],
                'status' => 'new',
                'ip_address' => $request->ip(),
            ]);

            if (Schema::hasTable('audit_logs')) {
                DB::table('audit_logs')->insert([
                    'id' => (string) Str::uuid(),
                    'user_id' => $request->user()?->id,
                    'action' => 'about.contact_inquiry_submitted',
                    'auditable_type' => ContactInquiry::class,
                    'auditable_id' => (string) $created->id,
                    'new_values' => json_encode([
                        'inquiry_code' => $code,
                        'source' => $source,
                        'email' => $created->email,
                    ]),
                    'reason' => 'Public inquiry submitted via About Us / Contact / FAQ page',
                    'created_at' => now(),
                ]);
            }

            return $created;
        });

        $flashKey = $source === 'faq_quick_form' ? 'faq_status' : 'contact_status';
        $message = $source === 'faq_quick_form'
            ? $this->safeText('Your question has been logged under reference :code. Our team will respond shortly.', 'Your question has been logged under reference '.$inquiry->inquiry_code.'. Our team will respond shortly.')
            : $this->safeText('Consultation request received! Reference code: :code. Our Addis Ababa specialist desk will contact you shortly.', 'Consultation request received! Reference code: '.$inquiry->inquiry_code.'. Our Addis Ababa specialist desk will contact you shortly.');

        // Substitute :code cleanly when translation string contains placeholder
        $message = str_replace(':code', (string) $inquiry->inquiry_code, $message);

        return redirect(route('about').$fragment)->with($flashKey, $message);
    }

    /**
     * Resolve a translation key safely without returning nested translation group arrays on Windows NTFS.
     */
    private function safeText(string $key, ?string $fallback = null): string
    {
        $translated = __($key);

        if (is_string($translated) && $translated !== $key) {
            return $translated;
        }

        return $fallback ?? $key;
    }
}
