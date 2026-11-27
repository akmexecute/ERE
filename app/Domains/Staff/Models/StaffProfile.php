<?php

declare(strict_types=1);

namespace App\Domains\Staff\Models;

use App\Domains\Company\Models\Company;
use App\Domains\Company\Models\CompanyBranch;
use App\Domains\User\Models\Role;
use App\Domains\User\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

final class StaffProfile extends Model
{
    use HasFactory;

    protected $table = 'staff_profiles';

    public const string STATUS_INVITED = 'invited';

    public const string STATUS_PENDING_ACTIVATION = 'pending_activation';

    public const string STATUS_ACTIVE = 'active';

    public const string STATUS_SUSPENDED = 'suspended';

    public const string STATUS_TERMINATED = 'terminated';

    public const array DEPARTMENTS = [
        'Verification',
        'Finance',
        'Moderation',
        'Customer Support',
        'Operations',
        'Security',
        'Legal & Compliance',
        'Executive',
    ];

    protected $fillable = [
        'user_id',
        'staff_id',
        'first_name',
        'middle_name',
        'last_name',
        'work_email',
        'phone',
        'department',
        'job_title',
        'role_id',
        'company_id',
        'branch_id',
        'supervisor_id',
        'status',
        'invited_at',
        'joined_at',
        'suspended_at',
        'terminated_at',
        'suspension_reason',
        'termination_reason',
        'temporary_password_expires_at',
        'created_by_user_id',
    ];

    protected function casts(): array
    {
        return [
            'invited_at' => 'datetime',
            'joined_at' => 'datetime',
            'suspended_at' => 'datetime',
            'terminated_at' => 'datetime',
            'temporary_password_expires_at' => 'datetime',
        ];
    }

    public function getFullNameAttribute(): string
    {
        $parts = array_filter([$this->first_name, $this->middle_name, $this->last_name]);

        return implode(' ', $parts);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class, 'role_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class, 'company_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(CompanyBranch::class, 'branch_id');
    }

    public function supervisor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'supervisor_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function invitations(): HasMany
    {
        return $this->hasMany(StaffInvitation::class, 'staff_profile_id')->orderByDesc('created_at');
    }

    public function latestInvitation(): HasOne
    {
        return $this->hasOne(StaffInvitation::class, 'staff_profile_id')->latestOfMany();
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isSuspended(): bool
    {
        return $this->status === self::STATUS_SUSPENDED;
    }

    public function isTerminated(): bool
    {
        return $this->status === self::STATUS_TERMINATED;
    }

    public function isInvited(): bool
    {
        return $this->status === self::STATUS_INVITED;
    }

    public function isPendingActivation(): bool
    {
        return $this->status === self::STATUS_PENDING_ACTIVATION;
    }
}
