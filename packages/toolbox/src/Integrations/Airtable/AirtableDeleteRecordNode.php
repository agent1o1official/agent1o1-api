<?php

namespace Agent1o1\Toolbox\Integrations\Airtable;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Delete Record', 'Deletes a record. This can\'t be undone from here (Airtable keeps it in the base\'s trash for a while).', ActionEffect::Destructive)]
class AirtableDeleteRecordNode extends AbstractAirtableNode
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
        $id = $this->recordId($config);

        $this->airtable($run, $config, 'DELETE', $this->tablePath($config).'/'.$id);

        return ['deleted' => true, 'record_id' => $id];
    }
}
