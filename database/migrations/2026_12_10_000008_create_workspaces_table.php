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
        Schema::create('workspaces', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('avatar')->nullable();
            $table->foreignUuid('owner_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('topup_credits')->default(0);
            $table->unsignedInteger('credit_debt')->default(0);
            $table->boolean('credit_overage_enabled')->default(false);
            $table->unsignedInteger('credit_overage_limit')->nullable();
            $table->json('credit_usage_notification_thresholds')->nullable();
            $table->boolean('out_of_credits_notification_enabled')->default(true);
            $table->string('timezone', 64)->default('UTC');
            $table->boolean('require_publish_approval')->default(false);
            // Set by a super admin: members are locked out and no run starts.
            $table->timestamp('suspended_at')->nullable();
            $table->string('suspended_reason')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('current_workspace_id')->references('id')->on('workspaces')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['current_workspace_id']);
        });

        Schema::dropIfExists('workspaces');
    }
};
