# ERE — PHASE 6, MILESTONE 2 INITIAL AUDIT REPORT
## Modules 37 & 38 — Experience & Tourism Marketplace, Professional Services, Government Integration Gateway, White-Label Multi-Tenancy & Production Observability

**Project:** Ethiopian Real Estate Marketplace (ERE / EthioProperty)  
**Phase:** 6  
**Milestone:** 2  
**Modules:** 37 & 38  
**Date:** 2026-11-13  
**Status:** Initial Repository & Architecture Audit Complete  

---

## 1. Executive Summary & Objective

This audit establishes the baseline status of the repository before beginning implementation of **Phase 6, Milestone 2 (Modules 37 and 38)**. 

The primary architectural mandate is that all functionality across Modules 37 and 38 must converge around the existing **single Property Core**, user/company identity models, Module 05 Private Document Vault, Module 07 Verification Queue, and established financial/RBAC services. No duplicate property, financial, or authentication systems will be introduced.

---

## 2. Git Status & Repository State

- **Current Git Branch:** `main` (clean tracking state with existing modified and untracked files from earlier milestones).
- **Preservation Directive:** All existing modified and untracked files from Milestones 1–5 and Phase 6 Milestone 1 are preserved. No destructive Git commands (`git reset --hard`, `git clean -fd`) were or will be executed.
- **Environment & Runtime:**
  - PHP: 8.4.25
  - Framework: Laravel 12.x / 13.x
  - Database: PostgreSQL 16 with PostGIS 3.4
  - Cache/Queue: Redis 7 with Laravel Horizon
  - Frontend: Blade Components, Tailwind CSS, Alpine.js (zero React/Vue/Inertia/Livewire)

---

## 3. Database Migration Sequence & Timestamp Conflict Resolution

### 3.1 Migration Audit Finding
The supplied codebook proposes the following migration names:
- `2026_06_01_000037_create_experiences_and_professional_services_tables.php`
- `2026_06_01_000038_create_government_integrations_whitelabel_and_observability_tables.php`

However, the migration directory audit reveals that:
1. `2026_06_01_000037_create_ai_provider_configurations_tables.php` was already executed in Batch 28 during the Phase 6 AI Provider Management feature.
2. The latest executed migration in the system is `2026_11_10_174549_create_cma_and_theme_management_tables.php` (Batch 26/28).
3. Attempting to create a migration with timestamp `2026_06_01_000037` would cause an immediate filename collision and violate forward-only migration sequencing.

### 3.2 Corrective Migration Timestamp Plan
To maintain strict chronological integrity, avoid collision, and preserve the module numbers (37 and 38), the new migrations will use forward-only timestamps:
- `2026_11_12_000037_create_experiences_and_professional_services_tables.php` (Module 37)
- `2026_11_12_000038_create_government_integrations_whitelabel_and_observability_tables.php` (Module 38)

---

## 4. Module 37 & 38 Requirement Classification

Each codebook requirement is classified according to the audit mandate:
- **Already implemented:** Reuse existing implementation.
- **Partially implemented:** Extend existing implementation.
- **Implemented but defective:** Repair it.
- **Missing:** Create it cleanly, integrating with existing core systems.

