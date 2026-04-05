<?php

namespace App\Services\State;

use Illuminate\Support\Facades\Cache;
use Exception;

class PricingStateMachine
{
    const STATE_INIT = 'INIT';
    const STATE_FETCHED = 'FETCHED';
    const STATE_CALCULATED = 'CALCULATED';
    const STATE_QUEUED_FOR_SHOPIFY = 'QUEUED_FOR_SHOPIFY';
    const STATE_APPLIED = 'APPLIED';
    const STATE_FAILED = 'FAILED';

    private const VALID_TRANSITIONS = [
        self::STATE_INIT => [self::STATE_FETCHED, self::STATE_FAILED],
        self::STATE_FETCHED => [self::STATE_CALCULATED, self::STATE_FAILED],
        self::STATE_CALCULATED => [self::STATE_QUEUED_FOR_SHOPIFY, self::STATE_FAILED],
        self::STATE_QUEUED_FOR_SHOPIFY => [self::STATE_APPLIED, self::STATE_FAILED],
        self::STATE_APPLIED => [], // Terminal state
        self::STATE_FAILED => []   // Terminal state
    ];

    protected string $fingerprint;

    public function __construct(string $fingerprint)
    {
        $this->fingerprint = $fingerprint;
        $this->initialize();
    }

    protected function getStorageKey(): string
    {
        return "state_machine_strict:{$this->fingerprint}";
    }

    protected function initialize(): void
    {
        if (!Cache::has($this->getStorageKey())) {
            $this->forceTransition(self::STATE_INIT, []);
        }
    }

    /**
     * Transition the state machine strictly respecting linear flows.
     */
    public function transitionTo(string $newState, array $context = []): void
    {
        $currentStateData = $this->getCurrentState();
        $currentState = $currentStateData['state'] ?? self::STATE_INIT;

        if (!in_array($newState, self::VALID_TRANSITIONS[$currentState])) {
            throw new Exception("Illegal state transition from {$currentState} to {$newState}");
        }

        $this->forceTransition($newState, array_merge($currentStateData['context'] ?? [], $context));
    }

    private function forceTransition(string $state, array $context): void
    {
        Cache::put($this->getStorageKey(), [
            'state' => $state,
            'context' => $context,
            'timestamp' => now()->toDateTimeString()
        ], 3600);
    }

    public function getCurrentState(): ?array
    {
        return Cache::get($this->getStorageKey());
    }

    public function terminate(): void
    {
        Cache::forget($this->getStorageKey());
    }
}
