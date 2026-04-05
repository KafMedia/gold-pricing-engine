<?php

namespace App\Services\Observability;

use App\Models\PriceUpdateLog;
use Illuminate\Support\Facades\Redis;

class BatchedLoggerService
{
    protected array $buffer = [];
    protected int $bufferLimit = 50; // Write dynamically after 50 modifications

    public function recordPriceUpdate(array $data): void
    {
        $this->buffer[] = [
            'variant_gid' => $data['variant_gid'],
            'product_gid' => $data['product_gid'],
            'old_price' => $data['old_price'] ?? null,
            'new_price' => $data['new_price'],
            'spot_usd' => $data['spot_usd'],
            'gold_value' => $data['gold_value'],
            'making_charge' => $data['making_charge'],
            'formula_version' => $data['formula_version'],
            'context' => json_encode($data['context'] ?? []),
            'cycle_fingerprint' => $data['cycle_fingerprint'],
            'created_at' => now()->toDateTimeString(),
            'updated_at' => now()->toDateTimeString(),
        ];

        // Increment cumulative variant update metric
        Redis::incr('gold_engine:metrics:total_variants_updated');
        Redis::set('gold_engine:metrics:last_variant_update_at', now()->toDateTimeString());

        if (count($this->buffer) >= $this->bufferLimit) {
            $this->flush();
        }
    }

    public function flush(): void
    {
        if (empty($this->buffer)) {
            return;
        }

        PriceUpdateLog::insert($this->buffer);
        $this->buffer = [];
    }
}
