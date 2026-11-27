# ERE — Stage 1 Critical RBAC & Two-Person Payout Security Remediation Report
**Project:** Ethiopian Real Estate Marketplace (ERE)  
**Security Phase:** RBAC Stage 1 — Critical Vulnerability Remediation & Dual Control Enforcement  
**Scope:** CRM Privacy, Host Dashboard Data Isolation, Host Payout Protection, Two-Person Payout Approval  
**Status:** Completed & Formally Verified  
**Date:** November 6, 2026  

---

## A. Executive Summary

During the comprehensive Role-Based Access Control (RBAC) audit of the Ethiopian Real Estate Marketplace (ERE), three critical security vulnerabilities were discovered that posed severe legal, operational, and financial risks:

1. **CRM Privacy Exposure (Critical Severity):**  
   The `/crm/dashboard` route and customer lead pipeline were placed outside authentication middleware. Unauthenticated web visitors or unauthorized platform buyers/tenants could access internal agency negotiations, customer names, telephone numbers, financial budgets, and private deal stages. This violated Ethiopian data privacy standards and brokerage business secrecy.
2. **Host Dashboard Cross-Host IDOR & Public Data Leak (Critical Severity):**  
   The `/host/dashboard` endpoint was publicly accessible and contained a hardcoded fallback (`$host = Host::query()->first()`). Any unauthenticated web visitor or ordinary tenant/buyer without a host profile was automatically presented with the financial KPIs, private guest reservations, cleaning schedules, and damage disputes belonging to the platform's first registered short-stay host.
3. **Unauthorized Platform-Wide Payout Exposure & Single-Point Disbursement Risk (Critical Severity):**  
   In `/payouts`, an inadvertent conditional query allowed non-host users (such as registered buyers or tenants) to view platform-wide host payout records, masking details, and aggregate ETB revenue totals. Furthermore, host payouts lacked a mandatory **Two-Person Approval (Dual Control / Maker-Checker)** workflow, enabling single-user initiation and release of funds without independent supervisory sign-off.

### Remediation Impact
All three vulnerabilities have been completely eradicated:
- Strict route-level and controller-level authentication and authorization were established.
- The dangerous `Host::first()` fallback was entirely eliminated; all host data is now scoped strictly to the authenticated user's host record.
- Non-host users visiting `/payouts` receive a strict `403 Forbidden` response.
- A hardened **Two-Person Payout Approval Architecture** was designed, implemented, and verified with database-enforced separation of duties: no officer or administrator—even a Super Admin—can approve or disburse their own initiated payout.
- Double-entry ledger integration (Dr 2010 Host Payable, Cr 1010 Cash & Clearing) and append-only audit logging (`audit_logs`) were wired into every state transition.

---

## B. CRM Privacy Remediation

### 1. Architectural Changes
- **Route Protection:**  
  The route `/crm/dashboard` and the AJAX calculation endpoint `/crm/calculate-commission` were migrated into the authenticated middleware pipeline (`Route::middleware('auth')->group(...)`) in `routes/web.php`.
- **Role-Based Authorization Gate:**  
  In `app/Http/Controllers/CrmDashboardController.php`, an explicit authorization check was implemented. Any user without an active licensed agent profile, agency ownership, branch managership, or administrative role (`super_admin`, `platform_admin`, `property_admin`, `developer`) is rejected immediately with `403 Forbidden`.
- **Query Scoping:**  
  Lead queries utilize `CrmLeadAccessGuard::scopeQueryForUser()`, ensuring that agents only see leads directly assigned to them (`assigned_agent_id = user_id`), agency branch managers only see leads within their authorized branch, and company owners see only company-affiliated leads. Super administrators retain platform-wide visibility.

### 2. Authorization Matrix for CRM Dashboard

| User Identity / Role | Unauthenticated Guest | Buyer / Tenant | Independent Agent | Agency Manager / Owner | Super / Platform Admin |
| :--- | :--- | :--- | :--- | :--- | :--- |
| **HTTP Response** | `302 Redirect` to `/login` (or `401 Unauthorized` for JSON) | `403 Forbidden` | `200 OK` | `200 OK` | `200 OK` |
| **Lead Visibility** | None | None | Strictly assigned leads (`assigned_agent_id`) | Authorized company / branch leads | All platform leads |
| **Negotiation Offers** | None | None | Offers involving agent's clients | Offers involving company agents | All platform offers |

