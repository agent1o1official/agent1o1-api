<?php

namespace App\Http\Controllers\Api\Internal\V1\Agents;

use App\Broadcasting\StreamReplay;
use App\Enums\Workspaces\Permission;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\Internal\V1\Broadcasting\StreamCatchUpRequest;
use App\Http\Responses\ApiResponse;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Models\Runs\Run;
use App\Models\Workspaces\Workspace;
use App\Services\Agents\AgentTurnBroadcaster;
use Illuminate\Http\JsonResponse;

/**
 * Catch-up for a turn streamed over Reverb (`AgentSessionTurnController`):
 * the events of its stream after `after_seq`, for a subscriber that saw a
 * gap in `seq` or reconnected mid-turn. Kept briefly and capped
 * (`StreamReplay`): when `truncated` is true, fetch the stored message.
 */
class AgentSessionTurnStreamController extends Controller
{
    public function __construct(private readonly StreamReplay $replay) {}

    public function __invoke(StreamCatchUpRequest $request, Workspace $workspace, Agent $agent, AgentSession $session, Run $run): JsonResponse
    {
        $this->requirePermission(Permission::AgentView);
        $this->ensureBelongsToWorkspace($workspace, $agent);
        abort_if($session->agent_id !== $agent->id, 404);
        abort_if($run->runnable_type !== $session->getMorphClass() || $run->runnable_id !== $session->id, 404);

        return ApiResponse::success($this->replay->since(AgentTurnBroadcaster::streamId($run), $request->afterSeq()));
    }
}
