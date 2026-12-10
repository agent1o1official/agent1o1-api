<?php

use Agent1o1\Agents\Prompts\WorkspaceAgent;
use Agent1o1\Toolbox\Runs\RunStatus;
use App\Models\Agents\Agent;
use App\Models\Assistant\AssistantSlackInstall;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\SlackWorkflowStep;
use App\Models\Runs\Run;
use App\Models\User;
use App\Models\Workflows\Workflow;
use App\Services\Channels\Slack\SlackWorkflowSteps;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    config([
        'assistant.channels.slack.signing_secret' => 'signing-secret',
        'app.frontend_url' => 'https://app.example.test',
        'channels.slack.native_streaming' => false,
        'channels.slack.canvas_min_chars' => 0,
    ]);

    $this->owner = User::factory()->create(['email' => 'owner@example.test']);
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->agent = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Sales Bot', 'description' => 'Knows the pipeline.']);

    $this->install = AssistantSlackInstall::query()->create([
        'slack_team_id' => 'T1', 'team_name' => 'Acme Slack', 'bot_token' => 'xoxb-test',
        'bot_user_id' => 'UBOT', 'workspace_id' => $this->workspace->id, 'installed_by' => $this->owner->id,
        'scopes' => config('assistant.channels.slack.scopes'),
    ]);
    ChannelDeployment::factory()->on($this->install, $this->agent)->create();

    $this->postedTs = 500;
    $this->slackEmail = 'owner@example.test';
    $this->canvasResponse = ['ok' => true, 'canvas_id' => 'F123'];
    Http::fake([
        'slack.com/api/users.info*' => fn () => Http::response(['ok' => true, 'user' => ['name' => 'owner', 'profile' => ['email' => $this->slackEmail, 'display_name' => 'Owner']]]),
        'slack.com/api/chat.postMessage' => fn () => Http::response(['ok' => true, 'ts' => (string) ++$this->postedTs.'.0001']),
        'slack.com/api/chat.startStream' => Http::response(['ok' => true, 'ts' => '900.0001']),
        'slack.com/api/files.info*' => Http::response(['ok' => true, 'file' => ['permalink' => 'https://acme.slack.com/docs/T1/F123']]),
        'slack.com/api/canvases.create' => fn () => Http::response($this->canvasResponse),
        'slack.com/api/*' => Http::response(['ok' => true]),
    ]);

    $this->event = function (array $event, string $eventId = 'Ev1') {
        $body = (string) json_encode(['type' => 'event_callback', 'team_id' => 'T1', 'event_id' => $eventId, 'event' => $event]);
        $timestamp = time();

        return $this->call('POST', '/api/hooks/assistant/slack/events', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_SLACK_REQUEST_TIMESTAMP' => (string) $timestamp,
            'HTTP_X_SLACK_SIGNATURE' => 'v0='.hash_hmac('sha256', "v0:{$timestamp}:{$body}", 'signing-secret'),
        ], $body);
    };

    $this->mention = fn (string $text): array => ['type' => 'app_mention', 'user' => 'U1', 'channel' => 'C1', 'ts' => '100.1', 'text' => "<@UBOT> {$text}"];

    $this->sent = fn (string $method): array => collect(Http::recorded())
        ->filter(fn (array $pair): bool => str_contains($pair[0]->url(), "slack.com/api/{$method}"))
        ->map(fn (array $pair): array => $pair[0]->data())
        ->values()
        ->all();

    $this->step = fn (string $callbackId, array $inputs, string $executionId = 'Fx1'): array => [
        'type' => 'function_executed',
        'function' => ['id' => 'Fn1', 'callback_id' => $callbackId, 'title' => 'Step'],
        'inputs' => $inputs,
        'function_execution_id' => $executionId,
        'workflow_execution_id' => 'Wf1',
        'event_ts' => '1.1',
        'bot_access_token' => 'xwfp-execution',
    ];
});

it('streams the answer with Slack\'s own streaming, in place of the placeholder', function () {
    config(['channels.slack.native_streaming' => true, 'channels.streaming.interval_seconds' => 0]);
    $answer = str_repeat('The pipeline grew in every region this quarter. ', 8);
    WorkspaceAgent::fake([$answer]);

    ($this->event)(($this->mention)('how is the pipeline?'))->assertOk();

    $start = ($this->sent)('chat.startStream');
    expect($start)->toHaveCount(1)
        ->and($start[0])->toMatchArray(['channel' => 'C1', 'thread_ts' => '100.1', 'recipient_user_id' => 'U1', 'recipient_team_id' => 'T1'])
        ->and(trim($answer))->toStartWith($start[0]['markdown_text']);

    expect(($this->sent)('chat.delete')[0])->toMatchArray(['channel' => 'C1', 'ts' => '501.0001']);

    $streamed = $start[0]['markdown_text']
        .collect(($this->sent)('chat.appendStream'))->pluck('markdown_text')->implode('')
        .collect(($this->sent)('chat.stopStream'))->pluck('markdown_text')->implode('');

    expect(($this->sent)('chat.stopStream'))->toHaveCount(1)
        ->and(($this->sent)('chat.stopStream')[0]['ts'])->toBe('900.0001')
        ->and($streamed)->toBe(trim($answer))
        ->and(collect(($this->sent)('chat.update'))->pluck('text'))->not->toContain(trim($answer));
});

