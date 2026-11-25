<?php

namespace App\Http\Controllers\Api\Internal\V1\Channels;

use App\Enums\Channels\Channel;
use App\Enums\Channels\DeploymentScope;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Internal\V1\Channels\StoreAgentChannelRequest;
use App\Http\Requests\Api\Internal\V1\Channels\UpdateAgentChannelRequest;
use App\Http\Resources\Api\Internal\V1\Channels\ChannelDeploymentResource;
use App\Http\Responses\ApiResponse;
use App\Models\Agents\Agent;
use App\Models\Assistant\AssistantSlackInstall;
use App\Models\Channels\ChannelDeployment;
use App\Models\Workspaces\Workspace;
use App\Services\Channels\ChannelDeployments;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

/**
 * Where an agent answers outside the app (Slack today): its deployments,
 * added, switched on and off, and removed.
 */
class AgentChannelController extends Controller
{
    public function index(Workspace $workspace, Agent $agent): JsonResponse
    {
        $this->requirePermission(Permission::AgentView);
        $this->ensureBelongsToWorkspace($workspace, $agent);

        $deployments = $agent->channelDeployments()
            ->withCount('conversations')
            ->withMax('conversations', 'last_inbound_at')
            ->orderBy('channel')
            ->orderBy('scope')
            ->get();

        return ApiResponse::success(['deployments' => ChannelDeploymentResource::collection($deployments)]);
    }

    public function store(StoreAgentChannelRequest $request, Workspace $workspace, Agent $agent, ChannelDeployments $deployments): JsonResponse
    {
        $this->requirePermission(Permission::AgentManage);
        $this->ensureBelongsToWorkspace($workspace, $agent);

        $install = AssistantSlackInstall::query()->where('workspace_id', $workspace->id)->first();

        if ($install === null) {
            return ApiResponse::error('Connect Slack to this workspace first.', 422);
        }

        $deployment = $deployments->deploy(
            $agent,
            Channel::from($request->validated('channel')),
            $install,
            DeploymentScope::from($request->validated('scope')),
            $request->validated('external_ref'),
            $request->validated('external_name'),
            $request->user(),
            replace: $request->boolean('replace'),
        );

        return ApiResponse::created(['deployment' => ChannelDeploymentResource::make($deployment)], 'The agent now answers there.');
    }

    public function update(UpdateAgentChannelRequest $request, Workspace $workspace, Agent $agent, ChannelDeployment $deployment): JsonResponse
    {
        $this->requirePermission(Permission::AgentManage);
        $this->ensureBelongsToWorkspace($workspace, $agent);
        abort_if($deployment->agent_id !== $agent->id, 404);

        $deployment->update(['enabled' => $request->boolean('enabled')]);

        return ApiResponse::success(['deployment' => ChannelDeploymentResource::make($deployment)]);
    }

    /**
     * Conversations it had stay in the agent's history; their threads no
     * longer reach it.
     */
    public function destroy(Workspace $workspace, Agent $agent, ChannelDeployment $deployment): Response
    {
        $this->requirePermission(Permission::AgentManage);
        $this->ensureBelongsToWorkspace($workspace, $agent);
        abort_if($deployment->agent_id !== $agent->id, 404);

        $deployment->delete();

        return ApiResponse::noContent();
    }
}
