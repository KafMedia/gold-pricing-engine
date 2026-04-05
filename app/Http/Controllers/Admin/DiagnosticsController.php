<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Gold\GoldPriceFetcherService;
use App\Services\Shopify\ShopifyAuthService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Exception;

class DiagnosticsController extends Controller
{
    /**
     * Test the GoldAPI.io connection and authentication.
     */
    public function testGold(GoldPriceFetcherService $fetcher)
    {
        try {
            $data = $fetcher->fetchDetailedGoldBlock();
            return response()->json([
                'success' => true,
                'message' => 'GoldAPI Connected Successfully!',
                'data' => 'Spot Price: $' . number_format($data['price'], 2) . ' USD'
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'GoldAPI Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test the Shopify Admin API connection and authentication.
     */
    public function testShopify(ShopifyAuthService $auth)
    {
        try {
            $token = $auth->getAccessToken();
            $url = config('services.shopify.url');

            $response = Http::withHeaders([
                'X-Shopify-Access-Token' => $token,
                'Content-Type' => 'application/json'
            ])->post($url, [
                'query' => '{ shop { name contactEmail } }'
            ]);

            if (!$response->successful()) {
                throw new Exception("Shopify API responded with status " . $response->status());
            }

            $data = $response->json();
            if (isset($data['errors'])) {
                throw new Exception("Shopify Error: " . ($data['errors'][0]['message'] ?? 'Unknown GraphQL Error'));
            }

            $shopName = $data['data']['shop']['name'];
            return response()->json([
                'success' => true,
                'message' => 'Shopify Connected Successfully!',
                'data' => "Store: {$shopName}"
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Shopify Error: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Test Infrastructure (Database & Redis).
     */
    public function testSystem()
    {
        $report = [];

        // 1. Database
        try {
            DB::connection()->getPdo();
            $report['database'] = '✅ Connected';
        } catch (Exception $e) {
            $report['database'] = '❌ Failed: ' . $e->getMessage();
        }

        // 2. Redis
        try {
            Cache::put('diag_test', 'true', 5);
            if (Cache::get('diag_test') === 'true') {
                $report['redis'] = '✅ Connected';
            } else {
                throw new Exception("Redis wrote but could not read value.");
            }
        } catch (Exception $e) {
            $report['redis'] = '❌ Failed: ' . $e->getMessage();
        }

        $allOk = !str_contains($report['database'], '❌') && !str_contains($report['redis'], '❌');

        return response()->json([
            'success' => $allOk,
            'message' => $allOk ? 'Infrastructure Healthy' : 'Infrastructure Degraded',
            'data' => $report
        ], $allOk ? 200 : 500);
    }
}
