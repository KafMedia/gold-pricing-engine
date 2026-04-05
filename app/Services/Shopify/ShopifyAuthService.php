<?php

namespace App\Services\Shopify;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Exception;

class ShopifyAuthService
{
    private string $domain;
    private string $clientId;
    private string $clientSecret;

    public function __construct()
    {
        $this->domain = config('services.shopify.domain');
        $this->clientId = config('services.shopify.client_id');
        $this->clientSecret = config('services.shopify.client_secret');
    }

    /**
     * Get a valid Admin API Access Token using Client Credentials Grant.
     * Caches the token in Redis to avoid redundant exchange calls.
     */
    public function getAccessToken(): string
    {
        $cacheKey = 'shopify:access_token';

        // 1. Check Cache
        $token = Cache::get($cacheKey);
        if ($token) {
            return $token;
        }

        // 2. Exchange Credentials for Token
        return $this->refreshAccessToken();
    }

    /**
     * Perform the actual OAuth exchange with Shopify.
     */
    private function refreshAccessToken(): string
    {
        if (empty($this->clientId) || empty($this->clientSecret)) {
            throw new Exception("Shopify Client ID or Secret is missing in configuration.");
        }

        $url = "https://{$this->domain}/admin/oauth/access_token";

        $response = Http::asForm()->post($url, [
            'grant_type' => 'client_credentials',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
        ]);

        if (!$response->successful()) {
            Log::error("Shopify OAuth Token Exchange Failed: " . $response->body());
            throw new Exception("Could not retrieve Shopify access token: " . $response->status());
        }

        $data = $response->json();
        $accessToken = $data['access_token'];
        $expiresIn = $data['expires_in'] ?? 86400; // Default to 24h if not provided

        // Cache with a 60-second safety buffer
        Cache::put('shopify:access_token', $accessToken, $expiresIn - 60);

        Log::info("Shopify Access Token refreshed successfully via Client Credentials Grant.");

        return $accessToken;
    }
}
