# ERE — RBAC Stage 1: Configurable Payout Security Policy Implementation & Verification Report

**Project:** Ethiopian Real Estate Marketplace (ERE)  
**Milestone:** RBAC Stage 1 — Configurable Financial Security Governance  
**Scope:** Configurable Payout Approval Policy (Single-Authorized-User vs. Two-Person Maker-Checker), Snapshot Immutability, System Settings, Super Admin Dashboard, and Comprehensive Audit Logging.

---

## Section A — Executive Summary

### 1. Problem Addressed
In the initial RBAC hardening phase, ERE implemented a strict two-person approval process (Maker-Checker) for all host and landlord payouts. Under this initial strict model, any user who initiated a payout was categorically barred from approving or processing that payout. While essential for enterprise-grade fraud prevention and regulatory compliance, this strict two-person requirement poses operational bottlenecks for early-stage deployments, agile testing environments, or small administrative finance teams where a single authorized officer or Super Admin must be able to independently manage the payout lifecycle from preparation to disbursement.

### 2. Solution Implemented
A configurable, database-backed payout security policy system was implemented that enables authorized Super Administrators to switch between two financial governance models directly through the Admin Dashboard:
- **Policy A — Single-Authorized-User (`single_authorized_user`):** An authorized Finance Officer or Super Admin can independently prepare, approve, hold, release, and process payouts, provided they hold the individual RBAC permissions required for each stage (`payouts.prepare`, `payouts.submit`, `payouts.approve`, `payouts.process`, `payouts.hold`, `payouts.release`).
- **Policy B — Two-Person Approval (Maker-Checker) (`two_person_approval`):** Separation of duties is enforced. A user who prepares and submits a payout cannot approve or process that payout. A different authorized manager must approve it, and an authorized non-initiator must process it.

### 3. Critical Architectural Guarantee: Immutable Policy Snapshots
To prevent retroactive security weakening of in-flight disbursements, payouts enforce an **immutable policy snapshot model**. When a payout is submitted for approval (`submitForApproval`), the payout captures the platform's active policy identifier (`approval_policy`), snapshot version (`approval_policy_version`), and timestamp (`approval_policy_snapshot_at`). That snapshot permanently governs the payout throughout its lifecycle. Any subsequent global policy switch affects only newly submitted payouts and resubmissions of rejected payouts, guaranteeing that pending payouts submitted under Policy B cannot be self-approved even if the global platform policy is subsequently switched to Policy A.

---

## Section B — Architecture & Implementation Details

### 1. System Settings Integration & Storage
The payout policy configuration leverages ERE's pre-existing database-driven `SystemSetting` model and `SettingService`:
- **Setting Key:** `financial_security.payout_approval_policy`
- **Setting Group:** `financial_security`
- **Data Type:** `json`
- **Visibility:** `is_public = false` (private setting protected against unauthenticated or non-admin access)
- **JSON Payload Structure:**
  ```json
  {
    "policy": "two_person_approval",
    "version": 1,
    "reason": "Initial platform security default: Two-Person Approval (Maker-Checker).",
    "updated_by": 1,
    "updated_at": "2026-11-07T00:30:00+00:00"
  }
  ```
- **Caching & Invalidation:** Read queries are cached using key `system_setting:financial_security.payout_approval_policy` for 3,600 seconds. Any policy update executes within an atomic database transaction (`lockForUpdate()`), increments the policy version counter, invalidates the cache immediately via `Cache::forget()`, and logs an immutable entry to `audit_logs`.
- **Default Fallback:** If no record exists in `system_settings`, `PayoutSecurityPolicyService` defaults to `PayoutApprovalPolicy::TwoPersonApproval` (version 1), ensuring fail-safe high security.

### 2. Payout Snapshot Schema & Immutability
The `host_payouts` table was migrated to include dedicated policy snapshot columns via migration `database/migrations/2026_11_07_003000_add_approval_policy_snapshot_to_host_payouts.php`:
- `approval_policy` (`VARCHAR(40)`, default `'two_person_approval'`, indexed): Stores the active policy identifier (`single_authorized_user` or `two_person_approval`).
- `approval_policy_version` (`INTEGER`, default 1): Tracks the policy version number active at snapshot capture time.
- `approval_policy_snapshot_at` (`TIMESTAMP`, nullable): Records the exact wall-clock timestamp when the snapshot was frozen.
- **Backfill Strategy:** Pre-existing historical records in `host_payouts` were backfilled to `'two_person_approval'`, version 1, preserving existing security baselines.
- **Model Casts & Helper:** `HostPayout` casts `approval_policy` to `PayoutApprovalPolicy::class` and exposes `getEffectiveApprovalPolicy(): PayoutApprovalPolicy` which returns the snapshot policy or defaults to `TwoPersonApproval`.

