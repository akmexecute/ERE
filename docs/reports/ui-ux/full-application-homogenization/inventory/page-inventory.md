# ERE Full Application Page Inventory & Baseline Audit Classification
Generated from live Playwright baseline run across 133 page entries (`docs/reports/ui-ux/full-application-homogenization/page-audit/baseline-telemetry.json`).

## Baseline Summary Metrics
- **Total Page Targets Audited:** 133
- **HTTP >= 400 Errors:** 11
- **Unexpected Redirects:** 3
- **Mobile (390px) Horizontal Overflows:** 6
- **Tablet (768px) Horizontal Overflows:** 91
- **Desktop (1440px) Horizontal Overflows:** 0
- **Pages with Console / Page / Network Errors:** 14
- **Pages with Broken Images:** 2
- **Pages with Legacy `#00E640` Injection:** 120
- **Pages with Legacy `#C5A059` Gold Tokens:** 2
- **Pages with Legacy `teal-*` Classes:** 100
- **Pages with Dark `slate-800/900` Chrome:** 124

## Complete Page Inventory Table
| ID | Module | Page Name | URI | Actor | Blade View | Baseline HTTP / Routing | Baseline Visual & Technical Flags | Planned Action |
| :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- | :--- |
| P001 | M03-Marketplace | Public Homepage | `/` | visitor | `welcome.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | minor shell polish + fix tablet overflow |
| P002 | M03-Marketplace | Property Listings Catalog | `/listings` | visitor | `marketplace/listings.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | minor shell polish + fix tablet overflow |
| P003 | M03-Marketplace | Map Split Search View | `/search` | visitor | `marketplace/search-split-view.blade.php` | 200 (Direct render) | Tab overflow 948px, 2 broken img, #00E640, #C5A059, teal-*, slate-800/900 | homogenize |
| P004 | M03-Marketplace | Property Detail Page | `/listings/luxury-property-bole-3` | visitor | `marketplace/property-detail.blade.php` | 200 (Direct render) | Tab overflow 948px, JS/Console errs, #00E640, #C5A059, teal-*, slate-800/900 | homogenize |
| P005 | M03-Marketplace | Property Side-by-Side Comparison | `/compare?ids=3,4` | visitor | `marketplace/compare.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P006 | M22-Projects | Development Projects Directory | `/projects` | visitor | `projects/index.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P007 | M22-Projects | Development Project Showcase | `/projects/bole-tower-residences` | visitor | `projects/show.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P008 | M22-Projects | Create Development Project | `/projects/create` | developer | `projects/create.blade.php` | 403 (Direct render) | HTTP 403, JS/Console errs, slate-800/900 | fix auth/actor + homogenize |
| P009 | M22-Projects | Manage Project Units & Milestones | `/projects/bole-tower-residences/manage` | developer | `projects/manage.blade.php` | 403 (Direct render) | HTTP 403, JS/Console errs, slate-800/900 | fix auth/actor + homogenize |
| P010 | M19-Agency | Licensed Agents Directory | `/agents` | visitor | `agents/index.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P011 | M19-Agency | Agent Public Profile | `/agents/AGT-ETH-000186` | visitor | `agents/show.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P012 | M19-Company | Companies & Developers Directory | `/companies` | visitor | `company/public/index.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P013 | M19-Company | Company Public Profile | `/companies/abyssinia-premier-brokerage` | visitor | `company/public/show.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P014 | M15-Stays | Short-Term Stays Marketplace | `/stays` | visitor | `stays/index.blade.php` | 200 (Direct render) | Tab overflow 948px, 1 broken img, #00E640, teal-*, slate-800/900 | homogenize |
| P015 | M15-Stays | Short-Stay Detail & Booking | `/stays/modern-garden-villa-bole` | visitor | `stays/show.blade.php` | 500 (Direct render) | HTTP 500, JS/Console errs | fix bug + redesign |
| P016 | M16-Stays | Guest Stay Trip Manager | `/stays/bookings/0baafb57-f40b-4814-ac85-5768663918f1` | guest | `stays/trip.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P017 | M37-Experiences | Local Experiences Marketplace | `/experiences` | visitor | `experiences/index.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P018 | M37-Experiences | Experience Detail & Slot Booking | `/experiences/authentic-three-round-coffee-ceremony-piazza` | visitor | `experiences/show.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P019 | M37-Experiences | Experience Booking Confirmation | `/experiences/booking/EBK-2026-DEMO001` | guest | `experiences/booking-confirmation.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P020 | M37-Professionals | Certified Professionals Directory | `/professionals` | visitor | `professionals/index.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P021 | M37-Professionals | Professional Specialist Profile | `/professionals/PRO-2026-LICE556` | visitor | `professionals/show.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P022 | M37-Professionals | Professional Onboarding Form | `/professionals/register` | buyer | `professionals/register.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P023 | M37-Services | Professional Service Booking Detail | `/services/bookings/SBK-2026-INSP99` | guest | `services/bookings/show.blade.php` | 500 (Direct render) | HTTP 500, JS/Console errs | fix bug + redesign |
| P024 | M37-Services | Create Property Inspection Report | `/services/bookings/1/inspection/create` | admin | `services/inspections/create.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P025 | M37-Services | Signed Inspection Report Certificate | `/services/inspections/INSP-2026-PASS88` | guest | `services/inspections/show.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P026 | M34-VirtualTours | 360 Virtual Tour Public Viewer | `/virtual-tours/tour-e2e-demo-uuid-001` | visitor | `virtual-tours/public-viewer.blade.php` | 200 (Direct render) | Mob overflow 465px, JS/Console errs, teal-*, slate-800/900 | homogenize |
| P027 | M34-VirtualTours | 360 Virtual Tour Builder | `/properties/1/virtual-tour` | seller | `virtual-tours/manage.blade.php` | 200 (Redirects -> `/subscriptions`) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P028 | M38-WhiteLabel | White-Label Company Portal | `/portal/sunshine` | visitor | `portal/index.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P029 | M33-Subscriptions | Membership Plans & Pricing | `/subscriptions` | visitor | `subscriptions/index.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P030 | M35-Calculators | Mortgage Calculator | `/calculators/mortgage` | visitor | `calculators/mortgage.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P031 | M35-Calculators | Investment Yield & NOI Calculator | `/calculators/investment-yield` | visitor | `calculators/investment-yield.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P032 | M35-AVM | Automated Property Valuation (AVM) | `/valuation/calculate` | visitor | `valuation/calculator.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P033 | M36-AI | AI Property Recommendations Feed | `/recommendations` | buyer | `recommendations/index.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P034 | M01-Auth | Unified Login (OTP / Password) | `/login` | visitor | `auth/authenticate.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P035 | M01-Auth | User Registration | `/register` | visitor | `auth/register.blade.php` | 200 (Redirects -> `/login`) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P036 | M01-Auth | Account Claim Verification (OTP) | `/register/claim` | visitor_claim | `auth/claim-verify.blade.php` | 200 (Redirects -> `/login`) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P037 | M01-Auth | Forgot Password Request | `/forgot-password` | visitor | `auth/forgot-password.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P038 | M01-Auth | Reset Password Form | `/reset-password/demo-e2e-token?email=buyer.e2e@ethioproperty.et` | visitor | `auth/reset-password.blade.php` | 200 (Direct render) | Tab overflow 948px, #00E640, teal-*, slate-800/900 | homogenize |
| P039 | M01-Auth | Email Verification Notice | `/email/verify` | unverified | `auth/verify-email.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P040 | M01-StaffAuth | Staff Invitation Acceptance | `/staff/invitations/e2e-demo-invite-token` | visitor | `staff/invitations/accept.blade.php` | 200 (Direct render) | #00E640 | homogenize |
| P041 | M01-StaffAuth | Staff First-Login Password Change | `/staff/password-change` | pwdchange_staff | `staff/password-change.blade.php` | 200 (Direct render) | #00E640 | homogenize |
| P042 | M22-Identity | Fayda & Identity Verification | `/identity/verify` | buyer | `identity/verify.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P043 | M10-Dashboard | Buyer Unified Dashboard (Listings Tab) | `/dashboard` | buyer | `dashboard/index.blade.php` | 200 (Direct render) | #00E640, teal-*, slate-800/900 | homogenize |
| P044 | M10-Dashboard | Buyer Dashboard (Purchases & Deals Tab) | `/dashboard?tab=purchases` | buyer | `dashboard/index.blade.php` | 200 (Direct render) | #00E640, teal-*, slate-800/900 | homogenize |
| P045 | M10-Dashboard | Buyer Dashboard (Profile & Credentials Tab) | `/dashboard?tab=profile` | buyer | `dashboard/index.blade.php` | 200 (Direct render) | #00E640, teal-*, slate-800/900 | homogenize |
| P046 | M10-Buyer | Buyer Saved Favorites | `/favorites` | buyer | `buyer/favorites.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P047 | M10-Buyer | Buyer Property Collections | `/collections` | buyer | `buyer/collections/index.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P048 | M10-Buyer | Buyer Collection Detail | `/collections/col-e2e-demo-0001` | buyer | `buyer/collections/show.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P049 | M10-Buyer | Buyer Saved Searches & Alerts | `/saved-searches` | buyer | `buyer/saved-searches.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P050 | M24-Contracts | Buyer Sales Contract & Seller Identity | `/buyer/contracts/OFR-E2E-TEST-001` | admin | `buyer/contracts/show.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P051 | M11-Messaging | Contextual Inquiries & Messaging Inbox | `/inbox` | buyer | `messages/inbox.blade.php` | 500 (Direct render) | HTTP 500, JS/Console errs | fix bug + redesign |
| P052 | M12-Preferences | Notification Channel Preferences | `/notifications/preferences` | buyer | `notifications/preferences.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P053 | M12-Support | Support Tickets Index | `/support/tickets` | buyer | `support/index.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P054 | M12-Support | Create Support Ticket | `/support/tickets/create` | buyer | `support/create.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P055 | M12-Support | Support Ticket Detail | `/support/tickets/tkt-e2e-demo-0001` | buyer | `support/show.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P056 | M12-Seller | Seller Operations Dashboard | `/seller/dashboard` | seller | `seller/dashboard.blade.php` | 500 (Direct render) | HTTP 500, JS/Console errs | fix bug + redesign |
| P057 | M08-Listing | Listing Creation Type Selector | `/listings/create` | seller | `listings/create-selector.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P058 | M08-Listing | Listing 5-Step Creation Wizard | `/listings/wizard` | seller | `listings/wizard.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P059 | M20-CRM | Agent CRM & Negotiation Pipeline | `/crm/dashboard` | agent | `crm/dashboard.blade.php` | 200 (Direct render) | #00E640, teal-*, slate-800/900 | homogenize |
| P060 | M19-Company | Company Members & Roles Roster | `/company/1/members` | manager | `company/members/index.blade.php` | 403 (Direct render) | HTTP 403, JS/Console errs, slate-800/900 | fix auth/actor + homogenize |
| P061 | M19-Company | Company Member Scope Detail | `/company/1/members/1` | manager | `company/members/show.blade.php` | 403 (Direct render) | HTTP 403, JS/Console errs, slate-800/900 | fix auth/actor + homogenize |
| P062 | M19-Company | Company Branches Network | `/company/1/branches` | manager | `company/branches/index.blade.php` | 200 (Direct render) | #00E640, slate-800/900 | homogenize |
| P063 | M19-Company | Company Branch Detail | `/company/1/branches/1` | manager | `company/branches/show.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P064 | M19-Company | Company White-Label Branding Settings | `/company/1/branding` | admin | `company/branding/edit.blade.php` | 200 (Direct render) | #00E640, slate-800/900 | homogenize |
| P065 | M16-Host | Host Operations & Housekeeping Dashboard | `/host/dashboard` | host | `host/dashboard.blade.php` | 200 (Direct render) | JS/Console errs, #00E640, teal-*, slate-800/900 | homogenize |
| P066 | M16-Host | Host Profile Page | `/host/profile` | host | `host/profile.blade.php` | 500 (Direct render) | HTTP 500, JS/Console errs | fix bug + redesign |
| P067 | M37-HostExp | Host Experiences Manager | `/host/experiences` | host_almaz | `host/experiences/index.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P068 | M37-HostExp | Create Tourism Experience | `/host/experiences/create` | host | `host/experiences/create.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P069 | M37-HostExp | Edit Tourism Experience & Slots | `/host/experiences/1/edit` | host_almaz | `host/experiences/edit.blade.php` | 200 (Direct render) | Mob overflow 1090px, Tab overflow 1090px, #00E640, teal-*, slate-800/900 | homogenize |
| P070 | M25-Tenant | Tenant Readiness Profile | `/tenant/profile` | tenant | `tenant/profile.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P071 | M25-Tenant | Rental Applications Directory | `/rental-applications` | tenant | `tenant/applications/index.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P072 | M25-Tenant | Submit Rental Application Form | `/rental-applications/create` | tenant | `tenant/applications/create.blade.php` | 200 (Direct render) | Mob overflow 745px, Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P073 | M25-Tenant | Rental Application Detail | `/rental-applications/8a8743d1-47a4-481a-95c9-7263a3e2555c` | tenant | `tenant/applications/show.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P074 | M26-Lease | Lease Contracts Directory | `/leases` | tenant | `tenant/leases/index.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P075 | M26-Lease | Lease Contract & Move-in Inspection | `/leases/54e7f065-ee05-4757-ab82-49ba6b511bf0` | tenant | `tenant/leases/show.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P076 | M27-Rent | Lease Rent Schedule & Payments | `/leases/54e7f065-ee05-4757-ab82-49ba6b511bf0/rent-schedule` | tenant | `tenant/rent/schedule.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P077 | M27-Rent | Official Rental Receipt | `/rental-receipts/1af45c99-d607-4e2e-abfa-e50fd024d1e9` | buyer | `tenant/rent/receipt.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P078 | M28-Maintenance | Maintenance Requests & Work Orders | `/maintenance` | propmanager | `maintenance/index.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P079 | M28-Maintenance | Submit Maintenance Request | `/maintenance/create` | tenant | `maintenance/create.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P080 | M28-Maintenance | Maintenance Work Order Detail | `/maintenance/mnt-e2e-demo-0001` | tenant | `maintenance/show.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P081 | M29-Portfolio | Enterprise Portfolio Dashboard | `/portfolio/dashboard` | propmanager | `portfolio/dashboard.blade.php` | 200 (Direct render) | #00E640, slate-800/900 | homogenize |
| P082 | M29-Portfolio | Multi-Unit Portfolio Occupancy Matrix | `/portfolio/matrix` | propmanager | `portfolio/matrix.blade.php` | 200 (Direct render) | #00E640, slate-800/900 | homogenize |
| P083 | M29-Portfolio | Management Mandates Registry | `/portfolio/mandates` | propmanager | `portfolio/mandates.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P084 | M36-Investor | Investor Portfolio Index & KPIs | `/portfolio/investor` | investor | `portfolio/investor/index.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P085 | M36-Investor | Create Investor Portfolio | `/portfolio/investor/portfolios/create` | investor | `portfolio/investor/create.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P086 | M36-Investor | Investor Portfolio Analytics Show | `/portfolio/investor/portfolios/1` | investor | `portfolio/investor/show.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P087 | M36-Investor | Edit Investor Portfolio | `/portfolio/investor/portfolios/1/edit` | investor | `portfolio/investor/edit.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P088 | M30-Invoicing | ETB Tax Invoices Directory | `/invoices` | admin | `invoices/index.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P089 | M30-Invoicing | Create ETB Tax Invoice | `/invoices/create` | admin | `invoices/create.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P090 | M30-Invoicing | Tax Invoice Detail | `/invoices/inv-e2e-demo-0001` | admin | `invoices/show.blade.php` | 200 (Direct render) | Mob overflow 486px, Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P091 | M30-Invoicing | Printable Tax Invoice Sheet | `/invoices/inv-e2e-demo-0001/print` | admin | `invoices/print.blade.php` | 200 (Direct render) | Mob overflow 401px, teal-* | homogenize |
| P092 | M31-Payments | Unified Checkout & Bank Slip Submission | `/payments/checkout` | buyer | `payments/checkout-and-payouts.blade.php` | 200 (Direct render) | #00E640, slate-800/900 | homogenize |
| P093 | M32-Payouts | 4-Eyes Host & Landlord Payout Console | `/payouts` | finance | `payments/checkout-and-payouts.blade.php` | 200 (Direct render) | #00E640, slate-800/900 | homogenize |
| P094 | M31-Payments | Payment Transaction Receipt | `/payments/01a2027a-206f-7378-95fc-e02a883bb2d0` | admin | `payments/show.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P095 | M31-Payments | Finance Bank Reconciliation Ledger | `/admin/payments/reconciliation` | finance | `payments/reconciliation.blade.php` | 403 (Direct render) | HTTP 403, JS/Console errs, slate-800/900 | fix auth/actor + homogenize |
| P096 | M00-Admin | National Admin Intelligence Center | `/admin/dashboard` | admin | `admin/dashboard.blade.php` | 200 (Direct render) | #00E640, slate-800/900 | homogenize |
| P097 | M00-i18n | Language Catalog & Translations | `/admin/languages` | admin | `admin/languages/index.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P098 | M02-GIS | 8-Level Locations & GIS Registry | `/admin/locations` | admin | `admin/locations/index.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P099 | M01-Security | Security Watchdog & Account Control | `/admin/security` | admin | `admin/security/index.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P100 | M08-Taxonomy | Property Taxonomy & Classifications | `/admin/taxonomy` | admin | `admin/taxonomy/index.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P101 | M13-Moderation | Listing Moderation Queue | `/admin/moderation` | moderator | `admin/moderation/index.blade.php` | 200 (Direct render) | Mob overflow 452px, Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P102 | M13-Moderation | Listing Moderation Review Workbench | `/admin/moderation/3` | moderator | `admin/moderation/show.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P103 | M01-Staff | Staff Directory & Employment Lifecycle | `/admin/staff` | admin | `admin/staff/index.blade.php` | 200 (Direct render) | #00E640, slate-800/900 | homogenize |
| P104 | M01-Staff | Create / Invite Staff Employee | `/admin/staff/create` | admin | `admin/staff/create.blade.php` | 200 (Direct render) | #00E640, slate-800/900 | homogenize |
| P105 | M01-Staff | Staff Member Profile & Controls | `/admin/staff/6` | admin | `admin/staff/show.blade.php` | 200 (Direct render) | #00E640, slate-800/900 | homogenize |
| P106 | M01-RBAC | RBAC Workbench Overview | `/admin/rbac` | admin | `admin/rbac/index.blade.php` | 200 (Direct render) | #00E640, teal-*, slate-800/900 | homogenize |
| P107 | M01-RBAC | RBAC Role Directory | `/admin/rbac/roles` | admin | `admin/rbac/roles.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P108 | M01-RBAC | RBAC Role Detail & Matrix | `/admin/rbac/roles/8` | admin | `admin/rbac/role-show.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P109 | M01-RBAC | RBAC Permission Catalog | `/admin/rbac/permissions` | admin | `admin/rbac/permissions.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P110 | M01-RBAC | RBAC Permission Detail | `/admin/rbac/permissions/1` | admin | `admin/rbac/permission-show.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P111 | M01-RBAC | RBAC Staff Assignments Directory | `/admin/rbac/staff` | admin | `admin/rbac/staff.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P112 | M01-RBAC | RBAC Staff Access Detail | `/admin/rbac/staff/25` | admin | `admin/rbac/staff-show.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P113 | M01-RBAC | RBAC Audit History Log | `/admin/rbac/audit` | admin | `admin/rbac/audit.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P114 | M00-Settings | Admin General & Translations Settings | `/admin/settings` | admin | `admin/settings.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P115 | M38-Settings | AI Provider Engine Management | `/admin/settings/ai-providers` | admin | `admin/settings/ai-providers.blade.php` | 200 (Direct render) | #00E640, slate-800/900 | homogenize |
| P116 | M38-Settings | Authentication Mode Settings | `/admin/settings/authentication` | admin | `admin/settings/authentication.blade.php` | 200 (Direct render) | #00E640, slate-800/900 | homogenize |
| P117 | M32-Settings | Financial & Two-Person Payout Security | `/admin/settings/financial-security` | admin | `admin/settings/financial-security.blade.php` | 200 (Direct render) | #00E640, teal-*, slate-800/900 | homogenize |
| P118 | M38-GovGateway | Government Gateway Connectors | `/admin/settings/government-gateway` | admin | `admin/settings/government-gateway.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P119 | M38-Operations | Operations, Retention & DR Console | `/admin/settings/operations` | admin | `admin/settings/operations.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P120 | M38-WhiteLabel | White-Label Tenants Administration | `/admin/settings/white-label` | admin | `admin/settings/white-label.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P121 | M33-Admin | Subscription Features Catalog | `/admin/subscriptions/features` | admin | `admin/subscriptions/features/index.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P122 | M33-Admin | Subscription Plans Manager | `/admin/subscriptions/plans` | admin | `admin/subscriptions/plans/index.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P123 | M34-Admin | Promotion Tier Packages Admin | `/admin/promotions` | admin | `admin/promotions/index.blade.php` | 500 (Direct render) | HTTP 500, JS/Console errs | fix bug + redesign |
| P124 | M34-Admin | Advertising Placements & Campaigns | `/admin/advertising` | admin | `admin/advertising/index.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P125 | M34-GIS | GIS Neighborhood Heatmaps Analytics | `/admin/gis/heatmaps` | admin | `admin/gis/heatmaps.blade.php` | 200 (Direct render) | Tab overflow 1050px, #00E640, teal-*, slate-800/900 | homogenize |
| P126 | M05-CMA | CMA Content & Theme Overview | `/admin/cma` | admin | `admin/cma/index.blade.php` | 200 (Direct render) | #00E640, slate-800/900 | homogenize |
| P127 | M05-CMA | CMA Managed Pages Index | `/admin/cma/pages` | admin | `admin/cma/pages/index.blade.php` | 200 (Direct render) | #00E640, slate-800/900 | homogenize |
| P128 | M05-CMA | CMA Homepage Builder & Sections | `/admin/cma/pages/home` | admin | `admin/cma/pages/show.blade.php` | 200 (Direct render) | #00E640, slate-800/900 | homogenize |
| P129 | M05-CMA | CMA Visual Theme Manager | `/admin/cma/theme` | admin | `admin/cma/theme/index.blade.php` | 200 (Direct render) | #00E640, slate-800/900 | homogenize |
| P130 | M05-CMA | CMA Theme Live Responsive Preview | `/admin/cma/theme/preview` | admin | `admin/cma/theme/preview.blade.php` | 200 (Direct render) | #00E640, slate-800/900 | homogenize |
| P131 | M05-CMA | CMA Media Library | `/admin/cma/media` | admin | `admin/cma/media/index.blade.php` | 200 (Direct render) | #00E640, slate-800/900 | homogenize |
| P132 | M05-CMA | CMA Navigation Menus Manager | `/admin/cma/navigation` | admin | `admin/cma/navigation/index.blade.php` | 200 (Direct render) | #00E640, slate-800/900 | homogenize |
| P133 | M05-CMA | CMA 4-Eyes Publishing & Rollback Queue | `/admin/cma/publishing` | admin | `admin/cma/publishing/index.blade.php` | 200 (Direct render) | #00E640, slate-800/900 | homogenize |
