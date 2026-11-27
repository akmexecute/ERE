# EthioProperty (ERE) — Luxury Hybrid 3D/2D UX Decisions & Architecture Log

## Document Purpose
This document logs all architectural decisions, design tokens, database mappings, component definitions, and intentional deviations implemented during the luxury hybrid 3D/2D redesign of the EthioProperty / Ethiopian Real Estate Marketplace platform.

---

## 1. Design System Tokens & Geometry Spec

### 1.1 Color Tokens
- **Dark Mode (Default)**:
  - Background: `#121212` (deep charcoal base)
  - Surface / Card: `#1B1D20` (layered elevation)
  - Navy Accent: `#2B3A4A` (architectural heritage navy)
  - Text Primary: `#F3F2EE` (warm off-white, WCAG AAA contrast)
  - Text Muted: `#A3A8AE` (accessible slate gray)
  - Gold Accent: `#C5A059` (primary luxury accent: price tags, active states, key CTAs, focus rings)
  - Sand Accent: `#E5DEC9` (secondary accent: pill borders, category tags, subtle highlights)
  - Border / Line: `#2C3138` (hairline separation)
- **Light Mode (`data-theme="light"` or `prefers-color-scheme: light`)**:
  - Background: `#F8F9FA`
  - Surface / Card: `#FFFFFF`
  - Text Primary: `#1A1A1A`
  - Text Muted: `#5B6168`
  - Gold Accent: `#9A7424` (darkened gold for WCAG AA 4.5:1+ contrast on white)
  - Border / Line: `#E1E4E8`

### 1.2 Typography
- **Headings & Display**: `Instrument Serif`, Georgia, serif (`font-serif`) — editorial architectural character.
- **Body, UI & Numbers**: `Hanken Grotesk`, system-ui, sans-serif (`font-sans`) — modern legible geometric grotesque.
- **Amharic & Afaan Oromo Fallback**: `Noto Sans Ethiopic`, sans-serif.
- All web fonts self-hosted or loaded with `font-display: swap` and preconnect.

### 1.3 Geometry & Layout Rules
- **Buttons**:
  - Primary: `#C5A059` gold background, `#121212` dark text, `border-radius: 6px` (sharp architectural finish, never pill), `12px 22px` padding, font-weight 600.
  - Ghost / Outline: 1px currentColor outline, transparent background, hover subtle fill.
  - Interactive touch targets: minimum 44px height and width.
- **Pills**: `border-radius: 99px` reserved strictly for status badges (Verified, For Sale, For Rent, Stay), filter tabs, and category chips.
- **Cards**: `border-radius: 10px`, 1px line border (`#2C3138`), hover lifts 3px with border transitioning to gold.
- **Price Tags**: Always gold (`#C5A059` dark / `#9A7424` light), prominent serif or bold sans formatting.
- **Focus Rings**: 2px solid gold (`#C5A059`) with 2px offset.
- **Motion**: Strictly respects `prefers-reduced-motion` — bypasses Three.js animation loops, clamps transitions to 0.01ms.

---

## 2. Phase 0 Audit & Screen Mapping Baseline

| Current Screen | New Screen | Data Source | Change Needed |
| :--- | :--- | :--- | :--- |
| **Homepage** (`/`, `welcome.blade.php`) | **Luxury 3D/2D Hybrid Homepage** | `CmaPage::where('slug', 'home')`, `CmaSection`, `Listing`, `Property`, `Location`, `PropertyCategory`, `Company`, `User` | 100vh Hero with dynamic Three.js architectural villa (`hero3d.js`) + LCP static poster fallback. Floating glass search capsule with purpose tabs submitting GET to `/listings`. Database-driven 2D editorial sections cleanly mapped to `CmaSection` types. |
| **Listings Search** (`/listings`, `marketplace.listings`) & **Map Split** (`/search`, `marketplace.search-split-view`) | **Unified Luxury Listings & Interactive Map** | `SearchMarketplaceListingsQuery`, `Listing`, `Property`, `Location`, `PropertyCategory` | Server-rendered first card grid with zero-JS GET filtering (purpose, city, subcity, type, price, beds). Lazy-loaded Leaflet map chunk (`listings-map.js`) with custom gold price-pill markers and bidirectional card hover sync. Mobile responsive toggle. |
| **Property Detail** (`/properties/{slug}`, `marketplace.property-detail`) | **Architectural Property Showcase** | `Listing` with `property.images`, `property.amenities`, `property.location`, `property.city`, `property.subCity`, `user`, `company`, `similarListings` | Editorial layout with 1+4 gallery and accessible lightbox, prominent specs bar, interactive categorized amenity grid, Alpine.js mortgage calculator (Buy/New), Ethiopian calendar viewing scheduler (`jdn` conversion), host card, similar properties, and JSON-LD `RealEstateListing`. |

