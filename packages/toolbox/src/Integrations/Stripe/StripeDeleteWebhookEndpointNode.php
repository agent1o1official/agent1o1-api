<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Webhook Endpoint', 'Removes a webhook endpoint.', ActionEffect::Destructive)]
class StripeDeleteWebhookEndpointNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'endpoint_id' => Field::required(Field::text('Endpoint ID', null, 'we_...')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $endpoint = $this->stripeId($config, 'endpoint_id', 'we', 'webhook endpoint id');
        $result = $this->stripe($run, $config, 'DELETE', "/webhook_endpoints/{$endpoint}");

        return ['deleted' => (bool) ($result['deleted'] ?? false), 'endpoint_id' => $endpoint];
    }
}
