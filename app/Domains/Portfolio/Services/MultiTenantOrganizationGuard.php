<?php

declare(strict_types=1);

namespace App\Domains\Portfolio\Services;

use App\Domains\Company\Models\Company;
use App\Domains\User\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

final class MultiTenantOrganizationGuard
{
    /**
     * Resolves all active company IDs associated with an authenticated actor (supports multi-company membership).
     *
     * @return array<int>
     */
    public static function resolveActorCompanyIds(User $actor): array
    {
        if ($actor->status !== 'active') {
            return [];
        }

        $companyIds = [];

        // 1. Direct company_id attribute on user (if set on model/session)
        if (isset($actor->company_id) && $actor->company_id) {
            $companyIds[] = (int) $actor->company_id;
        }

        // 2. Active memberships in company_memberships
        $membershipCompanyIds = DB::table('company_memberships')
            ->where('user_id', $actor->id)
            ->where('status', 'active')
            ->pluck('company_id')
            ->all();

        $companyIds = array_merge($companyIds, array_map('intval', $membershipCompanyIds));

        // 3. Company ownership
        $ownedCompanyIds = DB::table('companies')
            ->where('owner_user_id', $actor->id)
            ->pluck('id')
            ->all();

        $companyIds = array_merge($companyIds, array_map('intval', $ownedCompanyIds));

        // 4. Branch manager assignment
        $branchCompanyIds = DB::table('company_branches')
            ->where('manager_user_id', $actor->id)
            ->pluck('company_id')
            ->all();

        $companyIds = array_merge($companyIds, array_map('intval', $branchCompanyIds));

        // 5. Agent profile assignment
        $agentCompanyId = DB::table('agent_profiles')
            ->where('user_id', $actor->id)
            ->value('company_id');

        if ($agentCompanyId) {
            $companyIds[] = (int) $agentCompanyId;
        }

        return array_values(array_unique(array_filter($companyIds)));
    }

    /**
     * Resolves the primary company ID associated with an authenticated actor.
     */
    public static function resolveActorCompanyId(User $actor): ?int
    {
        $all = self::resolveActorCompanyIds($actor);

        return ! empty($all) ? $all[0] : null;
    }

    /**
     * Resolves the specific branch ID for a branch-scoped actor in a specific company.
     */
    public static function resolveActorBranchId(User $actor, ?int $companyId = null): ?int
    {
        // 1. Direct branch_id attribute on user (if present)
        if (isset($actor->branch_id) && $actor->branch_id) {
            return (int) $actor->branch_id;
        }

        $targetCompanyId = $companyId ?? self::resolveActorCompanyId($actor);

        // 2. Active company membership branch
        if ($targetCompanyId) {
            $membership = DB::table('company_memberships')
                ->where('company_id', $targetCompanyId)
                ->where('user_id', $actor->id)
                ->where('status', 'active')
                ->first();

            if ($membership && $membership->branch_id) {
                return (int) $membership->branch_id;
            }
        }

        // 3. Branch manager assignment
        $managedBranchQuery = DB::table('company_branches')
            ->where('manager_user_id', $actor->id);

        if ($targetCompanyId) {
            $managedBranchQuery->where('company_id', $targetCompanyId);
        }

        $managedBranchId = $managedBranchQuery->value('id');
        if ($managedBranchId) {
            return (int) $managedBranchId;
        }

        // 4. Agent profile assignment
        $agentBranchQuery = DB::table('agent_profiles')
            ->where('user_id', $actor->id);

        if ($targetCompanyId) {
            $agentBranchQuery->where('company_id', $targetCompanyId);
        }

        $agentBranchId = $agentBranchQuery->value('branch_id');

        return $agentBranchId ? (int) $agentBranchId : null;
    }

    /**
     * Checks if the actor is a company head-office administrator for a company.
     */
    public static function isHeadOfficeAdmin(User $actor, ?int $companyId = null): bool
    {
        if ($actor->status !== 'active') {
            return false;
        }

        if ($actor->hasRole('super_admin') || $actor->hasRole('platform_admin')) {
            return true;
        }

        $targetCompanyId = $companyId ?? self::resolveActorCompanyId($actor);
        if (! $targetCompanyId) {
            return false;
        }

        // 1. Check if user owns the company
        $isOwner = DB::table('companies')
            ->where('id', $targetCompanyId)
            ->where('owner_user_id', $actor->id)
            ->exists();

        if ($isOwner) {
            return true;
        }

        // 2. Check if user manages the head-office branch
        $isHeadOfficeManager = DB::table('company_branches')
            ->where('company_id', $targetCompanyId)
            ->where('manager_user_id', $actor->id)
            ->where('is_head_office', true)
            ->exists();

        if ($isHeadOfficeManager) {
            return true;
        }

        // 3. Check if user has active company_admin role in company_memberships
        $isAdminMember = DB::table('company_memberships')
            ->join('roles', 'roles.id', '=', 'company_memberships.role_id')
            ->where('company_memberships.company_id', $targetCompanyId)
            ->where('company_memberships.user_id', $actor->id)
            ->where('company_memberships.status', 'active')
            ->where('roles.slug', 'company_admin')
            ->exists();

        return $isAdminMember;
    }

