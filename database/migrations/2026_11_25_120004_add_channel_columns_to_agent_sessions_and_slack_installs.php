<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * `agent_sessions.origin`: where a conversation started (`web`, `api`,
     * `slack`, …), so the app can badge and filter it.
     *
     * `assistant_slack_installs.scopes`: what the Slack app was granted, so
     * the app can ask installs made before agents existed to reinstall.
     */
    public function up(): void
    {
        Schema::table('agent_sessions', function (Blueprint $table) {
            $table->string('origin')->default('web');
            $table->index(['agent_id', 'origin']);
        });

        Schema::table('assistant_slack_installs', function (Blueprint $table) {
            $table->text('scopes')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('agent_sessions', function (Blueprint $table) {
            $table->dropIndex(['agent_id', 'origin']);
            $table->dropColumn('origin');
        });

        Schema::table('assistant_slack_installs', function (Blueprint $table) {
            $table->dropColumn('scopes');
        });
    }
};
