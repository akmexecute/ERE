# ERE — Full Platform Traceable Inventory & Actor Mapping
## Complete Modules 00–38 + Staff Governance Architecture

**Generated:** 2026-11-22 09:45:48 UTC
**Application Stack:** Laravel 12 + PHP 8.4 + SQLite / PostgreSQL / PostGIS + Blade + Tailwind CSS v4 + Alpine.js
**Design Aesthetic:** Havenly Architectural Luxury Real Estate
**Total Registered Application Routes:** 395

### Executive Summary

This document establishes the end-to-end traceability matrix for the Ethiopian Real Estate Marketplace (ERE / EthioProperty). Every platform capability across Modules 00 through 38, along with the enterprise Staff Management & Credential Governance sub-system, is mapped directly to its canonical routes, controllers, Blade views, actor authorizations, and test coverage.

| Module | Module Title | Primary Routes | Target Actors | PHPUnit / Feature Tests | Playwright E2E Spec | Verification Status |
|---|---|---|---|---|---|---|
| **Module 00** | **Foundation, Design System & Asset Pipeline** | `/` | Public Visitor, All Actors | EreDesignSystemComponentsTest.php | design-system-visual-capture.spec.ts<br>capture-luxury-redesign.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 01** | **Core Architecture, Header, Footer & Localization** | `/`<br>`/search` | Public Visitor, All Actors | HomepageTranslationPersistenceTest.php | 01-public-and-auth.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 02** | **Public Marketplace, Property Search & Filters** | `/listings`<br>`/properties` | Public Visitor, Buyer, Tenant, Investor | MarketplacePublicPagesTest.php | 01-public-and-auth.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 03** | **Property Detail, Gallery & Presentation** | `/properties/{id}`<br>`/listings/{slug}` | Public Visitor, Buyer, Tenant | MarketplacePublicPagesTest.php | 02-buyer-and-seller-marketplace.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 04** | **Property Upload & Listing Wizard** | `/properties/create`<br>`/listings/create` | Seller / Property Owner, Agent, Agency Manager | PropertySubmissionTest.php | 02-buyer-and-seller-marketplace.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 05** | **Authentication, Dual Mode Login & Session Lifecycle** | `/login`<br>`/register`<br>`/auth/otp/send`<br>`/auth/otp/verify`<br>`/forgot-password`<br>`/reset-password` | Public Visitor, All Actors | AuthenticationModeAndNormalLoginTest.php<br>DualModeAccountLinkingTest.php | 01-public-and-auth.spec.ts<br>auth-modernization-showcase.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 06** | **Identity Verification & Fayda Gateway** | `/identity/verify`<br>`/admin/verifications` | Buyer, Seller, Staff Verification Officer | OtpAccountClaimingSecurityTest.php<br>StaffManagementTest.php | 02-buyer-and-seller-marketplace.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 07** | **Listing Moderation & Fraud Detection** | `/admin/moderation/listings` | Staff Moderator, Platform Admin, Super Admin | CriticalSecurityRemediationTest.php | 07-staff-and-platform-admin.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 08** | **Buyer Engagement, Saved Searches & Favorites** | `/favorites`<br>`/saved-searches`<br>`/price-alerts` | Buyer, Tenant, Investor | RoleBasedDashboardTest.php | 02-buyer-and-seller-marketplace.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 09** | **Inquiries & Direct Messaging** | `/inquiries`<br>`/inbox` | Buyer, Seller, Agent, Host | RoleBasedDashboardTest.php | 02-buyer-and-seller-marketplace.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 10** | **Notifications & Activity Center** | `/notifications` | All Authenticated Actors | RoleBasedDashboardTest.php | 02-buyer-and-seller-marketplace.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 11** | **Market Intelligence & Analytics** | `/valuation`<br>`/calculators/mortgage` | Buyer, Investor, Developer, Super Admin | Phase6AvmMortgageAndInvestmentAnalyticsTest.php | 06-developer-investor-portfolios.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 12** | **Customer Support & Helpdesk** | `/support/tickets`<br>`/admin/support` | All Users, Staff Customer Support | StaffManagementTest.php | 07-staff-and-platform-admin.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 13** | **Short-Stay Marketplace & Catalog** | `/stays` | Public Visitor, Guest / Booker, Short-Stay Host | MarketplacePublicPagesTest.php | 04-host-and-short-stay-concurrency.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 14** | **Stay Booking & Reservation Engine** | `/stays/book`<br>`/stays/bookings/{id}` | Guest / Booker, Short-Stay Host | RoleBasedDashboardTest.php | 04-host-and-short-stay-concurrency.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 15** | **Stay Operations, Housekeeping & Check-ins** | `/host/calendar`<br>`/cleaning-tasks` | Short-Stay Host, Staff Officer | RoleBasedDashboardTest.php | 04-host-and-short-stay-concurrency.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 16** | **Security Deposits, Damage Claims & Disputes** | `/host/claims`<br>`/admin/disputes` | Short-Stay Host, Guest / Booker, Staff Customer Support | ConfigurablePayoutSecurityPolicyTest.php | 04-host-and-short-stay-concurrency.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 17** | **Two-Way Reviews & Guest Reputation** | `/stays/{id}/reviews` | Guest / Booker, Short-Stay Host | MarketplacePublicPagesTest.php | 04-host-and-short-stay-concurrency.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 18** | **Agency Hierarchy & Branch Governance** | `/company/branches`<br>`/company/members` | Agency / Company Manager, Real Estate Agent | CompanyMembershipAndPolicyTest.php | 05-agent-crm-and-mandates.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 19** | **Agent CRM, Leads & Pipeline Management** | `/crm/leads`<br>`/crm/dashboard` | Real Estate Agent, Agency / Company Manager | RoleBasedDashboardTest.php | 05-agent-crm-and-mandates.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 20** | **Viewing Scheduling & Appointments** | `/api/v1/viewing-scheduler`<br>`/buyer/viewings` | Buyer, Tenant, Real Estate Agent | MarketplacePublicPagesTest.php | 02-buyer-and-seller-marketplace.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 21** | **Offers, Counter-Offers & Purchase Negotiations** | `/api/v1/negotiations`<br>`/buyer/offers` | Buyer, Seller / Property Owner, Real Estate Agent | RoleBasedDashboardTest.php | 02-buyer-and-seller-marketplace.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 22** | **Commission Calculations & Splits** | `/company/commissions` | Agency / Company Manager, Real Estate Agent, Staff Finance Officer | CompanyMembershipAndPolicyTest.php | 05-agent-crm-and-mandates.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 23** | **Developer Master Projects & Phasing** | `/projects`<br>`/projects/{slug}` | Public Visitor, Developer, Buyer, Investor | RoleBasedDashboardTest.php | 06-developer-investor-portfolios.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 24** | **Building & Unit Inventory Management** | `/projects/{slug}/units`<br>`/admin/inventory` | Developer, Buyer, Investor | RoleBasedDashboardTest.php | 06-developer-investor-portfolios.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 25** | **Unit Reservations & Developer Sales Contracts** | `/buyer/contracts/{id}` | Buyer, Developer, Super Admin | RoleBasedDashboardTest.php | 06-developer-investor-portfolios.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 26** | **Milestone Installment Plans & Construction Progress** | `/buyer/contracts/{id}/installments` | Buyer, Developer, Staff Finance Officer | RoleBasedDashboardTest.php | 06-developer-investor-portfolios.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 27** | **Rental Applications & Tenant Vetting** | `/rental-applications`<br>`/rental-applications/{id}` | Tenant, Property Owner, Property Manager | RoleBasedDashboardTest.php | 03-tenant-and-rental-lifecycle.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 28** | **Digital Leases & Signatures** | `/leases`<br>`/leases/{id}` | Tenant, Property Owner, Property Manager | RoleBasedDashboardTest.php | 03-tenant-and-rental-lifecycle.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 29** | **Rent Schedules, Invoicing & Receipts** | `/rent-schedules`<br>`/rental-receipts/{id}` | Tenant, Property Owner, Property Manager | RoleBasedDashboardTest.php | 03-tenant-and-rental-lifecycle.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 30** | **Property Maintenance & Work Orders** | `/maintenance`<br>`/maintenance/{id}` | Tenant, Property Owner, Property Manager | RoleBasedDashboardTest.php | 03-tenant-and-rental-lifecycle.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 31** | **Property Inspections & Move In/Out Protocol** | `/inspections/{id}` | Tenant, Property Manager, Property Owner | RoleBasedDashboardTest.php | 03-tenant-and-rental-lifecycle.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 32** | **Property Management Mandates & Portfolios** | `/portfolio/mandates`<br>`/portfolio` | Property Manager, Property Owner | CompanyMembershipAndPolicyTest.php | 06-developer-investor-portfolios.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 33** | **Ethiopian Taxation, VAT & Invoicing** | `/invoices`<br>`/invoices/{id}` | Tenant, Buyer, Seller, Staff Finance Officer | CriticalRbacAndTwoPersonPayoutSecurityTest.php | 03-tenant-and-rental-lifecycle.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 34** | **Unified Payments, Telebirr & CBE Escrow Gateway** | `/payments/checkout`<br>`/api/payments/webhook` | Buyer, Tenant, Guest / Booker | CriticalRbacAndTwoPersonPayoutSecurityTest.php | 03-tenant-and-rental-lifecycle.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 35** | **Financial Ledger, Double-Entry & Host Payouts** | `/payouts`<br>`/admin/payouts` | Short-Stay Host, Staff Finance Officer, Super Admin | CriticalRbacAndTwoPersonPayoutSecurityTest.php | 04-host-and-short-stay-concurrency.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 36** | **Monetization, Subscription Plans & Featured Placements** | `/subscriptions`<br>`/ads` | Agent, Developer, Super Admin | RoleBasedDashboardTest.php | 05-agent-crm-and-mandates.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 37** | **3D Virtual Tours & PostGIS Spatial Heatmaps** | `/virtual-tours/{id}` | Public Visitor, Buyer, Investor | PostGisSpatialIntegrationTest.php | 06-developer-investor-portfolios.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 38** | **Advanced Valuation (AVM), Mortgage, Local Experiences & White-Label Portals** | `/valuation`<br>`/calculators/mortgage`<br>`/professionals`<br>`/experiences`<br>`/portal/sunshine`<br>`/admin/observability` | Public Visitor, Buyer, Investor, Super Admin | Phase6AvmMortgageAndInvestmentAnalyticsTest.php<br>Phase6ExperiencesProfessionalsAndGovGatewayTest.php | 06-developer-investor-portfolios.spec.ts<br>phase6-milestone2-workflows.spec.ts | <span style="color:#00C836;">VERIFIED</span> |
| **Module 39** | **Staff Management, Provisioning & 24h Credential Governance** | `/admin/staff`<br>`/admin/staff/create`<br>`/staff/first-login-change-password` | Staff Verification Officer, Staff Moderator, Staff Customer Support, Staff Finance Officer, Super Admin | StaffManagementTest.php | 07-staff-and-platform-admin.spec.ts<br>staff-management-workflows.spec.ts | <span style="color:#00C836;">VERIFIED</span> |

