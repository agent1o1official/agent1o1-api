<?php

namespace Agent1o1\Toolbox\Integrations\ZohoBooks;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Payments', 'Lists the customer payments recorded lately, newest first. As a trigger it starts the flow for each one. Checked every few minutes.', ActionEffect::Read)]
#[Trigger('Zoho Books: Payment received', 'Starts the flow when a customer payment is recorded in Zoho Books. Checked every few minutes.')]
class ZohoBooksListNewPaymentsNode extends AbstractZohoBooksRecordTriggerNode
{
    protected function path(): string
    {
        return '/customerpayments';
    }

    protected function collection(): string
    {
        return 'customerpayments';
    }

    protected function shape(array $record): array
    {
        return $this->shapePayment($record);
    }
}
