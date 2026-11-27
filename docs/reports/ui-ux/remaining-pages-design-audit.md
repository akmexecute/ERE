# ERE — REMAINING PLATFORM PAGES DESIGN AUDIT
## Comprehensive Page Inventory & Visual Hierarchy Assessment Across Modules 00–38

**Project:** Ethiopian Real Estate Marketplace (ERE / EthioProperty)  
**Date:** November 14, 2026  
**Scope:** Complete Platform Inventory (Modules 00–38, Phases 1–6)  
**Reference Standard:** Havenly Architectural Real-Estate Aesthetic (`#00E640` Electric Lime, `#0B0D0E` Near-Black, `#E9ECEF` Pale Gray Canvas, `#FFFFFF` Surface, Soft Architectural Radii `24px`–`44px`, Plus Jakarta Sans Display)  

---

## 1. Executive Audit Summary

Following the successful visual transformation of the Public Homepage, Core Design Tokens, and CMA Engine, an exhaustive audit was performed on every Blade template, route, component, and user workflow across all 39 modules.

### Audit Categorization Summary:
- **Category 1 (Fully Redesigned & Architecturally Aligned):** 1 page (Public Homepage `welcome.blade.php`).
- **Category 2 (Partially Redesigned / High-Level Updated):** 5 pages (`marketplace/listings.blade.php`, `marketplace/search-split-view.blade.php`, `stays/index.blade.php`, `experiences/index.blade.php`, `components/ere/property-card.blade.php`).
- **Category 3 (Inherited Global Tokens Only / Unmodified Layouts):** 28 pages (Pages relying on `x-app-layout` that inherited `--ere-color-canvas: #E9ECEF` but retain rigid grid boxes, old buttons, and legacy table padding).
- **Category 4 (Still Using Legacy Design / Outdated Visual Language):** 46 pages (All core authenticated dashboards, login/registration wizard, seller operations, listing creation 5-step wizard, agent CRM pipeline, host operations, multi-unit portfolio matrix, checkout/payout console, tenant portal, and admin center).
- **Category 5 (Visually Suitable / Minimal Polish Needed):** 4 pages (Public branded white-label showcase `portal/index.blade.php`, public health check JSON endpoints, printable invoice view `invoices/print.blade.php`).
- **Category 6 (Inaccessible / Fixture-Gated):** 0 pages (All authenticated routes are fully accessible via `/dev-login/{id}` and test seeders).

---

## 2. Granular Page-by-Page Audit by Functional Group

### GROUP A — Authentication and Account Experience
| View Template | Route / URI | Role | Current Status | Findings & Remediation Required |
|---|---|---|---|---|
| `auth/authenticate.blade.php` | `/login`, `/auth/authenticate` | Guest | **Category 4 (Legacy)** | Form is enclosed in a generic `max-w-md bg-white rounded-2xl border-slate-200` with teal-800 badges and buttons. Needs Havenly split-screen or architectural card on `#E9ECEF` canvas, electric lime accent badge, near-black primary CTA, high-contrast OTP slots. |
| `identity/verify.blade.php` | `/identity/verify` | Authenticated User | **Category 4 (Legacy)** | Ethiopian National ID (Fayda / Kebele) upload form uses legacy teal buttons and plain grey alerts. Requires architectural verification badge, secure vault styling, and lime upload targets. |
| `tenant/profile.blade.php` | `/tenant/profile` | Tenant / User | **Category 3 (Inherited)** | Uses default form inputs with legacy border styles. Needs rounded-[24px] white card framing, electric lime focus rings, and clean status pills. |

---

