<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Contact', 'Creates a contact.', ActionEffect::External)]
class SalesforceCreateContactNode extends AbstractSalesforceNode
{
    protected function configFields(): array
    {
        return [
            'first_name' => Field::text('First name'),
            'last_name' => Field::required(Field::text('Last name')),
            'email' => Field::text('Email', null, 'ada@example.com'),
            'phone' => Field::advanced(Field::text('Phone')),
            'title' => Field::advanced(Field::text('Job title')),
            'department' => Field::advanced(Field::text('Department')),
            'account_id' => Field::advanced(Field::text('Account id', 'An id from a previous step.')),
            'description' => Field::advanced(Field::textarea('Description')),
            'owner_id' => $this->ownerField(),
            'fields' => $this->extraFieldsField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $fields = $this->writeFields($config, ['first_name' => 'FirstName', 'last_name' => 'LastName', 'email' => 'Email', 'phone' => 'Phone', 'title' => 'Title', 'department' => 'Department', 'account_id' => 'AccountId', 'description' => 'Description', 'owner_id' => 'OwnerId']);
        $created = $this->salesforce($run, $config, 'POST', '/sobjects/Contact', [], $fields);

        return ['id' => $created['id'] ?? null, 'object' => 'Contact', 'success' => (bool) ($created['success'] ?? false)];
    }
}
