<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Creates the tables owned by the agents package: agents and their versions,
 * conversations, skills, tools, memory, knowledge, evaluations, reflection and
 * the approval queue for the actions agents take.
 *
 * Published into the app by `php artisan agents:install`.
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->createSkillSourcesTable();
        $this->createSkillsTable();
        $this->createAgentsTable();
        $this->createAgentVersionsTable();
        $this->createAgentSessionsTable();
        $this->createAgentMessagesTable();
        $this->createAgentNodeTable();
        $this->createAgentSkillTable();
        $this->createAgentMemoriesTable();
        $this->createSkillReferencesTable();
        $this->createSkillScriptsTable();
        $this->createAgentEvalSuitesTable();
        $this->createAgentEvalCasesTable();
        $this->createAgentEvalRunsTable();
        $this->createAgentEvalCaseResultsTable();
        $this->createReflectionSettingsTable();
        $this->createReflectionRunsTable();
        $this->createReflectionsTable();
        $this->createAgentEvaluationSettingsTable();
        $this->createAgentSessionEvaluationsTable();
        $this->createAgentKnowledgeCollectionsTable();
        $this->createAgentSubagentsTable();
        $this->createSubagentTasksTable();
        $this->createAgentPlansTable();
        $this->createAgentActionsTable();
        $this->createWorkspaceAgentPoliciesTable();
        $this->createKnowledgeSourcesTable();
        $this->createDocumentEmbeddingsTable();

        Schema::table('agent_sessions', function (Blueprint $table) {
            $table->foreign('parent_session_id')->references('id')->on('agent_sessions')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('document_embeddings');
        Schema::dropIfExists('knowledge_sources');
        Schema::dropIfExists('workspace_agent_policies');
        Schema::dropIfExists('agent_actions');
        Schema::dropIfExists('agent_plans');
        Schema::dropIfExists('subagent_tasks');
        Schema::dropIfExists('agent_subagents');
        Schema::dropIfExists('agent_knowledge_collections');
        Schema::dropIfExists('agent_session_evaluations');
        Schema::dropIfExists('agent_evaluation_settings');
        Schema::dropIfExists('reflections');
        Schema::dropIfExists('reflection_runs');
        Schema::dropIfExists('reflection_settings');
        Schema::dropIfExists('agent_eval_case_results');
        Schema::dropIfExists('agent_eval_runs');
        Schema::dropIfExists('agent_eval_cases');
        Schema::dropIfExists('agent_eval_suites');
        Schema::dropIfExists('skill_scripts');
        Schema::dropIfExists('skill_references');
        Schema::dropIfExists('agent_memories');
        Schema::dropIfExists('agent_skill');
        Schema::dropIfExists('agent_node');
        Schema::dropIfExists('agent_messages');
        Schema::dropIfExists('agent_sessions');
        Schema::dropIfExists('agent_versions');
        Schema::dropIfExists('agents');
        Schema::dropIfExists('skills');
        Schema::dropIfExists('skill_sources');
    }

    /**
     * Create the `skill_sources` table: GitHub repositories a workspace's skills are
     * synced from.
     *
     * Every folder under `path` that holds a `SKILL.md` becomes one skill, and the
     * repository is the source of truth. With `two_way` on, edits made in the app
     * are written back. Without a connected account the repository is read
     * anonymously, so it must be public.
     */
    private function createSkillSourcesTable(): void
    {
        Schema::create('skill_sources', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('connector_credential_id')->nullable();
            $table->string('repo');
            $table->string('branch')->nullable();
            $table->string('path')->nullable();
            $table->boolean('is_shared')->default(true);
            $table->string('status')->default('pending');
            $table->text('last_error')->nullable();
            $table->string('last_commit_sha', 64)->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->unsignedInteger('skills_count')->default(0);
            $table->boolean('two_way')->default(false);
            $table->json('sync_baseline')->nullable();
            $table->json('sync_conflicts')->nullable();
            $table->boolean('publish_once')->default(false);
            $table->boolean('repository_private')->nullable();
            $table->string('upstream_repo')->nullable();
            $table->string('upstream_branch')->nullable();
            $table->json('fork_request')->nullable();
            $table->timestamps();

            $table->index('workspace_id');
        });
    }

    /**
     * Create the `skills` table: reusable instructions an agent can be given.
     *
     * `version` increments whenever the instructions change. A skill synced from a
     * repository records where it came from in `skill_source_id` and `source_path`.
     */
    private function createSkillsTable(): void
    {
        Schema::create('skills', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('skill_source_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source_path')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->string('category')->nullable();
            $table->string('icon')->nullable();
            $table->string('color')->nullable();
            $table->json('tags')->nullable();
            $table->longText('instructions');
            $table->boolean('is_shared')->default(false);
            $table->unsignedInteger('version')->default(1);
            $table->text('origin_url')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['workspace_id', 'slug']);
            $table->index(['workspace_id', 'is_shared']);
            $table->index(['workspace_id', 'category']);
            $table->index(['skill_source_id', 'source_path']);
        });
    }

    /**
     * Create the `agents` table.
     *
     * Holds an agent's instructions, model and the limits on what it may do on its
     * own (`autonomy_mode` and the `allow_*` switches). Changes to its behavior are
     * recorded in `agent_versions`.
     */
    private function createAgentsTable(): void
    {
        Schema::create('agents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('folder_id')->index()->nullable();
            $table->string('name');
            $table->string('slug');
            $table->text('description')->nullable();
            $table->text('instructions')->nullable();
            $table->string('provider')->default('anthropic');
            $table->string('model')->nullable();
            $table->foreignUuid('model_catalog_id')->nullable()->constrained('model_catalog')->nullOnDelete();
            $table->json('model_source')->nullable();
            $table->decimal('temperature', 3, 2)->nullable();
            $table->json('settings')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('icon', 50)->nullable();
            $table->string('color', 20)->nullable();
            $table->boolean('allow_self_updates')->default(false);
            $table->boolean('allow_skill_editing')->default(false);
            $table->boolean('allow_self_clone')->default(true);
            $table->string('autonomy_mode')->default('ask');
            $table->boolean('test_mode')->default(false);
            $table->boolean('allow_web_fetch')->default(true);
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['workspace_id', 'slug']);
        });
    }

    /**
     * Create the `agent_versions` table: a snapshot of an agent each time its
     * behavior changes.
     *
     * A conversation is pinned to the version it started on, so editing an agent
     * does not change a conversation in progress. Eval runs record the version they
     * graded.
     */
    private function createAgentVersionsTable(): void
    {
        Schema::create('agent_versions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('agent_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('version');
            $table->json('snapshot');
            $table->foreignUuid('changed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['agent_id', 'version']);
        });
    }

    /**
     * Create the `agent_sessions` table: conversations with an agent.
     *
     * `origin` is where the conversation started (web, API, Slack, and so on).
     * `autonomy_mode` and `test_mode` override the agent's own settings for this
     * conversation; null keeps them. A subagent's conversation points at the
     * conversation that started it.
     */
    private function createAgentSessionsTable(): void
    {
        Schema::create('agent_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('agent_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('title')->nullable();
            $table->string('status')->default('active');
            $table->timestamp('last_activity_at')->nullable();
            $table->foreignUuid('agent_version_id')->nullable()->constrained('agent_versions')->nullOnDelete();
            $table->foreignUuid('parent_session_id')->nullable();
            $table->string('autonomy_mode')->nullable();
            $table->boolean('test_mode')->nullable();
            $table->string('origin')->default('web');
            $table->timestamps();

            $table->index(['agent_id', 'origin']);
        });
    }

    /**
     * Create the `agent_messages` table: the messages of a conversation.
     *
     * Covers user, assistant and tool messages. `paused_state` holds a turn that
     * stopped to wait for approval of a tool call, so it can resume where it left
     * off.
     */
    private function createAgentMessagesTable(): void
    {
        Schema::create('agent_messages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('agent_session_id')->constrained()->cascadeOnDelete();
            $table->string('role');
            $table->longText('content');
            $table->foreignUuid('skill_id')->nullable()->constrained()->nullOnDelete();
            $table->json('tool_calls')->nullable();
            $table->string('tool_call_id')->nullable();
            $table->json('usage')->nullable();
            $table->json('tool_results')->nullable();
            $table->json('paused_state')->nullable();
            $table->string('stop_reason')->nullable();
            $table->text('reasoning')->nullable();
            $table->json('origin')->nullable();
            $table->json('citations')->nullable();
            $table->timestamps();

            $table->index(['agent_session_id', 'created_at']);
        });
    }

    /**
     * Create the `agent_node` table: the tools an agent may use.
     *
     * A tool is a node type, the same string `workflow_nodes.type` uses, so it is
     * not a foreign key. `config` and `exposed_fields` are the security boundary:
     * values bound in `config` override whatever the model sends, so the model can
     * never choose a credential or a fixed destination. `exposed_fields` lists the
     * fields the model may fill; null allows every field not bound in `config`.
     */
    private function createAgentNodeTable(): void
    {
        Schema::create('agent_node', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('agent_id')->constrained()->cascadeOnDelete();
            $table->string('node_type');
            $table->json('config')->nullable();
            $table->json('exposed_fields')->nullable();
            $table->json('approval_policy')->nullable();
            $table->timestamps();

            $table->unique(['agent_id', 'node_type']);
        });
    }

    /**
     * Create the `agent_skill` table: the skills attached to an agent.
     */
    private function createAgentSkillTable(): void
    {
        Schema::create('agent_skill', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('agent_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('skill_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['agent_id', 'skill_id']);
        });
    }

    /**
     * Create the `agent_memories` table: facts an agent keeps between
     * conversations.
     *
     * Stored per agent, and per user when `user_id` is set, as key and value pairs.
     */
    private function createAgentMemoriesTable(): void
    {
        Schema::create('agent_memories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('agent_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('key');
            $table->text('value');
            $table->string('type')->default('fact');
            $table->json('metadata')->nullable();
            $table->foreignUuid('agent_session_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();

            $table->unique(['agent_id', 'user_id', 'key']);
        });
    }

    /**
     * Create the `skill_references` table: reference documents attached to a skill.
     *
     * Added to the agent's context only while the skill is in use.
     */
    private function createSkillReferencesTable(): void
    {
        Schema::create('skill_references', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('skill_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->longText('content');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['skill_id', 'sort_order']);
        });
    }

    /**
     * Create the `skill_scripts` table: code files that come with a skill.
     */
    private function createSkillScriptsTable(): void
    {
        Schema::create('skill_scripts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('skill_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->string('language');
            $table->longText('code');
            $table->boolean('is_enabled')->default(true);
            $table->timestamps();

            $table->index(['skill_id', 'is_enabled']);
        });
    }

    /**
     * Create the `agent_eval_suites` table: saved test cases for an agent.
     *
     * Lets an agent's instructions change with evidence that it still behaves.
     * `run_on_change` runs the suite whenever the agent's behavior changes.
     */
    private function createAgentEvalSuitesTable(): void
    {
        Schema::create('agent_eval_suites', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('agent_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('description')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->boolean('run_on_change')->default(true);
            $table->timestamps();

            $table->index(['agent_id', 'created_at']);
        });
    }

    /**
     * Create the `agent_eval_cases` table: one prompt and what must be true of the
     * answer.
     *
     * `assertions` is a list of `{type, value}` checks, all of which must pass.
     */
    private function createAgentEvalCasesTable(): void
    {
        Schema::create('agent_eval_cases', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('agent_eval_suite_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->text('input');
            $table->json('assertions');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['agent_eval_suite_id', 'sort_order']);
        });
    }

    /**
     * Create the `agent_eval_runs` table: one run of an eval suite.
     *
     * `agent_version_id` records which behavior was graded, so results can be
     * compared across versions. `regressed` marks a run that passed a smaller share
     * of its cases than the run before it.
     */
    private function createAgentEvalRunsTable(): void
    {
        Schema::create('agent_eval_runs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('agent_eval_suite_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('agent_version_id')->nullable()->constrained('agent_versions')->nullOnDelete();
            $table->string('status')->default('pending');
            $table->unsignedInteger('passed')->default(0);
            $table->unsignedInteger('failed')->default(0);
            $table->text('error')->nullable();
            $table->foreignUuid('triggered_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->string('trigger')->default('manual');
            $table->boolean('regressed')->default(false);
            $table->timestamps();

            $table->index(['agent_eval_suite_id', 'created_at']);
        });
    }

    /**
     * Create the `agent_eval_case_results` table: what the agent answered for one
     * case, and how each check graded.
     *
     * One row per case rather than one document per run: it is what a person
     * reviews, what credits are charged against, and what is compared across runs.
     */
    private function createAgentEvalCaseResultsTable(): void
    {
        Schema::create('agent_eval_case_results', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('agent_eval_run_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('agent_eval_case_id')->constrained()->cascadeOnDelete();
            $table->longText('output')->nullable();
            $table->boolean('passed')->default(false);
            $table->json('assertions')->nullable();
            $table->json('usage')->nullable();
            $table->text('error')->nullable();
            $table->timestamps();

            $table->index(['agent_eval_run_id', 'passed']);
        });
    }

    /**
     * Create the `reflection_settings` table: whether and how an agent reviews its
     * own recent conversations to propose improvements.
     *
     * One row per agent. Report delivery uses the notification preferences;
     * `notify_on_skip` decides whether a run that was skipped notifies at all.
     */
    private function createReflectionSettingsTable(): void
    {
        Schema::create('reflection_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('agent_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('is_enabled')->default(false);
            $table->string('apply_behavior')->default('review_queue');
            $table->string('schedule_cron')->default('0 22 * * *');
            $table->unsignedSmallInteger('min_chats_threshold')->default(5);
            $table->text('extra_instructions')->nullable();
            $table->boolean('notify_on_skip')->default(false);
            $table->timestamp('last_run_at')->nullable();
            $table->timestamp('next_run_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Create the `reflection_runs` table: one review of an agent's recent
     * conversations.
     *
     * Executed as a run like any other, so its cost is recorded in the same place.
     */
    private function createReflectionRunsTable(): void
    {
        Schema::create('reflection_runs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('agent_id')->constrained()->cascadeOnDelete();
            $table->string('status')->default('pending');
            $table->unsignedInteger('sessions_analyzed_count')->default(0);
            $table->text('skip_reason')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->json('usage')->nullable();
            $table->timestamps();

            $table->index(['agent_id', 'created_at']);
        });
    }

    /**
     * Create the `reflections` table: improvements a reflection run proposes.
     *
     * A new or updated skill, a change to the agent's instructions, or a missing
     * tool. Stays `pending` until a person, or auto-apply for low-risk types,
     * applies or dismisses it.
     */
    private function createReflectionsTable(): void
    {
        Schema::create('reflections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('agent_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('reflection_run_id')->index()->constrained()->cascadeOnDelete();
            $table->string('type');
            $table->string('title');
            $table->text('rationale');
            $table->json('evidence')->nullable();
            $table->unsignedTinyInteger('confidence')->default(0);
            $table->unsignedInteger('support_count')->default(0);
            $table->text('proposed_prompt');
            $table->foreignUuid('target_skill_id')->nullable()->constrained('skills')->nullOnDelete();
            $table->string('status')->default('pending');
            $table->foreignUuid('applied_run_id')->nullable()->constrained('runs')->nullOnDelete();
            $table->timestamps();

            $table->index(['agent_id', 'status', 'created_at']);
        });
    }

    /**
     * Create the `agent_evaluation_settings` table: whether and how an agent's
     * conversations are graded automatically.
     *
     * One row per agent. `criteria`, `tags` and `data_points` are stored as JSON
     * because they are always read and written together.
     */
    private function createAgentEvaluationSettingsTable(): void
    {
        Schema::create('agent_evaluation_settings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('agent_id')->unique()->constrained()->cascadeOnDelete();
            $table->boolean('is_enabled')->default(false);
            $table->string('model')->nullable();
            $table->boolean('sentiment_enabled')->default(true);
            $table->boolean('sentiment_affects_grade')->default(false);
            $table->text('sentiment_guidance')->nullable();
            $table->boolean('suggest_tags_automatically')->default(false);
            $table->json('criteria')->nullable();
            $table->json('tags')->nullable();
            $table->json('data_points')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Create the `agent_session_evaluations` table: the latest grading of a
     * conversation.
     *
     * Unique per conversation: grading it again replaces the previous result.
     */
    private function createAgentSessionEvaluationsTable(): void
    {
        Schema::create('agent_session_evaluations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('agent_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('agent_session_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('status')->default('queued');
            $table->string('grade')->nullable();
            $table->string('call_successful')->nullable();
            $table->string('sentiment')->nullable();
            $table->text('summary')->nullable();
            $table->json('criteria_results')->nullable();
            $table->json('data_results')->nullable();
            $table->json('applied_tags')->nullable();
            $table->json('usage')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('evaluated_at')->nullable();
            $table->timestamps();

            $table->index(['agent_id', 'created_at']);
            $table->index(['agent_id', 'grade']);
        });
    }

    /**
     * Create the `agent_knowledge_collections` table: the knowledge collections an
     * agent may search.
     *
     * `collection` matches `document_embeddings.collection`, a grouping value with
     * no table of its own, so it is not a foreign key.
     */
    private function createAgentKnowledgeCollectionsTable(): void
    {
        Schema::create('agent_knowledge_collections', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('agent_id')->constrained()->cascadeOnDelete();
            $table->string('collection');
            $table->string('mode')->default('search');
            $table->timestamps();

            $table->unique(['agent_id', 'collection']);
        });
    }

    /**
     * Create the `agent_subagents` table: the agents an agent may hand work to.
     */
    private function createAgentSubagentsTable(): void
    {
        Schema::create('agent_subagents', function (Blueprint $table) {
            $table->foreignUuid('agent_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('subagent_id')->constrained('agents')->cascadeOnDelete();
            $table->timestamps();
            $table->primary(['agent_id', 'subagent_id']);
        });
    }

    /**
     * Create the `subagent_tasks` table: work an agent handed to a subagent.
     *
     * `session_id` is the subagent's own conversation for the task. The result is
     * kept until the parent conversation collects it.
     */
    private function createSubagentTasksTable(): void
    {
        Schema::create('subagent_tasks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('parent_session_id')->constrained('agent_sessions')->cascadeOnDelete();
            $table->foreignUuid('agent_id')->index()->constrained()->cascadeOnDelete();
            $table->foreignUuid('session_id')->index()->nullable()->constrained('agent_sessions')->nullOnDelete();
            $table->text('task');
            $table->string('status')->default('queued');
            $table->longText('result')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('finished_at')->nullable();
            $table->timestamp('collected_at')->nullable();
            $table->timestamps();

            $table->index(['parent_session_id', 'status']);
        });
    }

    /**
     * Create the `agent_plans` table: plans an agent proposes before acting.
     *
     * `steps` lists the actions it intends to take, in order. Once the plan is
     * approved, a tool call that matches a pending step runs without asking and
     * completes that step.
     */
    private function createAgentPlansTable(): void
    {
        Schema::create('agent_plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('agent_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('agent_session_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('run_id')->nullable()->constrained('runs')->nullOnDelete();
            $table->string('title');
            $table->text('summary')->nullable();
            $table->json('steps');
            $table->string('status')->default('proposed');
            $table->foreignUuid('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->timestamps();

            $table->index(['agent_session_id', 'status']);
        });
    }

    /**
     * Create the `agent_actions` table: every tool call an agent makes that changes
     * something.
     *
     * The approval queue and the action log in one table: a call that ran without
     * asking is recorded too (`outcome = allow`), so an agent's history, its rate
     * limits and its trust suggestions all come from the same rows.
     *
     * `run_id` is the run the call executed in: the conversation turn's run, or the
     * workflow run for an agent inside a workflow, where `node_run_id` is its step.
     * `tool_call_id` is the provider's id for the call, which matches a paused
     * turn's decisions back to it. `stops_turn` marks a rejection that ends the
     * turn instead of being passed back to the agent as feedback.
     */
    private function createAgentActionsTable(): void
    {
        Schema::create('agent_actions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('agent_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('agent_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('run_id')->nullable()->constrained('runs')->nullOnDelete();
            $table->foreignUuid('node_run_id')->nullable()->constrained('node_runs')->nullOnDelete();
            $table->foreignUuid('agent_message_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignUuid('plan_id')->nullable()->constrained('agent_plans')->nullOnDelete();
            $table->string('tool_call_id')->nullable();
            $table->string('tool_name');
            $table->string('tool_kind');
            $table->string('effect');
            $table->json('arguments')->nullable();
            $table->json('edited_arguments')->nullable();
            $table->longText('result')->nullable();
            $table->string('outcome');
            $table->string('status');
            $table->json('reason')->nullable();
            $table->string('risk')->nullable();
            $table->json('review')->nullable();
            $table->json('approvers')->nullable();
            $table->timestamp('requested_at')->nullable();
            $table->foreignUuid('decided_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('decided_at')->nullable();
            $table->text('decision_note')->nullable();
            $table->string('decision_channel')->nullable();
            $table->boolean('stops_turn')->default(false);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'status']);
            $table->index(['run_id', 'tool_call_id']);
            $table->index(['agent_id', 'tool_name', 'created_at']);
            $table->index(['status', 'expires_at']);
        });
    }

    /**
     * Create the `workspace_agent_policies` table: workspace-wide limits on every
     * agent.
     *
     * Set by an admin and never loosened by an agent's own mode or tool rules. At
     * most one row per workspace; without one the defaults apply.
     */
    private function createWorkspaceAgentPoliciesTable(): void
    {
        Schema::create('workspace_agent_policies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('max_autonomy_mode')->nullable();
            $table->boolean('allow_destructive_in_autopilot')->default(false);
            $table->json('guardrails')->nullable();
            $table->unsignedInteger('approval_ttl_minutes')->default(1440);
            $table->boolean('allow_chat_approvals')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Create the `knowledge_sources` table: content the knowledge base keeps in
     * sync.
     *
     * A web page or a connected app (a Drive folder, a Gmail label, a repository, a
     * channel). Shared with the workspace, or private to `owner_id`. `sync_cursor`
     * is where the next sync continues from.
     */
    private function createKnowledgeSourcesTable(): void
    {
        Schema::create('knowledge_sources', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('owner_id')->index()->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('collection');
            $table->string('type');
            $table->string('name');
            $table->foreignUuid('connector_credential_id')->index()->nullable();
            $table->json('config')->nullable();
            $table->string('status')->default('pending');
            $table->text('last_error')->nullable();
            $table->string('sync_cursor')->nullable();
            $table->timestamp('last_synced_at')->nullable();
            $table->unsignedInteger('documents_count')->default(0);
            $table->unsignedInteger('chunks_count')->default(0);
            $table->timestamps();

            $table->index(['workspace_id', 'owner_id']);
        });
    }

    /**
     * Create the `document_embeddings` table: chunks of knowledge text and their
     * embeddings.
     *
     * `embedding` is JSON rather than a native vector column: native vectors need
     * PostgreSQL with pgvector, and the tests run on SQLite, so similarity is
     * computed in PHP. `ingest_revision` orders writes to the same source, so a
     * slower, older ingest cannot overwrite newer chunks.
     */
    private function createDocumentEmbeddingsTable(): void
    {
        Schema::create('document_embeddings', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('workspace_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('owner_id')->index()->nullable()->constrained('users')->cascadeOnDelete();
            $table->string('collection')->default('default');
            $table->foreignUuid('knowledge_source_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('external_id')->nullable();
            $table->string('source')->nullable();
            $table->longText('chunk_text');
            $table->json('embedding');
            $table->json('metadata')->nullable();
            $table->unsignedInteger('chunk_index')->default(0);

            $table->unsignedBigInteger('ingest_revision')->nullable();
            $table->timestamps();

            $table->index(['workspace_id', 'source']);
            $table->index(['workspace_id', 'collection']);
            $table->index(['workspace_id', 'owner_id']);
            $table->index(['knowledge_source_id', 'external_id']);
        });
    }
};
