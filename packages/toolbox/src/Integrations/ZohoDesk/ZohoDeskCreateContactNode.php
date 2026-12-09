<?php

namespace Agent1o1\Toolbox\Integrations\ZohoDesk;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Contact', 'Adds a customer contact.', ActionEffect::External)]
class ZohoDeskCreateContactNode extends AbstractZohoDeskNode
{
    protected function configFields(): array
    {
        return [
            'first_name' => Field::text('First name'),
            'last_name' => Field::required(Field::text('Last name')),
            'email' => Field::text('Email', null, 'ada@example.com'),
            'phone' => Field::advanced(Field::text('Phone')),
            'account_id' => Field::advanced(Field::text('Company id', 'A long number, from a previous step.')),
            'description' => Field::advanced(Field::textarea('Notes')),
            'custom_fields' => Field::advanced(Field::json('Custom fields (JSON)', 'By API name, e.g. {"cf_plan": "Gold"}.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $contact = $this->desk($run, $config, 'POST', '/contacts', [], array_filter([
            'firstName' => filled($config['first_name'] ?? null) ? trim((string) $config['first_name']) : null,
            'lastName' => $this->requiredString($config, 'last_name', 'The last name'),
            'email' => filled($config['email'] ?? null) ? $this->email($config) : null,
            'phone' => filled($config['phone'] ?? null) ? trim((string) $config['phone']) : null,
            'accountId' => $this->optionalId($config, 'account_id', 'The company'),
            'description' => filled($config['description'] ?? null) ? (string) $config['description'] : null,
            'cf' => $this->customFields($config) ?: null,
        ], fn (mixed $value): bool => $value !== null));

        return $this->shapeContact($contact);
    }
}
