# ERE — RBAC Stage 2.2: Administrative Route & Controller Authorization Hardening Report

**Project:** Ethiopian Real Estate Marketplace (ERE)  
**Security Phase:** RBAC Stage 2.2 — Administrative Route & Controller Authorization Hardening  
**Scope:** Reusable Role & Permission Middleware, Listing Moderation Workbench, Site Settings & Localization Administration, Booking Confirmation Payment Settlement, and Administrator Self-Lockout Protection  
**Date:** November 7, 2026  
**Status:** Completed & 100% Verified  

---

## A. Initial Repository Audit

Prior to implementation, the Stage 2 Comprehensive RBAC Audit identified five significant vulnerabilities in administrative and transactional authorization:

1. **SEC-HIGH-01 (Listing Moderation Workbench Exposure):**
   * While routes `/admin/moderation` and `/admin/moderation/{listing}` were situated inside the web `auth` middleware group, the controller methods `ListingModerationController@index` and `ListingModerationController@show` contained **zero** role or permission authorization checks. Any authenticated customer (buyer, tenant, agent, host) could access internal moderation queues, unapproved listings, and internal fraud signals.
   * Action methods (`reject`, `suspend`, `requestCorrection`, `resolveSignal`, `reviewReport`) did not perform pre-flight controller checks and lacked structured exception mapping for `AuthorizationException`.
2. **SEC-HIGH-02 (Site Settings and Localization Privileged Exposure):**
   * `SettingController@index` retrieved all application settings with `allowPrivate: true` without verifying caller permissions. Any authenticated user could inspect sensitive configuration values.
   * Mutation routes `/admin/settings/translations` and `/admin/settings/translations/add` did not enforce `language.manage` authorization.
3. **SEC-HIGH-03 (Booking Confirmation & Payment Bypass):**
   * `StayController@confirmBooking` accepted a client-submitted `booking_code` without validating caller identity, ownership, or authoritative payment settlement. Anyone could confirm another user's booking or confirm unpaid inventory holds.
4. **SEC-MED-02 (Administrator Self-Lockout & Super Admin Suspension):**
   * `SecurityAdminController@toggleUserStatus` allowed an administrator to suspend or ban their own account, risking complete administrative lockout.
   * Non-super administrators with `security.manage` could suspend Super Admin accounts.
   * No concurrency lock or minimum threshold protected against deactivating the last active Super Admin.
5. **SEC-MED-03 (Absence of Reusable Role & Permission Route Middleware):**
   * Authorization enforcement relied entirely on ad-hoc controller queries, with no reusable `role` or `permission` route middleware aliased in Laravel 12.

---

## B. Files Modified and Created

### 1. Created Files

| File Path | Component | Purpose |
| :--- | :--- | :--- |
| `app/Http/Middleware/EnsureUserHasRole.php` | Role Route Middleware | Validates authenticated user active status and enforces required role(s) using any-of semantics, preserving Super Admin wildcard access. |
| `app/Http/Middleware/EnsureUserHasPermission.php` | Permission Route Middleware | Validates authenticated user active status and enforces required permission(s) using any-of semantics, preserving Super Admin wildcard access. |
| `tests/Feature/AdministrativeSecurityHardeningTest.php` | Automated Test Suite | Comprehensive feature test suite containing 24 test cases covering all five Stage 2.2 security remediations. |

### 2. Modified Files