---

### Detailed Module Catalog & Implementation Traceability

#### Module 00: Foundation, Design System & Asset Pipeline

- **Scope & Architectural Purpose:** Color tokens, typography, luxury Havenly aesthetic, Vite build, Tailwind CSS v4, Alpine.js reactive components.
- **Authorized Actors:** Public Visitor, All Actors
- **Primary Routes:**
  - `/`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/EreDesignSystemComponentsTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/design-system-visual-capture.spec.ts, tests/e2e/capture-luxury-redesign.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 01: Core Architecture, Header, Footer & Localization

- **Scope & Architectural Purpose:** Trilingual navigation (en, am, om), responsive header/footer, mobile drawer, brand shell.
- **Authorized Actors:** Public Visitor, All Actors
- **Primary Routes:**
  - `/`
  - `/search`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/HomepageTranslationPersistenceTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/01-public-and-auth.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 02: Public Marketplace, Property Search & Filters

- **Scope & Architectural Purpose:** Listings search, property type filtering, price range, bedrooms, PostGIS spatial radius, pagination.
- **Authorized Actors:** Public Visitor, Buyer, Tenant, Investor
- **Primary Routes:**
  - `/listings`
  - `/properties`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/MarketplacePublicPagesTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/01-public-and-auth.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 03: Property Detail, Gallery & Presentation