---

## 4. Phase 1 — Design System & Layout Foundation Log

### 4.1 Token Setup in `resources/css/app.css`
- Configured default luxury dark tokens (`--ere-color-bg: #121212`, `--ere-color-surface: #1B1D20`, `--ere-color-navy: #2B3A4A`, `--ere-color-text: #F3F2EE`, `--ere-color-muted: #A3A8AE`, `--ere-color-gold: #C5A059`, `--ere-color-sand: #E5DEC9`, `--ere-color-border: #2C3138`).
- Configured light mode override tokens under `[data-theme="light"]` and `html.light` with WCAG AA compliant darkened gold (`#9A7424`).
- Embedded anti-FOUC script in `app.blade.php` to immediately apply stored theme or match system preference before initial paint.
- Added `@custom-variant dark` and mapped variables into Tailwind `@theme`.
- Defined utility classes: `.ere-btn-primary`, `.ere-btn-ghost`, `.ere-card`, `.ere-price-tag`, custom focus rings, and reduced-motion zero-duration overrides.

### 4.2 Web Fonts
- Linked `Instrument Serif` (editorial headings, prices), `Hanken Grotesk` (modern UI, specs, filters), and `Noto Sans Ethiopic` (Amharic fallback) via Google Fonts with `preconnect` and `font-display: swap`.

### 4.3 Shell Layout (`resources/views/layouts/app.blade.php`)
- Modernized header: translucent-to-solid backdrop blur (`bg-ere-surface/90 backdrop-blur-md`), dark/light theme toggle, Ethiopian calendar toggle, trilingual switcher (EN, AM, OM), ghost "List a property" button, responsive mobile drawer, and luxury footer with Ethiopian date formatting (`@ethDate(now())`).

### 4.4 13 Reusable Blade Components
1. `components/price-tag.blade.php`: Formatted ETB / USD price tag with period suffix and serif styling.
2. `components/verified-badge.blade.php`: Level 1-3 title deed / agent verification badge.
3. `components/spec-row.blade.php`: Beds, baths, sqm + sqft conversion, parking, and property type.
4. `components/filter-tabs.blade.php`: Capsule pill switchers for Buy, Rent, Lease, Stay with zero-JS GET link support.
5. `components/search-bar.blade.php`: Glass search capsule with purpose tabs and search filters.
6. `components/section-header.blade.php`: Editorial serif section title, gold badge, and ghost arrow CTA.
7. `components/property-card.blade.php`: Signature luxury card with aspect ratio media, overlay pills, verified badge, price tag, specs, and hover lift.
8. `components/amenity-grid.blade.php`: Interactive categorized amenity grid with icons and tap details.
9. `components/mortgage-calculator.blade.php`: Full Alpine.js financing calculator implementing exact amortized mortgage formula.
10. `components/viewing-card.blade.php`: Sticky viewing scheduler with interactive date picker and Ethiopian calendar algorithm (`jdn` conversion).
11. `components/map-panel.blade.php`: Leaflet map shell with gold price-tag markers.
12. `components/empty-state.blade.php`: Architectural empty state with gold icon and reset action.
13. `components/skeleton.blade.php`: Shimmer pulse skeleton components.

