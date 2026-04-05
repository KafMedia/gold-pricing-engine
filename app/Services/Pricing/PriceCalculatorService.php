<?php

namespace App\Services\Pricing;

use Exception;

class PriceCalculatorService
{
    /**
     * Exact Formula alignment from Section 5 of the Spec.
     */
    public function calculate(array $goldApiBlock, array $productVariantMeta, float $currencyRate): array
    {
        $weightInGrams = (float) ($productVariantMeta['net_weight_grams'] ?? 0);
        $carat = (int) ($productVariantMeta['carat'] ?? 24);
        
        $makingChargeType = $productVariantMeta['making_charge_type'] ?? 'per_gram';
        $makingChargeValue = (float) ($productVariantMeta['making_charge_value'] ?? 0);
        
        $stoneValue = (float) ($productVariantMeta['stone_value'] ?? 0);
        $designPremium = (float) ($productVariantMeta['design_premium'] ?? 0);
        
        $category = $productVariantMeta['category'] ?? 'default';
        $marginPercent = (float) config("gold-pricing.margins.{$category}", config("gold-pricing.margins.default"));

        // 1. Identify purity price per gram (USD implicitly from GoldAPI, already isolated)
        $pricePerGramUsd = match($carat) {
            24 => (float) ($goldApiBlock['price_gram_24k'] ?? 0),
            22 => (float) ($goldApiBlock['price_gram_22k'] ?? 0),
            21 => (float) ($goldApiBlock['price_gram_21k'] ?? 0),
            18 => (float) ($goldApiBlock['price_gram_18k'] ?? 0),
            default => throw new Exception("Invalid Carat configuration: {$carat}")
        };

        // 2. Pure Gold Value Evaluation
        $goldValueAed = $weightInGrams * $pricePerGramUsd * $currencyRate;

        // 3. Making Charge Eval
        $makingChargeAed = match($makingChargeType) {
            'per_gram' => $weightInGrams * $makingChargeValue,
            'percentage' => $goldValueAed * ($makingChargeValue / 100),
            'fixed' => $makingChargeValue,
            default => throw new Exception("Invalid Making Charge Type: {$makingChargeType}")
        };

        // 4. Subtotal & Design Premium
        $subtotal = $goldValueAed + $makingChargeAed + $stoneValue + $designPremium;
        
        // 5. Margin Implementation
        $totalWithMargin = $subtotal * (1 + ($marginPercent / 100));

        // 6. Rounding Rule mapping (ROUND_UP_TO_5 defined mathematically as ceil(p/5)*5)
        $finalPrice = ceil($totalWithMargin / 5) * 5;

        return [
            'spot_used' => $goldApiBlock['price'],
            'gold_weight' => $weightInGrams,
            'carat' => $carat,
            'gold_value' => round($goldValueAed, 2),
            'making_charge' => round($makingChargeAed, 2),
            'calculated_price' => $finalPrice,
            'formula_version' => 'v1_formal'
        ];
    }
}
