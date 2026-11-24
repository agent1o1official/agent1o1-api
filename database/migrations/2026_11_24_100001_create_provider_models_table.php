<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The staging area of model discovery: every model a provider lists, as it
 * listed it, one row per (provider, model id). Nothing here is visible to end
 * users; a row only reaches the catalog through an explicit import. The link
 * to the catalog entry it is a route of lives here, so `model_routes` needs no
 * new column.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('provider_models', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('provider');
            // Exactly what the provider expects: becomes `model_routes.execution_model_id`.
            $table->string('model_id');
            $table->string('canonical_key')->index();
            $table->string('display_name')->nullable();
            $table->string('brand')->nullable()->index();
            $table->string('kind')->index();
            $table->unsignedInteger('context_window')->nullable();
            $table->unsignedInteger('max_output_tokens')->nullable();
            $table->json('input_modalities')->nullable();
            $table->json('output_modalities')->nullable();
            $table->json('capabilities')->nullable();
            // US dollars per million tokens: {input, output, cache_read, cache_write}.
            $table->json('pricing')->nullable();
            $table->boolean('is_free')->default(false);
            // Fields filled from another provider's listing, e.g. {"context_window": "openrouter"}.
            $table->json('enriched_from')->nullable();
            $table->char('fingerprint', 40);
            $table->json('raw')->nullable();
            $table->foreignUuid('model_catalog_id')->nullable()->index()->constrained('model_catalog')->nullOnDelete();
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at');
            $table->timestamp('missing_since')->nullable()->index();
            $table->timestamp('ignored_at')->nullable()->index();
            $table->uuid('ignored_by')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'model_id']);
            $table->index(['provider', 'kind']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('provider_models');
    }
};
