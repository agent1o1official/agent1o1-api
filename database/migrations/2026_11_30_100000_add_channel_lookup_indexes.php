<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * - `telegram_bots.bot_id` is unique: one bot answers for one agent, so
     *   two agents connecting the same bot at once can't both succeed.
     * - `channel_messages`: a conversation's recent messages one way, and
     *   the row for a message the channel names (a button on it, a reply).
     */
    public function up(): void
    {
        Schema::table('telegram_bots', function (Blueprint $table) {
            $table->unique('bot_id');
        });

        Schema::table('channel_messages', function (Blueprint $table) {
            $table->index(['conversation_id', 'direction', 'created_at']);
            $table->index('external_message_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('channel_messages', function (Blueprint $table) {
            $table->dropIndex(['conversation_id', 'direction', 'created_at']);
            $table->dropIndex(['external_message_id']);
        });

        Schema::table('telegram_bots', function (Blueprint $table) {
            $table->dropUnique(['bot_id']);
        });
    }
};