1. **Server-Rendered First**: Core navigation, search queries, pagination, and forms function without JavaScript. Alpine.js and Three.js provide progressive enhancement.
2. **Zero Hardcoded Mock Data**: Every section, statistic, card, and filter maps directly to Eloquent models and database tables.
3. **No Added Heavy Frameworks**: No React, Vue, Inertia, or Livewire. Vanilla Three.js is bundled and loaded exclusively on the homepage. Leaflet is lazy-loaded only when map views are requested.
4. **Localization Preserved**: Trilingual support (English, Amharic, Afaan Oromo) fully maintained across headers, cards, calculators, and calendars.

---

## 5. Phase 2 — Homepage (3D Hero + 2D Sections) Log

### 5.1 Vanilla Three.js Procedural 3D Hero (`resources/js/hero3d.js`)
- **Procedural Architecture**:
  - Ground plane with dark standard material (`#141618`).
  - Lower volume: 10 x 3 x 6 box in sand / warm off-white (`#E5DEC9`).
  - Cantilevered upper volume: 11.5 x 2.8 x 5.2 box in off-white (`#F1ECE0`), offset +2.5 on x, +4.2 on y.
  - Thin dark roof slab (12.2 x 0.22 x 5.8) in `#22262B`.
  - Transparent glass facade panels (`roughness: 0.08`, `metalness: 0.9`, `opacity: 0.38`).
  - Warm interior light glowing from inside (`PointLight(0xFFA630, 2.2)`).
  - Front infinity pool in `#2B6F86` (`roughness: 0.15`, `metalness: 0.65`).
  - Timber vertical screen slats (`#8A5A33`) and 4 minimalist trees with geometric cone foliage.
  - Directional sunlight (`0xFFF5E4`), warm ambient (`0x4A453B`), and gold accent spotlight (`0xC5A059`).
  - FogExp2 matching background `#121212`.
  - ~260 drifting gold dust particles (`0xC5A059`) with slow upward drift.
- **Interactions & Performance**:
  - Pointer parallax: mouse move eases camera position and tilts the villa subtly (lerp factor 0.04).
  - Scroll parallax: window scroll subtly elevates the camera.
  - First-frame fade-in: canvas fades from 0 to 1 over 400ms on initial frame, matching LCP poster image with zero layout shift (CLS = 0).
  - Hardware & preference fallbacks: skips WebGL if viewport < 768px, `prefers-reduced-motion` is active, CPU cores <= 2, Save-Data is on, or WebGL is unsupported.
  - FPS guard: monitors delta; if FPS drops below 30 for 3 seconds, downgrades pixel ratio to 1 and scales down particles.
  - IntersectionObserver: pauses render loop when container scrolls out of view.

### 5.2 2D Hero Overlay & Homepage Builder Mapping (`resources/views/welcome.blade.php`)
- Headline in `Instrument Serif` drop-shadowed against 3D canvas.
- Glass search capsule (`<x-search-bar>`) with transaction mode pills (For Sale, For Rent, Commercial Lease, Short Stays), location, type, budget, and search CTA.
- Trust highlights: 100% ETB Compliance, Tiered Verification, PostGIS Spatial Accuracy, Ethiopian Calendar Sync.
- Editorial About & Diaspora Security Section.
- Platform statistics metric strip (Published Listings, Verified Properties, Cities/Subcities, Registered Companies).
- Curated Featured Properties grid (3-column luxury cards mapped to `Listing` models with active mode tabs).
- Services grid, How EthioProperty Works (numbered 01-03 steps), and Addis Ababa Prime Districts guide (Bole, Kazanchis, CMC & Ayat, Old Airport).
- Full CMS Homepage Builder compatibility via `CmaPage` and `CmaSection` checks.

---

## 6. Phase 3 — Listings & Map Search Page Log

### 6.1 Unified Faceted Search Architecture (`resources/views/marketplace/listings.blade.php`)
- **Sticky Architectural Filter Capsule**:
  - Full support for zero-JS GET requests: transaction modes (All, Buy, Rent, Lease, Stay), keyword/location, category, bedrooms, budget min/max, and sorting.
  - Active filter badges with "Clear all" link.
  - Mobile list/map segmented tab toggle and desktop collapsible split view.
- **Left Column Results Grid**:
  - Curated card grid with responsive 2-column or 3-column layout.
  - Custom styled pagination links.
  - `<x-empty-state>` for zero-result queries with instant reset action.
