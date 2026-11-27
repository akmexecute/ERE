<?php

declare(strict_types=1);

namespace App\Domains\Company\Services;

use App\Domains\Administration\Services\AuditService;
use App\Domains\Company\Models\Company;
use App\Domains\Company\Models\CompanyBranch;
use App\Domains\Company\Models\CompanyMembership;
use App\Domains\User\Models\Role;
use App\Domains\User\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

final class CompanyMembershipService
{
    public function __construct(
        private readonly AuditService $auditService
    ) {}

    /**
     * Retrieve the user's membership in a specific company.
     */
    public function getMembership(User $user, Company|int $company): ?CompanyMembership
    {
        $companyId = $company instanceof Company ? $company->id : (int) $company;

        return CompanyMembership::query()
            ->where('company_id', $companyId)
            ->where('user_id', $user->id)
            ->with(['role', 'primaryBranch', 'branches'])
            ->first();
    }

    /**
     * Retrieve all active memberships for a user.
     *
     * @return Collection<int, CompanyMembership>
     */
    public function getMemberships(User $user): Collection
    {
        return CompanyMembership::query()
            ->where('user_id', $user->id)
            ->with(['company', 'role', 'primaryBranch', 'branches'])
            ->get();
    }

    /**
     * Retrieve list of active company IDs the user is authorized for.
     *
     * @return array<int>
     */
    public function getActiveCompanyIds(User $user): array
    {
        if ($user->status !== 'active') {
            return [];
        }

        $membershipCompanyIds = CompanyMembership::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->pluck('company_id')
            ->all();

        $ownedCompanyIds = Company::query()
            ->where('owner_user_id', $user->id)
            ->pluck('id')
            ->all();

        return array_values(array_unique(array_merge($membershipCompanyIds, $ownedCompanyIds)));
    }

    /**
     * Determine whether an actor has administrative authority over members in a company.
     */
    public function canManageMembers(User $actor, Company $company): bool
    {
        if ($actor->status !== 'active') {
            return false;
        }

        // 1. Root Platform Super Admin or Platform Admin
        if ($actor->hasRole('super_admin') || $actor->hasRole('platform_admin')) {
            return true;
        }

        // 2. Direct Company Owner
        if ((int) $company->owner_user_id === (int) $actor->id) {
            return true;
        }

        // 3. Active Company Administrator membership
        $membership = $this->getMembership($actor, $company);

        return $membership !== null
            && $membership->isActive()
            && $membership->hasRole('company_admin');
    }

    /**
     * Assert actor has member-management permissions or throw 403.
     */
    public function assertCanManageMembers(User $actor, Company $company): void
    {
        if (! $this->canManageMembers($actor, $company)) {
            $this->auditService->log(
                action: 'company.unauthorized_management_attempt',
                auditable: $company,
                oldValues: ['attempted_by' => $actor->id],
                newValues: ['status' => 'denied'],
                reason: 'Unauthorized member management attempt denied.',
                userId: $actor->id
            );

            throw new AccessDeniedHttpException('You do not have administrative authorization to manage members for this company.');
        }
    }

    /**
     * Add a new member to a company.
     *
     * @param  array<int>  $branchIds
     *
     * @throws ValidationException|AccessDeniedHttpException
     */
    public function addMember(
        User $actor,
        Company $company,
        User $targetUser,
        Role|string $role,
        ?int $primaryBranchId = null,
        array $branchIds = [],
        string $reason = ''
    ): CompanyMembership {
        $this->assertCanManageMembers($actor, $company);

        $roleModel = $role instanceof Role ? $role : Role::query()->where('slug', $role)->firstOrFail();

        // Security Safeguard 1: Company admins can only assign company roles
        if (! $roleModel->is_company_role) {
            throw ValidationException::withMessages([
                'role_id' => ["Role '{$roleModel->name_en}' is a platform role and cannot be assigned as a company membership role."],
            ]);
        }

        // Security Safeguard 2: Target user must be active
        if ($targetUser->status === 'banned') {
            throw ValidationException::withMessages([
                'user_id' => ['Banned users cannot be added to company membership.'],
            ]);
        }

        // Validate reason
        $trimmedReason = trim($reason);
        if (mb_strlen($trimmedReason) < 5 || mb_strlen($trimmedReason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => ['A documented administrative reason (5-1000 characters) is required for adding a member.'],
            ]);
        }

