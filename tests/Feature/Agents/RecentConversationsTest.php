<?php

use Agent1o1\Agents\Enums\AgentMessageRole;
use Agent1o1\Agents\Enums\Channel;
use App\Ai\Agents\Workspace\WorkspaceAgent;
use App\Enums\Channels\ChannelMessageDirection;
use App\Enums\Channels\ChannelMessageStatus;
use App\Enums\Workspaces\Role;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Models\Assistant\AssistantSlackInstall;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelMessage;
use App\Models\User;
use App\Services\Agents\AgentRunner;
use App\Services\Agents\ConversationSearch;
use App\Services\Agents\RecentConversations;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Str;

beforeEach(function () {
    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->agent = Agent::factory()->forWorkspace($this->workspace)->create();

    $this->conversation = function (?User $user, Channel $origin, string $title, array $messages): AgentSession {
        $session = $this->agent->sessions()->create(['workspace_id' => $this->workspace->id, 'user_id' => $user?->id, 'title' => $title]);
        $session->forceFill(['origin' => $origin])->save();

        foreach ($messages as [$role, $content]) {
            $session->messages()->create(['role' => $role, 'content' => $content]);
        }

        return $session;
    };

    $this->section = fn (AgentSession $session, ?string $userId = null): ?string => app(RecentConversations::class)
        ->sectionFor($this->agent, $session, $userId ?? $this->owner->id);
});

it('reminds the agent on WhatsApp of what this person said on Slack', function () {
    $slack = ($this->conversation)($this->owner, Channel::Slack, 'Acme renewal', [
        [AgentMessageRole::User, 'Can you draft the Acme renewal email?'],
        [AgentMessageRole::Assistant, 'Drafted it with a 10% discount, waiting on your OK.'],
    ]);
    $whatsapp = ($this->conversation)($this->owner, Channel::Whatsapp, 'Hi', []);

    $section = ($this->section)($whatsapp);

    expect($section)->toContain('This conversation is on WhatsApp.')
        ->toContain('- Slack, ')
        ->toContain('"Acme renewal"')
        ->toContain("conversation_id: {$slack->id}")
        ->toContain('they said: "Can you draft the Acme renewal email?"')
        ->toContain('you replied: "Drafted it with a 10% discount, waiting on your OK."');
});

it('lists only this person\'s other conversations with the agent', function () {
    $colleague = User::factory()->create();
    $this->workspace->members()->create(['user_id' => $colleague->id, 'role' => Role::Member, 'joined_at' => now()]);
    ($this->conversation)($colleague, Channel::Slack, 'Colleague', [[AgentMessageRole::User, 'colleague secret']]);
    $current = ($this->conversation)($this->owner, Channel::Web, 'Current', [[AgentMessageRole::User, 'the current question']]);

    expect(($this->section)($current))->toBeNull();

    ($this->conversation)($this->owner, Channel::Email, 'Older', [[AgentMessageRole::User, 'my own email']]);

    expect(($this->section)($current))->toContain('my own email')
        ->not->toContain('colleague secret')
        ->not->toContain('the current question');
});

it('says nothing to a stranger, or in a shared Slack channel where others read along', function () {
    ($this->conversation)($this->owner, Channel::Whatsapp, 'Private', [[AgentMessageRole::User, 'my phone number is 555']]);
    $current = ($this->conversation)($this->owner, Channel::Slack, 'Channel thread', []);

    $install = AssistantSlackInstall::query()->create([
        'slack_team_id' => 'T1', 'team_name' => 'Acme Slack', 'bot_token' => 'xoxb-test', 'bot_user_id' => 'UBOT',
        'workspace_id' => $this->workspace->id, 'installed_by' => $this->owner->id, 'scopes' => '',
    ]);
    $thread = ChannelConversation::query()->create([
        'workspace_id' => $this->workspace->id, 'agent_session_id' => $current->id, 'channel' => Channel::Slack,
        'connection_type' => $install->getMorphClass(), 'connection_id' => $install->id, 'thread_key' => 'C1:1.1',
    ]);
    $inbound = fn (bool $isDirect) => ChannelMessage::query()->create([
        'channel' => Channel::Slack, 'direction' => ChannelMessageDirection::Inbound, 'idempotency_key' => 'in:'.Str::uuid(),
        'conversation_id' => $thread->id, 'status' => ChannelMessageStatus::Handled, 'payload' => ['is_direct' => $isDirect],
    ]);

    $inbound(false);
    expect(($this->section)($current))->toBeNull();

    $this->travel(1)->seconds();
    $inbound(true);
    expect(($this->section)($current))->toContain('my phone number is 555');

    $anonymous = ($this->conversation)(null, Channel::Hosted, 'Visitor', []);
    expect(app(RecentConversations::class)->sectionFor($this->agent, $anonymous, null))->toBeNull();
});

it('adds the reminder to a turn a person starts, not to a triggered one', function () {
    WorkspaceAgent::fake(['Hello again.', 'Report.']);
    ($this->conversation)($this->owner, Channel::Slack, 'Earlier', [[AgentMessageRole::User, 'remember the Acme deal']]);

    $chat = ($this->conversation)($this->owner, Channel::Web, 'Now', []);
    app(AgentRunner::class)->run($chat, 'hi');

    $triggered = ($this->conversation)($this->owner, Channel::Web, 'Scheduled', []);
    app(AgentRunner::class)->run($triggered, 'weekly report', 'schedule');

    WorkspaceAgent::assertPrompted(fn ($prompt): bool => str_contains($prompt->agent->instructions(), 'remember the Acme deal') && $prompt->prompt === 'hi');
    WorkspaceAgent::assertPrompted(fn ($prompt): bool => ! str_contains($prompt->agent->instructions(), 'remember the Acme deal') && $prompt->prompt === 'weekly report');
});

it('says which channel each past conversation was on when searched or read', function () {
    $current = ($this->conversation)($this->owner, Channel::Web, 'Now', []);
    $slack = ($this->conversation)($this->owner, Channel::Slack, 'Acme', [[AgentMessageRole::User, 'the Acme renewal']]);

    $search = app(ConversationSearch::class);

    expect($search->search($this->agent, $this->owner->id, 'Acme renewal', $current->id)->first()['channel'])->toBe('Slack')
        ->and($search->read($this->agent, $this->owner->id, $slack->id)['channel'])->toBe('Slack');
});
