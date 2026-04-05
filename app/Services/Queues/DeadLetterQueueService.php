<?php

namespace App\Services\Queues;

use App\Models\DeadLetterQueue;
use Exception;

class DeadLetterQueueService
{
    /**
     * Push an irreversibly failed job payload to the DLQ table.
     */
    public function push(string $operationType, array $payload, Exception $exception, ?string $cycleFingerprint = null): void
    {
        DeadLetterQueue::create([
            'operation_type' => $operationType,
            'payload' => json_encode($payload),
            'exception' => $exception->getMessage() . "\n" . $exception->getTraceAsString(),
            'status' => 'pending_replay',
            'retry_count' => 0,
            'cycle_fingerprint' => $cycleFingerprint
        ]);
    }

    /**
     * Mark a previously failed DLQ item as resolved.
     */
    public function resolve(int $dlqId): void
    {
        DeadLetterQueue::where('id', $dlqId)->update([
            'status' => 'replayed'
        ]);
    }

    /**
     * Replay items inside a standalone console command or job.
     */
    public function getPendingItems()
    {
        return DeadLetterQueue::where('status', 'pending_replay')->get();
    }
}
