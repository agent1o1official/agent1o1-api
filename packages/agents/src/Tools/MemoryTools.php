<?php

namespace Agent1o1\Agents\Tools;

use Agent1o1\Agents\Tools\Memory\ForgetTool;
use Agent1o1\Agents\Tools\Memory\RecallMemoriesTool;
use Agent1o1\Agents\Tools\Memory\RememberTool;

/**
 * Durable facts: `RememberTool` and `ForgetTool` for every turn but a
 * visitor's (see `ToolScope::isVisitorTurn()`), and `RecallMemoriesTool`
 * once there is something to recall.
 */
class MemoryTools implements ToolGroup
{
    /**
     * @return array<int, RememberTool|ForgetTool|RecallMemoriesTool>
     */
    public function tools(ToolScope $scope): array
    {
        $agent = $scope->agent;
        $userId = $scope->run->triggered_by;
        $forVisitor = $scope->isVisitorTurn();

        return array_values(array_filter([
            $forVisitor ? null : new RememberTool($agent, $userId, $scope->session?->id),
            $forVisitor ? null : new ForgetTool($agent, $userId),
            RecallMemoriesTool::isNeededFor($agent, $userId) ? new RecallMemoriesTool($agent, $userId) : null,
        ]));
    }
}
