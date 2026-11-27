<?php

declare(strict_types=1);

namespace App\Policies;

use App\Domains\Company\Models\CompanyMembership;
use App\Domains\Maintenance\Models\MaintenanceRequest;
use App\Domains\Portfolio\Services\MultiTenantOrganizationGuard;
use App\Domains\Property\Models\Property;
use App\Domains\User\Models\User;

final class MaintenanceRequestPolicy
{
    public function viewAny(User $user): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        return $user->isStaff()
            || $user->hasPermission('maintenance.view')
            || $user->isTenant()
            || $user->isLandlord()
            || $user->activeCompanyMemberships()->exists();
    }

    public function view(User $user, MaintenanceRequest $ticket): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin') || $user->hasRole('platform_admin')) {
            return true;
        }

        if ((int) $ticket->reported_by_user_id === (int) $user->id) {
            return true;
        }

        if ((int) $ticket->assigned_to_user_id === (int) $user->id) {
            return true;
        }

        if ($ticket->property && (int) $ticket->property->owner_id === (int) $user->id) {
            return true;
        }

        if ($ticket->company_id) {
            if (! MultiTenantOrganizationGuard::canAccess($user, $ticket)) {
                return false;
            }

            if (MultiTenantOrganizationGuard::isHeadOfficeAdmin($user, (int) $ticket->company_id)) {
                return true;
            }

            $membership = CompanyMembership::query()
                ->where('company_id', $ticket->company_id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            if ($membership !== null) {
                return $membership->hasPermission('maintenance.view');
            }

            return $user->hasPermission('maintenance.view');
        }

        return false;
    }

    public function create(User $user, ?Property $property = null): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin') || $user->hasRole('platform_admin')) {
            return true;
        }

        if ($property === null) {
            return $user->hasPermission('maintenance.create');
        }

        // Direct owner
        if ((int) $property->owner_id === (int) $user->id) {
            return true;
        }

        // Tenant with active lease
        if ($property->leases()->where('tenant_id', $user->id)->where('status', 'active')->exists()) {
            return true;
        }

        // Guest with active booking
        if ($property->bookings()->where('guest_user_id', $user->id)->whereIn('status', ['confirmed', 'checked_in', 'active'])->exists()) {
            return true;
        }

        // Company member
        if ($property->company_id) {
            if (! MultiTenantOrganizationGuard::canAccess($user, $property)) {
                return false;
            }

            $membership = CompanyMembership::query()
                ->where('company_id', $property->company_id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            return $membership !== null && $membership->hasPermission('maintenance.create');
        }

        return false;
    }

    public function update(User $user, MaintenanceRequest $ticket): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin') || $user->hasRole('platform_admin')) {
            return true;
        }

        if ((int) $ticket->assigned_to_user_id === (int) $user->id) {
            return true;
        }

        if ($ticket->property && (int) $ticket->property->owner_id === (int) $user->id) {
            return true;
        }

        if ($ticket->company_id) {
            if (! MultiTenantOrganizationGuard::canAccess($user, $ticket)) {
                return false;
            }

            if (MultiTenantOrganizationGuard::isHeadOfficeAdmin($user, (int) $ticket->company_id)) {
                return true;
            }

            $membership = CompanyMembership::query()
                ->where('company_id', $ticket->company_id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            if ($membership !== null) {
                return $membership->hasPermission('maintenance.update_status');
            }

            return $user->hasPermission('maintenance.update_status');
        }

        return false;
    }

    public function assign(User $user, MaintenanceRequest $ticket): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin') || $user->hasRole('platform_admin')) {
            return true;
        }

        if ($ticket->company_id) {
            if (! MultiTenantOrganizationGuard::canAccess($user, $ticket)) {
                return false;
            }

            if (MultiTenantOrganizationGuard::isHeadOfficeAdmin($user, (int) $ticket->company_id)) {
                return true;
            }

            $membership = CompanyMembership::query()
                ->where('company_id', $ticket->company_id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            if ($membership !== null) {
                return $membership->hasPermission('maintenance.assign');
            }

            return $user->hasPermission('maintenance.assign');
        }

        return false;
    }

    public function close(User $user, MaintenanceRequest $ticket): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->hasRole('super_admin') || $user->hasRole('platform_admin')) {
            return true;
        }

        if ($ticket->company_id) {
            if (! MultiTenantOrganizationGuard::canAccess($user, $ticket)) {
                return false;
            }

            if (MultiTenantOrganizationGuard::isHeadOfficeAdmin($user, (int) $ticket->company_id)) {
                return true;
            }

            $membership = CompanyMembership::query()
                ->where('company_id', $ticket->company_id)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->first();

            if ($membership !== null) {
                return $membership->hasPermission('maintenance.close');
            }

            return $user->hasPermission('maintenance.close');
        }

        return false;
    }

    public function transition(User $user, MaintenanceRequest $ticket, ?string $targetStatus = null): bool
    {
        if ($targetStatus === 'closed') {
            return $this->close($user, $ticket);
        }

        return $this->update($user, $ticket);
    }
}
