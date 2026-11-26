<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * The accounts agents answer on beyond the platform's Slack app:
     *
     * - `slack_app_connections`: an agent's own Slack app (its own name and
     *   avatar, its own DMs). Pending until its token and signing secret are
     *   pasted in; its webhooks are addressed by its id.
     * - `teams_tenants`: a Microsoft 365 organisation the platform's Teams
     *   bot is in, linked to a workspace with a one-time code.
     * - `discord_guilds`: a Discord server the platform's Discord app was
     *   added to.
     *
     * `channel_identities.linked_at`: a sender someone linked to their
     * account by hand (Discord has no email to match on); a linked identity
     * is never re-matched by email.
     */
    public function up(): void
    {
        Schema::create('slack_app_connections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('agent_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('slack_team_id')->nullable();
            $table->string('team_name')->nullable();
            $table->string('bot_user_id')->nullable();
            $table->text('bot_token')->nullable();
            $table->text('signing_secret')->nullable();
            $table->timestamp('connected_at')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('teams_tenants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('tenant_id')->unique();
            $table->string('service_url')->nullable();
            $table->foreignUuid('connected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('discord_guilds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('guild_id')->unique();
            $table->string('name')->nullable();
            $table->foreignUuid('installed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('channel_identities', function (Blueprint $table) {
            $table->timestamp('linked_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('channel_identities', function (Blueprint $table) {
            $table->dropColumn('linked_at');
        });

        Schema::dropIfExists('discord_guilds');
        Schema::dropIfExists('teams_tenants');
        Schema::dropIfExists('slack_app_connections');
    }
};
