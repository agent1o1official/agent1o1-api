<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Whether a workflow may be run from a Slack Workflow Builder step ("Run
 * an Agent1o1 workflow"). Off until someone who manages the workflow turns
 * it on, so no workflow runs from Slack by surprise.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('workflows', function (Blueprint $table) {
            $table->boolean('allow_slack_runs')->default(false)->after('is_internal');
        });
    }

    public function down(): void
    {
        Schema::table('workflows', function (Blueprint $table) {
            $table->dropColumn('allow_slack_runs');
        });
    }
};
