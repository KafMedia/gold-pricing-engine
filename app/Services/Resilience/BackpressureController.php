<?php

namespace App\Services\Resilience;

use Illuminate\Support\Facades\Cache;

class BackpressureController
{
    const BASE_THROTTLE_SLEEP = 500; // ms

    /**
     * Dynamically request sleep time based on rolling latency.
     */
    public function getDynamicThrottleSleep(): int
    {
        $latencyMetric = Cache::get('metrics:rolling_api_latency', 0.5); // stored in seconds
        
        if ($latencyMetric > 3.0) {
            // High external pressure. Apply tight backpressure padding.
            return 3000;
        }

        if ($latencyMetric > 1.5) {
            return 1500;
        }

        return self::BASE_THROTTLE_SLEEP;
    }

    /**
     * Register a latency timing for the system to adapt to.
     */
    public function recordApiLatency(float $timeInSeconds): void
    {
        // Simple rolling average mapping approach
        $current = Cache::get('metrics:rolling_api_latency', $timeInSeconds);
        $newAvg = ($current * 0.8) + ($timeInSeconds * 0.2); // 80% decay momentum smooth
        
        Cache::put('metrics:rolling_api_latency', $newAvg, 300);
    }
}
