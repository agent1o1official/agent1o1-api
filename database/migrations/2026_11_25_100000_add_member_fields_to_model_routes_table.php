<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * What members see of a route when they choose where a model runs. A route on
 * the platform's key is shown under `member_label` (the model's brand when
 * empty), never under its real provider; `member_selectable` false keeps it
 * out of the choice while it still serves as a fallback.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('model_routes', function (Blueprint $table) {
            $table->string('member_label', 60)->nullable()->after('execution_model_id');
            $table->boolean('member_selectable')->default(true)->after('member_label');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('model_routes', function (Blueprint $table) {
            $table->dropColumn(['member_label', 'member_selectable']);
        });
    }
};
