<?php

namespace App\Services\Concurrency;

use Illuminate\Support\Str;

class CycleFingerprintValidator
{
    protected ?string $currentFingerprint = null;

    /**
     * Generate a new unique fingerprint for a cycle initialization.
     */
    public function generate(): string
    {
        $this->currentFingerprint = (string) Str::uuid();
        return $this->currentFingerprint;
    }

    /**
     * Retrieve the fingerprint context for the active cycle loop.
     */
    public function getCurrentFingerprint(): ?string
    {
        return $this->currentFingerprint;
    }
    
    /**
     * Set the fingerprint from an existing checkpoint resumed cycle.
     */
    public function setRestoredFingerprint(string $fingerprint): void
    {
        $this->currentFingerprint = $fingerprint;
    }
}
