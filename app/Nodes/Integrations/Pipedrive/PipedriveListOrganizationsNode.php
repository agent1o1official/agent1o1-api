<?php

namespace App\Nodes\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('List Organizations', 'Lists organizations, newest first.', ActionEffect::Read)]
class PipedriveListOrganizationsNode extends AbstractPipedriveNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $records = $this->listAll($run, $config, '/organizations', ['sort' => 'add_time DESC'], $this->limit($config, 50));

        return ['organizations' => array_map($this->shapeRecord(...), $records), 'count' => count($records)];
    }
}
