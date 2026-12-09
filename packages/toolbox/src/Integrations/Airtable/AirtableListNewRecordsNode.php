<?php

namespace Agent1o1\Toolbox\Integrations\Airtable;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Records', 'Lists the records added lately to a table, newest first. As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('Airtable: New record', 'Starts the flow when a record is added to a table. Instant, with a check every few minutes.')]
class AirtableListNewRecordsNode extends AbstractAirtableRecordTriggerNode
{
    protected function createdOnly(): bool
    {
        return true;
    }
}