it('edits the placeholder as before when native streaming is off', function () {
    WorkspaceAgent::fake(['Pipeline is $1.2M.']);

    ($this->event)(($this->mention)('how is the pipeline?'))->assertOk();

    expect(($this->sent)('chat.startStream'))->toBe([])
        ->and(collect(($this->sent)('chat.update'))->last())->toMatchArray(['ts' => '501.0001', 'text' => 'Pipeline is $1.2M.']);
});

it('puts a long answer in a canvas the channel can read, and links it from the thread', function () {
    config(['channels.slack.canvas_min_chars' => 200]);
    $answer = "# Q3 report\n\n".str_repeat('Every region grew this quarter. ', 20)."\n\n".str_repeat('EMEA led with new logos. ', 20);
    WorkspaceAgent::fake([$answer]);

    ($this->event)(($this->mention)('write the Q3 report'))->assertOk();

    expect(($this->sent)('canvases.create')[0])->toMatchArray(['document_content' => ['type' => 'markdown', 'markdown' => trim($answer)]])
        ->and(($this->sent)('canvases.access.set')[0])->toMatchArray(['canvas_id' => 'F123', 'access_level' => 'read', 'channel_ids' => ['C1']]);

    $final = collect(($this->sent)('chat.update'))->last()['text'];
    expect($final)->toContain('*Q3 report*')
        ->toContain('<https://acme.slack.com/docs/T1/F123|Read the full answer in the canvas>')
        ->not->toContain('EMEA led with new logos.');
});

it('keeps a long answer a message when Slack won\'t make a canvas', function () {
    config(['channels.slack.canvas_min_chars' => 50]);
    $this->canvasResponse = ['ok' => false, 'error' => 'free_teams_cannot_create_non_tabbed_canvases'];
    $answer = str_repeat('Every region grew this quarter. ', 5);
    WorkspaceAgent::fake([$answer]);

    ($this->event)(($this->mention)('write the Q3 report'))->assertOk();

    expect(collect(($this->sent)('chat.update'))->last()['text'])->toBe(trim($answer));
});

it('previews links to the workspace\'s agents, workflows and runs, and nothing else', function () {
    $workflow = Workflow::factory()->forWorkspace($this->workspace)->published()->create(['name' => 'Lead intake']);
    $other = app(WorkspaceService::class)->create(User::factory()->create(), ['name' => 'Other']);
    $theirs = Agent::factory()->forWorkspace($other)->create(['name' => 'Their Bot']);

    $links = [
        $agentUrl = "https://app.example.test/{$this->workspace->id}/agents/{$this->agent->id}/edit",
        $workflowUrl = "https://app.example.test/{$this->workspace->id}/playbooks/{$workflow->id}",
        "https://app.example.test/{$other->id}/agents/{$theirs->id}/edit",
        'https://elsewhere.test/agents/1',
    ];

    ($this->event)(['type' => 'link_shared', 'channel' => 'C1', 'user' => 'U1', 'message_ts' => '200.1', 'links' => array_map(fn (string $url): array => ['url' => $url, 'domain' => parse_url($url, PHP_URL_HOST)], $links)])->assertOk();

    $unfurl = ($this->sent)('chat.unfurl')[0];

    expect($unfurl)->toMatchArray(['channel' => 'C1', 'ts' => '200.1'])
        ->and(array_keys($unfurl['unfurls']))->toBe([$agentUrl, $workflowUrl])
        ->and($unfurl['unfurls'][$agentUrl]['blocks'][0]['text']['text'])->toContain('Sales Bot')->toContain('Knows the pipeline.')
        ->and($unfurl['unfurls'][$agentUrl]['blocks'][0]['accessory']['url'])->toBe($agentUrl)
        ->and($unfurl['unfurls'][$workflowUrl]['blocks'][1]['elements'][0]['text'])->toBe('Workflow · Published');
});

