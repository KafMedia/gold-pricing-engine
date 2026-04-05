<?php

namespace App\Services\Shopify;

use App\Services\Resilience\BackpressureController;
use Illuminate\Support\Facades\Http;
use Exception;

class ShopifyUpdateService
{
    public function __construct(
        private BackpressureController $backpressure,
        private ShopifyAuthService $auth
    ) {}

    public function fetchDynamicProducts(?string $cursor = null): array
    {
        $payload = [
            'query' => '
                query FetchDynamicProducts($cursor: String) {
                    products(first: 50, after: $cursor, query: "metafields.gold.pricing_mode:dynamic") {
                        edges {
                            node {
                                id
                                metafields(first: 20, namespace: "gold") { edges { node { key value type } } }
                                variants(first: 100) {
                                    edges {
                                        node {
                                            id price
                                            metafields(first: 10, namespace: "gold") { edges { node { key value type } } }
                                        }
                                    }
                                }
                            }
                        }
                        pageInfo { hasNextPage endCursor }
                    }
                }
            ',
            'variables' => ['cursor' => $cursor]
        ];

        return $this->executeGraphql($payload);
    }

    public function bulkUpdateVariants(string $productId, array $variantsInput): array
    {
        $payload = [
            'query' => '
                mutation ProductVariantsBulkUpdate($productId: ID!, $variants: [ProductVariantsBulkInput!]!) {
                    productVariantsBulkUpdate(productId: $productId, variants: $variants) {
                        productVariants { id price }
                        userErrors { field message }
                    }
                }
            ',
            'variables' => [
                'productId' => $productId,
                'variants' => $variantsInput
            ]
        ];

        $response = $this->executeGraphql($payload);
        $errors = $response['data']['productVariantsBulkUpdate']['userErrors'] ?? [];
        
        return [
            'status' => empty($errors) ? 'success' : 'partial_error',
            'errors' => $errors
        ];
    }

    public function bulkUpdateMetafields(array $metafieldsInput): array
    {
        $payload = [
            'query' => '
                mutation MetafieldsSet($metafields: [MetafieldsSetInput!]!) {
                    metafieldsSet(metafields: $metafields) {
                        metafields { id namespace key value }
                        userErrors { field message }
                    }
                }
            ',
            'variables' => [
                'metafields' => $metafieldsInput
            ]
        ];
        
        $response = $this->executeGraphql($payload);
        $errors = $response['data']['metafieldsSet']['userErrors'] ?? [];
        
        return [
            'status' => empty($errors) ? 'success' : 'partial_error',
            'errors' => $errors
        ];
    }

    private function executeGraphql(array $payload): array
    {
        $url = config('services.shopify.url');
        $token = $this->auth->getAccessToken();

        $start = microtime(true);
        $res = Http::withHeaders(['X-Shopify-Access-Token' => $token, 'Content-Type' => 'application/json'])->post($url, $payload);
        $this->backpressure->recordApiLatency(microtime(true) - $start);

        if (!$res->successful()) { 
            $res->throw(); 
        }

        $cost = $res->json('extensions.cost.throttleStatus.currentlyAvailable', 1000);
        if ($cost < 100) {
            usleep(2000000);
        }

        return $res->json();
    }
}
