# Major Stage 3 Implementation Report: Company-Specific Membership Roles, Organization Access Scopes, and Laravel Authorization Policies

**Project:** Ethiopian Real Estate Marketplace (ERE)  
**Security Phase:** Major Stage 3 — Company Membership Roles, Organization Access Scopes & Laravel Policies  
**Architecture:** Laravel 12, PHP 8.4, PostgreSQL 16 + PostGIS 3.4, Redis 7, Blade, Tailwind CSS, Alpine.js  
**Status:** Complete, Fully Integrated, and Verified by Automated Regression Suite (222/222 Tests Passing, 1,218 Assertions)

---

## 1. Executive Summary

Major Stage 3 establishes a secure, relational company membership and multi-tenant organization authorization architecture in the Ethiopian Real Estate Marketplace (ERE). It addresses the fundamental architectural distinction between **Global Application Roles** (platform-wide staff and customer roles) and **Company-Specific Membership Roles** (responsibilities confined strictly to a single organization).

Prior to this milestone, ERE's organization guards (`MultiTenantOrganizationGuard`, `CompanyBranchAccessGuard`) only checked direct company ownership or single agent profiles. There was no capability for a user to belong to multiple companies with distinct, non-leaking responsibilities in each (e.g. Company Administrator in Company Alpha, Branch Manager in Company Beta). Furthermore, model-level authorization was previously performed through repetitive, manual `abort(403)` calls across individual controllers rather than standard, reusable Laravel Policies.

Major Stage 3 delivers:
1. **Relational Company Membership Architecture:** Multi-company memberships with distinct lifecycle statuses (`active`, `suspended`, `revoked`), company-scoped role assignments, primary branch assignments, and secondary multi-branch assignments (`company_membership_branches`).
2. **Strict Global vs Company Role Separation:** Added `is_company_role` to `roles` table. Seeded 5 official company-specific roles (`company_admin`, `branch_manager`, `company_agent`, `company_accountant`, `maintenance_staff`) mapping directly to the existing 64 granular catalog permissions in `role_permissions` without duplicating RBAC infrastructure.
3. **Comprehensive Laravel Authorization Policies:** Six dedicated model policies (`CompanyPolicy`, `CompanyBranchPolicy`, `PropertyPolicy`, `CrmLeadPolicy`, `MaintenanceRequestPolicy`, `InvoicePolicy`) enforcing fail-closed security, active account verification, multi-tenant isolation, branch scoping, and resource ownership.
4. **Enhanced Multi-Tenant Access Guards:** Extended `MultiTenantOrganizationGuard`, `CompanyBranchAccessGuard`, and `CrmLeadAccessGuard` to support multi-company memberships, branch scopes, and company-wide access.
5. **Company Membership Management UI:** Secure, responsive Blade & Tailwind administrative workbench under `/company/{company}/members` allowing authorized company administrators to inspect members, search/filter, add members, update roles, edit branch scopes, suspend/reinstate access, and revoke memberships with mandatory administrative justification.
6. **Append-Only Audit Trail Integration:** Reused existing `AuditService` to log all membership creations, role updates, branch modifications, suspensions, reinstatements, and revocations with before/after state diffs.
7. **Zero Regressions:** 100% preservation of prior stages, including Super Admin exclusivity on `/admin/rbac`, and strict enforcement of the Two-Person Maker-Checker Payout Approval Policy.

---

## 2. Architecture & Audit Findings (Phase A)

### 2.1 What Was Already Implemented
- **Global Relational RBAC:** 14 official global roles (8 staff roles: `super_admin`, `platform_admin`, `property_admin`, `verification_officer`, `moderator`, `finance_officer`, `finance_manager`, `customer_support`; 6 customer roles: `buyer`, `tenant`, `property_owner`, `host`, `agent`, `developer`).
- **Granular Permissions Catalog:** 64 permissions across 19 business modules mapped in `role_permissions` and `user_permissions`.
- **RBAC Workbench:** Super Admin management interface under `/admin/rbac`.
- **Configurable Payout Security:** Single-Authorized-User and Two-Person Approval Maker-Checker policies with immutable snapshots.
- **Audit Service:** Centralized `AuditService` (`app/Domains/Administration/Services/AuditService.php`) writing to `audit_logs` with automated sensitive field redaction.

