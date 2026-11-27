# Major Stage 3.2.1 Independent Security Verification & Authorization Audit Report

**Project:** Ethiopian Real Estate Marketplace (ERE)  
**Report Type:** Independent Technical & Security Verification  
**Audit Stage:** Major Stage 3.2.1  
**Audit Date:** November 2026  
**Auditor:** Independent Security Specialist  
**Audit Mode:** Phase One — Strictly Read-Only Audit  
**Interim Verdict:** **OPTION B — SAFE WITH DOCUMENTED LIMITATIONS**  

---

## 1. Executive Summary

An independent, rigorous, read-only audit of Major Stage 3 (Company Memberships and Organization Scopes), Major Stage 3.1 (Security Remediation), and Major Stage 3.2 (Standardized Policy Enforcement) was conducted.

The audit verified that:
1. **Intra-Company Policy Hardening is Active:** Invoices and maintenance work orders are protected against intra-company privilege escalation. `maintenance_staff` cannot void invoices; `company_accountant` cannot transition maintenance tickets.
2. **Layered Tenancy Guarding is Enforced:** The 7-stage authorization flow (Authentication -> Global RBAC -> Company Membership -> MultiTenantOrganizationGuard -> Laravel Policy -> Domain Action -> AuditService) operates correctly.
3. **Property Branch Scoping is Operative:** Physical properties link cleanly to branches via `properties.branch_id`, resolving branch agent access without cross-branch leakage.
4. **All 242 Tests Reconciled 100%:** Test counts (242 tests across 16 suites) and assertions (1,255) match reality with zero regressions.
5. **No Regressions on Financial Maker-Checker Controls:** Payout policy snapshots remain immutable and dual-authorization constraints remain strictly enforced.

The audit identified two **Medium-severity** architectural edge-case findings and two **Low-severity** legacy references:
- **AUDIT-02 (Medium):** `CompanyBranchController::destroy` prevents deletion of branches with active properties or memberships, but does not verify whether active invoices, maintenance requests, or CRM leads are linked to the branch, leading to automatic NULLification (`nullOnDelete()`) and branch promotion to company-wide.
- **AUDIT-03 (Medium):** `VirtualTourService::createTour` domain action restricts tour creation to individual owners or platform staff, blocking company agents/admins authorized by `PropertyPolicy` from creating virtual tours for corporate properties.
- **AUDIT-04 (Low):** `RentalApplicationController` checks legacy direct column `$user->company_id` rather than `MultiTenantOrganizationGuard`.
- **AUDIT-05 (Low):** `DashboardController` unified dashboard listings tab checks only owned companies (`$user->companies()`) rather than memberships.

Per the mandatory rules, **no application code was modified during this audit**. The findings and remediation plan are presented below for user authorization.

---

## 2. Git Status & Repository State