- **Scope & Architectural Purpose:** Luxury property detail view, photo gallery, floor plans, verified badge, pricing cards, amenities list.
- **Authorized Actors:** Public Visitor, Buyer, Tenant
- **Primary Routes:**
  - `/properties/{id}`
  - `/listings/{slug}`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/MarketplacePublicPagesTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/02-buyer-and-seller-marketplace.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 04: Property Upload & Listing Wizard

- **Scope & Architectural Purpose:** Multi-step property submission, location geocoding, document upload, pricing mode, publish flow.
- **Authorized Actors:** Seller / Property Owner, Agent, Agency Manager
- **Primary Routes:**
  - `/properties/create`
  - `/listings/create`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/PropertySubmissionTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/02-buyer-and-seller-marketplace.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 05: Authentication, Dual Mode Login & Session Lifecycle

- **Scope & Architectural Purpose:** Dual login modes (Phone OTP and Email/Password), registration, password reset, 24-hr session quarantine.
- **Authorized Actors:** Public Visitor, All Actors
- **Primary Routes:**
  - `/login`
  - `/register`
  - `/auth/otp/send`
  - `/auth/otp/verify`
  - `/forgot-password`
  - `/reset-password`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/AuthenticationModeAndNormalLoginTest.php, tests/Feature/DualModeAccountLinkingTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/01-public-and-auth.spec.ts, tests/e2e/auth-modernization-showcase.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 06: Identity Verification & Fayda Gateway