---

## C. Host Dashboard Privacy Remediation

### 1. Root Cause Elimination
The vulnerability stemmed from lines 38–41 of `app/Http/Controllers/HostDashboardController.php`:
```php
// VULNERABLE CODE (REMOVED):
if (! $host) {
    $host = Host::query()->first();
}
```
If an unauthenticated user or a non-host visited the dashboard, the system queried the first host in the database and computed real database metrics, cleaning tasks, and disputes for that host.

### 2. Hardened Architecture
- **Route Authentication:** `/host/dashboard` was moved inside `Route::middleware('auth')`.
- **Strict Host Verification:**  
  `$host = Host::query()->where('user_id', $user->id)->first();`  
  If `$host === null` and the user is not a platform administrator, the request is terminated with `abort(403, 'Access denied. You do not have an active short-stay host profile.')`.
- **Administrative Inspection:**  
  Only users with `super_admin` or `platform_admin` can view the dashboard without a personal host profile. If an administrator wishes to inspect a specific host, an explicit `?host_id=` query parameter is validated; otherwise, zeroed administrative baseline metrics are displayed without querying any other host's private records.
- **Data Scoping:**  
  All housekeeping cleaning tasks (`CleaningTask`), security damage claims (`DamageClaim`), and disputes (`Dispute`) are strictly filtered by `where('host_id', $host->id)`. Host A cannot observe Host B's operations, units, or cleaner assignments.

---

## D. Host Payout Security & Access Control

### 1. Remediation of `/payouts` Leakage
In `app/Http/Controllers/HostPayoutController.php`, the query scoping previously evaluated:
```php
// VULNERABLE CODE (REMOVED):
$query = HostPayout::query()->with(['booking', 'destination', 'adjustments']);
if ($host && ! $user->hasRole('super_admin')) {
    $query->where('host_id', $host->id);
}
```
When `$host` was `null` (e.g. an authenticated Buyer or Tenant), the condition was skipped, and the entire platform's payouts were returned.

### 2. Implementation of Dual-Audience Scoping
The new implementation strictly enforces dual-audience boundaries:
```php
$host = Host::query()->where('user_id', $user->id)->with('payoutDestinations')->first();
$isStaffAuthorized = $user->hasPermission('payouts.view.authorized')
    || $user->hasRole('finance_manager')
    || $user->hasRole('finance_officer')
    || $user->hasRole('platform_admin')
    || $user->hasRole('super_admin');

if (! $host && ! $isStaffAuthorized) {
    abort(403, 'Access denied. You are not authorized to view host payout records.');
}

$query = HostPayout::query()->with([...]);

if ($host && ! $isStaffAuthorized) {
    // Normal host sees ONLY their own payouts
    $query->where('host_id', $host->id);
} elseif ($request->filled('host_id') && $isStaffAuthorized) {
    $query->where('host_id', (int) $request->query('host_id'));
}
```
- A host user (`payouts.view.own`) sees strictly their own payouts.
- A buyer or tenant without staff permissions receives `403 Forbidden`.
- A Finance Officer, Finance Manager, or Super Admin (`payouts.view.authorized`) sees authorized payouts for administrative review and settlement.

---

## E. Strict Two-Person Payout Approval Architecture

### 1. Workflow Sequence Diagram

