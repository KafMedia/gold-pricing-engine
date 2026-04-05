<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\PriceUpdateLog;
use App\Models\DeadLetterQueue;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

class PruneAuditLogsCommand extends Command
{
    protected $signature = 'gold:prune-logs';
    protected $description = 'Enforces exactly the Data Lifecycle SLA bounds natively checking bounds mathematically.';

    public function handle()
    {
        $this->info("Execution Data Lifecycle pruning...");

        // Strategy 1: Hard purge logs exceeding 90-day DB limits natively
        $ninetyDaysAgo = Carbon::now()->subDays(90);
        $purgedLogsCount = PriceUpdateLog::where('created_at', '<', $ninetyDaysAgo)->delete();

        // Strategy 2: Remove unresolved DLQs physically older than 30 days
        $thirtyDaysAgo = Carbon::now()->subDays(30);
        $purgedDLQsCount = DeadLetterQueue::where('created_at', '<', $thirtyDaysAgo)->delete();

        Log::info("Data Lifecycle Execution: Purged {$purgedLogsCount} log rows and {$purgedDLQsCount} DLQ structs natively!");
        $this->info("Completed exact bounds purge constraints.");
    }
}
