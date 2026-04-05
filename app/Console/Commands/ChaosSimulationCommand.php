<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Redis;

class ChaosSimulationCommand extends Command
{
    protected $signature = 'gold:chaos {mode : redis_outage|shopify_429|gold_500|latency_spike|off} {--status : Check chaos status}';
    protected $description = 'Controls the Chaos Monkey simulation for testing system resilience.';

    public function handle()
    {
        $mode = $this->argument('mode');

        if ($this->option('status')) {
            $current = Redis::get('chaos:mode') ?: 'off';
            $this->info("Current Chaos Mode: " . strtoupper($current));
            return;
        }

        if ($mode === 'off') {
            Redis::del('chaos:mode');
            $this->warn("Chaos Alpha: OFF. System returned to nominal operating status.");
            return;
        }

        $validModes = ['redis_outage', 'shopify_429', 'gold_500', 'latency_spike'];
        if (!in_array($mode, $validModes)) {
            $this->error("Invalid Chaos Mode. Valid: " . implode(', ', $validModes));
            return;
        }

        Redis::set('chaos:mode', $mode);
        $this->alert("CHAOS ALPHA: {$mode} ACTIVATED! Monitor logs for operational impact.");
    }
}