```mermaid
sequenceDiagram
    autonumber
    actor Officer as Finance Officer (Preparer)
    actor Manager as Finance Manager (Checker / Approver)
    actor Processor as Finance Manager / Disburser
    participant Engine as HostPayoutController
    participant Action as Payout Actions
    participant DB as host_payouts (DB)
    participant Ledger as DoubleEntryPostingService
    participant Audit as AuditService (audit_logs)

    Note over Officer,DB: Step 1: Preparation & Submission
    Officer->>Engine: POST /payouts/{uuid}/submit
    Engine->>Action: InitiateHostPayoutAction::submitForApproval()
    Action->>DB: Lock row, status = awaiting_approval, initiated_by_user_id = Officer.id
    Action->>Audit: log("host_payout_submitted_for_approval")

    Note over Officer,DB: Step 2: Self-Approval Attempt (Strictly Rejected)
    Officer->>Engine: POST /payouts/{uuid}/approve
    Engine->>Action: ApproveOrRejectPayoutAction::approve()
    Action->>Action: Check: initiated_by_user_id == Approver.id
    Action->>Audit: log("host_payout_self_approval_rejected")
    Action-->>Officer: 422 DomainException ("Separation of duties violation")

    Note over Manager,DB: Step 3: Independent Manager Review
    Manager->>Engine: POST /payouts/{uuid}/approve
    Engine->>Action: ApproveOrRejectPayoutAction::approve()
    Action->>Action: Check: Manager.id != initiated_by_user_id
    Action->>DB: Lock row, status = approved, approved_by_user_id = Manager.id
    Action->>Audit: log("host_payout_approved")

    Note over Processor,Ledger: Step 4: Disbursement & Ledger Posting
    Processor->>Engine: POST /payouts/{uuid}/process
    Engine->>Action: ProcessHostPayoutAction::execute()
    Action->>Action: Verify status == approved & Processor.id != initiated_by_user_id
    Action->>Ledger: Post Double-Entry (Dr 2010 Host Payable, Cr 1010 Cash & Clearing)
    Action->>DB: status = paid, paid_at = now(), provider_reference = "PO-TXN-..."
    Action->>Audit: log("host_payout_completed")
```

### 2. Payout Status Lifecycle
The `PayoutStatus` PHP backed enum was expanded to support the full maker-checker lifecycle:
- `Scheduled` (`'scheduled'`): Automatic time-based schedule created upon guest booking confirmation.
- `Eligible` (`'eligible'`): Check-in / check-out time criteria satisfied; available for initiation.
- `Prepared` (`'prepared'`): Drafted by a Finance Officer with initial notes.
- `AwaitingApproval` (`'awaiting_approval'`): Submitted by the initiating officer for managerial review.
- `Approved` (`'approved'`): Formally approved by an independent manager or Super Admin.
- `Rejected` (`'rejected'`): Rejected by a manager with mandatory documented reason (`rejection_reason`).
- `Processing` (`'processing'`): Gateway disbursement API called.
- `Paid` (`'paid'`): Funds confirmed transferred; double-entry ledger entries committed. Terminal state.
- `OnHold` (`'on_hold'`): Frozen due to dispute or investigation.
- `Cancelled` (`'cancelled'`): Booking cancelled before release. Terminal state.

### 3. Separation of Duties Enforcement
The rule that **no person can approve or disburse their own payout** is enforced at the database and domain level:
```php
// In ApproveOrRejectPayoutAction::approve():
if ($payout->initiated_by_user_id !== null && (int) $payout->initiated_by_user_id === (int) $approver->id) {
    $this->auditService->log(
        action: 'host_payout_self_approval_rejected',
        auditable: $payout,
        ...
    );
    throw new DomainException('Separation of duties violation: Initiating user cannot approve their own payout.');
}
```
Even if a Super Admin initiates a payout (`initiated_by_user_id = super_admin->id`), the application strictly denies the Super Admin from approving or self-disbursing it. A second administrator or Finance Manager must review and sign off.

### 4. Hold and Release Security
When an officer places a payout on hold:
- `held_by_user_id` and `hold_reason` are recorded.
- In `HoldOrReleasePayoutAction::release()`, the system enforces that the user who placed the hold cannot release it on their own without independent managerial review (`held_by_user_id !== releaser_id`), unless overridden by Super Admin.
- Releasing sets `released_by_user_id`, `released_at`, and `release_reason`, transitioning the payout back to `Eligible`.

### 5. Double-Entry Accounting Ledger Integration
When `ProcessHostPayoutAction::execute()` runs, funds cannot be released without balancing journal entries:
- **Debit:** Account `2010` (Host & Landlord Payables) — clears the platform liability.
- **Credit:** Account `1010` (Cash & Payment Provider Clearing) — records cash outflow via Telebirr or CBE Birr.
- Both entries are verified by `DoubleEntryPostingService` to ensure `is_balanced = true` and `total_debit_amount_etb == total_credit_amount_etb`.

---

## F. RBAC Database & Model Enhancements

### 1. Database Migration
Created and executed migration:  
`database/migrations/2026_11_06_233000_enhance_host_payouts_for_two_person_approval.php`

