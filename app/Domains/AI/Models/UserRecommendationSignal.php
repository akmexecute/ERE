<?php

declare(strict_types=1);

namespace App\Domains\AI\Models;

use App\Domains\Listing\Models\Listing;
use App\Domains\Property\Models\Property;
use App\Domains\User\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

final class UserRecommendationSignal extends Model
{
    public $timestamps = false;

    public const string SIGNAL_VIEW = 'view';

    public const string SIGNAL_FAVORITE = 'favorite';

    public const string SIGNAL_COLLECTION_ADD = 'collection_add';

    public const string SIGNAL_COMPARISON = 'comparison';

    public const string SIGNAL_INQUIRY = 'inquiry';

    public const string SIGNAL_VIEWING_REQUEST = 'viewing_request';

    public const string SIGNAL_OFFER = 'offer';

    protected $fillable = [
        'user_id',
        'property_id',
        'listing_id',
        'signal_type',
        'signal_weight',
        'city',
        'subcity',
        'property_type',
        'transaction_mode',
        'observed_price_etb',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'signal_weight' => 'decimal:2',
            'observed_price_etb' => 'decimal:2',
            'created_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function property(): BelongsTo
    {
        return $this->belongsTo(Property::class, 'property_id');
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'listing_id');
    }
}
