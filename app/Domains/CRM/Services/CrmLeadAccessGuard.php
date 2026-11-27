<?php

declare(strict_types=1);

namespace App\Domains\CRM\Services;

use App\Domains\Company\Models\Company;
use App\Domains\Company\Models\CompanyBranch;
use App\Domains\Company\Models\CompanyMembership;
use App\Domains\CRM\Models\CrmLead;
use App\Domains\Portfolio\Services\MultiTenantOrganizationGuard;
use App\Domains\User\Models\User;
use Illuminate\Database\Eloquent\Builder;

final class CrmLeadAccessGuard
{
    /**
     * Determine whether the given user can view or manage this CRM lead.
     */
    public function canAccessLead(User $user, CrmLead $lead): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin') || $user->hasRole('platform_admin')) {
            return true;
        }

        // Assigned agent or creator
        if ((int) $lead->assigned_agent_id === (int) $user->id || (int) $lead->agent_id === (int) $user->id) {
            return true;
        }

        // If lead belongs to a company, check company-level authorization
        if ($lead->company_id) {
            // Check if user is company owner or head office admin
            if (MultiTenantOrganizationGuard::isHeadOfficeAdmin($user, (int) $lead->company_id)) {
                return true;
            }

            // Check company membership branch access
            $membership = CompanyMembership::query()
                ->where('company_id', $lead->company_id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            if ($membership) {
                if ($membership->hasRole('company_admin')) {
                    return true;
                }

                if ($lead->branch_id && $membership->hasBranchAccess((int) $lead->branch_id)) {
                    return true;
                }
            }
        }

        // Branch Manager of the lead's branch
        if ($lead->branch_id) {
            $isBranchManager = CompanyBranch::query()
                ->where('id', $lead->branch_id)
                ->where('manager_user_id', $user->id)
                ->exists();

            if ($isBranchManager) {
                return true;
            }
        }

        return false;
    }

    /**
     * Scope a CRM query to the records the user is authorized to view.
     *
     * @param  Builder<CrmLead>  $query
     * @return Builder<CrmLead>
     */
    public function scopeQueryForUser(User $user, $query)
    {
        if ($user->status !== 'active') {
            return $query->whereRaw('1 = 0');
        }

        if ($user->hasRole('super_admin') || $user->hasRole('platform_admin')) {
            return $query;
        }

        $userId = (int) $user->id;

        // Collect branches user manages
        $managedBranchIds = CompanyBranch::query()->where('manager_user_id', $userId)->pluck('id')->all();

        // Collect companies user owns or is head-office/company_admin for
        $adminCompanyIds = [];
        $ownedCompanyIds = Company::query()->where('owner_user_id', $userId)->pluck('id')->all();
        $adminCompanyIds = array_merge($adminCompanyIds, $ownedCompanyIds);

        $memberAdminCompanyIds = CompanyMembership::query()
            ->join('roles', 'roles.id', '=', 'company_memberships.role_id')
            ->where('company_memberships.user_id', $userId)
            ->where('company_memberships.status', 'active')
            ->where('roles.slug', 'company_admin')
            ->pluck('company_memberships.company_id')
            ->all();
        $adminCompanyIds = array_values(array_unique(array_merge($adminCompanyIds, $memberAdminCompanyIds)));

        // Collect branches user is assigned to via membership
        $memberBranchIds = CompanyMembership::query()
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->whereNotNull('branch_id')
            ->pluck('branch_id')
            ->all();

        $allBranchIds = array_values(array_unique(array_merge($managedBranchIds, $memberBranchIds)));

        return $query->where(function ($q) use ($userId, $allBranchIds, $adminCompanyIds) {
            $q->where('assigned_agent_id', $userId)
                ->orWhere('agent_id', $userId);

            if (! empty($allBranchIds)) {
                $q->orWhereIn('branch_id', $allBranchIds);
            }

            if (! empty($adminCompanyIds)) {
                $q->orWhereIn('company_id', $adminCompanyIds);
            }
        });
    }
}
