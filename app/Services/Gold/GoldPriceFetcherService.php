<?php

namespace App\Services\Gold;

use App\Services\Config\GlobalConfigProvider;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Exception;

use App\Services\Resilience\CircuitBreakerException;

class GoldPriceFetcherService
{
    public function __construct(private GlobalConfigProvider $configProvider) {}
    /**
     * Checks strict New York closing bell tracking (Friday 5pm -> Sunday 6pm).
     */
    public function isGoldMarketOpen(): bool
    {
        $now = Carbon::now('America/New_York');
        $day = $now->dayOfWeek; // 0=Sun, 6=Sat
        $hour = $now->hour;

        if ($day === 6) return false;                    
        if ($day === 0 && $hour < 18) return false;      
        if ($day === 5 && $hour >= 17) return false;     
        
        return true;
    }

    /**
     * Retrieve the full analytical block array mapping to exactly match parsing needs.
     */
    public function fetchDetailedGoldBlock(): array
    {
        // Check staleness and cached blocks based on opening hours bounds
        $response = Http::withHeaders([
            'x-access-token' => config('services.goldapi.key')
        ])->timeout(10)->get(config('services.goldapi.url', 'https://www.goldapi.io/api') . '/XAU/USD');

        if ($response->successful()) {
            $data = $response->json();
            
            if (!isset($data['price']) || !isset($data['price_gram_24k'])) {
                throw new Exception("GoldAPI unexpected struct response format.");
            }

            $currentPrice = (float) $data['price'];
            $previousPrice = Cache::get('gold:previous_spot_price');

            if ($previousPrice) {
                $percentageMove = abs(($currentPrice - $previousPrice) / $previousPrice) * 100;
                $threshold = $this->configProvider->getCircuitBreakerThreshold();

                if ($percentageMove > $threshold) {
                    $alertMsg = "AUTOMATED CIRCUIT BREAKER: Spot price moved " . round($percentageMove, 2) . "% (Threshold: {$threshold}%). Previous: {$previousPrice}, Current: {$currentPrice}.";
                    Log::critical($alertMsg);
                    
                    // Mark system as frozen globally in Cache
                    Cache::put('system:frozen', true, 3600);
                    
                    throw new Exception($alertMsg);
                }
            }

            Cache::put('gold:previous_spot_price', $currentPrice, 86400); // 24h memory
            Cache::put('gold:last_block', $data, config('gold-pricing.staleness_threshold', 600)); // 10 min TTL
            return $data;
        }

        if ($response->status() === 429) {
            Log::warning("GoldAPI Rate Limited implicitly during cycle.");
        }

        $response->throw();
    }
}
