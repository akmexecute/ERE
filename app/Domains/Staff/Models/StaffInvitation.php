<?php

declare(strict_types=1);

namespace App\Domains\Staff\Models;

use App\Domains\User\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class StaffInvitation extends Model
{
    use HasFactory;

    protected $table = 'staff_invitations';

    public const string STATUS_PENDING = 'pending';

    public const string STATUS_ACCEPTED = 'accepted';

    public const string STATUS_EXPIRED = 'expired';

    public const string STATUS_REVOKED = 'revoked';

    protected $fillable = [
        'staff_profile_id',
        'work_email',
        'token_hash',
        'status',
        'invited_by_user_id',
        'expires_at',
        'accepted_at',
        'revoked_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'accepted_at' => 'datetime',
            'revoked_at' => 'datetime',
        ];
    }

    public function staffProfile(): BelongsTo
    {
        return $this->belongsTo(StaffProfile::class, 'staff_profile_id');
    }

    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by_user_id');
    }

    public function isValid(): bool
    {
        return $this->status === self::STATUS_PENDING && ! $this->expires_at->isPast();
    }

    public function isExpired(): bool
    {
        return $this->status === self::STATUS_EXPIRED || ($this->status === self::STATUS_PENDING && $this->expires_at->isPast());
    }

    public function isRevoked(): bool
    {
        return $this->status === self::STATUS_REVOKED;
    }

    public function isAccepted(): bool
    {
        return $this->status === self::STATUS_ACCEPTED;
    }
}
