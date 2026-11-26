<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Where an agent answers outside the app: one row per place on a channel
     * connection (today the workspace's Slack app install). A `default` row
     * answers wherever nothing more specific is set, a `channel` row owns one
     * Slack channel, and an `available` row only makes the agent reachable by
     * name (`ask <agent> …`).
     *
     * `external_ref` is what the place is: empty for the default, the Slack
     * channel id for a channel, the agent's own id for `available`. So the
     * unique index allows one default per connection, one agent per Slack
     * channel, and one `available` row per agent, per channel: an agent's
     * email address and its page share the workspace as their connection,
     * and may share a name (`sales-bot`).
     *
     * `settings`: what a deployment needs beyond its place: a hosted page's
     * greeting, password and limits.
     *
     * An agent's email address and a hosted page's link live on a shared
     * domain, so they must be unique across every workspace, not just within
     * one connection: a partial unique index on (`channel`, `external_ref`)
     * for those two channels.
     */
    public function up(): void
    {
        Schema::create('channel_deployments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('agent_id')->constrained()->cascadeOnDelete();
            $table->string('channel');
            $table->string('connection_type');
            $table->uuid('connection_id');
            $table->string('scope');
            $table->string('external_ref')->default('');
            $table->string('external_name')->nullable();
            $table->boolean('enabled')->default(true);
            $table->json('settings')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['connection_type', 'connection_id', 'channel', 'scope', 'external_ref'], 'channel_deployments_place_unique');
            $table->index(['agent_id', 'channel']);
        });

        DB::statement("CREATE UNIQUE INDEX channel_deployments_global_ref_unique ON channel_deployments (channel, external_ref) WHERE channel IN ('email', 'hosted')");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('channel_deployments');
    }
};
