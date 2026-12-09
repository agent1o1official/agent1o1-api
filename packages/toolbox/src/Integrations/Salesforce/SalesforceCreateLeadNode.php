<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Lead', 'Creates a lead.', ActionEffect::External)]
class SalesforceCreateLeadNode extends AbstractSalesforceNode
{
    protected function configFields(): array
    {
        return [
            'first_name' => Field::text('First name'),
            'last_name' => Field::required(Field::text('Last name')),
            'company' => Field::required(Field::text('Company')),
            'email' => Field::text('Email', null, 'ada@example.com'),
            'phone' => Field::advanced(Field::text('Phone')),
            'title' => Field::advanced(Field::text('Job title')),
            'status' => Field::advanced(Field::text('Status', 'A status of your org, e.g. Open - Not Contacted.')),
            'source' => Field::advanced(Field::text('Lead source', 'e.g. Web, Phone Inquiry.')),
            'description' => Field::advanced(Field::textarea('Description')),
            'owner_id' => $this->ownerField(),
            'fields' => $this->extraFieldsField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $fields = $this->writeFields($config, ['first_name' => 'FirstName', 'last_name' => 'LastName', 'company' => 'Company', 'email' => 'Email', 'phone' => 'Phone', 'title' => 'Title', 'status' => 'Status', 'source' => 'LeadSource', 'description' => 'Description', 'owner_id' => 'OwnerId']);
        $created = $this->salesforce($run, $config, 'POST', '/sobjects/Lead', [], $fields);

        return ['id' => $created['id'] ?? null, 'object' => 'Lead', 'success' => (bool) ($created['success'] ?? false)];
    }
}
