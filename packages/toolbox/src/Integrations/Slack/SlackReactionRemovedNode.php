<?php

namespace Agent1o1\Toolbox\Integrations\Slack;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Contracts\NeedsPushDelivery;
use Agent1o1\Toolbox\Runs\RunContext;

/**
 * A reaction someone took off a message. Slack never lists removals, so this
 * can only start a flow through the Events API (instant delivery); reading it
 * returns nothing.
 *
 * Each removal is its own event: the same person can add and remove the same
 * reaction again, so the item is named by when it happened too.
 */
#[Node('Reaction Removed', 'Starts a flow when someone removes a reaction from a message in a Slack channel. Works only with instant delivery: Slack does not list removed reactions.')]
#[Trigger('Slack: Reaction removed', 'Starts the flow when someone removes a reaction from a message in the channel. Needs instant delivery.')]
class SlackReactionRemovedNode extends SlackReactionAddedNode implements NeedsPushDelivery
{
    /**
     * Nothing to read: removals are only ever pushed.
     */
    public function execute(RunContext $run, array $config, array $context): array
    {
        return ['reactions' => []];
    }

    /**
     * Message, emoji, person and the moment it was removed.
     */
    public function triggerItemId(array $item): string
    {
        return parent::triggerItemId($item).':removed:'.($item['event_ts'] ?? '');
    }
}