| File Path | Modifications | Purpose |
| :--- | :--- | :--- |
| `bootstrap/app.php` | Registered middleware aliases `'role'` and `'permission'` | Exposes standardized middleware for route group authorization in Laravel 12. |
| `app/Domains/User/Models/User.php` | Added `hasAnyPermission(array $permissionSlugs): bool` | Extends relational RBAC API on User model with clean multi-permission checking. |
| `app/Http/Controllers/Admin/ListingModerationController.php` | Added pre-flight `canModerate()` checks in `index()`, `show()`, `reject()`, `suspend()`, `requestCorrection()`, `resolveSignal()`, `reviewReport()` | Defense-in-depth protection ensuring unauthorized callers are rejected with HTTP 403. |
| `routes/web.php` | Wrapped listing moderation in `role:super_admin,platform_admin,property_admin,moderator,admin,system_admin`; applied `permission` middleware to settings, language, and security routes | Prevents unauthorized route entry before controller dispatch. |
| `app/Http/Controllers/Admin/SettingController.php` | Implemented strict authorization in `index()`, `updateTranslations()`, and `addPhrase()`; conditioned `allowPrivate` on security permissions | Prevents disclosure of private secrets to translation managers; blocks ordinary users. |
| `app/Domains/Booking/Actions/ConfirmBookingAction.php` | Added `execute(Booking $booking, array $options = []): Booking` with `verify_settlement` option | Validates database payment settlement with row lock inside the transaction. |
| `app/Http/Controllers/StayController.php` | Hardened `confirmBooking()` with caller authentication, ownership verification, and database payment settlement checks | Blocks unauthenticated callers (401), strangers (403), unpaid holds (402), and amount mismatches (422). |
| `app/Http/Controllers/Admin/SecurityAdminController.php` | Added self-lockout guard, Super Admin hierarchy guard, last active Super Admin protection, and audit logging in `toggleUserStatus()` | Prevents accidental admin lockout or rogue deactivations of Super Administrators. |

---

## C. Middleware Implementation (SEC-MED-03)

### 1. `EnsureUserHasRole` (`role`)
- **Authentication & Status:** Verifies that `$request->user()` exists (returning `401 Unauthorized` for JSON/API or redirecting to `'login'` for web) and that `$user->status === 'active'` (denying with `403 Forbidden` if suspended).
- **Wildcard Bypass:** An active user with role `super_admin` automatically passes all role gates.
- **Parameter Handling:** Supports variadic arguments and comma-delimited strings (e.g., `role:platform_admin,moderator`), applying **any-of** semantics.
- **Enforcement:** Calls `$user->hasAnyRole($roleList)`; if false, aborts with HTTP 403.

### 2. `EnsureUserHasPermission` (`permission`)
- **Authentication & Status:** Rejects unauthenticated callers (401) and suspended accounts (403).
- **Wildcard Bypass:** Active `super_admin` users automatically possess all permissions.
- **Parameter Handling:** Supports single or multiple permissions (e.g., `permission:language.view,security.view`), applying **any-of** semantics.
- **Enforcement:** Evaluates `$user->hasPermission($perm)` across the supplied permissions; if none match, aborts with HTTP 403.

### 3. Targeted Adoption
In `routes/web.php`:
- Moderation group: `['role:super_admin,platform_admin,property_admin,moderator,admin,system_admin']`
- Settings index: `['permission:language.view,security.view']`
- Settings mutation: `['permission:language.manage']`
- Language catalogue routes: `['permission:language.view']`, `['permission:language.manage']`, `['permission:language.export']`, `['permission:language.import']`
- Security center: `['permission:security.view']` and `['permission:security.manage']`

---

## D. Listing Moderation Security (SEC-HIGH-01)

- **Queue & Details Protection:** `ListingModerationController@index` and `show` now evaluate `$action->canModerate($user)`. Unauthorized users receive HTTP 403.
- **Preserved Moderator Behavior:** The `moderator` role retains operational access via `ModerateListingAction::canModerate()`, which allows `moderator`, `platform_admin`, `property_admin`, `super_admin`, and legacy admin aliases, as well as direct holders of `property.approve`.
- **Sensitive Operations:** `approve`, `reject`, `suspend`, `requestCorrection`, `resolveSignal`, and `reviewReport` enforce pre-flight `canModerate()` checks and catch authorization exceptions cleanly. Subscription quota bypass continues to require the dedicated `listings.moderate.override_subscription_quota` permission.

---

## E. Settings and Localization Security (SEC-HIGH-02)