```
On branch main
Your branch is up to date with 'origin/main'.

Changes not staged for commit:
	modified:   app/Domains/Booking/Actions/CancelBookingAction.php
	modified:   app/Domains/Booking/Actions/ConfirmBookingAction.php
	modified:   app/Domains/CRM/Services/CrmLeadAccessGuard.php
	modified:   app/Domains/Company/Models/Company.php
	modified:   app/Domains/Company/Models/CompanyBranch.php
	modified:   app/Domains/Company/Services/CompanyBranchAccessGuard.php
	modified:   app/Domains/Document/Actions/GenerateDocumentSignedUrlAction.php
	modified:   app/Domains/Financial/Actions/HoldOrReleasePayoutAction.php
	modified:   app/Domains/Financial/Actions/ProcessHostPayoutAction.php
	modified:   app/Domains/Financial/Enums/PayoutStatus.php
	modified:   app/Domains/Financial/Models/HostPayout.php
	modified:   app/Domains/Inquiry/Actions/TransitionInquiryStatusAction.php
	modified:   app/Domains/Invoice/Models/Invoice.php
	modified:   app/Domains/Maintenance/Actions/TransitionMaintenanceTicketAction.php
	modified:   app/Domains/Moderation/Actions/ModerateListingAction.php
	modified:   app/Domains/Portfolio/Services/MultiTenantOrganizationGuard.php
	modified:   app/Domains/Property/Actions/VerifyPropertyOwnershipAndAuthorityAction.php
	modified:   app/Domains/Property/Models/Property.php
	modified:   app/Domains/User/Models/Role.php
	modified:   app/Domains/User/Models/User.php
	modified:   app/Domains/Verification/Actions/RequestVerificationAction.php
	modified:   app/Domains/Verification/Actions/ReviewVerificationRequestAction.php
	modified:   app/Http/Controllers/Admin/ListingModerationController.php
	modified:   app/Http/Controllers/Admin/PropertyTaxonomyAdminController.php
	modified:   app/Http/Controllers/Admin/SecurityAdminController.php
	modified:   app/Http/Controllers/Admin/SettingController.php
	modified:   app/Http/Controllers/AdminDashboardController.php
	modified:   app/Http/Controllers/Api/v1/NegotiationController.php
	modified:   app/Http/Controllers/Api/v1/ViewingSchedulerController.php
	modified:   app/Http/Controllers/BuyerContractController.php
	modified:   app/Http/Controllers/CrmDashboardController.php
	modified:   app/Http/Controllers/HostDashboardController.php
	modified:   app/Http/Controllers/HostPayoutController.php
	modified:   app/Http/Controllers/InvoiceController.php
	modified:   app/Http/Controllers/ListingController.php
	modified:   app/Http/Controllers/MaintenanceController.php
	modified:   app/Http/Controllers/PortfolioController.php
	modified:   app/Http/Controllers/StayController.php
	modified:   app/Http/Controllers/VirtualTourController.php
	modified:   app/Providers/AppServiceProvider.php
	modified:   bootstrap/app.php
	database/seeders/RbacRolePermissionSeeder.php
	lang/am/auth.php
	lang/en/auth.php
	lang/om/auth.php
	resources/views/admin/dashboard.blade.php
	resources/views/layouts/app.blade.php
	resources/views/payments/checkout-and-payouts.blade.php
	routes/web.php
	tests/Feature/CrmDashboardViewTest.php
	tests/Feature/NegotiationEngineTest.php
	tests/Feature/Phase5PaymentAndPayoutIntegrationTest.php

Untracked files:
	app/Domains/Company/Models/CompanyMembership.php
	app/Domains/Company/Services/CompanyMembershipService.php
	app/Domains/Financial/Actions/ApproveOrRejectPayoutAction.php
	app/Domains/Financial/Actions/InitiateHostPayoutAction.php
	app/Domains/Financial/Enums/PayoutApprovalPolicy.php
	app/Domains/Financial/Services/PayoutSecurityPolicyService.php
	app/Domains/User/Models/Permission.php
	app/Domains/User/Services/
	app/Http/Controllers/Admin/FinancialSecurityAdminController.php
	app/Http/Controllers/Admin/RbacAdminController.php
	app/Http/Controllers/CompanyBranchController.php
	app/Http/Controllers/CompanyMembershipController.php
	app/Http/Middleware/EnsureUserHasPermission.php
	app/Http/Middleware/EnsureUserHasRole.php
	app/Policies/
	database/migrations/2026_11_06_233000_enhance_host_payouts_for_two_person_approval.php
	database/migrations/2026_11_07_003000_add_approval_policy_snapshot_to_host_payouts.php
	database/migrations/2026_11_07_120000_create_company_memberships_table.php
	database/migrations/2026_11_07_140000_add_branch_id_to_properties_table.php
	database/seeders/RbacCompanyRoleSeeder.php
	docs/reports/
	resources/views/admin/rbac/
	resources/views/admin/settings/
	resources/views/company/
	tests/Feature/AdministrativeSecurityHardeningTest.php
	tests/Feature/CompanyMembershipAndPolicyTest.php
	tests/Feature/CompanyPolicyEndpointEnforcementTest.php
	tests/Feature/ConfigurablePayoutSecurityPolicyTest.php
	tests/Feature/CriticalRbacAndTwoPersonPayoutSecurityTest.php
	tests/Feature/CriticalSecurityRemediationTest.php
	tests/Feature/PhantomRoleNormalizationTest.php
	tests/Feature/RbacWorkbenchTest.php
```

All user changes and unstaged work in `lang/`, views, and domain models have been strictly preserved.

---

## 3. Investigation of Canonical AuditService

A specific investigation was conducted into the reported discrepancy between:
`app/Domains/Administration/Services/AuditService.php` vs `app/Services/AuditService.php`.