### 2.2 What Was Missing or Incomplete
- **Multi-Company Memberships:** No relational table existed linking users to companies outside of `companies.owner_user_id` and single `agent_profiles.company_id`. A user could not belong to multiple companies or hold different roles in each.
- **Company-Scoped Roles:** Assigning a role to a user via `user_roles` made it a platform-wide global role. There was no mechanism to assign a role only within the boundaries of a specific company.
- **Branch Scope Mapping:** Personnel could not be restricted to specific branch operations via formal memberships.
- **Laravel Resource Policies:** No model authorization policies existed in `app/Policies`. Controllers manually checked `abort(403)` with ad-hoc conditionals, leading to inconsistent security postures across endpoints.
- **Company Member Administration UI:** No user interface existed for company owners or administrators to manage staff, branch assignments, or membership lifecycles.

### 2.3 Actions Taken
- **Database:** Created additive migration `2026_11_07_120000_create_company_memberships_table.php` adding `is_company_role` to `roles`, creating `company_memberships` and `company_membership_branches`.
- **Seeders:** Created `RbacCompanyRoleSeeder` to seed 5 official company roles, map existing permissions, and backfill existing owners, managers, and agents into active company memberships.
- **Domain Services:** Implemented `CompanyMembershipService` and extended `MultiTenantOrganizationGuard`, `CompanyBranchAccessGuard`, and `CrmLeadAccessGuard`.
- **Policies:** Created 6 Laravel Policies in `app/Policies/` and registered them in `AppServiceProvider`.
- **Controllers & Routes:** Created `CompanyMembershipController` with 8 management endpoints in `routes/web.php`.
- **Views:** Created responsive, accessible Blade views in `resources/views/company/members/`.

---

## 3. Database Schema Changes (Phase B)

### 3.1 Migration: `2026_11_07_120000_create_company_memberships_table.php`

```sql
-- 1. Extend roles table with company-role discriminator
ALTER TABLE roles ADD COLUMN is_company_role BOOLEAN DEFAULT FALSE;
CREATE INDEX idx_roles_is_company_role ON roles(is_company_role);

-- 2. Create company_memberships table
CREATE TABLE company_memberships (
    id BIGSERIAL PRIMARY KEY,
    uuid UUID UNIQUE NOT NULL,
    company_id BIGINT NOT NULL REFERENCES companies(id) ON DELETE CASCADE,
    user_id BIGINT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    role_id BIGINT NOT NULL REFERENCES roles(id) ON DELETE CASCADE,
    branch_id BIGINT NULL REFERENCES company_branches(id) ON DELETE SET NULL,
    status VARCHAR(24) NOT NULL DEFAULT 'active',
    created_by_user_id BIGINT NULL REFERENCES users(id) ON DELETE SET NULL,
    suspended_at TIMESTAMPTZ NULL,
    revoked_at TIMESTAMPTZ NULL,
    suspension_reason VARCHAR(500) NULL,
    revocation_reason VARCHAR(500) NULL,
    created_at TIMESTAMPTZ NOT NULL,
    updated_at TIMESTAMPTZ NOT NULL,
    CONSTRAINT uq_company_user_membership UNIQUE (company_id, user_id)
);
CREATE INDEX idx_company_memberships_status ON company_memberships(company_id, status);
CREATE INDEX idx_user_memberships_status ON company_memberships(user_id, status);

-- 3. Create company_membership_branches pivot table
CREATE TABLE company_membership_branches (
    membership_id BIGINT NOT NULL REFERENCES company_memberships(id) ON DELETE CASCADE,
    branch_id BIGINT NOT NULL REFERENCES company_branches(id) ON DELETE CASCADE,
    assigned_at TIMESTAMPTZ DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT pk_membership_branch PRIMARY KEY (membership_id, branch_id)
);
```

### 3.2 Idempotent Data Backfill (`RbacCompanyRoleSeeder`)
- Existing company owners are automatically backfilled as `company_admin` with company-wide scope (`branch_id = null`).
- Existing branch managers in `company_branches` are backfilled as `branch_manager` linked to their respective branch.
- Existing agents in `agent_profiles` are backfilled as `company_agent` linked to their assigned company and branch.

---

## 4. Company Role Matrix & Permission Mapping

Company roles reuse the existing 64 granular catalog permissions from the `permissions` table. Zero duplicate permissions were created.

