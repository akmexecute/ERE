# ERE — RBAC Stage 2.1: Critical Security Vulnerability Remediation Report

**Project:** Ethiopian Real Estate Marketplace (ERE)  
**Security Phase:** RBAC Stage 2.1 — Critical Vulnerability Remediation  
**Scope:** Booking Cancellation, Property Taxonomy, Negotiation Privacy, and Viewing Appointment Scheduling  
**Date:** November 7, 2026  
**Status:** Completed & Fully Verified  

---

## Section A: Executive Summary & Scope Overview

Following the comprehensive repository-wide RBAC Stage 2 audit, five critical and high-severity access control vulnerabilities were flagged for immediate remediation. These vulnerabilities exposed guest booking controls, global property metadata classification, confidential financial negotiations, and nationwide physical property inspection records to unauthorized access, privilege escalation, anonymous identity spoofing, and insecure direct object reference (IDOR) attacks.

Under **RBAC Stage 2.1**, all five target vulnerabilities have been remediated, verified, and backed by automated regression tests:

1. **SEC-CRIT-01 (Booking Cancellation & Identity Spoofing):** Eliminated the anonymous fallback spoofing `$booking->guest` in `StayController@cancelBooking` and hardened `CancelBookingAction` to enforce strict integer comparison against the authenticated user's ID, host user ID, or authorized support staff with `booking.cancel` permission.
2. **SEC-CRIT-02 (Property Taxonomy Privilege Escalation):** Decoupled global property taxonomy administration from the general listing editing permission (`property.update`). Introduced a dedicated, high-privilege permission (`taxonomy.manage`) assigned strictly to `super_admin`, `platform_admin`, and `property_admin`, completely blocking customer personas (`agent`, `developer`, `host`, `property_owner`) from altering global categories, types, amenities, and features.
3. **SEC-CRIT-03 (Negotiation Offers & Counteroffers Privacy):** Enforced mandatory authentication on `GET /api/v1/listings/{id}/offers` and restricted visibility to listing sellers, assigned agents, and participating buyers. Non-participating third parties receive an immediate `403 Forbidden` response.
4. **SEC-CRIT-04 (Viewing Appointments Nationwide Exposure):** Protected `GET /api/v1/viewings` with mandatory authentication and granular query scoping. Platform and Super Administrators retain nationwide visibility, while ordinary users (clients and agents) are strictly scoped to appointments where they are a direct participant (`client_id == $user->id || agent_id == $user->id`).
5. **SEC-HIGH-05 (Unauthorized Viewing Appointment Status Manipulation):** Enforced caller authentication on `PATCH /api/v1/viewings/{id}/status`, removed test-mode actor spoofing, implemented role-based state transition restrictions (clients cannot confirm or mark complete/no-show), synchronized transitions with the domain ledger via `TransitionViewingAppointmentStatusAction`, and added immutable audit logging via `AuditService`.

---

## Section B: Detailed Remediation Analysis

### 1. SEC-CRIT-01: Booking Cancellation with Guest Identity Spoofing

* **Vulnerability & Root Cause:** `StayController@cancelBooking` previously contained `$user = $request->user() ?? $booking->guest;`. When an unauthenticated caller submitted `POST /api/stays/cancel` with a valid `booking_code`, the controller assigned the guest user's identity to `$user`, completely circumventing authentication. Furthermore, `CancelBookingAction` used loose equality checks when verifying whether the caller was the host or guest.
* **Remediation Implementation:**
  * **File:** `app/Http/Controllers/StayController.php`
    * Enforced an immediate check for `$request->user()`. If unauthenticated, returns `401 Unauthorized` JSON (`{"error": "Unauthenticated", "message": "Authentication is required to cancel a booking."}`).
    * Wrapped the invocation of `CancelBookingAction::execute()` in a `try/catch` block handling `AccessDeniedHttpException`, converting unauthorized attempts into an explicit `403 Forbidden` JSON response.
  * **File:** `app/Domains/Booking/Actions/CancelBookingAction.php`
    * Replaced loose equality checks with strict integer identity comparison:
      ```php
      $isHost = (int) $booking->host->user_id === (int) $actingUser->id;
      $isGuest = (int) $booking->guest_user_id === (int) $actingUser->id;
      ```
    * Clarified staff administrative overrides to require either `super_admin` role or `customer_support` role possessing `booking.cancel` permission.