- **Right Column Leaflet GIS Map (`resources/js/listings-map.js`)**:
  - Lazy-loaded Leaflet chunk on dark CartoDB tiles.
  - Custom gold price pill markers with interactive popups (image, title, formatted price, view link).
  - Bidirectional card & marker hover highlighting: hovering on a card highlights the map marker; hovering/clicking a marker triggers card focus.
- **Split-View Modernization (`resources/views/marketplace/search-split-view.blade.php`)**:
  - Synchronized tokens for split view `/search` with live bounding-box sync, natural language parser input, and verified-only toggle.


---

## 7. Phase 4 — Property Detail Page Log

### 7.1 Editorial Showcase Architecture (`resources/views/marketplace/property-detail.blade.php`)
- **1+4 Photo Gallery & Lightbox**:
  - Desktop: 1 primary large hero photo (2 cols, 2 rows) + 4 smaller thumbnails (2 cols, 2 rows) with "View all X photos" counter overlay on the 4th thumbnail.
  - Mobile (<768px): Swipeable / scroll-snap carousel with dot indicators and photo counter badge.
  - Alpine.js Lightbox: Full-screen modal with keyboard navigation (`Escape`, Arrow Left, Arrow Right), photo counter (`i of n`), room tag label, caption, and clickable thumbnail filmstrip.
- **Editorial Header & Pricing**:
  - Title in `Instrument Serif` (`font-serif`) + Amharic title below in `Noto Sans Ethiopic`.
  - Breadcrumb navigation: Home / Search / City / Subcity / Property Code.
  - Tiered verification badge (`<x-verification.badge>`) with popover explaining platform verification vs. government land certification.
  - Proclamation No. 1357/2024 statutory disclaimer banner.
  - Price pillar: Formatted ETB asking price in gold serif, price per square meter, approximate USD reference calculation, and negotiable status indicator.
  - Interactive Action Bar: Web Share API button with clipboard copy toast fallback, and Favorite/Save button with authenticated toggle.
- **Physical Specifications & Amenities**:
  - Matrix row: Bedrooms, bathrooms, land area in square meters + converted square feet (`round(sqm * 10.7639)`), building area in sqm + sq ft, floors (G+X), parking spaces, condition, and construction status.
  - Description: Formatted text with Alpine.js "Read Full Description / Show Less" clamp toggle and Amharic description accordion.
  - `<x-amenity-grid>`: Categorized verified amenities with icons and metadata.
  - Utilities status: Backup generator standby, water supply (municipal/borehole/reserve), compound security, internet type, electricity, and solar installation.
- **Valuation & Financing**:
  - Algorithmic Market Valuation (AVM) section (Phase 6 Module 35 preserved): confidence score, estimated low/mid/high range, adjusted rate per sqm, sample size, and statutory valuation disclaimer.
  - Conditional Financing: `<x-mortgage-calculator>` rendered for Buy/Sale transactions; standard residential lease terms card (deposit, advance payment, minimum term) for Rent/Lease.
- **Neighborhood & Leaflet GIS Map**:
  - Embedded Leaflet map centered on property coordinates with custom gold pin and landmark notes.
- **Seller Contact & Viewing Sidebar (Sticky `top-24`)**:
  - Publisher / Agent profile capsule with verified status.
  - Fail-closed authorized phone reveal button (POST `/listings/{id}/reveal-phone`).
  - Direct Platform Inquiry interactive modal with CSRF and auth prompt.
  - Price & Availability alert interactive modal.
  - Integrated `<x-viewing-card>` with exact Ethiopian calendar conversion algorithm (`jdn` calculation).
  - Proclamation 1357/2024 compliance Report Listing interactive modal with structured reason codes.
- **Similar Properties**:
  - 3-column responsive grid of curated `<x-property-card>` components matching subcity or property category.
- **SEO & Structured Data**:
  - Schema.org `RealEstateListing` JSON-LD, canonical URL, and OpenGraph tags.

---

## 8. Phase 5 — Verification, Screenshots & Delivery Log

### 8.1 Automated Test Verification
- **Milestone 3 Verification & Detail View**:
  - `php artisan test tests/Feature/Milestone3VerificationAndSearchTest.php`: 10 passed, 47 assertions.
