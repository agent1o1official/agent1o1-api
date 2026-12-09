<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Tasks', 'Lists the tasks created lately in a list, newest first. As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('ClickUp: New task', 'Starts the flow when a task is created in a list. Instant, with a check every few minutes.')]
class ClickUpListNewTasksNode extends AbstractClickUpTaskTriggerNode
{
    protected function createdOnly(): bool
    {
        return true;
    }
}
