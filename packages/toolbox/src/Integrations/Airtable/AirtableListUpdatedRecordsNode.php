<?php

namespace Agent1o1\Toolbox\Integrations\Airtable;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Changed Records', 'Lists the records changed lately in a table (a record changed twice appears as two events). As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('Airtable: Record changed', 'Starts the flow when a record in a table is changed, or added. Instant, with a check every few minutes.')]
class AirtableListUpdatedRecordsNode extends AbstractAirtableRecordTriggerNode
{
    protected function createdOnly(): bool
    {
        return false;
    }
}
