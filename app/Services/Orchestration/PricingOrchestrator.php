<?php

namespace App\Services\Orchestration;

use App\Services\Gold\GoldPriceFetcherService;
use App\Services\Pricing\PriceCalculatorService;
use App\Services\Shopify\ShopifyUpdateService;
use App\Services\Resilience\GlobalRateLimiter;
use App\Services\Resilience\RetryPolicyFactory;
use App\Services\Reconciliation\DriftDetectorService;
use App\Services\Traceability\CorrelationManager;
use App\Services\State\PricingStateMachine;
use App\Services\Queues\DeadLetterQueueService;
use App\Services\Observability\BatchedLoggerService;
use App\Models\PriceUpdateLog;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;
use Exception;

class PricingOrchestrator
{
    public function __construct(
        private GoldPriceFetcherService $fetcher,
        private PriceCalculatorService $calculator,
        private ShopifyUpdateService $shopify,
        private GlobalRateLimiter $rateLimiter,
        private RetryPolicyFactory $retryFactory,
        private DriftDetectorService $driftDetector,
        private DeadLetterQueueService $dlq,
        private BatchedLoggerService $logger,
        private GlobalConfigProvider $configProvider
    ) {}

    public function processCycle(PricingStateMachine $stateMachine): void
    {
        $traceId = CorrelationManager::startTrace();
        Log::info("[Trace: {$traceId}] Commencing Spec-Compliant Pricing Cycle.");

        try {
            $stateMachine->transitionTo(PricingStateMachine::STATE_FETCHED);
            
            $goldBlock = $this->retryFactory->executeWithPolicy('gold_api', fn() => $this->fetcher->fetchDetailedGoldBlock());

            $stateMachine->transitionTo(PricingStateMachine::STATE_CALCULATED, ['spot_usd' => $goldBlock['price']]);
            
            $currencyRate = (float) config('gold-pricing.currency_rate');

            $stateMachine->transitionTo(PricingStateMachine::STATE_QUEUED_FOR_SHOPIFY);

            $this->processPaginatedShopifySync($goldBlock, $currencyRate);
            $this->updateShopLevelTickerMetafields($goldBlock, $currencyRate);

            $this->logger->flush();

            $stateMachine->transitionTo(PricingStateMachine::STATE_APPLIED);
            $stateMachine->terminate();

            // Increment cycle success metric
            Redis::incr('gold_engine:metrics:cycle_success_total');
            Redis::set('gold_engine:metrics:last_successful_cycle_at', now()->toDateTimeString());

        } catch (Exception $e) {
            // Increment cycle failure metric
            Redis::incr('gold_engine:metrics:cycle_failure_total');

            $stateMachine->transitionTo(PricingStateMachine::STATE_FAILED, ['error' => $e->getMessage()]);
            Log::error("[Trace: {$traceId}] Financial Cycle Fatal Abort: {$e->getMessage()}");
            throw $e;
        } finally {
            CorrelationManager::clear();
        }
    }

    private function processPaginatedShopifySync(array $goldBlock, float $currencyRate): void
    {
        $cursor = null;
        $hasNextPage = true;

        while ($hasNextPage) {
            $shopData = $this->rateLimiter->throttleGlobalShopifyCall(function() use ($cursor) {
                return $this->retryFactory->executeWithPolicy('shopify', function() use ($cursor) {
                    return $this->shopify->fetchDynamicProducts($cursor);
                });
            });

            $products = $shopData['data']['products']['edges'] ?? [];
            $pageInfo = $shopData['data']['products']['pageInfo'] ?? ['hasNextPage' => false];
            
            foreach ($products as $edge) {
                $product = $edge['node'];
                $this->processProductBulkBlock($product, $goldBlock, $currencyRate);
            }

            $hasNextPage = $pageInfo['hasNextPage'] ?? false;
            $cursor = $pageInfo['endCursor'] ?? null;
        }
    }