### 3. Separation of Duties Enforcement Across Lifecycle Actions
Enforcement occurs within the core domain actions:

| Payout Lifecycle Stage | Policy A: Single-Authorized-User | Policy B: Two-Person Maker-Checker |
| :--- | :--- | :--- |
| **Preparation / Draft** | User must hold `payouts.prepare` or role `finance_officer` / `super_admin`. | User must hold `payouts.prepare` or role `finance_officer` / `super_admin`. |
| **Submission for Review** | User must hold `payouts.submit`, `payouts.prepare`, or `finance_officer` / `super_admin`. Captures active policy snapshot. | Same. Captures active policy snapshot. |
| **Approval** | User must hold `payouts.approve` or `finance_manager` / `super_admin`. **Initiator CAN self-approve.** | User must hold `payouts.approve` or `finance_manager` / `super_admin`. **Initiator CANNOT self-approve (throws DomainException).** |
| **Rejection** | Requires non-empty reason. Approver must hold `payouts.approve`. | Requires non-empty reason. Approver must hold `payouts.approve`. Initiator cannot self-reject. |
| **Resubmission** | Resets rejection state. Captures fresh snapshot of active policy. | Same. Captures fresh snapshot of active policy. |
| **Hold** | Requires non-empty reason. Officer must hold `payouts.hold`. | Requires non-empty reason. Officer must hold `payouts.hold`. |
| **Release Hold** | Holder **CAN** release hold if authorized with `payouts.release`. | Holder **CANNOT** release hold alone without independent review (unless Super Admin). |
| **Process Disbursement** | Processor must hold `payouts.process`. **Initiator CAN process disbursement.** | Processor must hold `payouts.process`. **Initiator CANNOT process disbursement (throws DomainException).** |

### 4. Administrative Interface & Navigation
- **Routes registered in `routes/web.php`:**
  - `GET /admin/settings/financial-security` (`name('admin.settings.financial_security')`): Protected by `auth` middleware and strict permission check for `payouts.policy.manage` or `super_admin`.
  - `POST /admin/settings/financial-security` (`name('admin.settings.financial_security.update')`): Handles policy updates with CSRF token, validation rules, explicit confirmation checkbox, and reason justification.
- **Controller `app/Http/Controllers/Admin/FinancialSecurityAdminController.php`:**
  - Validates `policy` in `['single_authorized_user', 'two_person_approval']`, `reason` (`min:5, max:500`), and `confirm` (`accepted`).
  - Calls `PayoutSecurityPolicyService::setPolicy()`.
- **Blade View `resources/views/admin/settings/financial-security.blade.php`:**
  - Follows frontend-design skill: intentional typography, clear side-by-side card comparison between Policy A and Policy B, active policy badge, metadata display (version, modifier, reason), explicit snapshot immutability callout, confirmation form, and audit trail table.
- **Navigation Integrations:**
  - Added link to Financial Security in `resources/views/admin/dashboard.blade.php`.
  - Added link to Financial Security in the user dropdown in `resources/views/layouts/app.blade.php`.
  - Added Security Policy shortcut button and policy snapshot badges (`👥 Two-Person v1` vs. `👤 Single-User v2`) on `resources/views/payments/checkout-and-payouts.blade.php`.

### 5. Audit Logging and Compliance
All policy operations write directly to the `audit_logs` table via `AuditService`:
- `payout_security_policy_updated`: Records `user_id`, previous policy value/version in `old_values`, new policy value/version in `new_values`, and required justification text in `reason`.
- `payout_security_policy_change_denied`: Logged whenever an unprivileged user attempts to modify the policy.
- `host_payout_submitted_for_approval`: Logs submission with captured policy snapshot and version.
- `host_payout_self_approval_rejected`: Logs unauthorized self-approval attempts under Policy B.
- `host_payout_self_processing_rejected`: Logs unauthorized self-disbursement attempts under Policy B.
- `host_payout_hold_release_denied`: Logs unauthorized hold release attempts under Policy B.

---

## Section C — Verification & Evidence

All test suites were executed with PHPUnit on the local application database.

### 1. Configurable Payout Security Policy Test Suite
Command: `php vendor/bin/phpunit tests/Feature/ConfigurablePayoutSecurityPolicyTest.php`

```
PHPUnit 11.5.7 by Sebastian Bergmann and contributors.

Runtime:       PHP 8.4.25
Configuration: C:\Users\Akrem Mohmmed\Desktop\projects\ERE\phpunit.xml

.................                                                 17 / 17 (100%)

Time: 00:28.859, Memory: 48.50 MB

OK (17 tests, 84 assertions)
```

