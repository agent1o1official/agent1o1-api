<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Account', 'Creates a account.', ActionEffect::External)]
class SalesforceCreateAccountNode extends AbstractSalesforceNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Name', null, 'Acme Inc.')),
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
        $fields = $this->writeFields($config, ['name' => 'Name', 'website' => 'Website', 'industry' => 'Industry', 'phone' => 'Phone', 'type' => 'Type', 'billing_city' => 'BillingCity', 'billing_country' => 'BillingCountry', 'description' => 'Description', 'owner_id' => 'OwnerId']);
        $created = $this->salesforce($run, $config, 'POST', '/sobjects/Account', [], $fields);

        return ['id' => $created['id'] ?? null, 'object' => 'Account', 'success' => (bool) ($created['success'] ?? false)];
    }
}
