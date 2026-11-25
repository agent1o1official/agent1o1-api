<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Every change a provider makes to a staged model's own list price, found by
 * a sync. An operator acknowledges a change once they have looked at it (and
 * updated the price book, if the model is one the catalog sells).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('provider_model_price_changes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('provider_model_id')->constrained('provider_models')->cascadeOnDelete();
            $table->string('provider');
            $table->string('model_id');
            $table->foreignUuid('model_catalog_id')->nullable()->constrained('model_catalog')->nullOnDelete();
            // US dollars per million tokens: {input, output, cache_read, cache_write}.
            $table->json('old_pricing');
            $table->json('new_pricing');
            // The largest relative change of the input and output price, signed (0.25 is 25% dearer).
            $table->decimal('change_ratio', 12, 6);
            $table->timestamp('detected_at');
            $table->timestamp('acknowledged_at')->nullable()->index();
            $table->uuid('acknowledged_by')->nullable();
            $table->timestamps();

            $table->index(['provider_model_id', 'detected_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('provider_model_price_changes');
    }
};