    private function processProductBulkBlock(array $productNode, array $goldBlock, float $currencyRate): void
    {
        $productGid = $productNode['id'];
        $productScopeMetafields = $this->flattenMeta($productNode['metafields']['edges'] ?? []);

        $variantMutations = [];
        $metafieldMutations = [];

        foreach (($productNode['variants']['edges'] ?? []) as $vEdge) {
            $variant = $vEdge['node'];
            $variantScopeMetafields = $this->flattenMeta($variant['metafields']['edges'] ?? []);
            $combinedMeta = array_merge($productScopeMetafields, $variantScopeMetafields);
            
            try {
                $calc = $this->calculator->calculate($goldBlock, $combinedMeta, $currencyRate);
                $oldPrice = (string) $variant['price'];
                $newPrice = (string) $calc['calculated_price'];

                $delta = abs((float)$newPrice - (float)$oldPrice);
                $threshold = $this->configProvider->getMinimumPriceDelta();

                if ($delta >= $threshold) {
                    $variantMutations[] = [
                        'id' => $variant['id'],
                        'price' => $newPrice
                    ];

                    $metafieldMutations[] = ['ownerId' => $variant['id'], 'namespace' => 'gold', 'key' => 'calculated_gold_value', 'value' => (string)$calc['gold_value'], 'type' => 'number_decimal'];
                    $metafieldMutations[] = ['ownerId' => $variant['id'], 'namespace' => 'gold', 'key' => 'calculated_making_charge', 'value' => (string)$calc['making_charge'], 'type' => 'number_decimal'];
                    
                    $this->logger->recordPriceUpdate([
                        'variant_gid' => $variant['id'], 
                        'product_gid' => $productGid, 
                        'old_price' => $oldPrice, 
                        'new_price' => $newPrice, 
                        'spot_usd' => $calc['spot_used'], 
                        'gold_value' => $calc['gold_value'], 
                        'making_charge' => $calc['making_charge'], 
                        'formula_version' => $calc['formula_version'], 
                        'cycle_fingerprint' => CorrelationManager::getTraceId()
                    ]);
                } else {
                    Log::debug("Skipping update for variant {$variant['id']} as delta {$delta} is below threshold {$threshold}.");
                }

            } catch (Exception $e) {
                $this->dlq->push('shopify_variant_update', $variant, $e, CorrelationManager::getTraceId());
            }
        }

        if (!empty($variantMutations) && !config('gold-pricing.SHADOW_MODE', true)) {
            $result = $this->rateLimiter->throttleGlobalShopifyCall(fn() => $this->shopify->bulkUpdateVariants($productGid, $variantMutations));
            
            if ($result['status'] === 'partial_error') {
                $this->handlePartialBatchFailures($result['errors'], $variantMutations, 'shopify_variant_update');
            }
        }

        if (!empty($metafieldMutations) && !config('gold-pricing.SHADOW_MODE', true)) {
            $result = $this->rateLimiter->throttleGlobalShopifyCall(fn() => $this->shopify->bulkUpdateMetafields($metafieldMutations));
            
            if ($result['status'] === 'partial_error') {
                 $this->handlePartialBatchFailures($result['errors'], $metafieldMutations, 'shopify_metafield_update');
            }
        }
    }

    private function handlePartialBatchFailures(array $shopifyErrors, array $mutationPayloads, string $dlqType): void
    {
        Log::warning("[Trace: " . CorrelationManager::getTraceId() . "] Partial Batch Update Failure inside Shopify limits.");

        foreach ($shopifyErrors as $error) {
            // Shopify userErrors field format usually identifies the exact array index: ["variants", 0, "price"]
            $index = null;
            if (isset($error['field']) && count($error['field']) > 1) {
                $index = $error['field'][1]; // Safely targeting the mutated element
            }

            if ($index !== null && isset($mutationPayloads[$index])) {
                $failedPayload = $mutationPayloads[$index];
                $exception = new Exception($error['message']);
                $this->dlq->push($dlqType, $failedPayload, $exception, CorrelationManager::getTraceId());
                Log::info("Pushed exact disconnected variant $index to DLQ natively.");
            } else {
                Log::error("Failed to map decoupled index array. Fallback logging format: " . json_encode($error));
            }
        }
    }

    private function updateShopLevelTickerMetafields(array $goldBlock, float $currencyRate): void
    {
        $shopGlobals = [
            ['namespace' => 'gold', 'key' => 'current_spot_usd', 'value' => (string)$goldBlock['price'], 'type' => 'number_decimal'],
            ['namespace' => 'gold', 'key' => 'current_spot_aed', 'value' => (string)round($goldBlock['price'] * $currencyRate, 2), 'type' => 'number_decimal'],
            ['namespace' => 'gold', 'key' => 'gram_24k_aed', 'value' => (string)round($goldBlock['price_gram_24k'] * $currencyRate, 2), 'type' => 'number_decimal'],
            ['namespace' => 'gold', 'key' => 'gram_22k_aed', 'value' => (string)round($goldBlock['price_gram_22k'] * $currencyRate, 2), 'type' => 'number_decimal'],
            ['namespace' => 'gold', 'key' => 'price_updated_at', 'value' => now()->toIso8601String(), 'type' => 'date_time'],
        ];

        if (!config('gold-pricing.SHADOW_MODE', true)) {
            $this->rateLimiter->throttleGlobalShopifyCall(fn() => $this->shopify->bulkUpdateMetafields($shopGlobals));
        }
    }

    private function flattenMeta(array $edges): array
    {
        $res = [];
        foreach ($edges as $e) { $res[$e['node']['key']] = $e['node']['value']; }
        return $res;
    }

    public function replayDLQVariantProcess(string $variantId, float $spotUsd, float $recomputedTargetPrice): void {}
}
