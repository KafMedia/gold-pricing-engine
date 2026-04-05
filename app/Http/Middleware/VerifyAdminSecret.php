<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class VerifyAdminSecret
{
    public function handle(Request $request, Closure $next)
    {
        $secret = config('services.admin.secret');
        
        if (!$secret || $request->header('X-Admin-Secret') !== $secret) {
            return response()->json(['error' => 'Unauthorized. Strictly guarded endpoint.'], 401);
        }

        // Potential IP Whitelisting can easily be stacked here
        $allowedIps = config('services.admin.allowed_ips', []);
        if (!empty($allowedIps) && !in_array($request->ip(), $allowedIps)) {
            return response()->json(['error' => 'IP Validation Failed.'], 403);
        }

        return $next($request);
    }
}