### GROUP B — Normal User Dashboard & Buyer Experience
| View Template | Route / URI | Role | Current Status | Findings & Remediation Required |
|---|---|---|---|---|
| `dashboard/index.blade.php` | `/dashboard` | User / Buyer | **Category 4 (Legacy)** | Contains hardcoded legacy `#0f3a38` (saffron teal) and `#134e4a` buttons, plain grey stat boxes, and old navigation tabs. Needs conversion to Havenly floating rounded cards, near-black action bars, and electric lime indicators. |
| `buyer/favorites.blade.php` | `/buyer/favorites` | Buyer | **Category 3 (Inherited)** | Inherits layout but card grid lacks consistent empty state and responsive filter bar. |
| `buyer/saved-searches.blade.php` | `/saved-searches` | Buyer | **Category 4 (Legacy)** | Plain table format with small grey delete buttons. Needs Havenly search query cards with quick-toggle frequency pills. |
| `buyer/collections/index.blade.php` | `/buyer/collections` | Buyer | **Category 3 (Inherited)** | Needs architectural card containers and rounded cover photo previews. |
| `buyer/collections/show.blade.php` | `/buyer/collections/{slug}` | Buyer | **Category 3 (Inherited)** | Grid of properties inside collection needs new `<x-ere.property-card>` styling. |
| `messages/inbox.blade.php` | `/messages` | Authenticated User | **Category 4 (Legacy)** | Legacy chat UI with sharp message bubbles and harsh borders. Needs modern conversational messaging container with lime delivery ticks. |
| `notifications/preferences.blade.php` | `/notifications/preferences` | Authenticated User | **Category 4 (Legacy)** | Old checkbox list with teal toggles. Needs modern switch toggles with electric lime active state. |
| `support/index.blade.php` | `/support/tickets` | Authenticated User | **Category 4 (Legacy)** | Table view with plain badges. Needs ticket cards with SLA countdown pills and status chips. |
| `support/create.blade.php` | `/support/tickets/create` | Authenticated User | **Category 4 (Legacy)** | Plain form with old submit button. Needs clean input fields and upload dropzone. |
| `support/show.blade.php` | `/support/tickets/{uuid}` | Authenticated User | **Category 4 (Legacy)** | Ticket conversation thread needs modern message cards. |

---

### GROUP C — Seller Dashboard and Property Management
| View Template | Route / URI | Role | Current Status | Findings & Remediation Required |
|---|---|---|---|---|
| `seller/dashboard.blade.php` | `/seller/dashboard` | Property Owner / Seller | **Category 4 (Legacy)** | Uses `text-teal-800`, `border-slate-200`, sharp action buttons, and plain KPI cards. Needs Havenly stat cards, near-black action pill bar, and electric lime badges. |
| `listings/wizard.blade.php` | `/listings/create`, `/listings/wizard` | Seller / Agent | **Category 4 (Legacy)** | 5-step wizard uses `border-teal-700 bg-teal-50 text-teal-900`, legacy input borders, and old progress strip. Needs Havenly step progress indicators, lime radio mode buttons, rounded-[14px] inputs, and modern Quality Score meter. |
| `listings/create-selector.blade.php`| `/listings/create/select` | Seller / Agent | **Category 4 (Legacy)** | Selector cards for Standard Listing vs. Virtual Tour vs. Project Unit use outdated border highlights. |

---

### GROUP D — Agent, Agency and CRM Workspace
| View Template | Route / URI | Role | Current Status | Findings & Remediation Required |
|---|---|---|---|---|
| `crm/dashboard.blade.php` | `/crm/dashboard` | Agent / Broker | **Category 4 (Legacy)** | Negotiation room and lead pipeline use legacy colors, plain tables, and cramped calculator inputs. Needs Havenly multi-round negotiation timeline, electric lime accept buttons, and modern commission split cards. |
| `agents/index.blade.php` | `/agents` | Public | **Category 2 (Partial)** | Agent directory cards updated to `<x-ere.agent-card>`, but page header and filter controls need Havenly search capsule styling. |
| `agents/show.blade.php` | `/agents/{code}` | Public | **Category 3 (Inherited)** | Agent profile has legacy hero banner. Needs high-contrast architectural card with verified badge and listing portfolio grid. |
| `company/public/index.blade.php` | `/companies` | Public | **Category 2 (Partial)** | Updated cards, but page header and search pills need Havenly alignment. |
| `company/public/show.blade.php` | `/companies/{slug}` | Public | **Category 3 (Inherited)** | Company profile banner and branch selector need architectural photo headers and lime accent buttons. |

