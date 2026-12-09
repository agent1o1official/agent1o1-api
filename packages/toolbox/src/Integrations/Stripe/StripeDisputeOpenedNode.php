<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Attributes\Trigger;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

/**
 * "Dispute opened": the event trigger with its event fixed, so there is nothing
 * to pick. A customer disputing a charge starts one run, with the dispute next
 * to the event (`dispute.amount`, `dispute.reason`, `dispute.evidence_details.due_by`).
 */
#[Node('Dispute Opened', 'Lists the disputes customers opened lately, newest first. As a trigger it starts the flow once for each dispute, instantly.', ActionEffect::Read)]
#[Trigger('Stripe: Dispute opened', 'Starts the flow when a customer disputes a charge, with the amount, the reason and the date the evidence is due.')]
class StripeDisputeOpenedNode extends StripeListEventsNode
{
    public function configSchema(): array
    {
        $schema = parent::configSchema();
        unset($schema['properties']['types']);

        return $schema;
    }

    public function eventTypes(array $config): array
    {
        return ['charge.dispute.created'];
    }

    public function expandTriggerItem(RunContext $run, array $config, array $item): array
    {
        return [...$item, 'dispute' => $item['object'] ?? []];
    }
}
