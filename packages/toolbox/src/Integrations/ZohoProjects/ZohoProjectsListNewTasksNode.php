<?php

namespace Agent1o1\Toolbox\Integrations\ZohoProjects;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Tasks', 'Lists the tasks added lately, newest first. As a trigger it starts the flow for each one. Checked every few minutes.', ActionEffect::Read)]
#[Trigger('Zoho Projects: New task', 'Starts the flow when a task is added in Zoho Projects. Checked every few minutes.')]
class ZohoProjectsListNewTasksNode extends AbstractZohoProjectsRecordTriggerNode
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
        return true;
    }

    protected function shape(array $record): array
    {
        return $this->shapeTask($record);
    }
}
