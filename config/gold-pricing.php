<?php

return [
    'margins' => [
        'chain'    => 8,
        'ring'     => 10,
        'bracelet' => 10,
        'earring'  => 12,
        'necklace' => 10,
        'pendant'  => 10,
        'coin'     => 3,
        'bar'      => 2,
        'default'  => 10,
    ],
    'rounding_rule' => 'ceil_to_5',  // ceil_to_5, ceil_to_10, nearest_1
    'currency' => 'AED',
    'currency_rate' => env('CURRENCY_RATE_AED', 3.6725),
    'poll_interval_market' => 60,     // seconds
    'poll_interval_offmarket' => 300,  // seconds
    'staleness_threshold' => 600,      // seconds (10 min)
    'circuit_breaker_percent' => 5.0,  // freeze on >5% move
    'price_change_threshold' => 0.10,  // USD -- skip update if spot moved less
    'SHADOW_MODE' => env('SHADOW_MODE', true),
];
