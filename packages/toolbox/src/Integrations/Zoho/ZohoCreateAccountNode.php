<?php

namespace Agent1o1\Toolbox\Integrations\Zoho;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Account', 'Creates a account.', ActionEffect::External)]
class ZohoCreateAccountNode extends AbstractZohoNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Name', null, 'Acme Inc.')),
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
        $fields = $this->writeFields($config, ['name' => 'Account_Name', 'website' => 'Website', 'phone' => 'Phone', 'industry' => 'Industry', 'billing_city' => 'Billing_City', 'billing_country' => 'Billing_Country', 'description' => 'Description', 'owner_id' => 'Owner'], ['Owner']);

        $row = $this->written($this->zoho($run, $config, 'POST', '/Accounts', [], ['data' => [$fields]]));

        return ['id' => data_get($row, 'details.id'), 'module' => 'Accounts', 'created_at' => data_get($row, 'details.Created_Time')];
    }
}
