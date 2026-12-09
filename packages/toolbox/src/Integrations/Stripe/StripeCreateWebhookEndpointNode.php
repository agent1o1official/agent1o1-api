<?php

namespace Agent1o1\Toolbox\Integrations\Stripe;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Create Webhook Endpoint', 'Sets up a webhook endpoint. Its signing secret is only shown now, in the result.', ActionEffect::Write)]
class StripeCreateWebhookEndpointNode extends AbstractStripeNode
{
    protected function configFields(): array
    {
        return [
            'url' => Field::required(Field::text('URL', 'Must be https.', 'https://example.com/stripe')),
            'events' => Field::required(Field::list('Events', 'Event names such as invoice.paid, or * for all of them.', 'invoice.paid')),
            'description' => Field::advanced(Field::text('Description')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $url = $this->requiredString($config, 'url', 'The URL');

        if (! str_starts_with($url, 'https://')) {
            throw new InvalidArgumentException('The URL must start with https://.');
        }

        $events = array_values(array_filter(array_map(fn (mixed $event): string => trim((string) $event), (array) ($config['events'] ?? []))));

        if ($events === []) {
            throw new InvalidArgumentException('Name at least one event, or * for all of them.');
        }

        return $this->stripe($run, $config, 'POST', '/webhook_endpoints', [
            'url' => $url,
            'enabled_events' => $events,
            ...$this->filled($config, ['description']),
        ]);
    }
}
