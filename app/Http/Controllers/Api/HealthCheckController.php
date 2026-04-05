<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Concurrency\DistributedLockManager;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Exception;

class HealthCheckController extends Controller
{
    /**
     * Highly specific multi-service availability ping.
     */
    public function ping(DistributedLockManager $lockManager)
    {
        $status = 'healthy';
        $components = [];

        try {
            DB::connection()->getPdo();
            $components['database'] = 'ok';
        } catch (Exception $e) {
            $components['database'] = 'failed';
            $status = 'degraded';
        }

        try {
            Cache::put('ping', 'pong', 10);
            $components['redis'] = 'ok';
        } catch (Exception $e) {
            $components['redis'] = 'failed';
            $status = 'degraded';
        }

        $sli = $this->getSliCompliance();
        if ($sli['update_delay'] > config('sla.slo.update_latency.threshold_seconds')) {
            $status = 'degraded';
        }

        return response()->json([
            'status' => $status,
            'timestamp' => now()->toIso8601String(),
            'components' => $components,
            'sli' => $sli,
            'features' => [
                'worker_locked' => $lockManager->isLocked(),
                'chaos_mode' => Cache::get('chaos:mode', 'off'),
            ]
        ], $status === 'healthy' ? 200 : 503);
    }

    private function getSliCompliance(): array
    {
        $lastUpdate = DB::table('price_update_logs')->latest('created_at')->first();
        $delay = $lastUpdate ? now()->diffInSeconds($lastUpdate->created_at) : 0;
        
        $errorCount = DB::table('dead_letter_queues')
            ->where('created_at', '>', now()->subMinutes(config('sla.slo.error_rate.window_minutes', 15)))
            ->count();

        return [
            'update_delay' => $delay,
            'recent_errors' => $errorCount,
            'compliance' => [
                'update_latency_ok' => $delay <= config('sla.slo.update_latency.threshold_seconds'),
                'error_rate_ok' => $errorCount < 10, // Assuming 10 as absolute limit for window
            ]
        ];
    }
}
