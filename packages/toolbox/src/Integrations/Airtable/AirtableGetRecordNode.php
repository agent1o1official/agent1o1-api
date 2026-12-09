<?php

namespace Agent1o1\Toolbox\Integrations\Airtable;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Record', 'Reads one record.', ActionEffect::Read)]
class AirtableGetRecordNode extends AbstractAirtableNode
{
    protected function configFields(): array
    {
        return [
            'base_id' => Field::required($this->baseField()),
            'table' => Field::required($this->tableField()),
            'record_id' => Field::required(Field::text('Record', 'The record id (starts with rec), from a previous step.', 'recAbc123def456')),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        return $this->shapeRecord($this->airtable($run, $config, 'GET', $this->tablePath($config).'/'.$this->recordId($config)));
    }
}
