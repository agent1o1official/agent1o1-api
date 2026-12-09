<?php

namespace Agent1o1\Toolbox\Integrations\Pipedrive;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Deals', 'Lists deals, newest first.', ActionEffect::Read)]
class PipedriveListDealsNode extends AbstractPipedriveNode
{
    protected function configFields(): array
    {
        return [
            'status' => Field::advanced(Field::select('Show', ['any' => 'All', 'open' => 'Open', 'won' => 'Won', 'lost' => 'Lost'], null, 'any')),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $status = in_array($config['status'] ?? 'any', ['open', 'won', 'lost'], true) ? $config['status'] : 'any';
        $records = $this->listAll($run, $config, '/deals', ['status' => $status === 'any' ? 'all_not_deleted' : $status, 'sort' => 'add_time DESC'], $this->limit($config, 50));

        return ['deals' => array_map($this->shapeRecord(...), $records), 'count' => count($records)];
    }
}
