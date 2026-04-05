<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ChaosTestingSimulator
{
    /**
     * A structural middleware intercepting outgoing calls (or API testing variants)
     * injecting severe latency bounds and random 500s/429s proving backoff metrics survive.
     */
    public function handle(Request $request, Closure $next)
    {
        if (env('ENABLE_CHAOS_ENGINE', false)) {
            $randomToken = rand(1, 100);

            if ($randomToken <= 5) {
                // 5% chance of HTTP 429 Shopify emulation
                return response()->json(['error' => 'Simulated Too Many Requests'], 429);
            }

            if ($randomToken <= 10) {
                // Additional 5% chance of severe unmapped 500 error API outage
                return response()->json(['error' => 'Simulated API Outage'], 500);
            }

            if ($randomToken <= 20) {
                // Additional 10% chance of extreme latency delay before responding
                usleep((rand(2000, 5000)) * 1000); // 2 to 5 seconds strict delay
            }
        }

        return $next($request);
    }
}
