<?php

namespace Agent1o1\Toolbox\Integrations\Notion;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Connected Account', 'Gets the bot behind the connection, and the workspace it is in.', ActionEffect::Read)]
class NotionGetMeNode extends AbstractNotionNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $bot = $this->get($run, '/users/me', $config);

        return [
            ...$this->shapeUser($bot),
            'workspace_name' => $bot['bot']['workspace_name'] ?? null,
            'owner_type' => $bot['bot']['owner']['type'] ?? null,
        ];
    }
}
