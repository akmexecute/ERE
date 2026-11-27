<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domains\Company\Models\Company;
use App\Domains\Company\Models\CompanyBranch;
use App\Domains\Company\Models\CompanyMembership;
use App\Domains\User\Models\User;

final class CompanyBranchPolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        return $user->hasRole('super_admin')
            || $user->hasRole('platform_admin')
            || $user->isStaff()
            || $user->ownedCompanies()->exists()
            || $user->activeCompanyMemberships()->exists();
    }

    public function view(User $user, CompanyBranch $branch): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin') || $user->hasRole('platform_admin')) {
            return true;
        }

        /** @var Company|null $company */
        $company = $branch->company ?? Company::query()->find($branch->company_id);
        if ($company && (int) $company->owner_user_id === (int) $user->id) {
            return true;
        }

        if ((int) $branch->manager_user_id === (int) $user->id) {
            return true;
        }

        $membership = CompanyMembership::query()
            ->where('company_id', $branch->company_id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        return $membership !== null && $membership->hasBranchAccess($branch->id);
    }

    public function create(User $user, Company $company): bool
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

        $membership = CompanyMembership::query()
            ->where('company_id', $company->id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        return $membership !== null && $membership->hasRole('company_admin');
    }

    public function update(User $user, CompanyBranch $branch): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin') || $user->hasRole('platform_admin')) {
            return true;
        }

        /** @var Company|null $company */
        $company = $branch->company ?? Company::query()->find($branch->company_id);
        if ($company && (int) $company->owner_user_id === (int) $user->id) {
            return true;
        }

        if ((int) $branch->manager_user_id === (int) $user->id) {
            return true;
        }

        $membership = CompanyMembership::query()
            ->where('company_id', $branch->company_id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        if (! $membership) {
            return false;
        }

        if ($membership->hasRole('company_admin')) {
            return true;
        }

        return $membership->hasRole('branch_manager') && $membership->hasBranchAccess($branch->id);
    }

    public function delete(User $user, CompanyBranch $branch): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        /** @var Company|null $company */
        $company = $branch->company ?? Company::query()->find($branch->company_id);

        if ($company && (int) $company->owner_user_id === (int) $user->id) {
            return true;
        }

        $membership = CompanyMembership::query()
            ->where('company_id', $branch->company_id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->first();

        return $membership !== null && $membership->hasRole('company_admin');
    }
}
