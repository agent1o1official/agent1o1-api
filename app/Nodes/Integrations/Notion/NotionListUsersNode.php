<?php

namespace App\Nodes\Integrations\Notion;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('List Users', 'Lists the people and bots in the workspace.', ActionEffect::Read)]
class NotionListUsersNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [
            'include_bots' => Field::boolean('Include bots', default: false),
            'limit' => Field::integer('Limit', 'The most users to return (up to 500).', 100, 1, 500),
        ];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $users = array_values(array_filter(
            array_map($this->shapeUser(...), $this->list($run, 'get', '/users', $config, [], max(1, min(500, (int) ($config['limit'] ?? 100))))),
            fn (array $user): bool => ($config['include_bots'] ?? false) || $user['type'] === 'person',
        ));

        return ['users' => $users, 'count' => count($users)];
    }
}