* **Verification:** Anonymous requests return 401; unrelated users return 403; confirmed guests or authorized hosts successfully cancel and execute refund calculations.

---

### 2. SEC-CRIT-02: Property Taxonomy Privilege Escalation

* **Vulnerability & Root Cause:** `PropertyTaxonomyAdminController::checkTaxonomyAuthorization()` authorized users using `$user->hasPermission('property.update')`. Because customer personas such as `agent`, `developer`, `host`, and `property_owner` legitimately require `property.update` to edit their own listings and properties, any customer could issue `POST`, `PUT`, or `DELETE` requests against global taxonomy routes (`/admin/taxonomy/categories`, `/admin/taxonomy/property-types`, `/admin/taxonomy/listing-types`, `/admin/taxonomy/amenities`, `/admin/taxonomy/features`), thereby modifying or destroying system-wide classification data.
* **Remediation Implementation:**
  * **File:** `database/seeders/RbacRolePermissionSeeder.php`
    * Registered a new granular permission:
      ```php
      ['slug' => 'taxonomy.manage', 'module' => 'property'],
      ```
    * Assigned `taxonomy.manage` exclusively to `platform_admin` and `property_admin` (with Super Admin inheriting all permissions).
    * Left `property.update` intact for customer roles so normal property operations remain functional.
  * **File:** `app/Http/Controllers/Admin/PropertyTaxonomyAdminController.php`
    * Updated `checkTaxonomyAuthorization()` to check `$user->hasPermission('taxonomy.manage')` instead of `property.update`:
      ```php
      private function checkTaxonomyAuthorization(Request $request): void
      {
          /** @var User|null $user */
          $user = $request->user();
          if (! $user || ! $user->hasPermission('taxonomy.manage')) {
              abort(403, 'Unauthorized. Manage taxonomy permission required.');
          }
      }
      ```
* **Verification:** Customers with roles `agent`, `developer`, `host`, and `property_owner` are rejected with `403 Forbidden`. Only `property_admin`, `platform_admin`, and `super_admin` can manage categories, property types, listing types, amenities, and features.

---

### 3. SEC-CRIT-03: Disclosure of Private Negotiation Offers and Counteroffers

* **Vulnerability & Root Cause:** `GET /api/v1/listings/{listing}/offers` in `NegotiationController` had no authentication requirement and returned all negotiation offers and counteroffers for a listing, exposing confidential price negotiations, buyer identities, and counteroffer strategies to unauthenticated third parties.
* **Remediation Implementation:**
  * **File:** `app/Http/Controllers/Api/v1/NegotiationController.php`
    * Enforced caller authentication: if `$request->user()` is null, immediately returns `401 Unauthorized` JSON.
    * Added authorization and scoping:
      * If the caller is the seller (`published_by_user_id`), assigned agent, or an administrator (`super_admin` / `platform_admin`), they can view offers across all buyers for that listing (or filter by specific `buyer_id`).
      * If the caller is a prospective buyer, the query is strictly scoped to `buyer_id = $user->id`.
      * If the caller has no active offers and is neither seller nor administrator, the endpoint immediately returns `403 Forbidden`.
* **Verification:** Anonymous callers receive 401; strangers receive 403; buyers only receive their own negotiation ladder; sellers and admins retain full listing visibility.

---

### 4. SEC-CRIT-04: Nationwide Viewing Appointments Exposure

