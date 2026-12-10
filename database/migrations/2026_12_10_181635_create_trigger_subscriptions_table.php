<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('trigger_subscriptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('trigger_id')->unique()->constrained()->cascadeOnDelete();
            $table->foreignUuid('watch_id')->index()->nullable()->constrained('provider_watches')->nullOnDelete();
            $table->string('provider');
            $table->string('mechanism')->default('push');

            // What an incoming provider event is matched on (a Slack team id).
            $table->string('routing_key');
            $table->string('status')->default('pending');
            $table->string('external_id')->nullable();
            $table->json('cursor')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('last_event_at')->nullable();
            $table->timestamp('last_ok_at')->nullable();
            $table->text('last_error')->nullable();
            $table->timestamps();

            $table->index(['provider', 'routing_key', 'status']);
            $table->index('expires_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('trigger_subscriptions');
    }
};
