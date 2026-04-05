<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\DeadLetterQueue;
use App\Services\Orchestration\PricingOrchestrator;
use App\Services\Traceability\CorrelationManager;
use Illuminate\Support\Facades\Log;

class ReplayDeadLetterQueueCommand extends Command
{
    protected $signature = 'gold:replay-dlq {--limit=50}';
    protected $description = 'Specifically retrieves and sequentially replays failed operations using the exact payload cache state setup from the DLQ database.';

    public function handle(PricingOrchestrator $orchestrator)
    {
        $limit = $this->option('limit');
        $failures = DeadLetterQueue::where('status', 'pending_replay')->take($limit)->get();

        if ($failures->isEmpty()) {
            $this->info("No pending items in DLQ.");
            return;
        }

        foreach ($failures as $failure) {
            CorrelationManager::startTrace(); // Unique trace mapping assigned to each replay
            Log::info("Replaying DLQ Event #{$failure->id} (Cycle Fingerprint: {$failure->cycle_fingerprint})");

            try {
                $payload = json_decode($failure->payload, true);

                if ($failure->operation_type === 'shopify_variant_update') {
                    // Extracting the explicit context variables required for the replay
                    // We directly hit the pricing orchestrator or internal variant processor mechanism mapped via the formal payload constraints
                    $orchestrator->replayDLQVariantProcess($payload['variant_id'], $payload['spot_usd'], $payload['new_price']);
                }

                $failure->update([
                    'status' => 'replayed',
                    'retry_count' => $failure->retry_count + 1
                ]);

                $this->info("Successfully replayed Event #{$failure->id}");

            } catch (\Exception $e) {
                // Irrecoverable secondary failure
                $this->error("Failed replaying Event #{$failure->id}: " . $e->getMessage());

                $failure->update([
                    'status' => 'failed_again',
                    'retry_count' => $failure->retry_count + 1,
                    'exception' => $failure->exception . "\n\n--- REPLAY FAILURE ---\n" . $e->getMessage()
                ]);
            }
        }
    }
}
