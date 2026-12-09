<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add or Update Subscriber', 'Adds a subscriber, or updates their first name and fields if the email is already there. Safe to run twice.', ActionEffect::External)]
class KitCreateOrUpdateSubscriberNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
            'first_name' => Field::text('First name'),
            'fields' => Field::advanced(Field::json('Custom fields (JSON)', 'Your own subscriber fields by name, e.g. {"company": "Acme"}.')),
            'state' => Field::advanced(Field::select('State', ['active' => 'Active (no confirmation email)', 'inactive' => 'Waiting to confirm'], 'Active adds them straight away; waiting asks them to confirm first where your account does that.', 'inactive')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $state = (string) ($config['state'] ?? 'inactive');
        $subscriber = (array) data_get((array) $this->kit($run, $config, 'POST', '/subscribers', [
            'email_address' => $this->email($config),
            'first_name' => filled($config['first_name'] ?? null) ? (string) $config['first_name'] : null,
            'state' => in_array($state, ['active', 'inactive'], true) ? $state : null,
            'fields' => $this->decoded($config['fields'] ?? null, 'The custom fields'),
        ]), 'subscriber', []);

        return $this->shapeSubscriber($subscriber);
    }
}