- **Scope & Architectural Purpose:** Ethiopian National ID / Fayda verification flow, document vault submission, tier 1-3 badge progression.
- **Authorized Actors:** Buyer, Seller, Staff Verification Officer
- **Primary Routes:**
  - `/identity/verify`
  - `/admin/verifications`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/OtpAccountClaimingSecurityTest.php, tests/Feature/StaffManagementTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/02-buyer-and-seller-marketplace.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 07: Listing Moderation & Fraud Detection

- **Scope & Architectural Purpose:** Admin listing moderation queue, approve/reject with feedback, fraud signal detection, duplicate prevention.
- **Authorized Actors:** Staff Moderator, Platform Admin, Super Admin
- **Primary Routes:**
  - `/admin/moderation/listings`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/CriticalSecurityRemediationTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/07-staff-and-platform-admin.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 08: Buyer Engagement, Saved Searches & Favorites

- **Scope & Architectural Purpose:** Favorite listings toggle, saved search criteria, automated email/SMS price drop alerts.
- **Authorized Actors:** Buyer, Tenant, Investor
- **Primary Routes:**
  - `/favorites`
  - `/saved-searches`
  - `/price-alerts`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/RoleBasedDashboardTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/02-buyer-and-seller-marketplace.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 09: Inquiries & Direct Messaging

- **Scope & Architectural Purpose:** Lead inquiry form on property detail, conversation threads, messaging inbox, notification badges.
- **Authorized Actors:** Buyer, Seller, Agent, Host
- **Primary Routes:**
  - `/inquiries`
  - `/inbox`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/RoleBasedDashboardTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/02-buyer-and-seller-marketplace.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 10: Notifications & Activity Center

- **Scope & Architectural Purpose:** Real-time and queued notifications, unread badges, multi-channel preferences (SMS/Email/In-App).
- **Authorized Actors:** All Authenticated Actors
- **Primary Routes:**
  - `/notifications`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/RoleBasedDashboardTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/02-buyer-and-seller-marketplace.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 11: Market Intelligence & Analytics

- **Scope & Architectural Purpose:** Sub-city price trends, price-per-sqm metrics, supply vs demand charts, historical valuation curves.
- **Authorized Actors:** Buyer, Investor, Developer, Super Admin
- **Primary Routes:**
  - `/valuation`
  - `/calculators/mortgage`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Unit/Phase6AvmMortgageAndInvestmentAnalyticsTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/06-developer-investor-portfolios.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 12: Customer Support & Helpdesk

