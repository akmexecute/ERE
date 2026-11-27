<?php

declare(strict_types=1);

namespace App\Domains\Company\Services;

use App\Domains\Company\Models\Company;
use App\Domains\Company\Models\CompanyBranch;
use App\Domains\Company\Models\CompanyMembership;
use App\Domains\Portfolio\Services\MultiTenantOrganizationGuard;
use App\Domains\User\Models\User;
use Illuminate\Support\Facades\DB;

final class CompanyBranchAccessGuard
{
    /**
     * Determine whether the user has administrative authority over the company.
     */
    public function canManageCompany(User $user, Company $company): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin') || $user->hasRole('platform_admin')) {
            return true;
        }

        if ((int) $company->owner_user_id === (int) $user->id) {
            return true;
        }

        // Active company_admin membership
        return DB::table('company_memberships')
            ->join('roles', 'roles.id', '=', 'company_memberships.role_id')
            ->where('company_memberships.company_id', $company->id)
            ->where('company_memberships.user_id', $user->id)
            ->where('company_memberships.status', 'active')
            ->where('roles.slug', 'company_admin')
            ->exists();
    }

    /**
     * Determine whether the user can manage this specific branch.
     */
    public function canManageBranch(User $user, CompanyBranch $branch): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin') || $user->hasRole('platform_admin')) {
            return true;
        }

        /** @var Company|null $company */
        $company = $branch->company ?? Company::query()->find($branch->company_id);
        if ($company && $this->canManageCompany($user, $company)) {
            return true;
        }

        if ((int) $branch->manager_user_id === (int) $user->id) {
            return true;
        }

        // Active branch_manager membership with branch assignment
        $membership = CompanyMembership::query()
            ->where('company_id', $branch->company_id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        if ($membership && $membership->hasRole(['company_admin', 'branch_manager'])) {
            return $membership->hasBranchAccess($branch->id);
        }

        return false;
    }

    /**
     * Determine whether the user can view branch-level records.
     */
    public function canViewBranch(User $user, CompanyBranch $branch): bool
    {
        if ($this->canManageBranch($user, $branch)) {
            return true;
        }

        // Agents assigned to this branch
        $agentProfile = $user->agentProfile;
        if ($agentProfile && (int) $agentProfile->branch_id === (int) $branch->id) {
            return true;
        }

        // Company member with branch access
        $membership = CompanyMembership::query()
            ->where('company_id', $branch->company_id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        if ($membership) {
            return $membership->hasBranchAccess($branch->id);
        }

        return false;
    }

    /**
     * Ensure the user does not attempt cross-company access.
     */
    public function validateCompanyScope(User $user, int $targetCompanyId): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin') || $user->hasRole('platform_admin')) {
            return true;
        }

        $authorizedCompanyIds = MultiTenantOrganizationGuard::resolveActorCompanyIds($user);

        return in_array($targetCompanyId, $authorizedCompanyIds, true);
    }
}
