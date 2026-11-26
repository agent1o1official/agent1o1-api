<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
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
        Schema::table('channel_deployments', function (Blueprint $table) {
            $table->json('settings')->nullable();
        });

        DB::statement("CREATE UNIQUE INDEX channel_deployments_global_ref_unique ON channel_deployments (channel, external_ref) WHERE channel IN ('email', 'hosted')");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS channel_deployments_global_ref_unique');

        Schema::table('channel_deployments', function (Blueprint $table) {
            $table->dropColumn('settings');
        });
    }
};