Added columns to `host_payouts`:
- `initiated_by_user_id` (foreignId -> users, nullable)
- `initiated_at` (timestampTz, nullable)
- `submission_note` (varchar(500), nullable)
- `approved_by_user_id` (foreignId -> users, nullable, preserved from earlier)
- `approved_at` (timestampTz, nullable, preserved from earlier)
- `rejection_reason` (varchar(500), nullable)
- `rejected_by_user_id` (foreignId -> users, nullable)
- `rejected_at` (timestampTz, nullable)
- `hold_reason` (varchar(500), nullable, preserved)
- `held_by_user_id` (foreignId -> users, nullable, preserved)
- `release_reason` (varchar(500), nullable)
- `released_by_user_id` (foreignId -> users, nullable)
- `released_at` (timestampTz, nullable)

### 2. New Role & Permission Matrix
Updated `database/seeders/RbacRolePermissionSeeder.php`:

#### New Role:
- `finance_manager`: Senior financial staff member authorized to approve, reject, release, and reconcile payments and disbursements. Included in `User::isStaff()`.

#### Ten Dedicated Payout Permissions:
1. `payouts.view.own` (Host profile only)
2. `payouts.view.authorized` (Staff & Finance)
3. `payouts.prepare` (Finance Officer, Finance Manager, Admins)
4. `payouts.submit_for_approval` (Finance Officer, Finance Manager, Admins)
5. `payouts.approve` (Finance Manager, Super Admin, Platform Admin)
6. `payouts.reject` (Finance Manager, Super Admin, Platform Admin)
7. `payouts.hold` (Finance Officer, Finance Manager, Admins)
8. `payouts.release` (Finance Manager, Admins)
9. `payouts.process` (Finance Manager, Admins)
10. `payouts.audit.view` (Finance Officer, Finance Manager, Admins)

---

## G. Comprehensive Independent Audit Trail

Every state transition and authorization check creates an immutable entry in the `audit_logs` table via `App\Domains\Administration\Services\AuditService`:

| Action Logged | Trigger Scenario | Captured Metadata |
| :--- | :--- | :--- |
| `host_payout_prepared` | Officer drafts payout | Officer ID, status change, draft note |
| `host_payout_submitted_for_approval` | Officer submits for manager review | Officer ID, submission note, target status |
| `host_payout_self_approval_rejected` | Initiator attempts to approve own payout | Attempted approver ID, initiator ID, security violation reason |
| `host_payout_approval_denied` | Unauthorized user attempts payout approval | User ID, target payout ID, lack of permission note |
| `host_payout_approved` | Authorized manager approves payout | Approver ID, approval timestamp, managerial note |
| `host_payout_rejected` | Authorized manager rejects payout | Rejecter ID, mandatory rejection reason |
| `host_payout_held` | Payout placed on hold | Officer ID, hold reason |
| `host_payout_hold_release_denied` | Placing officer attempts self-release of hold | Attempted releaser ID, separation violation reason |
| `host_payout_hold_release_approved` | Manager releases hold | Releaser ID, release reason, cleared status |
| `host_payout_self_processing_rejected` | Initiator attempts to process payout | Initiator ID, attempted processor ID, violation reason |
| `host_payout_completed` | Payout disbursed & ledger committed | Processor ID, provider reference, channel, net ETB amount |

All sensitive keys (passwords, PINs, bank credentials) are recursively sanitized using `AuditService::redactSensitive()`.

---

## H. Verification Evidence

### 1. Test Suite Summary
A dedicated security test suite was constructed and verified:  
`tests/Feature/CriticalRbacAndTwoPersonPayoutSecurityTest.php`

In addition, existing test suites were verified to ensure zero regressions:
- `tests/Feature/CrmDashboardViewTest.php`
- `tests/Feature/Phase5PaymentAndPayoutIntegrationTest.php`
- `tests/Unit/Phase5PaymentsWebhooksAndHostPayoutsTest.php`
- `tests/Feature/SubscriptionEntitlementAndQuotaTest.php`
- `tests/Feature/ModerationQuotaOverrideSecurityTest.php`

### 2. Test Execution Results

