<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\Orchestration\PricingOrchestrator;
use App\Services\Concurrency\DistributedLockManager;
use App\Services\Concurrency\CycleFingerprintValidator;
use App\Services\State\PricingStateMachine;
use App\Services\Gold\GoldPriceFetcherService;
use Illuminate\Support\Facades\Log;

class EnterpriseUpdateGoldPricesCommand extends Command
{
    protected $signature = 'gold:update-prices {--once : Run a single pricing cycle and exit}';
    protected $description = 'Enterprise Daemon for updating Shopify gold pricing';

    private bool $shouldExit = false;

    public function handle(
        PricingOrchestrator $orchestrator,
        DistributedLockManager $lockManager,
        CycleFingerprintValidator $fingerprintValidator,
        GoldPriceFetcherService $marketChecker
    ) {
        pcntl_async_signals(true);
        pcntl_signal(SIGTERM, [$this, 'signalHandler']);
        pcntl_signal(SIGINT, [$this, 'signalHandler']);

        $cycles = 0;
        $maxCyclesBeforeRecycle = 500;

        $this->info("Worker Booted. Listening to signals and executing.");

        while (!$this->shouldExit && $cycles < $maxCyclesBeforeRecycle) {
            if (!$lockManager->acquireLock()) {
                $this->warn("Mutex Locked. Another worker node is running cycle.");
                sleep(5);
                continue;
            }

            try {
                $fingerprint = $fingerprintValidator->generate();
                $stateMachine = app()->make(PricingStateMachine::class, ['fingerprint' => $fingerprint]);

                $orchestrator->processCycle($stateMachine);
                
                $cycles++;

            } catch (\Exception $e) {
                Log::critical("Critical Cycle Failure: " . $e->getMessage());
            } finally {
                $lockManager->releaseLock();
            }

            if ($this->option('once')) {
                $this->info("Single cycle completed (--once). Exiting.");
                break;
            }

            // DYNAMIC Interval Polling from Config mapping Market Open states
            $sleepSeconds = $marketChecker->isGoldMarketOpen() 
                ? config('gold-pricing.poll_interval_market', 60) 
                : config('gold-pricing.poll_interval_offmarket', 300);
                
            $this->info("Sleeping for {$sleepSeconds} seconds based on Market Open configuration.");
            sleep((int) $sleepSeconds); 
        }

        $this->info("Worker Gracefully Shutdown or Recycled.");
    }

    public function signalHandler($signo)
    {
        $this->info("Received graceful teardown signal $signo.");
        $this->shouldExit = true;
    }
}
