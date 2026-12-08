<?php

namespace App\Services\Agents\Tools;

use App\Ai\Tools\Memory\ForgetTool;
use App\Ai\Tools\Memory\RecallMemoriesTool;
use App\Ai\Tools\Memory\RememberTool;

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
