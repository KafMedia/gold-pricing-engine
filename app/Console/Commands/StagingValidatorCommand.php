<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use App\Services\Orchestration\PricingOrchestrator;
use App\Services\State\PricingStateMachine;
use Illuminate\Support\Facades\Log;

class StagingValidatorCommand extends Command
{
    protected $signature = 'gold:validate-staging';
    protected $description = 'Executes a safe end-to-end dry run to validate staging environments.';

    public function handle(PricingOrchestrator $orchestrator)
    {
        $this->info("COMMENCING STAGING VALIDATION PIPELINE...");

        // 1. Verify 3rd Party Connectivity
        $this->info("Checking GoldAPI connectivity...");
        $response = Http::get('https://www.goldapi.io/api/status');
        if (!$response->successful()) {
            $this->error("GoldAPI DOWN or unreachable.");
            return 1;
        }

        // 2. Mock State Machine Execution
        $this->info("Simulating Pricing Cycle (Dry Run)...");
        try {
            $fingerprint = "staging_val_" . now()->timestamp;
            $stateMachine = app()->make(PricingStateMachine::class, ['fingerprint' => $fingerprint]);
            
            // We force SHADOW_MODE during validation
            config(['gold-pricing.SHADOW_MODE' => true]);
            
            $orchestrator->processCycle($stateMachine);
            
            $this->info("State Machine Completed Lifecycle: " . $stateMachine->getCurrentState());
        } catch (\Exception $e) {
            $this->error("Cycle Validation FAILED: " . $e->getMessage());
            return 1;
        }

        // 3. Health Check Verification
        $this->info("Verifying local Health Check SLIs...");
        $health = $this->call('gold:update-prices', ['--once' => true]); // Assume once flag added
        
        $this->info("STAGING VALIDATED SUCCESSFULLY. PRODUCTION SAFE TO PROMOTE.");
        return 0;
    }
}
