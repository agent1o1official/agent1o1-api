<?php

namespace Agent1o1\Toolbox\Integrations\Airtable;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Find Record', 'Finds the first record whose field equals a value. Says whether one was found.', ActionEffect::Read)]
class AirtableFindRecordNode extends AbstractAirtableNode
{
    protected function configFields(): array
    {
        return [
            'base_id' => Field::required($this->baseField()),
            'table' => Field::required($this->tableField()),
            'field' => Field::required(Field::text('Field', 'The field to look in, e.g. Email.')),
            'value' => Field::required(Field::text('Equals')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $field = $this->formulaField((string) ($config['field'] ?? ''));
        $value = (string) ($config['value'] ?? '');
        $records = $this->listRecords($run, $config, ['filterByFormula' => "{$field} = ".$this->formulaText($value), 'maxRecords' => 1], 1);

        return $records === [] ? ['found' => false] : [...$this->shapeRecord($records[0]), 'found' => true];
    }
}
