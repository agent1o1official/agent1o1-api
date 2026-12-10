<?php

use Agent1o1\Agents\Actions\CreateAgentSessionAction;
use Agent1o1\Agents\Actions\SendAgentMessageAction;
use Agent1o1\Agents\Prompts\WorkspaceAgent;
use Agent1o1\Toolbox\Runs\RunStatus;
use App\Enums\SuperAdmin\SuperAdminRole;
use App\Enums\Workspaces\AuditAction;
use App\Enums\Workspaces\Role;
use App\Models\Agents\Agent;
use App\Models\Runs\Run;
use App\Models\Runs\RunShare;
use App\Models\SuperAdmin\SuperAdminAuditLog;
use App\Models\User;
use App\Models\Workspaces\AuditLog;
use App\Services\Workspaces\WorkspaceService;
use Laravel\Passport\Passport;

beforeEach(function () {
    config(['app.frontend_url' => 'https://app.example.test']);

    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);

    $this->run = runGraph([
        'nodes' => [
            ['key' => 'pdf', 'type' => 'pdf_create', 'config' => ['content' => '# Hello {{ input.name }}', 'title' => 'Greeting']],
        ],
    ], ['name' => 'Ada', 'email' => 'ada@private.test'], $this->workspace);

    $this->shareUrl = fn (Run $run): string => "/api/v1/workspaces/{$this->workspace->id}/runs/{$run->id}/share";
    $this->tokenOf = fn (string $url): string => basename($url);
});

it('shares a run: the result and steps by default, the input hidden and files described, not sent', function () {
    Passport::actingAs($this->owner);

    $response = $this->putJson(($this->shareUrl)($this->run))->assertOk();
    $url = $response->json('data.share.url');

    expect($url)->toStartWith('https://app.example.test/s/')
        ->and($response->json('data.share'))->toMatchArray(['active' => true, 'show_input' => false, 'show_output' => true, 'show_steps' => true, 'expires_at' => null]);

    $this->getJson(($this->shareUrl)($this->run))->assertOk()->assertJsonPath('data.share.url', $url)->assertJsonPath('data.can_share', true);

    $public = $this->getJson('/api/v1/s/'.($this->tokenOf)($url))->assertOk()->json('data.run');

    expect($public)->toMatchArray([
        'kind' => 'workflow',
        'title' => $this->run->workflow->name,
        'workspace_name' => 'Acme',
        'status' => 'completed',
        'finished' => true,
        'input' => null,
        'shows' => ['input' => false, 'output' => true, 'steps' => true],
    ])
        ->and(json_encode($public['output']))->not->toContain('content_base64')
        ->and(json_encode($public['output']))->toContain('"file":true')
        ->and(array_column($public['steps'], 'name'))->toContain('Create PDF')
        ->and($public['steps'][0])->toHaveKeys(['name', 'type', 'status', 'duration_ms'])
        ->and($public['steps'][0])->not->toHaveKey('output')
        ->and($public['branding']['show'])->toBeTrue()
        ->and($public['branding']['url'])->toStartWith('https://app.example.test/signup?')
        ->and(RunShare::query()->sole()->view_count)->toBe(1);

    expect(AuditLog::query()->where('action', AuditAction::RunShared->value)->exists())->toBeTrue();
});

it('shows the input only when asked, hides the result when asked, and keeps meta free of the result', function () {
    Passport::actingAs($this->owner);
    $url = $this->putJson(($this->shareUrl)($this->run), ['show_input' => true, 'show_output' => false, 'show_steps' => false])->json('data.share.url');
    $token = ($this->tokenOf)($url);

    $public = $this->getJson("/api/v1/s/{$token}")->json('data.run');
    $meta = $this->getJson("/api/v1/s/{$token}/meta")->assertOk()->json('data.meta');

    expect($public['input'])->toMatchArray(['name' => 'Ada'])
        ->and($public['output'])->toBeNull()
        ->and($public['steps'])->toBeNull()
        ->and($meta)->toMatchArray(['title' => $this->run->workflow->name, 'site_name' => 'Acme', 'noindex' => true])
        ->and(json_encode($meta))->not->toContain('Ada')
        ->and(RunShare::query()->sole()->view_count)->toBe(1);
});

it('stops a link opening once it is revoked or expired, and a new share gets a new link', function () {
    Passport::actingAs($this->owner);
    $first = ($this->tokenOf)($this->putJson(($this->shareUrl)($this->run))->json('data.share.url'));

    $this->deleteJson(($this->shareUrl)($this->run))->assertOk()->assertJsonPath('data.share.active', false)->assertJsonPath('data.share.url', null);
    $this->getJson("/api/v1/s/{$first}")->assertNotFound();
    $this->getJson("/api/v1/s/{$first}/meta")->assertNotFound();

    $second = ($this->tokenOf)($this->putJson(($this->shareUrl)($this->run), ['expires_in_days' => 7])->json('data.share.url'));

    expect($second)->not->toBe($first)
        ->and(RunShare::query()->sole()->expires_at->isFuture())->toBeTrue();
    $this->getJson("/api/v1/s/{$first}")->assertNotFound();
    $this->getJson("/api/v1/s/{$second}")->assertOk();

    $this->travel(8)->days();
    $this->getJson("/api/v1/s/{$second}")->assertNotFound();
    $this->getJson('/api/v1/s/not-a-token')->assertNotFound();

    $this->putJson(($this->shareUrl)($this->run), ['expires_in_days' => 5])->assertUnprocessable()->assertJsonValidationErrors('expires_in_days');
});

