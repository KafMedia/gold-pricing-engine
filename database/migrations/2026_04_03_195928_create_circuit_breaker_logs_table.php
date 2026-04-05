<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('circuit_breaker_logs', function (Blueprint $table) {
            $table->id();
            $table->string('event_type')->index(); // FREEZE, UNFREEZE, STALE, ERROR
            $table->string('trigger_value')->nullable();
            $table->string('action_taken');
            $table->uuid('cycle_fingerprint')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('circuit_breaker_logs');
    }
};
