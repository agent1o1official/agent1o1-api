<?php

namespace Agent1o1\Toolbox\Integrations\ZohoProjects;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Milestones', 'Lists the milestones of a project.', ActionEffect::Read)]
class ZohoProjectsListMilestonesNode extends AbstractZohoProjectsNode
{
    protected function configFields(): array
    {
        return [
            'project_id' => Field::required($this->projectField()),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $project = $this->numericId($config, 'project_id', 'The project');
        $milestones = $this->listAll($run, $config, "/projects/{$project}/milestones", 'milestones', [], $this->limit($config, 50));

        return ['milestones' => array_map($this->shapeMilestone(...), $milestones), 'count' => count($milestones)];
    }
}
