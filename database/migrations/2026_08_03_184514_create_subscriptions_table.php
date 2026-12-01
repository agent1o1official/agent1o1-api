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
        // A workspace's account at each payment gateway. One row per
        // gateway it has ever paid through, created lazily at its first
        // checkout there (or recorded from the gateway's webhook).
        Schema::create('billing_customers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('gateway', 32);
            $table->string('gateway_customer_id');
            $table->timestamps();

            $table->unique(['workspace_id', 'gateway']);
            $table->unique(['gateway', 'gateway_customer_id']);
        });

        // A recurring subscription at any gateway, mirrored from the
        // gateway's webhooks. `status` is normalised (`SubscriptionStatus`)
        // so entitlement rules never branch on the processor.
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('plan_id')->index()->nullable()->constrained()->nullOnDelete();
            $table->string('type')->default('default');
            $table->string('gateway', 32);
            $table->string('gateway_id');
            $table->string('gateway_customer_id')->nullable();
            $table->string('status', 32);
            // The gateway's price (Stripe) or plan (Razorpay) id being billed.
            $table->string('gateway_price')->nullable();
            $table->string('interval', 16)->nullable();
            $table->integer('quantity')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->timestamp('current_period_starts_at')->nullable();
            $table->timestamp('current_period_ends_at')->nullable();
            $table->timestamp('dunning_started_at')->nullable();
            $table->string('dunning_invoice_id')->nullable();
            $table->unsignedSmallInteger('dunning_attempts')->default(0);
            $table->timestamp('trial_ending_notified_at')->nullable();
            $table->timestamp('ending_notified_at')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'gateway_id']);
            $table->index(['workspace_id', 'status']);
            $table->index(['status', 'gateway_price']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
        Schema::dropIfExists('billing_customers');
    }
};