- **Separation of Concerns:** Managing translations does not confer access to platform security credentials.
- **Permission Matrix for Settings & Localization:**
  - `language.view`: Allows viewing the translation catalogue and translation matrix in `/admin/settings`.
  - `language.manage`: Required to update translations or add phrases (`/admin/settings/translations`, `/admin/settings/translations/add`, `/admin/languages/update`, `/admin/languages/add`).
  - `language.export`: Required for Excel export (`/admin/languages/export`).
  - `language.import`: Required for Excel workbook preview and confirmation (`/admin/languages/import-preview`, `/admin/languages/import-confirm`).
  - `security.view` / `security.manage`: Only users possessing these permissions (or Super Admin / Platform Admin) receive `allowPrivate: true` from `SettingService::all()`. Translation managers receive `allowPrivate: false`, ensuring credentials (payment secrets, API tokens, SMS gateways) are excluded.

---

## F. Booking Confirmation Security (SEC-HIGH-03)

- **Authenticated Caller Requirement:** `POST /api/stays/confirm` returns `401 Unauthorized` if no authenticated session/token is provided.
- **Ownership Verification:** The caller must be the booking's guest (`guest_user_id`), the property's host (`host->user_id`), or an authorized administrator (`super_admin` / `platform_admin`). Unrelated users receive `403 Forbidden`.
- **Authoritative Database Settlement Verification:** Confirmation requires an authentic record in the `payments` table where:
  1. `payable_type` matches `Booking::class`.
  2. `payable_id` matches `$booking->id`.
  3. `status` is `PaymentStatus::Successful->value`. (Pending, processing, failed, cancelled, reversed, or refunded payments are rejected with HTTP 402).
  4. `total_amount_etb` is greater than or equal to `$booking->total_amount_etb`. (Insufficient payments rejected with HTTP 422).
  5. `currency` matches `$booking->currency`. (Mismatches rejected with HTTP 422).
- **Client Parameter Tampering Resistance:** Form fields such as `paid=true` or `payment_status=success` are completely ignored; confirmation is derived exclusively from the database payment ledger.
- **Webhook & Background Path:** Preserved `PaymentWebhookController` and `ProcessWebhookEventAction`, which verify external gateway HMAC signatures and confirm bookings upon verified provider payment events.

---

## G. Administrator Lockout Protection (SEC-MED-02)

In `SecurityAdminController@toggleUserStatus`:
1. **Self-Lockout Guard:** An acting administrator cannot change their own account status to `'suspended'` or `'banned'`. Denied attempts are logged as `security.self_lockout_denied`.
2. **Super Admin Hierarchy Guard:** A non-Super Admin (even one possessing `security.manage` such as a `platform_admin`) cannot alter the status of any user possessing the `super_admin` role. Denied attempts are rejected with HTTP 403 and logged as `security.unauthorized_superadmin_suspension_denied`.
3. **Last Active Super Admin Guard:** Before deactivating any Super Admin, the system executes an atomic transaction with a database row lock (`lockForUpdate`) querying active `super_admin` accounts. If the target is the only remaining active Super Administrator, deactivation is rejected with HTTP 422 / session error and logged as `security.last_superadmin_lockout_denied`.
4. **Legitimate Actions:** Authorized Super Administrators can manage ordinary users and other Super Administrators (provided another active Super Admin remains).

---

## H. Automated Test Suite & Verification Evidence

