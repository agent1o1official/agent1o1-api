<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Steps of Slack Workflow Builder workflows that ask an agent or run a
 * workflow (`function_executed`), each waiting on its run: when the run
 * ends, Slack is told the step's outcome with the token it gave for that
 * execution. See `App\Services\Channels\Slack\SlackWorkflowSteps`.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('slack_workflow_steps', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->string('connection_type');
            $table->uuid('connection_id');
            $table->string('function_execution_id')->unique();
            $table->string('callback_id');
            $table->text('execution_token');
            $table->foreignUuid('run_id')->nullable()->unique()->constrained('runs')->nullOnDelete();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->index(['connection_type', 'connection_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('slack_workflow_steps');
    }
};
