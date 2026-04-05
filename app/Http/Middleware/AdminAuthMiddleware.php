<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AdminAuthMiddleware
{
    /**
     * Handle an incoming request.
     * We use a simple session-based authentication anchored to the ADMIN_SECRET.
     */
    public function handle(Request $request, Closure $next)
    {
        if (!$request->session()->get('admin_authenticated')) {
            return redirect()->route('admin.login.index');
        }

        // Optional IP Whitelisting can easily be stacked here
        $allowedIps = config('services.admin.allowed_ips', []);
        if (!empty($allowedIps) && !in_array($request->ip(), $allowedIps)) {
            abort(403, 'Unauthorized IP Address.');
        }

        return $next($request);
    }
}
