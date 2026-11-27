<?php

declare(strict_types=1);

namespace App\Domains\Company\Models;

use App\Domains\User\Models\Role;
use App\Domains\User\Models\User;
use App\Support\Traits\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Facades\DB;

class CompanyMembership extends Model
{
    use Auditable, HasFactory, HasUuids;

    protected $table = 'company_memberships';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $fillable = [
        'uuid',
        'company_id',
        'user_id',
        'role_id',
        'branch_id',
        'status',
        'created_by_user_id',
        'suspended_at',
        'revoked_at',
        'suspension_reason',
        'revocation_reason',
    ];

    protected $casts = [
        'suspended_at' => 'immutable_datetime',
        'revoked_at' => 'immutable_datetime',
    ];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function primaryBranch(): BelongsTo
    {
        return $this->belongsTo(CompanyBranch::class, 'branch_id');
    }

    public function branches(): BelongsToMany
    {
        return $this->belongsToMany(
            CompanyBranch::class,
            'company_membership_branches',
            'membership_id',
            'branch_id'
        )->withPivot('assigned_at');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isSuspended(): bool
    {
        return $this->status === 'suspended';
    }

    public function isRevoked(): bool
    {
        return $this->status === 'revoked';
    }

    /**
     * Check if membership possesses the specified company role slug(s).
     *
     * @param  string|array<int, string>  $roleSlugs
     */
    public function hasRole(string|array $roleSlugs): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        $slugs = is_array($roleSlugs) ? $roleSlugs : [$roleSlugs];

        return in_array($this->role->slug ?? '', $slugs, true);
    }

    /**
     * Check if membership role grants the specified permission.
     */
    public function hasPermission(string $permissionSlug): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        return DB::table('role_permissions')
            ->join('permissions', 'permissions.id', '=', 'role_permissions.permission_id')
            ->where('role_permissions.role_id', $this->role_id)
            ->where('permissions.slug', $permissionSlug)
            ->exists();
    }

    /**
     * Determine whether this membership permits access to a specific branch.
     * If branch_id is null and user has no branch restrictions (e.g. company_admin / head office),
     * access to all company branches is permitted.
     */
    public function hasBranchAccess(?int $targetBranchId): bool
    {
        if (! $this->isActive()) {
            return false;
        }

        // If target branch is unspecified / company-wide record
        if ($targetBranchId === null) {
            // Head office / company-wide members can access company-wide records
            return $this->isCompanyWide();
        }

        // Company admin / members with null branch_id and no assigned branches have full branch access
        if ($this->isCompanyWide()) {
            return true;
        }

        // Check primary branch
        if ($this->branch_id && (int) $this->branch_id === $targetBranchId) {
            return true;
        }

        // Check assigned branches pivot
        return $this->branches()->where('company_branches.id', $targetBranchId)->exists();
    }

    /**
     * Check if membership has company-wide (head-office) scope.
     */
    public function isCompanyWide(): bool
    {
        return $this->branch_id === null
            && ($this->hasRole(['company_admin', 'company_accountant']) || $this->branches()->count() === 0);
    }

    /**
     * Scope query to active memberships.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    /**
     * Scope query for a specific company.
     */
    public function scopeForCompany(Builder $query, int $companyId): Builder
    {
        return $query->where('company_id', $companyId);
    }
}
