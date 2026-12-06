<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Why a failed turn failed, as a code the app can act on (offer the model
 * picker when the model isn't set up, say credits ran out): see
 * `AssistantTurnErrorCode`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('assistant_turns', function (Blueprint $table) {
            $table->string('error_code', 40)->nullable()->after('error');
        });
    }

    public function down(): void
    {
        Schema::table('assistant_turns', function (Blueprint $table) {
            $table->dropColumn('error_code');
        });
    }
};
