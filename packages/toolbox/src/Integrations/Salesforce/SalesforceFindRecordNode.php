<?php

namespace Agent1o1\Toolbox\Integrations\Salesforce;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Find Record', 'Finds the newest record of an object whose field equals a value. Says whether one was found.', ActionEffect::Read)]
class SalesforceFindRecordNode extends AbstractSalesforceNode
{
    protected function configFields(): array
    {
        return [
            'object' => Field::required(Field::dynamic('Object', 'salesforce.objects', null, 'Contact', allowCustom: true)),
            'field' => Field::required(Field::text('Field', 'The API name, e.g. Email or External_Id__c.', 'Email')),
            'value' => Field::required(Field::text('Equals')),
            'read_fields' => Field::advanced(Field::list('Fields to read', 'API names, one per row. Empty reads Id, Name and the usual fields.')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $object = $this->apiName((string) ($config['object'] ?? ''));
        $field = $this->apiName((string) ($config['field'] ?? ''), 'The field');
        $fields = $this->selectFields($config, self::OBJECTS[$object] ?? ['Id', 'Name', 'CreatedDate']);
        $records = $this->query($run, $config, 'SELECT '.implode(', ', $fields)." FROM {$object} WHERE {$field} = ".$this->soqlText((string) ($config['value'] ?? '')).' ORDER BY CreatedDate DESC LIMIT 1', 1);

        return $records === [] ? ['found' => false] : [...$this->shapeRecord($records[0]), 'found' => true];
    }
}