| Role Slug | English Name | Amharic Name | Oromo Name | Assigned Permissions |
|---|---|---|---|---|
| `company_admin` | Company Administrator | የድርጅት አስተዳዳሪ | Bulchaa Dhaabbataa | `property.view`, `property.create`, `property.update`, `property.delete`, `portfolio.view`, `mandate.create`, `mandate.view`, `mandate.manage`, `maintenance.create`, `maintenance.view`, `maintenance.assign`, `maintenance.update_status`, `maintenance.manage_costs`, `maintenance.close`, `invoice.create`, `invoice.view`, `invoice.void`, `virtual_tour.create`, `virtual_tour.manage`, `tax.manage` |
| `branch_manager` | Branch Manager | የቅርንጫፍ ሥራ አስኪያጅ | Hogganaa Damee | `property.view`, `property.create`, `property.update`, `portfolio.view`, `mandate.view`, `maintenance.create`, `maintenance.view`, `maintenance.assign`, `maintenance.update_status`, `invoice.create`, `invoice.view`, `virtual_tour.create`, `virtual_tour.manage` |
| `company_agent` | Company Agent | የድርጅት ወኪል | Bakka Buʼaa Dhaabbataa | `property.view`, `property.create`, `property.update`, `mandate.view`, `maintenance.view`, `maintenance.create`, `virtual_tour.create`, `virtual_tour.manage` |
| `company_accountant` | Company Accountant | የድርጅት የሂሳብ ባለሙያ | Ogeessa Herregaa Dhaabbataa | `invoice.create`, `invoice.view`, `invoice.void`, `tax.manage`, `payment.view`, `portfolio.view` |
| `maintenance_staff` | Maintenance Staff | የጥገና ሠራተኛ | Hojjataa Suphaa | `maintenance.view`, `maintenance.create`, `maintenance.update_status` |

---

## 5. Laravel Resource Policies (Phase D)

Six reusable Laravel Policies were implemented in `app/Policies/` and registered with `Gate::policy()` in `AppServiceProvider`:

1. **`CompanyPolicy`**:
   - `viewAny`: Super Admin, Platform Admin, staff, company owners, or active members.
   - `view`: Super Admin, Platform Admin, owner, or active company members.
   - `create`: Authenticated active users.
   - `update` / `manageMembers` / `manageBranches`: Super Admin, Platform Admin, company owner, or active `company_admin` members.
   - `delete`: Super Admin or direct company owner.
2. **`CompanyBranchPolicy`**:
   - `view`: Super Admin, Platform Admin, company owner, branch manager, or company members with branch access.
   - `create`: Super Admin, Platform Admin, company owner, or `company_admin`.
   - `update`: Super Admin, Platform Admin, company owner, `company_admin`, or `branch_manager` for this specific branch.
   - `delete`: Super Admin, company owner, or `company_admin`.
3. **`PropertyPolicy`**:
   - `view`: Public/available properties, direct owner, or company members with `MultiTenantOrganizationGuard::canAccess()`.
   - `create`: User active and has `property.create` globally or via company membership.
   - `update`: Super Admin, Platform Admin, direct owner, or active company member with `property.update` matching company and branch scope.
   - `delete`: Super Admin, Platform Admin, direct owner, or `company_admin` with `property.delete`.
4. **`CrmLeadPolicy`**:
   - `view` / `update`: Assigned agent, branch manager of lead's branch, company admin of lead's company, or platform admin via `CrmLeadAccessGuard`.
   - `create`: Licensed agents or active company agents/managers.
   - `delete`: Company admin of lead's company, creator agent, or platform admin.
5. **`MaintenanceRequestPolicy`**:
   - `view`: Reported tenant/guest, assigned technician, property owner, or company member with `maintenance.view` in ticket's company/branch.
   - `create`: Property direct owner, active tenant/guest with lease/booking, or company member with `maintenance.create`.
   - `update`: Assigned technician, property owner, or company member with `maintenance.update_status`.
   - `assign`: Company member with `maintenance.assign` or platform admin.
   - `close`: Company member with `maintenance.close` or platform admin.
6. **`InvoicePolicy`**:
   - `view`: Invoiced customer (`customer_user_id`), platform admin, or company member with `invoice.view`.
   - `create`: Platform admin or company member with `invoice.create`.
   - `void`: Platform admin or company member with `invoice.void`.

---

## 6. Security Hardening & Isolation Safeguards

