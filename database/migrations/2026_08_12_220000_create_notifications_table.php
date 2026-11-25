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
        Schema::create('notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('type');
            $table->string('event_key')->nullable();
            $table->string('category', 40)->nullable();
            $table->string('severity', 20)->nullable();
            $table->string('group_key')->nullable();
            $table->unsignedInteger('group_count')->default(1);
            $table->uuidMorphs('notifiable');
            $table->uuid('workspace_id')->nullable();
            $table->text('data');
            $table->timestamp('read_at')->nullable();
            $table->timestamp('occurred_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index(['notifiable_type', 'notifiable_id', 'archived_at', 'occurred_at'], 'notifications_inbox_index');
            $table->index(['notifiable_id', 'read_at'], 'notifications_unread_index');
            $table->index(['notifiable_id', 'group_key'], 'notifications_group_index');
            $table->index('workspace_id');
            $table->index('occurred_at');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