- **Scope & Architectural Purpose:** User support ticket submission, admin ticket triage, priority assignment, resolution messaging.
- **Authorized Actors:** All Users, Staff Customer Support
- **Primary Routes:**
  - `/support/tickets`
  - `/admin/support`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/StaffManagementTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/07-staff-and-platform-admin.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 13: Short-Stay Marketplace & Catalog

- **Scope & Architectural Purpose:** Short-stay listings catalog, date range picker, guest counter, amenity filters, nightly rates.
- **Authorized Actors:** Public Visitor, Guest / Booker, Short-Stay Host
- **Primary Routes:**
  - `/stays`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/MarketplacePublicPagesTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/04-host-and-short-stay-concurrency.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 14: Stay Booking & Reservation Engine

- **Scope & Architectural Purpose:** Instant booking, request-to-book, booking hold, transparent price breakdown, checkout flow.
- **Authorized Actors:** Guest / Booker, Short-Stay Host
- **Primary Routes:**
  - `/stays/book`
  - `/stays/bookings/{id}`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/RoleBasedDashboardTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/04-host-and-short-stay-concurrency.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 15: Stay Operations, Housekeeping & Check-ins

- **Scope & Architectural Purpose:** Host turnover calendar, cleaning task assignment, keyless access codes, guest check-in confirmation.
- **Authorized Actors:** Short-Stay Host, Staff Officer
- **Primary Routes:**
  - `/host/calendar`
  - `/cleaning-tasks`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/RoleBasedDashboardTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/04-host-and-short-stay-concurrency.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 16: Security Deposits, Damage Claims & Disputes

- **Scope & Architectural Purpose:** Guest security deposit holds, post-stay inspection claims, host evidence upload, escrow arbitration.
- **Authorized Actors:** Short-Stay Host, Guest / Booker, Staff Customer Support
- **Primary Routes:**
  - `/host/claims`
  - `/admin/disputes`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/ConfigurablePayoutSecurityPolicyTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/04-host-and-short-stay-concurrency.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 17: Two-Way Reviews & Guest Reputation

- **Scope & Architectural Purpose:** Post-checkout mutual reviews, star ratings, cleanliness/communication metrics, host public response.
- **Authorized Actors:** Guest / Booker, Short-Stay Host
- **Primary Routes:**
  - `/stays/{id}/reviews`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/MarketplacePublicPagesTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/04-host-and-short-stay-concurrency.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 18: Agency Hierarchy & Branch Governance

- **Scope & Architectural Purpose:** Brokerage agency registration, multiple branch offices, broker-to-agent hierarchy, commission rules.
- **Authorized Actors:** Agency / Company Manager, Real Estate Agent
- **Primary Routes:**
  - `/company/branches`
  - `/company/members`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/CompanyMembershipAndPolicyTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/05-agent-crm-and-mandates.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 19: Agent CRM, Leads & Pipeline Management

- **Scope & Architectural Purpose:** Lead capture, Kanban pipeline stages (New, Qualified, Viewing, Offer, Closed), activity notes.
- **Authorized Actors:** Real Estate Agent, Agency / Company Manager
- **Primary Routes:**
  - `/crm/leads`
  - `/crm/dashboard`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/RoleBasedDashboardTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/05-agent-crm-and-mandates.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 20: Viewing Scheduling & Appointments

- **Scope & Architectural Purpose:** Calendar slot booking, agent availability, automated confirmation, reschedule & cancellation flows.
- **Authorized Actors:** Buyer, Tenant, Real Estate Agent
- **Primary Routes:**
  - `/api/v1/viewing-scheduler`
  - `/buyer/viewings`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/MarketplacePublicPagesTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/02-buyer-and-seller-marketplace.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 21: Offers, Counter-Offers & Purchase Negotiations

- **Scope & Architectural Purpose:** Binding offer submission, counteroffer workflow, price & contingency conditions, acceptance seal.
- **Authorized Actors:** Buyer, Seller / Property Owner, Real Estate Agent
- **Primary Routes:**
  - `/api/v1/negotiations`
  - `/buyer/offers`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/RoleBasedDashboardTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/02-buyer-and-seller-marketplace.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 22: Commission Calculations & Splits

