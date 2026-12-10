<?php

namespace App\Http\Controllers\Api\Internal\V1\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Api\Internal\V1\Channels\Concerns\ChecksChannelAvailability;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Internal\V1\Channels\SlackInstallLinkRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Channels\DiscordGuild;
use App\Models\Workspaces\Workspace;
use App\Services\Channels\ChannelApiException;
use App\Services\Channels\Discord\DiscordApi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/**
 * The workspace's Discord servers: whether Discord is set up on this
 * server, "Add to Discord", a server's channels for the deploy picker, and
 * removing a server.
 */
class DiscordConnectionController extends Controller
{
    use ChecksChannelAvailability;

    private const int LINK_MINUTES = 15;

    public function show(Workspace $workspace): JsonResponse
    {
        $this->requirePermission(Permission::AgentView);

        return ApiResponse::success(['discord' => [
            'available' => $this->configured(),
            'guilds' => DiscordGuild::query()
                ->where('workspace_id', $workspace->id)
                ->oldest()
                ->get()
                ->map(fn (DiscordGuild $guild): array => ['id' => $guild->id, 'guild_id' => $guild->guild_id, 'name' => $guild->name, 'connected_at' => $guild->created_at])
                ->all(),
        ]]);
    }

    /**
     * Adding the app to a server takes an admin of this workspace (and of
     * the Discord server).
     */
    public function install(SlackInstallLinkRequest $request, Workspace $workspace): JsonResponse
    {
        $this->requirePermission(Permission::ConnectorManage);
        $this->ensureChannelAvailable($workspace, Channel::Discord);
        abort_unless($this->configured(), 404, 'Discord is not set up on this server.');

        $state = Crypt::encrypt(array_filter([
            'workspace_id' => $workspace->id,
            'user_id' => $request->user()->id,
            'expires' => now()->addMinutes(self::LINK_MINUTES)->getTimestamp(),
            'return_to' => $request->validated('return_to'),
        ], fn (mixed $value): bool => $value !== null));

        return ApiResponse::success(['url' => 'https://discord.com/oauth2/authorize?'.http_build_query([
            'client_id' => config('channels.discord.application_id'),
            'scope' => 'bot applications.commands',
            'permissions' => config('channels.discord.permissions'),
            'response_type' => 'code',
            'redirect_uri' => route('hooks.channels.discord.oauth'),
            'state' => $state,
        ])]);
    }

    /**
     * Text channels to deploy an agent in, briefly cached.
     */
    public function channels(Workspace $workspace, DiscordGuild $guild, DiscordApi $discord): JsonResponse
    {
        $this->requirePermission(Permission::AgentManage);
        abort_if($guild->workspace_id !== $workspace->id, 404);

        try {
            $channels = Cache::remember("discord-channels:{$guild->id}", 60, fn (): array => $discord->textChannels($guild->guild_id));
        } catch (ChannelApiException) {
            return ApiResponse::error('Discord didn\'t return the server\'s channels. Try again in a moment.', 502);
        }

        return ApiResponse::success(['channels' => $channels]);
    }

    /**
     * Its conversations stay in the agents' history.
     */
    public function destroy(Workspace $workspace, DiscordGuild $guild): Response
    {
        $this->requirePermission(Permission::ConnectorManage);
        abort_if($guild->workspace_id !== $workspace->id, 404);

        $guild->deployments()->delete();
        $guild->delete();

        return ApiResponse::noContent();
    }

    private function configured(): bool
    {
        return filled(config('channels.discord.application_id'))
            && filled(config('channels.discord.public_key'))
            && filled(config('channels.discord.bot_token'))
            && filled(config('channels.discord.client_secret'));
    }
}
