<?php

declare(strict_types=1);

namespace App\Domains\CMA\Models;

use App\Domains\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class CmaTheme extends Model
{
    use HasFactory, HasUuids;

    protected $table = 'cma_themes';

    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    protected $fillable = [
        'uuid',
        'name',
        'scope',
        'scope_id',
        'status',
        'version',
        'is_active',
        'tokens_json',
        'created_by_user_id',
        'approved_by_user_id',
        'published_at',
    ];

    protected $casts = [
        'version' => 'integer',
        'is_active' => 'boolean',
        'tokens_json' => 'array',
        'published_at' => 'immutable_datetime',
    ];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by_user_id');
    }

    public function getToken(string $key, mixed $default = null): mixed
    {
        return data_get($this->tokens_json, $key, $default);
    }
}
