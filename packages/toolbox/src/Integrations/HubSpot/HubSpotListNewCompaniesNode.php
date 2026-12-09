<?php

namespace Agent1o1\Toolbox\Integrations\HubSpot;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Companies', 'Lists the companies created lately, newest first. As a trigger it starts the flow for each one. Checks every few minutes.', ActionEffect::Read)]
#[Trigger('HubSpot: New company', 'Starts the flow when a company is created in HubSpot. Checks every few minutes.')]
class HubSpotListNewCompaniesNode extends AbstractHubSpotRecordTriggerNode
{
    protected function object(): string
    {
        return 'companies';
    }

    protected function createdOnly(): bool
    {
        return true;
    }
}
