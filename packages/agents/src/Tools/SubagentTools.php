<?php

namespace Agent1o1\Agents\Tools;

use Agent1o1\Agents\Models\Agent;
use Agent1o1\Agents\Tools\Workspace\InvokeAgentTool;
use Agent1o1\Agents\Tools\Workspace\WaitForSubagentsTool;

/**
 * `InvokeAgentTool` for a top-level conversation only: "Me" when the agent
 * allows self-cloning, plus its attached subagents. A subagent's own
 * conversation never delegates further: its job runs on an `ai-subagent`
 * worker, and one that waited on children queued behind it on the same
 * workers could leave every worker waiting and none free to run them.
 *
 * Targets are keyed by the name the model uses, so a subagent whose name
 * clashes with "Me" or another subagent gets a numbered suffix rather than
 * silently replacing it.
 */
class SubagentTools implements ToolGroup
{
    /**
     * @return array<int, InvokeAgentTool|WaitForSubagentsTool>
     */
    public function tools(ToolScope $scope): array
    {
        $session = $scope->session;

        if ($session === null || $session->parent_session_id !== null) {
            return [];
        }

        $targets = [];

        if ($scope->agent->allow_self_clone) {
            $targets[InvokeAgentTool::SELF] = $scope->agent;
        }

        foreach ($scope->agent->subagents as $subagent) {
            $targets[$this->uniqueTargetName($subagent->name, $targets)] = $subagent;
        }

        return $targets === [] ? [] : [
            new InvokeAgentTool($session, $targets, $scope->context->mode, $scope->context->testMode),
            new WaitForSubagentsTool($session),
        ];
    }

    /**
     * @param  array<string, Agent>  $targets
     */
    private function uniqueTargetName(string $name, array $targets): string
    {
        $taken = array_map(mb_strtolower(...), array_keys($targets));
        $candidate = $name;

        for ($suffix = 2; in_array(mb_strtolower($candidate), $taken, true); $suffix++) {
            $candidate = "{$name} ({$suffix})";
        }

        return $candidate;
    }
}
