<?php

namespace Agent1o1\Toolbox\Integrations\Monday;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;

#[Node('List New Items', 'Lists the items added lately to a board, newest first. As a trigger it starts the flow for each one. Instant, with a check every few minutes.', ActionEffect::Read)]
#[Trigger('monday.com: New item', 'Starts the flow when an item is added to a board. Instant, with a check every few minutes.')]
class MondayListNewItemsNode extends AbstractMondayItemTriggerNode
{
    protected function createdOnly(): bool
    {
        return true;
    }
}
