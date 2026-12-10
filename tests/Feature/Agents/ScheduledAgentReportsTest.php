<?php

use Agent1o1\Agents\Actions\SendAgentMessageAction;
use Agent1o1\Agents\Prompts\WorkspaceAgent;
use App\Enums\Notifications\NotificationType;
use App\Enums\Triggers\TriggerEventStatus;
use App\Enums\Workspaces\Role;
use App\Jobs\Triggers\FireTriggerEvent;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Models\Triggers\Trigger;
use App\Models\Triggers\TriggerEvent;
use App\Models\User;
use App\Models\Workflows\Workflow;
use App\Notifications\Agents\AgentReportNotification;
use App\Services\Triggers\TriggerService;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Facades\Notification;
use Laravel\Passport\Passport;

beforeEach(function () {
    config(['app.frontend_url' => 'https://app.example.test']);
    Notification::fake();

    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->agent = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Pipeline Bot']);

    $this->member = User::factory()->create();
    $this->workspace->members()->create(['user_id' => $this->member->id, 'role' => Role::Editor, 'joined_at' => now()]);

    $this->report = fn (array $emailReport): Trigger => Trigger::factory()->schedule('0 9 * * 1')->forAgent($this->agent)->create([
        'workspace_id' => $this->workspace->id,
        'created_by' => $this->owner->id,
        'config' => ['cron' => '0 9 * * 1', 'message' => 'Summarise the pipeline.', 'email_report' => $emailReport],
    ]);

    $this->fire = function (Trigger $trigger): TriggerEvent {
        $event = $trigger->events()->create([
            'source' => $trigger->type,
            'status' => TriggerEventStatus::Queued,
            'payload' => ['scheduled_at' => now()->toIso8601String()],
            'delivery_id' => 'd-'.fake()->uuid(),
        ]);

        (new FireTriggerEvent($trigger, $event))->handle(app(TriggerService::class));

        return $event->refresh();
    };
});

it('emails a scheduled agent\'s reply to the members picked, linking to the conversation', function () {
    WorkspaceAgent::fake(["## Pipeline\n\n- 4 new deals\n- 1 won"]);
    $outsider = User::factory()->create();
    $trigger = ($this->report)(['recipients' => [$this->owner->id, $this->member->id, $outsider->id], 'subject' => 'Weekly pipeline']);

    $event = ($this->fire)($trigger);
    $session = AgentSession::query()->sole();

    expect($event->status)->toBe(TriggerEventStatus::Fired)
        ->and($session->trigger_id)->toBe($trigger->id);

    Notification::assertSentTo([$this->owner, $this->member], AgentReportNotification::class, function (AgentReportNotification $notification) use ($session, $trigger): bool {
        return $notification->type === NotificationType::AgentReportReady
            && $notification->title === 'Weekly pipeline'
            && $notification->body === 'Pipeline 4 new deals 1 won'
            && $notification->data['trigger_id'] === $trigger->id
            && $notification->actionPath() === "/{$this->workspace->id}/agents/{$this->agent->id}/edit?session={$session->id}";
    });
    Notification::assertNotSentTo($outsider, AgentReportNotification::class);
});

it('puts the whole report in the email and attaches a PDF when asked', function () {
    WorkspaceAgent::fake(["## Pipeline\n\n| Stage | Deals |\n|---|---|\n| Won | 1 |\n\nAll good. <script>alert(1)</script> [x](javascript:alert(1))"]);

    ($this->fire)(($this->report)(['recipients' => [$this->member->id], 'attach_pdf' => true]));

    Notification::assertSentTo($this->member, AgentReportNotification::class, function (AgentReportNotification $notification): bool {
        $mail = $notification->toMail($this->member);

        return str_starts_with((string) $mail->subject, 'Pipeline Bot: your report - ')
            && count($mail->introLines) === 1
            && str_contains($html = (string) $mail->introLines[0], '<h2>Pipeline</h2>')
            && str_contains($html, '<td>Won</td>')
            && ! str_contains($html, '<script>')
            && ! str_contains($html, 'javascript:')
            && str_contains((string) $mail->render(), '>Won</td>')
            && $mail->actionText === 'Open the report'
            && count($mail->rawAttachments) === 1
            && $mail->rawAttachments[0]['name'] === 'pipeline-bot-your-report.pdf'
            && str_starts_with($mail->rawAttachments[0]['data'], '%PDF-');
    });
});

it('sends nothing without recipients, for a member who has left, or when the conversation is carried on', function () {
    WorkspaceAgent::fake(['First report.', 'A follow-up answer.', 'Another report.']);

    ($this->fire)(Trigger::factory()->schedule('0 9 * * 1')->forAgent($this->agent)->create([
        'workspace_id' => $this->workspace->id, 'created_by' => $this->owner->id, 'config' => ['cron' => '0 9 * * 1', 'message' => 'Hi'],
    ]));
    Notification::assertNothingSent();

    $trigger = ($this->report)(['recipients' => [$this->member->id]]);
    app(WorkspaceService::class)->removeMember($this->workspace, $this->member);
    ($this->fire)($trigger);
    Notification::assertNothingSent();

    $this->workspace->members()->withTrashed()->where('user_id', $this->member->id)->restore();
    ($this->fire)($trigger);
    $session = AgentSession::query()->latest()->latest('id')->where('trigger_id', $trigger->id)->firstOrFail();
    app(SendAgentMessageAction::class)->execute($session, 'And last month?');

    Notification::assertSentToTimes($this->member, AgentReportNotification::class, 1);
});

it('saves who a report goes to on an agent trigger, and refuses non-members and workflow triggers', function () {
    Passport::actingAs($this->owner);
    $workflow = Workflow::factory()->forWorkspace($this->workspace)->create();
    $create = fn (array $body) => $this->postJson("/api/v1/workspaces/{$this->workspace->id}/triggers", [
        'type' => 'schedule',
        ...$body,
    ]);

    $created = $create(['target_type' => 'agent', 'target_id' => $this->agent->id, 'config' => ['cron' => '0 9 * * 1', 'email_report' => ['recipients' => [$this->member->id], 'subject' => 'Weekly', 'attach_pdf' => true]]]);

    $created->assertCreated();
    expect(Trigger::query()->findOrFail($created->json('data.trigger.id'))->config['email_report'])
        ->toEqualCanonicalizing(['recipients' => [$this->member->id], 'subject' => 'Weekly', 'attach_pdf' => true]);

    $create(['target_type' => 'agent', 'target_id' => $this->agent->id, 'config' => ['cron' => '0 9 * * 1', 'email_report' => ['recipients' => [User::factory()->create()->id]]]])
        ->assertUnprocessable()->assertJsonValidationErrors('config.email_report.recipients.0');
    $create(['target_type' => 'agent', 'target_id' => $this->agent->id, 'config' => ['cron' => '0 9 * * 1', 'email_report' => ['recipients' => []]]])
        ->assertUnprocessable()->assertJsonValidationErrors('config.email_report.recipients');
    $create(['target_type' => 'workflow', 'target_id' => $workflow->id, 'config' => ['cron' => '0 9 * * 1', 'email_report' => ['recipients' => [$this->member->id]]]])
        ->assertUnprocessable()->assertJsonValidationErrors('config.email_report');
});
