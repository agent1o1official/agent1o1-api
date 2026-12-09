<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Completed Tasks', 'Lists the tasks completed lately in a project, most recent first. As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('Asana: Task completed', 'Starts the flow when a task in a project is completed. Instant, with a check every few minutes.')]
class AsanaListCompletedTasksNode extends AbstractAsanaTaskTriggerNode
{
    protected function kind(): string
    {
        return 'completed';
    }
}
