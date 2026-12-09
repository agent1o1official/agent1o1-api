<?php

namespace Agent1o1\Toolbox\Integrations\Monday;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List Changed Items', 'Lists the items changed lately on a board, most recent first (an item changed twice appears as two events). As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('monday.com: Item changed', 'Starts the flow when an item on a board is changed or renamed. Instant, with a check every few minutes.')]
class MondayListUpdatedItemsNode extends AbstractMondayItemTriggerNode
{
    protected function createdOnly(): bool
    {
        return false;
    }
}