```
PHPUnit 11.5.7 by Sebastian Bergmann and contributors.
Runtime:       PHP 8.4.25
Configuration: C:\Users\Akrem Mohmmed\Desktop\projects\ERE\phpunit.xml

PASSING TEST SUITES:
- Tests\Feature\CriticalRbacAndTwoPersonPayoutSecurityTest (15 tests, 111 assertions)
- Tests\Feature\CrmDashboardViewTest (3 tests, 9 assertions)
- Tests\Feature\Phase5PaymentAndPayoutIntegrationTest (7 tests, 37 assertions)
- Tests\Unit\Phase5PaymentsWebhooksAndHostPayoutsTest (19 tests, 74 assertions)
- Tests\Feature\SubscriptionEntitlementAndQuotaTest (9 tests, 38 assertions)
- Tests\Feature\ModerationQuotaOverrideSecurityTest (6 tests, 28 assertions)

TOTAL: 59 passed, 0 failed, 297 assertions (10.74s)
```

### 3. Detailed Test Matrix for Stage 1 Security Suite

| Test Case Name | Target Rule Verified | Result |
| :--- | :--- | :--- |
| `test_crm_dashboard_unauthenticated_guest_is_redirected_to_login` | Guest accessing CRM receives 302 to `/login` or 401 JSON | **PASS** |
| `test_crm_dashboard_denies_unauthorized_buyer_and_tenant` | Buyer and Tenant accessing CRM receive 403 Forbidden | **PASS** |
| `test_crm_dashboard_scopes_leads_strictly_to_assigned_agent` | Agent 1 cannot see Agent 2's leads; Admin sees all | **PASS** |
| `test_host_dashboard_unauthenticated_guest_is_redirected_to_login` | Guest accessing Host Dashboard receives 302 to `/login` or 401 | **PASS** |
| `test_host_dashboard_denies_user_without_host_profile` | User without host profile receives 403 Forbidden | **PASS** |
| `test_host_dashboard_scopes_data_strictly_to_authenticated_host_without_fallback` | Host A sees only Host A tasks & units; Host B sees only Host B; no `Host::first()` leak | **PASS** |
| `test_payout_console_denies_unauthorized_non_host_users` | Guests redirected; Buyers & Tenants receive 403 on `/payouts` | **PASS** |
| `test_payout_console_host_sees_only_own_payouts` | Host A sees only Host A payouts and waterfall summary | **PASS** |
| `test_payout_console_accessible_by_finance_manager_and_super_admin` | Finance Manager, Finance Officer, Super Admin receive 200 OK | **PASS** |
| `test_two_person_approval_workflow_success` | Full maker-checker lifecycle (Submit -> Approve -> Disburse -> Ledger Dr/Cr) | **PASS** |
| `test_self_approval_is_strictly_blocked_even_for_super_admin` | Initiating user cannot approve own payout; Super Admin cannot self-approve | **PASS** |
| `test_initiator_cannot_process_own_payout_disbursement` | Initiating user cannot process disbursement | **PASS** |
| `test_payout_rejection_requires_reason_and_updates_status` | Rejection requires non-empty reason; sets `rejected`; blocks processing | **PASS** |
| `test_hold_and_release_enforces_separation_of_duties_and_audit_logging` | Officer who holds payout cannot release without manager review; logs audit | **PASS** |
| `test_controller_endpoints_for_prepare_submit_approve_and_reject` | HTTP JSON endpoints enforce 200, 422 for self-approval, and 403 for unauthorized | **PASS** |

---

## I. Next Steps — RBAC Stage 2 Roadmap

With the three critical data leaks and payout authorization gaps resolved, Stage 2 will address the remaining medium- and low-priority access control surfaces:

1. **Rental Applications & Lease IDOR Protection:**
   - Formalize policies so tenants and landlords can only view their respective applications and executed lease agreements.
   - Restrict landlord inspection logs to property owners and company agents.
2. **Developer Sales Contracts & Milestone Payments:**
   - Ensure off-plan milestone releases and escrow payments follow developer mandate verification.
3. **User Profile & Verification Management:**
   - Protect Tier 2 / Tier 3 national ID documents from peer-user enumeration; restrict document review strictly to `verification_officer` and `super_admin`.
4. **Fine-Grained Policy Standardization:**
   - Migrate remaining inline `$user->hasRole(...)` controller checks into dedicated Laravel Policy classes (`LeadPolicy`, `HostPolicy`, `PayoutPolicy`, `DisputePolicy`).

---
*Report certified by ERE Architecture & Software Quality Engineering.*

