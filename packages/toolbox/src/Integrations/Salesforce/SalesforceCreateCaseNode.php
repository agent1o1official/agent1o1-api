<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Case', 'Creates a case.', ActionEffect::External)]
class SalesforceCreateCaseNode extends AbstractSalesforceNode
{
    protected function configFields(): array
    {
        return [
            'subject' => Field::required(Field::text('Subject', null, 'Cannot log in')),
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
        $fields = $this->writeFields($config, ['subject' => 'Subject', 'description' => 'Description', 'status' => 'Status', 'priority' => 'Priority', 'origin' => 'Origin', 'contact_id' => 'ContactId', 'account_id' => 'AccountId', 'owner_id' => 'OwnerId']);
        $created = $this->salesforce($run, $config, 'POST', '/sobjects/Case', [], $fields);

        return ['id' => $created['id'] ?? null, 'object' => 'Case', 'success' => (bool) ($created['success'] ?? false)];
    }
}
