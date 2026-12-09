<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List People', 'Lists persons, newest first.', ActionEffect::Read, type: 'pipedrive_list_persons')]
class PipedriveListPeopleNode extends AbstractPipedriveNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $records = $this->listAll($run, $config, '/persons', ['sort' => 'add_time DESC'], $this->limit($config, 50));

        return ['persons' => array_map($this->shapeRecord(...), $records), 'count' => count($records)];
    }
}
