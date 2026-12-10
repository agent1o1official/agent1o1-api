<?php

namespace App\Services\Agents\Tools;

use Agent1o1\Agents\Enums\ActionToolKind;
use Agent1o1\Agents\Tools\Skills\CreateSkillTool;
use Agent1o1\Agents\Tools\Skills\UpdateSkillTool;
use Agent1o1\Agents\Tools\Skills\UseSkillTool;
use Agent1o1\Agents\Tools\ToolGroup;
use Agent1o1\Agents\Tools\ToolScope;
use App\Ai\Tools\Skills\ImportSkillsTool;
use App\Models\Agents\Agent;

/**
 * `UseSkillTool` when the agent has skills attached, and, in a
 * conversation, for an agent with `allow_skill_editing` on, the gated tools
 * to create, import and update its skills. Without a conversation (a
 * stateless eval case, say) the agent under test can never edit itself.
 */
class SkillTools implements ToolGroup
{
    /**
     * @return array<int, UseSkillTool|CreateSkillTool|ImportSkillsTool|UpdateSkillTool>
     */
    public function tools(ToolScope $scope): array
    {
        $agent = $scope->agent;
        $userId = $scope->run->triggered_by;

        $tools = $agent->skills->isNotEmpty() ? [new UseSkillTool($agent)] : [];

        if ($scope->session === null || ! $agent->allow_skill_editing) {
            return $tools;
        }

        $tools[] = (new CreateSkillTool($agent, $userId))->guardedBy($scope->guard(CreateSkillTool::NAME, ActionToolKind::Builtin));
        $tools[] = (new ImportSkillsTool(Agent::of($agent), $userId))->guardedBy($scope->guard(ImportSkillsTool::NAME, ActionToolKind::Builtin));

        if ($agent->skills->isNotEmpty()) {
            $tools[] = (new UpdateSkillTool($agent, $userId))->guardedBy($scope->guard(UpdateSkillTool::NAME, ActionToolKind::Builtin));
        }

        return $tools;
    }
}
