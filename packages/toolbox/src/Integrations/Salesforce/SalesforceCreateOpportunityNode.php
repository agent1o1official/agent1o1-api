<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Opportunity', 'Creates a opportunity.', ActionEffect::External)]
class SalesforceCreateOpportunityNode extends AbstractSalesforceNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Name', null, 'Acme annual plan')),
            'amount' => Field::text('Amount', 'A number.', '4800'),
            'stage' => Field::required(Field::text('Stage', 'A stage of your org, e.g. Prospecting.', 'Prospecting')),
            'close_date' => Field::required(Field::text('Close date', 'A day, like 2026-03-31.', '2026-03-31')),
            'account_id' => Field::advanced(Field::text('Account id', 'An id from a previous step.')),
            'probability' => Field::advanced(Field::text('Probability (%)')),
            'type' => Field::advanced(Field::text('Type', 'e.g. New Business.')),
            'description' => Field::advanced(Field::textarea('Description')),
            'owner_id' => $this->ownerField(),
            'fields' => $this->extraFieldsField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $fields = $this->writeFields($config, ['name' => 'Name', 'amount' => 'Amount', 'stage' => 'StageName', 'close_date' => 'CloseDate', 'account_id' => 'AccountId', 'probability' => 'Probability', 'type' => 'Type', 'description' => 'Description', 'owner_id' => 'OwnerId']);
        $created = $this->salesforce($run, $config, 'POST', '/sobjects/Opportunity', [], $fields);

        return ['id' => $created['id'] ?? null, 'object' => 'Opportunity', 'success' => (bool) ($created['success'] ?? false)];
    }
}
