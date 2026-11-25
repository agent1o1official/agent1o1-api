<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Standing instructions for model discovery: "import every new model that
 * matches this filter, with these options". Applied to the models a nightly
 * run finds for the first time, as the admin who made the rule.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('provider_model_import_rules', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name', 120);
            $table->json('filter');
            $table->json('options');
            $table->boolean('is_enabled')->default(true);
            $table->foreignUuid('super_admin_id')->nullable()->constrained('super_admins')->nullOnDelete();
            $table->timestamp('last_run_at')->nullable();
            $table->unsignedInteger('last_imported')->default(0);
            $table->foreignUuid('last_import_id')->nullable()->constrained('provider_model_imports')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('provider_model_import_rules');
    }
};
