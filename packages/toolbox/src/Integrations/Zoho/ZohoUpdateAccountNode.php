<?php

namespace Agent1o1\Toolbox\Integrations\Zoho;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Account', 'Changes a account. Only what is filled in changes.', ActionEffect::Write)]
class ZohoUpdateAccountNode extends AbstractZohoNode
{
    protected function configFields(): array
    {
        return [
            'record_id' => Field::required(Field::text('Account id', 'An id from a previous step.')),
            'name' => Field::text('Name', null, 'Acme Inc.'),
            'website' => Field::text('Website'),
            'phone' => Field::advanced(Field::text('Phone')),
            'industry' => Field::advanced(Field::text('Industry')),
            'billing_city' => Field::advanced(Field::text('Billing city')),
            'billing_country' => Field::advanced(Field::text('Billing country')),
            'description' => Field::advanced(Field::textarea('Description')),
            'owner_id' => $this->ownerField(),
            'fields' => $this->extraFieldsField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->recordId($config);
        $fields = $this->writeFields($config, ['name' => 'Account_Name', 'website' => 'Website', 'phone' => 'Phone', 'industry' => 'Industry', 'billing_city' => 'Billing_City', 'billing_country' => 'Billing_Country', 'description' => 'Description', 'owner_id' => 'Owner'], ['Owner']);

        if ($fields === []) {
            throw new InvalidArgumentException('Change at least one field.');
        }

        $this->written($this->zoho($run, $config, 'PUT', "/Accounts/{$id}", [], ['data' => [$fields]]));

        return ['updated' => true, 'id' => $id, 'module' => 'Accounts'];
    }
}
