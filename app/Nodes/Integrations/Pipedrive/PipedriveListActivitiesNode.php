<?php

namespace App\Nodes\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('List Activities', 'Lists activities, newest first.', ActionEffect::Read)]
class PipedriveListActivitiesNode extends AbstractPipedriveNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $records = $this->listAll($run, $config, '/activities', ['user_id' => 0, 'sort' => 'add_time DESC'], $this->limit($config, 50));

        return ['activities' => array_map($this->shapeRecord(...), $records), 'count' => count($records)];
    }
}