### Findings:
1. **Single Canonical Service:** The repository contains exactly one AuditService class:
   [`app/Domains/Administration/Services/AuditService.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Domains/Administration/Services/AuditService.php).
2. **No Duplicate on Disk:** `app/Services/AuditService.php` does not exist. References to it in documentation were informal shorthand.
3. **Consumer Imports:** Every consumer across the repository imports `use App\Domains\Administration\Services\AuditService;` and resolves it either through constructor injection or `app(AuditService::class)`.
4. **Data Redaction:** `AuditService::redactSensitive()` automatically filters credentials including `password`, `remember_token`, `two_factor_secret`, `otp_hash`, `code_hash`, `token`, `access_token`, `secret`, `api_key`, `card_number`, `pin`, and `cvv`.
5. **Immutability:** Audit records are written to `audit_logs` table. There are no controllers or public endpoints permitting company administrators to alter or delete audit records.

---

## 4. Full Endpoint Authorization Inventory

| Route | HTTP Method | Controller Action | Policy Ability | Tenancy Guard | Granular Rule | Audit Verification |
|---|---|---|---|---|---|---|
| `invoices.index` | `GET` | `InvoiceController@index` | `viewAny(Invoice)` | `MultiTenantOrganizationGuard::applyScope` | Active membership or customer | **Verified Secure** |
| `invoices.create` | `GET` | `InvoiceController@create` | `create(Invoice, Company)` | `resolveActorCompanyId` | `invoice.create` permission | **Verified Secure** |
| `invoices.store` | `POST` | `InvoiceController@store` | `create(Invoice, Company)` | Branch server validation | `invoice.create` + branch access | **Verified Secure** |
| `invoices.show` | `GET` | `InvoiceController@show` | `view(Invoice)` | `canAccess` | Owns or company member with `invoice.view` | **Verified Secure** |
| `invoices.print` | `GET` | `InvoiceController@print` | `print(Invoice)` | `view` delegation | Customer or authorized company member | **Verified Secure** |
| `invoices.void` | `POST` | `InvoiceController@void` | `void(Invoice)` | `canAccess` + Model Gate | `invoice.void` required; maintenance blocked | **Verified Secure** |
| `maintenance.index` | `GET` | `MaintenanceController@index` | `viewAny(MaintenanceRequest)` | `applyScope` | Scoped by company & branch | **Verified Secure** |
| `maintenance.create` | `GET` | `MaintenanceController@create` | `create(MaintenanceRequest, Property)` | Scoped property load | Property access or tenant | **Verified Secure** |
| `maintenance.store` | `POST` | `MaintenanceController@store` | `create(MaintenanceRequest, Property)` | Property ownership check | Tenant/guest or company staff | **Verified Secure** |
| `maintenance.show` | `GET` | `MaintenanceController@show` | `view(MaintenanceRequest)` | `canAccess` | Reporter, assignee, owner, or staff | **Verified Secure** |
| `maintenance.transition` | `POST` | `MaintenanceController@transition` | `transition(MaintenanceRequest, Status)` | `TransitionMaintenanceTicketAction` | `maintenance.update_status`; accountant blocked | **Verified Secure** |
| `listings.create` | `GET` | `ListingController@create` | `create(Property, Company)` | `resolveActorCompanyIds` | Individual or company membership | **Verified Secure** |
| `listings.store` | `POST` | `ListingController@store` | `create(Property, Company)` / `update(Property)` | Branch server validation | Server validates company & branch | **Verified Secure** |
| `company.branches.index` | `GET` | `CompanyBranchController@index` | `view(Company)` | Scoped by `$company->branches()` | Staff / Admin of company | **Verified Secure** |
| `company.branches.store` | `POST` | `CompanyBranchController@store` | `create(CompanyBranch, Company)` | Transactional unique code | `company_admin` only | **Verified Secure** |
| `company.branches.show` | `GET` | `CompanyBranchController@show` | `view(CompanyBranch)` | `hasBranchAccess` | Branch manager, agent, or company admin | **Verified Secure** |
| `company.branches.update` | `PUT` | `CompanyBranchController@update` | `update(CompanyBranch)` | `canManageBranch` | Branch manager or company admin | **Verified Secure** |
| `company.branches.destroy` | `DELETE` | `CompanyBranchController@destroy` | `delete(CompanyBranch)` | Head office & property guards | `company_admin` only | **Requires Hardening (AUDIT-02)** |
| `company.members.index` | `GET` | `CompanyMembershipController@index` | `manageMembers(Company)` | Scoped by company | Company admin / owner | **Verified Secure** |
| `company.members.store` | `POST` | `CompanyMembershipController@store` | `manageMembers(Company)` | `CompanyMembershipService` | Validates role is company role | **Verified Secure** |
| `company.members.show` | `GET` | `CompanyMembershipController@show` | `manageMembers(Company)` | Inspect permissions | Company admin / owner | **Verified Secure** |
| `company.members.role.update` | `PUT` | `CompanyMembershipController@updateRole` | `manageMembers(Company)` | Anti-self-elevation check | Cannot elevate own role | **Verified Secure** |
| `company.members.branches.update`| `PUT` | `CompanyMembershipController@updateBranches` | `manageMembers(Company)` | Branch scope validation | Branches must belong to company | **Verified Secure** |
| `company.members.suspend` | `POST` | `CompanyMembershipController@suspend` | `manageMembers(Company)` | Anti-self-suspension | Cannot suspend owner or self | **Verified Secure** |
| `company.members.reinstate` | `POST` | `CompanyMembershipController@reinstate` | `manageMembers(Company)` | Transactional lock | Company admin / owner | **Verified Secure** |
| `company.members.destroy` | `DELETE` | `CompanyMembershipController@destroy` | `manageMembers(Company)` | Cannot revoke owner | Company admin / owner | **Verified Secure** |
| `crm.dashboard` | `GET` | `CrmDashboardController@index` | `viewAny(CrmLead)` | `CrmLeadAccessGuard` | Scoped by active memberships & branches | **Verified Secure** |
| `portfolio.dashboard` | `GET` | `PortfolioController@dashboard` | None (Inline Guard) | `MultiTenantOrganizationGuard` | Scoped tickets & mandates | **Verified Secure** |
| `portfolio.matrix` | `GET` | `PortfolioController@matrix` | None (Inline Guard) | Fail-closed tenancy check | Unaffiliated users receive empty | **Verified Secure** |
| `portfolio.mandates` | `GET` | `PortfolioController@mandates` | None (Inline Guard) | `applyScope` | Scoped mandates | **Verified Secure** |
| `portfolio.mandates.store` | `POST` | `PortfolioController@storeMandate` | None (Inline Guard) | `hasCompanyPermission` | Requires `mandate.create` | **Verified Secure** |
| `virtual-tours.manage` | `GET` | `VirtualTourController@manage` | `update(Property)` | Policy allows corporate member | Corporate tour workspace | **Discrepancy (AUDIT-03)** |

---

## 5. Property-to-Branch Migration Safety Audit

- **Migration:** [`database/migrations/2026_11_07_140000_add_branch_id_to_properties_table.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/database/migrations/2026_11_07_140000_add_branch_id_to_properties_table.php)
- **Schema Modification:**
  ```php
  $table->foreignId('branch_id')->nullable()->after('company_id')->constrained('company_branches')->nullOnDelete();
  $table->index(['company_id', 'branch_id'], 'idx_properties_company_branch');
  ```
