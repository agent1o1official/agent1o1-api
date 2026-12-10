<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Gateway webhook events our handler could not process. A failed event
 * leaves no trace in `processed_webhook_events` (its claim is released so the
 * gateway can retry), so without this a paid checkout whose handler kept
 * failing, and which the gateway eventually stopped retrying, would simply
 * be lost.
 *
 * The payload is kept because not every gateway can hand an event back
 * later: Stripe can (for 30 days), Razorpay cannot, so a replay works from
 * the stored copy.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('webhook_failures', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('gateway', 32);
            $table->string('event_id');
            $table->string('type');
            $table->text('error');
            $table->json('payload')->nullable();
            $table->unsignedInteger('attempts')->default(1);
            $table->timestamp('first_failed_at');
            $table->timestamp('last_failed_at');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'event_id']);
            $table->index(['resolved_at', 'last_failed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('webhook_failures');
    }
};
