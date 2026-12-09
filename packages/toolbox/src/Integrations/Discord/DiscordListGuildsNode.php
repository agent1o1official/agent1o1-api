<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Servers', 'Lists the servers the bot is in, with their member counts.', ActionEffect::Read)]
class DiscordListGuildsNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'limit' => Field::integer('Max results', null, 100, 1, 200),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $guilds = array_values(array_filter((array) $this->discord($run, $config, 'GET', '/users/@me/guilds', query: ['limit' => $this->limit($config, 100, 200), 'with_counts' => 'true']), 'is_array'));

        return ['guilds' => array_map(fn (array $guild): array => [
            'id' => $guild['id'] ?? null,
            'name' => $guild['name'] ?? null,
            'owner' => $guild['owner'] ?? false,
            'member_count' => $guild['approximate_member_count'] ?? null,
            'online_count' => $guild['approximate_presence_count'] ?? null,
        ], $guilds), 'count' => count($guilds)];
    }
}
