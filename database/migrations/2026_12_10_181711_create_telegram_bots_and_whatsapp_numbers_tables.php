<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * An agent's own Telegram bot and its own WhatsApp Business number: like
     * an agent's own Slack app, each belongs to one agent and everything
     * sent to it is for that agent.
     *
     * - `telegram_bots`: the bot's token (from @BotFather) and the secret
     *   Telegram sends back with every update to its webhook. A bot answers
     *   for one agent only, so two agents connecting it at once can't both
     *   succeed.
     * - `whatsapp_numbers`: a WhatsApp Cloud API number: its phone number id,
     *   access token and app secret (which signs Meta's webhook calls), and
     *   the verify token Meta checks the webhook with. Created pending, so
     *   the webhook URL and verify token exist before Meta asks for them.
     *   `template_*` is the approved message template a reply is sent as
     *   when the person's 24-hour window has closed.
     */
    public function up(): void
    {
        Schema::create('telegram_bots', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('agent_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('bot_id')->nullable()->unique();
            $table->string('bot_username')->nullable();
            $table->text('bot_token')->nullable();
            $table->text('webhook_secret')->nullable();
            // Whether the bot answers in groups at all, or only in private chats.
            $table->boolean('answers_groups')->default(true);
            // The groups and channels the bot was added to (Telegram tells a bot,
            // but won't list them), so a scheduled agent can post in one:
            // `[{id, title, type}]`.
            $table->json('chats')->nullable();
            $table->timestamp('connected_at')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('whatsapp_numbers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('agent_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('phone_number_id')->nullable()->unique();
            $table->string('display_phone')->nullable();
            $table->string('verified_name')->nullable();
            $table->text('access_token')->nullable();
            $table->text('app_secret')->nullable();
            $table->string('verify_token');
            $table->string('template_name')->nullable();
            $table->string('template_language')->nullable();
            $table->timestamp('connected_at')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('whatsapp_numbers');
        Schema::dropIfExists('telegram_bots');
    }
};
