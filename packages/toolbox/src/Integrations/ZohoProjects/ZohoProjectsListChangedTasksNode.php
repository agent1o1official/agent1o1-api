<?php

namespace Agent1o1\Toolbox\Integrations\ZohoProjects;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Changed Tasks', 'Lists the tasks changed lately, newest first. As a trigger it starts the flow each time one changes. Checked every few minutes.', ActionEffect::Read)]
#[Trigger('Zoho Projects: Task updated', 'Starts the flow when a task is changed in Zoho Projects. Checked every few minutes.')]
class ZohoProjectsListChangedTasksNode extends AbstractZohoProjectsRecordTriggerNode
{
    protected function path(): string
    {
        return '/tasks';
    }

    protected function collection(): string
    {
        return 'tasks';
    }

    protected function createdOnly(): bool
    {
        return false;
    }

    protected function shape(array $record): array
    {
        return $this->shapeTask($record);
    }
}
