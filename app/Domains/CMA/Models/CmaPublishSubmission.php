<?php

declare(strict_types=1);

namespace App\Domains\CMA\Models;

use App\Domains\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class CmaPublishSubmission extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'cma_publish_submissions';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $fillable = [
        'uuid',
        'entity_type',
        'entity_id',
        'status',
        'submitted_by_user_id',
        'reviewed_by_user_id',
        'change_summary',
        'rejection_reason',
        'snapshot_data',
        'submitted_at',
        'reviewed_at',
        'published_at',
    ];

    protected $casts = [
        'snapshot_data' => 'array',
        'submitted_at' => 'immutable_datetime',
        'reviewed_at' => 'immutable_datetime',
        'published_at' => 'immutable_datetime',
    ];

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by_user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    public function isPending(): bool
    {
        return $this->status === 'pending_approval';
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }
}
