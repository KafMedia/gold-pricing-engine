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
        Schema::create('dead_letter_queues', function (Blueprint $table) {
            $table->id();
            $table->string('operation_type')->index();
            $table->text('payload');
            $table->longText('exception');
            $table->string('status')->default('pending_replay')->index(); // pending_replay, replayed, failed_again
            $table->integer('retry_count')->default(0);
            $table->uuid('cycle_fingerprint')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('dead_letter_queues');
    }
};
