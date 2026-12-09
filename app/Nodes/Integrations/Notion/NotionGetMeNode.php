<?php

namespace App\Nodes\Integrations\Notion;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Connected Account', 'Gets the bot behind the connection, and the workspace it is in.', ActionEffect::Read)]
class NotionGetMeNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $bot = $this->get($run, '/users/me', $config);

        return [
            ...$this->shapeUser($bot),
            'workspace_name' => $bot['bot']['workspace_name'] ?? null,
            'owner_type' => $bot['bot']['owner']['type'] ?? null,
        ];
    }
}
