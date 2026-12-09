<?php

namespace Agent1o1\Toolbox\Integrations\ClickUp;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Changed Tasks', 'Lists the tasks changed lately in a list, most recent first (a task changed twice appears as two events). As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('ClickUp: Task changed', 'Starts the flow when a task in a list is changed in any way, including its status, assignees, comments and due date. Instant, with a check every few minutes.')]
class ClickUpListUpdatedTasksNode extends AbstractClickUpTaskTriggerNode
{
    protected function createdOnly(): bool
    {
        return false;
    }
}
