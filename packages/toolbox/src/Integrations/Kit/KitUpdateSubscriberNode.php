<?php

namespace Agent1o1\Toolbox\Integrations\Kit;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Subscriber', 'Changes a subscriber\'s email, first name or custom fields. Only what is filled in changes.', ActionEffect::Write)]
class KitUpdateSubscriberNode extends AbstractKitNode
{
    protected function configFields(): array
    {
        return [
            'subscriber' => Field::required(Field::text('Subscriber', 'Their email address or Kit id.', 'ada@example.com')),
            'new_email' => Field::text('New email'),
            'first_name' => Field::text('First name'),
            'fields' => Field::advanced(Field::json('Custom fields (JSON)', 'Fields by name, e.g. {"company": "Acme"}.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->subscriberId($run, $config);
        $body = [
            'email_address' => filled($config['new_email'] ?? null) ? $this->email($config, 'new_email') : null,
            'first_name' => filled($config['first_name'] ?? null) ? (string) $config['first_name'] : null,
            'fields' => $this->decoded($config['fields'] ?? null, 'The custom fields'),
        ];

        if (array_filter($body, fn (mixed $value): bool => $value !== null) === []) {
            throw new InvalidArgumentException('Change at least one thing.');
        }

        return $this->shapeSubscriber((array) data_get((array) $this->kit($run, $config, 'PUT', "/subscribers/{$id}", $body), 'subscriber', []));
    }
}
