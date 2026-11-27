<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * The super admin's switches for each agent channel (Slack, Telegram, …),
 * over the platform's defaults: whether it is open, in beta, in
 * maintenance, coming soon or disabled, and how it is shown. A channel with
 * no row is enabled. Also the history of status changes, each channel's
 * beta workspaces, and who asked to hear when a channel arrives. See
 * `App\Services\Channels\ChannelSettings`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('channel_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('channel')->unique();
            $table->string('status')->default('enabled');
            $table->string('status_reason', 500)->nullable();
            $table->boolean('status_set_by_system')->default(false);
            $table->unsignedSmallInteger('sort_order')->nullable();
            $table->string('badge')->nullable();
            $table->timestamp('badge_until')->nullable();
            $table->string('tagline', 200)->nullable();
            $table->json('planned')->nullable();
            $table->string('coming_soon_message', 500)->nullable();
            $table->string('maintenance_message', 500)->nullable();
            $table->string('disabled_message', 500)->nullable();
            $table->json('allowed_plan_ids')->nullable();
            $table->json('limits')->nullable();
            $table->timestamp('available_from')->nullable();
            $table->string('scheduled_status')->nullable();
            $table->boolean('show_launch_date')->default(false);
            $table->foreignUuid('launch_changelog_entry_id')->nullable()->constrained('changelog_entries')->nullOnDelete();
            $table->foreignUuid('launch_scheduled_by')->nullable()->constrained('super_admins')->nullOnDelete();
            $table->boolean('auto_pause_enabled')->default(false);
            $table->unsignedTinyInteger('auto_pause_failure_rate')->default(50);
            $table->unsignedInteger('auto_pause_min_messages')->default(20);
            $table->unsignedSmallInteger('auto_pause_window_minutes')->default(15);
            $table->foreignUuid('updated_by')->nullable()->constrained('super_admins')->nullOnDelete();
            $table->timestamps();

            $table->index('available_from');
        });

        Schema::create('channel_status_changes', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('channel');
            $table->string('from_status');
            $table->string('to_status');
            $table->string('reason', 500);
            $table->string('source');
            $table->foreignUuid('changed_by')->nullable()->constrained('super_admins')->nullOnDelete();
            $table->unsignedInteger('affected_deployments')->default(0);
            $table->unsignedInteger('notified_workspaces')->default(0);
            $table->timestamp('created_at')->nullable();

            $table->index(['channel', 'created_at']);
        });

        Schema::create('channel_beta_workspaces', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('channel');
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('note', 300)->nullable();
            $table->foreignUuid('added_by')->nullable()->constrained('super_admins')->nullOnDelete();
            $table->timestamps();

            $table->unique(['channel', 'workspace_id']);
        });

        Schema::create('channel_interests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('channel');
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('views')->default(0);
            $table->timestamp('first_viewed_at')->nullable();
            $table->timestamp('last_viewed_at')->nullable();
            $table->timestamp('notify_requested_at')->nullable();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->unique(['channel', 'workspace_id', 'user_id']);
            $table->index(['channel', 'notify_requested_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('channel_interests');
        Schema::dropIfExists('channel_beta_workspaces');
        Schema::dropIfExists('channel_status_changes');
        Schema::dropIfExists('channel_settings');
    }
};
