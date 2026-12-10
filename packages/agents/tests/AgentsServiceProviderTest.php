<?php

use Agent1o1\Agents\Tests\TestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

uses(TestCase::class);

afterEach(function () {
    File::delete([config_path('agents.php'), ...File::glob(database_path('migrations/*_create_agents_tables.php'))]);
});

it('reports its version in the about command', function () {
    $this->artisan('about', ['--only' => 'agent1o1'])
        ->expectsOutputToContain('Agents')
        ->assertSuccessful();
});

it('publishes its config and migration with the install command', function () {
    $this->artisan('agents:install')
        ->expectsConfirmation('Run the migrations now?', 'no')
        ->assertSuccessful();

    expect(config_path('agents.php'))->toBeFile()
        ->and(File::glob(database_path('migrations/*_create_agents_tables.php')))->toHaveCount(1);
});

it('does not publish its migration a second time', function () {
    $published = database_path('migrations/2026_01_01_000000_create_agents_tables.php');
    File::put($published, '<?php');

    $this->artisan('agents:install')
        ->expectsOutputToContain('already published')
        ->expectsConfirmation('Run the migrations now?', 'no')
        ->assertSuccessful();

    expect(File::glob(database_path('migrations/*_create_agents_tables.php')))->toBe([$published]);
});

it('builds its tables and drops them again', function () {
    $migration = require File::glob(__DIR__.'/../database/migrations/*_create_agents_tables.php')[0];

    $migration->up();

    expect(Schema::getTableListing(schemaQualified: false))->toContain(
        'agent_actions',
        'agent_eval_case_results',
        'agent_eval_cases',
        'agent_eval_runs',
        'agent_eval_suites',
        'agent_evaluation_settings',
        'agent_knowledge_collections',
        'agent_memories',
        'agent_messages',
        'agent_node',
        'agent_plans',
        'agent_session_evaluations',
        'agent_sessions',
        'agent_skill',
        'agent_subagents',
        'agent_versions',
        'agents',
        'document_embeddings',
        'knowledge_sources',
        'reflection_runs',
        'reflection_settings',
        'reflections',
        'skill_references',
        'skill_scripts',
        'skill_sources',
        'skills',
        'subagent_tasks',
        'workspace_agent_policies',
    );

    $migration->down();

    expect(array_intersect(Schema::getTableListing(schemaQualified: false), [
        'agent_actions',
        'agent_eval_case_results',
        'agent_eval_cases',
        'agent_eval_runs',
        'agent_eval_suites',
        'agent_evaluation_settings',
        'agent_knowledge_collections',
        'agent_memories',
        'agent_messages',
        'agent_node',
        'agent_plans',
        'agent_session_evaluations',
        'agent_sessions',
        'agent_skill',
        'agent_subagents',
        'agent_versions',
        'agents',
        'document_embeddings',
        'knowledge_sources',
        'reflection_runs',
        'reflection_settings',
        'reflections',
        'skill_references',
        'skill_scripts',
        'skill_sources',
        'skills',
        'subagent_tasks',
        'workspace_agent_policies',
    ]))->toBeEmpty();
});
