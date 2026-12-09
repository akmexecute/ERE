<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Default Temporary Hold Duration (Minutes)
    |--------------------------------------------------------------------------
    |
    | Authoritative backend hold duration applied across checkout reservations,
    | property & land purchases, short stays, leasing/renting checkouts, and
    | developer unit reservations. Frontends display countdowns derived from
    | hold_expires_at but never extend the backend deadline.
    |
    */
    'hold_duration_minutes' => (int) env('INVENTORY_HOLD_DURATION_MINUTES', 15),

    /*
    |--------------------------------------------------------------------------
    | Short-Stay Preparation / Turnover Buffer (Days)
    |--------------------------------------------------------------------------
    */
    'stay_buffer_days' => (int) env('INVENTORY_STAY_BUFFER_DAYS', 0),

    /*
    |--------------------------------------------------------------------------
    | Automated Hold Expiration Cleanup Batch Size
    |--------------------------------------------------------------------------
    */
    'cleanup_batch_size' => (int) env('INVENTORY_CLEANUP_BATCH_SIZE', 100),
];
