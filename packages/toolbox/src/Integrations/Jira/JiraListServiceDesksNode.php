<?php

namespace Agent1o1\Toolbox\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Service Desks', 'Lists the Jira Service Management service desks the account can see.', ActionEffect::Read)]
class JiraListServiceDesksNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'limit' => Field::integer('Max results', null, 50, 1, 200),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $desks = $this->listDeskPages($run, $config, '/servicedesk', [], $this->limit($config, 50, 200));

        return ['service_desks' => array_map(fn (array $desk): array => ['id' => $desk['id'] ?? null, 'project_id' => $desk['projectId'] ?? null, 'project_key' => $desk['projectKey'] ?? null, 'name' => $desk['projectName'] ?? null], $desks), 'count' => count($desks)];
    }
}
