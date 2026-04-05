<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Config\EnvManager;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Log;

class SettingsController extends Controller
{
    private EnvManager $env;

    public function __construct(EnvManager $env)
    {
        $this->env = $env;
    }

    /**
     * Show the Login form.
     */
    public function loginIndex()
    {
        return view('admin.login');
    }

    /**
     * Validate the admin password and set session.
     */
    public function loginSave(Request $request)
    {
        $secret = config('services.admin.secret');
        $input = $request->input('password');

        if ($input === $secret) {
            $request->session()->put('admin_authenticated', true);
            return redirect()->route('admin.settings.index');
        }

        return back()->withErrors(['password' => 'Invalid Secret Key. Request Denied.']);
    }

    /**
     * Show the Dashboard Settings form.
     */
    public function dashboardIndex()
    {
        $settings = [
            // Engine & APIs
            'SHADOW_MODE' => $this->env->get('SHADOW_MODE') === 'true',
            'SHOPIFY_STORE_URL' => $this->env->get('SHOPIFY_STORE_URL'),
            'SHOPIFY_CLIENT_ID' => $this->env->get('SHOPIFY_CLIENT_ID'),
            'SHOPIFY_CLIENT_SECRET' => $this->env->get('SHOPIFY_CLIENT_SECRET'),
            'GOLDAPI_KEY' => $this->env->get('GOLDAPI_KEY'),
            'SHOPIFY_API_VERSION' => $this->env->get('SHOPIFY_API_VERSION'),
            'SHOPIFY_RATE_LIMIT_TOKENS' => $this->env->get('SHOPIFY_RATE_LIMIT_TOKENS'),
            
            // Currencies
            'CURRENCY_RATE_AED' => $this->env->get('CURRENCY_RATE_AED'),
            'CURRENCY_RATE_QAR' => $this->env->get('CURRENCY_RATE_QAR'),
            'CURRENCY_RATE_SAR' => $this->env->get('CURRENCY_RATE_SAR'),
            'STORE_CURRENCY' => $this->env->get('STORE_CURRENCY'),
            
            // Database
            'DB_HOST' => $this->env->get('DB_HOST'),
            'DB_PORT' => $this->env->get('DB_PORT'),
            'DB_DATABASE' => $this->env->get('DB_DATABASE'),
            'DB_USERNAME' => $this->env->get('DB_USERNAME'),
            'DB_PASSWORD' => $this->env->get('DB_PASSWORD'),
            
            // Redis & Cache
            'REDIS_HOST' => $this->env->get('REDIS_HOST'),
            'REDIS_PORT' => $this->env->get('REDIS_PORT'),
            'REDIS_PASSWORD' => $this->env->get('REDIS_PASSWORD'),
            'REDIS_CLIENT' => $this->env->get('REDIS_CLIENT'),
            'CACHE_STORE' => $this->env->get('CACHE_STORE'),
            'SESSION_DRIVER' => $this->env->get('SESSION_DRIVER'),
            
            // App & Security
            'APP_NAME' => $this->env->get('APP_NAME'),
            'APP_ENV' => $this->env->get('APP_ENV'),
            'APP_DEBUG' => $this->env->get('APP_DEBUG') === 'true',
            'APP_URL' => $this->env->get('APP_URL'),
            'ADMIN_PREFIX' => $this->env->get('ADMIN_PREFIX'),
            'ADMIN_SECRET' => $this->env->get('ADMIN_SECRET'),
            'ADMIN_ALLOWED_IPS' => $this->env->get('ADMIN_ALLOWED_IPS'),
            'LOG_SLACK_WEBHOOK_URL' => $this->env->get('LOG_SLACK_WEBHOOK_URL'),
        ];

        return view('admin.settings', compact('settings'));
    }

    /**
     * Persist .env changes and refresh the system.
     */
    public function dashboardSave(Request $request)
    {
        $data = $request->validate([
            // Engine & APIs
            'SHADOW_MODE' => 'required|string|in:true,false',
            'SHOPIFY_STORE_URL' => 'required|string',
            'SHOPIFY_CLIENT_ID' => 'required|string',
            'SHOPIFY_CLIENT_SECRET' => 'required|string',
            'GOLDAPI_KEY' => 'required|string',
            'SHOPIFY_API_VERSION' => 'required|string',
            'SHOPIFY_RATE_LIMIT_TOKENS' => 'required|integer',

            // Currencies
            'CURRENCY_RATE_AED' => 'required|numeric',
            'CURRENCY_RATE_QAR' => 'required|numeric',
            'CURRENCY_RATE_SAR' => 'required|numeric',
            'STORE_CURRENCY' => 'required|string|size:3',

            // Database
            'DB_HOST' => 'required|string',
            'DB_PORT' => 'required|integer',
            'DB_DATABASE' => 'required|string',
            'DB_USERNAME' => 'required|string',
            'DB_PASSWORD' => 'nullable|string',

            // Redis & Cache
            'REDIS_HOST' => 'required|string',
            'REDIS_PORT' => 'required|integer',
            'REDIS_PASSWORD' => 'nullable|string',
            'REDIS_CLIENT' => 'required|string|in:phpredis,predis',
            'CACHE_STORE' => 'required|string|in:redis,file,database,array',
            'SESSION_DRIVER' => 'required|string|in:redis,file,database,cookie',

            // App & Security
            'APP_NAME' => 'required|string',
            'APP_ENV' => 'required|string|in:local,production',
            'APP_DEBUG' => 'required|string|in:true,false',
            'APP_URL' => 'required|url',
            'ADMIN_PREFIX' => 'required|string|min:3|alpha_dash',
            'ADMIN_SECRET' => 'required|string',
            'ADMIN_ALLOWED_IPS' => 'nullable|string',
            'LOG_SLACK_WEBHOOK_URL' => 'nullable|url',
        ]);

        try {
            $this->env->update($data);

            // Instant lifecycle refresh
            Artisan::call('config:clear');
            Artisan::call('cache:clear');

            Log::info("Admin Settings updated via Web Dashboard.");

            return back()->with('success', 'Configuration updated successfully. Engine re-synced.');
        } catch (\Exception $e) {
            Log::error("Web Dashboard Update Failed: " . $e->getMessage());
            return back()->withErrors(['error' => 'Critical I/O Failure: ' . $e->getMessage()]);
        }
    }

    /**
     * Terminate session.
     */
    public function logout(Request $request)
    {
        $request->session()->forget('admin_authenticated');
        return redirect()->route('admin.login.index');
    }
}
