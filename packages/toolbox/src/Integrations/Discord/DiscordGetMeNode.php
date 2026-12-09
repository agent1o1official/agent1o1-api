<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Get Bot', 'Gets the bot\'s own id and name, and how many servers it is in.', ActionEffect::Read)]
class DiscordGetMeNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $bot = (array) $this->discord($run, $config, 'GET', '/users/@me');
        $guilds = (array) $this->discord($run, $config, 'GET', '/users/@me/guilds', query: ['limit' => 200]);

        return [...$this->shapeUser($bot), 'server_count' => count($guilds)];
    }
}
