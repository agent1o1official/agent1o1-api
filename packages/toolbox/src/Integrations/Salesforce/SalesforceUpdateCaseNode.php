<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;
use InvalidArgumentException;

#[Node('Update Case', 'Changes a case. Only what is filled in changes.', ActionEffect::Write)]
class SalesforceUpdateCaseNode extends AbstractSalesforceNode
{
    protected function configFields(): array
    {
        return [
            'record_id' => Field::required(Field::text('Case id', 'An id from a previous step.')),
            'subject' => Field::text('Subject', null, 'Cannot log in'),
            'description' => Field::textarea('Description'),
            'status' => Field::advanced(Field::text('Status', 'e.g. New, Working, Closed.')),
            'priority' => Field::advanced(Field::text('Priority', 'e.g. Low, Medium, High.')),
            'origin' => Field::advanced(Field::text('Origin', 'e.g. Web, Phone, Email.')),
            'contact_id' => Field::advanced(Field::text('Contact id', 'An id from a previous step.')),
            'account_id' => Field::advanced(Field::text('Account id', 'An id from a previous step.')),
            'owner_id' => $this->ownerField(),
            'fields' => $this->extraFieldsField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $id = $this->recordId($config);
        $fields = $this->writeFields($config, ['subject' => 'Subject', 'description' => 'Description', 'status' => 'Status', 'priority' => 'Priority', 'origin' => 'Origin', 'contact_id' => 'ContactId', 'account_id' => 'AccountId', 'owner_id' => 'OwnerId']);

        if ($fields === []) {
            throw new InvalidArgumentException('Change at least one field.');
        }

        $this->salesforce($run, $config, 'PATCH', "/sobjects/Case/{$id}", [], $fields);

        return ['updated' => true, 'id' => $id, 'object' => 'Case'];
    }
}