- **Verification & Moderation Engine**:
  - `php artisan test tests/Feature/VerificationAndModerationTest.php`: 9 passed, 42 assertions.
- **Design System Components Suite**:
  - `php artisan test tests/Feature/EreDesignSystemComponentsTest.php`: 14 passed, 71 assertions.
- **Public Homepage Redesign Suite**:
  - `php artisan test tests/Feature/PublicHomepageRedesignTest.php`: 6 passed, 64 assertions.
- **Property & Listing Engine**:
  - `php artisan test tests/Feature/PropertyAndListingEngineTest.php`: 15 passed, 87 assertions.
- **Homepage Translation Persistence**:
  - `php artisan test tests/Feature/HomepageTranslationPersistenceTest.php`: 11 passed, 85 assertions.
- **Blade Template Compilation**:
  - `php artisan view:clear && php artisan view:cache`: 0 errors.
- **Vite Asset Build**:
  - `npm run build`: 0 errors. `hero3d.js` isolated in separate 540 kB chunk loaded only on homepage; `app.js` 61 kB; `listings-map.js` 3.2 kB.

### 8.2 Multi-Viewport & Multi-Theme Visual Evidence
Playwright automated capture suite (`tests/e2e/capture-luxury-redesign.spec.ts`) executed across:
- **Viewports**:
  - Desktop: 1280px × 800px
  - Tablet: 768px × 1024px
  - Mobile: 360px × 780px
- **Themes**:
  - Luxury Dark Mode (default, `#121212`)
  - Architectural Light Mode (`#F8F9FA` with WCAG AA compliant gold `#9A7424`)
- **Captured Artifacts** (stored in `docs/reports/ui-ux/screenshots/hybrid-3d-2d/` and brain artifact directory):
  - `home-desktop-1280-dark.png` & `home-desktop-1280-light.png`
  - `home-tablet-768-dark.png` & `home-tablet-768-light.png`
  - `home-mobile-360-dark.png` & `home-mobile-360-light.png`
  - `listings-desktop-1280-dark.png` & `listings-desktop-1280-light.png`
  - `listings-tablet-768-dark.png` & `listings-tablet-768-light.png`
  - `listings-mobile-360-dark.png` & `listings-mobile-360-light.png`
  - `detail-desktop-1280-dark.png` & `detail-desktop-1280-light.png`
  - `detail-tablet-768-dark.png` & `detail-tablet-768-light.png`
  - `detail-mobile-360-dark.png` & `detail-mobile-360-light.png`


### 8.3 Authentication & Login Page Redesign (`resources/views/auth/authenticate.blade.php`)
- **Visual Harmonization**:
  - Replaced legacy stark-white/neon-green layout with the unified luxury dark/light architectural token system.
  - Surface elevation: `bg-ere-surface`, `border-ere-border`, `rounded-[10px]` card with subtle atmospheric gold illumination.
  - Typography: Heading set in `Instrument Serif` (`font-serif text-3xl sm:text-4xl text-ere-text font-normal`), body in `Hanken Grotesk`.
  - Identity Badge: Ethiopia Verified Identity status pill with gold pulsing indicator (`#C5A059`) and Fayda/Telecom Gate metadata.
  - Unified Real Estate Account capsule: Role selector tabs (Buyer/Tenant, Owner/Host, Agent/Broker) with gold active states.
  - Form Fields: National prefix `+251` capsule, `bg-ere-bg`, `border-ere-border`, and 2px solid gold focus rings.
  - Action Button: `.ere-btn-primary` (gold `#C5A059`, dark `#121212` text, 6px border radius, hover lift).
  - 6-Digit OTP Screen: 56px square input matrix with Instrument Serif numbers and gold active states.
  - Multi-viewport screenshots captured at 360px, 768px, 1280px across both Dark and Light themes.

---

## 9. Authentication Modernization: Conventional Login & Admin-Controlled Mode Governance