        // Validate branch assignment belongs to company
        if ($primaryBranchId !== null) {
            $branchValid = CompanyBranch::query()
                ->where('id', $primaryBranchId)
                ->where('company_id', $company->id)
                ->exists();

            if (! $branchValid) {
                throw ValidationException::withMessages([
                    'branch_id' => ['The selected primary branch does not belong to this company.'],
                ]);
            }
        }

        foreach ($branchIds as $bId) {
            $branchValid = CompanyBranch::query()
                ->where('id', (int) $bId)
                ->where('company_id', $company->id)
                ->exists();

            if (! $branchValid) {
                throw ValidationException::withMessages([
                    'branches' => ["Branch ID {$bId} does not belong to this company."],
                ]);
            }
        }

        return DB::transaction(function () use (
            $actor,
            $company,
            $targetUser,
            $roleModel,
            $primaryBranchId,
            $branchIds,
            $trimmedReason
        ): CompanyMembership {
            $existing = CompanyMembership::query()
                ->where('company_id', $company->id)
                ->where('user_id', $targetUser->id)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                if ($existing->isActive()) {
                    throw ValidationException::withMessages([
                        'user_id' => ['This user is already an active member of this company.'],
                    ]);
                }

                // If revoked or suspended, reinstate with new role
                $oldRoleSlug = $existing->role->slug ?? 'unknown';
                $existing->update([
                    'role_id' => $roleModel->id,
                    'branch_id' => $primaryBranchId,
                    'status' => 'active',
                    'suspended_at' => null,
                    'revoked_at' => null,
                    'suspension_reason' => null,
                    'revocation_reason' => null,
                ]);

                if (! empty($branchIds)) {
                    $existing->branches()->sync($branchIds);
                }

                $this->auditService->log(
                    action: 'company.member_reinstated',
                    auditable: $existing,
                    oldValues: ['role' => $oldRoleSlug, 'status' => 'inactive'],
                    newValues: ['role' => $roleModel->slug, 'status' => 'active', 'branch_id' => $primaryBranchId],
                    reason: $trimmedReason,
                    userId: $actor->id
                );

                return $existing->fresh(['role', 'primaryBranch', 'branches']);
            }

            $membership = CompanyMembership::query()->create([
                'uuid' => (string) Str::uuid(),
                'company_id' => $company->id,
                'user_id' => $targetUser->id,
                'role_id' => $roleModel->id,
                'branch_id' => $primaryBranchId,
                'status' => 'active',
                'created_by_user_id' => $actor->id,
            ]);

            if (! empty($branchIds)) {
                $membership->branches()->sync($branchIds);
            } elseif ($primaryBranchId !== null) {
                $membership->branches()->sync([$primaryBranchId]);
            }

            $this->auditService->log(
                action: 'company.member_added',
                auditable: $membership,
                oldValues: null,
                newValues: [
                    'company_id' => $company->id,
                    'target_user_id' => $targetUser->id,
                    'role_id' => $roleModel->id,
                    'role_slug' => $roleModel->slug,
                    'branch_id' => $primaryBranchId,
                ],
                reason: $trimmedReason,
                userId: $actor->id
            );

            return $membership->load(['role', 'primaryBranch', 'branches']);
        });
    }

    /**
     * Update an existing member's role with anti-escalation safeguards.
     *
     * @throws ValidationException|AccessDeniedHttpException
     */
    public function updateMemberRole(
        User $actor,
        CompanyMembership $membership,
        Role|string $role,
        string $reason
    ): void {
        $this->assertCanManageMembers($actor, $membership->company);

        $roleModel = $role instanceof Role ? $role : Role::query()->where('slug', $role)->firstOrFail();

        // Anti-Escalation Safeguard: Target cannot elevate their own role
        if ((int) $actor->id === (int) $membership->user_id && ! $actor->hasRole('super_admin')) {
            throw new AccessDeniedHttpException('Company administrators cannot modify or elevate their own membership role.');
        }

        // Must be a company role
        if (! $roleModel->is_company_role) {
            throw ValidationException::withMessages([
                'role_id' => ["Role '{$roleModel->name_en}' is not a valid company membership role."],
            ]);
        }

        $trimmedReason = trim($reason);
        if (mb_strlen($trimmedReason) < 5 || mb_strlen($trimmedReason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => ['A documented administrative reason (5-1000 characters) is required for role modification.'],
            ]);
        }

        DB::transaction(function () use ($actor, $membership, $roleModel, $trimmedReason): void {
            /** @var CompanyMembership $lockedMembership */
            $lockedMembership = CompanyMembership::query()->where('id', $membership->id)->lockForUpdate()->firstOrFail();

            $oldRoleSlug = $lockedMembership->role->slug ?? 'unknown';

            $lockedMembership->update([
                'role_id' => $roleModel->id,
            ]);

            $this->auditService->log(
                action: 'company.member_role_updated',
                auditable: $lockedMembership,
                oldValues: ['role_slug' => $oldRoleSlug],
                newValues: ['role_slug' => $roleModel->slug],
                reason: $trimmedReason,
                userId: $actor->id
            );
        });
    }

    /**
     * Update a member's branch assignment scope.
     *
     * @param  array<int>  $branchIds
     *
     * @throws ValidationException|AccessDeniedHttpException
     */
    public function assignBranches(
        User $actor,
        CompanyMembership $membership,
        ?int $primaryBranchId,
        array $branchIds,
        string $reason
    ): void {
        $this->assertCanManageMembers($actor, $membership->company);

        $trimmedReason = trim($reason);
        if (mb_strlen($trimmedReason) < 5 || mb_strlen($trimmedReason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => ['A documented administrative reason (5-1000 characters) is required for branch assignment.'],
            ]);
        }

        if ($primaryBranchId !== null) {
            $valid = CompanyBranch::query()
                ->where('id', $primaryBranchId)
                ->where('company_id', $membership->company_id)
                ->exists();

            if (! $valid) {
                throw ValidationException::withMessages([
                    'branch_id' => ['Primary branch does not belong to this company.'],
                ]);
            }
        }

        foreach ($branchIds as $bId) {
            $valid = CompanyBranch::query()
                ->where('id', (int) $bId)
                ->where('company_id', $membership->company_id)
                ->exists();

            if (! $valid) {
                throw ValidationException::withMessages([
                    'branches' => ["Branch ID {$bId} does not belong to this company."],
                ]);
            }
        }

        DB::transaction(function () use ($actor, $membership, $primaryBranchId, $branchIds, $trimmedReason): void {
            /** @var CompanyMembership $lockedMembership */
            $lockedMembership = CompanyMembership::query()->where('id', $membership->id)->lockForUpdate()->firstOrFail();

            $oldPrimary = $lockedMembership->branch_id;
            $oldBranches = $lockedMembership->branches()->pluck('company_branches.id')->all();

            $lockedMembership->update([
                'branch_id' => $primaryBranchId,
            ]);

            $lockedMembership->branches()->sync($branchIds);

            $this->auditService->log(
                action: 'company.member_branches_updated',
                auditable: $lockedMembership,
                oldValues: ['primary_branch_id' => $oldPrimary, 'branches' => $oldBranches],
                newValues: ['primary_branch_id' => $primaryBranchId, 'branches' => $branchIds],
                reason: $trimmedReason,
                userId: $actor->id
            );
        });
    }

    /**
     * Suspend an active company membership.
     *
     * @throws ValidationException|AccessDeniedHttpException
     */
    public function suspendMembership(User $actor, CompanyMembership $membership, string $reason): void
    {
        $this->assertCanManageMembers($actor, $membership->company);

        // Safeguard: Cannot suspend own company membership
        if ((int) $actor->id === (int) $membership->user_id && ! $actor->hasRole('super_admin')) {
            throw new AccessDeniedHttpException('Company administrators cannot suspend their own membership.');
        }

        // Safeguard: Cannot suspend company owner
        if ((int) $membership->company->owner_user_id === (int) $membership->user_id) {
            throw ValidationException::withMessages([
                'membership' => ['The direct company owner cannot be suspended from company membership.'],
            ]);
        }

        $trimmedReason = trim($reason);
        if (mb_strlen($trimmedReason) < 5 || mb_strlen($trimmedReason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => ['A documented administrative reason (5-1000 characters) is required for suspension.'],
            ]);
        }

        DB::transaction(function () use ($actor, $membership, $trimmedReason): void {
            /** @var CompanyMembership $locked */
            $locked = CompanyMembership::query()->where('id', $membership->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'status' => 'suspended',
                'suspended_at' => now(),
                'suspension_reason' => $trimmedReason,
            ]);

            $this->auditService->log(
                action: 'company.member_suspended',
                auditable: $locked,
                oldValues: ['status' => 'active'],
                newValues: ['status' => 'suspended', 'suspended_at' => now()->toIso8601String()],
                reason: $trimmedReason,
                userId: $actor->id
            );
        });
    }

    /**
     * Reinstate a suspended company membership.
     *
     * @throws ValidationException|AccessDeniedHttpException
     */
    public function reinstateMembership(User $actor, CompanyMembership $membership, string $reason): void
    {
        $this->assertCanManageMembers($actor, $membership->company);

        $trimmedReason = trim($reason);
        if (mb_strlen($trimmedReason) < 5 || mb_strlen($trimmedReason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => ['A documented administrative reason (5-1000 characters) is required for reinstatement.'],
            ]);
        }

        DB::transaction(function () use ($actor, $membership, $trimmedReason): void {
            /** @var CompanyMembership $locked */
            $locked = CompanyMembership::query()->where('id', $membership->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'status' => 'active',
                'suspended_at' => null,
                'suspension_reason' => null,
            ]);

            $this->auditService->log(
                action: 'company.member_reinstated',
                auditable: $locked,
                oldValues: ['status' => 'suspended'],
                newValues: ['status' => 'active'],
                reason: $trimmedReason,
                userId: $actor->id
            );
        });
    }

    /**
     * Revoke a company membership permanently.
     *
     * @throws ValidationException|AccessDeniedHttpException
     */
    public function revokeMembership(User $actor, CompanyMembership $membership, string $reason): void
    {
        $this->assertCanManageMembers($actor, $membership->company);

        // Safeguard: Cannot revoke company owner
        if ((int) $membership->company->owner_user_id === (int) $membership->user_id) {
            throw ValidationException::withMessages([
                'membership' => ['The direct company owner cannot be revoked from company membership.'],
            ]);
        }

        $trimmedReason = trim($reason);
        if (mb_strlen($trimmedReason) < 5 || mb_strlen($trimmedReason) > 1000) {
            throw ValidationException::withMessages([
                'reason' => ['A documented administrative reason (5-1000 characters) is required for revocation.'],
            ]);
        }

        DB::transaction(function () use ($actor, $membership, $trimmedReason): void {
            /** @var CompanyMembership $locked */
            $locked = CompanyMembership::query()->where('id', $membership->id)->lockForUpdate()->firstOrFail();

            $locked->update([
                'status' => 'revoked',
                'revoked_at' => now(),
                'revocation_reason' => $trimmedReason,
            ]);

            $this->auditService->log(
                action: 'company.member_revoked',
                auditable: $locked,
                oldValues: ['status' => $locked->status],
                newValues: ['status' => 'revoked', 'revoked_at' => now()->toIso8601String()],
                reason: $trimmedReason,
                userId: $actor->id
            );
        });
    }
}