---

### GROUP E — Host and Short-Stay Operations
| View Template | Route / URI | Role | Current Status | Findings & Remediation Required |
|---|---|---|---|---|
| `host/dashboard.blade.php` | `/host/dashboard` | Host | **Category 4 (Legacy)** | Housekeeping pipeline, deposit custody, and review scoring use generic status colors. Needs Havenly Kanban cards, electric lime status chips, and modern financial settlement calculator. |
| `host/experiences/index.blade.php` | `/host/experiences` | Experience Host | **Category 4 (Legacy)** | Table of host tours and slots needs modern card inventory layout. |
| `host/experiences/create.blade.php`| `/host/experiences/create` | Experience Host | **Category 4 (Legacy)** | Tour creation form needs rounded inputs and slot timing cards. |
| `host/experiences/edit.blade.php` | `/host/experiences/{id}/edit`| Experience Host | **Category 4 (Legacy)** | Needs matching form design with slot management. |
| `stays/trip.blade.php` | `/stays/bookings/{uuid}` | Guest | **Category 4 (Legacy)** | Reservation trip manager, digital lock PIN display, and check-in buttons use plain layout. Needs luxury stay voucher card with lime check-in CTA. |
| `experiences/booking-confirmation.blade.php` | `/experiences/bookings/{code}` | Guest | **Category 4 (Legacy)** | Confirmation receipt needs high-contrast architectural styling. |

---

### GROUP F — Developer and Project Management
| View Template | Route / URI | Role | Current Status | Findings & Remediation Required |
|---|---|---|---|---|
| `projects/index.blade.php` | `/projects` | Public / Developer | **Category 2 (Partial)** | Directory cards have basic updates; needs Havenly hero header and project filter pills. |
| `projects/show.blade.php` | `/projects/{slug}` | Public / Developer | **Category 3 (Inherited)** | Bole Tower Residences showcase has good specs but unit inventory table needs Havenly status chips and lime reservation action. |
| `projects/create.blade.php` | `/projects/create` | Developer | **Category 4 (Legacy)** | Development creation form uses legacy inputs and unstyled milestone table. |
| `projects/manage.blade.php` | `/projects/{slug}/manage` | Developer | **Category 4 (Legacy)** | Construction milestone updates and unit pricing manager need architectural dashboard cards. |
| `buyer/contracts/show.blade.php` | `/contracts/{uuid}` | Buyer / Developer | **Category 4 (Legacy)** | Statutory Sales Contract under Proclamation 1357/2024 uses generic border box. Needs legal instrument styling with verified registry seals. |

---

