<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The most credits an agent may spend a month answering on one channel;
     * past it, the channel is told so.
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
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('agent_channel_limits');
    }
};
