<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New People', 'Lists the persons added lately, newest first. As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read, type: 'pipedrive_list_new_persons')]
#[Trigger('Pipedrive: New person', 'Starts the flow when a person is added in Pipedrive. Instant, with a check every few minutes.')]
class PipedriveListNewPeopleNode extends AbstractPipedriveRecordTriggerNode
{
    protected function collection(): string
    {
        return 'persons';
    }

    protected function createdOnly(): bool
    {
        return true;
    }
}
