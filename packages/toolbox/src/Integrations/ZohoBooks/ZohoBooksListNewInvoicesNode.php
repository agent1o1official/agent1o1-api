<?php

namespace Agent1o1\Toolbox\Integrations\ZohoBooks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Invoices', 'Lists the invoices created lately, newest first. As a trigger it starts the flow for each one. Checked every few minutes.', ActionEffect::Read)]
#[Trigger('Zoho Books: New invoice', 'Starts the flow when an invoice is created in Zoho Books. Checked every few minutes.')]
class ZohoBooksListNewInvoicesNode extends AbstractZohoBooksRecordTriggerNode
{
    protected function path(): string
    {
        return '/invoices';
    }

    protected function collection(): string
    {
        return 'invoices';
    }

    protected function shape(array $record): array
    {
        return $this->shapeInvoice($record);
    }
}
