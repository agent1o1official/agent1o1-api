<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * One thread on a channel (a Slack thread) and the agent conversation
     * it continues. A thread belongs to one agent: replies in it go to that
     * agent without naming it again.
     *
     * `queued_messages`: messages sent while the agent was still answering,
     * taken in order once it has.
     */
    public function up(): void
    {
        Schema::create('channel_conversations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('deployment_id')->nullable()->constrained('channel_deployments')->nullOnDelete();
            $table->foreignUuid('agent_session_id')->constrained('agent_sessions')->cascadeOnDelete();
            $table->string('channel');
            $table->string('connection_type');
            $table->uuid('connection_id');
            $table->string('thread_key');
            $table->json('context')->nullable();
            $table->timestamp('last_inbound_at')->nullable();
            $table->json('queued_messages')->nullable();
            $table->timestamps();

            $table->unique(['connection_type', 'connection_id', 'thread_key'], 'channel_conversations_thread_unique');
            $table->unique('agent_session_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('channel_conversations');
    }
};
