<?php

use Agent1o1\Agents\Tools\Memory\RememberTool;
use App\Models\Agents\Agent;
use App\Models\User;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Str;
use Laravel\Ai\Tools\Request;

it('creates a new memory scoped to the given user', function () {
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $agent = Agent::factory()->forWorkspace($workspace)->create();

    $tool = new RememberTool($agent, $owner->id);
    $tool->handle(new Request(['key' => 'favorite_color', 'value' => 'blue']));

    $memory = $agent->memories()->sole();
    expect($memory->key)->toBe('favorite_color');
    expect($memory->value)->toBe('blue');
    expect($memory->type)->toBe('fact');
    expect($memory->user_id)->toBe($owner->id);
});

it('creates a workspace-wide memory when no user is given', function () {
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $agent = Agent::factory()->forWorkspace($workspace)->create();

    $tool = new RememberTool($agent);
    $tool->handle(new Request(['key' => 'company_name', 'value' => 'Acme Inc']));

    expect($agent->memories()->sole()->user_id)->toBeNull();
});

it('updates the existing memory instead of duplicating it when the key is re-saved', function () {
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $agent = Agent::factory()->forWorkspace($workspace)->create();

    $tool = new RememberTool($agent, $owner->id);
    $tool->handle(new Request(['key' => 'favorite_color', 'value' => 'blue']));
    $tool->handle(new Request(['key' => 'favorite_color', 'value' => 'green', 'type' => 'preference']));

    expect($agent->memories()->count())->toBe(1);
    $memory = $agent->memories()->sole();
    expect($memory->value)->toBe('green');
    expect($memory->type)->toBe('preference');
});

it('does not collide across different users for the same key', function () {
    $owner = User::factory()->create();
    $other = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $agent = Agent::factory()->forWorkspace($workspace)->create();

    (new RememberTool($agent, $owner->id))->handle(new Request(['key' => 'favorite_color', 'value' => 'blue']));
    (new RememberTool($agent, $other->id))->handle(new Request(['key' => 'favorite_color', 'value' => 'green']));

    expect($agent->memories()->count())->toBe(2);
});

it('is exposed to the model as `remember` and steers personal facts to itself', function () {
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $agent = Agent::factory()->forWorkspace($workspace)->create();

    $tool = new RememberTool($agent, $owner->id);

    expect($tool->name())->toBe('remember');
    expect((string) $tool->description())->toContain('what to call them');
});

it('caps a long value so it cannot grow every later prompt without bound', function () {
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $agent = Agent::factory()->forWorkspace($workspace)->create();

    (new RememberTool($agent, $owner->id))->handle(new Request(['key' => str_repeat('k', 300), 'value' => str_repeat('a', 5000)]));

    $memory = $agent->memories()->sole();
    expect(mb_strlen($memory->key))->toBe(RememberTool::MAX_KEY_CHARS);
    expect(mb_strlen($memory->value))->toBe(RememberTool::MAX_VALUE_CHARS);
    expect($memory->value)->toEndWith('…');
});

it('saves nothing without a key or a value', function () {
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $agent = Agent::factory()->forWorkspace($workspace)->create();

    $result = (new RememberTool($agent, $owner->id))->handle(new Request(['key' => '   ', 'value' => 'blue']));

    expect((string) $result)->toStartWith('Nothing was saved');
    expect($agent->memories()->count())->toBe(0);
});

it('refuses a new fact once the scope is full but still updates an existing one', function () {
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $agent = Agent::factory()->forWorkspace($workspace)->create();

    $now = now();
    $agent->memories()->insert(collect(range(1, RememberTool::MAX_MEMORIES))->map(fn (int $i): array => [
        'id' => (string) Str::uuid(),
        'agent_id' => $agent->id,
        'user_id' => null,
        'key' => "fact_{$i}",
        'value' => 'x',
        'type' => 'fact',
        'created_at' => $now,
        'updated_at' => $now,
    ])->all());

    $tool = new RememberTool($agent);

    expect((string) $tool->handle(new Request(['key' => 'one_more', 'value' => 'y'])))->toStartWith('Nothing was saved');
    expect((string) $tool->handle(new Request(['key' => 'fact_1', 'value' => 'updated'])))->toBe('Remembered fact_1.');
    expect($agent->memories()->count())->toBe(RememberTool::MAX_MEMORIES);
    expect((string) (new RememberTool($agent, $owner->id))->handle(new Request(['key' => 'one_more', 'value' => 'y'])))->toBe('Remembered one_more.');
});