| Module / Requirement | Classification | Existing Component / Action Required |
|---|:---:|---|
| **37.1 Tourism Experiences Table** (`tourism_experiences`) | **Missing** | Create table supporting UUID, slug, code (`EXP-YYYY-XXXXXX`), host user, city, sub-city, category, multilingual titles/descriptions (`en`, `am`, `om`), duration, max participants, price ETB, languages, included items, lat/lng, rating, status (`draft`, `pending_approval`, `published`, `paused`, `archived`). |
| **37.2 Host Experience Management** | **Missing** | Create Host Experience CRUD actions, image uploads, and authorization guards (hosts can only manage their own experiences). Experiences default to `draft`/`pending_approval`. |
| **37.3 Public Experience Discovery** | **Missing** | Create database-backed search and filter endpoints and Blade views (city, category, price, duration, languages). Zero hardcoded mock arrays. |
| **37.4 Experience Availability & Time Slots** (`experience_slots`) | **Missing** | Create availability slot schema with date, start/end time, capacity, reserved capacity, and status. Connect with existing `EthiopianCalendarConverter`. |
| **37.5 Concurrency-Safe Experience Booking** | **Missing** | Implement PostgreSQL `lockForUpdate` row-level locking within transactions to prevent overbooking. Validate remaining capacity atomically. |
| **37.6 Experience Booking Database** (`experience_bookings`) | **Missing** | Create booking schema with UUID, booking code, idempotency key, experience ID, optional short-stay booking ID, guest ID, participant count, price snapshot (unit, platform fee, tax, total), status (`pending_payment`, `confirmed`, `completed`, `cancelled`, `refunded`). |
| **37.7 Idempotency & Duplicate Protection** | **Missing** | Enforce idempotency key checking at booking creation to prevent duplicate reservations or payments. |
| **37.8 Short-Stay Reservation Linkage** | **Partially implemented** | Short-stay `Booking` model exists. Implement linkage validation ensuring the stay belongs to the guest and avoids duplicate charges. |
| **37.9 Pricing, Tax & Financial Integration** | **Partially implemented** | Unified payments, financial ledger, and tax engine exist. Connect experience bookings with price snapshots, fee splits, and cancellation refund logic. |
| **37.10 Professional Profiles** (`professional_profiles`) | **Missing** | Create profile schema supporting all 7 categories (`licensed_valuer`, `real_estate_lawyer`, `land_surveyor`, `structural_engineer`, `property_inspector`, `architect`, `photographer`), user/company links, licence number, licensing authority, city, fees, turnaround, verification status, and ratings. |
| **37.11 Professional Registration & Licence Verification** | **Partially implemented** | Module 05 Private Document Vault (`Document`, `DocumentVersion`) and Module 07 Verification Queue exist. Create registration action and structured licence verification linking vault evidence. Verified status requires officer approval. |
| **37.12 Professional Service Discovery** | **Missing** | Create database-backed directory and search/filter interface. Verified badge displayed only when authorized. |
| **37.13 Professional Service Booking** (`professional_service_bookings`) | **Missing** | Create service booking schema with status lifecycle (`requested`, `accepted`, `scheduled`, `report_uploaded`, `completed`, `cancelled`) and client/professional authorization guards. |
| **37.14 Inspection Scoring Action** (`EvaluatePropertyInspectionReportAction`) | **Missing** | Implement weighted calculation: Structural 35%, Electrical 25%, Plumbing 20%, Roof 20%. Round overall score. Enforce verdict rules (`pass`, `conditional_pass`, `fail_major_defects`) and VL4 eligibility. |
| **37.15 Property Inspection Reports** (`property_inspection_reports`) | **Missing** | Create inspection report schema with booking/property links, 4 subsystem scores, overall score, verdict, repair cost ETB, structured findings JSON, and inspector ID. Validate scores server-side. |
| **37.16 Report Signing & Vault Integration** | **Partially implemented** | Module 05 Private Document Vault exists. Implement report signing action recording professional identity, licence status, document sha256 checksum, and electronic signature metadata. Zero public download access. |
| **38.1 Government Integration Gateway Connectors** | **Missing** | Implement adapter architecture supporting 5 connectors: `fayda_national_id`, `municipal_land_cadastre`, `mor_tin_registry`, `motri_business_license`, `municipal_building_permit`. |
| **38.2 Authorization-First & Default-Disabled** | **Missing** | Schema and logic ensuring all connectors default to disabled. Only officially authorized connectors with recorded authorization evidence and approved endpoints can be enabled. |
| **38.3 SSRF Protection & Sensitive Data Redaction** | **Missing** | Host allowlist validation, rejection of internal/loopback IPs, TLS certificate enforcement, timeout controls, and sanitization of verification logs (no raw personal data/secrets in logs). |
| **38.4 Government Verification Tables** (`government_connector_configs`, `government_verification_logs`) | **Missing** | Create connector configuration and verification logging tables with audit fields and sanitized responses. |
| **38.5 Manual Officer Queue Fallback** | **Partially implemented** | Module 07 `Verification` model and actions exist. Implement automatic routing of unauthorized, disabled, or failed requests to real manual verification tasks with duplicate prevention. |
| **38.6 White-Label Multi-Tenancy** (`white_label_tenants`) | **Missing** | Create white-label tenant schema with company link, slug, verified custom domain, brand names (EN, AM), brand colors, logo, and enabled modules (`BUY`, `RENT`, `LEASE`, `STAY`, `NEW_PROJECTS`). |
| **38.7 Tenant Resolution Middleware** | **Missing** | Implement host/subdomain/slug resolution using trusted request headers. Block unauthorized module access server-side. |
| **38.8 Custom Domain Verification** | **Missing** | Create unique DNS verification token generator and verification action. Unverified domains cannot serve content. |
| **38.9 Company Data Isolation** | **Already implemented** | `MultiTenantOrganizationGuard` and company branch permissions exist. Enforce strictly across all white-label routes, converging on single Property Core. |
| **38.10 Data Retention Policies** (`data_retention_policies`) | **Missing** | Create retention policies schema for categories (`audit_logs`, `financial_ledger`, `expired_otps`, `raw_webhook_payloads`). Implement automated retention service with dry-run mode and never-purge/legal-hold protections. |
| **38.11 Disaster Recovery Architecture** | **Partially implemented** | Database and S3 configs exist. Implement disaster recovery service, isolated restore verification, proposed RPO/RTO documentation, and runbook. |
| **38.12 Operational Health Monitoring** | **Missing** | Implement health check service and endpoints for Laravel, PostgreSQL/PostGIS, Redis, Horizon, S3, and external connectors. Public safe check vs authorized diagnostic endpoints. |
| **38.13 Frontend Marketplace & Gateway Views** | **Missing** | Create database-driven Blade views (experiences, professionals, inspection reports, government status, white-label administration, health dashboard) using existing ERE design tokens and trilingual localization (`en`, `am`, `om`). |

