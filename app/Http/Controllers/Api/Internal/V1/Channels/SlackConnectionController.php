<?php

namespace App\Http\Controllers\Api\Internal\V1\Channels;

use App\Enums\Channels\ChannelMessageDirection;
use App\Enums\Channels\ChannelMessageStatus;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Internal\V1\Channels\SlackInstallLinkRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Assistant\AssistantSlackInstall;
use App\Models\Channels\ChannelMessage;
use App\Models\Workspaces\Workspace;
use App\Services\Channels\Slack\SlackApi;
use App\Services\Channels\Slack\SlackApiException;
use App\Services\Channels\Slack\SlackInstallLinks;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

/**
 * The workspace's Slack connection as agents see it: whether the platform's
 * Slack app is installed, whether it needs reinstalling for agents, how
 * delivery is going, and its channels for the deploy picker.
 */
class SlackConnectionController extends Controller
{
    private const int CHANNELS_CACHE_SECONDS = 60;

    public function show(Workspace $workspace, SlackInstallLinks $links): JsonResponse
    {
        $this->requirePermission(Permission::AgentView);

        $install = AssistantSlackInstall::query()->where('workspace_id', $workspace->id)->first();

        $lastFailure = $install === null ? null : ChannelMessage::query()
            ->where('direction', ChannelMessageDirection::Outbound)
            ->where('status', ChannelMessageStatus::Failed)
            ->whereHas('conversation', fn ($query) => $query->onConnection($install))
            ->latest('updated_at')
            ->first(['error', 'updated_at']);

        return ApiResponse::success(['slack' => [
            'available' => $links->configured(),
            'installed' => $install !== null,
            'team_id' => $install?->slack_team_id,
            'team_name' => $install?->team_name,
            'missing_scopes' => $install?->missingAgentScopes() ?? [],
            'needs_reinstall' => $install !== null && $install->missingAgentScopes() !== [],
            'command' => config('assistant.channels.slack.command'),
            'last_failure' => $lastFailure === null ? null : ['error' => $lastFailure->error, 'at' => $lastFailure->updated_at],
        ]]);
    }

    /**
     * Installing the app connects a whole Slack workspace, so it needs an
     * admin of this one.
     */
    public function install(SlackInstallLinkRequest $request, Workspace $workspace, SlackInstallLinks $links): JsonResponse
    {
        $this->requirePermission(Permission::ConnectorManage);
        abort_unless($links->configured(), 404, 'Slack is not set up on this server.');

        return ApiResponse::success(['url' => $links->url($workspace, $request->user(), $request->validated('return_to'))]);
    }

    /**
     * Channels to deploy an agent in. Briefly cached: Slack rate-limits
     * listing, and the picker may open several times in a row.
     */
    public function channels(Workspace $workspace, SlackApi $slack): JsonResponse
    {
        $this->requirePermission(Permission::AgentManage);

        $install = AssistantSlackInstall::query()->where('workspace_id', $workspace->id)->first();
        abort_if($install === null, 404, 'Slack is not connected to this workspace.');

        try {
            $channels = Cache::remember("slack-channels:{$install->id}", self::CHANNELS_CACHE_SECONDS, fn (): array => $slack->channels($install));
        } catch (SlackApiException $e) {
            return ApiResponse::error($e->error === 'missing_scope'
                ? 'Reinstall the Slack app to let agents see your channels.'
                : 'Slack didn\'t return your channels. Try again in a moment.', 502);
        }

        return ApiResponse::success(['channels' => $channels]);
    }
}
