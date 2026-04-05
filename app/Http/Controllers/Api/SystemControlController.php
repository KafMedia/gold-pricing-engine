<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SystemControlController extends Controller
{
    /**
     * Unfreeze the system remotely after a circuit breaker triggered error.
     */
    public function unfreeze(Request $request)
    {
        Cache::forget('system:frozen');
        
        // Log manual override action structurally
        \App\Models\CircuitBreakerLog::create([
            'event_type' => 'UNFREEZE',
            'trigger_value' => 'manual_api_call',
            'action_taken' => 'system_resumed_by_admin'
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'System successfully unfrozen. Worker will resume logic on next cycle.'
        ]);
    }
}
