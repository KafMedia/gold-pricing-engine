<?php

namespace App\Services\Resilience;

use Exception;
use Illuminate\Support\Facades\Log;

class RetryPolicyFactory
{
    /**
     * Factory execution yielding specific delays per distinct domain endpoint.
     */
    public function executeWithPolicy(string $serviceType, callable $action)
    {
        $this->applyChaosMonkey($serviceType);

        $policy = $this->getPolicyDefinition($serviceType);

        for ($attempt = 1; $attempt <= $policy['max_retries']; $attempt++) {
            try {
                return $action();
            } catch (Exception $e) {
                if ($attempt === $policy['max_retries']) {
                    Log::critical("{$serviceType} strict retry policy exhausted: " . $e->getMessage());
                    throw $e;
                }

                $delay = $this->calculateBackoff($policy, $attempt, $e);
                usleep($delay * 1000);
            }
        }
    }

    private function getPolicyDefinition(string $type): array
    {
        return match ($type) {
            'shopify' => ['max_retries' => 4, 'base_delay' => 1500, 'type' => 'exponential_jitter'],
            'gold_api' => ['max_retries' => 6, 'base_delay' => 500,  'type' => 'exponential_jitter'],
            'database' => ['max_retries' => 3, 'base_delay' => 100,  'type' => 'linear'],
            default =>    ['max_retries' => 3, 'base_delay' => 1000, 'type' => 'exponential_jitter'],
        };
    }

    private function calculateBackoff(array $policy, int $attempt, Exception $e): int
    {
        if (str_contains($e->getMessage(), '429') || str_contains($e->getMessage(), 'Too Many Requests')) {
            // Aggressive immediate extension for known throttle blocks
            return $policy['base_delay'] * ($attempt * 2);
        }

        if ($policy['type'] === 'linear') {
            return $policy['base_delay'] * $attempt;
        }

        // Exponential backoff + specific jitter logic
        return ($policy['base_delay'] * pow(2, $attempt - 1)) + rand(100, 400);
    }

    private function applyChaosMonkey(string $serviceType): void
    {
        if (!app()->environment('production') || env('ENABLE_CHAOS_ENGINE', false)) {
            $chaosMode = \Illuminate\Support\Facades\Redis::get('chaos:mode');

            if ($chaosMode === 'redis_outage' && $serviceType === 'database') {
                throw new Exception("Simulated Redis/Database Outage (Chaos Monkey)");
            }

            if ($chaosMode === 'shopify_429' && $serviceType === 'shopify') {
                throw new Exception("Simulated Shopify HTTP 429 (Chaos Monkey)", 429);
            }

            if ($chaosMode === 'gold_500' && $serviceType === 'gold_api') {
                throw new Exception("Simulated GoldAPI HTTP 500 (Chaos Monkey)", 500);
            }

            if ($chaosMode === 'latency_spike') {
                usleep(rand(1000, 3000) * 1000); // 1-3s forced latency
            }
        }
    }
}
