<?php

namespace Agent1o1\Toolbox\Integrations\Airtable;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Update Record', 'Changes some fields of a record. The fields you leave out keep their values.', ActionEffect::Write)]
class AirtableUpdateRecordNode extends AbstractAirtableNode
{
    protected function configFields(): array
    {
        return [
            'base_id' => Field::required($this->baseField()),
            'table' => Field::required($this->tableField()),
            'record_id' => Field::required(Field::text('Record', 'The record id (starts with rec), from a previous step.', 'recAbc123def456')),
            'fields' => Field::required(Field::json('Fields (JSON)', 'Field names and values, e.g. {"Name": "Ada", "Status": "Todo"}.')),
            'typecast' => Field::advanced(Field::boolean('Convert values', 'Let Airtable turn text into the field\'s type (a date, a number, a new select option).', true)),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $record = $this->airtable($run, $config, 'PATCH', $this->tablePath($config).'/'.$this->recordId($config), [], ['fields' => $this->fields($config), 'typecast' => (bool) ($config['typecast'] ?? true)]);

        return $this->shapeRecord($record);
    }
}
