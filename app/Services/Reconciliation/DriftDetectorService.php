<?php

namespace App\Services\Reconciliation;

use App\Services\Config\GlobalConfigProvider;
use Illuminate\Support\Facades\Http;
use Exception;
use Illuminate\Support\Facades\Log;

class DriftDetectorService
{
    public function __construct(
        private GlobalConfigProvider $config,
        private \App\Services\Shopify\ShopifyAuthService $auth
    ) {}

    /**
     * Executes an isolated independent API GET pulling the LIVE Shopify price.
     * Compares it structurally to the recently calculated exact db log.
     * Will throw a critical alert logic if the calculation does not mathematically match the physical reality deployed.
     */
    public function verifyVariantIntegrity(string $variantGid, float $expectedComputedPrice): bool
    {
        $response = Http::withHeaders([
            'X-Shopify-Access-Token' => $this->auth->getAccessToken()
        ])->post(config('services.shopify.url'), [
            'query' => '
                query getVariantPrice($id: ID!) {
                    productVariant(id: $id) {
                        price
                    }
                }
            ',
            'variables' => [
                'id' => $variantGid
            ]
        ]);

        if ($response->successful()) {
            $livePriceStr = $response->json('data.productVariant.price');
            $livePrice = (float) $livePriceStr;

            if (abs($livePrice - $expectedComputedPrice) > 0.01) { // Floating point integrity check allowance
                $alertMsg = "CRITICAL DRIFT DETECTED. Variant {$variantGid} expects {$expectedComputedPrice} but Shopify live is evaluating at {$livePrice}.";
                Log::critical($alertMsg);
                // System freeze logic could be triggered programmatically here using Cache or Orchestrator constraints.
                return false;
            }

            return true;
        }

        throw new Exception("Drift Detector failed to assert API endpoint. Response: " . $response->body());
    }
}
