<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * - `agent_channel_limits`: the most credits an agent may spend a month
     *   answering on one channel; past it, the channel is told so.
     * - `channel_conversations.queued_messages`: messages sent while the
     *   agent was still answering, taken in order once it has.
     * - `whatsapp_numbers.template_*`: the approved message template a
     *   reply is sent as when the person's 24-hour window has closed.
     */
    public function up(): void
    {
        Schema::create('agent_channel_limits', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('agent_id')->constrained()->cascadeOnDelete();
            $table->string('channel');
            $table->unsignedInteger('monthly_credits');
            $table->timestamps();

            $table->unique(['agent_id', 'channel']);
        });

        Schema::table('channel_conversations', function (Blueprint $table) {
            $table->json('queued_messages')->nullable();
        });

        Schema::table('whatsapp_numbers', function (Blueprint $table) {
            $table->string('template_name')->nullable();
            $table->string('template_language')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('whatsapp_numbers', function (Blueprint $table) {
            $table->dropColumn(['template_name', 'template_language']);
        });

        Schema::table('channel_conversations', function (Blueprint $table) {
            $table->dropColumn('queued_messages');
        });

        Schema::dropIfExists('agent_channel_limits');
    }
};