**Breakdown of Verified Test Cases:**
- **Group A (Setting Inspection & Management):**
  - `test_group_a_default_initial_policy_is_two_person_approval`: Verified initial fallback is `two_person_approval` v1.
  - `test_group_a_access_to_settings_page_restricted_to_super_admin_or_permission`: Verified 302 redirect for guests, 403 for unauthorized users, 200 for Super Admin.
  - `test_group_a_switching_policy_requires_reason_and_confirmation`: Verified form validation enforces non-empty justification and confirmation checkbox.
  - `test_group_a_successful_switch_logs_audit_entry_with_metadata`: Verified `audit_logs` table contains old policy, new policy, version increment, and reason.
  - `test_group_a_unprivileged_user_cannot_change_policy`: Verified unauthorized POST returns 403 and prevents database modification.
- **Group B (Single-Authorized-User Mode):**
  - `test_group_b_single_authorized_user_can_prepare_approve_and_process`: Verified single officer with appropriate permissions can submit, self-approve, and process payout without rejection.
  - `test_group_b_single_user_mode_still_enforces_individual_permissions`: Verified users lacking explicit permissions cannot bypass RBAC checks.
- **Group C (Two-Person Approval Mode):**
  - `test_group_c_initiator_self_approval_is_blocked_under_two_person_policy`: Verified self-approval throws `DomainException: Separation of duties violation`.
  - `test_group_c_initiator_cannot_process_own_payout_disbursement`: Verified self-disbursement throws `DomainException: Separation of duties violation`.
  - `test_group_c_rejection_and_resubmission_lifecycle`: Verified rejection records reason and resubmission resets rejection state.
- **Group D (Policy Switching & Snapshot Immutability):**
  - `test_group_d_in_flight_payout_retains_two_person_policy_after_platform_switch`: Verified a payout submitted under Policy B remains governed by Policy B even after the platform switches to Policy A, preventing self-approval.
  - `test_group_d_draft_captures_policy_at_submission_time_not_creation_time`: Verified drafts created before a switch capture the active policy when submitted.
  - `test_group_d_resubmission_captures_active_policy_at_resubmission_time`: Verified resubmission of rejected payouts captures the active policy at resubmission time.
  - `test_group_d_hold_and_release_respects_effective_policy`: Verified hold release restrictions conform to the snapshot policy.
- **Group E (Full Financial Regression):**
  - `test_group_e_complete_payout_lifecycle_posts_balanced_double_entry_ledger`: Verified Dr 2010 Host Payable / Cr 1010 Cash & Clearing postings are balanced.
  - `test_group_e_processing_is_idempotent`: Verified duplicate process attempts do not duplicate ledger postings.
  - `test_group_e_crm_privacy_and_host_dashboard_isolation_preserved`: Verified CRM lead scoping and host dashboard payout isolation remain intact.

### 2. RBAC Critical Remediation & Host Dashboard Security Suite
Command: `php vendor/bin/phpunit tests/Feature/CriticalRbacAndTwoPersonPayoutSecurityTest.php`

```
PHPUnit 11.5.7 by Sebastian Bergmann and contributors.

...............                                                   15 / 15 (100%)

Time: 00:04.743, Memory: 44.00 MB

OK (15 tests, 111 assertions)
```

### 3. CRM Dashboard View Scoping Suite
Command: `php vendor/bin/phpunit tests/Feature/CrmDashboardViewTest.php`

```
PHPUnit 11.5.7 by Sebastian Bergmann and contributors.

...                                                               3 / 3 (100%)

Time: 00:01.765, Memory: 42.00 MB

OK (3 tests, 9 assertions)
```

### 4. Phase 5 Payment & Payout Integration Suite
Command: `php vendor/bin/phpunit tests/Feature/Phase5PaymentAndPayoutIntegrationTest.php`

```
PHPUnit 11.5.7 by Sebastian Bergmann and contributors.

.......                                                           7 / 7 (100%)

Time: 00:03.854, Memory: 44.00 MB

OK (7 tests, 37 assertions)
```

### 5. Phase 5 Unit Suite
Command: `php vendor/bin/phpunit tests/Unit/Phase5PaymentsWebhooksAndHostPayoutsTest.php`

```
PHPUnit 11.5.7 by Sebastian Bergmann and contributors.

...................                                               19 / 19 (100%)

Time: 00:04.887, Memory: 32.00 MB

OK (19 tests, 74 assertions)
```

**Total Automated Test Coverage:** 61 tests, 315 assertions, **100% passing**.

---

## Section D — Operational Guide for Administrators

