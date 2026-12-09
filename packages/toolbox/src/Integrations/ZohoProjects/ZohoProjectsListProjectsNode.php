<?php

namespace Agent1o1\Toolbox\Integrations\ZohoProjects;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Projects', 'Lists the projects of the portal.', ActionEffect::Read)]
class ZohoProjectsListProjectsNode extends AbstractZohoProjectsNode
{
    protected function configFields(): array
    {
        return [
            'status' => Field::advanced(Field::select('Status', ['active' => 'Active', 'archived' => 'Archived', 'template' => 'Template'], null, 'active')),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $projects = $this->listAll($run, $config, '/projects', 'projects', ['status' => in_array($config['status'] ?? null, ['active', 'archived', 'template'], true) ? $config['status'] : 'active'], $this->limit($config, 50));

        return ['projects' => array_map($this->shapeProject(...), $projects), 'count' => count($projects)];
    }
}
