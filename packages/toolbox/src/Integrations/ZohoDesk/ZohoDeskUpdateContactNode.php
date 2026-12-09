<?php

namespace Agent1o1\Toolbox\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Contact', 'Changes a contact. Only what is filled in changes.', ActionEffect::Write)]
class ZohoDeskUpdateContactNode extends AbstractZohoDeskNode
{
    protected function configFields(): array
    {
        return [
            'contact_id' => Field::required(Field::text('Contact id', 'A long number, from a previous step.')),
            'first_name' => Field::text('First name'),
            'last_name' => Field::text('Last name'),
            'email' => Field::text('Email'),
            'phone' => Field::advanced(Field::text('Phone')),
            'custom_fields' => Field::advanced(Field::json('Custom fields (JSON)', 'By API name, e.g. {"cf_plan": "Gold"}.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->numericId($config, 'contact_id', 'The contact');
        $body = array_filter([
            'firstName' => filled($config['first_name'] ?? null) ? trim((string) $config['first_name']) : null,
            'lastName' => filled($config['last_name'] ?? null) ? trim((string) $config['last_name']) : null,
            'email' => filled($config['email'] ?? null) ? $this->email($config) : null,
            'phone' => filled($config['phone'] ?? null) ? trim((string) $config['phone']) : null,
            'cf' => $this->customFields($config) ?: null,
        ], fn (mixed $value): bool => $value !== null);

        if ($body === []) {
            throw new InvalidArgumentException('Change at least one thing.');
        }

        return $this->shapeContact($this->desk($run, $config, 'PATCH', "/contacts/{$id}", [], $body));
    }
}
