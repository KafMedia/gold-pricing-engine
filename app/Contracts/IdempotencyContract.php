<?php

namespace App\Contracts;

interface IdempotencyContract
{
    /**
     * Return a mathematically provable unique string combining the exact variant, cycle, and value constraints.
     */
    public function formulateKey(string $cycleFingerprint, string $variantId, float $newPrice): string;

    /**
     * Check if this exact payload has been executed against Shopify successfully.
     */
    public function isCompleted(string $idempotencyKey): bool;

    /**
     * Store the formal idempotency completion seal.
     */
    public function markCompleted(string $idempotencyKey): void;
}