- **Scope & Architectural Purpose:** Brokerage commission splits, withholding tax deductions, closing settlement statements.
- **Authorized Actors:** Agency / Company Manager, Real Estate Agent, Staff Finance Officer
- **Primary Routes:**
  - `/company/commissions`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/CompanyMembershipAndPolicyTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/05-agent-crm-and-mandates.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 23: Developer Master Projects & Phasing

- **Scope & Architectural Purpose:** Multi-building master developments, construction progress timelines, site plans, legal approvals.
- **Authorized Actors:** Public Visitor, Developer, Buyer, Investor
- **Primary Routes:**
  - `/projects`
  - `/projects/{slug}`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/RoleBasedDashboardTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/06-developer-investor-portfolios.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 24: Building & Unit Inventory Management

- **Scope & Architectural Purpose:** Towers, floors, and unit matrix, interactive unit picker, architectural unit plans, price per sqm.
- **Authorized Actors:** Developer, Buyer, Investor
- **Primary Routes:**
  - `/projects/{slug}/units`
  - `/admin/inventory`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/RoleBasedDashboardTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/06-developer-investor-portfolios.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 25: Unit Reservations & Developer Sales Contracts

- **Scope & Architectural Purpose:** Off-plan reservation holds, formal sales contracts (Proclamation 1357/2024), seller identity snapshots.
- **Authorized Actors:** Buyer, Developer, Super Admin
- **Primary Routes:**
  - `/buyer/contracts/{id}`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/RoleBasedDashboardTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/06-developer-investor-portfolios.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 26: Milestone Installment Plans & Construction Progress

- **Scope & Architectural Purpose:** Construction-linked installment schedules, engineer inspection signoffs, escrow stage releases.
- **Authorized Actors:** Buyer, Developer, Staff Finance Officer
- **Primary Routes:**
  - `/buyer/contracts/{id}/installments`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/RoleBasedDashboardTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/06-developer-investor-portfolios.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 27: Rental Applications & Tenant Vetting

- **Scope & Architectural Purpose:** Digital rental application submission, income verification, landlord review, acceptance/rejection.
- **Authorized Actors:** Tenant, Property Owner, Property Manager
- **Primary Routes:**
  - `/rental-applications`
  - `/rental-applications/{id}`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/RoleBasedDashboardTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/03-tenant-and-rental-lifecycle.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 28: Digital Leases & Signatures

- **Scope & Architectural Purpose:** Lease contract generation, tenant/landlord e-signatures, terms & clauses, immutable PDF vault.
- **Authorized Actors:** Tenant, Property Owner, Property Manager
- **Primary Routes:**
  - `/leases`
  - `/leases/{id}`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/RoleBasedDashboardTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/03-tenant-and-rental-lifecycle.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 29: Rent Schedules, Invoicing & Receipts

- **Scope & Architectural Purpose:** Monthly/quarterly rent rolls, automated payment generation, official receipts, late payment tracking.
- **Authorized Actors:** Tenant, Property Owner, Property Manager
- **Primary Routes:**
  - `/rent-schedules`
  - `/rental-receipts/{id}`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/RoleBasedDashboardTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/03-tenant-and-rental-lifecycle.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 30: Property Maintenance & Work Orders

- **Scope & Architectural Purpose:** Tenant maintenance ticket submission, urgency triage, vendor assignment, work-order completion signoff.
- **Authorized Actors:** Tenant, Property Owner, Property Manager
- **Primary Routes:**
  - `/maintenance`
  - `/maintenance/{id}`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/RoleBasedDashboardTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/03-tenant-and-rental-lifecycle.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 31: Property Inspections & Move In/Out Protocol

- **Scope & Architectural Purpose:** Move-in & move-out condition checklist, utility meter readings (kWh, m³), photo evidence, damage log.
- **Authorized Actors:** Tenant, Property Manager, Property Owner
- **Primary Routes:**
  - `/inspections/{id}`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/RoleBasedDashboardTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/03-tenant-and-rental-lifecycle.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 32: Property Management Mandates & Portfolios

- **Scope & Architectural Purpose:** Owner-to-manager management contracts, management fee percentage, multi-property portfolio view.
- **Authorized Actors:** Property Manager, Property Owner
- **Primary Routes:**
  - `/portfolio/mandates`
  - `/portfolio`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/CompanyMembershipAndPolicyTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/06-developer-investor-portfolios.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 33: Ethiopian Taxation, VAT & Invoicing

