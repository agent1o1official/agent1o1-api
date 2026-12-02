<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The trigger that started an agent session, when one did: how a
     * scheduled report finds the recipients to email its reply to
     * (`SendAgentReport`). Cleared, not cascaded, when the trigger goes, so
     * the conversation stays.
     */
    public function up(): void
    {
        Schema::table('agent_sessions', function (Blueprint $table) {
            $table->foreignUuid('trigger_id')->nullable()->after('origin')->constrained()->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('agent_sessions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('trigger_id');
        });
    }
};
