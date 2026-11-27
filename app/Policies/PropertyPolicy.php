<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domains\Company\Models\Company;
use App\Domains\Company\Models\CompanyMembership;
use App\Domains\Portfolio\Services\MultiTenantOrganizationGuard;
use App\Domains\Property\Models\Property;
use App\Domains\User\Models\User;

final class PropertyPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->status === 'active';
    }

    public function view(User $user, Property $property): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin') || $user->hasRole('platform_admin')) {
            return true;
        }

        if ((int) $property->owner_id === (int) $user->id) {
            return true;
        }

        // Available or active public properties
        if (in_array($property->status, ['available', 'active', 'published'], true)) {
            return true;
        }

        // Company property access scope check
        if ($property->company_id) {
            return MultiTenantOrganizationGuard::canAccess($user, $property);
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

        // If creating for a specific company
        if ($company !== null) {
            $membership = CompanyMembership::query()
                ->where('company_id', $company->id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            return $membership !== null && $membership->hasPermission('property.create');
        }

        // Individual property creation requires active authenticated user
        return true;
    }

    public function update(User $user, Property $property): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin') || $user->hasRole('platform_admin')) {
            return true;
        }

        // Direct property owner
        if ((int) $property->owner_id === (int) $user->id) {
            return true;
        }

        // Company property
        if ($property->company_id) {
            // Must satisfy multi-tenant isolation
            if (! MultiTenantOrganizationGuard::canAccess($user, $property)) {
                return false;
            }

            // Must have permission to update properties within the company
            $membership = CompanyMembership::query()
                ->where('company_id', $property->company_id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            return $membership !== null && $membership->hasPermission('property.update');
        }

        return false;
    }

    public function delete(User $user, Property $property): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin') || $user->hasRole('platform_admin')) {
            return true;
        }

        if ((int) $property->owner_id === (int) $user->id) {
            return true;
        }

        if ($property->company_id) {
            if (! MultiTenantOrganizationGuard::canAccess($user, $property)) {
                return false;
            }

            $membership = CompanyMembership::query()
                ->where('company_id', $property->company_id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            return $membership !== null && (
                $membership->hasRole('company_admin') || $membership->hasPermission('property.delete')
            );
        }

        return false;
    }
}
