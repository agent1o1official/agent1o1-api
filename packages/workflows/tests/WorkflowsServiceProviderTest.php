<?php

use Agent1o1\Workflows\Tests\TestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

uses(TestCase::class);

afterEach(function () {
    File::delete([config_path('workflows.php'), ...File::glob(database_path('migrations/*_create_workflows_tables.php'))]);
});

it('reports its version in the about command', function () {
    $this->artisan('about', ['--only' => 'agent1o1'])
        ->expectsOutputToContain('Workflows')
        ->assertSuccessful();
});

it('publishes its config and migration with the install command', function () {
    $this->artisan('workflows:install')
        ->expectsConfirmation('Run the migrations now?', 'no')
        ->assertSuccessful();

    expect(config_path('workflows.php'))->toBeFile()
        ->and(File::glob(database_path('migrations/*_create_workflows_tables.php')))->toHaveCount(1);
});

it('does not publish its migration a second time', function () {
    $published = database_path('migrations/2026_01_01_000000_create_workflows_tables.php');
    File::put($published, '<?php');

    $this->artisan('workflows:install')
        ->expectsOutputToContain('already published')
        ->expectsConfirmation('Run the migrations now?', 'no')
        ->assertSuccessful();

    expect(File::glob(database_path('migrations/*_create_workflows_tables.php')))->toBe([$published]);
});

it('builds its tables and drops them again', function () {
    $migration = require File::glob(__DIR__.'/../database/migrations/*_create_workflows_tables.php')[0];

    $migration->up();

    expect(Schema::getTableListing(schemaQualified: false))->toContain(
        'node_runs',
        'runs',
        'workflow_approvals',
        'workflow_edges',
        'workflow_nodes',
        'workflow_versions',
        'workflows',
    );

    $migration->down();

    expect(array_intersect(Schema::getTableListing(schemaQualified: false), [
        'node_runs',
        'runs',
        'workflow_approvals',
        'workflow_edges',
        'workflow_nodes',
        'workflow_versions',
        'workflows',
    ]))->toBeEmpty();
});
