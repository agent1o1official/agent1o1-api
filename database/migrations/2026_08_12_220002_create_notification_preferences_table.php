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
        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->index()->constrained()->cascadeOnDelete();
            $table->string('event_key');
            $table->boolean('in_app')->default(true);
            $table->boolean('email')->default(false);
            $table->boolean('email_digest')->default(false);
            $table->timestamps();

            $table->unique(['workspace_id', 'user_id', 'event_key']);
        });

        Schema::create('account_notification_preferences', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->boolean('in_app')->default(true);
            $table->boolean('email')->default(false);
            $table->boolean('email_digest')->default(false);
            $table->timestamps();

            $table->unique(['user_id', 'key']);
        });

        Schema::create('notification_routes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('notification_channel_id')->constrained()->cascadeOnDelete();
            $table->string('event_key')->nullable();
            $table->string('category', 40)->nullable();
            $table->string('min_severity', 20)->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['workspace_id', 'event_key']);
            $table->index(['workspace_id', 'category']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notification_routes');
        Schema::dropIfExists('account_notification_preferences');
        Schema::dropIfExists('notification_preferences');
    }
};
