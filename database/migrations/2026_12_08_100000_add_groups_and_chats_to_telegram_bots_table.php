<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * - `answers_groups`: whether the bot answers in groups at all, or only
     *   in private chats.
     * - `chats`: the groups and channels the bot was added to (Telegram
     *   tells a bot, but won't list them), so a scheduled agent can post
     *   in one: `[{id, title, type}]`.
     */
    public function up(): void
    {
        Schema::table('telegram_bots', function (Blueprint $table) {
            $table->boolean('answers_groups')->default(true)->after('webhook_secret');
            $table->json('chats')->nullable()->after('answers_groups');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('telegram_bots', function (Blueprint $table) {
            $table->dropColumn(['answers_groups', 'chats']);
        });
    }
};
