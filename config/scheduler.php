<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Queue Names
    |--------------------------------------------------------------------------
    |
    | Separate queue tiers prevent heavy notification bursts from blocking
    | round-robin assignment sweeps or core application jobs. Set these to
    | 'default' via env if running a single queue worker.
    |
    */
    'queues' => [
        'scheduler' => env('SCHEDULER_QUEUE', 'scheduler'),
        'notifications_high' => env('SCHEDULER_NOTIFICATIONS_HIGH_QUEUE', 'notifications-high'),
        'notifications_batch' => env('SCHEDULER_NOTIFICATIONS_BATCH_QUEUE', 'notifications-batch'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Throughput & Anti-Overwhelm Defaults
    |--------------------------------------------------------------------------
    */
    'default_batch_size' => (int) env('SCHEDULER_BATCH_SIZE', 100),
    'default_max_assignments_per_run' => (int) env('SCHEDULER_MAX_ASSIGNMENTS_PER_RUN', 1000),
    'default_digest_threshold' => (int) env('SCHEDULER_DIGEST_THRESHOLD', 3),
    'rate_limit_per_minute' => (int) env('SCHEDULER_MAIL_RATE_LIMIT_PER_MINUTE', 60),
    'bulk_insert_chunk_size' => 500,
    'lock_ttl_seconds' => 300,
];
