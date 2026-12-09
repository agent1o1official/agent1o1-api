<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('List Bans', 'Lists the people banned from a server, with the reason.', ActionEffect::Read)]
class DiscordListBansNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'guild' => Field::required($this->guildField()),
            'limit' => Field::integer('Max results', null, 100, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $guild = $this->id($config, 'guild', 'The server');
        $bans = array_values(array_filter((array) $this->discord($run, $config, 'GET', "/guilds/{$guild}/bans", query: ['limit' => $this->limit($config, 100, 1000)]), 'is_array'));

        return ['bans' => array_map(fn (array $ban): array => [...$this->shapeUser((array) ($ban['user'] ?? [])), 'reason' => $ban['reason'] ?? null], $bans), 'count' => count($bans)];
    }
}
