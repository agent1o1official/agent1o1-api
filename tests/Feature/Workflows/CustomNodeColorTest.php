<?php

use App\Models\Nodes\CustomNode;
use App\Models\Nodes\NodeCategory;
use App\Models\User;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Facades\DB;
use Laravel\Passport\Passport;

/**
 * The workflow editor draws a node's colour into HTML, so anything but a plain
 * hex colour could carry markup into a colleague's browser.
 */
beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    Passport::actingAs($this->owner);
});

it('rejects a custom node colour that is not a hex colour', function (string $color) {
    $this->postJson("/api/v1/workspaces/{$this->workspace->id}/nodes", [
        'category_id' => NodeCategory::factory()->create()->id,
        'name' => 'Lookup',
        'color' => $color,
        'config_schema' => ['type' => 'object', 'properties' => []],
    ])->assertUnprocessable()->assertJsonValidationErrors('color');

    expect(CustomNode::query()->count())->toBe(0);
})->with([
    'attribute breakout' => '"onclick=alert(1) ',
    'css name' => 'red',
    'short hex' => '#f00',
    'hex with alpha' => '#ff000080',
]);

it('stores a custom node with a hex colour', function () {
    $this->postJson("/api/v1/workspaces/{$this->workspace->id}/nodes", [
        'category_id' => NodeCategory::factory()->create()->id,
        'name' => 'Lookup',
        'color' => '#6366F1',
        'config_schema' => ['type' => 'object', 'properties' => []],
    ])->assertCreated();

    expect(CustomNode::query()->sole()->color)->toBe('#6366F1');
});

it('rejects a non-hex colour when a custom node is updated', function () {
    $node = CustomNode::factory()->forWorkspace($this->workspace)->create();

    $this->patchJson("/api/v1/workspaces/{$this->workspace->id}/nodes/{$node->id}", [
        'color' => '"onclick=alert(1) ',
    ])->assertUnprocessable()->assertJsonValidationErrors('color');

    expect($node->fresh()->color)->toBe('#6366f1');
});

it('clears stored custom node colours that are not hex colours', function () {
    $unsafe = CustomNode::factory()->forWorkspace($this->workspace)->create();
    $safe = CustomNode::factory()->forWorkspace($this->workspace)->create(['color' => '#10b981']);
    DB::table('custom_nodes')->where('id', $unsafe->id)->update(['color' => '"onclick=alert(1) ']);

    (require database_path('migrations/2026_12_05_120000_clear_invalid_custom_node_colors.php'))->up();

    expect($unsafe->fresh()->color)->toBeNull()
        ->and($safe->fresh()->color)->toBe('#10b981');
});
