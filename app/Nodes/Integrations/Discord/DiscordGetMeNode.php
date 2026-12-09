<?php

namespace App\Nodes\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use App\Enums\Agents\ActionEffect;
use App\Models\Runs\Run;

#[Node('Get Bot', 'Gets the bot\'s own id and name, and how many servers it is in.', ActionEffect::Read)]
class DiscordGetMeNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [];
    }

    public function execute(Run $run, array $config, array $context): array
    {
        $bot = (array) $this->discord($run, $config, 'GET', '/users/@me');
        $guilds = (array) $this->discord($run, $config, 'GET', '/users/@me/guilds', query: ['limit' => 200]);

        return [...$this->shapeUser($bot), 'server_count' => count($guilds)];
    }
}
