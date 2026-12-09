<?php

namespace Agent1o1\Toolbox\Integrations\Zoho;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Create Deal', 'Creates a deal.', ActionEffect::External)]
class ZohoCreateDealNode extends AbstractZohoNode
{
    protected function configFields(): array
    {
        return [
            'name' => Field::required(Field::text('Name', null, 'Acme annual plan')),
            'stage' => Field::required(Field::text('Stage', 'A stage of your org, e.g. Qualification.', 'Qualification')),
            'close_date' => Field::required(Field::text('Closing date', 'A day, like 2026-03-31.', '2026-03-31')),
            'amount' => Field::advanced(Field::text('Amount', 'A number.')),
            'account_id' => Field::advanced(Field::text('Account id', 'An id from a previous step.')),
            'contact_id' => Field::advanced(Field::text('Contact id', 'An id from a previous step.')),
            'pipeline' => Field::advanced(Field::text('Pipeline')),
            'source' => Field::advanced(Field::text('Lead source')),
            'description' => Field::advanced(Field::textarea('Description')),
            'owner_id' => $this->ownerField(),
            'fields' => $this->extraFieldsField(),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $fields = $this->writeFields($config, ['name' => 'Deal_Name', 'stage' => 'Stage', 'close_date' => 'Closing_Date', 'amount' => 'Amount', 'account_id' => 'Account_Name', 'contact_id' => 'Contact_Name', 'pipeline' => 'Pipeline', 'source' => 'Lead_Source', 'description' => 'Description', 'owner_id' => 'Owner'], ['Account_Name', 'Contact_Name', 'Owner']);

        $row = $this->written($this->zoho($run, $config, 'POST', '/Deals', [], ['data' => [$fields]]));

        return ['id' => data_get($row, 'details.id'), 'module' => 'Deals', 'created_at' => data_get($row, 'details.Created_Time')];
    }
}
