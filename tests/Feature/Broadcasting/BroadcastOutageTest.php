<?php

use App\Models\User;
use App\Models\Workflows\WorkflowPage;
use App\Models\Workflows\WorkflowPageComment;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Broadcasting\Broadcasters\Broadcaster;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\Exceptions;
use Laravel\Passport\Passport;

/**
 * Points broadcasting at a broadcaster that cannot be reached, the way
 * Reverb looks during a deploy.
 */
function breakTheBroadcaster(): void
{
    Broadcast::extend('unreachable', fn (): Broadcaster => new class extends Broadcaster
    {
        public function auth($request): mixed
        {
            return null;
        }

        public function validAuthenticationResponse($request, $result): mixed
        {
            return null;
        }

        public function broadcast(array $channels, $event, array $payload = []): void
        {
            throw new RuntimeException('Reverb is unreachable');
        }
    });

    config([
        'broadcasting.default' => 'unreachable',
        'broadcasting.connections.unreachable' => ['driver' => 'unreachable'],
    ]);
}

it('saves a page comment exactly once when the broadcaster is down, and reports the failure', function () {
    $owner = User::factory()->create();
    $workspace = app(WorkspaceService::class)->create($owner, ['name' => 'Acme']);
    $page = WorkflowPage::factory()->forWorkspace($workspace)->create();
    Passport::actingAs($owner);

    Exceptions::fake();
    breakTheBroadcaster();

    $this->postJson("/api/v1/workspaces/{$workspace->id}/pages/{$page->id}/comments", ['body' => 'Shorter title?'])
        ->assertCreated();

    expect(WorkflowPageComment::query()->where('workflow_page_id', $page->id)->count())->toBe(1);
    Exceptions::assertReported(RuntimeException::class);
});
