<?php

namespace Agent1o1\Toolbox\Integrations\ZohoBooks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Customers', 'Lists the customers added lately, newest first. As a trigger it starts the flow for each one. Checked every few minutes.', ActionEffect::Read)]
#[Trigger('Zoho Books: New customer', 'Starts the flow when a customer is added in Zoho Books. Checked every few minutes.')]
class ZohoBooksListNewCustomersNode extends AbstractZohoBooksRecordTriggerNode
{
    protected function path(): string
    {
        return '/contacts';
    }

    protected function collection(): string
    {
        return 'contacts';
    }

    protected function filters(): array
    {
        return ['contact_type' => 'customer', 'filter_by' => 'Status.All'];
    }

    protected function shape(array $record): array
    {
        return $this->shapeContact($record);
    }
}
