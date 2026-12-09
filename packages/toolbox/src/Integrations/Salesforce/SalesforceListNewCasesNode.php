<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Cases', 'Lists the cases created lately, newest first. As a trigger it starts the flow for each one. Checks every few minutes.', ActionEffect::Read)]
#[Trigger('Salesforce: New case', 'Starts the flow when a case is created in Salesforce. Checks every few minutes.')]
class SalesforceListNewCasesNode extends AbstractSalesforceRecordTriggerNode
{
    protected function object(): string
    {
        return 'Case';
    }

    protected function createdOnly(): bool
    {
        return true;
    }
}