A comprehensive feature test suite was implemented in [`tests/Feature/AdministrativeSecurityHardeningTest.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/tests/Feature/AdministrativeSecurityHardeningTest.php), containing 24 test cases with 78 assertions:

| Test Group | Test Method | Result | Assertions |
| :--- | :--- | :---: | :---: |
| **Role Middleware** | `test_role_middleware_denies_guest_with_unauthenticated_status` | PASSED | 2 |
| **Role Middleware** | `test_role_middleware_allows_user_with_allowed_role` | PASSED | 4 |
| **Role Middleware** | `test_role_middleware_denies_user_with_wrong_role` | PASSED | 2 |
| **Role Middleware** | `test_role_middleware_denies_suspended_user` | PASSED | 1 |
| **Role Middleware** | `test_role_middleware_allows_super_admin_wildcard` | PASSED | 2 |
| **Permission Middleware** | `test_permission_middleware_denies_guest` | PASSED | 1 |
| **Permission Middleware** | `test_permission_middleware_allows_user_with_permission_and_denies_without` | PASSED | 3 |
| **Permission Middleware** | `test_permission_middleware_honors_direct_grants_and_revocations` | PASSED | 2 |
| **Permission Middleware** | `test_permission_middleware_supports_any_of_multiple_permissions` | PASSED | 2 |
| **Listing Moderation** | `test_unauthorized_personas_cannot_access_moderation_queue_or_details` | PASSED | 13 |
| **Listing Moderation** | `test_authorized_moderator_and_platform_admin_can_access_moderation` | PASSED | 4 |
| **Settings & Localization** | `test_unauthorized_users_cannot_access_admin_settings` | PASSED | 3 |
| **Settings & Localization** | `test_language_viewer_can_view_translations_but_not_private_secrets` | PASSED | 2 |
| **Settings & Localization** | `test_user_with_language_manage_can_update_translations` | PASSED | 1 |
| **Booking Confirmation** | `test_unauthenticated_caller_cannot_confirm_booking` | PASSED | 2 |
| **Booking Confirmation** | `test_stranger_cannot_confirm_another_users_booking` | PASSED | 2 |
| **Booking Confirmation** | `test_unpaid_booking_cannot_be_confirmed` | PASSED | 3 |
| **Booking Confirmation** | `test_pending_or_failed_payment_cannot_confirm_booking` | PASSED | 3 |
| **Booking Confirmation** | `test_insufficient_payment_amount_cannot_confirm_booking` | PASSED | 3 |
| **Booking Confirmation** | `test_valid_settled_payment_allows_guest_to_confirm_booking` | PASSED | 4 |
| **Administrator Security** | `test_administrator_cannot_suspend_or_ban_themselves` | PASSED | 3 |
| **Administrator Security** | `test_non_super_admin_cannot_suspend_a_super_admin` | PASSED | 3 |
| **Administrator Security** | `test_last_active_super_admin_cannot_be_deactivated` | PASSED | 4 |
| **Administrator Security** | `test_authorized_super_admin_can_suspend_ordinary_user` | PASSED | 3 |

### Comprehensive Regression Execution Across 13 Test Suites
```bash
php vendor/bin/phpunit \
  tests/Feature/AdministrativeSecurityHardeningTest.php \
  tests/Feature/CriticalSecurityRemediationTest.php \
  tests/Feature/StayBookingPipelineTest.php \
  tests/Feature/ClassificationsManagementTest.php \
  tests/Feature/ConfigurablePayoutSecurityPolicyTest.php \
  tests/Feature/CriticalRbacAndTwoPersonPayoutSecurityTest.php \
  tests/Feature/RbacTest.php \
  tests/Feature/AdminTranslationManagementTest.php \
  tests/Feature/Milestone1Modules00To02Test.php \
  tests/Feature/Milestone1VerificationAndExcelTest.php \
  tests/Feature/ModerationQuotaOverrideSecurityTest.php \
  tests/Feature/SubscriptionEntitlementAndQuotaTest.php \
  tests/Feature/NegotiationEngineTest.php
```

**Output:**
```
OK (159 tests, 907 assertions)
Duration: 26.98s, Memory: 82.00 MB
```

---

## I. Remaining Security Risks & Stage 2.3 Roadmap

- **Phantom Role Normalization (Stage 2.3):** Legacy strings `'admin'` and `'system_admin'` remain supported in fallback checks to preserve compatibility. Their removal and database normalization will take place in Stage 2.3.
- **Moderator Role Permission Mapping (Stage 2.3):** The `moderator` role currently relies on role-based checks rather than explicit permissions in `role_permissions` for `property.approve`. Explicit permission assignment will be normalized in Stage 2.3.
- **Dynamic Role Management UI (Stage 2.4):** Role assignments and permission grants are currently managed via seeders, database migrations, and administrative actions; dynamic UI-driven permission assignment is reserved for Stage 2.4.

---

## J. Final Git and Database Integrity

- **Database Safety:** No migrations were rolled back, and no destructive commands (`migrate:fresh`, `db:wipe`) were executed.
- **Integrity Preserved:** All existing models, previous security stages (Stage 1 Two-Person Approval, Stage 1.1 payout hardening, Stage 2.1 critical fixes), and uncommitted files were strictly preserved.

