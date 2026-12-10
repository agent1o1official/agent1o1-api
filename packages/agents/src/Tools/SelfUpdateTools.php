<?php

namespace Agent1o1\Agents\Tools;

use Agent1o1\Agents\Enums\ActionToolKind;
use Agent1o1\Agents\SkillInjector;
use Agent1o1\Agents\Tools\Workspace\UpdateInstructionsTool;

/**
 * `UpdateInstructionsTool`, gated, for an agent with `allow_self_updates`
 * on and only in a conversation, so a stateless eval case can never rewrite
 * the agent under test.
 */
class SelfUpdateTools implements ToolGroup
{
    public function __construct(private readonly SkillInjector $skillInjector) {}

    /**
     * @return array<int, UpdateInstructionsTool>
     */
    public function tools(ToolScope $scope): array
    {
        if ($scope->session === null || ! $scope->agent->allow_self_updates) {
            return [];
        }

        $tool = new UpdateInstructionsTool($scope->agent, $this->skillInjector, $scope->run->triggered_by, $scope->session);

        return [$tool->guardedBy($scope->guard($tool->name(), ActionToolKind::Builtin))];
    }
}
