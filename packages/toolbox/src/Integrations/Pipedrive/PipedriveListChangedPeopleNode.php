<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Changed People', 'Lists the persons changed lately, most recent first (one changed twice appears as two events). As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read, type: 'pipedrive_list_changed_persons')]
#[Trigger('Pipedrive: Person changed', 'Starts the flow when a person is changed in Pipedrive, or added. Instant, with a check every few minutes.')]
class PipedriveListChangedPeopleNode extends AbstractPipedriveRecordTriggerNode
{
    protected function collection(): string
    {
        return 'persons';
    }

    protected function createdOnly(): bool
    {
        return false;
    }
}
