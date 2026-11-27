<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domains\Company\Models\Company;
use App\Domains\Company\Models\CompanyMembership;
use App\Domains\User\Models\User;

final class CompanyPolicy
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

    public function view(User $user, Company $company): bool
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

        return CompanyMembership::query()
            ->where('company_id', $company->id)
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->exists();
    }

    public function create(User $user): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        return true;
    }

    public function update(User $user, Company $company): bool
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

    public function delete(User $user, Company $company): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin')) {
            return true;
        }

        return (int) $company->owner_user_id === (int) $user->id;
    }

    public function manageMembers(User $user, Company $company): bool
    {
        return $this->update($user, $company);
    }

    public function manageBranches(User $user, Company $company): bool
    {
        return $this->update($user, $company);
    }
}
