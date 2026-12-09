<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Account', 'Changes a account. Only what is filled in changes.', ActionEffect::Write)]
class SalesforceUpdateAccountNode extends AbstractSalesforceNode
{
    protected function configFields(): array
    {
        return [
            'record_id' => Field::required(Field::text('Account id', 'An id from a previous step.')),
            'name' => Field::text('Name', null, 'Acme Inc.'),
            'website' => Field::text('Website'),
            'industry' => Field::advanced(Field::text('Industry', 'A value of your org, e.g. Retail.')),
            'phone' => Field::advanced(Field::text('Phone')),
            'type' => Field::advanced(Field::text('Type', 'e.g. Customer - Direct.')),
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
        $fields = $this->writeFields($config, ['name' => 'Name', 'website' => 'Website', 'industry' => 'Industry', 'phone' => 'Phone', 'type' => 'Type', 'billing_city' => 'BillingCity', 'billing_country' => 'BillingCountry', 'description' => 'Description', 'owner_id' => 'OwnerId']);

        if ($fields === []) {
            throw new InvalidArgumentException('Change at least one field.');
        }

        $this->salesforce($run, $config, 'PATCH', "/sobjects/Account/{$id}", [], $fields);

        return ['updated' => true, 'id' => $id, 'object' => 'Account'];
    }
}
