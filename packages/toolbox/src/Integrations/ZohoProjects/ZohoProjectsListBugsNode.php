<?php

namespace Agent1o1\Toolbox\Integrations\ZohoProjects;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Bugs', 'Lists the bugs (issues) of one project, or of the whole portal, newest first.', ActionEffect::Read)]
class ZohoProjectsListBugsNode extends AbstractZohoProjectsNode
{
    protected function configFields(): array
    {
        return [
            'project_id' => Field::advanced($this->projectField()),
            'limit' => Field::integer('Max results', null, 50, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $project = $this->optionalId($config, 'project_id', 'The project');
        $bugs = $this->listAll($run, $config, $project === null ? '/issues' : "/projects/{$project}/issues", 'issues', ['sort_by' => 'DESC(created_time)'], $this->limit($config, 50));

        return ['bugs' => array_map($this->shapeBug(...), $bugs), 'count' => count($bugs)];
    }
}
