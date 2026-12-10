<?php

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\ChannelMessageDirection;
use App\Enums\Channels\ChannelMessageStatus;
use App\Models\Agents\Agent;
use App\Models\Channels\ChannelConversation;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\ChannelMessage;
use App\Models\Channels\TelegramBot;
use App\Models\User;
use App\Services\Workspaces\WorkspaceService;

beforeEach(function () {
    $this->headers = superAdminHeaders(superAdmin());

    $workspace = app(WorkspaceService::class)->create(User::factory()->create(), ['name' => 'Acme']);
    $agent = Agent::factory()->forWorkspace($workspace)->create();
    $bot = TelegramBot::factory()->forAgent($agent)->create();
    ChannelDeployment::factory()->on($bot, $agent)->create(['channel' => Channel::Telegram]);
    $this->conversation = ChannelConversation::factory()->create([
        'workspace_id' => $workspace->id, 'channel' => Channel::Telegram, 'connection_type' => 'telegram_bot',
        'connection_id' => $bot->id, 'last_inbound_at' => now(),
    ]);

    $this->message = fn (ChannelMessageDirection $direction, ChannelMessageStatus $status, string $key, array $extra = []) => ChannelMessage::factory()->create([
        'channel' => Channel::Telegram, 'direction' => $direction, 'status' => $status, 'idempotency_key' => $key,
        'conversation_id' => $this->conversation->id, ...$extra,
    ]);
});

it('reports messages in and out by channel, and the replies that failed', function () {
    ($this->message)(ChannelMessageDirection::Inbound, ChannelMessageStatus::Handled, 'telegram:event:1');
    ($this->message)(ChannelMessageDirection::Inbound, ChannelMessageStatus::Ignored, 'telegram:event:2');
    ($this->message)(ChannelMessageDirection::Outbound, ChannelMessageStatus::Sent, 'run:a:final');
    ($this->message)(ChannelMessageDirection::Outbound, ChannelMessageStatus::Sent, 'run:a:turn');
    ($this->message)(ChannelMessageDirection::Outbound, ChannelMessageStatus::Failed, 'run:b:final', ['error' => 'telegram chat not found', 'attempts' => 3]);

    $report = $this->withHeaders($this->headers)->getJson(saUrl('system/channels?hours=24'))->assertOk()->json('data');
    $telegram = collect($report['channels'])->firstWhere('channel', 'telegram');

    expect($telegram)->status->toBe('ok')->deployments->toBe(1)->active_conversations->toBe(1)
        ->and($telegram['inbound'])->toMatchArray(['handled' => 1, 'ignored' => 1])
        ->and($telegram['outbound'])->toMatchArray(['sent' => 1, 'failed' => 1])
        ->and($report['connections']['telegram_bots'])->toBe(1)
        ->and($report['recent_failures'])->toHaveCount(1)
        ->and($report['recent_failures'][0])->toMatchArray(['channel' => 'telegram', 'error' => 'telegram chat not found', 'attempts' => 3]);
});

it('says which keys a half set-up channel is missing', function () {
    config(['channels.discord.application_id' => 'app-1', 'channels.discord.public_key' => null, 'channels.discord.bot_token' => null, 'channels.discord.client_secret' => null]);

    $discord = collect($this->withHeaders($this->headers)->getJson(saUrl('system/channels'))->json('data.channels'))->firstWhere('channel', 'discord');

    expect($discord['status'])->toBe('incomplete')
        ->and($discord['missing'])->toBe(['DISCORD_PUBLIC_KEY', 'DISCORD_BOT_TOKEN', 'DISCORD_CLIENT_SECRET']);
});

it('is for super admins only', function () {
    $this->getJson(saUrl('system/channels'))->assertUnauthorized();
});

it('fails the doctor command only for channels that are half set up', function () {
    $this->artisan('channels:doctor')->assertSuccessful();

    config(['channels.teams.app_id' => 'teams-app', 'channels.teams.app_password' => null]);

    $this->artisan('channels:doctor')->expectsOutputToContain('Microsoft Teams: missing TEAMS_APP_PASSWORD')->assertFailed();
});
