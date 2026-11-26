<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Every message in and out of a channel, keyed for idempotency: an
     * inbound event the channel retries is recorded once, and an outbound
     * reply a retried job sends again is posted once. Outbound rows are the
     * outbox: status, attempts and the last error show delivery health.
     * Pruned after 90 days; the agent conversation is the record.
     */
    public function up(): void
    {
        Schema::create('channel_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('channel');
            $table->string('direction');
            $table->string('idempotency_key')->unique();
            $table->foreignUuid('conversation_id')->nullable()->constrained('channel_conversations')->cascadeOnDelete();
            $table->string('external_message_id')->nullable();
            $table->string('status');
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->json('payload')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index('created_at');
            $table->index(['conversation_id', 'direction', 'created_at']);
            $table->index('external_message_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('channel_messages');
    }
};
