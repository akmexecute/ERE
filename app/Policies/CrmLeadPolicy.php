<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domains\Company\Models\Company;
use App\Domains\Company\Models\CompanyMembership;
use App\Domains\CRM\Models\CrmLead;
use App\Domains\CRM\Services\CrmLeadAccessGuard;
use App\Domains\User\Models\User;

final class CrmLeadPolicy
{
    public function __construct(
        private readonly CrmLeadAccessGuard $leadGuard = new CrmLeadAccessGuard
    ) {}

    public function viewAny(User $user): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        return $user->hasRole('super_admin')
            || $user->hasRole('platform_admin')
            || $user->hasRole('agent')
            || $user->hasRole('developer')
            || $user->hasRole('property_admin')
            || $user->agentProfile()->exists()
            || $user->ownedCompanies()->exists()
            || $user->activeCompanyMemberships()->exists();
    }

    public function view(User $user, CrmLead $lead): bool
    {
        return $this->leadGuard->canAccessLead($user, $lead);
    }

    public function create(User $user, ?Company $company = null): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin') || $user->hasRole('platform_admin')) {
            return true;
        }

        if ($company !== null) {
            $membership = CompanyMembership::query()
                ->where('company_id', $company->id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            return $membership !== null && $membership->hasRole(['company_admin', 'branch_manager', 'company_agent']);
        }

        return $user->hasRole('agent')
            || $user->agentProfile()->exists()
            || $user->activeCompanyMemberships()->exists();
    }

    public function update(User $user, CrmLead $lead): bool
    {
        return $this->leadGuard->canAccessLead($user, $lead);
    }

    public function delete(User $user, CrmLead $lead): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin') || $user->hasRole('platform_admin')) {
            return true;
        }

        if ($lead->company_id) {
            $membership = CompanyMembership::query()
                ->where('company_id', $lead->company_id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            return $membership !== null && $membership->hasRole('company_admin');
        }

        return (int) $lead->agent_id === (int) $user->id;
    }
}
