<?php

declare(strict_types=1);

namespace App\Domains\Support\Models;

use App\Domains\User\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Stores public Contact Us & FAQ consultation inquiries submitted via the About Us hub.
 */
final class ContactInquiry extends Model
{
    use HasUuids;

    /**
     * Columns that receive UUID values on creation.
     *
     * @return array<int, string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'uuid',
        'inquiry_code',
        'user_id',
        'source',
        'name',
        'email',
        'phone',
        'topic',
        'desired_date',
        'desired_time',
        'message',
        'status',
        'ip_address',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'desired_date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
