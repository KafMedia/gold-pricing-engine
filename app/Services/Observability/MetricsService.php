<?php

namespace App\Services\Observability;

use Illuminate\Support\Facades\Cache;

class MetricsService
{
    /**
     * Increment an internal metric counter dynamically.
     */
    public function increment(string $key): void
    {
        if (!Cache::has("metrics:{$key}")) {
            Cache::put("metrics:{$key}", 0, 86400); // Expiry 1 day
        }
        
        Cache::increment("metrics:{$key}");
    }

    /**
     * Set explicit discrete gauge stats.
     */
    public function setGauge(string $key, $value): void
    {
        Cache::put("metrics:gauge:{$key}", $value, 86400);
    }
    
    /**
     * Extract all for export to /metrics format
     */
    public function dumpAllForPrometheus(): string
    {
        return "# Prometheus metrics format placeholder";
    }
}