### 1. Viewing the Active Payout Policy
1. Navigate to `/admin/dashboard` as a user with `super_admin` role or `payouts.policy.manage` permission.
2. In the top administration navigation bar, click **💳 Payout Governance** (or navigate to `/admin/settings/financial-security`).
3. The **Host Payout Security & Approval Governance** dashboard will display:
   - The active policy name (**Single-Authorized-User** or **Two-Person Approval**).
   - Current Policy Version (e.g., `v1`, `v2`).
   - The user who authorized the last change and the recorded justification note.

### 2. Switching from Two-Person Approval to Single-Authorized-User
1. On the `/admin/settings/financial-security` page, locate the **Switch Payout Approval Governance Mode** section.
2. Select the radio option **Policy A — Single-Authorized-User**.
3. In the **Reason for Policy Change** textarea, provide a business justification (minimum 5 characters, maximum 500 characters).
4. Check the mandatory confirmation checkbox: *"I confirm that I am authorized to change platform financial security governance..."*
5. Click **Apply Policy Update**.
6. The system immediately applies Policy A to all new payout submissions and logs an audit record.

### 3. Switching from Single-Authorized-User to Two-Person Approval
1. Navigate to `/admin/settings/financial-security`.
2. Select the radio option **Policy B — Two-Person Approval (Maker-Checker)**.
3. Enter the reason for reinstating strict separation of duties (e.g., *"End of holiday shift; returning to standard dual-control policy"*).
4. Check the confirmation checkbox and click **Apply Policy Update**.
5. All future submissions immediately require two distinct individuals to prepare and approve disbursements.

### 4. Verifying Which Policy Governs an In-Flight Payout
1. Visit the **Host & Landlord Payout Console** at `/payments/payouts` (or `/payouts`).
2. In the **Scheduled & Historical Payouts** table, locate the payout reference column.
3. Below each reference, an immutable badge indicates the governing policy and snapshot version:
   - `👥 Two-Person v1`: Payout requires separate users to prepare, approve, and disburse.
   - `👤 Single-User v2`: Payout can be approved and processed by the initiator, provided individual permissions are held.
4. If a payout displays `Pending other manager`, it is governed by a Two-Person snapshot and cannot be approved by its initiator.

### 5. Investigating Policy Change History in Audit Logs
1. Scroll to the **Policy Change Audit History** table at the bottom of `/admin/settings/financial-security`.
2. Review the chronological list of policy modifications showing:
   - Exact timestamp of the change.
   - Name and ID of the Super Admin who executed the change.
   - Prior policy name and newly active policy name with version number.
   - The mandatory justification reason entered at switch time.

---

## Section E — Security Analysis & Recommendations

### 1. Risk Assessment: Policy A vs. Policy B

| Dimension | Policy A (Single-Authorized-User) | Policy B (Two-Person Approval) |
| :--- | :--- | :--- |
| **Internal Fraud Exposure** | **Moderate to High:** A rogue employee with combined permissions (`payouts.prepare`, `payouts.approve`, `payouts.process`) could fabricate payout amounts or alter destination routing without oversight. | **Very Low:** Requires collusion between two distinct individuals with separate roles (Officer and Manager). |
| **Operational Velocity** | **High:** Instant settlement capability; single officer can clear batches rapidly without waiting for managerial availability. | **Moderate:** Subject to review delays if authorizing managers are in meetings, offline, or unavailable. |
| **Compliance & Audit Fit** | Suitable for internal operational testing, sandbox staging, or low-volume operations with tight owner oversight. | Aligns with international banking standards, PCI DSS principles, and Ethiopian National Bank financial control directives. |

### 2. Recommended Deployment Strategy
1. **Production Default:** Maintain **Policy B (Two-Person Approval)** as the standard production default for all regular business operations.
2. **Selective Switching:** Only switch to Policy A during explicitly authorized contingency windows (such as national holiday shifts with skeleton staff or high-urgency disaster recovery), and revert to Policy B immediately upon resumption of standard staffing.

### 3. Compensating Controls for Policy A
When Policy A is active, the following automated compensating controls are recommended:
1. **Daily Settlement Thresholds:** Cap the aggregate daily payout volume that any single officer can disburse without a secondary escalation flag (e.g., max ETB 250,000 per day).
2. **Destination Account Verification Gate:** Prohibit single-user disbursement to any host payout destination account that was added or modified within the past 48 hours.
3. **Automated Notification Alerts:** Trigger instant SMS/Email alerts to the Chief Financial Officer (CFO) or lead Super Admin for any payout exceeding ETB 50,000 processed under Policy A.
4. **Randomized Audit Sampling:** Run automated daily audit scripts that select 10% of single-user disbursed payouts for mandatory retrospective managerial verification.

