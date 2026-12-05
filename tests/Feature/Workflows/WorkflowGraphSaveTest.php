<?php

use App\Models\User;
use App\Models\Workflows\Workflow;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Testing\TestResponse;
use Laravel\Passport\Passport;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->workflow = Workflow::factory()->forWorkspace($this->workspace)->create();
    Passport::actingAs($this->owner);
});

/**
 * @param  array<string, mixed>  $mapping
 * @return array{key: string, type: string, config: array<string, mixed>, position: array{x: int, y: int}}
 */
function graphSaveNode(string $key, array $mapping = [], int $x = 0): array
{
    return ['key' => $key, 'type' => 'transform', 'config' => ['mapping' => $mapping], 'position' => ['x' => $x, 'y' => 0]];
}

function putWorkflowGraph(Workflow $workflow, array $graph): TestResponse
{
    return test()->putJson("/api/v1/workspaces/{$workflow->workspace_id}/workflows/{$workflow->id}/graph", $graph);
}

it('counts graph saves and returns the new version', function () {
    putWorkflowGraph($this->workflow, ['nodes' => [graphSaveNode('a')], 'edges' => []])
        ->assertOk()
        ->assertJsonPath('data.workflow.graph_version', 1);

    putWorkflowGraph($this->workflow, ['nodes' => [graphSaveNode('a')], 'edges' => [], 'base_version' => 1])
        ->assertOk()
        ->assertJsonPath('data.workflow.graph_version', 2);
});

it('refuses a save made from a stale copy of the graph', function () {
    putWorkflowGraph($this->workflow, ['nodes' => [graphSaveNode('mine')], 'edges' => [], 'base_version' => 0])->assertOk();

    putWorkflowGraph($this->workflow, ['nodes' => [graphSaveNode('theirs')], 'edges' => [], 'base_version' => 0])
        ->assertConflict()
        ->assertJsonPath('graph_version', 1);

    expect($this->workflow->nodes()->pluck('key')->all())->toBe(['mine'])
        ->and($this->workflow->fresh()->graph_version)->toBe(1);
});

it('still accepts a save that does not say which version it started from', function () {
    putWorkflowGraph($this->workflow, ['nodes' => [graphSaveNode('a')], 'edges' => []])->assertOk();

    putWorkflowGraph($this->workflow, ['nodes' => [graphSaveNode('b')], 'edges' => []])->assertOk();

    expect($this->workflow->nodes()->pluck('key')->all())->toBe(['b']);
});

it('updates nodes in place and only writes what changed', function () {
    putWorkflowGraph($this->workflow, [
        'nodes' => [graphSaveNode('a'), graphSaveNode('b'), graphSaveNode('c')],
        'edges' => [['from' => 'a', 'to' => 'b'], ['from' => 'b', 'to' => 'c']],
    ])->assertOk();

    $nodeIds = $this->workflow->nodes()->pluck('id', 'key');
    $edgeIds = $this->workflow->edges()->pluck('id')->sort()->values();
    $untouchedAt = $this->workflow->nodes()->where('key', 'a')->value('updated_at');
    $this->travel(1)->minutes();

    putWorkflowGraph($this->workflow, [
        'nodes' => [graphSaveNode('a'), graphSaveNode('b', ['greeting' => 'input.name']), graphSaveNode('c')],
        'edges' => [['from' => 'a', 'to' => 'b'], ['from' => 'b', 'to' => 'c']],
        'base_version' => 1,
    ])->assertOk();

    expect($this->workflow->nodes()->pluck('id', 'key')->all())->toBe($nodeIds->all())
        ->and($this->workflow->edges()->pluck('id')->sort()->values()->all())->toBe($edgeIds->all())
        ->and($this->workflow->nodes()->where('key', 'a')->value('updated_at'))->toEqual($untouchedAt)
        ->and($this->workflow->nodes()->where('key', 'b')->sole()->config)->toBe(['mapping' => ['greeting' => 'input.name']]);
});

it('removes nodes and edges that are gone and adds new ones', function () {
    putWorkflowGraph($this->workflow, [
        'nodes' => [graphSaveNode('a'), graphSaveNode('b')],
        'edges' => [['from' => 'a', 'to' => 'b']],
    ])->assertOk();

    putWorkflowGraph($this->workflow, [
        'nodes' => [graphSaveNode('a'), graphSaveNode('c')],
        'edges' => [['from' => 'a', 'to' => 'c']],
    ])->assertOk();

    $graph = $this->workflow->fresh()->draftGraph();

    expect(collect($graph['nodes'])->pluck('key')->sort()->values()->all())->toBe(['a', 'c'])
        ->and($graph['edges'])->toBe([['from' => 'a', 'to' => 'c', 'condition' => null]]);
});

it('keeps a pin across saves but drops it when the node type changes', function () {
    putWorkflowGraph($this->workflow, ['nodes' => [graphSaveNode('a'), graphSaveNode('b')], 'edges' => []])->assertOk();
    $this->workflow->nodes()->update(['pinned_data' => json_encode(['ok' => true]), 'pinned_at' => now()]);

    putWorkflowGraph($this->workflow, [
        'nodes' => [
            graphSaveNode('a', ['moved' => 'input.x'], x: 100),
            ['key' => 'b', 'type' => 'run_code', 'config' => ['operations' => [['op' => 'copy', 'output' => 'copied', 'path' => 'input.x']]], 'position' => null],
        ],
        'edges' => [],
    ])->assertOk();

    expect($this->workflow->nodes()->where('key', 'a')->sole()->pinned_data)->toBe(['ok' => true])
        ->and($this->workflow->nodes()->where('key', 'b')->sole()->pinned_data)->toBeNull();
});
