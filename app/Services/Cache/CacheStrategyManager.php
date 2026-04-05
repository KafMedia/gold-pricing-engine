<?php

namespace App\Services\Cache;

use Illuminate\Support\Facades\Cache;

class CacheStrategyManager
{
    /**
     * Hot Cache strategy for idempotency hashing mapping to avoid repeated Shopify API calls.
     */
    public function isVariantIdempotent(string $variantGid, string $hashPayload): bool
    {
        $cacheKey = "idempotency:variant:{$variantGid}";
        
        $existingHash = Cache::get($cacheKey);
        
        if ($existingHash === $hashPayload) {
            return true; // Payload exact match, skip execution.
        }

        return false;
    }

    /**
     * Save the exact hash execution.
     */
    public function markVariantIdempotent(string $variantGid, string $hashPayload): void
    {
        $cacheKey = "idempotency:variant:{$variantGid}";
        Cache::put($cacheKey, $hashPayload, 3600); // Expiry 1 hour
    }

    public function getCachedProducts(): ?array
    {
        return Cache::get('shopify:products');
    }

    public function setCachedProducts(array $products): void
    {
        // Cache whole product base for 5 mins
        Cache::put('shopify:products', $products, 300);
    }
}
