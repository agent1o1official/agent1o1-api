<?php

namespace Agent1o1\Toolbox\Integrations\ZohoProjects;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Bugs', 'Lists the bugs reported lately, newest first. As a trigger it starts the flow for each one. Checked every few minutes.', ActionEffect::Read)]
#[Trigger('Zoho Projects: New bug', 'Starts the flow when a bug is reported in Zoho Projects. Checked every few minutes.')]
class ZohoProjectsListNewBugsNode extends AbstractZohoProjectsRecordTriggerNode
{
    protected function path(): string
    {
        return '/issues';
    }

    protected function collection(): string
    {
        return 'bugs';
    }

    protected function answerKey(): string
    {
        return 'issues';
    }

    protected function createdOnly(): bool
    {
        return true;
    }

    protected function shape(array $record): array
    {
        return $this->shapeBug($record);
    }
}