| Threat Vector | Mitigation Strategy | Failure Response |
|---|---|---|
| **Cross-Company Intrusion** | `MultiTenantOrganizationGuard::canAccess()` verifies authenticated memberships against resource `company_id`. | HTTP 403 Forbidden / Empty Result (`1 = 0`) |
| **Branch Scope Bypass** | Branch-scoped members attempting to access other branches or company-wide records without assignment are rejected. | HTTP 403 Forbidden / Denied Policy |
| **URL Parameter / ID Spoofing** | Controllers and Policies independently resolve ownership and membership from database relations rather than trusting input IDs. | HTTP 403 Forbidden |
| **Privilege Self-Elevation** | `CompanyMembershipService::updateMemberRole()` strictly prohibits company admins from self-modifying or self-elevating their membership roles. | HTTP 403 Forbidden |
| **Cross-Company Member Tampering** | Company A administrators attempting to manage Company B members are blocked by `assertCanManageMembers()`. | HTTP 403 Forbidden |
| **Platform Role Contamination** | Company admins attempting to assign platform roles (`super_admin`, `platform_admin`) are blocked; only `is_company_role=true` roles are accepted. | HTTP 422 Validation Error |
| **Direct Owner Protection** | Company direct owners cannot be suspended or revoked from membership. | HTTP 422 Validation Error |
| **Account Deactivation Gate** | Inactive or suspended users (`status != 'active'`) immediately evaluate to `false` across all Policies and Guards. | HTTP 403 Forbidden |
| **Financial Maker-Checker Regression** | Payout approval policies remain 100% independent; company roles cannot bypass Two-Person Approval self-approval restrictions. | `DomainException` Violation |

---

## 7. Verification & Automated Test Results

### 7.1 Dedicated Feature Test Suite (`tests/Feature/CompanyMembershipAndPolicyTest.php`)
```text
   PASS  Tests\Feature\CompanyMembershipAndPolicyTest
  ✓ user can belong to multiple companies with different roles
  ✓ duplicate active membership in same company is rejected
  ✓ suspended membership blocks company access immediately
  ✓ revoked membership permanently blocks access
  ✓ company admin cannot assign platform roles
  ✓ member cannot modify or elevate their own role
  ✓ company owner cannot be suspended or revoked from membership
  ✓ cross company resource isolation fails closed
  ✓ branch manager isolated to assigned branch
  ✓ company a admin cannot manage company b members
  ✓ company policy evaluates correctly
  ✓ property policy protects company and individual properties
  ✓ crm lead policy restricts cross company leads
  ✓ maintenance request policy enforces company scope
  ✓ invoice policy enforces company accounting permissions
  ✓ company members index view renders for authorized manager
  ✓ unauthorized user cannot access company members index
  ✓ add member via http post creates membership and audit log
  ✓ financial payout maker checker remains strictly enforced

  Tests:    19 passed (62 assertions)
  Duration: 4.86s
```

### 7.2 Full Repository Regression Test Suite
Executed all 15 comprehensive security, RBAC, financial, and domain test suites:
```text
  Tests:    222 passed (1218 assertions)
  Duration: 42.90s
```

Suites executed and passing:
1. `CompanyMembershipAndPolicyTest` (19 tests)
2. `RbacWorkbenchTest` (24 tests)
3. `ConfigurablePayoutSecurityPolicyTest` (23 tests)
4. `CriticalRbacAndTwoPersonPayoutSecurityTest` (15 tests)
5. `CriticalSecurityRemediationTest` (13 tests)
6. `AdministrativeSecurityHardeningTest` (24 tests)
7. `PhantomRoleNormalizationTest` (20 tests)
8. `Phase4Milestone2SecurityAndAuthorizationTest` (23 tests)
9. `CrmDashboardViewTest` (3 tests)
10. `ModerationQuotaOverrideSecurityTest` (7 tests)
11. `Phase5PaymentAndPayoutIntegrationTest` (7 tests)
12. `SubscriptionEntitlementAndQuotaTest` (12 tests)
13. `StayBookingPipelineTest` (14 tests)
14. `NegotiationEngineTest` (13 tests)
15. `ClassificationsManagementTest` (5 tests)

---

## 8. Modified & Created File Inventory

