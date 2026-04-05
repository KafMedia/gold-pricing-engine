<?php

namespace App\Services\Config;

use Illuminate\Support\Facades\Cache;

class GlobalConfigProvider
{
    /**
     * Get a configuration value with the strict priority:
     * 1. Database/Cache Override
     * 2. Environment Variable
     * 3. Fallback Default
     */
    public function get(string $key, $default = null)
    {
        // For Enterprise Grade, we first check if there is an active override in Cache
        // Normally this would be joined with a DB settings table.
        $cacheKey = "config_override:{$key}";
        
        if (Cache::has($cacheKey)) {
            return Cache::get($cacheKey);
        }

        // Fallback to strict environment variable (native config resolving)
        return config($key, env($key, $default));
    }

    /**
     * Retrieve the circuit breaker percentage threshold.
     */
    public function getCircuitBreakerThreshold(): float
    {
        return (float) $this->get('gold.circuit_breaker_percentage', 5.0);
    }

    /**
     * Retrieve the minimum price delta required to trigger an actual Shopify update.
     */
    public function getMinimumPriceDelta(): float
    {
        return (float) $this->get('gold.minimum_price_delta', 0.10);
    }

    /**
     * Check if we are running in Shadow Mode (Dry-run).
     */
    public function isShadowMode(): bool
    {
        return (bool) $this->get('SHADOW_MODE', true);
    }
}
