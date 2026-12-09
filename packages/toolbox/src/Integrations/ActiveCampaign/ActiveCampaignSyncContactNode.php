<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Add or Update Contact', 'Adds a contact, or updates them if the email already exists. Safe to run twice.', ActionEffect::External)]
class ActiveCampaignSyncContactNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [
            'email' => Field::required(Field::text('Email', null, 'ada@example.com')),
            'first_name' => Field::text('First name'),
            'last_name' => Field::text('Last name'),
            'phone' => Field::advanced(Field::text('Phone')),
            'custom_fields' => Field::advanced(Field::json('Custom fields (JSON)', 'Field id => value, e.g. {"3": "Acme"}. See List Custom Fields for the ids.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $result = (array) $this->ac($run, $config, 'POST', '/contact/sync', ['contact' => array_filter([
            'email' => $this->email($config),
            'firstName' => filled($config['first_name'] ?? null) ? (string) $config['first_name'] : null,
            'lastName' => filled($config['last_name'] ?? null) ? (string) $config['last_name'] : null,
            'phone' => filled($config['phone'] ?? null) ? (string) $config['phone'] : null,
            'fieldValues' => $this->fieldValues($config) ?: null,
        ], fn (mixed $value): bool => $value !== null)]);

        return $this->shapeContact((array) ($result['contact'] ?? []), (array) ($result['fieldValues'] ?? []));
    }
}
