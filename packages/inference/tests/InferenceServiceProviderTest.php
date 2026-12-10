<?php

use Agent1o1\Inference\Tests\TestCase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;

uses(TestCase::class);

afterEach(function () {
    File::delete([config_path('inference.php'), ...File::glob(database_path('migrations/*_create_inference_tables.php'))]);
});

it('reports its version in the about command', function () {
    $this->artisan('about', ['--only' => 'agent1o1'])
        ->expectsOutputToContain('Inference')
        ->assertSuccessful();
});

it('publishes its config and migration with the install command', function () {
    $this->artisan('inference:install')
        ->expectsConfirmation('Run the migrations now?', 'no')
        ->assertSuccessful();

    expect(config_path('inference.php'))->toBeFile()
        ->and(File::glob(database_path('migrations/*_create_inference_tables.php')))->toHaveCount(1);
});

it('does not publish its migration a second time', function () {
    $published = database_path('migrations/2026_01_01_000000_create_inference_tables.php');
    File::put($published, '<?php');

    $this->artisan('inference:install')
        ->expectsOutputToContain('already published')
        ->expectsConfirmation('Run the migrations now?', 'no')
        ->assertSuccessful();

    expect(File::glob(database_path('migrations/*_create_inference_tables.php')))->toBe([$published]);
});

it('builds its tables and drops them again', function () {
    $migration = require File::glob(__DIR__.'/../database/migrations/*_create_inference_tables.php')[0];

    $migration->up();

    expect(Schema::getTableListing(schemaQualified: false))->toContain(
        'ai_endpoints',
        'ai_provider_credentials',
        'ai_provider_pauses',
        'ai_provider_settings',
        'model_catalog',
        'model_price_versions',
        'model_prices',
        'model_routes',
        'workspace_ai_key_policies',
        'workspace_model_preferences',
        'workspace_model_settings',
    );

    $migration->down();

    expect(array_intersect(Schema::getTableListing(schemaQualified: false), [
        'ai_endpoints',
        'ai_provider_credentials',
        'ai_provider_pauses',
        'ai_provider_settings',
        'model_catalog',
        'model_price_versions',
        'model_prices',
        'model_routes',
        'workspace_ai_key_policies',
        'workspace_model_preferences',
        'workspace_model_settings',
    ]))->toBeEmpty();
});