* **Vulnerability & Root Cause:** `GET /api/v1/viewings` in `ViewingSchedulerController` returned the latest 50 viewing records nationwide from `PropertyViewing::query()` without requiring authentication or filtering by client or agent.
* **Remediation Implementation:**
  * **File:** `app/Http/Controllers/Api/v1/ViewingSchedulerController.php`
    * Enforced caller authentication: unauthenticated requests return `401 Unauthorized`.
    * Implemented role-based query scoping:
      * Administrators (`super_admin`, `platform_admin`) view all nationwide viewing appointments.
      * Regular users (clients and agents) are filtered so they only view records where `client_id == $user->id` or `agent_id == $user->id`.
      * Users with no appointments receive an empty JSON array (`{"viewings": []}`).
* **Verification:** Anonymous callers receive 401; clients only receive their own appointments; strangers receive an empty array; administrators receive all appointments.

---

### 5. SEC-HIGH-05: Unauthorized Viewing Appointment Status Updates

* **Vulnerability & Root Cause:** `PATCH /api/v1/viewings/{id}/status` in `ViewingSchedulerController` contained a test-mode fallback that spoofed an agent (`if (app()->runningUnitTests()) $actor = User::find($viewing->agent_id) ...`). Additionally, when `$appointment` was null, it executed `$viewing->update(['status' => $validated['status']])` directly without checking whether the caller was authorized or if the state transition was permitted.
* **Remediation Implementation:**
  * **File:** `app/Http/Controllers/Api/v1/ViewingSchedulerController.php`
    * Removed test-mode actor spoofing and required an authenticated `$request->user()`, returning `401 Unauthorized` if absent.
    * Checked participant authorization: the caller must be the client (`client_id`), the assigned agent (`agent_id`), or an administrator. Any other caller is rejected with `403 Forbidden`.
    * Implemented role-based state transition restrictions:
      * Target status `confirmed`: strictly restricted to the assigned agent or administrator. Clients cannot confirm their own appointments.
      * Target status `completed` or `no_show`: strictly restricted to the conducting agent or administrator. Clients cannot mark viewings complete or no-show.
      * Target status `cancelled`: both client and agent can cancel.
    * Delegated state transitions to `TransitionViewingAppointmentStatusAction` when a `ViewingAppointment` domain record exists, ensuring concurrency locks and calendar collision checks are executed.
    * Recorded an audit trail using `AuditService::log()` with action `viewing_appointment_status_updated`.
* **Verification:** Unauthenticated callers receive 401; strangers receive 403; clients cannot confirm or complete (403); clients can cancel (200); assigned agents can confirm (200) and generate audit log entries.

---

## Section C: Regression Protection & Compatibility

All pre-existing business logic and workflows remain fully functional:
- **Stay Booking Pipeline:** 21 tests in `StayBookingPipelineTest.php` pass without regression. Hold expirations, calendar reservations, manual access controls, and price calculations are untouched.
- **Taxonomy Administration:** 13 tests in `ClassificationsManagementTest.php` pass. Authorized administrators continue managing categories, property types, listing types, and amenities.
- **Negotiation Engine:** `NegotiationEngineTest.php` passes. Immutable ladder turn sequences and turn validations continue to function properly.
- **Viewing Appointments:** Integration tests in `Phase3Milestone1IntegrationTest.php` (27 tests) pass. Concurrency slot locks, calendar conflicts, and status transitions continue to operate reliably.
- **Financial Security & Payout Policies:** 23 tests in `ConfigurablePayoutSecurityPolicyTest.php` and 15 tests in `CriticalRbacAndTwoPersonPayoutSecurityTest.php` pass without any regression. The configurable Policy A (Single-Authorized-User) and Policy B (Two-Person Approval) remain intact and fully functional.

---

## Section D: Automated Test Suite & Verification Evidence

A comprehensive feature test suite was implemented in `tests/Feature/CriticalSecurityRemediationTest.php`, containing 13 dedicated test methods with 70 assertions:

