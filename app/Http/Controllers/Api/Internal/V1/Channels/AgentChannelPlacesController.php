<?php

namespace App\Http\Controllers\Api\Internal\V1\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Contracts\Channels\SlackWorkspace;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Models\Agents\Agent;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\TelegramBot;
use App\Models\Workspaces\Workspace;
use App\Services\Channels\Slack\SlackApi;
use App\Services\Channels\Slack\SlackApiException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

/**
 * Where one of the agent's deployments can post, for picking where a
 * scheduled agent posts its reply (`TriggerChannelPosts`): the Slack
 * channels of a Slack deployment, or the groups and channels a Telegram bot
 * was added to (`TelegramBot::$chats`; Telegram won't list them, so only
 * those it was told about since).
 * Through the deployment's own connection: the workspace's Slack app, or the
 * agent's own. `is_member` says whether the app is in the channel yet:
 * posting in one it isn't in fails until someone invites it.
 */
class AgentChannelPlacesController extends Controller
{
    private const int CHANNELS_CACHE_SECONDS = 60;

    public function __invoke(Workspace $workspace, Agent $agent, ChannelDeployment $deployment, SlackApi $slack): JsonResponse
    {
        $this->requirePermission(Permission::AgentManage);
        $this->ensureBelongsToWorkspace($workspace, $agent);
        abort_if($deployment->agent_id !== $agent->id, 404);

        $connection = $deployment->connection;

        if ($deployment->channel === Channel::Telegram && $connection instanceof TelegramBot) {
            return ApiResponse::success(['channels' => collect($connection->chats ?? [])->map(fn (array $chat): array => [
                'id' => (string) $chat['id'],
                'name' => (string) $chat['title'],
                'type' => (string) $chat['type'],
                'is_member' => true,
            ])->values()->all()]);
        }

        if ($deployment->channel !== Channel::Slack || ! $connection instanceof SlackWorkspace) {
            return ApiResponse::error('Only a Slack or Telegram deployment has places to post in.', 422);
        }

        try {
            $channels = Cache::remember(
                "slack-channels:{$connection->getMorphClass()}:{$connection->getKey()}",
                self::CHANNELS_CACHE_SECONDS,
                fn (): array => $slack->channels($connection),
            );
        } catch (SlackApiException $e) {
            return ApiResponse::error($e->error === 'missing_scope'
                ? 'Reinstall the Slack app to let agents see your channels.'
                : 'Slack didn\'t return your channels. Try again in a moment.', 502);
        }

        return ApiResponse::success(['channels' => $channels]);
    }
}