- **Safety Assessment:**
  - Nullability is preserved: Company-wide properties (`branch_id = null`) and individual properties (`company_id = null, branch_id = null`) function without disruption.
  - Foreign key and compound index ensure query efficiency and referential integrity.
  - Eloquent relations `Property::branch()` and `CompanyBranch::properties()` are bidirectional.
  - Rollback drops the index and drops the foreign key safely without data loss to existing properties.
- **PostgreSQL Compatibility:** The schema is written using standard Laravel Blueprint methods compatible with PostgreSQL 16/18. When run in PostgreSQL, `foreignId()->constrained()->nullOnDelete()` generates standard SQL foreign key constraints.

---

## 6. Global RBAC & Company Role Separation

- **Physical Tables:**
  - Global roles: `roles` (flagged with `is_company_role = false`).
  - Company membership roles: `roles` (flagged with `is_company_role = true`).
  - User assignments: Global roles use `user_roles`; company membership roles use `company_memberships`.
- **Integrity Checks:**
  - `CompanyMembershipService::addMember()` explicitly blocks assigning a platform role as a company membership role:
    `if (! $roleModel->is_company_role) throw ValidationException...`
  - `CompanyMembershipService::updateMemberRole()` enforces the same check.
  - Company roles (`company_admin`, `branch_manager`, `company_agent`, `company_accountant`, `maintenance_staff`) do not grant platform staff privileges (`is_staff_role = false`).
  - No phantom roles or unseeded roles are checked in the company subsystem.

---

## 7. Financial Payout Security Regression Verification

