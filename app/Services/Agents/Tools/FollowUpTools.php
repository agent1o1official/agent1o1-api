<?php

namespace App\Services\Agents\Tools;

use Agent1o1\Agents\Enums\ActionToolKind;
use Agent1o1\Agents\Tools\ToolGroup;
use Agent1o1\Agents\Tools\ToolScope;
use App\Ai\Tools\FollowUps\CancelFollowUpTool;
use App\Ai\Tools\FollowUps\ListFollowUpsTool;
use App\Ai\Tools\FollowUps\ScheduleFollowUpTool;
use App\Models\Agents\Agent;
use App\Models\Agents\AgentSession;
use App\Services\Agents\AgentFollowUps;

/**
 * For a turn of a top-level conversation: coming back to it later on its
 * own (`ScheduleFollowUpTool`, gated like any write), and seeing or
 * cancelling what is scheduled.
 */
class FollowUpTools implements ToolGroup
{
    public function __construct(private readonly AgentFollowUps $followUps) {}

    /**
     * @return array<int, ScheduleFollowUpTool|ListFollowUpsTool|CancelFollowUpTool>
     */
    public function tools(ToolScope $scope): array
    {
        if (! $scope->isTopLevelConversationTurn()) {
            return [];
        }

        $agent = Agent::of($scope->agent);
        $userId = $scope->run->triggered_by;

        return [
            (new ScheduleFollowUpTool($agent, AgentSession::of($scope->session), $this->followUps, $userId))
                ->guardedBy($scope->guard(ScheduleFollowUpTool::NAME, ActionToolKind::Builtin)),
            new ListFollowUpsTool($agent, $this->followUps, $userId),
            new CancelFollowUpTool($agent, $this->followUps, $userId),
        ];
    }
}
