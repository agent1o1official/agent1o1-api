<?php

namespace Agent1o1\Toolbox\Integrations\Discord;

use Agent1o1\Toolbox\Nodes\Attributes\Node;
use Agent1o1\Toolbox\Nodes\Enums\ActionEffect;
use Agent1o1\Toolbox\Nodes\Schema\Field;
use Agent1o1\Toolbox\Runs\RunContext;

#[Node('Search Members', 'Finds members of a server whose username or nickname starts with some text.', ActionEffect::Read)]
class DiscordSearchMembersNode extends AbstractDiscordNode
{
    protected function configFields(): array
    {
        return [
            'guild' => Field::required($this->guildField()),
            'query' => Field::required(Field::text('Starts with', 'Part of the username or nickname, from its start.', 'ada')),
            'limit' => Field::integer('Max results', null, 10, 1, 1000),
        ];
    }

    public function execute(RunContext $run, array $config, array $context): array
    {
        $guild = $this->id($config, 'guild', 'The server');
        $members = array_values(array_filter((array) $this->discord($run, $config, 'GET', "/guilds/{$guild}/members/search", query: ['query' => $this->requiredString($config, 'query', 'The search text'), 'limit' => $this->limit($config, 10, 1000)]), 'is_array'));

        return ['members' => array_map(fn (array $member): array => $this->shapeMember($member), $members), 'count' => count($members)];
    }
}
