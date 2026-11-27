<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domains\Company\Models\Company;
use App\Domains\Company\Models\CompanyMembership;
use App\Domains\Invoice\Models\Invoice;
use App\Domains\Portfolio\Services\MultiTenantOrganizationGuard;
use App\Domains\User\Models\User;

final class InvoicePolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        return $user->hasRole('super_admin')
            || $user->hasRole('platform_admin')
            || $user->hasPermission('invoice.view')
            || $user->activeCompanyMemberships()->exists()
            || Invoice::query()->where('customer_user_id', $user->id)->exists();
    }

    public function view(User $user, Invoice $invoice): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin') || $user->hasRole('platform_admin')) {
            return true;
        }

        // Customer can always view their own invoices
        if ((int) $invoice->customer_user_id === (int) $user->id) {
            return true;
        }

        if ($invoice->company_id) {
            if (! MultiTenantOrganizationGuard::canAccess($user, $invoice)) {
                return false;
            }

            if (MultiTenantOrganizationGuard::isHeadOfficeAdmin($user, (int) $invoice->company_id)) {
                return true;
            }

            $membership = CompanyMembership::query()
                ->where('company_id', $invoice->company_id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            if ($membership !== null) {
                return $membership->hasPermission('invoice.view');
            }

            return $user->hasPermission('invoice.view');
        }

        return false;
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
            if (! MultiTenantOrganizationGuard::canAccess($user, $company)) {
                return false;
            }

            if (MultiTenantOrganizationGuard::isHeadOfficeAdmin($user, (int) $company->id)) {
                return true;
            }

            $membership = CompanyMembership::query()
                ->where('company_id', $company->id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            if ($membership !== null) {
                return $membership->hasPermission('invoice.create');
            }

            return $user->hasPermission('invoice.create');
        }

        return $user->hasPermission('invoice.create');
    }

    public function void(User $user, Invoice $invoice): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin') || $user->hasRole('platform_admin')) {
            return true;
        }

        if ($invoice->company_id) {
            if (! MultiTenantOrganizationGuard::canAccess($user, $invoice)) {
                return false;
            }

            if (MultiTenantOrganizationGuard::isHeadOfficeAdmin($user, (int) $invoice->company_id)) {
                return true;
            }

            $membership = CompanyMembership::query()
                ->where('company_id', $invoice->company_id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            if ($membership !== null) {
                return $membership->hasPermission('invoice.void');
            }

            return $user->hasPermission('invoice.void');
        }

        return false;
    }

    public function print(User $user, Invoice $invoice): bool
    {
        return $this->view($user, $invoice);
    }
}
