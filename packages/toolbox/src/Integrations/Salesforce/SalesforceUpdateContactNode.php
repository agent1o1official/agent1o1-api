<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Contact', 'Changes a contact. Only what is filled in changes.', ActionEffect::Write)]
class SalesforceUpdateContactNode extends AbstractSalesforceNode
{
    protected function configFields(): array
    {
        return [
            'record_id' => Field::required(Field::text('Contact id', 'An id from a previous step.')),
            'first_name' => Field::text('First name'),
            'last_name' => Field::text('Last name'),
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
        $id = $this->recordId($config);
        $fields = $this->writeFields($config, ['first_name' => 'FirstName', 'last_name' => 'LastName', 'email' => 'Email', 'phone' => 'Phone', 'title' => 'Title', 'department' => 'Department', 'account_id' => 'AccountId', 'description' => 'Description', 'owner_id' => 'OwnerId']);

        if ($fields === []) {
            throw new InvalidArgumentException('Change at least one field.');
        }

        $this->salesforce($run, $config, 'PATCH', "/sobjects/Contact/{$id}", [], $fields);

        return ['updated' => true, 'id' => $id, 'object' => 'Contact'];
    }
}