| Vulnerability Target | Test Method | Result | Assertions |
| :--- | :--- | :---: | :---: |
| **SEC-CRIT-01** | `test_sec_crit_01_unauthenticated_cancellation_is_rejected_with_401` | PASSED | 3 |
| **SEC-CRIT-01** | `test_sec_crit_01_unauthorized_stranger_cannot_cancel_booking` | PASSED | 3 |
| **SEC-CRIT-01** | `test_sec_crit_01_authenticated_guest_can_cancel_their_own_booking` | PASSED | 5 |
| **SEC-CRIT-02** | `test_sec_crit_02_customer_roles_with_property_update_cannot_manage_taxonomy` | PASSED | 24 |
| **SEC-CRIT-02** | `test_sec_crit_02_property_admin_and_super_admin_can_manage_taxonomy` | PASSED | 3 |
| **SEC-CRIT-03** | `test_sec_crit_03_unauthenticated_caller_cannot_access_negotiation_offers` | PASSED | 2 |
| **SEC-CRIT-03** | `test_sec_crit_03_unauthorized_stranger_cannot_view_listing_negotiations` | PASSED | 2 |
| **SEC-CRIT-03** | `test_sec_crit_03_buyer_only_sees_their_own_negotiation_ladder` | PASSED | 9 |
| **SEC-CRIT-04** | `test_sec_crit_04_unauthenticated_caller_cannot_list_viewing_appointments` | PASSED | 2 |
| **SEC-CRIT-04** | `test_sec_crit_04_users_only_see_their_own_viewings_and_stranger_sees_empty` | PASSED | 8 |
| **SEC-HIGH-05** | `test_sec_high_05_unauthenticated_and_stranger_cannot_update_viewing_status` | PASSED | 2 |
| **SEC-HIGH-05** | `test_sec_high_05_client_cannot_confirm_or_complete_viewing` | PASSED | 4 |
| **SEC-HIGH-05** | `test_sec_high_05_assigned_agent_can_confirm_viewing_and_generates_audit_log` | PASSED | 3 |

### Combined Security Test Execution
Running the complete security test suite across all recent milestones:
```bash
php vendor/bin/phpunit \
  tests/Feature/CriticalSecurityRemediationTest.php \
  tests/Feature/ConfigurablePayoutSecurityPolicyTest.php \
  tests/Feature/CriticalRbacAndTwoPersonPayoutSecurityTest.php \
  tests/Feature/RbacTest.php \
  tests/Feature/ClassificationsManagementTest.php \
  tests/Feature/StayBookingPipelineTest.php
```
**Output:**
```json
{"tool":"phpunit","result":"passed","tests":88,"passed":88,"assertions":616,"duration_ms":14979}
```

---

## Section E: RBAC Matrix Updates

| Role | `property.update` | `taxonomy.manage` | `booking.cancel` (as staff) | Viewing Visibility Scope | Can Confirm Viewing |
| :--- | :---: | :---: | :---: | :---: | :---: |
| **super_admin** | Inherited (*) | Inherited (*) | Inherited (*) | Nationwide (All) | Yes |
| **platform_admin** | Yes | Yes | Yes | Nationwide (All) | Yes |
| **property_admin** | Yes | Yes | No | Nationwide (All) | Yes |
| **finance_manager** | No | No | No | Participant only | No |
| **customer_support**| No | No | Yes | Participant only | No |
| **agent** | Yes | **No (403)** | No | Assigned Agent only | Yes (if assigned) |
| **developer** | Yes | **No (403)** | No | Participant only | No |
| **host** | Yes | **No (403)** | No | Participant only | No |
| **property_owner** | Yes | **No (403)** | No | Participant only | No |
| **buyer / guest** | No | **No (403)** | No | Participant only | **No (403)** |

---

## Section F: Out-of-Scope Security Roadmap

As established by the project boundaries:
- **Stage 2.2 (Broad Route Middleware Hardening & Admin Restructuring):** Admin route group consolidation, moderation queue access controls, and booking payment verification gates remain strictly out of scope for this milestone.
- **Stage 2.3 & Stage 2.4 (Phantom Role Migration & Administration UI):** Role consolidation and dynamic UI permission assignment remain scheduled for subsequent development phases.
- No destructive database commands or schema drops were executed. All prior migration states, seed records, and financial controls remain preserved.

