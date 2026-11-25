<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Where a workspace has chosen a model to run: one of its platform sources
 * (`model_route_id`) or the workspace's own key for a provider
 * (`own_key_provider`). Neither set is "Automatic". `strict` forbids falling
 * back to another source. A removed route sets the choice back to Automatic.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('workspace_model_preferences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('model_catalog_id')->constrained('model_catalog')->cascadeOnDelete();
            $table->foreignUuid('model_route_id')->nullable()->constrained('model_routes')->nullOnDelete();
            $table->string('own_key_provider', 60)->nullable();
            $table->boolean('strict')->default(false);
            $table->foreignUuid('set_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['workspace_id', 'model_catalog_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('workspace_model_preferences');
    }
};