---

## 5. Implementation Roadmap

The implementation will proceed in strict order across the designated stages:
1. **Stage 6.2.2:** Experience Marketplace Foundation (schema, models, host management, publication lifecycle, multilingual fields, slots).
2. **Stage 6.2.3:** Concurrency-Safe Experience Booking (row-level locking, capacity validation, idempotency, price snapshots, short-stay linkage).
3. **Stage 6.2.4:** Professional Services Marketplace (7 categories, registration, licence verification, Private Vault evidence, directory, service bookings).
4. **Stage 6.2.5:** Property Inspection & Vault Signing (weighted scoring action, report schema, electronic signing, vault storage, VL4 evaluation).
5. **Stage 6.2.6:** Authorized Government Integration Gateway (connectors, default-disabled, SSRF protection, sanitized logs, Module 07 manual fallback).
6. **Stage 6.2.7:** White-Label Multi-Tenancy (tenant schema, domain verification, host resolution middleware, module restrictions, company isolation).
7. **Stage 6.2.8:** Data Retention Policies (policy schema, dry-run mode, legal-hold & never-purge safeguards).
8. **Stage 6.2.9:** Disaster Recovery & Observability (health checks, safe/protected endpoints, restore verification, RPO/RTO runbook).
9. **Stage 6.2.10:** Frontend Integration (Blade views, responsive layout, trilingual localization).
10. **Stage 6.2.11:** Comprehensive Testing (Pest PHP tests and Playwright browser E2E workflows).
11. **Stage 6.2.12:** Final Implementation Report & Closeout.

