<?php

namespace App\Nodes\Integrations\HubSpot;

use Agent1o1\NodeKit\Attributes\Node;
use Agent1o1\NodeKit\Attributes\Trigger;
use App\Enums\Agents\ActionEffect;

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
