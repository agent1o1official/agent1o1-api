<?php

namespace App\Nodes\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use App\Enums\Agents\ActionEffect;

#[Node('List Webhook Endpoints', 'Lists the webhook endpoints set up on the account.', ActionEffect::Read)]
class StripeListWebhookEndpointsNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 25, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->listOutput($run, $config, '/webhook_endpoints', 'webhook_endpoints', []);
    }
}
