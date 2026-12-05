<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The assistant's own choice of where its model runs (a platform route, the
 * owner's own key, or Automatic), as agents have: see `SourcePreference`.
 * Null leaves it to the workspace's choice for that model.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assistants', function (Blueprint $table) {
            $table->json('model_source')->nullable()->after('model_catalog_id');
        });
    }

    public function down(): void
    {
        Schema::table('assistants', function (Blueprint $table) {
            $table->dropColumn('model_source');
        });
    }
};