it('answers a Workflow Builder step with the agent\'s answer, acting for the person asking', function () {
    WorkspaceAgent::fake(['Pipeline is $1.2M.']);

    ($this->event)(($this->step)(SlackWorkflowSteps::ASK_AGENT, ['agent' => 'sales bot', 'question' => 'How is the pipeline?', 'asked_by' => 'U1']))->assertOk();

    $step = SlackWorkflowStep::query()->sole();
    $run = Run::query()->findOrFail($step->run_id);

    expect($run->runnable->user_id)->toBe($this->owner->id)
        ->and($run->trigger_type)->toBe(SlackWorkflowSteps::TRIGGER_TYPE)
        ->and($step->completed_at)->not->toBeNull()
        ->and(($this->sent)('functions.completeSuccess')[0])->toMatchArray([
            'function_execution_id' => 'Fx1',
            'outputs' => ['answer' => 'Pipeline is $1.2M.', 'conversation_link' => "https://app.example.test/{$this->workspace->id}/agents/{$this->agent->id}/edit?session={$run->runnable_id}"],
        ]);

    Http::assertSent(fn ($request): bool => str_contains($request->url(), 'functions.completeSuccess') && $request->hasHeader('Authorization', 'Bearer xwfp-execution'));

    // Slack sending the same execution again starts nothing new.
    ($this->event)(($this->step)(SlackWorkflowSteps::ASK_AGENT, ['agent' => 'Sales Bot', 'question' => 'How is the pipeline?', 'asked_by' => 'U1']), 'Ev2')->assertOk();
    expect(Run::query()->count())->toBe(1);
});

it('refuses a step for someone who isn\'t a member, or an agent that isn\'t on Slack', function () {
    $this->slackEmail = 'stranger@example.test';

    ($this->event)(($this->step)(SlackWorkflowSteps::ASK_AGENT, ['agent' => 'Sales Bot', 'question' => 'Hi', 'asked_by' => 'U9'], 'Fx1'), 'Ev1')->assertOk();
    ($this->event)(($this->step)(SlackWorkflowSteps::ASK_AGENT, ['agent' => 'Nobody', 'question' => 'Hi', 'asked_by' => 'U9'], 'Fx2'), 'Ev2')->assertOk();

    $errors = collect(($this->sent)('functions.completeError'))->pluck('error', 'function_execution_id');

    expect($errors['Fx1'])->toContain('member of Acme')
        ->and($errors['Fx2'])->toContain('No agent called "Nobody"')->toContain('Sales Bot')
        ->and(Run::query()->count())->toBe(0);
});

it('runs a published workflow from a step and hands back its output', function () {
    $workflow = Workflow::factory()->forWorkspace($this->workspace)->published()->create(['name' => 'Lead intake', 'allow_slack_runs' => true]);

    ($this->event)(($this->step)(SlackWorkflowSteps::RUN_WORKFLOW, ['workflow' => 'lead intake', 'input' => '{"email": "sam@example.test"}', 'asked_by' => 'U1']))->assertOk();

    $step = SlackWorkflowStep::query()->sole();
    $run = Run::query()->findOrFail($step->run_id);

    expect($run->workflow_id)->toBe($workflow->id)
        ->and($run->input)->toBe(['email' => 'sam@example.test'])
        ->and($run->triggered_by)->toBe($this->owner->id);

    if ($step->fresh()->completed_at === null) {
        $run->forceFill(['status' => RunStatus::Completed, 'output' => ['ok' => true], 'finished_at' => now()])->save();
        app(SlackWorkflowSteps::class)->finish($run);
    }

    $outputs = ($this->sent)('functions.completeSuccess')[0]['outputs'];

    expect($outputs['status'])->toBe('completed')
        ->and($outputs['run_link'])->toBe("https://app.example.test/{$this->workspace->id}/trail?run={$run->id}");
});

it('refuses to run a workflow from Slack until it is allowed', function () {
    Workflow::factory()->forWorkspace($this->workspace)->published()->create(['name' => 'Lead intake']);

    ($this->event)(($this->step)(SlackWorkflowSteps::RUN_WORKFLOW, ['workflow' => 'Lead intake', 'asked_by' => 'U1']))->assertOk();

    expect(($this->sent)('functions.completeError')[0]['error'])->toContain('can\'t be run from Slack')->toContain('Allow running from Slack')
        ->and(Run::query()->count())->toBe(0);
});

it('refuses a workflow step whose input isn\'t a JSON object', function () {
    Workflow::factory()->forWorkspace($this->workspace)->published()->create(['name' => 'Lead intake', 'allow_slack_runs' => true]);

    ($this->event)(($this->step)(SlackWorkflowSteps::RUN_WORKFLOW, ['workflow' => 'Lead intake', 'input' => 'sam@example.test', 'asked_by' => 'U1']))->assertOk();

    expect(($this->sent)('functions.completeError')[0]['error'])->toContain('must be a JSON object')
        ->and(Run::query()->count())->toBe(0);
});
