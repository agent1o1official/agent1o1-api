<?php

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\DeploymentScope;
use App\Enums\Workspaces\Role;
use App\Models\Agents\Agent;
use App\Models\Assistant\AssistantSlackInstall;
use App\Models\Billing\Plan;
use App\Models\Billing\PlanGrant;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\DiscordGuild;
use App\Models\User;
use App\Services\Workspaces\WorkspaceService;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;
use Laravel\Passport\Passport;

beforeEach(function () {
    config([
        'assistant.channels.slack.client_id' => 'slack-client',
        'assistant.channels.slack.client_secret' => 'slack-secret',
        'assistant.channels.slack.signing_secret' => 'signing-secret',
        'app.frontend_url' => 'https://app.example.test',
    ]);

    $this->owner = User::factory()->create();
    $this->workspace = app(WorkspaceService::class)->create($this->owner, ['name' => 'Acme']);
    $this->agent = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Sales Bot']);

    $this->install = fn (?string $scopes = null): AssistantSlackInstall => AssistantSlackInstall::query()->create([
        'slack_team_id' => 'T1', 'team_name' => 'Acme Slack', 'bot_token' => 'xoxb-test', 'bot_user_id' => 'UBOT',
        'workspace_id' => $this->workspace->id, 'installed_by' => $this->owner->id,
        'scopes' => $scopes ?? config('assistant.channels.slack.scopes'),
    ]);

    $this->addMember = function (Role $role): User {
        $user = User::factory()->create();
        $this->workspace->members()->create(['user_id' => $user->id, 'role' => $role, 'joined_at' => now()]);

        return $user;
    };

    $this->base = "/api/v1/workspaces/{$this->workspace->id}";
    $this->agentChannels = "{$this->base}/agents/{$this->agent->id}/channels";

    Passport::actingAs($this->owner);
});

it('reports the Slack connection, and asks installs made before agents to reinstall', function () {
    $this->getJson("{$this->base}/channels/slack")
        ->assertOk()
        ->assertJsonPath('data.slack.available', true)
        ->assertJsonPath('data.slack.installed', false);

    ($this->install)('chat:write,im:history,im:read,im:write,users:read,users:read.email');

    $this->getJson("{$this->base}/channels/slack")
        ->assertOk()
        ->assertJsonPath('data.slack.installed', true)
        ->assertJsonPath('data.slack.team_name', 'Acme Slack')
        ->assertJsonPath('data.slack.needs_reinstall', true)
        ->assertJsonPath('data.slack.missing_scopes.0', 'app_mentions:read');
});

it('makes an install link that brings the admin back to the agent', function () {
    $url = $this->postJson("{$this->base}/channels/slack/install", ['return_to' => "/{$this->workspace->id}/agents/{$this->agent->id}/edit"])
        ->assertOk()
        ->json('data.url');

    parse_str((string) parse_url($url, PHP_URL_QUERY), $query);
    expect(Crypt::decrypt($query['state']))->toMatchArray(['workspace_id' => $this->workspace->id, 'return_to' => "/{$this->workspace->id}/agents/{$this->agent->id}/edit"])
        ->and($query['scope'])->toContain('app_mentions:read');

    $this->postJson("{$this->base}/channels/slack/install", ['return_to' => '//evil.example'])->assertUnprocessable();
    $this->postJson("{$this->base}/channels/slack/install", ['return_to' => 'https://evil.example'])->assertUnprocessable();
});

it('sends the admin back where they started after installing', function () {
    Http::fake(['slack.com/api/oauth.v2.access' => Http::response([
        'ok' => true, 'access_token' => 'xoxb-new', 'bot_user_id' => 'UBOT', 'scope' => 'chat:write,app_mentions:read',
        'team' => ['id' => 'T9', 'name' => 'New Slack'],
    ])]);

    $state = Crypt::encrypt(['workspace_id' => $this->workspace->id, 'user_id' => $this->owner->id, 'expires' => now()->addMinutes(5)->getTimestamp(), 'return_to' => '/ws/agents/a1/edit?tab=channels']);

    $this->get('/api/hooks/assistant/slack/oauth?code=abc&state='.urlencode($state))
        ->assertRedirect('https://app.example.test/ws/agents/a1/edit?tab=channels&slack=connected');

    expect(AssistantSlackInstall::query()->sole()->scopes)->toBe('chat:write,app_mentions:read');
});

it('lists Slack channels for the picker', function () {
    ($this->install)();
    Http::fake(['slack.com/api/conversations.list*' => Http::response(['ok' => true, 'channels' => [
        ['id' => 'C2', 'name' => 'support', 'is_private' => false, 'is_member' => false],
        ['id' => 'C1', 'name' => 'sales', 'is_private' => false, 'is_member' => true],
    ], 'response_metadata' => ['next_cursor' => '']])]);

    $this->getJson("{$this->base}/channels/slack/channels")
        ->assertOk()
        ->assertJsonPath('data.channels.0.name', 'sales')
        ->assertJsonPath('data.channels.1.id', 'C2');
});