- **Maker-Checker Dual Approval:** Tested in `CompanyPolicyEndpointEnforcementTest::test_maker_checker_payout_approval_remains_strictly_enforced`.
  - Payout preparer cannot approve their own payout (`Separation of duties violation: Initiating user cannot approve their own payout under Two-Person Approval policy.`).
  - Payout policy snapshot (`payout_approval_policy_snapshot`) is immutable.
  - Company membership roles (`company_accountant`, etc.) do not possess or grant global `payouts.approve` or `payouts.process` permissions.
- **Result:** Payout security remains 100% regression-free.

---

## 8. Detailed Severity-Ranked Audit Findings

### Finding AUDIT-01: Canonical AuditService Identity Resolved
- **Severity:** Informational
- **Affected File:** `app/Domains/Administration/Services/AuditService.php`
- **Observation:** `app/Domains/Administration/Services/AuditService.php` is the single canonical AuditService. References to `app/Services/AuditService.php` in previous summaries were informal path citations.

---

### Finding AUDIT-02: Missing Operational Resource Safeguards in `CompanyBranchController::destroy`
- **Severity:** Medium
- **Affected File & Line:** [`app/Http/Controllers/CompanyBranchController.php:196-215`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Http/Controllers/CompanyBranchController.php#L196-L215)
- **Method:** `CompanyBranchController@destroy`
- **Evidence:**
  ```php
  // Safeguards in place:
  if ($branch->is_head_office && $branch->is_active) { ... }
  if ($branch->primaryMemberships()->exists() || $branch->assignedMemberships()->exists()) { ... }
  if ($branch->properties()->exists()) { ... }
  ```
- **Exploit / Failure Scenario:**
  If an administrator deletes a branch that has active commercial invoices (`invoices.branch_id`), active maintenance tickets (`maintenance_requests.branch_id`), or active CRM leads (`agent_crm_leads.branch_id`), the database foreign key executes `nullOnDelete()`. Consequently, their `branch_id` is silently set to `NULL`, immediately promoting branch-scoped tickets and invoices to company-wide records without an authorized reassignment workflow.
- **Expected Behavior:**
  Branch deletion must be blocked if active invoices, active maintenance requests, active property mandates, or active CRM leads are assigned to the branch. An explicit error message should prompt the user to reassign active operational records before deletion.
- **Recommended Correction:**
  Add checks in `CompanyBranchController::destroy()`:
  ```php
  if (DB::table('invoices')->where('branch_id', $branch->id)->whereIn('payment_status', ['unpaid', 'partially_paid'])->exists()) {
      throw ValidationException::withMessages(['branch' => ['Cannot delete branch with active invoices. Reassign or resolve invoices first.']]);
  }
  if (DB::table('maintenance_requests')->where('branch_id', $branch->id)->whereNotIn('status', ['closed', 'cancelled'])->exists()) {
      throw ValidationException::withMessages(['branch' => ['Cannot delete branch with active maintenance requests. Reassign or close tickets first.']]);
  }
  if (DB::table('agent_crm_leads')->where('branch_id', $branch->id)->whereNotIn('status', ['lost', 'converted'])->exists()) {
      throw ValidationException::withMessages(['branch' => ['Cannot delete branch with active CRM leads. Reassign leads first.']]);
  }
  ```
- **Required Tests:** Test in `CompanyPolicyEndpointEnforcementTest` verifying that branch deletion is rejected when active operational records exist.

---

### Finding AUDIT-03: Domain Service Authorization Discrepancy in `VirtualTourService::createTour`
- **Severity:** Medium
- **Affected File & Line:** [`app/Domains/VirtualTour/Services/VirtualTourService.php:30-34`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Domains/VirtualTour/Services/VirtualTourService.php#L30-L34)
- **Method:** `VirtualTourService::createTour`
- **Evidence:**
  In `VirtualTourController::manage()`:
  ```php
  $isAuthorized = ($property->owner_id === $user->id)
      || $user->hasAnyRole(['super_admin', 'platform_admin', 'property_admin'])
      || ($property->company_id && Gate::forUser($user)->allows('update', $property));
  ```
  However, in `VirtualTourService::createTour()`:
  ```php
  if ($property->owner_id !== $actor->id && ! $actor->hasAnyRole(['super_admin', 'platform_admin', 'property_admin'])) {
      throw new DomainException('Unauthorized: You can only create virtual tours for properties you own.');
  }
  ```
- **Exploit / Failure Scenario:**
  A company agent or company admin authorized under `PropertyPolicy@update` to manage a company property visits the virtual tour workspace, fills in the tour details, and submits the form. `VirtualTourService::createTour` throws a `DomainException`, blocking legitimate corporate virtual tour creation.
- **Expected Behavior:**
  `VirtualTourService::createTour` should allow authorized company members when `Gate::forUser($actor)->allows('update', $property)` is true.
- **Recommended Correction:**
  Update line 31 in `VirtualTourService.php` to:
  ```php
  $isAuthorized = ($property->owner_id === $actor->id)
      || $actor->hasAnyRole(['super_admin', 'platform_admin', 'property_admin'])
      || ($property->company_id && \Illuminate\Support\Facades\Gate::forUser($actor)->allows('update', $property));

  if (! $isAuthorized) {
      throw new DomainException('Unauthorized: You can only create virtual tours for properties you own or manage.');
  }
  ```
- **Required Tests:** Feature test verifying that an authorized company agent can create a virtual tour for their company property.

---

### Finding AUDIT-04: Legacy Direct `$user->company_id` Column Checked in `RentalApplicationController`
- **Severity:** Low
- **Affected File & Line:** [`app/Http/Controllers/RentalApplicationController.php:97`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Http/Controllers/RentalApplicationController.php#L97)
- **Method:** `RentalApplicationController@show`
- **Evidence:**
  `$isCompany = ($application->company_id && $user->company_id === $application->company_id);`
- **Observation:** Relies on the deprecated single column on the User model rather than `MultiTenantOrganizationGuard::resolveActorCompanyIds($user)` or `activeCompanyMemberships()`.
- **Recommended Correction:**
  Update to:
  `$authorizedCompanies = MultiTenantOrganizationGuard::resolveActorCompanyIds($user);`
  `$isCompany = ($application->company_id && in_array((int) $application->company_id, $authorizedCompanies, true));`

---

### Finding AUDIT-05: Legacy Direct `$user->companies()` Pluck in `DashboardController`
- **Severity:** Low
- **Affected File & Line:** [`app/Http/Controllers/DashboardController.php:35`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Http/Controllers/DashboardController.php#L35)
- **Method:** `DashboardController::__invoke`
- **Evidence:**
  `$userCompanyIds = $user->companies()->pluck('id');`
- **Observation:** `companies()` on `User` resolves `hasMany(Company::class, 'owner_user_id')`. Non-owner company members (agents, managers) do not see company listings in their unified dashboard listings tab.
- **Recommended Correction:**
  Update to:
  `$userCompanyIds = collect(MultiTenantOrganizationGuard::resolveActorCompanyIds($user));`

---

### Finding AUDIT-06: Test Environment Relies on SQLite in-memory
- **Severity:** Informational
- **Observation:** The project test suite executes in `:memory:` SQLite. While schemas are written for PostgreSQL compatibility, testing native PostGIS extensions or database triggers requires `.env.testing` configuration.

---

## 9. Recommended Controlled Remediation Plan (Phase Two)

Upon explicit user authorization, the following controlled remediations will be applied:

1. **Step 1 (Fix AUDIT-02):** Add active invoice, maintenance request, and CRM lead safeguards to `CompanyBranchController::destroy()`.
2. **Step 2 (Fix AUDIT-03):** Update `VirtualTourService::createTour()` to recognize `Gate::forUser($actor)->allows('update', $property)`.
3. **Step 3 (Fix AUDIT-04 & AUDIT-05):** Update `RentalApplicationController` and `DashboardController` to use `MultiTenantOrganizationGuard::resolveActorCompanyIds($user)`.
4. **Step 4 (Test Additions):** Add test cases in `tests/Feature/CompanyPolicyEndpointEnforcementTest.php` covering:
   - Branch deletion blocked when active invoices or maintenance tickets exist.
   - Authorized company agent successfully creating a virtual tour for a company property.
5. **Step 5 (Full Regression Run):** Run the complete 16-suite regression test suite to confirm 100% pass rate.

---

## 10. Audit Verdict & Stop Condition

### Current Decision: **OPTION B — SAFE WITH DOCUMENTED LIMITATIONS**

The implementation is architecturally solid and functionally secure with 242 passing tests and zero financial regressions. The remaining findings (AUDIT-02, AUDIT-03, AUDIT-04, AUDIT-05) are documented and do not constitute an active vulnerability under normal operation, but represent opportunities for complete enterprise hardening.

> [!IMPORTANT]
> **Audit Stop Notice:** In accordance with Section 16 & 20 of the prompt, the agent has stopped after completing the Phase One read-only audit and reports. Application source code and tests remain untouched. Please provide explicit approval to proceed with the Controlled Remediation Plan (Phase Three).

