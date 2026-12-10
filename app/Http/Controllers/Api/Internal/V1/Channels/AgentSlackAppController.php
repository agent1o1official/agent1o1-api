<?php

namespace App\Http\Controllers\Api\Internal\V1\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\DeploymentScope;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Api\Internal\V1\Channels\Concerns\ChecksChannelAvailability;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Internal\V1\Channels\ConnectSlackAppRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Agents\Agent;
use App\Models\Channels\SlackAppConnection;
use App\Models\Workspaces\Workspace;
use App\Services\Channels\ChannelDeployments;
use App\Services\Channels\Slack\SlackApi;
use App\Services\Channels\Slack\SlackApiException;
use App\Services\Channels\Slack\SlackAppManifest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * An agent's own Slack app, set up in three steps: start one here (its
 * webhook URLs and manifest), create the app in Slack from the manifest and
 * install it, then paste its bot token and signing secret back here. From
 * then on the agent answers as that app: every DM, and mentions in any
 * channel the app is invited to.
 */
class AgentSlackAppController extends Controller
{
    use ChecksChannelAvailability;

    public function __construct(private readonly SlackAppManifest $manifest) {}

    public function show(Workspace $workspace, Agent $agent): JsonResponse
    {
        $this->requirePermission(Permission::AgentView);
        $this->ensureBelongsToWorkspace($workspace, $agent);

        $connection = SlackAppConnection::query()->where('agent_id', $agent->id)->first();

        return ApiResponse::success(['slack_app' => $connection === null ? null : $this->present($connection)]);
    }

    public function store(Workspace $workspace, Agent $agent): JsonResponse
    {
        $this->requirePermission(Permission::AgentManage);
        $this->ensureChannelAvailable($workspace, Channel::Slack);
        $this->ensureBelongsToWorkspace($workspace, $agent);

        $connection = SlackAppConnection::query()->firstOrCreate(
            ['agent_id' => $agent->id],
            ['workspace_id' => $workspace->id, 'created_by' => request()->user()->id],
        );

        return ApiResponse::created(['slack_app' => $this->present($connection->load('agent'))]);
    }

    /**
     * The token proves itself: Slack says which workspace and bot it is for.
     */
    public function update(ConnectSlackAppRequest $request, Workspace $workspace, Agent $agent, SlackApi $slack, ChannelDeployments $deployments): JsonResponse
    {
        $this->requirePermission(Permission::AgentManage);
        $this->ensureChannelAvailable($workspace, Channel::Slack);
        $this->ensureBelongsToWorkspace($workspace, $agent);

        $connection = SlackAppConnection::query()->where('agent_id', $agent->id)->firstOrFail();

        try {
            $bot = $slack->whoAmI($request->validated('bot_token'));
        } catch (SlackApiException) {
            throw ValidationException::withMessages(['bot_token' => 'Slack didn\'t accept that token. Copy the Bot User OAuth Token (xoxb-…) from OAuth & Permissions.']);
        }

        DB::transaction(function () use ($connection, $request, $bot, $agent, $deployments): void {
            $connection->fill([
                'bot_token' => $request->validated('bot_token'),
                'signing_secret' => $request->validated('signing_secret'),
                'slack_team_id' => $bot['team_id'],
                'team_name' => $bot['team'],
                'bot_user_id' => $bot['user_id'],
                'connected_at' => now(),
            ])->save();

            $deployments->deploy($agent, Channel::Slack, $connection, DeploymentScope::Default, null, null, $request->user());
        });

        return ApiResponse::success(['slack_app' => $this->present($connection->load('agent'))], 'The agent now answers as its own Slack app.');
    }

    /**
     * Its conversations stay in the agent's history.
     */
    public function destroy(Workspace $workspace, Agent $agent): Response
    {
        $this->requirePermission(Permission::AgentManage);
        $this->ensureBelongsToWorkspace($workspace, $agent);

        $connection = SlackAppConnection::query()->where('agent_id', $agent->id)->firstOrFail();

        DB::transaction(function () use ($connection): void {
            $connection->deployments()->delete();
            $connection->delete();
        });

        return ApiResponse::noContent();
    }

    /**
     * @return array<string, mixed>
     */
    private function present(SlackAppConnection $connection): array
    {
        return [
            'id' => $connection->id,
            'connected' => $connection->isConnected(),
            'team_name' => $connection->team_name,
            'connected_at' => $connection->connected_at,
            'urls' => $this->manifest->urls($connection),
            'manifest' => $this->manifest->for($connection),
        ];
    }
}