### GROUP G — Enterprise Property Management
| View Template | Route / URI | Role | Current Status | Findings & Remediation Required |
|---|---|---|---|---|
| `portfolio/dashboard.blade.php` | `/portfolio/dashboard` | Company Admin | **Category 4 (Legacy)** | Uses `border-slate-200`, `rounded-2xl`, and generic text colors. Needs Havenly KPI cards with bold Plus Jakarta Sans metrics, rounded branch selector, and clean financial overview. |
| `portfolio/matrix.blade.php` | `/portfolio/matrix` | Company Admin | **Category 4 (Legacy)** | Currently uses `<x-app-layout>` instead of dashboard shell. Table has legacy teal font classes. Needs modern unit status chips (`#00E640` occupied, `#5A626A` vacant), floor indicators, and rounded container. |
| `portfolio/mandates.blade.php` | `/portfolio/mandates` | Company Admin | **Category 4 (Legacy)** | Mandate agreement table needs architectural cards and expiration indicators. |
| `maintenance/index.blade.php` | `/maintenance` | Manager / Owner | **Category 4 (Legacy)** | Work order table uses standard HTML borders. Needs operational cards with urgency badges (Critical, Normal, Low) and cost rollups. |
| `maintenance/show.blade.php` | `/maintenance/{uuid}` | Manager / Owner | **Category 4 (Legacy)** | Ticket detail needs technician assignment drawer and invoice link card. |
| `maintenance/create.blade.php` | `/maintenance/create` | Tenant / Owner | **Category 4 (Legacy)** | Work order submission form needs modern photo upload targets and category pills. |
| `invoices/index.blade.php` | `/invoices` | Finance / Enterprise | **Category 4 (Legacy)** | Tax invoice list uses standard table. Needs VAT/Withholding summary chips and download actions. |
| `invoices/show.blade.php` | `/invoices/{uuid}` | Finance / Enterprise | **Category 4 (Legacy)** | Official ERCA-compliant tax invoice needs crisp print/screen styling with QR code and company letterhead. |
| `invoices/create.blade.php` | `/invoices/create` | Finance / Enterprise | **Category 4 (Legacy)** | Invoice generator needs line-item repeater with live ETB recalculation. |
| `company/members/index.blade.php`| `/companies/{id}/members` | Company Admin | **Category 4 (Legacy)** | Member roster table needs role pills and invitation drawer. |
| `company/branches/index.blade.php`| `/companies/{id}/branches` | Company Admin | **Category 4 (Legacy)** | Branch cards need PostGIS location tags and manager avatars. |
| `company/branding/edit.blade.php` | `/companies/{id}/branding` | Company Admin | **Category 4 (Legacy)** | Tenant white-label customizer needs live preview container and color picker cards. |
| `tenant/leases/index.blade.php` | `/tenant/leases` | Tenant / Landlord | **Category 4 (Legacy)** | Active lease summary needs payment schedule timeline. |
| `tenant/applications/index.blade.php`| `/rental-applications`| Tenant / Landlord | **Category 4 (Legacy)** | Application review cards need verification level checks. |
| `tenant/rent/schedule.blade.php` | `/tenant/rent-schedule`| Tenant / Landlord | **Category 4 (Legacy)** | Payment frequency calendar needs electric lime confirmation triggers. |

---

### GROUP H — Financial and Payment Pages
| View Template | Route / URI | Role | Current Status | Findings & Remediation Required |
|---|---|---|---|---|
| `payments/checkout-and-payouts.blade.php` | `/payments/checkout`, `/payments/payouts` | Finance / User | **Category 4 (Legacy)** | Contains `bg-gradient-to-r from-amber-50 to-orange-50` and old dark classes. Needs Havenly near-black card containers, electric lime checkout pills, and 4-eyes approval workflow buttons. |
| `payments/reconciliation.blade.php` | `/payments/reconciliation` | Finance Officer | **Category 4 (Legacy)** | Daily bank settlement ledger needs high-contrast variance tags and CBE batch import cards. |
| `payments/show.blade.php` | `/payments/{uuid}` | User / Finance | **Category 4 (Legacy)** | Transaction receipt needs electronic seal and ETB statutory breakdown. |
| `subscriptions/index.blade.php` | `/subscriptions` | User / Agent / Developer | **Category 3 (Inherited)** | Pricing tier cards have basic updates; needs Havenly featured plan card with electric lime highlight and monthly/annual switcher. |

---