    /**
     * Applies strict, fail-closed multi-tenant and branch isolation to an Eloquent query.
     */
    public static function applyScope(
        Builder $query,
        User $actor,
        string $companyColumn = 'company_id',
        string $branchColumn = 'branch_id'
    ): Builder {
        // Platform & Super Admins have global visibility
        if ($actor->hasRole('super_admin') || $actor->hasRole('platform_admin')) {
            return $query;
        }

        $companyIds = self::resolveActorCompanyIds($actor);

        // If actor has no associated companies, strictly fail closed (no records returned)
        if (empty($companyIds)) {
            return $query->whereRaw('1 = 0');
        }

        if (count($companyIds) === 1) {
            $companyId = $companyIds[0];
            $query->where($companyColumn, $companyId);

            // Head-office administrators can access all branches within their company
            if (self::isHeadOfficeAdmin($actor, $companyId)) {
                return $query;
            }

            // Branch-scoped actors MUST match their specific branch ID
            $branchId = self::resolveActorBranchId($actor, $companyId);
            if ($branchId) {
                $query->where($branchColumn, $branchId);
            } else {
                $query->whereRaw('1 = 0');
            }
        } else {
            // Multi-company member
            $query->where(function (Builder $q) use ($actor, $companyIds, $companyColumn, $branchColumn): void {
                foreach ($companyIds as $cId) {
                    $q->orWhere(function (Builder $subQ) use ($actor, $cId, $companyColumn, $branchColumn): void {
                        $subQ->where($companyColumn, $cId);
                        if (! self::isHeadOfficeAdmin($actor, $cId)) {
                            $bId = self::resolveActorBranchId($actor, $cId);
                            if ($bId) {
                                $subQ->where($branchColumn, $bId);
                            } else {
                                $subQ->whereRaw('1 = 0');
                            }
                        }
                    });
                }
            });
        }

        return $query;
    }

    /**
     * Determines whether an actor can view/access a specific resource.
     */
    public static function canAccess(
        User $actor,
        Model|array $resource,
        string $companyColumn = 'company_id',
        string $branchColumn = 'branch_id'
    ): bool {
        if ($actor->status !== 'active') {
            return false;
        }

        if ($actor->hasRole('super_admin') || $actor->hasRole('platform_admin')) {
            return true;
        }

        $resCompanyId = $resource instanceof Model
            ? $resource->getAttribute($companyColumn)
            : ($resource[$companyColumn] ?? null);

        if (! $resCompanyId) {
            return false;
        }

        $resCompanyIdInt = (int) $resCompanyId;
        $authorizedCompanyIds = self::resolveActorCompanyIds($actor);

        // Cross-company access is strictly prohibited
        if (! in_array($resCompanyIdInt, $authorizedCompanyIds, true)) {
            return false;
        }

        // Check if user is head-office admin OR company-wide member in this company
        $membership = DB::table('company_memberships')
            ->where('company_id', $resCompanyIdInt)
            ->where('user_id', $actor->id)
            ->where('status', 'active')
            ->first();

        $isCompanyWide = self::isHeadOfficeAdmin($actor, $resCompanyIdInt);
        if (! $isCompanyWide && $membership && $membership->branch_id === null) {
            $hasPivotBranches = DB::table('company_membership_branches')
                ->where('membership_id', $membership->id)
                ->exists();
            if (! $hasPivotBranches) {
                $isCompanyWide = true;
            }
        }

        // Company-wide personnel have visibility across the entire company
        if ($isCompanyWide) {
            return true;
        }

        $resBranchId = $resource instanceof Model
            ? $resource->getAttribute($branchColumn)
            : ($resource[$branchColumn] ?? null);

        // FAIL-CLOSED: If branch-scoped actor has no branch or resource has no branch, access is denied
        if (! $resBranchId) {
            return false;
        }

        $resBranchIdInt = (int) $resBranchId;
        $actorBranchId = self::resolveActorBranchId($actor, $resCompanyIdInt);

        if ($actorBranchId && (int) $actorBranchId === $resBranchIdInt) {
            return true;
        }

        if ($membership) {
            return DB::table('company_membership_branches')
                ->where('membership_id', $membership->id)
                ->where('branch_id', $resBranchIdInt)
                ->exists();
        }

        return false;
    }

    /**
     * Authorizes access or throws AuthorizationException.
     *
     * @throws AuthorizationException
     */
    public static function authorizeAccess(
        User $actor,
        Model|array $resource,
        string $companyColumn = 'company_id',
        string $branchColumn = 'branch_id'
    ): void {
        if (! self::canAccess($actor, $resource, $companyColumn, $branchColumn)) {
            throw new AuthorizationException('Cross-organization or unauthorized branch access is strictly prohibited.');
        }
    }
}