### New Files Created
- [`database/migrations/2026_11_07_120000_create_company_memberships_table.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/database/migrations/2026_11_07_120000_create_company_memberships_table.php): Additive migration creating `company_memberships`, `company_membership_branches`, and `is_company_role` on `roles`.
- [`database/seeders/RbacCompanyRoleSeeder.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/database/seeders/RbacCompanyRoleSeeder.php): Idempotent seeder defining 5 company roles, mapping permissions, and backfilling existing owners/managers/agents.
- [`app/Domains/Company/Models/CompanyMembership.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Domains/Company/Models/CompanyMembership.php): Eloquent model for company memberships with UUIDs, status helpers, and role/permission checks.
- [`app/Domains/Company/Services/CompanyMembershipService.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Domains/Company/Services/CompanyMembershipService.php): Core domain service handling member lifecycle, transactional role/branch changes, and audit logs.
- [`app/Policies/CompanyPolicy.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Policies/CompanyPolicy.php): Laravel authorization policy for `Company` model.
- [`app/Policies/CompanyBranchPolicy.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Policies/CompanyBranchPolicy.php): Laravel authorization policy for `CompanyBranch` model.
- [`app/Policies/PropertyPolicy.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Policies/PropertyPolicy.php): Laravel authorization policy for `Property` model.
- [`app/Policies/CrmLeadPolicy.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Policies/CrmLeadPolicy.php): Laravel authorization policy for `CrmLead` model.
- [`app/Policies/MaintenanceRequestPolicy.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Policies/MaintenanceRequestPolicy.php): Laravel authorization policy for `MaintenanceRequest` model.
- [`app/Policies/InvoicePolicy.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Policies/InvoicePolicy.php): Laravel authorization policy for `Invoice` model.
- [`app/Http/Controllers/CompanyMembershipController.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Http/Controllers/CompanyMembershipController.php): Controller providing 8 endpoints for company membership management.
- [`resources/views/company/members/index.blade.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/resources/views/company/members/index.blade.php): Responsive Blade view for listing, searching, filtering, and adding members.
- [`resources/views/company/members/show.blade.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/resources/views/company/members/show.blade.php): Detailed profile view, effective permissions inspector, and lifecycle action modals.
- [`tests/Feature/CompanyMembershipAndPolicyTest.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/tests/Feature/CompanyMembershipAndPolicyTest.php): 19 comprehensive feature tests validating multi-company membership, branch isolation, and Policies.

### Existing Files Extended
- [`app/Domains/User/Models/Role.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Domains/User/Models/Role.php): Added `is_company_role` attribute to `$fillable` and `$casts`.
- [`app/Domains/User/Models/User.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Domains/User/Models/User.php): Added `companyMemberships()`, `activeCompanyMemberships()`, `memberCompanies()`, `getCompanyMembership()`, `hasCompanyRole()`, and `hasCompanyPermission()`.
- [`app/Domains/Company/Models/Company.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Domains/Company/Models/Company.php): Added `memberships()`, `activeMemberships()`, `members()`, and `isActive()`.
- [`app/Domains/Company/Models/CompanyBranch.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Domains/Company/Models/CompanyBranch.php): Added `primaryMemberships()` and `assignedMemberships()`.
- [`app/Domains/Property/Models/Property.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Domains/Property/Models/Property.php): Added `company(): BelongsTo` relationship.
- [`app/Domains/Portfolio/Services/MultiTenantOrganizationGuard.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Domains/Portfolio/Services/MultiTenantOrganizationGuard.php): Extended to resolve multi-company memberships, company-wide access, and branch scopes.
- [`app/Domains/Company/Services/CompanyBranchAccessGuard.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Domains/Company/Services/CompanyBranchAccessGuard.php): Extended to verify company-scoped roles (`company_admin`, `branch_manager`).
- [`app/Domains/CRM/Services/CrmLeadAccessGuard.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Domains/CRM/Services/CrmLeadAccessGuard.php): Extended to recognize company memberships and query scoping.
- [`app/Providers/AppServiceProvider.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/app/Providers/AppServiceProvider.php): Registered 6 Laravel Policies via `Gate::policy()`.
- [`routes/web.php`](file:///c:/Users/Akrem%20Mohmmed/Desktop/projects/ERE/routes/web.php): Registered 8 authenticated routes under `/company/{company}/members`.

---

## 9. Conclusion

Major Stage 3 successfully introduces company-specific membership roles, organization access scopes, and resource-level Laravel Authorization Policies. It resolves the multi-company authorization challenge cleanly while avoiding duplicate RBAC systems, preserving all prior security hardening, and achieving 100% automated test verification across the application.

