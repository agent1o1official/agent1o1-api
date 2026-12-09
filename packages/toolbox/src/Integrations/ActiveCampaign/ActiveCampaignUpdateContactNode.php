<?php

namespace Agent1o1\Toolbox\Integrations\ActiveCampaign;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Contact', 'Changes a contact\'s email, name, phone or custom fields. Only what is filled in changes.', ActionEffect::Write)]
class ActiveCampaignUpdateContactNode extends AbstractActiveCampaignNode
{
    protected function configFields(): array
    {
        return [
            'contact' => Field::required($this->contactField()),
            'new_email' => Field::text('New email'),
            'first_name' => Field::text('First name'),
            'last_name' => Field::text('Last name'),
            'phone' => Field::advanced(Field::text('Phone')),
            'custom_fields' => Field::advanced(Field::json('Custom fields (JSON)', 'Field id => value, e.g. {"3": "Acme"}. See List Custom Fields for the ids.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->contactId($run, $config);
        $fields = $this->fieldValues($config);
        $body = array_filter([
            'email' => filled($config['new_email'] ?? null) ? $this->email($config, 'new_email') : null,
            'firstName' => filled($config['first_name'] ?? null) ? (string) $config['first_name'] : null,
            'lastName' => filled($config['last_name'] ?? null) ? (string) $config['last_name'] : null,
            'phone' => filled($config['phone'] ?? null) ? (string) $config['phone'] : null,
            'fieldValues' => $fields ?: null,
        ], fn (mixed $value): bool => $value !== null);

        if ($body === []) {
            throw new InvalidArgumentException('Change at least one thing.');
        }

        $result = (array) $this->ac($run, $config, 'PUT', "/contacts/{$id}", ['contact' => $body]);

        return $this->shapeContact((array) ($result['contact'] ?? []), (array) ($result['fieldValues'] ?? []));
    }
}