### 9.1 Overview & Objective
Modernized the EthioProperty / ERE authentication presentation from a single-column layout into a Havenix-inspired split-screen architectural authentication experience. Established two selectable authentication modes managed securely via an administrative settings console:
1. **Mode A — Phone OTP Login (`otp`)**: Users authenticate using Ethiopian phone number (Ethio Telecom 09 or Safaricom 07) with a 6-digit cryptographic HMAC verification challenge.
2. **Mode B — Normal Password Login (`password`)**: Users authenticate using email address and password with "Remember Me" persistent token, show/hide eye toggle, expiring password recovery workflow, and brute-force protection.

### 9.2 Architecture & Components
- **System Setting**: Key `auth_primary_mode` in group `authentication` with default value `'otp'` (cached, public, strictly validated).
- **Service Layer (`AuthenticationModeService`)**:
  - `getActiveMode(): string`: Cached lookup of active mode with safe fallback to `'otp'`.
  - `isPasswordMode(): bool` / `isOtpMode(): bool`.
  - `setActiveMode(string $mode, ?int $adminUserId)`: Validates mode (`otp`, `password`), invalidates cache (`system_setting:auth_primary_mode`), and creates an audit record via `AuditService::log()`.
- **Administrative Interface (`/admin/settings/authentication`)**:
  - Controller: `App\Http\Controllers\Admin\AuthenticationSettingsAdminController`.
  - View: `resources/views/admin/settings/authentication.blade.php` styled with `<x-ere.dashboard-shell>`.
  - Interactive comparison cards for Option A (OTP) and Option B (Password), active mode badge, timestamp, updating admin name, Save Changes CTA, and Alpine.js confirmation modal.
  - Restricted to `super_admin`, `platform_admin`, or administrators with `security.manage`.
- **Server-Side Enforcement**:
  - In `LoginController`: If active mode is `otp`, password authentication is rejected with 422 validation error.
  - In `OtpAuthController`: If active mode is `password`, OTP requests (`/auth/otp/send`, `/auth/otp/verify`) are rejected with 422 validation error.
  - If a user registered via OTP (where `password = null`) attempts password login, the controller prompts them to use Forgot Password to establish a secure password.
- **Split-Screen Visual Design**:
  - Left Column (~45% on desktop): Brand badge, dynamic greeting, mode-appropriate form, password visibility toggle, remember me, forgot password, sign up link, 256-bit encrypted session footer.
  - Right Column (~55% on desktop): Arched doorway silhouette showcasing high-resolution Ethiopian architecture (`public/images/auth/showcase-architecture.webp`), luxury property tag (`Skyline Penthouse • Bole Atlas`), trust score, and Proclamation No. 1357/2024 compliance pills.
- **Registration & Recovery**:
  - `/register`: Password mode registration supporting full name, unique email, normalized Ethiopian mobile number, password confirmation, and non-privileged role assignment (`buyer`, `property_owner`, `host`, `agent`).
  - `/forgot-password`: Rate-limited password reset request with user enumeration prevention.
  - `/reset-password/{token}`: Cryptographically secured single-use password update.
- **Social Login Integrity**:
  - Google and Facebook buttons conditionally rendered ONLY when genuine client IDs exist in `config('services.google.client_id')` or `config('services.facebook.client_id')`. Zero mock/decorative dead buttons.

### 9.3 Verification & Evidence
- **PHP Unit/Pest Suites**:
  - `tests/Feature/AuthenticationModeAndNormalLoginTest.php`: 13 passed, 59 assertions.
  - `tests/Feature/AdminTranslationManagementTest.php`: 3 passed, 15 assertions.
  - `tests/Feature/IdentityAndOtpTest.php`: 7 passed, 40 assertions.
  - `tests/Feature/MarketplacePublicPagesTest.php`: 16 passed, 55 assertions.
- **Playwright E2E Suite (`tests/e2e/auth-modernization-showcase.spec.ts`)**:
  - 4 passed across 16 screenshots covering Desktop (1440px), Tablet (768px), and Mobile (390px) in Dark and Light themes.
  - `tests/e2e/capture-luxury-redesign.spec.ts`: 4 passed across all luxury viewports.
- **Vite Production Build**: Passed in 2.43s.
- **Blade Template Compilation**: `view:clear` & `view:cache` passed with 0 errors.