- **Scope & Architectural Purpose:** 15% Ethiopian VAT calculation, 2% withholding tax, legal electronic tax invoices, TIN compliance.
- **Authorized Actors:** Tenant, Buyer, Seller, Staff Finance Officer
- **Primary Routes:**
  - `/invoices`
  - `/invoices/{id}`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/CriticalRbacAndTwoPersonPayoutSecurityTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/03-tenant-and-rental-lifecycle.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 34: Unified Payments, Telebirr & CBE Escrow Gateway

- **Scope & Architectural Purpose:** Telebirr, CBE Birr, Chapa payment integrations, mock webhooks, escrow state transitions.
- **Authorized Actors:** Buyer, Tenant, Guest / Booker
- **Primary Routes:**
  - `/payments/checkout`
  - `/api/payments/webhook`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/CriticalRbacAndTwoPersonPayoutSecurityTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/03-tenant-and-rental-lifecycle.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 35: Financial Ledger, Double-Entry & Host Payouts

- **Scope & Architectural Purpose:** Immutable financial ledger, two-person payout policy rule, hold/release payout actions, audit trail.
- **Authorized Actors:** Short-Stay Host, Staff Finance Officer, Super Admin
- **Primary Routes:**
  - `/payouts`
  - `/admin/payouts`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/CriticalRbacAndTwoPersonPayoutSecurityTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/04-host-and-short-stay-concurrency.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 36: Monetization, Subscription Plans & Featured Placements

- **Scope & Architectural Purpose:** Listing promotion tiers, agent/developer subscription tiers, feature gates, ad placements.
- **Authorized Actors:** Agent, Developer, Super Admin
- **Primary Routes:**
  - `/subscriptions`
  - `/ads`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/RoleBasedDashboardTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/05-agent-crm-and-mandates.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 37: 3D Virtual Tours & PostGIS Spatial Heatmaps

- **Scope & Architectural Purpose:** Three.js 3D tours, 360-degree interactive panorama scenes, PostGIS sub-city spatial price heatmaps.
- **Authorized Actors:** Public Visitor, Buyer, Investor
- **Primary Routes:**
  - `/virtual-tours/{id}`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/PostGisSpatialIntegrationTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/06-developer-investor-portfolios.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 38: Advanced Valuation (AVM), Mortgage, Local Experiences & White-Label Portals

- **Scope & Architectural Purpose:** Automated valuation model (AVM), mortgage affordability calculator, verified professionals directory, local experiences catalog, government gateway, white-label client portals, observability dashboards.
- **Authorized Actors:** Public Visitor, Buyer, Investor, Super Admin
- **Primary Routes:**
  - `/valuation`
  - `/calculators/mortgage`
  - `/professionals`
  - `/experiences`
  - `/portal/sunshine`
  - `/admin/observability`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Unit/Phase6AvmMortgageAndInvestmentAnalyticsTest.php, tests/Unit/Phase6ExperiencesProfessionalsAndGovGatewayTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/06-developer-investor-portfolios.spec.ts, tests/e2e/phase6-milestone2-workflows.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

#### Module 39: Staff Management, Provisioning & 24h Credential Governance

- **Scope & Architectural Purpose:** Admin staff creation, department & role assignment, 24-hr temporary password handover, 24-hr email invitation link, mandatory first-login password quarantine, instant revocation & suspension.
- **Authorized Actors:** Staff Verification Officer, Staff Moderator, Staff Customer Support, Staff Finance Officer, Super Admin
- **Primary Routes:**
  - `/admin/staff`
  - `/admin/staff/create`
  - `/staff/first-login-change-password`
- **Automated Verification:**
  - **PHPUnit / Pest Test Suite:** tests/Feature/StaffManagementTest.php
  - **Playwright Actor Simulation Suite:** tests/e2e/full-platform/07-staff-and-platform-admin.spec.ts, tests/e2e/staff-management-workflows.spec.ts
- **Design System Compliance:** Verified against Havenly color palette (`#0B0D0E`, `#00E640`, `#F6F7F9`, `#E9ECEF`), typography tokens, and responsive viewports (1440px, 768px, 390px).

