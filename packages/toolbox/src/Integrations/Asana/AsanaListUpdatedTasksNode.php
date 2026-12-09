<?php

namespace Agent1o1\Toolbox\Integrations\Asana;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Changed Tasks', 'Lists the tasks changed lately in a project, most recent first (a task changed twice appears as two events). As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('Asana: Task changed', 'Starts the flow when a task in a project is changed in any way, including being created or completed. Instant, with a check every few minutes.')]
class AsanaListUpdatedTasksNode extends AbstractAsanaTaskTriggerNode
{
    protected function kind(): string
    {
        return 'modified';
    }
}
