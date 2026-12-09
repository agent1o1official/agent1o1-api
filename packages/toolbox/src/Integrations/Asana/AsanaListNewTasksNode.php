<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Tasks', 'Lists the tasks created lately in a project, newest first. As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('Asana: New task', 'Starts the flow when a task is created in a project. Instant, with a check every few minutes.')]
class AsanaListNewTasksNode extends AbstractAsanaTaskTriggerNode
{
    protected function kind(): string
    {
        return 'created';
    }
}