it('deploys an agent as the default, in a channel, and by name only', function () {
    ($this->install)();

    $this->postJson($this->agentChannels, ['channel' => 'slack', 'scope' => 'default'])->assertCreated();
    $this->postJson($this->agentChannels, ['channel' => 'slack', 'scope' => 'channel', 'external_ref' => 'C1', 'external_name' => 'sales'])
        ->assertCreated()
        ->assertJsonPath('data.deployment.external_name', 'sales');
    $this->postJson($this->agentChannels, ['channel' => 'slack', 'scope' => 'available'])->assertCreated();

    $this->getJson($this->agentChannels)
        ->assertOk()
        ->assertJsonCount(3, 'data.deployments');

    expect(ChannelDeployment::query()->where('agent_id', $this->agent->id)->pluck('scope')->map->value->sort()->values()->all())
        ->toBe(['available', 'channel', 'default']);
});

it('refuses a place another agent holds unless told to replace it', function () {
    ($this->install)();
    $other = Agent::factory()->forWorkspace($this->workspace)->create(['name' => 'Support']);
    ChannelDeployment::factory()->on(AssistantSlackInstall::query()->sole(), $other)->inChannel('C1')->create();

    $this->postJson($this->agentChannels, ['channel' => 'slack', 'scope' => 'channel', 'external_ref' => 'C1'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['scope' => 'Support already answers in this channel.']);

    $this->postJson($this->agentChannels, ['channel' => 'slack', 'scope' => 'channel', 'external_ref' => 'C1', 'replace' => true])->assertCreated();

    expect(ChannelDeployment::query()->sole()->agent_id)->toBe($this->agent->id);
});

it('needs Slack connected and a channel to deploy in', function () {
    $this->postJson($this->agentChannels, ['channel' => 'slack', 'scope' => 'default'])->assertUnprocessable();

    ($this->install)();

    $this->postJson($this->agentChannels, ['channel' => 'slack', 'scope' => 'channel'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['external_ref']);
    $this->postJson($this->agentChannels, ['channel' => 'mcp', 'scope' => 'default'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['channel']);
});

it('switches a deployment off and removes it, keeping its conversations in the agent\'s history', function () {
    ($this->install)();
    $deployment = ChannelDeployment::factory()->on(AssistantSlackInstall::query()->sole(), $this->agent)->create();
    $conversation = ChannelConversation::factory()->forDeployment($deployment)->create();

    $this->patchJson("{$this->agentChannels}/{$deployment->id}", ['enabled' => false])
        ->assertOk()
        ->assertJsonPath('data.deployment.enabled', false);

    $this->deleteJson("{$this->agentChannels}/{$deployment->id}")->assertNoContent();

    expect(ChannelDeployment::query()->count())->toBe(0)
        ->and($conversation->fresh()->deployment_id)->toBeNull()
        ->and($conversation->session()->exists())->toBeTrue();
});

it('lets members see deployments but only agent managers change them', function () {
    ($this->install)();
    $deployment = ChannelDeployment::factory()->on(AssistantSlackInstall::query()->sole(), $this->agent)->create();

    Passport::actingAs(($this->addMember)(Role::Member));

    $this->getJson($this->agentChannels)->assertOk();
    $this->postJson($this->agentChannels, ['channel' => 'slack', 'scope' => 'available'])->assertForbidden();
    $this->patchJson("{$this->agentChannels}/{$deployment->id}", ['enabled' => false])->assertForbidden();
    $this->deleteJson("{$this->agentChannels}/{$deployment->id}")->assertForbidden();
});

it('keeps another workspace\'s deployments out of reach', function () {
    $foreign = ChannelDeployment::factory()->create();

    $this->patchJson("{$this->agentChannels}/{$foreign->id}", ['enabled' => false])->assertNotFound();
    $this->deleteJson("{$this->agentChannels}/{$foreign->id}")->assertNotFound();

    expect($foreign->fresh()->enabled)->toBeTrue();
});

it('shows where a conversation started and links to its Slack thread', function () {
    ($this->install)();
    $deployment = ChannelDeployment::factory()->on(AssistantSlackInstall::query()->sole(), $this->agent)->create();
    $conversation = ChannelConversation::factory()->forDeployment($deployment)->create();

    $this->getJson("{$this->base}/agents/{$this->agent->id}/sessions")
        ->assertOk()
        ->assertJsonPath('data.0.origin', Channel::Slack->value)
        ->assertJsonPath('data.0.channel_url', "https://app.slack.com/client/T1/C1/thread/C1-{$conversation->context['thread_ts']}");
});

describe('email and hosted pages', function () {
    beforeEach(function () {
        config(['channels.email.domain' => 'agents.example.test', 'assistant.channels.email.inbound_token' => 'inbound-secret']);
    });

    it('says where agents get addresses and pages', function () {
        $this->getJson("{$this->base}/channels/options")
            ->assertOk()
            ->assertJsonPath('data.email.available', true)
            ->assertJsonPath('data.email.domain', 'agents.example.test')
            ->assertJsonPath('data.hosted.base_url', 'https://app.example.test/a/');
    });

    it('gives an agent an address from its name, or the one asked for', function () {
        $this->postJson($this->agentChannels, ['channel' => 'email'])
            ->assertCreated()
            ->assertJsonPath('data.deployment.address', 'sales-bot@agents.example.test');

        $this->postJson($this->agentChannels, ['channel' => 'email', 'external_ref' => 'Deals'])
            ->assertCreated()
            ->assertJsonPath('data.deployment.address', 'deals@agents.example.test');

        // Taken now, so the next suggestion moves on.
        $this->postJson($this->agentChannels, ['channel' => 'email'])
            ->assertCreated()
            ->assertJsonPath('data.deployment.address', 'sales-bot-2@agents.example.test');
    });

    it('refuses an address that is reserved, malformed or taken in another workspace', function () {
        config(['assistant.brand.email_local_part' => 'orb']);
        ChannelDeployment::factory()->email(Agent::factory()->create(), 'deals')->create();

        foreach (['orb' => 'reserved', 'postmaster' => 'reserved', '-bad-' => 'Use lowercase', 'deals' => 'already taken'] as $address => $problem) {
            $this->postJson($this->agentChannels, ['channel' => 'email', 'external_ref' => $address])
                ->assertUnprocessable()
                ->assertJsonPath('errors.external_ref.0', fn (string $message): bool => str_contains($message, $problem));
        }
    });

    it('gives an agent an email address and a page with the same name, each kept', function () {
        $this->postJson($this->agentChannels, ['channel' => 'email', 'external_ref' => 'sales'])->assertCreated();
        $this->postJson($this->agentChannels, ['channel' => 'hosted', 'external_ref' => 'sales'])->assertCreated();

        expect(ChannelDeployment::query()->where('agent_id', $this->agent->id)->pluck('channel')->map->value->sort()->values()->all())->toBe(['email', 'hosted']);
    });

    it('makes a hosted page and never shows its password', function () {
        $this->postJson($this->agentChannels, ['channel' => 'hosted', 'settings' => ['greeting' => 'Hi there', 'password' => 'secret']])
            ->assertCreated()
            ->assertJsonPath('data.deployment.slug', 'sales-bot')
            ->assertJsonPath('data.deployment.url', 'https://app.example.test/a/sales-bot')
            ->assertJsonPath('data.deployment.settings.greeting', 'Hi there')
            ->assertJsonPath('data.deployment.settings.has_password', true)
            ->assertJsonMissingPath('data.deployment.settings.password_hash');

        expect(ChannelDeployment::query()->sole()->settings['password_hash'])->not->toBe('secret');
    });

    it('changes a page\'s link and settings, and clears its password', function () {
        $page = ChannelDeployment::factory()->hosted($this->agent, 'old-link', ['password_hash' => 'x', 'greeting' => 'Hello'])->create();

        $this->patchJson("{$this->agentChannels}/{$page->id}", ['external_ref' => 'new-link', 'settings' => ['password' => '', 'allow_actions' => true]])
            ->assertOk()
            ->assertJsonPath('data.deployment.slug', 'new-link')
            ->assertJsonPath('data.deployment.settings.has_password', false)
            ->assertJsonPath('data.deployment.settings.allow_actions', true)
            ->assertJsonPath('data.deployment.settings.greeting', 'Hello');

        $this->patchJson("{$this->agentChannels}/{$page->id}", ['settings' => ['daily_message_limit' => 1_000_000]])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['settings.daily_message_limit']);
    });

    it('tells the page editor whether the plan can hide the badge', function () {
        $page = ChannelDeployment::factory()->hosted($this->agent, 'sales')->create();

        $this->patchJson("{$this->agentChannels}/{$page->id}", ['settings' => ['show_branding' => false]])
            ->assertOk()
            ->assertJsonPath('data.deployment.settings.show_branding', false)
            ->assertJsonPath('data.deployment.branding.can_remove', false);

        PlanGrant::factory()->forWorkspace($this->workspace)
            ->forPlan(Plan::factory()->create(['features' => ['remove_branding' => true]]))
            ->active()
            ->create();

        $this->patchJson("{$this->agentChannels}/{$page->id}", ['settings' => ['greeting' => 'Hi']])
            ->assertOk()
            ->assertJsonPath('data.deployment.branding.can_remove', true);
    });

    it('leaves branding off deployments that are not pages', function () {
        $this->postJson($this->agentChannels, ['channel' => 'email'])
            ->assertCreated()
            ->assertJsonPath('data.deployment.branding', null);
    });
});

describe('the /agent1o1 command', function () {
    beforeEach(function () {
        $this->slackInstall = ($this->install)();
        $this->owner->forceFill(['email' => 'owner@example.test'])->save();
        $this->slackEmail = 'owner@example.test';

        Http::fake(['slack.com/api/users.info*' => fn () => Http::response(['ok' => true, 'user' => ['profile' => ['email' => $this->slackEmail]]])]);

        $this->command = function (string $text, string $channel = 'C1') {
            $form = ['team_id' => 'T1', 'channel_id' => $channel, 'channel_name' => 'sales', 'user_id' => 'U1', 'text' => $text];
            $body = http_build_query($form);
            $timestamp = time();

            return $this->call('POST', '/api/hooks/assistant/slack/commands', $form, [], [], [
                'CONTENT_TYPE' => 'application/x-www-form-urlencoded',
                'HTTP_X_SLACK_REQUEST_TIMESTAMP' => (string) $timestamp,
                'HTTP_X_SLACK_SIGNATURE' => 'v0='.hash_hmac('sha256', "v0:{$timestamp}:{$body}", 'signing-secret'),
            ], $body);
        };
    });

    it('sets and clears the channel\'s agent', function () {
        ($this->command)('use sales bot')->assertOk()->assertJsonPath('text', fn (string $text): bool => str_contains($text, '*Sales Bot* now answers mentions in this channel'));

        $deployment = ChannelDeployment::query()->sole();
        expect($deployment->scope)->toBe(DeploymentScope::Channel)
            ->and($deployment->external_ref)->toBe('C1')
            ->and($deployment->external_name)->toBe('sales');

        ($this->command)('agents')->assertOk()->assertJsonPath('text', fn (string $text): bool => str_contains($text, '*Sales Bot* answers mentions here.'));

        ($this->command)('clear')->assertOk();
        expect(ChannelDeployment::query()->count())->toBe(0);
    });

    it('only lets agent managers change who answers', function () {
        $member = ($this->addMember)(Role::Member);
        $member->forceFill(['email' => 'member@example.test'])->save();
        $this->slackEmail = 'member@example.test';

        ($this->command)('use Sales Bot')->assertOk()->assertJsonPath('text', 'Only members who may manage agents can change who answers here.');

        expect(ChannelDeployment::query()->count())->toBe(0);
    });

    it('says so when the agent doesn\'t exist', function () {
        ($this->command)('use Nobody')->assertOk()->assertJsonPath('text', "There's no agent called *Nobody* in this workspace.");
    });
});

it('leaves a Slack workspace with whoever connected it first', function () {
    ($this->install)();
    Http::fake(['slack.com/api/oauth.v2.access' => Http::response([
        'ok' => true, 'access_token' => 'xoxb-theirs', 'bot_user_id' => 'UBOT', 'scope' => 'chat:write',
        'team' => ['id' => 'T1', 'name' => 'Acme Slack'],
    ])]);

    $stranger = User::factory()->create();
    $theirs = app(WorkspaceService::class)->create($stranger, ['name' => 'Other']);
    $state = Crypt::encrypt(['workspace_id' => $theirs->id, 'user_id' => $stranger->id, 'expires' => now()->addMinutes(5)->getTimestamp()]);

    $this->get('/api/hooks/assistant/slack/oauth?code=abc&state='.urlencode($state))
        ->assertRedirect("https://app.example.test/{$theirs->id}/assistant?slack=taken");

    $install = AssistantSlackInstall::query()->sole();
    expect($install->workspace_id)->toBe($this->workspace->id)
        ->and($install->bot_token)->toBe('xoxb-test');
});

it('deploys to the Discord server it names, never another workspace\'s', function () {
    $first = DiscordGuild::factory()->forWorkspace($this->workspace)->create(['created_at' => now()->subDay()]);
    $second = DiscordGuild::factory()->forWorkspace($this->workspace)->create();
    $foreign = DiscordGuild::factory()->forWorkspace(app(WorkspaceService::class)->create(User::factory()->create(), ['name' => 'Other']))->create();

    $place = ['channel' => 'discord', 'scope' => 'channel', 'external_ref' => '12345'];

    $this->postJson($this->agentChannels, [...$place, 'connection_id' => $second->id])->assertCreated();

    expect(ChannelDeployment::query()->sole()->connection_id)->toBe($second->id);

    $this->postJson($this->agentChannels, [...$place, 'connection_id' => $foreign->id])->assertUnprocessable()->assertJsonValidationErrors('connection_id');
});
