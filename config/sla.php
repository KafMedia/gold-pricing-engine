<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Service Level Objectives (SLOs)
    |--------------------------------------------------------------------------
    |
    | Define the thresholds for system performance and reliability.
    |
    */

    'slo' => [
        'update_latency' => [
            'threshold_seconds' => 120, // Max delay for any variant update
            'target_percentage' => 99.5, // % of updates meeting threshold
        ],
        'error_rate' => [
            'threshold_percentage' => 1.0, // Max allowable failure rate
            'window_minutes' => 15,
        ],
        'availability' => [
            'uptime_threshold' => 99.9,
            'check_frequency_seconds' => 60,
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Alerting Thresholds
    |--------------------------------------------------------------------------
    */
    'alerts' => [
        'stale_price_seconds' => 600, // Trigger alert after 10 mins staleness
        'dlq_count_warning' => 50,   // Alert if DLQ size exceeds 50
        'circuit_breaker_open' => true,
    ]
];