### GROUP I — Phase 6 AI, Investment and Analytics
| View Template | Route / URI | Role | Current Status | Findings & Remediation Required |
|---|---|---|---|---|
| `calculators/mortgage.blade.php` | `/calculators/mortgage` | Public | **Category 3 (Inherited)** | Calculator functional but slider thumbs and amortization table need Havenly design token styling. |
| `calculators/investment-yield.blade.php`| `/calculators/investment-yield`| Public | **Category 3 (Inherited)** | Gross yield and payback period charts need high-contrast metrics. |
| `valuation/calculator.blade.php` | `/valuation/calculate` | Public / Investor | **Category 3 (Inherited)** | Hedonic pricing estimator form needs architectural cards and confidence interval pills. |
| `recommendations/index.blade.php`| `/recommendations` | Buyer / User | **Category 3 (Inherited)** | Fit-score cards need modern badge treatment and reason tags. |
| `portfolio/investor/index.blade.php`| `/portfolio/investor` | Investor | **Category 4 (Legacy)** | Portfolio list uses basic layout. Needs Net Operating Income (NOI), Cap Rate, and capital appreciation KPI cards. |
| `portfolio/investor/show.blade.php` | `/portfolio/investor/{uuid}` | Investor | **Category 4 (Legacy)** | Asset breakdown table needs IRR and cash-on-cash return meters. |
| `admin/settings/ai-providers.blade.php`| `/admin/settings/ai-providers` | Super Admin | **Category 4 (Legacy)** | Centralized AI management works well but uses sharp borders and old status colors. Needs Havenly dark settings card, electric lime test indicators, and clean provider tabs. |

---

### GROUP J — Government, Verification and Operations
| View Template | Route / URI | Role | Current Status | Findings & Remediation Required |
|---|---|---|---|---|
| `admin/settings/government-gateway.blade.php`| `/admin/settings/government-gateway`| Super Admin | **Category 4 (Legacy)** | National land registry and ERCA e-invoicing settings need Havenly secure admin cards. |
| `admin/settings/operations.blade.php` | `/admin/settings/operations` | Super Admin | **Category 4 (Legacy)** | System health telemetry, Horizon queues, and DR runbook need clean dark observability panels. |
| `services/inspections/show.blade.php` | `/services/inspections/{code}` | Client / Inspector | **Category 4 (Legacy)** | 4-part weighted inspection certificate needs digital vault seal and breakdown progress bars. |
| `services/bookings/show.blade.php` | `/services/bookings/{code}` | Client / Specialist | **Category 4 (Legacy)** | Specialist booking drawer needs schedule calendar card. |
| `professionals/index.blade.php` | `/professionals` | Public | **Category 2 (Partial)** | Directory cards updated; needs Havenly hero header and specialist discipline pills. |
| `admin/moderation/index.blade.php` | `/admin/moderation` | Moderator | **Category 4 (Legacy)** | Listing moderation queue needs 3-pane reviewer layout with quick approve/reject pills. |
| `admin/security/index.blade.php` | `/admin/security` | Platform Admin | **Category 4 (Legacy)** | Fraud detection and rate-limiting watchdog need modern security audit cards. |

---

### GROUP K — Super Admin and Platform Admin
| View Template | Route / URI | Role | Current Status | Findings & Remediation Required |
|---|---|---|---|---|
| `admin/dashboard.blade.php` | `/admin/dashboard` | Super Admin | **Category 4 (Legacy)** | Admin intelligence center has legacy stat boxes and sharp table outlines. Needs Havenly executive summary cards, lime metric indicators, and clean navigation. |
| `admin/rbac/index.blade.php` | `/admin/rbac` | Super Admin | **Category 4 (Legacy)** | 14-role matrix and staff assignment tables need modern permission chips. |
| `admin/cma/index.blade.php` | `/admin/cma` | Super Admin | **Category 4 (Legacy)** | Content management cards need modern publishing preview cards. |
| `admin/languages/index.blade.php` | `/admin/languages` | Super Admin | **Category 4 (Legacy)** | Translation dictionary table needs high-density inline editors with lime save buttons. |
| `admin/locations/index.blade.php` | `/admin/locations` | Super Admin | **Category 4 (Legacy)** | 11 subcity hierarchy manager needs modern tree view and GIS boundary tags. |
| `admin/subscriptions/plans/index.blade.php`| `/admin/subscriptions/plans`| Super Admin | **Category 4 (Legacy)** | Plan configuration cards need feature entitlement checklist chips. |

---

## 3. Core Component Modernization Strategy

