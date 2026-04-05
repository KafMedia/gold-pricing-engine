<?php

namespace App\Services\Concurrency;

use Illuminate\Support\Facades\Cache;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Log;

class DistributedLockManager
{
    const LOCK_NAME = 'gold_pricing_cycle_lock';
    const LOCK_SECONDS = 300; // 5 minute maximum lock TTL

    protected $lock;

    /**
     * Attempt to acquire a distributed mutex lock for the cycle.
     * Returns true if acquired, false if a worker is already running a cycle.
     */
    public function acquireLock(): bool
    {
        $this->lock = Cache::lock(self::LOCK_NAME, self::LOCK_SECONDS);

        if ($this->lock->get()) {
            return true;
        }

        return false;
    }

    /**
     * Release the currently held mutex.
     */
    public function releaseLock(): void
    {
        if ($this->lock) {
            $this->lock->release();
        }
        // Force cleanup if not holding instance state
        Cache::lock(self::LOCK_NAME)->forceRelease();
    }
    
    /**
     * Check if locked without acquiring.
     */
    public function isLocked(): bool
    {
        $checkLock = Cache::lock(self::LOCK_NAME);
        $acquired = $checkLock->get();
        if ($acquired) {
            $checkLock->release();
            return false; // It wasn't locked previously
        }
        return true; // Someone else holds it
    }
}
