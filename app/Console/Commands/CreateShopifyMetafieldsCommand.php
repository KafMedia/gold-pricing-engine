<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class CreateShopifyMetafieldsCommand extends Command
{
    protected $signature = 'shopify:create-metafields';
    protected $description = 'Idempotently creates all 23 exact Shopify Admin Metafields required by the gold pricing spec.';

    public function handle(\App\Services\Shopify\ShopifyAuthService $auth)
    {
        $this->info("Provisioning Shopify Metafields natively...");

        $baseUrl = config('services.shopify.url');
        $token = $auth->getAccessToken();

        if (!$baseUrl || !$token) {
            $this->error("Shopify configuration missing inside .env");
            return;
        }

        $definitions = $this->getRequiredDefinitions();

        foreach ($definitions as $def) {
            // Check if already created implicitly tracking existence or directly issuing Idempotent setup via REST/GraphQL
            $this->createDefinition($baseUrl, $token, $def);
        }

        $this->info("Execution Completed!");
    }

    private function createDefinition(string $url, string $token, array $definition)
    {
        $payload = [
            'query' => '
                mutation CreateMetafieldDef($definition: MetafieldDefinitionInput!) {
                    metafieldDefinitionCreate(definition: $definition) {
                        createdDefinition { id name namespace key }
                        userErrors { field message }
                    }
                }
            ',
            'variables' => [
                'definition' => $definition
            ]
        ];

        $res = Http::withHeaders(['X-Shopify-Access-Token' => $token, 'Content-Type' => 'application/json'])->post($url, $payload);
        
        if (!$res->successful()) {
            $this->error("HTTP Failure attempting to push {$definition['key']}");
            return;
        }

        $data = $res->json();
        if (isset($data['data']['metafieldDefinitionCreate']['userErrors']) && count($data['data']['metafieldDefinitionCreate']['userErrors']) > 0) {
            $errors = $data['data']['metafieldDefinitionCreate']['userErrors'];
            $this->warn("Skipped {$definition['key']}: " . json_encode($errors)); // Idempotency fallback hit
        } else {
            $this->info("Created: {$definition['key']}");
        }
    }

    private function getRequiredDefinitions(): array
    {
        // Extracts the full 23 list
        return [
            // PRODUCT LEVEL
            $this->buildDef('PRODUCT', 'Gold Carat', 'carat', 'number_integer', [
                ['name' => 'min', 'value' => '8'], ['name' => 'max', 'value' => '24']
            ]),
            $this->buildDef('PRODUCT', 'Purity Percentage', 'purity_percentage', 'number_decimal'),
            $this->buildDef('PRODUCT', 'Pricing Mode', 'pricing_mode', 'single_line_text_field', [
                ['name' => 'choices', 'value' => '["dynamic","fixed"]']
            ]),
            $this->buildDef('PRODUCT', 'Category Margin Key', 'category', 'single_line_text_field'),
            $this->buildDef('PRODUCT', 'Making Charge Type', 'making_charge_type', 'single_line_text_field', [
                ['name' => 'choices', 'value' => '["per_gram","percentage","fixed"]']
            ]),
            $this->buildDef('PRODUCT', 'Making Charge Value', 'making_charge_value', 'number_decimal'),
            $this->buildDef('PRODUCT', 'Stone Value', 'stone_value', 'number_decimal'),
            $this->buildDef('PRODUCT', 'Design Premium', 'design_premium', 'number_decimal'),
            $this->buildDef('PRODUCT', 'Certification', 'certification', 'single_line_text_field'),
            $this->buildDef('PRODUCT', 'Last Price Update', 'last_price_update', 'date_time'),
            $this->buildDef('PRODUCT', 'Spot Price At Update', 'spot_price_at_update', 'number_decimal'),
            $this->buildDef('PRODUCT', 'Formula Version', 'formula_version', 'single_line_text_field'),
            
            // VARIANT LEVEL
            $this->buildDef('PRODUCTVARIANT', 'Net Weight Grams', 'net_weight_grams', 'number_decimal'),
            $this->buildDef('PRODUCTVARIANT', 'Gross Weight Grams', 'gross_weight_grams', 'number_decimal'),
            $this->buildDef('PRODUCTVARIANT', 'Size Label', 'size_label', 'single_line_text_field'),
            $this->buildDef('PRODUCTVARIANT', 'Calculated Gold Value', 'calculated_gold_value', 'number_decimal'),
            $this->buildDef('PRODUCTVARIANT', 'Calculated Making Charge', 'calculated_making_charge', 'number_decimal'),
            $this->buildDef('PRODUCTVARIANT', 'Calculated Total', 'calculated_total', 'number_decimal'),
            
            // SHOP LEVEL TICKER
            $this->buildDef('SHOP', 'Current Spot USD', 'current_spot_usd', 'number_decimal'),
            $this->buildDef('SHOP', 'Current Spot AED', 'current_spot_aed', 'number_decimal'),
            $this->buildDef('SHOP', 'Price Updated At', 'price_updated_at', 'date_time'),
            $this->buildDef('SHOP', 'Gram 22k AED', 'gram_22k_aed', 'number_decimal'),
            $this->buildDef('SHOP', 'Gram 24k AED', 'gram_24k_aed', 'number_decimal')
        ];
    }

    private function buildDef($owner, $name, $key, $type, $validations = null): array
    {
        $arr = [
            'name' => $name,
            'namespace' => 'gold',
            'key' => $key,
            'type' => $type,
            'ownerType' => $owner,
            'pin' => true
        ];
        if ($validations) {
            $arr['validations'] = $validations;
        }
        return $arr;
    }
}
