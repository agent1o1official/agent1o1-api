<?php

namespace App\Nodes\Integrations\Jira;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Request Types', 'Lists the kinds of request a service desk takes.', ActionEffect::Read)]
class JiraGetRequestTypesNode extends AbstractJiraNode
{
    protected function configFields(): array
    {
        return [
            ...$this->siteFields(),
            'service_desk' => Field::required(Field::dynamic('Service desk', 'jira.service_desks', 'Pick a service desk, or give its id.', '1')),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $types = $this->listDeskPages($run, $config, '/servicedesk/'.rawurlencode($this->requiredString($config, 'service_desk', 'The service desk')).'/requesttype', [], 200);

        return ['request_types' => array_map(fn (array $type): array => ['id' => $type['id'] ?? null, 'name' => $type['name'] ?? null, 'description' => $type['description'] ?? null, 'help_text' => $type['helpText'] ?? null, 'group_ids' => $type['groupIds'] ?? []], $types), 'count' => count($types)];
    }
}
