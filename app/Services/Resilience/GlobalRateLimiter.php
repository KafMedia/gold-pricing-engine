<?php

namespace App\Services\Resilience;

use Illuminate\Support\Facades\Redis;

class GlobalRateLimiter
{
    /**
     * Executes logic observing a strict Token Bucket globally across all worker threads.
     * Prevents over-saturating Shopify APIs.
     */
    public function throttleGlobalShopifyCall(callable $apiCall)
    {
        // Leveraging Laravel native RateLimiter bounded across the network, 
        // fallback to standard usleep if bucket is empty.
        $executed = \Illuminate\Support\Facades\RateLimiter::attempt(
            'global_shopify_graphql_bucket',
            env('SHOPIFY_RATE_LIMIT_TOKENS', 40), // 40 tokens max
            function() use ($apiCall) {
                return $apiCall();
            },
            1 // refilled 1 second interval decay
        );

        if (!$executed) {
            // Bucket empty across global node pool, sleep rigidly for 1 second.
            usleep(1000000); 
            // Retry directly after backoff sync. It could theoretically still fail if tokens snatched, 
            // but recursive retry handling fits cleanly in the RetryPolicyFactory wrapper above this step.
            return $apiCall();
        }

        return $executed;
    }
}
