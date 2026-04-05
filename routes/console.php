<?php

use Illuminate\Support\Facades\Schedule;

// Explicitly bounding the data lifecycle schedule internally mapped checking boundaries safely daily at 3am.
Schedule::command('gold:prune-logs')->dailyAt('03:00');
