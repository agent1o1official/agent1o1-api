<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Who a sender on a channel is: a Slack user on one connection, matched
     * to a verified member by email. Cached so a busy channel doesn't look
     * the sender up on every message; `checked_at` says when it was last
     * refreshed.
     *
     * `linked_at`: a sender someone linked to their account by hand (Discord
     * has no email to match on); a linked identity is never re-matched by
     * email.
     */
    public function up(): void
    {
        Schema::create('channel_identities', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('channel');
            $table->string('connection_type');
            $table->uuid('connection_id');
            $table->string('external_user_id');
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('email')->nullable();
            $table->string('display_name')->nullable();
            $table->timestamp('checked_at')->nullable();
            $table->timestamp('linked_at')->nullable();
            $table->timestamps();

            $table->unique(['connection_type', 'connection_id', 'external_user_id'], 'channel_identities_sender_unique');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('channel_identities');
    }
};
