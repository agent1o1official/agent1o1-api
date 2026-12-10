<?php

namespace App\Http\Controllers\Api\Internal\V1\Channels;

use Agent1o1\Agents\Enums\Channel;
use App\Enums\Channels\DeploymentScope;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Api\Internal\V1\Channels\Concerns\ChecksChannelAvailability;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Internal\V1\Channels\StoreAgentChannelRequest;
use App\Http\Requests\Api\Internal\V1\Channels\UpdateAgentChannelRequest;
use App\Http\Resources\Api\Internal\V1\Channels\ChannelDeploymentResource;
use App\Http\Responses\ApiResponse;
use App\Models\Agents\Agent;
use App\Models\Assistant\AssistantSlackInstall;
use App\Models\Channels\ChannelDeployment;
use App\Models\Channels\DiscordGuild;
use App\Models\Channels\TeamsTenant;
use App\Models\Workspaces\Workspace;
use App\Services\Channels\ChannelDeployments;
use App\Services\Channels\Email\AgentEmailAddresses;
use App\Services\Channels\Hosted\HostedPages;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Where an agent answers outside the app: in Slack, at its own email
 * address, on its public page. Its deployments, added, changed, switched
 * on and off, and removed.
 */
class AgentChannelController extends Controller
{
    use ChecksChannelAvailability;

    public function __construct(
        private readonly AgentEmailAddresses $addresses,
        private readonly HostedPages $pages,
    ) {}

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

    /**
     * A workspace can link several Teams organisations or Discord servers:
     * `connection_id` says which one to deploy on; without it, the first.
     */
    public function store(StoreAgentChannelRequest $request, Workspace $workspace, Agent $agent, ChannelDeployments $deployments): JsonResponse
    {
        $this->requirePermission(Permission::AgentManage);
        $this->ensureBelongsToWorkspace($workspace, $agent);

        $channel = Channel::from($request->validated('channel'));
        $this->ensureChannelAvailable($workspace, $channel);

        if (in_array($channel, [Channel::Slack, Channel::Teams, Channel::Discord], true)) {
            $connectionId = $channel === Channel::Slack ? null : $request->validated('connection_id');

            $install = match ($channel) {
                Channel::Slack => AssistantSlackInstall::query()->where('workspace_id', $workspace->id)->first(),
                Channel::Teams => TeamsTenant::query()->where('workspace_id', $workspace->id)
                    ->when($connectionId !== null, fn (Builder $tenants) => $tenants->whereKey($connectionId))
                    ->oldest()
                    ->first(),
                default => DiscordGuild::query()->where('workspace_id', $workspace->id)
                    ->when($connectionId !== null, fn (Builder $guilds) => $guilds->whereKey($connectionId))
                    ->oldest()
                    ->first(),
            };

            if ($install === null && $connectionId !== null) {
                throw ValidationException::withMessages(['connection_id' => "That isn't one of this workspace's {$channel->label()} connections."]);
            }

            if ($install === null) {
                return ApiResponse::error("Connect {$channel->label()} to this workspace first.", 422);
            }

            $deployment = $deployments->deploy(
                $agent,
                $channel,
                $install,
                DeploymentScope::from($request->validated('scope')),
                $request->validated('external_ref'),
                $request->validated('external_name'),
                $request->user(),
                replace: $request->boolean('replace'),
            );

            return ApiResponse::created(['deployment' => ChannelDeploymentResource::make($deployment)], 'The agent now answers there.');
        }

        $ref = $this->freeRef($channel, $agent, $request->validated('external_ref'));

        $deployment = $deployments->deploy(
            $agent,
            $channel,
            $workspace,
            DeploymentScope::Channel,
            $ref,
            null,
            $request->user(),
            settings: $channel === Channel::Hosted ? $this->pages->settings([], (array) $request->validated('settings', [])) : null,
        );

        return ApiResponse::created(['deployment' => ChannelDeploymentResource::make($deployment)], 'The agent now answers there.');
    }

    public function update(UpdateAgentChannelRequest $request, Workspace $workspace, Agent $agent, ChannelDeployment $deployment): JsonResponse
    {
        $this->requirePermission(Permission::AgentManage);
        $this->ensureBelongsToWorkspace($workspace, $agent);
        abort_if($deployment->agent_id !== $agent->id, 404);

        if ($request->has('enabled')) {
            if ($request->boolean('enabled') && ! $deployment->enabled) {
                $this->ensureChannelAvailable($workspace, $deployment->channel);
            }

            $deployment->enabled = $request->boolean('enabled');
        }

        if ($request->has('external_ref') && in_array($deployment->channel, [Channel::Email, Channel::Hosted], true)) {
            $deployment->external_ref = $this->freeRef($deployment->channel, $agent, $request->validated('external_ref'), $deployment->id);
        }

        if ($request->has('settings') && $deployment->channel === Channel::Hosted) {
            $deployment->settings = $this->pages->settings($deployment->settings ?? [], (array) $request->validated('settings'));
        }

        try {
            $deployment->save();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['external_ref' => 'That is already taken. Pick another.']);
        }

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

    /**
     * The email address or page link to use: the one asked for when it's
     * free, else a refusal; one made from the agent's name when none was
     * asked for.
     */
    private function freeRef(Channel $channel, Agent $agent, ?string $asked, ?string $exceptDeploymentId = null): string
    {
        $ref = $asked === null || trim($asked) === '' ? null : Str::lower(trim($asked));

        if ($ref === null) {
            return $channel === Channel::Email ? $this->addresses->suggest($agent) : $this->pages->suggest($agent);
        }

        $problem = $channel === Channel::Email
            ? $this->addresses->problemWith($ref, $exceptDeploymentId)
            : $this->pages->problemWith($ref, $exceptDeploymentId);

        if ($problem !== null) {
            throw ValidationException::withMessages(['external_ref' => $problem]);
        }

        return $ref;
    }
}