Before applying page-specific redesigns, the following foundation components must be systematically upgraded to ensure seamless propagation across all views:

1. **`components/ere/dashboard-shell.blade.php`:**
   - Soften container edges to `rounded-[28px]` or `rounded-[32px]`.
   - Upgrade sticky header to high-contrast clean bar with electric lime `EP` emblem, rounded user pill, and workspace status badge.
   - Refine sidebar navigation items with `rounded-[14px]`, smooth transitions, and electric lime indicator pills for active routes.
   - Set content wrapper to pale canvas `#E9ECEF` with crisp `#FFFFFF` cards.

2. **`components/ere/stat-card.blade.php`:**
   - Elevate cards with `rounded-[24px] border border-black/5 bg-white p-6 shadow-sm hover:shadow-md hover:border-black/15 transition-all`.
   - Upgrade numbers to Plus Jakarta Sans font-display and add electric lime badge variants.

3. **`components/ere/input.blade.php` & `components/ere/select.blade.php`:**
   - Soften inputs to `rounded-[14px]` with pale `#F6F7F9` background, subtle border `border-black/10`, and high-contrast focus ring in electric lime `focus:border-[#00E640] focus:ring-2 focus:ring-[#00E640]/25`.

4. **`components/ere/data-table.blade.php`:**
   - Modernize tables with `rounded-[24px] border border-black/5 bg-white shadow-sm overflow-hidden`.
   - Set header background to `#F6F7F9` with refined typography and soft row hover states.

5. **`components/ere/tab-group.blade.php` & `components/ere/empty-state.blade.php`:**
   - Upgrade tabs to rounded capsule pill bars with near-black and white active states.
   - Upgrade empty states to soft rounded-[28px] containers with clean action buttons.

---

## 4. Execution Sequence & Visual Evidence Verification Plan

We will proceed strictly in the 11-group order specified by the requirements:
1. **Foundation & Shared Components:** Upgrade `dashboard-shell.blade.php`, `stat-card.blade.php`, `input.blade.php`, `select.blade.php`, `data-table.blade.php`.
2. **Phase A (Auth & Onboarding):** Redesign `auth/authenticate.blade.php`, `identity/verify.blade.php`. Capture baseline and redesigned screenshots.
3. **Phase B (User Dashboard):** Redesign `dashboard/index.blade.php`, `messages/inbox.blade.php`. Capture screenshots.
4. **Phase C (Seller & Wizard):** Redesign `seller/dashboard.blade.php`, `listings/wizard.blade.php`. Capture screenshots.
5. **Phase D (Agent CRM):** Redesign `crm/dashboard.blade.php`, `agents/show.blade.php`. Capture screenshots.
6. **Phase E (Host Operations):** Redesign `host/dashboard.blade.php`, `stays/trip.blade.php`. Capture screenshots.
7. **Phase F (Developer & Projects):** Redesign `projects/index.blade.php`, `projects/show.blade.php`, `buyer/contracts/show.blade.php`. Capture screenshots.
8. **Phase G (Enterprise & Matrix):** Redesign `portfolio/matrix.blade.php`, `portfolio/dashboard.blade.php`, `maintenance/index.blade.php`. Capture screenshots.
9. **Phase H (Payments & Checkout):** Redesign `payments/checkout-and-payouts.blade.php`, `subscriptions/index.blade.php`. Capture screenshots.
10. **Phase I (AI, AVM & Portfolios):** Redesign `portfolio/investor/index.blade.php`, `valuation/calculator.blade.php`, `admin/settings/ai-providers.blade.php`. Capture screenshots.
11. **Phase J & K (Gov, Verification & Admin):** Redesign `admin/dashboard.blade.php`, `admin/settings/government-gateway.blade.php`, `admin/rbac/index.blade.php`. Capture screenshots.
12. **Final Verification:** Execute complete test suite (`php artisan test`, `npx playwright test`, `npm run build`, `php artisan view:cache`) and compile final report.