it('lets a viewer see the link but not share, and hides other workspaces\' runs', function () {
    $viewer = User::factory()->create();
    $this->workspace->members()->create(['user_id' => $viewer->id, 'role' => Role::Viewer, 'joined_at' => now()]);
    $stranger = User::factory()->create();
    app(WorkspaceService::class)->create($stranger, ['name' => 'Globex']);

    Passport::actingAs($viewer);
    $this->getJson(($this->shareUrl)($this->run))->assertOk()->assertJsonPath('data.share', null);
    $this->putJson(($this->shareUrl)($this->run))->assertForbidden();
    $this->deleteJson(($this->shareUrl)($this->run))->assertForbidden();

    Passport::actingAs($stranger);
    $this->putJson(($this->shareUrl)($this->run))->assertStatus(403);

    expect(RunShare::query()->count())->toBe(0);
});

it('refuses to share a step inside another run, and keeps the badge on a plan that cannot remove it', function () {
    Passport::actingAs($this->owner);
    $child = Run::factory()->forWorkspace($this->workspace)->create(['parent_run_id' => $this->run->id]);

    $this->putJson(($this->shareUrl)($child))->assertUnprocessable();

    $share = $this->putJson(($this->shareUrl)($this->run), ['show_branding' => false])->json('data.share');

    expect($share['show_branding'])->toBeTrue();
});

it('says a failed run failed without its error', function () {
    Passport::actingAs($this->owner);
    $failed = Run::factory()->forWorkspace($this->workspace)->create(['status' => RunStatus::Failed, 'error' => 'SQLSTATE[HY000] internal host db-7', 'output' => ['partial' => 'x']]);

    $token = ($this->tokenOf)($this->putJson(($this->shareUrl)($failed))->json('data.share.url'));
    $public = $this->getJson("/api/v1/s/{$token}")->json('data.run');

    expect($public)->toMatchArray(['status' => 'failed', 'finished' => true, 'output' => null])
        ->and(json_encode($public))->not->toContain('SQLSTATE');
});

it('shares an agent\'s reply as the agent, without steps', function () {
    WorkspaceAgent::fake(['Here is your summary.']);
    $agent = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Ops Bot']);
    $session = app(CreateAgentSessionAction::class)->execute($agent, $this->owner, 'Chat');
    app(SendAgentMessageAction::class)->execute($session, 'Summarise my week');
    $run = $session->runs()->sole();

    Passport::actingAs($this->owner);
    $token = ($this->tokenOf)($this->putJson(($this->shareUrl)($run), ['show_input' => true])->json('data.share.url'));
    $public = $this->getJson("/api/v1/s/{$token}")->json('data.run');

    expect($public)->toMatchArray([
        'kind' => 'agent',
        'title' => 'Ops Bot',
        'input' => 'Summarise my week',
        'output' => 'Here is your summary.',
        'steps' => null,
    ])->and($public['agent']['name'])->toBe('Ops Bot');
});

it('lets a super admin list links and take one down with a reason', function () {
    $active = RunShare::factory()->forRun($this->run)->create(['created_by' => $this->owner->id]);
    $otherRun = Run::factory()->forWorkspace($this->workspace)->create();
    RunShare::factory()->forRun($otherRun)->revoked('Old')->create();
    $headers = superAdminHeaders(superAdmin(SuperAdminRole::Support));

    $listed = $this->withHeaders($headers)->getJson(saUrl('run-shares?status=active'))->assertOk();

    expect($listed->json('data'))->toHaveCount(1)
        ->and($listed->json('data.0'))->toMatchArray(['id' => $active->id, 'status' => 'active', 'url' => $active->url()])
        ->and($listed->json('data.0.workspace.name'))->toBe('Acme')
        ->and($listed->json('data.0.creator.id'))->toBe($this->owner->id);

    $this->withHeaders($headers)->deleteJson(saUrl("run-shares/{$active->id}"), ['reason' => 'Reported as spam content'])
        ->assertOk()
        ->assertJsonPath('data.status', 'revoked')
        ->assertJsonPath('data.revoked_reason', 'Reported as spam content');

    $this->getJson("/api/v1/s/{$active->token}")->assertNotFound();

    expect(SuperAdminAuditLog::query()->where('action', 'runs.share_revoked')->sole()->reason)->toBe('Reported as spam content')
        ->and(AuditLog::query()->where('action', AuditAction::RunShareRevoked->value)->exists())->toBeTrue();

    $this->withHeaders(superAdminHeaders(superAdmin(SuperAdminRole::Viewer)))
        ->deleteJson(saUrl("run-shares/{$active->id}"), ['reason' => 'Reported as spam content'])
        ->assertForbidden();
});
