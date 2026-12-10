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
        Schema::create('assistants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('model_catalog_id')->nullable()->constrained('model_catalog')->nullOnDelete();
            // The assistant's own choice of where its model runs (a platform route,
            // the owner's own key, or Automatic), as agents have: see
            // `SourcePreference`. Null leaves it to the workspace's choice.
            $table->json('model_source')->nullable();
            $table->text('instructions')->nullable();
            $table->json('settings')->nullable();
            $table->timestamps();

            $table->unique(['workspace_id', 'user_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('assistants');
    }
};
