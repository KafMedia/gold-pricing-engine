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
        Schema::create('price_update_logs', function (Blueprint $table) {
            $table->id();
            $table->string('variant_gid')->index();
            $table->string('product_gid')->index();
            $table->decimal('old_price', 10, 2)->nullable();
            $table->decimal('new_price', 10, 2);
            $table->decimal('spot_usd', 10, 2);
            $table->decimal('gold_value', 10, 2)->nullable();
            $table->decimal('making_charge', 10, 2)->nullable();
            $table->string('formula_version')->nullable();
            $table->json('context')->nullable(); // For extended structural metrics mapping
            $table->uuid('cycle_fingerprint')->index()->nullable(); // Enterprise UUID matching
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('price_update_logs');
    }
};
